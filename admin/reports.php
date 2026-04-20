<?php
require_once '../config/database.php';
$title = "Reports & Analytics";
include '../includes/header.php';

// Get date range
$end_date = date('Y-m-d');
$start_date = date('Y-m-d', strtotime('-30 days'));

if (isset($_GET['start']) && !empty($_GET['start'])) {
    $start_date = $_GET['start'];
    $end_date = $_GET['end'];
}

// Get selected contractor
$selected_contractor = isset($_GET['contractor_id']) ? intval($_GET['contractor_id']) : 0;

// Overall stats
$overall = $conn->query("SELECT 
    (SELECT COUNT(*) FROM users WHERE user_type = 'resident') as total_residents,
    (SELECT COUNT(*) FROM users WHERE user_type = 'contractor' AND status = 'active') as total_contractors,
    (SELECT COUNT(*) FROM complaints) as total_complaints,
    (SELECT COUNT(*) FROM complaints WHERE status = 'completed') as completed_complaints,
    (SELECT COUNT(*) FROM complaints WHERE status = 'pending') as pending_complaints,
    (SELECT COUNT(*) FROM complaints WHERE status = 'in_progress') as in_progress_complaints,
    (SELECT COUNT(*) FROM complaints WHERE status = 'assigned') as assigned_complaints,
    (SELECT COUNT(*) FROM jobs) as total_jobs,
    (SELECT COUNT(*) FROM jobs WHERE status = 'completed') as completed_jobs,
    (SELECT AVG(rating) FROM feedback) as avg_rating,
    (SELECT COUNT(*) FROM complaints WHERE DATE(created_at) BETWEEN '$start_date' AND '$end_date') as period_complaints,
    (SELECT COUNT(*) FROM jobs WHERE DATE(created_at) BETWEEN '$start_date' AND '$end_date') as period_jobs
")->fetch_assoc();

// Daily complaints data
$daily_query = "SELECT 
                DATE(created_at) as date,
                COUNT(*) as total
                FROM complaints
                WHERE DATE(created_at) BETWEEN DATE_SUB(NOW(), INTERVAL 30 DAY) AND NOW()
                GROUP BY DATE(created_at)
                ORDER BY date";
$daily_result = $conn->query($daily_query);
$daily_dates = [];
$daily_counts = [];
while($row = $daily_result->fetch_assoc()) {
    $daily_dates[] = date('d/m', strtotime($row['date']));
    $daily_counts[] = $row['total'];
}

// Complaint status distribution
$status_distribution = [
    'pending' => $overall['pending_complaints'] ?? 0,
    'assigned' => $overall['assigned_complaints'] ?? 0,
    'in_progress' => $overall['in_progress_complaints'] ?? 0,
    'completed' => $overall['completed_complaints'] ?? 0
];

// Top areas with complaints
$areas_query = "SELECT a.area_name, COUNT(c.id) as total
                FROM complaints c
                JOIN areas a ON c.area_id = a.id
                WHERE a.state = 'Pahang'
                GROUP BY a.id
                ORDER BY total DESC
                LIMIT 5";
$top_areas_result = $conn->query($areas_query);
$area_names = [];
$area_counts = [];
while($area = $top_areas_result->fetch_assoc()) {
    $area_names[] = $area['area_name'];
    $area_counts[] = $area['total'];
}

// Top contractors by rating
$top_contractors = $conn->query("SELECT u.full_name, ROUND(AVG(f.rating), 1) as avg_rating
                                FROM users u
                                LEFT JOIN jobs j ON u.id = j.contractor_id
                                LEFT JOIN feedback f ON j.id = f.job_id
                                WHERE u.user_type = 'contractor' AND u.status = 'active' AND f.rating IS NOT NULL
                                GROUP BY u.id
                                ORDER BY avg_rating DESC
                                LIMIT 5");
$top_names = [];
$top_ratings = [];
while($tc = $top_contractors->fetch_assoc()) {
    $top_names[] = $tc['full_name'];
    $top_ratings[] = $tc['avg_rating'];
}

// All contractors list
$contractor_list = $conn->query("SELECT id, full_name FROM users WHERE user_type = 'contractor' AND status = 'active' ORDER BY full_name");

// All contractors performance
$contractor_query = "SELECT 
                    u.id, u.full_name,
                    cd.company_name, cd.assigned_area,
                    COUNT(DISTINCT j.id) as total_jobs,
                    SUM(CASE WHEN j.status = 'completed' THEN 1 ELSE 0 END) as completed_jobs,
                    ROUND(AVG(f.rating), 1) as avg_rating,
                    COUNT(DISTINCT f.id) as total_ratings
                    FROM users u
                    LEFT JOIN contractor_details cd ON u.id = cd.user_id
                    LEFT JOIN jobs j ON u.id = j.contractor_id AND DATE(j.created_at) BETWEEN '$start_date' AND '$end_date'
                    LEFT JOIN feedback f ON j.id = f.job_id
                    WHERE u.user_type = 'contractor' AND u.status = 'active'
                    GROUP BY u.id
                    ORDER BY completed_jobs DESC";
$contractors = $conn->query($contractor_query);

// Contractor details if selected
$contractor_details = null;
$contractor_jobs = [];
$monthly_labels = [];
$monthly_jobs = [];
$monthly_ratings = [];
$has_chart_data = false;

if ($selected_contractor > 0) {
    $contractor_details = $conn->query("SELECT 
        u.id, u.full_name, u.phone, u.email, u.created_at as registered_date,
        cd.company_name, cd.assigned_area, cd.vehicle_type, cd.vehicle_plate, cd.license_number,
        COUNT(DISTINCT j.id) as total_jobs,
        SUM(CASE WHEN j.status = 'completed' THEN 1 ELSE 0 END) as completed_jobs,
        SUM(CASE WHEN j.status = 'started' THEN 1 ELSE 0 END) as started_jobs,
        SUM(CASE WHEN j.status = 'assigned' THEN 1 ELSE 0 END) as pending_jobs,
        ROUND(AVG(f.rating), 1) as avg_rating,
        COUNT(DISTINCT f.id) as total_feedback
        FROM users u
        LEFT JOIN contractor_details cd ON u.id = cd.user_id
        LEFT JOIN jobs j ON u.id = j.contractor_id
        LEFT JOIN feedback f ON j.id = f.job_id
        WHERE u.id = $selected_contractor
        GROUP BY u.id
    ")->fetch_assoc();
    
    // Get monthly performance data for chart
    for($i = 5; $i >= 0; $i--) {
        $month_start = date('Y-m-01', strtotime("-$i months"));
        $month_end = date('Y-m-t', strtotime("-$i months"));
        $month_label = date('M Y', strtotime($month_start));
        
        $stats = $conn->query("SELECT 
                                COUNT(*) as jobs_count,
                                ROUND(AVG(f.rating), 1) as monthly_rating
                                FROM jobs j
                                LEFT JOIN feedback f ON j.id = f.job_id
                                WHERE j.contractor_id = $selected_contractor
                                AND DATE(j.created_at) BETWEEN '$month_start' AND '$month_end'")->fetch_assoc();
        
        $monthly_labels[] = $month_label;
        $monthly_jobs[] = $stats['jobs_count'] ?? 0;
        $monthly_ratings[] = $stats['monthly_rating'] ?? 0;
    }
    $has_chart_data = array_sum($monthly_jobs) > 0;
    
    // Get jobs with feedback
    $jobs_query = $conn->query("SELECT 
        j.id, j.status, j.created_at,
        c.location_address, c.description,
        f.rating as feedback_rating, f.comment as feedback_comment,
        u2.full_name as resident_name
        FROM jobs j
        JOIN complaints c ON j.complaint_id = c.id
        JOIN users u2 ON c.resident_id = u2.id
        LEFT JOIN feedback f ON j.id = f.job_id
        WHERE j.contractor_id = $selected_contractor
        ORDER BY j.created_at DESC
        LIMIT 10");
    while($job = $jobs_query->fetch_assoc()) {
        $contractor_jobs[] = $job;
    }
}
?>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

<style>
    .reports-container { max-width: 1400px; margin: 0 auto; }
    .reports-header h2 { font-size: 1.3rem; font-weight: 700; color: #1e293b; display: flex; align-items: center; gap: 10px; margin-bottom: 1.5rem; }
    .reports-header h2 i { color: #00A651; font-size: 1.4rem; }
    
    .stats-grid { display: grid; grid-template-columns: repeat(4, 1fr); gap: 1rem; margin-bottom: 1.5rem; }
    .stat-card { background: white; border-radius: 16px; padding: 1rem 1.2rem; display: flex; align-items: center; justify-content: space-between; box-shadow: 0 1px 3px rgba(0,0,0,0.05); border: 1px solid #e2e8f0; transition: all 0.3s; }
    .stat-card:hover { transform: translateY(-2px); box-shadow: 0 4px 12px rgba(0,166,81,0.1); border-color: #00A651; }
    .stat-info h3 { font-size: 1.3rem; font-weight: 700; color: #00A651; margin-bottom: 0.2rem; }
    .stat-info p { color: #64748b; font-size: 0.75rem; font-weight: 500; margin: 0; }
    .stat-icon { width: 40px; height: 40px; background: #E8F5E9; border-radius: 50%; display: flex; align-items: center; justify-content: center; }
    .stat-icon i { font-size: 1.2rem; color: #00A651; }
    
    .filter-bar { background: white; border-radius: 60px; padding: 0.5rem 1rem; margin-bottom: 1.5rem; box-shadow: 0 1px 3px rgba(0,0,0,0.05); border: 1px solid #e2e8f0; display: flex; align-items: center; gap: 0.5rem; flex-wrap: wrap; }
    .filter-group { display: flex; align-items: center; gap: 0.5rem; background: #f8fafc; padding: 0.3rem 1rem; border-radius: 40px; border: 1px solid #e2e8f0; }
    .filter-group i { color: #00A651; font-size: 0.75rem; }
    .filter-group input { border: none; background: transparent; padding: 0.3rem 0; font-size: 0.8rem; outline: none; }
    .btn-filter { background: #00A651; color: white; border: none; padding: 0.4rem 1.2rem; border-radius: 40px; cursor: pointer; font-weight: 500; font-size: 0.8rem; transition: all 0.3s; }
    .btn-filter:hover { background: #0088c7; }
    .btn-reset { background: #f1f5f9; color: #64748b; text-decoration: none; padding: 0.4rem 1.2rem; border-radius: 40px; display: inline-flex; align-items: center; gap: 5px; font-size: 0.8rem; }
    .btn-reset:hover { background: #e2e8f0; color: #1e293b; }
    .btn-export { background: #10B981; }
    
    .charts-2col { display: grid; grid-template-columns: 1fr 1fr; gap: 1rem; margin-bottom: 1rem; }
    .chart-card { background: white; border-radius: 16px; padding: 0.8rem; box-shadow: 0 1px 3px rgba(0,0,0,0.05); border: 1px solid #e2e8f0; }
    .chart-title { font-size: 0.8rem; font-weight: 700; color: #1e293b; display: flex; align-items: center; gap: 6px; margin-bottom: 0.6rem; padding-bottom: 0.4rem; border-bottom: 2px solid #eef2f6; }
    .chart-title i { color: #00A651; font-size: 0.8rem; }
    .small-canvas { max-height: 160px; width: 100%; }
    
    .table-container { overflow-x: auto; }
    .data-table { width: 100%; border-collapse: collapse; }
    .data-table th { text-align: left; padding: 0.5rem; background: #f8fafc; font-weight: 600; color: #1e293b; font-size: 0.7rem; border-bottom: 2px solid #00A651; }
    .data-table td { padding: 0.5rem; border-bottom: 1px solid #e2e8f0; font-size: 0.75rem; color: #1e293b; vertical-align: top; }
    .data-table tr:hover td { background: #f8fafc; }
    
    .status-badge { display: inline-flex; align-items: center; gap: 4px; padding: 0.15rem 0.5rem; border-radius: 30px; font-size: 0.65rem; font-weight: 600; }
    .status-pending { background: #FEF3C7; color: #D97706; }
    .status-assigned { background: #DBEAFE; color: #2563EB; }
    .status-in_progress { background: #EDE9FE; color: #7C3AED; }
    .status-completed { background: #D1FAE5; color: #059669; }
    
    .rating-badge { display: inline-flex; align-items: center; gap: 4px; padding: 0.15rem 0.5rem; border-radius: 30px; font-size: 0.65rem; font-weight: 600; }
    .rating-good { background: #D1FAE5; color: #059669; }
    .rating-average { background: #FEF3C7; color: #D97706; }
    .rating-bad { background: #FEE2E2; color: #DC2626; }
    
    .progress-bar { width: 50px; height: 4px; background: #e2e8f0; border-radius: 10px; overflow: hidden; }
    .progress-fill { height: 100%; background: #00A651; border-radius: 10px; }
    
    .individual-contractor-section {
        background: white;
        border-radius: 16px;
        padding: 1rem;
        margin-top: 1rem;
        border: 1px solid #e2e8f0;
    }
    .contractor-header {
        background: linear-gradient(135deg, #1e293b, #0f172a);
        border-radius: 12px;
        padding: 0.8rem 1rem;
        color: white;
        margin-bottom: 1rem;
    }
    .contractor-header h3 { color: white; margin-bottom: 0.2rem; font-size: 0.9rem; }
    .contractor-header p { opacity: 0.8; font-size: 0.7rem; margin-bottom: 0.2rem; }
    .contractor-header .contact-info { font-size: 0.65rem; opacity: 0.7; }
    
    .contractor-chart-container {
        background: #f8fafc;
        border-radius: 12px;
        padding: 0.8rem;
        margin-bottom: 1rem;
    }
    .contractor-chart-title {
        font-size: 0.8rem;
        font-weight: 600;
        margin-bottom: 0.8rem;
        color: #1e293b;
        border-left: 3px solid #00A651;
        padding-left: 8px;
    }
    .contractor-canvas { max-height: 220px; width: 100%; }
    .no-data-message { text-align: center; padding: 20px; color: #94a3b8; font-size: 0.75rem; }
    
    .empty-state { text-align: center; padding: 1.5rem; background: white; border-radius: 16px; border: 1px solid #e2e8f0; font-size: 0.8rem; }
    
    .print-report-btn { background: #3B82F6; color: white; border: none; padding: 0.4rem 1.2rem; border-radius: 40px; cursor: pointer; font-weight: 500; font-size: 0.8rem; margin-left: 1rem; }
    .print-report-btn:hover { background: #2563EB; }
    
    @media (max-width: 1024px) { .stats-grid { grid-template-columns: repeat(2, 1fr); } }
    @media (max-width: 768px) {
        .stats-grid { grid-template-columns: 1fr; }
        .filter-bar { flex-direction: column; border-radius: 20px; align-items: stretch; }
        .filter-group { justify-content: space-between; }
        .charts-2col { grid-template-columns: 1fr; }
    }
</style>

<div class="reports-container">
    <div class="reports-header">
        <h2><i class="fas fa-chart-bar"></i> Reports & Analytics</h2>
    </div>
    
    <div class="stats-grid">
        <div class="stat-card"><div class="stat-info"><h3><?php echo number_format($overall['total_residents']); ?></h3><p>Total Residents</p></div><div class="stat-icon"><i class="fas fa-users"></i></div></div>
        <div class="stat-card"><div class="stat-info"><h3><?php echo number_format($overall['total_contractors']); ?></h3><p>Active Contractors</p></div><div class="stat-icon"><i class="fas fa-truck"></i></div></div>
        <div class="stat-card"><div class="stat-info"><h3><?php echo number_format($overall['completed_jobs']); ?></h3><p>Jobs Completed</p></div><div class="stat-icon"><i class="fas fa-check-circle"></i></div></div>
        <div class="stat-card"><div class="stat-info"><h3><?php echo number_format($overall['avg_rating'] ?? 0, 1); ?> ⭐</h3><p>Overall Rating</p></div><div class="stat-icon"><i class="fas fa-star"></i></div></div>
    </div>
    
    <div class="filter-bar">
        <div class="filter-group"><i class="fas fa-calendar-alt"></i><input type="date" id="startDate" value="<?php echo $start_date; ?>"></div>
        <div class="filter-group"><i class="fas fa-calendar-alt"></i><input type="date" id="endDate" value="<?php echo $end_date; ?>"></div>
        <button class="btn-filter" onclick="applyDateFilter()"><i class="fas fa-search"></i> Apply</button>
        <a href="reports.php" class="btn-reset"><i class="fas fa-times"></i> Reset</a>
        <button class="btn-filter btn-export" onclick="exportReport()"><i class="fas fa-file-excel"></i> Export CSV</button>
    </div>
    
    <div class="charts-2col">
        <div class="chart-card"><div class="chart-title"><i class="fas fa-chart-line"></i> Daily Complaints (30 Days)</div><canvas id="dailyChart" class="small-canvas"></canvas></div>
        <div class="chart-card"><div class="chart-title"><i class="fas fa-chart-pie"></i> Complaint Status</div><canvas id="statusChart" class="small-canvas"></canvas></div>
    </div>
    
    <div class="charts-2col">
        <div class="chart-card"><div class="chart-title"><i class="fas fa-map-marker-alt"></i> Top 5 Areas by Complaints</div><canvas id="areasChart" class="small-canvas"></canvas></div>
        <div class="chart-card"><div class="chart-title"><i class="fas fa-trophy"></i> Top Contractors by Rating</div><canvas id="contractorChart" class="small-canvas"></canvas></div>
    </div>
    
    <div class="charts-2col">
        <div class="chart-card"><div class="chart-title"><i class="fas fa-chart-line"></i> Monthly Complaint Trend</div><canvas id="monthlyChart" class="small-canvas"></canvas></div>
        <div class="chart-card"><div class="chart-title"><i class="fas fa-chart-donut"></i> Resolution Rate</div><canvas id="resolutionChart" class="small-canvas"></canvas></div>
    </div>
    
    <div class="chart-card" style="margin-top: 1rem;">
        <div class="chart-title"><i class="fas fa-user-hard-hat"></i> Contractor Performance Report</div>
        
        <div style="display: flex; gap: 1rem; align-items: center; flex-wrap: wrap; margin-bottom: 1rem;">
            <select id="contractorSelect" style="padding: 0.4rem 1rem; border-radius: 40px; border: 1px solid #e2e8f0; min-width: 220px; font-size: 0.8rem;">
                <option value="0">-- Select Contractor --</option>
                <?php 
                $contractor_list->data_seek(0);
                while($cont = $contractor_list->fetch_assoc()): 
                ?>
                <option value="<?php echo $cont['id']; ?>" <?php echo $selected_contractor == $cont['id'] ? 'selected' : ''; ?>>
                    <?php echo htmlspecialchars($cont['full_name']); ?>
                </option>
                <?php endwhile; ?>
            </select>
            <button class="btn-filter" onclick="viewContractor()"><i class="fas fa-eye"></i> View Details</button>
            <?php if($selected_contractor > 0): ?>
            <a href="reports.php" class="btn-reset"><i class="fas fa-times"></i> Clear</a>
            <button class="print-report-btn" onclick="printContractorReport()"><i class="fas fa-print"></i> Print Report</button>
            <?php endif; ?>
        </div>
        
        <?php if($selected_contractor > 0 && $contractor_details): ?>
        <div class="individual-contractor-section" id="contractorReportSection">
            <div class="contractor-header">
                <h3><i class="fas fa-user-hard-hat"></i> <?php echo htmlspecialchars($contractor_details['full_name']); ?></h3>
                <p><?php echo htmlspecialchars($contractor_details['company_name'] ?? 'Independent Contractor'); ?> • Registered: <?php echo date('d M Y', strtotime($contractor_details['registered_date'] ?? date('Y-m-d'))); ?></p>
                <div class="contact-info">
                    <span><i class="fas fa-phone"></i> <?php echo $contractor_details['phone']; ?></span> |
                    <span><i class="fas fa-envelope"></i> <?php echo $contractor_details['email']; ?></span> |
                    <span><i class="fas fa-map-marker-alt"></i> <?php echo $contractor_details['assigned_area'] ?? 'Not assigned'; ?></span> |
                    <span><i class="fas fa-truck"></i> <?php echo $contractor_details['vehicle_type'] ?? '-'; ?></span>
                </div>
            </div>
            
            <div class="contractor-chart-container">
                <div class="contractor-chart-title"><i class="fas fa-chart-line"></i> Monthly Performance Trend (Last 6 Months)</div>
                <?php if($has_chart_data): ?>
                <canvas id="contractorPerformanceChart" class="contractor-canvas"></canvas>
                <?php else: ?>
                <div class="no-data-message">
                    <i class="fas fa-chart-line" style="font-size: 30px; margin-bottom: 8px; display: block; opacity: 0.5;"></i>
                    <p>No performance data available</p>
                </div>
                <?php endif; ?>
            </div>
            
            <div class="table-container">
                <div class="contractor-chart-title" style="margin-bottom: 8px;"><i class="fas fa-list"></i> Job History & Resident Feedback</div>
                <table class="data-table">
                    <thead>
                        <tr><th>Job ID</th><th>Location Address</th><th>Description</th><th>Status</th><th>Date</th><th>Resident</th><th>Rating</th><th>Feedback</th></tr>
                    </thead>
                    <tbody>
                        <?php if(!empty($contractor_jobs)): ?>
                            <?php foreach($contractor_jobs as $job): 
                                $rating_class = 'rating-good';
                                if($job['feedback_rating']) {
                                    if($job['feedback_rating'] >= 4) $rating_class = 'rating-good';
                                    elseif($job['feedback_rating'] >= 3) $rating_class = 'rating-average';
                                    else $rating_class = 'rating-bad';
                                }
                            ?>
                            <tr>
                                <td><strong>#<?php echo str_pad($job['id'], 4, '0', STR_PAD_LEFT); ?></strong></td>
                                <td><?php echo nl2br(htmlspecialchars($job['location_address'])); ?></td>
                                <td><?php echo nl2br(htmlspecialchars($job['description'])); ?></td>
                                <td><span class="status-badge status-<?php echo $job['status']; ?>"><?php echo ucfirst(str_replace('_', ' ', $job['status'])); ?></span></td>
                                <td><?php echo date('d/m/Y', strtotime($job['created_at'])); ?></td>
                                <td><?php echo htmlspecialchars($job['resident_name']); ?></td>
                                <td><?php if($job['feedback_rating']): ?><span class="rating-badge <?php echo $rating_class; ?>"><?php echo $job['feedback_rating']; ?> ⭐</span><?php else: ?>-<?php endif; ?></td>
                                <td><?php if($job['feedback_comment']): ?>"<?php echo htmlspecialchars(substr($job['feedback_comment'], 0, 40)); ?>"<?php else: ?>-<?php endif; ?></td>
                            </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr><td colspan="8" style="text-align:center; padding:20px;">No jobs found</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
        <?php elseif($selected_contractor > 0): ?>
        <div class="empty-state">Contractor not found</div>
        <?php else: ?>
        <div class="table-container">
            <table class="data-table">
                <thead><tr><th>Contractor</th><th>Company</th><th>Area</th><th>Jobs</th><th>Completed</th><th>Rate</th><th>Rating</th><th></th></tr></thead>
                <tbody>
                    <?php 
                    $contractors->data_seek(0);
                    if($contractors && $contractors->num_rows > 0):
                        while($con = $contractors->fetch_assoc()): 
                            $completion_rate = round(($con['completed_jobs'] / max($con['total_jobs'], 1)) * 100);
                    ?>
                    <tr>
                        <td><strong><?php echo htmlspecialchars($con['full_name']); ?></strong></td>
                        <td><?php echo htmlspecialchars($con['company_name'] ?? '-'); ?></td>
                        <td><?php echo htmlspecialchars($con['assigned_area'] ?? '-'); ?></td>
                        <td><?php echo $con['total_jobs']; ?></td>
                        <td><?php echo $con['completed_jobs']; ?></td>
                        <td><div class="progress-bar"><div class="progress-fill" style="width: <?php echo $completion_rate; ?>%"></div></div><small><?php echo $completion_rate; ?>%</small></td>
                        <td><?php if($con['avg_rating']): ?><span class="rating-badge <?php echo $con['avg_rating'] >= 4 ? 'rating-good' : ($con['avg_rating'] >= 3 ? 'rating-average' : 'rating-bad'); ?>"><?php echo number_format($con['avg_rating'], 1); ?> ⭐</span><?php else: ?>-<?php endif; ?></td>
                        <td><a href="?contractor_id=<?php echo $con['id']; ?>&start=<?php echo $start_date; ?>&end=<?php echo $end_date; ?>" style="color:#00A651;"><i class="fas fa-eye"></i></a></td>
                    </tr>
                    <?php endwhile; else: ?>
                    <td><td colspan="8" style="text-align:center;">No contractor data available</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>
    </div>
</div>

<script>
// Charts
new Chart(document.getElementById('dailyChart'), {
    type: 'bar',
    data: { labels: <?php echo json_encode($daily_dates); ?>, datasets: [{ label: 'Complaints', data: <?php echo json_encode($daily_counts); ?>, backgroundColor: '#00A651', borderRadius: 4 }] },
    options: { responsive: true, maintainAspectRatio: true, plugins: { legend: { display: false } }, scales: { y: { beginAtZero: true, ticks: { stepSize: 1, precision: 0 } }, x: { ticks: { font: { size: 8 } } } } }
});

new Chart(document.getElementById('statusChart'), {
    type: 'doughnut',
    data: { labels: ['Pending', 'Assigned', 'In Progress', 'Completed'], datasets: [{ data: <?php echo json_encode(array_values($status_distribution)); ?>, backgroundColor: ['#FF9800', '#2196F3', '#9C27B0', '#4CAF50'], borderWidth: 0 }] },
    options: { responsive: true, maintainAspectRatio: true, plugins: { legend: { position: 'bottom', labels: { font: { size: 9 } } } } }
});

new Chart(document.getElementById('areasChart'), {
    type: 'bar',
    data: { labels: <?php echo json_encode($area_names); ?>, datasets: [{ label: 'Complaints', data: <?php echo json_encode($area_counts); ?>, backgroundColor: '#3B82F6', borderRadius: 4 }] },
    options: { responsive: true, maintainAspectRatio: true, indexAxis: 'y', plugins: { legend: { display: false } }, scales: { x: { beginAtZero: true, ticks: { stepSize: 1, precision: 0 } } } }
});

new Chart(document.getElementById('contractorChart'), {
    type: 'bar',
    data: { labels: <?php echo json_encode($top_names); ?>, datasets: [{ label: 'Rating', data: <?php echo json_encode($top_ratings); ?>, backgroundColor: function(context) { const v = context.raw; return v >= 4 ? '#10B981' : (v >= 3 ? '#F59E0B' : '#EF4444'); }, borderRadius: 4 }] },
    options: { responsive: true, maintainAspectRatio: true, plugins: { legend: { display: false } }, scales: { y: { beginAtZero: true, max: 5, ticks: { stepSize: 1 } } } }
});

<?php
$monthly_trend = $conn->query("SELECT DATE_FORMAT(created_at, '%b') as month, COUNT(*) as total FROM complaints WHERE created_at >= DATE_SUB(NOW(), INTERVAL 6 MONTH) GROUP BY MONTH(created_at) ORDER BY MONTH(created_at) ASC");
$month_names = []; $month_counts = [];
while($row = $monthly_trend->fetch_assoc()) { $month_names[] = $row['month']; $month_counts[] = $row['total']; }
$all_months = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
$current_month_num = date('n');
$start_index = ($current_month_num - 6);
if($start_index < 0) $start_index += 12;
$expected_months = [];
for($i = 0; $i < 6; $i++) { $expected_months[] = $all_months[($start_index + $i) % 12]; }
$final_counts = [];
foreach($expected_months as $exp_month) {
    $found = false;
    foreach($month_names as $idx => $m) { if($m == $exp_month) { $final_counts[] = $month_counts[$idx]; $found = true; break; } }
    if(!$found) $final_counts[] = 0;
}
$month_names = $expected_months;
$month_counts = $final_counts;
?>
new Chart(document.getElementById('monthlyChart'), {
    type: 'line',
    data: { labels: <?php echo json_encode($month_names); ?>, datasets: [{ label: 'Number of Complaints', data: <?php echo json_encode($month_counts); ?>, borderColor: '#00A651', backgroundColor: 'rgba(0,166,81,0.1)', borderWidth: 2, fill: true, tension: 0.3, pointRadius: 3, pointBackgroundColor: '#00A651', pointBorderColor: '#ffffff', pointBorderWidth: 1 }] },
    options: { responsive: true, maintainAspectRatio: true, plugins: { legend: { position: 'top', labels: { font: { size: 10 } } }, tooltip: { callbacks: { label: function(context) { return `Complaints: ${context.raw}`; } } } }, scales: { y: { title: { display: true, text: 'Number of Complaints', font: { size: 10 } }, beginAtZero: true, max: 50, ticks: { stepSize: 5 }, grid: { color: '#e2e8f0' } }, x: { title: { display: true, text: 'Month', font: { size: 10 } }, ticks: { font: { size: 9 } }, grid: { display: false } } } }
});

const resolved = <?php echo $overall['completed_complaints']; ?>;
const unresolved = <?php echo $overall['total_complaints'] - $overall['completed_complaints']; ?>;
const resolutionRate = <?php echo $overall['total_complaints'] > 0 ? round(($overall['completed_complaints'] / $overall['total_complaints']) * 100) : 0; ?>;
new Chart(document.getElementById('resolutionChart'), {
    type: 'doughnut',
    data: { labels: ['Resolved (' + resolved + ')', 'Unresolved (' + unresolved + ')'], datasets: [{ data: [resolved, unresolved], backgroundColor: ['#10B981', '#EF4444'], borderWidth: 0 }] },
    options: { responsive: true, maintainAspectRatio: true, plugins: { legend: { position: 'bottom', labels: { font: { size: 9 } } }, tooltip: { callbacks: { label: function(context) { return `${context.label}: ${context.raw} complaints`; } } } } }
});
const resolutionContainer = document.querySelector('#resolutionChart').parentNode;
const rateText = document.createElement('div');
rateText.style.textAlign = 'center';
rateText.style.marginTop = '8px';
rateText.style.fontSize = '11px';
rateText.style.fontWeight = 'bold';
rateText.style.color = '#1e293b';
rateText.innerHTML = `Resolution Rate: <span style="color: #00A651;">${resolutionRate}%</span> (${resolved} of ${resolved + unresolved} complaints resolved)`;
resolutionContainer.appendChild(rateText);

<?php if($selected_contractor > 0 && $has_chart_data): ?>
const contractorCtx = document.getElementById('contractorPerformanceChart').getContext('2d');
const contractorGradient = contractorCtx.createLinearGradient(0, 0, 0, 200);
contractorGradient.addColorStop(0, 'rgba(0, 166, 81, 0.3)');
contractorGradient.addColorStop(1, 'rgba(0, 166, 81, 0.02)');
new Chart(contractorCtx, {
    type: 'line',
    data: { labels: <?php echo json_encode($monthly_labels); ?>, datasets: [{ label: 'Jobs Completed', data: <?php echo json_encode($monthly_jobs); ?>, borderColor: '#00A651', backgroundColor: contractorGradient, borderWidth: 2, fill: true, tension: 0.3, pointRadius: 4, pointBackgroundColor: '#00A651', pointBorderColor: '#ffffff', pointBorderWidth: 1, yAxisID: 'y' }, { label: 'Average Rating (⭐)', data: <?php echo json_encode($monthly_ratings); ?>, borderColor: '#F59E0B', backgroundColor: 'rgba(245,158,11,0.1)', borderWidth: 2, fill: true, tension: 0.3, pointRadius: 4, pointBackgroundColor: '#F59E0B', pointBorderColor: '#ffffff', pointBorderWidth: 1, yAxisID: 'y1' }] },
    options: { responsive: true, maintainAspectRatio: true, plugins: { legend: { position: 'top', labels: { font: { size: 10 } } }, tooltip: { mode: 'index', intersect: false } }, scales: { y: { title: { display: true, text: 'Jobs', font: { size: 9 } }, beginAtZero: true, ticks: { stepSize: 1, precision: 0 } }, y1: { position: 'right', title: { display: true, text: 'Rating (⭐)', font: { size: 9 } }, min: 0, max: 5, ticks: { stepSize: 0.5 }, grid: { drawOnChartArea: false } }, x: { title: { display: true, text: 'Month', font: { size: 9 } } } } }
});
<?php endif; ?>

function applyDateFilter() {
    const start = document.getElementById('startDate').value;
    const end = document.getElementById('endDate').value;
    window.location.href = `reports.php?start=${start}&end=${end}`;
}

function viewContractor() {
    const contractorId = document.getElementById('contractorSelect').value;
    if(contractorId > 0) window.location.href = `reports.php?contractor_id=${contractorId}&start=<?php echo $start_date; ?>&end=<?php echo $end_date; ?>`;
}

function printContractorReport() {
    const contractorSection = document.getElementById('contractorReportSection');
    if (!contractorSection) { alert('Please select a contractor first!'); return; }
    
    const chartCanvas = document.getElementById('contractorPerformanceChart');
    if (chartCanvas) {
        const img = new Image();
        img.src = chartCanvas.toDataURL();
        img.onload = function() {
            const cloneSection = contractorSection.cloneNode(true);
            const cloneCanvas = cloneSection.querySelector('#contractorPerformanceChart');
            if (cloneCanvas) {
                const imgClone = new Image();
                imgClone.src = img.src;
                imgClone.style.width = '100%';
                imgClone.style.maxWidth = '600px';
                cloneCanvas.parentNode.replaceChild(imgClone, cloneCanvas);
            }
            const printWindow = window.open('', '_blank');
            printWindow.document.write(`
                <!DOCTYPE html>
                <html>
                <head><title>Contractor Report</title>
                <style>
                    body { font-family: Arial, sans-serif; padding: 20px; font-size: 12px; }
                    .contractor-header { background: #1e293b; color: white; padding: 12px; border-radius: 8px; margin-bottom: 15px; }
                    .contractor-header h3 { margin: 0 0 5px; font-size: 16px; }
                    .contractor-header p { margin: 0; font-size: 11px; }
                    .contractor-chart-container { margin: 15px 0; text-align: center; }
                    .contractor-chart-container img { max-width: 100%; height: auto; }
                    table { width: 100%; border-collapse: collapse; margin-top: 10px; }
                    th, td { padding: 6px; text-align: left; border-bottom: 1px solid #ddd; font-size: 11px; }
                    th { background: #f5f5f5; }
                    .status-badge { display: inline-block; padding: 2px 8px; border-radius: 20px; font-size: 10px; font-weight: bold; }
                    .status-pending { background: #FEF3C7; color: #D97706; }
                    .status-assigned { background: #DBEAFE; color: #2563EB; }
                    .status-in_progress { background: #EDE9FE; color: #7C3AED; }
                    .status-completed { background: #D1FAE5; color: #059669; }
                    .print-header { text-align: center; margin-bottom: 15px; border-bottom: 2px solid #00A651; padding-bottom: 8px; }
                    .print-header h1 { color: #00A651; font-size: 20px; margin: 0; }
                    .print-header p { font-size: 10px; margin: 3px 0; }
                    .footer { text-align: center; margin-top: 20px; padding-top: 8px; border-top: 1px solid #ddd; font-size: 9px; color: #999; }
                </style>
                </head>
                <body>
                    <div class="print-header">
                        <h1>CleanTrack by Alam Flora</h1>
                        <p>Smart Waste Collection System • Pahang</p>
                        <h3>Contractor Performance Report</h3>
                        <p>Generated: <?php echo date('d F Y, h:i A'); ?></p>
                    </div>
                    ${cloneSection.outerHTML}
                    <div class="footer">
                        <p>This is a computer-generated report. Valid without signature.</p>
                        <p>CleanTrack by Alam Flora - Smart Waste Collection System</p>
                    </div>
                </body>
                </html>
            `);
            printWindow.document.close();
            printWindow.print();
        };
    } else {
        const cloneSection = contractorSection.cloneNode(true);
        const printWindow = window.open('', '_blank');
        printWindow.document.write(`
            <!DOCTYPE html>
            <html>
            <head><title>Contractor Report</title>
            <style>
                body { font-family: Arial, sans-serif; padding: 20px; font-size: 12px; }
                .contractor-header { background: #1e293b; color: white; padding: 12px; border-radius: 8px; margin-bottom: 15px; }
                table { width: 100%; border-collapse: collapse; margin-top: 10px; }
                th, td { padding: 6px; text-align: left; border-bottom: 1px solid #ddd; font-size: 11px; }
                th { background: #f5f5f5; }
                .print-header { text-align: center; margin-bottom: 15px; border-bottom: 2px solid #00A651; }
                .print-header h1 { color: #00A651; font-size: 20px; }
                .footer { text-align: center; margin-top: 20px; padding-top: 8px; border-top: 1px solid #ddd; font-size: 9px; }
            </style>
            </head>
            <body>
                <div class="print-header">
                    <h1>CleanTrack by Alam Flora</h1>
                    <p>Smart Waste Collection System • Pahang</p>
                    <h3>Contractor Performance Report</h3>
                </div>
                ${cloneSection.outerHTML}
                <div class="footer">This is a computer-generated report. Valid without signature.</div>
            </body>
            </html>
        `);
        printWindow.document.close();
        printWindow.print();
    }
}

function exportReport() {
    let csv = "CleanTrack Report\n";
    csv += `Generated,${new Date().toLocaleString()}\n`;
    csv += `Period,${document.getElementById('startDate').value} to ${document.getElementById('endDate').value}\n\n`;
    csv += "Metric,Value\n";
    csv += `Total Residents,<?php echo $overall['total_residents']; ?>\n`;
    csv += `Active Contractors,<?php echo $overall['total_contractors']; ?>\n`;
    csv += `Jobs Completed,<?php echo $overall['completed_jobs']; ?>\n`;
    csv += `Overall Rating,<?php echo number_format($overall['avg_rating'] ?? 0, 1); ?>\n`;
    csv += `Total Complaints,<?php echo $overall['total_complaints']; ?>\n`;
    csv += `Resolution Rate,<?php echo round(($overall['completed_complaints'] / max($overall['total_complaints'],1)) * 100); ?>%\n`;
    const blob = new Blob([csv], { type: 'text/csv' });
    const link = document.createElement('a');
    link.href = URL.createObjectURL(blob);
    link.download = `cleantrack_report_<?php echo date('Y-m-d'); ?>.csv`;
    link.click();
}
</script>

<?php include '../includes/footer.php'; ?>