<?php
require_once '../config/database.php';
$title = "All Notifications";
include '../includes/header.php';

$user_id = $_SESSION['user_id'];

// Get all notifications
$query = "SELECT * FROM notifications WHERE user_id = $user_id ORDER BY created_at DESC";
$result = $conn->query($query);
?>

<style>
    .notifications-container {
        max-width: 900px;
        margin: 0 auto;
    }
    
    .notifications-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 2rem;
        flex-wrap: wrap;
        gap: 1rem;
    }
    
    .notifications-header h2 {
        color: var(--alam-text);
        margin: 0;
    }
    
    .mark-all-btn {
        background: var(--alam-green);
        color: white;
        border: none;
        padding: 0.5rem 1rem;
        border-radius: 8px;
        cursor: pointer;
        font-size: 0.9rem;
    }
    
    .mark-all-btn:hover {
        background: #0088c7;
    }
    
    .notification-card {
        background: white;
        border-radius: 12px;
        padding: 1rem;
        margin-bottom: 1rem;
        display: flex;
        gap: 1rem;
        border-left: 4px solid var(--alam-green);
        box-shadow: 0 2px 5px rgba(0,0,0,0.05);
        cursor: pointer;
        transition: all 0.3s;
    }
    
    .notification-card:hover {
        transform: translateX(5px);
        box-shadow: 0 5px 15px rgba(0,0,0,0.1);
    }
    
    .notification-card.unread {
        background: #fff9e6;
        border-left-color: #FFC107;
    }
    
    .notification-icon {
        width: 50px;
        height: 50px;
        background: var(--alam-green-soft);
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
    }
    
    .notification-icon i {
        font-size: 1.5rem;
        color: var(--alam-green);
    }
    
    .notification-content {
        flex: 1;
    }
    
    .notification-title {
        font-weight: 600;
        margin-bottom: 0.3rem;
        color: #333;
    }
    
    .notification-message {
        color: #666;
        font-size: 0.9rem;
        margin-bottom: 0.5rem;
    }
    
    .notification-time {
        color: #999;
        font-size: 0.75rem;
    }
    
    .empty-state {
        text-align: center;
        padding: 3rem;
        background: white;
        border-radius: 12px;
        color: #999;
    }
    
    .empty-state i {
        font-size: 3rem;
        margin-bottom: 1rem;
        opacity: 0.5;
    }
    
    @media (max-width: 768px) {
        .notifications-header {
            flex-direction: column;
            text-align: center;
        }
        
        .notification-card {
            flex-direction: column;
            text-align: center;
        }
        
        .notification-icon {
            margin: 0 auto;
        }
    }
</style>

<div class="notifications-container">
    <div class="notifications-header">
        <h2><i class="fas fa-bell"></i> All Notifications</h2>
        <button class="mark-all-btn" onclick="markAllRead()">
            <i class="fas fa-check-double"></i> Mark all as read
        </button>
    </div>
    
    <?php if ($result->num_rows > 0): ?>
        <?php while($notif = $result->fetch_assoc()): ?>
            <div class="notification-card <?php echo $notif['is_read'] ? '' : 'unread'; ?>" 
                 data-id="<?php echo $notif['id']; ?>"
                 onclick="viewNotification(<?php echo $notif['id']; ?>, '<?php echo $notif['type']; ?>', <?php echo $notif['reference_id'] ?? 0; ?>)">
                <div class="notification-icon">
                    <?php 
                    $icon = 'bell';
                    if ($notif['type'] == 'complaint') $icon = 'exclamation-circle';
                    if ($notif['type'] == 'job') $icon = 'truck';
                    if ($notif['type'] == 'system') $icon = 'cog';
                    if ($notif['type'] == 'whatsapp') $icon = 'whatsapp';
                    if ($notif['type'] == 'reminder') $icon = 'clock';
                    ?>
                    <i class="fas fa-<?php echo $icon; ?>"></i>
                </div>
                <div class="notification-content">
                    <div class="notification-title"><?php echo htmlspecialchars($notif['title']); ?></div>
                    <div class="notification-message"><?php echo htmlspecialchars($notif['message']); ?></div>
                    <div class="notification-time">
                        <?php echo date('d M Y, h:i A', strtotime($notif['created_at'])); ?>
                    </div>
                </div>
            </div>
        <?php endwhile; ?>
    <?php else: ?>
        <div class="empty-state">
            <i class="fas fa-bell-slash"></i>
            <p>No notifications yet</p>
        </div>
    <?php endif; ?>
</div>

<script>
function markAllRead() {
    fetch('/cleantrack/mark-all-read.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' }
    }).then(() => {
        location.reload();
    });
}

function viewNotification(id, type, refId) {
    // Mark as read
    fetch('/cleantrack/mark-notification-read.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({id: id})
    }).then(() => {
        // Redirect based on type and user role
        if (type == 'complaint' && refId) {
            window.location.href = 'view-complaint.php?id=' + refId;
        } else if (type == 'job' && refId) {
            window.location.href = '../contractor/job-details.php?id=' + refId;
        } else {
            window.location.href = 'notifications.php';
        }
    });
}
</script>

<?php include '../includes/footer.php'; ?>