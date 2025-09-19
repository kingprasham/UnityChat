<?php
// File: api/gmail_connect.php
// Description: Initiate Gmail OAuth flow

header('Content-Type: application/json');
require_once('../includes/gmail_config.php');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'Method not allowed']);
    exit;
}

try {
    $authUrl = GmailConfig::getAuthUrl(uniqid());
    
    echo json_encode([
        'success' => true,
        'authUrl' => $authUrl
    ]);
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Failed to generate auth URL: ' . $e->getMessage()]);
}
?>