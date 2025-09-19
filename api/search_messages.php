<?php
// File: api/search_messages.php
// Description: Global message search across all conversations

header('Content-Type: application/json');
require_once('../includes/db.php');

$search = isset($_GET['q']) ? trim($_GET['q']) : '';
$limit = isset($_GET['limit']) ? (int)$_GET['limit'] : 50;
$user_id = 1; // Demo user ID

if (empty($search)) {
    echo json_encode([]);
    exit;
}

$sql = "SELECT m.id, m.content, m.timestamp, m.is_outgoing AS isOutgoing, 
               c.id AS conversationId, c.contact_name AS contactName, c.platform,
               a.provider
        FROM messages m
        JOIN conversations c ON m.conversation_id = c.id
        JOIN accounts a ON c.account_id = a.id
        WHERE a.user_id = ? AND a.is_active = 1 
        AND m.content LIKE ?
        ORDER BY m.timestamp DESC
        LIMIT ?";

$stmt = $conn->prepare($sql);
$searchTerm = "%{$search}%";
$stmt->bind_param("isi", $user_id, $searchTerm, $limit);
$stmt->execute();
$result = $stmt->get_result();

$results = [];
while($row = $result->fetch_assoc()) {
    $row['isOutgoing'] = (bool)$row['isOutgoing'];
    $row['timestamp'] = date('Y-m-d H:i:s', strtotime($row['timestamp']));
    
    // Highlight search term in content
    $row['contentHighlighted'] = preg_replace(
        '/(' . preg_quote($search, '/') . ')/i',
        '<mark>$1</mark>',
        htmlspecialchars(substr($row['content'], 0, 200))
    );
    
    $results[] = $row;
}

$stmt->close();
echo json_encode($results);
$conn->close();
?>