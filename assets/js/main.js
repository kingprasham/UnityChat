// File: assets/js/main.js (Enhanced with Auto-sync and Performance)
// Description: Main JavaScript for UnityChat frontend with Gmail auto-sync

class UnityChat {
    constructor() {
        this.currentConversationId = null;
        this.currentAccountFilter = 'all';
        this.conversations = [];
        this.accounts = [];
        this.messages = [];
        this.searchTerm = '';
        this.syncInterval = null;
        this.isAutoSyncEnabled = true;
        this.lastSyncTime = null;
        this.filteredConversations = [];
        
        // API base URL
        this.apiBase = '/crm/api';
        
        this.initializeEventListeners();
        this.initialize();
        this.checkForGmailCallback();
        this.startAutoSync();
    }

    initializeEventListeners() {
        // Search functionality with debouncing
        const searchInput = document.getElementById('search-input');
        if (searchInput) {
            let debounceTimer;
            searchInput.addEventListener('input', (e) => {
                clearTimeout(debounceTimer);
                debounceTimer = setTimeout(() => {
                    this.searchTerm = e.target.value.toLowerCase();
                    this.filterAndDisplayConversations();
                }, 300);
            });
        }

        // Account filter
        const accountFilter = document.getElementById('account-filter');
        if (accountFilter) {
            accountFilter.addEventListener('change', (e) => {
                this.currentAccountFilter = e.target.value;
                this.refreshConversations();
            });
        }

        // Message composer
        document.addEventListener('keydown', (e) => {
            if (e.key === 'Enter' && e.ctrlKey && e.target.id === 'message-input') {
                e.preventDefault();
                this.sendMessage();
            }
        });

        // Auto-sync toggle
        document.addEventListener('click', (e) => {
            if (e.target.id === 'auto-sync-toggle') {
                this.toggleAutoSync();
            }
        });
    }

    startAutoSync() {
        if (this.syncInterval) {
            clearInterval(this.syncInterval);
        }
        
        // Auto-sync every 30 seconds
        this.syncInterval = setInterval(() => {
            if (this.isAutoSyncEnabled) {
                this.performAutoSync();
            }
        }, 30000);
    }

    async performAutoSync() {
        try {
            const gmailAccount = this.accounts.find(acc => acc.provider === 'gmail' && acc.isActive);
            if (gmailAccount) {
                await this.syncGmail(gmailAccount.id, true); // Silent sync
            }
        } catch (error) {
            console.error('Auto-sync failed:', error);
        }
    }

    toggleAutoSync() {
        this.isAutoSyncEnabled = !this.isAutoSyncEnabled;
        const button = document.getElementById('auto-sync-toggle');
        if (button) {
            if (this.isAutoSyncEnabled) {
                button.innerHTML = '<i class="fas fa-pause"></i>';
                button.className = 'btn btn-warning btn-sm';
                button.title = 'Disable Auto-sync';
                this.showSuccess('Auto-sync enabled');
            } else {
                button.innerHTML = '<i class="fas fa-play"></i>';
                button.className = 'btn btn-success btn-sm';
                button.title = 'Enable Auto-sync';
                this.showWarning('Auto-sync disabled');
            }
        }
    }

    checkForGmailCallback() {
        const urlParams = new URLSearchParams(window.location.search);
        
        if (urlParams.has('gmail_connected')) {
            const synced = urlParams.get('synced') || 0;
            const conversations = urlParams.get('conversations') || 0;
            
            if (urlParams.has('sync_error')) {
                this.showWarning(`Gmail account connected but sync failed. Try manual sync.`);
            } else {
                this.showSuccess(`Gmail connected successfully! Synced ${synced} messages and ${conversations} conversations.`);
            }
            
            // Clean up URL
            window.history.replaceState({}, document.title, window.location.pathname);
            
            // Refresh data
            this.initialize();
        } else if (urlParams.has('error')) {
            const error = urlParams.get('error');
            this.showError(`Gmail connection failed: ${error}`);
            window.history.replaceState({}, document.title, window.location.pathname);
        }
    }

    async initialize() {
        try {
            this.showLoader('sidebar-loader');
            await this.refreshAccounts();
            await this.refreshConversations();
            this.hideLoader('sidebar-loader');
            this.addGmailConnectButton();
            this.addAutoSyncControls();
        } catch (error) {
            console.error('Initialization error:', error);
            this.showError('Failed to initialize application');
            this.hideLoader('sidebar-loader');
        }
    }

