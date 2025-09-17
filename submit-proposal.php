<?php
require_once 'db.php';
require_once 'config.php';

// Check if user is logged in and is a freelancer
if (!$auth->isLoggedIn()) {
    echo "<script>window.location.href = 'login.php';</script>";
    exit();
}

$user = $auth->getCurrentUser();
if ($user['user_type'] !== 'freelancer') {
    echo "<script>
        alert('Only freelancers can submit proposals.');
        window.location.href = 'index.php';
    </script>";
    exit();
}

$job_id = isset($_GET['job_id']) ? (int)$_GET['job_id'] : 0;

if ($job_id <= 0) {
    echo "<script>
        alert('Invalid job ID.');
        window.location.href = 'browse-jobs.php';
    </script>";
    exit();
}

// Get job details
$job_query = "SELECT j.*, c.name as category_name, u.first_name, u.last_name 
              FROM jobs j 
              JOIN categories c ON j.category_id = c.id 
              JOIN users u ON j.client_id = u.id 
              WHERE j.id = :job_id AND j.status = 'open'";

$job_stmt = $conn->prepare($job_query);
$job_stmt->bindParam(':job_id', $job_id);
$job_stmt->execute();
$job = $job_stmt->fetch();

if (!$job) {
    echo "<script>
        alert('Job not found or no longer accepting proposals.');
        window.location.href = 'browse-jobs.php';
    </script>";
    exit();
}

// Check if user already applied
$applied_query = "SELECT id FROM proposals WHERE job_id = :job_id AND freelancer_id = :user_id";
$applied_stmt = $conn->prepare($applied_query);
$applied_stmt->bindParam(':job_id', $job_id);
$applied_stmt->bindParam(':user_id', $user['id']);
$applied_stmt->execute();

if ($applied_stmt->rowCount() > 0) {
    echo "<script>
        alert('You have already submitted a proposal for this job.');
        window.location.href = 'job-details.php?id=$job_id';
    </script>";
    exit();
}

