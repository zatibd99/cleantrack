<?php
require_once '../config/database.php';
$title = "System Settings";
include '../includes/header.php';

// Get current settings
$settings = [];
$result = $conn->query("SELECT * FROM settings");
while($row = $result->fetch_assoc()) {
    $settings[$row['setting_key']] = $row['setting_value'];
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    foreach($_POST as $key => $value) {
        if ($key != 'submit') {
            $value = mysqli_real_escape_string($conn, $value);
            
            // Check if setting exists
            $check = $conn->query("SELECT setting_key FROM settings WHERE setting_key = '$key'");
            if ($check->num_rows > 0) {
                $conn->query("UPDATE settings SET setting_value = '$value' WHERE setting_key = '$key'");
            } else {
                $conn->query("INSERT INTO settings (setting_key, setting_value) VALUES ('$key', '$value')");
            }
        }
    }
    $_SESSION['success'] = "Settings updated successfully!";
    echo '<script>window.location.href = "settings.php";</script>';
    exit();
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
        color: var(--alam-green);
        margin-bottom: 1.5rem;
        display: flex;
        align-items: center;
        gap: 8px;
    }
    
    .form-group {
        margin-bottom: 1.2rem;
    }
    
    .form-group label {
        display: block;
        margin-bottom: 0.5rem;
        font-weight: 500;
        color: var(--alam-text);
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
    
    .form-group small {
        display: block;
        color: var(--alam-text-light);
        font-size: 0.85rem;
        margin-top: 0.3rem;
    }
    
    .info-box {
        background: #d1ecf1;
        color: #0c5460;
        padding: 1rem;
        border-radius: 12px;
        margin-bottom: 1.5rem;
        border-left: 4px solid #17a2b8;
    }
    
    .info-box i {
        margin-right: 8px;
    }
    
    .success-box {
        background: #d4edda;
        color: #155724;
        padding: 1rem;
        border-radius: 12px;
        margin-bottom: 1.5rem;
        border-left: 4px solid #28a745;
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
        width: 100%;
        transition: all 0.3s;
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 10px;
    }
    
    .btn-save:hover {
        background: var(--alam-green-light);
        transform: translateY(-2px);
        box-shadow: 0 5px 20px rgba(0,166,81,0.3);
    }
    
    .badge-success {
        background: #28a745;
        color: white;
        padding: 0.2rem 0.8rem;
        border-radius: 30px;
        font-size: 0.8rem;
        display: inline-block;
    }
</style>

<div class="settings-container">
    <div class="settings-card">
        <div class="settings-header">
            <h2>
                <i class="fas fa-cog"></i>
                System Settings
            </h2>
        </div>
        
        <?php if (isset($_SESSION['success'])): ?>
        <div class="success-box">
            <i class="fas fa-check-circle"></i>
            <?php echo $_SESSION['success']; unset($_SESSION['success']); ?>
        </div>
        <?php endif; ?>
        
        <form method="POST">
            <!-- General Settings -->
            <div class="settings-section">
                <h3>
                    <i class="fas fa-building"></i>
                    General Settings
                </h3>
                
                <div class="form-group">
                    <label>System Name</label>
                    <input type="text" name="system_name" value="<?php echo $settings['system_name'] ?? 'CleanTrack'; ?>">
                    <small>The name displayed throughout the system</small>
                </div>
                
                <div class="form-group">
                    <label>Notification Email</label>
                    <input type="email" name="notification_email" value="<?php echo $settings['notification_email'] ?? 'notifications@cleantrack.my'; ?>">
                    <small>System notifications will be sent to this email</small>
                </div>
                
                <div class="form-group">
                    <label>Complaint Timeout (days)</label>
                    <input type="number" name="complaint_timeout_days" value="<?php echo $settings['complaint_timeout_days'] ?? 3; ?>" min="1" max="30">
                    <small>Days before a pending complaint is considered overdue</small>
                </div>
            </div>
            
            <!-- Map Settings - OpenStreetMap (FREE!) -->
            <div class="settings-section">
                <h3>
                    <i class="fas fa-map"></i>
                    Map Settings
                </h3>
                
                <div class="info-box">
                    <i class="fas fa-info-circle"></i>
                    <strong>OpenStreetMap is FREE and requires NO API key!</strong>
                    <p style="margin-top: 0.5rem;">The system now uses OpenStreetMap with Leaflet.js. No Google Maps API key needed.</p>
                </div>
                
                <div class="form-group">
                    <label>Map Tile Provider</label>
                    <select name="map_tile_provider">
                        <option value="osm" <?php echo ($settings['map_tile_provider'] ?? 'osm') == 'osm' ? 'selected' : ''; ?>>
                            OpenStreetMap (Standard)
                        </option>
                        <option value="cyclosm" <?php echo ($settings['map_tile_provider'] ?? '') == 'cyclosm' ? 'selected' : ''; ?>>
                            CyclOSM (Cycle-friendly)
                        </option>
                        <option value="transport" <?php echo ($settings['map_tile_provider'] ?? '') == 'transport' ? 'selected' : ''; ?>>
                            Transport Map
                        </option>
                        <option value="hot" <?php echo ($settings['map_tile_provider'] ?? '') == 'hot' ? 'selected' : ''; ?>>
                            Humanitarian Style
                        </option>
                    </select>
                    <small>Choose your preferred map style</small>
                </div>
                
                <div class="form-group">
                    <label>Default Map Zoom Level</label>
                    <input type="number" name="map_zoom" value="<?php echo $settings['map_zoom'] ?? 14; ?>" min="1" max="19">
                    <small>Zoom level when map first loads (1-19)</small>
                </div>
                
                <!-- Google Maps API Key field is kept for backward compatibility but hidden -->
                <input type="hidden" name="map_api_key" value="">
                
                <?php if (!empty($settings['map_api_key']) && $settings['map_api_key'] != ''): ?>
                <div style="background: #fff3cd; color: #856404; padding: 1rem; border-radius: 10px; margin-top: 1rem;">
                    <i class="fas fa-exclamation-triangle"></i>
                    <strong>Note:</strong> Google Maps API key is not needed with OpenStreetMap. 
                    You can safely ignore or remove it from the database.
                </div>
                <?php endif; ?>
            </div>
            
            <!-- WhatsApp Settings -->
            <div class="settings-section">
                <h3>
                    <i class="fab fa-whatsapp"></i>
                    WhatsApp Settings
                </h3>
                
                <div class="form-group">
                    <label>WhatsApp API Key</label>
                    <input type="text" name="whatsapp_api_key" value="<?php echo $settings['whatsapp_api_key'] ?? ''; ?>">
                    <small>API key from WhatsApp Business API or Twilio</small>
                </div>
                
                <div class="form-group">
                    <label>WhatsApp Business Phone</label>
                    <input type="text" name="whatsapp_phone" value="<?php echo $settings['whatsapp_phone'] ?? ''; ?>" placeholder="+60123456789">
                    <small>Your WhatsApp Business phone number with country code</small>
                </div>
                
                <div class="form-group">
                    <label>WhatsApp Provider</label>
                    <select name="whatsapp_provider">
                        <option value="twilio" <?php echo ($settings['whatsapp_provider'] ?? 'twilio') == 'twilio' ? 'selected' : ''; ?>>Twilio (Easy Testing)</option>
                        <option value="waba" <?php echo ($settings['whatsapp_provider'] ?? '') == 'waba' ? 'selected' : ''; ?>>WhatsApp Business API</option>
                        <option value="fonnte" <?php echo ($settings['whatsapp_provider'] ?? '') == 'fonnte' ? 'selected' : ''; ?>>Fonnte (Malaysia)</option>
                    </select>
                    <small>Choose your WhatsApp service provider</small>
                </div>
            </div>
            
            <!-- Email Settings -->
            <div class="settings-section">
                <h3>
                    <i class="fas fa-envelope"></i>
                    Email Settings
                </h3>
                
                <div class="form-group">
                    <label>SMTP Host</label>
                    <input type="text" name="smtp_host" value="<?php echo $settings['smtp_host'] ?? 'smtp.gmail.com'; ?>">
                </div>
                
                <div class="form-group">
                    <label>SMTP Port</label>
                    <input type="number" name="smtp_port" value="<?php echo $settings['smtp_port'] ?? 587; ?>">
                </div>
                
                <div class="form-group">
                    <label>SMTP Username</label>
                    <input type="text" name="smtp_username" value="<?php echo $settings['smtp_username'] ?? ''; ?>">
                </div>
                
                <div class="form-group">
                    <label>SMTP Password</label>
                    <input type="password" name="smtp_password" value="<?php echo $settings['smtp_password'] ?? ''; ?>">
                </div>
            </div>
            
            <button type="submit" name="submit" class="btn-save">
                <i class="fas fa-save"></i> Save All Settings
            </button>
        </form>
    </div>
</div>

<?php include '../includes/footer.php'; ?>