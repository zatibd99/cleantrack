<?php
require_once '../config/database.php';
$title = "Rate Contractor";
include '../includes/header.php';

$job_id = isset($_GET['job']) ? intval($_GET['job']) : 0;

if (!$job_id) {
    echo '<script>window.location.href = "my-complaints.php";</script>';
    exit();
}

// Get job details
$query = "SELECT j.*, c.description, c.complaint_no, c.location_address,
          u.full_name as contractor_name, u.phone as contractor_phone
          FROM jobs j
          JOIN complaints c ON j.complaint_id = c.id
          JOIN users u ON j.contractor_id = u.id
          WHERE j.id = $job_id AND c.resident_id = $user_id AND j.status = 'completed'";
$result = $conn->query($query);

if (!$result || $result->num_rows == 0) {
    echo '<script>window.location.href = "my-complaints.php";</script>';
    exit();
}

$job = $result->fetch_assoc();

// Check if already rated
$check_query = "SELECT id, rating, comment FROM feedback WHERE job_id = $job_id";
$check_result = $conn->query($check_query);
$already_rated = ($check_result && $check_result->num_rows > 0);
$existing_feedback = $already_rated ? $check_result->fetch_assoc() : null;

// Handle rating submission
if ($_SERVER['REQUEST_METHOD'] == 'POST' && !$already_rated) {
    $rating = intval($_POST['rating']);
    $comment = mysqli_real_escape_string($conn, $_POST['comment']);
    
    if ($rating >= 1 && $rating <= 5) {
        $insert_query = "INSERT INTO feedback (job_id, resident_id, rating, comment, created_at) 
                         VALUES ($job_id, $user_id, $rating, '$comment', NOW())";
        
        if ($conn->query($insert_query)) {
            // Notify contractor
            $notify_query = "INSERT INTO notifications (user_id, title, message, type, created_at) 
                             VALUES ({$job['contractor_id']}, 'New Rating Received', 
                             'You received a $rating-star rating from a resident for job #{$job['complaint_no']}', 'rating', NOW())";
            $conn->query($notify_query);
            
            $_SESSION['success'] = "Thank you for your feedback! Your rating has been submitted.";
            echo '<script>window.location.href = "my-complaints.php?rated=1";</script>';
            exit();
        } else {
            $error = "Failed to submit rating. Please try again.";
        }
    }
}
?>

