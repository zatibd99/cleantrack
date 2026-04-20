<?php
require_once '../config/database.php';
$title = "Complaint Details";
include '../includes/header.php';

$complaint_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

if (!$complaint_id) {
    header("Location: my-complaints.php");
    exit();
}

// Get complaint details
$query = "SELECT c.*, a.area_name, a.collection_day, a.collection_time,
          u.full_name as contractor_name, u.phone as contractor_phone
          FROM complaints c
          LEFT JOIN areas a ON c.area_id = a.id
          LEFT JOIN jobs j ON c.id = j.complaint_id
          LEFT JOIN users u ON j.contractor_id = u.id
          WHERE c.id = $complaint_id AND c.resident_id = $user_id";
$result = $conn->query($query);

if (!$result || $result->num_rows == 0) {
    header("Location: my-complaints.php");
    exit();
}

$complaint = $result->fetch_assoc();

// Get job info if exists
$job_query = "SELECT * FROM jobs WHERE complaint_id = $complaint_id";
$job_result = $conn->query($job_query);
$job = $job_result ? $job_result->fetch_assoc() : null;

// Initialize tracking variables
$tracking_result = null;
$tracking_data = null;

// Get tracking history if job exists
if ($job) {
    $tracking_query = "SELECT * FROM tracking WHERE job_id = " . $job['id'] . " ORDER BY created_at DESC";
    $tracking_result = $conn->query($tracking_query);
    
    // Get latest tracking for live location
    if ($tracking_result && $tracking_result->num_rows > 0) {
        $tracking_data = $tracking_result->fetch_assoc();
        // Reset pointer for timeline loop
        $tracking_result->data_seek(0);
    }
}

// Check if feedback exists
$feedback = null;
if ($job && $job['status'] == 'completed') {
    $feedback_query = "SELECT * FROM feedback WHERE job_id = " . $job['id'];
    $feedback_result = $conn->query($feedback_query);
    $feedback = $feedback_result ? $feedback_result->fetch_assoc() : null;
}
?>

