<?php
require_once '../config/database.php';
$title = "Manage Users";
include '../includes/header.php';

// Handle user actions
if (isset($_GET['action']) && isset($_GET['id'])) {
    $action = $_GET['action'];
    $user_id = intval($_GET['id']);
    
    if ($action == 'activate') {
        $conn->query("UPDATE users SET status = 'active' WHERE id = $user_id");
        $_SESSION['success'] = "User activated successfully!";
    } elseif ($action == 'deactivate') {
        $conn->query("UPDATE users SET status = 'inactive' WHERE id = $user_id");
        $_SESSION['success'] = "User deactivated successfully!";
    } elseif ($action == 'delete') {
        $check = $conn->query("SELECT id FROM complaints WHERE resident_id = $user_id LIMIT 1");
        if ($check->num_rows == 0) {
            $conn->query("DELETE FROM users WHERE id = $user_id");
            $conn->query("DELETE FROM contractor_details WHERE user_id = $user_id");
            $_SESSION['success'] = "User deleted successfully!";
        } else {
            $_SESSION['error'] = "Cannot delete user with existing complaints!";
        }
    }
    echo '<script>window.location.href = "manage-users.php";</script>';
    exit();
}

// Handle add new user
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add_user'])) {
    $username = mysqli_real_escape_string($conn, $_POST['username']);
    $email = mysqli_real_escape_string($conn, $_POST['email']);
    $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
    $full_name = mysqli_real_escape_string($conn, $_POST['full_name']);
    $phone = mysqli_real_escape_string($conn, $_POST['phone']);
    $user_type = $_POST['user_type'];
    $area = mysqli_real_escape_string($conn, $_POST['area']);
    
    // Contractor specific fields
    $company_name = mysqli_real_escape_string($conn, $_POST['company_name'] ?? '');
    $vehicle_type = mysqli_real_escape_string($conn, $_POST['vehicle_type'] ?? '');
    $vehicle_plate = mysqli_real_escape_string($conn, $_POST['vehicle_plate'] ?? '');
    $license_number = mysqli_real_escape_string($conn, $_POST['license_number'] ?? '');
    $assigned_area = mysqli_real_escape_string($conn, $_POST['assigned_area'] ?? '');
    
    $check = $conn->query("SELECT id FROM users WHERE username = '$username' OR email = '$email'");
    if ($check->num_rows > 0) {
        $error = "Username or email already exists!";
    } else {
        $insert = "INSERT INTO users (username, email, password, full_name, phone, user_type, area, status) 
                   VALUES ('$username', '$email', '$password', '$full_name', '$phone', '$user_type', '$area', 'active')";
        if ($conn->query($insert)) {
            $user_id = $conn->insert_id;
            
            if ($user_type == 'contractor') {
                $insert_details = "INSERT INTO contractor_details (user_id, company_name, vehicle_type, vehicle_plate, license_number, assigned_area) 
                                   VALUES ('$user_id', '$company_name', '$vehicle_type', '$vehicle_plate', '$license_number', '$assigned_area')";
                $conn->query($insert_details);
            }
            
            $_SESSION['success'] = "User added successfully!";
            echo '<script>window.location.href = "manage-users.php";</script>';
            exit();
        } else {
            $error = "Error: " . $conn->error;
        }
    }
}

// Filters
$role_filter = isset($_GET['role']) ? $_GET['role'] : 'all';
$status_filter = isset($_GET['status']) ? $_GET['status'] : 'all';
$search = isset($_GET['search']) ? mysqli_real_escape_string($conn, $_GET['search']) : '';

// Pagination
$page = isset($_GET['page']) ? intval($_GET['page']) : 1;
$limit = 10;
$offset = ($page - 1) * $limit;

// Count total users
$count_query = "SELECT COUNT(*) as total FROM users WHERE 1=1";
if ($role_filter != 'all') $count_query .= " AND user_type = '$role_filter'";
if ($status_filter != 'all') $count_query .= " AND status = '$status_filter'";
if (!empty($search)) $count_query .= " AND (full_name LIKE '%$search%' OR email LIKE '%$search%' OR username LIKE '%$search%')";

