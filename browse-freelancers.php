<?php
require_once 'db.php';
require_once 'config.php';

// Get search and filter parameters
$search = isset($_GET['search']) ? sanitize_input($_GET['search']) : '';
$skill = isset($_GET['skill']) ? sanitize_input($_GET['skill']) : '';
$hourly_rate_min = isset($_GET['hourly_rate_min']) ? (float)$_GET['hourly_rate_min'] : 0;
$hourly_rate_max = isset($_GET['hourly_rate_max']) ? (float)$_GET['hourly_rate_max'] : 0;
$sort = isset($_GET['sort']) ? sanitize_input($_GET['sort']) : 'rating';

// Pagination
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$limit = 12;
$offset = ($page - 1) * $limit;

// Build query
$where_conditions = ["u.user_type = 'freelancer'", "u.is_active = 1"];
$params = [];

if (!empty($search)) {
    $where_conditions[] = "(u.first_name LIKE :search OR u.last_name LIKE :search OR u.bio LIKE :search)";
    $params[':search'] = "%$search%";
}

if (!empty($skill)) {
    $where_conditions[] = "EXISTS (SELECT 1 FROM user_skills us JOIN skills s ON us.skill_id = s.id WHERE us.user_id = u.id AND s.name LIKE :skill)";
    $params[':skill'] = "%$skill%";
}

if ($hourly_rate_min > 0) {
    $where_conditions[] = "u.hourly_rate >= :rate_min";
    $params[':rate_min'] = $hourly_rate_min;
}

if ($hourly_rate_max > 0) {
    $where_conditions[] = "u.hourly_rate <= :rate_max";
    $params[':rate_max'] = $hourly_rate_max;
}

$where_clause = implode(' AND ', $where_conditions);

// Sort options
$order_by = "u.rating DESC, u.total_jobs DESC";
switch ($sort) {
    case 'rate_low':
        $order_by = "u.hourly_rate ASC";
        break;
    case 'rate_high':
        $order_by = "u.hourly_rate DESC";
        break;
    case 'newest':
        $order_by = "u.created_at DESC";
        break;
    case 'jobs':
        $order_by = "u.total_jobs DESC";
        break;
}

// Get freelancers
$freelancers_query = "SELECT u.*, COUNT(DISTINCT c.id) as completed_jobs,
                      GROUP_CONCAT(DISTINCT s.name ORDER BY s.name SEPARATOR ', ') as skills
                      FROM users u 
                      LEFT JOIN contracts c ON u.id = c.freelancer_id AND c.status = 'completed'
                      LEFT JOIN user_skills us ON u.id = us.user_id
                      LEFT JOIN skills s ON us.skill_id = s.id
                      WHERE $where_clause
                      GROUP BY u.id
                      ORDER BY $order_by
                      LIMIT $limit OFFSET $offset";

$freelancers_stmt = $conn->prepare($freelancers_query);
foreach ($params as $key => $value) {
    $freelancers_stmt->bindValue($key, $value);
}
$freelancers_stmt->execute();
$freelancers = $freelancers_stmt->fetchAll();

// Get total count for pagination
$count_query = "SELECT COUNT(DISTINCT u.id) as total FROM users u 
                LEFT JOIN user_skills us ON u.id = us.user_id
                LEFT JOIN skills s ON us.skill_id = s.id
                WHERE $where_clause";
$count_stmt = $conn->prepare($count_query);
foreach ($params as $key => $value) {
    $count_stmt->bindValue($key, $value);
}
$count_stmt->execute();
$total_freelancers = $count_stmt->fetch()['total'];
$total_pages = ceil($total_freelancers / $limit);

