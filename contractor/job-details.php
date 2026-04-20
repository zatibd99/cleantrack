<?php
require_once '../config/database.php';
$title = "Job Details";
include '../includes/header.php';

// Check if user is contractor
if ($_SESSION['user_type'] != 'contractor') {
    header("Location: ../login.php");
    exit();
}

$job_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

if (!$job_id) {
    echo '<script>window.location.href = "dashboard.php";</script>';
    exit();
}

$contractor_id = $user_id;

// Get job details
$query = "SELECT j.*, c.description, c.location_address, c.latitude, c.longitude, c.complaint_no,
          u.full_name as resident_name, u.phone as resident_phone, u.address as resident_address,
          a.area_name
          FROM jobs j
          JOIN complaints c ON j.complaint_id = c.id
          JOIN users u ON c.resident_id = u.id
          LEFT JOIN areas a ON c.area_id = a.id
          WHERE j.id = $job_id AND j.contractor_id = $contractor_id";
$result = $conn->query($query);

if (!$result || $result->num_rows == 0) {
    echo '<script>window.location.href = "dashboard.php";</script>';
    exit();
}

$job = $result->fetch_assoc();

// Get tracking history
$tracking_query = "SELECT * FROM tracking WHERE job_id = $job_id ORDER BY created_at DESC LIMIT 10";
$tracking_result = $conn->query($tracking_query);
$tracking_count = ($tracking_result) ? $tracking_result->num_rows : 0;

// Get feedback if job is completed
$feedback = null;
if ($job['status'] == 'completed') {
    $feedback_query = "SELECT * FROM feedback WHERE job_id = $job_id";
    $feedback_result = $conn->query($feedback_query);
    if ($feedback_result && $feedback_result->num_rows > 0) {
        $feedback = $feedback_result->fetch_assoc();
    }
}

// Calculate duration in hours and minutes
$duration_display = '--';
$duration_hours = 0;
$duration_minutes = 0;

if ($job['status'] == 'completed' && $job['started_at'] && $job['completed_at']) {
    $start = new DateTime($job['started_at']);
    $end = new DateTime($job['completed_at']);
    $interval = $start->diff($end);
    
    $duration_hours = $interval->h;
    $duration_minutes = $interval->i;
    $duration_days = $interval->d;
    
    // Add days to hours if more than 1 day
    if ($duration_days > 0) {
        $duration_hours += ($duration_days * 24);
    }
    
    if ($duration_hours > 0) {
        $duration_display = $duration_hours . ' hour' . ($duration_hours > 1 ? 's' : '');
        if ($duration_minutes > 0) {
            $duration_display .= ' ' . $duration_minutes . ' minute' . ($duration_minutes > 1 ? 's' : '');
        }
    } else {
        $duration_display = $duration_minutes . ' minute' . ($duration_minutes != 1 ? 's' : '');
    }
}
?>

