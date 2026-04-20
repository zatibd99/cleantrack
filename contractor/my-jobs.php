<?php
require_once '../config/database.php';
$title = "My Jobs";
include '../includes/header.php';

// Check if user is contractor
if ($_SESSION['user_type'] != 'contractor') {
    header("Location: ../login.php");
    exit();
}

$contractor_id = $user_id;

// Display success/error messages from session
if (isset($_SESSION['success'])) {
    echo '<div class="alert-success" style="background: #D1FAE5; color: #059669; padding: 1rem; border-radius: 12px; margin-bottom: 1rem; display: flex; align-items: center; gap: 10px;">
            <i class="fas fa-check-circle"></i> ' . $_SESSION['success'] . '
          </div>';
    unset($_SESSION['success']);
}

if (isset($_SESSION['error'])) {
    echo '<div class="alert-error" style="background: #FEE2E2; color: #DC2626; padding: 1rem; border-radius: 12px; margin-bottom: 1rem; display: flex; align-items: center; gap: 10px;">
            <i class="fas fa-exclamation-circle"></i> ' . $_SESSION['error'] . '
          </div>';
    unset($_SESSION['error']);
}

if (isset($_SESSION['info'])) {
    echo '<div class="alert-info" style="background: #DBEAFE; color: #2563EB; padding: 1rem; border-radius: 12px; margin-bottom: 1rem; display: flex; align-items: center; gap: 10px;">
            <i class="fas fa-info-circle"></i> ' . $_SESSION['info'] . '
          </div>';
    unset($_SESSION['info']);
}

// Pagination
$page = isset($_GET['page']) ? intval($_GET['page']) : 1;
$limit = 10;
$offset = ($page - 1) * $limit;

// Filter
$status_filter = isset($_GET['status']) ? $_GET['status'] : 'all';
$search = isset($_GET['search']) ? mysqli_real_escape_string($conn, $_GET['search']) : '';

// Count total jobs
$count_query = "SELECT COUNT(*) as total FROM jobs WHERE contractor_id = $contractor_id";
if ($status_filter != 'all') {
    $count_query .= " AND status = '$status_filter'";
}
if (!empty($search)) {
    $count_query .= " AND (complaint_id IN (SELECT id FROM complaints WHERE complaint_no LIKE '%$search%' OR location_address LIKE '%$search%'))";
}
$count_result = $conn->query($count_query);
$total_jobs = $count_result->fetch_assoc()['total'];
$total_pages = ceil($total_jobs / $limit);

// Get counts for each status for tab badges
$count_assigned = $conn->query("SELECT COUNT(*) as total FROM jobs WHERE contractor_id = $contractor_id AND status = 'assigned'")->fetch_assoc()['total'];
$count_started = $conn->query("SELECT COUNT(*) as total FROM jobs WHERE contractor_id = $contractor_id AND status = 'started'")->fetch_assoc()['total'];
$count_completed = $conn->query("SELECT COUNT(*) as total FROM jobs WHERE contractor_id = $contractor_id AND status = 'completed'")->fetch_assoc()['total'];

// Get jobs
$jobs_query = "SELECT j.*, c.complaint_no, c.description, c.location_address, c.area_id,
               a.area_name, u.full_name as resident_name, u.phone as resident_phone,
               f.rating, f.comment as feedback_comment
               FROM jobs j
               JOIN complaints c ON j.complaint_id = c.id
               JOIN users u ON c.resident_id = u.id
               LEFT JOIN areas a ON c.area_id = a.id
               LEFT JOIN feedback f ON j.id = f.job_id
               WHERE j.contractor_id = $contractor_id";

if ($status_filter != 'all') {
    $jobs_query .= " AND j.status = '$status_filter'";
}
if (!empty($search)) {
    $jobs_query .= " AND (c.complaint_no LIKE '%$search%' OR c.location_address LIKE '%$search%')";
}

$jobs_query .= " ORDER BY 
                  CASE j.status
                    WHEN 'assigned' THEN 1
                    WHEN 'started' THEN 2
                    WHEN 'completed' THEN 3
                  END,
                  j.assigned_at DESC
                 LIMIT $limit OFFSET $offset";

$jobs_result = $conn->query($jobs_query);
?>