    addAutoSyncControls() {
        const sidebar = document.getElementById('conversation-sidebar');
        const existingControls = document.getElementById('sync-controls');
        
        if (!existingControls) {
            const controlsContainer = document.createElement('div');
            controlsContainer.id = 'sync-controls';
            controlsContainer.className = 'mb-3 d-flex gap-2 align-items-center';
            controlsContainer.innerHTML = `
                <small class="text-muted flex-grow-1">
                    Auto-sync: 
                    <span id="last-sync">${this.lastSyncTime ? new Date(this.lastSyncTime).toLocaleTimeString() : 'Never'}</span>
                </small>
                <button class="btn btn-warning btn-sm" id="auto-sync-toggle" title="Disable Auto-sync">
                    <i class="fas fa-pause"></i>
                </button>
            `;
            
            // Insert after Gmail connect button
            const gmailButton = document.getElementById('gmail-connect-btn')?.parentNode;
            if (gmailButton) {
                gmailButton.parentNode.insertBefore(controlsContainer, gmailButton.nextSibling);
            }
        }
    }

    addGmailConnectButton() {
        const sidebar = document.getElementById('conversation-sidebar');
        const existingButton = document.getElementById('gmail-connect-btn');
        
        if (!existingButton) {
            const buttonContainer = document.createElement('div');
            buttonContainer.className = 'mb-3';
            buttonContainer.innerHTML = `
                <button class="btn btn-outline-primary btn-sm w-100" id="gmail-connect-btn">
                    <i class="fab fa-google me-2"></i>Connect Gmail
                </button>
            `;
            
            // Insert after account filter
            const accountFilter = document.getElementById('account-filter').parentNode;
            accountFilter.parentNode.insertBefore(buttonContainer, accountFilter.nextSibling);
            
            document.getElementById('gmail-connect-btn').addEventListener('click', () => {
                this.connectGmail();
            });
        }
        
        // Check if Gmail is already connected
        const gmailAccount = this.accounts.find(acc => acc.provider === 'gmail' && acc.isActive);
        if (gmailAccount) {
            const button = document.getElementById('gmail-connect-btn');
            if (button) {
                button.innerHTML = `
                    <i class="fab fa-google me-2"></i>Manual Sync
                `;
                button.className = 'btn btn-success btn-sm w-100';
                button.onclick = () => this.syncGmail(gmailAccount.id, false);
            }
        }
    }

    async connectGmail() {
        try {
            const response = await this.fetchData('gmail_connect.php', {
                method: 'POST'
            });
            
            if (response.success) {
                window.location.href = response.authUrl;
            } else {
                throw new Error(response.error || 'Failed to initiate Gmail connection');
            }
        } catch (error) {
            console.error('Gmail connection error:', error);
            this.showError('Failed to connect Gmail: ' + error.message);
        }
    }

    async syncGmail(accountId, silent = false) {
        try {
            const button = document.getElementById('gmail-connect-btn');
            
            if (!silent && button) {
                const originalContent = button.innerHTML;
                button.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Syncing...';
                button.disabled = true;
            }
            
            const response = await this.fetchData('gmail_sync.php', {
                method: 'POST',
                body: JSON.stringify({ accountId: accountId })
            });
            
            if (response.success) {
                this.lastSyncTime = new Date();
                const lastSyncEl = document.getElementById('last-sync');
                if (lastSyncEl) {
                    lastSyncEl.textContent = this.lastSyncTime.toLocaleTimeString();
                }
                
                if (!silent) {
                    this.showSuccess(`Synced ${response.syncedMessages} new messages and ${response.newConversations} conversations`);
                }
                
                await this.refreshConversations();
                
                // If viewing a conversation, refresh it
                if (this.currentConversationId) {
                    await this.loadMessages(this.currentConversationId, true);
                }
            } else if (response.needsReauth) {
                this.showWarning('Gmail authentication expired. Please reconnect your account.');
                if (button) {
                    button.innerHTML = '<i class="fab fa-google me-2"></i>Reconnect Gmail';
                    button.onclick = () => this.connectGmail();
                }
            } else {
                throw new Error(response.error || 'Sync failed');
            }
            
        } catch (error) {
            console.error('Gmail sync error:', error);
            if (!silent) {
                this.showError('Gmail sync failed: ' + error.message);
            }
        } finally {
            const button = document.getElementById('gmail-connect-btn');
            if (button && button.disabled) {
                button.disabled = false;
                this.addGmailConnectButton(); // Restore button state
            }
        }
    }

