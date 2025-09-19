<?php
// File: includes/gmail_api.php
// Description: Gmail API integration for fetching and sending emails

require_once('gmail_config.php');

class GmailAPI {
    private $accessToken;
    private $refreshToken;
    private $accountId;
    
    public function __construct($accessToken, $refreshToken = null, $accountId = null) {
        $this->accessToken = $accessToken;
        $this->refreshToken = $refreshToken;
        $this->accountId = $accountId;
    }
    
    public function getUserProfile() {
        return GmailConfig::makeGmailApiRequest('users/me/profile', $this->accessToken);
    }
    
    public function getMessages($maxResults = 50, $pageToken = null) {
        $params = ['maxResults' => $maxResults, 'labelIds' => 'INBOX'];
        if ($pageToken) {
            $params['pageToken'] = $pageToken;
        }
        
        $queryString = http_build_query($params);
        return GmailConfig::makeGmailApiRequest("users/me/messages?{$queryString}", $this->accessToken);
    }
    
    public function getMessage($messageId) {
        return GmailConfig::makeGmailApiRequest("users/me/messages/{$messageId}", $this->accessToken);
    }
    
    public function getThread($threadId) {
        return GmailConfig::makeGmailApiRequest("users/me/threads/{$threadId}", $this->accessToken);
    }
    
    public function sendMessage($to, $subject, $body, $threadId = null) {
        $headers = [
            'To' => $to,
            'Subject' => $subject,
            'Content-Type' => 'text/html; charset=utf-8'
        ];
        
        if ($threadId) {
            $headers['In-Reply-To'] = $threadId;
            $headers['References'] = $threadId;
        }
        
        $headerString = '';
        foreach ($headers as $key => $value) {
            $headerString .= "{$key}: {$value}\r\n";
        }
        
        $rawMessage = $headerString . "\r\n" . $body;
        $encodedMessage = base64url_encode($rawMessage);
        
        $data = [
            'raw' => $encodedMessage,
            'threadId' => $threadId
        ];
        
        return GmailConfig::makeGmailApiRequest('users/me/messages/send', $this->accessToken, 'POST', $data);
    }
    
    public function parseMessage($message) {
        $parsed = [
            'id' => $message['id'],
            'threadId' => $message['threadId'],
            'snippet' => $message['snippet'] ?? '',
            'timestamp' => isset($message['internalDate']) ? date('Y-m-d H:i:s', $message['internalDate'] / 1000) : null,
            'subject' => '',
            'from' => '',
            'from_name' => '',
            'to' => '',
            'body' => '',
            'isRead' => !in_array('UNREAD', $message['labelIds'] ?? [])
        ];
        
        if (isset($message['payload'])) {
            $payload = $message['payload'];
            
            // Extract headers
            if (isset($payload['headers'])) {
                foreach ($payload['headers'] as $header) {
                    switch ($header['name']) {
                        case 'Subject':
                            $parsed['subject'] = $header['value'];
                            break;
                        case 'From':
                            $parsed['from'] = $this->extractEmail($header['value']);
                            $parsed['from_name'] = $this->extractName($header['value']);
                            break;
                        case 'To':
                            $parsed['to'] = $this->extractEmail($header['value']);
                            break;
                    }
                }
            }
            
            // Extract body
            $parsed['body'] = $this->extractBody($payload);
        }
        
        return $parsed;
    }
    
private function extractBody($payload) {
    $body = '';
    $mimeType = $payload['mimeType'] ?? 'text/plain';
    
    if (isset($payload['parts'])) {
        // Prefer HTML over plain text for better formatting
        foreach ($payload['parts'] as $part) {
            if ($part['mimeType'] === 'text/html' && isset($part['body']['data'])) {
                $body = base64url_decode($part['body']['data']);
                $mimeType = 'text/html';
                break;
            }
        }
        
        // Fallback to plain text if no HTML found
        if (empty($body)) {
            foreach ($payload['parts'] as $part) {
                if ($part['mimeType'] === 'text/plain' && isset($part['body']['data'])) {
                    $body = base64url_decode($part['body']['data']);
                    break;
                }
            }
        }
    } else if (isset($payload['body']['data'])) {
        $body = base64url_decode($payload['body']['data']);
    }
    
    return $this->parseMessageContent($body, $mimeType);
}
    
    private function extractEmail($emailString) {
        if (preg_match('/<([^>]+)>/', $emailString, $matches)) {
            return $matches[1];
        }
        return trim($emailString);
    }
    
