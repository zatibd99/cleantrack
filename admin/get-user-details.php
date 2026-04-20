<?php
require_once '../config/database.php';
session_start();

header('Content-Type: application/json');

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'error' => 'Not logged in']);
    exit();
}

// Check if user is admin
if ($_SESSION['user_type'] != 'admin') {
    echo json_encode(['success' => false, 'error' => 'Unauthorized - Admin only']);
    exit();
}

// Get user ID from request
$user_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

if ($user_id <= 0) {
    echo json_encode(['success' => false, 'error' => 'Invalid user ID']);
    exit();
}

// Query to get user details
$query = "SELECT u.*, 
          cd.company_name, 
          cd.assigned_area, 
          cd.vehicle_type, 
          cd.vehicle_plate, 
          cd.license_number
          FROM users u
          LEFT JOIN contractor_details cd ON u.id = cd.user_id
          WHERE u.id = $user_id";

$result = $conn->query($query);

if (!$result) {
    echo json_encode(['success' => false, 'error' => 'Database error: ' . $conn->error]);
    exit();
}

if ($result->num_rows == 0) {
    echo json_encode(['success' => false, 'error' => 'User not found']);
    exit();
}

$user = $result->fetch_assoc();

// Remove sensitive data
unset($user['password']);

// Return success response
echo json_encode(['success' => true, 'user' => $user]);
?>