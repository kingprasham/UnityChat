<?php
// File: api/gmail_callback.php
// Description: Gmail OAuth callback handler

require_once('../includes/db.php');
require_once('../includes/gmail_config.php');
require_once('../includes/gmail_api.php');

$error = $_GET['error'] ?? null;
$code = $_GET['code'] ?? null;

if ($error) {
    // Redirect with error
    header('Location: ../index.php?error=' . urlencode($error));
    exit;
}

if (!$code) {
    header('Location: ../index.php?error=no_code');
    exit;
}

try {
    // Exchange code for tokens
    $tokens = GmailConfig::exchangeCodeForTokens($code);
    
    if (!isset($tokens['access_token'])) {
        throw new Exception('No access token received');
    }
    
    // Get user profile to get email
    $gmail = new GmailAPI($tokens['access_token']);
    $profile = $gmail->getUserProfile();
    
    if (!isset($profile['emailAddress'])) {
        throw new Exception('Could not get user email address');
    }
    
    $userEmail = $profile['emailAddress'];
    $userId = 1; // Demo user ID
    
    // Check if account already exists
    $sql = "SELECT id FROM accounts WHERE user_id = ? AND provider = 'gmail' AND account_identifier = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("is", $userId, $userEmail);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        // Update existing account
        $existing = $result->fetch_assoc();
        $accountId = $existing['id'];
        
        $sql = "UPDATE accounts SET access_token = ?, refresh_token = ?, is_active = 1 WHERE id = ?";
        $stmt = $conn->prepare($sql);
        $refreshToken = $tokens['refresh_token'] ?? '';
        $stmt->bind_param("ssi", $tokens['access_token'], $refreshToken, $accountId);
        $stmt->execute();
    } else {
        // Create new account
        $sql = "INSERT INTO accounts (user_id, provider, account_identifier, access_token, refresh_token, is_active) VALUES (?, 'gmail', ?, ?, ?, 1)";
        $stmt = $conn->prepare($sql);
        $refreshToken = $tokens['refresh_token'] ?? '';
        $stmt->bind_param("isss", $userId, $userEmail, $tokens['access_token'], $refreshToken);
        $stmt->execute();
        $accountId = $conn->insert_id;
    }
    
    $stmt->close();
    
    // Sync initial messages
    try {
        $gmail = new GmailAPI($tokens['access_token'], $tokens['refresh_token'] ?? '', $accountId);
        $syncResult = $gmail->syncToDatabase($conn, $accountId);
        
        // Success - redirect with success message
        header('Location: ../index.php?gmail_connected=1&synced=' . $syncResult['messages'] . '&conversations=' . $syncResult['conversations']);
    } catch (Exception $syncError) {
        error_log("Gmail sync error: " . $syncError->getMessage());
        // Account connected but sync failed
        header('Location: ../index.php?gmail_connected=1&sync_error=1');
    }
    
} catch (Exception $e) {
    error_log("Gmail OAuth error: " . $e->getMessage());
    header('Location: ../index.php?error=' . urlencode($e->getMessage()));
}

$conn->close();
?>