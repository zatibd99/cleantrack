<?php
require_once '../config/database.php';
header('Content-Type: application/json');

$area_id = isset($_GET['area_id']) ? intval($_GET['area_id']) : 0;

if ($area_id > 0) {
    // Get all active contractors with assignment status for this area
    $query = "SELECT u.id, u.full_name, u.phone, cd.assigned_area,
              (SELECT COUNT(*) FROM contractor_area_assignments caa WHERE caa.contractor_id = u.id AND caa.area_id = $area_id) as is_assigned
              FROM users u
              JOIN contractor_details cd ON u.id = cd.user_id
              WHERE u.user_type = 'contractor' AND u.status = 'active'
              ORDER BY u.full_name";
    
    $result = $conn->query($query);
    $contractors = [];
    
    if ($result && $result->num_rows > 0) {
        while($row = $result->fetch_assoc()) {
            $contractors[] = [
                'id' => $row['id'],
                'full_name' => $row['full_name'],
                'phone' => $row['phone'],
                'assigned_area' => $row['assigned_area'],
                'assigned' => ($row['is_assigned'] > 0)
            ];
        }
        echo json_encode(['success' => true, 'contractors' => $contractors]);
    } else {
        echo json_encode(['success' => true, 'contractors' => []]);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Invalid area ID']);
}
?>