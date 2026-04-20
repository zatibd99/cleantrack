<?php
require_once '../config/database.php';
$title = "Manage Areas";
include '../includes/header.php';

// Handle add area
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add_area'])) {
    $area_name = mysqli_real_escape_string($conn, $_POST['area_name']);
    $city = mysqli_real_escape_string($conn, $_POST['city']);
    $state = 'Pahang';
    $postcode = mysqli_real_escape_string($conn, $_POST['postcode']);
    $collection_day = $_POST['collection_day'];
    $collection_time = $_POST['collection_time'];
    $requires_contractors = intval($_POST['requires_contractors']);
    
    $check = $conn->query("SELECT id FROM areas WHERE area_name = '$area_name' AND city = '$city'");
    if ($check->num_rows > 0) {
        $_SESSION['error'] = "Area already exists!";
    } else {
        $insert = "INSERT INTO areas (area_name, city, state, postcode, collection_day, collection_time, requires_contractors, status) 
                   VALUES ('$area_name', '$city', '$state', '$postcode', '$collection_day', '$collection_time', '$requires_contractors', 'active')";
        if ($conn->query($insert)) {
            $area_id = $conn->insert_id;
            
            // Assign contractors if any selected
            if (isset($_POST['contractors']) && is_array($_POST['contractors'])) {
                foreach($_POST['contractors'] as $contractor_id) {
                    $contractor_id = intval($contractor_id);
                    $conn->query("INSERT INTO contractor_area_assignments (contractor_id, area_id, is_primary, status) 
                                 VALUES ($contractor_id, $area_id, 0, 'active')");
                }
            }
            
            $_SESSION['success'] = "Area added successfully!";
        } else {
            $_SESSION['error'] = "Error: " . $conn->error;
        }
    }
    echo '<script>window.location.href = "manage-areas.php";</script>';
    exit();
}

