<?php
require_once '../config/database.php';
$title = "My Performance";
include '../includes/header.php';

// Check if user is contractor
if ($_SESSION['user_type'] != 'contractor') {
    header("Location: ../login.php");
    exit();
}

$contractor_id = $user_id;

// Get overall stats
$stats_query = "SELECT 
                COUNT(*) as total_jobs,
                SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) as completed_jobs,
                SUM(CASE WHEN status = 'cancelled' THEN 1 ELSE 0 END) as cancelled_jobs,
                SUM(CASE WHEN status = 'started' THEN 1 ELSE 0 END) as active_jobs,
                AVG(CASE WHEN status = 'completed' THEN TIMESTAMPDIFF(MINUTE, started_at, completed_at) ELSE NULL END) as avg_completion_time_minutes
                FROM jobs WHERE contractor_id = $contractor_id";
$stats_result = $conn->query($stats_query);
$stats = $stats_result->fetch_assoc();

// Initialize stats with defaults
$stats['total_jobs'] = $stats['total_jobs'] ?? 0;
$stats['completed_jobs'] = $stats['completed_jobs'] ?? 0;
$stats['cancelled_jobs'] = $stats['cancelled_jobs'] ?? 0;
$stats['active_jobs'] = $stats['active_jobs'] ?? 0;
$stats['avg_completion_time_minutes'] = round($stats['avg_completion_time_minutes'] ?? 0);

// Convert average completion time to hours and minutes format
$avg_time_display = '--';
if ($stats['avg_completion_time_minutes'] > 0) {
    $hours = floor($stats['avg_completion_time_minutes'] / 60);
    $minutes = $stats['avg_completion_time_minutes'] % 60;
    
    if ($hours > 0) {
        $avg_time_display = $hours . 'h ' . $minutes . 'm';
    } else {
        $avg_time_display = $minutes . ' min';
    }
}

// Get monthly performance
$monthly_query = "SELECT 
                  DATE_FORMAT(assigned_at, '%Y-%m') as month,
                  DATE_FORMAT(assigned_at, '%b %Y') as month_name,
                  COUNT(*) as total,
                  SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) as completed
                  FROM jobs 
                  WHERE contractor_id = $contractor_id 
                  GROUP BY DATE_FORMAT(assigned_at, '%Y-%m')
                  ORDER BY month ASC
                  LIMIT 12";
$monthly_result = $conn->query($monthly_query);

// Get ratings
$ratings_query = "SELECT 
                  COALESCE(AVG(f.rating), 0) as avg_rating, 
                  COUNT(f.id) as total_ratings 
                  FROM jobs j
                  LEFT JOIN feedback f ON j.id = f.job_id
                  WHERE j.contractor_id = $contractor_id";
$ratings_result = $conn->query($ratings_query);
$ratings = $ratings_result->fetch_assoc();
$ratings['avg_rating'] = floatval($ratings['avg_rating'] ?? 0);
$ratings['total_ratings'] = $ratings['total_ratings'] ?? 0;

// Calculate completion rate
$completion_rate = $stats['total_jobs'] > 0 
    ? round(($stats['completed_jobs'] / $stats['total_jobs']) * 100, 1) 
    : 0;

// Prepare monthly data for charts
$months = [];
$completed_data = [];
$total_data = [];

if ($monthly_result && $monthly_result->num_rows > 0) {
    while($row = $monthly_result->fetch_assoc()) {
        $months[] = $row['month_name'];
        $completed_data[] = $row['completed'];
        $total_data[] = $row['total'];
    }
} else {
    $months = ['No Data'];
    $completed_data = [0];
    $total_data = [0];
}

// Get rating distribution
$rating_distribution = [5 => 0, 4 => 0, 3 => 0, 2 => 0, 1 => 0];
if ($ratings['total_ratings'] > 0) {
    $dist_query = "SELECT f.rating, COUNT(*) as count 
                   FROM jobs j
                   JOIN feedback f ON j.id = f.job_id
                   WHERE j.contractor_id = $contractor_id
                   GROUP BY f.rating";
    $dist_result = $conn->query($dist_query);
    while($row = $dist_result->fetch_assoc()) {
        $rating_distribution[$row['rating']] = $row['count'];
    }
}

