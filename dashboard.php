<?php
require_once 'db.php';

if (!$auth->isLoggedIn()) {
    redirect('login.php');
}

$current_user = $auth->getCurrentUser();

// Get dashboard statistics
$stats = [];

if ($current_user['user_type'] == 'client') {
    // Client statistics
    $jobs_query = "SELECT COUNT(*) as total_jobs FROM jobs WHERE client_id = ?";
    $stmt = $conn->prepare($jobs_query);
    $stmt->execute([$current_user['id']]);
    $stats['total_jobs'] = $stmt->fetchColumn();
    
    $proposals_query = "SELECT COUNT(*) as total_proposals FROM proposals p JOIN jobs j ON p.job_id = j.id WHERE j.client_id = ?";
    $stmt = $conn->prepare($proposals_query);
    $stmt->execute([$current_user['id']]);
    $stats['total_proposals'] = $stmt->fetchColumn();
    
    $contracts_query = "SELECT COUNT(*) as active_contracts FROM contracts WHERE client_id = ? AND status = 'active'";
    $stmt = $conn->prepare($contracts_query);
    $stmt->execute([$current_user['id']]);
    $stats['active_contracts'] = $stmt->fetchColumn();
    
    // Recent proposals
    $recent_proposals_query = "
        SELECT p.*, j.title as job_title, u.first_name, u.last_name, u.username
        FROM proposals p
        JOIN jobs j ON p.job_id = j.id
        JOIN users u ON p.freelancer_id = u.id
        WHERE j.client_id = ? AND p.status = 'pending'
        ORDER BY p.created_at DESC
        LIMIT 5
    ";
    $stmt = $conn->prepare($recent_proposals_query);
    $stmt->execute([$current_user['id']]);
    $recent_proposals = $stmt->fetchAll();
    
} else {
    // Freelancer statistics
    $proposals_query = "SELECT COUNT(*) as total_proposals FROM proposals WHERE freelancer_id = ?";
    $stmt = $conn->prepare($proposals_query);
    $stmt->execute([$current_user['id']]);
    $stats['total_proposals'] = $stmt->fetchColumn();
    
    $contracts_query = "SELECT COUNT(*) as active_contracts FROM contracts WHERE freelancer_id = ? AND status = 'active'";
    $stmt = $conn->prepare($contracts_query);
    $stmt->execute([$current_user['id']]);
    $stats['active_contracts'] = $stmt->fetchColumn();
    
    $earnings_query = "SELECT COALESCE(SUM(contract_amount), 0) as total_earnings FROM contracts WHERE freelancer_id = ? AND status = 'completed'";
    $stmt = $conn->prepare($earnings_query);
    $stmt->execute([$current_user['id']]);
    $stats['total_earnings'] = $stmt->fetchColumn();
    
    // Recent proposals
    $recent_proposals_query = "
        SELECT p.*, j.title as job_title, j.budget_min, j.budget_max
        FROM proposals p
        JOIN jobs j ON p.job_id = j.id
        WHERE p.freelancer_id = ?
        ORDER BY p.created_at DESC
        LIMIT 5
    ";
    $stmt = $conn->prepare($recent_proposals_query);
    $stmt->execute([$current_user['id']]);
    $recent_proposals = $stmt->fetchAll();
}

// Recent messages
$messages_query = "
    SELECT DISTINCT 
        CASE 
            WHEN m.sender_id = ? THEN m.receiver_id 
            ELSE m.sender_id 
        END as other_user_id,
        u.first_name, u.last_name,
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
    GROUP BY other_user_id, u.first_name, u.last_name
    ORDER BY last_message_time DESC
    LIMIT 3
