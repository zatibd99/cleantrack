<?php
require_once '../config/database.php';
session_start();

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: ../login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$user_type = $_SESSION['user_type'];

// Process password change
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $current_password = $_POST['current_password'];
    $new_password = $_POST['new_password'];
    $confirm_password = $_POST['confirm_password'];
    
    $error = null;
    $success = null;
    
    // Validate inputs
    if (empty($current_password) || empty($new_password) || empty($confirm_password)) {
        $error = "All fields are required";
    } elseif ($new_password !== $confirm_password) {
        $error = "New password and confirm password do not match";
    } elseif (strlen($new_password) < 6) {
        $error = "Password must be at least 6 characters long";
    } else {
        // Verify current password
        $user_query = "SELECT password FROM users WHERE id = $user_id";
        $user_result = $conn->query($user_query);
        $user_data = $user_result->fetch_assoc();
        
        if (password_verify($current_password, $user_data['password'])) {
            // Hash new password and update
            $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
            $update_query = "UPDATE users SET password = '$hashed_password' WHERE id = $user_id";
            
            if ($conn->query($update_query)) {
                $success = "Password changed successfully!";
                // Redirect back to profile with success message
                $_SESSION['password_success'] = $success;
                header("Location: profile.php");
                exit();
            } else {
                $error = "Database error. Please try again.";
            }
        } else {
            $error = "Current password is incorrect";
        }
    }
    
    // If error, redirect back with error message
    $_SESSION['password_error'] = $error;
    header("Location: profile.php");
    exit();
} else {
    header("Location: profile.php");
    exit();
}
?>