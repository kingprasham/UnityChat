<?php
// File: api/mark_read.php
// Description: Mark messages in a conversation as read

header('Content-Type: application/json');
require_once('../includes/db.php');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'Method not allowed']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);
$conversation_id = $input['conversationId'] ?? 0;

if ($conversation_id === 0) {
    http_response_code(400);
    echo json_encode(['error' => 'conversationId is required']);
    exit;
}

$conn->autocommit(FALSE);

try {
    // Mark all incoming messages as read
    $sql = "UPDATE messages SET is_read = 1 WHERE conversation_id = ? AND is_outgoing = 0 AND is_read = 0";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $conversation_id);
    $stmt->execute();
    $updated_messages = $stmt->affected_rows;
    $stmt->close();

    // Reset unread count for conversation
    $sql = "UPDATE conversations SET unread_count = 0 WHERE id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $conversation_id);
    $stmt->execute();
    $stmt->close();

    $conn->commit();

    echo json_encode([
        'success' => true,
        'updatedMessages' => $updated_messages
    ]);

} catch (Exception $e) {
    $conn->rollback();
    http_response_code(500);
    echo json_encode(['error' => 'Failed to mark messages as read: ' . $e->getMessage()]);
}

$conn->autocommit(TRUE);
$conn->close();
?>