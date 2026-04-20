<?php
require_once '../config/database.php';
$title = "Resident Dashboard";
include '../includes/header.php';

// Get resident's complaints
$complaints_query = "SELECT c.*, a.area_name, a.collection_day, a.collection_time,
                     DATEDIFF(NOW(), c.created_at) as days_ago,
                     CASE 
                        WHEN c.status = 'pending' THEN 'Pending'
                        WHEN c.status = 'assigned' THEN 'Assigned'
                        WHEN c.status = 'in_progress' THEN 'In Progress'
                        WHEN c.status = 'completed' THEN 'Completed'
                        ELSE c.status
                     END as status_text,
                     j.id as job_id,
                     j.status as job_status
                     FROM complaints c 
                     LEFT JOIN areas a ON c.area_id = a.id 
                     LEFT JOIN jobs j ON c.id = j.complaint_id
                     WHERE c.resident_id = $user_id 
                     ORDER BY c.created_at DESC 
                     LIMIT 5";
$complaints_result = $conn->query($complaints_query);

// Get upcoming schedule for resident's area
$schedule_query = "SELECT a.* FROM areas a
                   INNER JOIN users u ON FIND_IN_SET(a.area_name, u.area)
                   WHERE u.id = $user_id
                   ORDER BY FIELD(a.collection_day, 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday')
                   LIMIT 1";
$schedule_result = $conn->query($schedule_query);

$next_schedule = null;
if ($schedule_result && $schedule_result->num_rows > 0) {
    $next_schedule = $schedule_result->fetch_assoc();
}

// Get statistics
$stats_query = "SELECT 
                COUNT(*) as total,
                SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending,
                SUM(CASE WHEN status = 'assigned' THEN 1 ELSE 0 END) as assigned,
                SUM(CASE WHEN status = 'in_progress' THEN 1 ELSE 0 END) as in_progress,
                SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) as completed
                FROM complaints WHERE resident_id = $user_id";
$stats_result = $conn->query($stats_query);

$stats = [
    'total' => 0,
    'pending' => 0,
    'assigned' => 0,
    'in_progress' => 0,
    'completed' => 0
];

if ($stats_result && $stats_result->num_rows > 0) {
    $stats = $stats_result->fetch_assoc();
}

// Get resident's area info
$area_query = "SELECT area FROM users WHERE id = $user_id";
$area_result = $conn->query($area_query);
$user_area = '';
if ($area_result && $area_result->num_rows > 0) {
    $user_data = $area_result->fetch_assoc();
    $user_area = $user_data['area'];
}

// Check for unrated completed jobs
$unrated_query = "SELECT j.id, c.complaint_no 
                  FROM jobs j
                  JOIN complaints c ON j.complaint_id = c.id
                  LEFT JOIN feedback f ON j.id = f.job_id
                  WHERE c.resident_id = $user_id 
                  AND j.status = 'completed'
                  AND f.id IS NULL
                  LIMIT 1";
$unrated_result = $conn->query($unrated_query);
$has_unrated = ($unrated_result && $unrated_result->num_rows > 0);
$unrated_job = $has_unrated ? $unrated_result->fetch_assoc() : null;

// LIVE TRACKING - Check if resident has any active job (lori sedang bergerak)
$active_job_query = "SELECT j.*, c.description, c.location_address, c.latitude, c.longitude,
                     u.full_name as contractor_name, u.phone as contractor_phone,
                     a.area_name
                     FROM jobs j
                     JOIN complaints c ON j.complaint_id = c.id
                     JOIN users u ON j.contractor_id = u.id
                     LEFT JOIN areas a ON c.area_id = a.id
                     WHERE c.resident_id = $user_id 
                     AND j.status = 'started'
                     ORDER BY j.started_at DESC
                     LIMIT 1";
$active_job_result = $conn->query($active_job_query);
$has_active_job = ($active_job_result && $active_job_result->num_rows > 0);
$active_job = $has_active_job ? $active_job_result->fetch_assoc() : null;