";
$stmt = $conn->prepare($messages_query);
$stmt->execute([
    $current_user['id'], $current_user['id'], $current_user['id'], 
    $current_user['id'], $current_user['id'], $current_user['id']
]);
$recent_messages = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - Upwork Clone</title>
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

        .nav-links a:hover, .nav-links a.active {
            background: rgba(255,255,255,0.1);
        }

        .container {
            max-width: 1200px;
            margin: 2rem auto;
            padding: 0 2rem;
        }

        .welcome-section {
            background: white;
            padding: 2rem;
            border-radius: 10px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
            margin-bottom: 2rem;
        }

        .welcome-section h1 {
            color: #333;
            margin-bottom: 0.5rem;
        }

        .welcome-section p {
            color: #666;
        }

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 2rem;
            margin-bottom: 2rem;
        }

        .stat-card {
            background: white;
            padding: 2rem;
            border-radius: 10px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
            text-align: center;
            transition: transform 0.3s;
        }

        .stat-card:hover {
            transform: translateY(-5px);
        }

        .stat-number {
            font-size: 2.5rem;
            font-weight: bold;
            color: #667eea;
            margin-bottom: 0.5rem;
        }

        .stat-label {
            color: #666;
            font-size: 1.1rem;
        }

        .dashboard-grid {
            display: grid;
            grid-template-columns: 2fr 1fr;
            gap: 2rem;
        }

        .dashboard-section {
            background: white;
            border-radius: 10px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
            overflow: hidden;
        }

        .section-header {
            background: #667eea;
            color: white;
            padding: 1.5rem;
            font-weight: bold;
            font-size: 1.1rem;
        }

        .section-content {
            padding: 1.5rem;
        }

        .proposal-item, .message-item {
            padding: 1rem;
            border-bottom: 1px solid #eee;
            transition: background 0.3s;
        }

        .proposal-item:hover, .message-item:hover {
            background: #f8f9fa;
        }

        .proposal-item:last-child, .message-item:last-child {
            border-bottom: none;
        }

        .proposal-title {
            font-weight: bold;
            color: #333;
            margin-bottom: 0.5rem;
        }

        .proposal-meta {
            display: flex;
            justify-content: space-between;
            align-items: center;
            font-size: 0.9rem;
            color: #666;
        }

        .proposal-amount {
            font-weight: bold;
            color: #28a745;
        }

        .message-sender {
            font-weight: bold;
            color: #333;
            margin-bottom: 0.25rem;
        }

        .message-preview {
            color: #666;
            font-size: 0.9rem;
        }

        .quick-actions {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1rem;
        }

        .action-btn {
            display: block;
            padding: 1rem;
            background: #667eea;
            color: white;
            text-decoration: none;
            border-radius: 8px;
            text-align: center;
            font-weight: bold;
            transition: background 0.3s;
        }

        .action-btn:hover {
            background: #5a6fd8;
        }

        .empty-state {
            text-align: center;
            padding: 2rem;
            color: #666;
        }

        @media (max-width: 768px) {
            .dashboard-grid {
                grid-template-columns: 1fr;
            }
            
            .stats-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <header class="header">
        <div class="nav-container">
            <a href="index.php" class="logo">Upwork Clone</a>
            <nav class="nav-links">
                <a href="dashboard.php" class="active">Dashboard</a>
                <a href="browse-jobs.php">Find Work</a>
                <a href="messages.php">Messages</a>
                <a href="profile.php">Profile</a>
                <a href="logout.php">Logout</a>
            </nav>
        </div>
    </header>

    <div class="container">
        <div class="welcome-section">
            <h1>Welcome back, <?php echo htmlspecialchars($current_user['first_name']); ?>!</h1>
            <p>Here's what's happening with your <?php echo $current_user['user_type']; ?> account</p>
        </div>

        <div class="stats-grid">
            <?php if ($current_user['user_type'] == 'client'): ?>
                <div class="stat-card">
                    <div class="stat-number"><?php echo $stats['total_jobs']; ?></div>
                    <div class="stat-label">Jobs Posted</div>
                </div>
                <div class="stat-card">
                    <div class="stat-number"><?php echo $stats['total_proposals']; ?></div>
                    <div class="stat-label">Proposals Received</div>
                </div>
                <div class="stat-card">
                    <div class="stat-number"><?php echo $stats['active_contracts']; ?></div>
                    <div class="stat-label">Active Contracts</div>
                </div>
            <?php else: ?>
                <div class="stat-card">
                    <div class="stat-number"><?php echo $stats['total_proposals']; ?></div>
                    <div class="stat-label">Proposals Sent</div>
                </div>
                <div class="stat-card">
                    <div class="stat-number"><?php echo $stats['active_contracts']; ?></div>
                    <div class="stat-label">Active Contracts</div>
                </div>
                <div class="stat-card">
                    <div class="stat-number">$<?php echo number_format($stats['total_earnings'], 0); ?></div>
                    <div class="stat-label">Total Earnings</div>
                </div>
            <?php endif; ?>
        </div>

        <div class="dashboard-grid">
            <div class="dashboard-section">
                <div class="section-header">
                    Recent <?php echo ($current_user['user_type'] == 'client') ? 'Proposals' : 'Applications'; ?>
                </div>
                <div class="section-content">
                    <?php if (empty($recent_proposals)): ?>
                        <div class="empty-state">
                            <p>No recent <?php echo ($current_user['user_type'] == 'client') ? 'proposals' : 'applications'; ?> yet</p>
                        </div>
                    <?php else: ?>
                        <?php foreach ($recent_proposals as $proposal): ?>
                            <div class="proposal-item">
                                <div class="proposal-title"><?php echo htmlspecialchars($proposal['job_title']); ?></div>
                                <div class="proposal-meta">
                                    <?php if ($current_user['user_type'] == 'client'): ?>
                                        <span>by <?php echo htmlspecialchars($proposal['first_name'] . ' ' . $proposal['last_name']); ?></span>
                                    <?php endif; ?>
                                    <span class="proposal-amount">$<?php echo number_format($proposal['bid_amount'], 2); ?></span>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>

            <div class="dashboard-section">
                <div class="section-header">Recent Messages</div>
                <div class="section-content">
                    <?php if (empty($recent_messages)): ?>
                        <div class="empty-state">
                            <p>No recent messages</p>
                        </div>
                    <?php else: ?>
                        <?php foreach ($recent_messages as $message): ?>
                            <div class="message-item">
                                <div class="message-sender"><?php echo htmlspecialchars($message['first_name'] . ' ' . $message['last_name']); ?></div>
                                <div class="message-preview"><?php echo htmlspecialchars(substr($message['last_message'], 0, 50)) . '...'; ?></div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <div class="dashboard-section" style="margin-top: 2rem;">
            <div class="section-header">Quick Actions</div>
            <div class="section-content">
                <div class="quick-actions">
                    <?php if ($current_user['user_type'] == 'client'): ?>
                        <a href="post-job.php" class="action-btn">Post New Job</a>
                        <a href="contracts.php" class="action-btn">View Contracts</a>
                        <a href="messages.php" class="action-btn">Messages</a>
                    <?php else: ?>
                        <a href="browse-jobs.php" class="action-btn">Find Work</a>
                        <a href="contracts.php" class="action-btn">My Contracts</a>
                        <a href="profile.php" class="action-btn">Edit Profile</a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</body>
</html>