<style>
    /* ============================================ */
    /* RATE JOB - CONSISTENT WITH DASHBOARD */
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

    .rating-container {
        max-width: 650px;
        margin: 0 auto;
    }
    
    /* Page Header */
    .page-header {
        margin-bottom: 1.5rem;
        text-align: center;
    }
    
    .page-header h2 {
        font-size: 1.5rem;
        font-weight: 700;
        color: var(--alam-text);
        margin-bottom: 0.3rem;
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 10px;
    }
    
    .page-header h2 i {
        color: #F59E0B;
        font-size: 1.5rem;
    }
    
    .page-header p {
        color: var(--alam-text-light);
        font-size: 0.85rem;
    }
    
    /* Rating Card */
    .rating-card {
        background: white;
        border-radius: 20px;
        padding: 1.8rem;
        box-shadow: var(--alam-shadow);
        border: 1px solid var(--alam-border);
    }
    
    /* Already Rated Card */
    .already-rated-card {
        text-align: center;
        padding: 2rem;
    }
    
    .already-rated-icon {
        width: 80px;
        height: 80px;
        background: #D1FAE5;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        margin: 0 auto 1rem;
    }
    
    .already-rated-icon i {
        font-size: 2.5rem;
        color: #059669;
    }
    
    .already-rated-card h3 {
        color: var(--alam-text);
        margin-bottom: 0.5rem;
    }
    
    .already-rated-card p {
        color: var(--alam-text-light);
        margin-bottom: 1.5rem;
    }
    
    .existing-rating {
        background: #F0FDF4;
        border-radius: 12px;
        padding: 1rem;
        margin-top: 1rem;
        text-align: left;
    }
    
    .existing-stars {
        display: flex;
        gap: 0.3rem;
        margin-bottom: 0.5rem;
    }
    
    .existing-stars i {
        color: #F59E0B;
        font-size: 1rem;
    }
    
    /* Job Info Card */
    .job-info-card {
        background: linear-gradient(135deg, #f8fafc, #E8F5E9);
        border-radius: 16px;
        padding: 1.2rem;
        margin-bottom: 1.5rem;
        border: 1px solid rgba(0,166,81,0.2);
    }
    
    .job-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 1rem;
        padding-bottom: 0.5rem;
        border-bottom: 1px solid var(--alam-border);
        flex-wrap: wrap;
        gap: 0.5rem;
    }
    
    .job-complaint-no {
        font-size: 0.9rem;
        font-weight: 600;
        color: var(--alam-green);
        background: white;
        padding: 0.2rem 0.8rem;
        border-radius: 30px;
    }
    
    .job-contractor {
        display: flex;
        align-items: center;
        gap: 1rem;
        margin-bottom: 0.8rem;
        flex-wrap: wrap;
    }
    
    .contractor-avatar {
        width: 50px;
        height: 50px;
        background: var(--alam-green);
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        color: white;
        font-size: 1.3rem;
    }
    
    .contractor-details h4 {
        font-size: 1rem;
        font-weight: 600;
        color: var(--alam-text);
        margin-bottom: 0.2rem;
    }
    
    .contractor-details p {
        font-size: 0.8rem;
        color: var(--alam-text-light);
        display: flex;
        align-items: center;
        gap: 5px;
    }
    
    .contractor-details p i {
        color: var(--alam-green);
        font-size: 0.7rem;
    }
    
    .job-description {
        background: white;
        border-radius: 12px;
        padding: 0.8rem 1rem;
        margin-top: 0.8rem;
        border: 1px solid var(--alam-border);
    }
    
    .job-description .label {
        font-size: 0.7rem;
        color: var(--alam-text-light);
        text-transform: uppercase;
        margin-bottom: 0.3rem;
    }
    
    .job-description p {
        font-size: 0.85rem;
        color: var(--alam-text);
        margin: 0;
    }
    
    /* Rating Question */
    .rating-question {
        text-align: center;
        margin-bottom: 1rem;
    }
    
    .rating-question h3 {
        font-size: 1.1rem;
        color: var(--alam-text);
        margin-bottom: 0.3rem;
    }
    
    .rating-question p {
        font-size: 0.8rem;
        color: var(--alam-text-light);
    }
    
    /* Star Rating */
    .stars-container {
        text-align: center;
        margin-bottom: 1.5rem;
    }
    
    .stars {
        display: inline-flex;
        gap: 0.8rem;
        font-size: 2.5rem;
        cursor: pointer;
    }
    
    .stars i {
        color: #CBD5E1;
        transition: all 0.2s;
        cursor: pointer;
    }
    
    .stars i:hover,
    .stars i.active {
        color: #F59E0B;
        transform: scale(1.1);
    }
    
    .stars i.selected {
        color: #F59E0B;
    }
    
    .rating-text {
        text-align: center;
        margin-top: 0.5rem;
        font-size: 0.85rem;
        font-weight: 500;
    }
    
    .rating-text.poor { color: #EF4444; }
    .rating-text.fair { color: #F59E0B; }
    .rating-text.good { color: #10B981; }
    .rating-text.excellent { color: #00A651; }
    
    /* Comment Box */
    .comment-section {
        margin-bottom: 1.5rem;
    }
    
    .comment-section label {
        display: block;
        font-size: 0.85rem;
        font-weight: 600;
        color: var(--alam-text);
        margin-bottom: 0.5rem;
    }
    
    .comment-section label i {
        color: var(--alam-green);
        margin-right: 5px;
    }
    
    .comment-section textarea {
        width: 100%;
        padding: 0.8rem 1rem;
        border: 1.5px solid var(--alam-border);
        border-radius: 12px;
        font-size: 0.85rem;
        font-family: inherit;
        resize: vertical;
        transition: all 0.2s;
    }
    
    .comment-section textarea:focus {
        border-color: var(--alam-green);
        outline: none;
        box-shadow: 0 0 0 3px rgba(0,166,81,0.1);
    }
    
    /* Submit Button */
    .btn-submit {
        background: var(--alam-green);
        color: white;
        padding: 0.9rem 2rem;
        border: none;
        border-radius: 40px;
        font-size: 0.95rem;
        font-weight: 600;
        cursor: pointer;
        width: 100%;
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
        transition: all 0.3s;
    }
    
    .btn-submit:hover {
        background: var(--alam-green-dark);
        transform: translateY(-2px);
        box-shadow: 0 5px 20px rgba(0,166,81,0.3);
    }
    
    .btn-submit:disabled {
        background: #cbd5e1;
        cursor: not-allowed;
        transform: none;
        box-shadow: none;
    }
    
    .btn-back {
        display: inline-block;
        background: #f1f5f9;
        color: var(--alam-text);
        padding: 0.7rem 1.5rem;
        border-radius: 40px;
        text-decoration: none;
        font-size: 0.85rem;
        font-weight: 500;
        transition: all 0.3s;
        text-align: center;
    }
    
    .btn-back:hover {
        background: #e2e8f0;
        transform: translateY(-2px);
    }
    
    /* Error Message */
    .alert-error {
        background: #FEE2E2;
        color: #DC2626;
        padding: 0.8rem 1rem;
        border-radius: 12px;
        margin-bottom: 1rem;
        display: flex;
        align-items: center;
        gap: 10px;
        font-size: 0.85rem;
        border-left: 4px solid #EF4444;
    }
    
    /* Responsive */
    @media (max-width: 768px) {
        .rating-container {
            padding: 0;
        }
        
        .rating-card {
            padding: 1.2rem;
        }
        
        .stars {
            font-size: 2rem;
            gap: 0.5rem;
        }
        
        .page-header h2 {
            font-size: 1.3rem;
        }
        
        .job-header {
            flex-direction: column;
            align-items: flex-start;
        }
        
        .contractor-avatar {
            width: 40px;
            height: 40px;
            font-size: 1rem;
        }
    }
    
    @media (max-width: 480px) {
        .stars {
            font-size: 1.8rem;
            gap: 0.3rem;
        }
        
        .rating-card {
            padding: 1rem;
        }
    }
</style>

<div class="rating-container">
    <div class="page-header">
        <h2>
            <i class="fas fa-star"></i>
            Rate Your Experience
        </h2>
        <p>Your feedback helps us improve our service quality</p>
    </div>
    
    <div class="rating-card">
        <?php if ($already_rated): ?>
            <!-- Already Rated View -->
            <div class="already-rated-card">
                <div class="already-rated-icon">
                    <i class="fas fa-check-circle"></i>
                </div>
                <h3>Thank You for Your Feedback!</h3>
                <p>You have already rated this job. We appreciate your contribution to improving our service.</p>
                
                <?php if ($existing_feedback): ?>
                <div class="existing-rating">
                    <div class="existing-stars">
                        <?php for($i = 1; $i <= 5; $i++): ?>
                            <i class="fas fa-star" style="color: <?php echo $i <= $existing_feedback['rating'] ? '#F59E0B' : '#E2E8F0'; ?>"></i>
                        <?php endfor; ?>
                        <span style="margin-left: 0.5rem; font-weight: 600;"><?php echo $existing_feedback['rating']; ?>/5</span>
                    </div>
                    <?php if ($existing_feedback['comment']): ?>
                        <p style="font-size: 0.85rem; color: var(--alam-text); margin-top: 0.5rem;">
                            "<?php echo htmlspecialchars($existing_feedback['comment']); ?>"
                        </p>
                    <?php endif; ?>
                    <p style="font-size: 0.7rem; color: var(--alam-text-light); margin-top: 0.5rem;">
                        <i class="far fa-clock"></i> Submitted on <?php echo date('d M Y', strtotime($existing_feedback['created_at'] ?? 'now')); ?>
                    </p>
                </div>
                <?php endif; ?>
                
                <a href="my-complaints.php" class="btn-back" style="margin-top: 1.5rem;">
                    <i class="fas fa-arrow-left"></i> Back to My Complaints
                </a>
            </div>
            
        <?php else: ?>
            
            <!-- Rating Form -->
            <?php if (isset($error)): ?>
                <div class="alert-error">
                    <i class="fas fa-exclamation-circle"></i>
                    <?php echo $error; ?>
                </div>
            <?php endif; ?>
            
            <!-- Job Information -->
            <div class="job-info-card">
                <div class="job-header">
                    <span class="job-complaint-no">
                        <i class="fas fa-file-alt"></i> <?php echo $job['complaint_no']; ?>
                    </span>
                    <span style="font-size: 0.7rem; color: var(--alam-text-light);">
                        <i class="fas fa-check-circle" style="color: #10B981;"></i> Completed
                    </span>
                </div>
                
                <div class="job-contractor">
                    <div class="contractor-avatar">
                        <i class="fas fa-user-hard-hat"></i>
                    </div>
                    <div class="contractor-details">
                        <h4><?php echo htmlspecialchars($job['contractor_name']); ?></h4>
                        <p><i class="fas fa-phone"></i> <?php echo $job['contractor_phone']; ?></p>
                    </div>
                </div>
                
                <div class="job-description">
                    <div class="label"><i class="fas fa-map-marker-alt"></i> Location</div>
                    <p><?php echo htmlspecialchars($job['location_address']); ?></p>
                </div>
                
                <div class="job-description" style="margin-top: 0.5rem;">
                    <div class="label"><i class="fas fa-pencil-alt"></i> Issue Description</div>
                    <p><?php echo htmlspecialchars(substr($job['description'], 0, 100)); ?></p>
                </div>
            </div>
            
            <form method="POST" action="" id="ratingForm">
                <div class="rating-question">
                    <h3>How was your experience?</h3>
                    <p>Your rating helps us recognize good work and improve service quality</p>
                </div>
                
                <div class="stars-container">
                    <div class="stars" id="stars">
                        <i class="far fa-star" data-rating="1"></i>
                        <i class="far fa-star" data-rating="2"></i>
                        <i class="far fa-star" data-rating="3"></i>
                        <i class="far fa-star" data-rating="4"></i>
                        <i class="far fa-star" data-rating="5"></i>
                    </div>
                    <div id="ratingText" class="rating-text"></div>
                </div>
                
                <input type="hidden" name="rating" id="rating" required>
                
                <div class="comment-section">
                    <label><i class="fas fa-comment"></i> Share your experience (Optional)</label>
                    <textarea name="comment" rows="3" placeholder="Tell us what you liked or how we can improve..."></textarea>
                </div>
                
                <button type="submit" class="btn-submit" id="submitBtn" disabled>
                    <i class="fas fa-paper-plane"></i> Submit Rating
                </button>
            </form>
            
            <div style="text-align: center; margin-top: 1rem;">
                <a href="my-complaints.php" class="btn-back">
                    <i class="fas fa-arrow-left"></i> Cancel
                </a>
            </div>
            
        <?php endif; ?>
    </div>
</div>

<script>
    // Star rating system
    const stars = document.querySelectorAll('.stars i');
    const ratingInput = document.getElementById('rating');
    const submitBtn = document.getElementById('submitBtn');
    const ratingText = document.getElementById('ratingText');
    let currentRating = 0;
    
    const ratingMessages = {
        1: { text: "Very Poor - We're sorry to hear that", class: "poor" },
        2: { text: "Poor - We'll work to improve", class: "poor" },
        3: { text: "Average - Not bad, not great", class: "fair" },
        4: { text: "Good - Glad you were satisfied", class: "good" },
        5: { text: "Excellent - Thank you for your support!", class: "excellent" }
    };
    
    stars.forEach(star => {
        star.addEventListener('mouseover', function() {
            const rating = parseInt(this.dataset.rating);
            highlightStarsHover(rating);
        });
        
        star.addEventListener('mouseout', function() {
            highlightStars(currentRating);
        });
        
        star.addEventListener('click', function() {
            currentRating = parseInt(this.dataset.rating);
            ratingInput.value = currentRating;
            highlightStars(currentRating);
            submitBtn.disabled = false;
            
            // Update rating text
            if (ratingMessages[currentRating]) {
                ratingText.textContent = ratingMessages[currentRating].text;
                ratingText.className = 'rating-text ' + ratingMessages[currentRating].class;
            }
        });
    });
    
    function highlightStars(rating) {
        stars.forEach(star => {
            const starRating = parseInt(star.dataset.rating);
            if (starRating <= rating) {
                star.classList.remove('far');
                star.classList.add('fas');
                star.classList.add('selected');
            } else {
                star.classList.remove('fas');
                star.classList.add('far');
                star.classList.remove('selected');
            }
        });
    }
    
    function highlightStarsHover(rating) {
        stars.forEach(star => {
            const starRating = parseInt(star.dataset.rating);
            if (starRating <= rating) {
                star.classList.remove('far');
                star.classList.add('fas');
            } else {
                star.classList.remove('fas');
                star.classList.add('far');
            }
        });
    }
    
    // Form validation
    document.getElementById('ratingForm').addEventListener('submit', function(e) {
        if (!ratingInput.value || parseInt(ratingInput.value) === 0) {
            e.preventDefault();
            alert('Please select a rating before submitting');
            return false;
        }
        
        const btn = document.getElementById('submitBtn');
        btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Submitting...';
        btn.disabled = true;
    });
</script>

<?php include '../includes/footer.php'; ?>