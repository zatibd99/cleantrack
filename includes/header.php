<?php
// START - NO SPACES OR OUTPUT BEFORE THIS
// Session already started in config/database.php

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    echo '<script>window.location.href = "../login.php";</script>';
    exit();
}

// Get database connection
global $conn;
if (!isset($conn)) {
    require_once '../config/database.php';
}

// Get user session data
$user_id = $_SESSION['user_id'];
$user_name = $_SESSION['full_name'];
$user_type = $_SESSION['user_type'];

// Get full user data from database including profile image
$user_data = [];
if (isset($conn)) {
    $user_query = "SELECT * FROM users WHERE id = $user_id LIMIT 1";
    $user_result = $conn->query($user_query);
    if ($user_result && $user_result->num_rows > 0) {
        $user_data = $user_result->fetch_assoc();

        // Update session full name if changed in DB
        if (!empty($user_data['full_name'])) {
            $user_name = $user_data['full_name'];
            $_SESSION['full_name'] = $user_data['full_name'];
        }
    }
}

// Get unread notifications count
$notif_count = 0;
$notifications_list = [];

if (isset($conn)) {
    // Get unread count
    $notif_query = "SELECT COUNT(*) as unread FROM notifications WHERE user_id = $user_id AND is_read = 0";
    $notif_result = $conn->query($notif_query);

    if ($notif_result && $notif_result->num_rows > 0) {
        $notif_data = $notif_result->fetch_assoc();
        $notif_count = $notif_data['unread'];
    }
    
    // Get recent notifications for dropdown (last 5)
    $notif_list_query = "SELECT * FROM notifications WHERE user_id = $user_id ORDER BY created_at DESC LIMIT 5";
    $notif_list_result = $conn->query($notif_list_query);
    if ($notif_list_result && $notif_list_result->num_rows > 0) {
        while($row = $notif_list_result->fetch_assoc()) {
            $notifications_list[] = $row;
        }
    }
}

// Profile image path
$profile_image = '';
if (!empty($user_data['profile_image'])) {
    $profile_image = trim($user_data['profile_image']);
}

