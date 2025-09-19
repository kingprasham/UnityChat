<?php
// File: api/gmail_sync.php
// Description: Sync messages from Gmail account

header('Content-Type: application/json');
require_once('../includes/db.php');
require_once('../includes/gmail_api.php');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'Method not allowed']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);
$accountId = $input['accountId'] ?? null;

if (!$accountId) {
    http_response_code(400);
    echo json_encode(['error' => 'accountId is required']);
    exit;
}

$userId = 1; // Demo user ID

try {
    // Get account details
    $sql = "SELECT provider, account_identifier, access_token, refresh_token FROM accounts WHERE id = ? AND user_id = ? AND provider = 'gmail' AND is_active = 1";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ii", $accountId, $userId);
    $stmt->execute();
    $result = $stmt->get_result();
    $account = $result->fetch_assoc();
    $stmt->close();
    
    if (!$account) {
        http_response_code(404);
        echo json_encode(['error' => 'Gmail account not found or inactive']);
        exit;
    }
    
    // Try to refresh token if needed
    $accessToken = $account['access_token'];
    $refreshToken = $account['refresh_token'];
    
    try {
        // Test the access token
        $gmail = new GmailAPI($accessToken, $refreshToken, $accountId);
        $profile = $gmail->getUserProfile();
    } catch (Exception $e) {
        // Token might be expired, try to refresh
        if ($refreshToken) {
            try {
                $newTokens = GmailConfig::refreshAccessToken($refreshToken);
                $accessToken = $newTokens['access_token'];
                
                // Update access token in database
                $sql = "UPDATE accounts SET access_token = ? WHERE id = ?";
                $stmt = $conn->prepare($sql);
                $stmt->bind_param("si", $accessToken, $accountId);
                $stmt->execute();
                $stmt->close();
                
                $gmail = new GmailAPI($accessToken, $refreshToken, $accountId);
            } catch (Exception $refreshError) {
                http_response_code(401);
                echo json_encode(['error' => 'Gmail authentication expired. Please reconnect your account.', 'needsReauth' => true]);
                exit;
            }
        } else {
            http_response_code(401);
            echo json_encode(['error' => 'Gmail authentication expired. Please reconnect your account.', 'needsReauth' => true]);
            exit;
        }
    }
    
    // Perform sync
    $syncResult = $gmail->syncToDatabase($conn, $accountId);
    
    echo json_encode([
        'success' => true,
        'syncedMessages' => $syncResult['messages'],
        'newConversations' => $syncResult['conversations'],
        'lastSync' => date('Y-m-d H:i:s')
    ]);
    
} catch (Exception $e) {
    error_log("Gmail sync error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode(['error' => 'Sync failed: ' . $e->getMessage()]);
}

$conn->close();
?>