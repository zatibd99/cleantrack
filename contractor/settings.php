<?php
require_once '../config/database.php';
$title = "Account Settings";
include '../includes/header.php';

// Get user data
$user_query = "SELECT * FROM users WHERE id = $user_id";
$user_result = $conn->query($user_query);
$user = $user_result->fetch_assoc();

// Create user_settings table if not exists
$create_settings_table = "CREATE TABLE IF NOT EXISTS user_settings (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL UNIQUE,
    language ENUM('en', 'ms') DEFAULT 'en',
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
    $insert_settings = "INSERT INTO user_settings (user_id, language, theme, notify_email, notify_whatsapp, two_factor) 
                        VALUES ($user_id, 'en', 'light', TRUE, FALSE, FALSE)";
    $conn->query($insert_settings);
    
    $settings = [
        'language' => 'en',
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
    if (isset($_POST['change_password'])) {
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
        $language = $_POST['language'];
        $theme = $_POST['theme'];
        $notify_email = isset($_POST['notify_email']) ? 1 : 0;
        $notify_whatsapp = isset($_POST['notify_whatsapp']) ? 1 : 0;
        $two_factor = isset($_POST['two_factor']) ? 1 : 0;
        
        $update_query = "UPDATE user_settings SET 
                        language='$language',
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
        } else {
            $error = "Error updating settings: " . $conn->error;
        }
    }
}
?>

<style>
    .settings-container {
        max-width: 800px;
        margin: 0 auto;
    }
    
    .settings-card {
        background: white;
        border-radius: 25px;
        padding: 2rem;
        box-shadow: var(--alam-shadow);
        margin-bottom: 2rem;
    }
    
    .settings-header {
        margin-bottom: 2rem;
        padding-bottom: 1rem;
        border-bottom: 2px solid var(--alam-green-soft);
    }
    
    .settings-header h2 {
        color: var(--alam-text);
        font-size: 1.8rem;
        display: flex;
        align-items: center;
        gap: 10px;
    }
    
    .settings-header h2 i {
        color: var(--alam-green);
    }
    
    .settings-section {
        margin-bottom: 2.5rem;
        padding-bottom: 2rem;
        border-bottom: 1px solid var(--alam-border);
    }
    
    .settings-section:last-child {
        border-bottom: none;
        margin-bottom: 0;
        padding-bottom: 0;
    }
    
    .settings-section h3 {
        margin-bottom: 1.5rem;
        color: var(--alam-text);
        font-size: 1.3rem;
        display: flex;
        align-items: center;
        gap: 10px;
    }
    
    .settings-section h3 i {
        color: var(--alam-green);
    }
    
    .form-group {
        margin-bottom: 1.2rem;
    }
    
    .form-group label {
        display: block;
        margin-bottom: 0.5rem;
        color: var(--alam-text);
        font-weight: 500;
    }
    
    .form-group input, .form-group select {
        width: 100%;
        padding: 0.8rem 1rem;
        border: 2px solid var(--alam-border);
        border-radius: 12px;
        font-size: 1rem;
        transition: all 0.3s;
    }
    
    .form-group input:focus, .form-group select:focus {
        border-color: var(--alam-green);
        outline: none;
        box-shadow: 0 0 0 3px rgba(0,166,81,0.1);
    }
    
    .form-row {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 1rem;
    }
    
    .checkbox-group {
        display: flex;
        align-items: center;
        gap: 1rem;
        padding: 0.8rem;
        background: #f8f9fa;
        border-radius: 12px;
        margin-bottom: 0.8rem;
        transition: all 0.3s;
    }
    
    .checkbox-group:hover {
        background: var(--alam-green-soft);
    }
    
    .checkbox-group input[type="checkbox"] {
        width: 20px;
        height: 20px;
        cursor: pointer;
    }
    
    .checkbox-group label {
        margin: 0;
        cursor: pointer;
        font-weight: 500;
    }
    
    .btn-save {
        background: var(--alam-green);
        color: white;
        padding: 1rem 2rem;
        border: none;
        border-radius: 40px;
        font-size: 1rem;
        font-weight: 600;
        cursor: pointer;
        transition: all 0.3s;
        width: 100%;
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 10px;
        margin-top: 1rem;
    }
    
    .btn-save:hover {
        background: var(--alam-green-light);
        transform: translateY(-2px);
        box-shadow: 0 5px 20px rgba(0,166,81,0.3);
    }
    
    .alert-success {
        background: #d4edda;
        color: #155724;
        padding: 1rem;
        border-radius: 12px;
        margin-bottom: 1rem;
        border-left: 4px solid #28a745;
    }
    
    .alert-error {
        background: #f8d7da;
        color: #721c24;
        padding: 1rem;
        border-radius: 12px;
        margin-bottom: 1rem;
        border-left: 4px solid #dc3545;
    }
    
    .info-text {
        color: var(--alam-text-light);
        font-size: 0.85rem;
        margin-top: 0.3rem;
        display: flex;
        align-items: center;
        gap: 5px;
    }
    
    .info-text i {
        color: var(--alam-green);
    }
    
    @media (max-width: 768px) {
        .form-row {
            grid-template-columns: 1fr;
        }
    }
