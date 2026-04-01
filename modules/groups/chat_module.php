<?php
// Chat Module - Included in view_group.php
// $group_id and $user_id should be defined in parent file

// Get recent messages
$stmt = $conn->prepare("
    SELECT m.*, u.name as user_name
    FROM messages m
    INNER JOIN users u ON m.user_id = u.id
    WHERE m.group_id = ?
    ORDER BY m.created_at DESC
    LIMIT 50
");
$stmt->bind_param("i", $group_id);
$stmt->execute();
$messages = array_reverse($stmt->get_result()->fetch_all(MYSQLI_ASSOC));

// Handle new message
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['send_message'])) {
    $message = trim($_POST['message'] ?? '');
    
    if (!empty($message)) {
        $stmt = $conn->prepare("INSERT INTO messages (group_id, user_id, message) VALUES (?, ?, ?)");
        $stmt->bind_param("iis", $group_id, $user_id, $message);
        $stmt->execute();
        
        // Use JavaScript redirect instead of header redirect since we're in an included file
        echo '<script>window.location.href = "view_group.php?id=' . $group_id . '";</script>';
        exit();
    }
}
?>

<style>
    .chat-container {
        background: var(--surface);
        border-radius: var(--radius);
        box-shadow: var(--shadow);
        overflow: hidden;
    }
    
    .chat-messages {
        height: 500px;
        overflow-y: auto;
        padding: 20px;
        background: var(--light);
    }
    
    .message {
        margin-bottom: 16px;
        display: flex;
        gap: 12px;
    }
    
    .message-avatar {
        width: 36px;
        height: 36px;
        border-radius: 50%;
        background: linear-gradient(135deg, var(--primary), var(--info));
        display: flex;
        align-items: center;
        justify-content: center;
        color: white;
        font-weight: 700;
        font-size: 0.9rem;
        flex-shrink: 0;
    }
    
    .message-content {
        flex: 1;
    }
    
    .message-header {
        display: flex;
        align-items: center;
        gap: 8px;
        margin-bottom: 4px;
    }
    
    .message-author {
        font-weight: 600;
        font-size: 0.9rem;
    }
    
    .message-time {
        font-size: 0.8rem;
        color: var(--text-muted);
    }
    
    .message-text {
        background: white;
        padding: 10px 14px;
        border-radius: 10px;
        box-shadow: var(--shadow-sm);
        word-wrap: break-word;
    }
    
    .message.own .message-content {
        display: flex;
        flex-direction: column;
        align-items: flex-end;
    }
    
    .message.own .message-text {
        background: linear-gradient(135deg, var(--primary), var(--info));
        color: white;
    }
    
    .chat-input-area {
        padding: 20px;
        background: var(--surface);
        border-top: 1px solid var(--border);
    }
    
    .chat-form {
        display: flex;
        gap: 12px;
    }
    
    .chat-input {
        flex: 1;
        padding: 12px 16px;
        border: 2px solid var(--border);
        border-radius: 24px;
        font-size: 0.95rem;
        resize: none;
        min-height: 48px;
        max-height: 120px;
    }
    
    .send-btn {
        padding: 12px 24px;
        border-radius: 24px;
        background: linear-gradient(135deg, var(--primary), var(--info));
        color: white;
        border: none;
        font-weight: 600;
        cursor: pointer;
        transition: var(--transition);
    }
    
    .send-btn:hover {
        transform: translateY(-2px);
        box-shadow: var(--shadow);
    }
</style>

<div class="chat-container">
    <div class="chat-messages" id="chatMessages">
        <?php if (empty($messages)): ?>
            <div style="text-align: center; padding: 40px; color: var(--text-muted);">
                <div style="font-size: 3rem; margin-bottom: 16px;">💬</div>
                <p>No messages yet. Start the conversation!</p>
            </div>
        <?php else: ?>
            <?php foreach ($messages as $msg): ?>
                <div class="message <?php echo $msg['user_id'] == $user_id ? 'own' : ''; ?>">
                    <?php if ($msg['user_id'] != $user_id): ?>
                        <div class="message-avatar">
                            <?php echo strtoupper(substr($msg['user_name'], 0, 1)); ?>
                        </div>
                    <?php endif; ?>
                    
                    <div class="message-content">
                        <div class="message-header">
                            <?php if ($msg['user_id'] != $user_id): ?>
                                <span class="message-author"><?php echo htmlspecialchars($msg['user_name']); ?></span>
                            <?php endif; ?>
                            <span class="message-time"><?php echo timeAgo($msg['created_at']); ?></span>
                        </div>
                        <div class="message-text">
                            <?php echo nl2br(htmlspecialchars($msg['message'])); ?>
                        </div>
                    </div>
                    
                    <?php if ($msg['user_id'] == $user_id): ?>
                        <div class="message-avatar">
                            <?php echo strtoupper(substr($_SESSION['user_name'], 0, 1)); ?>
                        </div>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
    
    <div class="chat-input-area">
        <form method="POST" class="chat-form" onsubmit="return sendMessage(event)">
            <textarea 
                class="chat-input" 
                name="message" 
                id="messageInput"
                placeholder="Type your message..." 
                rows="1"
                required
                onkeypress="handleKeyPress(event)"
            ></textarea>
            <button type="submit" name="send_message" class="send-btn">Send</button>
        </form>
    </div>
</div>

<script>
// Auto-scroll to bottom on load
window.addEventListener('load', function() {
    const chatMessages = document.getElementById('chatMessages');
    if (chatMessages) {
        chatMessages.scrollTop = chatMessages.scrollHeight;
    }
});

// Handle Enter key (send on Enter, new line on Shift+Enter)
function handleKeyPress(event) {
    if (event.key === 'Enter' && !event.shiftKey) {
        event.preventDefault();
        event.target.form.submit();
    }
}

// Auto-grow textarea
const textarea = document.getElementById('messageInput');
if (textarea) {
    textarea.addEventListener('input', function() {
        this.style.height = 'auto';
        this.style.height = Math.min(this.scrollHeight, 120) + 'px';
    });
}

function sendMessage(event) {
    const input = document.getElementById('messageInput');
    if (!input.value.trim()) {
        event.preventDefault();
        return false;
    }
    return true;
}
</script>