$count_result = $conn->query($count_query);
$total_users = $count_result->fetch_assoc()['total'];
$total_pages = ceil($total_users / $limit);

// Get users with contractor details
$users_query = "SELECT u.*, 
                cd.company_name, cd.vehicle_type, cd.vehicle_plate, cd.assigned_area
                FROM users u
                LEFT JOIN contractor_details cd ON u.id = cd.user_id
                WHERE 1=1";
if ($role_filter != 'all') $users_query .= " AND u.user_type = '$role_filter'";
if ($status_filter != 'all') $users_query .= " AND u.status = '$status_filter'";
if (!empty($search)) $users_query .= " AND (u.full_name LIKE '%$search%' OR u.email LIKE '%$search%' OR u.username LIKE '%$search%')";
$users_query .= " ORDER BY u.created_at DESC LIMIT $limit OFFSET $offset";
$users_result = $conn->query($users_query);

// Get counts for stats
$stats_query = "SELECT 
                COUNT(*) as total,
                SUM(CASE WHEN user_type = 'resident' THEN 1 ELSE 0 END) as residents,
                SUM(CASE WHEN user_type = 'contractor' THEN 1 ELSE 0 END) as contractors,
                SUM(CASE WHEN user_type = 'admin' THEN 1 ELSE 0 END) as admins
                FROM users";
$stats_result = $conn->query($stats_query);
$stats = $stats_result->fetch_assoc();

// Get areas for dropdown
$areas_list = $conn->query("SELECT DISTINCT city FROM areas WHERE state = 'Pahang' ORDER BY city");
?>