$error_message = '';
$success_message = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $cover_letter = sanitize_input($_POST['cover_letter']);
    $bid_amount = (float)$_POST['bid_amount'];
    $delivery_time = (int)$_POST['delivery_time'];
    
    // Validation
    if (empty($cover_letter)) {
        $error_message = 'Cover letter is required.';
    } elseif ($bid_amount <= 0) {
        $error_message = 'Bid amount must be greater than 0.';
    } elseif ($delivery_time <= 0) {
        $error_message = 'Delivery time must be greater than 0.';
    } elseif (strlen($cover_letter) < 50) {
        $error_message = 'Cover letter must be at least 50 characters long.';
    } else {
        try {
            $conn->beginTransaction();
            
            // Insert proposal
            $proposal_query = "INSERT INTO proposals (job_id, freelancer_id, cover_letter, bid_amount, delivery_time) 
                              VALUES (:job_id, :freelancer_id, :cover_letter, :bid_amount, :delivery_time)";
            
            $proposal_stmt = $conn->prepare($proposal_query);
            $proposal_stmt->bindParam(':job_id', $job_id);
            $proposal_stmt->bindParam(':freelancer_id', $user['id']);
            $proposal_stmt->bindParam(':cover_letter', $cover_letter);
            $proposal_stmt->bindParam(':bid_amount', $bid_amount);
            $proposal_stmt->bindParam(':delivery_time', $delivery_time);
            
            $proposal_stmt->execute();
            
            // Update job proposals count
            $update_query = "UPDATE jobs SET proposals_count = proposals_count + 1 WHERE id = :job_id";
            $update_stmt = $conn->prepare($update_query);
            $update_stmt->bindParam(':job_id', $job_id);
            $update_stmt->execute();
            
            $conn->commit();
            $success_message = 'Proposal submitted successfully!';
            
            echo "<script>
                setTimeout(function() {
                    window.location.href = 'job-details.php?id=$job_id';
                }, 2000);
            </script>";
            
        } catch (Exception $e) {
            $conn->rollBack();
            $error_message = 'Error submitting proposal: ' . $e->getMessage();
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Submit Proposal - <?php echo SITE_NAME; ?></title>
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
            max-width: 900px;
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

        .header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 2rem;
            border-radius: 12px;
            margin-bottom: 2rem;
            text-align: center;
        }

        .header h1 {
            font-size: 2.5rem;
            margin-bottom: 0.5rem;
        }

        .header p {
            opacity: 0.9;
            font-size: 1.1rem;
        }

        .content-grid {
            display: grid;
            grid-template-columns: 2fr 1fr;
            gap: 2rem;
        }

        .proposal-form {
            background: white;
            border-radius: 12px;
            padding: 2rem;
            box-shadow: 0 4px 6px rgba(0,0,0,0.05);
        }

        .job-summary {
            background: white;
            border-radius: 12px;
            padding: 2rem;
            box-shadow: 0 4px 6px rgba(0,0,0,0.05);
            height: fit-content;
        }

        .section-title {
            font-size: 1.3rem;
            font-weight: 600;
            color: #1f2937;
            margin-bottom: 1.5rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .form-group {
            margin-bottom: 1.5rem;
        }

        .form-group label {
            display: block;
            margin-bottom: 0.5rem;
            font-weight: 600;
            color: #374151;
        }

        .required {
            color: #ef4444;
        }

        .form-group input,
        .form-group textarea {
            width: 100%;
            padding: 0.75rem;
            border: 2px solid #e5e7eb;
            border-radius: 8px;
            font-size: 1rem;
            transition: border-color 0.3s;
            outline: none;
            font-family: inherit;
        }

        .form-group input:focus,
        .form-group textarea:focus {
            border-color: #3b82f6;
        }

        .form-group textarea {
            resize: vertical;
            min-height: 150px;
        }

        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 1rem;
        }

        .help-text {
            font-size: 0.9rem;
            color: #6b7280;
            margin-top: 0.25rem;
        }

        .character-count {
            font-size: 0.8rem;
            color: #6b7280;
            text-align: right;
            margin-top: 0.25rem;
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

        .btn-secondary {
            background-color: #6b7280;
            color: white;
        }

        .btn-secondary:hover {
            background-color: #4b5563;
        }

        .form-actions {
            display: flex;
            gap: 1rem;
            justify-content: flex-end;
            margin-top: 2rem;
        }

        .alert {
            padding: 1rem;
            border-radius: 8px;
            margin-bottom: 1rem;
            font-weight: 500;
        }

        .alert-error {
            background-color: #fef2f2;
            color: #dc2626;
            border: 1px solid #fecaca;
        }

        .alert-success {
            background-color: #f0fdf4;
            color: #16a34a;
            border: 1px solid #bbf7d0;
        }

        .job-title {
            font-size: 1.4rem;
            font-weight: 600;
            color: #1f2937;
            margin-bottom: 1rem;
        }

        .job-meta {
            display: flex;
            flex-direction: column;
            gap: 0.5rem;
            margin-bottom: 1.5rem;
            color: #6b7280;
        }

        .meta-item {
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .job-budget {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 1.5rem;
            border-radius: 8px;
            text-align: center;
            margin-bottom: 1.5rem;
        }

        .budget-amount {
            font-size: 1.8rem;
            font-weight: 700;
            margin-bottom: 0.25rem;
        }

        .budget-type {
            opacity: 0.9;
            text-transform: capitalize;
        }

        .proposal-tips {
            background: #f0f9ff;
            border: 1px solid #0ea5e9;
            border-radius: 8px;
            padding: 1.5rem;
            margin-bottom: 2rem;
        }

        .tips-title {
            font-weight: 600;
            color: #0c4a6e;
            margin-bottom: 1rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .tips-list {
            list-style: none;
            padding: 0;
        }

        .tips-list li {
            padding: 0.25rem 0;
            color: #0c4a6e;
            display: flex;
            align-items: flex-start;
            gap: 0.5rem;
        }

        .tips-list li i {
            margin-top: 0.25rem;
            color: #0ea5e9;
        }

        @media (max-width: 768px) {
            .container {
                padding: 1rem;
            }
            
            .content-grid {
                grid-template-columns: 1fr;
            }
            
            .form-row {
                grid-template-columns: 1fr;
            }
            
            .form-actions {
                flex-direction: column;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <a href="job-details.php?id=<?php echo $job_id; ?>" class="back-link">
            <i class="fas fa-arrow-left"></i> Back to Job Details
        </a>

        <div class="header">
            <h1><i class="fas fa-paper-plane"></i> Submit Your Proposal</h1>
            <p>Make a great first impression with a compelling proposal</p>
        </div>

        <div class="content-grid">
            <!-- Proposal Form -->
            <div class="proposal-form">
                <?php if ($error_message): ?>
                    <div class="alert alert-error">
                        <i class="fas fa-exclamation-circle"></i> <?php echo $error_message; ?>
                    </div>
                <?php endif; ?>

                <?php if ($success_message): ?>
                    <div class="alert alert-success">
                        <i class="fas fa-check-circle"></i> <?php echo $success_message; ?>
                    </div>
                <?php endif; ?>

                <!-- Proposal Tips -->
                <div class="proposal-tips">
                    <div class="tips-title">
                        <i class="fas fa-lightbulb"></i> Tips for a Winning Proposal
                    </div>
                    <ul class="tips-list">
                        <li><i class="fas fa-check"></i> Address the client's specific needs and requirements</li>
                        <li><i class="fas fa-check"></i> Highlight your relevant experience and skills</li>
                        <li><i class="fas fa-check"></i> Provide a realistic timeline and competitive pricing</li>
                        <li><i class="fas fa-check"></i> Ask clarifying questions to show your interest</li>
                        <li><i class="fas fa-check"></i> Keep it professional but personable</li>
                    </ul>
                </div>

                <form method="POST" action="" id="proposalForm">
                    <h2 class="section-title">
                        <i class="fas fa-edit"></i> Your Proposal
                    </h2>

                    <div class="form-group">
                        <label for="cover_letter">Cover Letter <span class="required">*</span></label>
                        <textarea id="cover_letter" name="cover_letter" required maxlength="2000"
                                  placeholder="Dear <?php echo htmlspecialchars($job['first_name']); ?>,

I am excited to submit my proposal for your project '<?php echo htmlspecialchars($job['title']); ?>'.

[Explain why you're the perfect fit for this project]
[Highlight your relevant experience and skills]
[Outline your approach to completing the work]
[Ask any clarifying questions]

I look forward to discussing this project further with you.

Best regards,
<?php echo htmlspecialchars($user['first_name']); ?>"><?php echo isset($_POST['cover_letter']) ? htmlspecialchars($_POST['cover_letter']) : ''; ?></textarea>
                        <div class="character-count">
                            <span id="charCount">0</span>/2000 characters
                        </div>
                        <div class="help-text">Write a personalized message explaining why you're the best fit for this project</div>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label for="bid_amount">Your Bid (<?php echo CURRENCY_SYMBOL; ?>) <span class="required">*</span></label>
                            <input type="number" id="bid_amount" name="bid_amount" required min="1" step="0.01"
                                   value="<?php echo isset($_POST['bid_amount']) ? $_POST['bid_amount'] : ''; ?>"
                                   placeholder="<?php echo $job['budget_min']; ?>">
                            <div class="help-text">
                                Client's budget: <?php echo CURRENCY_SYMBOL . number_format($job['budget_min'], 0); ?>
                                <?php if ($job['budget_max'] > $job['budget_min']): ?>
                                    - <?php echo CURRENCY_SYMBOL . number_format($job['budget_max'], 0); ?>
                                <?php endif; ?>
                            </div>
                        </div>
                        <div class="form-group">
                            <label for="delivery_time">Delivery Time (days) <span class="required">*</span></label>
                            <input type="number" id="delivery_time" name="delivery_time" required min="1" max="365"
                                   value="<?php echo isset($_POST['delivery_time']) ? $_POST['delivery_time'] : ''; ?>"
                                   placeholder="7">
                            <div class="help-text">How many days do you need to complete this project?</div>
                        </div>
                    </div>

                    <div class="form-actions">
                        <a href="job-details.php?id=<?php echo $job_id; ?>" class="btn btn-secondary">Cancel</a>
                        <button type="submit" class="btn btn-primary" id="submitBtn">
                            <i class="fas fa-paper-plane"></i> Submit Proposal
                        </button>
                    </div>
                </form>
            </div>

            <!-- Job Summary -->
            <div class="job-summary">
                <h2 class="section-title">
                    <i class="fas fa-briefcase"></i> Job Summary
                </h2>

                <div class="job-title">
                    <?php echo htmlspecialchars($job['title']); ?>
                </div>

                <div class="job-meta">
                    <div class="meta-item">
                        <i class="fas fa-tag"></i>
                        <span><?php echo htmlspecialchars($job['category_name']); ?></span>
                    </div>
                    <div class="meta-item">
                        <i class="fas fa-user"></i>
                        <span><?php echo htmlspecialchars($job['first_name'] . ' ' . $job['last_name']); ?></span>
                    </div>
                    <div class="meta-item">
                        <i class="fas fa-clock"></i>
                        <span>Posted <?php echo date('M j, Y', strtotime($job['created_at'])); ?></span>
                    </div>
                    <div class="meta-item">
                        <i class="fas fa-signal"></i>
                        <span><?php echo ucfirst($job['experience_level']); ?> Level</span>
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

                <div style="color: #4b5563; line-height: 1.6;">
                    <?php echo substr(nl2br(htmlspecialchars($job['description'])), 0, 300) . '...'; ?>
                </div>
            </div>
        </div>
    </div>

    <script>
        // Character counter for cover letter
        document.getElementById('cover_letter').addEventListener('input', function() {
            const charCount = this.value.length;
            document.getElementById('charCount').textContent = charCount;
            
            if (charCount > 1800) {
                document.getElementById('charCount').style.color = '#ef4444';
            } else {
                document.getElementById('charCount').style.color = '#6b7280';
            }
        });

        // Form submission
        document.getElementById('proposalForm').addEventListener('submit', function(e) {
            const submitBtn = document.getElementById('submitBtn');
            submitBtn.disabled = true;
            submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Submitting...';
        });

        // Auto-resize textarea
        document.getElementById('cover_letter').addEventListener('input', function() {
            this.style.height = 'auto';
            this.style.height = this.scrollHeight + 'px';
        });

        // Initialize character count
        document.addEventListener('DOMContentLoaded', function() {
            const coverLetter = document.getElementById('cover_letter');
            document.getElementById('charCount').textContent = coverLetter.value.length;
        });

        // Bid amount validation
        document.getElementById('bid_amount').addEventListener('input', function() {
            const clientMin = <?php echo $job['budget_min']; ?>;
            const clientMax = <?php echo $job['budget_max']; ?>;
            const bidAmount = parseFloat(this.value);
            
            if (bidAmount < clientMin * 0.5) {
                this.style.borderColor = '#ef4444';
            } else if (bidAmount > clientMax * 2) {
                this.style.borderColor = '#f59e0b';
            } else {
                this.style.borderColor = '#10b981';
            }
        });
    </script>
</body>
</html>
