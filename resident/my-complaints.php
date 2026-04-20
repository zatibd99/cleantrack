<?php
require_once '../config/database.php';
$title = "My Complaints";
include '../includes/header.php';

// Pagination
$page = isset($_GET['page']) ? intval($_GET['page']) : 1;
$limit = 10;
$offset = ($page - 1) * $limit;

// Filter
$status_filter = isset($_GET['status']) ? $_GET['status'] : 'all';
$search = isset($_GET['search']) ? mysqli_real_escape_string($conn, $_GET['search']) : '';

// Count total complaints - FIXED search for complaint_no
$count_query = "SELECT COUNT(*) as total FROM complaints WHERE resident_id = $user_id";
if ($status_filter != 'all') {
    $count_query .= " AND status = '$status_filter'";
}
if (!empty($search)) {
    $count_query .= " AND (description LIKE '%$search%' OR complaint_no LIKE '%$search%' OR id LIKE '%$search%')";
}
$count_result = $conn->query($count_query);

$total_complaints = 0;
$total_pages = 1;

if ($count_result && $count_result->num_rows > 0) {
    $count_data = $count_result->fetch_assoc();
    $total_complaints = $count_data['total'];
    $total_pages = ceil($total_complaints / $limit);
}

// Get complaints - FIXED search for complaint_no
$complaints_query = "SELECT c.*, a.area_name, 
                     DATEDIFF(NOW(), c.created_at) as days_ago,
                     j.status as job_status,
                     j.id as job_id,
                     j.contractor_id
                     FROM complaints c 
                     LEFT JOIN areas a ON c.area_id = a.id 
                     LEFT JOIN jobs j ON c.id = j.complaint_id
                     WHERE c.resident_id = $user_id";
                     
if ($status_filter != 'all') {
    $complaints_query .= " AND c.status = '$status_filter'";
}
if (!empty($search)) {
    $complaints_query .= " AND (c.description LIKE '%$search%' OR c.complaint_no LIKE '%$search%' OR c.id LIKE '%$search%')";
}

$complaints_query .= " ORDER BY c.created_at DESC LIMIT $limit OFFSET $offset";
$complaints_result = $conn->query($complaints_query);
?>

