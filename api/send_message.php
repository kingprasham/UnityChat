<?php
// File: api/send_message.php (Updated)
// Description: Enhanced send message with Gmail integration

header('Content-Type: application/json');
require_once('../includes/db.php');
require_once('../includes/gmail_api.php');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'Method not allowed']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);
$conversation_id = $input['conversationId'] ?? 0;
$content = trim($input['content'] ?? '');

if ($conversation_id === 0 || empty($content)) {
    http_response_code(400);
    echo json_encode(['error' => 'conversationId and content are required']);
    exit;
}

// Get conversation details
$sql = "SELECT c.account_id, c.contact_identifier, c.platform, c.contact_name, a.provider, a.access_token, a.refresh_token 
        FROM conversations c 
        JOIN accounts a ON c.account_id = a.id 
        WHERE c.id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $conversation_id);
$stmt->execute();
$result = $stmt->get_result();
$conversation = $result->fetch_assoc();
$stmt->close();

if (!$conversation) {
    http_response_code(404);
    echo json_encode(['error' => 'Conversation not found']);
    exit;
}

$conn->autocommit(FALSE);

try {
    $messageId = null;
    $status = 'sent';
    
    // Handle Gmail sending
    if ($conversation['provider'] === 'gmail') {
        try {
            // Try to refresh token if needed
            $accessToken = $conversation['access_token'];
            $refreshToken = $conversation['refresh_token'];
            
            $gmail = new GmailAPI($accessToken, $refreshToken, $conversation['account_id']);
            
            // Get the latest message in this conversation to find thread ID
            $threadId = null;
            $sql = "SELECT message_id FROM messages WHERE conversation_id = ? ORDER BY timestamp DESC LIMIT 1";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("i", $conversation_id);
            $stmt->execute();
            $result = $stmt->get_result();
            if ($row = $result->fetch_assoc()) {
                // In a real implementation, you'd need to extract thread ID from the original message
                // For now, we'll use the message ID as thread ID (this is simplified)
                $threadId = $row['message_id'];
            }
            $stmt->close();
            
            // Send email via Gmail API
            $subject = "Re: Conversation"; // In real app, extract from original subject
            $gmailResponse = $gmail->sendMessage($conversation['contact_identifier'], $subject, $content, $threadId);
            
            if (isset($gmailResponse['id'])) {
                $messageId = $gmailResponse['id'];
                $status = 'sent';
            } else {
                throw new Exception('Failed to send Gmail message');
            }
            
        } catch (Exception $gmailError) {
            error_log("Gmail send error: " . $gmailError->getMessage());
            
            // Try to refresh token if unauthorized
            if (strpos($gmailError->getMessage(), '401') !== false && $refreshToken) {
                try {
                    $newTokens = GmailConfig::refreshAccessToken($refreshToken);
                    
                    // Update access token
                    $sql = "UPDATE accounts SET access_token = ? WHERE id = ?";
                    $stmt = $conn->prepare($sql);
                    $stmt->bind_param("si", $newTokens['access_token'], $conversation['account_id']);
                    $stmt->execute();
                    $stmt->close();
                    
                    // Retry sending
                    $gmail = new GmailAPI($newTokens['access_token'], $refreshToken, $conversation['account_id']);
                    $gmailResponse = $gmail->sendMessage($conversation['contact_identifier'], $subject, $content, $threadId);
                    
                    if (isset($gmailResponse['id'])) {
                        $messageId = $gmailResponse['id'];
                        $status = 'sent';
                    } else {
                        throw new Exception('Failed to send Gmail message after token refresh');
                    }
                    
                } catch (Exception $retryError) {
                    $status = 'failed';
                    $messageId = 'local_' . uniqid();
                }
            } else {
                $status = 'failed';
                $messageId = 'local_' . uniqid();
            }
        }
    } else {
        // For other platforms, use local ID
        $messageId = 'local_' . uniqid();
    }
    
    // Insert the message into database
    $sql = "INSERT INTO messages (conversation_id, account_id, content, message_id, timestamp, is_outgoing, is_read, platform, status) 
            VALUES (?, ?, ?, ?, NOW(), 1, 1, ?, ?)";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("iissss", $conversation_id, $conversation['account_id'], $content, $messageId, $conversation['platform'], $status);
    $stmt->execute();
    $dbMessageId = $conn->insert_id;
    $stmt->close();

    // Update conversation last message
    $sql = "UPDATE conversations SET last_message = ?, last_message_time = NOW(), updated_at = NOW() WHERE id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("si", $content, $conversation_id);
    $stmt->execute();
    $stmt->close();

    $conn->commit();

    echo json_encode([
        'success' => true,
        'messageId' => $dbMessageId,
        'status' => $status,
        'timestamp' => date('Y-m-d H:i:s'),
        'gmailSent' => $conversation['provider'] === 'gmail' && $status === 'sent'
    ]);

} catch (Exception $e) {
    $conn->rollback();
    http_response_code(500);
    echo json_encode(['error' => 'Failed to send message: ' . $e->getMessage()]);
}

$conn->autocommit(TRUE);
$conn->close();
?>