</style>

<div class="settings-container">
    <div class="settings-card">
        <div class="settings-header">
            <h2>
                <i class="fas fa-cog"></i>
                Account Settings
            </h2>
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
        
        <!-- Change Password Section -->
        <div class="settings-section">
            <h3>
                <i class="fas fa-lock"></i>
                Change Password
            </h3>
            
            <form method="POST" action="">
                <div class="form-group">
                    <label><i class="fas fa-key"></i> Current Password</label>
                    <input type="password" name="current_password" required placeholder="Enter current password">
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label><i class="fas fa-lock"></i> New Password</label>
                        <input type="password" name="new_password" required placeholder="Min. 6 characters">
                        <div class="info-text">
                            <i class="fas fa-info-circle"></i> Minimum 6 characters
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label><i class="fas fa-check-circle"></i> Confirm Password</label>
                        <input type="password" name="confirm_password" required placeholder="Retype new password">
                    </div>
                </div>
                
                <button type="submit" name="change_password" class="btn-save">
                    <i class="fas fa-sync-alt"></i> Change Password
                </button>
            </form>
        </div>
        
        <!-- Notification Settings -->
        <div class="settings-section">
            <h3>
                <i class="fas fa-bell"></i>
                Notification Preferences
            </h3>
            
            <form method="POST" action="">
                <div class="checkbox-group">
                    <input type="checkbox" name="notify_email" id="notify_email" <?php echo $settings['notify_email'] ? 'checked' : ''; ?>>
                    <label for="notify_email">
                        <i class="fas fa-envelope" style="color: var(--alam-green);"></i>
                        Email Notifications
                    </label>
                </div>
                
                <div class="checkbox-group">
                    <input type="checkbox" name="notify_whatsapp" id="notify_whatsapp" <?php echo $settings['notify_whatsapp'] ? 'checked' : ''; ?>>
                    <label for="notify_whatsapp">
                        <i class="fab fa-whatsapp" style="color: #25D366;"></i>
                        WhatsApp Notifications
                    </label>
                </div>
                
                <div class="checkbox-group">
                    <input type="checkbox" name="two_factor" id="two_factor" <?php echo $settings['two_factor'] ? 'checked' : ''; ?>>
                    <label for="two_factor">
                        <i class="fas fa-shield-alt" style="color: var(--alam-green);"></i>
                        Two-Factor Authentication (2FA)
                    </label>
                </div>
                
                <button type="submit" name="update_settings" class="btn-save">
                    <i class="fas fa-save"></i> Save Notification Settings
                </button>
            </form>
        </div>
        
        <!-- Appearance Settings -->
        <div class="settings-section">
            <h3>
                <i class="fas fa-palette"></i>
                Appearance
            </h3>
            
            <form method="POST" action="">
                <div class="form-row">
                    <div class="form-group">
                        <label><i class="fas fa-language"></i> Language</label>
                        <select name="language">
                            <option value="en" <?php echo $settings['language'] == 'en' ? 'selected' : ''; ?>>English</option>
                            <option value="ms" <?php echo $settings['language'] == 'ms' ? 'selected' : ''; ?>>Bahasa Malaysia</option>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label><i class="fas fa-moon"></i> Theme</label>
                        <select name="theme" id="themeSelect">
                            <option value="light" <?php echo $settings['theme'] == 'light' ? 'selected' : ''; ?>>Light Mode</option>
                            <option value="dark" <?php echo $settings['theme'] == 'dark' ? 'selected' : ''; ?>>Dark Mode</option>
                        </select>
                        <div class="info-text">
                            <i class="fas fa-info-circle"></i> Changes apply immediately
                        </div>
                    </div>
                </div>
                
                <button type="submit" name="update_settings" class="btn-save">
                    <i class="fas fa-save"></i> Save Appearance
                </button>
            </form>
        </div>
    </div>
</div>

<script>
// Theme switcher
document.getElementById('themeSelect')?.addEventListener('change', function(e) {
    if (e.target.value === 'dark') {
        document.body.classList.add('dark-mode');
    } else {
        document.body.classList.remove('dark-mode');
    }
    localStorage.setItem('theme', e.target.value);
});

// Load saved theme on page load
document.addEventListener('DOMContentLoaded', function() {
    const savedTheme = localStorage.getItem('theme') || 'light';
    if (savedTheme === 'dark') {
        document.body.classList.add('dark-mode');
        const themeSelect = document.getElementById('themeSelect');
        if (themeSelect) themeSelect.value = 'dark';
    }
});
</script>

<?php include '../includes/footer.php'; ?>