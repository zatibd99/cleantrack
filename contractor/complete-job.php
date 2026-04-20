<?php
require_once '../config/database.php';
require_once '../includes/whatsapp.php';
session_start();

// Check if user is logged in and is contractor
if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] != 'contractor') {
    echo '<script>window.location.href = "../login.php";</script>';
    exit();
}

$job_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

if ($job_id <= 0) {
    $_SESSION['error'] = "Invalid job ID";
    echo '<script>window.location.href = "my-jobs.php";</script>';
    exit();
}

// Verify job belongs to this contractor
$verify_query = "SELECT j.id, j.status, c.resident_id, c.description, c.id as complaint_id,
                 u.phone as resident_phone, u.full_name as resident_name,
                 c.location_address, c.complaint_no
                 FROM jobs j
                 JOIN complaints c ON j.complaint_id = c.id
                 JOIN users u ON c.resident_id = u.id
                 WHERE j.id = $job_id AND j.contractor_id = " . $_SESSION['user_id'];
$verify_result = $conn->query($verify_query);

if (!$verify_result || $verify_result->num_rows == 0) {
    $_SESSION['error'] = "Job not found";
    echo '<script>window.location.href = "my-jobs.php";</script>';
    exit();
}

$job = $verify_result->fetch_assoc();

// Check if job is already completed
if ($job['status'] == 'completed') {
    $_SESSION['info'] = "Job already completed";
    echo '<script>window.location.href = "my-jobs.php";</script>';
    exit();
}

// Update job status to completed
$update_query = "UPDATE jobs SET status = 'completed', completed_at = NOW() WHERE id = $job_id";

if ($conn->query($update_query)) {
    // Update complaint status
    $update_complaint = "UPDATE complaints SET status = 'completed', updated_at = NOW() 
                         WHERE id = " . $job['complaint_id'];
    $conn->query($update_complaint);
    
    // Create notification for resident (dalam database)
    $notify_query = "INSERT INTO notifications (user_id, title, message, type, created_at) 
                     VALUES (
                         {$job['resident_id']}, 
                         'Job Completed', 
                         'Your waste collection has been completed. Please rate your experience!', 
                         'rating',
                         NOW()
                     )";
    $conn->query($notify_query);
    
    // Get contractor name
    $contractor_name = $_SESSION['full_name'];
    
    // Create rating link (for resident to rate)
    $rating_link = "https://" . $_SERVER['HTTP_HOST'] . "/cleantrack/resident/rate-job.php?job=" . $job_id;
    
    // ===== WHATSAPP NOTIFICATION - JOB COMPLETED =====
    if (function_exists('getWhatsAppCompleteLink')) {
        try {
            $wa_link = getWhatsAppCompleteLink(
                $job['resident_phone'],
                $job['resident_name'],
                $contractor_name,
                $job['complaint_no'],
                $rating_link
            );
            
            // Log WhatsApp sent
            $log_dir = __DIR__ . '/../logs';
            if (!file_exists($log_dir)) {
                mkdir($log_dir, 0777, true);
            }
            
            $log_message = "[" . date('Y-m-d H:i:s') . "] Job #{$job['complaint_id']} completed. WhatsApp sent to {$job['resident_name']}" . PHP_EOL;
            file_put_contents($log_dir . '/whatsapp.log', $log_message, FILE_APPEND);
            
        } catch (Exception $e) {
            $log_dir = __DIR__ . '/../logs';
            if (!file_exists($log_dir)) {
                mkdir($log_dir, 0777, true);
            }
            $error_log = "[" . date('Y-m-d H:i:s') . "] WhatsApp Error: " . $e->getMessage() . PHP_EOL;
            file_put_contents($log_dir . '/whatsapp_error.log', $error_log, FILE_APPEND);
        }
    }
    
    // Set success message in session
    $_SESSION['success'] = "Job #{$job['complaint_no']} completed successfully! Resident has been notified.";
    
    // Redirect to my-jobs.php with success
    echo '<script>window.location.href = "my-jobs.php?tab=completed";</script>';
    exit();
    
} else {
    $_SESSION['error'] = "Failed to complete job: " . $conn->error;
    echo '<script>window.location.href = "my-jobs.php";</script>';
    exit();
}
?>