// Get popular skills for filter
$skills = $conn->query("SELECT DISTINCT name FROM skills ORDER BY name LIMIT 20")->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Browse Freelancers - <?php echo SITE_NAME; ?></title>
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

        .search-filters {
            background: white;
            border-radius: 12px;
            padding: 2rem;
            margin-bottom: 2rem;
            box-shadow: 0 4px 6px rgba(0,0,0,0.05);
        }

        .search-box {
            display: flex;
            margin-bottom: 1.5rem;
            gap: 1rem;
        }

        .search-box input {
            flex: 1;
            padding: 0.75rem;
            border: 2px solid #e5e7eb;
            border-radius: 8px;
            font-size: 1rem;
            outline: none;
        }

        .search-box input:focus {
            border-color: #3b82f6;
        }

        .search-box button {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border: none;
            padding: 0.75rem 1.5rem;
            border-radius: 8px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
        }

        .search-box button:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(102, 126, 234, 0.3);
        }

        .filters-row {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1rem;
            margin-bottom: 1rem;
        }

        .filter-group input,
        .filter-group select {
            width: 100%;
            padding: 0.5rem;
            border: 2px solid #e5e7eb;
            border-radius: 8px;
            outline: none;
        }

        .filter-group input:focus,
        .filter-group select:focus {
            border-color: #3b82f6;
        }

        .results-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 2rem;
            flex-wrap: wrap;
            gap: 1rem;
        }

        .results-count {
            font-weight: 600;
            color: #374151;
        }

        .sort-options select {
            padding: 0.5rem;
            border: 2px solid #e5e7eb;
            border-radius: 8px;
            outline: none;
        }

        .freelancers-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(350px, 1fr));
            gap: 2rem;
            margin-bottom: 2rem;
        }

        .freelancer-card {
            background: white;
            border-radius: 12px;
            padding: 2rem;
            box-shadow: 0 4px 6px rgba(0,0,0,0.05);
            transition: all 0.3s;
            cursor: pointer;
        }

        .freelancer-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 25px rgba(0,0,0,0.1);
        }

        .freelancer-header {
            display: flex;
            align-items: center;
            gap: 1rem;
            margin-bottom: 1.5rem;
        }

        .freelancer-avatar {
            width: 60px;
            height: 60px;
            border-radius: 50%;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 1.5rem;
            font-weight: bold;
            flex-shrink: 0;
        }

        .freelancer-info {
            flex: 1;
        }

        .freelancer-name {
            font-size: 1.3rem;
            font-weight: 600;
            color: #1f2937;
            margin-bottom: 0.25rem;
        }

        .freelancer-title {
            color: #6b7280;
            font-size: 0.9rem;
        }

        .freelancer-rating {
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
            font-size: 0.9rem;
        }

        .freelancer-bio {
            color: #4b5563;
            margin-bottom: 1rem;
            line-height: 1.6;
            display: -webkit-box;
            -webkit-line-clamp: 3;
            -webkit-box-orient: vertical;
            overflow: hidden;
        }

        .freelancer-skills {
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

        .freelancer-footer {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding-top: 1rem;
            border-top: 1px solid #e5e7eb;
        }

        .freelancer-rate {
            font-weight: 600;
            color: #10b981;
            font-size: 1.1rem;
        }

        .freelancer-stats {
            display: flex;
            gap: 1rem;
            color: #6b7280;
            font-size: 0.9rem;
        }

        .stat-item {
            display: flex;
            align-items: center;
            gap: 0.25rem;
        }

        .pagination {
            display: flex;
            justify-content: center;
            align-items: center;
            gap: 0.5rem;
            margin-top: 2rem;
        }

        .pagination a,
        .pagination span {
            padding: 0.5rem 1rem;
            border: 1px solid #e5e7eb;
            border-radius: 8px;
            text-decoration: none;
            color: #374151;
            transition: all 0.3s;
        }

        .pagination a:hover {
            background-color: #f3f4f6;
        }

        .pagination .current {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border-color: #667eea;
        }

        .no-freelancers {
            text-align: center;
            padding: 4rem 2rem;
            color: #6b7280;
        }

        .no-freelancers i {
            font-size: 4rem;
            margin-bottom: 1rem;
            color: #d1d5db;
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

        .clear-filters {
            background: #ef4444;
            color: white;
            border: none;
            padding: 0.5rem 1rem;
            border-radius: 8px;
            cursor: pointer;
            font-weight: 500;
            transition: background-color 0.3s;
        }

        .clear-filters:hover {
            background: #dc2626;
        }

        @media (max-width: 768px) {
            .container {
                padding: 1rem;
            }
            
            .search-box {
                flex-direction: column;
            }
            
            .filters-row {
                grid-template-columns: 1fr;
            }
            
            .results-header {
                flex-direction: column;
                align-items: flex-start;
            }
            
            .freelancers-grid {
                grid-template-columns: 1fr;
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
            <h1><i class="fas fa-users"></i> Browse Freelancers</h1>
            <p>Find skilled professionals for your projects</p>
        </div>

        <!-- Search and Filters -->
        <div class="search-filters">
            <form method="GET" action="">
                <div class="search-box">
                    <input type="text" name="search" placeholder="Search freelancers..." 
                           value="<?php echo htmlspecialchars($search); ?>">
                    <button type="submit">
                        <i class="fas fa-search"></i> Search
                    </button>
                </div>

                <div class="filters-row">
                    <div class="filter-group">
                        <select name="skill" onchange="this.form.submit()">
                            <option value="">All Skills</option>
                            <?php foreach ($skills as $s): ?>
                                <option value="<?php echo htmlspecialchars($s['name']); ?>"
                                        <?php echo $skill == $s['name'] ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($s['name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="filter-group">
                        <input type="number" name="hourly_rate_min" placeholder="Min hourly rate" 
                               value="<?php echo $hourly_rate_min > 0 ? $hourly_rate_min : ''; ?>"
                               onchange="this.form.submit()">
                    </div>

                    <div class="filter-group">
                        <input type="number" name="hourly_rate_max" placeholder="Max hourly rate" 
                               value="<?php echo $hourly_rate_max > 0 ? $hourly_rate_max : ''; ?>"
                               onchange="this.form.submit()">
                    </div>

                    <div class="filter-group">
                        <button type="button" class="clear-filters" onclick="clearFilters()">
                            <i class="fas fa-times"></i> Clear Filters
                        </button>
                    </div>
                </div>
            </form>
        </div>

        <!-- Results Header -->
        <div class="results-header">
            <div class="results-count">
                <?php echo number_format($total_freelancers); ?> freelancers found
            </div>
            <div class="sort-options">
                <select onchange="changeSort(this.value)">
                    <option value="rating" <?php echo $sort == 'rating' ? 'selected' : ''; ?>>Highest Rated</option>
                    <option value="rate_low" <?php echo $sort == 'rate_low' ? 'selected' : ''; ?>>Lowest Rate</option>
                    <option value="rate_high" <?php echo $sort == 'rate_high' ? 'selected' : ''; ?>>Highest Rate</option>
                    <option value="jobs" <?php echo $sort == 'jobs' ? 'selected' : ''; ?>>Most Jobs</option>
                    <option value="newest" <?php echo $sort == 'newest' ? 'selected' : ''; ?>>Newest Members</option>
                </select>
            </div>
        </div>

        <!-- Freelancers Grid -->
        <div class="freelancers-grid">
            <?php if (empty($freelancers)): ?>
                <div class="no-freelancers">
                    <i class="fas fa-search"></i>
                    <h3>No freelancers found</h3>
                    <p>Try adjusting your search criteria or check back later for new talent.</p>
                </div>
            <?php else: ?>
                <?php foreach ($freelancers as $freelancer): ?>
                    <div class="freelancer-card" onclick="viewProfile(<?php echo $freelancer['id']; ?>)">
                        <div class="freelancer-header">
                            <div class="freelancer-avatar">
                                <?php echo strtoupper(substr($freelancer['first_name'], 0, 1) . substr($freelancer['last_name'], 0, 1)); ?>
                            </div>
                            <div class="freelancer-info">
                                <div class="freelancer-name">
                                    <?php echo htmlspecialchars($freelancer['first_name'] . ' ' . $freelancer['last_name']); ?>
                                </div>
                                <div class="freelancer-title">
                                    Professional Freelancer
                                </div>
                            </div>
                        </div>

                        <div class="freelancer-rating">
                            <div class="rating-stars">
                                <?php for ($i = 1; $i <= 5; $i++): ?>
                                    <i class="fas fa-star<?php echo $i <= $freelancer['rating'] ? '' : '-o'; ?>"></i>
                                <?php endfor; ?>
                            </div>
                            <span class="rating-text">
                                <?php echo number_format($freelancer['rating'], 1); ?> 
                                (<?php echo $freelancer['completed_jobs']; ?> jobs)
                            </span>
                        </div>

                        <?php if ($freelancer['bio']): ?>
                            <div class="freelancer-bio">
                                <?php echo htmlspecialchars($freelancer['bio']); ?>
                            </div>
                        <?php endif; ?>

                        <?php if ($freelancer['skills']): ?>
                            <div class="freelancer-skills">
                                <?php 
                                $skills_array = array_slice(explode(', ', $freelancer['skills']), 0, 4);
                                foreach ($skills_array as $skill): 
                                ?>
                                    <span class="skill-tag"><?php echo htmlspecialchars($skill); ?></span>
                                <?php endforeach; ?>
                                <?php if (count(explode(', ', $freelancer['skills'])) > 4): ?>
                                    <span class="skill-tag">+<?php echo count(explode(', ', $freelancer['skills'])) - 4; ?> more</span>
                                <?php endif; ?>
                            </div>
                        <?php endif; ?>

                        <div class="freelancer-footer">
                            <div class="freelancer-rate">
                                <?php echo CURRENCY_SYMBOL . number_format($freelancer['hourly_rate'], 0); ?>/hr
                            </div>
                            <div class="freelancer-stats">
                                <div class="stat-item">
                                    <i class="fas fa-briefcase"></i>
                                    <span><?php echo $freelancer['completed_jobs']; ?> jobs</span>
                                </div>
                                <?php if ($freelancer['location']): ?>
                                    <div class="stat-item">
                                        <i class="fas fa-map-marker-alt"></i>
                                        <span><?php echo htmlspecialchars($freelancer['location']); ?></span>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>

        <!-- Pagination -->
        <?php if ($total_pages > 1): ?>
            <div class="pagination">
                <?php if ($page > 1): ?>
                    <a href="?<?php echo http_build_query(array_merge($_GET, ['page' => $page - 1])); ?>">
                        <i class="fas fa-chevron-left"></i> Previous
                    </a>
                <?php endif; ?>

                <?php for ($i = max(1, $page - 2); $i <= min($total_pages, $page + 2); $i++): ?>
                    <?php if ($i == $page): ?>
                        <span class="current"><?php echo $i; ?></span>
                    <?php else: ?>
                        <a href="?<?php echo http_build_query(array_merge($_GET, ['page' => $i])); ?>">
                            <?php echo $i; ?>
                        </a>
                    <?php endif; ?>
                <?php endfor; ?>

                <?php if ($page < $total_pages): ?>
                    <a href="?<?php echo http_build_query(array_merge($_GET, ['page' => $page + 1])); ?>">
                        Next <i class="fas fa-chevron-right"></i>
                    </a>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </div>

    <script>
        function viewProfile(userId) {
            window.location.href = `profile.php?id=${userId}`;
        }

        function changeSort(sortValue) {
            const url = new URL(window.location);
            url.searchParams.set('sort', sortValue);
            window.location.href = url.toString();
        }

        function clearFilters() {
            window.location.href = 'browse-freelancers.php';
        }

        // Auto-submit search on Enter
        document.querySelector('input[name="search"]').addEventListener('keypress', function(e) {
            if (e.key === 'Enter') {
                this.form.submit();
            }
        });
    </script>
</body>
</html>
