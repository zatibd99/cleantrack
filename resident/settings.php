<?php
require_once '../config/database.php';
$title = "Account Settings";
include '../includes/header.php';

// Get user data
$user_query = "SELECT * FROM users WHERE id = $user_id";
$user_result = $conn->query($user_query);
$user = $user_result->fetch_assoc();

// Get system settings from database
$settings_data = [];
$settings_query = "SELECT setting_key, setting_value FROM system_settings";
$settings_result = $conn->query($settings_query);
if ($settings_result) {
    while($row = $settings_result->fetch_assoc()) {
        $settings_data[$row['setting_key']] = $row['setting_value'];
    }
}

// Create user_settings table if not exists
$create_settings_table = "CREATE TABLE IF NOT EXISTS user_settings (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL UNIQUE,
    theme ENUM('light', 'dark') DEFAULT 'light',
    notify_email BOOLEAN DEFAULT TRUE,
    notify_whatsapp BOOLEAN DEFAULT FALSE,
    two_factor BOOLEAN DEFAULT FALSE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NULL ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
)";
$conn->query($create_settings_table);

// Get or create user settings
$settings_query = "SELECT * FROM user_settings WHERE user_id = $user_id";
$settings_result = $conn->query($settings_query);

if ($settings_result && $settings_result->num_rows > 0) {
    $settings = $settings_result->fetch_assoc();
} else {
    // Create default settings
    $insert_settings = "INSERT INTO user_settings (user_id, theme, notify_email, notify_whatsapp, two_factor) 
                        VALUES ($user_id, 'light', 1, 0, 0)";
    $conn->query($insert_settings);
    
    $settings = [
        'theme' => 'light',
        'notify_email' => 1,
        'notify_whatsapp' => 0,
        'two_factor' => 0
    ];
}

// Handle form submission
$success = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['update_profile'])) {
        $full_name = mysqli_real_escape_string($conn, $_POST['full_name']);
        $phone = mysqli_real_escape_string($conn, $_POST['phone']);
        $address = mysqli_real_escape_string($conn, $_POST['address']);
        $area = mysqli_real_escape_string($conn, $_POST['area']);
        
        $update_query = "UPDATE users SET 
                        full_name='$full_name', 
                        phone='$phone', 
                        address='$address', 
                        area='$area' 
                        WHERE id=$user_id";
        
        if ($conn->query($update_query)) {
            $_SESSION['full_name'] = $full_name;
            $success = "Profile updated successfully!";
            // Refresh user data
            $user_result = $conn->query($user_query);
            $user = $user_result->fetch_assoc();
        } else {
            $error = "Error updating profile: " . $conn->error;
        }
    }
    
    elseif (isset($_POST['change_password'])) {
        $current = $_POST['current_password'];
        $new = $_POST['new_password'];
        $confirm = $_POST['confirm_password'];
        
        if (!password_verify($current, $user['password'])) {
            $error = "Current password is incorrect!";
        } elseif ($new !== $confirm) {
            $error = "New passwords do not match!";
        } elseif (strlen($new) < 6) {
            $error = "Password must be at least 6 characters!";
        } else {
            $hashed = password_hash($new, PASSWORD_DEFAULT);
            $update_query = "UPDATE users SET password='$hashed' WHERE id=$user_id";
            
            if ($conn->query($update_query)) {
                $success = "Password changed successfully!";
            } else {
                $error = "Error changing password: " . $conn->error;
            }
        }
    }
    
    elseif (isset($_POST['update_settings'])) {
        $theme = $_POST['theme'];
        $notify_email = isset($_POST['notify_email']) ? 1 : 0;
        $notify_whatsapp = isset($_POST['notify_whatsapp']) ? 1 : 0;
        $two_factor = isset($_POST['two_factor']) ? 1 : 0;
        
        $update_query = "UPDATE user_settings SET 
                        theme='$theme',
                        notify_email=$notify_email,
                        notify_whatsapp=$notify_whatsapp,
                        two_factor=$two_factor
                        WHERE user_id=$user_id";
        
        if ($conn->query($update_query)) {
            $success = "Settings updated successfully!";
            // Refresh settings
            $settings_result = $conn->query("SELECT * FROM user_settings WHERE user_id = $user_id");
            $settings = $settings_result->fetch_assoc();
            
            // Apply theme immediately via JavaScript (will be handled in footer)
            $_SESSION['user_theme'] = $theme;
        } else {
            $error = "Error updating settings: " . $conn->error;
        }
    }
}

