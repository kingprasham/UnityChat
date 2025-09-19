<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
// File: api/get_accounts.php
// Description: Fetches all accounts for the user with connection status

header("Content-Type: application/json");
require_once('../includes/db.php');

$user_id = 1; // In real app, get from session

$sql = "SELECT id, provider, account_identifier AS accountIdentifier, is_active AS isActive FROM accounts WHERE user_id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();

$accounts = [];
while($row = $result->fetch_assoc()) {
    $row['isActive'] = (bool)$row['isActive'];
    $accounts[] = $row;
}

echo json_encode($accounts);
$stmt->close();
$conn->close();
?>