<?php
require_once '../config/database.php';
require_once '../includes/whatsapp.php';

// Session handling
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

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
$verify_query = "SELECT j.id, j.status, c.resident_id, c.location_address, 
                 u.phone as resident_phone, u.email as resident_email, u.full_name as resident_name,
                 c.id as complaint_id, c.complaint_no
                 FROM jobs j
                 JOIN complaints c ON j.complaint_id = c.id
                 JOIN users u ON c.resident_id = u.id
                 WHERE j.id = $job_id AND j.contractor_id = " . $_SESSION['user_id'];
$verify_result = $conn->query($verify_query);

if (!$verify_result || $verify_result->num_rows == 0) {
    $_SESSION['error'] = "Job not found or not assigned to you";
    echo '<script>window.location.href = "my-jobs.php";</script>';
    exit();
}

$job = $verify_result->fetch_assoc();

// Check if job is already started
if ($job['status'] == 'started') {
    $_SESSION['info'] = "Job already started";
    echo '<script>window.location.href = "tracking.php?id=' . $job_id . '";</script>';
    exit();
}

// Check if job is already completed
if ($job['status'] == 'completed') {
    $_SESSION['info'] = "Job already completed";
    echo '<script>window.location.href = "my-jobs.php";</script>';
    exit();
}

// Update job status to started
$update_query = "UPDATE jobs SET status = 'started', started_at = NOW() WHERE id = $job_id";

