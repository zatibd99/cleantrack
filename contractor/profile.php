<?php
require_once '../config/database.php';
$title = "My Profile";
include '../includes/header.php';

$success = "";
$error = "";

// Get user data
$user_query = "SELECT * FROM users WHERE id = $user_id";
$user_result = $conn->query($user_query);
$user = $user_result->fetch_assoc();

// Get statistics for contractor
$stats_query = "SELECT 
                (SELECT COUNT(*) FROM jobs WHERE contractor_id = $user_id) as total_jobs,
                (SELECT COUNT(*) FROM jobs WHERE contractor_id = $user_id AND status = 'completed') as completed_jobs,
                (SELECT COUNT(*) FROM jobs WHERE contractor_id = $user_id AND status = 'started') as active_jobs,
                (SELECT ROUND(AVG(f.rating), 1) FROM feedback f JOIN jobs j ON f.job_id = j.id WHERE j.contractor_id = $user_id) as avg_rating,
                (SELECT COUNT(*) FROM feedback f JOIN jobs j ON f.job_id = j.id WHERE j.contractor_id = $user_id) as total_ratings";
$stats_result = $conn->query($stats_query);
$stats = $stats_result->fetch_assoc();

// Initialize stats with defaults
$stats['total_jobs'] = $stats['total_jobs'] ?? 0;
$stats['completed_jobs'] = $stats['completed_jobs'] ?? 0;
$stats['active_jobs'] = $stats['active_jobs'] ?? 0;
$stats['avg_rating'] = $stats['avg_rating'] ?? 0;
$stats['total_ratings'] = $stats['total_ratings'] ?? 0;

// Calculate completion rate
$completion_rate = $stats['total_jobs'] > 0 ? round(($stats['completed_jobs'] / $stats['total_jobs']) * 100) : 0;

// Update profile
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_profile'])) {
    $full_name = mysqli_real_escape_string($conn, $_POST['full_name']);
    $phone = mysqli_real_escape_string($conn, $_POST['phone']);
    $address = mysqli_real_escape_string($conn, $_POST['address']);
    $postcode = mysqli_real_escape_string($conn, $_POST['postcode']);
    $state = mysqli_real_escape_string($conn, $_POST['state']);
    $area = mysqli_real_escape_string($conn, $_POST['area']);
    $profile_image = $user['profile_image'];

    // Handle profile image upload
    if (isset($_FILES['profile_image']) && $_FILES['profile_image']['error'] == 0) {
        $target_dir = "../uploads/profile/";
        if (!is_dir($target_dir)) {
            mkdir($target_dir, 0777, true);
        }

        $file_name = time() . "_" . basename($_FILES["profile_image"]["name"]);
        $target_file = $target_dir . $file_name;
        $imageFileType = strtolower(pathinfo($target_file, PATHINFO_EXTENSION));
        $allowed_types = ['jpg', 'jpeg', 'png', 'gif'];

        if (in_array($imageFileType, $allowed_types)) {
            if ($_FILES["profile_image"]["size"] <= 2 * 1024 * 1024) {
                if (move_uploaded_file($_FILES["profile_image"]["tmp_name"], $target_file)) {
                    // Delete old image if exists
                    if (!empty($user['profile_image']) && file_exists("../" . $user['profile_image'])) {
                        unlink("../" . $user['profile_image']);
                    }
                    $profile_image = "uploads/profile/" . $file_name;
                } else {
                    $error = "Failed to upload profile image.";
                }
            } else {
                $error = "Image size must be less than 2MB.";
            }
        } else {
            $error = "Only JPG, JPEG, PNG, and GIF files are allowed.";
        }
    }

    if (empty($error)) {
        $update_query = "UPDATE users 
                         SET full_name='$full_name', phone='$phone', address='$address', 
                             postcode='$postcode', state='$state', area='$area', profile_image='$profile_image' 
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
}

// Change password
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['change_password'])) {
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
        if ($conn->query("UPDATE users SET password='$hashed' WHERE id=$user_id")) {
            $success = "Password changed successfully!";
        } else {
            $error = "Error changing password: " . $conn->error;
        }
    }
}
?>

