<?php
require_once '../config/database.php';
$title = "Job History";
include '../includes/header.php';

// Check if user is contractor
if ($_SESSION['user_type'] != 'contractor') {
    header("Location: ../login.php");
    exit();
}

$contractor_id = $user_id;

// Pagination
$page = isset($_GET['page']) ? intval($_GET['page']) : 1;
$limit = 10;
$offset = ($page - 1) * $limit;

// Filter
$status_filter = isset($_GET['status']) ? $_GET['status'] : 'all';
$month_filter = isset($_GET['month']) ? $_GET['month'] : '';

// Count total jobs
$count_query = "SELECT COUNT(*) as total FROM jobs WHERE contractor_id = $contractor_id";
if ($status_filter != 'all') {
    $count_query .= " AND status = '$status_filter'";
}
if (!empty($month_filter)) {
    $count_query .= " AND DATE_FORMAT(assigned_at, '%Y-%m') = '$month_filter'";
}
$count_result = $conn->query($count_query);
$total_jobs = $count_result->fetch_assoc()['total'];
$total_pages = ceil($total_jobs / $limit);

// Get jobs with details
$jobs_query = "SELECT j.*, 
               c.description, c.location_address, c.complaint_no,
               u.full_name as resident_name, u.phone as resident_phone,
               a.area_name,
               f.rating, f.comment as feedback_comment,
               DATEDIFF(j.completed_at, j.started_at) as days_taken,
               TIME_FORMAT(TIMEDIFF(j.completed_at, j.started_at), '%H:%i') as time_taken
               FROM jobs j
               JOIN complaints c ON j.complaint_id = c.id
               JOIN users u ON c.resident_id = u.id
               LEFT JOIN areas a ON c.area_id = a.id
               LEFT JOIN feedback f ON j.id = f.job_id
               WHERE j.contractor_id = $contractor_id";

if ($status_filter != 'all') {
    $jobs_query .= " AND j.status = '$status_filter'";
}
if (!empty($month_filter)) {
    $jobs_query .= " AND DATE_FORMAT(j.assigned_at, '%Y-%m') = '$month_filter'";
}

$jobs_query .= " ORDER BY j.assigned_at DESC LIMIT $limit OFFSET $offset";
$jobs_result = $conn->query($jobs_query);

// Get unique months for filter
$months_query = "SELECT DISTINCT DATE_FORMAT(assigned_at, '%Y-%m') as month,
                 DATE_FORMAT(assigned_at, '%M %Y') as month_name
                 FROM jobs WHERE contractor_id = $contractor_id
                 ORDER BY month DESC";
$months_result = $conn->query($months_query);

// Get summary stats
$summary_query = "SELECT 
                  COUNT(*) as total_jobs,
                  SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) as completed_jobs,
                  SUM(CASE WHEN status = 'cancelled' THEN 1 ELSE 0 END) as cancelled_jobs,
                  ROUND(AVG(CASE WHEN status = 'completed' AND started_at IS NOT NULL AND completed_at IS NOT NULL 
                      THEN TIMESTAMPDIFF(MINUTE, started_at, completed_at) ELSE NULL END)) as avg_time,
                  ROUND(AVG(f.rating), 1) as avg_rating
                  FROM jobs j
                  LEFT JOIN feedback f ON j.id = f.job_id
                  WHERE j.contractor_id = $contractor_id";
$summary_result = $conn->query($summary_query);
$summary = $summary_result->fetch_assoc();

// Initialize summary defaults
$summary['total_jobs'] = $summary['total_jobs'] ?? 0;
$summary['completed_jobs'] = $summary['completed_jobs'] ?? 0;
$summary['cancelled_jobs'] = $summary['cancelled_jobs'] ?? 0;
$summary['avg_time'] = $summary['avg_time'] ?? 0;
$summary['avg_rating'] = $summary['avg_rating'] ?? 0;

// Calculate completion rate
$completion_rate = $summary['total_jobs'] > 0 ? round(($summary['completed_jobs'] / $summary['total_jobs']) * 100) : 0;
?>

