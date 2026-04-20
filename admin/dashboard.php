<?php
require_once '../config/database.php';
$title = "Dashboard";
include '../includes/header.php';

// Get system statistics
$stats_query = "SELECT 
    (SELECT COUNT(*) FROM users) as total_users,
    (SELECT COUNT(*) FROM users WHERE user_type = 'resident') as residents,
    (SELECT COUNT(*) FROM users WHERE user_type = 'contractor') as contractors,
    (SELECT COUNT(*) FROM complaints) as total_complaints,
    (SELECT COUNT(*) FROM complaints WHERE status = 'pending') as pending_complaints,
    (SELECT COUNT(*) FROM complaints WHERE status = 'in_progress') as in_progress_complaints,
    (SELECT COUNT(*) FROM complaints WHERE status = 'completed') as completed_complaints,
    (SELECT COUNT(*) FROM areas WHERE state = 'Pahang') as total_areas,
    (SELECT COUNT(*) FROM jobs WHERE status = 'started') as active_jobs,
    (SELECT COUNT(*) FROM jobs WHERE DATE(assigned_at) = CURDATE()) as today_jobs,
    (SELECT COUNT(*) FROM jobs WHERE status = 'completed') as completed_jobs,
    (SELECT COUNT(*) FROM users WHERE user_type = 'contractor' AND status = 'pending') as pending_contractors";

$stats_result = $conn->query($stats_query);
$stats = $stats_result ? $stats_result->fetch_assoc() : [
    'total_users' => 0, 'residents' => 0, 'contractors' => 0,
    'total_complaints' => 0, 'pending_complaints' => 0, 'in_progress_complaints' => 0,
    'completed_complaints' => 0, 'total_areas' => 0, 'active_jobs' => 0,
    'today_jobs' => 0, 'completed_jobs' => 0, 'pending_contractors' => 0
];

// Get recent complaints
$recent_query = "SELECT c.*, u.full_name as resident_name, a.area_name 
                 FROM complaints c
                 JOIN users u ON c.resident_id = u.id
                 LEFT JOIN areas a ON c.area_id = a.id
                 ORDER BY c.created_at DESC LIMIT 5";
$recent = $conn->query($recent_query);

// Get recent activities
$activity_query = "(
    SELECT 'complaint' as type, created_at, 
    CONCAT('New complaint from ', u.full_name) as description,
    c.id as ref_id
    FROM complaints c
    JOIN users u ON c.resident_id = u.id
)
UNION ALL
(
    SELECT 'job' as type, j.created_at, 
    CONCAT('Job assigned to ', u.full_name) as description,
    j.id as ref_id
    FROM jobs j
    JOIN users u ON j.contractor_id = u.id
)
UNION ALL
(
    SELECT 'contractor' as type, created_at,
    CONCAT('New contractor registered: ', full_name) as description,
    id as ref_id
    FROM users WHERE user_type = 'contractor' AND status = 'pending'
)
ORDER BY created_at DESC LIMIT 4";
$activities = $conn->query($activity_query);

// Get monthly complaint trend for chart
$monthly_query = "SELECT 
    DATE_FORMAT(created_at, '%M') as month,
    COUNT(*) as total
    FROM complaints
    WHERE created_at >= DATE_SUB(NOW(), INTERVAL 6 MONTH)
    GROUP BY MONTH(created_at)
    ORDER BY MONTH(created_at) ASC";
$monthly_result = $conn->query($monthly_query);

$months = [];
$complaint_counts = [];
while($row = $monthly_result->fetch_assoc()) {
    $months[] = $row['month'];
    $complaint_counts[] = $row['total'];
}

// Resolution rate
$resolution_rate = $stats['total_complaints'] > 0 
    ? round(($stats['completed_complaints'] / $stats['total_complaints']) * 100) 
    : 0;
?>

