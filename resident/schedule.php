<?php
require_once '../config/database.php';
$title = "Collection Schedule";
include '../includes/header.php';

// Get filter parameter
$filter_city = isset($_GET['city']) ? mysqli_real_escape_string($conn, $_GET['city']) : '';

// Get resident's area to highlight
$user_area_query = "SELECT area FROM users WHERE id = $user_id";
$user_area_result = $conn->query($user_area_query);
$user_area = ($user_area_result && $user_area_result->num_rows > 0) ? $user_area_result->fetch_assoc()['area'] : '';

// Get schedules from database (no auto-insert every time)
$where = "WHERE a.state = 'Pahang' AND a.status = 'active'";
if (!empty($filter_city)) {
    $where .= " AND a.city = '$filter_city'";
}

$query = "SELECT 
    a.id, a.area_name, a.city, a.state, a.postcode, a.collection_day, a.collection_time,
    (SELECT COUNT(*) FROM complaints WHERE area_id = a.id AND status = 'pending') as pending_count
    FROM areas a
    $where
    ORDER BY FIELD(a.city, 'Kuantan', 'Pekan', 'Gambang'), a.area_name";

$result = $conn->query($query);

// Get cities for filter
$cities = $conn->query("SELECT DISTINCT city FROM areas WHERE state = 'Pahang' AND status = 'active' ORDER BY city");

$total = $result ? $result->num_rows : 0;
?>

