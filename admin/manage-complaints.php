<?php
require_once '../config/database.php';
$title = "Manage Complaints";
include '../includes/header.php';

// Handle status update
if (isset($_POST['update_status'])) {
    $complaint_id = intval($_POST['complaint_id']);
    $new_status = $_POST['status'];
    $remarks = mysqli_real_escape_string($conn, $_POST['remarks']);
    
    $update = "UPDATE complaints SET status = '$new_status', updated_at = NOW() WHERE id = $complaint_id";
    if ($conn->query($update)) {
        if ($new_status == 'assigned' && !empty($_POST['contractor_id'])) {
            $contractor_id = intval($_POST['contractor_id']);
            
            $check = $conn->query("SELECT id FROM jobs WHERE complaint_id = $complaint_id");
            if ($check->num_rows == 0) {
                $insert_job = "INSERT INTO jobs (complaint_id, contractor_id, assigned_by, status, assigned_at) 
                               VALUES ($complaint_id, $contractor_id, $user_id, 'assigned', NOW())";
                $conn->query($insert_job);
                
                $notify = "INSERT INTO notifications (user_id, title, message, type) 
                           VALUES ($contractor_id, 'New Job Assigned', 'You have been assigned a new job #CMP" . str_pad($complaint_id, 4, '0', STR_PAD_LEFT) . "', 'job')";
                $conn->query($notify);
            }
        }
        
        $_SESSION['success'] = "Complaint status updated successfully!";
        echo '<script>window.location.href = "manage-complaints.php";</script>';
        exit();
    }
}

// Filters
$status_filter = isset($_GET['status']) ? $_GET['status'] : 'all';
$city_filter = isset($_GET['city']) ? $_GET['city'] : '';
$area_filter = isset($_GET['area']) ? intval($_GET['area']) : 0;
$search = isset($_GET['search']) ? mysqli_real_escape_string($conn, $_GET['search']) : '';

// Pagination
$page = isset($_GET['page']) ? intval($_GET['page']) : 1;
$limit = 10;
$offset = ($page - 1) * $limit;

// Count total complaints
$count_query = "SELECT COUNT(*) as total FROM complaints c WHERE 1=1";
if ($status_filter != 'all') $count_query .= " AND c.status = '$status_filter'";
if ($area_filter > 0) $count_query .= " AND c.area_id = $area_filter";
if (!empty($city_filter)) $count_query .= " AND a.city = '$city_filter'";
if (!empty($search)) $count_query .= " AND (c.description LIKE '%$search%' OR c.complaint_no LIKE '%$search%')";
$count_query .= " LEFT JOIN areas a ON c.area_id = a.id";
$count_result = $conn->query($count_query);
$total_complaints = $count_result ? $count_result->fetch_assoc()['total'] : 0;
$total_pages = ceil($total_complaints / $limit);

// Get complaints
$query = "SELECT c.*, u.full_name as resident_name, u.phone as resident_phone, u.email as resident_email,
          a.area_name, a.city,
          j.id as job_id, j.contractor_id, j.status as job_status,
          cont.full_name as contractor_name
          FROM complaints c
          JOIN users u ON c.resident_id = u.id
          LEFT JOIN areas a ON c.area_id = a.id
          LEFT JOIN jobs j ON c.id = j.complaint_id
          LEFT JOIN users cont ON j.contractor_id = cont.id
          WHERE 1=1";
if ($status_filter != 'all') $query .= " AND c.status = '$status_filter'";
if ($area_filter > 0) $query .= " AND c.area_id = $area_filter";
if (!empty($city_filter)) $query .= " AND a.city = '$city_filter'";
if (!empty($search)) $query .= " AND (c.description LIKE '%$search%' OR c.complaint_no LIKE '%$search%')";
$query .= " ORDER BY c.created_at DESC LIMIT $limit OFFSET $offset";
$complaints = $conn->query($query);

// Get cities for filter
$cities = $conn->query("SELECT DISTINCT city FROM areas WHERE state = 'Pahang' ORDER BY city");

