<?php
require_once 'db.php';
require_once 'config.php';

$user_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($user_id <= 0) {
    echo "<script>
        alert('Invalid user ID.');
        window.location.href = 'browse-freelancers.php';
    </script>";
    exit();
}

// Get user profile
$profile_query = "SELECT u.*, COUNT(DISTINCT c.id) as completed_jobs, AVG(r.rating) as avg_rating, COUNT(DISTINCT r.id) as review_count
                  FROM users u 
                  LEFT JOIN contracts c ON u.id = c.freelancer_id AND c.status = 'completed'
                  LEFT JOIN reviews r ON u.id = r.reviewee_id
                  WHERE u.id = :user_id AND u.user_type = 'freelancer' AND u.is_active = 1
                  GROUP BY u.id";

$profile_stmt = $conn->prepare($profile_query);
$profile_stmt->bindParam(':user_id', $user_id);
$profile_stmt->execute();
$profile = $profile_stmt->fetch();

if (!$profile) {
    echo "<script>
        alert('Freelancer not found.');
        window.location.href = 'browse-freelancers.php';
    </script>";
    exit();
}

// Get user skills
$skills_query = "SELECT s.name, us.proficiency_level 
                FROM user_skills us 
                JOIN skills s ON us.skill_id = s.id 
                WHERE us.user_id = :user_id 
                ORDER BY us.proficiency_level DESC, s.name";
$skills_stmt = $conn->prepare($skills_query);
$skills_stmt->bindParam(':user_id', $user_id);
$skills_stmt->execute();
$skills = $skills_stmt->fetchAll();

// Get portfolio items
$portfolio_query = "SELECT * FROM portfolio WHERE user_id = :user_id ORDER BY created_at DESC";
$portfolio_stmt = $conn->prepare($portfolio_query);
$portfolio_stmt->bindParam(':user_id', $user_id);
$portfolio_stmt->execute();
$portfolio = $portfolio_stmt->fetchAll();

// Get recent reviews
$reviews_query = "SELECT r.*, u.first_name, u.last_name, c.title as project_title
                  FROM reviews r 
                  JOIN users u ON r.reviewer_id = u.id
                  JOIN contracts c ON r.contract_id = c.id
                  WHERE r.reviewee_id = :user_id 
                  ORDER BY r.created_at DESC 
                  LIMIT 5";
