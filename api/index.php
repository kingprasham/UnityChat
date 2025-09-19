<?php
// File: api/index.php (Updated)
// Description: Enhanced API Router with Gmail endpoints

header("Content-Type: application/json");
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Authorization");

// Handle preflight requests
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

require_once('../includes/db.php');

// Get the request URI and remove the base path
$request_uri = $_SERVER['REQUEST_URI'];
$script_name = $_SERVER['SCRIPT_NAME'];

// Extract the path after /api/
$base_path = dirname($script_name);
$path = str_replace($base_path, '', $request_uri);

// Remove query string
$path = strtok($path, '?');

// Remove leading slash and trailing slash
$path = trim($path, '/');

// If path is empty or just 'index.php', show available endpoints
if (empty($path) || $path === 'index.php') {
    echo json_encode([
        'message' => 'UnityChat API',
        'version' => '1.1',
        'endpoints' => [
            'GET /api/get_accounts - Get all user accounts',
            'GET /api/get_conversations - Get conversations (optionally filtered by account)',
            'GET /api/get_messages/{conversationId} - Get messages for a conversation',
            'GET /api/search_messages?q=term - Search messages globally',
            'POST /api/send_message - Send a message',
            'POST /api/add_account - Add a new account',
            'POST /api/mark_read - Mark conversation as read',
            'GET /api/sync_messages - Sync messages from external platforms',
            'POST /api/gmail_connect - Initiate Gmail OAuth connection',
            'POST /api/gmail_sync - Sync Gmail messages for an account'
        ],
        'gmail_integration' => 'enabled'
    ]);
    exit;
}

// Map endpoints to files
$endpoints = [
    'get_accounts' => 'get_accounts.php',
    'get_conversations' => 'get_conversations.php', 
    'get_messages' => 'get_messages.php',
    'send_message' => 'send_message.php',
    'add_account' => 'add_account.php',
    'mark_read' => 'mark_read.php',
    'sync_messages' => 'sync_messages.php',
    'gmail_connect' => 'gmail_connect.php',
    'gmail_sync' => 'gmail_sync.php',
    'search_messages' => 'search_messages.php'
];

// Extract endpoint name (remove any additional path parameters)
$endpoint_parts = explode('/', $path);
$endpoint = $endpoint_parts[0];

if (isset($endpoints[$endpoint])) {
    $file_path = __DIR__ . '/' . $endpoints[$endpoint];
    
    if (file_exists($file_path)) {
        // Set any path parameters for the endpoint
        if (count($endpoint_parts) > 1) {
            $_GET['pathParam'] = $endpoint_parts[1];
        }
        
        require_once($file_path);
    } else {
        http_response_code(404);
        echo json_encode(['error' => 'Endpoint file not found: ' . $endpoints[$endpoint]]);
    }
} else {
    http_response_code(404);
    echo json_encode([
        'error' => 'Endpoint not found: ' . $endpoint,
        'available_endpoints' => array_keys($endpoints)
    ]);
}

if (isset($conn)) {
    $conn->close();
}
?>