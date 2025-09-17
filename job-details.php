<?php
require_once 'db.php';
require_once 'config.php';

$job_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($job_id <= 0) {
    echo "<script>
        alert('Invalid job ID.');
        window.location.href = 'browse-jobs.php';
    </script>";
    exit();
}

// Get job details
$job_query = "SELECT j.*, c.name as category_name, u.first_name, u.last_name, u.rating, u.location, u.bio,
              GROUP_CONCAT(s.name SEPARATOR ', ') as skills
              FROM jobs j 
              JOIN categories c ON j.category_id = c.id 
              JOIN users u ON j.client_id = u.id 
              LEFT JOIN job_skills js ON j.id = js.job_id
              LEFT JOIN skills s ON js.skill_id = s.id
              WHERE j.id = :job_id
              GROUP BY j.id";

$job_stmt = $conn->prepare($job_query);
$job_stmt->bindParam(':job_id', $job_id);
$job_stmt->execute();
$job = $job_stmt->fetch();

if (!$job) {
    echo "<script>
        alert('Job not found.');
        window.location.href = 'browse-jobs.php';
    </script>";
    exit();
}

// Get proposals count
$proposals_query = "SELECT COUNT(*) as count FROM proposals WHERE job_id = :job_id";
$proposals_stmt = $conn->prepare($proposals_query);
$proposals_stmt->bindParam(':job_id', $job_id);
$proposals_stmt->execute();
$proposals_count = $proposals_stmt->fetch()['count'];

