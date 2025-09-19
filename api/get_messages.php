<?php
// File: api/get_messages.php
// Description: Enhanced message fetching with search

header('Content-Type: application/json');
require_once('../includes/db.php');

// Get conversation ID from URL parameter or query string
$conversation_id = isset($_GET['pathParam']) ? (int)$_GET['pathParam'] : (isset($_GET['conversationId']) ? (int)$_GET['conversationId'] : 0);
$search = isset($_GET['search']) ? trim($_GET['search']) : '';

if ($conversation_id === 0) {
    http_response_code(400);
    echo json_encode(['error' => 'conversationId is required']);
    exit;
}

// Verify conversation exists and user has access
$sql = "SELECT c.id, c.contact_name, c.platform, a.provider, a.account_identifier 
        FROM conversations c 
        JOIN accounts a ON c.account_id = a.id 
        WHERE c.id = ? AND a.user_id = 1"; // Demo user ID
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

// Get messages for the conversation with optional search
$searchCondition = "";
$params = [$conversation_id];
$types = "i";

if (!empty($search)) {
    $searchCondition = " AND content LIKE ?";
    $params[] = "%{$search}%";
    $types .= "s";
}

$sql = "SELECT id, content, timestamp, is_outgoing AS isOutgoing, is_read AS isRead, status, platform
        FROM messages 
        WHERE conversation_id = ? {$searchCondition}
        ORDER BY timestamp ASC";

$stmt = $conn->prepare($sql);
$stmt->bind_param($types, ...$params);
$stmt->execute();
$result = $stmt->get_result();

$messages = [];
while($row = $result->fetch_assoc()) {
    $row['isOutgoing'] = (bool)$row['isOutgoing'];
    $row['isRead'] = (bool)$row['isRead'];
    // Format timestamp properly
    $row['timestamp'] = date('Y-m-d H:i:s', strtotime($row['timestamp']));
    $messages[] = $row;
}

$stmt->close();

echo json_encode([
    'success' => true,
    'conversation' => $conversation,
    'messages' => $messages
]);

$conn->close();
?>