<?php
require_once 'db.php';

if (!$auth->isLoggedIn()) {
    redirect('login.php');
}

$current_user = $auth->getCurrentUser();
$conversation_id = isset($_GET['conversation_id']) ? (int)$_GET['conversation_id'] : 0;
$other_user_id = isset($_GET['user_id']) ? (int)$_GET['user_id'] : 0;

// Handle sending new message
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['send_message'])) {
    $message_content = sanitize_input($_POST['message_content']);
    $receiver_id = (int)$_POST['receiver_id'];
    
    if (!empty($message_content)) {
        try {
            $query = "INSERT INTO messages (sender_id, receiver_id, message_content) VALUES (?, ?, ?)";
            $stmt = $conn->prepare($query);
            $stmt->execute([$current_user['id'], $receiver_id, $message_content]);
            
            showAlert('Message sent successfully!', 'success');
        } catch (PDOException $e) {
            showAlert('Error sending message: ' . $e->getMessage(), 'error');
        }
    }
}

// Get conversations
$conversations_query = "
    SELECT DISTINCT 
        CASE 
            WHEN m.sender_id = ? THEN m.receiver_id 
            ELSE m.sender_id 
        END as other_user_id,
        u.first_name, u.last_name, u.username, u.profile_image,
        MAX(m.created_at) as last_message_time,
        (SELECT message_content FROM messages m2 
         WHERE (m2.sender_id = ? AND m2.receiver_id = other_user_id) 
            OR (m2.receiver_id = ? AND m2.sender_id = other_user_id)
         ORDER BY m2.created_at DESC LIMIT 1) as last_message
    FROM messages m
    JOIN users u ON u.id = CASE 
        WHEN m.sender_id = ? THEN m.receiver_id 
        ELSE m.sender_id 
    END
    WHERE m.sender_id = ? OR m.receiver_id = ?
    GROUP BY other_user_id, u.first_name, u.last_name, u.username, u.profile_image
    ORDER BY last_message_time DESC
";

$conversations_stmt = $conn->prepare($conversations_query);
$conversations_stmt->execute([
    $current_user['id'], $current_user['id'], $current_user['id'], 
    $current_user['id'], $current_user['id'], $current_user['id']
]);
$conversations = $conversations_stmt->fetchAll();

// Get messages for selected conversation
$messages = [];
if ($other_user_id > 0) {
    $messages_query = "
        SELECT m.*, u.first_name, u.last_name, u.profile_image
        FROM messages m
        JOIN users u ON u.id = m.sender_id
        WHERE (m.sender_id = ? AND m.receiver_id = ?) 
           OR (m.sender_id = ? AND m.receiver_id = ?)
        ORDER BY m.created_at ASC
    ";
    $messages_stmt = $conn->prepare($messages_query);
    $messages_stmt->execute([$current_user['id'], $other_user_id, $other_user_id, $current_user['id']]);
    $messages = $messages_stmt->fetchAll();
    
    // Get other user info
    $other_user_query = "SELECT first_name, last_name, username, profile_image FROM users WHERE id = ?";
    $other_user_stmt = $conn->prepare($other_user_query);
    $other_user_stmt->execute([$other_user_id]);
    $other_user = $other_user_stmt->fetch();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Messages - Upwork Clone</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: #f8f9fa;
            line-height: 1.6;
        }

        .header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 1rem 0;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }

        .nav-container {
            max-width: 1200px;
            margin: 0 auto;
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 0 2rem;
        }

        .logo {
            font-size: 1.8rem;
            font-weight: bold;
            text-decoration: none;
            color: white;
        }

        .nav-links {
            display: flex;
            gap: 2rem;
            align-items: center;
        }

        .nav-links a {
            color: white;
            text-decoration: none;
            padding: 0.5rem 1rem;
            border-radius: 5px;
            transition: background 0.3s;
        }

        .nav-links a:hover {
            background: rgba(255,255,255,0.1);
        }

        .messages-container {
            max-width: 1200px;
            margin: 2rem auto;
            display: grid;
            grid-template-columns: 350px 1fr;
            gap: 2rem;
            height: calc(100vh - 200px);
            padding: 0 2rem;
        }

        .conversations-panel {
            background: white;
            border-radius: 10px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
            overflow: hidden;
        }

        .conversations-header {
            background: #667eea;
            color: white;
            padding: 1rem;
            font-weight: bold;
        }

        .conversation-item {
            padding: 1rem;
            border-bottom: 1px solid #eee;
            cursor: pointer;
            transition: background 0.3s;
            display: flex;
            align-items: center;
            gap: 1rem;
        }

        .conversation-item:hover {
            background: #f8f9fa;
        }

        .conversation-item.active {
            background: #e3f2fd;
            border-left: 4px solid #667eea;
        }

        .conversation-avatar {
            width: 50px;
            height: 50px;
            border-radius: 50%;
            background: #667eea;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: bold;
        }

        .conversation-info h4 {
            margin-bottom: 0.25rem;
            color: #333;
        }

        .conversation-info p {
            color: #666;
            font-size: 0.9rem;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
            max-width: 200px;
        }

        .chat-panel {
            background: white;
            border-radius: 10px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
            display: flex;
            flex-direction: column;
        }

        .chat-header {
            background: #667eea;
            color: white;
            padding: 1rem;
            display: flex;
            align-items: center;
            gap: 1rem;
        }

        .chat-messages {
            flex: 1;
            padding: 1rem;
            overflow-y: auto;
            max-height: 400px;
        }

        .message {
            margin-bottom: 1rem;
            display: flex;
            gap: 1rem;
        }

        .message.own {
            flex-direction: row-reverse;
        }

        .message-avatar {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background: #667eea;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 0.8rem;
            flex-shrink: 0;
        }

        .message-content {
            background: #f1f3f4;
            padding: 0.75rem 1rem;
            border-radius: 18px;
            max-width: 70%;
        }

        .message.own .message-content {
            background: #667eea;
            color: white;
        }

        .message-time {
            font-size: 0.75rem;
            color: #666;
            margin-top: 0.25rem;
        }

        .message.own .message-time {
            color: rgba(255,255,255,0.8);
        }

        .chat-input {
            padding: 1rem;
            border-top: 1px solid #eee;
        }

        .input-form {
            display: flex;
            gap: 1rem;
        }

        .message-input {
            flex: 1;
            padding: 0.75rem;
            border: 1px solid #ddd;
            border-radius: 25px;
            outline: none;
            font-size: 1rem;
        }

        .send-btn {
            background: #667eea;
            color: white;
            border: none;
            padding: 0.75rem 1.5rem;
            border-radius: 25px;
            cursor: pointer;
            font-weight: bold;
            transition: background 0.3s;
        }

        .send-btn:hover {
            background: #5a6fd8;
        }

        .no-conversation {
            display: flex;
            align-items: center;
            justify-content: center;
            height: 100%;
            color: #666;
            font-size: 1.1rem;
        }

        @media (max-width: 768px) {
            .messages-container {
                grid-template-columns: 1fr;
                height: auto;
            }
            
            .conversations-panel {
                max-height: 300px;
            }
        }
    </style>