<style>
    /* ============================================ */
    /* JOB DETAILS - CONSISTENT WITH DASHBOARD */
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

    .detail-container {
        max-width: 900px;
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
    
    /* Card */
    .detail-card {
        background: white;
        border-radius: 20px;
        padding: 1.5rem;
        box-shadow: var(--alam-shadow);
        border: 1px solid var(--alam-border);
        margin-bottom: 1.5rem;
    }
    
    /* Card Header */
    .card-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 1.5rem;
        padding-bottom: 1rem;
        border-bottom: 2px solid var(--alam-green-soft);
        flex-wrap: wrap;
        gap: 1rem;
    }
    
    .job-id-badge {
        background: var(--alam-green);
        color: white;
        padding: 0.3rem 1rem;
        border-radius: 30px;
        font-size: 0.85rem;
        font-weight: 600;
        display: inline-flex;
        align-items: center;
        gap: 5px;
    }
    
    .duration-badge {
        background: #3B82F6;
        color: white;
        padding: 0.3rem 1rem;
        border-radius: 30px;
        font-size: 0.75rem;
        display: inline-flex;
        align-items: center;
        gap: 5px;
    }
    
    /* Status Badge Large */
    .status-badge-large {
        padding: 0.4rem 1.2rem;
        border-radius: 40px;
        font-size: 0.85rem;
        font-weight: 600;
        display: inline-flex;
        align-items: center;
        gap: 8px;
    }
    
    .status-assigned { background: #FEF3C7; color: #D97706; }
    .status-started { background: #DBEAFE; color: #2563EB; }
    .status-completed { background: #D1FAE5; color: #059669; }
    
    /* Info Grid */
    .info-grid {
        display: grid;
        grid-template-columns: repeat(2, 1fr);
        gap: 1rem;
        margin-bottom: 1.5rem;
    }
    
    .info-item {
        background: #f8fafc;
        padding: 0.8rem 1rem;
        border-radius: 12px;
        border: 1px solid var(--alam-border);
    }
    
    .info-item .label {
        color: var(--alam-text-light);
        font-size: 0.7rem;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        margin-bottom: 0.3rem;
        display: flex;
        align-items: center;
        gap: 5px;
    }
    
    .info-item .label i {
        color: var(--alam-green);
        font-size: 0.7rem;
    }
    
    .info-item .value {
        color: var(--alam-text);
        font-weight: 600;
        font-size: 0.9rem;
        word-break: break-word;
    }
    
    .info-item .value a {
        color: var(--alam-text);
        text-decoration: none;
    }
    
    .info-item .value a:hover {
        color: var(--alam-green);
    }
    
    /* Description Box */
    .description-box {
        background: #f8fafc;
        padding: 1rem;
        border-radius: 12px;
        margin-bottom: 1.5rem;
        border: 1px solid var(--alam-border);
    }
    
    .description-box .label {
        font-size: 0.75rem;
        font-weight: 600;
        color: var(--alam-green);
        margin-bottom: 0.5rem;
        display: flex;
        align-items: center;
        gap: 5px;
    }
    
    .description-box p {
        font-size: 0.9rem;
        line-height: 1.5;
        color: var(--alam-text);
        margin: 0;
    }
    
    /* Action Buttons */
    .job-actions {
        display: flex;
        gap: 1rem;
        flex-wrap: wrap;
        margin-top: 0.5rem;
    }
    
    .btn-start {
        background: var(--alam-green);
        color: white;
        padding: 0.7rem 1.5rem;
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
    
    .btn-start:hover {
        background: var(--alam-green-dark);
        transform: translateY(-2px);
    }
    
    .btn-complete {
        background: #F59E0B;
        color: white;
        padding: 0.7rem 1.5rem;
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
    
    .btn-complete:hover {
        background: #D97706;
        transform: translateY(-2px);
    }
    
    .btn-track {
        background: #3B82F6;
        color: white;
        padding: 0.7rem 1.5rem;
        border-radius: 40px;
        text-decoration: none;
        font-weight: 600;
        font-size: 0.85rem;
        display: inline-flex;
        align-items: center;
        gap: 8px;
        transition: all 0.3s;
    }
    
    .btn-track:hover {
        background: #2563EB;
        transform: translateY(-2px);
    }
    
    .btn-back {
        background: #f1f5f9;
        color: var(--alam-text);
        padding: 0.7rem 1.5rem;
        border-radius: 40px;
        text-decoration: none;
        font-weight: 500;
        font-size: 0.85rem;
        display: inline-flex;
        align-items: center;
        gap: 8px;
        transition: all 0.3s;
    }
    
    .btn-back:hover {
        background: #e2e8f0;
    }
    
    /* Feedback Card */
    .feedback-card {
        background: #FFFBEB;
        border-left: 4px solid #F59E0B;
    }
    
    .feedback-card h3 {
        font-size: 1rem;
        font-weight: 600;
        color: var(--alam-text);
        margin-bottom: 1rem;
        display: flex;
        align-items: center;
        gap: 8px;
    }
    
    .rating-stars {
        display: flex;
        align-items: center;
        gap: 5px;
        margin-bottom: 1rem;
    }
    
    .rating-stars i {
        font-size: 1.2rem;
    }
    
    .rating-stars .star-filled { color: #F59E0B; }
    .rating-stars .star-empty { color: #E2E8F0; }
    
    .feedback-comment {
        background: white;
        padding: 1rem;
        border-radius: 12px;
        font-style: italic;
        color: var(--alam-text);
        font-size: 0.9rem;
        line-height: 1.5;
        border: 1px solid var(--alam-border);
    }
    
    /* Tracking History */
    .tracking-history {
        margin-top: 0.5rem;
    }
    
    .history-item {
        display: flex;
        justify-content: space-between;
        align-items: center;
        padding: 0.7rem 0;
        border-bottom: 1px solid var(--alam-border);
        flex-wrap: wrap;
        gap: 0.5rem;
    }
    
    .history-item:last-child {
        border-bottom: none;
    }
    
    .history-coords {
        font-family: monospace;
        font-size: 0.8rem;
        color: var(--alam-text);
        display: flex;
        align-items: center;
        gap: 5px;
    }
    
    .history-coords i {
        color: var(--alam-green);
    }
    
    .history-time {
        font-size: 0.7rem;
        color: var(--alam-text-light);
        display: flex;
        align-items: center;
        gap: 5px;
    }
    
    /* Stats Mini Grid */
    .stats-mini-grid {
        display: grid;
        grid-template-columns: repeat(3, 1fr);
        gap: 1rem;
    }
    
    .stat-mini {
        text-align: center;
        padding: 1rem;
        background: #f8fafc;
        border-radius: 12px;
        border: 1px solid var(--alam-border);
    }
    
    .stat-mini .number {
        font-size: 1.5rem;
        font-weight: 700;
        color: var(--alam-green);
    }
    
    .stat-mini .label {
        font-size: 0.7rem;
        color: var(--alam-text-light);
        margin-top: 0.3rem;
    }
    
    /* Empty State */
    .empty-state {
        text-align: center;
        padding: 2rem;
        color: #94a3b8;
    }
    
    .empty-state i {
        font-size: 2rem;
        margin-bottom: 0.5rem;
        opacity: 0.5;
    }
    
    /* Responsive */
    @media (max-width: 768px) {
        .detail-container {
            padding: 0;
        }
        
        .detail-card {
            padding: 1rem;
        }
        
        .info-grid {
            grid-template-columns: 1fr;
            gap: 0.8rem;
        }
        
        .card-header {
            flex-direction: column;
            align-items: flex-start;
        }
        
        .page-header h2 {
            font-size: 1.3rem;
        }
        
        .job-actions {
            flex-direction: column;
        }
        
        .btn-start, .btn-complete, .btn-track, .btn-back {
            width: 100%;
            justify-content: center;
        }
        
        .stats-mini-grid {
            grid-template-columns: 1fr;
            gap: 0.8rem;
        }
        
        .history-item {
            flex-direction: column;
            align-items: flex-start;
        }
    }
</style>

<div class="detail-container">
    <div class="page-header">
        <h2>
            <i class="fas fa-clipboard-list"></i>
            Job Details
        </h2>
        <p>View complete information about this job</p>
    </div>
    
    <!-- Main Job Card -->
    <div class="detail-card">
        <div class="card-header">
            <div>
                <span class="job-id-badge">
                    <i class="fas fa-hashtag"></i> 
                    <?php echo $job['complaint_no'] ?? 'JOB-' . str_pad($job['complaint_id'], 4, '0', STR_PAD_LEFT); ?>
                </span>
                <?php if ($job['status'] == 'completed'): ?>
                    <span class="duration-badge">
                        <i class="fas fa-hourglass-half"></i> <?php echo $duration_display; ?>
                    </span>
                <?php endif; ?>
            </div>
            <span class="status-badge-large status-<?php echo $job['status']; ?>">
                <i class="fas fa-<?php 
                    echo $job['status'] == 'assigned' ? 'clock' : 
                        ($job['status'] == 'started' ? 'play' : 'check'); 
                ?>"></i>
                <?php echo ucfirst($job['status']); ?>
            </span>
        </div>
        
        <div class="info-grid">
            <div class="info-item">
                <div class="label"><i class="fas fa-calendar-alt"></i> Assigned Date</div>
                <div class="value"><?php echo date('d M Y, h:i A', strtotime($job['assigned_at'])); ?></div>
            </div>
            
            <?php if ($job['started_at']): ?>
            <div class="info-item">
                <div class="label"><i class="fas fa-play-circle"></i> Started At</div>
                <div class="value"><?php echo date('d M Y, h:i A', strtotime($job['started_at'])); ?></div>
            </div>
            <?php endif; ?>
            
            <?php if ($job['completed_at']): ?>
            <div class="info-item">
                <div class="label"><i class="fas fa-check-circle"></i> Completed At</div>
                <div class="value"><?php echo date('d M Y, h:i A', strtotime($job['completed_at'])); ?></div>
            </div>
            <?php endif; ?>
            
            <?php if ($job['status'] == 'completed'): ?>
            <div class="info-item">
                <div class="label"><i class="fas fa-hourglass-half"></i> Total Duration</div>
                <div class="value"><?php echo $duration_display; ?></div>
            </div>
            <?php endif; ?>
            
            <div class="info-item">
                <div class="label"><i class="fas fa-user"></i> Resident</div>
                <div class="value"><?php echo htmlspecialchars($job['resident_name']); ?></div>
            </div>
            
            <div class="info-item">
                <div class="label"><i class="fas fa-phone"></i> Contact</div>
                <div class="value">
                    <a href="tel:<?php echo $job['resident_phone']; ?>"><?php echo $job['resident_phone']; ?></a>
                </div>
            </div>
            
            <div class="info-item" style="grid-column: span 2;">
                <div class="label"><i class="fas fa-map-marker-alt"></i> Location Address</div>
                <div class="value"><?php echo htmlspecialchars($job['location_address']); ?></div>
            </div>
            
            <?php if ($job['area_name']): ?>
            <div class="info-item">
                <div class="label"><i class="fas fa-map-pin"></i> Area</div>
                <div class="value"><?php echo htmlspecialchars($job['area_name']); ?></div>
            </div>
            <?php endif; ?>
        </div>
        
        <div class="description-box">
            <div class="label"><i class="fas fa-align-left"></i> Job Description</div>
            <p><?php echo nl2br(htmlspecialchars($job['description'])); ?></p>
        </div>
        
        <div class="job-actions">
            <?php if ($job['status'] == 'assigned'): ?>
                <a href="start-job.php?id=<?php echo $job['id']; ?>" class="btn-start" onclick="return confirm('Start this job? Resident will be notified.')">
                    <i class="fas fa-play"></i> Start Job
                </a>
            <?php elseif ($job['status'] == 'started'): ?>
                <button onclick="updateLocationForJob(<?php echo $job['id']; ?>)" class="btn-start" style="background: #3B82F6;">
                    <i class="fas fa-map-marker-alt"></i> Update Location
                </button>
                <a href="complete-job.php?id=<?php echo $job['id']; ?>" class="btn-complete" onclick="return confirm('Complete this job?')">
                    <i class="fas fa-check-circle"></i> Complete Job
                </a>
                <a href="tracking.php?id=<?php echo $job['id']; ?>" class="btn-track">
                    <i class="fas fa-map-marker-alt"></i> Live Tracking
                </a>
            <?php endif; ?>
            
            <a href="my-jobs.php" class="btn-back">
                <i class="fas fa-arrow-left"></i> Back to My Jobs
            </a>
        </div>
    </div>
    
    <!-- Feedback Section (if job completed and has feedback) -->
    <?php if ($feedback): ?>
    <div class="detail-card feedback-card">
        <h3><i class="fas fa-star" style="color: #F59E0B;"></i> Resident Feedback</h3>
        
        <div class="rating-stars">
            <?php for($i = 1; $i <= 5; $i++): ?>
                <?php if ($i <= $feedback['rating']): ?>
                    <i class="fas fa-star star-filled"></i>
                <?php else: ?>
                    <i class="far fa-star star-empty"></i>
                <?php endif; ?>
            <?php endfor; ?>
            <span style="margin-left: 0.5rem; font-weight: 600;">(<?php echo $feedback['rating']; ?>/5)</span>
        </div>
        
        <?php if (!empty($feedback['comment'])): ?>
            <div class="feedback-comment">
                <i class="fas fa-quote-left" style="color: #94a3b8; margin-right: 5px;"></i>
                <?php echo htmlspecialchars($feedback['comment']); ?>
                <i class="fas fa-quote-right" style="color: #94a3b8; margin-left: 5px;"></i>
            </div>
        <?php endif; ?>
        
        <p style="font-size: 0.7rem; color: var(--alam-text-light); margin-top: 0.8rem;">
            <i class="fas fa-clock"></i> Feedback given on <?php echo date('d M Y, h:i A', strtotime($feedback['created_at'])); ?>
        </p>
    </div>
    <?php endif; ?>
    
    <!-- Tracking History Section -->
    <?php if ($tracking_result && $tracking_count > 0): ?>
    <div class="detail-card">
        <h3 style="font-size: 1rem; font-weight: 600; margin-bottom: 1rem; display: flex; align-items: center; gap: 8px;">
            <i class="fas fa-history" style="color: var(--alam-green);"></i>
            Location History
            <span style="font-size: 0.7rem; font-weight: normal; color: var(--alam-text-light);">(Last <?php echo min(10, $tracking_count); ?> updates)</span>
        </h3>
        
        <div class="tracking-history">
            <?php 
            $tracking_result->data_seek(0);
            while($track = $tracking_result->fetch_assoc()): 
            ?>
            <div class="history-item">
                <div class="history-coords">
                    <i class="fas fa-map-pin"></i>
                    Lat: <?php echo $track['latitude']; ?>, Lng: <?php echo $track['longitude']; ?>
                </div>
                <div class="history-time">
                    <i class="far fa-clock"></i> <?php echo date('h:i:s A', strtotime($track['created_at'])); ?>
                </div>
            </div>
            <?php endwhile; ?>
        </div>
        
        <?php if ($tracking_count >= 10): ?>
            <p style="text-align: center; margin-top: 1rem; font-size: 0.7rem; color: var(--alam-text-light);">
                <i class="fas fa-info-circle"></i> Showing last 10 locations
            </p>
        <?php endif; ?>
    </div>
    <?php endif; ?>
    
    <!-- Job Statistics (if completed) -->
    <?php if ($job['status'] == 'completed'): ?>
    <div class="detail-card">
        <h3 style="font-size: 1rem; font-weight: 600; margin-bottom: 1rem; display: flex; align-items: center; gap: 8px;">
            <i class="fas fa-chart-bar" style="color: var(--alam-green);"></i>
            Job Statistics
        </h3>
        
        <div class="stats-mini-grid">
            <div class="stat-mini">
                <div class="number"><?php echo $duration_display; ?></div>
                <div class="label">Total Duration</div>
            </div>
            
            <div class="stat-mini">
                <div class="number"><?php echo $tracking_count; ?></div>
                <div class="label">Location Updates</div>
            </div>
            
            <div class="stat-mini">
                <div class="number"><?php echo $feedback ? $feedback['rating'] : 'N/A'; ?></div>
                <div class="label">Rating Received</div>
            </div>
        </div>
    </div>
    <?php endif; ?>
</div>

<script>
function updateLocationForJob(jobId) {
    if (!navigator.geolocation) {
        alert('Geolocation is not supported by your browser');
        return;
    }
    
    if (confirm('Update your current location for this job?')) {
        navigator.geolocation.getCurrentPosition(
            function(position) {
                fetch('update-location.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                    },
                    body: JSON.stringify({
                        job_id: jobId,
                        latitude: position.coords.latitude,
                        longitude: position.coords.longitude
                    })
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        alert('Location updated successfully!');
                        location.reload();
                    } else {
                        alert('Error updating location: ' + (data.error || 'Unknown error'));
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    alert('Error updating location. Please try again.');
                });
            },
            function(error) {
                let errorMsg = '';
                switch(error.code) {
                    case error.PERMISSION_DENIED:
                        errorMsg = 'Please enable location access';
                        break;
                    case error.POSITION_UNAVAILABLE:
                        errorMsg = 'Location information unavailable';
                        break;
                    case error.TIMEOUT:
                        errorMsg = 'Location request timed out';
                        break;
                    default:
                        errorMsg = error.message;
                }
                alert('Error getting location: ' + errorMsg);
            },
            {
                enableHighAccuracy: true,
                timeout: 30000
            }
        );
    }
}
</script>

<?php include '../includes/footer.php'; ?>