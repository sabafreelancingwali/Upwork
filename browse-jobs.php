<?php
require_once 'db.php';
require_once 'config.php';

// Get search and filter parameters
$search = isset($_GET['search']) ? sanitize_input($_GET['search']) : '';
$category = isset($_GET['category']) ? (int)$_GET['category'] : 0;
$budget_type = isset($_GET['budget_type']) ? sanitize_input($_GET['budget_type']) : '';
$experience_level = isset($_GET['experience_level']) ? sanitize_input($_GET['experience_level']) : '';
$sort = isset($_GET['sort']) ? sanitize_input($_GET['sort']) : 'newest';

// Pagination
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$limit = JOBS_PER_PAGE;
$offset = ($page - 1) * $limit;

// Build query
$where_conditions = ["j.status = 'open'"];
$params = [];

if (!empty($search)) {
    $where_conditions[] = "(j.title LIKE :search OR j.description LIKE :search)";
    $params[':search'] = "%$search%";
}

if ($category > 0) {
    $where_conditions[] = "j.category_id = :category";
    $params[':category'] = $category;
}

if (!empty($budget_type)) {
    $where_conditions[] = "j.budget_type = :budget_type";
    $params[':budget_type'] = $budget_type;
}

if (!empty($experience_level)) {
    $where_conditions[] = "j.experience_level = :experience_level";
    $params[':experience_level'] = $experience_level;
}

$where_clause = implode(' AND ', $where_conditions);

// Sort options
$order_by = "j.created_at DESC";
switch ($sort) {
    case 'budget_high':
        $order_by = "j.budget_min DESC";
        break;
    case 'budget_low':
        $order_by = "j.budget_min ASC";
        break;
    case 'proposals':
        $order_by = "j.proposals_count ASC";
        break;
}

// Get jobs
$jobs_query = "SELECT j.*, c.name as category_name, u.first_name, u.last_name, u.rating,
               GROUP_CONCAT(s.name SEPARATOR ', ') as skills
               FROM jobs j 
               JOIN categories c ON j.category_id = c.id 
               JOIN users u ON j.client_id = u.id 
               LEFT JOIN job_skills js ON j.id = js.job_id
               LEFT JOIN skills s ON js.skill_id = s.id
               WHERE $where_clause
               GROUP BY j.id
               ORDER BY $order_by
               LIMIT $limit OFFSET $offset";

$jobs_stmt = $conn->prepare($jobs_query);
foreach ($params as $key => $value) {
    $jobs_stmt->bindValue($key, $value);
}
$jobs_stmt->execute();
$jobs = $jobs_stmt->fetchAll();

// Get total count for pagination
$count_query = "SELECT COUNT(DISTINCT j.id) as total FROM jobs j WHERE $where_clause";
$count_stmt = $conn->prepare($count_query);
foreach ($params as $key => $value) {
    $count_stmt->bindValue($key, $value);
}
$count_stmt->execute();
$total_jobs = $count_stmt->fetch()['total'];
$total_pages = ceil($total_jobs / $limit);

