<?php
require_once '../config/database.php';
session_start();

header('Content-Type: application/json');

// Check if user is logged in and is resident
if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] != 'resident') {
    echo json_encode([
        'success' => false, 
        'error' => 'Unauthorized access'
    ]);
    exit();
}

$user_id = $_SESSION['user_id'];
$job_id = isset($_GET['job_id']) ? intval($_GET['job_id']) : (isset($_GET['job']) ? intval($_GET['job']) : 0);

if ($job_id <= 0) {
    echo json_encode([
        'success' => false, 
        'error' => 'Invalid job ID'
    ]);
    exit();
}

// Verify job belongs to this resident and get job status
$verify_query = "SELECT j.id, j.status, j.started_at, j.complaint_id,
                        c.resident_id
                 FROM jobs j
                 JOIN complaints c ON j.complaint_id = c.id
                 WHERE j.id = $job_id AND c.resident_id = $user_id";
$verify_result = $conn->query($verify_query);

if (!$verify_result || $verify_result->num_rows == 0) {
    echo json_encode([
        'success' => false, 
        'error' => 'Job not found or unauthorized'
    ]);
    exit();
}

$job = $verify_result->fetch_assoc();

// Check if job is still active (started status)
if ($job['status'] != 'started') {
    echo json_encode([
        'success' => false,
        'error' => 'Job is no longer active',
        'job_status' => $job['status'],
        'completed' => ($job['status'] == 'completed')
    ]);
    exit();
}

// Get latest tracking data
$query = "SELECT t.*, 
          DATE_FORMAT(t.created_at, '%h:%i:%s %p') as formatted_time,
          UNIX_TIMESTAMP(t.created_at) as timestamp_unix
          FROM tracking t
          WHERE t.job_id = $job_id
          ORDER BY t.created_at DESC LIMIT 1";
$result = $conn->query($query);

if ($result && $result->num_rows > 0) {
    $data = $result->fetch_assoc();
    
    // Calculate how old the data is (in seconds)
    $last_update_time = strtotime($data['created_at']);
    $last_update_age = time() - $last_update_time;
    
    echo json_encode([
        'success' => true,
        'latitude' => floatval($data['latitude']),
        'longitude' => floatval($data['longitude']),
        'timestamp' => $data['formatted_time'],
        'raw_timestamp' => $data['created_at'],
        'age_seconds' => $last_update_age,
        'is_stale' => ($last_update_age > 60), // Stale if older than 60 seconds
        'job_status' => $job['status'],
        'job_id' => $job_id
    ]);
} else {
    // No tracking data yet - job is assigned but not started moving
    echo json_encode([
        'success' => false,
        'error' => 'No tracking data available yet',
        'job_status' => $job['status'],
        'completed' => false,
        'message' => 'Contractor has not started moving yet. Please check back later.'
    ]);
}
?>