<style>
    /* ============================================ */
    /* SCHEDULE PAGE - CONSISTENT WITH DASHBOARD */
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
    
    /* Hours Banner */
    .hours-banner {
        background: linear-gradient(135deg, #00A651, #4CAF50);
        border-radius: 16px;
        padding: 1rem 1.5rem;
        margin-bottom: 1.5rem;
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 1rem;
        color: white;
    }
    
    .hours-banner .time {
        font-size: 1rem;
        font-weight: 600;
    }
    
    .hours-banner .break-time {
        background: rgba(255,255,255,0.2);
        padding: 0.3rem 1rem;
        border-radius: 30px;
        font-size: 0.8rem;
    }
    
    .hours-banner i {
        margin-right: 5px;
    }
    
    /* Filter Bar */
    .filter-bar {
        background: white;
        border-radius: 16px;
        padding: 1rem 1.5rem;
        margin-bottom: 1.5rem;
        box-shadow: var(--alam-shadow);
        border: 1px solid var(--alam-border);
    }
    
    .filter-form {
        display: flex;
        gap: 1rem;
        align-items: flex-end;
        flex-wrap: wrap;
    }
    
    .filter-group {
        flex: 1;
        min-width: 200px;
    }
    
    .filter-group label {
        display: block;
        margin-bottom: 0.5rem;
        font-weight: 600;
        font-size: 0.8rem;
        color: var(--alam-text);
    }
    
    .filter-group label i {
        color: var(--alam-green);
        margin-right: 5px;
    }
    
    .filter-group select {
        width: 100%;
        padding: 0.7rem 1rem;
        border: 1.5px solid var(--alam-border);
        border-radius: 12px;
        background: white;
        font-family: inherit;
        font-size: 0.85rem;
    }
    
    .filter-group select:focus {
        outline: none;
        border-color: var(--alam-green);
    }
    
    .btn-filter {
        padding: 0.7rem 1.5rem;
        background: var(--alam-green);
        color: white;
        border: none;
        border-radius: 12px;
        cursor: pointer;
        font-weight: 600;
        font-size: 0.85rem;
        transition: all 0.3s;
    }
    
    .btn-filter:hover {
        background: var(--alam-green-dark);
    }
    
    .btn-reset {
        background: #f1f5f9;
        color: var(--alam-text);
        text-decoration: none;
        display: inline-flex;
        align-items: center;
        gap: 5px;
        padding: 0.7rem 1.5rem;
        border-radius: 12px;
        font-weight: 500;
        font-size: 0.85rem;
        transition: all 0.3s;
    }
    
    .btn-reset:hover {
        background: #e2e8f0;
    }
    
    .result-count {
        margin-top: 1rem;
        padding-top: 1rem;
        font-size: 0.8rem;
        text-align: center;
        border-top: 1px solid var(--alam-border);
        color: var(--alam-text-light);
    }
    
    /* Schedule Grid */
    .schedule-grid {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(350px, 1fr));
        gap: 1.5rem;
    }
    
    /* Schedule Card */
    .schedule-card {
        background: white;
        border-radius: 20px;
        overflow: hidden;
        box-shadow: var(--alam-shadow);
        border: 1px solid var(--alam-border);
        transition: all 0.3s;
    }
    
    .schedule-card:hover {
        transform: translateY(-3px);
        box-shadow: var(--alam-shadow-hover);
    }
    
    .schedule-card.highlight {
        border: 2px solid var(--alam-green);
        box-shadow: 0 4px 15px rgba(0,166,81,0.2);
    }
    
    .card-header {
        background: linear-gradient(135deg, #f8fafc, #E8F5E9);
        padding: 1rem 1.2rem;
        border-bottom: 1px solid var(--alam-border);
    }
    
    .card-header .area-name {
        font-size: 1.1rem;
        font-weight: 700;
        color: var(--alam-text);
        margin-bottom: 0.3rem;
        display: flex;
        align-items: center;
        gap: 8px;
    }
    
    .card-header .area-name i {
        color: var(--alam-green);
    }
    
    .card-header .location {
        font-size: 0.75rem;
        color: var(--alam-text-light);
        display: flex;
        align-items: center;
        gap: 8px;
        flex-wrap: wrap;
    }
    
    .card-header .location i {
        color: var(--alam-text-light);
        font-size: 0.7rem;
    }
    
    .your-area-badge {
        background: var(--alam-green);
        color: white;
        font-size: 0.6rem;
        padding: 0.2rem 0.6rem;
        border-radius: 30px;
        font-weight: 600;
    }
    
    .card-body {
        padding: 1.2rem;
    }
    
    /* Schedule Item */
    .schedule-list {
        display: flex;
        flex-direction: column;
        gap: 0.6rem;
        margin-bottom: 1rem;
    }
    
    .schedule-item {
        display: flex;
        align-items: center;
        justify-content: space-between;
        padding: 0.6rem 1rem;
        background: #f8fafc;
        border-radius: 12px;
        border-left: 3px solid var(--alam-green);
    }
    
    .schedule-day {
        font-weight: 600;
        color: var(--alam-text);
        font-size: 0.85rem;
    }
    
    .schedule-day i {
        width: 25px;
        color: var(--alam-green);
        font-size: 0.8rem;
    }
    
    .schedule-time {
        background: white;
        padding: 0.2rem 0.8rem;
        border-radius: 20px;
        font-size: 0.7rem;
        font-weight: 600;
        color: var(--alam-green);
        border: 1px solid var(--alam-border);
    }
    
    /* Badges */
    .badge-container {
        display: flex;
        gap: 0.5rem;
        flex-wrap: wrap;
        margin-top: 0.5rem;
    }
    
    .frequency-badge {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        background: #dcfce7;
        color: #166534;
        padding: 0.3rem 0.8rem;
        border-radius: 20px;
        font-size: 0.7rem;
        font-weight: 600;
    }
    
    .pending-badge {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        background: #FEF3C7;
        color: #D97706;
        padding: 0.3rem 0.8rem;
        border-radius: 20px;
        font-size: 0.7rem;
        font-weight: 600;
    }
    
    /* No Schedule */
    .no-schedule {
        text-align: center;
        padding: 1rem;
        color: var(--alam-text-light);
        font-size: 0.8rem;
    }
    
    /* Empty State */
    .empty-state {
        text-align: center;
        padding: 3rem;
        background: white;
        border-radius: 20px;
        border: 1px solid var(--alam-border);
        grid-column: 1 / -1;
    }
    
    .empty-state i {
        font-size: 3rem;
        color: var(--alam-green);
        opacity: 0.3;
        margin-bottom: 1rem;
    }
    
    .empty-state h3 {
        color: var(--alam-text);
        margin-bottom: 0.5rem;
        font-size: 1.2rem;
    }
    
    .empty-state p {
        color: var(--alam-text-light);
        margin-bottom: 1.5rem;
    }
    
    /* Responsive */
    @media (max-width: 768px) {
        .filter-form {
            flex-direction: column;
        }
        
        .btn-filter, .btn-reset {
            width: 100%;
            text-align: center;
            justify-content: center;
        }
        
        .hours-banner {
            flex-direction: column;
            text-align: center;
        }
        
        .schedule-grid {
            grid-template-columns: 1fr;
        }
        
        .page-header h2 {
            font-size: 1.3rem;
        }
        
        .schedule-item {
            flex-direction: column;
            align-items: flex-start;
            gap: 0.5rem;
        }
        
        .schedule-time {
            align-self: flex-start;
        }
    }
    
    @media (max-width: 480px) {
        .card-header .area-name {
            font-size: 1rem;
        }
        
        .badge-container {
            flex-direction: column;
        }
        
        .frequency-badge, .pending-badge {
            justify-content: center;
        }
    }
</style>

<div class="page-header">
    <h2>
        <i class="fas fa-calendar-alt"></i>
        Waste Collection Schedule
    </h2>
    <p>View scheduled collection days and times for your area</p>
</div>

<!-- Operation Hours Banner -->
<div class="hours-banner">
    <div><i class="fas fa-clock"></i> <strong>Operation Hours</strong></div>
    <div class="time"><i class="fas fa-sun"></i> 8:30 AM - 4:30 PM</div>
    <div class="break-time"><i class="fas fa-utensils"></i> Break: 1:00-2:00 PM (Mon-Thu & Sat) | 12:30-2:30 PM (Fri)</div>
    <div><i class="fas fa-calendar-check"></i> Monday - Saturday</div>
</div>

<!-- Filter Bar -->
<div class="filter-bar">
    <form method="GET" action="" class="filter-form">
        <div class="filter-group">
            <label><i class="fas fa-city"></i> Filter by District</label>
            <select name="city">
                <option value="">All Districts</option>
                <?php 
                if ($cities && $cities->num_rows > 0) {
                    $cities->data_seek(0);
                    while($city = $cities->fetch_assoc()): 
                ?>
                    <option value="<?php echo htmlspecialchars($city['city']); ?>" <?php echo $filter_city == $city['city'] ? 'selected' : ''; ?>>
                        <?php echo htmlspecialchars($city['city']); ?>
                    </option>
                <?php 
                    endwhile;
                } 
                ?>
            </select>
        </div>
        <div class="filter-group">
            <button type="submit" class="btn-filter"><i class="fas fa-search"></i> Apply Filter</button>
        </div>
        <?php if (!empty($filter_city)): ?>
            <div class="filter-group">
                <a href="schedule.php" class="btn-reset"><i class="fas fa-times"></i> Clear Filter</a>
            </div>
        <?php endif; ?>
    </form>
    <div class="result-count">
        <i class="fas fa-map-marker-alt"></i> Found <strong><?php echo $total; ?></strong> collection areas 
        <?php if (!empty($filter_city)): ?>in <strong><?php echo htmlspecialchars($filter_city); ?></strong><?php endif; ?>
    </div>
</div>

<!-- Schedule Grid -->
<div class="schedule-grid">
    <?php if ($result && $total > 0): ?>
        <?php while($area = $result->fetch_assoc()): 
            // Parse collection days and times
            $days = !empty($area['collection_day']) ? explode(',', $area['collection_day']) : [];
            $times = !empty($area['collection_time']) ? explode(',', $area['collection_time']) : [];
            
            // Combine days and times
            $schedule_items = [];
            for($i = 0; $i < count($days); $i++) {
                if (!empty($days[$i])) {
                    $schedule_items[] = [
                        'day' => trim($days[$i]),
                        'time' => isset($times[$i]) ? trim($times[$i]) : '8:30 AM - 10:30 AM'
                    ];
                }
            }
            
            // Sort by day order
            $day_order = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'];
            usort($schedule_items, function($a, $b) use ($day_order) {
                return array_search($a['day'], $day_order) - array_search($b['day'], $day_order);
            });
            
            // Check if this is user's area
            $is_user_area = (stripos($user_area, $area['area_name']) !== false);
        ?>
            <div class="schedule-card <?php echo $is_user_area ? 'highlight' : ''; ?>">
                <div class="card-header">
                    <div class="area-name">
                        <i class="fas fa-trash-alt"></i> 
                        <?php echo htmlspecialchars($area['area_name']); ?>
                        <?php if ($is_user_area): ?>
                            <span class="your-area-badge"><i class="fas fa-home"></i> Your Area</span>
                        <?php endif; ?>
                    </div>
                    <div class="location">
                        <span><i class="fas fa-map-marker-alt"></i> <?php echo htmlspecialchars($area['city']); ?>, <?php echo htmlspecialchars($area['state']); ?></span>
                        <?php if ($area['postcode']): ?>
                            <span><i class="fas fa-mail-bulk"></i> <?php echo $area['postcode']; ?></span>
                        <?php endif; ?>
                    </div>
                </div>
                
                <div class="card-body">
                    <?php if (!empty($schedule_items)): ?>
                        <div class="schedule-list">
                            <?php foreach($schedule_items as $item): ?>
                            <div class="schedule-item">
                                <div class="schedule-day">
                                    <i class="fas fa-calendar-day"></i> <?php echo $item['day']; ?>
                                </div>
                                <div class="schedule-time">
                                    <i class="fas fa-clock"></i> <?php echo $item['time']; ?>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                        
                        <div class="badge-container">
                            <span class="frequency-badge">
                                <i class="fas fa-truck"></i> <?php echo count($schedule_items); ?>x per week
                            </span>
                            <?php if ($area['pending_count'] > 0): ?>
                                <span class="pending-badge">
                                    <i class="fas fa-exclamation-triangle"></i> <?php echo $area['pending_count']; ?> pending complaints
                                </span>
                            <?php endif; ?>
                        </div>
                    <?php else: ?>
                        <div class="no-schedule">
                            <i class="fas fa-calendar-times"></i>
                            <p>No schedule available for this area</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        <?php endwhile; ?>
    <?php else: ?>
        <div class="empty-state">
            <i class="fas fa-calendar-times"></i>
            <h3>No Schedule Found</h3>
            <p>No collection schedule available for your area</p>
            <a href="report.php" class="btn-filter" style="display: inline-block; text-decoration: none;">
                <i class="fas fa-exclamation-triangle"></i> Report Issue
            </a>
        </div>
    <?php endif; ?>
</div>

<script>
// Highlight user's area on load
document.addEventListener('DOMContentLoaded', function() {
    const highlightCard = document.querySelector('.schedule-card.highlight');
    if (highlightCard) {
        highlightCard.scrollIntoView({ behavior: 'smooth', block: 'center' });
    }
});
</script>

<?php include '../includes/footer.php'; ?>