$reviews_stmt = $conn->prepare($reviews_query);
$reviews_stmt->bindParam(':user_id', $user_id);
$reviews_stmt->execute();
$reviews = $reviews_stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($profile['first_name'] . ' ' . $profile['last_name']); ?> - <?php echo SITE_NAME; ?></title>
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
            max-width: 1200px;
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

        .profile-header {
            background: white;
            border-radius: 12px;
            padding: 2rem;
            margin-bottom: 2rem;
            box-shadow: 0 4px 6px rgba(0,0,0,0.05);
        }

        .profile-top {
            display: flex;
            align-items: flex-start;
            gap: 2rem;
            margin-bottom: 2rem;
        }

        .profile-avatar {
            width: 120px;
            height: 120px;
            border-radius: 50%;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 3rem;
            font-weight: bold;
            flex-shrink: 0;
        }

        .profile-info {
            flex: 1;
        }

        .profile-name {
            font-size: 2.5rem;
            font-weight: 700;
            color: #1f2937;
            margin-bottom: 0.5rem;
        }

        .profile-title {
            font-size: 1.2rem;
            color: #6b7280;
            margin-bottom: 1rem;
        }

        .profile-rating {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            margin-bottom: 1rem;
        }

        .rating-stars {
            color: #fbbf24;
        }

        .rating-text {
            color: #6b7280;
        }

        .profile-meta {
            display: flex;
            flex-wrap: wrap;
            gap: 2rem;
            color: #6b7280;
        }

        .meta-item {
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .profile-actions {
            display: flex;
            gap: 1rem;
            margin-top: 1rem;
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

        .btn-outline {
            background: transparent;
            color: #3b82f6;
            border: 2px solid #3b82f6;
        }

        .btn-outline:hover {
            background: #3b82f6;
            color: white;
        }

        .profile-content {
            display: grid;
            grid-template-columns: 2fr 1fr;
            gap: 2rem;
        }

        .main-content {
            display: flex;
            flex-direction: column;
            gap: 2rem;
        }

        .sidebar {
            display: flex;
            flex-direction: column;
            gap: 2rem;
        }

        .section {
            background: white;
            border-radius: 12px;
            padding: 2rem;
            box-shadow: 0 4px 6px rgba(0,0,0,0.05);
        }

        .section-title {
            font-size: 1.5rem;
            font-weight: 600;
            color: #1f2937;
            margin-bottom: 1.5rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .bio-text {
            color: #4b5563;
            line-height: 1.8;
            white-space: pre-line;
        }

        .skills-grid {
            display: flex;
            flex-wrap: wrap;
            gap: 0.75rem;
        }

        .skill-tag {
            background: #e0e7ff;
            color: #3730a3;
            padding: 0.5rem 1rem;
            border-radius: 20px;
            font-size: 0.9rem;
            font-weight: 500;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .skill-level {
            font-size: 0.7rem;
            background: rgba(255,255,255,0.3);
            padding: 0.2rem 0.5rem;
            border-radius: 10px;
            text-transform: uppercase;
        }

        .portfolio-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 1.5rem;
        }

        .portfolio-item {
            border: 1px solid #e5e7eb;
            border-radius: 8px;
            overflow: hidden;
            transition: all 0.3s;
            cursor: pointer;
        }

        .portfolio-item:hover {
            transform: translateY(-3px);
            box-shadow: 0 10px 25px rgba(0,0,0,0.1);
        }

        .portfolio-image {
            width: 100%;
            height: 150px;
            background: linear-gradient(135deg, #f3f4f6 0%, #e5e7eb 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            color: #9ca3af;
            font-size: 2rem;
        }

        .portfolio-info {
            padding: 1rem;
        }

        .portfolio-title {
            font-weight: 600;
            margin-bottom: 0.5rem;
            color: #1f2937;
        }

        .portfolio-description {
            color: #6b7280;
            font-size: 0.9rem;
        }

        .reviews-list {
            display: flex;
            flex-direction: column;
            gap: 1.5rem;
        }

        .review-item {
            padding: 1.5rem;
            background: #f8fafc;
            border-radius: 8px;
            border-left: 4px solid #3b82f6;
        }

        .review-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1rem;
        }

        .reviewer-info {
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .reviewer-name {
            font-weight: 600;
            color: #1f2937;
        }

        .review-rating {
            color: #fbbf24;
        }

        .review-text {
            color: #4b5563;
            line-height: 1.6;
        }

        .project-title {
            font-size: 0.9rem;
            color: #6b7280;
            margin-top: 0.5rem;
        }

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 1rem;
        }

        .stat-item {
            text-align: center;
            padding: 1.5rem;
            background: #f8fafc;
            border-radius: 8px;
        }

        .stat-number {
            font-size: 2rem;
            font-weight: 700;
            color: #3b82f6;
            margin-bottom: 0.5rem;
        }

        .stat-label {
            color: #6b7280;
            font-size: 0.9rem;
            text-transform: uppercase;
        }

        .hourly-rate {
            text-align: center;
            padding: 2rem;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border-radius: 12px;
        }

        .rate-amount {
            font-size: 2.5rem;
            font-weight: 700;
            margin-bottom: 0.5rem;
        }

        .rate-label {
            opacity: 0.9;
        }

        .contact-info {
            display: flex;
            flex-direction: column;
            gap: 1rem;
        }

        .contact-item {
            display: flex;
            align-items: center;
            gap: 0.75rem;
            color: #6b7280;
        }

        .contact-item i {
            width: 20px;
            color: #3b82f6;
        }

        .no-content {
            text-align: center;
            color: #6b7280;
            padding: 2rem;
        }

        @media (max-width: 768px) {
            .container {
                padding: 1rem;
            }
            
            .profile-top {
                flex-direction: column;
                text-align: center;
            }
            
            .profile-content {
                grid-template-columns: 1fr;
            }
            
            .profile-meta {
                justify-content: center;
            }
            
            .profile-actions {
                justify-content: center;
            }
            
            .stats-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <a href="browse-freelancers.php" class="back-link">
            <i class="fas fa-arrow-left"></i> Back to Freelancers
        </a>

        <!-- Profile Header -->
        <div class="profile-header">
            <div class="profile-top">
                <div class="profile-avatar">
                    <?php echo strtoupper(substr($profile['first_name'], 0, 1) . substr($profile['last_name'], 0, 1)); ?>
                </div>
                
                <div class="profile-info">
                    <h1 class="profile-name">
                        <?php echo htmlspecialchars($profile['first_name'] . ' ' . $profile['last_name']); ?>
                    </h1>
                    
                    <div class="profile-title">
                        Professional Freelancer
                    </div>
                    
                    <div class="profile-rating">
                        <div class="rating-stars">
                            <?php 
                            $rating = $profile['avg_rating'] ?: $profile['rating'];
                            for ($i = 1; $i <= 5; $i++): 
                            ?>
                                <i class="fas fa-star<?php echo $i <= $rating ? '' : '-o'; ?>"></i>
                            <?php endfor; ?>
                        </div>
                        <span class="rating-text">
                            <?php echo number_format($rating, 1); ?> 
                            (<?php echo $profile['review_count']; ?> reviews)
                        </span>
                    </div>
                    
                    <div class="profile-meta">
                        <?php if ($profile['location']): ?>
                            <div class="meta-item">
                                <i class="fas fa-map-marker-alt"></i>
                                <span><?php echo htmlspecialchars($profile['location']); ?></span>
                            </div>
                        <?php endif; ?>
                        <div class="meta-item">
                            <i class="fas fa-briefcase"></i>
                            <span><?php echo $profile['completed_jobs']; ?> jobs completed</span>
                        </div>
                        <div class="meta-item">
                            <i class="fas fa-calendar"></i>
                            <span>Member since <?php echo date('M Y', strtotime($profile['created_at'])); ?></span>
                        </div>
                    </div>
                    
                    <?php if ($auth->isLoggedIn()): ?>
                        <div class="profile-actions">
                            <a href="send-message.php?to=<?php echo $profile['id']; ?>" class="btn btn-primary">
                                <i class="fas fa-envelope"></i> Send Message
                            </a>
                            <a href="#" class="btn btn-outline" onclick="inviteToJob()">
                                <i class="fas fa-handshake"></i> Invite to Job
                            </a>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <div class="profile-content">
            <!-- Main Content -->
            <div class="main-content">
                <!-- About Section -->
                <div class="section">
                    <h2 class="section-title">
                        <i class="fas fa-user"></i> About Me
                    </h2>
                    <?php if ($profile['bio']): ?>
                        <div class="bio-text">
                            <?php echo nl2br(htmlspecialchars($profile['bio'])); ?>
                        </div>
                    <?php else: ?>
                        <div class="no-content">
                            <i class="fas fa-info-circle"></i>
                            <p>No bio available</p>
                        </div>
                    <?php endif; ?>
                </div>

                <!-- Skills Section -->
                <div class="section">
                    <h2 class="section-title">
                        <i class="fas fa-cogs"></i> Skills & Expertise
                    </h2>
                    <?php if (!empty($skills)): ?>
                        <div class="skills-grid">
                            <?php foreach ($skills as $skill): ?>
                                <div class="skill-tag">
                                    <?php echo htmlspecialchars($skill['name']); ?>
                                    <span class="skill-level"><?php echo $skill['proficiency_level']; ?></span>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <div class="no-content">
                            <i class="fas fa-cogs"></i>
                            <p>No skills listed</p>
                        </div>
                    <?php endif; ?>
                </div>

                <!-- Portfolio Section -->
                <div class="section">
                    <h2 class="section-title">
                        <i class="fas fa-folder"></i> Portfolio
                    </h2>
                    <?php if (!empty($portfolio)): ?>
                        <div class="portfolio-grid">
                            <?php foreach ($portfolio as $item): ?>
                                <div class="portfolio-item" onclick="viewPortfolioItem(<?php echo $item['id']; ?>)">
                                    <div class="portfolio-image">
                                        <?php if ($item['image_url']): ?>
                                            <img src="<?php echo htmlspecialchars($item['image_url']); ?>" 
                                                 alt="<?php echo htmlspecialchars($item['title']); ?>"
                                                 style="width: 100%; height: 100%; object-fit: cover;">
                                        <?php else: ?>
                                            <i class="fas fa-image"></i>
                                        <?php endif; ?>
                                    </div>
                                    <div class="portfolio-info">
                                        <div class="portfolio-title">
                                            <?php echo htmlspecialchars($item['title']); ?>
                                        </div>
                                        <?php if ($item['description']): ?>
                                            <div class="portfolio-description">
                                                <?php echo substr(htmlspecialchars($item['description']), 0, 100) . '...'; ?>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <div class="no-content">
                            <i class="fas fa-folder-open"></i>
                            <p>No portfolio items available</p>
                        </div>
                    <?php endif; ?>
                </div>

                <!-- Reviews Section -->
                <div class="section">
                    <h2 class="section-title">
                        <i class="fas fa-star"></i> Client Reviews
                    </h2>
                    <?php if (!empty($reviews)): ?>
                        <div class="reviews-list">
                            <?php foreach ($reviews as $review): ?>
                                <div class="review-item">
                                    <div class="review-header">
                                        <div class="reviewer-info">
                                            <span class="reviewer-name">
                                                <?php echo htmlspecialchars($review['first_name'] . ' ' . $review['last_name']); ?>
                                            </span>
                                        </div>
                                        <div class="review-rating">
                                            <?php for ($i = 1; $i <= 5; $i++): ?>
                                                <i class="fas fa-star<?php echo $i <= $review['rating'] ? '' : '-o'; ?>"></i>
                                            <?php endfor; ?>
                                        </div>
                                    </div>
                                    <?php if ($review['comment']): ?>
                                        <div class="review-text">
                                            <?php echo nl2br(htmlspecialchars($review['comment'])); ?>
                                        </div>
                                    <?php endif; ?>
                                    <div class="project-title">
                                        Project: <?php echo htmlspecialchars($review['project_title']); ?>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <div class="no-content">
                            <i class="fas fa-star-o"></i>
                            <p>No reviews yet</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Sidebar -->
            <div class="sidebar">
                <!-- Hourly Rate -->
                <div class="hourly-rate">
                    <div class="rate-amount">
                        <?php echo CURRENCY_SYMBOL . number_format($profile['hourly_rate'], 0); ?>
                    </div>
                    <div class="rate-label">per hour</div>
                </div>

                <!-- Stats -->
                <div class="section">
                    <h3 class="section-title">
                        <i class="fas fa-chart-bar"></i> Statistics
                    </h3>
                    <div class="stats-grid">
                        <div class="stat-item">
                            <div class="stat-number"><?php echo $profile['completed_jobs']; ?></div>
                            <div class="stat-label">Jobs Completed</div>
                        </div>
                        <div class="stat-item">
                            <div class="stat-number"><?php echo CURRENCY_SYMBOL . number_format($profile['total_earned'], 0); ?></div>
                            <div class="stat-label">Total Earned</div>
                        </div>
                        <div class="stat-item">
                            <div class="stat-number"><?php echo number_format($rating, 1); ?></div>
                            <div class="stat-label">Average Rating</div>
                        </div>
                        <div class="stat-item">
                            <div class="stat-number"><?php echo $profile['review_count']; ?></div>
                            <div class="stat-label">Reviews</div>
                        </div>
                    </div>
                </div>

                <!-- Contact Info -->
                <div class="section">
                    <h3 class="section-title">
                        <i class="fas fa-address-card"></i> Contact Info
                    </h3>
                    <div class="contact-info">
                        <?php if ($profile['location']): ?>
                            <div class="contact-item">
                                <i class="fas fa-map-marker-alt"></i>
                                <span><?php echo htmlspecialchars($profile['location']); ?></span>
                            </div>
                        <?php endif; ?>
                        <?php if ($profile['phone']): ?>
                            <div class="contact-item">
                                <i class="fas fa-phone"></i>
                                <span><?php echo htmlspecialchars($profile['phone']); ?></span>
                            </div>
                        <?php endif; ?>
                        <div class="contact-item">
                            <i class="fas fa-calendar"></i>
                            <span>Joined <?php echo date('M Y', strtotime($profile['created_at'])); ?></span>
                        </div>
                        <?php if ($profile['is_verified']): ?>
                            <div class="contact-item">
                                <i class="fas fa-check-circle" style="color: #10b981;"></i>
                                <span>Verified Account</span>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        function viewPortfolioItem(itemId) {
            // You could implement a modal or separate page for portfolio details
            console.log('View portfolio item:', itemId);
        }

        function inviteToJob() {
            alert('Job invitation feature coming soon!');
        }

        // Add smooth scrolling for any anchor links
        document.querySelectorAll('a[href^="#"]').forEach(anchor => {
            anchor.addEventListener('click', function (e) {
                e.preventDefault();
                const target = document.querySelector(this.getAttribute('href'));
                if (target) {
                    target.scrollIntoView({
                        behavior: 'smooth',
                        block: 'start'
                    });
                }
            });
        });
    </script>
</body>
</html>
