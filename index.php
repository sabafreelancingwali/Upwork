<?php
require_once 'db.php';
require_once 'config.php';

// Get featured jobs
$featured_jobs_query = "SELECT j.*, c.name as category_name, u.first_name, u.last_name, u.rating 
                       FROM jobs j 
                       JOIN categories c ON j.category_id = c.id 
                       JOIN users u ON j.client_id = u.id 
                       WHERE j.status = 'open' 
                       ORDER BY j.featured DESC, j.created_at DESC 
                       LIMIT 6";
$featured_jobs = $conn->query($featured_jobs_query)->fetchAll();

// Get categories
$categories_query = "SELECT * FROM categories WHERE is_active = 1 ORDER BY name";
$categories = $conn->query($categories_query)->fetchAll();

// Get top freelancers
$freelancers_query = "SELECT u.*, COUNT(c.id) as completed_jobs 
                     FROM users u 
                     LEFT JOIN contracts c ON u.id = c.freelancer_id AND c.status = 'completed'
                     WHERE u.user_type = 'freelancer' AND u.is_active = 1 
                     GROUP BY u.id 
                     ORDER BY u.rating DESC, completed_jobs DESC 
                     LIMIT 8";
$top_freelancers = $conn->query($freelancers_query)->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo SITE_NAME; ?> - Find the Perfect Freelancer</title>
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
            padding: 0 20px;
        }

        /* Header Styles */
        .header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 1rem 0;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }

        .nav {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
        }

        .logo {
            font-size: 1.8rem;
            font-weight: bold;
            text-decoration: none;
            color: white;
        }

        .nav-links {
            display: flex;
            list-style: none;
            gap: 2rem;
            align-items: center;
        }

        .nav-links a {
            color: white;
            text-decoration: none;
            font-weight: 500;
            transition: opacity 0.3s;
        }

        .nav-links a:hover {
            opacity: 0.8;
        }

        .auth-buttons {
            display: flex;
            gap: 1rem;
        }

        .btn {
            padding: 0.75rem 1.5rem;
            border: none;
            border-radius: 8px;
            font-weight: 600;
            text-decoration: none;
            cursor: pointer;
            transition: all 0.3s;
            display: inline-block;
            text-align: center;
        }

        .btn-primary {
            background-color: #3b82f6;
            color: white;
        }

        .btn-primary:hover {
            background-color: #2563eb;
            transform: translateY(-2px);
        }

        .btn-outline {
            background-color: transparent;
            color: white;
            border: 2px solid white;
        }

        .btn-outline:hover {
            background-color: white;
            color: #667eea;
        }

        /* Hero Section */
        .hero {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 4rem 0;
            text-align: center;
        }

        .hero h1 {
            font-size: 3rem;
            margin-bottom: 1rem;
            font-weight: 700;
        }

        .hero p {
            font-size: 1.2rem;
            margin-bottom: 2rem;
            opacity: 0.9;
        }

        .search-box {
            max-width: 600px;
            margin: 0 auto;
            display: flex;
            background: white;
            border-radius: 12px;
            overflow: hidden;
            box-shadow: 0 10px 30px rgba(0,0,0,0.2);
        }

        .search-box input {
            flex: 1;
            padding: 1rem;
            border: none;
            font-size: 1rem;
            outline: none;
        }

        .search-box button {
            background-color: #10b981;
            color: white;
            border: none;
            padding: 1rem 2rem;
            font-weight: 600;
            cursor: pointer;
            transition: background-color 0.3s;
        }

        .search-box button:hover {
            background-color: #059669;
        }

        /* Stats Section */
        .stats {
            background: white;
            padding: 3rem 0;
            margin-top: -2rem;
            position: relative;
            z-index: 10;
        }

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 2rem;
            text-align: center;
        }

        .stat-item h3 {
            font-size: 2.5rem;
            color: #3b82f6;
            margin-bottom: 0.5rem;
        }

        .stat-item p {
            color: #6b7280;
            font-weight: 500;
        }

        /* Categories Section */
        .categories {
            padding: 4rem 0;
            background: #f8fafc;
        }

        .section-title {
            text-align: center;
            font-size: 2.5rem;
            margin-bottom: 3rem;
            color: #1f2937;
        }

        .categories-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 2rem;
        }

        .category-card {
            background: white;
            padding: 2rem;
            border-radius: 12px;
            text-align: center;
            box-shadow: 0 4px 6px rgba(0,0,0,0.05);
            transition: all 0.3s;
            cursor: pointer;
        }

        .category-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 25px rgba(0,0,0,0.1);
        }

        .category-card i {
            font-size: 3rem;
            color: #3b82f6;
            margin-bottom: 1rem;
        }

        .category-card h3 {
            margin-bottom: 1rem;
            color: #1f2937;
        }

        /* Featured Jobs */
        .featured-jobs {
            padding: 4rem 0;
            background: white;
        }

        .jobs-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(350px, 1fr));
            gap: 2rem;
        }

        .job-card {
            background: #f8fafc;
            padding: 2rem;
            border-radius: 12px;
            border-left: 4px solid #3b82f6;
            transition: all 0.3s;
        }

        .job-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 25px rgba(0,0,0,0.1);
        }

        .job-title {
            font-size: 1.3rem;
            font-weight: 600;
            margin-bottom: 1rem;
            color: #1f2937;
        }

        .job-meta {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1rem;
            font-size: 0.9rem;
            color: #6b7280;
        }

        .job-budget {
            font-weight: 600;
            color: #10b981;
            font-size: 1.1rem;
        }

        .job-description {
            color: #4b5563;
            margin-bottom: 1rem;
            line-height: 1.6;
        }

        .job-skills {
            display: flex;
            flex-wrap: wrap;
            gap: 0.5rem;
            margin-bottom: 1rem;
        }

        .skill-tag {
            background: #e0e7ff;
            color: #3730a3;
            padding: 0.25rem 0.75rem;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 500;
        }

        /* Top Freelancers */
        .top-freelancers {
            padding: 4rem 0;
            background: #f8fafc;
        }

        .freelancers-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 2rem;
        }

        .freelancer-card {
            background: white;
            padding: 2rem;
            border-radius: 12px;
            text-align: center;
            box-shadow: 0 4px 6px rgba(0,0,0,0.05);
            transition: all 0.3s;
        }

        .freelancer-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 25px rgba(0,0,0,0.1);
        }

        .freelancer-avatar {
            width: 80px;
            height: 80px;
            border-radius: 50%;
            margin: 0 auto 1rem;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 2rem;
            font-weight: bold;
        }

        .rating {
            color: #fbbf24;
            margin: 0.5rem 0;
        }

        /* Footer */
        .footer {
            background: #1f2937;
            color: white;
            padding: 3rem 0 1rem;
        }

        .footer-content {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 2rem;
            margin-bottom: 2rem;
        }

        .footer-section h3 {
            margin-bottom: 1rem;
            color: #3b82f6;
        }

        .footer-section a {
            color: #d1d5db;
            text-decoration: none;
            display: block;
            margin-bottom: 0.5rem;
            transition: color 0.3s;
        }

        .footer-section a:hover {
            color: #3b82f6;
        }

        .footer-bottom {
            text-align: center;
            padding-top: 2rem;
            border-top: 1px solid #374151;
            color: #9ca3af;
        }

        /* Responsive Design */
        @media (max-width: 768px) {
            .hero h1 {
                font-size: 2rem;
            }
            
            .search-box {
                flex-direction: column;
            }
            
            .nav-links {
                display: none;
            }
            
            .stats-grid {
                grid-template-columns: repeat(2, 1fr);
            }
        }

        /* Notification Styles */
        .notification {
            position: fixed;
            top: 20px;
            right: 20px;
            padding: 1rem 1.5rem;
            border-radius: 8px;
            color: white;
            font-weight: 500;
            z-index: 1000;
            transform: translateX(400px);
            transition: transform 0.3s;
        }

        .notification.show {
            transform: translateX(0);
        }

        .notification.success {
            background-color: #10b981;
        }

        .notification.error {
            background-color: #ef4444;
        }

        .notification.info {
            background-color: #3b82f6;
        }
    </style>
