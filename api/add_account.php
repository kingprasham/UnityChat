<?php
// File: api/add_account.php
// Description: Adds or connects a new messaging account

header('Content-Type: application/json');
require_once('../includes/db.php');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'Method not allowed']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);
$provider = $input['provider'] ?? '';
$account_identifier = $input['accountIdentifier'] ?? '';
$access_token = $input['accessToken'] ?? '';
$user_id = 1; // Demo user ID

if (empty($provider) || empty($account_identifier)) {
    http_response_code(400);
    echo json_encode(['error' => 'provider and accountIdentifier are required']);
    exit;
}

// Validate provider
$supported_providers = ['gmail', 'whatsapp', 'telegram', 'slack'];
if (!in_array($provider, $supported_providers)) {
    http_response_code(400);
    echo json_encode(['error' => 'Unsupported provider. Supported: ' . implode(', ', $supported_providers)]);
    exit;
}

try {
    // Check if account already exists
    $sql = "SELECT id, is_active FROM accounts WHERE user_id = ? AND provider = ? AND account_identifier = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("iss", $user_id, $provider, $account_identifier);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        // Account exists, update it
        $existing = $result->fetch_assoc();
        $account_id = $existing['id'];
        
        $sql = "UPDATE accounts SET access_token = ?, is_active = 1 WHERE id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("si", $access_token, $account_id);
        $stmt->execute();
        
        $action = 'updated';
    } else {
        // Create new account
        $sql = "INSERT INTO accounts (user_id, provider, account_identifier, access_token, is_active) VALUES (?, ?, ?, ?, 1)";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("isss", $user_id, $provider, $account_identifier, $access_token);
        $stmt->execute();
        $account_id = $conn->insert_id;
        
        $action = 'created';
    }
    
    $stmt->close();

    echo json_encode([
        'success' => true,
        'action' => $action,
        'accountId' => $account_id,
        'provider' => $provider,
        'accountIdentifier' => $account_identifier,
        'isActive' => true
    ]);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Failed to add account: ' . $e->getMessage()]);
}

$conn->close();
?>