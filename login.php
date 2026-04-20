<?php
require_once 'config/database.php';

$error = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username = mysqli_real_escape_string($conn, $_POST['username']);
    $password = $_POST['password'];
    
    // Find user
    $result = $conn->query("SELECT * FROM users WHERE username='$username' OR email='$username'");
    
    if ($result->num_rows == 1) {
        $user = $result->fetch_assoc();
        
        // Check account status
        if ($user['status'] == 'pending') {
            $error = "Your account is pending admin approval. Please wait for confirmation.";
        } elseif ($user['status'] == 'suspended') {
            $error = "Your account has been suspended. Please contact administrator.";
        } elseif (password_verify($password, $user['password'])) {
            // Set session
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['full_name'] = $user['full_name'];
            $_SESSION['user_type'] = $user['user_type'];
            
            // Update last login
            $conn->query("UPDATE users SET last_login = NOW() WHERE id = " . $user['id']);
            
            // Redirect based on user type
            if ($user['user_type'] == 'admin') {
                header("Location: admin/dashboard.php");
            } elseif ($user['user_type'] == 'contractor') {
                header("Location: contractor/dashboard.php");
            } elseif ($user['user_type'] == 'resident') {
                header("Location: resident/dashboard.php");
            } else {
                header("Location: dashboard.php");
            }
            exit();
        } else {
            $error = "Invalid password!";
        }
    } else {
        $error = "User not found!";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - CleanTrack | Smart Waste Collection System</title>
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
            max-width: 1100px;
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
        .login-card {
            display: grid;
            grid-template-columns: 1fr 1fr;
            background: rgba(255, 255, 255, 0.25);
            backdrop-filter: blur(15px);
            border-radius: 32px;
            overflow: hidden;
            box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.25), 0 0 0 1px rgba(255, 255, 255, 0.2);
            transition: transform 0.3s ease, box-shadow 0.3s ease;
        }
        
        .login-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 35px 60px -15px rgba(0, 0, 0, 0.3);
        }
        
        /* Left Side - Image/Video Section */
        .hero-side {
            background: linear-gradient(135deg, rgba(0, 166, 81, 0.9), rgba(0, 136, 199, 0.8));
            padding: 40px 32px;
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
            font-size: 5rem;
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
            font-size: 1.8rem;
            font-weight: 700;
            margin-bottom: 16px;
            position: relative;
            z-index: 1;
        }
        
        .hero-side p {
            color: rgba(255, 255, 255, 0.95);
            font-size: 0.95rem;
            line-height: 1.6;
            margin-bottom: 32px;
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
            margin-bottom: 16px;
            display: flex;
            align-items: center;
            gap: 12px;
            font-size: 0.9rem;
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
            width: 28px;
            height: 28px;
            background: rgba(255, 255, 255, 0.2);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 0.8rem;
        }
        
        /* Right Side - Form Section */
        .form-side {
            padding: 48px 40px;
            background: rgba(255, 255, 255, 0.9);
            backdrop-filter: blur(10px);
        }
        
        .form-side h1 {
            font-size: 2rem;
            font-weight: 700;
            color: #1e293b;
            margin-bottom: 8px;
            letter-spacing: -0.5px;
        }
        
        .form-side h1 i {
            color: #00A651;
            margin-right: 10px;
        }
        
        .form-side .subtitle {
            color: #64748b;
            font-size: 0.9rem;
            margin-bottom: 32px;
        }
        
        .form-group {
            margin-bottom: 24px;
            position: relative;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            color: #1e293b;
            font-size: 0.85rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        
        .form-group label i {
            width: 20px;
            color: #00A651;
            margin-right: 8px;
        }
        
        .form-group input {
            width: 100%;
            padding: 14px 16px;
            border: 2px solid #e2e8f0;
            border-radius: 16px;
            font-size: 0.95rem;
            font-family: 'Inter', sans-serif;
            transition: all 0.3s ease;
            background: white;
        }
        
        .form-group input:focus {
            outline: none;
            border-color: #00A651;
            background: white;
            box-shadow: 0 0 0 4px rgba(0, 166, 81, 0.15);
            transform: translateY(-2px);
        }
        
        .form-group input:hover {
            border-color: #00A651;
            transform: translateY(-1px);
        }
        
        .btn-login {
            width: 100%;
            padding: 16px;
            background: linear-gradient(135deg, #00A651 0%, #0088c7 100%);
            color: white;
            border: none;
            border-radius: 40px;
            font-size: 1rem;
            font-weight: 700;
            cursor: pointer;
            transition: all 0.3s ease;
            margin-top: 8px;
            text-transform: uppercase;
            letter-spacing: 1px;
            position: relative;
            overflow: hidden;
        }
        
        .btn-login::before {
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
        
        .btn-login:hover::before {
            width: 300px;
            height: 300px;
        }
        
        .btn-login:hover {
            transform: translateY(-3px);
            box-shadow: 0 15px 30px -10px rgba(0, 166, 81, 0.5);
        }
        
        .btn-login:active {
            transform: translateY(0);
        }
        
        .btn-login i {
            margin-right: 10px;
            position: relative;
            z-index: 1;
        }
        
        .btn-login span {
            position: relative;
            z-index: 1;
        }
        
        .alert {
            padding: 14px 18px;
            border-radius: 16px;
            margin-bottom: 24px;
            font-size: 0.85rem;
            font-weight: 500;
            animation: slideDown 0.3s ease;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .alert.error {
            background: linear-gradient(135deg, #fef2f2 0%, #fee2e2 100%);
            color: #dc2626;
            border-left: 4px solid #dc2626;
        }
        
        .alert i {
            font-size: 1.1rem;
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
        
        .register-link {
            text-align: center;
            margin-top: 28px;
            padding-top: 24px;
            border-top: 1px solid #e2e8f0;
            font-size: 0.9rem;
            color: #64748b;
        }
        
        .register-link a {
            color: #00A651;
            text-decoration: none;
            font-weight: 700;
            transition: all 0.3s ease;
            position: relative;
        }
        
        .register-link a::after {
            content: '';
            position: absolute;
            bottom: -2px;
            left: 0;
            width: 0;
            height: 2px;
            background: #00A651;
            transition: width 0.3s ease;
        }
        
        .register-link a:hover::after {
            width: 100%;
        }
        
        .register-link a:hover {
            color: #0088c7;
        }
        
        /* Responsive */
        @media (max-width: 768px) {
            .login-card {
                grid-template-columns: 1fr;
            }
            
            .hero-side {
                padding: 32px 24px;
            }
            
            .hero-side h2 {
                font-size: 1.5rem;
            }
            
            .hero-icon {
                font-size: 3.5rem;
            }
            
            .hero-features li {
                font-size: 0.8rem;
            }
            
            .form-side {
                padding: 32px 24px;
            }
            
            .form-side h1 {
                font-size: 1.6rem;
            }
        }
        
        @media (max-width: 480px) {
            body {
                padding: 20px 16px;
            }
            
            .hero-features {
                display: none;
            }
            
            .form-side {
                padding: 24px 20px;
            }
        }
        
        /* Custom scrollbar */
        ::-webkit-scrollbar {
            width: 8px;
        }
        
        ::-webkit-scrollbar-track {
            background: #e8f5e9;
            border-radius: 10px;
        }
        
        ::-webkit-scrollbar-thumb {
            background: #00A651;
            border-radius: 10px;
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
        <div class="login-card">
            <!-- Left Side - Hero/Image Section -->
            <div class="hero-side">
                <div class="hero-icon">
                    <i class="fas fa-recycle"></i>
                </div>
                <h2>CleanTrack</h2>
                <p>Smart Waste Collection Tracking & Reporting System</p>
                <ul class="hero-features">
                    <li><i class="fas fa-check-circle"></i> Real-time complaint tracking</li>
                    <li><i class="fas fa-check-circle"></i> Live vehicle location</li>
                    <li><i class="fab fa-whatsapp"></i> WhatsApp notifications</li>
                    <li><i class="fas fa-chart-line"></i> Performance dashboard</li>
                </ul>
            </div>
            
            <!-- Right Side - Form Section -->
            <div class="form-side">
                <h1><i class="fas fa-trash-alt"></i> Welcome Back!</h1>
                <p class="subtitle">Login to your CleanTrack account</p>
                
                <?php if ($error): ?>
                    <div class="alert error">
                        <i class="fas fa-exclamation-circle"></i> <?php echo $error; ?>
                    </div>
                <?php endif; ?>
                
                <form method="POST" action="">
                    <div class="form-group">
                        <label><i class="fas fa-user"></i> Username or Email</label>
                        <input type="text" name="username" required placeholder="Enter your username or email" autocomplete="off">
                    </div>
                    
                    <div class="form-group">
                        <label><i class="fas fa-lock"></i> Password</label>
                        <input type="password" name="password" required placeholder="Enter your password">
                    </div>
                    
                    <button type="submit" class="btn-login">
                        <i class="fas fa-sign-in-alt"></i>
                        <span>Login</span>
                    </button>
                </form>
                
                <div class="register-link">
                    Don't have an account? <a href="register.php">Register here</a>
                </div>
            </div>
        </div>
    </div>
</body>
</html>