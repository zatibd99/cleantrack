<?php
require_once '../config/database.php';
session_start();

header('Content-Type: application/json');

if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] != 'resident') {
    echo json_encode(['error' => 'Unauthorized']);
    exit();
}

$job_id = isset($_GET['job_id']) ? intval($_GET['job_id']) : 0;

if ($job_id <= 0) {
    echo json_encode(['completed' => false]);
    exit();
}

// Verify job belongs to this resident
$verify_query = "SELECT j.status FROM jobs j
                 JOIN complaints c ON j.complaint_id = c.id
                 WHERE j.id = $job_id AND c.resident_id = " . $_SESSION['user_id'];
$verify_result = $conn->query($verify_query);

if ($verify_result && $verify_result->num_rows > 0) {
    $job = $verify_result->fetch_assoc();
    echo json_encode([
        'completed' => ($job['status'] == 'completed')
    ]);
} else {
    echo json_encode(['completed' => false]);
}
?>