</head>
<body>
    <header class="header">
        <div class="nav-container">
            <a href="index.php" class="logo">Upwork Clone</a>
            <nav class="nav-links">
                <a href="dashboard.php">Dashboard</a>
                <a href="browse-jobs.php">Find Work</a>
                <a href="messages.php">Messages</a>
                <a href="profile.php">Profile</a>
                <a href="logout.php">Logout</a>
            </nav>
        </div>
    </header>

    <div class="messages-container">
        <div class="conversations-panel">
            <div class="conversations-header">
                Conversations
            </div>
            
            <?php if (empty($conversations)): ?>
                <div style="padding: 2rem; text-align: center; color: #666;">
                    No conversations yet. Start messaging by visiting freelancer profiles or job posts.
                </div>
            <?php else: ?>
                <?php foreach ($conversations as $conversation): ?>
                    <div class="conversation-item <?php echo ($conversation['other_user_id'] == $other_user_id) ? 'active' : ''; ?>"
                         onclick="window.location.href='messages.php?user_id=<?php echo $conversation['other_user_id']; ?>'">
                        <div class="conversation-avatar">
                            <?php echo strtoupper(substr($conversation['first_name'], 0, 1)); ?>
                        </div>
                        <div class="conversation-info">
                            <h4><?php echo htmlspecialchars($conversation['first_name'] . ' ' . $conversation['last_name']); ?></h4>
                            <p><?php echo htmlspecialchars(substr($conversation['last_message'], 0, 50)) . '...'; ?></p>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>

        <div class="chat-panel">
            <?php if ($other_user_id > 0 && isset($other_user)): ?>
                <div class="chat-header">
                    <div class="conversation-avatar">
                        <?php echo strtoupper(substr($other_user['first_name'], 0, 1)); ?>
                    </div>
                    <div>
                        <h3><?php echo htmlspecialchars($other_user['first_name'] . ' ' . $other_user['last_name']); ?></h3>
                        <p>@<?php echo htmlspecialchars($other_user['username']); ?></p>
                    </div>
                </div>

                <div class="chat-messages" id="chatMessages">
                    <?php foreach ($messages as $message): ?>
                        <div class="message <?php echo ($message['sender_id'] == $current_user['id']) ? 'own' : ''; ?>">
                            <div class="message-avatar">
                                <?php echo strtoupper(substr($message['first_name'], 0, 1)); ?>
                            </div>
                            <div>
                                <div class="message-content">
                                    <?php echo nl2br(htmlspecialchars($message['message_content'])); ?>
                                </div>
                                <div class="message-time">
                                    <?php echo date('M j, Y g:i A', strtotime($message['created_at'])); ?>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>

                <div class="chat-input">
                    <form method="POST" class="input-form">
                        <input type="hidden" name="receiver_id" value="<?php echo $other_user_id; ?>">
                        <input type="text" name="message_content" class="message-input" 
                               placeholder="Type your message..." required>
                        <button type="submit" name="send_message" class="send-btn">Send</button>
                    </form>
                </div>
            <?php else: ?>
                <div class="no-conversation">
                    Select a conversation to start messaging
                </div>
            <?php endif; ?>
        </div>
    </div>

    <script>
        // Auto-scroll to bottom of messages
        const chatMessages = document.getElementById('chatMessages');
        if (chatMessages) {
            chatMessages.scrollTop = chatMessages.scrollHeight;
        }

        // Auto-refresh messages every 30 seconds
        setInterval(function() {
            if (window.location.search.includes('user_id=')) {
                location.reload();
            }
        }, 30000);
    </script>
</body>
</html>