<style>
    /* ============================================ */
    /* COMPLAINT DETAILS - CONSISTENT WITH DASHBOARD */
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
    
    .complaint-no {
        font-size: 1.2rem;
        font-weight: 700;
        color: var(--alam-green);
        background: var(--alam-green-soft);
        padding: 0.3rem 1rem;
        border-radius: 40px;
        display: inline-block;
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
    
    /* Detail Grid */
    .detail-grid {
        display: grid;
        grid-template-columns: repeat(2, 1fr);
        gap: 1rem;
        margin-bottom: 1.5rem;
    }
    
    .detail-item {
        background: #f8fafc;
        padding: 0.8rem 1rem;
        border-radius: 12px;
        border: 1px solid var(--alam-border);
    }
    
    .detail-item .label {
        color: var(--alam-text-light);
        font-size: 0.7rem;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        margin-bottom: 0.3rem;
        display: flex;
        align-items: center;
        gap: 5px;
    }
    
    .detail-item .label i {
        color: var(--alam-green);
        font-size: 0.7rem;
    }
    
    .detail-item .value {
        color: var(--alam-text);
        font-weight: 600;
        font-size: 0.9rem;
        word-break: break-word;
    }
    
    /* Description Box */
    .description-box {
        background: #f8fafc;
        padding: 1rem;
        border-radius: 12px;
        margin-bottom: 1rem;
        border: 1px solid var(--alam-border);
    }
    
    .description-box h4 {
        font-size: 0.9rem;
        font-weight: 600;
        color: var(--alam-green);
        margin-bottom: 0.5rem;
        display: flex;
        align-items: center;
        gap: 8px;
    }
    
    .description-box p {
        font-size: 0.9rem;
        line-height: 1.5;
        color: var(--alam-text);
        margin: 0;
    }
    
    /* Image Box */
    .image-box {
        margin-bottom: 1rem;
    }
    
    .image-box h4 {
        font-size: 0.9rem;
        font-weight: 600;
        color: var(--alam-green);
        margin-bottom: 0.5rem;
        display: flex;
        align-items: center;
        gap: 8px;
    }
    
    .image-box img {
        max-width: 100%;
        max-height: 300px;
        border-radius: 12px;
        border: 1px solid var(--alam-border);
        cursor: pointer;
        transition: transform 0.2s;
    }
    
    .image-box img:hover {
        transform: scale(1.02);
    }
    
    /* Section Title */
    .section-title {
        font-size: 1rem;
        font-weight: 600;
        color: var(--alam-text);
        margin-bottom: 1rem;
        display: flex;
        align-items: center;
        gap: 8px;
        padding-bottom: 0.5rem;
        border-bottom: 2px solid var(--alam-green-soft);
    }
    
    .section-title i {
        color: var(--alam-green);
        font-size: 1rem;
    }
    
    /* Timeline */
    .timeline {
        position: relative;
        padding-left: 2rem;
    }
    
    .timeline:before {
        content: '';
        position: absolute;
        left: 0.5rem;
        top: 0;
        bottom: 0;
        width: 2px;
        background: var(--alam-border);
    }
    
    .timeline-item {
        position: relative;
        padding-bottom: 1rem;
        margin-bottom: 1rem;
    }
    
    .timeline-item:last-child {
        padding-bottom: 0;
        margin-bottom: 0;
    }
    
    .timeline-icon {
        position: absolute;
        left: -2rem;
        top: 0;
        width: 32px;
        height: 32px;
        background: white;
        border: 2px solid var(--alam-green);
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        color: var(--alam-green);
        background: white;
    }
    
    .timeline-content {
        background: #f8fafc;
        padding: 0.8rem 1rem;
        border-radius: 12px;
        border: 1px solid var(--alam-border);
    }
    
    .timeline-title {
        font-weight: 600;
        color: var(--alam-text);
        font-size: 0.85rem;
        margin-bottom: 0.2rem;
    }
    
    .timeline-time {
        font-size: 0.7rem;
        color: var(--alam-text-light);
    }
    
    /* Feedback Box */
    .feedback-box {
        background: #F0FDF4;
        border: 1px solid #DCFCE7;
        border-radius: 12px;
        padding: 1rem;
        margin-top: 1rem;
    }
    
    .feedback-rating {
        display: flex;
        align-items: center;
        gap: 0.3rem;
        margin-bottom: 0.5rem;
    }
    
    .feedback-rating .star {
        color: #F59E0B;
        font-size: 1rem;
    }
    
    .feedback-comment {
        font-size: 0.85rem;
        color: var(--alam-text);
        font-style: italic;
    }
    
    /* Action Buttons */
    .action-buttons {
        display: flex;
        gap: 1rem;
        margin-top: 1rem;
        flex-wrap: wrap;
    }
    
    .btn-action {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        padding: 0.7rem 1.5rem;
        border-radius: 40px;
        text-decoration: none;
        font-weight: 600;
        font-size: 0.85rem;
        transition: all 0.3s;
    }
    
    .btn-track {
        background: var(--alam-green);
        color: white;
    }
    
    .btn-track:hover {
        background: var(--alam-green-dark);
        transform: translateY(-2px);
    }
    
    .btn-rate {
        background: #F59E0B;
        color: white;
    }
    
    .btn-rate:hover {
        background: #D97706;
        transform: translateY(-2px);
    }
    
    .btn-back {
        background: #f1f5f9;
        color: var(--alam-text);
        border: 1px solid var(--alam-border);
    }
    
    .btn-back:hover {
        background: #e2e8f0;
        transform: translateY(-2px);
    }
    
    /* Resolved Box */
    .resolved-box {
        background: #D1FAE5;
        color: #059669;
        padding: 0.8rem 1rem;
        border-radius: 12px;
        margin-top: 1rem;
        display: flex;
        align-items: center;
        gap: 10px;
        font-size: 0.85rem;
        font-weight: 500;
    }
    
    /* Empty State */
    .empty-tracking {
        text-align: center;
        padding: 2rem;
        color: var(--alam-text-light);
        font-size: 0.85rem;
    }
    
    /* Modal for Image */
    .image-modal {
        display: none;
        position: fixed;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        background: rgba(0,0,0,0.9);
        z-index: 1000;
        cursor: pointer;
        align-items: center;
        justify-content: center;
    }
    
    .image-modal img {
        max-width: 90%;
        max-height: 90%;
        border-radius: 8px;
    }
    
    .image-modal.active {
        display: flex;
    }
    
    /* Responsive */
    @media (max-width: 768px) {
        .detail-container {
            padding: 0;
        }
        
        .detail-card {
            padding: 1rem;
        }
        
        .detail-grid {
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
        
        .action-buttons {
            flex-direction: column;
        }
        
        .btn-action {
            justify-content: center;
        }
        
        .timeline {
            padding-left: 1.5rem;
        }
        
        .timeline-icon {
            width: 28px;
            height: 28px;
            left: -1.5rem;
        }
        
        .timeline-icon i {
            font-size: 0.7rem;
        }
    }
    
    @media (max-width: 480px) {
        .detail-card {
            padding: 0.8rem;
        }
        
        .complaint-no {
            font-size: 1rem;
        }
        
        .section-title {
            font-size: 0.9rem;
        }
    }
</style>

<div class="detail-container">
    <div class="page-header">
        <h2>
            <i class="fas fa-file-alt"></i>
            Complaint Details
        </h2>
        <p>View complete information about your complaint</p>
    </div>
    
    <!-- Main Complaint Card -->
    <div class="detail-card">
        <div class="card-header">
            <div>
                <span class="complaint-no">#<?php echo str_pad($complaint['id'], 4, '0', STR_PAD_LEFT); ?></span>
                <span class="complaint-no" style="margin-left: 0.5rem; background: #f1f5f9; color: var(--alam-text-light);">
                    <?php echo $complaint['complaint_no']; ?>
                </span>
            </div>
            <span class="status-badge status-<?php echo $complaint['status']; ?>">
                <i class="fas fa-<?php 
                    echo $complaint['status'] == 'pending' ? 'clock' : 
                        ($complaint['status'] == 'assigned' ? 'tasks' : 
                        ($complaint['status'] == 'in_progress' ? 'spinner' : 'check')); 
                ?>"></i>
                <?php echo ucfirst(str_replace('_', ' ', $complaint['status'])); ?>
            </span>
        </div>
        
        <div class="detail-grid">
            <div class="detail-item">
                <div class="label"><i class="fas fa-calendar"></i> Date Reported</div>
                <div class="value"><?php echo date('d M Y, h:i A', strtotime($complaint['created_at'])); ?></div>
            </div>
            <div class="detail-item">
                <div class="label"><i class="fas fa-map-pin"></i> Area</div>
                <div class="value"><?php echo $complaint['area_name'] ?? 'Not specified'; ?></div>
            </div>
            <div class="detail-item">
                <div class="label"><i class="fas fa-location-dot"></i> Location</div>
                <div class="value"><?php echo htmlspecialchars($complaint['location_address']); ?></div>
            </div>
            <div class="detail-item">
                <div class="label"><i class="fas fa-trash-alt"></i> Waste Type</div>
                <div class="value"><?php echo ucfirst($complaint['waste_type'] ?? 'Household'); ?></div>
            </div>
            <div class="detail-item">
                <div class="label"><i class="fas fa-clock"></i> Days Ago</div>
                <div class="value"><?php echo ceil((time() - strtotime($complaint['created_at'])) / (60 * 60 * 24)); ?> days</div>
            </div>
            <div class="detail-item">
                <div class="label"><i class="fas fa-sync-alt"></i> Last Updated</div>
                <div class="value"><?php echo $complaint['updated_at'] ? date('d M Y, h:i A', strtotime($complaint['updated_at'])) : 'No updates'; ?></div>
            </div>
        </div>
        
        <div class="description-box">
            <h4><i class="fas fa-pencil-alt"></i> Description</h4>
            <p><?php echo nl2br(htmlspecialchars($complaint['description'])); ?></p>
        </div>
        
        <?php if ($complaint['image_url'] && $complaint['image_url'] != 'NULL' && !empty($complaint['image_url'])): ?>
        <div class="image-box">
            <h4><i class="fas fa-image"></i> Attached Image</h4>
            <img src="../uploads/complaints/<?php echo $complaint['image_url']; ?>" alt="Complaint Image" id="complaintImage" style="cursor: pointer;">
        </div>
        <?php endif; ?>
        
        <?php if ($complaint['status'] == 'completed'): ?>
        <div class="resolved-box">
            <i class="fas fa-check-circle"></i>
            Complaint resolved successfully!
        </div>
        <?php endif; ?>
    </div>
    
    <!-- Job Information Card (if job exists) -->
    <?php if ($job): ?>
    <div class="detail-card">
        <div class="section-title">
            <i class="fas fa-truck"></i>
            Job Information
        </div>
        
        <div class="detail-grid">
            <div class="detail-item">
                <div class="label"><i class="fas fa-user"></i> Contractor</div>
                <div class="value"><?php echo htmlspecialchars($complaint['contractor_name'] ?? 'Not assigned'); ?></div>
            </div>
            <div class="detail-item">
                <div class="label"><i class="fas fa-phone"></i> Contact</div>
                <div class="value">
                    <?php if ($complaint['contractor_phone']): ?>
                        <a href="tel:<?php echo $complaint['contractor_phone']; ?>" style="color: var(--alam-green); text-decoration: none;">
                            <?php echo $complaint['contractor_phone']; ?>
                        </a>
                    <?php else: ?>
                        Not available
                    <?php endif; ?>
                </div>
            </div>
            <div class="detail-item">
                <div class="label"><i class="fas fa-chart-line"></i> Job Status</div>
                <div class="value">
                    <span class="status-badge status-<?php echo $job['status']; ?>">
                        <i class="fas fa-<?php echo $job['status'] == 'completed' ? 'check' : ($job['status'] == 'started' ? 'play' : 'clock'); ?>"></i>
                        <?php echo ucfirst(str_replace('_', ' ', $job['status'])); ?>
                    </span>
                </div>
            </div>
            <div class="detail-item">
                <div class="label"><i class="fas fa-hourglass-start"></i> Started At</div>
                <div class="value"><?php echo $job['started_at'] ? date('d M Y, h:i A', strtotime($job['started_at'])) : 'Not started yet'; ?></div>
            </div>
        </div>
        
        <!-- Action Buttons -->
        <div class="action-buttons">
            <?php if ($job['status'] == 'started'): ?>
                <a href="track-job.php?job=<?php echo $job['id']; ?>" class="btn-action btn-track">
                    <i class="fas fa-map-marker-alt"></i> Track Live Location
                </a>
            <?php endif; ?>
            
            <?php if ($job['status'] == 'completed' && !$feedback): ?>
                <a href="rate-job.php?job=<?php echo $job['id']; ?>" class="btn-action btn-rate">
                    <i class="fas fa-star"></i> Rate Contractor
                </a>
            <?php endif; ?>
        </div>
    </div>
    <?php endif; ?>
    
    <!-- Feedback Card (if exists) -->
    <?php if ($feedback): ?>
    <div class="detail-card">
        <div class="section-title">
            <i class="fas fa-star"></i>
            Your Feedback
        </div>
        
        <div class="feedback-box">
            <div class="feedback-rating">
                <?php for($i = 1; $i <= 5; $i++): ?>
                    <i class="fas fa-star star" style="color: <?php echo $i <= $feedback['rating'] ? '#F59E0B' : '#E2E8F0'; ?>"></i>
                <?php endfor; ?>
                <span style="margin-left: 0.5rem; font-weight: 600;"><?php echo $feedback['rating']; ?>/5</span>
            </div>
            <?php if ($feedback['comment']): ?>
                <div class="feedback-comment">
                    "<?php echo htmlspecialchars($feedback['comment']); ?>"
                </div>
            <?php endif; ?>
            <div style="font-size: 0.7rem; color: var(--alam-text-light); margin-top: 0.5rem;">
                <i class="fas fa-calendar"></i> Submitted on <?php echo date('d M Y', strtotime($feedback['created_at'])); ?>
            </div>
        </div>
    </div>
    <?php endif; ?>
    
    <!-- Tracking Timeline (if exists) - FIXED with isset() check -->
    <?php if (isset($tracking_result) && $tracking_result && $tracking_result->num_rows > 0): ?>
    <div class="detail-card">
        <div class="section-title">
            <i class="fas fa-history"></i>
            Tracking History
        </div>
        
        <div class="timeline">
            <?php 
            // Reset pointer to beginning
            $tracking_result->data_seek(0);
            while($track = $tracking_result->fetch_assoc()): 
            ?>
            <div class="timeline-item">
                <div class="timeline-icon">
                    <i class="fas fa-map-marker-alt"></i>
                </div>
                <div class="timeline-content">
                    <div class="timeline-title">
                        <?php echo isset($track['status']) && $track['status'] == 'arrived' ? 'Arrived at location' : 'In transit'; ?>
                    </div>
                    <div class="timeline-time">
                        <i class="far fa-clock"></i> <?php echo date('d M Y, h:i A', strtotime($track['created_at'])); ?>
                    </div>
                </div>
            </div>
            <?php endwhile; ?>
        </div>
    </div>
    <?php endif; ?>
    
    <!-- Back Button -->
    <div style="text-align: center; margin-top: 1rem;">
        <a href="my-complaints.php" class="btn-action btn-back">
            <i class="fas fa-arrow-left"></i> Back to My Complaints
        </a>
    </div>
</div>

<!-- Image Modal -->
<div id="imageModal" class="image-modal" onclick="closeModal()">
    <img id="modalImage" src="">
</div>

<script>
// Image modal
const complaintImage = document.getElementById('complaintImage');
const modal = document.getElementById('imageModal');
const modalImage = document.getElementById('modalImage');

if (complaintImage) {
    complaintImage.addEventListener('click', function() {
        modalImage.src = this.src;
        modal.classList.add('active');
    });
}

function closeModal() {
    modal.classList.remove('active');
}

// Close modal with ESC key
document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape' && modal.classList.contains('active')) {
        closeModal();
    }
});
</script>

<?php include '../includes/footer.php'; ?>