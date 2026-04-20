<?php
require_once 'config/database.php';

$error = '';
$success = '';

// LIMIT TO PAHANG ONLY - 3 MAIN AREAS ONLY
$states = ['Pahang'];

// 3 MAIN AREAS ONLY (Pekan, Kuantan, Gambang)
$pahang_districts = [
    'Kuantan' => ['postcodes' => ['25000', '25100', '25200', '25300', '25500', '25600', '25700', '25800', '25990']],
    'Pekan' => ['postcodes' => ['26600', '26610', '26620', '26630', '26640', '26650', '26660', '26680', '26690']],
    'Gambang' => ['postcodes' => ['26300']]
];

// 3 MAIN AREAS ONLY - each needs 3 contractors
$predefined_areas = [
    // KUANTAN AREA
    ['area_name' => 'Kuantan City', 'city' => 'Kuantan', 'postcode' => '25000'],
    ['area_name' => 'Kuantan Bandar', 'city' => 'Kuantan', 'postcode' => '25100'],
    ['area_name' => 'Kuantan Indera Mahkota', 'city' => 'Kuantan', 'postcode' => '25200'],
    ['area_name' => 'Kuantan Beserah', 'city' => 'Kuantan', 'postcode' => '26100'],
    ['area_name' => 'Kuantan Balok', 'city' => 'Kuantan', 'postcode' => '26100'],
    ['area_name' => 'Kuantan Sungai Isap', 'city' => 'Kuantan', 'postcode' => '25150'],
    ['area_name' => 'Kuantan Bukit Setongkol', 'city' => 'Kuantan', 'postcode' => '25300'],
    
    // PEKAN AREA
    ['area_name' => 'Pekan Town', 'city' => 'Pekan', 'postcode' => '26600'],
    ['area_name' => 'Pekan Lama', 'city' => 'Pekan', 'postcode' => '26600'],
    ['area_name' => 'Pekan Nenasi', 'city' => 'Pekan', 'postcode' => '26690'],
    ['area_name' => 'Pekan Kuala Pahang', 'city' => 'Pekan', 'postcode' => '26600'],
    ['area_name' => 'Pekan Pulau Manis', 'city' => 'Pekan', 'postcode' => '26600'],
    
    // GAMBANG AREA
    ['area_name' => 'Gambang Town', 'city' => 'Gambang', 'postcode' => '26300'],
    ['area_name' => 'Gambang Heights', 'city' => 'Gambang', 'postcode' => '26300'],
    ['area_name' => 'Gambang Resort', 'city' => 'Gambang', 'postcode' => '26300']
];

// Function to check active contractor count per MAIN area
function getActiveContractorCount($conn, $city) {
    $query = "SELECT COUNT(*) as count FROM users u 
              JOIN contractor_details cd ON u.id = cd.user_id 
              WHERE u.user_type = 'contractor' 
              AND u.status = 'active'
              AND cd.assigned_area = '$city'";
    $result = $conn->query($query);
    if ($result && $row = $result->fetch_assoc()) {
        return $row['count'];
    }
    return 0;
}