<style>
    :root {
        --alam-green: #00A651;
        --alam-green-dark: #008c44;
        --alam-green-light: #4CAF50;
        --alam-green-soft: #E8F5E9;
        --alam-text: #1e293b;
        --alam-text-light: #64748b;
        --alam-border: #e2e8f0;
        --alam-shadow: 0 1px 3px rgba(0,0,0,0.05);
    }

    .profile-container {
        max-width: 1000px;
        margin: 0 auto;
    }
    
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
    
    .profile-grid {
        display: grid;
        grid-template-columns: 1fr 1.5fr;
        gap: 1.5rem;
    }
    
    .profile-sidebar {
        background: white;
        border-radius: 20px;
        padding: 1.5rem;
        box-shadow: var(--alam-shadow);
        border: 1px solid var(--alam-border);
        text-align: center;
    }
    
    .profile-avatar {
        width: 120px;
        height: 120px;
        background: linear-gradient(135deg, var(--alam-green), var(--alam-green-light));
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        margin: 0 auto 1rem;
        border: 4px solid var(--alam-green-soft);
        box-shadow: 0 5px 15px rgba(0,166,81,0.2);
        overflow: hidden;
    }
    
    .profile-avatar img {
        width: 100%;
        height: 100%;
        object-fit: cover;
    }
    
    .profile-avatar span {
        color: white;
        font-size: 3rem;
        font-weight: 700;
        text-transform: uppercase;
    }
    
    .profile-name {
        font-size: 1.3rem;
        font-weight: 700;
        color: var(--alam-text);
        margin-bottom: 0.3rem;
    }
    
    .profile-email {
        font-size: 0.85rem;
        color: var(--alam-text-light);
        margin-bottom: 1rem;
    }
    
    .status-badge {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        padding: 0.3rem 0.8rem;
        border-radius: 30px;
        font-size: 0.75rem;
        font-weight: 600;
    }
    
    .status-active { background: #D1FAE5; color: #059669; }
    
    .rating-badge {
        background: #FEF3C7;
        color: #D97706;
        padding: 0.3rem 0.8rem;
        border-radius: 30px;
        font-size: 0.75rem;
        font-weight: 600;
        display: inline-flex;
        align-items: center;
        gap: 5px;
        margin-top: 0.5rem;
    }
    
    .stats-box {
        background: #f8fafc;
        border-radius: 12px;
        padding: 1rem;
        margin-top: 1rem;
        display: flex;
        justify-content: space-around;
        flex-wrap: wrap;
        border: 1px solid var(--alam-border);
    }
    
    .stat-item {
        text-align: center;
        flex: 1;
    }
    
    .stat-number {
        font-size: 1.2rem;
        font-weight: 700;
        color: var(--alam-green);
    }
    
    .stat-label {
        font-size: 0.65rem;
        color: var(--alam-text-light);
    }
    
    .profile-card {
        background: white;
        border-radius: 20px;
        padding: 1.5rem;
        box-shadow: var(--alam-shadow);
        border: 1px solid var(--alam-border);
    }
    
    .section-title {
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
    
    .section-title i {
        color: var(--alam-green);
    }
    
    .info-grid {
        display: grid;
        grid-template-columns: repeat(2, 1fr);
        gap: 1rem;
        margin-bottom: 1.5rem;
    }
    
    .info-item {
        background: #f8fafc;
        padding: 0.8rem 1rem;
        border-radius: 12px;
        border: 1px solid var(--alam-border);
    }
    
    .info-item .label {
        color: var(--alam-text-light);
        font-size: 0.7rem;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        margin-bottom: 0.3rem;
        display: flex;
        align-items: center;
        gap: 5px;
    }
    
    .info-item .label i {
        color: var(--alam-green);
    }
    
    .info-item .value {
        color: var(--alam-text);
        font-weight: 600;
        font-size: 0.9rem;
        word-break: break-word;
    }
    
    .edit-form {
        margin-top: 1.5rem;
    }
    
    .form-group {
        margin-bottom: 1rem;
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
        margin-right: 5px;
    }
    
    .form-group input, .form-group select, .form-group textarea {
        width: 100%;
        padding: 0.7rem 1rem;
        border: 1.5px solid var(--alam-border);
        border-radius: 12px;
        font-size: 0.85rem;
        font-family: inherit;
        transition: all 0.2s;
        background: #fafbfc;
    }
    
    .form-group input:focus, .form-group select:focus, .form-group textarea:focus {
        border-color: var(--alam-green);
        outline: none;
        background: white;
        box-shadow: 0 0 0 3px rgba(0,166,81,0.1);
    }
    
    .form-row {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 1rem;
    }
    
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
    }
    
    .btn-save:hover {
        background: var(--alam-green-dark);
        transform: translateY(-2px);
        box-shadow: 0 5px 15px rgba(0,166,81,0.3);
    }
    
    .btn-change-password {
        background: #f1f5f9;
        color: var(--alam-text);
        padding: 0.7rem 1.5rem;
        border: 1px solid var(--alam-border);
        border-radius: 40px;
        font-size: 0.85rem;
        font-weight: 500;
        cursor: pointer;
        transition: all 0.3s;
        width: 100%;
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
        margin-top: 0.5rem;
    }
    
    .btn-change-password:hover {
        background: #e2e8f0;
    }
    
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
    
    .file-note {
        font-size: 0.7rem;
        color: var(--alam-text-light);
        margin-top: 0.3rem;
    }
    
    .modal {
        display: none;
        position: fixed;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        background: rgba(0,0,0,0.5);
        z-index: 1000;
        align-items: center;
        justify-content: center;
    }
    
    .modal.active {
        display: flex;
    }
    
    .modal-content {
        background: white;
        border-radius: 20px;
        padding: 1.5rem;
        max-width: 400px;
        width: 90%;
        box-shadow: 0 20px 40px rgba(0,0,0,0.2);
    }
    
    .modal-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 1rem;
        padding-bottom: 0.5rem;
        border-bottom: 1px solid var(--alam-border);
    }
    
    .modal-header h3 {
        font-size: 1.1rem;
        color: var(--alam-text);
    }
    
    .modal-close {
        background: none;
        border: none;
        font-size: 1.3rem;
        cursor: pointer;
        color: var(--alam-text-light);
    }
    
    @media (max-width: 768px) {
        .profile-grid {
            grid-template-columns: 1fr;
        }
        
        .info-grid {
            grid-template-columns: 1fr;
        }
        
        .form-row {
            grid-template-columns: 1fr;
        }
        
        .stats-box {
            flex-direction: column;
            gap: 0.5rem;
        }
    }