    async fetchData(endpoint, options = {}) {
        const url = `${this.apiBase}/${endpoint}`;
        
        const defaultOptions = {
            headers: {
                'Content-Type': 'application/json',
            }
        };

        const finalOptions = { ...defaultOptions, ...options };

        try {
            const response = await fetch(url, finalOptions);
            
            if (!response.ok) {
                throw new Error(`HTTP error! status: ${response.status}`);
            }

            const data = await response.json();
            return data;
        } catch (error) {
            console.error(`API Error for ${endpoint}:`, error);
            throw error;
        }
    }

    async refreshAccounts() {
        try {
            const accounts = await this.fetchData('get_accounts.php');
            this.accounts = accounts;
            this.updateAccountFilter();
        } catch (error) {
            console.error('Failed to fetch accounts:', error);
            this.showError('Failed to load accounts');
        }
    }

    async refreshConversations() {
        try {
            const endpoint = this.currentAccountFilter === 'all' 
                ? 'get_conversations.php' 
                : `get_conversations.php?accountId=${this.currentAccountFilter}`;
            
            const conversations = await this.fetchData(endpoint);
            
            // Sort by timestamp (most recent first)
            conversations.sort((a, b) => new Date(b.timestamp) - new Date(a.timestamp));
            
            this.conversations = conversations;
            this.filteredConversations = [...conversations];
            this.filterAndDisplayConversations();
        } catch (error) {
            console.error('Failed to fetch conversations:', error);
            this.showError('Failed to load conversations');
        }
    }

    filterAndDisplayConversations() {
        if (!this.searchTerm) {
            this.filteredConversations = [...this.conversations];
        } else {
            this.filteredConversations = this.conversations.filter(conversation => {
                const contactName = conversation.contactName.toLowerCase();
                const lastMessage = (conversation.lastMessage || '').toLowerCase();
                const contactId = conversation.contactIdentifier.toLowerCase();
                
                return contactName.includes(this.searchTerm) || 
                       lastMessage.includes(this.searchTerm) || 
                       contactId.includes(this.searchTerm);
            });
        }
        this.updateConversationsList();
    }

    async loadMessages(conversationId, silent = false) {
        if (!conversationId) return;

        try {
            if (!silent) {
                this.showLoader('messages-area');
            }
            
            const response = await this.fetchData(`get_messages.php?conversationId=${conversationId}`);
            
            if (response.success) {
                this.messages = response.messages;
                this.currentConversationId = conversationId;
                
                if (!silent) {
                    this.showChatView(response.conversation);
                }
                
                this.renderMessages();
                this.markAsRead(conversationId);
            } else {
                throw new Error(response.error || 'Failed to load messages');
            }
        } catch (error) {
            console.error('Failed to load messages:', error);
            if (!silent) {
                this.showError('Failed to load messages');
            }
        } finally {
            if (!silent) {
                this.hideLoader('messages-area');
            }
        }
    }

    async sendMessage() {
        const composer = document.getElementById('message-input');
        if (!composer || !this.currentConversationId) return;

        const content = composer.value.trim();
        if (!content) return;

        const sendButton = document.querySelector('#message-composer-container button');
        const originalContent = sendButton.innerHTML;

        try {
            sendButton.innerHTML = '<i class="fas fa-spinner fa-spin"></i>';
            sendButton.disabled = true;
            composer.disabled = true;

            const response = await this.fetchData('send_message.php', {
                method: 'POST',
                body: JSON.stringify({
                    conversationId: this.currentConversationId,
                    content: content
                })
            });

            if (response.success) {
                composer.value = '';
                
                const newMessage = {
                    id: response.messageId,
                    content: content,
                    timestamp: response.timestamp,
                    isOutgoing: true,
                    isRead: true,
                    status: response.status,
                    platform: response.gmailSent ? 'gmail' : 'local'
                };
                
                this.messages.push(newMessage);
                this.renderMessages();
                this.refreshConversations();
                
                if (response.gmailSent) {
                    this.showSuccess('Message sent via Gmail successfully');
                } else if (response.status === 'failed') {
                    this.showWarning('Message saved locally but failed to send via Gmail');
                } else {
                    this.showSuccess('Message sent successfully');
                }
            } else {
                throw new Error(response.error || 'Failed to send message');
            }
        } catch (error) {
            console.error('Failed to send message:', error);
            this.showError('Failed to send message');
        } finally {
            sendButton.innerHTML = originalContent;
            sendButton.disabled = false;
            composer.disabled = false;
            composer.focus();
        }
    }