// Set theme class for body
$theme_class = ($settings['theme'] ?? 'light') == 'dark' ? 'dark-mode' : '';
?>

<style>
    /* ============================================ */
    /* SETTINGS PAGE - MODERN & PROFESSIONAL */
    /* ============================================ */
    
    :root {
        --alam-green: #00A651;
        --alam-green-dark: #008c44;
        --alam-green-light: #4CAF50;
        --alam-green-soft: #E8F5E9;
        --alam-text: #1e293b;
        --alam-text-light: #64748b;
        --alam-border: #e2e8f0;
        --alam-shadow: 0 1px 3px rgba(0,0,0,0.05);
        --alam-shadow-hover: 0 10px 25px -5px rgba(0,0,0,0.1);
        --alam-bg: #ffffff;
        --alam-bg-secondary: #f8fafc;
    }
    
    /* Dark Mode Variables */
    body.dark-mode {
        --alam-text: #f1f5f9;
        --alam-text-light: #94a3b8;
        --alam-border: #334155;
        --alam-shadow: 0 1px 3px rgba(255,255,255,0.05);
        --alam-shadow-hover: 0 10px 25px -5px rgba(0,0,0,0.3);
        --alam-bg: #1e293b;
        --alam-bg-secondary: #0f172a;
    }
    
    body.dark-mode .settings-card,
    body.dark-mode .form-group input,
    body.dark-mode .form-group select,
    body.dark-mode .form-group textarea,
    body.dark-mode .whatsapp-demo,
    body.dark-mode .info-box {
        background: var(--alam-bg-secondary);
        border-color: var(--alam-border);
        color: var(--alam-text);
    }
    
    body.dark-mode .form-group input:disabled {
        background: #334155;
        color: #94a3b8;
    }
    
    body.dark-mode .demo-message {
        background: #1e293b;
    }
    
    body.dark-mode .tab-btn:not(.active) {
        color: #94a3b8;
    }
    
    body.dark-mode .tab-btn:not(.active):hover {
        background: #334155;
        color: #f1f5f9;
    }

    .settings-container {
        max-width: 1000px;
        margin: 0 auto;
    }
    
    /* Page Header */
    .page-header {
        margin-bottom: 1.5rem;
    }
    
    .page-header h2 {
        font-size: 1.5rem;
        font-weight: 700;
        color: var(--alam-text);
        margin-bottom: 0.3rem;
        display: flex;
        align-items: center;
        gap: 10px;
    }
    
    .page-header h2 i {
        color: var(--alam-green);
        font-size: 1.5rem;
    }
    
    .page-header p {
        color: var(--alam-text-light);
        font-size: 0.85rem;
    }
    
    /* Main Card */
    .settings-card {
        background: var(--alam-bg);
        border-radius: 20px;
        padding: 1.5rem;
        box-shadow: var(--alam-shadow);
        border: 1px solid var(--alam-border);
        margin-bottom: 1.5rem;
    }
    
    /* Tabs */
    .settings-tabs {
        display: flex;
        gap: 0.5rem;
        margin-bottom: 1.5rem;
        flex-wrap: wrap;
        border-bottom: 1px solid var(--alam-border);
        padding-bottom: 0.5rem;
    }
    
    .tab-btn {
        padding: 0.6rem 1.2rem;
        background: transparent;
        border: none;
        border-radius: 40px;
        font-size: 0.85rem;
        font-weight: 600;
        color: var(--alam-text-light);
        cursor: pointer;
        transition: all 0.3s;
        display: inline-flex;
        align-items: center;
        gap: 8px;
    }
    
    .tab-btn i {
        color: var(--alam-text-light);
        font-size: 0.9rem;
    }
    
    .tab-btn:hover {
        background: var(--alam-green-soft);
        color: var(--alam-text);
    }
    
    .tab-btn:hover i {
        color: var(--alam-green);
    }
    
    .tab-btn.active {
        background: var(--alam-green);
        color: white;
    }
    
    .tab-btn.active i {
        color: white;
    }
    
    /* Tab Panes */
    .tab-pane {
        display: none;
        animation: fadeIn 0.3s ease;
    }
    
    .tab-pane.active {
        display: block;
    }
    
    @keyframes fadeIn {
        from { opacity: 0; transform: translateY(10px); }
        to { opacity: 1; transform: translateY(0); }
    }
    
    .pane-title {
        font-size: 1rem;
        font-weight: 600;
        color: var(--alam-text);
        margin-bottom: 1.2rem;
        display: flex;
        align-items: center;
        gap: 8px;
        padding-bottom: 0.5rem;
        border-bottom: 2px solid var(--alam-green-soft);
    }
    
    .pane-title i {
        color: var(--alam-green);
    }
    
    /* Form Styles */
    .form-group {
        margin-bottom: 1.2rem;
    }
    
    .form-group label {
        display: block;
        margin-bottom: 0.4rem;
        color: var(--alam-text);
        font-weight: 600;
        font-size: 0.85rem;
    }
    
    .form-group label i {
        color: var(--alam-green);
        margin-right: 6px;
        width: 20px;
    }
    
    .form-group input,
    .form-group select,
    .form-group textarea {
        width: 100%;
        padding: 0.7rem 1rem;
        border: 1.5px solid var(--alam-border);
        border-radius: 12px;
        font-size: 0.85rem;
        font-family: inherit;
        transition: all 0.2s;
        background: #fafbfc;
    }
    
    .form-group input:focus,
    .form-group select:focus,
    .form-group textarea:focus {
        border-color: var(--alam-green);
        outline: none;
        background: white;
        box-shadow: 0 0 0 3px rgba(0,166,81,0.1);
    }
    
    .form-group input:disabled {
        background: #f1f5f9;
        cursor: not-allowed;
    }
    
    .form-row {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 1rem;
    }
    
    /* Checkbox Group */
    .checkbox-group {
        display: flex;
        align-items: center;
        gap: 0.8rem;
        padding: 0.5rem 0;
        margin-bottom: 0.5rem;
    }
    
    .checkbox-group input[type="checkbox"] {
        width: 18px;
        height: 18px;
        cursor: pointer;
        accent-color: var(--alam-green);
    }
    
    .checkbox-group label {
        margin: 0;
        cursor: pointer;
        font-weight: 500;
        color: var(--alam-text);
    }
    
    /* Buttons */
    .btn-save {
        background: var(--alam-green);
        color: white;
        padding: 0.8rem 1.5rem;
        border: none;
        border-radius: 40px;
        font-size: 0.9rem;
        font-weight: 600;
        cursor: pointer;
        transition: all 0.3s;
        width: 100%;
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
        margin-top: 0.5rem;
    }
    
    .btn-save:hover {
        background: var(--alam-green-dark);
        transform: translateY(-2px);
        box-shadow: 0 5px 15px rgba(0,166,81,0.3);
    }
    
    /* Alert Messages */
    .alert-success {
        background: #D1FAE5;
        color: #059669;
        padding: 0.8rem 1rem;
        border-radius: 12px;
        margin-bottom: 1rem;
        display: flex;
        align-items: center;
        gap: 10px;
        font-size: 0.85rem;
        border-left: 4px solid #10B981;
    }
    
    .alert-error {
        background: #FEE2E2;
        color: #DC2626;
        padding: 0.8rem 1rem;
        border-radius: 12px;
        margin-bottom: 1rem;
        display: flex;
        align-items: center;
        gap: 10px;
        font-size: 0.85rem;
        border-left: 4px solid #EF4444;
    }
    
    /* Info Box */
    .info-box {
        background: #EFF6FF;
        border-left: 4px solid #3B82F6;
        padding: 1rem;
        border-radius: 12px;
        margin: 1rem 0;
    }
    
    .info-box i {
        color: #3B82F6;
        margin-right: 8px;
    }
    
    .info-box p {
        margin: 0;
        font-size: 0.8rem;
        color: var(--alam-text);
    }
    
    /* WhatsApp Demo */
    .whatsapp-demo {
        background: linear-gradient(135deg, #DCFCE7 0%, #E8F5E9 100%);
        border-radius: 16px;
        padding: 1rem;
        text-align: center;
        margin: 1rem 0;
        border: 1px solid #A7F3D0;
    }
    
    body.dark-mode .whatsapp-demo {
        background: linear-gradient(135deg, #064E3B 0%, #065F46 100%);
    }
    
    .whatsapp-demo i {
        font-size: 2.5rem;
        color: #25D366;
        margin-bottom: 0.5rem;
    }
    
    .whatsapp-demo h4 {
        color: #075E54;
        margin-bottom: 0.3rem;
        font-size: 1rem;
    }
    
    body.dark-mode .whatsapp-demo h4 {
        color: #34D399;
    }
    
    .whatsapp-demo p {
        color: var(--alam-text-light);
        font-size: 0.8rem;
        margin-bottom: 0.5rem;
    }
    
    .demo-message {
        background: white;
        border-radius: 12px;
        padding: 0.8rem;
        text-align: left;
        max-width: 280px;
        margin: 0.8rem auto 0;
        box-shadow: 0 2px 8px rgba(0,0,0,0.05);
    }
    
    body.dark-mode .demo-message {
        background: #1e293b;
    }
    
    .demo-message p {
        margin: 0.2rem 0;
        font-size: 0.75rem;
    }
    
    .badge-wa {
        background: #25D366;
        color: white;
        padding: 0.2rem 0.8rem;
        border-radius: 30px;
        font-size: 0.7rem;
        display: inline-block;
    }
    
    /* Theme Preview */
    .theme-preview {
        display: flex;
        gap: 1rem;
        margin-top: 0.5rem;
    }
    
    .theme-option {
        flex: 1;
        text-align: center;
        padding: 1rem;
        border-radius: 12px;
        cursor: pointer;
        transition: all 0.3s;
        border: 2px solid transparent;
    }
    
    .theme-option.light {
        background: #ffffff;
        border-color: #e2e8f0;
        color: #1e293b;
    }
    
    .theme-option.dark {
        background: #1e293b;
        border-color: #334155;
        color: white;
    }
    
    .theme-option.selected {
        border-color: var(--alam-green);
        box-shadow: 0 0 0 2px rgba(0,166,81,0.2);
    }
    
    .theme-option i {
        font-size: 2rem;
        margin-bottom: 0.5rem;
        display: block;
    }
    
    /* Responsive */
    @media (max-width: 768px) {
        .settings-card {
            padding: 1rem;
        }
        
        .settings-tabs {
            flex-direction: column;
            gap: 0.3rem;
        }
        
        .tab-btn {
            width: 100%;
            justify-content: center;
        }
        
        .form-row {
            grid-template-columns: 1fr;
            gap: 0.8rem;
        }
        
        .page-header h2 {
            font-size: 1.3rem;
        }
        
        .theme-preview {
            flex-direction: column;
        }
    }
</style>

<div class="settings-container">
    <div class="page-header">
        <h2>
            <i class="fas fa-cog"></i>
            Account Settings
        </h2>
        <p>Manage your profile, security, and notification preferences</p>
    </div>
    
    <?php if ($success): ?>
        <div class="alert-success">
            <i class="fas fa-check-circle"></i> <?php echo $success; ?>
        </div>
    <?php endif; ?>
    
    <?php if ($error): ?>
        <div class="alert-error">
            <i class="fas fa-exclamation-circle"></i> <?php echo $error; ?>
        </div>
    <?php endif; ?>
    
    <div class="settings-card">
        <!-- Settings Tabs -->
        <div class="settings-tabs">
            <button class="tab-btn active" onclick="openTab(event, 'profile')">
                <i class="fas fa-user"></i> Profile
            </button>
            <button class="tab-btn" onclick="openTab(event, 'security')">
                <i class="fas fa-lock"></i> Security
            </button>
            <button class="tab-btn" onclick="openTab(event, 'notifications')">
                <i class="fas fa-bell"></i> Notifications
            </button>
            <button class="tab-btn" onclick="openTab(event, 'preferences')">
                <i class="fas fa-palette"></i> Appearance
            </button>
        </div>
        
        <!-- Tab 1: Profile -->
        <div id="profile" class="tab-pane active">
            <div class="pane-title">
                <i class="fas fa-user-edit"></i> Edit Profile
            </div>
            
            <form method="POST" action="">
                <div class="form-row">
                    <div class="form-group">
                        <label><i class="fas fa-user"></i> Full Name</label>
                        <input type="text" name="full_name" value="<?php echo htmlspecialchars($user['full_name']); ?>" required>
                    </div>
                    
                    <div class="form-group">
                        <label><i class="fas fa-envelope"></i> Email</label>
                        <input type="email" value="<?php echo $user['email']; ?>" disabled>
                        <small style="color: var(--alam-text-light); font-size: 0.7rem;">Email cannot be changed</small>
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label><i class="fas fa-phone"></i> Phone Number</label>
                        <input type="tel" name="phone" value="<?php echo htmlspecialchars($user['phone'] ?? ''); ?>" placeholder="e.g., 0123456789">
                    </div>
                    
                    <div class="form-group">
                        <label><i class="fas fa-map-marker-alt"></i> Area</label>
                        <input type="text" name="area" value="<?php echo htmlspecialchars($user['area'] ?? ''); ?>" placeholder="e.g., Kuantan, Pekan, Gambang">
                    </div>
                </div>
                
                <div class="form-group">
                    <label><i class="fas fa-home"></i> Address</label>
                    <textarea name="address" rows="3" placeholder="Your full address"><?php echo htmlspecialchars($user['address'] ?? ''); ?></textarea>
                </div>
                
                <button type="submit" name="update_profile" class="btn-save">
                    <i class="fas fa-save"></i> Update Profile
                </button>
            </form>
        </div>
        
        <!-- Tab 2: Security -->
        <div id="security" class="tab-pane">
            <div class="pane-title">
                <i class="fas fa-lock"></i> Change Password
            </div>
            
            <form method="POST" action="">
                <div class="form-group">
                    <label><i class="fas fa-key"></i> Current Password</label>
                    <input type="password" name="current_password" required>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label><i class="fas fa-lock"></i> New Password</label>
                        <input type="password" name="new_password" required>
                        <small style="font-size: 0.7rem; color: var(--alam-text-light);">Minimum 6 characters</small>
                    </div>
                    
                    <div class="form-group">
                        <label><i class="fas fa-check-circle"></i> Confirm Password</label>
                        <input type="password" name="confirm_password" required>
                    </div>
                </div>
                
                <div class="checkbox-group">
                    <input type="checkbox" name="two_factor" id="two_factor" <?php echo ($settings['two_factor'] ?? 0) ? 'checked' : ''; ?>>
                    <label for="two_factor">Enable Two-Factor Authentication (2FA)</label>
                </div>
                <p style="color: var(--alam-text-light); font-size: 0.75rem; margin-bottom: 1rem; margin-left: 1.8rem;">
                    <i class="fas fa-info-circle"></i> When enabled, you'll need a verification code from your phone to login.
                </p>
                
                <button type="submit" name="change_password" class="btn-save">
                    <i class="fas fa-sync-alt"></i> Change Password
                </button>
            </form>
        </div>
        
        <!-- Tab 3: Notifications -->
        <div id="notifications" class="tab-pane">
            <div class="pane-title">
                <i class="fas fa-bell"></i> Notification Preferences
            </div>
            
            <!-- WhatsApp Demo -->
            <div class="whatsapp-demo">
                <i class="fab fa-whatsapp"></i>
                <h4>WhatsApp Notifications</h4>
                <p>Get real-time updates when your complaint status changes</p>
                <div class="demo-message">
                    <p><strong>🟢 Job Started</strong></p>
                    <p>Contractor is on the way to your location!</p>
                    <p>📍 Address: <?php echo htmlspecialchars(substr($user['address'] ?? 'Your address', 0, 40)); ?>...</p>
                    <p style="font-size: 0.65rem; color: #999;">Powered by WhatsApp Business</p>
                </div>
                <span class="badge-wa" style="margin-top: 0.5rem;">Free notifications</span>
            </div>
            
            <form method="POST" action="">
                <div class="form-group">
                    <label><i class="fab fa-whatsapp" style="color: #25D366;"></i> WhatsApp Number</label>
                    <div style="display: flex; gap: 0.8rem; align-items: center; flex-wrap: wrap;">
                        <input type="text" value="<?php echo htmlspecialchars($user['phone'] ?? 'Not set'); ?>" disabled style="flex: 1;">
                        <span class="badge-wa" style="background: #00A651;">Registered</span>
                    </div>
                    <small style="color: var(--alam-text-light); font-size: 0.7rem;">
                        <i class="fas fa-info-circle"></i> Using your registered phone number. 
                        <a href="#" onclick="openTab(event, 'profile'); return false;" style="color: var(--alam-green);">Update in Profile</a>
                    </small>
                </div>
                
                <div class="checkbox-group">
                    <input type="checkbox" name="notify_whatsapp" id="notify_whatsapp" <?php echo ($settings['notify_whatsapp'] ?? 0) ? 'checked' : ''; ?>>
                    <label for="notify_whatsapp">
                        <i class="fab fa-whatsapp" style="color: #25D366;"></i> Enable WhatsApp Notifications
                    </label>
                </div>
                
                <div class="checkbox-group">
                    <input type="checkbox" name="notify_email" id="notify_email" <?php echo ($settings['notify_email'] ?? 1) ? 'checked' : ''; ?>>
                    <label for="notify_email">
                        <i class="fas fa-envelope" style="color: #00A651;"></i> Enable Email Notifications
                    </label>
                </div>
                
                <div class="info-box">
                    <i class="fas fa-info-circle"></i>
                    <p>You will receive notifications when: complaint is received, assigned to contractor, job started, and job completed.</p>
                </div>
                
                <button type="submit" name="update_settings" class="btn-save">
                    <i class="fas fa-save"></i> Save Notification Settings
                </button>
            </form>
        </div>
        
        <!-- Tab 4: Appearance (Light/Dark Mode) -->
        <div id="preferences" class="tab-pane">
            <div class="pane-title">
                <i class="fas fa-palette"></i> Appearance
            </div>
            
            <form method="POST" action="" id="themeForm">
                <div class="form-group">
                    <label><i class="fas fa-moon"></i> Theme Mode</label>
                    <div class="theme-preview">
                        <div class="theme-option light <?php echo ($settings['theme'] ?? 'light') == 'light' ? 'selected' : ''; ?>" onclick="selectTheme('light')">
                            <i class="fas fa-sun"></i>
                            <strong>Light Mode</strong>
                            <p style="font-size: 0.7rem; margin-top: 0.3rem;">Bright and clean</p>
                        </div>
                        <div class="theme-option dark <?php echo ($settings['theme'] ?? 'light') == 'dark' ? 'selected' : ''; ?>" onclick="selectTheme('dark')">
                            <i class="fas fa-moon"></i>
                            <strong>Dark Mode</strong>
                            <p style="font-size: 0.7rem; margin-top: 0.3rem;">Easy on the eyes</p>
                        </div>
                    </div>
                    <input type="hidden" name="theme" id="themeValue" value="<?php echo $settings['theme'] ?? 'light'; ?>">
                </div>
                
                <button type="submit" name="update_settings" class="btn-save">
                    <i class="fas fa-save"></i> Save Appearance Settings
                </button>
            </form>
        </div>
    </div>
</div>

<script>
function openTab(event, tabName) {
    // Hide all tab panes
    document.querySelectorAll('.tab-pane').forEach(pane => {
        pane.classList.remove('active');
    });
    
    // Remove active class from all tab buttons
    document.querySelectorAll('.tab-btn').forEach(btn => {
        btn.classList.remove('active');
    });
    
    // Show selected tab pane
    document.getElementById(tabName).classList.add('active');
    
    // Add active class to clicked button
    if (event && event.currentTarget) {
        event.currentTarget.classList.add('active');
    }
}

function selectTheme(theme) {
    // Update hidden input
    document.getElementById('themeValue').value = theme;
    
    // Update UI selection
    document.querySelectorAll('.theme-option').forEach(opt => {
        opt.classList.remove('selected');
    });
    document.querySelector(`.theme-option.${theme}`).classList.add('selected');
    
    // Apply theme immediately (preview)
    if (theme === 'dark') {
        document.body.classList.add('dark-mode');
    } else {
        document.body.classList.remove('dark-mode');
    }
}

// Apply saved theme on page load
document.addEventListener('DOMContentLoaded', function() {
    const savedTheme = '<?php echo $settings['theme'] ?? 'light'; ?>';
    if (savedTheme === 'dark') {
        document.body.classList.add('dark-mode');
    }
});

// WhatsApp notification preview on change
const notifyWhatsapp = document.getElementById('notify_whatsapp');
if (notifyWhatsapp) {
    notifyWhatsapp.addEventListener('change', function() {
        if (this.checked) {
            console.log('📱 WhatsApp notifications enabled');
        } else {
            console.log('📱 WhatsApp notifications disabled');
        }
    });
}

// Password form validation
const passwordForm = document.querySelector('#security form');
if (passwordForm) {
    passwordForm.addEventListener('submit', function(e) {
        const newPass = this.querySelector('input[name="new_password"]').value;
        const confirmPass = this.querySelector('input[name="confirm_password"]').value;
        
        if (newPass !== confirmPass) {
            e.preventDefault();
            alert('New passwords do not match!');
            return false;
        }
        if (newPass.length < 6) {
            e.preventDefault();
            alert('Password must be at least 6 characters!');
            return false;
        }
    });
}
</script>

<?php include '../includes/footer.php'; ?>