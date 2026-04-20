<?php
require_once '../config/database.php';
$title = "View User Details";
include '../includes/header.php';

// Check if user is admin
if ($_SESSION['user_type'] != 'admin') {
    header("Location: ../login.php");
    exit();
}

$user_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

if ($user_id <= 0) {
    echo '<script>window.location.href = "manage-users.php";</script>';
    exit();
}

// Get user details
$query = "SELECT u.*, 
          cd.company_name, cd.assigned_area, cd.vehicle_type, cd.vehicle_plate, cd.license_number,
          cd.created_at as contractor_since
          FROM users u
          LEFT JOIN contractor_details cd ON u.id = cd.user_id
          WHERE u.id = $user_id";
$result = $conn->query($query);

if (!$result || $result->num_rows == 0) {
    echo '<script>window.location.href = "manage-users.php";</script>';
    exit();
}

$user = $result->fetch_assoc();

// Get statistics based on user type
$stats = [];
if ($user['user_type'] == 'resident') {
    $complaint_stats = $conn->query("SELECT 
        COUNT(*) as total,
        SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending,
        SUM(CASE WHEN status = 'in_progress' THEN 1 ELSE 0 END) as in_progress,
        SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) as completed
        FROM complaints WHERE resident_id = $user_id")->fetch_assoc();
    $stats = $complaint_stats;
} elseif ($user['user_type'] == 'contractor') {
    $job_stats = $conn->query("SELECT 
        COUNT(*) as total,
        SUM(CASE WHEN status = 'assigned' THEN 1 ELSE 0 END) as assigned,
        SUM(CASE WHEN status = 'started' THEN 1 ELSE 0 END) as started,
        SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) as completed
        FROM jobs WHERE contractor_id = $user_id")->fetch_assoc();
    
    $rating_stats = $conn->query("SELECT 
        ROUND(AVG(f.rating), 1) as avg_rating,
        COUNT(f.id) as total_ratings
        FROM feedback f
        JOIN jobs j ON f.job_id = j.id
        WHERE j.contractor_id = $user_id")->fetch_assoc();
    
    $stats = array_merge($job_stats, $rating_stats);
}
?>

<style>
    .view-container {
        max-width: 1000px;
        margin: 0 auto;
    }
    
    .page-header {
        margin-bottom: 1.5rem;
    }
    
    .page-header h2 {
        font-size: 1.5rem;
        font-weight: 700;
        color: #1e293b;
        display: flex;
        align-items: center;
        gap: 10px;
        margin-bottom: 0.3rem;
    }
    
    .page-header h2 i {
        color: #00A651;
    }
    
    .page-header p {
        color: #64748b;
        font-size: 0.85rem;
    }
    
    .user-card {
        background: white;
        border-radius: 24px;
        overflow: hidden;
        box-shadow: 0 1px 3px rgba(0,0,0,0.05);
        border: 1px solid #e2e8f0;
        margin-bottom: 1.5rem;
    }
    
    .user-header {
        background: linear-gradient(135deg, #00A651 0%, #0088c7 100%);
        padding: 2rem;
        color: white;
        display: flex;
        gap: 1.5rem;
        align-items: center;
        flex-wrap: wrap;
    }
    
    .user-avatar {
        width: 100px;
        height: 100px;
        background: rgba(255,255,255,0.2);
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 3rem;
        font-weight: bold;
        border: 3px solid white;
    }
    
    .user-title h3 {
        color: white;
        font-size: 1.5rem;
        margin-bottom: 0.3rem;
    }
    
    .user-title p {
        color: rgba(255,255,255,0.9);
        margin: 0.2rem 0;
        display: flex;
        align-items: center;
        gap: 8px;
    }
    
    .user-title i {
        width: 20px;
    }
    
    .role-badge-large {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        padding: 0.3rem 1rem;
        border-radius: 30px;
        font-size: 0.8rem;
        font-weight: 600;
        margin-top: 0.5rem;
    }
    
    .role-resident { background: #DBEAFE; color: #2563EB; }
    .role-contractor { background: #FEF3C7; color: #D97706; }
    .role-admin { background: #D1FAE5; color: #059669; }
    
    .status-badge-large {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        padding: 0.3rem 1rem;
        border-radius: 30px;
        font-size: 0.8rem;
        font-weight: 600;
        margin-left: 0.5rem;
    }
    
    .status-active { background: #D1FAE5; color: #059669; }
    .status-inactive { background: #FEE2E2; color: #DC2626; }
    .status-pending { background: #FEF3C7; color: #D97706; }
    
    .section-title {
        font-size: 1.1rem;
        font-weight: 700;
        color: #1e293b;
        padding: 1rem 1.5rem;
        border-bottom: 2px solid #00A651;
        background: #f8fafc;
    }
    
    .info-grid {
        display: grid;
        grid-template-columns: repeat(2, 1fr);
        gap: 1rem;
        padding: 1.5rem;
    }
    
    .info-item {
        background: #f8fafc;
        padding: 0.8rem 1rem;
        border-radius: 12px;
        border: 1px solid #e2e8f0;
    }
    
    .info-label {
        font-size: 0.7rem;
        color: #64748b;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        margin-bottom: 0.3rem;
        display: flex;
        align-items: center;
        gap: 5px;
    }
    
    .info-label i {
        color: #00A651;
    }
    
    .info-value {
        font-size: 0.95rem;
        font-weight: 600;
        color: #1e293b;
    }
    
    .stats-grid {
        display: grid;
        grid-template-columns: repeat(4, 1fr);
        gap: 1rem;
        padding: 1.5rem;
    }
    
    .stat-card {
        background: #f8fafc;
        border-radius: 12px;
        padding: 1rem;
        text-align: center;
        border: 1px solid #e2e8f0;
    }
    
    .stat-number {
        font-size: 1.5rem;
        font-weight: 700;
        color: #00A651;
    }
    
    .stat-label {
        font-size: 0.7rem;
        color: #64748b;
        margin-top: 0.2rem;
    }
    
    .action-buttons {
        padding: 1rem 1.5rem;
        border-top: 1px solid #e2e8f0;
        display: flex;
        gap: 1rem;
        flex-wrap: wrap;
    }
    
    .btn-back {
        background: #f1f5f9;
        color: #1e293b;
        padding: 0.6rem 1.2rem;
        border-radius: 40px;
        text-decoration: none;
        font-size: 0.85rem;
        font-weight: 500;
        display: inline-flex;
        align-items: center;
        gap: 8px;
        transition: all 0.3s;
    }
    
    .btn-back:hover {
        background: #e2e8f0;
    }
    
    .btn-edit {
        background: #00A651;
        color: white;
        padding: 0.6rem 1.2rem;
        border-radius: 40px;
        text-decoration: none;
        font-size: 0.85rem;
        font-weight: 500;
        display: inline-flex;
        align-items: center;
        gap: 8px;
        transition: all 0.3s;
    }
    
    .btn-edit:hover {
        background: #0088c7;
        transform: translateY(-2px);
    }
    
    @media (max-width: 768px) {
        .info-grid {
            grid-template-columns: 1fr;
        }
        
        .stats-grid {
            grid-template-columns: repeat(2, 1fr);
        }
        
        .user-header {
            flex-direction: column;
            text-align: center;
        }
        
        .user-title {
            text-align: center;
        }
        
        .user-title p {
            justify-content: center;
        }
    }
    
    @media (max-width: 480px) {
        .stats-grid {
            grid-template-columns: 1fr;
        }
        
        .action-buttons {
            flex-direction: column;
        }
        
        .btn-back, .btn-edit {
            justify-content: center;
        }
    }
</style>

<div class="view-container">
    <div class="page-header">
        <h2>
            <i class="fas fa-user-circle"></i>
            User Details
        </h2>
        <p>View complete information about this user</p>
    </div>
    
    <div class="user-card">
        <!-- User Header -->
        <div class="user-header">
            <div class="user-avatar">
                <?php echo strtoupper(substr($user['full_name'], 0, 1)); ?>
            </div>
            <div class="user-title">
                <h3><?php echo htmlspecialchars($user['full_name']); ?></h3>
                <p><i class="fas fa-envelope"></i> <?php echo htmlspecialchars($user['email']); ?></p>
                <p><i class="fas fa-phone"></i> <?php echo htmlspecialchars($user['phone'] ?? '-'); ?></p>
                <div>
                    <span class="role-badge-large role-<?php echo $user['user_type']; ?>">
                        <i class="fas fa-<?php echo $user['user_type'] == 'resident' ? 'home' : ($user['user_type'] == 'contractor' ? 'truck' : 'shield-alt'); ?>"></i>
                        <?php echo ucfirst($user['user_type']); ?>
                    </span>
                    <span class="status-badge-large status-<?php echo $user['status']; ?>">
                        <i class="fas fa-<?php echo $user['status'] == 'active' ? 'check-circle' : ($user['status'] == 'pending' ? 'clock' : 'ban'); ?>"></i>
                        <?php echo ucfirst($user['status']); ?>
                    </span>
                </div>
            </div>
        </div>
        
        <!-- Personal Information -->
        <div class="section-title">
            <i class="fas fa-info-circle"></i> Personal Information
        </div>
        <div class="info-grid">
            <div class="info-item">
                <div class="info-label"><i class="fas fa-user"></i> Full Name</div>
                <div class="info-value"><?php echo htmlspecialchars($user['full_name']); ?></div>
            </div>
            <div class="info-item">
                <div class="info-label"><i class="fas fa-user-circle"></i> Username</div>
                <div class="info-value"><?php echo htmlspecialchars($user['username']); ?></div>
            </div>
            <div class="info-item">
                <div class="info-label"><i class="fas fa-envelope"></i> Email Address</div>
                <div class="info-value"><?php echo htmlspecialchars($user['email']); ?></div>
            </div>
            <div class="info-item">
                <div class="info-label"><i class="fas fa-phone"></i> Phone Number</div>
                <div class="info-value"><?php echo htmlspecialchars($user['phone'] ?? '-'); ?></div>
            </div>
            <div class="info-item">
                <div class="info-label"><i class="fas fa-map-marker-alt"></i> Area</div>
                <div class="info-value"><?php echo htmlspecialchars($user['area'] ?? '-'); ?></div>
            </div>
            <div class="info-item">
                <div class="info-label"><i class="fas fa-home"></i> Address</div>
                <div class="info-value"><?php echo nl2br(htmlspecialchars($user['address'] ?? '-')); ?></div>
            </div>
            <div class="info-item">
                <div class="info-label"><i class="fas fa-calendar-alt"></i> Member Since</div>
                <div class="info-value"><?php echo date('d F Y, h:i A', strtotime($user['created_at'])); ?></div>
            </div>
            <div class="info-item">
                <div class="info-label"><i class="fas fa-clock"></i> Last Login</div>
                <div class="info-value"><?php echo $user['last_login'] ? date('d F Y, h:i A', strtotime($user['last_login'])) : 'Never'; ?></div>
            </div>
        </div>
        
        <!-- Statistics Section (for Resident or Contractor) -->
        <?php if ($user['user_type'] == 'resident' && isset($stats['total'])): ?>
        <div class="section-title">
            <i class="fas fa-chart-line"></i> Complaint Statistics
        </div>
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-number"><?php echo $stats['total'] ?? 0; ?></div>
                <div class="stat-label">Total Complaints</div>
            </div>
            <div class="stat-card">
                <div class="stat-number"><?php echo $stats['pending'] ?? 0; ?></div>
                <div class="stat-label">Pending</div>
            </div>
            <div class="stat-card">
                <div class="stat-number"><?php echo $stats['in_progress'] ?? 0; ?></div>
                <div class="stat-label">In Progress</div>
            </div>
            <div class="stat-card">
                <div class="stat-number"><?php echo $stats['completed'] ?? 0; ?></div>
                <div class="stat-label">Completed</div>
            </div>
        </div>
        <?php endif; ?>
        
        <?php if ($user['user_type'] == 'contractor' && isset($stats['total'])): ?>
        <div class="section-title">
            <i class="fas fa-chart-line"></i> Job Statistics
        </div>
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-number"><?php echo $stats['total'] ?? 0; ?></div>
                <div class="stat-label">Total Jobs</div>
            </div>
            <div class="stat-card">
                <div class="stat-number"><?php echo $stats['assigned'] ?? 0; ?></div>
                <div class="stat-label">Assigned</div>
            </div>
            <div class="stat-card">
                <div class="stat-number"><?php echo $stats['started'] ?? 0; ?></div>
                <div class="stat-label">In Progress</div>
            </div>
            <div class="stat-card">
                <div class="stat-number"><?php echo $stats['completed'] ?? 0; ?></div>
                <div class="stat-label">Completed</div>
            </div>
        </div>
        
        <!-- Rating Section for Contractor -->
        <?php if (isset($stats['avg_rating'])): ?>
        <div class="stats-grid" style="padding-top: 0;">
            <div class="stat-card">
                <div class="stat-number"><?php echo number_format($stats['avg_rating'] ?? 0, 1); ?> ⭐</div>
                <div class="stat-label">Average Rating</div>
            </div>
            <div class="stat-card">
                <div class="stat-number"><?php echo $stats['total_ratings'] ?? 0; ?></div>
                <div class="stat-label">Total Reviews</div>
            </div>
        </div>
        <?php endif; ?>
        <?php endif; ?>
        
        <!-- Contractor Specific Details -->
        <?php if ($user['user_type'] == 'contractor'): ?>
        <div class="section-title">
            <i class="fas fa-truck"></i> Contractor Details
        </div>
        <div class="info-grid">
            <div class="info-item">
                <div class="info-label"><i class="fas fa-building"></i> Company Name</div>
                <div class="info-value"><?php echo htmlspecialchars($user['company_name'] ?? '-'); ?></div>
            </div>
            <div class="info-item">
                <div class="info-label"><i class="fas fa-map-pin"></i> Assigned Area</div>
                <div class="info-value"><?php echo htmlspecialchars($user['assigned_area'] ?? '-'); ?></div>
            </div>
            <div class="info-item">
                <div class="info-label"><i class="fas fa-truck-moving"></i> Vehicle Type</div>
                <div class="info-value">
                    <?php 
                    $vehicle_types = [
                        'compactor_truck' => 'Compactor Truck',
                        'tipper_truck' => 'Tipper Truck',
                        'arm_roll_truck' => 'Arm Roll Truck',
                        'road_sweeper' => 'Road Sweeper',
                        'van' => 'Van'
                    ];
                    echo isset($vehicle_types[$user['vehicle_type']]) ? $vehicle_types[$user['vehicle_type']] : ($user['vehicle_type'] ?? '-');
                    ?>
                </div>
            </div>
            <div class="info-item">
                <div class="info-label"><i class="fas fa-car"></i> Vehicle Plate</div>
                <div class="info-value"><?php echo htmlspecialchars($user['vehicle_plate'] ?? '-'); ?></div>
            </div>
            <div class="info-item">
                <div class="info-label"><i class="fas fa-id-card"></i> License Number</div>
                <div class="info-value"><?php echo htmlspecialchars($user['license_number'] ?? '-'); ?></div>
            </div>
            <div class="info-item">
                <div class="info-label"><i class="fas fa-calendar"></i> Contractor Since</div>
                <div class="info-value"><?php echo $user['contractor_since'] ? date('d F Y', strtotime($user['contractor_since'])) : '-'; ?></div>
            </div>
        </div>
        <?php endif; ?>
        
        <!-- Action Buttons -->
        <div class="action-buttons">
            <a href="manage-users.php" class="btn-back">
                <i class="fas fa-arrow-left"></i> Back to Users
            </a>
            <?php if ($user['user_type'] != 'admin'): ?>
                <?php if ($user['status'] == 'active'): ?>
                    <a href="?action=deactivate&id=<?php echo $user['id']; ?>" class="btn-back" style="background: #FEE2E2; color: #DC2626;" onclick="return confirm('Deactivate this user?')">
                        <i class="fas fa-ban"></i> Deactivate User
                    </a>
                <?php else: ?>
                    <a href="?action=activate&id=<?php echo $user['id']; ?>" class="btn-back" style="background: #D1FAE5; color: #059669;" onclick="return confirm('Activate this user?')">
                        <i class="fas fa-check-circle"></i> Activate User
                    </a>
                <?php endif; ?>
                <a href="?action=delete&id=<?php echo $user['id']; ?>" class="btn-back" style="background: #FEF3C7; color: #D97706;" onclick="return confirm('Delete this user? This action cannot be undone.')">
                    <i class="fas fa-trash-alt"></i> Delete User
                </a>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>