<style>
    /* ============================================ */
    /* JOB HISTORY - CONSISTENT WITH DASHBOARD */
    /* ============================================ */
    
    :root {
        --alam-green: #00A651;
        --alam-green-dark: #008c44;
        --alam-green-light: #4CAF50;
        --alam-green-soft: #E8F5E9;
        --alam-text: #1e293b;
        --alam-text-light: #64748b;
        --alam-border: #e2e8f0;
        --alam-shadow: 0 1px 3px rgba(0,0,0,0.05);
    }

    .history-container {
        max-width: 1200px;
        margin: 0 auto;
    }
    
    /* Page Header */
    .page-header {
        margin-bottom: 1.5rem;
    }
    
    .page-header h2 {
        font-size: 1.5rem;
        font-weight: 700;
        color: var(--alam-text);
        margin-bottom: 0.3rem;
        display: flex;
        align-items: center;
        gap: 10px;
    }
    
    .page-header h2 i {
        color: var(--alam-green);
        font-size: 1.5rem;
    }
    
    .page-header p {
        color: var(--alam-text-light);
        font-size: 0.85rem;
    }

    /* Filter Bar */
    .filter-bar {
        background: white;
        border-radius: 60px;
        padding: 0.5rem 1rem;
        margin-bottom: 1.5rem;
        box-shadow: var(--alam-shadow);
        border: 1px solid var(--alam-border);
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 1rem;
    }
    
    .filter-group {
        display: flex;
        align-items: center;
        gap: 0.5rem;
        background: #f8fafc;
        padding: 0.3rem 1rem;
        border-radius: 40px;
        border: 1px solid var(--alam-border);
    }
    
    .filter-group i {
        color: var(--alam-green);
        font-size: 0.8rem;
    }
    
    .filter-group select {
        border: none;
        background: transparent;
        padding: 0.4rem 0;
        font-size: 0.85rem;
        outline: none;
        color: var(--alam-text);
    }
    
    .btn-reset {
        background: #f1f5f9;
        color: var(--alam-text-light);
        text-decoration: none;
        padding: 0.4rem 1.2rem;
        border-radius: 40px;
        font-size: 0.8rem;
        transition: all 0.3s;
    }
    
    .btn-reset:hover {
        background: #e2e8f0;
        color: var(--alam-text);
    }

    /* Summary Cards */
    .summary-cards {
        display: grid;
        grid-template-columns: repeat(4, 1fr);
        gap: 1rem;
        margin-bottom: 1.5rem;
    }
    
    .summary-card {
        background: white;
        border-radius: 16px;
        padding: 1rem;
        display: flex;
        align-items: center;
        gap: 1rem;
        border: 1px solid var(--alam-border);
        transition: all 0.3s;
    }
    
    .summary-card:hover {
        transform: translateY(-3px);
        box-shadow: var(--alam-shadow);
    }
    
    .summary-card:nth-child(1) { border-left: 4px solid #3B82F6; }
    .summary-card:nth-child(2) { border-left: 4px solid #10B981; }
    .summary-card:nth-child(3) { border-left: 4px solid #F59E0B; }
    .summary-card:nth-child(4) { border-left: 4px solid #8B5CF6; }
    
    .summary-icon {
        width: 50px;
        height: 50px;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
    }
    
    .summary-card:nth-child(1) .summary-icon { background: #DBEAFE; }
    .summary-card:nth-child(2) .summary-icon { background: #D1FAE5; }
    .summary-card:nth-child(3) .summary-icon { background: #FEF3C7; }
    .summary-card:nth-child(4) .summary-icon { background: #EDE9FE; }
    
    .summary-icon i {
        font-size: 1.3rem;
    }
    
    .summary-card:nth-child(1) .summary-icon i { color: #3B82F6; }
    .summary-card:nth-child(2) .summary-icon i { color: #10B981; }
    .summary-card:nth-child(3) .summary-icon i { color: #F59E0B; }
    .summary-card:nth-child(4) .summary-icon i { color: #8B5CF6; }
    
    .summary-info h3 {
        font-size: 1.5rem;
        font-weight: 700;
        color: var(--alam-text);
        line-height: 1.2;
        margin-bottom: 0.2rem;
    }
    
    .summary-info p {
        color: var(--alam-text-light);
        font-size: 0.7rem;
        margin: 0;
    }
    
    /* Result Count */
    .result-count {
        margin-bottom: 1rem;
        font-size: 0.8rem;
        color: var(--alam-text-light);
    }
    
    /* Jobs Table */
    .jobs-container {
        background: white;
        border-radius: 20px;
        overflow: hidden;
        box-shadow: var(--alam-shadow);
        border: 1px solid var(--alam-border);
    }
    
    .jobs-table {
        width: 100%;
        border-collapse: collapse;
    }
    
    .jobs-table th {
        text-align: left;
        padding: 1rem;
        background: #f8fafc;
        font-weight: 600;
        color: var(--alam-text);
        font-size: 0.8rem;
        border-bottom: 2px solid var(--alam-green);
    }
    
    .jobs-table td {
        padding: 1rem;
        border-bottom: 1px solid var(--alam-border);
        font-size: 0.85rem;
        color: var(--alam-text);
        vertical-align: middle;
    }
    
    .jobs-table tr:hover td {
        background: #f8fafc;
    }
    
    .jobs-table tr:last-child td {
        border-bottom: none;
    }
    
    /* Job ID */
    .job-id {
        font-weight: 700;
        color: var(--alam-green);
        font-size: 0.85rem;
    }
    
    /* Status Badge */
    .status-badge {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        padding: 0.3rem 0.8rem;
        border-radius: 30px;
        font-size: 0.75rem;
        font-weight: 600;
    }
    
    .status-completed { background: #D1FAE5; color: #059669; }
    .status-cancelled { background: #FEE2E2; color: #DC2626; }
    .status-assigned { background: #FEF3C7; color: #D97706; }
    .status-started { background: #DBEAFE; color: #2563EB; }
    
    /* Rating Stars */
    .rating-stars {
        display: inline-flex;
        gap: 2px;
        align-items: center;
    }
    
    .rating-stars i {
        font-size: 0.7rem;
    }
    
    .star-filled { color: #F59E0B; }
    .star-empty { color: #E2E8F0; }
    
    /* Action Buttons */
    .action-buttons {
        display: flex;
        gap: 0.8rem;
        align-items: center;
    }
    
    .action-btn {
        width: 32px;
        height: 32px;
        border-radius: 50%;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        transition: all 0.2s;
        text-decoration: none;
    }
    
    .action-btn.view { background: #E8F5E9; color: var(--alam-green); }
    .action-btn.view:hover { background: var(--alam-green); color: white; transform: scale(1.1); }
    
    .action-btn.comment { background: #FEF3C7; color: #F59E0B; }
    .action-btn.comment:hover { background: #F59E0B; color: white; transform: scale(1.1); }
    
    /* Duration Badge */
    .duration-badge {
        background: #f1f5f9;
        padding: 0.2rem 0.5rem;
        border-radius: 20px;
        font-size: 0.65rem;
        color: var(--alam-text-light);
        display: inline-block;
    }
    
    /* Pagination */
    .pagination {
        display: flex;
        justify-content: center;
        gap: 0.5rem;
        margin-top: 1.5rem;
    }
    
    .pagination a, .pagination span {
        padding: 0.5rem 1rem;
        background: white;
        border: 1px solid var(--alam-border);
        border-radius: 8px;
        color: var(--alam-text);
        text-decoration: none;
        transition: all 0.3s;
        font-size: 0.85rem;
    }
    
    .pagination a:hover, .pagination a.active {
        background: var(--alam-green);
        color: white;
        border-color: var(--alam-green);
    }
    
    /* Empty State */
    .empty-state {
        text-align: center;
        padding: 3rem;
    }
    
    .empty-state i {
        font-size: 3rem;
        color: var(--alam-green);
        opacity: 0.3;
        margin-bottom: 1rem;
    }
    
    .empty-state h3 {
        color: var(--alam-text);
        margin-bottom: 0.5rem;
        font-size: 1.2rem;
    }
    
    .empty-state p {
        color: var(--alam-text-light);
        margin-bottom: 1.5rem;
    }
    
    /* Mobile Responsive */
    @media (max-width: 1024px) {
        .summary-cards {
            grid-template-columns: repeat(2, 1fr);
        }
    }
    
    @media (max-width: 768px) {
        .summary-cards {
            grid-template-columns: repeat(2, 1fr);
            gap: 0.8rem;
        }
        
        .jobs-table thead {
            display: none;
        }
        
        .jobs-table tbody tr {
            display: block;
            margin-bottom: 1rem;
            border: 1px solid var(--alam-border);
            border-radius: 16px;
            padding: 1rem;
            background: white;
        }
        
        .jobs-table td {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 0.6rem 0;
            border-bottom: 1px solid var(--alam-border);
        }
        
        .jobs-table td:last-child {
            border-bottom: none;
        }
        
        .jobs-table td:before {
            content: attr(data-label);
            font-weight: 600;
            color: var(--alam-text);
            font-size: 0.75rem;
            width: 100px;
        }
        
        .filter-bar {
            border-radius: 20px;
            flex-direction: column;
            align-items: stretch;
        }
        
        .filter-group {
            justify-content: space-between;
        }
        
        .page-header h2 {
            font-size: 1.3rem;
        }
        
        .action-buttons {
            justify-content: flex-end;
        }
        
        .summary-info h3 {
            font-size: 1.2rem;
        }
        
        .summary-icon {
            width: 40px;
            height: 40px;
        }
        
        .summary-icon i {
            font-size: 1rem;
        }
    }
    
    @media (max-width: 480px) {
        .summary-cards {
            grid-template-columns: 1fr;
        }
        
        .summary-card {
            padding: 0.8rem;
        }
    }
</style>

<div class="history-container">
    <div class="page-header">
        <h2>
            <i class="fas fa-history"></i>
            Job History
        </h2>
        <p>View your completed jobs and performance history</p>
    </div>
    
    <!-- Filter Bar -->
    <div class="filter-bar">
        <div class="filter-group">
            <i class="fas fa-filter"></i>
            <select id="statusFilter" onchange="applyFilter()">
                <option value="all" <?php echo $status_filter == 'all' ? 'selected' : ''; ?>>All Status</option>
                <option value="completed" <?php echo $status_filter == 'completed' ? 'selected' : ''; ?>>Completed</option>
                <option value="cancelled" <?php echo $status_filter == 'cancelled' ? 'selected' : ''; ?>>Cancelled</option>
            </select>
        </div>
        
        <div class="filter-group">
            <i class="fas fa-calendar"></i>
            <select id="monthFilter" onchange="applyFilter()">
                <option value="">All Months</option>
                <?php if ($months_result && $months_result->num_rows > 0): ?>
                    <?php 
                    $months_result->data_seek(0);
                    while($month = $months_result->fetch_assoc()): 
                    ?>
                        <option value="<?php echo $month['month']; ?>" <?php echo $month_filter == $month['month'] ? 'selected' : ''; ?>>
                            <?php echo $month['month_name']; ?>
                        </option>
                    <?php endwhile; ?>
                <?php endif; ?>
            </select>
        </div>
        
        <div>
            <a href="job-history.php" class="btn-reset"><i class="fas fa-times"></i> Reset</a>
        </div>
    </div>
    
    <!-- Summary Cards -->
    <div class="summary-cards">
        <div class="summary-card">
            <div class="summary-icon">
                <i class="fas fa-clipboard-list"></i>
            </div>
            <div class="summary-info">
                <h3><?php echo number_format($summary['total_jobs']); ?></h3>
                <p>Total Jobs</p>
            </div>
        </div>
        
        <div class="summary-card">
            <div class="summary-icon">
                <i class="fas fa-check-circle"></i>
            </div>
            <div class="summary-info">
                <h3><?php echo number_format($summary['completed_jobs']); ?></h3>
                <p>Completed</p>
            </div>
        </div>
        
        <div class="summary-card">
            <div class="summary-icon">
                <i class="fas fa-chart-line"></i>
            </div>
            <div class="summary-info">
                <h3><?php echo $completion_rate; ?>%</h3>
                <p>Completion Rate</p>
            </div>
        </div>
        
        <div class="summary-card">
            <div class="summary-icon">
                <i class="fas fa-star"></i>
            </div>
            <div class="summary-info">
                <h3><?php echo number_format($summary['avg_rating'], 1); ?> ⭐</h3>
                <p>Avg. Rating</p>
            </div>
        </div>
    </div>
    
    <!-- Result Count -->
    <div class="result-count">
        <i class="fas fa-tasks"></i> Showing <strong><?php echo $jobs_result ? $jobs_result->num_rows : 0; ?></strong> of <strong><?php echo $total_jobs; ?></strong> jobs
    </div>
    
    <!-- Jobs Table -->
    <div class="jobs-container">
        <?php if ($jobs_result && $jobs_result->num_rows > 0): ?>
            <table class="jobs-table">
                <thead>
                    <tr>
                        <th>Job ID</th>
                        <th>Resident / Location</th>
                        <th>Status</th>
                        <th>Date</th>
                        <th>Duration</th>
                        <th>Rating</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while($job = $jobs_result->fetch_assoc()): ?>
                        <tr>
                            <td data-label="Job ID">
                                <div class="job-id"><?php echo $job['complaint_no']; ?></div>
                                <small style="font-size: 0.7rem; color: #64748b;">ID: #<?php echo $job['id']; ?></small>
                            </td>
                            <td data-label="Resident / Location">
                                <strong><?php echo htmlspecialchars($job['resident_name']); ?></strong><br>
                                <small><i class="fas fa-map-marker-alt"></i> <?php echo htmlspecialchars(substr($job['location_address'], 0, 35)); ?>...</small>
                            </td>
                            <td data-label="Status">
                                <span class="status-badge status-<?php echo $job['status']; ?>">
                                    <i class="fas fa-<?php echo $job['status'] == 'completed' ? 'check' : 'times'; ?>"></i>
                                    <?php echo ucfirst($job['status']); ?>
                                </span>
                            </td>
                            <td data-label="Date">
                                <?php echo date('d/m/Y', strtotime($job['assigned_at'])); ?>
                                <small><br><i class="fas fa-clock"></i> <?php echo date('h:i A', strtotime($job['assigned_at'])); ?></small>
                            </td>
                            <td data-label="Duration">
                                <?php if ($job['status'] == 'completed' && $job['time_taken']): ?>
                                    <span class="duration-badge">
                                        <i class="fas fa-hourglass-half"></i> <?php echo $job['time_taken']; ?>
                                    </span>
                                <?php else: ?>
                                    <span class="duration-badge">--</span>
                                <?php endif; ?>
                            </td>
                            <td data-label="Rating">
                                <?php if ($job['rating']): ?>
                                    <div class="rating-stars">
                                        <?php for($i = 1; $i <= 5; $i++): ?>
                                            <i class="fas fa-star <?php echo $i <= $job['rating'] ? 'star-filled' : 'star-empty'; ?>"></i>
                                        <?php endfor; ?>
                                        <span style="margin-left: 5px; font-size: 0.7rem;">(<?php echo $job['rating']; ?>)</span>
                                    </div>
                                <?php else: ?>
                                    <span style="color: #94a3b8; font-size: 0.7rem;">No rating</span>
                                <?php endif; ?>
                            </td>
                            <td data-label="Action">
                                <div class="action-buttons">
                                    <a href="job-details.php?id=<?php echo $job['id']; ?>" class="action-btn view" title="View Details">
                                        <i class="fas fa-eye"></i>
                                    </a>
                                    <?php if ($job['feedback_comment']): ?>
                                        <a href="#" class="action-btn comment" title="View Feedback" onclick="showFeedback('<?php echo addslashes($job['feedback_comment']); ?>'); return false;">
                                            <i class="fas fa-comment"></i>
                                        </a>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        <?php else: ?>
            <div class="empty-state">
                <i class="fas fa-history"></i>
                <h3>No Job History Found</h3>
                <p>You haven't completed any jobs yet. Start working to see your history here!</p>
                <a href="dashboard.php" class="btn-sm btn-view" style="display: inline-block; padding: 0.6rem 1.2rem;">
                    <i class="fas fa-arrow-left"></i> Back to Dashboard
                </a>
            </div>
        <?php endif; ?>
    </div>
    
    <!-- Pagination -->
    <?php if ($total_pages > 1): ?>
    <div class="pagination">
        <?php if ($page > 1): ?>
            <a href="job-history.php?page=<?php echo $page-1; ?>&status=<?php echo $status_filter; ?>&month=<?php echo $month_filter; ?>">
                <i class="fas fa-chevron-left"></i> Prev
            </a>
        <?php endif; ?>
        
        <?php 
        $start_page = max(1, $page - 2);
        $end_page = min($total_pages, $page + 2);
        
        for($i = $start_page; $i <= $end_page; $i++): ?>
            <a href="job-history.php?page=<?php echo $i; ?>&status=<?php echo $status_filter; ?>&month=<?php echo $month_filter; ?>" 
               class="<?php echo $page == $i ? 'active' : ''; ?>">
                <?php echo $i; ?>
            </a>
        <?php endfor; ?>
        
        <?php if ($page < $total_pages): ?>
            <a href="job-history.php?page=<?php echo $page+1; ?>&status=<?php echo $status_filter; ?>&month=<?php echo $month_filter; ?>">
                Next <i class="fas fa-chevron-right"></i>
            </a>
        <?php endif; ?>
    </div>
    <?php endif; ?>
</div>

<script>
// Apply filter function
function applyFilter() {
    const status = document.getElementById('statusFilter').value;
    const month = document.getElementById('monthFilter').value;
    let url = 'job-history.php?';
    
    if (status !== 'all') {
        url += 'status=' + status;
    }
    if (month) {
        url += (status !== 'all' ? '&' : '') + 'month=' + month;
    }
    
    window.location.href = url || 'job-history.php';
}

// Show feedback in alert
function showFeedback(comment) {
    alert('Resident Feedback:\n\n' + comment);
}
</script>

<?php include '../includes/footer.php'; ?>