</head>
<body>
    <!-- Header -->
    <header class="header">
        <div class="container">
            <nav class="nav">
                <a href="index.php" class="logo">
                    <i class="fas fa-briefcase"></i> <?php echo SITE_NAME; ?>
                </a>
                
                <ul class="nav-links">
                    <li><a href="browse-jobs.php">Find Work</a></li>
                    <li><a href="browse-freelancers.php">Find Talent</a></li>
                    <li><a href="#categories">Categories</a></li>
                    <li><a href="#about">About</a></li>
                </ul>
                
                <div class="auth-buttons">
                    <?php if ($auth->isLoggedIn()): ?>
                        <?php $user = $auth->getCurrentUser(); ?>
                        <a href="dashboard.php" class="btn btn-outline">
                            <i class="fas fa-user"></i> <?php echo $user['first_name']; ?>
                        </a>
                        <a href="logout.php" class="btn btn-primary">Logout</a>
                    <?php else: ?>
                        <a href="login.php" class="btn btn-outline">Login</a>
                        <a href="register.php" class="btn btn-primary">Sign Up</a>
                    <?php endif; ?>
                </div>
            </nav>
        </div>
    </header>

    <!-- Hero Section -->
    <section class="hero">
        <div class="container">
            <h1>Find the Perfect Freelancer</h1>
            <p>Connect with skilled professionals and get your projects done efficiently</p>
            
            <div class="search-box">
                <input type="text" placeholder="Search for services..." id="searchInput">
                <button type="button" onclick="searchJobs()">
                    <i class="fas fa-search"></i> Search
                </button>
            </div>
        </div>
    </section>

    <!-- Stats Section -->
    <section class="stats">
        <div class="container">
            <div class="stats-grid">
                <div class="stat-item">
                    <h3>10K+</h3>
                    <p>Active Freelancers</p>
                </div>
                <div class="stat-item">
                    <h3>5K+</h3>
                    <p>Projects Completed</p>
                </div>
                <div class="stat-item">
                    <h3>98%</h3>
                    <p>Client Satisfaction</p>
                </div>
                <div class="stat-item">
                    <h3>24/7</h3>
                    <p>Support Available</p>
                </div>
            </div>
        </div>
    </section>

    <!-- Categories Section -->
    <section class="categories" id="categories">
        <div class="container">
            <h2 class="section-title">Popular Categories</h2>
            <div class="categories-grid">
                <?php foreach ($categories as $category): ?>
                <div class="category-card" onclick="browseCategory(<?php echo $category['id']; ?>)">
                    <i class="<?php echo $category['icon']; ?>"></i>
                    <h3><?php echo htmlspecialchars($category['name']); ?></h3>
                    <p><?php echo htmlspecialchars($category['description']); ?></p>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <!-- Featured Jobs -->
    <section class="featured-jobs">
        <div class="container">
            <h2 class="section-title">Featured Jobs</h2>
            <div class="jobs-grid">
                <?php foreach ($featured_jobs as $job): ?>
                <div class="job-card" onclick="viewJob(<?php echo $job['id']; ?>)">
                    <h3 class="job-title"><?php echo htmlspecialchars($job['title']); ?></h3>
                    <div class="job-meta">
                        <span><i class="fas fa-tag"></i> <?php echo htmlspecialchars($job['category_name']); ?></span>
                        <span class="job-budget">
                            <?php echo CURRENCY_SYMBOL . number_format($job['budget_min'], 0); ?>
                            <?php if ($job['budget_max'] > $job['budget_min']): ?>
                                - <?php echo CURRENCY_SYMBOL . number_format($job['budget_max'], 0); ?>
                            <?php endif; ?>
                        </span>
                    </div>
                    <p class="job-description">
                        <?php echo substr(htmlspecialchars($job['description']), 0, 150) . '...'; ?>
                    </p>
                    <div class="job-meta">
                        <span><i class="fas fa-user"></i> <?php echo htmlspecialchars($job['first_name'] . ' ' . $job['last_name']); ?></span>
                        <span><i class="fas fa-star"></i> <?php echo number_format($job['rating'], 1); ?></span>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            
            <div style="text-align: center; margin-top: 2rem;">
                <a href="browse-jobs.php" class="btn btn-primary">View All Jobs</a>
            </div>
        </div>
    </section>

    <!-- Top Freelancers -->
    <section class="top-freelancers">
        <div class="container">
            <h2 class="section-title">Top Freelancers</h2>
            <div class="freelancers-grid">
                <?php foreach ($top_freelancers as $freelancer): ?>
                <div class="freelancer-card" onclick="viewProfile(<?php echo $freelancer['id']; ?>)">
                    <div class="freelancer-avatar">
                        <?php echo strtoupper(substr($freelancer['first_name'], 0, 1) . substr($freelancer['last_name'], 0, 1)); ?>
                    </div>
                    <h3><?php echo htmlspecialchars($freelancer['first_name'] . ' ' . $freelancer['last_name']); ?></h3>
                    <div class="rating">
                        <?php for ($i = 1; $i <= 5; $i++): ?>
                            <i class="fas fa-star<?php echo $i <= $freelancer['rating'] ? '' : '-o'; ?>"></i>
                        <?php endfor; ?>
                        <span>(<?php echo number_format($freelancer['rating'], 1); ?>)</span>
                    </div>
                    <p><?php echo $freelancer['completed_jobs']; ?> jobs completed</p>
                    <p><?php echo CURRENCY_SYMBOL . number_format($freelancer['hourly_rate'], 0); ?>/hr</p>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <!-- Footer -->
    <footer class="footer">
        <div class="container">
            <div class="footer-content">
                <div class="footer-section">
                    <h3>For Clients</h3>
                    <a href="browse-freelancers.php">Find Freelancers</a>
                    <a href="post-job.php">Post a Job</a>
                    <a href="#">How it Works</a>
                    <a href="#">Success Stories</a>
                </div>
                <div class="footer-section">
                    <h3>For Freelancers</h3>
                    <a href="browse-jobs.php">Find Work</a>
                    <a href="register.php">Join as Freelancer</a>
                    <a href="#">Tips & Resources</a>
                    <a href="#">Community</a>
                </div>
                <div class="footer-section">
                    <h3>Company</h3>
                    <a href="#">About Us</a>
                    <a href="#">Contact</a>
                    <a href="#">Privacy Policy</a>
                    <a href="#">Terms of Service</a>
                </div>
                <div class="footer-section">
                    <h3>Support</h3>
                    <a href="#">Help Center</a>
                    <a href="#">Contact Support</a>
                    <a href="#">Trust & Safety</a>
                    <a href="#">Quality Guide</a>
                </div>
            </div>
            <div class="footer-bottom">
                <p>&copy; 2024 <?php echo SITE_NAME; ?>. All rights reserved.</p>
            </div>
        </div>
    </footer>

    <script>
        // Search functionality
        function searchJobs() {
            const query = document.getElementById('searchInput').value;
            if (query.trim()) {
                window.location.href = `browse-jobs.php?search=${encodeURIComponent(query)}`;
            }
        }

        // Category browsing
        function browseCategory(categoryId) {
            window.location.href = `browse-jobs.php?category=${categoryId}`;
        }

        // View job details
        function viewJob(jobId) {
            window.location.href = `job-details.php?id=${jobId}`;
        }

        // View freelancer profile
        function viewProfile(userId) {
            window.location.href = `profile.php?id=${userId}`;
        }

        // Notification system
        function showNotification(message, type = 'info') {
            const notification = document.createElement('div');
            notification.className = `notification ${type}`;
            notification.textContent = message;
            document.body.appendChild(notification);
            
            setTimeout(() => notification.classList.add('show'), 100);
            setTimeout(() => {
                notification.classList.remove('show');
                setTimeout(() => document.body.removeChild(notification), 300);
            }, 3000);
        }

        // Search on Enter key
        document.getElementById('searchInput').addEventListener('keypress', function(e) {
            if (e.key === 'Enter') {
                searchJobs();
            }
        });

        // Smooth scrolling for anchor links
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
