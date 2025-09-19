<!-- File: index.php -->
<!-- Description: The main HTML, CSS, and JS entry point for the application. -->
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>UnityChat - Unified Messaging</title>
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome for icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <!-- Custom CSS -->
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <div class="d-flex vh-100">
        <!-- Conversation Sidebar -->
        <div class="d-flex flex-column flex-shrink-0 p-3 bg-light border-end" style="width: 320px;" id="conversation-sidebar">
            <div class="d-flex align-items-center mb-3">
                <i class="fas fa-comments fs-4 me-2 text-primary"></i>
                <span class="fs-4">UnityChat</span>
            </div>
            
            <div class="mb-3">
                <input type="search" class="form-control" placeholder="Search..." id="search-input">
            </div>

            <!-- Account Filter Dropdown -->
            <div class="mb-3">
                 <select class="form-select" id="account-filter">
                    <option value="all" selected>All Accounts</option>
                    <!-- Account options populated by JS -->
                </select>
            </div>

            <div class="list-group list-group-flush border-top flex-grow-1 overflow-auto" id="conversation-list">
                 <div class="text-center p-5 text-muted" id="sidebar-loader">Loading conversations...</div>
            </div>
        </div>

        <!-- Chat Interface -->
        <div class="flex-grow-1 d-flex flex-column" id="chat-interface">
            <!-- Welcome Screen (Default View) -->
             <div id="welcome-screen" class="d-flex h-100 flex-column align-items-center justify-content-center text-center">
                <div>
                    <i class="fas fa-comments fa-4x text-muted mb-3"></i>
                    <h4 class="mt-2">Welcome to UnityChat</h4>
                    <p class="text-muted">Select a conversation from the left to start messaging.</p>
                </div>
            </div>

            <!-- Chat View (Hidden by default) -->
            <div id="chat-view" class="d-none h-100 flex-column">
                <!-- Chat Header -->
                <div id="chat-header" class="p-3 border-bottom bg-light d-flex justify-content-between align-items-center">
                    <!-- Header content injected by JS -->
                </div>

                <!-- Messages Area -->
                <div id="messages-area" class="flex-grow-1 p-3 overflow-auto" style="background-color: #f8f9fa;">
                    <!-- Messages injected by JS -->
                </div>

                <!-- Message Composer -->
                <div id="message-composer-container" class="p-3 border-top bg-light">
                    <!-- Composer injected by JS -->
                </div>
            </div>
        </div>
    </div>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <!-- Custom JS -->
    <script src="assets/js/main.js"></script>
</body>
</html>

