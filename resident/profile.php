<?php
require_once '../config/database.php';
$title = "My Profile";
include '../includes/header.php';

// Get user data
$user_query = "SELECT * FROM users WHERE id = $user_id";
$user_result = $conn->query($user_query);
$user_data = $user_result->fetch_assoc();

// Update profile
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $full_name = mysqli_real_escape_string($conn, $_POST['full_name']);
    $phone = mysqli_real_escape_string($conn, $_POST['phone']);
    $address = mysqli_real_escape_string($conn, $_POST['address']);
    $area = mysqli_real_escape_string($conn, $_POST['area']);
    
    $update_query = "UPDATE users SET full_name='$full_name', phone='$phone', address='$address', area='$area' WHERE id=$user_id";
    
    if ($conn->query($update_query)) {
        $_SESSION['full_name'] = $full_name;
        $success = "Profile updated successfully!";
        
        // Refresh user data
        $user_result = $conn->query($user_query);
        $user_data = $user_result->fetch_assoc();
    } else {
        $error = "Error: " . $conn->error;
    }
}

// Get statistics for user
$stats_query = "SELECT 
                COUNT(*) as total_complaints,
                SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) as completed_complaints
                FROM complaints WHERE resident_id = $user_id";
$stats_result = $conn->query($stats_query);
$stats = $stats_result ? $stats_result->fetch_assoc() : ['total_complaints' => 0, 'completed_complaints' => 0];
?>