// Insert predefined areas if not exists
foreach ($predefined_areas as $area) {
    $check = $conn->query("SELECT id FROM areas WHERE area_name = '{$area['area_name']}' AND city = '{$area['city']}'");
    if ($check->num_rows == 0) {
        $conn->query("INSERT INTO areas (area_name, city, state, postcode, status) 
                     VALUES ('{$area['area_name']}', '{$area['city']}', 'Pahang', '{$area['postcode']}', 'active')");
    }
}

// Get areas for dropdown
$areas_result = $conn->query("SELECT id, area_name, city, postcode FROM areas 
                              WHERE state = 'Pahang' AND status = 'active' 
                              AND city IN ('Kuantan', 'Pekan', 'Gambang')
                              ORDER BY city, area_name");

// Organize areas by city
$areas_by_city = [];
while ($area = $areas_result->fetch_assoc()) {
    $areas_by_city[$area['city']][] = $area;
}

// Create tables if not exists
$conn->query("CREATE TABLE IF NOT EXISTS contractor_details (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL UNIQUE,
    company_name VARCHAR(100),
    assigned_area VARCHAR(50) DEFAULT NULL,
    service_area TEXT,
    vehicle_type VARCHAR(50),
    vehicle_plate VARCHAR(20),
    license_number VARCHAR(50),
    documents VARCHAR(255),
    approved_by INT,
    approved_at TIMESTAMP NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (approved_by) REFERENCES users(id) ON DELETE SET NULL
)");

// Add assigned_area column if not exists
$check_column = $conn->query("SHOW COLUMNS FROM contractor_details LIKE 'assigned_area'");
if ($check_column->num_rows == 0) {
    $conn->query("ALTER TABLE contractor_details ADD COLUMN assigned_area VARCHAR(50) DEFAULT NULL");
}

// Create schedules table
$conn->query("CREATE TABLE IF NOT EXISTS schedules (
    id INT PRIMARY KEY AUTO_INCREMENT,
    assigned_to INT NOT NULL,
    area_id INT,
    sub_area VARCHAR(255),
    schedule_date DATE NOT NULL,
    shift VARCHAR(20),
    status VARCHAR(20) DEFAULT 'scheduled',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (assigned_to) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_date (schedule_date),
    INDEX idx_contractor (assigned_to)
)");

// Create weekly_schedule table
$conn->query("CREATE TABLE IF NOT EXISTS weekly_schedule (
    id INT PRIMARY KEY AUTO_INCREMENT,
    contractor_id INT NOT NULL,
    area_id INT,
    day_of_week INT NOT NULL,
    shift VARCHAR(20),
    status VARCHAR(20) DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (contractor_id) REFERENCES users(id) ON DELETE CASCADE,
    UNIQUE KEY unique_weekly (contractor_id, day_of_week)
)");

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username = mysqli_real_escape_string($conn, $_POST['username']);
    $email = mysqli_real_escape_string($conn, $_POST['email']);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];
    $full_name = mysqli_real_escape_string($conn, $_POST['full_name']);
    $phone = mysqli_real_escape_string($conn, $_POST['phone']);
    $address = mysqli_real_escape_string($conn, $_POST['address']);
    $user_type = $_POST['user_type'];
    
    // Handle area selection
    if ($_POST['area_option'] == 'existing' && !empty($_POST['existing_area'])) {
        $area = mysqli_real_escape_string($conn, $_POST['existing_area']);
    } else if ($_POST['area_option'] == 'new' && !empty($_POST['new_area'])) {
        $area = mysqli_real_escape_string($conn, $_POST['new_area']);
        $new_city = mysqli_real_escape_string($conn, $_POST['new_city']);
        $new_state = 'Pahang';
        $new_postcode = mysqli_real_escape_string($conn, $_POST['new_postcode']);
        
        $valid_cities = ['Kuantan', 'Pekan', 'Gambang'];
        if (!in_array($new_city, $valid_cities)) {
            $error = "Area must be in Kuantan, Pekan, or Gambang only!";
        } else {
            $check_area = $conn->query("SELECT id FROM areas WHERE area_name = '$area' AND city = '$new_city'");
            if ($check_area->num_rows == 0) {
                $conn->query("INSERT INTO areas (area_name, city, state, postcode, status) 
                             VALUES ('$area', '$new_city', '$new_state', '$new_postcode', 'active')");
            }
        }
    } else {
        $area = '';
    }
    
    // Contractor specific fields
    $company_name = mysqli_real_escape_string($conn, $_POST['company_name'] ?? '');
    $assigned_area = mysqli_real_escape_string($conn, $_POST['assigned_area'] ?? '');
    $vehicle_type = mysqli_real_escape_string($conn, $_POST['vehicle_type'] ?? '');
    $vehicle_plate = mysqli_real_escape_string($conn, $_POST['vehicle_plate'] ?? '');
    $license_number = mysqli_real_escape_string($conn, $_POST['license_number'] ?? '');
    
    // Validation
    if (empty($error)) {
        if ($password !== $confirm_password) {
            $error = "Passwords do not match!";
        } elseif (empty($area)) {
            $error = "Please select or enter your area!";
        } elseif ($user_type == 'contractor' && empty($company_name)) {
            $error = "Please enter your company name!";
        } elseif ($user_type == 'contractor' && empty($assigned_area)) {
            $error = "Please select which area you want to be assigned to!";
        } elseif ($user_type == 'contractor' && empty($license_number)) {
            $error = "Please enter your license number!";
        } else {
            $check = $conn->query("SELECT id FROM users WHERE username='$username' OR email='$email'");
            if ($check->num_rows > 0) {
                $error = "Username or email already exists!";
            } else {
                $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                $status = ($user_type == 'contractor') ? 'pending' : 'active';
                
                $sql = "INSERT INTO users (username, email, password, full_name, phone, address, area, user_type, status) 
                        VALUES ('$username', '$email', '$hashed_password', '$full_name', '$phone', '$address', '$area', '$user_type', '$status')";
                
                if ($conn->query($sql)) {
                    if ($user_type == 'contractor') {
                        $user_id = $conn->insert_id;
                        
                        $insert_details = "INSERT INTO contractor_details (user_id, company_name, assigned_area, vehicle_type, vehicle_plate, license_number) 
                                          VALUES ($user_id, '$company_name', '$assigned_area', '$vehicle_type', '$vehicle_plate', '$license_number')";
                        $conn->query($insert_details);
                        
                        $current_count = getActiveContractorCount($conn, $assigned_area);
                        $needs_more = ($current_count + 1) < 3;
                        
                        $notify_msg = "New contractor $full_name registered for $assigned_area area. ";
                        $notify_msg .= "Current active contractors in $assigned_area: " . ($current_count + 1);
                        
                        if ($needs_more) {
                            $notify_msg .= " ⚠️ Still need " . (3 - ($current_count + 1)) . " more contractor(s) for $assigned_area.";
                        } else {
                            $notify_msg .= " ✅ $assigned_area now has enough contractors (3/3).";
                        }
                        
                        $notify = "INSERT INTO notifications (user_id, title, message, type) 
                                   SELECT id, 'New Contractor Registration', '$notify_msg', 'system'
                                   FROM users WHERE user_type = 'admin'";
                        $conn->query($notify);
                        
                        $success = "Registration successful! Your account is pending admin approval. 
                                   You will be assigned to $assigned_area area once approved.";
                    } else {
                        $success = "Registration successful! You can now login.";
                    }
                } else {
                    $error = "Registration failed: " . $conn->error;
                }
            }
        }
    }
}

// Get contractor count for each MAIN area
$kuantan_count = getActiveContractorCount($conn, 'Kuantan');
$pekan_count = getActiveContractorCount($conn, 'Pekan');
$gambang_count = getActiveContractorCount($conn, 'Gambang');
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register - CleanTrack | Smart Waste Collection System</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Inter', sans-serif;
            min-height: 100vh;
            background: linear-gradient(135deg, #e8f5e9 0%, #c8e6c9 25%, #a5d6a7 50%, #81c784 75%, #66bb6a 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 40px 20px;
            position: relative;
            overflow-x: hidden;
        }
        
        /* Animated Background Pattern */
        body::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background-image: 
                radial-gradient(circle at 20% 80%, rgba(46, 125, 50, 0.1) 0%, transparent 50%),
                radial-gradient(circle at 80% 20%, rgba(76, 175, 80, 0.08) 0%, transparent 50%),
                radial-gradient(circle at 40% 40%, rgba(255, 255, 255, 0.15) 0%, transparent 60%);
            pointer-events: none;
        }
        
        /* Floating geometric shapes */
        .shape {
            position: absolute;
            background: rgba(255, 255, 255, 0.15);
            backdrop-filter: blur(5px);
            border-radius: 50%;
            z-index: 0;
            animation: float 20s infinite ease-in-out;
        }
        
        .shape-1 {
            width: 300px;
            height: 300px;
            top: -100px;
            left: -100px;
            background: radial-gradient(circle, rgba(76, 175, 80, 0.2), rgba(46, 125, 50, 0.1));
            border-radius: 50%;
            animation-delay: 0s;
        }
        
        .shape-2 {
            width: 200px;
            height: 200px;
            bottom: 50px;
            right: -50px;
            background: radial-gradient(circle, rgba(255, 255, 255, 0.2), rgba(76, 175, 80, 0.1));
            border-radius: 50%;
            animation-delay: 5s;
        }
        
        .shape-3 {
            width: 150px;
            height: 150px;
            top: 50%;
            left: 20%;
            background: rgba(255, 255, 255, 0.1);
            border-radius: 30% 70% 70% 30% / 30% 30% 70% 70%;
            animation: morph 15s infinite ease-in-out;
        }
        
        .shape-4 {
            width: 100px;
            height: 100px;
            bottom: 20%;
            right: 15%;
            background: rgba(76, 175, 80, 0.15);
            border-radius: 63% 37% 54% 46% / 55% 48% 52% 45%;
            animation: morph 12s infinite ease-in-out reverse;
        }
        
        @keyframes float {
            0%, 100% { transform: translateY(0) translateX(0) rotate(0deg); }
            25% { transform: translateY(-20px) translateX(10px) rotate(5deg); }
            50% { transform: translateY(10px) translateX(-15px) rotate(-5deg); }
            75% { transform: translateY(-10px) translateX(5px) rotate(3deg); }
        }
        
        @keyframes morph {
            0%, 100% { border-radius: 30% 70% 70% 30% / 30% 30% 70% 70%; }
            25% { border-radius: 58% 42% 75% 25% / 76% 46% 54% 24%; }
            50% { border-radius: 50% 50% 33% 67% / 55% 27% 73% 45%; }
            75% { border-radius: 33% 67% 58% 42% / 63% 68% 32% 37%; }
        }
        
        .container {
            max-width: 900px;
            width: 100%;
            position: relative;
            z-index: 2;
            animation: fadeInUp 0.8s ease-out;
        }
        
        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        
        /* Glassmorphism Card - 2 Column Layout */
        .register-card {
            display: grid;
            grid-template-columns: 1fr 1.2fr;
            background: rgba(255, 255, 255, 0.25);
            backdrop-filter: blur(15px);
            border-radius: 32px;
            overflow: hidden;
            box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.25), 0 0 0 1px rgba(255, 255, 255, 0.2);
            transition: transform 0.3s ease, box-shadow 0.3s ease;
        }
        
        .register-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 35px 60px -15px rgba(0, 0, 0, 0.3);
        }
        
        /* Left Side - Hero Section */
        .hero-side {
            background: linear-gradient(135deg, rgba(0, 166, 81, 0.9), rgba(0, 136, 199, 0.8));
            padding: 48px 32px;
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
            text-align: center;
            position: relative;
            overflow: hidden;
        }
        
        .hero-side::before {
            content: '';
            position: absolute;
            top: -50%;
            left: -50%;
            width: 200%;
            height: 200%;
            background: radial-gradient(circle, rgba(255,255,255,0.1) 0%, transparent 70%);
            animation: rotate 20s linear infinite;
        }
        
        @keyframes rotate {
            from { transform: rotate(0deg); }
            to { transform: rotate(360deg); }
        }
        
        .hero-icon {
            font-size: 4.5rem;
            color: white;
            margin-bottom: 24px;
            animation: pulse 2s infinite;
            position: relative;
            z-index: 1;
        }
        
        @keyframes pulse {
            0%, 100% { transform: scale(1); opacity: 1; }
            50% { transform: scale(1.05); opacity: 0.9; }
        }
        
        .hero-side h2 {
            color: white;
            font-size: 1.6rem;
            font-weight: 700;
            margin-bottom: 12px;
            position: relative;
            z-index: 1;
        }
        
        .hero-side p {
            color: rgba(255, 255, 255, 0.95);
            font-size: 0.85rem;
            line-height: 1.5;
            margin-bottom: 28px;
            position: relative;
            z-index: 1;
        }
        
        .hero-features {
            list-style: none;
            text-align: left;
            width: 100%;
            position: relative;
            z-index: 1;
        }
        
        .hero-features li {
            color: white;
            margin-bottom: 14px;
            display: flex;
            align-items: center;
            gap: 10px;
            font-size: 0.85rem;
            animation: slideInLeft 0.5s ease-out forwards;
            opacity: 0;
            transform: translateX(-20px);
        }
        
        .hero-features li:nth-child(1) { animation-delay: 0.1s; }
        .hero-features li:nth-child(2) { animation-delay: 0.2s; }
        .hero-features li:nth-child(3) { animation-delay: 0.3s; }
        .hero-features li:nth-child(4) { animation-delay: 0.4s; }
        
        @keyframes slideInLeft {
            to {
                opacity: 1;
                transform: translateX(0);
            }
        }
        
        .hero-features li i {
            width: 26px;
            height: 26px;
            background: rgba(255, 255, 255, 0.2);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 0.75rem;
        }
        
        /* Right Side - Form Section */
        .form-side {
            padding: 36px 32px;
            background: rgba(255, 255, 255, 0.9);
            backdrop-filter: blur(10px);
            max-height: 85vh;
            overflow-y: auto;
        }
        
        .form-side::-webkit-scrollbar {
            width: 6px;
        }
        
        .form-side::-webkit-scrollbar-track {
            background: #e2e8f0;
            border-radius: 10px;
        }
        
        .form-side::-webkit-scrollbar-thumb {
            background: #00A651;
            border-radius: 10px;
        }
        
        .form-side h1 {
            font-size: 1.6rem;
            font-weight: 700;
            color: #1e293b;
            margin-bottom: 6px;
            letter-spacing: -0.5px;
        }
        
        .form-side h1 i {
            color: #00A651;
            margin-right: 8px;
        }
        
        .form-side .subtitle {
            color: #64748b;
            font-size: 0.8rem;
            margin-bottom: 20px;
        }
        
        .form-group {
            margin-bottom: 16px;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 5px;
            font-weight: 600;
            color: #1e293b;
            font-size: 0.7rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        
        .form-group label i {
            width: 18px;
            color: #00A651;
            margin-right: 6px;
        }
        
        .form-group input,
        .form-group select,
        .form-group textarea {
            width: 100%;
            padding: 10px 12px;
            border: 2px solid #e2e8f0;
            border-radius: 12px;
            font-size: 0.85rem;
            font-family: 'Inter', sans-serif;
            transition: all 0.3s ease;
            background: white;
        }
        
        .form-group input:focus,
        .form-group select:focus,
        .form-group textarea:focus {
            outline: none;
            border-color: #00A651;
            background: white;
            box-shadow: 0 0 0 4px rgba(0, 166, 81, 0.15);
            transform: translateY(-1px);
        }
        
        .form-group input:hover,
        .form-group select:hover,
        .form-group textarea:hover {
            border-color: #00A651;
        }
        
        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 12px;
        }
        
        .radio-group {
            display: flex;
            gap: 16px;
            margin-bottom: 12px;
            padding: 4px 0;
        }
        
        .radio-group label {
            display: flex;
            align-items: center;
            gap: 6px;
            font-weight: 500;
            text-transform: none;
            cursor: pointer;
            padding: 6px 12px;
            background: #f1f5f9;
            border-radius: 40px;
            transition: all 0.2s ease;
            font-size: 0.75rem;
        }
        
        .radio-group label:hover {
            background: #e2e8f0;
        }
        
        .radio-group input[type="radio"] {
            width: 14px;
            height: 14px;
            accent-color: #00A651;
        }
        
        .area-section {
            padding: 14px;
            border: 2px solid #e2e8f0;
            border-radius: 16px;
            margin-bottom: 12px;
            display: none;
            background: #fafcff;
            transition: all 0.3s ease;
        }
        
        .area-section.active {
            display: block;
            animation: slideDown 0.3s ease;
        }
        
        @keyframes slideDown {
            from {
                opacity: 0;
                transform: translateY(-10px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        
        .new-area-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 10px;
        }
        
        .contractor-fields {
            display: none;
            margin-top: 18px;
            padding-top: 18px;
            border-top: 2px dashed #e2e8f0;
        }
        
        .contractor-fields.show {
            display: block;
            animation: slideDown 0.3s ease;
        }
        
        .info-banner {
            background: linear-gradient(135deg, #f0fdf4 0%, #dcfce7 100%);
            border-left: 4px solid #00A651;
            padding: 10px 14px;
            border-radius: 12px;
            margin-bottom: 18px;
            font-size: 0.7rem;
            color: #166534;
            font-weight: 500;
        }
        
        .warning-banner {
            background: linear-gradient(135deg, #fffbeb 0%, #fef3c7 100%);
            border-left: 4px solid #f59e0b;
            padding: 10px 14px;
            border-radius: 12px;
            margin-bottom: 16px;
            font-size: 0.7rem;
            color: #92400e;
            font-weight: 500;
        }
        
        .btn-register {
            width: 100%;
            padding: 12px;
            background: linear-gradient(135deg, #00A651 0%, #0088c7 100%);
            color: white;
            border: none;
            border-radius: 40px;
            font-size: 0.85rem;
            font-weight: 700;
            cursor: pointer;
            transition: all 0.3s ease;
            margin-top: 12px;
            text-transform: uppercase;
            letter-spacing: 1px;
            position: relative;
            overflow: hidden;
        }
        
        .btn-register::before {
            content: '';
            position: absolute;
            top: 50%;
            left: 50%;
            width: 0;
            height: 0;
            border-radius: 50%;
            background: rgba(255, 255, 255, 0.3);
            transform: translate(-50%, -50%);
            transition: width 0.6s, height 0.6s;
        }
        
        .btn-register:hover::before {
            width: 300px;
            height: 300px;
        }
        
        .btn-register:hover {
            transform: translateY(-2px);
            box-shadow: 0 15px 30px -10px rgba(0, 166, 81, 0.4);
        }
        
        .btn-register:active {
            transform: translateY(0);
        }
        
        .btn-register i {
            margin-right: 8px;
            position: relative;
            z-index: 1;
        }
        
        .btn-register span {
            position: relative;
            z-index: 1;
        }
        
        .alert {
            padding: 10px 14px;
            border-radius: 12px;
            margin-bottom: 16px;
            font-size: 0.75rem;
            font-weight: 500;
            animation: slideDown 0.3s ease;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        
        .alert.error {
            background: linear-gradient(135deg, #fef2f2 0%, #fee2e2 100%);
            color: #dc2626;
            border-left: 4px solid #dc2626;
        }
        
        .alert.success {
            background: linear-gradient(135deg, #f0fdf4 0%, #dcfce7 100%);
            color: #16a34a;
            border-left: 4px solid #16a34a;
        }
        
        .login-link {
            text-align: center;
            margin-top: 20px;
            padding-top: 18px;
            border-top: 1px solid #e2e8f0;
            font-size: 0.75rem;
            color: #64748b;
        }
        
        .login-link a {
            color: #00A651;
            text-decoration: none;
            font-weight: 700;
            transition: all 0.3s ease;
            position: relative;
        }
        
        .login-link a::after {
            content: '';
            position: absolute;
            bottom: -2px;
            left: 0;
            width: 0;
            height: 2px;
            background: #00A651;
            transition: width 0.3s ease;
        }
        
        .login-link a:hover::after {
            width: 100%;
        }
        
        .login-link a:hover {
            color: #0088c7;
        }
        
        .city-hint {
            font-size: 0.65rem;
            color: #94a3b8;
            margin-top: 6px;
            display: flex;
            align-items: center;
            gap: 5px;
        }
        
        select optgroup {
            font-weight: 700;
            color: #1e293b;
            background: white;
        }
        
        select option {
            padding: 6px;
        }
        
        /* Responsive */
        @media (max-width: 900px) {
            .container {
                max-width: 550px;
            }
            
            .register-card {
                grid-template-columns: 1fr;
            }
            
            .hero-side {
                padding: 32px 24px;
            }
            
            .hero-side h2 {
                font-size: 1.4rem;
            }
            
            .hero-icon {
                font-size: 3.5rem;
            }
            
            .hero-features {
                display: grid;
                grid-template-columns: repeat(2, 1fr);
                gap: 8px;
            }
            
            .hero-features li {
                margin-bottom: 0;
                font-size: 0.75rem;
            }
            
            .form-side {
                padding: 28px 24px;
                max-height: none;
            }
            
            .form-side h1 {
                font-size: 1.4rem;
            }
        }
        
        @media (max-width: 640px) {
            body {
                padding: 20px 16px;
            }
            
            .form-side {
                padding: 20px 16px;
            }
            
            .form-row,
            .new-area-grid {
                grid-template-columns: 1fr;
                gap: 10px;
            }
            
            .radio-group {
                flex-direction: column;
                gap: 6px;
            }
            
            .radio-group label {
                justify-content: center;
            }
            
            .hero-features {
                display: none;
            }
        }
    </style>
</head>
<body>
    <!-- Floating Geometric Shapes -->
    <div class="shape shape-1"></div>
    <div class="shape shape-2"></div>
    <div class="shape shape-3"></div>
    <div class="shape shape-4"></div>
    
    <div class="container">
        <div class="register-card">
            <!-- Left Side - Hero Section -->
            <div class="hero-side">
                <div class="hero-icon">
                    <i class="fas fa-recycle"></i>
                </div>
                <h2>CleanTrack</h2>
                <p>Smart Waste Collection Tracking & Reporting System</p>
                <ul class="hero-features">
                    <li><i class="fas fa-check-circle"></i> Real-time tracking</li>
                    <li><i class="fas fa-check-circle"></i> Live location</li>
                    <li><i class="fab fa-whatsapp"></i> WhatsApp alerts</li>
                    <li><i class="fas fa-chart-line"></i> Performance dashboard</li>
                </ul>
            </div>
            
            <!-- Right Side - Form Section -->
            <div class="form-side">
                <h1><i class="fas fa-user-plus"></i> Create Account</h1>
                <p class="subtitle">Join CleanTrack as Resident or Contractor</p>
                
                <?php if ($error): ?>
                    <div class="alert error">
                        <i class="fas fa-exclamation-circle"></i> <?php echo $error; ?>
                    </div>
                <?php endif; ?>
                
                <?php if ($success): ?>
                    <div class="alert success">
                        <i class="fas fa-check-circle"></i> <?php echo $success; ?>
                    </div>
                <?php endif; ?>
                
                <form method="POST" action="" id="registerForm">
                    <div class="form-row">
                        <div class="form-group">
                            <label><i class="fas fa-user"></i> Username *</label>
                            <input type="text" name="username" required value="<?php echo isset($_POST['username']) ? htmlspecialchars($_POST['username']) : ''; ?>" placeholder="Choose a username">
                        </div>
                        
                        <div class="form-group">
                            <label><i class="fas fa-envelope"></i> Email *</label>
                            <input type="email" name="email" required value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>" placeholder="your@email.com">
                        </div>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label><i class="fas fa-lock"></i> Password *</label>
                            <input type="password" name="password" required placeholder="••••••••">
                        </div>
                        
                        <div class="form-group">
                            <label><i class="fas fa-lock"></i> Confirm Password *</label>
                            <input type="password" name="confirm_password" required placeholder="••••••••">
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label><i class="fas fa-user-circle"></i> Full Name *</label>
                        <input type="text" name="full_name" required value="<?php echo isset($_POST['full_name']) ? htmlspecialchars($_POST['full_name']) : ''; ?>" placeholder="Your full name">
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label><i class="fas fa-phone"></i> Phone Number</label>
                            <input type="text" name="phone" placeholder="012-3456789" value="<?php echo isset($_POST['phone']) ? htmlspecialchars($_POST['phone']) : ''; ?>">
                        </div>
                        
                        <div class="form-group">
                            <label><i class="fas fa-user-tag"></i> Register as *</label>
                            <select name="user_type" id="user_type" required>
                                <option value="resident" <?php echo (isset($_POST['user_type']) && $_POST['user_type'] == 'resident') ? 'selected' : ''; ?>>Resident</option>
                                <option value="contractor" <?php echo (isset($_POST['user_type']) && $_POST['user_type'] == 'contractor') ? 'selected' : ''; ?>>Contractor</option>
                            </select>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label><i class="fas fa-home"></i> Address</label>
                        <textarea name="address" rows="2" placeholder="Your full address"><?php echo isset($_POST['address']) ? htmlspecialchars($_POST['address']) : ''; ?></textarea>
                    </div>
                    
                    <!-- Area Selection -->
                    <div class="form-group">
                        <label><i class="fas fa-map-marker-alt"></i> Your Area *</label>
                        
                        <div class="radio-group">
                            <label>
                                <input type="radio" name="area_option" value="existing" checked onclick="toggleAreaSection('existing')">
                                Select from list
                            </label>
                            <label>
                                <input type="radio" name="area_option" value="new" onclick="toggleAreaSection('new')">
                                My area not listed
                            </label>
                        </div>
                        
                        <div id="existing-area-section" class="area-section active">
                            <select name="existing_area" id="existing_area">
                                <option value="">-- Select your area --</option>
                                <?php foreach ($areas_by_city as $city => $areas): ?>
                                    <optgroup label="📍 <?php echo $city; ?>">
                                        <?php foreach ($areas as $area): ?>
                                            <option value="<?php echo htmlspecialchars($area['area_name'] . ', ' . $area['city']); ?>">
                                                <?php echo $area['area_name']; ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </optgroup>
                                <?php endforeach; ?>
                            </select>
                            <div class="city-hint">
                                <i class="fas fa-map-marker-alt"></i> Serving: Kuantan, Pekan, Gambang
                            </div>
                        </div>
                        
                        <div id="new-area-section" class="area-section">
                            <div class="new-area-grid">
                                <div class="form-group">
                                    <label>Area Name</label>
                                    <input type="text" name="new_area" placeholder="e.g., Taman ABC">
                                </div>
                                <div class="form-group">
                                    <label>City</label>
                                    <select name="new_city">
                                        <option value="">-- Select City --</option>
                                        <option value="Kuantan">Kuantan</option>
                                        <option value="Pekan">Pekan</option>
                                        <option value="Gambang">Gambang</option>
                                    </select>
                                </div>
                                <div class="form-group">
                                    <label>State</label>
                                    <input type="text" value="Pahang" disabled style="background: #e2e8f0;">
                                    <input type="hidden" name="new_state" value="Pahang">
                                </div>
                                <div class="form-group">
                                    <label>Postcode</label>
                                    <input type="text" name="new_postcode" placeholder="e.g., 25000">
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Contractor Specific Fields -->
                    <div id="contractor-fields" class="contractor-fields">
                        <div class="warning-banner">
                            <i class="fas fa-shield-alt"></i> 
                            <strong>Contractor Registration</strong><br>
                            Please provide your company details. Your account will be reviewed by admin.
                        </div>
                        
                        <div class="form-group">
                            <label><i class="fas fa-building"></i> Company Name *</label>
                            <input type="text" name="company_name" placeholder="e.g., Alam Flora Sdn Bhd" value="<?php echo isset($_POST['company_name']) ? htmlspecialchars($_POST['company_name']) : ''; ?>">
                        </div>
                        
                        <div class="form-group">
                            <label><i class="fas fa-map-pin"></i> Assigned Area *</label>
                            <select name="assigned_area">
                                <option value="">-- Select area to be assigned --</option>
                                <option value="Kuantan" <?php echo (isset($_POST['assigned_area']) && $_POST['assigned_area'] == 'Kuantan') ? 'selected' : ''; ?>>Kuantan Area</option>
                                <option value="Pekan" <?php echo (isset($_POST['assigned_area']) && $_POST['assigned_area'] == 'Pekan') ? 'selected' : ''; ?>>Pekan Area</option>
                                <option value="Gambang" <?php echo (isset($_POST['assigned_area']) && $_POST['assigned_area'] == 'Gambang') ? 'selected' : ''; ?>>Gambang Area</option>
                            </select>
                            <div class="city-hint">
                                <i class="fas fa-info-circle"></i> You will cover all sub-areas in your chosen area
                            </div>
                        </div>
                        
                        <div class="form-row">
                            <div class="form-group">
                                <label><i class="fas fa-truck"></i> Vehicle Type</label>
                                <select name="vehicle_type">
                                    <option value="">Select Vehicle</option>
                                    <option value="compactor_truck">Compactor Truck - Household Waste Collection</option>
                                    <option value="tipper_truck">Tipper Truck - Bulk Waste / Debris</option>
                                    <option value="arm_roll_truck">Arm Roll Truck - RORO Bin Transport</option>
                                    <option value="road_sweeper">Road Sweeper - Street Cleaning</option>
                                </select>
                            </div>
                            <div class="form-group">
                                <label><i class="fas fa-car"></i> Vehicle Plate</label>
                                <input type="text" name="vehicle_plate" placeholder="e.g., BAM 1234" value="<?php echo isset($_POST['vehicle_plate']) ? htmlspecialchars($_POST['vehicle_plate']) : ''; ?>">
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <label><i class="fas fa-id-card"></i> License Number *</label>
                            <input type="text" name="license_number" placeholder="e.g., SWM-001234" value="<?php echo isset($_POST['license_number']) ? htmlspecialchars($_POST['license_number']) : ''; ?>">
                        </div>
                    </div>
                    
                    <button type="submit" class="btn-register">
                        <i class="fas fa-user-plus"></i>
                        <span>Create Account</span>
                    </button>
                </form>
                
                <div class="login-link">
                    Already have an account? <a href="login.php">Sign in</a>
                </div>
            </div>
        </div>
    </div>
    
    <script>
        function toggleAreaSection(option) {
            const existingSection = document.getElementById('existing-area-section');
            const newSection = document.getElementById('new-area-section');
            
            if (option === 'existing') {
                existingSection.classList.add('active');
                newSection.classList.remove('active');
                document.getElementById('existing_area').disabled = false;
                document.querySelectorAll('#new-area-section input, #new-area-section select').forEach(input => {
                    input.disabled = true;
                });
            } else {
                existingSection.classList.remove('active');
                newSection.classList.add('active');
                document.getElementById('existing_area').disabled = true;
                document.querySelectorAll('#new-area-section input, #new-area-section select').forEach(input => {
                    input.disabled = false;
                });
            }
        }
        
        function toggleContractorFields() {
            const userType = document.getElementById('user_type').value;
            const contractorFields = document.getElementById('contractor-fields');
            
            if (userType === 'contractor') {
                contractorFields.classList.add('show');
                document.querySelectorAll('#contractor-fields select[required], #contractor-fields input[required]').forEach(input => {
                    input.required = true;
                });
            } else {
                contractorFields.classList.remove('show');
                document.querySelectorAll('#contractor-fields select, #contractor-fields input').forEach(input => {
                    input.required = false;
                });
            }
        }
        
        // Initialize
        document.getElementById('user_type').addEventListener('change', toggleContractorFields);
        toggleContractorFields();
        toggleAreaSection('existing');
    </script>
</body>
</html>