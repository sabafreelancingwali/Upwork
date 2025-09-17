<?php
require_once 'db.php';
require_once 'config.php';

// Check if user is logged in and is a client
if (!$auth->isLoggedIn()) {
    echo "<script>window.location.href = 'login.php';</script>";
    exit();
}

$user = $auth->getCurrentUser();
if ($user['user_type'] !== 'client') {
    echo "<script>
        alert('Only clients can post jobs.');
        window.location.href = 'index.php';
    </script>";
    exit();
}

$error_message = '';
$success_message = '';

// Get categories and skills for form
$categories = $conn->query("SELECT * FROM categories WHERE is_active = 1 ORDER BY name")->fetchAll();
$skills = $conn->query("SELECT * FROM skills ORDER BY category, name")->fetchAll();

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $title = sanitize_input($_POST['title']);
    $description = sanitize_input($_POST['description']);
    $category_id = (int)$_POST['category_id'];
    $budget_type = sanitize_input($_POST['budget_type']);
    $budget_min = (float)$_POST['budget_min'];
    $budget_max = (float)$_POST['budget_max'];
    $duration = sanitize_input($_POST['duration']);
    $experience_level = sanitize_input($_POST['experience_level']);
    $deadline = sanitize_input($_POST['deadline']);
    $selected_skills = isset($_POST['skills']) ? $_POST['skills'] : [];
    
    // Validation
    if (empty($title) || empty($description) || empty($category_id) || empty($budget_type) || empty($experience_level)) {
        $error_message = 'Please fill in all required fields.';
    } elseif ($budget_min <= 0) {
        $error_message = 'Budget must be greater than 0.';
    } elseif ($budget_type === 'fixed' && $budget_max < $budget_min) {
        $error_message = 'Maximum budget must be greater than minimum budget.';
    } else {
        try {
            $conn->beginTransaction();
            
            // Insert job
            $job_query = "INSERT INTO jobs (client_id, category_id, title, description, budget_type, budget_min, budget_max, duration, experience_level, deadline) 
                         VALUES (:client_id, :category_id, :title, :description, :budget_type, :budget_min, :budget_max, :duration, :experience_level, :deadline)";
            
            $job_stmt = $conn->prepare($job_query);
            $job_stmt->bindParam(':client_id', $user['id']);
            $job_stmt->bindParam(':category_id', $category_id);
            $job_stmt->bindParam(':title', $title);
            $job_stmt->bindParam(':description', $description);
            $job_stmt->bindParam(':budget_type', $budget_type);
            $job_stmt->bindParam(':budget_min', $budget_min);
            $job_stmt->bindParam(':budget_max', $budget_max);
            $job_stmt->bindParam(':duration', $duration);
            $job_stmt->bindParam(':experience_level', $experience_level);
            $job_stmt->bindParam(':deadline', $deadline);
            
            $job_stmt->execute();
            $job_id = $conn->lastInsertId();
            
            // Insert job skills
            if (!empty($selected_skills)) {
                $skill_query = "INSERT INTO job_skills (job_id, skill_id) VALUES (:job_id, :skill_id)";
                $skill_stmt = $conn->prepare($skill_query);
                
                foreach ($selected_skills as $skill_id) {
                    $skill_stmt->bindParam(':job_id', $job_id);
                    $skill_stmt->bindParam(':skill_id', $skill_id);
                    $skill_stmt->execute();
                }
            }
            
            $conn->commit();
            $success_message = 'Job posted successfully!';
            
            echo "<script>
                setTimeout(function() {
                    window.location.href = 'job-details.php?id=$job_id';
                }, 2000);
            </script>";
            
        } catch (Exception $e) {
            $conn->rollBack();
            $error_message = 'Error posting job: ' . $e->getMessage();
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Post a Job - <?php echo SITE_NAME; ?></title>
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
            max-width: 800px;
            margin: 0 auto;
            padding: 2rem;
        }

        .header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 2rem 0;
            margin-bottom: 2rem;
            border-radius: 12px;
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

        .form-container {
            background: white;
            border-radius: 12px;
            padding: 2rem;
            box-shadow: 0 4px 6px rgba(0,0,0,0.05);
        }

        .form-section {
            margin-bottom: 2rem;
            padding-bottom: 2rem;
            border-bottom: 1px solid #e5e7eb;
        }

        .form-section:last-child {
            border-bottom: none;
            margin-bottom: 0;
        }

        .section-title {
            font-size: 1.3rem;
            font-weight: 600;
            color: #1f2937;
            margin-bottom: 1rem;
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
        .form-group select,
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
        .form-group select:focus,
        .form-group textarea:focus {
            border-color: #3b82f6;
        }

        .form-group textarea {
            resize: vertical;
            min-height: 120px;
        }

        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 1rem;
        }

        .budget-type-selector {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 1rem;
            margin-top: 0.5rem;
        }

        .budget-option {
            position: relative;
        }

        .budget-option input[type="radio"] {
            position: absolute;
            opacity: 0;
        }

        .budget-option label {
            display: block;
            padding: 1rem;
            border: 2px solid #e5e7eb;
            border-radius: 8px;
            text-align: center;
            cursor: pointer;
            transition: all 0.3s;
            background: #f9fafb;
        }

        .budget-option input[type="radio"]:checked + label {
            border-color: #3b82f6;
            background: #eff6ff;
            color: #1d4ed8;
        }

        .skills-selector {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(200px, 1fr));
            gap: 0.5rem;
            max-height: 200px;
            overflow-y: auto;
            border: 2px solid #e5e7eb;
            border-radius: 8px;
            padding: 1rem;
            background: #f9fafb;
        }

        .skill-item {
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .skill-item input[type="checkbox"] {
            width: auto;
        }

        .experience-levels {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 1rem;
            margin-top: 0.5rem;
        }

        .experience-option {
            position: relative;
        }

        .experience-option input[type="radio"] {
            position: absolute;
            opacity: 0;
        }

        .experience-option label {
            display: block;
            padding: 1rem;
            border: 2px solid #e5e7eb;
            border-radius: 8px;
            text-align: center;
            cursor: pointer;
            transition: all 0.3s;
            background: #f9fafb;
        }

        .experience-option input[type="radio"]:checked + label {
            border-color: #3b82f6;
            background: #eff6ff;
            color: #1d4ed8;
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

        @media (max-width: 768px) {
            .container {
                padding: 1rem;
            }
            
            .form-row {
                grid-template-columns: 1fr;
            }
            
            .budget-type-selector,
            .experience-levels {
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
        <a href="index.php" class="back-link">
            <i class="fas fa-arrow-left"></i> Back to Home
        </a>

        <div class="header">
            <h1><i class="fas fa-plus-circle"></i> Post a New Job</h1>
            <p>Find the perfect freelancer for your project</p>
        </div>

        <div class="form-container">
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

            <form method="POST" action="" id="jobForm">
                <!-- Job Details Section -->
                <div class="form-section">
                    <h2 class="section-title">
                        <i class="fas fa-info-circle"></i> Job Details
                    </h2>

                    <div class="form-group">
                        <label for="title">Job Title <span class="required">*</span></label>
                        <input type="text" id="title" name="title" required maxlength="200"
                               value="<?php echo isset($_POST['title']) ? htmlspecialchars($_POST['title']) : ''; ?>"
                               placeholder="e.g., Build a responsive website for my business">
                        <div class="help-text">Write a clear, descriptive title for your project</div>
                    </div>

                    <div class="form-group">
                        <label for="category_id">Category <span class="required">*</span></label>
                        <select id="category_id" name="category_id" required>
                            <option value="">Select a category</option>
                            <?php foreach ($categories as $category): ?>
                                <option value="<?php echo $category['id']; ?>"
                                        <?php echo (isset($_POST['category_id']) && $_POST['category_id'] == $category['id']) ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($category['name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="description">Project Description <span class="required">*</span></label>
                        <textarea id="description" name="description" required maxlength="5000"
                                  placeholder="Describe your project in detail. Include requirements, expectations, and any specific instructions..."><?php echo isset($_POST['description']) ? htmlspecialchars($_POST['description']) : ''; ?></textarea>
                        <div class="character-count">
                            <span id="charCount">0</span>/5000 characters
                        </div>
                    </div>
                </div>

                <!-- Budget Section -->
                <div class="form-section">
                    <h2 class="section-title">
                        <i class="fas fa-dollar-sign"></i> Budget & Timeline
                    </h2>

                    <div class="form-group">
                        <label>Budget Type <span class="required">*</span></label>
                        <div class="budget-type-selector">
                            <div class="budget-option">
                                <input type="radio" id="fixed" name="budget_type" value="fixed" required>
                                <label for="fixed">
                                    <strong>Fixed Price</strong>
                                    <br><small>One-time payment for the entire project</small>
                                </label>
                            </div>
                            <div class="budget-option">
                                <input type="radio" id="hourly" name="budget_type" value="hourly" required>
                                <label for="hourly">
                                    <strong>Hourly Rate</strong>
                                    <br><small>Pay by the hour for ongoing work</small>
                                </label>
                            </div>
                        </div>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label for="budget_min">Minimum Budget ($) <span class="required">*</span></label>
                            <input type="number" id="budget_min" name="budget_min" required min="1" step="0.01"
                                   value="<?php echo isset($_POST['budget_min']) ? $_POST['budget_min'] : ''; ?>"
                                   placeholder="100">
                        </div>
                        <div class="form-group">
                            <label for="budget_max">Maximum Budget ($)</label>
                            <input type="number" id="budget_max" name="budget_max" min="1" step="0.01"
                                   value="<?php echo isset($_POST['budget_max']) ? $_POST['budget_max'] : ''; ?>"
                                   placeholder="500">
                        </div>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label for="duration">Project Duration</label>
                            <select id="duration" name="duration">
                                <option value="">Select duration</option>
                                <option value="Less than 1 week">Less than 1 week</option>
                                <option value="1-2 weeks">1-2 weeks</option>
                                <option value="2-4 weeks">2-4 weeks</option>
                                <option value="1-2 months">1-2 months</option>
                                <option value="2-6 months">2-6 months</option>
                                <option value="More than 6 months">More than 6 months</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label for="deadline">Deadline</label>
                            <input type="date" id="deadline" name="deadline"
                                   value="<?php echo isset($_POST['deadline']) ? $_POST['deadline'] : ''; ?>"
                                   min="<?php echo date('Y-m-d'); ?>">
                        </div>
                    </div>
                </div>

                <!-- Skills & Experience Section -->
                <div class="form-section">
                    <h2 class="section-title">
                        <i class="fas fa-cogs"></i> Skills & Experience
                    </h2>

                    <div class="form-group">
                        <label>Required Skills</label>
                        <div class="skills-selector">
                            <?php foreach ($skills as $skill): ?>
                                <div class="skill-item">
                                    <input type="checkbox" id="skill_<?php echo $skill['id']; ?>" 
                                           name="skills[]" value="<?php echo $skill['id']; ?>">
                                    <label for="skill_<?php echo $skill['id']; ?>">
                                        <?php echo htmlspecialchars($skill['name']); ?>
                                    </label>
                                </div>
                            <?php endforeach; ?>
                        </div>
                        <div class="help-text">Select the skills required for this project</div>
                    </div>

                    <div class="form-group">
                        <label>Experience Level <span class="required">*</span></label>
                        <div class="experience-levels">
                            <div class="experience-option">
                                <input type="radio" id="entry" name="experience_level" value="entry" required>
                                <label for="entry">
                                    <strong>Entry Level</strong>
                                    <br><small>New freelancers</small>
                                </label>
                            </div>
                            <div class="experience-option">
                                <input type="radio" id="intermediate" name="experience_level" value="intermediate" required>
                                <label for="intermediate">
                                    <strong>Intermediate</strong>
                                    <br><small>Some experience</small>
                                </label>
                            </div>
                            <div class="experience-option">
                                <input type="radio" id="expert" name="experience_level" value="expert" required>
                                <label for="expert">
                                    <strong>Expert</strong>
                                    <br><small>Highly experienced</small>
                                </label>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="form-actions">
                    <a href="index.php" class="btn btn-secondary">Cancel</a>
                    <button type="submit" class="btn btn-primary" id="submitBtn">
                        <i class="fas fa-plus-circle"></i> Post Job
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script>
        // Character counter for description
        document.getElementById('description').addEventListener('input', function() {
            const charCount = this.value.length;
            document.getElementById('charCount').textContent = charCount;
            
            if (charCount > 4500) {
                document.getElementById('charCount').style.color = '#ef4444';
            } else {
                document.getElementById('charCount').style.color = '#6b7280';
            }
        });

        // Budget type change handler
        document.querySelectorAll('input[name="budget_type"]').forEach(radio => {
            radio.addEventListener('change', function() {
                const budgetMaxField = document.getElementById('budget_max');
                const budgetMaxLabel = budgetMaxField.previousElementSibling;
                
                if (this.value === 'hourly') {
                    budgetMaxLabel.textContent = 'Maximum Rate ($/hr)';
                    budgetMaxField.placeholder = '50';
                } else {
                    budgetMaxLabel.textContent = 'Maximum Budget ($)';
                    budgetMaxField.placeholder = '500';
                }
            });
        });

        // Form submission
        document.getElementById('jobForm').addEventListener('submit', function(e) {
            const submitBtn = document.getElementById('submitBtn');
            submitBtn.disabled = true;
            submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Posting Job...';
        });

        // Auto-resize textarea
        document.getElementById('description').addEventListener('input', function() {
            this.style.height = 'auto';
            this.style.height = this.scrollHeight + 'px';
        });

        // Initialize character count
        document.addEventListener('DOMContentLoaded', function() {
            const description = document.getElementById('description');
            document.getElementById('charCount').textContent = description.value.length;
        });
    </script>
</body>
</html>