if ($conn->query($update_query)) {
    
    // Update complaint status
    $update_complaint = "UPDATE complaints SET status = 'in_progress', updated_at = NOW() 
                         WHERE id = " . $job['complaint_id'];
    $conn->query($update_complaint);
    
    // Create notification for resident (dalam database)
    $notify_query = "INSERT INTO notifications (user_id, title, message, type, created_at) 
                     VALUES (
                         {$job['resident_id']}, 
                         'Job Started', 
                         'Contractor is on the way to your location! You can now track the job live.',
                         'job',
                         NOW()
                     )";
    $conn->query($notify_query);
    
    // Get contractor name
    $contractor_name = $_SESSION['full_name'];
    
    // ===== WHATSAPP NOTIFICATION =====
    $whatsapp_opened = false;
    $wa_link = "";
    if (function_exists('getWhatsAppOTWLink')) {
        try {
            $wa_link = getWhatsAppOTWLink(
                $job['resident_phone'],
                $job['resident_name'],
                $contractor_name,
                $job['location_address'],
                $job['complaint_no']
            );
            
            // Log the attempt
            $log_dir = __DIR__ . '/../logs';
            if (!file_exists($log_dir)) {
                mkdir($log_dir, 0777, true);
            }
            $log_message = "[" . date('Y-m-d H:i:s') . "] Job #{$job['complaint_no']} started. WhatsApp notification prepared for {$job['resident_name']}" . PHP_EOL;
            file_put_contents($log_dir . '/whatsapp.log', $log_message, FILE_APPEND);
            $whatsapp_opened = true;
            
        } catch (Exception $e) {
            $log_dir = __DIR__ . '/../logs';
            if (!file_exists($log_dir)) {
                mkdir($log_dir, 0777, true);
            }
            $error_log = "[" . date('Y-m-d H:i:s') . "] WhatsApp Error: " . $e->getMessage() . PHP_EOL;
            file_put_contents($log_dir . '/whatsapp_error.log', $error_log, FILE_APPEND);
        }
    }
    
    // ===== EMAIL NOTIFICATION (Using mail() function - no PHPMailer needed) =====
    $email_sent = false;
    
    if (!empty($job['resident_email'])) {
        $tracking_link = "http://" . $_SERVER['HTTP_HOST'] . "/cleantrack/resident/track-job.php?job=" . $job_id;
        
        $subject = "🚛 Job Started - CleanTrack Notification";
        
        $message = "
        <html>
        <head>
            <style>
                body { font-family: Arial, sans-serif; }
                .container { max-width: 600px; margin: 0 auto; padding: 20px; }
                .header { background: #00A651; color: white; padding: 15px; text-align: center; border-radius: 10px 10px 0 0; }
                .content { padding: 20px; border: 1px solid #ddd; border-top: none; border-radius: 0 0 10px 10px; }
                .button { background: #00A651; color: white; padding: 12px 25px; text-decoration: none; border-radius: 5px; display: inline-block; font-weight: bold; }
                .button:hover { background: #008c44; }
                .footer { text-align: center; padding: 15px; font-size: 12px; color: #888; }
                .info-box { background: #f8f9fa; padding: 10px; border-radius: 5px; margin: 10px 0; }
            </style>
        </head>
        <body>
            <div class='container'>
                <div class='header'>
                    <h2>🚛 CleanTrack Notification</h2>
                </div>
                <div class='content'>
                    <h3>Dear {$job['resident_name']},</h3>
                    <p>Good news! Your waste collection contractor <strong>{$contractor_name}</strong> has started their journey to your location.</p>
                    
                    <div class='info-box'>
                        <p><strong>📍 Location:</strong> {$job['location_address']}</p>
                        <p><strong>🆔 Complaint ID:</strong> {$job['complaint_no']}</p>
                        <p><strong>🆔 Job ID:</strong> #{$job_id}</p>
                    </div>
                    
                    <p>You can now track the contractor's live location:</p>
                    <p style='text-align: center;'>
                        <a href='{$tracking_link}' class='button' style='color: white;'>🔍 Track Live Location</a>
                    </p>
                    <br>
                    <p>Thank you for using CleanTrack!</p>
                    <p>🌿 <em>This is an automated notification from CleanTrack System</em></p>
                </div>
                <div class='footer'>
                    <p>CleanTrack by Alam Flora - Smart Waste Collection System<br>Pahang, Malaysia</p>
                </div>
            </div>
        </body>
        </html>
        ";
        
        // Headers for HTML email
        $headers = "MIME-Version: 1.0" . "\r\n";
        $headers .= "Content-type:text/html;charset=UTF-8" . "\r\n";
        $headers .= "From: CleanTrack System <noreply@cleantrack.com>" . "\r\n";
        $headers .= "Reply-To: noreply@cleantrack.com" . "\r\n";
        
        // Send email
        if (mail($job['resident_email'], $subject, $message, $headers)) {
            $email_sent = true;
            
            // Log email sent
            $log_dir = __DIR__ . '/../logs';
            if (!file_exists($log_dir)) {
                mkdir($log_dir, 0777, true);
            }
            $log_message = "[" . date('Y-m-d H:i:s') . "] Email sent to {$job['resident_email']} for job #{$job['complaint_no']}" . PHP_EOL;
            file_put_contents($log_dir . '/email.log', $log_message, FILE_APPEND);
        } else {
            // Log email error
            $log_dir = __DIR__ . '/../logs';
            if (!file_exists($log_dir)) {
                mkdir($log_dir, 0777, true);
            }
            $error_log = "[" . date('Y-m-d H:i:s') . "] Email failed to send to {$job['resident_email']}" . PHP_EOL;
            file_put_contents($log_dir . '/email_error.log', $error_log, FILE_APPEND);
        }
    }
    
    // Set success message with notification status
    $notify_status = [];
    if ($whatsapp_opened) $notify_status[] = "WhatsApp";
    if ($email_sent) $notify_status[] = "Email";
    
    if (!empty($notify_status)) {
        $_SESSION['success'] = "Job started successfully! Resident notified via " . implode(" & ", $notify_status) . ".";
    } else {
        $_SESSION['success'] = "Job started successfully!";
    }
    
    // Prepare JavaScript to open WhatsApp in new tab if available
    $wa_script = "";
    if ($whatsapp_opened && !empty($wa_link)) {
        $wa_script = "window.open('{$wa_link}', '_blank');";
    }
    
    // Redirect to tracking page with WhatsApp popup
    echo '<script>
        ' . $wa_script . '
        window.location.href = "tracking.php?id=' . $job_id . '";
    </script>';
    exit();
    
} else {
    $_SESSION['error'] = "Failed to start job: " . $conn->error;
    echo '<script>window.location.href = "my-jobs.php";</script>';
    exit();
}
?>