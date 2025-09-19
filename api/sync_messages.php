<?php
// File: api/sync_messages.php
// Description: Sync messages from external platforms (Gmail, WhatsApp)

header('Content-Type: application/json');

$user_id = 1; // In real app, get from session
$account_id = isset($_GET['accountId']) ? (int)$_GET['accountId'] : null;

if (!$account_id) {
    http_response_code(400);
    echo json_encode(['error' => 'accountId is required']);
    exit;
}

// Get account details
$sql = "SELECT provider, account_identifier, access_token, refresh_token FROM accounts WHERE id = ? AND user_id = ? AND is_active = 1";
$stmt = $conn->prepare($sql);
$stmt->bind_param("ii", $account_id, $user_id);
$stmt->execute();
$result = $stmt->get_result();
$account = $result->fetch_assoc();
$stmt->close();

if (!$account) {
    http_response_code(404);
    echo json_encode(['error' => 'Account not found or inactive']);
    exit;
}

try {
    $synced_messages = 0;
    $new_conversations = 0;

    switch ($account['provider']) {
        case 'gmail':
            $result = syncGmailMessages($account_id, $account);
            break;
        case 'whatsapp':
            $result = syncWhatsAppMessages($account_id, $account);
            break;
        default:
            throw new Exception('Unsupported provider: ' . $account['provider']);
    }

    echo json_encode([
        'success' => true,
        'syncedMessages' => $result['messages'],
        'newConversations' => $result['conversations'],
        'lastSync' => date('Y-m-d H:i:s')
    ]);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Sync failed: ' . $e->getMessage()]);
}

function syncGmailMessages($account_id, $account) {
    global $conn;
    
    // In a real implementation, you would:
    // 1. Use Gmail API to fetch recent emails
    // 2. Parse email threads and messages
    // 3. Create/update conversations and messages in database
    
    // For demo purposes, we'll simulate finding new messages
    $demo_messages = [
        [
            'from' => 'client@example.com',
            'from_name' => 'Important Client',
            'subject' => 'Project Update Required',
            'content' => 'Hi, we need an update on the current project status. Can you please provide the latest information?',
            'timestamp' => date('Y-m-d H:i:s', strtotime('-30 minutes')),
            'message_id' => 'gmail_' . uniqid()
        ],
        [
            'from' => 'newsletter@company.com',
            'from_name' => 'Company Newsletter',
            'subject' => 'Weekly Newsletter',
            'content' => 'Here are this week\'s highlights and important updates from our company.',
            'timestamp' => date('Y-m-d H:i:s', strtotime('-1 hour')),
            'message_id' => 'gmail_' . uniqid()
        ]
    ];
    
    $synced_messages = 0;
    $new_conversations = 0;
    
    foreach ($demo_messages as $email) {
        // Check if conversation exists
        $sql = "SELECT id FROM conversations WHERE account_id = ? AND contact_identifier = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("is", $account_id, $email['from']);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows === 0) {
            // Create new conversation
            $sql = "INSERT INTO conversations (account_id, contact_name, contact_identifier, last_message, last_message_time, platform, unread_count) 
                    VALUES (?, ?, ?, ?, ?, 'gmail', 1)";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("isss", $account_id, $email['from_name'], $email['from'], $email['content'], $email['timestamp']);
            $stmt->execute();
            $conversation_id = $conn->insert_id;
            $new_conversations++;
        } else {
            $conversation = $result->fetch_assoc();
            $conversation_id = $conversation['id'];
            
            // Update existing conversation
            $sql = "UPDATE conversations SET last_message = ?, last_message_time = ?, unread_count = unread_count + 1, updated_at = NOW() WHERE id = ?";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("ssi", $email['content'], $email['timestamp'], $conversation_id);
            $stmt->execute();
        }
        $stmt->close();
        
        // Check if message already exists
        $sql = "SELECT id FROM messages WHERE message_id = ? AND account_id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("si", $email['message_id'], $account_id);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows === 0) {
            // Insert new message
            $sql = "INSERT INTO messages (conversation_id, account_id, content, message_id, timestamp, is_outgoing, is_read, platform, status) 
                    VALUES (?, ?, ?, ?, ?, 0, 0, 'gmail', 'delivered')";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("iisss", $conversation_id, $account_id, $email['content'], $email['message_id'], $email['timestamp']);
            $stmt->execute();
            $synced_messages++;
        }
        $stmt->close();
    }
    
    return ['messages' => $synced_messages, 'conversations' => $new_conversations];
}

function syncWhatsAppMessages($account_id, $account) {
    global $conn;
    
    // In a real implementation, you would:
    // 1. Use WhatsApp Business API webhook data or polling
    // 2. Parse WhatsApp message format
    // 3. Handle media messages, status updates, etc.
    
    // For demo purposes, simulate WhatsApp messages
    $demo_messages = [
        [
            'from' => '+1555987654',
            'from_name' => 'John Doe',
            'content' => 'Hey! Are we still on for the meeting tomorrow?',
            'timestamp' => date('Y-m-d H:i:s', strtotime('-15 minutes')),
            'message_id' => 'wa_' . uniqid()
        ]
    ];
    
    $synced_messages = 0;
    $new_conversations = 0;
    
    foreach ($demo_messages as $message) {
        // Similar logic as Gmail sync but for WhatsApp format
        // ... (implementation similar to Gmail sync)
    }
    
    return ['messages' => $synced_messages, 'conversations' => $new_conversations];
}
?>