<style>
    /* ============================================ */
    /* DASHBOARD STYLES - LARGE FONT SIZE */
    /* ============================================ */
    
    /* Welcome Banner */
    .welcome-banner {
        background: linear-gradient(135deg, #1e293b 0%, #0f172a 50%, #1e293b 100%);
        border-radius: 20px;
        padding: 1rem 1.5rem;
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

    .welcome-text h1 .admin-name {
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
        margin-top: 0.5rem;
    }

    .date-badge i {
        font-size: 0.85rem;
        color: #4CAF50;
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
    .stat-card:nth-child(3) { border-left: 4px solid #10B981; background: linear-gradient(135deg, #ffffff 0%, #ECFDF5 100%); }
    .stat-card:nth-child(4) { border-left: 4px solid #8B5CF6; background: linear-gradient(135deg, #ffffff 0%, #F5F3FF 100%); }
    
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
    .stat-card:nth-child(3) .stat-info h3 { color: #10B981; }
    .stat-card:nth-child(4) .stat-info h3 { color: #8B5CF6; }
    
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
    .stat-card:nth-child(3) .stat-icon { background: #D1FAE5; }
    .stat-card:nth-child(4) .stat-icon { background: #EDE9FE; }
    
    .stat-icon i {
        font-size: 1.5rem;
    }
    
    .stat-card:nth-child(1) .stat-icon i { color: #3B82F6; }
    .stat-card:nth-child(2) .stat-icon i { color: #F59E0B; }
    .stat-card:nth-child(3) .stat-icon i { color: #10B981; }
    .stat-card:nth-child(4) .stat-icon i { color: #8B5CF6; }
    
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
    
    /* Status Badge */
    .status-badge {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        padding: 0.3rem 0.8rem;
        border-radius: 30px;
        font-size: 0.8rem;
        font-weight: 600;
    }
    
    .status-pending { background: #FEF3C7; color: #D97706; }
    .status-in_progress, .status-assigned { background: #DBEAFE; color: #2563EB; }
    .status-completed { background: #D1FAE5; color: #059669; }
    
    /* Table */
    .data-table {
        width: 100%;
        border-collapse: collapse;
    }
    
    .data-table th {
        text-align: left;
        padding: 0.7rem 0.3rem;
        font-size: 0.8rem;
        font-weight: 600;
        color: #64748b;
        border-bottom: 1px solid #eef2f6;
    }
    
    .data-table td {
        padding: 0.8rem 0.3rem;
        font-size: 0.9rem;
        color: #1e293b;
        border-bottom: 1px solid #eef2f6;
    }
    
    .data-table tr:hover td {
        background: #F8FAFC;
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
    .quick-stat:nth-child(2) { background: linear-gradient(135deg, #DBEAFE, #EFF6FF); border-left: 3px solid #3B82F6; }
    .quick-stat:nth-child(3) { background: linear-gradient(135deg, #D1FAE5, #ECFDF5); border-left: 3px solid #10B981; }
    .quick-stat:nth-child(4) { background: linear-gradient(135deg, #EDE9FE, #F5F3FF); border-left: 3px solid #8B5CF6; }
    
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
    .quick-stat:nth-child(2) h4 { color: #3B82F6; }
    .quick-stat:nth-child(3) h4 { color: #10B981; }
    .quick-stat:nth-child(4) h4 { color: #8B5CF6; }
    
    .quick-stat p {
        font-size: 0.8rem;
        font-weight: 500;
        color: #1e293b;
    }
    
    /* Chart Container */
    .chart-container {
        margin-top: 0.5rem;
        position: relative;
    }
    
    canvas {
        max-height: 250px;
        width: 100%;
    }
    
    /* Quick Actions */
    .quick-actions {
        display: grid;
        grid-template-columns: repeat(4, 1fr);
        gap: 0.8rem;
        margin-top: 0.8rem;
    }
    
    .action-btn {
        background: #F8FAFC;
        border-radius: 12px;
        padding: 1rem 0.3rem;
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
        font-size: 1.5rem;
        color: #00A651;
        margin-bottom: 0.4rem;
        display: block;
    }
    
    .action-btn span {
        font-size: 0.8rem;
        color: #1e293b;
        font-weight: 500;
    }
    
    /* Responsive */
    @media (max-width: 1024px) {
        .stats-grid {
            grid-template-columns: repeat(2, 1fr);
        }
    }
    
    @media (max-width: 768px) {
        .dashboard-grid {
            grid-template-columns: 1fr;
        }
        
        .quick-actions {
            grid-template-columns: repeat(2, 1fr);
        }
        
        .welcome-text h1 {
            font-size: 1.3rem;
        }
        
        .stats-grid {
            gap: 0.8rem;
        }
        
        .stat-info h3 {
            font-size: 1.6rem;
        }
    }
    
    @media (max-width: 480px) {
        .stats-grid {
            grid-template-columns: 1fr;
        }
        
        .quick-actions {
            grid-template-columns: 1fr;
        }
        
        .welcome-text h1 {
            font-size: 1.1rem;
        }
        
        .welcome-text p {
            font-size: 0.75rem;
        }
    }
</style>

<!-- Welcome Banner -->
<div class="welcome-banner">
    <div class="welcome-glow"></div>
    <div class="welcome-inner">
        <div class="welcome-text">
            <h1>Welcome back, <span class="admin-name"><?php echo htmlspecialchars($_SESSION['full_name']); ?></span></h1>
            <p>Ready to manage your waste collection system?</p>
        </div>
        <div class="date-badge">
            <i class="fas fa-calendar-alt"></i> <?php echo date('l, d F Y'); ?>
        </div>
    </div>
</div>

<!-- Stats Grid -->
<div class="stats-grid">
    <div class="stat-card">
        <div class="stat-info">
            <h3><?php echo number_format($stats['total_users']); ?></h3>
            <p>Total Users</p>
            <small><?php echo $stats['residents']; ?> Residents • <?php echo $stats['contractors']; ?> Contractors</small>
        </div>
        <div class="stat-icon">
            <i class="fas fa-users"></i>
        </div>
    </div>
    
    <div class="stat-card">
        <div class="stat-info">
            <h3><?php echo number_format($stats['total_complaints']); ?></h3>
            <p>Total Complaints</p>
            <small><span style="color:#F59E0B;">●</span> <?php echo $stats['pending_complaints']; ?> Pending • <span style="color:#3B82F6;">●</span> <?php echo $stats['in_progress_complaints']; ?> In Progress</small>
        </div>
        <div class="stat-icon">
            <i class="fas fa-exclamation-circle"></i>
        </div>
    </div>
    
    <div class="stat-card">
        <div class="stat-info">
            <h3><?php echo number_format($stats['completed_jobs']); ?></h3>
            <p>Jobs Completed</p>
            <small><?php echo $stats['today_jobs']; ?> Today • <?php echo $stats['active_jobs']; ?> Active</small>
        </div>
        <div class="stat-icon">
            <i class="fas fa-check-circle"></i>
        </div>
    </div>
    
    <div class="stat-card">
        <div class="stat-info">
            <h3><?php echo $resolution_rate; ?>%</h3>
            <p>Resolution Rate</p>
            <small><?php echo $stats['completed_complaints']; ?> of <?php echo $stats['total_complaints']; ?> resolved</small>
        </div>
        <div class="stat-icon">
            <i class="fas fa-chart-line"></i>
        </div>
    </div>
</div>

<!-- Dashboard Grid -->
<div class="dashboard-grid">
    <!-- Recent Complaints -->
    <div class="card">
        <div class="card-header">
            <h3><i class="fas fa-list"></i> Recent Complaints</h3>
            <a href="manage-complaints.php">View All <i class="fas fa-arrow-right"></i></a>
        </div>
        <table class="data-table">
            <thead>
                <tr><th>ID</th><th>Resident</th><th>Status</th><th>Date</th><th></th></tr>
            </thead>
            <tbody>
                <?php if ($recent && $recent->num_rows > 0): ?>
                    <?php while($row = $recent->fetch_assoc()): ?>
                    <tr>
                        <td>#<?php echo str_pad($row['id'], 4, '0', STR_PAD_LEFT); ?></td>
                        <td><?php echo htmlspecialchars(substr($row['resident_name'], 0, 20)); ?></td>
                        <td><span class="status-badge status-<?php echo $row['status']; ?>"><?php echo ucfirst(str_replace('_', ' ', $row['status'])); ?></span></td>
                        <td><?php echo date('d/m/Y', strtotime($row['created_at'])); ?></td>
                        <td><a href="view-complaint.php?id=<?php echo $row['id']; ?>" style="color:#00A651; font-size:0.9rem;"><i class="fas fa-eye"></i></a></td>
                    </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr><td colspan="5" style="text-align:center; padding:1.5rem; color:#94a3b8;">No complaints found</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
    
    <!-- System Overview -->
    <div class="card">
        <div class="card-header">
            <h3><i class="fas fa-chart-pie"></i> System Overview</h3>
        </div>
        <div class="quick-stats">
            <div class="quick-stat" onclick="location.href='manage-users.php?filter=contractor&status=pending'">
                <h4><?php echo $stats['pending_contractors']; ?></h4>
                <p>Pending Approvals</p>
            </div>
            <div class="quick-stat" onclick="location.href='manage-complaints.php?status=pending'">
                <h4><?php echo $stats['pending_complaints']; ?></h4>
                <p>Pending Complaints</p>
            </div>
            <div class="quick-stat" onclick="location.href='jobs.php?filter=active'">
                <h4><?php echo $stats['active_jobs']; ?></h4>
                <p>Active Jobs</p>
            </div>
            <div class="quick-stat" onclick="location.href='manage-areas.php'">
                <h4><?php echo $stats['total_areas']; ?></h4>
                <p>Service Areas</p>
            </div>
        </div>
    </div>
</div>

<!-- Monthly Complaint Trend - Line Chart -->
<div class="card">
    <div class="card-header">
        <h3><i class="fas fa-chart-line"></i> Monthly Complaint Trend</h3>
    </div>
    <div class="chart-container">
        <canvas id="complaintTrendChart" style="max-height: 250px; width: 100%;"></canvas>
    </div>
</div>

<!-- Quick Actions -->
<div class="card">
    <div class="card-header">
        <h3><i class="fas fa-bolt"></i> Quick Actions</h3>
    </div>
    <div class="quick-actions">
        <a href="manage-users.php" class="action-btn">
            <i class="fas fa-users"></i>
            <span>Manage Users</span>
        </a>
        <a href="manage-complaints.php" class="action-btn">
            <i class="fas fa-exclamation-triangle"></i>
            <span>Complaints</span>
        </a>
        <a href="reports.php" class="action-btn">
            <i class="fas fa-chart-bar"></i>
            <span>Reports</span>
        </a>
        <a href="areas.php" class="action-btn">
            <i class="fas fa-map"></i>
            <span>Areas</span>
        </a>
    </div>
</div>

<!-- Chart.js Library -->
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

<script>
// Monthly Complaint Trend - Line Chart
const ctx = document.getElementById('complaintTrendChart').getContext('2d');
new Chart(ctx, {
    type: 'line',
    data: {
        labels: <?php echo json_encode($months); ?>,
        datasets: [{
            label: 'Number of Complaints',
            data: <?php echo json_encode($complaint_counts); ?>,
            borderColor: '#00A651',
            backgroundColor: 'rgba(0, 166, 81, 0.08)',
            borderWidth: 3,
            pointRadius: 5,
            pointBackgroundColor: '#00A651',
            pointBorderColor: '#ffffff',
            pointBorderWidth: 2,
            pointHoverRadius: 8,
            tension: 0.3,
            fill: true
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: true,
        plugins: {
            legend: {
                position: 'top',
                labels: {
                    font: { size: 12 },
                    boxWidth: 14
                }
            },
            tooltip: {
                bodyFont: { size: 12 },
                titleFont: { size: 13 },
                callbacks: {
                    label: function(context) {
                        return `Complaints: ${context.raw}`;
                    }
                }
            }
        },
        scales: {
            y: {
                beginAtZero: true,
                title: {
                    display: true,
                    text: 'Number of Complaints',
                    font: { size: 12 }
                },
                grid: { color: '#e2e8f0', drawBorder: false },
                ticks: { font: { size: 11 }, stepSize: 1 }
            },
            x: {
                title: {
                    display: true,
                    text: 'Month',
                    font: { size: 12 }
                },
                grid: { display: false },
                ticks: { font: { size: 11 } }
            }
        }
    }
});
</script>

<?php include '../includes/footer.php'; ?>