// Get current page filename for active menu
$current_page = basename($_SERVER['PHP_SELF']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=yes, viewport-fit=cover">
    <title>CleanTrack - <?php echo $title ?? 'Dashboard'; ?></title>
    
    <!-- Leaflet CSS & JS for OpenStreetMap -->
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
    
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    
    <!-- Custom CSS -->
    <link rel="stylesheet" href="../css/style.css">
    
<style>
    * {
        margin: 0;
        padding: 0;
        box-sizing: border-box;
    }

    body {
        font-family: 'Inter', 'Segoe UI', Roboto, sans-serif;
        background: #f5f7fb;
        min-height: 100vh;
        display: flex;
        flex-direction: column;
        overflow-x: hidden;
    }

    /* Dashboard Header - Normal Size */
    .dashboard-header {
        background: white;
        padding: 0.5rem 1.5rem;
        box-shadow: 0 2px 10px rgba(0,0,0,0.08);
        display: flex;
        justify-content: space-between;
        align-items: center;
        position: sticky;
        top: 0;
        z-index: 100;
        border-bottom: 3px solid #00A651;
        width: 100%;
    }

    .header-left {
        display: flex;
        align-items: center;
        gap: 0.8rem;
        flex-shrink: 0;
    }

    /* Logo - Normal */
    .header-logo {
        display: flex;
        align-items: center;
        gap: 8px;
        background: #f8fafc;
        padding: 0.35rem 0.9rem;
        border-radius: 40px;
    }

    .header-logo i {
        font-size: 1.3rem;
        color: #00A651;
    }

    .header-logo h2 {
        font-size: 1.6rem;
        font-weight: 700;
        color: #1e293b;
        margin: 0;
    }

    .header-logo span {
        font-size: 0.55rem;
        color: #64748b;
        display: block;
        line-height: 1.2;
    }

    /* Hamburger Menu Button (Mobile) */
    .mobile-menu-btn {
        display: none;
        background: #f1f5f9;
        border: none;
        width: 38px;
        height: 38px;
        border-radius: 50%;
        cursor: pointer;
        align-items: center;
        justify-content: center;
        transition: all 0.3s;
    }

    .mobile-menu-btn i {
        font-size: 1.1rem;
        color: #00A651;
    }

    .mobile-menu-btn:hover {
        background: #e2e8f0;
    }

    /* Navigation Menu - Desktop */
    .header-menu {
        display: flex;
        gap: 0.3rem;
        background: #f1f5f9;
        padding: 0.25rem;
        border-radius: 40px;
    }

    .header-menu a {
        text-decoration: none;
        color: #1e293b;
        font-weight: 550;
        font-size: 0.90rem;
        padding: 1.35rem 1rem;
        border-radius: 30px;
        transition: all 0.3s;
        display: flex;
        align-items: center;
        gap: 30px;
        white-space: nowrap;
    }

    .header-menu a i {
        color: #00A651;
        font-size: 0.75rem;
    }

    .header-menu a:hover {
        background: #00A651;
        color: white;
    }

    .header-menu a:hover i {
        color: white;
    }

    .header-menu a.active {
        background: #00A651;
        color: white;
    }

    .header-menu a.active i {
        color: white;
    }

    /* Mobile Navigation Menu (Sidebar) */
    .mobile-nav-overlay {
        position: fixed;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        background: rgba(0,0,0,0.5);
        z-index: 200;
        display: none;
        opacity: 0;
        transition: opacity 0.3s;
    }

    .mobile-nav-overlay.show {
        display: block;
        opacity: 1;
    }

    .mobile-nav {
        position: fixed;
        top: 0;
        left: -280px;
        width: 280px;
        height: 100%;
        background: white;
        z-index: 201;
        transition: left 0.3s ease;
        box-shadow: 2px 0 10px rgba(0,0,0,0.1);
        overflow-y: auto;
    }

    .mobile-nav.show {
        left: 0;
    }

    .mobile-nav-header {
        background: #00A651;
        padding: 1.5rem 1rem;
        text-align: center;
        color: white;
    }

    .mobile-nav-header h3 {
        color: white;
        margin-bottom: 0.3rem;
    }

    .mobile-nav-header p {
        color: rgba(255,255,255,0.9);
        font-size: 0.8rem;
    }

    .mobile-nav-close {
        position: absolute;
        top: 1rem;
        right: 1rem;
        background: none;
        border: none;
        font-size: 1.2rem;
        cursor: pointer;
        color: white;
    }

    .mobile-nav-items {
        padding: 1rem 0;
    }

    .mobile-nav-items a {
        display: flex;
        align-items: center;
        gap: 12px;
        padding: 0.8rem 1.2rem;
        color: #1e293b;
        text-decoration: none;
        transition: all 0.3s;
        border-left: 3px solid transparent;
    }

    .mobile-nav-items a i {
        width: 24px;
        color: #00A651;
        font-size: 1rem;
    }

    .mobile-nav-items a:hover {
        background: #f1f5f9;
        border-left-color: #00A651;
    }

    .mobile-nav-items a.active {
        background: #f1f5f9;
        border-left-color: #00A651;
        font-weight: 600;
    }

    /* Header Right */
    .header-right {
        display: flex;
        align-items: center;
        gap: 0.8rem;
    }

    /* Notifications - Normal */
    .notification-container {
        position: relative;
    }
    
    .notification-badge {
        position: relative;
        cursor: pointer;
        background: #f1f5f9;
        width: 58px;
        height: 58px;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        transition: all 0.3s;
    }

    .notification-badge:hover {
        background: #e2e8f0;
    }

    .notification-badge i {
        font-size: 1.6rem;
        color: #00A651;
    }

    .badge {
        position: absolute;
        top: -3px;
        right: -3px;
        background: #ef4444;
        color: white;
        font-size: 0.75rem;
        font-weight: bold;
        padding: 0.12rem 0.35rem;
        border-radius: 20px;
        min-width: 16px;
        text-align: center;
        border: 2px solid white;
    }
    
    /* Notification Dropdown */
    .notification-dropdown {
        position: absolute;
        top: 45px;
        right: -80px;
        width: 350px;
        background: white;
        border-radius: 16px;
        box-shadow: 0 10px 40px rgba(0,0,0,0.15);
        display: none;
        z-index: 1000;
        overflow: hidden;
        animation: slideDown 0.3s ease;
    }
    
    .notification-dropdown.show {
        display: block !important;
    }
    
    @keyframes slideDown {
        from {
            opacity: 0;
            transform: translateY(-10px);
        }
        to {
            opacity: 1;
            transform: translateY(0);
        }
    }
    
    .notification-header {
        background: #00A651;
        color: white;
        padding: 0.8rem 1rem;
        display: flex;
        justify-content: space-between;
        align-items: center;
    }
    
    .notification-header h4 {
        color: white;
        margin: 0;
        font-size: 0.95rem;
    }
    
    .notification-header a {
        color: white;
        text-decoration: none;
        font-size: 0.7rem;
        opacity: 0.9;
    }
    
    .notification-header a:hover {
        opacity: 1;
        text-decoration: underline;
    }
    
    .notification-list {
        max-height: 350px;
        overflow-y: auto;
    }
    
    .notification-item {
        padding: 0.7rem 1rem;
        border-bottom: 1px solid #e2e8f0;
        transition: background 0.3s;
        cursor: pointer;
        display: flex;
        gap: 10px;
    }
    
    .notification-item:hover {
        background: #f8fafc;
    }
    
    .notification-item.unread {
        background: #fefce8;
        border-left: 3px solid #eab308;
    }
    
    .notification-icon {
        width: 32px;
        height: 32px;
        background: #dcfce7;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
    }
    
    .notification-icon i {
        color: #00A651;
        font-size: 0.9rem;
    }
    
    .notification-content {
        flex: 1;
    }
    
    .notification-title {
        font-weight: 600;
        color: #1e293b;
        margin-bottom: 0.2rem;
        font-size: 0.8rem;
    }
    
    .notification-message {
        color: #64748b;
        font-size: 0.7rem;
        margin-bottom: 0.2rem;
        line-height: 1.3;
    }
    
    .notification-time {
        color: #94a3b8;
        font-size: 0.6rem;
    }
    
    .notification-footer {
        padding: 0.6rem;
        text-align: center;
        border-top: 1px solid #e2e8f0;
    }
    
    .notification-footer a {
        color: #00A651;
        text-decoration: none;
        font-size: 0.75rem;
        font-weight: 500;
    }
    
    .notification-footer a:hover {
        text-decoration: underline;
    }
    
    .empty-notification {
        padding: 1.5rem;
        text-align: center;
        color: #94a3b8;
    }
    
    .empty-notification i {
        font-size: 2rem;
        opacity: 0.3;
        margin-bottom: 0.5rem;
    }

    /* User Profile - Normal */
    .user-profile {
        display: flex;
        align-items: center;
        gap: 0.6rem;
        cursor: pointer;
        padding: 0.2rem 0.8rem 0.2rem 0.4rem;
        border-radius: 40px;
        transition: all 0.3s;
        background: #f1f5f9;
    }

    .user-profile:hover {
        background: #e2e8f0;
    }

    .avatar {
        width: 38px;
        height: 38px;
        background: #00A651;
        border-radius: 50%;
        overflow: hidden;
        display: flex;
        align-items: center;
        justify-content: center;
        color: white;
        font-weight: bold;
        font-size: 0.95rem;
        border: 2px solid #e5e7eb;
        flex-shrink: 0;
    }

    .avatar img {
        width: 100%;
        height: 100%;
        object-fit: cover;
        display: block;
    }

    .user-info {
        display: none;
    }

    .user-info h4 {
        font-size: 0.95rem;
        color: #1e293b;
        font-weight: 600;
        margin: 0;
    }

    .user-info p {
        font-size: 0.8rem;
        color: #64748b;
        text-transform: uppercase;
        margin: 0;
    }

    .user-profile i {
        color: #64748b;
        font-size: 0.65rem;
    }

    /* Dropdown Menu */
    .dropdown-menu {
        position: absolute;
        top: 55px;
        right: 1rem;
        background: white;
        border-radius: 16px;
        box-shadow: 0 10px 40px rgba(0,0,0,0.15);
        width: 220px;
        display: none;
        z-index: 1000;
        overflow: hidden;
        animation: slideDown 0.3s ease;
    }

    .dropdown-menu.show {
        display: block;
    }

    .dropdown-header {
        background: #00A651;
        color: white;
        padding: 0.8rem;
        text-align: center;
    }

    .dropdown-header h4 {
        color: white;
        font-size: 0.95rem;
        margin-bottom: 2px;
    }

    .dropdown-header p {
        color: rgba(255,255,255,0.9);
        font-size: 0.85rem;
    }

    .dropdown-item {
        padding: 0.6rem 1rem;
        display: flex;
        align-items: center;
        gap: 10px;
        color: #1e293b;
        text-decoration: none;
        transition: all 0.3s;
        border-bottom: 1px solid #e2e8f0;
        font-size: 0.9rem;
    }

    .dropdown-item:last-child {
        border-bottom: none;
    }

    .dropdown-item:hover {
        background: #f1f5f9;
        padding-left: 1.2rem;
    }

    .dropdown-item i {
        width: 18px;
        color: #00A651;
        font-size: 0.85rem;
    }

    .dropdown-item.logout {
        color: #ef4444;
        border-top: 1px solid #e2e8f0;
        font-weight: 600;
        cursor: pointer;
    }

    .dropdown-item.logout i {
        color: #ef4444;
    }

    .dropdown-item.logout:hover {
        background: #fef2f2;
    }

    /* Main Content */
    .main-content {
        flex: 1;
        padding: 1.5rem;
        max-width: 1400px;
        width: 100%;
        margin: 0 auto;
    }

    /* ============================================ */
    /* RESPONSIVE BREAKPOINTS */
    /* ============================================ */

    /* Desktop */
    @media (min-width: 992px) {
        .user-info {
            display: block;
        }
        .dashboard-header {
            padding: 0.5rem 2rem;
        }
        .main-content {
            padding: 2rem;
        }
        .notification-dropdown {
            right: 0;
        }
    }

    /* Tablet */
    @media (max-width: 991px) {
        .header-menu {
            display: none;
        }
        .mobile-menu-btn {
            display: flex;
        }
        .user-info {
            display: none !important;
        }
        .user-profile {
            padding: 0.2rem 0.6rem 0.2rem 0.3rem;
        }
        .avatar {
            width: 34px;
            height: 34px;
            font-size: 0.85rem;
        }
        .header-logo {
            padding: 0.3rem 0.7rem;
        }
        .header-logo i {
            font-size: 1.2rem;
        }
        .header-logo h2 {
            font-size: 0.9rem;
        }
        .notification-dropdown {
            width: 320px;
            right: -90px;
        }
    }

    /* Mobile */
    @media (max-width: 768px) {
        .dashboard-header {
            padding: 0.4rem 1rem;
        }
        .main-content {
            padding: 1rem;
        }
        .header-logo {
            padding: 0.25rem 0.6rem;
        }
        .header-logo i {
            font-size: 1.1rem;
        }
        .header-logo h2 {
            font-size: 0.85rem;
        }
        .header-logo span {
            font-size: 0.5rem;
        }
        .notification-badge {
            width: 36px;
            height: 36px;
        }
        .avatar {
            width: 30px;
            height: 30px;
            font-size: 0.8rem;
        }
        .mobile-menu-btn {
            width: 36px;
            height: 36px;
        }
        .notification-dropdown {
            width: 300px;
            right: -100px;
            top: 45px;
        }
        .dropdown-menu {
            right: 0.5rem;
            top: 55px;
        }
    }

    /* Small Mobile */
    @media (max-width: 480px) {
        .header-logo span {
            display: none;
        }
        .header-logo {
            padding: 0.2rem 0.5rem;
        }
        .header-logo i {
            font-size: 1rem;
        }
        .header-logo h2 {
            font-size: 0.8rem;
        }
        .notification-badge {
            width: 34px;
            height: 34px;
        }
        .avatar {
            width: 28px;
            height: 28px;
            font-size: 0.7rem;
        }
        .user-profile {
            padding: 0.15rem 0.5rem 0.15rem 0.25rem;
        }
        .mobile-menu-btn {
            width: 34px;
            height: 34px;
        }
        .notification-dropdown {
            width: 280px;
            right: -110px;
        }
    }

    /* Leaflet Map Customization */
    .leaflet-container {
        border-radius: 15px;
        z-index: 1;
    }
    
    .leaflet-control-attribution {
        font-size: 8px;
        background: rgba(255,255,255,0.7);
        border-radius: 5px;
        padding: 2px 5px;
    }
    
    .custom-truck-icon {
        background: #00A651;
        border-radius: 50%;
        text-align: center;
        color: white;
        width: 40px !important;
        height: 40px !important;
        line-height: 40px !important;
        font-size: 20px;
        border: 3px solid white;
        box-shadow: 0 0 15px rgba(0,166,81,0.5);
    }
    
    .custom-home-icon {
        background: #ff4444;
        border-radius: 50%;
        text-align: center;
        color: white;
        width: 40px !important;
        height: 40px !important;
        line-height: 40px !important;
        font-size: 20px;
        border: 3px solid white;
        box-shadow: 0 0 15px rgba(255,68,68,0.5);
    }
</style>
</head>
<body>
    <header class="dashboard-header">
        <div class="header-left">
            <!-- Mobile Menu Button -->
            <button class="mobile-menu-btn" onclick="toggleMobileMenu()">
                <i class="fas fa-bars"></i>
            </button>
            
            <div class="header-logo">
                <i class="fas fa-trash-alt"></i>
                <div>
                    <h2>CleanTrack</h2>
                    <span>by Alam Flora</span>
                </div>
            </div>
            
            <!-- Desktop Navigation -->
            <nav class="header-menu">
                <a href="/cleantrack/<?php echo $user_type; ?>/dashboard.php" class="<?php echo $current_page == 'dashboard.php' ? 'active' : ''; ?>">
                    <i class="fas fa-home"></i> Dashboard
                </a>
                
                <?php if ($user_type == 'resident'): ?>
                    <a href="/cleantrack/resident/report.php" class="<?php echo $current_page == 'report.php' ? 'active' : ''; ?>">
                        <i class="fas fa-exclamation-triangle"></i> Report
                    </a>
                    <a href="/cleantrack/resident/my-complaints.php" class="<?php echo $current_page == 'my-complaints.php' ? 'active' : ''; ?>">
                        <i class="fas fa-list"></i> My Complaints
                    </a>
                    <a href="/cleantrack/resident/schedule.php" class="<?php echo $current_page == 'schedule.php' ? 'active' : ''; ?>">
                        <i class="fas fa-calendar"></i> Schedule
                    </a>
                
                <?php elseif ($user_type == 'contractor'): ?>
                    <a href="/cleantrack/contractor/my-jobs.php" class="<?php echo $current_page == 'my-jobs.php' ? 'active' : ''; ?>">
                        <i class="fas fa-tasks"></i> Assigned Jobs
                    </a>
                    <a href="/cleantrack/contractor/job-history.php" class="<?php echo $current_page == 'job-history.php' ? 'active' : ''; ?>">
                        <i class="fas fa-history"></i> Job History
                    </a>
                    <a href="/cleantrack/contractor/tracking.php" class="<?php echo $current_page == 'tracking.php' ? 'active' : ''; ?>">
                        <i class="fas fa-map-marker-alt"></i> Live Tracking
                    </a>
                
                <?php elseif ($user_type == 'admin'): ?>
                    <a href="/cleantrack/admin/manage-users.php" class="<?php echo $current_page == 'manage-users.php' ? 'active' : ''; ?>">
                        <i class="fas fa-users"></i> Users
                    </a>
                    <a href="/cleantrack/admin/manage-complaints.php" class="<?php echo $current_page == 'manage-complaints.php' ? 'active' : ''; ?>">
                        <i class="fas fa-exclamation-circle"></i> Complaints
                    </a>
                    <a href="/cleantrack/admin/reports.php" class="<?php echo $current_page == 'reports.php' ? 'active' : ''; ?>">
                        <i class="fas fa-chart-bar"></i> Reports
                    </a>
                    <a href="/cleantrack/admin/manage-areas.php" class="<?php echo $current_page == 'manage-areas.php' ? 'active' : ''; ?>">
                        <i class="fas fa-map"></i> Areas
                    </a>
                <?php endif; ?>
				
            </nav>
        </div>
        
        <div class="header-right">
            <!-- Notifications -->
            <div class="notification-container">
                <div class="notification-badge" onclick="toggleNotifications()">
                    <i class="fas fa-bell"></i>
                    <?php if ($notif_count > 0): ?>
                        <span class="badge"><?php echo $notif_count; ?></span>
                    <?php endif; ?>
                </div>
                
                <div class="notification-dropdown" id="notificationDropdown">
                    <div class="notification-header">
                        <h4><i class="fas fa-bell"></i> Notifications</h4>
                        <?php if ($notif_count > 0): ?>
                            <a href="#" onclick="markAllAsRead(); return false;">Mark all as read</a>
                        <?php endif; ?>
                    </div>
                    
                    <div class="notification-list">
                        <?php if (!empty($notifications_list)): ?>
                            <?php foreach($notifications_list as $notif): ?>
                                <div class="notification-item <?php echo $notif['is_read'] ? '' : 'unread'; ?>" 
                                     onclick="viewNotification(<?php echo $notif['id']; ?>, '<?php echo $notif['type']; ?>', <?php echo $notif['reference_id'] ?? 0; ?>)">
                                    <div class="notification-icon">
                                        <?php 
                                        $icon = 'bell';
                                        if ($notif['type'] == 'complaint') $icon = 'exclamation-circle';
                                        if ($notif['type'] == 'job') $icon = 'truck';
                                        if ($notif['type'] == 'rating') $icon = 'star';
                                        if ($notif['type'] == 'whatsapp') $icon = 'whatsapp';
                                        if ($notif['type'] == 'system') $icon = 'cog';
                                        ?>
                                        <i class="fas fa-<?php echo $icon; ?>"></i>
                                    </div>
                                    <div class="notification-content">
                                        <div class="notification-title"><?php echo htmlspecialchars($notif['title']); ?></div>
                                        <div class="notification-message"><?php echo htmlspecialchars(substr($notif['message'], 0, 60)); ?></div>
                                        <div class="notification-time">
                                            <?php 
                                            $time = strtotime($notif['created_at']);
                                            $now = time();
                                            $diff = $now - $time;
                                            
                                            if ($diff < 60) echo 'Just now';
                                            elseif ($diff < 3600) echo floor($diff / 60) . ' min ago';
                                            elseif ($diff < 86400) echo floor($diff / 3600) . ' hours ago';
                                            else echo date('d M', $time);
                                            ?>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <div class="empty-notification">
                                <i class="fas fa-bell-slash"></i>
                                <p>No notifications</p>
                            </div>
                        <?php endif; ?>
                    </div>
                    
                    <?php if (!empty($notifications_list)): ?>
                    <div class="notification-footer">
                        <a href="/cleantrack/<?php echo $user_type; ?>/notifications.php">View all notifications</a>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
            
            <!-- User Profile -->
            <div class="user-profile" onclick="toggleDropdown()">
                <div class="avatar">
                    <?php if (!empty($profile_image) && file_exists("../" . $profile_image)): ?>
                        <img src="../<?php echo htmlspecialchars($profile_image); ?>" alt="Profile Picture">
                    <?php else: ?>
                        <?php echo strtoupper(substr($user_name, 0, 1)); ?>
                    <?php endif; ?>
                </div>
                <div class="user-info">
                    <h4><?php echo htmlspecialchars($user_name); ?></h4>
                    <p><?php echo ucfirst($user_type); ?></p>
                </div>
                <i class="fas fa-chevron-down"></i>
            </div>
        </div>
        
        <!-- Dropdown Menu -->
        <div class="dropdown-menu" id="dropdownMenu">
            <div class="dropdown-header">
                <h4><?php echo htmlspecialchars($user_name); ?></h4>
                <p><?php echo ucfirst($user_type); ?></p>
            </div>
            <a href="/cleantrack/<?php echo $user_type; ?>/profile.php" class="dropdown-item">
                <i class="fas fa-user-circle"></i> My Profile
            </a>
            <a href="/cleantrack/<?php echo $user_type; ?>/settings.php" class="dropdown-item">
                <i class="fas fa-cog"></i> Account Settings
            </a>
            <?php if ($user_type == 'resident'): ?>
                <a href="/cleantrack/resident/my-complaints.php" class="dropdown-item">
                    <i class="fas fa-list"></i> My Complaints
                </a>
            <?php elseif ($user_type == 'contractor'): ?>
                <a href="/cleantrack/contractor/performance.php" class="dropdown-item">
                    <i class="fas fa-chart-line"></i> My Performance
                </a>
            <?php elseif ($user_type == 'admin'): ?>
                <a href="/cleantrack/admin/system-settings.php" class="dropdown-item">
                    <i class="fas fa-wrench"></i> System Settings
                </a>
            <?php endif; ?>
            <div onclick="confirmLogout()" class="dropdown-item logout">
                <i class="fas fa-sign-out-alt"></i> Logout
            </div>
        </div>
    </header>

    <!-- Mobile Navigation Overlay & Sidebar -->
    <div class="mobile-nav-overlay" id="mobileNavOverlay" onclick="closeMobileMenu()"></div>
    <div class="mobile-nav" id="mobileNav">
        <div class="mobile-nav-header">
            <button class="mobile-nav-close" onclick="closeMobileMenu()">
                <i class="fas fa-times"></i>
            </button>
            <h3><i class="fas fa-trash-alt"></i> CleanTrack</h3>
            <p>by Alam Flora</p>
        </div>
        <div class="mobile-nav-items">
            <a href="/cleantrack/<?php echo $user_type; ?>/dashboard.php" class="<?php echo $current_page == 'dashboard.php' ? 'active' : ''; ?>">
                <i class="fas fa-home"></i> Dashboard
            </a>
            
            <?php if ($user_type == 'resident'): ?>
                <a href="/cleantrack/resident/report.php" class="<?php echo $current_page == 'report.php' ? 'active' : ''; ?>">
                    <i class="fas fa-exclamation-triangle"></i> Report
                </a>
                <a href="/cleantrack/resident/my-complaints.php" class="<?php echo $current_page == 'my-complaints.php' ? 'active' : ''; ?>">
                    <i class="fas fa-list"></i> My Complaints
                </a>
                <a href="/cleantrack/resident/schedule.php" class="<?php echo $current_page == 'schedule.php' ? 'active' : ''; ?>">
                    <i class="fas fa-calendar"></i> Schedule
                </a>
            
            <?php elseif ($user_type == 'contractor'): ?>
                <a href="/cleantrack/contractor/assigned-jobs.php" class="<?php echo $current_page == 'assigned-jobs.php' ? 'active' : ''; ?>">
                    <i class="fas fa-tasks"></i> Assigned Jobs
                </a>
                <a href="/cleantrack/contractor/job-history.php" class="<?php echo $current_page == 'job-history.php' ? 'active' : ''; ?>">
                    <i class="fas fa-history"></i> Job History
                </a>
                <a href="/cleantrack/contractor/tracking.php" class="<?php echo $current_page == 'tracking.php' ? 'active' : ''; ?>">
                    <i class="fas fa-map-marker-alt"></i> Live Tracking
                </a>
            
            <?php elseif ($user_type == 'admin'): ?>
                <a href="/cleantrack/admin/manage-users.php" class="<?php echo $current_page == 'manage-users.php' ? 'active' : ''; ?>">
                    <i class="fas fa-users"></i> Users
                </a>
                <a href="/cleantrack/admin/manage-complaints.php" class="<?php echo $current_page == 'manage-complaints.php' ? 'active' : ''; ?>">
                    <i class="fas fa-exclamation-circle"></i> Complaints
                </a>
                <a href="/cleantrack/admin/reports.php" class="<?php echo $current_page == 'reports.php' ? 'active' : ''; ?>">
                    <i class="fas fa-chart-bar"></i> Reports
                </a>
                <a href="/cleantrack/admin/manage-areas.php" class="<?php echo $current_page == 'manage-areas.php' ? 'active' : ''; ?>">
                    <i class="fas fa-map"></i> Areas
                </a>
            <?php endif; ?>
            
            <hr style="margin: 0.5rem 0; border-color: #e2e8f0;">
            <a href="/cleantrack/<?php echo $user_type; ?>/profile.php">
                <i class="fas fa-user-circle"></i> My Profile
            </a>
            <a href="/cleantrack/<?php echo $user_type; ?>/settings.php">
                <i class="fas fa-cog"></i> Settings
            </a>
            <div onclick="confirmLogoutMobile()" style="display: flex; align-items: center; gap: 12px; padding: 0.8rem 1.2rem; color: #ef4444; cursor: pointer;">
                <i class="fas fa-sign-out-alt" style="width: 24px;"></i> Logout
            </div>
        </div>
    </div>

    <main class="main-content">

<script>
// Mobile Menu Functions
function toggleMobileMenu() {
    const mobileNav = document.getElementById('mobileNav');
    const overlay = document.getElementById('mobileNavOverlay');
    mobileNav.classList.toggle('show');
    overlay.classList.toggle('show');
}

function closeMobileMenu() {
    const mobileNav = document.getElementById('mobileNav');
    const overlay = document.getElementById('mobileNavOverlay');
    mobileNav.classList.remove('show');
    overlay.classList.remove('show');
}

function confirmLogoutMobile() {
    if (confirm('Are you sure you want to logout?')) {
        window.location.href = '../logout.php';
    }
}

function toggleNotifications() {
    const dropdown = document.getElementById('notificationDropdown');
    if (dropdown) {
        dropdown.classList.toggle('show');
    }
    const userDropdown = document.getElementById('dropdownMenu');
    if (userDropdown && userDropdown.classList.contains('show')) {
        userDropdown.classList.remove('show');
    }
}

function toggleDropdown() {
    const dropdown = document.getElementById('dropdownMenu');
    if (dropdown) {
        dropdown.classList.toggle('show');
    }
    const notifDropdown = document.getElementById('notificationDropdown');
    if (notifDropdown && notifDropdown.classList.contains('show')) {
        notifDropdown.classList.remove('show');
    }
}

function viewNotification(id, type, refId) {
    fetch('/cleantrack/mark-notification-read.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({id: id})
    }).then(() => {
        <?php if ($user_type == 'resident'): ?>
            if (type == 'complaint' && refId) window.location.href = '/cleantrack/resident/view-complaint.php?id=' + refId;
            else if (type == 'job' && refId) window.location.href = '/cleantrack/resident/track-job.php?job=' + refId;
            else window.location.href = '/cleantrack/resident/notifications.php';
        <?php elseif ($user_type == 'contractor'): ?>
            if (type == 'job' && refId) window.location.href = '/cleantrack/contractor/job-details.php?id=' + refId;
            else window.location.href = '/cleantrack/contractor/notifications.php';
        <?php elseif ($user_type == 'admin'): ?>
            if (type == 'complaint' && refId) window.location.href = '/cleantrack/admin/view-complaint.php?id=' + refId;
            else window.location.href = '/cleantrack/admin/notifications.php';
        <?php endif; ?>
    });
}