// Check if current user can apply
$can_apply = false;
$user_applied = false;
if ($auth->isLoggedIn()) {
    $user = $auth->getCurrentUser();
    if ($user['user_type'] === 'freelancer' && $job['status'] === 'open') {
        $can_apply = true;
        
        // Check if user already applied
        $applied_query = "SELECT id FROM proposals WHERE job_id = :job_id AND freelancer_id = :user_id";
        $applied_stmt = $conn->prepare($applied_query);
        $applied_stmt->bindParam(':job_id', $job_id);
        $applied_stmt->bindParam(':user_id', $user['id']);
        $applied_stmt->execute();
        $user_applied = $applied_stmt->rowCount() > 0;
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($job['title']); ?> - <?php echo SITE_NAME; ?></title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            line-height: 1.6;
            color: #2c3e50;
            background-color: #f8fafc;
        }

        .container {
            max-width: 1000px;
            margin: 0 auto;
            padding: 2rem;
        }

        .back-link {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            color: #3b82f6;
            text-decoration: none;
            margin-bottom: 2rem;
            font-weight: 500;
        }

        .back-link:hover {
            text-decoration: underline;
        }

        .job-header {
            background: white;
            border-radius: 12px;
            padding: 2rem;
            margin-bottom: 2rem;
            box-shadow: 0 4px 6px rgba(0,0,0,0.05);
        }

        .job-title {
            font-size: 2.5rem;
            font-weight: 700;
            color: #1f2937;
            margin-bottom: 1rem;
        }

        .job-meta {
            display: flex;
            flex-wrap: wrap;
            gap: 2rem;
            margin-bottom: 1.5rem;
            color: #6b7280;
        }

        .meta-item {
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .job-status {
            display: inline-block;
            padding: 0.5rem 1rem;
            border-radius: 20px;
            font-weight: 600;
            text-transform: uppercase;
            font-size: 0.8rem;
        }

        .status-open {
            background: #dcfce7;
            color: #166534;
        }

        .status-closed {
            background: #fee2e2;
            color: #991b1b;
        }

        .job-budget {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 1.5rem;
            border-radius: 12px;
            text-align: center;
            margin-bottom: 2rem;
        }

        .budget-amount {
            font-size: 2rem;
            font-weight: 700;
            margin-bottom: 0.5rem;
        }

        .budget-type {
            opacity: 0.9;
            text-transform: capitalize;
        }

        .main-content {
            display: grid;
            grid-template-columns: 2fr 1fr;
            gap: 2rem;
        }

        .job-details {
            background: white;
            border-radius: 12px;
            padding: 2rem;
            box-shadow: 0 4px 6px rgba(0,0,0,0.05);
        }

        .section-title {
            font-size: 1.5rem;
            font-weight: 600;
            color: #1f2937;
            margin-bottom: 1rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .job-description {
            color: #4b5563;
            line-height: 1.8;
            margin-bottom: 2rem;
            white-space: pre-line;
        }

        .job-skills {
            display: flex;
            flex-wrap: wrap;
            gap: 0.5rem;
            margin-bottom: 2rem;
        }

        .skill-tag {
            background: #e0e7ff;
            color: #3730a3;
            padding: 0.5rem 1rem;
            border-radius: 20px;
            font-size: 0.9rem;
            font-weight: 500;
        }

        .job-requirements {
            background: #f8fafc;
            padding: 1.5rem;
            border-radius: 8px;
            border-left: 4px solid #3b82f6;
        }

        .requirements-list {
            list-style: none;
            padding: 0;
        }

        .requirements-list li {
            padding: 0.5rem 0;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .requirements-list li i {
            color: #10b981;
        }

        .sidebar {
            display: flex;
            flex-direction: column;
            gap: 2rem;
        }

        .apply-section {
            background: white;
            border-radius: 12px;
            padding: 2rem;
            box-shadow: 0 4px 6px rgba(0,0,0,0.05);
            text-align: center;
        }

        .btn {
            padding: 0.75rem 2rem;
            border: none;
            border-radius: 8px;
            font-weight: 600;
            text-decoration: none;
            cursor: pointer;
            transition: all 0.3s;
            display: inline-block;
            text-align: center;
            font-size: 1rem;
        }

        .btn-primary {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
        }

        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 20px rgba(102, 126, 234, 0.3);
        }

        .btn-success {
            background-color: #10b981;
            color: white;
        }

        .btn-disabled {
            background-color: #9ca3af;
            color: white;
            cursor: not-allowed;
        }

        .client-info {
            background: white;
            border-radius: 12px;
            padding: 2rem;
            box-shadow: 0 4px 6px rgba(0,0,0,0.05);
        }

        .client-avatar {
            width: 80px;
            height: 80px;
            border-radius: 50%;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 2rem;
            font-weight: bold;
            margin: 0 auto 1rem;
        }

        .client-name {
            font-size: 1.3rem;
            font-weight: 600;
            text-align: center;
            margin-bottom: 0.5rem;
        }

        .client-rating {
            text-align: center;
            color: #fbbf24;
            margin-bottom: 1rem;
        }

        .client-stats {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 1rem;
            text-align: center;
        }

        .stat-item {
            padding: 1rem;
            background: #f8fafc;
            border-radius: 8px;
        }

        .stat-number {
            font-size: 1.5rem;
            font-weight: 700;
            color: #3b82f6;
        }

        .stat-label {
            font-size: 0.8rem;
            color: #6b7280;
            text-transform: uppercase;
        }

        .job-stats {
            background: white;
            border-radius: 12px;
            padding: 2rem;
            box-shadow: 0 4px 6px rgba(0,0,0,0.05);
        }

        .stats-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 1rem;
        }

        .proposals-info {
            background: #fef3c7;
            border: 1px solid #f59e0b;
            border-radius: 8px;
            padding: 1rem;
            margin-bottom: 1rem;
            text-align: center;
        }

        .proposals-count {
            font-size: 1.5rem;
            font-weight: 700;
            color: #d97706;
        }

        @media (max-width: 768px) {
            .container {
                padding: 1rem;
            }
            
            .main-content {
                grid-template-columns: 1fr;
            }
            
            .job-title {
                font-size: 2rem;
            }
            
            .job-meta {
                flex-direction: column;
                gap: 1rem;
            }
            
            .client-stats,
            .stats-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <a href="browse-jobs.php" class="back-link">
            <i class="fas fa-arrow-left"></i> Back to Jobs
        </a>

        <!-- Job Header -->
        <div class="job-header">
            <h1 class="job-title"><?php echo htmlspecialchars($job['title']); ?></h1>
            
            <div class="job-meta">
                <div class="meta-item">
                    <i class="fas fa-tag"></i>
                    <span><?php echo htmlspecialchars($job['category_name']); ?></span>
                </div>
                <div class="meta-item">
                    <i class="fas fa-clock"></i>
                    <span>Posted <?php echo date('M j, Y', strtotime($job['created_at'])); ?></span>
                </div>
                <div class="meta-item">
                    <i class="fas fa-signal"></i>
                    <span><?php echo ucfirst($job['experience_level']); ?> Level</span>
                </div>
                <div class="meta-item">
                    <span class="job-status status-<?php echo $job['status']; ?>">
                        <?php echo ucfirst($job['status']); ?>
                    </span>
                </div>
            </div>

            <div class="job-budget">
                <div class="budget-amount">
                    <?php echo CURRENCY_SYMBOL . number_format($job['budget_min'], 0); ?>
                    <?php if ($job['budget_max'] > $job['budget_min']): ?>
                        - <?php echo CURRENCY_SYMBOL . number_format($job['budget_max'], 0); ?>
                    <?php endif; ?>
                </div>
                <div class="budget-type"><?php echo $job['budget_type']; ?> project</div>
            </div>
        </div>

        <div class="main-content">
            <!-- Job Details -->
            <div class="job-details">
                <h2 class="section-title">
                    <i class="fas fa-file-alt"></i> Project Description
                </h2>
                <div class="job-description">
                    <?php echo nl2br(htmlspecialchars($job['description'])); ?>
                </div>

                <?php if ($job['skills']): ?>
                    <h2 class="section-title">
                        <i class="fas fa-cogs"></i> Required Skills
                    </h2>
                    <div class="job-skills">
                        <?php foreach (explode(', ', $job['skills']) as $skill): ?>
                            <span class="skill-tag"><?php echo htmlspecialchars($skill); ?></span>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>

                <h2 class="section-title">
                    <i class="fas fa-list-check"></i> Project Requirements
                </h2>
                <div class="job-requirements">
                    <ul class="requirements-list">
                        <li>
                            <i class="fas fa-check"></i>
                            <span>Experience Level: <?php echo ucfirst($job['experience_level']); ?></span>
                        </li>
                        <?php if ($job['duration']): ?>
                            <li>
                                <i class="fas fa-check"></i>
                                <span>Duration: <?php echo htmlspecialchars($job['duration']); ?></span>
                            </li>
                        <?php endif; ?>
                        <?php if ($job['deadline']): ?>
                            <li>
                                <i class="fas fa-check"></i>
                                <span>Deadline: <?php echo date('M j, Y', strtotime($job['deadline'])); ?></span>
                            </li>
                        <?php endif; ?>
                        <li>
                            <i class="fas fa-check"></i>
                            <span>Budget Type: <?php echo ucfirst($job['budget_type']); ?></span>
                        </li>
                    </ul>
                </div>
            </div>

            <!-- Sidebar -->
            <div class="sidebar">
                <!-- Apply Section -->
                <div class="apply-section">
                    <?php if ($proposals_count > 0): ?>
                        <div class="proposals-info">
                            <div class="proposals-count"><?php echo $proposals_count; ?></div>
                            <div>Proposals Submitted</div>
                        </div>
                    <?php endif; ?>

                    <?php if (!$auth->isLoggedIn()): ?>
                        <p style="margin-bottom: 1rem; color: #6b7280;">
                            Please log in to apply for this job
                        </p>
                        <a href="login.php" class="btn btn-primary">
                            <i class="fas fa-sign-in-alt"></i> Login to Apply
                        </a>
                    <?php elseif ($user_applied): ?>
                        <p style="margin-bottom: 1rem; color: #10b981;">
                            <i class="fas fa-check-circle"></i> You have already applied for this job
                        </p>
                        <button class="btn btn-success" disabled>
                            <i class="fas fa-check"></i> Application Submitted
                        </button>
                    <?php elseif ($can_apply): ?>
                        <p style="margin-bottom: 1rem; color: #6b7280;">
                            Interested in this project?
                        </p>
                        <a href="submit-proposal.php?job_id=<?php echo $job['id']; ?>" class="btn btn-primary">
                            <i class="fas fa-paper-plane"></i> Submit Proposal
                        </a>
                    <?php else: ?>
                        <p style="margin-bottom: 1rem; color: #6b7280;">
                            This job is no longer accepting applications
                        </p>
                        <button class="btn btn-disabled" disabled>
                            <i class="fas fa-times"></i> Applications Closed
                        </button>
                    <?php endif; ?>
                </div>

                <!-- Client Info -->
                <div class="client-info">
                    <h3 class="section-title">
                        <i class="fas fa-user"></i> About the Client
                    </h3>
                    
                    <div class="client-avatar">
                        <?php echo strtoupper(substr($job['first_name'], 0, 1) . substr($job['last_name'], 0, 1)); ?>
                    </div>
                    
                    <div class="client-name">
                        <?php echo htmlspecialchars($job['first_name'] . ' ' . $job['last_name']); ?>
                    </div>
                    
                    <div class="client-rating">
                        <?php for ($i = 1; $i <= 5; $i++): ?>
                            <i class="fas fa-star<?php echo $i <= $job['rating'] ? '' : '-o'; ?>"></i>
                        <?php endfor; ?>
                        <span>(<?php echo number_format($job['rating'], 1); ?>)</span>
                    </div>

                    <?php if ($job['location']): ?>
                        <p style="text-align: center; color: #6b7280; margin-bottom: 1rem;">
                            <i class="fas fa-map-marker-alt"></i> <?php echo htmlspecialchars($job['location']); ?>
                        </p>
                    <?php endif; ?>

                    <div class="client-stats">
                        <div class="stat-item">
                            <div class="stat-number"><?php echo $job['total_jobs']; ?></div>
                            <div class="stat-label">Jobs Posted</div>
                        </div>
                        <div class="stat-item">
                            <div class="stat-number"><?php echo CURRENCY_SYMBOL . number_format($job['total_earned'], 0); ?></div>
                            <div class="stat-label">Total Spent</div>
                        </div>
                    </div>
                </div>

                <!-- Job Stats -->
                <div class="job-stats">
                    <h3 class="section-title">
                        <i class="fas fa-chart-bar"></i> Job Statistics
                    </h3>
                    
                    <div class="stats-grid">
                        <div class="stat-item">
                            <div class="stat-number"><?php echo $proposals_count; ?></div>
                            <div class="stat-label">Proposals</div>
                        </div>
                        <div class="stat-item">
                            <div class="stat-number"><?php echo rand(50, 200); ?></div>
                            <div class="stat-label">Views</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        // Add any interactive functionality here
        document.addEventListener('DOMContentLoaded', function() {
            // Track job view (you could send this to analytics)
            console.log('Job viewed:', <?php echo $job['id']; ?>);
        });
    </script>
</body>
</html>
