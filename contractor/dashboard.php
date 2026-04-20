<?php
require_once '../config/database.php';
$title = "Contractor Dashboard";
include '../includes/header.php';

// Check if user is contractor
if ($_SESSION['user_type'] != 'contractor') {
    header("Location: ../login.php");
    exit();
}

$contractor_id = $user_id;

// Get contractor details
$contractor_query = "SELECT u.*, cd.company_name, cd.assigned_area, cd.vehicle_type, cd.vehicle_plate 
                     FROM users u
                     LEFT JOIN contractor_details cd ON u.id = cd.user_id
                     WHERE u.id = $contractor_id";
$contractor_result = $conn->query($contractor_query);
$contractor = $contractor_result->fetch_assoc();

// Get statistics
$stats_query = "SELECT 
                (SELECT COUNT(*) FROM jobs WHERE contractor_id = $contractor_id) as total_jobs,
                (SELECT COUNT(*) FROM jobs WHERE contractor_id = $contractor_id AND status = 'assigned') as assigned_jobs,
                (SELECT COUNT(*) FROM jobs WHERE contractor_id = $contractor_id AND status = 'started') as active_jobs,
                (SELECT COUNT(*) FROM jobs WHERE contractor_id = $contractor_id AND status = 'completed') as completed_jobs,
                (SELECT ROUND(AVG(f.rating), 1) FROM feedback f JOIN jobs j ON f.job_id = j.id WHERE j.contractor_id = $contractor_id) as avg_rating,
                (SELECT COUNT(*) FROM feedback f JOIN jobs j ON f.job_id = j.id WHERE j.contractor_id = $contractor_id) as total_ratings";
$stats_result = $conn->query($stats_query);
$stats = $stats_result->fetch_assoc();

// Initialize stats with defaults if null
$stats['total_jobs'] = $stats['total_jobs'] ?? 0;
$stats['assigned_jobs'] = $stats['assigned_jobs'] ?? 0;
$stats['active_jobs'] = $stats['active_jobs'] ?? 0;
$stats['completed_jobs'] = $stats['completed_jobs'] ?? 0;
$stats['avg_rating'] = $stats['avg_rating'] ?? 0;
$stats['total_ratings'] = $stats['total_ratings'] ?? 0;

// Get active jobs (assigned or started)
$active_jobs_query = "SELECT j.*, c.complaint_no, c.description, c.location_address,
                      a.area_name, u.full_name as resident_name, u.phone as resident_phone
                      FROM jobs j
                      JOIN complaints c ON j.complaint_id = c.id
                      JOIN users u ON c.resident_id = u.id
                      LEFT JOIN areas a ON c.area_id = a.id
                      WHERE j.contractor_id = $contractor_id AND j.status IN ('assigned', 'started')
                      ORDER BY 
                        CASE WHEN j.status = 'started' THEN 1 ELSE 2 END,
                        j.assigned_at ASC
                      LIMIT 10";
$active_jobs = $conn->query($active_jobs_query);

// Get recent completed jobs
$completed_jobs_query = "SELECT j.*, c.complaint_no, c.location_address, a.area_name,
                         f.rating, DATE_FORMAT(j.completed_at, '%d/%m/%Y') as completed_date
                         FROM jobs j
                         JOIN complaints c ON j.complaint_id = c.id
                         LEFT JOIN areas a ON c.area_id = a.id
                         LEFT JOIN feedback f ON j.id = f.job_id
                         WHERE j.contractor_id = $contractor_id AND j.status = 'completed'
                         ORDER BY j.completed_at DESC
                         LIMIT 5";
$completed_jobs = $conn->query($completed_jobs_query);

// Check if there's an active job for tracking
$has_active_job = false;
$active_job_id = null;
$tracking_active_query = "SELECT j.id, c.location_address
                          FROM jobs j
                          JOIN complaints c ON j.complaint_id = c.id
                          WHERE j.contractor_id = $contractor_id AND j.status = 'started'
                          LIMIT 1";
$tracking_result = $conn->query($tracking_active_query);
if ($tracking_result && $tracking_result->num_rows > 0) {
    $has_active_job = true;
    $tracking_job = $tracking_result->fetch_assoc();
    $active_job_id = $tracking_job['id'];
}

