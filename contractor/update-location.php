<?php
require_once '../config/database.php';
session_start();

header('Content-Type: application/json');

if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] != 'contractor') {
    echo json_encode(['success' => false, 'error' => 'Unauthorized']);
    exit();
}

$data = json_decode(file_get_contents('php://input'), true);

if (!$data) {
    echo json_encode(['success' => false, 'error' => 'Invalid data']);
    exit();
}

$job_id = intval($data['job_id']);
$latitude = floatval($data['latitude']);
$longitude = floatval($data['longitude']);
$contractor_id = $_SESSION['user_id'];

// Verify that this job belongs to this contractor
$verify_query = "SELECT id FROM jobs WHERE id = $job_id AND contractor_id = $contractor_id AND status = 'started'";
$verify_result = $conn->query($verify_query);

if (!$verify_result || $verify_result->num_rows == 0) {
    echo json_encode(['success' => false, 'error' => 'Job not found or not started']);
    exit();
}

// Insert tracking data
$query = "INSERT INTO tracking (job_id, contractor_id, latitude, longitude, accuracy, created_at) 
          VALUES ($job_id, $contractor_id, $latitude, $longitude, 'high', NOW())";

if ($conn->query($query)) {
    echo json_encode(['success' => true]);
} else {
    echo json_encode(['success' => false, 'error' => $conn->error]);
}
?>