// Get categories for filter
$categories = $conn->query("SELECT * FROM categories WHERE is_active = 1 ORDER BY name")->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Browse Jobs - <?php echo SITE_NAME; ?></title>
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

        .filter-group select {
            width: 100%;
            padding: 0.5rem;
            border: 2px solid #e5e7eb;
            border-radius: 8px;
            outline: none;
        }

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

        .jobs-grid {
            display: grid;
            gap: 2rem;
            margin-bottom: 2rem;
        }

        .job-card {
            background: white;
            border-radius: 12px;
            padding: 2rem;
            box-shadow: 0 4px 6px rgba(0,0,0,0.05);
            transition: all 0.3s;
            cursor: pointer;
            border-left: 4px solid #3b82f6;
        }

        .job-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 10px 25px rgba(0,0,0,0.1);
        }

        .job-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            margin-bottom: 1rem;
            flex-wrap: wrap;
            gap: 1rem;
        }

        .job-title {
            font-size: 1.4rem;
            font-weight: 600;
            color: #1f2937;
            margin-bottom: 0.5rem;
        }

        .job-meta {
            display: flex;
            gap: 1rem;
            font-size: 0.9rem;
            color: #6b7280;
            flex-wrap: wrap;
        }

        .job-budget {
            font-weight: 600;
            color: #10b981;
            font-size: 1.2rem;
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

        .job-footer {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding-top: 1rem;
            border-top: 1px solid #e5e7eb;
            flex-wrap: wrap;
            gap: 1rem;
        }

        .client-info {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            color: #6b7280;
        }

        .proposals-count {
            color: #f59e0b;
            font-weight: 600;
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

        .no-jobs {
            text-align: center;
            padding: 4rem 2rem;
            color: #6b7280;
        }

        .no-jobs i {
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
        }
    </style>
</head>
<body>
    <div class="container">
        <a href="index.php" class="back-link">
            <i class="fas fa-arrow-left"></i> Back to Home
        </a>

        <div class="header">
            <h1><i class="fas fa-search"></i> Browse Jobs</h1>
            <p>Find your next project opportunity</p>
        </div>

        <!-- Search and Filters -->
        <div class="search-filters">
            <form method="GET" action="">
                <div class="search-box">
                    <input type="text" name="search" placeholder="Search jobs..." 
                           value="<?php echo htmlspecialchars($search); ?>">
                    <button type="submit">
                        <i class="fas fa-search"></i> Search
                    </button>
                </div>

                <div class="filters-row">
                    <div class="filter-group">
                        <select name="category" onchange="this.form.submit()">
                            <option value="">All Categories</option>
                            <?php foreach ($categories as $cat): ?>
                                <option value="<?php echo $cat['id']; ?>"
                                        <?php echo $category == $cat['id'] ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($cat['name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="filter-group">
                        <select name="budget_type" onchange="this.form.submit()">
                            <option value="">All Budget Types</option>
                            <option value="fixed" <?php echo $budget_type == 'fixed' ? 'selected' : ''; ?>>Fixed Price</option>
                            <option value="hourly" <?php echo $budget_type == 'hourly' ? 'selected' : ''; ?>>Hourly Rate</option>
                        </select>
                    </div>

                    <div class="filter-group">
                        <select name="experience_level" onchange="this.form.submit()">
                            <option value="">All Experience Levels</option>
                            <option value="entry" <?php echo $experience_level == 'entry' ? 'selected' : ''; ?>>Entry Level</option>
                            <option value="intermediate" <?php echo $experience_level == 'intermediate' ? 'selected' : ''; ?>>Intermediate</option>
                            <option value="expert" <?php echo $experience_level == 'expert' ? 'selected' : ''; ?>>Expert</option>
                        </select>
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
                <?php echo number_format($total_jobs); ?> jobs found
            </div>
            <div class="sort-options">
                <select onchange="changeSort(this.value)">
                    <option value="newest" <?php echo $sort == 'newest' ? 'selected' : ''; ?>>Newest First</option>
                    <option value="budget_high" <?php echo $sort == 'budget_high' ? 'selected' : ''; ?>>Highest Budget</option>
                    <option value="budget_low" <?php echo $sort == 'budget_low' ? 'selected' : ''; ?>>Lowest Budget</option>
                    <option value="proposals" <?php echo $sort == 'proposals' ? 'selected' : ''; ?>>Fewest Proposals</option>
                </select>
            </div>
        </div>

        <!-- Jobs Grid -->
        <div class="jobs-grid">
            <?php if (empty($jobs)): ?>
                <div class="no-jobs">
                    <i class="fas fa-search"></i>
                    <h3>No jobs found</h3>
                    <p>Try adjusting your search criteria or check back later for new opportunities.</p>
                </div>
            <?php else: ?>
                <?php foreach ($jobs as $job): ?>
                    <div class="job-card" onclick="viewJob(<?php echo $job['id']; ?>)">
                        <div class="job-header">
                            <div>
                                <h3 class="job-title"><?php echo htmlspecialchars($job['title']); ?></h3>
                                <div class="job-meta">
                                    <span><i class="fas fa-tag"></i> <?php echo htmlspecialchars($job['category_name']); ?></span>
                                    <span><i class="fas fa-clock"></i> <?php echo date('M j, Y', strtotime($job['created_at'])); ?></span>
                                    <span><i class="fas fa-signal"></i> <?php echo ucfirst($job['experience_level']); ?></span>
                                </div>
                            </div>
                            <div class="job-budget">
                                <?php echo CURRENCY_SYMBOL . number_format($job['budget_min'], 0); ?>
                                <?php if ($job['budget_max'] > $job['budget_min']): ?>
                                    - <?php echo CURRENCY_SYMBOL . number_format($job['budget_max'], 0); ?>
                                <?php endif; ?>
                                <br><small><?php echo ucfirst($job['budget_type']); ?></small>
                            </div>
                        </div>

                        <p class="job-description">
                            <?php echo substr(htmlspecialchars($job['description']), 0, 200) . '...'; ?>
                        </p>

                        <?php if ($job['skills']): ?>
                            <div class="job-skills">
                                <?php foreach (explode(', ', $job['skills']) as $skill): ?>
                                    <span class="skill-tag"><?php echo htmlspecialchars($skill); ?></span>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>

                        <div class="job-footer">
                            <div class="client-info">
                                <i class="fas fa-user"></i>
                                <?php echo htmlspecialchars($job['first_name'] . ' ' . $job['last_name']); ?>
                                <i class="fas fa-star"></i>
                                <?php echo number_format($job['rating'], 1); ?>
                            </div>
                            <div class="proposals-count">
                                <i class="fas fa-file-alt"></i>
                                <?php echo $job['proposals_count']; ?> proposals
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
        function viewJob(jobId) {
            window.location.href = `job-details.php?id=${jobId}`;
        }

        function changeSort(sortValue) {
            const url = new URL(window.location);
            url.searchParams.set('sort', sortValue);
            window.location.href = url.toString();
        }

        function clearFilters() {
            window.location.href = 'browse-jobs.php';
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