function markAllAsRead() {
    fetch('/cleantrack/mark-all-read.php', { method: 'POST', headers: { 'Content-Type': 'application/json' } })
        .then(() => {
            document.querySelectorAll('.notification-item').forEach(item => item.classList.remove('unread'));
            const badge = document.querySelector('.badge');
            if (badge) badge.style.display = 'none';
        });
}

function confirmLogout() {
    if (confirm('Are you sure you want to logout?')) {
        window.location.href = '../logout.php';
    }
}

// Close dropdowns when clicking outside
document.addEventListener('click', function(event) {
    const notifDropdown = document.getElementById('notificationDropdown');
    const notifBell = document.querySelector('.notification-badge');
    const userDropdown = document.getElementById('dropdownMenu');
    const userProfile = document.querySelector('.user-profile');
    
    if (notifDropdown && notifBell && !notifBell.contains(event.target) && !notifDropdown.contains(event.target)) {
        notifDropdown.classList.remove('show');
    }
    if (userDropdown && userProfile && !userProfile.contains(event.target) && !userDropdown.contains(event.target)) {
        userDropdown.classList.remove('show');
    }
});

// Auto-refresh notification count every 30 seconds
setInterval(function() {
    fetch('/cleantrack/get-notifications.php')
        .then(response => response.json())
        .then(data => {
            const badge = document.querySelector('.badge');
            if (data.count > 0) {
                if (badge) {
                    badge.textContent = data.count;
                    badge.style.display = 'block';
                } else {
                    const bell = document.querySelector('.notification-badge');
                    if (bell) {
                        const newBadge = document.createElement('span');
                        newBadge.className = 'badge';
                        newBadge.textContent = data.count;
                        bell.appendChild(newBadge);
                    }
                }
            } else {
                if (badge) badge.style.display = 'none';
            }
        });
}, 30000);
</script>