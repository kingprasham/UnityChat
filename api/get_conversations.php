<?php
// File: api/get_conversations.php
// Description: Enhanced conversations with search and better performance

header('Content-Type: application/json');
require_once('../includes/db.php');

$account_id = isset($_GET['accountId']) ? $_GET['accountId'] : 'all';
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$user_id = 1; // Demo user ID

$sql = "";
$params = [];
$types = "";

// Base query with search capability
$searchCondition = "";
if (!empty($search)) {
    $searchCondition = " AND (c.contact_name LIKE ? OR c.last_message LIKE ? OR c.contact_identifier LIKE ?)";
    $searchTerm = "%{$search}%";
}

if ($account_id && $account_id !== 'all') {
    // Get conversations for a specific account
    $sql = "SELECT c.id, c.account_id, c.contact_name AS contactName, c.contact_identifier AS contactIdentifier, 
                   c.last_message AS lastMessage, c.last_message_time AS timestamp, c.platform, c.unread_count AS unreadCount,
                   a.provider, a.account_identifier AS accountIdentifier
            FROM conversations c 
            JOIN accounts a ON c.account_id = a.id 
            WHERE c.account_id = ? AND a.is_active = 1 {$searchCondition}
            ORDER BY c.last_message_time DESC LIMIT 100";
    $types = "i";
    $params[] = (int)$account_id;
    
    if (!empty($search)) {
        $types .= "sss";
        $params[] = $searchTerm;
        $params[] = $searchTerm;
        $params[] = $searchTerm;
    }
} else {
    // Get all conversations for the user
    $sql = "SELECT c.id, c.account_id, c.contact_name AS contactName, c.contact_identifier AS contactIdentifier,
                   c.last_message AS lastMessage, c.last_message_time AS timestamp, c.platform, c.unread_count AS unreadCount,
                   a.provider, a.account_identifier AS accountIdentifier
            FROM conversations c 
            JOIN accounts a ON c.account_id = a.id 
            WHERE a.user_id = ? AND a.is_active = 1 {$searchCondition}
            ORDER BY c.last_message_time DESC LIMIT 100";
    $types = "i";
    $params[] = $user_id;
    
    if (!empty($search)) {
        $types .= "sss";
        $params[] = $searchTerm;
        $params[] = $searchTerm;
        $params[] = $searchTerm;
    }
}

$stmt = $conn->prepare($sql);
if ($stmt) {
    if (!empty($params)) {
        $stmt->bind_param($types, ...$params);
    }
    $stmt->execute();
    $result = $stmt->get_result();
    $conversations = [];
    while($row = $result->fetch_assoc()) {
        $row['unreadCount'] = (int)$row['unreadCount'];
        // Ensure timestamp is properly formatted
        if ($row['timestamp']) {
            $row['timestamp'] = date('Y-m-d H:i:s', strtotime($row['timestamp']));
        }
        $conversations[] = $row;
    }
    echo json_encode($conversations);
    $stmt->close();
} else {
    http_response_code(500);
    echo json_encode(['error' => 'Failed to prepare statement']);
}

$conn->close();
?>