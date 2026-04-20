<?php
session_start();
require_once 'config/database.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Not logged in']);
    exit();
}

$data = json_decode(file_get_contents('php://input'), true);
$notification_id = $data['id'] ?? 0;

if ($notification_id > 0) {
    $user_id = $_SESSION['user_id'];
    $query = "UPDATE notifications SET is_read = 1, read_at = NOW() WHERE id = $notification_id AND user_id = $user_id";
    
    if ($conn->query($query)) {
        echo json_encode(['success' => true]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Database error']);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Invalid notification ID']);
}
?>