// Get recent feedback
$recent_feedback = null;
if ($ratings['total_ratings'] > 0) {
    $recent_query = "SELECT f.*, j.complaint_id, DATE_FORMAT(f.created_at, '%d %b %Y') as date
                     FROM jobs j
                     JOIN feedback f ON j.id = f.job_id
                     WHERE j.contractor_id = $contractor_id
                     ORDER BY f.created_at DESC
                     LIMIT 5";
    $recent_feedback = $conn->query($recent_query);
}

// Calculate achievement level
$level = 'Bronze';
if ($completion_rate >= 90) $level = 'Platinum';
elseif ($completion_rate >= 75) $level = 'Gold';
elseif ($completion_rate >= 50) $level = 'Silver';

// Calculate next milestone
$next_milestone = (floor($stats['completed_jobs'] / 10) + 1) * 10;
$jobs_needed = $next_milestone - $stats['completed_jobs'];
if ($jobs_needed <= 0) $jobs_needed = 0;
?>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>

<style>
    /* ============================================ */
    /* PERFORMANCE PAGE - CONSISTENT WITH DASHBOARD */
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
        --alam-shadow-hover: 0 10px 25px -5px rgba(0,0,0,0.1);
    }

    .performance-container {
        max-width: 1200px;
        margin: 0 auto;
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
    
    .stat-card:nth-child(1) { border-left: 4px solid #3B82F6; background: linear-gradient(135deg, #ffffff 0%, #EFF6FF 100%); }
    .stat-card:nth-child(2) { border-left: 4px solid #10B981; background: linear-gradient(135deg, #ffffff 0%, #ECFDF5 100%); }
    .stat-card:nth-child(3) { border-left: 4px solid #F59E0B; background: linear-gradient(135deg, #ffffff 0%, #FFFBEB 100%); }
    .stat-card:nth-child(4) { border-left: 4px solid #8B5CF6; background: linear-gradient(135deg, #ffffff 0%, #F5F3FF 100%); }
    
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
    .stat-card:nth-child(2) .stat-info h3 { color: #10B981; }
    .stat-card:nth-child(3) .stat-info h3 { color: #F59E0B; }
    .stat-card:nth-child(4) .stat-info h3 { color: #8B5CF6; }
    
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
    .stat-card:nth-child(2) .stat-icon { background: #D1FAE5; }
    .stat-card:nth-child(3) .stat-icon { background: #FEF3C7; }
    .stat-card:nth-child(4) .stat-icon { background: #EDE9FE; }
    
    .stat-icon i {
        font-size: 1.3rem;
    }
    
    .stat-card:nth-child(1) .stat-icon i { color: #3B82F6; }
    .stat-card:nth-child(2) .stat-icon i { color: #10B981; }
    .stat-card:nth-child(3) .stat-icon i { color: #F59E0B; }
    .stat-card:nth-child(4) .stat-icon i { color: #8B5CF6; }

    /* Chart Grid */
    .chart-grid {
        display: grid;
        grid-template-columns: 2fr 1fr;
        gap: 1rem;
        margin-bottom: 1.5rem;
    }
    
    .chart-card {
        background: white;
        border-radius: 16px;
        padding: 1rem;
        box-shadow: var(--alam-shadow);
        border: 1px solid var(--alam-border);
    }
    
    .chart-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 1rem;
        padding-bottom: 0.5rem;
        border-bottom: 2px solid var(--alam-green-soft);
        flex-wrap: wrap;
        gap: 0.5rem;
    }
    
    .chart-header h3 {
        font-size: 1rem;
        font-weight: 600;
        color: var(--alam-text);
        display: flex;
        align-items: center;
        gap: 8px;
    }
    
    .chart-header h3 i {
        color: var(--alam-green);
    }
    
    .chart-container {
        position: relative;
        height: 250px;
        width: 100%;
    }
    
    /* Progress Circle Card */
    .progress-card {
        background: linear-gradient(135deg, #00A651, #4CAF50);
        border-radius: 16px;
        padding: 1rem;
        color: white;
        display: flex;
        flex-direction: column;
        justify-content: center;
        align-items: center;
        text-align: center;
    }
    
    .progress-title {
        font-size: 1rem;
        font-weight: 600;
        margin-bottom: 1rem;
    }
    
    .circle-progress {
        width: 150px;
        height: 150px;
        margin: 0 auto 1rem;
        position: relative;
    }
    
    .circle-progress svg {
        width: 150px;
        height: 150px;
        transform: rotate(-90deg);
    }
    
    .circle-progress circle {
        fill: none;
        stroke-width: 8;
        stroke-linecap: round;
    }
    
    .circle-bg {
        stroke: rgba(255,255,255,0.2);
    }
    
    .circle-fill {
        stroke: white;
        stroke-dasharray: 414;
        stroke-dashoffset: <?php echo 414 - (414 * $completion_rate / 100); ?>;
        transition: stroke-dashoffset 1s;
    }
    
    .progress-percentage {
        position: absolute;
        top: 50%;
        left: 50%;
        transform: translate(-50%, -50%);
        font-size: 2rem;
        font-weight: 700;
        color: white;
    }
    
    .progress-stats {
        display: flex;
        justify-content: center;
        gap: 1.5rem;
        margin-top: 0.5rem;
    }
    
    .progress-stat-item {
        text-align: center;
    }
    
    .progress-stat-value {
        font-size: 1.2rem;
        font-weight: 700;
    }
    
    .progress-stat-label {
        font-size: 0.7rem;
        opacity: 0.9;
    }
    
    /* Rating Section */
    .rating-section {
        background: white;
        border-radius: 16px;
        padding: 1rem;
        margin-bottom: 1.5rem;
        border: 1px solid var(--alam-border);
    }
    
    .rating-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 1rem;
        padding-bottom: 0.5rem;
        border-bottom: 2px solid var(--alam-green-soft);
        flex-wrap: wrap;
        gap: 0.5rem;
    }
    
    .rating-header h3 {
        font-size: 1rem;
        font-weight: 600;
        color: var(--alam-text);
        display: flex;
        align-items: center;
        gap: 8px;
    }
    
    .rating-header h3 i {
        color: #F59E0B;
    }
    
    .rating-overview {
        display: flex;
        align-items: center;
        gap: 2rem;
        flex-wrap: wrap;
    }
    
    .rating-score {
        text-align: center;
        min-width: 150px;
    }
    
    .rating-number {
        font-size: 3rem;
        font-weight: 700;
        color: #F59E0B;
        line-height: 1;
    }
    
    .rating-stars {
        color: #F59E0B;
        font-size: 1.2rem;
        letter-spacing: 2px;
        margin: 0.3rem 0;
    }
    
    .rating-count {
        font-size: 0.7rem;
        color: var(--alam-text-light);
    }
    
    .rating-bars {
        flex: 1;
        min-width: 200px;
    }
    
    .rating-bar-item {
        display: flex;
        align-items: center;
        gap: 0.5rem;
        margin: 0.5rem 0;
    }
    
    .rating-bar-label {
        width: 50px;
        font-size: 0.7rem;
        color: var(--alam-text);
    }
    
    .rating-bar-container {
        flex: 1;
        height: 6px;
        background: #e2e8f0;
        border-radius: 10px;
        overflow: hidden;
    }
    
    .rating-bar-fill {
        height: 100%;
        background: #F59E0B;
        border-radius: 10px;
        transition: width 1s;
    }
    
    .rating-bar-percent {
        width: 40px;
        text-align: right;
        font-size: 0.7rem;
        color: var(--alam-text-light);
    }
    
    /* Empty Rating */
    .empty-rating {
        text-align: center;
        padding: 2rem;
        background: white;
        border-radius: 16px;
        margin-bottom: 1.5rem;
        border: 1px solid var(--alam-border);
    }
    
    .empty-rating i {
        font-size: 3rem;
        color: var(--alam-green);
        opacity: 0.3;
        margin-bottom: 0.5rem;
    }
    
    .empty-rating h3 {
        font-size: 1rem;
        color: var(--alam-text);
        margin-bottom: 0.3rem;
    }
    
    .empty-rating p {
        font-size: 0.8rem;
        color: var(--alam-text-light);
    }
    
    /* Feedback Section */
    .feedback-section {
        background: white;
        border-radius: 16px;
        padding: 1rem;
        margin-bottom: 1.5rem;
        border: 1px solid var(--alam-border);
    }
    
    .feedback-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 1rem;
        padding-bottom: 0.5rem;
        border-bottom: 2px solid var(--alam-green-soft);
    }
    
    .feedback-header h3 {
        font-size: 1rem;
        font-weight: 600;
        color: var(--alam-text);
        display: flex;
        align-items: center;
        gap: 8px;
    }
    
    .feedback-header h3 i {
        color: var(--alam-green);
    }
    
    .feedback-card {
        background: #f8fafc;
        border-radius: 12px;
        padding: 0.8rem;
        margin-bottom: 0.8rem;
        border-left: 3px solid #F59E0B;
    }
    
    .feedback-card:last-child {
        margin-bottom: 0;
    }
    
    .feedback-rating {
        color: #F59E0B;
        font-size: 0.8rem;
        letter-spacing: 2px;
        margin-bottom: 0.3rem;
    }
    
    .feedback-date {
        font-size: 0.7rem;
        color: var(--alam-text-light);
        float: right;
    }
    
    .feedback-comment {
        font-size: 0.8rem;
        color: var(--alam-text);
        font-style: italic;
        margin: 0.3rem 0;
    }
    
    .feedback-job {
        font-size: 0.7rem;
        color: var(--alam-text-light);
    }
    
    /* Insights Grid */
    .insights-grid {
        display: grid;
        grid-template-columns: repeat(3, 1fr);
        gap: 1rem;
        margin-bottom: 1rem;
    }
    
    .insight-card {
        background: white;
        border-radius: 16px;
        padding: 1rem;
        text-align: center;
        border: 1px solid var(--alam-border);
        transition: all 0.3s;
    }
    
    .insight-card:hover {
        transform: translateY(-3px);
        box-shadow: var(--alam-shadow-hover);
    }
    
    .insight-icon {
        width: 50px;
        height: 50px;
        background: var(--alam-green-soft);
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        margin: 0 auto 0.5rem;
    }
    
    .insight-icon i {
        font-size: 1.3rem;
        color: var(--alam-green);
    }
    
    .insight-value {
        font-size: 1.3rem;
        font-weight: 700;
        color: var(--alam-green);
        margin-bottom: 0.2rem;
    }
    
    .insight-label {
        font-size: 0.7rem;
        color: var(--alam-text-light);
    }
    
    .achievement-badge {
        background: var(--alam-green-soft);
        padding: 0.3rem 0.8rem;
        border-radius: 30px;
        font-size: 0.7rem;
        font-weight: 500;
        color: var(--alam-green);
    }
    
    /* Button */
    .btn-start {
        background: var(--alam-green);
        color: white;
        padding: 0.5rem 1rem;
        border-radius: 40px;
        text-decoration: none;
        font-size: 0.8rem;
        font-weight: 500;
        display: inline-block;
        transition: all 0.3s;
    }
    
    .btn-start:hover {
        background: var(--alam-green-dark);
        transform: translateY(-2px);
    }
    
    /* Responsive */
    @media (max-width: 1024px) {
        .stats-grid {
            grid-template-columns: repeat(2, 1fr);
        }
        
        .chart-grid {
            grid-template-columns: 1fr;
        }
        
        .insights-grid {
            grid-template-columns: repeat(2, 1fr);
        }
    }
    
    @media (max-width: 768px) {
        .stats-grid {
            grid-template-columns: repeat(2, 1fr);
            gap: 0.8rem;
        }
        
        .chart-grid {
            grid-template-columns: 1fr;
        }
        
        .insights-grid {
            grid-template-columns: 1fr;
        }
        
        .rating-overview {
            flex-direction: column;
            gap: 1rem;
        }
        
        .page-header h2 {
            font-size: 1.3rem;
        }
        
        .stat-info h3 {
            font-size: 1.4rem;
        }
        
        .rating-number {
            font-size: 2.5rem;
        }
        
        .circle-progress {
            width: 120px;
            height: 120px;
        }
        
        .circle-progress svg {
            width: 120px;
            height: 120px;
        }
        
        .progress-percentage {
            font-size: 1.5rem;
        }
    }
    
    @media (max-width: 480px) {
        .stats-grid {
            grid-template-columns: 1fr;
        }
        
        .stat-card {
            padding: 0.8rem;
        }
        
        .stat-info h3 {
            font-size: 1.2rem;
        }
    }
</style>

<div class="performance-container">
    <div class="page-header">
        <h2>
            <i class="fas fa-chart-line"></i>
            My Performance
        </h2>
        <p>Track your achievements and service quality</p>
    </div>
    
    <!-- Stats Cards -->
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
                <h3><?php echo number_format($stats['completed_jobs']); ?></h3>
                <p>Completed</p>
                <small><?php echo $completion_rate; ?>% rate</small>
            </div>
            <div class="stat-icon">
                <i class="fas fa-check-circle"></i>
            </div>
        </div>
        
        <div class="stat-card">
            <div class="stat-info">
                <h3><?php echo $avg_time_display; ?></h3>
                <p>Avg. Time</p>
                <small>Per job</small>
            </div>
            <div class="stat-icon">
                <i class="fas fa-clock"></i>
            </div>
        </div>
        
        <div class="stat-card">
            <div class="stat-info">
                <h3><?php echo number_format($ratings['avg_rating'], 1); ?> ⭐</h3>
                <p>Rating</p>
                <small>From <?php echo $ratings['total_ratings']; ?> reviews</small>
            </div>
            <div class="stat-icon">
                <i class="fas fa-star"></i>
            </div>
        </div>
    </div>
    
    <!-- Charts Grid -->
    <div class="chart-grid">
        <!-- Monthly Performance Chart -->
        <div class="chart-card">
            <div class="chart-header">
                <h3><i class="fas fa-chart-line"></i> Monthly Performance</h3>
                <span class="achievement-badge"><i class="fas fa-calendar"></i> Last 12 months</span>
            </div>
            <div class="chart-container">
                <canvas id="monthlyChart"></canvas>
            </div>
        </div>
        
        <!-- Progress Circle -->
        <div class="progress-card">
            <div class="progress-title">Completion Rate</div>
            <div class="circle-progress">
                <svg viewBox="0 0 150 150">
                    <circle class="circle-bg" cx="75" cy="75" r="66"></circle>
                    <circle class="circle-fill" cx="75" cy="75" r="66"></circle>
                </svg>
                <div class="progress-percentage"><?php echo $completion_rate; ?>%</div>
            </div>
            <div class="progress-stats">
                <div class="progress-stat-item">
                    <div class="progress-stat-value"><?php echo $stats['completed_jobs']; ?></div>
                    <div class="progress-stat-label">Completed</div>
                </div>
                <div class="progress-stat-item">
                    <div class="progress-stat-value"><?php echo $stats['total_jobs'] - $stats['completed_jobs']; ?></div>
                    <div class="progress-stat-label">Pending</div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Rating Section -->
    <?php if ($ratings['total_ratings'] > 0): ?>
    <div class="rating-section">
        <div class="rating-header">
            <h3><i class="fas fa-star"></i> Customer Satisfaction</h3>
            <span class="achievement-badge">
                <i class="fas fa-medal"></i>
                <?php 
                if ($ratings['avg_rating'] >= 4.5) echo 'Excellent';
                elseif ($ratings['avg_rating'] >= 4.0) echo 'Great';
                elseif ($ratings['avg_rating'] >= 3.0) echo 'Good';
                else echo 'Needs Improvement';
                ?>
            </span>
        </div>
        
        <div class="rating-overview">
            <div class="rating-score">
                <div class="rating-number"><?php echo number_format($ratings['avg_rating'], 1); ?></div>
                <div class="rating-stars">
                    <?php 
                    $fullStars = floor($ratings['avg_rating']);
                    for($i = 1; $i <= 5; $i++):
                        if ($i <= $fullStars) {
                            echo '★';
                        } else {
                            echo '☆';
                        }
                    endfor;
                    ?>
                </div>
                <div class="rating-count">from <?php echo $ratings['total_ratings']; ?> reviews</div>
            </div>
            
            <div class="rating-bars">
                <?php for($star = 5; $star >= 1; $star--): 
                    $count = $rating_distribution[$star] ?? 0;
                    $percentage = $ratings['total_ratings'] > 0 ? round(($count / $ratings['total_ratings']) * 100) : 0;
                ?>
                <div class="rating-bar-item">
                    <span class="rating-bar-label"><?php echo $star; ?> ★</span>
                    <div class="rating-bar-container">
                        <div class="rating-bar-fill" style="width: <?php echo $percentage; ?>%;"></div>
                    </div>
                    <span class="rating-bar-percent"><?php echo $percentage; ?>%</span>
                </div>
                <?php endfor; ?>
            </div>
        </div>
    </div>
    <?php else: ?>
    <div class="empty-rating">
        <i class="fas fa-star"></i>
        <h3>No Ratings Yet</h3>
        <p>Complete jobs to receive ratings from residents</p>
        <?php if ($stats['completed_jobs'] == 0): ?>
            <a href="my-jobs.php" class="btn-start" style="margin-top: 0.5rem;">
                <i class="fas fa-truck"></i> View Jobs
            </a>
        <?php endif; ?>
    </div>
    <?php endif; ?>
    
    <!-- Recent Feedback -->
    <?php if ($recent_feedback && $recent_feedback->num_rows > 0): ?>
    <div class="feedback-section">
        <div class="feedback-header">
            <h3><i class="fas fa-comment-dots"></i> Recent Feedback</h3>
            <span class="achievement-badge"><?php echo $ratings['total_ratings']; ?> reviews</span>
        </div>
        
        <?php while($fb = $recent_feedback->fetch_assoc()): ?>
        <div class="feedback-card">
            <div class="feedback-rating">
                <?php for($i = 1; $i <= 5; $i++): ?>
                    <?php echo $i <= $fb['rating'] ? '★' : '☆'; ?>
                <?php endfor; ?>
                <span class="feedback-date"><?php echo $fb['date']; ?></span>
            </div>
            <?php if (!empty($fb['comment'])): ?>
            <div class="feedback-comment">
                "<?php echo htmlspecialchars(substr($fb['comment'], 0, 100)); ?>"
            </div>
            <?php endif; ?>
            <div class="feedback-job">
                <i class="fas fa-hashtag"></i> Job #<?php echo str_pad($fb['complaint_id'], 4, '0', STR_PAD_LEFT); ?>
            </div>
        </div>
        <?php endwhile; ?>
    </div>
    <?php endif; ?>
    
    <!-- Insights Grid -->
    <div class="insights-grid">
        <div class="insight-card">
            <div class="insight-icon">
                <i class="fas fa-trophy"></i>
            </div>
            <div class="insight-value"><?php echo $level; ?></div>
            <div class="insight-label">Achievement Level</div>
        </div>
        
        <div class="insight-card">
            <div class="insight-icon">
                <i class="fas fa-bullseye"></i>
            </div>
            <div class="insight-value"><?php echo $jobs_needed; ?></div>
            <div class="insight-label">To Next Milestone</div>
        </div>
        
        <div class="insight-card">
            <div class="insight-icon">
                <i class="fas fa-gauge-high"></i>
            </div>
            <div class="insight-value"><?php echo $avg_time_display; ?></div>
            <div class="insight-label">Avg Completion Time</div>
        </div>
    </div>
</div>

<script>
// Monthly Performance Chart
const ctx = document.getElementById('monthlyChart').getContext('2d');

new Chart(ctx, {
    type: 'bar',
    data: {
        labels: <?php echo json_encode($months); ?>,
        datasets: [{
            label: 'Completed Jobs',
            data: <?php echo json_encode($completed_data); ?>,
            backgroundColor: '#00A651',
            borderRadius: 6,
            barPercentage: 0.7
        }, {
            label: 'Total Jobs',
            data: <?php echo json_encode($total_data); ?>,
            backgroundColor: '#E8F5E9',
            borderRadius: 6,
            barPercentage: 0.7
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
            legend: {
                position: 'top',
                labels: {
                    font: { size: 11 },
                    boxWidth: 12,
                    usePointStyle: true
                }
            },
            tooltip: {
                backgroundColor: '#1e293b',
                titleColor: 'white',
                bodyColor: '#cbd5e1',
                padding: 8,
                cornerRadius: 8,
                callbacks: {
                    label: function(context) {
                        return `${context.dataset.label}: ${context.raw} jobs`;
                    }
                }
            }
        },
        scales: {
            y: {
                beginAtZero: true,
                ticks: { stepSize: 1, font: { size: 10 } },
                grid: { color: '#e2e8f0' }
            },
            x: {
                ticks: { font: { size: 10 } },
                grid: { display: false }
            }
        }
    }
});
</script>

<?php include '../includes/footer.php'; ?>