    async markAsRead(conversationId) {
        try {
            await this.fetchData('mark_read.php', {
                method: 'POST',
                body: JSON.stringify({
                    conversationId: conversationId
                })
            });
        } catch (error) {
            console.error('Failed to mark as read:', error);
        }
    }

    updateAccountFilter() {
        const filterSelect = document.getElementById('account-filter');
        if (!filterSelect) return;

        filterSelect.innerHTML = '<option value="all">All Accounts</option>';

        this.accounts.forEach(account => {
            if (account.isActive) {
                const option = document.createElement('option');
                option.value = account.id;
                option.textContent = `${account.provider} - ${account.accountIdentifier}`;
                filterSelect.appendChild(option);
            }
        });
    }

    updateConversationsList() {
        const conversationsList = document.getElementById('conversation-list');
        if (!conversationsList) return;

        if (this.filteredConversations.length === 0) {
            const message = this.searchTerm ? 'No conversations match your search' : 'No conversations found';
            conversationsList.innerHTML = `<div class="text-center p-5 text-muted">${message}</div>`;
            return;
        }

        conversationsList.innerHTML = '';

        this.filteredConversations.forEach(conversation => {
            const conversationItem = this.createConversationItem(conversation);
            conversationsList.appendChild(conversationItem);
        });
    }

    createConversationItem(conversation) {
        const item = document.createElement('div');
        item.className = 'list-group-item list-group-item-action d-flex justify-content-between align-items-start conversation-item';
        item.style.cursor = 'pointer';
        
        if (conversation.id === this.currentConversationId) {
            item.classList.add('active');
        }

        const timeAgo = this.getTimeAgo(conversation.timestamp);
        const platformIcon = this.getPlatformIcon(conversation.platform);
        const unreadBadge = conversation.unreadCount > 0 
            ? `<span class="badge bg-primary rounded-pill">${conversation.unreadCount}</span>` 
            : '';

        // Truncate last message for better display
        const lastMessage = conversation.lastMessage ? 
            (conversation.lastMessage.length > 50 ? 
                conversation.lastMessage.substring(0, 50) + '...' : 
                conversation.lastMessage) : 
            'No messages';

        item.innerHTML = `
            <div class="ms-2 me-auto">
                <div class="d-flex align-items-center mb-1">
                    <i class="${platformIcon} me-2 text-muted"></i>
                    <div class="fw-bold text-truncate" style="max-width: 180px;" title="${this.escapeHtml(conversation.contactName)}">
                        ${this.escapeHtml(conversation.contactName)}
                    </div>
                </div>
                <p class="mb-1 text-muted small text-truncate" title="${this.escapeHtml(conversation.lastMessage || 'No messages')}">
                    ${this.escapeHtml(lastMessage)}
                </p>
                <small class="text-muted">${timeAgo}</small>
            </div>
            ${unreadBadge}
        `;

        item.addEventListener('click', () => {
            document.querySelectorAll('#conversation-list .list-group-item').forEach(el => {
                el.classList.remove('active');
            });
            item.classList.add('active');
            this.loadMessages(conversation.id);
        });

        return item;
    }