// Get tracking data if active job
$tracking_data = null;
if ($has_active_job) {
    $tracking_query = "SELECT * FROM tracking 
                       WHERE job_id = " . $active_job['id'] . " 
                       ORDER BY created_at DESC LIMIT 1";
    $tracking_result = $conn->query($tracking_query);
    $tracking_data = ($tracking_result && $tracking_result->num_rows > 0) ? $tracking_result->fetch_assoc() : null;
    
    // Calculate progress percentage
    $start_time = strtotime($active_job['started_at']);
    $elapsed = time() - $start_time;
    $estimated_duration = 3600;
    $progress = min(95, round(($elapsed / $estimated_duration) * 100));
}

// Completion rate
$completion_rate = $stats['total'] > 0 
    ? round(($stats['completed'] / $stats['total']) * 100) 
    : 0;
?>

<style>
    /* ============================================ */
    /* RESIDENT DASHBOARD - CONSISTENT WITH ADMIN */
    /* ============================================ */
    
    :root {
        --alam-green: #00A651;
        --alam-green-dark: #008c44;
        --alam-green-light: #4CAF50;
        --alam-green-soft: #E8F5E9;
        --alam-text: #1e293b;
        --alam-text-light: #64748b;
        --alam-border: #eef2f6;
        --alam-shadow: 0 1px 3px rgba(0,0,0,0.05);
        --alam-shadow-hover: 0 8px 20px -6px rgba(0,0,0,0.1);
    }

    /* Welcome Banner */
    .welcome-banner {
        background: linear-gradient(135deg, #1e293b 0%, #0f172a 50%, #1e293b 100%);
        border-radius: 20px;
        padding: 1.5rem;
        margin-bottom: 1.5rem;
        position: relative;
        overflow: hidden;
        box-shadow: 0 10px 25px -5px rgba(0,0,0,0.1), 0 0 0 1px rgba(0,166,81,0.15);
        transition: all 0.3s ease;
        text-align: center;
    }

    .welcome-banner:hover {
        box-shadow: 0 15px 30px -8px rgba(0,166,81,0.2);
        transform: translateY(-2px);
    }

    .welcome-banner::after {
        content: '';
        position: absolute;
        bottom: 0;
        left: 0;
        right: 0;
        height: 2px;
        background: linear-gradient(90deg, #00A651, #4CAF50, #00A651);
        border-radius: 0 0 20px 20px;
    }

    .welcome-glow {
        position: absolute;
        top: -50%;
        left: -20%;
        width: 140%;
        height: 200%;
        background: radial-gradient(circle, rgba(0,166,81,0.1) 0%, transparent 70%);
        border-radius: 50%;
        pointer-events: none;
        animation: glowPulse 4s ease-in-out infinite;
    }

    @keyframes glowPulse {
        0%, 100% { opacity: 0.3; transform: scale(1); }
        50% { opacity: 0.6; transform: scale(1.05); }
    }

    .welcome-inner {
        position: relative;
        z-index: 2;
    }

    .welcome-text h1 {
        font-size: 1.6rem;
        font-weight: 600;
        color: white;
        margin-bottom: 0.3rem;
        letter-spacing: -0.3px;
    }

    .welcome-text h1 .resident-name {
        background: linear-gradient(135deg, #4CAF50, #00A651);
        -webkit-background-clip: text;
        -webkit-text-fill-color: transparent;
        background-clip: text;
        font-weight: 700;
    }

    .welcome-text p {
        font-size: 0.9rem;
        color: rgba(255,255,255,0.6);
        margin: 0;
    }

    .date-badge {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
        background: rgba(255,255,255,0.08);
        padding: 0.35rem 1.2rem;
        border-radius: 30px;
        font-size: 0.85rem;
        color: rgba(255,255,255,0.8);
        font-weight: 500;
        backdrop-filter: blur(5px);
        border: 1px solid rgba(255,255,255,0.1);
        margin-top: 0.8rem;
    }

    .date-badge i {
        font-size: 0.85rem;
        color: #4CAF50;
    }

    .area-badge {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        background: rgba(0,166,81,0.15);
        padding: 0.35rem 1rem;
        border-radius: 30px;
        font-size: 0.8rem;
        color: #4CAF50;
        margin-left: 0.8rem;
    }

    /* Stats Grid */
    .stats-grid {
        display: grid;
        grid-template-columns: repeat(4, 1fr);
        gap: 1rem;
        margin-bottom: 1.5rem;
    }
    
    .stat-card {
        background: white;
        border-radius: 16px;
        padding: 1.2rem;
        display: flex;
        justify-content: space-between;
        align-items: center;
        transition: all 0.3s ease;
        border: 1px solid #eef2f6;
    }
    
    .stat-card:nth-child(1) { border-left: 4px solid #3B82F6; background: linear-gradient(135deg, #ffffff 0%, #EFF6FF 100%); }
    .stat-card:nth-child(2) { border-left: 4px solid #F59E0B; background: linear-gradient(135deg, #ffffff 0%, #FFFBEB 100%); }
    .stat-card:nth-child(3) { border-left: 4px solid #8B5CF6; background: linear-gradient(135deg, #ffffff 0%, #F5F3FF 100%); }
    .stat-card:nth-child(4) { border-left: 4px solid #10B981; background: linear-gradient(135deg, #ffffff 0%, #ECFDF5 100%); }
    
    .stat-card:hover {
        transform: translateY(-3px);
        box-shadow: 0 8px 20px -6px rgba(0,0,0,0.1);
    }
    
    .stat-info h3 {
        font-size: 2rem;
        font-weight: 700;
        margin-bottom: 0.2rem;
    }
    
    .stat-card:nth-child(1) .stat-info h3 { color: #3B82F6; }
    .stat-card:nth-child(2) .stat-info h3 { color: #F59E0B; }
    .stat-card:nth-child(3) .stat-info h3 { color: #8B5CF6; }
    .stat-card:nth-child(4) .stat-info h3 { color: #10B981; }
    
    .stat-info p {
        color: #1e293b;
        font-size: 0.9rem;
        font-weight: 600;
        margin-bottom: 0.2rem;
    }
    
    .stat-info small {
        color: #64748b;
        font-size: 0.75rem;
    }
    
    .stat-icon {
        width: 50px;
        height: 50px;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
    }
    
    .stat-card:nth-child(1) .stat-icon { background: #DBEAFE; }
    .stat-card:nth-child(2) .stat-icon { background: #FEF3C7; }
    .stat-card:nth-child(3) .stat-icon { background: #EDE9FE; }
    .stat-card:nth-child(4) .stat-icon { background: #D1FAE5; }
    
    .stat-icon i {
        font-size: 1.5rem;
    }
    
    .stat-card:nth-child(1) .stat-icon i { color: #3B82F6; }
    .stat-card:nth-child(2) .stat-icon i { color: #F59E0B; }
    .stat-card:nth-child(3) .stat-icon i { color: #8B5CF6; }
    .stat-card:nth-child(4) .stat-icon i { color: #10B981; }

    /* Rating Reminder */
    .rating-reminder {
        background: #FFFBEB;
        border-left: 4px solid #F59E0B;
        padding: 0.8rem 1.2rem;
        border-radius: 12px;
        margin-bottom: 1.5rem;
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 1rem;
    }
    
    .rating-reminder i {
        color: #F59E0B;
        font-size: 1.2rem;
        margin-right: 0.5rem;
    }
    
    .rating-reminder .btn-rating {
        background: #F59E0B;
        color: #1e293b;
        padding: 0.5rem 1.5rem;
        border-radius: 30px;
        text-decoration: none;
        font-weight: 600;
        font-size: 0.85rem;
        transition: all 0.3s;
    }
    
    .rating-reminder .btn-rating:hover {
        background: #D97706;
        color: white;
        transform: scale(1.02);
    }

    /* Live Tracking Card */
    .live-tracking-card {
        background: white;
        border-radius: 16px;
        padding: 1.2rem;
        margin-bottom: 1.5rem;
        border: 2px solid #00A651;
        box-shadow: 0 4px 12px rgba(0,166,81,0.15);
        position: relative;
        overflow: hidden;
    }

    .live-badge {
        background: #EF4444;
        color: white;
        font-size: 0.7rem;
        padding: 0.2rem 0.8rem;
        border-radius: 30px;
        display: inline-flex;
        align-items: center;
        gap: 5px;
        animation: blink 1.5s infinite;
    }

    @keyframes blink {
        0%, 100% { opacity: 1; }
        50% { opacity: 0.6; }
    }

    .live-badge i {
        font-size: 0.5rem;
    }

    .map-container {
        height: 200px;
        border-radius: 12px;
        overflow: hidden;
        background: #f1f5f9;
        margin-bottom: 1rem;
    }

    .progress-container {
        margin-top: 1rem;
    }

    .progress-header {
        display: flex;
        justify-content: space-between;
        margin-bottom: 0.5rem;
        font-size: 0.8rem;
    }

    .progress-bar {
        width: 100%;
        height: 6px;
        background: #e2e8f0;
        border-radius: 10px;
        overflow: hidden;
    }

    .progress-fill {
        height: 100%;
        background: linear-gradient(90deg, #00A651, #4CAF50);
        border-radius: 10px;
        transition: width 0.5s ease;
    }

    /* Dashboard Grid */
    .dashboard-grid {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 1rem;
        margin-bottom: 1rem;
    }
    
    /* Cards */
    .card {
        background: white;
        border-radius: 16px;
        padding: 1.2rem;
        box-shadow: 0 1px 3px rgba(0,0,0,0.05);
        border: 1px solid #eef2f6;
    }
    
    .card-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 1rem;
        padding-bottom: 0.8rem;
        border-bottom: 2px solid #eef2f6;
    }
    
    .card-header h3 {
        font-size: 1.2rem;
        font-weight: 600;
        color: #1e293b;
        display: flex;
        align-items: center;
        gap: 8px;
    }
    
    .card-header h3 i {
        color: #00A651;
        font-size: 1.2rem;
    }
    
    .card-header a {
        color: #00A651;
        text-decoration: none;
        font-size: 0.85rem;
        font-weight: 500;
    }
    
    .card-header a:hover {
        text-decoration: underline;
    }

    /* Complaint List */
    .complaint-list {
        list-style: none;
    }

    .complaint-item {
        padding: 0.8rem 0;
        border-bottom: 1px solid #eef2f6;
        display: flex;
        justify-content: space-between;
        align-items: center;
        transition: all 0.2s;
    }

    .complaint-item:hover {
        background: #F8FAFC;
        padding-left: 0.5rem;
        padding-right: 0.5rem;
        border-radius: 8px;
    }

    .complaint-item:last-child {
        border-bottom: none;
    }

    .complaint-info h4 {
        font-size: 0.9rem;
        font-weight: 600;
        color: #1e293b;
        margin-bottom: 0.2rem;
    }

    .complaint-info p {
        font-size: 0.75rem;
        color: #64748b;
        display: flex;
        align-items: center;
        gap: 8px;
        flex-wrap: wrap;
    }

    .complaint-info p i {
        color: #00A651;
        font-size: 0.7rem;
    }

    .live-indicator {
        color: #EF4444;
        font-size: 0.65rem;
        display: inline-flex;
        align-items: center;
        gap: 3px;
        animation: blink 1.5s infinite;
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

    /* Schedule Card */
    .schedule-card {
        background: linear-gradient(135deg, #F8FAFC, #E8F5E9);
        border-radius: 12px;
        padding: 1.2rem;
        text-align: center;
        border: 1px solid rgba(0,166,81,0.2);
        position: relative;
        overflow: hidden;
    }

    .schedule-card:before {
        content: '\f133';
        font-family: 'Font Awesome 6 Free';
        font-weight: 900;
        position: absolute;
        bottom: -15px;
        right: -15px;
        font-size: 5rem;
        color: #00A651;
        opacity: 0.1;
    }

    .schedule-day {
        font-size: 1.5rem;
        font-weight: 700;
        color: #00A651;
        margin-bottom: 0.3rem;
    }

    .schedule-time {
        font-size: 1.2rem;
        color: #1e293b;
        margin-bottom: 0.5rem;
        font-weight: 600;
    }

    .schedule-area {
        background: white;
        padding: 0.3rem 1rem;
        border-radius: 30px;
        display: inline-block;
        font-size: 0.8rem;
        color: #64748b;
    }

    /* Quick Stats */
    .quick-stats {
        display: grid;
        grid-template-columns: repeat(2, 1fr);
        gap: 0.8rem;
    }
    
    .quick-stat {
        border-radius: 12px;
        padding: 1rem;
        text-align: center;
        cursor: pointer;
        transition: all 0.2s;
    }
    
    .quick-stat:nth-child(1) { background: linear-gradient(135deg, #FEF3C7, #FFFBEB); border-left: 3px solid #F59E0B; }
    .quick-stat:nth-child(2) { background: linear-gradient(135deg, #D1FAE5, #ECFDF5); border-left: 3px solid #10B981; }
    
    .quick-stat:hover {
        transform: translateY(-2px);
        box-shadow: 0 4px 10px rgba(0,0,0,0.05);
    }
    
    .quick-stat h4 {
        font-size: 1.6rem;
        font-weight: 700;
        margin-bottom: 0.2rem;
    }
    
    .quick-stat:nth-child(1) h4 { color: #F59E0B; }
    .quick-stat:nth-child(2) h4 { color: #10B981; }
    
    .quick-stat p {
        font-size: 0.75rem;
        font-weight: 500;
        color: #1e293b;
    }

    /* Quick Actions */
    .quick-actions {
        display: grid;
        grid-template-columns: repeat(4, 1fr);
        gap: 0.8rem;
        margin-top: 0.5rem;
    }
    
    .action-btn {
        background: #F8FAFC;
        border-radius: 12px;
        padding: 0.8rem 0.3rem;
        text-align: center;
        text-decoration: none;
        transition: all 0.2s;
        border: 1px solid #eef2f6;
    }
    
    .action-btn:hover {
        background: #E8F5E9;
        transform: translateY(-2px);
        border-color: #00A651;
    }
    
    .action-btn i {
        font-size: 1.3rem;
        color: #00A651;
        margin-bottom: 0.3rem;
        display: block;
    }
    
    .action-btn span {
        font-size: 0.75rem;
        color: #1e293b;
        font-weight: 500;
    }

    /* Empty State */
    .empty-state {
        text-align: center;
        padding: 2rem 1rem;
    }

    .empty-state i {
        font-size: 3rem;
        color: #cbd5e1;
        margin-bottom: 0.8rem;
    }

    .empty-state p {
        color: #64748b;
        font-size: 0.85rem;
        margin-bottom: 1rem;
    }

    .empty-state a {
        background: #00A651;
        color: white;
        padding: 0.5rem 1.5rem;
        border-radius: 30px;
        text-decoration: none;
        font-size: 0.8rem;
        display: inline-block;
    }

    /* Mobile Responsive */
    @media (max-width: 1024px) {
        .stats-grid {
            grid-template-columns: repeat(2, 1fr);
            gap: 0.8rem;
        }
    }

    @media (max-width: 768px) {
        .welcome-text h1 {
            font-size: 1.2rem;
        }
        
        .welcome-text p {
            font-size: 0.75rem;
        }
        
        .date-badge {
            font-size: 0.7rem;
            padding: 0.25rem 1rem;
            display: inline-flex;
        }
        
        .area-badge {
            display: inline-flex;
            margin-left: 0.5rem;
            margin-top: 0;
        }
        
        .stats-grid {
            grid-template-columns: repeat(2, 1fr);
            gap: 0.8rem;
        }
        
        .stat-card {
            padding: 0.8rem;
        }
        
        .stat-info h3 {
            font-size: 1.4rem;
        }
        
        .stat-info p {
            font-size: 0.75rem;
        }
        
        .stat-info small {
            font-size: 0.65rem;
        }
        
        .stat-icon {
            width: 40px;
            height: 40px;
        }
        
        .stat-icon i {
            font-size: 1.2rem;
        }
        
        .dashboard-grid {
            grid-template-columns: 1fr;
            gap: 0.8rem;
        }
        
        .card {
            padding: 1rem;
        }
        
        .card-header h3 {
            font-size: 1rem;
        }
        
        .quick-actions {
            grid-template-columns: repeat(2, 1fr);
        }
        
        .complaint-item {
            flex-direction: column;
            align-items: flex-start;
            gap: 0.5rem;
        }
        
        .map-container {
            height: 180px;
        }
        
        .live-tracking-card {
            padding: 1rem;
        }
        
        .rating-reminder {
            flex-direction: column;
            text-align: center;
        }
        
        .schedule-day {
            font-size: 1.2rem;
        }
        
        .schedule-time {
            font-size: 1rem;
        }
    }

    @media (max-width: 480px) {
        .stats-grid {
            grid-template-columns: 1fr;
        }
        
        .quick-actions {
            grid-template-columns: 1fr;
        }
        
        .quick-stats {
            grid-template-columns: 1fr;
        }
        
        .welcome-banner {
            padding: 1rem;
        }
        
        .welcome-text h1 {
            font-size: 1rem;
        }
        
        .stat-card {
            padding: 0.7rem;
        }
        
        .stat-info h3 {
            font-size: 1.2rem;
        }
        
        .area-badge {
            display: block;
            margin-left: 0;
            margin-top: 0.5rem;
        }
    }
</style>

<!-- Welcome Banner - TEXT CENTERED -->
<div class="welcome-banner">
    <div class="welcome-glow"></div>
    <div class="welcome-inner">
        <div class="welcome-text">
            <h1>Welcome back, <span class="resident-name"><?php echo htmlspecialchars(explode(' ', $user_name)[0]); ?></span></h1>
            <p>Manage your waste collection reports and track complaints</p>
        </div>
        <div class="date-badge">
            <i class="fas fa-calendar-alt"></i> <?php echo date('l, d F Y'); ?>
            <?php if (!empty($user_area)): ?>
            <span class="area-badge"><i class="fas fa-map-marker-alt"></i> <?php echo htmlspecialchars($user_area); ?></span>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Rating Reminder -->
<?php if ($has_unrated): ?>
<div class="rating-reminder">
    <div>
        <i class="fas fa-star"></i>
        <strong>Rate your experience!</strong>
        <span style="margin-left: 0.5rem;">Your waste collection has been completed.</span>
    </div>
    <a href="rate-job.php?job=<?php echo $unrated_job['id']; ?>" class="btn-rating">
        <i class="fas fa-star"></i> Rate Now
    </a>
</div>
<?php endif; ?>

<!-- Stats Grid -->
<div class="stats-grid">
    <div class="stat-card">
        <div class="stat-info">
            <h3><?php echo number_format($stats['total']); ?></h3>
            <p>Total Complaints</p>
            <small>All time</small>
        </div>
        <div class="stat-icon">
            <i class="fas fa-exclamation-circle"></i>
        </div>
    </div>
    
    <div class="stat-card">
        <div class="stat-info">
            <h3><?php echo number_format($stats['pending'] + $stats['assigned'] + $stats['in_progress']); ?></h3>
            <p>Active Issues</p>
            <small>Pending, Assigned & In Progress</small>
        </div>
        <div class="stat-icon">
            <i class="fas fa-spinner"></i>
        </div>
    </div>
    
    <div class="stat-card">
        <div class="stat-info">
            <h3><?php echo number_format($stats['completed']); ?></h3>
            <p>Resolved</p>
            <small>Completed issues</small>
        </div>
        <div class="stat-icon">
            <i class="fas fa-check-circle"></i>
        </div>
    </div>
    
    <div class="stat-card">
        <div class="stat-info">
            <h3><?php echo $completion_rate; ?>%</h3>
            <p>Resolution Rate</p>
            <small><?php echo $stats['completed']; ?> of <?php echo $stats['total']; ?> resolved</small>
        </div>
        <div class="stat-icon">
            <i class="fas fa-chart-line"></i>
        </div>
    </div>
</div>

<!-- LIVE TRACKING SECTION - Only appears when lorry is moving (job status = started) -->
<?php if ($has_active_job && $active_job): ?>
<div class="live-tracking-card">
    <div class="card-header" style="padding-bottom: 0; border-bottom: none; margin-bottom: 0.8rem;">
        <h3>
            <i class="fas fa-map-marker-alt"></i>
            Live Tracking
            <span class="live-badge"><i class="fas fa-circle"></i> LIVE</span>
        </h3>
        <a href="track-job.php?id=<?php echo $active_job['id']; ?>">Details <i class="fas fa-arrow-right"></i></a>
    </div>
    
    <div class="map-container" id="liveMapContainer">
        <div id="live-map" style="height: 100%; width: 100%;"></div>
    </div>
    
    <div style="display: flex; justify-content: space-between; flex-wrap: wrap; gap: 0.8rem; margin-top: 0.8rem;">
        <div>
            <small style="color: #64748b;">Contractor</small>
            <p style="font-weight: 600; font-size: 0.9rem;"><i class="fas fa-truck"></i> <?php echo htmlspecialchars($active_job['contractor_name']); ?></p>
        </div>
        <div>
            <small style="color: #64748b;">Phone</small>
            <p style="font-weight: 600; font-size: 0.9rem;"><i class="fas fa-phone"></i> <?php echo $active_job['contractor_phone']; ?></p>
        </div>
        <div>
            <small style="color: #64748b;">Started at</small>
            <p style="font-weight: 600; font-size: 0.9rem;"><i class="fas fa-clock"></i> <?php echo date('h:i A', strtotime($active_job['started_at'])); ?></p>
        </div>
    </div>
    
    <div class="progress-container">
        <div class="progress-header">
            <span>Job Progress</span>
            <strong><?php echo $progress ?? 45; ?>%</strong>
        </div>
        <div class="progress-bar">
            <div class="progress-fill" style="width: <?php echo $progress ?? 45; ?>%;"></div>
        </div>
    </div>
</div>

<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">

<script>
document.addEventListener('DOMContentLoaded', function() {
    const mapContainer = document.getElementById('live-map');
    if (mapContainer) {
        const defaultLat = <?php echo $tracking_data['latitude'] ?? $active_job['latitude'] ?? 3.0738; ?>;
        const defaultLng = <?php echo $tracking_data['longitude'] ?? $active_job['longitude'] ?? 101.5183; ?>;
        const destLat = <?php echo $active_job['latitude'] ?? 3.0760; ?>;
        const destLng = <?php echo $active_job['longitude'] ?? 101.5205; ?>;
        
        const map = L.map('live-map').setView([defaultLat, defaultLng], 14);
        
        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            attribution: '© OpenStreetMap contributors'
        }).addTo(map);
        
        // Custom icons
        const truckIcon = L.divIcon({
            html: '<i class="fas fa-truck" style="font-size: 24px; color: #00A651; text-shadow: 0 0 5px white;"></i>',
            iconSize: [30, 30],
            className: 'custom-truck-icon'
        });
        
        const homeIcon = L.divIcon({
            html: '<i class="fas fa-home" style="font-size: 24px; color: #3B82F6; text-shadow: 0 0 5px white;"></i>',
            iconSize: [30, 30],
            className: 'custom-home-icon'
        });
        
        L.marker([defaultLat, defaultLng], { icon: truckIcon }).addTo(map)
            .bindPopup('<?php echo addslashes($active_job['contractor_name']); ?>');
        
        L.marker([destLat, destLng], { icon: homeIcon }).addTo(map)
            .bindPopup('Your Location');
        
        const bounds = L.latLngBounds([[defaultLat, defaultLng], [destLat, destLng]]);
        map.fitBounds(bounds, { padding: [30, 30] });
    }
});
</script>
<?php endif; ?>

<!-- Dashboard Grid -->
<div class="dashboard-grid">
    <!-- Recent Complaints -->
    <div class="card">
        <div class="card-header">
            <h3><i class="fas fa-history"></i> Recent Complaints</h3>
            <a href="my-complaints.php">View All <i class="fas fa-arrow-right"></i></a>
        </div>
        
        <?php if ($complaints_result && $complaints_result->num_rows > 0): ?>
            <ul class="complaint-list">
                <?php while($complaint = $complaints_result->fetch_assoc()): ?>
                    <li class="complaint-item">
                        <div class="complaint-info">
                            <h4><?php echo htmlspecialchars(substr($complaint['description'], 0, 50)); ?><?php echo strlen($complaint['description']) > 50 ? '...' : ''; ?></h4>
                            <p>
                                <i class="fas fa-clock"></i> <?php echo $complaint['days_ago']; ?> days ago
                                <i class="fas fa-map-pin"></i> <?php echo htmlspecialchars($complaint['area_name'] ?? 'Unknown'); ?>
                                <?php if ($complaint['job_status'] == 'started'): ?>
                                <span class="live-indicator"><i class="fas fa-circle"></i> LIVE</span>
                                <?php endif; ?>
                            </p>
                        </div>
                        <span class="status-badge status-<?php echo $complaint['status']; ?>">
                            <i class="fas fa-<?php echo $complaint['status'] == 'pending' ? 'clock' : ($complaint['status'] == 'completed' ? 'check' : 'tasks'); ?>"></i>
                            <?php echo $complaint['status_text']; ?>
                        </span>
                    </li>
                <?php endwhile; ?>
            </ul>
        <?php else: ?>
            <div class="empty-state">
                <i class="fas fa-check-circle"></i>
                <p>No complaints yet. Your neighborhood is clean!</p>
                <a href="report.php"><i class="fas fa-plus"></i> Report Issue</a>
            </div>
        <?php endif; ?>
    </div>
    
    <!-- Next Collection & Quick Stats -->
    <div class="card">
        <div class="card-header">
            <h3><i class="fas fa-calendar-alt"></i> Next Collection</h3>
        </div>
        
        <?php if ($next_schedule): ?>
            <div class="schedule-card">
                <div class="schedule-day"><?php echo $next_schedule['collection_day']; ?></div>
                <div class="schedule-time"><?php echo date('h:i A', strtotime($next_schedule['collection_time'])); ?></div>
                <div class="schedule-area">
                    <i class="fas fa-map-marker-alt"></i> <?php echo htmlspecialchars($next_schedule['area_name']); ?>
                </div>
            </div>
        <?php else: ?>
            <div class="empty-state">
                <i class="fas fa-calendar-times"></i>
                <p>No schedule available for your area</p>
            </div>
        <?php endif; ?>
        
        <div class="quick-stats" style="margin-top: 1rem;">
            <div class="quick-stat" onclick="location.href='my-complaints.php?status=pending'">
                <h4><?php echo $stats['pending'] + $stats['assigned'] + $stats['in_progress']; ?></h4>
                <p>Active Issues</p>
            </div>
            <!-- FIXED: Resolved Issues now redirects to my-complaints.php?status=completed -->
            <div class="quick-stat" onclick="location.href='my-complaints.php?status=completed'">
                <h4><?php echo $stats['completed']; ?></h4>
                <p>Resolved Issues</p>
            </div>
        </div>
    </div>
</div>

<!-- Quick Actions -->
<div class="card">
    <div class="card-header">
        <h3><i class="fas fa-bolt"></i> Quick Actions</h3>
    </div>
    <div class="quick-actions">
        <a href="report.php" class="action-btn">
            <i class="fas fa-exclamation-triangle"></i>
            <span>Report Issue</span>
        </a>
        <a href="my-complaints.php" class="action-btn">
            <i class="fas fa-list"></i>
            <span>My Complaints</span>
        </a>
        <a href="schedule.php" class="action-btn">
            <i class="fas fa-calendar"></i>
            <span>Schedule</span>
        </a>
        <a href="profile.php" class="action-btn">
            <i class="fas fa-user"></i>
            <span>Profile</span>
        </a>
    </div>
</div>

<script>
// Auto-refresh for active job tracking (when lorry is moving)
<?php if ($has_active_job): ?>
setInterval(function() {
    fetch('check-job-status.php?job_id=<?php echo $active_job['id']; ?>')
        .then(response => response.json())
        .then(data => {
            if (data.completed) {
                location.reload();
            }
        })
        .catch(error => console.error('Error:', error));
}, 30000);
<?php endif; ?>
</script>

<?php include '../includes/footer.php'; ?>