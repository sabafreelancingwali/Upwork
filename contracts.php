<?php
require_once 'db.php';

if (!$auth->isLoggedIn()) {
    redirect('login.php');
}

$current_user = $auth->getCurrentUser();

// Handle contract actions
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['accept_proposal'])) {
        $proposal_id = (int)$_POST['proposal_id'];
        
        try {
            // Start transaction
            $conn->beginTransaction();
            
            // Update proposal status
            $update_proposal = "UPDATE proposals SET status = 'accepted' WHERE id = ? AND job_id IN (SELECT id FROM jobs WHERE client_id = ?)";
            $stmt = $conn->prepare($update_proposal);
            $stmt->execute([$proposal_id, $current_user['id']]);
            
            // Get proposal details
            $get_proposal = "SELECT p.*, j.title, j.budget_min, j.budget_max FROM proposals p JOIN jobs j ON p.job_id = j.id WHERE p.id = ?";
            $stmt = $conn->prepare($get_proposal);
            $stmt->execute([$proposal_id]);
            $proposal = $stmt->fetch();
            
            // Create contract
            $create_contract = "INSERT INTO contracts (job_id, client_id, freelancer_id, proposal_id, contract_amount, status) VALUES (?, ?, ?, ?, ?, 'active')";
            $stmt = $conn->prepare($create_contract);
            $stmt->execute([$proposal['job_id'], $current_user['id'], $proposal['freelancer_id'], $proposal_id, $proposal['bid_amount']]);
            
            $conn->commit();
            showAlert('Proposal accepted and contract created!', 'success');
            
        } catch (PDOException $e) {
            $conn->rollBack();
            showAlert('Error creating contract: ' . $e->getMessage(), 'error');
        }
    }
    
    if (isset($_POST['complete_contract'])) {
        $contract_id = (int)$_POST['contract_id'];
        
        try {
            $update_contract = "UPDATE contracts SET status = 'completed', completed_at = NOW() WHERE id = ? AND client_id = ?";
            $stmt = $conn->prepare($update_contract);
            $stmt->execute([$contract_id, $current_user['id']]);
            
            showAlert('Contract marked as completed!', 'success');
        } catch (PDOException $e) {
            showAlert('Error updating contract: ' . $e->getMessage(), 'error');
        }
    }
}

// Get contracts based on user type
if ($current_user['user_type'] == 'client') {
    $contracts_query = "
        SELECT c.*, j.title as job_title, j.description as job_description,
               u.first_name, u.last_name, u.username, u.profile_image,
               p.bid_amount, p.cover_letter
        FROM contracts c
        JOIN jobs j ON c.job_id = j.id
        JOIN users u ON c.freelancer_id = u.id
        JOIN proposals p ON c.proposal_id = p.id
        WHERE c.client_id = ?
        ORDER BY c.created_at DESC
    ";
} else {
    $contracts_query = "
        SELECT c.*, j.title as job_title, j.description as job_description,
               u.first_name, u.last_name, u.username, u.profile_image,
               p.bid_amount, p.cover_letter
        FROM contracts c
        JOIN jobs j ON c.job_id = j.id
        JOIN users u ON c.client_id = u.id
        JOIN proposals p ON c.proposal_id = p.id
        WHERE c.freelancer_id = ?
        ORDER BY c.created_at DESC
    ";
}