// Completion rate
$total_assigned = $stats['assigned_jobs'] + $stats['active_jobs'] + $stats['completed_jobs'];
$completion_rate = $total_assigned > 0 ? round(($stats['completed_jobs'] / $total_assigned) * 100) : 0;
?>

<style>
    /* ============================================ */
    /* CONTRACTOR DASHBOARD - CONSISTENT STYLE */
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

    /* Welcome Banner */
    .welcome-banner {
        background: linear-gradient(135deg, #1e293b 0%, #0f172a 50%, #1e293b 100%);
        border-radius: 20px;
        padding: 1rem 1.5rem;
        margin-bottom: 1.5rem;
        position: relative;
        overflow: hidden;
        box-shadow: 0 10px 25px -5px rgba(0,0,0,0.1);
        text-align: center;
    }

    .welcome-banner::after {
        content: '';
        position: absolute;
        bottom: 0;
        left: 0;
        right: 0;
        height: 2px;
        background: linear-gradient(90deg, #00A651, #4CAF50, #00A651);
    }

    .welcome-text h1 {
        font-size: 1.5rem;
        font-weight: 600;
        color: white;
        margin-bottom: 0.3rem;
    }

    .welcome-text h1 .contractor-name {
        color: #4CAF50;
    }

    .welcome-text p {
        font-size: 0.85rem;
        color: rgba(255,255,255,0.6);
        margin: 0;
    }

    .vehicle-badge {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        background: rgba(0,166,81,0.15);
        padding: 0.3rem 1rem;
        border-radius: 30px;
        font-size: 0.75rem;
        color: #4CAF50;
        margin-top: 0.5rem;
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
        padding: 1rem;
        display: flex;
        justify-content: space-between;
        align-items: center;
        transition: all 0.3s ease;
        border: 1px solid #eef2f6;
    }
    
    .stat-card:nth-child(1) { border-left: 4px solid #3B82F6; background: #EFF6FF; }
    .stat-card:nth-child(2) { border-left: 4px solid #F59E0B; background: #FFFBEB; }
    .stat-card:nth-child(3) { border-left: 4px solid #8B5CF6; background: #F5F3FF; }
    .stat-card:nth-child(4) { border-left: 4px solid #10B981; background: #ECFDF5; }
    
    .stat-card:hover {
        transform: translateY(-3px);
        box-shadow: 0 8px 20px -6px rgba(0,0,0,0.1);
    }
    
    .stat-info h3 {
        font-size: 1.8rem;
        font-weight: 700;
        margin-bottom: 0.2rem;
    }
    
    .stat-card:nth-child(1) .stat-info h3 { color: #3B82F6; }
    .stat-card:nth-child(2) .stat-info h3 { color: #F59E0B; }
    .stat-card:nth-child(3) .stat-info h3 { color: #8B5CF6; }
    .stat-card:nth-child(4) .stat-info h3 { color: #10B981; }
    
    .stat-info p {
        color: #1e293b;
        font-size: 0.8rem;
        font-weight: 600;
        margin-bottom: 0;
    }
    
    .stat-info small {
        color: #64748b;
        font-size: 0.7rem;
    }
    
    .stat-icon {
        width: 45px;
        height: 45px;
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
        font-size: 1.3rem;
    }
    
    .stat-card:nth-child(1) .stat-icon i { color: #3B82F6; }
    .stat-card:nth-child(2) .stat-icon i { color: #F59E0B; }
    .stat-card:nth-child(3) .stat-icon i { color: #8B5CF6; }
    .stat-card:nth-child(4) .stat-icon i { color: #10B981; }

    /* Live Tracking Banner */
    .live-tracking-banner {
        background: white;
        border-radius: 16px;
        padding: 0.8rem 1rem;
        margin-bottom: 1.5rem;
        border: 2px solid #EF4444;
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 1rem;
    }
    
    .live-badge {
        background: #EF4444;
        color: white;
        padding: 0.2rem 0.8rem;
        border-radius: 30px;
        font-size: 0.7rem;
        font-weight: 600;
        display: inline-flex;
        align-items: center;
        gap: 5px;
    }
    
    .btn-track {
        background: #3B82F6;
        color: white;
        padding: 0.4rem 1rem;
        border-radius: 40px;
        text-decoration: none;
        font-size: 0.8rem;
        font-weight: 500;
        transition: all 0.3s;
    }
    
    .btn-track:hover {
        background: #2563EB;
    }

    /* Dashboard Grid */
    .dashboard-grid {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 1rem;
        margin-bottom: 1rem;
    }
    
    .card {
        background: white;
        border-radius: 16px;
        padding: 1rem;
        box-shadow: 0 1px 3px rgba(0,0,0,0.05);
        border: 1px solid #eef2f6;
    }
    
    .card-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 0.8rem;
        padding-bottom: 0.5rem;
        border-bottom: 2px solid #eef2f6;
    }
    
    .card-header h3 {
        font-size: 1rem;
        font-weight: 600;
        color: #1e293b;
        display: flex;
        align-items: center;
        gap: 8px;
    }
    
    .card-header h3 i {
        color: #00A651;
    }
    
    .card-header a {
        color: #00A651;
        text-decoration: none;
        font-size: 0.75rem;
    }

    /* Job Item */
    .job-item {
        padding: 0.6rem 0;
        border-bottom: 1px solid #eef2f6;
    }
    
    .job-item:last-child {
        border-bottom: none;
    }
    
    .job-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 0.3rem;
        flex-wrap: wrap;
        gap: 0.3rem;
    }
    
    .job-id {
        font-weight: 700;
        color: #00A651;
        font-size: 0.8rem;
        background: #E8F5E9;
        padding: 0.2rem 0.6rem;
        border-radius: 20px;
    }
    
    .job-status {
        padding: 0.2rem 0.6rem;
        border-radius: 20px;
        font-size: 0.65rem;
        font-weight: 600;
    }
    
    .status-assigned { background: #FEF3C7; color: #D97706; }
    .status-started { background: #DBEAFE; color: #2563EB; }
    .status-completed { background: #D1FAE5; color: #059669; }
    
    .job-location {
        font-size: 0.75rem;
        color: #64748b;
        margin-bottom: 0.3rem;
        display: flex;
        align-items: center;
        gap: 5px;
    }
    
    .job-location i {
        color: #00A651;
        font-size: 0.7rem;
    }
    
    .job-resident {
        font-size: 0.7rem;
        color: #64748b;
        display: flex;
        align-items: center;
        gap: 8px;
        flex-wrap: wrap;
    }
    
    .job-actions {
        margin-top: 0.5rem;
        display: flex;
        gap: 0.5rem;
        flex-wrap: wrap;
    }
    
    .btn-sm {
        padding: 0.2rem 0.8rem;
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

    /* Rating Stars */
    .rating-stars {
        display: inline-flex;
        gap: 2px;
    }
    
    .rating-stars i {
        font-size: 0.65rem;
        color: #F59E0B;
    }
    
    /* Empty State */
    .empty-state {
        text-align: center;
        padding: 1.5rem;
        color: #94a3b8;
    }
    
    .empty-state i {
        font-size: 2rem;
        margin-bottom: 0.5rem;
        opacity: 0.5;
    }
    
    .empty-state p {
        font-size: 0.8rem;
    }

    /* Quick Actions */
    .quick-actions {
        display: grid;
        grid-template-columns: repeat(3, 1fr);
        gap: 0.8rem;
    }
    
    .action-btn {
        background: #F8FAFC;
        border-radius: 12px;
        padding: 0.6rem 0.3rem;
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
        font-size: 1.2rem;
        color: #00A651;
        margin-bottom: 0.2rem;
        display: block;
    }
    
    .action-btn span {
        font-size: 0.7rem;
        color: #1e293b;
        font-weight: 500;
    }
    
    /* Performance Stats */
    .performance-stats {
        display: flex;
        justify-content: space-around;
        text-align: center;
        margin-top: 0.8rem;
        padding-top: 0.8rem;
        border-top: 1px solid #eef2f6;
    }
    
    .perf-item h4 {
        font-size: 1.2rem;
        font-weight: 700;
        color: #00A651;
        margin-bottom: 0.2rem;
    }
    
    .perf-item p {
        font-size: 0.65rem;
        color: #64748b;
    }
    
    /* Responsive */
    @media (max-width: 1024px) {
        .stats-grid {
            grid-template-columns: repeat(2, 1fr);
        }
    }

    @media (max-width: 768px) {
        .stats-grid {
            grid-template-columns: repeat(2, 1fr);
        }
        
        .dashboard-grid {
            grid-template-columns: 1fr;
        }
        
        .quick-actions {
            grid-template-columns: 1fr;
        }
        
        .welcome-text h1 {
            font-size: 1.2rem;
        }
        
        .live-tracking-banner {
            flex-direction: column;
            text-align: center;
        }
        
        .performance-stats {
            flex-direction: column;
            gap: 0.5rem;
        }
    }
    
    @media (max-width: 480px) {
        .stats-grid {
            grid-template-columns: 1fr;
        }
        
        .stat-info h3 {
            font-size: 1.3rem;
        }
        
        .card {
            padding: 0.8rem;
        }
    }
</style>

<!-- Welcome Banner -->
<div class="welcome-banner">
    <div class="welcome-text">
        <h1>Welcome back, <span class="contractor-name"><?php echo htmlspecialchars(explode(' ', $user_name)[0]); ?></span></h1>
        <p>Manage your assigned jobs and track collection progress</p>
        <div class="vehicle-badge">
            <i class="fas fa-truck"></i> 
            <?php echo htmlspecialchars($contractor['vehicle_type'] ?? 'Vehicle'); ?> • 
            <?php echo htmlspecialchars($contractor['vehicle_plate'] ?? 'No plate'); ?>
        </div>
    </div>
</div>

<!-- Stats Grid -->
<div class="stats-grid">
    <div class="stat-card">
        <div class="stat-info">
            <h3><?php echo number_format($stats['total_jobs']); ?></h3>
            <p>Total Jobs</p>
            <small>All time</small>
        </div>
        <div class="stat-icon">
            <i class="fas fa-clipboard-list"></i>
        </div>
    </div>
    
    <div class="stat-card">
        <div class="stat-info">
            <h3><?php echo number_format($stats['assigned_jobs'] + $stats['active_jobs']); ?></h3>
            <p>Active Jobs</p>
            <small>Assigned + In Progress</small>
        </div>
        <div class="stat-icon">
            <i class="fas fa-spinner"></i>
        </div>
    </div>
    
    <div class="stat-card">
        <div class="stat-info">
            <h3><?php echo number_format($stats['completed_jobs']); ?></h3>
            <p>Completed</p>
            <small>Jobs done</small>
        </div>
        <div class="stat-icon">
            <i class="fas fa-check-circle"></i>
        </div>
    </div>
    
    <div class="stat-card">
        <div class="stat-info">
            <h3><?php echo number_format($stats['avg_rating'], 1); ?> ⭐</h3>
            <p>Rating</p>
            <small>From <?php echo number_format($stats['total_ratings']); ?> reviews</small>
        </div>
        <div class="stat-icon">
            <i class="fas fa-star"></i>
        </div>
    </div>
</div>

<!-- Live Tracking Banner -->
<?php if ($has_active_job && $active_job_id): ?>
<div class="live-tracking-banner">
    <div>
        <span class="live-badge"><i class="fas fa-circle"></i> LIVE TRACKING ACTIVE</span>
        <span style="margin-left: 0.5rem;"><i class="fas fa-map-marker-alt"></i> Location sharing is ON</span>
    </div>
    <a href="tracking.php?id=<?php echo $active_job_id; ?>" class="btn-track">
        <i class="fas fa-map-marker-alt"></i> Go to Live Tracking
    </a>
</div>
<?php endif; ?>

<!-- Dashboard Grid -->
<div class="dashboard-grid">
    <!-- Active Jobs -->
    <div class="card">
        <div class="card-header">
            <h3><i class="fas fa-tasks"></i> Active Jobs</h3>
            <a href="my-jobs.php">View All <i class="fas fa-arrow-right"></i></a>
        </div>
        
        <?php if ($active_jobs && $active_jobs->num_rows > 0): ?>
            <?php while($job = $active_jobs->fetch_assoc()): ?>
                <div class="job-item">
                    <div class="job-header">
                        <span class="job-id"><?php echo $job['complaint_no']; ?></span>
                        <span class="job-status status-<?php echo $job['status']; ?>">
                            <i class="fas fa-<?php echo $job['status'] == 'assigned' ? 'clock' : 'play'; ?>"></i>
                            <?php echo ucfirst($job['status']); ?>
                        </span>
                    </div>
                    <div class="job-location">
                        <i class="fas fa-map-marker-alt"></i>
                        <?php echo htmlspecialchars(substr($job['location_address'], 0, 50)); ?>
                    </div>
                    <div class="job-resident">
                        <i class="fas fa-user"></i> <?php echo htmlspecialchars($job['resident_name']); ?>
                        <i class="fas fa-phone"></i> <?php echo $job['resident_phone']; ?>
                    </div>
                    <div class="job-actions">
                        <?php if ($job['status'] == 'assigned'): ?>
                            <a href="start-job.php?id=<?php echo $job['id']; ?>" class="btn-sm btn-start" onclick="return confirm('Start this job?')">
                                <i class="fas fa-play"></i> Start
                            </a>
                        <?php elseif ($job['status'] == 'started'): ?>
                            <a href="complete-job.php?id=<?php echo $job['id']; ?>" class="btn-sm btn-complete" onclick="return confirm('Complete this job?')">
                                <i class="fas fa-check"></i> Complete
                            </a>
                        <?php endif; ?>
                        <a href="job-details.php?id=<?php echo $job['id']; ?>" class="btn-sm btn-view">
                            <i class="fas fa-eye"></i> Details
                        </a>
                    </div>
                </div>
            <?php endwhile; ?>
        <?php else: ?>
            <div class="empty-state">
                <i class="fas fa-inbox"></i>
                <p>No active jobs at the moment</p>
            </div>
        <?php endif; ?>
    </div>
    
    <!-- Recent Completed -->
    <div class="card">
        <div class="card-header">
            <h3><i class="fas fa-check-circle"></i> Recent Completed</h3>
            <a href="my-jobs.php?status=completed">View All <i class="fas fa-arrow-right"></i></a>
        </div>
        
        <?php if ($completed_jobs && $completed_jobs->num_rows > 0): ?>
            <?php while($job = $completed_jobs->fetch_assoc()): ?>
                <div class="job-item">
                    <div class="job-header">
                        <span class="job-id"><?php echo $job['complaint_no']; ?></span>
                        <?php if ($job['rating']): ?>
                            <div class="rating-stars">
                                <?php for($i = 1; $i <= 5; $i++): ?>
                                    <i class="fas fa-star" style="color: <?php echo $i <= $job['rating'] ? '#F59E0B' : '#E2E8F0'; ?>"></i>
                                <?php endfor; ?>
                                <span style="margin-left: 3px;">(<?php echo $job['rating']; ?>)</span>
                            </div>
                        <?php else: ?>
                            <span class="job-status status-completed">Completed</span>
                        <?php endif; ?>
                    </div>
                    <div class="job-location">
                        <i class="fas fa-map-marker-alt"></i>
                        <?php echo htmlspecialchars(substr($job['location_address'], 0, 50)); ?>
                    </div>
                    <div class="job-resident">
                        <i class="fas fa-calendar"></i> Completed: <?php echo $job['completed_date']; ?>
                    </div>
                </div>
            <?php endwhile; ?>
        <?php else: ?>
            <div class="empty-state">
                <i class="fas fa-check-circle"></i>
                <p>No completed jobs yet</p>
            </div>
        <?php endif; ?>
        
        <!-- Performance Stats -->
        <div class="performance-stats">
            <div class="perf-item">
                <h4><?php echo $completion_rate; ?>%</h4>
                <p>Completion Rate</p>
            </div>
            <div class="perf-item">
                <h4><?php echo number_format($stats['avg_rating'], 1); ?> ⭐</h4>
                <p>Avg Rating</p>
            </div>
            <div class="perf-item">
                <h4><?php echo number_format($stats['total_ratings']); ?></h4>
                <p>Reviews</p>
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
        <a href="my-jobs.php" class="action-btn">
            <i class="fas fa-clipboard-list"></i>
            <span>My Jobs</span>
        </a>
        <a href="profile.php" class="action-btn">
            <i class="fas fa-user"></i>
            <span>Profile</span>
        </a>
        <a href="performance.php" class="action-btn">
            <i class="fas fa-chart-line"></i>
            <span>Performance</span>
        </a>
    </div>
</div>

<?php include '../includes/footer.php'; ?>