<style>
    /* ============================================ */
    /* MY COMPLAINTS - CONSISTENT WITH DASHBOARD */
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
    
    .filter-group select,
    .filter-group input {
        border: none;
        background: transparent;
        padding: 0.4rem 0;
        font-size: 0.85rem;
        outline: none;
        color: var(--alam-text);
    }
    
    .filter-group input {
        min-width: 200px;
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
    
    .btn-new {
        background: var(--alam-green);
        color: white;
        padding: 0.4rem 1rem;
        border-radius: 40px;
        text-decoration: none;
        font-size: 0.75rem;
        font-weight: 500;
        display: inline-flex;
        align-items: center;
        gap: 6px;
        transition: all 0.3s;
    }
    
    .btn-new:hover {
        background: var(--alam-green-dark);
        transform: translateY(-2px);
    }
    
    /* Complaints Table */
    .complaints-container {
        background: white;
        border-radius: 20px;
        overflow: hidden;
        box-shadow: var(--alam-shadow);
        border: 1px solid var(--alam-border);
    }
    
    .complaints-table {
        width: 100%;
        border-collapse: collapse;
    }
    
    .complaints-table th {
        text-align: left;
        padding: 1rem;
        background: #f8fafc;
        font-weight: 600;
        color: var(--alam-text);
        font-size: 0.8rem;
        border-bottom: 2px solid var(--alam-green);
    }
    
    .complaints-table td {
        padding: 1rem;
        border-bottom: 1px solid var(--alam-border);
        font-size: 0.85rem;
        color: var(--alam-text);
        vertical-align: middle;
    }
    
    .complaints-table tr:hover td {
        background: #f8fafc;
    }
    
    .complaints-table tr:last-child td {
        border-bottom: none;
    }
    
    /* Complaint ID */
    .complaint-id {
        font-weight: 700;
        color: var(--alam-green);
        font-size: 0.85rem;
    }
    
    .complaint-no {
        font-size: 0.7rem;
        color: var(--alam-text-light);
        display: block;
    }
    
    /* Description */
    .complaint-desc {
        max-width: 250px;
    }
    
    .complaint-desc-text {
        font-size: 0.85rem;
        line-height: 1.4;
    }
    
    .complaint-desc small {
        font-size: 0.7rem;
        color: var(--alam-text-light);
        display: block;
        margin-top: 0.2rem;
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
    
    .status-pending { background: #FEF3C7; color: #D97706; }
    .status-assigned { background: #DBEAFE; color: #2563EB; }
    .status-in_progress { background: #DBEAFE; color: #2563EB; }
    .status-completed { background: #D1FAE5; color: #059669; }
    
    /* Live Indicator */
    .live-indicator {
        color: #EF4444;
        font-size: 0.65rem;
        display: inline-flex;
        align-items: center;
        gap: 3px;
        margin-left: 0.5rem;
        animation: blink 1.5s infinite;
    }
    
    @keyframes blink {
        0%, 100% { opacity: 1; }
        50% { opacity: 0.5; }
    }
    
    /* Action Buttons */
    .action-buttons {
        display: flex;
        gap: 0.5rem;
        align-items: center;
    }
    
    .action-btn {
        width: 30px;
        height: 30px;
        border-radius: 50%;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        transition: all 0.2s;
        text-decoration: none;
        font-size: 0.8rem;
    }
    
    .action-btn.view { background: #E8F5E9; color: var(--alam-green); }
    .action-btn.view:hover { background: var(--alam-green); color: white; transform: scale(1.1); }
    
    .action-btn.track { background: #FEE2E2; color: #EF4444; }
    .action-btn.track:hover { background: #EF4444; color: white; transform: scale(1.1); }
    
    .action-btn.rate { background: #FEF3C7; color: #F59E0B; }
    .action-btn.rate:hover { background: #F59E0B; color: white; transform: scale(1.1); }
    
    .action-btn.rated { background: #D1FAE5; color: #10B981; cursor: default; }
    
    /* Pagination */
    .pagination {
        display: flex;
        justify-content: center;
        gap: 0.5rem;
        margin-top: 1.5rem;
    }
    
    .pagination a, .pagination span {
        padding: 0.4rem 0.8rem;
        background: white;
        border: 1px solid var(--alam-border);
        border-radius: 8px;
        color: var(--alam-text);
        text-decoration: none;
        transition: all 0.3s;
        font-size: 0.8rem;
    }
    
    .pagination a:hover, .pagination a.active {
        background: var(--alam-green);
        color: white;
        border-color: var(--alam-green);
    }
    
    /* Empty State */
    .empty-state {
        text-align: center;
        padding: 2rem;
        background: white;
        border-radius: 20px;
        border: 1px solid var(--alam-border);
    }
    
    .empty-state i {
        font-size: 3rem;
        color: var(--alam-green);
        opacity: 0.3;
        margin-bottom: 0.5rem;
    }
    
    .empty-state h3 {
        color: var(--alam-text);
        margin-bottom: 0.3rem;
        font-size: 1.1rem;
    }
    
    .empty-state p {
        color: var(--alam-text-light);
        margin-bottom: 1rem;
        font-size: 0.85rem;
    }
    
    .empty-state .btn-new {
        display: inline-flex;
        padding: 0.5rem 1.2rem;
        font-size: 0.85rem;
    }
    
    /* Mobile Card View */
    @media (max-width: 768px) {
        .complaints-table thead {
            display: none;
        }
        
        .complaints-table tbody tr {
            display: block;
            margin-bottom: 1rem;
            border: 1px solid var(--alam-border);
            border-radius: 16px;
            padding: 1rem;
            background: white;
        }
        
        .complaints-table td {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 0.5rem 0;
            border-bottom: 1px solid var(--alam-border);
        }
        
        .complaints-table td:last-child {
            border-bottom: none;
        }
        
        .complaints-table td:before {
            content: attr(data-label);
            font-weight: 600;
            color: var(--alam-text);
            font-size: 0.7rem;
            width: 90px;
        }
        
        .complaint-desc {
            max-width: 100%;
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
        
        .btn-new {
            justify-content: center;
            width: 100%;
        }
        
        .page-header h2 {
            font-size: 1.3rem;
        }
        
        .action-buttons {
            justify-content: flex-end;
        }
    }
    
    @media (max-width: 480px) {
        .action-buttons {
            gap: 0.3rem;
        }
        
        .action-btn {
            width: 28px;
            height: 28px;
            font-size: 0.7rem;
        }
        
        .empty-state {
            padding: 1.5rem;
        }
        
        .empty-state i {
            font-size: 2.5rem;
        }
    }
</style>

<div class="page-header">
    <h2>
        <i class="fas fa-list"></i>
        My Complaints
    </h2>
    <p>Track and manage all your waste collection complaints</p>
</div>

<!-- Filter Bar -->
<div class="filter-bar">
    <div class="filter-group">
        <i class="fas fa-filter"></i>
        <select id="statusFilter" onchange="applyFilter()">
            <option value="all" <?php echo $status_filter == 'all' ? 'selected' : ''; ?>>All Status</option>
            <option value="pending" <?php echo $status_filter == 'pending' ? 'selected' : ''; ?>>Pending</option>
            <option value="assigned" <?php echo $status_filter == 'assigned' ? 'selected' : ''; ?>>Assigned</option>
            <option value="in_progress" <?php echo $status_filter == 'in_progress' ? 'selected' : ''; ?>>In Progress</option>
            <option value="completed" <?php echo $status_filter == 'completed' ? 'selected' : ''; ?>>Completed</option>
        </select>
    </div>
    
    <div class="filter-group">
        <i class="fas fa-search"></i>
        <input type="text" id="searchInput" placeholder="Search by ID, Complaint No. or description..." value="<?php echo htmlspecialchars($search); ?>">
        <button class="btn-filter" onclick="searchComplaints()"><i class="fas fa-search"></i> Search</button>
    </div>
    
    <div style="display: flex; gap: 0.5rem;">
        <a href="my-complaints.php" class="btn-reset"><i class="fas fa-times"></i> Reset</a>
        <a href="report.php" class="btn-new"><i class="fas fa-plus"></i> New Complaint</a>
    </div>
</div>

<?php if ($complaints_result && $complaints_result->num_rows > 0): ?>
    <div class="complaints-container">
        <table class="complaints-table">
            <thead>
                <tr>
                    <th>Complaint ID</th>
                    <th>Description</th>
                    <th>Status</th>
                    <th>Date</th>
                    <th>Area</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php while($complaint = $complaints_result->fetch_assoc()): 
                    // Check if job is completed and not rated
                    $show_rating = false;
                    $is_rated = false;
                    
                    if ($complaint['status'] == 'completed' && $complaint['job_id']) {
                        $check_rating = "SELECT id FROM feedback WHERE job_id = " . $complaint['job_id'];
                        $rating_result = $conn->query($check_rating);
                        $is_rated = ($rating_result && $rating_result->num_rows > 0);
                        $show_rating = true;
                    }
                ?>
                    <tr>
                        <td data-label="Complaint ID">
                            <div class="complaint-id">#<?php echo str_pad($complaint['id'], 4, '0', STR_PAD_LEFT); ?></div>
                            <div class="complaint-no"><?php echo $complaint['complaint_no']; ?></div>
                        </td>
                        
                        <td data-label="Description" class="complaint-desc">
                            <div class="complaint-desc-text">
                                <?php echo htmlspecialchars(substr($complaint['description'], 0, 60)); ?>
                                <?php echo strlen($complaint['description']) > 60 ? '...' : ''; ?>
                                <?php if ($complaint['job_status'] == 'started'): ?>
                                    <span class="live-indicator">
                                        <i class="fas fa-circle"></i> LIVE
                                    </span>
                                <?php endif; ?>
                            </div>
                            <small><i class="far fa-clock"></i> <?php echo $complaint['days_ago']; ?> days ago</small>
                        </td>
                        
                        <td data-label="Status">
                            <span class="status-badge status-<?php echo $complaint['status']; ?>">
                                <i class="fas fa-<?php 
                                    echo $complaint['status'] == 'pending' ? 'clock' : 
                                        ($complaint['status'] == 'assigned' ? 'tasks' : 
                                        ($complaint['status'] == 'in_progress' ? 'spinner' : 'check')); 
                                ?>"></i>
                                <?php echo ucfirst(str_replace('_', ' ', $complaint['status'])); ?>
                            </span>
                        </td>
                        
                        <td data-label="Date">
                            <?php echo date('d/m/Y', strtotime($complaint['created_at'])); ?>
                        </td>
                        
                        <td data-label="Area">
                            <?php echo $complaint['area_name'] ?? 'Not assigned'; ?>
                        </td>
                        
                        <td data-label="Actions">
                            <div class="action-buttons">
                                <a href="view-complaint.php?id=<?php echo $complaint['id']; ?>" class="action-btn view" title="View Details">
                                    <i class="fas fa-eye"></i>
                                </a>
                                
                                <?php if ($complaint['job_status'] == 'started'): ?>
                                    <a href="track-job.php?job=<?php echo $complaint['job_id']; ?>" class="action-btn track" title="Live Tracking">
                                        <i class="fas fa-map-marker-alt"></i>
                                    </a>
                                <?php endif; ?>
                                
                                <?php if ($show_rating): ?>
                                    <?php if (!$is_rated): ?>
                                        <a href="rate-job.php?job=<?php echo $complaint['job_id']; ?>" class="action-btn rate" title="Rate Contractor">
                                            <i class="fas fa-star"></i>
                                        </a>
                                    <?php else: ?>
                                        <span class="action-btn rated" title="Already Rated">
                                            <i class="fas fa-check-circle"></i>
                                        </span>
                                    <?php endif; ?>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </div>
    
    <!-- Pagination -->
    <?php if ($total_pages > 1): ?>
    <div class="pagination">
        <?php if ($page > 1): ?>
            <a href="my-complaints.php?page=<?php echo $page-1; ?>&status=<?php echo $status_filter; ?>&search=<?php echo urlencode($search); ?>">
                <i class="fas fa-chevron-left"></i> Prev
            </a>
        <?php endif; ?>
        
        <?php 
        $start_page = max(1, $page - 2);
        $end_page = min($total_pages, $page + 2);
        
        for($i = $start_page; $i <= $end_page; $i++): ?>
            <a href="my-complaints.php?page=<?php echo $i; ?>&status=<?php echo $status_filter; ?>&search=<?php echo urlencode($search); ?>" 
               class="<?php echo $page == $i ? 'active' : ''; ?>">
                <?php echo $i; ?>
            </a>
        <?php endfor; ?>
        
        <?php if ($page < $total_pages): ?>
            <a href="my-complaints.php?page=<?php echo $page+1; ?>&status=<?php echo $status_filter; ?>&search=<?php echo urlencode($search); ?>">
                Next <i class="fas fa-chevron-right"></i>
            </a>
        <?php endif; ?>
    </div>
    <?php endif; ?>

<?php else: ?>
    <div class="empty-state">
        <i class="fas fa-inbox"></i>
        <h3>No Complaints Found</h3>
        <p><?php echo !empty($search) ? 'No results match your search criteria.' : "You haven't submitted any complaints yet."; ?></p>
        <a href="report.php" class="btn-new" style="display: inline-flex; padding: 0.5rem 1.2rem;">
            <i class="fas fa-plus"></i> Report Issue
        </a>
    </div>
<?php endif; ?>

<script>
// Apply filter function
function applyFilter() {
    const status = document.getElementById('statusFilter').value;
    const search = document.getElementById('searchInput').value;
    let url = 'my-complaints.php?';
    
    if (status !== 'all') {
        url += 'status=' + status;
    }
    if (search) {
        url += (status !== 'all' ? '&' : '') + 'search=' + encodeURIComponent(search);
    }
    
    window.location.href = url || 'my-complaints.php';
}

// Search function
function searchComplaints() {
    applyFilter();
}

// Search on Enter key
document.getElementById('searchInput').addEventListener('keypress', function(e) {
    if (e.key === 'Enter') {
        searchComplaints();
    }
});
</script>

<?php include '../includes/footer.php'; ?>