<style>
    /* ============================================ */
    /* MY JOBS - CONSISTENT WITH DASHBOARD */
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

    /* Tab Filter */
    .tab-filter {
        display: flex;
        gap: 0.5rem;
        margin-bottom: 1.5rem;
        flex-wrap: wrap;
    }
    
    .tab-btn {
        padding: 0.5rem 1.2rem;
        border-radius: 40px;
        text-decoration: none;
        font-size: 0.85rem;
        font-weight: 500;
        transition: all 0.3s;
        display: inline-flex;
        align-items: center;
        gap: 8px;
    }
    
    .tab-btn i {
        font-size: 0.8rem;
    }
    
    .tab-btn.all.active { background: #00A651; color: white; }
    .tab-btn.all:not(.active) { background: #f1f5f9; color: #64748b; }
    
    .tab-btn.assigned.active { background: #F59E0B; color: white; }
    .tab-btn.assigned:not(.active) { background: #f1f5f9; color: #64748b; }
    
    .tab-btn.started.active { background: #3B82F6; color: white; }
    .tab-btn.started:not(.active) { background: #f1f5f9; color: #64748b; }
    
    .tab-btn.completed.active { background: #10B981; color: white; }
    .tab-btn.completed:not(.active) { background: #f1f5f9; color: #64748b; }
    
    .tab-btn:hover {
        transform: translateY(-2px);
    }

    /* Filter Bar */
    .filter-bar {
        background: white;
        border-radius: 60px;
        padding: 0.5rem 1rem;
        margin-bottom: 1rem;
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
    
    .filter-group input {
        border: none;
        background: transparent;
        padding: 0.4rem 0;
        font-size: 0.85rem;
        outline: none;
        color: var(--alam-text);
        min-width: 250px;
    }
    
    .btn-filter {
        background: var(--alam-green);
        color: white;
        border: none;
        padding: 0.4rem 1.2rem;
        border-radius: 40px;
        cursor: pointer;
        font-weight: 500;
        font-size: 0.8rem;
        transition: all 0.3s;
    }
    
    .btn-filter:hover {
        background: var(--alam-green-dark);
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

    /* Result Count */
    .result-count {
        margin-bottom: 1rem;
        font-size: 0.8rem;
        color: var(--alam-text-light);
    }

    /* Jobs Container */
    .jobs-container {
        background: white;
        border-radius: 20px;
        overflow: hidden;
        box-shadow: var(--alam-shadow);
        border: 1px solid var(--alam-border);
    }
    
    /* Desktop Table View */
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
    
    .status-assigned { background: #FEF3C7; color: #D97706; }
    .status-started { background: #DBEAFE; color: #2563EB; }
    .status-completed { background: #D1FAE5; color: #059669; }
    
    /* Rating Stars */
    .rating-stars {
        display: inline-flex;
        gap: 2px;
    }
    
    .rating-stars i {
        font-size: 0.7rem;
        color: #F59E0B;
    }
    
    /* Action Buttons */
    .action-buttons {
        display: flex;
        gap: 0.5rem;
        flex-wrap: wrap;
    }
    
    .btn-sm {
        padding: 0.3rem 0.8rem;
        border-radius: 30px;
        font-size: 0.7rem;
        font-weight: 500;
        text-decoration: none;
        transition: all 0.2s;
        display: inline-flex;
        align-items: center;
        gap: 5px;
    }
    
    .btn-start { background: #00A651; color: white; }
    .btn-start:hover { background: #008c44; }
    
    .btn-view { background: #f1f5f9; color: #1e293b; }
    .btn-view:hover { background: #e2e8f0; }
    
    .btn-complete { background: #F59E0B; color: white; }
    .btn-complete:hover { background: #D97706; }
    
    .btn-track { background: #3B82F6; color: white; }
    .btn-track:hover { background: #2563EB; }

    /* Alert Messages */
    .alert-success, .alert-error, .alert-info {
        padding: 0.8rem 1rem;
        border-radius: 12px;
        margin-bottom: 1rem;
        display: flex;
        align-items: center;
        gap: 10px;
        font-size: 0.85rem;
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
    
    /* Mobile Card View */
    @media (max-width: 768px) {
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
        
        .filter-group input {
            min-width: auto;
            flex: 1;
        }
        
        .page-header h2 {
            font-size: 1.3rem;
        }
        
        .action-buttons {
            justify-content: flex-end;
        }
        
        .tab-filter {
            justify-content: center;
        }
        
        .tab-btn {
            padding: 0.4rem 0.8rem;
            font-size: 0.75rem;
        }
    }
</style>

<div class="page-header">
    <h2>
        <i class="fas fa-clipboard-list"></i>
        My Jobs
    </h2>
    <p>View and manage all your assigned waste collection jobs</p>
</div>

<!-- Tab Filter -->
<div class="tab-filter">
    <a href="?status=all" class="tab-btn all <?php echo $status_filter == 'all' ? 'active' : ''; ?>">
        <i class="fas fa-list"></i> All (<?php echo $total_jobs; ?>)
    </a>
    <a href="?status=assigned" class="tab-btn assigned <?php echo $status_filter == 'assigned' ? 'active' : ''; ?>">
        <i class="fas fa-clock"></i> Assigned (<?php echo $count_assigned; ?>)
    </a>
    <a href="?status=started" class="tab-btn started <?php echo $status_filter == 'started' ? 'active' : ''; ?>">
        <i class="fas fa-play"></i> In Progress (<?php echo $count_started; ?>)
    </a>
    <a href="?status=completed" class="tab-btn completed <?php echo $status_filter == 'completed' ? 'active' : ''; ?>">
        <i class="fas fa-check-circle"></i> Completed (<?php echo $count_completed; ?>)
    </a>
</div>

<!-- Filter Bar -->
<div class="filter-bar">
    <div class="filter-group">
        <i class="fas fa-search"></i>
        <input type="text" id="searchInput" placeholder="Search by complaint ID or location..." value="<?php echo htmlspecialchars($search); ?>">
        <button class="btn-filter" onclick="searchJobs()"><i class="fas fa-search"></i> Search</button>
    </div>
    
    <div>
        <a href="my-jobs.php" class="btn-reset"><i class="fas fa-times"></i> Reset</a>
    </div>
</div>

<!-- Result Count -->
<div class="result-count">
    <i class="fas fa-tasks"></i> Showing <strong><?php echo $jobs_result ? $jobs_result->num_rows : 0; ?></strong> of <strong><?php echo $total_jobs; ?></strong> jobs
    <?php if ($status_filter != 'all'): ?>
        with status <strong><?php echo ucfirst(str_replace('_', ' ', $status_filter)); ?></strong>
    <?php endif; ?>
    <?php if (!empty($search)): ?>
        matching "<strong><?php echo htmlspecialchars($search); ?></strong>"
    <?php endif; ?>
</div>

<!-- Jobs Table -->
<div class="jobs-container">
    <?php if ($jobs_result && $jobs_result->num_rows > 0): ?>
        <table class="jobs-table">
            <thead>
                <tr>
                    <th>Job ID</th>
                    <th>Location</th>
                    <th>Resident</th>
                    <th>Status</th>
                    <th>Rating</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php while($job = $jobs_result->fetch_assoc()): ?>
                    <tr>
                        <td data-label="Job ID">
                            <div class="job-id"><?php echo $job['complaint_no']; ?></div>
                            <small style="font-size: 0.7rem; color: #64748b;">ID: #<?php echo $job['id']; ?></small>
                        </td>
                        <td data-label="Location">
                            <?php echo htmlspecialchars(substr($job['location_address'], 0, 40)); ?>
                            <?php echo strlen($job['location_address']) > 40 ? '...' : ''; ?>
                        </td>
                        <td data-label="Resident">
                            <?php echo htmlspecialchars($job['resident_name']); ?><br>
                            <small><i class="fas fa-phone"></i> <?php echo $job['resident_phone']; ?></small>
                        </td>
                        <td data-label="Status">
                            <span class="status-badge status-<?php echo $job['status']; ?>">
                                <i class="fas fa-<?php echo $job['status'] == 'assigned' ? 'clock' : ($job['status'] == 'started' ? 'play' : 'check'); ?>"></i>
                                <?php echo ucfirst($job['status']); ?>
                            </span>
                        </td>
                        <td data-label="Rating">
                            <?php if ($job['rating']): ?>
                                <div class="rating-stars">
                                    <?php for($i = 1; $i <= 5; $i++): ?>
                                        <i class="fas fa-star" style="color: <?php echo $i <= $job['rating'] ? '#F59E0B' : '#E2E8F0'; ?>"></i>
                                    <?php endfor; ?>
                                    <span style="margin-left: 5px;">(<?php echo $job['rating']; ?>)</span>
                                </div>
                            <?php else: ?>
                                <span style="color: #94a3b8;">-</span>
                            <?php endif; ?>
                        </td>
                        <td data-label="Actions">
                            <div class="action-buttons">
                                <?php if ($job['status'] == 'assigned'): ?>
                                    <a href="start-job.php?id=<?php echo $job['id']; ?>" class="btn-sm btn-start" onclick="return confirm('Start this job? Resident will be notified.')">
                                        <i class="fas fa-play"></i> Start
                                    </a>
                                <?php elseif ($job['status'] == 'started'): ?>
                                    <a href="tracking.php?id=<?php echo $job['id']; ?>" class="btn-sm btn-track">
                                        <i class="fas fa-map-marker-alt"></i> Track
                                    </a>
                                    <a href="complete-job.php?id=<?php echo $job['id']; ?>" class="btn-sm btn-complete" onclick="return confirm('Complete this job?')">
                                        <i class="fas fa-check"></i> Complete
                                    </a>
                                <?php endif; ?>
                                <a href="job-details.php?id=<?php echo $job['id']; ?>" class="btn-sm btn-view">
                                    <i class="fas fa-eye"></i> View
                                </a>
                            </div>
                        </td>
                    </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    <?php else: ?>
        <div class="empty-state">
            <i class="fas fa-inbox"></i>
            <h3>No Jobs Found</h3>
            <p><?php echo !empty($search) ? 'No results match your search criteria.' : 'You have no jobs assigned yet.'; ?></p>
            <?php if (!empty($search)): ?>
                <a href="my-jobs.php" class="btn-reset" style="display: inline-block; padding: 0.6rem 1.2rem;">
                    <i class="fas fa-times"></i> Clear Search
                </a>
            <?php endif; ?>
        </div>
    <?php endif; ?>
</div>

<!-- Pagination -->
<?php if ($total_pages > 1): ?>
<div class="pagination">
    <?php if ($page > 1): ?>
        <a href="my-jobs.php?page=<?php echo $page-1; ?>&status=<?php echo $status_filter; ?>&search=<?php echo urlencode($search); ?>">
            <i class="fas fa-chevron-left"></i> Prev
        </a>
    <?php endif; ?>
    
    <?php 
    $start_page = max(1, $page - 2);
    $end_page = min($total_pages, $page + 2);
    
    for($i = $start_page; $i <= $end_page; $i++): ?>
        <a href="my-jobs.php?page=<?php echo $i; ?>&status=<?php echo $status_filter; ?>&search=<?php echo urlencode($search); ?>" 
           class="<?php echo $page == $i ? 'active' : ''; ?>">
            <?php echo $i; ?>
        </a>
    <?php endfor; ?>
    
    <?php if ($page < $total_pages): ?>
        <a href="my-jobs.php?page=<?php echo $page+1; ?>&status=<?php echo $status_filter; ?>&search=<?php echo urlencode($search); ?>">
            Next <i class="fas fa-chevron-right"></i>
        </a>
    <?php endif; ?>
</div>
<?php endif; ?>

<script>
// Search function
function searchJobs() {
    const search = document.getElementById('searchInput').value;
    const currentStatus = '<?php echo $status_filter; ?>';
    let url = 'my-jobs.php?';
    
    if (currentStatus !== 'all') {
        url += 'status=' + currentStatus;
    }
    if (search) {
        url += (currentStatus !== 'all' ? '&' : '') + 'search=' + encodeURIComponent(search);
    }
    
    window.location.href = url || 'my-jobs.php';
}

// Search on Enter key
document.getElementById('searchInput').addEventListener('keypress', function(e) {
    if (e.key === 'Enter') {
        searchJobs();
    }
});
</script>

<?php include '../includes/footer.php'; ?>