<style>
    .users-container {
        max-width: 1400px;
        margin: 0 auto;
    }
    
    .users-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 1.5rem;
        flex-wrap: wrap;
        gap: 1rem;
    }
    
    .users-header h2 {
        font-size: 1.5rem;
        font-weight: 700;
        color: #1e293b;
        display: flex;
        align-items: center;
        gap: 10px;
        margin: 0;
    }
    
    .users-header h2 i {
        color: #00A651;
        font-size: 1.6rem;
    }
    
    .stats-row {
        display: grid;
        grid-template-columns: repeat(4, 1fr);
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
        font-size: 1.8rem;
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
        background: #E8F5E9;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
    }
    
    .stat-icon i {
        font-size: 1.3rem;
        color: #00A651;
    }
    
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
    
    .filter-group input {
        min-width: 180px;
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
    
    .add-btn {
        background: #00A651;
        color: white;
        padding: 0.5rem 1.5rem;
        border-radius: 40px;
        text-decoration: none;
        font-weight: 600;
        font-size: 0.85rem;
        display: inline-flex;
        align-items: center;
        gap: 8px;
        transition: all 0.3s;
        border: none;
        cursor: pointer;
    }
    
    .add-btn:hover {
        background: #0088c7;
        transform: translateY(-2px);
        box-shadow: 0 4px 12px rgba(0,166,81,0.3);
    }
    
    .users-table {
        background: white;
        border-radius: 20px;
        overflow: hidden;
        box-shadow: 0 1px 3px rgba(0,0,0,0.05);
        border: 1px solid #e2e8f0;
    }
    
    .table-header {
        display: grid;
        grid-template-columns: 0.8fr 1.5fr 1.5fr 1fr 1fr 1.2fr;
        background: #f8fafc;
        padding: 1rem 1.2rem;
        font-weight: 700;
        color: #1e293b;
        font-size: 0.8rem;
        border-bottom: 2px solid #00A651;
    }
    
    .table-row {
        display: grid;
        grid-template-columns: 0.8fr 1.5fr 1.5fr 1fr 1fr 1.2fr;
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
    
    .role-badge {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 0.25rem 0.8rem;
        border-radius: 30px;
        font-size: 0.75rem;
        font-weight: 600;
    }
    
    .role-resident {
        background: #DBEAFE;
        color: #2563EB;
    }
    
    .role-contractor {
        background: #FEF3C7;
        color: #D97706;
    }
    
    .role-admin {
        background: #D1FAE5;
        color: #059669;
    }
    
    .status-badge {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        padding: 0.25rem 0.8rem;
        border-radius: 30px;
        font-size: 0.7rem;
        font-weight: 600;
    }
    
    .status-active {
        background: #D1FAE5;
        color: #059669;
    }
    
    .status-active::before {
        content: '●';
        margin-right: 4px;
        font-size: 0.55rem;
        color: #059669;
    }
    
    .status-inactive {
        background: #FEE2E2;
        color: #DC2626;
    }
    
    .status-inactive::before {
        content: '●';
        margin-right: 4px;
        font-size: 0.55rem;
        color: #DC2626;
    }
    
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
    }
    
    .action-btn:hover {
        transform: translateY(-2px);
    }
    
    .action-view:hover {
        background: #DBEAFE;
        color: #2563EB;
    }
    
    .action-activate:hover {
        background: #D1FAE5;
        color: #059669;
    }
    
    .action-deactivate:hover {
        background: #FEF3C7;
        color: #D97706;
    }
    
    .action-delete:hover {
        background: #FEE2E2;
        color: #DC2626;
    }
    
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
    
    .form-row {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 1rem;
    }
    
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
    
    .form-group input, .form-group select {
        width: 100%;
        padding: 0.75rem 1rem;
        border: 2px solid #e2e8f0;
        border-radius: 12px;
        font-size: 0.9rem;
        transition: all 0.3s;
        background: white;
    }
    
    .form-group input:focus, .form-group select:focus {
        outline: none;
        border-color: #00A651;
        box-shadow: 0 0 0 3px rgba(0,166,81,0.1);
    }
    
    .contractor-fields {
        background: #f8fafc;
        padding: 1rem;
        border-radius: 16px;
        margin-top: 1rem;
        border: 1px solid #e2e8f0;
    }
    
    .contractor-fields h4 {
        font-size: 0.9rem;
        color: #00A651;
        margin-bottom: 1rem;
        display: flex;
        align-items: center;
        gap: 8px;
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
    
    @media (max-width: 1024px) {
        .stats-row {
            grid-template-columns: repeat(2, 1fr);
            gap: 0.8rem;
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
        
        .form-row {
            grid-template-columns: 1fr;
            gap: 0.8rem;
        }
        
        .modal-content {
            padding: 1.5rem;
            width: 95%;
        }
        
        .users-header {
            flex-direction: column;
            text-align: center;
        }
        
        .add-btn {
            width: 100%;
            justify-content: center;
        }
    }
    
    @media (max-width: 480px) {
        .stats-row {
            grid-template-columns: 1fr;
            gap: 0.6rem;
        }
        
        .stat-item {
            padding: 0.8rem 1rem;
        }
        
        .stat-info h3 {
            font-size: 1.5rem;
        }
        
        .stat-icon {
            width: 40px;
            height: 40px;
        }
        
        .stat-icon i {
            font-size: 1.1rem;
        }
        
        .users-header h2 {
            font-size: 1.3rem;
        }
        
        .table-row {
            padding: 0.8rem;
        }
        
        .table-row > div::before {
            min-width: 85px;
            font-size: 0.7rem;
        }
        
        .role-badge, .status-badge {
            font-size: 0.7rem;
            padding: 0.2rem 0.6rem;
        }
        
        .action-btn {
            width: 28px;
            height: 28px;
        }
        
        .modal-content {
            padding: 1.2rem;
        }
        
        .modal-header h3 {
            font-size: 1rem;
        }
    }
</style>

<div class="users-container">
    <div class="users-header">
        <h2>
            <i class="fas fa-users-cog"></i>
            Manage Users
        </h2>
        <button class="add-btn" onclick="openModal('addUserModal')">
            <i class="fas fa-plus"></i> Add New User
        </button>
    </div>
    
    <?php if (isset($_SESSION['success'])): ?>
    <div class="alert-success">
        <i class="fas fa-check-circle"></i> <?php echo $_SESSION['success']; unset($_SESSION['success']); ?>
    </div>
    <?php endif; ?>
    
    <?php if (isset($_SESSION['error'])): ?>
    <div class="alert-error">
        <i class="fas fa-exclamation-circle"></i> <?php echo $_SESSION['error']; unset($_SESSION['error']); ?>
    </div>
    <?php endif; ?>
    
    <!-- Stats Row -->
    <div class="stats-row">
        <div class="stat-item">
            <div class="stat-info">
                <h3><?php echo $stats['total']; ?></h3>
                <p>Total Users</p>
            </div>
            <div class="stat-icon"><i class="fas fa-users"></i></div>
        </div>
        <div class="stat-item">
            <div class="stat-info">
                <h3><?php echo $stats['residents']; ?></h3>
                <p>Residents</p>
            </div>
            <div class="stat-icon"><i class="fas fa-home"></i></div>
        </div>
        <div class="stat-item">
            <div class="stat-info">
                <h3><?php echo $stats['contractors']; ?></h3>
                <p>Contractors</p>
            </div>
            <div class="stat-icon"><i class="fas fa-truck"></i></div>
        </div>
        <div class="stat-item">
            <div class="stat-info">
                <h3><?php echo $stats['admins']; ?></h3>
                <p>Admins</p>
            </div>
            <div class="stat-icon"><i class="fas fa-shield-alt"></i></div>
        </div>
    </div>
    
    <!-- Filter Bar -->
    <div class="filter-bar">
        <div class="filter-group">
            <i class="fas fa-filter"></i>
            <select id="roleFilter" onchange="applyFilters()">
                <option value="all" <?php echo $role_filter == 'all' ? 'selected' : ''; ?>>All Roles</option>
                <option value="resident" <?php echo $role_filter == 'resident' ? 'selected' : ''; ?>>Residents</option>
                <option value="contractor" <?php echo $role_filter == 'contractor' ? 'selected' : ''; ?>>Contractors</option>
                <option value="admin" <?php echo $role_filter == 'admin' ? 'selected' : ''; ?>>Admins</option>
            </select>
        </div>
        
        <div class="filter-group">
            <i class="fas fa-circle"></i>
            <select id="statusFilter" onchange="applyFilters()">
                <option value="all" <?php echo $status_filter == 'all' ? 'selected' : ''; ?>>All Status</option>
                <option value="active" <?php echo $status_filter == 'active' ? 'selected' : ''; ?>>Active</option>
                <option value="inactive" <?php echo $status_filter == 'inactive' ? 'selected' : ''; ?>>Inactive</option>
            </select>
        </div>
        
        <div class="filter-group" style="flex: 1;">
            <i class="fas fa-search"></i>
            <input type="text" id="searchInput" placeholder="Search by name, email..." value="<?php echo htmlspecialchars($search); ?>" onkeypress="if(event.key==='Enter') applyFilters()">
        </div>
        
        <button class="search-btn" onclick="applyFilters()">
            <i class="fas fa-search"></i> Search
        </button>
        
        <?php if ($role_filter != 'all' || $status_filter != 'all' || !empty($search)): ?>
        <a href="manage-users.php" class="reset-btn">
            <i class="fas fa-times"></i> Reset
        </a>
        <?php endif; ?>
    </div>
    
    <!-- Users Table -->
    <?php if ($users_result && $users_result->num_rows > 0): ?>
    <div class="users-table">
        <div class="table-header">
            <div>Username</div>
            <div>Name</div>
            <div>Email</div>
            <div>Role</div>
            <div>Status</div>
            <div>Actions</div>
        </div>
        
        <?php while($user = $users_result->fetch_assoc()): ?>
        <div class="table-row">
            <div data-label="Username"><strong><?php echo htmlspecialchars($user['username']); ?></strong></div>
            <div data-label="Name"><?php echo htmlspecialchars($user['full_name']); ?></div>
            <div data-label="Email"><?php echo htmlspecialchars($user['email']); ?></div>
            <div data-label="Role">
                <span class="role-badge role-<?php echo $user['user_type']; ?>">
                    <?php if($user['user_type'] == 'resident'): ?>
                        <i class="fas fa-home"></i> Resident
                    <?php elseif($user['user_type'] == 'contractor'): ?>
                        <i class="fas fa-truck"></i> Contractor
                    <?php else: ?>
                        <i class="fas fa-shield-alt"></i> Admin
                    <?php endif; ?>
                </span>
                <?php if($user['user_type'] == 'contractor' && $user['assigned_area']): ?>
                    <small style="display: block; font-size: 0.65rem; color: #64748b; margin-top: 4px;">
                        <i class="fas fa-map-marker-alt"></i> <?php echo htmlspecialchars($user['assigned_area']); ?>
                    </small>
                <?php endif; ?>
            </div>
            <div data-label="Status">
                <span class="status-badge status-<?php echo $user['status']; ?>">
                    <?php echo ucfirst($user['status']); ?>
                </span>
            </div>
            <div data-label="Actions">
                <div class="action-buttons">
                    <a href="view-user.php?id=<?php echo $user['id']; ?>" class="action-btn action-view" title="View">
                        <i class="fas fa-eye"></i>
                    </a>
                    <?php if ($user['user_type'] != 'admin' || $user['id'] != $_SESSION['user_id']): ?>
                        <?php if ($user['status'] == 'active'): ?>
                            <a href="?action=deactivate&id=<?php echo $user['id']; ?>" 
                               onclick="return confirm('Deactivate this user?')" 
                               class="action-btn action-deactivate" title="Deactivate">
                                <i class="fas fa-ban"></i>
                            </a>
                        <?php else: ?>
                            <a href="?action=activate&id=<?php echo $user['id']; ?>" 
                               onclick="return confirm('Activate this user?')" 
                               class="action-btn action-activate" title="Activate">
                                <i class="fas fa-check-circle"></i>
                            </a>
                        <?php endif; ?>
                        
                        <?php if ($user['user_type'] != 'admin'): ?>
                        <a href="?action=delete&id=<?php echo $user['id']; ?>" 
                           onclick="return confirm('Are you sure? This action cannot be undone.')" 
                           class="action-btn action-delete" title="Delete">
                            <i class="fas fa-trash-alt"></i>
                        </a>
                        <?php endif; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        <?php endwhile; ?>
    </div>
    
    <!-- Pagination -->
    <?php if ($total_pages > 1): ?>
    <div class="pagination">
        <?php for($i = 1; $i <= $total_pages; $i++): ?>
            <a href="?page=<?php echo $i; ?>&role=<?php echo $role_filter; ?>&status=<?php echo $status_filter; ?>&search=<?php echo urlencode($search); ?>" 
               class="page-link <?php echo $page == $i ? 'active' : ''; ?>">
                <?php echo $i; ?>
            </a>
        <?php endfor; ?>
    </div>
    <?php endif; ?>
    
    <?php else: ?>
    <div class="empty-state">
        <i class="fas fa-users-slash"></i>
        <h3>No users found</h3>
        <p>Try adjusting your filters or add a new user.</p>
        <button class="add-btn" onclick="openModal('addUserModal')" style="margin-top: 1rem;">
            <i class="fas fa-plus"></i> Add New User
        </button>
    </div>
    <?php endif; ?>
</div>

<!-- Add User Modal -->
<div class="modal" id="addUserModal">
    <div class="modal-content">
        <div class="modal-header">
            <h3>
                <i class="fas fa-user-plus"></i>
                Add New User
            </h3>
            <button class="close-modal" onclick="closeModal('addUserModal')">&times;</button>
        </div>
        
        <?php if (isset($error)): ?>
        <div class="alert-error" style="margin-bottom: 1rem;">
            <i class="fas fa-exclamation-circle"></i> <?php echo $error; ?>
        </div>
        <?php endif; ?>
        
        <form method="POST" action="" id="addUserForm">
            <div class="form-group">
                <label><i class="fas fa-user-tag"></i> User Type *</label>
                <select name="user_type" id="userTypeSelect" required onchange="toggleContractorFields()">
                    <option value="resident">🏠 Resident</option>
                    <option value="contractor">🚛 Contractor</option>
                </select>
            </div>
            
            <div class="form-row">
                <div class="form-group">
                    <label><i class="fas fa-user"></i> Username *</label>
                    <input type="text" name="username" required placeholder="Enter username">
                </div>
                <div class="form-group">
                    <label><i class="fas fa-lock"></i> Password *</label>
                    <input type="password" name="password" required placeholder="••••••••">
                </div>
            </div>
            
            <div class="form-group">
                <label><i class="fas fa-user-circle"></i> Full Name *</label>
                <input type="text" name="full_name" required placeholder="Full name">
            </div>
            
            <div class="form-row">
                <div class="form-group">
                    <label><i class="fas fa-envelope"></i> Email *</label>
                    <input type="email" name="email" required placeholder="user@example.com">
                </div>
                <div class="form-group">
                    <label><i class="fas fa-phone"></i> Phone</label>
                    <input type="text" name="phone" placeholder="012-3456789">
                </div>
            </div>
            
            <div class="form-group">
                <label><i class="fas fa-map-marker-alt"></i> Area</label>
                <input type="text" name="area" placeholder="e.g., Kuantan, Pekan, Gambang">
            </div>
            
            <!-- Contractor Specific Fields -->
            <div id="contractorFields" class="contractor-fields" style="display: none;">
                <h4><i class="fas fa-truck"></i> Contractor Details</h4>
                <div class="form-row">
                    <div class="form-group">
                        <label><i class="fas fa-building"></i> Company Name *</label>
                        <input type="text" name="company_name" placeholder="e.g., Alam Flora Sdn Bhd">
                    </div>
                    <div class="form-group">
                        <label><i class="fas fa-map-pin"></i> Assigned Area *</label>
                        <select name="assigned_area">
                            <option value="">-- Select Area --</option>
                            <?php 
                            $areas_list->data_seek(0);
                            while($area = $areas_list->fetch_assoc()): ?>
                                <option value="<?php echo $area['city']; ?>"><?php echo $area['city']; ?></option>
                            <?php endwhile; ?>
                            <option value="All Pahang">All Pahang</option>
                        </select>
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label><i class="fas fa-truck-moving"></i> Vehicle Type</label>
                        <select name="vehicle_type">
                            <option value="">-- Select Vehicle --</option>
                            <option value="compactor_truck">Compactor Truck</option>
                            <option value="tipper_truck">Tipper Truck</option>
                            <option value="arm_roll_truck">Arm Roll Truck</option>
                            <option value="road_sweeper">Road Sweeper</option>
                            <option value="van">Van</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label><i class="fas fa-car"></i> Vehicle Plate</label>
                        <input type="text" name="vehicle_plate" placeholder="e.g., BAM 1234">
                    </div>
                </div>
                <div class="form-group">
                    <label><i class="fas fa-id-card"></i> License Number *</label>
                    <input type="text" name="license_number" placeholder="e.g., SWM-001234">
                </div>
            </div>
            
            <button type="submit" name="add_user" class="btn-submit">
                <i class="fas fa-save"></i> Add User
            </button>
        </form>
    </div>
</div>

<script>
function openModal(modalId) {
    document.getElementById(modalId).classList.add('show');
    document.body.style.overflow = 'hidden';
}

function closeModal(modalId) {
    document.getElementById(modalId).classList.remove('show');
    document.body.style.overflow = 'auto';
}

function toggleContractorFields() {
    const userType = document.getElementById('userTypeSelect').value;
    const contractorFields = document.getElementById('contractorFields');
    if (userType === 'contractor') {
        contractorFields.style.display = 'block';
        document.querySelectorAll('#contractorFields input, #contractorFields select').forEach(field => {
            if (field.name === 'company_name' || field.name === 'assigned_area' || field.name === 'license_number') {
                field.required = true;
            }
        });
    } else {
        contractorFields.style.display = 'none';
        document.querySelectorAll('#contractorFields input, #contractorFields select').forEach(field => {
            field.required = false;
        });
    }
}

function applyFilters() {
    const role = document.getElementById('roleFilter').value;
    const status = document.getElementById('statusFilter').value;
    const search = document.getElementById('searchInput').value;
    window.location.href = `manage-users.php?role=${role}&status=${status}&search=${encodeURIComponent(search)}`;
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