$contracts_stmt = $conn->prepare($contracts_query);
$contracts_stmt->execute([$current_user['id']]);
$contracts = $contracts_stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Contracts - Upwork Clone</title>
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

        .container {
            max-width: 1200px;
            margin: 2rem auto;
            padding: 0 2rem;
        }

        .page-header {
            background: white;
            padding: 2rem;
            border-radius: 10px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
            margin-bottom: 2rem;
        }

        .page-header h1 {
            color: #333;
            margin-bottom: 0.5rem;
        }

        .page-header p {
            color: #666;
        }

        .contracts-grid {
            display: grid;
            gap: 2rem;
        }

        .contract-card {
            background: white;
            border-radius: 10px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
            overflow: hidden;
            transition: transform 0.3s, box-shadow 0.3s;
        }

        .contract-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 25px rgba(0,0,0,0.15);
        }

        .contract-header {
            padding: 1.5rem;
            border-bottom: 1px solid #eee;
        }

        .contract-title {
            font-size: 1.3rem;
            font-weight: bold;
            color: #333;
            margin-bottom: 0.5rem;
        }

        .contract-meta {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 1rem;
        }

        .contract-user {
            display: flex;
            align-items: center;
            gap: 1rem;
        }

        .user-avatar {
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

        .user-info h4 {
            color: #333;
            margin-bottom: 0.25rem;
        }

        .user-info p {
            color: #666;
            font-size: 0.9rem;
        }

        .contract-amount {
            font-size: 1.5rem;
            font-weight: bold;
            color: #28a745;
        }

        .contract-body {
            padding: 1.5rem;
        }

        .contract-description {
            color: #666;
            margin-bottom: 1rem;
            line-height: 1.6;
        }

        .contract-status {
            display: inline-block;
            padding: 0.5rem 1rem;
            border-radius: 25px;
            font-size: 0.9rem;
            font-weight: bold;
            text-transform: uppercase;
        }

        .status-active {
            background: #d4edda;
            color: #155724;
        }

        .status-completed {
            background: #cce5ff;
            color: #004085;
        }

        .status-cancelled {
            background: #f8d7da;
            color: #721c24;
        }

        .contract-actions {
            padding: 1.5rem;
            border-top: 1px solid #eee;
            display: flex;
            gap: 1rem;
            flex-wrap: wrap;
        }

        .btn {
            padding: 0.75rem 1.5rem;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-weight: bold;
            text-decoration: none;
            display: inline-block;
            transition: all 0.3s;
        }

        .btn-primary {
            background: #667eea;
            color: white;
        }

        .btn-primary:hover {
            background: #5a6fd8;
        }

        .btn-success {
            background: #28a745;
            color: white;
        }

        .btn-success:hover {
            background: #218838;
        }

        .btn-outline {
            background: transparent;
            border: 2px solid #667eea;
            color: #667eea;
        }

        .btn-outline:hover {
            background: #667eea;
            color: white;
        }

        .empty-state {
            text-align: center;
            padding: 4rem 2rem;
            background: white;
            border-radius: 10px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }

        .empty-state h3 {
            color: #333;
            margin-bottom: 1rem;
        }

        .empty-state p {
            color: #666;
            margin-bottom: 2rem;
        }

        @media (max-width: 768px) {
            .contract-meta {
                flex-direction: column;
                align-items: flex-start;
            }
            
            .contract-actions {
                flex-direction: column;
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

    <div class="container">
        <div class="page-header">
            <h1>My Contracts</h1>
            <p>Manage your active and completed contracts</p>
        </div>

        <?php if (empty($contracts)): ?>
            <div class="empty-state">
                <h3>No Contracts Yet</h3>
                <p>You don't have any contracts at the moment.</p>
                <?php if ($current_user['user_type'] == 'client'): ?>
                    <a href="post-job.php" class="btn btn-primary">Post a Job</a>
                <?php else: ?>
                    <a href="browse-jobs.php" class="btn btn-primary">Find Work</a>
                <?php endif; ?>
            </div>
        <?php else: ?>
            <div class="contracts-grid">
                <?php foreach ($contracts as $contract): ?>
                    <div class="contract-card">
                        <div class="contract-header">
                            <div class="contract-title"><?php echo htmlspecialchars($contract['job_title']); ?></div>
                            <div class="contract-meta">
                                <div class="contract-user">
                                    <div class="user-avatar">
                                        <?php echo strtoupper(substr($contract['first_name'], 0, 1)); ?>
                                    </div>
                                    <div class="user-info">
                                        <h4><?php echo htmlspecialchars($contract['first_name'] . ' ' . $contract['last_name']); ?></h4>
                                        <p>@<?php echo htmlspecialchars($contract['username']); ?></p>
                                    </div>
                                </div>
                                <div class="contract-amount">
                                    $<?php echo number_format($contract['contract_amount'], 2); ?>
                                </div>
                            </div>
                        </div>

                        <div class="contract-body">
                            <div class="contract-description">
                                <?php echo nl2br(htmlspecialchars(substr($contract['job_description'], 0, 200))); ?>
                                <?php if (strlen($contract['job_description']) > 200): ?>...<?php endif; ?>
                            </div>
                            
                            <div style="margin-bottom: 1rem;">
                                <span class="contract-status status-<?php echo $contract['status']; ?>">
                                    <?php echo ucfirst($contract['status']); ?>
                                </span>
                            </div>
                            
                            <div style="font-size: 0.9rem; color: #666;">
                                <strong>Started:</strong> <?php echo date('M j, Y', strtotime($contract['created_at'])); ?>
                                <?php if ($contract['completed_at']): ?>
                                    <br><strong>Completed:</strong> <?php echo date('M j, Y', strtotime($contract['completed_at'])); ?>
                                <?php endif; ?>
                            </div>
                        </div>

                        <div class="contract-actions">
                            <a href="messages.php?user_id=<?php echo ($current_user['user_type'] == 'client') ? $contract['freelancer_id'] : $contract['client_id']; ?>" 
                               class="btn btn-outline">Message</a>
                            
                            <?php if ($current_user['user_type'] == 'client' && $contract['status'] == 'active'): ?>
                                <form method="POST" style="display: inline;">
                                    <input type="hidden" name="contract_id" value="<?php echo $contract['id']; ?>">
                                    <button type="submit" name="complete_contract" class="btn btn-success"
                                            onclick="return confirm('Mark this contract as completed?')">
                                        Mark Complete
                                    </button>
                                </form>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</body>
</html>