    showChatView(conversation) {
        const welcomeScreen = document.getElementById('welcome-screen');
        const chatView = document.getElementById('chat-view');
        const chatHeader = document.getElementById('chat-header');

        if (welcomeScreen) welcomeScreen.classList.add('d-none');
        if (chatView) chatView.classList.remove('d-none');

        if (chatHeader && conversation) {
            const platformIcon = this.getPlatformIcon(conversation.platform);
            chatHeader.innerHTML = `
                <div class="d-flex align-items-center">
                    <i class="${platformIcon} me-2"></i>
                    <div>
                        <h6 class="mb-0">${this.escapeHtml(conversation.contact_name)}</h6>
                        <small class="text-muted">${conversation.platform} • ${conversation.account_identifier}</small>
                    </div>
                </div>
                <div class="d-flex gap-2">
                    <button class="btn btn-sm btn-outline-primary" onclick="unityChat.refreshConversations()" title="Refresh">
                        <i class="fas fa-sync-alt"></i>
                    </button>
                </div>
            `;
        }

        this.renderMessageComposer();
    }

    renderMessages() {
        const messagesArea = document.getElementById('messages-area');
        if (!messagesArea) return;

        if (this.messages.length === 0) {
            messagesArea.innerHTML = '<div class="text-center p-5 text-muted">No messages in this conversation</div>';
            return;
        }

        messagesArea.innerHTML = '';

        this.messages.forEach((message, index) => {
            const messageElement = this.createMessageElement(message, index);
            messagesArea.appendChild(messageElement);
        });

        // Scroll to bottom
        messagesArea.scrollTop = messagesArea.scrollHeight;
    }

    createMessageElement(message, index) {
        const messageDiv = document.createElement('div');
        const isOutgoing = message.isOutgoing;
        
        messageDiv.className = `mb-3 d-flex ${isOutgoing ? 'justify-content-end' : 'justify-content-start'}`;

        const messageTime = new Date(message.timestamp);
        const timeFormatted = messageTime.toLocaleTimeString([], {
            hour: '2-digit',
            minute: '2-digit'
        });
        
        const dateFormatted = messageTime.toLocaleDateString();
        const isToday = new Date().toDateString() === messageTime.toDateString();
        const displayTime = isToday ? timeFormatted : `${dateFormatted} ${timeFormatted}`;

        const statusIcon = this.getStatusIcon(message.status, isOutgoing);

        // Format message content (preserve line breaks, make links clickable)
        const formattedContent = this.formatMessageContent(message.content);

        messageDiv.innerHTML = `
            <div class="message ${isOutgoing ? 'message-outgoing' : 'message-incoming'}" 
                 style="max-width: 70%; padding: 12px 16px; border-radius: 18px; 
                        ${isOutgoing 
                            ? 'background: linear-gradient(135deg, #007bff, #0056b3); color: white; box-shadow: 0 2px 8px rgba(0,123,255,0.3);' 
                            : 'background-color: #f8f9fa; border: 1px solid #dee2e6; box-shadow: 0 1px 3px rgba(0,0,0,0.1);'
                        }">
                <div class="message-content mb-2" style="word-wrap: break-word; line-height: 1.4;">
                    ${formattedContent}
                </div>
                <div class="message-meta d-flex align-items-center justify-content-between" 
                     style="font-size: 0.7rem; opacity: 0.8;">
                    <span title="${messageTime.toLocaleString()}">${displayTime}</span>
                    ${isOutgoing ? `<i class="${statusIcon}" title="${message.status}" style="margin-left: 8px;"></i>` : ''}
                </div>
            </div>
        `;

        return messageDiv;
    }

    formatMessageContent(content) {
        if (!content) return '';
        
        // Escape HTML first
        let formatted = this.escapeHtml(content);
        
        // Convert line breaks to <br>
        formatted = formatted.replace(/\n/g, '<br>');
        
        // Make URLs clickable
        const urlRegex = /(https?:\/\/[^\s]+)/g;
        formatted = formatted.replace(urlRegex, '<a href="$1" target="_blank" rel="noopener noreferrer" style="color: inherit; text-decoration: underline;">$1</a>');
        
        // Make email addresses clickable
        const emailRegex = /([a-zA-Z0-9._-]+@[a-zA-Z0-9._-]+\.[a-zA-Z0-9_-]+)/g;
        formatted = formatted.replace(emailRegex, '<a href="mailto:$1" style="color: inherit; text-decoration: underline;">$1</a>');
        
        return formatted;
    }