// Handle edit area
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['edit_area'])) {
    $id = intval($_POST['id']);
    $area_name = mysqli_real_escape_string($conn, $_POST['area_name']);
    $city = mysqli_real_escape_string($conn, $_POST['city']);
    $postcode = mysqli_real_escape_string($conn, $_POST['postcode']);
    $collection_day = $_POST['collection_day'];
    $collection_time = $_POST['collection_time'];
    $requires_contractors = intval($_POST['requires_contractors']);
    $status = $_POST['status'];
    
    $update = "UPDATE areas SET 
               area_name='$area_name', city='$city', postcode='$postcode', 
               collection_day='$collection_day', collection_time='$collection_time', 
               requires_contractors='$requires_contractors', status='$status' 
               WHERE id=$id";
    
    if ($conn->query($update)) {
        // Update contractor assignments
        $conn->query("DELETE FROM contractor_area_assignments WHERE area_id = $id");
        
        if (isset($_POST['contractors']) && is_array($_POST['contractors'])) {
            foreach($_POST['contractors'] as $contractor_id) {
                $contractor_id = intval($contractor_id);
                $conn->query("INSERT INTO contractor_area_assignments (contractor_id, area_id, is_primary, status) 
                             VALUES ($contractor_id, $id, 0, 'active')");
            }
        }
        
        $_SESSION['success'] = "Area updated successfully!";
    } else {
        $_SESSION['error'] = "Error: " . $conn->error;
    }
    echo '<script>window.location.href = "manage-areas.php";</script>';
    exit();
}

// Handle delete
if (isset($_GET['delete'])) {
    $id = intval($_GET['delete']);
    
    $check = $conn->query("SELECT id FROM complaints WHERE area_id = $id LIMIT 1");
    if ($check->num_rows > 0) {
        $_SESSION['error'] = "Cannot delete area with existing complaints!";
    } else {
        $conn->query("DELETE FROM contractor_area_assignments WHERE area_id = $id");
        $conn->query("DELETE FROM areas WHERE id = $id");
        $_SESSION['success'] = "Area deleted successfully!";
    }
    echo '<script>window.location.href = "manage-areas.php";</script>';
    exit();
}

// Filters
$city_filter = isset($_GET['city']) ? $_GET['city'] : '';
$status_filter = isset($_GET['status']) ? $_GET['status'] : 'all';
$search = isset($_GET['search']) ? mysqli_real_escape_string($conn, $_GET['search']) : '';

// Get all areas with contractor count
$query = "SELECT a.*, 
          (SELECT COUNT(*) FROM contractor_area_assignments caa WHERE caa.area_id = a.id AND caa.status = 'active') as current_contractors,
          (SELECT COUNT(*) FROM complaints WHERE area_id = a.id) as complaint_count
          FROM areas a
          WHERE a.state = 'Pahang'";
if (!empty($city_filter)) $query .= " AND a.city = '$city_filter'";
if ($status_filter != 'all') $query .= " AND a.status = '$status_filter'";
if (!empty($search)) $query .= " AND (a.area_name LIKE '%$search%' OR a.city LIKE '%$search%' OR a.postcode LIKE '%$search%')";
$query .= " ORDER BY a.city, a.area_name";
$areas = $conn->query($query);

// Get unique cities for filter
$cities = $conn->query("SELECT DISTINCT city FROM areas WHERE state = 'Pahang' ORDER BY city");

// Get all active contractors for assignment
$all_contractors = $conn->query("SELECT u.id, u.full_name, u.phone, cd.assigned_area 
                                FROM users u
                                JOIN contractor_details cd ON u.id = cd.user_id
                                WHERE u.user_type = 'contractor' AND u.status = 'active' 
                                ORDER BY u.full_name");

// Get stats
$stats_query = "SELECT 
                COUNT(*) as total,
                SUM(CASE WHEN city = 'Kuantan' THEN 1 ELSE 0 END) as kuantan,
                SUM(CASE WHEN city = 'Pekan' THEN 1 ELSE 0 END) as pekan,
                SUM(CASE WHEN city = 'Gambang' THEN 1 ELSE 0 END) as gambang,
                SUM(CASE WHEN status = 'active' THEN 1 ELSE 0 END) as active
                FROM areas WHERE state = 'Pahang'";
$stats_result = $conn->query($stats_query);
$stats = $stats_result->fetch_assoc();
?>

<style>
    /* ============================================ */
    /* CONSISTENT THEME - SAME AS OTHER PAGES */
    /* ============================================ */
    
    .areas-container {
        max-width: 1400px;
        margin: 0 auto;
    }
    
    /* Header */
    .areas-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 1.5rem;
        flex-wrap: wrap;
        gap: 1rem;
    }
    
    .areas-header h2 {
        font-size: 1.5rem;
        font-weight: 700;
        color: #1e293b;
        display: flex;
        align-items: center;
        gap: 10px;
        margin: 0;
    }
    
    .areas-header h2 i {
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
    .stat-item.kuantan .stat-icon { background: #DBEAFE; }
    .stat-item.pekan .stat-icon { background: #FEF3C7; }
    .stat-item.gambang .stat-icon { background: #EDE9FE; }
    .stat-item.active .stat-icon { background: #D1FAE5; }
    
    .stat-icon i { font-size: 1.3rem; }
    .stat-item.total .stat-icon i { color: #00A651; }
    .stat-item.kuantan .stat-icon i { color: #2563EB; }
    .stat-item.pekan .stat-icon i { color: #D97706; }
    .stat-item.gambang .stat-icon i { color: #7C3AED; }
    .stat-item.active .stat-icon i { color: #059669; }
    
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
    
    /* Areas Grid */
    .areas-grid {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(350px, 1fr));
        gap: 1.2rem;
    }
    
    .area-card {
        background: white;
        border-radius: 20px;
        padding: 1.2rem;
        box-shadow: 0 1px 3px rgba(0,0,0,0.05);
        border: 1px solid #e2e8f0;
        transition: all 0.3s;
        position: relative;
    }
    
    .area-card:hover {
        transform: translateY(-3px);
        box-shadow: 0 8px 25px rgba(0,0,0,0.08);
        border-color: #00A651;
    }
    
    .area-header {
        display: flex;
        justify-content: space-between;
        align-items: flex-start;
        margin-bottom: 1rem;
        padding-bottom: 0.8rem;
        border-bottom: 2px solid #eef2f6;
    }
    
    .area-name {
        font-size: 1.1rem;
        font-weight: 700;
        color: #1e293b;
        display: flex;
        align-items: center;
        gap: 8px;
    }
    
    .area-name i {
        color: #00A651;
        font-size: 1.1rem;
    }
    
    .status-badge-sm {
        display: inline-flex;
        align-items: center;
        gap: 4px;
        padding: 0.2rem 0.6rem;
        border-radius: 30px;
        font-size: 0.65rem;
        font-weight: 600;
    }
    
    .badge-active {
        background: #D1FAE5;
        color: #059669;
    }
    
    .badge-active::before {
        content: '●';
        margin-right: 4px;
        font-size: 0.5rem;
    }
    
    .badge-inactive {
        background: #FEE2E2;
        color: #DC2626;
    }
    
    .badge-inactive::before {
        content: '●';
        margin-right: 4px;
        font-size: 0.5rem;
    }
    
    .area-details {
        margin-bottom: 1rem;
    }
    
    .detail-row {
        display: flex;
        align-items: center;
        gap: 8px;
        margin-bottom: 0.6rem;
        font-size: 0.85rem;
        color: #64748b;
    }
    
    .detail-row i {
        width: 20px;
        color: #00A651;
        font-size: 0.8rem;
    }
    
    .detail-row strong {
        color: #1e293b;
        font-weight: 600;
    }
    
    .schedule-badge {
        background: #f8fafc;
        padding: 0.6rem;
        border-radius: 12px;
        text-align: center;
        margin: 0.8rem 0;
    }
    
    .schedule-badge strong {
        color: #00A651;
        font-size: 1rem;
    }
    
    .contractor-info {
        background: #f8fafc;
        padding: 0.6rem 0.8rem;
        border-radius: 12px;
        margin: 0.8rem 0;
        display: flex;
        justify-content: space-between;
        align-items: center;
    }
    
    .contractor-info .label {
        font-size: 0.7rem;
        color: #64748b;
    }
    
    .contractor-info .value {
        font-size: 0.8rem;
        font-weight: 700;
        color: #00A651;
    }
    
    .contractor-progress {
        width: 100%;
        height: 6px;
        background: #e2e8f0;
        border-radius: 10px;
        overflow: hidden;
        margin-top: 0.5rem;
    }
    
    .contractor-progress-bar {
        height: 100%;
        background: #00A651;
        border-radius: 10px;
        transition: width 0.3s;
    }
    
    .card-actions {
        display: flex;
        gap: 0.5rem;
        margin-top: 1rem;
        padding-top: 0.8rem;
        border-top: 1px solid #eef2f6;
    }
    
    .action-btn {
        flex: 1;
        padding: 0.5rem;
        border-radius: 30px;
        text-decoration: none;
        font-size: 0.75rem;
        font-weight: 500;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 6px;
        transition: all 0.3s;
    }
    
    .btn-edit {
        background: #DBEAFE;
        color: #2563EB;
    }
    
    .btn-edit:hover {
        background: #2563EB;
        color: white;
        transform: translateY(-2px);
    }
    
    .btn-delete {
        background: #FEE2E2;
        color: #DC2626;
    }
    
    .btn-delete:hover {
        background: #DC2626;
        color: white;
        transform: translateY(-2px);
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
        padding: 1.5rem;
        max-width: 600px;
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
        font-size: 1.1rem;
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
        font-size: 1.3rem;
        cursor: pointer;
        color: #94a3b8;
        transition: all 0.3s;
    }
    
    .close-modal:hover {
        color: #dc2626;
        transform: rotate(90deg);
    }
    
    /* Form Styles */
    .form-row {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 1rem;
    }
    
    .form-group {
        margin-bottom: 1rem;
    }
    
    .form-group label {
        display: block;
        margin-bottom: 0.4rem;
        color: #1e293b;
        font-weight: 600;
        font-size: 0.8rem;
    }
    
    .form-group label i {
        color: #00A651;
        width: 20px;
    }
    
    .form-group input, .form-group select {
        width: 100%;
        padding: 0.7rem 1rem;
        border: 2px solid #e2e8f0;
        border-radius: 12px;
        font-size: 0.85rem;
        transition: all 0.3s;
        font-family: inherit;
    }
    
    .form-group input:focus, .form-group select:focus {
        outline: none;
        border-color: #00A651;
        box-shadow: 0 0 0 3px rgba(0,166,81,0.1);
    }
    
    .btn-submit {
        background: #00A651;
        color: white;
        padding: 0.8rem;
        border: none;
        border-radius: 40px;
        font-size: 0.9rem;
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
    
    /* Contractor List in Modal */
    .contractor-list {
        background: #f8fafc;
        border-radius: 12px;
        padding: 0.8rem;
        max-height: 250px;
        overflow-y: auto;
        border: 1px solid #e2e8f0;
    }
    
    .contractor-item {
        display: flex;
        align-items: center;
        justify-content: space-between;
        padding: 0.6rem 0;
        border-bottom: 1px solid #e2e8f0;
    }
    
    .contractor-item:last-child {
        border-bottom: none;
    }
    
    .contractor-info-text {
        flex: 1;
    }
    
    .contractor-name {
        font-weight: 600;
        color: #1e293b;
        font-size: 0.85rem;
    }
    
    .contractor-details {
        font-size: 0.7rem;
        color: #64748b;
        margin-top: 2px;
    }
    
    .contractor-check {
        display: flex;
        align-items: center;
        gap: 8px;
    }
    
    .contractor-check label {
        font-size: 0.7rem;
        cursor: pointer;
        margin: 0;
    }
    
    .contractor-check input {
        width: 18px;
        height: 18px;
        cursor: pointer;
        accent-color: #00A651;
        margin: 0;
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
    
    /* Empty State */
    .empty-state {
        text-align: center;
        padding: 3rem;
        background: white;
        border-radius: 20px;
        border: 1px solid #e2e8f0;
        grid-column: 1/-1;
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
        
        .areas-header {
            flex-direction: column;
            text-align: center;
        }
        
        .add-btn {
            width: 100%;
            justify-content: center;
        }
        
        .areas-grid {
            grid-template-columns: 1fr;
        }
        
        .form-row {
            grid-template-columns: 1fr;
            gap: 0.8rem;
        }
        
        .modal-content {
            padding: 1.2rem;
            width: 95%;
        }
    }
    
    @media (max-width: 480px) {
        .stats-row {
            grid-template-columns: 1fr;
        }
        
        .areas-header h2 {
            font-size: 1.3rem;
        }
        
        .stat-info h3 {
            font-size: 1.4rem;
        }
        
        .area-card {
            padding: 1rem;
        }
        
        .area-name {
            font-size: 1rem;
        }
        
        .modal-header h3 {
            font-size: 1rem;
        }
        
        .contractor-item {
            flex-direction: column;
            align-items: flex-start;
            gap: 0.5rem;
        }
        
        .contractor-check {
            width: 100%;
            justify-content: space-between;
        }
    }
</style>

<div class="areas-container">
    <div class="areas-header">
        <h2>
            <i class="fas fa-map-marked-alt"></i>
            Manage Service Areas
        </h2>
        <button class="add-btn" onclick="openModal('addModal')">
            <i class="fas fa-plus"></i> Add New Area
        </button>
    </div>
    
    <!-- Alert Messages -->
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
    
    <!-- Statistics Row -->
    <div class="stats-row">
        <div class="stat-item total">
            <div class="stat-info">
                <h3><?php echo $stats['total']; ?></h3>
                <p>Total Areas</p>
            </div>
            <div class="stat-icon"><i class="fas fa-map"></i></div>
        </div>
        <div class="stat-item kuantan">
            <div class="stat-info">
                <h3><?php echo $stats['kuantan']; ?></h3>
                <p>Kuantan</p>
            </div>
            <div class="stat-icon"><i class="fas fa-city"></i></div>
        </div>
        <div class="stat-item pekan">
            <div class="stat-info">
                <h3><?php echo $stats['pekan']; ?></h3>
                <p>Pekan</p>
            </div>
            <div class="stat-icon"><i class="fas fa-city"></i></div>
        </div>
        <div class="stat-item gambang">
            <div class="stat-info">
                <h3><?php echo $stats['gambang']; ?></h3>
                <p>Gambang</p>
            </div>
            <div class="stat-icon"><i class="fas fa-city"></i></div>
        </div>
        <div class="stat-item active">
            <div class="stat-info">
                <h3><?php echo $stats['active']; ?></h3>
                <p>Active</p>
            </div>
            <div class="stat-icon"><i class="fas fa-check-circle"></i></div>
        </div>
    </div>
    
    <!-- Filter Bar -->
    <div class="filter-bar">
        <div class="filter-group">
            <i class="fas fa-city"></i>
            <select id="cityFilter" onchange="applyFilters()">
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
            <input type="text" id="searchInput" placeholder="Search area name, city..." value="<?php echo htmlspecialchars($search); ?>" onkeypress="if(event.key==='Enter') applyFilters()">
        </div>
        
        <button class="search-btn" onclick="applyFilters()">
            <i class="fas fa-search"></i> Search
        </button>
        
        <?php if (!empty($city_filter) || $status_filter != 'all' || !empty($search)): ?>
        <a href="manage-areas.php" class="reset-btn">
            <i class="fas fa-times"></i> Reset
        </a>
        <?php endif; ?>
    </div>
    
    <!-- Areas Grid -->
    <?php if ($areas && $areas->num_rows > 0): ?>
    <div class="areas-grid">
        <?php while($area = $areas->fetch_assoc()): 
            $contractor_percentage = ($area['current_contractors'] / max($area['requires_contractors'], 1)) * 100;
            $contractor_status = $area['current_contractors'] >= $area['requires_contractors'] ? 'sufficient' : 'insufficient';
        ?>
        <div class="area-card">
            <div class="area-header">
                <div class="area-name">
                    <i class="fas fa-trash-alt"></i>
                    <?php echo htmlspecialchars($area['area_name']); ?>
                </div>
                <span class="status-badge-sm <?php echo $area['status'] == 'active' ? 'badge-active' : 'badge-inactive'; ?>">
                    <?php echo ucfirst($area['status']); ?>
                </span>
            </div>
            
            <div class="area-details">
                <div class="detail-row">
                    <i class="fas fa-map-marker-alt"></i>
                    <span><strong><?php echo htmlspecialchars($area['city']); ?></strong>, <?php echo $area['state']; ?></span>
                </div>
                <div class="detail-row">
                    <i class="fas fa-mail-bulk"></i>
                    <span>Postcode: <?php echo $area['postcode'] ?? 'N/A'; ?></span>
                </div>
                <?php if ($area['complaint_count'] > 0): ?>
                <div class="detail-row">
                    <i class="fas fa-exclamation-circle"></i>
                    <span><?php echo $area['complaint_count']; ?> complaint(s)</span>
                </div>
                <?php endif; ?>
            </div>
            
            <div class="schedule-badge">
                <i class="fas fa-calendar-alt"></i>
                <strong><?php echo $area['collection_day'] ?? 'Not set'; ?></strong><br>
                <small><?php echo $area['collection_time'] ? date('h:i A', strtotime($area['collection_time'])) : '--:--'; ?></small>
            </div>
            
            <div class="contractor-info">
                <span class="label"><i class="fas fa-users"></i> Contractors</span>
                <span class="value">
                    <?php echo $area['current_contractors']; ?> / <?php echo $area['requires_contractors']; ?>
                    <?php if($contractor_status == 'insufficient'): ?>
                        <span style="color: #D97706; font-size: 0.7rem;">(Need <?php echo $area['requires_contractors'] - $area['current_contractors']; ?> more)</span>
                    <?php else: ?>
                        <span style="color: #059669; font-size: 0.7rem;">✓ Complete</span>
                    <?php endif; ?>
                </span>
            </div>
            <div class="contractor-progress">
                <div class="contractor-progress-bar" style="width: <?php echo min(100, $contractor_percentage); ?>%;"></div>
            </div>
            
            <div class="card-actions">
                <a href="#" onclick="editArea(<?php echo htmlspecialchars(json_encode($area)); ?>)" class="action-btn btn-edit">
                    <i class="fas fa-edit"></i> Edit
                </a>
                <?php if ($area['complaint_count'] == 0): ?>
                <a href="?delete=<?php echo $area['id']; ?>" class="action-btn btn-delete" onclick="return confirm('Delete this area? This action cannot be undone.')">
                    <i class="fas fa-trash-alt"></i> Delete
                </a>
                <?php endif; ?>
            </div>
        </div>
        <?php endwhile; ?>
    </div>
    <?php else: ?>
    <div class="empty-state">
        <i class="fas fa-map-marked-alt"></i>
        <h3>No service areas found</h3>
        <p>Try adjusting your filters or add a new area.</p>
        <button class="add-btn" onclick="openModal('addModal')" style="margin-top: 1rem;">
            <i class="fas fa-plus"></i> Add New Area
        </button>
    </div>
    <?php endif; ?>
</div>

<!-- Add Modal -->
<div class="modal" id="addModal">
    <div class="modal-content">
        <div class="modal-header">
            <h3>
                <i class="fas fa-plus-circle"></i>
                Add New Area
            </h3>
            <button class="close-modal" onclick="closeModal('addModal')">&times;</button>
        </div>
        
        <form method="POST" action="">
            <div class="form-row">
                <div class="form-group">
                    <label><i class="fas fa-trash-alt"></i> Area Name *</label>
                    <input type="text" name="area_name" required placeholder="e.g., Taman ABC">
                </div>
                <div class="form-group">
                    <label><i class="fas fa-city"></i> City *</label>
                    <select name="city" required>
                        <option value="Kuantan">Kuantan</option>
                        <option value="Pekan">Pekan</option>
                        <option value="Gambang">Gambang</option>
                    </select>
                </div>
            </div>
            
            <div class="form-row">
                <div class="form-group">
                    <label><i class="fas fa-mail-bulk"></i> Postcode</label>
                    <input type="text" name="postcode" placeholder="e.g., 25000">
                </div>
                <div class="form-group">
                    <label><i class="fas fa-calendar-day"></i> Collection Day *</label>
                    <select name="collection_day" required>
                        <option value="Monday">Monday</option>
                        <option value="Tuesday">Tuesday</option>
                        <option value="Wednesday">Wednesday</option>
                        <option value="Thursday">Thursday</option>
                        <option value="Friday">Friday</option>
                        <option value="Saturday">Saturday</option>
                    </select>
                </div>
            </div>
            
            <div class="form-row">
                <div class="form-group">
                    <label><i class="fas fa-clock"></i> Collection Time *</label>
                    <select name="collection_time" required>
                        <option value="08:30:00">8:30 AM</option>
                        <option value="09:00:00">9:00 AM</option>
                        <option value="09:30:00">9:30 AM</option>
                        <option value="10:00:00">10:00 AM</option>
                        <option value="10:30:00">10:30 AM</option>
                        <option value="11:00:00">11:00 AM</option>
                        <option value="14:00:00">2:00 PM</option>
                        <option value="14:30:00">2:30 PM</option>
                        <option value="15:00:00">3:00 PM</option>
                        <option value="15:30:00">3:30 PM</option>
                    </select>
                </div>
                <div class="form-group">
                    <label><i class="fas fa-users"></i> Required Contractors *</label>
                    <select name="requires_contractors" required>
                        <option value="3">3 Contractors (Standard)</option>
                        <option value="2">2 Contractors</option>
                        <option value="4">4 Contractors</option>
                    </select>
                </div>
            </div>
            
            <!-- Contractor Assignment for Add Area -->
            <div class="form-group">
                <label><i class="fas fa-truck"></i> Assign Contractors</label>
                <div class="contractor-list">
                    <?php 
                    $all_contractors->data_seek(0);
                    if ($all_contractors && $all_contractors->num_rows > 0):
                        while($contractor = $all_contractors->fetch_assoc()):
                    ?>
                    <div class="contractor-item">
                        <div class="contractor-info-text">
                            <div class="contractor-name"><?php echo htmlspecialchars($contractor['full_name']); ?></div>
                            <div class="contractor-details">
                                <i class="fas fa-phone"></i> <?php echo $contractor['phone']; ?>
                                <?php if($contractor['assigned_area']): ?>
                                    | <i class="fas fa-map-marker-alt"></i> <?php echo $contractor['assigned_area']; ?>
                                <?php endif; ?>
                            </div>
                        </div>
                        <div class="contractor-check">
                            <label>Assign</label>
                            <input type="checkbox" name="contractors[]" value="<?php echo $contractor['id']; ?>">
                        </div>
                    </div>
                    <?php 
                        endwhile;
                    else:
                    ?>
                    <p style="text-align: center; color: #64748b; padding: 1rem;">No active contractors available</p>
                    <?php endif; ?>
                </div>
                <small style="color: #64748b; margin-top: 0.5rem; display: block;">
                    <i class="fas fa-info-circle"></i> Select contractors that will serve this area
                </small>
            </div>
            
            <input type="hidden" name="state" value="Pahang">
            
            <button type="submit" name="add_area" class="btn-submit">
                <i class="fas fa-save"></i> Add Area
            </button>
        </form>
    </div>
</div>

<!-- Edit Modal -->
<div class="modal" id="editModal">
    <div class="modal-content">
        <div class="modal-header">
            <h3>
                <i class="fas fa-edit"></i>
                Edit Area
            </h3>
            <button class="close-modal" onclick="closeModal('editModal')">&times;</button>
        </div>
        
        <form method="POST" action="" id="editForm">
            <input type="hidden" name="id" id="edit_id">
            
            <div class="form-row">
                <div class="form-group">
                    <label><i class="fas fa-trash-alt"></i> Area Name *</label>
                    <input type="text" name="area_name" id="edit_area_name" required>
                </div>
                <div class="form-group">
                    <label><i class="fas fa-city"></i> City *</label>
                    <select name="city" id="edit_city" required>
                        <option value="Kuantan">Kuantan</option>
                        <option value="Pekan">Pekan</option>
                        <option value="Gambang">Gambang</option>
                    </select>
                </div>
            </div>
            
            <div class="form-row">
                <div class="form-group">
                    <label><i class="fas fa-mail-bulk"></i> Postcode</label>
                    <input type="text" name="postcode" id="edit_postcode">
                </div>
                <div class="form-group">
                    <label><i class="fas fa-calendar-day"></i> Collection Day *</label>
                    <select name="collection_day" id="edit_collection_day" required>
                        <option value="Monday">Monday</option>
                        <option value="Tuesday">Tuesday</option>
                        <option value="Wednesday">Wednesday</option>
                        <option value="Thursday">Thursday</option>
                        <option value="Friday">Friday</option>
                        <option value="Saturday">Saturday</option>
                    </select>
                </div>
            </div>
            
            <div class="form-row">
                <div class="form-group">
                    <label><i class="fas fa-clock"></i> Collection Time *</label>
                    <select name="collection_time" id="edit_collection_time" required>
                        <option value="08:30:00">8:30 AM</option>
                        <option value="09:00:00">9:00 AM</option>
                        <option value="09:30:00">9:30 AM</option>
                        <option value="10:00:00">10:00 AM</option>
                        <option value="10:30:00">10:30 AM</option>
                        <option value="11:00:00">11:00 AM</option>
                        <option value="14:00:00">2:00 PM</option>
                        <option value="14:30:00">2:30 PM</option>
                        <option value="15:00:00">3:00 PM</option>
                        <option value="15:30:00">3:30 PM</option>
                    </select>
                </div>
                <div class="form-group">
                    <label><i class="fas fa-users"></i> Required Contractors *</label>
                    <select name="requires_contractors" id="edit_requires_contractors" required>
                        <option value="3">3 Contractors (Standard)</option>
                        <option value="2">2 Contractors</option>
                        <option value="4">4 Contractors</option>
                    </select>
                </div>
            </div>
            
            <!-- Contractor Assignment for Edit Area -->
            <div class="form-group">
                <label><i class="fas fa-truck"></i> Assigned Contractors</label>
                <div class="contractor-list" id="contractor_list_container">
                    <!-- Loaded via AJAX -->
                    <p style="text-align: center; color: #64748b; padding: 1rem;">Loading contractors...</p>
                </div>
                <small style="color: #64748b; margin-top: 0.5rem; display: block;">
                    <i class="fas fa-info-circle"></i> Check/uncheck to assign or remove contractors from this area
                </small>
            </div>
            
            <div class="form-group">
                <label><i class="fas fa-circle"></i> Status</label>
                <select name="status" id="edit_status" required>
                    <option value="active">Active</option>
                    <option value="inactive">Inactive</option>
                </select>
            </div>
            
            <button type="submit" name="edit_area" class="btn-submit">
                <i class="fas fa-save"></i> Update Area
            </button>
        </form>
    </div>
</div>

<script>
function applyFilters() {
    const city = document.getElementById('cityFilter').value;
    const status = document.getElementById('statusFilter').value;
    const search = document.getElementById('searchInput').value;
    window.location.href = `manage-areas.php?city=${encodeURIComponent(city)}&status=${status}&search=${encodeURIComponent(search)}`;
}

function openModal(modalId) {
    document.getElementById(modalId).classList.add('show');
    document.body.style.overflow = 'hidden';
}

function closeModal(modalId) {
    document.getElementById(modalId).classList.remove('show');
    document.body.style.overflow = 'auto';
}

function editArea(area) {
    document.getElementById('edit_id').value = area.id;
    document.getElementById('edit_area_name').value = area.area_name;
    document.getElementById('edit_city').value = area.city || 'Kuantan';
    document.getElementById('edit_postcode').value = area.postcode || '';
    document.getElementById('edit_collection_day').value = area.collection_day || 'Monday';
    document.getElementById('edit_collection_time').value = area.collection_time || '08:30:00';
    document.getElementById('edit_requires_contractors').value = area.requires_contractors || 3;
    document.getElementById('edit_status').value = area.status || 'active';
    
    // Load contractors for this area via AJAX
    fetch(`get-area-contractors.php?area_id=${area.id}`)
        .then(response => response.json())
        .then(data => {
            const container = document.getElementById('contractor_list_container');
            if (data.success && data.contractors.length > 0) {
                let html = '';
                data.contractors.forEach(contractor => {
                    const isChecked = contractor.assigned ? 'checked' : '';
                    html += `
                        <div class="contractor-item">
                            <div class="contractor-info-text">
                                <div class="contractor-name">${escapeHtml(contractor.full_name)}</div>
                                <div class="contractor-details">
                                    <i class="fas fa-phone"></i> ${escapeHtml(contractor.phone)}
                                    ${contractor.assigned_area ? `| <i class="fas fa-map-marker-alt"></i> ${escapeHtml(contractor.assigned_area)}` : ''}
                                </div>
                            </div>
                            <div class="contractor-check">
                                <label>Assign</label>
                                <input type="checkbox" name="contractors[]" value="${contractor.id}" ${isChecked}>
                            </div>
                        </div>
                    `;
                });
                container.innerHTML = html;
            } else {
                container.innerHTML = '<p style="text-align: center; color: #64748b; padding: 1rem;">No active contractors available</p>';
            }
        })
        .catch(error => {
            console.error('Error:', error);
            document.getElementById('contractor_list_container').innerHTML = '<p style="text-align: center; color: #64748b; padding: 1rem;">Error loading contractors</p>';
        });
    
    openModal('editModal');
}

function escapeHtml(text) {
    if (!text) return '';
    return text.replace(/[&<>]/g, function(m) {
        if (m === '&') return '&amp;';
        if (m === '<') return '&lt;';
        if (m === '>') return '&gt;';
        return m;
    });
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