<style>
    /* ============================================ */
    /* PROFILE PAGE - CONSISTENT WITH DASHBOARD */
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
    }

    .profile-container {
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
    
    /* Profile Grid */
    .profile-grid {
        display: grid;
        grid-template-columns: 1fr 1.5fr;
        gap: 1.5rem;
    }
    
    /* Profile Sidebar */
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
    
    .status-active {
        background: #D1FAE5;
        color: #059669;
    }
    
    .stats-box {
        background: #f8fafc;
        border-radius: 12px;
        padding: 1rem;
        margin-top: 1rem;
        display: flex;
        justify-content: space-around;
        border: 1px solid var(--alam-border);
    }
    
    .stat-item {
        text-align: center;
    }
    
    .stat-number {
        font-size: 1.5rem;
        font-weight: 700;
        color: var(--alam-green);
    }
    
    .stat-label {
        font-size: 0.7rem;
        color: var(--alam-text-light);
    }
    
    /* Profile Main Card */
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
    
    /* Info Grid */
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
        font-size: 0.7rem;
    }
    
    .info-item .value {
        color: var(--alam-text);
        font-weight: 600;
        font-size: 0.9rem;
        word-break: break-word;
    }
    
    /* Form */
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
    
    .form-group input,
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
    .form-group textarea:focus {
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
    
    /* Password Modal */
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
    
    /* Responsive */
    @media (max-width: 768px) {
        .profile-grid {
            grid-template-columns: 1fr;
            gap: 1rem;
        }
        
        .info-grid {
            grid-template-columns: 1fr;
        }
        
        .form-row {
            grid-template-columns: 1fr;
            gap: 0.8rem;
        }
        
        .page-header h2 {
            font-size: 1.3rem;
        }
        
        .profile-avatar {
            width: 100px;
            height: 100px;
        }
        
        .profile-avatar span {
            font-size: 2.5rem;
        }
    }
    
    @media (max-width: 480px) {
        .profile-sidebar {
            padding: 1rem;
        }
        
        .profile-card {
            padding: 1rem;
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
            <i class="fas fa-user-circle"></i>
            My Profile
        </h2>
        <p>View and manage your personal information</p>
    </div>
    
    <div class="profile-grid">
        <!-- Left Sidebar - Avatar & Stats -->
        <div class="profile-sidebar">
            <div class="profile-avatar">
                <span><?php echo strtoupper(substr($user_data['full_name'], 0, 1)); ?></span>
            </div>
            <div class="profile-name"><?php echo htmlspecialchars($user_data['full_name']); ?></div>
            <div class="profile-email"><?php echo htmlspecialchars($user_data['email']); ?></div>
            
            <span class="status-badge status-<?php echo $user_data['status']; ?>">
                <i class="fas fa-circle"></i>
                <?php echo ucfirst($user_data['status']); ?>
            </span>
            
            <div class="stats-box">
                <div class="stat-item">
                    <div class="stat-number"><?php echo $stats['total_complaints']; ?></div>
                    <div class="stat-label">Total Complaints</div>
                </div>
                <div class="stat-item">
                    <div class="stat-number"><?php echo $stats['completed_complaints']; ?></div>
                    <div class="stat-label">Resolved</div>
                </div>
                <div class="stat-item">
                    <div class="stat-number"><?php echo $stats['total_complaints'] > 0 ? round(($stats['completed_complaints'] / $stats['total_complaints']) * 100) : 0; ?>%</div>
                    <div class="stat-label">Resolution Rate</div>
                </div>
            </div>
        </div>
        
        <!-- Right Side - Profile Info & Edit Form -->
        <div class="profile-card">
            <!-- Current Information -->
            <div class="section-title">
                <i class="fas fa-info-circle"></i>
                Personal Information
            </div>
            
            <div class="info-grid">
                <div class="info-item">
                    <div class="label"><i class="fas fa-user"></i> Full Name</div>
                    <div class="value"><?php echo htmlspecialchars($user_data['full_name']); ?></div>
                </div>
                <div class="info-item">
                    <div class="label"><i class="fas fa-envelope"></i> Email Address</div>
                    <div class="value"><?php echo htmlspecialchars($user_data['email']); ?></div>
                </div>
                <div class="info-item">
                    <div class="label"><i class="fas fa-phone"></i> Phone Number</div>
                    <div class="value"><?php echo htmlspecialchars($user_data['phone'] ?? 'Not set'); ?></div>
                </div>
                <div class="info-item">
                    <div class="label"><i class="fas fa-map-marker-alt"></i> Area</div>
                    <div class="value"><?php echo htmlspecialchars($user_data['area'] ?? 'Not set'); ?></div>
                </div>
                <div class="info-item" style="grid-column: span 2;">
                    <div class="label"><i class="fas fa-home"></i> Address</div>
                    <div class="value"><?php echo htmlspecialchars($user_data['address'] ?? 'Not set'); ?></div>
                </div>
                <div class="info-item">
                    <div class="label"><i class="fas fa-calendar-alt"></i> Member Since</div>
                    <div class="value"><?php echo date('d F Y', strtotime($user_data['created_at'])); ?></div>
                </div>
                <div class="info-item">
                    <div class="label"><i class="fas fa-id-card"></i> Username</div>
                    <div class="value"><?php echo htmlspecialchars($user_data['username']); ?></div>
                </div>
            </div>
            
            <!-- Edit Form -->
            <div class="edit-form">
                <div class="section-title">
                    <i class="fas fa-edit"></i>
                    Edit Profile
                </div>
                
                <?php if (isset($success)): ?>
                    <div class="alert-success">
                        <i class="fas fa-check-circle"></i>
                        <?php echo $success; ?>
                    </div>
                <?php endif; ?>
                
                <?php if (isset($error)): ?>
                    <div class="alert-error">
                        <i class="fas fa-exclamation-circle"></i>
                        <?php echo $error; ?>
                    </div>
                <?php endif; ?>
                
                <form method="POST" action="">
                    <div class="form-row">
                        <div class="form-group">
                            <label><i class="fas fa-user"></i> Full Name</label>
                            <input type="text" name="full_name" value="<?php echo htmlspecialchars($user_data['full_name']); ?>" required>
                        </div>
                        <div class="form-group">
                            <label><i class="fas fa-phone"></i> Phone Number</label>
                            <input type="tel" name="phone" value="<?php echo htmlspecialchars($user_data['phone'] ?? ''); ?>" placeholder="e.g., 012-3456789">
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label><i class="fas fa-home"></i> Address</label>
                        <textarea name="address" rows="2" placeholder="Your full address"><?php echo htmlspecialchars($user_data['address'] ?? ''); ?></textarea>
                    </div>
                    
                    <div class="form-group">
                        <label><i class="fas fa-map-marker-alt"></i> Area / Zone</label>
                        <input type="text" name="area" value="<?php echo htmlspecialchars($user_data['area'] ?? ''); ?>" placeholder="e.g., Pekan Town, Kuantan City">
                    </div>
                    
                    <button type="submit" class="btn-save">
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
        
        <form method="POST" action="change-password.php" id="passwordForm">
            <div class="form-group">
                <label><i class="fas fa-lock"></i> Current Password</label>
                <input type="password" name="current_password" id="current_password" required>
            </div>
            <div class="form-group">
                <label><i class="fas fa-lock"></i> New Password</label>
                <input type="password" name="new_password" id="new_password" required>
                <small style="font-size: 0.7rem; color: var(--alam-text-light);">Minimum 6 characters</small>
            </div>
            <div class="form-group">
                <label><i class="fas fa-lock"></i> Confirm New Password</label>
                <input type="password" name="confirm_password" id="confirm_password" required>
            </div>
            <button type="submit" class="btn-save" style="margin-top: 0.5rem;">
                <i class="fas fa-save"></i> Update Password
            </button>
        </form>
    </div>
</div>

<script>
// Password Modal Functions
function openPasswordModal() {
    document.getElementById('passwordModal').classList.add('active');
}

function closePasswordModal() {
    document.getElementById('passwordModal').classList.remove('active');
    document.getElementById('passwordForm').reset();
}

// Close modal when clicking outside
document.getElementById('passwordModal').addEventListener('click', function(e) {
    if (e.target === this) {
        closePasswordModal();
    }
});

// Password form validation
document.getElementById('passwordForm').addEventListener('submit', function(e) {
    const newPass = document.getElementById('new_password').value;
    const confirmPass = document.getElementById('confirm_password').value;
    
    if (newPass !== confirmPass) {
        e.preventDefault();
        alert('New password and confirm password do not match!');
        return false;
    }
    
    if (newPass.length < 6) {
        e.preventDefault();
        alert('Password must be at least 6 characters long!');
        return false;
    }
});
</script>

<?php include '../includes/footer.php'; ?>