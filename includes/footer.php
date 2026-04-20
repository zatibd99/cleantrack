    </main> <!-- Close main content from header -->

    <!-- Chat Button -->
    <div class="chat-button" onclick="toggleChat()">
        <i class="fas fa-headset"></i>
        <span class="chat-badge">1</span>
    </div>

    <!-- Chat Box -->
    <div class="chat-box" id="chatBox">
        <div class="chat-header">
            <div>
                <i class="fas fa-headset"></i>
                <h4>Customer Support</h4>
            </div>
            <button onclick="toggleChat()"><i class="fas fa-times"></i></button>
        </div>
        
        <div class="chat-messages" id="chatMessages">
            <div class="message received">
                <div class="message-content">
                    <p>👋 Hi! How can we help you today?</p>
                    <span class="message-time">Just now</span>
                </div>
            </div>
        </div>
        
        <div class="chat-input">
            <input type="text" id="chatInput" placeholder="Type your message..." onkeypress="handleKeyPress(event)">
            <button onclick="sendMessage()"><i class="fas fa-paper-plane"></i></button>
        </div>
    </div>

    <!-- Footer -->
    <footer class="dashboard-footer">
        <div class="footer-content">
            <div class="footer-copyright">
                <p>© <?php echo date('Y'); ?> CleanTrack. All rights reserved.</p>
            </div>
        </div>
    </footer>

    <style>
        /* ============================================ */
        /* CHAT BUTTON & BOX - RESPONSIVE */
        /* ============================================ */
        
        .chat-button {
            position: fixed;
            bottom: 25px;
            right: 25px;
            width: 55px;
            height: 55px;
            background: #00A651;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            box-shadow: 0 5px 20px rgba(0,166,81,0.3);
            transition: all 0.3s;
            z-index: 1000;
        }

        .chat-button:hover {
            transform: scale(1.1);
            background: #0088c7;
        }

        .chat-button i {
            color: white;
            font-size: 1.6rem;
        }

        .chat-badge {
            position: absolute;
            top: -5px;
            right: -5px;
            background: #ef4444;
            color: white;
            font-size: 0.65rem;
            font-weight: bold;
            padding: 0.2rem 0.45rem;
            border-radius: 20px;
            min-width: 20px;
            text-align: center;
            border: 2px solid white;
        }

        /* Chat Box */
        .chat-box {
            position: fixed;
            bottom: 90px;
            right: 25px;
            width: 360px;
            height: 500px;
            background: white;
            border-radius: 20px;
            box-shadow: 0 10px 40px rgba(0,0,0,0.2);
            display: none;
            flex-direction: column;
            overflow: hidden;
            z-index: 1000;
            border: 1px solid #e2e8f0;
        }

        .chat-box.show {
            display: flex;
            animation: slideUp 0.3s ease;
        }

        @keyframes slideUp {
            from {
                opacity: 0;
                transform: translateY(20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .chat-header {
            background: #00A651;
            color: white;
            padding: 1rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .chat-header div {
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .chat-header i {
            font-size: 1.3rem;
        }

        .chat-header h4 {
            color: white;
            margin: 0;
            font-size: 1rem;
            font-weight: 600;
        }

        .chat-header button {
            background: none;
            border: none;
            color: white;
            cursor: pointer;
            font-size: 1.2rem;
            opacity: 0.8;
            transition: opacity 0.3s;
        }

        .chat-header button:hover {
            opacity: 1;
        }

        .chat-messages {
            flex: 1;
            padding: 1rem;
            overflow-y: auto;
            background: #f8fafc;
        }

        .message {
            margin-bottom: 1rem;
            display: flex;
        }

        .message.received {
            justify-content: flex-start;
        }

        .message.sent {
            justify-content: flex-end;
        }

        .message-content {
            max-width: 80%;
            padding: 0.7rem 1rem;
            border-radius: 15px;
            position: relative;
        }

        .message.received .message-content {
            background: white;
            border: 1px solid #e2e8f0;
            border-bottom-left-radius: 5px;
        }

        .message.sent .message-content {
            background: #00A651;
            color: white;
            border-bottom-right-radius: 5px;
        }

        .message-content p {
            margin: 0;
            font-size: 0.85rem;
            line-height: 1.4;
        }

        .message-time {
            font-size: 0.6rem;
            opacity: 0.7;
            display: block;
            margin-top: 5px;
        }

        .message.sent .message-time {
            color: rgba(255,255,255,0.8);
        }

        .chat-input {
            padding: 0.8rem;
            background: white;
            border-top: 1px solid #e2e8f0;
            display: flex;
            gap: 8px;
        }

        .chat-input input {
            flex: 1;
            padding: 0.7rem 1rem;
            border: 1px solid #e2e8f0;
            border-radius: 40px;
            outline: none;
            font-size: 0.85rem;
            transition: border-color 0.3s;
            font-family: 'Inter', sans-serif;
        }

        .chat-input input:focus {
            border-color: #00A651;
        }

        .chat-input button {
            width: 42px;
            height: 42px;
            background: #00A651;
            border: none;
            border-radius: 50%;
            color: white;
            cursor: pointer;
            transition: all 0.3s;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .chat-input button:hover {
            background: #0088c7;
            transform: scale(1.05);
        }

        .chat-input button i {
            font-size: 1rem;
        }

        /* Quick Replies */
        .quick-replies {
            display: flex;
            flex-wrap: wrap;
            gap: 0.5rem;
            margin-top: 0.5rem;
        }

        .quick-reply {
            background: #f1f5f9;
            border: 1px solid #e2e8f0;
            border-radius: 20px;
            padding: 0.4rem 0.9rem;
            font-size: 0.75rem;
            cursor: pointer;
            transition: all 0.3s;
        }

        .quick-reply:hover {
            background: #00A651;
            color: white;
            border-color: #00A651;
        }

        /* ============================================ */
        /* FOOTER - RESPONSIVE */
        /* ============================================ */
        
        .dashboard-footer {
            background: white;
            padding: 1.2rem 0;
            border-top: 1px solid #e2e8f0;
            margin-top: auto;
            text-align: center;
        }

        .footer-content {
            max-width: 1400px;
            margin: 0 auto;
            padding: 0 2rem;
        }

        .footer-copyright p {
            margin: 0;
            color: #64748b;
            font-size: 0.85rem;
            font-weight: 400;
            letter-spacing: 0.3px;
        }

        /* ============================================ */
        /* RESPONSIVE BREAKPOINTS */
        /* ============================================ */

        /* Tablet */
        @media (max-width: 768px) {
            .chat-button {
                bottom: 20px;
                right: 20px;
                width: 50px;
                height: 50px;
            }
            
            .chat-button i {
                font-size: 1.4rem;
            }
            
            .chat-box {
                width: 85%;
                right: 7.5%;
                height: 60vh;
                bottom: 80px;
            }
            
            .chat-header {
                padding: 0.8rem;
            }
            
            .chat-header i {
                font-size: 1.1rem;
            }
            
            .chat-header h4 {
                font-size: 0.9rem;
            }
            
            .chat-messages {
                padding: 0.8rem;
            }
            
            .message-content {
                max-width: 85%;
                padding: 0.6rem 0.9rem;
            }
            
            .message-content p {
                font-size: 0.8rem;
            }
            
            .chat-input {
                padding: 0.7rem;
            }
            
            .chat-input input {
                padding: 0.6rem 0.9rem;
                font-size: 0.8rem;
            }
            
            .chat-input button {
                width: 38px;
                height: 38px;
            }
            
            .dashboard-footer {
                padding: 1rem 0;
            }
            
            .footer-content {
                padding: 0 1rem;
            }
            
            .footer-copyright p {
                font-size: 0.75rem;
            }
        }

        /* Mobile Landscape */
        @media (max-width: 480px) {
            .chat-button {
                bottom: 15px;
                right: 15px;
                width: 48px;
                height: 48px;
            }
            
            .chat-button i {
                font-size: 1.3rem;
            }
            
            .chat-badge {
                font-size: 0.55rem;
                padding: 0.15rem 0.35rem;
                min-width: 18px;
                top: -4px;
                right: -4px;
            }
            
            .chat-box {
                width: 92%;
                right: 4%;
                height: 55vh;
                bottom: 70px;
                border-radius: 16px;
            }
            
            .chat-header {
                padding: 0.7rem;
            }
            
            .chat-header i {
                font-size: 1rem;
            }
            
            .chat-header h4 {
                font-size: 0.85rem;
            }
            
            .chat-header button {
                font-size: 1rem;
            }
            
            .chat-messages {
                padding: 0.7rem;
            }
            
            .message {
                margin-bottom: 0.7rem;
            }
            
            .message-content {
                max-width: 90%;
                padding: 0.5rem 0.8rem;
            }
            
            .message-content p {
                font-size: 0.75rem;
            }
            
            .message-time {
                font-size: 0.55rem;
                margin-top: 3px;
            }
            
            .chat-input {
                padding: 0.6rem;
                gap: 6px;
            }
            
            .chat-input input {
                padding: 0.5rem 0.8rem;
                font-size: 0.75rem;
            }
            
            .chat-input button {
                width: 36px;
                height: 36px;
            }
            
            .chat-input button i {
                font-size: 0.9rem;
            }
            
            .quick-reply {
                padding: 0.3rem 0.7rem;
                font-size: 0.65rem;
            }
            
            .dashboard-footer {
                padding: 0.8rem 0;
            }
            
            .footer-copyright p {
                font-size: 0.7rem;
            }
        }

        /* Small Mobile */
        @media (max-width: 380px) {
            .chat-button {
                width: 44px;
                height: 44px;
                bottom: 12px;
                right: 12px;
            }
            
            .chat-button i {
                font-size: 1.2rem;
            }
            
            .chat-box {
                width: 95%;
                right: 2.5%;
                height: 50vh;
                bottom: 65px;
            }
            
            .message-content {
                padding: 0.45rem 0.7rem;
            }
            
            .message-content p {
                font-size: 0.7rem;
            }
            
            .chat-input input {
                padding: 0.45rem 0.7rem;
                font-size: 0.7rem;
            }
            
            .chat-input button {
                width: 34px;
                height: 34px;
            }
            
            .footer-copyright p {
                font-size: 0.65rem;
            }
        }

        /* Desktop Large */
        @media (min-width: 1200px) {
            .chat-button {
                bottom: 30px;
                right: 30px;
                width: 60px;
                height: 60px;
            }
            
            .chat-button i {
                font-size: 1.8rem;
            }
            
            .chat-box {
                width: 400px;
                height: 550px;
                bottom: 100px;
                right: 30px;
            }
            
            .dashboard-footer {
                padding: 1.5rem 0;
            }
            
            .footer-copyright p {
                font-size: 0.9rem;
            }
        }

        /* Dark mode support for footer and chat */
        body.dark-mode .chat-box {
            background: #2d2d2d;
            border-color: #404040;
        }
        
        body.dark-mode .chat-header {
            background: #00A651;
        }
        
        body.dark-mode .chat-messages {
            background: #1a1a1a;
        }
        
        body.dark-mode .message.received .message-content {
            background: #2d2d2d;
            border-color: #404040;
            color: #e0e0e0;
        }
        
        body.dark-mode .chat-input {
            background: #2d2d2d;
            border-top-color: #404040;
        }
        
        body.dark-mode .chat-input input {
            background: #404040;
            border-color: #555;
            color: #e0e0e0;
        }
        
        body.dark-mode .dashboard-footer {
            background: #2d2d2d;
            border-top-color: #404040;
        }
        
        body.dark-mode .footer-copyright p {
            color: #94a3b8;
        }
    </style>

    <script>
        let chatOpen = false;

        function toggleChat() {
            const chatBox = document.getElementById('chatBox');
            chatBox.classList.toggle('show');
            chatOpen = chatBox.classList.contains('show');
            
            // Hide badge when chat opens
            if (chatOpen) {
                const badge = document.querySelector('.chat-badge');
                if (badge) badge.style.display = 'none';
            } else {
                const badge = document.querySelector('.chat-badge');
                if (badge) badge.style.display = 'block';
            }
        }

        function sendMessage() {
            const input = document.getElementById('chatInput');
            const message = input.value.trim();
            
            if (message === '') return;
            
            // Add user message
            addMessage(message, 'sent');
            input.value = '';
            
            // Simulate typing indicator
            setTimeout(() => {
                showTypingIndicator();
            }, 500);
            
            // Simulate reply after 2 seconds
            setTimeout(() => {
                hideTypingIndicator();
                autoReply(message);
            }, 3000);
        }

        function addMessage(text, type) {
            const messages = document.getElementById('chatMessages');
            const messageDiv = document.createElement('div');
            messageDiv.className = `message ${type}`;
            
            const time = new Date().toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' });
            
            // Escape HTML to prevent XSS
            const escapedText = text.replace(/[&<>]/g, function(m) {
                if (m === '&') return '&amp;';
                if (m === '<') return '&lt;';
                if (m === '>') return '&gt;';
                return m;
            });
            
            messageDiv.innerHTML = `
                <div class="message-content">
                    <p>${escapedText}</p>
                    <span class="message-time">${time}</span>
                </div>
            `;
            
            messages.appendChild(messageDiv);
            messages.scrollTop = messages.scrollHeight;
        }

        function showTypingIndicator() {
            const messages = document.getElementById('chatMessages');
            const typingDiv = document.createElement('div');
            typingDiv.className = 'message received';
            typingDiv.id = 'typingIndicator';
            typingDiv.innerHTML = `
                <div class="message-content">
                    <p><i class="fas fa-circle" style="font-size: 0.35rem; margin: 0 1px;"></i>
                       <i class="fas fa-circle" style="font-size: 0.35rem; margin: 0 1px;"></i>
                       <i class="fas fa-circle" style="font-size: 0.35rem; margin: 0 1px;"></i>
                    </p>
                </div>
            `;
            messages.appendChild(typingDiv);
            messages.scrollTop = messages.scrollHeight;
        }

        function hideTypingIndicator() {
            const typing = document.getElementById('typingIndicator');
            if (typing) typing.remove();
        }

        function autoReply(userMessage) {
            const lowerMessage = userMessage.toLowerCase();
            let reply = '';
            
            if (lowerMessage.includes('hello') || lowerMessage.includes('hi') || lowerMessage.includes('halo')) {
                reply = 'Hello! How can I assist you today?';
            } else if (lowerMessage.includes('complaint') || lowerMessage.includes('report') || lowerMessage.includes('aduan')) {
                reply = 'To report an issue, go to the "Report" section in your dashboard. You can submit complaints with photos and location.';
            } else if (lowerMessage.includes('schedule') || lowerMessage.includes('jadual')) {
                reply = 'You can check your waste collection schedule in the "Schedule" section. Collection days vary by area.';
            } else if (lowerMessage.includes('track') || lowerMessage.includes('where')) {
                reply = 'You can track your complaint status and live contractor location in your dashboard when a job is in progress.';
            } else if (lowerMessage.includes('thank') || lowerMessage.includes('terima kasih')) {
                reply = "You're welcome! Let us know if you need anything else. 😊";
            } else if (lowerMessage.includes('contractor') || lowerMessage.includes('worker')) {
                reply = 'Contractors are assigned to jobs based on your area. You can see their details when they start your job.';
            } else {
                reply = 'Thank you for your message. Our support team will get back to you soon. For urgent issues, please call 03-1234 5678.';
            }
            
            addMessage(reply, 'received');
            
            if (lowerMessage.includes('hello') || lowerMessage.includes('hi')) {
                showQuickReplies();
            }
        }

        function showQuickReplies() {
            const messages = document.getElementById('chatMessages');
            const quickDiv = document.createElement('div');
            quickDiv.className = 'message received';
            quickDiv.innerHTML = `
                <div class="message-content">
                    <p>Quick questions:</p>
                    <div class="quick-replies">
                        <span class="quick-reply" onclick="quickReply('How to report complaint?')">📝 Report issue</span>
                        <span class="quick-reply" onclick="quickReply('When is my collection?')">📅 Collection schedule</span>
                        <span class="quick-reply" onclick="quickReply('Track my complaint')">📍 Track status</span>
                    </div>
                </div>
            `;
            messages.appendChild(quickDiv);
            messages.scrollTop = messages.scrollHeight;
        }

        function quickReply(text) {
            addMessage(text, 'sent');
            setTimeout(() => {
                autoReply(text);
            }, 1000);
        }

        function handleKeyPress(event) {
            if (event.key === 'Enter') {
                sendMessage();
            }
        }

        // Close chat when clicking outside
        document.addEventListener('click', function(event) {
            const chatBox = document.getElementById('chatBox');
            const chatButton = document.querySelector('.chat-button');
            
            if (chatOpen && chatBox && chatButton && !chatBox.contains(event.target) && !chatButton.contains(event.target)) {
                chatBox.classList.remove('show');
                chatOpen = false;
            }
        });

        // Close chat with Escape key
        document.addEventListener('keydown', function(event) {
            if (event.key === 'Escape' && chatOpen) {
                toggleChat();
            }
        });
    </script>

    <!-- Include any page-specific scripts -->
    <?php if (isset($scripts)): ?>
        <?php foreach($scripts as $script): ?>
            <script src="<?php echo $script; ?>"></script>
        <?php endforeach; ?>
    <?php endif; ?>

</body>
</html>