// Get areas by city for dynamic dropdown
$areas_by_city = [];
$city_areas = $conn->query("SELECT id, area_name, city FROM areas WHERE state = 'Pahang' ORDER BY city, area_name");
while($area = $city_areas->fetch_assoc()) {
    $areas_by_city[$area['city']][] = $area;
}

// Get contractors for assignment
$contractors = $conn->query("SELECT id, full_name, phone FROM users WHERE user_type = 'contractor' AND status = 'active' ORDER BY full_name");

// Get statistics
$stats_query = "SELECT 
                COUNT(*) as total,
                SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending,
                SUM(CASE WHEN status = 'assigned' THEN 1 ELSE 0 END) as assigned,
                SUM(CASE WHEN status = 'in_progress' THEN 1 ELSE 0 END) as in_progress,
                SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) as completed
                FROM complaints";
$stats_result = $conn->query($stats_query);
$stats = $stats_result->fetch_assoc();
?>

<style>
    /* ============================================ */
    /* CONSISTENT THEME - SAME AS MANAGE USERS */
    /* ============================================ */
    
    .complaints-container {
        max-width: 1400px;
        margin: 0 auto;
    }
    
    .complaints-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 1.5rem;
        flex-wrap: wrap;
        gap: 1rem;
    }
    
    .complaints-header h2 {
        font-size: 1.5rem;
        font-weight: 700;
        color: #1e293b;
        display: flex;
        align-items: center;
        gap: 10px;
        margin: 0;
    }
    
    .complaints-header h2 i {
        color: #00A651;
        font-size: 1.6rem;
    }
    
    /* Stats Row */
    .stats-row {
        display: grid;
        grid-template-columns: repeat(5, 1fr);
        gap: 1rem;
        margin-bottom: 1.5rem;
    }
    
    .stat-item {
        background: white;
        border-radius: 16px;
        padding: 1rem 1.2rem;
        display: flex;
        align-items: center;
        justify-content: space-between;
        box-shadow: 0 1px 3px rgba(0,0,0,0.05);
        border: 1px solid #e2e8f0;
        transition: all 0.3s;
    }
    
    .stat-item:hover {
        transform: translateY(-2px);
        box-shadow: 0 4px 12px rgba(0,166,81,0.1);
        border-color: #00A651;
    }
    
    .stat-info h3 {
        font-size: 1.6rem;
        font-weight: 700;
        color: #00A651;
        margin-bottom: 0.2rem;
    }
    
    .stat-info p {
        color: #64748b;
        font-size: 0.8rem;
        font-weight: 500;
        margin: 0;
    }
    
    .stat-icon {
        width: 45px;
        height: 45px;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
    }
    
    .stat-item.total .stat-icon { background: #E8F5E9; }
    .stat-item.pending .stat-icon { background: #FEF3C7; }
    .stat-item.assigned .stat-icon { background: #DBEAFE; }
    .stat-item.progress .stat-icon { background: #EDE9FE; }
    .stat-item.completed .stat-icon { background: #D1FAE5; }
    
    .stat-icon i { font-size: 1.3rem; }
    .stat-item.total .stat-icon i { color: #00A651; }
    .stat-item.pending .stat-icon i { color: #D97706; }
    .stat-item.assigned .stat-icon i { color: #2563EB; }
    .stat-item.progress .stat-icon i { color: #7C3AED; }
    .stat-item.completed .stat-icon i { color: #059669; }
    
    /* Filter Bar */
    .filter-bar {
        background: white;
        border-radius: 60px;
        padding: 0.5rem 1rem;
        margin-bottom: 1.5rem;
        box-shadow: 0 1px 3px rgba(0,0,0,0.05);
        border: 1px solid #e2e8f0;
        display: flex;
        align-items: center;
        gap: 0.5rem;
        flex-wrap: wrap;
    }
    
    .filter-group {
        display: flex;
        align-items: center;
        gap: 0.5rem;
        background: #f8fafc;
        padding: 0.4rem 1rem;
        border-radius: 40px;
        border: 1px solid #e2e8f0;
    }
    
    .filter-group i {
        color: #00A651;
        font-size: 0.8rem;
    }
    
    .filter-group select, .filter-group input {
        border: none;
        background: transparent;
        padding: 0.4rem 0;
        font-size: 0.85rem;
        color: #1e293b;
        outline: none;
        cursor: pointer;
    }
    
    .filter-group select {
        cursor: pointer;
    }
    
    .filter-group input {
        min-width: 180px;
    }
    
    /* Area Group Styling */
    .area-group {
        position: relative;
    }
    
    .sub-areas {
        display: none;
        position: absolute;
        top: 100%;
        left: 0;
        background: white;
        border-radius: 12px;
        box-shadow: 0 10px 25px rgba(0,0,0,0.1);
        min-width: 200px;
        z-index: 100;
        margin-top: 0.5rem;
        border: 1px solid #e2e8f0;
    }
    
    .sub-areas.show {
        display: block;
    }
    
    .sub-area-item {
        padding: 0.5rem 1rem;
        cursor: pointer;
        transition: all 0.3s;
        font-size: 0.8rem;
    }
    
    .sub-area-item:hover {
        background: #E8F5E9;
        color: #00A651;
    }
    
    .search-btn {
        background: #00A651;
        color: white;
        border: none;
        padding: 0.5rem 1.2rem;
        border-radius: 40px;
        cursor: pointer;
        font-weight: 500;
        font-size: 0.85rem;
        transition: all 0.3s;
    }
    
    .search-btn:hover {
        background: #0088c7;
        transform: scale(1.02);
    }
    
    .reset-btn {
        background: #f1f5f9;
        color: #64748b;
        border: none;
        padding: 0.5rem 1.2rem;
        border-radius: 40px;
        cursor: pointer;
        font-weight: 500;
        font-size: 0.85rem;
        text-decoration: none;
        display: inline-flex;
        align-items: center;
        gap: 5px;
        transition: all 0.3s;
    }
    
    .reset-btn:hover {
        background: #e2e8f0;
        color: #1e293b;
    }
    
    /* Complaints Table */
    .complaints-table {
        background: white;
        border-radius: 20px;
        overflow: hidden;
        box-shadow: 0 1px 3px rgba(0,0,0,0.05);
        border: 1px solid #e2e8f0;
    }
    
    .table-header {
        display: grid;
        grid-template-columns: 0.7fr 1.5fr 2fr 1fr 1fr 0.8fr;
        background: #f8fafc;
        padding: 1rem 1.2rem;
        font-weight: 700;
        color: #1e293b;
        font-size: 0.8rem;
        border-bottom: 2px solid #00A651;
    }
    
    .table-row {
        display: grid;
        grid-template-columns: 0.7fr 1.5fr 2fr 1fr 1fr 0.8fr;
        padding: 1rem 1.2rem;
        border-bottom: 1px solid #e2e8f0;
        align-items: center;
        transition: all 0.3s;
    }
    
    .table-row:hover {
        background: #f8fafc;
    }
    
    .table-row:last-child {
        border-bottom: none;
    }
    
    /* Priority Badges */
    .priority-badge {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        padding: 0.2rem 0.6rem;
        border-radius: 30px;
        font-size: 0.65rem;
        font-weight: 600;
    }
    
    .priority-high {
        background: #FEE2E2;
        color: #DC2626;
    }
    
    .priority-medium {
        background: #FEF3C7;
        color: #D97706;
    }
    
    .priority-low {
        background: #D1FAE5;
        color: #059669;
    }
    
    /* Status Badges */
    .status-badge {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        padding: 0.25rem 0.8rem;
        border-radius: 30px;
        font-size: 0.7rem;
        font-weight: 600;
    }
    
    .status-pending {
        background: #FEF3C7;
        color: #D97706;
    }
    
    .status-assigned {
        background: #DBEAFE;
        color: #2563EB;
    }
    
    .status-in_progress {
        background: #EDE9FE;
        color: #7C3AED;
    }
    
    .status-completed {
        background: #D1FAE5;
        color: #059669;
    }
    
    .status-rejected {
        background: #FEE2E2;
        color: #DC2626;
    }
    
    .live-badge {
        display: inline-block;
        background: #DC2626;
        color: white;
        font-size: 0.6rem;
        padding: 0.15rem 0.4rem;
        border-radius: 20px;
        margin-top: 4px;
        animation: pulse 1.5s infinite;
    }
    
    @keyframes pulse {
        0%, 100% { opacity: 1; }
        50% { opacity: 0.5; }
    }
    
    /* Action Buttons */
    .action-buttons {
        display: flex;
        gap: 0.5rem;
    }
    
    .action-btn {
        width: 32px;
        height: 32px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        border-radius: 8px;
        transition: all 0.3s;
        color: #64748b;
        text-decoration: none;
        cursor: pointer;
    }
    
    .action-btn:hover {
        transform: translateY(-2px);
    }
    
    .action-view:hover {
        background: #DBEAFE;
        color: #2563EB;
    }
    
    .action-edit:hover {
        background: #FEF3C7;
        color: #D97706;
    }
    
    /* Modal */
    .modal {
        display: none;
        position: fixed;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        background: rgba(0,0,0,0.5);
        backdrop-filter: blur(4px);
        z-index: 1000;
        justify-content: center;
        align-items: center;
    }
    
    .modal.show {
        display: flex;
        animation: fadeIn 0.3s ease;
    }
    
    @keyframes fadeIn {
        from { opacity: 0; }
        to { opacity: 1; }
    }
    
    .modal-content {
        background: white;
        border-radius: 24px;
        padding: 1.8rem;
        max-width: 550px;
        width: 90%;
        max-height: 85vh;
        overflow-y: auto;
        box-shadow: 0 20px 40px rgba(0,0,0,0.15);
        animation: slideUp 0.3s ease;
    }
    
    @keyframes slideUp {
        from {
            opacity: 0;
            transform: translateY(30px);
        }
        to {
            opacity: 1;
            transform: translateY(0);
        }
    }
    
    .modal-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 1.5rem;
        padding-bottom: 1rem;
        border-bottom: 2px solid #e2e8f0;
    }
    
    .modal-header h3 {
        font-size: 1.2rem;
        color: #1e293b;
        display: flex;
        align-items: center;
        gap: 8px;
        margin: 0;
    }
    
    .modal-header h3 i {
        color: #00A651;
    }
    
    .close-modal {
        background: none;
        border: none;
        font-size: 1.5rem;
        cursor: pointer;
        color: #94a3b8;
        transition: all 0.3s;
    }
    
    .close-modal:hover {
        color: #dc2626;
        transform: rotate(90deg);
    }
    
    /* Form Styles */
    .form-group {
        margin-bottom: 1.2rem;
    }
    
    .form-group label {
        display: block;
        margin-bottom: 0.4rem;
        color: #1e293b;
        font-weight: 600;
        font-size: 0.85rem;
    }
    
    .form-group label i {
        color: #00A651;
        width: 20px;
    }
    
    .form-group select, .form-group textarea {
        width: 100%;
        padding: 0.75rem 1rem;
        border: 2px solid #e2e8f0;
        border-radius: 12px;
        font-size: 0.9rem;
        transition: all 0.3s;
        background: white;
        font-family: inherit;
    }
    
    .form-group select:focus, .form-group textarea:focus {
        outline: none;
        border-color: #00A651;
        box-shadow: 0 0 0 3px rgba(0,166,81,0.1);
    }
    
    .btn-submit {
        background: #00A651;
        color: white;
        padding: 0.9rem;
        border: none;
        border-radius: 40px;
        font-size: 0.95rem;
        font-weight: 600;
        cursor: pointer;
        width: 100%;
        margin-top: 1rem;
        transition: all 0.3s;
    }
    
    .btn-submit:hover {
        background: #0088c7;
        transform: translateY(-2px);
        box-shadow: 0 4px 12px rgba(0,166,81,0.3);
    }
    
    /* Alert Messages */
    .alert-success {
        background: #D1FAE5;
        color: #059669;
        padding: 0.8rem 1rem;
        border-radius: 12px;
        margin-bottom: 1rem;
        display: flex;
        align-items: center;
        gap: 10px;
        border-left: 4px solid #059669;
    }
    
    .alert-error {
        background: #FEE2E2;
        color: #DC2626;
        padding: 0.8rem 1rem;
        border-radius: 12px;
        margin-bottom: 1rem;
        display: flex;
        align-items: center;
        gap: 10px;
        border-left: 4px solid #DC2626;
    }
    
    /* Pagination */
    .pagination {
        display: flex;
        justify-content: center;
        gap: 0.5rem;
        margin-top: 1.5rem;
        flex-wrap: wrap;
    }
    
    .page-link {
        padding: 0.4rem 0.8rem;
        background: white;
        color: #1e293b;
        border-radius: 8px;
        text-decoration: none;
        transition: all 0.3s;
        border: 1px solid #e2e8f0;
        font-size: 0.85rem;
    }
    
    .page-link:hover, .page-link.active {
        background: #00A651;
        color: white;
        border-color: #00A651;
    }
    
    /* Empty State */
    .empty-state {
        text-align: center;
        padding: 3rem;
        background: white;
        border-radius: 20px;
        border: 1px solid #e2e8f0;
    }
    
    .empty-state i {
        font-size: 3rem;
        color: #cbd5e1;
        margin-bottom: 1rem;
    }
    
    /* Mobile Responsive */
    @media (max-width: 1024px) {
        .stats-row {
            grid-template-columns: repeat(3, 1fr);
        }
    }
    
    @media (max-width: 768px) {
        .stats-row {
            grid-template-columns: repeat(2, 1fr);
        }
        
        .filter-bar {
            flex-direction: column;
            border-radius: 20px;
            align-items: stretch;
            padding: 1rem;
        }
        
        .filter-group {
            justify-content: space-between;
            width: 100%;
        }
        
        .filter-group input {
            width: 100%;
            min-width: auto;
        }
        
        .search-btn, .reset-btn {
            width: 100%;
            justify-content: center;
        }
        
        .table-header {
            display: none;
        }
        
        .table-row {
            display: flex;
            flex-direction: column;
            gap: 0.6rem;
            padding: 1rem;
        }
        
        .table-row > div {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
        }
        
        .table-row > div::before {
            content: attr(data-label);
            font-weight: 600;
            color: #64748b;
            font-size: 0.75rem;
            min-width: 100px;
        }
        
        .action-buttons {
            justify-content: flex-start;
            margin-top: 0.3rem;
        }
        
        .modal-content {
            padding: 1.5rem;
            width: 95%;
        }
    }
    
    @media (max-width: 480px) {
        .stats-row {
            grid-template-columns: 1fr;
        }
        
        .complaints-header h2 {
            font-size: 1.3rem;
        }
        
        .stat-info h3 {
            font-size: 1.4rem;
        }
        
        .table-row > div::before {
            min-width: 85px;
        }
        
        .modal-header h3 {
            font-size: 1rem;
        }
    }
</style>

<div class="complaints-container">
    <div class="complaints-header">
        <h2>
            <i class="fas fa-exclamation-circle"></i>
            Manage Complaints
        </h2>
    </div>
    
    <!-- Alert Messages -->
    <?php if (isset($_SESSION['success'])): ?>
    <div class="alert-success">
        <i class="fas fa-check-circle"></i> <?php echo $_SESSION['success']; unset($_SESSION['success']); ?>
    </div>
    <?php endif; ?>
    
    <!-- Statistics Row -->
    <div class="stats-row">
        <div class="stat-item total">
            <div class="stat-info">
                <h3><?php echo $stats['total']; ?></h3>
                <p>Total</p>
            </div>
            <div class="stat-icon"><i class="fas fa-chart-line"></i></div>
        </div>
        <div class="stat-item pending">
            <div class="stat-info">
                <h3><?php echo $stats['pending']; ?></h3>
                <p>Pending</p>
            </div>
            <div class="stat-icon"><i class="fas fa-clock"></i></div>
        </div>
        <div class="stat-item assigned">
            <div class="stat-info">
                <h3><?php echo $stats['assigned']; ?></h3>
                <p>Assigned</p>
            </div>
            <div class="stat-icon"><i class="fas fa-tasks"></i></div>
        </div>
        <div class="stat-item progress">
            <div class="stat-info">
                <h3><?php echo $stats['in_progress']; ?></h3>
                <p>In Progress</p>
            </div>
            <div class="stat-icon"><i class="fas fa-spinner"></i></div>
        </div>
        <div class="stat-item completed">
            <div class="stat-info">
                <h3><?php echo $stats['completed']; ?></h3>
                <p>Completed</p>
            </div>
            <div class="stat-icon"><i class="fas fa-check-circle"></i></div>
        </div>
    </div>
    
    <!-- Filter Bar -->
    <div class="filter-bar">
        <div class="filter-group">
            <i class="fas fa-filter"></i>
            <select id="statusFilter" onchange="applyFilters()">
                <option value="all" <?php echo $status_filter == 'all' ? 'selected' : ''; ?>>All Status</option>
                <option value="pending" <?php echo $status_filter == 'pending' ? 'selected' : ''; ?>>Pending</option>
                <option value="assigned" <?php echo $status_filter == 'assigned' ? 'selected' : ''; ?>>Assigned</option>
                <option value="in_progress" <?php echo $status_filter == 'in_progress' ? 'selected' : ''; ?>>In Progress</option>
                <option value="completed" <?php echo $status_filter == 'completed' ? 'selected' : ''; ?>>Completed</option>
            </select>
        </div>
        
        <!-- City Filter -->
        <div class="filter-group">
            <i class="fas fa-city"></i>
            <select id="cityFilter" onchange="loadAreas(); applyFilters();">
                <option value="">All Cities</option>
                <?php 
                $cities->data_seek(0);
                while($city = $cities->fetch_assoc()): 
                ?>
                <option value="<?php echo $city['city']; ?>" <?php echo $city_filter == $city['city'] ? 'selected' : ''; ?>>
                    <?php echo $city['city']; ?>
                </option>
                <?php endwhile; ?>
            </select>
        </div>
        
        <!-- Area Filter (Dynamic based on selected city) -->
        <div class="filter-group">
            <i class="fas fa-map-marker-alt"></i>
            <select id="areaFilter" onchange="applyFilters()">
                <option value="0">All Areas</option>
                <?php 
                if (!empty($city_filter) && isset($areas_by_city[$city_filter])):
                    foreach($areas_by_city[$city_filter] as $area):
                ?>
                <option value="<?php echo $area['id']; ?>" <?php echo $area_filter == $area['id'] ? 'selected' : ''; ?>>
                    <?php echo $area['area_name']; ?>
                </option>
                <?php 
                    endforeach;
                else:
                    foreach($areas_by_city as $city_name => $city_areas):
                        foreach($city_areas as $area):
                ?>
                <option value="<?php echo $area['id']; ?>" <?php echo $area_filter == $area['id'] ? 'selected' : ''; ?>>
                    <?php echo $city_name . ' - ' . $area['area_name']; ?>
                </option>
                <?php 
                        endforeach;
                    endforeach;
                endif;
                ?>
            </select>
        </div>
        
        <div class="filter-group" style="flex: 1;">
            <i class="fas fa-search"></i>
            <input type="text" id="searchInput" placeholder="Search by description, ID..." value="<?php echo htmlspecialchars($search); ?>" onkeypress="if(event.key==='Enter') applyFilters()">
        </div>
        
        <button class="search-btn" onclick="applyFilters()">
            <i class="fas fa-search"></i> Search
        </button>
        
        <?php if ($status_filter != 'all' || $city_filter != '' || $area_filter != 0 || !empty($search)): ?>
        <a href="manage-complaints.php" class="reset-btn">
            <i class="fas fa-times"></i> Reset
        </a>
        <?php endif; ?>
    </div>
    
    <!-- Complaints Table -->
    <?php if ($complaints && $complaints->num_rows > 0): ?>
    <div class="complaints-table">
        <div class="table-header">
            <div>ID / Priority</div>
            <div>Resident</div>
            <div>Description / Area</div>
            <div>Status</div>
            <div>Date</div>
            <div>Actions</div>
        </div>
        
        <?php while($c = $complaints->fetch_assoc()): ?>
        <div class="table-row">
            <div data-label="ID">
                <strong>#<?php echo str_pad($c['id'], 4, '0', STR_PAD_LEFT); ?></strong>
                <span class="priority-badge priority-<?php echo $c['priority']; ?>" style="margin-left: 8px;">
                    <i class="fas fa-flag"></i> <?php echo ucfirst($c['priority']); ?>
                </span>
            </div>
            <div data-label="Resident">
                <strong><?php echo htmlspecialchars($c['resident_name']); ?></strong><br>
                <small style="color: #64748b;"><i class="fas fa-phone"></i> <?php echo $c['resident_phone']; ?></small>
            </div>
            <div data-label="Description">
                <?php echo htmlspecialchars(substr($c['description'], 0, 60)); ?>...
                <small style="display: block; color: #64748b; margin-top: 4px;">
                    <i class="fas fa-map-marker-alt"></i> <?php echo $c['area_name'] ?? 'N/A'; ?>
                    <?php if($c['city']): ?> (<?php echo $c['city']; ?>)<?php endif; ?>
                </small>
            </div>
            <div data-label="Status">
                <span class="status-badge status-<?php echo $c['status']; ?>">
                    <?php if($c['status'] == 'pending'): ?>
                        <i class="fas fa-clock"></i>
                    <?php elseif($c['status'] == 'assigned'): ?>
                        <i class="fas fa-tasks"></i>
                    <?php elseif($c['status'] == 'in_progress'): ?>
                        <i class="fas fa-spinner fa-pulse"></i>
                    <?php elseif($c['status'] == 'completed'): ?>
                        <i class="fas fa-check-circle"></i>
                    <?php endif; ?>
                    <?php echo ucfirst(str_replace('_', ' ', $c['status'])); ?>
                </span>
                <?php if ($c['job_status'] == 'started'): ?>
                <span class="live-badge">
                    <i class="fas fa-circle"></i> LIVE
                </span>
                <?php endif; ?>
                <?php if ($c['contractor_name']): ?>
                <small style="display: block; color: #64748b; margin-top: 4px;">
                    <i class="fas fa-truck"></i> <?php echo $c['contractor_name']; ?>
                </small>
                <?php endif; ?>
            </div>
            <div data-label="Date">
                <?php echo date('d/m/Y', strtotime($c['created_at'])); ?><br>
                <small style="color: #64748b;"><?php echo date('h:i A', strtotime($c['created_at'])); ?></small>
            </div>
            <div data-label="Actions">
                <div class="action-buttons">
                    <a href="#" onclick="viewComplaint(<?php echo $c['id']; ?>)" class="action-btn action-view" title="View Details">
                        <i class="fas fa-eye"></i>
                    </a>
                    <a href="#" onclick="updateStatus(<?php echo $c['id']; ?>)" class="action-btn action-edit" title="Update Status">
                        <i class="fas fa-edit"></i>
                    </a>
                </div>
            </div>
        </div>
        <?php endwhile; ?>
    </div>
    
    <!-- Pagination -->
    <?php if ($total_pages > 1): ?>
    <div class="pagination">
        <?php for($i = 1; $i <= $total_pages; $i++): ?>
            <a href="?page=<?php echo $i; ?>&status=<?php echo $status_filter; ?>&city=<?php echo urlencode($city_filter); ?>&area=<?php echo $area_filter; ?>&search=<?php echo urlencode($search); ?>" 
               class="page-link <?php echo $page == $i ? 'active' : ''; ?>">
                <?php echo $i; ?>
            </a>
        <?php endfor; ?>
    </div>
    <?php endif; ?>
    
    <?php else: ?>
    <div class="empty-state">
        <i class="fas fa-inbox"></i>
        <h3>No complaints found</h3>
        <p>Try adjusting your filters or check back later.</p>
    </div>
    <?php endif; ?>
</div>

<!-- Update Status Modal -->
<div class="modal" id="statusModal">
    <div class="modal-content">
        <div class="modal-header">
            <h3>
                <i class="fas fa-edit"></i>
                Update Complaint Status
            </h3>
            <button class="close-modal" onclick="closeModal('statusModal')">&times;</button>
        </div>
        
        <form method="POST" action="" id="statusForm">
            <input type="hidden" name="complaint_id" id="complaint_id">
            
            <div class="form-group">
                <label><i class="fas fa-tag"></i> Status</label>
                <select name="status" id="statusSelect" onchange="toggleContractorField()">
                    <option value="pending">🕐 Pending</option>
                    <option value="assigned">👷 Assign to Contractor</option>
                    <option value="in_progress">⚙️ In Progress</option>
                    <option value="completed">✅ Completed</option>
                    <option value="rejected">❌ Rejected</option>
                </select>
            </div>
            
            <div class="form-group" id="contractorField" style="display: none;">
                <label><i class="fas fa-truck"></i> Assign to Contractor</label>
                <select name="contractor_id">
                    <option value="">-- Select Contractor --</option>
                    <?php 
                    $contractors->data_seek(0);
                    while($con = $contractors->fetch_assoc()): 
                    ?>
                    <option value="<?php echo $con['id']; ?>">
                        🚛 <?php echo htmlspecialchars($con['full_name']); ?> - <?php echo $con['phone']; ?>
                    </option>
                    <?php endwhile; ?>
                </select>
            </div>
            
            <div class="form-group">
                <label><i class="fas fa-sticky-note"></i> Remarks (Optional)</label>
                <textarea name="remarks" rows="3" placeholder="Add any notes or comments..."></textarea>
            </div>
            
            <button type="submit" name="update_status" class="btn-submit">
                <i class="fas fa-save"></i> Update Status
            </button>
        </form>
    </div>
</div>

<script>
function applyFilters() {
    const status = document.getElementById('statusFilter').value;
    const city = document.getElementById('cityFilter').value;
    const area = document.getElementById('areaFilter').value;
    const search = document.getElementById('searchInput').value;
    window.location.href = `manage-complaints.php?status=${status}&city=${encodeURIComponent(city)}&area=${area}&search=${encodeURIComponent(search)}`;
}

function loadAreas() {
    const city = document.getElementById('cityFilter').value;
    const areaFilter = document.getElementById('areaFilter');
    
    // Reload page with selected city
    const status = document.getElementById('statusFilter').value;
    const search = document.getElementById('searchInput').value;
    window.location.href = `manage-complaints.php?status=${status}&city=${encodeURIComponent(city)}&search=${encodeURIComponent(search)}`;
}

function updateStatus(complaintId) {
    document.getElementById('complaint_id').value = complaintId;
    openModal('statusModal');
}

function toggleContractorField() {
    const status = document.getElementById('statusSelect').value;
    const contractorField = document.getElementById('contractorField');
    contractorField.style.display = status === 'assigned' ? 'block' : 'none';
}

function viewComplaint(id) {
    window.location.href = 'view-complaint.php?id=' + id;
}

function openModal(modalId) {
    document.getElementById(modalId).classList.add('show');
    document.body.style.overflow = 'hidden';
}

function closeModal(modalId) {
    document.getElementById(modalId).classList.remove('show');
    document.body.style.overflow = 'auto';
}

window.onclick = function(event) {
    if (event.target.classList.contains('modal')) {
        event.target.classList.remove('show');
        document.body.style.overflow = 'auto';
    }
}

document.addEventListener('keydown', function(event) {
    if (event.key === 'Escape') {
        document.querySelectorAll('.modal.show').forEach(modal => {
            modal.classList.remove('show');
            document.body.style.overflow = 'auto';
        });
    }
});
</script>

<?php include '../includes/footer.php'; ?>