    renderMessageComposer() {
        const composerContainer = document.getElementById('message-composer-container');
        if (!composerContainer) return;

        composerContainer.innerHTML = `
            <div class="d-flex gap-2 align-items-end">
                <div class="flex-grow-1">
                    <textarea class="form-control" 
                             id="message-input" 
                             placeholder="Type a message... (Ctrl+Enter to send)"
                             rows="1"
                             style="resize: none; min-height: 40px; max-height: 120px; border-radius: 20px; padding: 10px 15px;"></textarea>
                </div>
                <button class="btn btn-primary" onclick="unityChat.sendMessage()" style="height: 40px; border-radius: 20px; padding: 0 15px;">
                    <i class="fas fa-paper-plane"></i>
                </button>
            </div>
        `;

        const input = document.getElementById('message-input');
        if (input) {
            input.focus();
            
            input.addEventListener('input', function() {
                this.style.height = 'auto';
                this.style.height = Math.min(this.scrollHeight, 120) + 'px';
            });
            
            input.addEventListener('keydown', (e) => {
                if (e.key === 'Enter' && !e.shiftKey) {
                    e.preventDefault();
                    this.sendMessage();
                }
            });
        }
    }

    getPlatformIcon(platform) {
        const icons = {
            'gmail': 'fas fa-envelope',
            'whatsapp': 'fab fa-whatsapp',
            'telegram': 'fab fa-telegram',
            'slack': 'fab fa-slack'
        };
        return icons[platform] || 'fas fa-comment';
    }

    getStatusIcon(status, isOutgoing) {
        if (!isOutgoing) return '';
        
        const icons = {
            'sending': 'fas fa-clock',
            'sent': 'fas fa-check',
            'delivered': 'fas fa-check-double',
            'read': 'fas fa-check-double text-info',
            'failed': 'fas fa-exclamation-triangle text-danger'
        };
        return icons[status] || 'fas fa-check';
    }

    getTimeAgo(timestamp) {
        if (!timestamp) return '';
        
        const now = new Date();
        const messageTime = new Date(timestamp);
        const diffMs = now - messageTime;
        const diffMins = Math.floor(diffMs / (1000 * 60));
        const diffHours = Math.floor(diffMs / (1000 * 60 * 60));
        const diffDays = Math.floor(diffMs / (1000 * 60 * 60 * 24));

        if (diffMins < 1) return 'Just now';
        if (diffMins < 60) return `${diffMins}m`;
        if (diffHours < 24) return `${diffHours}h`;
        if (diffDays < 7) return `${diffDays}d`;
        
        return messageTime.toLocaleDateString([], { month: 'short', day: 'numeric' });
    }

    escapeHtml(text) {
        const div = document.createElement('div');
        div.textContent = text;
        return div.innerHTML;
    }

    showLoader(elementId) {
        const element = document.getElementById(elementId);
        if (element) {
            element.innerHTML = '<div class="text-center p-3"><i class="fas fa-spinner fa-spin"></i> Loading...</div>';
        }
    }

    hideLoader(elementId) {
        const element = document.getElementById(elementId);
        if (element && element.innerHTML.includes('fa-spinner')) {
            element.innerHTML = '';
        }
    }

    showSuccess(message) {
        this.showToast(message, 'success');
    }

    showError(message) {
        this.showToast(message, 'danger');
    }

    showWarning(message) {
        this.showToast(message, 'warning');
    }

    showToast(message, type = 'info') {
        let toastContainer = document.querySelector('.toast-container');
        if (!toastContainer) {
            toastContainer = document.createElement('div');
            toastContainer.className = 'toast-container position-fixed bottom-0 end-0 p-3';
            document.body.appendChild(toastContainer);
        }

        const toastId = 'toast-' + Date.now();
        const toast = document.createElement('div');
        toast.id = toastId;
        toast.className = `toast align-items-center text-white bg-${type} border-0`;
        toast.setAttribute('role', 'alert');
        
        toast.innerHTML = `
            <div class="d-flex">
                <div class="toast-body">${message}</div>
                <button type="button" class="btn-close btn-close-white me-2 m-auto" 
                        data-bs-dismiss="toast"></button>
            </div>
        `;

        toastContainer.appendChild(toast);

        const bsToast = new bootstrap.Toast(toast, { delay: 4000 });
        bsToast.show();

        toast.addEventListener('hidden.bs.toast', () => {
            toast.remove();
        });
    }
}

// Initialize the application
let unityChat;
document.addEventListener('DOMContentLoaded', function() {
    unityChat = new UnityChat();
});