</style>

<div class="profile-container">
    <div class="page-header">
        <h2>
            <i class="fas fa-user-hard-hat"></i>
            My Profile
        </h2>
        <p>View and manage your personal information</p>
    </div>
    
    <?php if (!empty($success)) { ?>
        <div class="alert-success"><i class="fas fa-check-circle"></i> <?php echo $success; ?></div>
    <?php } ?>
    
    <?php if (!empty($error)) { ?>
        <div class="alert-error"><i class="fas fa-exclamation-circle"></i> <?php echo $error; ?></div>
    <?php } ?>
    
    <div class="profile-grid">
        <!-- Left Sidebar -->
        <div class="profile-sidebar">
            <div class="profile-avatar">
                <?php if (!empty($user['profile_image']) && file_exists("../" . $user['profile_image'])) { ?>
                    <img src="../<?php echo $user['profile_image']; ?>" alt="Profile">
                <?php } else { ?>
                    <span><?php echo strtoupper(substr($user['full_name'], 0, 1)); ?></span>
                <?php } ?>
            </div>
            <div class="profile-name"><?php echo htmlspecialchars($user['full_name']); ?></div>
            <div class="profile-email"><?php echo htmlspecialchars($user['email']); ?></div>
            
            <span class="status-badge status-active">
                <i class="fas fa-circle"></i> <?php echo ucfirst($user['status']); ?>
            </span>
            
            <?php if ($stats['total_ratings'] > 0): ?>
            <div class="rating-badge">
                <i class="fas fa-star"></i> <?php echo number_format($stats['avg_rating'], 1); ?> 
                (<?php echo $stats['total_ratings']; ?> reviews)
            </div>
            <?php endif; ?>
            
            <div class="stats-box">
                <div class="stat-item">
                    <div class="stat-number"><?php echo $stats['total_jobs']; ?></div>
                    <div class="stat-label">Total Jobs</div>
                </div>
                <div class="stat-item">
                    <div class="stat-number"><?php echo $stats['completed_jobs']; ?></div>
                    <div class="stat-label">Completed</div>
                </div>
                <div class="stat-item">
                    <div class="stat-number"><?php echo $stats['active_jobs']; ?></div>
                    <div class="stat-label">Active</div>
                </div>
            </div>
        </div>
        
        <!-- Right Side - Profile Info -->
        <div class="profile-card">
            <div class="section-title">
                <i class="fas fa-info-circle"></i> Personal Information
            </div>
            
            <div class="info-grid">
                <div class="info-item">
                    <div class="label"><i class="fas fa-user"></i> Full Name</div>
                    <div class="value"><?php echo htmlspecialchars($user['full_name']); ?></div>
                </div>
                <div class="info-item">
                    <div class="label"><i class="fas fa-envelope"></i> Email Address</div>
                    <div class="value"><?php echo htmlspecialchars($user['email']); ?></div>
                </div>
                <div class="info-item">
                    <div class="label"><i class="fas fa-phone"></i> Phone Number</div>
                    <div class="value"><?php echo htmlspecialchars($user['phone'] ?? 'Not set'); ?></div>
                </div>
                <div class="info-item">
                    <div class="label"><i class="fas fa-id-card"></i> Username</div>
                    <div class="value"><?php echo htmlspecialchars($user['username']); ?></div>
                </div>
                <div class="info-item">
                    <div class="label"><i class="fas fa-mail-bulk"></i> Postcode</div>
                    <div class="value"><?php echo htmlspecialchars($user['postcode'] ?? 'Not set'); ?></div>
                </div>
                <div class="info-item">
                    <div class="label"><i class="fas fa-map"></i> State</div>
                    <div class="value"><?php echo htmlspecialchars($user['state'] ?? 'Not set'); ?></div>
                </div>
                <div class="info-item" style="grid-column: span 2;">
                    <div class="label"><i class="fas fa-map-marker-alt"></i> Service Area</div>
                    <div class="value"><?php echo htmlspecialchars($user['area'] ?? 'Not set'); ?></div>
                </div>
                <div class="info-item" style="grid-column: span 2;">
                    <div class="label"><i class="fas fa-home"></i> Address</div>
                    <div class="value"><?php echo htmlspecialchars($user['address'] ?? 'Not set'); ?></div>
                </div>
                <div class="info-item">
                    <div class="label"><i class="fas fa-calendar-alt"></i> Member Since</div>
                    <div class="value"><?php echo date('d F Y', strtotime($user['created_at'])); ?></div>
                </div>
                <div class="info-item">
                    <div class="label"><i class="fas fa-chart-line"></i> Completion Rate</div>
                    <div class="value"><?php echo $completion_rate; ?>%</div>
                </div>
            </div>
            
            <div class="edit-form">
                <div class="section-title">
                    <i class="fas fa-edit"></i> Edit Profile
                </div>
                
                <form method="POST" enctype="multipart/form-data">
                    <div class="form-row">
                        <div class="form-group">
                            <label><i class="fas fa-user"></i> Full Name</label>
                            <input type="text" name="full_name" value="<?php echo htmlspecialchars($user['full_name']); ?>" required>
                        </div>
                        <div class="form-group">
                            <label><i class="fas fa-phone"></i> Phone Number</label>
                            <input type="tel" name="phone" value="<?php echo htmlspecialchars($user['phone'] ?? ''); ?>" placeholder="e.g., 0123456789">
                        </div>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label><i class="fas fa-mail-bulk"></i> Postcode</label>
                            <input type="text" name="postcode" maxlength="5" value="<?php echo htmlspecialchars($user['postcode'] ?? ''); ?>" placeholder="e.g., 26600">
                        </div>
                        <div class="form-group">
                            <label><i class="fas fa-map"></i> State</label>
                            <select name="state">
                                <option value="">Select State</option>
                                <option value="Pahang" <?php echo ($user['state'] ?? '') == 'Pahang' ? 'selected' : ''; ?>>Pahang</option>
                                <option value="Selangor" <?php echo ($user['state'] ?? '') == 'Selangor' ? 'selected' : ''; ?>>Selangor</option>
                                <option value="Johor" <?php echo ($user['state'] ?? '') == 'Johor' ? 'selected' : ''; ?>>Johor</option>
                                <option value="Kuala Lumpur" <?php echo ($user['state'] ?? '') == 'Kuala Lumpur' ? 'selected' : ''; ?>>Kuala Lumpur</option>
                                <option value="Penang" <?php echo ($user['state'] ?? '') == 'Penang' ? 'selected' : ''; ?>>Penang</option>
                                <option value="Perak" <?php echo ($user['state'] ?? '') == 'Perak' ? 'selected' : ''; ?>>Perak</option>
                                <option value="Kedah" <?php echo ($user['state'] ?? '') == 'Kedah' ? 'selected' : ''; ?>>Kedah</option>
                                <option value="Negeri Sembilan" <?php echo ($user['state'] ?? '') == 'Negeri Sembilan' ? 'selected' : ''; ?>>Negeri Sembilan</option>
                                <option value="Melaka" <?php echo ($user['state'] ?? '') == 'Melaka' ? 'selected' : ''; ?>>Melaka</option>
                                <option value="Terengganu" <?php echo ($user['state'] ?? '') == 'Terengganu' ? 'selected' : ''; ?>>Terengganu</option>
                                <option value="Kelantan" <?php echo ($user['state'] ?? '') == 'Kelantan' ? 'selected' : ''; ?>>Kelantan</option>
                                <option value="Sabah" <?php echo ($user['state'] ?? '') == 'Sabah' ? 'selected' : ''; ?>>Sabah</option>
                                <option value="Sarawak" <?php echo ($user['state'] ?? '') == 'Sarawak' ? 'selected' : ''; ?>>Sarawak</option>
                            </select>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label><i class="fas fa-map-marker-alt"></i> Service Area</label>
                        <input type="text" name="area" value="<?php echo htmlspecialchars($user['area'] ?? ''); ?>" placeholder="e.g., Pekan Town, Kuantan City">
                    </div>
                    
                    <div class="form-group">
                        <label><i class="fas fa-home"></i> Address</label>
                        <textarea name="address" rows="2" placeholder="Your full address"><?php echo htmlspecialchars($user['address'] ?? ''); ?></textarea>
                    </div>
                    
                    <div class="form-group">
                        <label><i class="fas fa-image"></i> Profile Picture</label>
                        <input type="file" name="profile_image" accept="image/*">
                        <div class="file-note">Allowed: JPG, PNG, GIF. Max size: 2MB</div>
                    </div>
                    
                    <button type="submit" name="update_profile" class="btn-save">
                        <i class="fas fa-save"></i> Update Profile
                    </button>
                </form>
                
                <button class="btn-change-password" onclick="openPasswordModal()">
                    <i class="fas fa-key"></i> Change Password
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Change Password Modal -->
<div id="passwordModal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h3><i class="fas fa-key" style="color: var(--alam-green);"></i> Change Password</h3>
            <button class="modal-close" onclick="closePasswordModal()">&times;</button>
        </div>
        
        <form method="POST" action="">
            <div class="form-group">
                <label><i class="fas fa-lock"></i> Current Password</label>
                <input type="password" name="current_password" required>
            </div>
            <div class="form-group">
                <label><i class="fas fa-lock"></i> New Password</label>
                <input type="password" name="new_password" required>
                <small style="font-size: 0.7rem; color: var(--alam-text-light);">Minimum 6 characters</small>
            </div>
            <div class="form-group">
                <label><i class="fas fa-lock"></i> Confirm New Password</label>
                <input type="password" name="confirm_password" required>
            </div>
            <button type="submit" name="change_password" class="btn-save">
                <i class="fas fa-save"></i> Update Password
            </button>
        </form>
    </div>
</div>

<script>
function openPasswordModal() {
    document.getElementById('passwordModal').classList.add('active');
}

function closePasswordModal() {
    document.getElementById('passwordModal').classList.remove('active');
    document.querySelector('#passwordModal form').reset();
}

document.getElementById('passwordModal').addEventListener('click', function(e) {
    if (e.target === this) closePasswordModal();
});

document.querySelector('#passwordModal form').addEventListener('submit', function(e) {
    const newPass = document.querySelector('#passwordModal input[name="new_password"]').value;
    const confirmPass = document.querySelector('#passwordModal input[name="confirm_password"]').value;
    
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
</script>

<?php include '../includes/footer.php'; ?>