    private function extractName($emailString) {
        if (preg_match('/^(.+?)\s*<[^>]+>$/', $emailString, $matches)) {
            return trim($matches[1], '"\'');
        }
        return $this->extractEmail($emailString);
    }
    
public function syncToDatabase($conn, $accountId) {
    $syncedMessages = 0;
    $newConversations = 0;
    
    try {
        // Get existing message IDs to avoid duplicates
        $sql = "SELECT message_id FROM messages WHERE account_id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("i", $accountId);
        $stmt->execute();
        $result = $stmt->get_result();
        
        $existingMessages = [];
        while ($row = $result->fetch_assoc()) {
            $existingMessages[$row['message_id']] = true;
        }
        $stmt->close();
        
        // Fetch more recent messages (increased from 50 to 100)
        $messagesResponse = $this->getMessages(100);
        
        if (!isset($messagesResponse['messages'])) {
            return ['messages' => 0, 'conversations' => 0];
        }
        
        $conn->autocommit(FALSE);
        
        foreach ($messagesResponse['messages'] as $messageInfo) {
            // Skip if message already exists
            if (isset($existingMessages[$messageInfo['id']])) {
                continue;
            }
            
            $message = $this->getMessage($messageInfo['id']);
            $parsed = $this->parseMessage($message);
            
            // Skip if no sender
            if (empty($parsed['from'])) continue;
            
            // Check if conversation exists
            $sql = "SELECT id, unread_count FROM conversations WHERE account_id = ? AND contact_identifier = ?";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("is", $accountId, $parsed['from']);
            $stmt->execute();
            $result = $stmt->get_result();
            
            if ($result->num_rows === 0) {
                // Create new conversation
                $sql = "INSERT INTO conversations (account_id, contact_name, contact_identifier, last_message, last_message_time, platform, unread_count) 
                        VALUES (?, ?, ?, ?, ?, 'gmail', ?)";
                $stmt = $conn->prepare($sql);
                $unreadCount = $parsed['isRead'] ? 0 : 1;
                $preview = substr(strip_tags($parsed['body']), 0, 100);
                $stmt->bind_param("issssi", $accountId, $parsed['from_name'], $parsed['from'], $preview, $parsed['timestamp'], $unreadCount);
                $stmt->execute();
                $conversationId = $conn->insert_id;
                $newConversations++;
            } else {
                $conversation = $result->fetch_assoc();
                $conversationId = $conversation['id'];
                
                // Update conversation with latest message
                $preview = substr(strip_tags($parsed['body']), 0, 100);
                $sql = "UPDATE conversations SET last_message = ?, last_message_time = ?, updated_at = NOW()";
                if (!$parsed['isRead']) {
                    $sql .= ", unread_count = unread_count + 1";
                }
                $sql .= " WHERE id = ? AND last_message_time < ?";
                
                $stmt = $conn->prepare($sql);
                $stmt->bind_param("ssiss", $preview, $parsed['timestamp'], $conversationId, $parsed['timestamp']);
                $stmt->execute();
            }
            $stmt->close();
            
            // Insert new message
            $sql = "INSERT INTO messages (conversation_id, account_id, content, message_id, timestamp, is_outgoing, is_read, platform, status) 
                    VALUES (?, ?, ?, ?, ?, 0, ?, 'gmail', 'delivered')";
            $stmt = $conn->prepare($sql);
            $isRead = $parsed['isRead'] ? 1 : 0;
            $stmt->bind_param("iisssi", $conversationId, $accountId, $parsed['body'], $parsed['id'], $parsed['timestamp'], $isRead);
            $stmt->execute();
            $syncedMessages++;
            $stmt->close();
        }
        
        $conn->commit();
        
    } catch (Exception $e) {
        $conn->rollback();
        error_log("Gmail sync error: " . $e->getMessage());
        throw $e;
    } finally {
        $conn->autocommit(TRUE);
    }
    
    return ['messages' => $syncedMessages, 'conversations' => $newConversations];
}

public function parseMessageContent($body, $mimeType = 'text/plain') {
    if ($mimeType === 'text/html') {
        // Convert HTML to better formatted text
        $body = preg_replace('/<br\s*\/?>/i', "\n", $body);
        $body = preg_replace('/<\/p>/i', "\n\n", $body);
        $body = preg_replace('/<\/div>/i', "\n", $body);
        $body = strip_tags($body);
        $body = html_entity_decode($body);
    }
    
    // Clean up excessive whitespace
    $body = preg_replace('/\n{3,}/', "\n\n", $body);
    $body = trim($body);
    
    return $body;
}

}

// Helper function for base64url encoding/decoding
function base64url_encode($data) {
    return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
}

function base64url_decode($data) {
    return base64_decode(str_pad(strtr($data, '-_', '+/'), strlen($data) % 4, '=', STR_PAD_RIGHT));
}
?>