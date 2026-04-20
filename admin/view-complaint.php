<?php
require_once '../config/database.php';
$title = "Complaint Details";
include '../includes/header.php';

$id = isset($_GET['id']) ? intval($_GET['id']) : 0;

if (!$id) {
    echo '<script>window.location.href = "manage-complaints.php";</script>';
    exit();
}

// Get complaint details
$query = "SELECT c.*, u.full_name as resident_name, u.phone as resident_phone, u.email as resident_email,
          u.address as resident_address, a.area_name, a.city, a.state
          FROM complaints c
          JOIN users u ON c.resident_id = u.id
          LEFT JOIN areas a ON c.area_id = a.id
          WHERE c.id = $id";
$result = $conn->query($query);

if (!$result) {
    die("Query failed: " . $conn->error);
}

if ($result->num_rows == 0) {
    echo '<script>window.location.href = "manage-complaints.php";</script>';
    exit();
}

$complaint = $result->fetch_assoc();

// Get job info if exists
$job_query = "SELECT j.*, u.full_name as contractor_name, u.phone as contractor_phone
              FROM jobs j
              LEFT JOIN users u ON j.contractor_id = u.id
              WHERE j.complaint_id = $id";
$job_result = $conn->query($job_query);

$job = null;
if ($job_result && $job_result->num_rows > 0) {
    $job = $job_result->fetch_assoc();
}

// Get tracking history with area names
$tracking_history = [];
if ($job) {
    $tracking_query = "SELECT * FROM tracking WHERE job_id = " . $job['id'] . " ORDER BY created_at DESC LIMIT 5";
    $tracking_result = $conn->query($tracking_query);
    
    if ($tracking_result && $tracking_result->num_rows > 0) {
        while($track = $tracking_result->fetch_assoc()) {
            $lat = $track['latitude'];
            $lng = $track['longitude'];
            $area_name = getAreaNameFromCoordinates($lat, $lng);
            
            $tracking_history[] = [
                'lat' => $lat,
                'lng' => $lng,
                'area' => $area_name,
                'time' => $track['created_at']
            ];
        }
    }
}

function getAreaNameFromCoordinates($lat, $lng) {
    if ($lat >= 3.75 && $lat <= 3.85 && $lng >= 103.25 && $lng <= 103.35) {
        return 'Kuantan City Centre';
    } elseif ($lat >= 3.80 && $lat <= 3.90 && $lng >= 103.20 && $lng <= 103.30) {
        return 'Indera Mahkota';
    } elseif ($lat >= 3.85 && $lat <= 3.95 && $lng >= 103.30 && $lng <= 103.40) {
        return 'Beserah';
    } elseif ($lat >= 3.70 && $lat <= 3.80 && $lng >= 103.35 && $lng <= 103.45) {
        return 'Balok';
    } elseif ($lat >= 3.50 && $lat <= 3.60 && $lng >= 103.35 && $lng <= 103.45) {
        return 'Pekan Town';
    } elseif ($lat >= 3.65 && $lat <= 3.75 && $lng >= 103.25 && $lng <= 103.35) {
        return 'Gambang';
    } else {
        return 'In Transit';
    }
}

// Get feedback if any
$feedback = null;
if ($job) {
    $feedback_query = "SELECT f.* FROM feedback f WHERE f.job_id = " . $job['id'];
    $feedback_result = $conn->query($feedback_query);
    if ($feedback_result && $feedback_result->num_rows > 0) {
        $feedback = $feedback_result->fetch_assoc();
    }
}

// Get contractor list for assignment - FIXED
$contractors_query = "SELECT u.id, u.full_name, u.phone, u.status, 
                      cd.assigned_area, cd.company_name
                      FROM users u 
                      LEFT JOIN contractor_details cd ON u.id = cd.user_id 
                      WHERE u.user_type = 'contractor' 
                      AND u.status = 'active'
                      ORDER BY u.full_name ASC";
$contractors = $conn->query($contractors_query);

// If no active contractors, try to get all contractors for debugging
if (!$contractors || $contractors->num_rows == 0) {
    $contractors_query2 = "SELECT u.id, u.full_name, u.phone, u.status, 
                           cd.assigned_area, cd.company_name
                           FROM users u 
                           LEFT JOIN contractor_details cd ON u.id = cd.user_id 
                           WHERE u.user_type = 'contractor'
                           ORDER BY u.full_name ASC";
    $contractors = $conn->query($contractors_query2);
}
?>

<style>
    /* ============================================ */
    /* MAIN STYLES - Mobile Responsive */
    /* ============================================ */
    
    .detail-container {
        max-width: 1200px;
        margin: 0 auto;
    }
    
    /* Print Styles */
    @media print {
        @page {
            margin: 0.8cm;
            size: A4;
        }
        
        html, body {
            margin: 0;
            padding: 0;
            background: white;
        }
        
        .dashboard-header, .dashboard-footer, .action-buttons, .modal, 
        .filter-bar, .stats-row, .btn-outline, .btn-primary, .btn-secondary,
        .header-menu, .user-profile, .notification-container,
        .info-card:not(.print-summary-card) {
            display: none !important;
        }
        
        .print-summary-card {
            display: block !important;
            box-shadow: none;
            border: none;
            padding: 0;
            margin: 0;
        }
        
        .print-summary {
            width: 100%;
            font-family: 'Arial', 'Helvetica', sans-serif;
            font-size: 11px;
            color: #1e293b;
            margin: 0;
            padding: 0;
        }
        
        .print-header {
            text-align: center;
            margin-bottom: 15px;
            padding-bottom: 8px;
            border-bottom: 2px solid #00A651;
        }
        
        .print-header h1 {
            font-size: 20px;
            margin: 0;
            color: #00A651;
            letter-spacing: 1px;
        }
        
        .print-header p {
            font-size: 10px;
            margin: 3px 0;
            color: #64748b;
        }
        
        .print-title {
            font-size: 14px;
            font-weight: bold;
            margin: 8px 0 0;
            text-align: center;
            background: #f0fdf4;
            padding: 6px;
            border-radius: 4px;
            color: #166534;
        }
        
        .section-title {
            background: #f1f5f9;
            padding: 5px 10px;
            margin: 10px 0 6px;
            font-weight: bold;
            font-size: 11px;
            border-left: 3px solid #00A651;
            color: #1e293b;
        }
        
        .details-row {
            display: flex;
            flex-wrap: wrap;
            margin-bottom: 5px;
            border-bottom: 1px solid #f1f5f9;
            padding-bottom: 4px;
        }
        
        .detail-col {
            flex: 1;
            min-width: 48%;
            padding: 2px 5px;
        }
        
        .detail-label {
            font-weight: 600;
            color: #475569;
            width: 35%;
            display: inline-block;
            font-size: 10px;
        }
        
        .detail-value {
            color: #1e293b;
            width: 65%;
            display: inline-block;
            font-size: 10px;
            font-weight: 500;
        }
        
        .amount-box {
            text-align: center;
            margin: 12px 0;
            padding: 8px;
            background: #f0fdf4;
            border: 1px solid #bbf7d0;
            border-radius: 8px;
        }
        
        .amount-box .amount {
            font-size: 20px;
            font-weight: bold;
            color: #00A651;
        }
        
        .signature-box {
            margin-top: 15px;
            display: flex;
            justify-content: space-between;
            gap: 15px;
        }
        
        .signature-item {
            text-align: center;
            flex: 1;
        }
        
        .signature-line {
            border-top: 1px solid #334155;
            margin-top: 25px;
            padding-top: 4px;
            font-size: 9px;
            color: #475569;
        }
        
        .print-footer {
            margin-top: 15px;
            text-align: center;
            font-size: 8px;
            color: #94a3b8;
            border-top: 1px solid #e2e8f0;
            padding-top: 6px;
        }
        
        .status-badge-print {
            display: inline-block;
            padding: 2px 8px;
            border-radius: 20px;
            font-size: 9px;
            font-weight: 600;
        }
        
        .priority-badge-print {
            display: inline-block;
            padding: 2px 8px;
            border-radius: 20px;
            font-size: 9px;
            font-weight: 600;
        }
        
        .status-pending-print { background: #FEF3C7; color: #D97706; }
        .status-assigned-print { background: #DBEAFE; color: #2563EB; }
        .status-in_progress-print { background: #EDE9FE; color: #7C3AED; }
        .status-completed-print { background: #D1FAE5; color: #059669; }
        .priority-high-print { background: #FEE2E2; color: #DC2626; }
        .priority-medium-print { background: #FEF3C7; color: #D97706; }
        .priority-low-print { background: #D1FAE5; color: #059669; }
    }
    
    .print-summary-card {
        display: none;
    }
    
    /* Status & Priority Colors */
    .status-pending-print { background: #FEF3C7; color: #D97706; }
    .status-assigned-print { background: #DBEAFE; color: #2563EB; }
    .status-in_progress-print { background: #EDE9FE; color: #7C3AED; }
    .status-completed-print { background: #D1FAE5; color: #059669; }
    .priority-high-print { background: #FEE2E2; color: #DC2626; }
    .priority-medium-print { background: #FEF3C7; color: #D97706; }
    .priority-low-print { background: #D1FAE5; color: #059669; }
    
    /* Header Section */
    .detail-header-card {
        background: white;
        border-radius: 24px;
        padding: 1.5rem;
        margin-bottom: 1.5rem;
        box-shadow: 0 1px 3px rgba(0,0,0,0.05);
        border: 1px solid #e2e8f0;
    }
    
    .detail-header {
        display: flex;
        justify-content: space-between;
        align-items: flex-start;
        flex-wrap: wrap;
        gap: 1rem;
    }
    
    .header-info h2 {
        font-size: 1.3rem;
        font-weight: 700;
        color: #1e293b;
        display: flex;
        align-items: center;
        gap: 10px;
        margin: 0 0 0.5rem 0;
    }
    
    .header-info h2 i {
        color: #00A651;
        font-size: 1.4rem;
    }
    
    .complaint-id {
        font-size: 0.85rem;
        color: #64748b;
        background: #f1f5f9;
        padding: 0.2rem 0.8rem;
        border-radius: 30px;
        display: inline-block;
    }
    
    /* Status Badge Large */
    .status-badge-large {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        padding: 0.5rem 1.5rem;
        border-radius: 40px;
        font-size: 0.85rem;
        font-weight: 600;
    }
    
    .status-pending { background: #FEF3C7; color: #D97706; }
    .status-assigned { background: #DBEAFE; color: #2563EB; }
    .status-in_progress { background: #EDE9FE; color: #7C3AED; }
    .status-completed { background: #D1FAE5; color: #059669; }
    
    /* Info Cards */
    .info-card {
        background: white;
        border-radius: 20px;
        padding: 1.2rem;
        margin-bottom: 1.5rem;
        box-shadow: 0 1px 3px rgba(0,0,0,0.05);
        border: 1px solid #e2e8f0;
    }
    
    .card-title {
        font-size: 1rem;
        font-weight: 700;
        color: #1e293b;
        display: flex;
        align-items: center;
        gap: 8px;
        margin-bottom: 1rem;
        padding-bottom: 0.8rem;
        border-bottom: 2px solid #eef2f6;
    }
    
    .card-title i {
        color: #00A651;
        font-size: 1.1rem;
    }
    
    /* Info Grid */
    .info-grid {
        display: grid;
        grid-template-columns: repeat(2, 1fr);
        gap: 1rem;
    }
    
    .info-item {
        background: #f8fafc;
        padding: 0.8rem 1rem;
        border-radius: 12px;
        border-left: 3px solid #00A651;
    }
    
    .info-item.full-width {
        grid-column: span 2;
    }
    
    .info-item .label {
        font-size: 0.7rem;
        color: #64748b;
        margin-bottom: 0.2rem;
        display: flex;
        align-items: center;
        gap: 5px;
    }
    
    .info-item .label i {
        font-size: 0.7rem;
        color: #00A651;
    }
    
    .info-item .value {
        font-size: 0.9rem;
        font-weight: 600;
        color: #1e293b;
        word-break: break-word;
    }
    
    /* Description Box */
    .description-box {
        background: #f8fafc;
        padding: 1rem;
        border-radius: 12px;
        margin: 1rem 0;
        border-left: 3px solid #00A651;
    }
    
    .description-box p {
        font-size: 0.9rem;
        line-height: 1.5;
        color: #1e293b;
        margin: 0;
    }
    
    /* Image Box */
    .image-box {
        margin: 1rem 0;
        text-align: center;
    }
    
    .image-box img {
        max-width: 100%;
        max-height: 300px;
        border-radius: 12px;
        border: 1px solid #e2e8f0;
        cursor: pointer;
    }
    
    /* Action Buttons */
    .action-buttons {
        display: flex;
        gap: 0.8rem;
        flex-wrap: wrap;
        margin-top: 1rem;
    }
    
    .btn-primary {
        background: #00A651;
        color: white;
        padding: 0.6rem 1.5rem;
        border-radius: 40px;
        text-decoration: none;
        font-weight: 600;
        font-size: 0.85rem;
        display: inline-flex;
        align-items: center;
        gap: 8px;
        border: none;
        cursor: pointer;
    }
    
    .btn-primary:hover {
        background: #0088c7;
        transform: translateY(-2px);
    }
    
    .btn-secondary {
        background: #3B82F6;
        color: white;
        padding: 0.6rem 1.5rem;
        border-radius: 40px;
        border: none;
        cursor: pointer;
        display: inline-flex;
        align-items: center;
        gap: 8px;
        font-weight: 600;
        font-size: 0.85rem;
    }
    
    .btn-secondary:hover {
        background: #2563EB;
        transform: translateY(-2px);
    }
    
    .btn-outline {
        background: transparent;
        color: #64748b;
        padding: 0.6rem 1.5rem;
        border-radius: 40px;
        text-decoration: none;
        font-weight: 600;
        font-size: 0.85rem;
        display: inline-flex;
        align-items: center;
        gap: 8px;
        border: 1px solid #e2e8f0;
        cursor: pointer;
    }
    
    .btn-outline:hover {
        border-color: #00A651;
        color: #00A651;
        background: #E8F5E9;
    }
    
    .print-report-btn {
        background: #64748b;
        color: white;
    }
    
    .print-report-btn:hover {
        background: #475569;
        border-color: #475569;
        color: white;
    }
    
    /* Priority & Status Badges */
    .priority-badge {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        padding: 0.2rem 0.6rem;
        border-radius: 30px;
        font-size: 0.7rem;
        font-weight: 600;
    }
    
    .priority-high { background: #FEE2E2; color: #DC2626; }
    .priority-medium { background: #FEF3C7; color: #D97706; }
    .priority-low { background: #D1FAE5; color: #059669; }
    
    /* Contractor Badge */
    .contractor-badge {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        background: #E8F5E9;
        padding: 0.2rem 0.8rem;
        border-radius: 30px;
        font-size: 0.75rem;
        color: #00A651;
    }
    
    /* Job Info */
    .job-info-grid {
        display: grid;
        grid-template-columns: repeat(3, 1fr);
        gap: 1rem;
        margin-top: 1rem;
    }
    
    .job-info-item {
        background: #f8fafc;
        padding: 0.8rem;
        border-radius: 12px;
        text-align: center;
    }
    
    .job-info-item .label {
        font-size: 0.7rem;
        color: #64748b;
    }
    
    .job-info-item .value {
        font-size: 0.9rem;
        font-weight: 700;
        color: #1e293b;
        margin-top: 0.2rem;
    }
    
    /* Tracking List */
    .tracking-list {
        max-height: 250px;
        overflow-y: auto;
        border: 1px solid #e2e8f0;
        border-radius: 12px;
    }
    
    .tracking-item {
        display: flex;
        justify-content: space-between;
        align-items: center;
        padding: 0.7rem 1rem;
        border-bottom: 1px solid #e2e8f0;
    }
    
    .tracking-item:last-child {
        border-bottom: none;
    }
    
    .tracking-location {
        display: flex;
        align-items: center;
        gap: 8px;
    }
    
    .tracking-location i {
        color: #00A651;
    }
    
    .tracking-area {
        font-weight: 600;
        color: #1e293b;
        font-size: 0.85rem;
    }
    
    .tracking-time {
        font-size: 0.7rem;
        color: #64748b;
    }
    
    /* Feedback Box */
    .feedback-box {
        background: #FFFBEB;
        padding: 1rem;
        border-radius: 12px;
        border-left: 3px solid #F59E0B;
    }
    
    .rating-stars {
        color: #F59E0B;
        font-size: 1rem;
        letter-spacing: 2px;
    }
    
    /* Modal */
    .modal {
        display: none;
        position: fixed;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        background: rgba(0,0,0,0.5);
        backdrop-filter: blur(4px);
        z-index: 1000;
        justify-content: center;
        align-items: center;
    }
    
    .modal.show {
        display: flex;
        animation: fadeIn 0.3s ease;
    }
    
    @keyframes fadeIn {
        from { opacity: 0; }
        to { opacity: 1; }
    }
    
    .modal-content {
        background: white;
        border-radius: 24px;
        padding: 1.5rem;
        max-width: 500px;
        width: 90%;
        max-height: 85vh;
        overflow-y: auto;
        box-shadow: 0 20px 40px rgba(0,0,0,0.15);
    }
    
    .modal-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 1.5rem;
        padding-bottom: 1rem;
        border-bottom: 2px solid #e2e8f0;
    }
    
    .modal-header h3 {
        font-size: 1.1rem;
        color: #1e293b;
        display: flex;
        align-items: center;
        gap: 8px;
        margin: 0;
    }
    
    .close-modal {
        background: none;
        border: none;
        font-size: 1.3rem;
        cursor: pointer;
        color: #94a3b8;
        transition: all 0.3s;
    }
    
    .close-modal:hover {
        color: #dc2626;
        transform: rotate(90deg);
    }
    
    .form-group {
        margin-bottom: 1rem;
    }
    
    .form-group label {
        display: block;
        margin-bottom: 0.4rem;
        color: #1e293b;
        font-weight: 600;
        font-size: 0.8rem;
    }
    
    .form-group select, .form-group textarea {
        width: 100%;
        padding: 0.7rem 1rem;
        border: 2px solid #e2e8f0;
        border-radius: 12px;
        font-size: 0.85rem;
        font-family: inherit;
    }
    
    .form-group select:focus, .form-group textarea:focus {
        outline: none;
        border-color: #00A651;
        box-shadow: 0 0 0 3px rgba(0,166,81,0.1);
    }
    
    /* Mobile Responsive */
    @media (max-width: 768px) {
        .info-grid {
            grid-template-columns: 1fr;
        }
        
        .info-item.full-width {
            grid-column: span 1;
        }
        
        .job-info-grid {
            grid-template-columns: 1fr;
            gap: 0.8rem;
        }
        
        .action-buttons {
            flex-direction: column;
        }
        
        .btn-primary, .btn-secondary, .btn-outline {
            width: 100%;
            justify-content: center;
        }
        
        .detail-header {
            flex-direction: column;
            align-items: flex-start;
        }
        
        .tracking-item {
            flex-direction: column;
            gap: 0.5rem;
            text-align: center;
        }
        
        .tracking-location {
            justify-content: center;
        }
    }
</style>

<!-- PRINT SUMMARY CARD -->
<div class="print-summary-card">
    <div class="print-summary">
        <div class="print-header">
            <h1>CleanTrack by Alam Flora</h1>
            <p>Smart Waste Collection System • Pahang</p>
            <div class="print-title">SERVICE REPORT</div>
        </div>
        
        <div class="section-title">RESIDENT INFORMATION</div>
        <div class="details-row">
            <div class="detail-col">
                <span class="detail-label">Full Name:</span>
                <span class="detail-value"><strong><?php echo htmlspecialchars($complaint['resident_name']); ?></strong></span>
            </div>
            <div class="detail-col">
                <span class="detail-label">Phone Number:</span>
                <span class="detail-value"><?php echo $complaint['resident_phone']; ?></span>
            </div>
        </div>
        <div class="details-row">
            <div class="detail-col" style="width: 100%;">
                <span class="detail-label">Service Address:</span>
                <span class="detail-value"><?php echo htmlspecialchars($complaint['location_address']); ?></span>
            </div>
        </div>
        
        <div class="section-title">COMPLAINT INFORMATION</div>
        <div class="details-row">
            <div class="detail-col">
                <span class="detail-label">Report ID:</span>
                <span class="detail-value"><strong><?php echo $complaint['complaint_no'] ?? 'CMP' . str_pad($complaint['id'], 4, '0', STR_PAD_LEFT); ?></strong></span>
            </div>
            <div class="detail-col">
                <span class="detail-label">Date Reported:</span>
                <span class="detail-value"><?php echo date('d/m/Y', strtotime($complaint['created_at'])); ?></span>
            </div>
        </div>
        <div class="details-row">
            <div class="detail-col">
                <span class="detail-label">Priority Level:</span>
                <span class="detail-value">
                    <span class="priority-badge-print priority-<?php echo $complaint['priority']; ?>-print">
                        <?php echo ucfirst($complaint['priority']); ?>
                    </span>
                </span>
            </div>
            <div class="detail-col">
                <span class="detail-label">Status:</span>
                <span class="detail-value">
                    <span class="status-badge-print status-<?php echo $complaint['status']; ?>-print">
                        <?php echo ucfirst(str_replace('_', ' ', $complaint['status'])); ?>
                    </span>
                </span>
            </div>
        </div>
        <div class="details-row">
            <div class="detail-col">
                <span class="detail-label">Waste Type:</span>
                <span class="detail-value"><?php echo ucfirst($complaint['waste_type']); ?></span>
            </div>
            <div class="detail-col">
                <span class="detail-label">Service Area:</span>
                <span class="detail-value"><?php echo $complaint['area_name'] ?? 'N/A'; ?></span>
            </div>
        </div>
        
        <div class="section-title">SERVICE DETAILS</div>
        <div class="details-row">
            <div class="detail-col" style="width: 100%;">
                <span class="detail-label">Description:</span>
                <span class="detail-value"><?php echo nl2br(htmlspecialchars(substr($complaint['description'], 0, 200))); ?></span>
            </div>
        </div>
        
        <?php if ($job && $job['contractor_name']): ?>
        <div class="details-row">
            <div class="detail-col">
                <span class="detail-label">Assigned Contractor:</span>
                <span class="detail-value"><strong><?php echo $job['contractor_name']; ?></strong></span>
            </div>
            <div class="detail-col">
                <span class="detail-label">Assigned Date:</span>
                <span class="detail-value"><?php echo date('d/m/Y', strtotime($job['assigned_at'])); ?></span>
            </div>
        </div>
        <?php endif; ?>
        
        <div class="amount-box">
            <div class="label">SERVICE CHARGE</div>
            <div class="amount">RM 0.00</div>
            <div style="font-size: 9px; color: #166534; margin-top: 3px;">✓ Complimentary service - No payment required</div>
        </div>
        
        <div class="signature-box">
            <div class="signature-item">
                <div class="signature-line">Resident Signature</div>
                <div style="font-size: 9px; margin-top: 5px;">Date: ___ / ___ / _____</div>
            </div>
            <div class="signature-item">
                <div class="signature-line">CleanTrack Officer Signature</div>
                <div style="font-size: 9px; margin-top: 5px;">Date: ___ / ___ / _____</div>
            </div>
        </div>
        
        <div class="print-footer">
            <p>This is a computer-generated service report. Valid without signature.</p>
            <p>For inquiries, please contact: support@cleantrack.my | 03-1234 5678</p>
            <p>© <?php echo date('Y'); ?> CleanTrack by Alam Flora - Smart Waste Collection System</p>
        </div>
    </div>
</div>

<!-- MAIN CONTENT -->
<div class="detail-container">
    <!-- Header Card -->
    <div class="detail-header-card">
        <div class="detail-header">
            <div class="header-info">
                <h2>
                    <i class="fas fa-exclamation-circle"></i>
                    Complaint Details
                </h2>
                <span class="complaint-id">
                    <i class="fas fa-hashtag"></i> <?php echo $complaint['complaint_no'] ?? 'CMP' . str_pad($complaint['id'], 4, '0', STR_PAD_LEFT); ?>
                </span>
            </div>
            <div>
                <span class="status-badge-large status-<?php echo $complaint['status']; ?>">
                    <?php if($complaint['status'] == 'pending'): ?>
                        <i class="fas fa-clock"></i>
                    <?php elseif($complaint['status'] == 'assigned'): ?>
                        <i class="fas fa-tasks"></i>
                    <?php elseif($complaint['status'] == 'in_progress'): ?>
                        <i class="fas fa-spinner fa-pulse"></i>
                    <?php elseif($complaint['status'] == 'completed'): ?>
                        <i class="fas fa-check-circle"></i>
                    <?php endif; ?>
                    <?php echo ucfirst(str_replace('_', ' ', $complaint['status'])); ?>
                </span>
            </div>
        </div>
    </div>
    
    <!-- Complaint Information -->
    <div class="info-card">
        <div class="card-title">
            <i class="fas fa-info-circle"></i>
            Complaint Information
        </div>
        <div class="info-grid">
            <div class="info-item">
                <div class="label"><i class="fas fa-calendar-alt"></i> Date Reported</div>
                <div class="value"><?php echo date('d M Y, h:i A', strtotime($complaint['created_at'])); ?></div>
            </div>
            <div class="info-item">
                <div class="label"><i class="fas fa-flag"></i> Priority</div>
                <div class="value">
                    <span class="priority-badge priority-<?php echo $complaint['priority']; ?>">
                        <i class="fas fa-flag"></i> <?php echo ucfirst($complaint['priority']); ?>
                    </span>
                </div>
            </div>
            <div class="info-item">
                <div class="label"><i class="fas fa-trash-alt"></i> Waste Type</div>
                <div class="value"><?php echo ucfirst($complaint['waste_type']); ?></div>
            </div>
            <div class="info-item">
                <div class="label"><i class="fas fa-clock"></i> Last Updated</div>
                <div class="value"><?php echo $complaint['updated_at'] ? date('d M Y, h:i A', strtotime($complaint['updated_at'])) : 'Not updated'; ?></div>
            </div>
        </div>
    </div>
    
    <!-- Resident Information -->
    <div class="info-card">
        <div class="card-title">
            <i class="fas fa-user"></i>
            Resident Information
        </div>
        <div class="info-grid">
            <div class="info-item">
                <div class="label"><i class="fas fa-user-circle"></i> Name</div>
                <div class="value"><?php echo htmlspecialchars($complaint['resident_name']); ?></div>
            </div>
            <div class="info-item">
                <div class="label"><i class="fas fa-phone"></i> Phone</div>
                <div class="value">
                    <a href="tel:<?php echo $complaint['resident_phone']; ?>"><?php echo $complaint['resident_phone']; ?></a>
                </div>
            </div>
            <div class="info-item full-width">
                <div class="label"><i class="fas fa-map-marker-alt"></i> Address</div>
                <div class="value"><?php echo htmlspecialchars($complaint['resident_address'] ?: $complaint['location_address']); ?></div>
            </div>
        </div>
    </div>
    
    <!-- Location & Description -->
    <div class="info-card">
        <div class="card-title">
            <i class="fas fa-map-pin"></i>
            Location & Description
        </div>
        <div class="info-grid">
            <div class="info-item">
                <div class="label"><i class="fas fa-city"></i> Area</div>
                <div class="value"><?php echo $complaint['area_name'] ?? 'N/A'; ?></div>
            </div>
            <div class="info-item full-width">
                <div class="label"><i class="fas fa-location-dot"></i> Full Address</div>
                <div class="value"><?php echo htmlspecialchars($complaint['location_address']); ?></div>
            </div>
        </div>
        
        <div class="description-box">
            <div class="label" style="margin-bottom: 0.5rem;">
                <i class="fas fa-align-left"></i> Description
            </div>
            <p><?php echo nl2br(htmlspecialchars($complaint['description'])); ?></p>
        </div>
        
        <?php if ($complaint['image_url'] && $complaint['image_url'] != 'NULL' && $complaint['image_url'] != ''): ?>
        <div class="image-box">
            <img src="../uploads/complaints/<?php echo $complaint['image_url']; ?>" alt="Complaint Image" onclick="window.open(this.src)">
        </div>
        <?php endif; ?>
    </div>
    
    <!-- Job Information (if assigned) -->
    <?php if ($job): ?>
    <div class="info-card">
        <div class="card-title">
            <i class="fas fa-truck"></i>
            Job Information
        </div>
        <div class="job-info-grid">
            <div class="job-info-item">
                <div class="label">Job ID</div>
                <div class="value">#<?php echo str_pad($job['id'], 4, '0', STR_PAD_LEFT); ?></div>
            </div>
            <div class="job-info-item">
                <div class="label">Job Status</div>
                <div class="value">
                    <span class="status-badge status-<?php echo $job['status']; ?>">
                        <?php echo ucfirst($job['status']); ?>
                    </span>
                </div>
            </div>
            <div class="job-info-item">
                <div class="label">Assigned Date</div>
                <div class="value"><?php echo date('d M Y', strtotime($job['assigned_at'])); ?></div>
            </div>
        </div>
        
        <div class="info-grid" style="margin-top: 1rem;">
            <div class="info-item">
                <div class="label"><i class="fas fa-user-hard-hat"></i> Contractor</div>
                <div class="value">
                    <span class="contractor-badge">
                        <i class="fas fa-truck"></i> <?php echo $job['contractor_name'] ?? 'Not assigned'; ?>
                    </span>
                </div>
            </div>
            <div class="info-item">
                <div class="label"><i class="fas fa-phone"></i> Contractor Contact</div>
                <div class="value">
                    <?php if ($job['contractor_phone']): ?>
                        <a href="tel:<?php echo $job['contractor_phone']; ?>"><?php echo $job['contractor_phone']; ?></a>
                    <?php else: ?>
                        N/A
                    <?php endif; ?>
                </div>
            </div>
            <?php if ($job['started_at']): ?>
            <div class="info-item">
                <div class="label"><i class="fas fa-play"></i> Started</div>
                <div class="value"><?php echo date('d M Y, h:i A', strtotime($job['started_at'])); ?></div>
            </div>
            <?php endif; ?>
        </div>
        
        <!-- Tracking History -->
        <?php if (!empty($tracking_history)): ?>
        <div style="margin-top: 1.5rem;">
            <div class="card-title" style="margin-bottom: 0.8rem;">
                <i class="fas fa-map-marked-alt"></i>
                Tracking History
            </div>
            <div class="tracking-list">
                <?php foreach($tracking_history as $track): ?>
                <div class="tracking-item">
                    <div class="tracking-location">
                        <i class="fas fa-map-pin"></i>
                        <span class="tracking-area"><?php echo $track['area']; ?></span>
                    </div>
                    <div class="tracking-time">
                        <?php echo date('h:i:s A', strtotime($track['time'])); ?>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
        <?php endif; ?>
    </div>
    <?php endif; ?>
    
    <!-- Resident Feedback (if any) -->
    <?php if ($feedback): ?>
    <div class="info-card">
        <div class="card-title">
            <i class="fas fa-star"></i>
            Resident Feedback
        </div>
        <div class="feedback-box">
            <div style="display: flex; align-items: center; gap: 1rem; margin-bottom: 0.8rem;">
                <div class="rating-stars">
                    <?php for($i = 1; $i <= 5; $i++): ?>
                        <?php if ($i <= $feedback['rating']): ?>
                            <i class="fas fa-star"></i>
                        <?php else: ?>
                            <i class="far fa-star"></i>
                        <?php endif; ?>
                    <?php endfor; ?>
                </div>
                <span class="rating-text"><?php echo $feedback['rating']; ?>/5</span>
            </div>
            <?php if (!empty($feedback['comment'])): ?>
            <p style="font-style: italic; margin: 0;">"<?php echo htmlspecialchars($feedback['comment']); ?>"</p>
            <?php endif; ?>
        </div>
    </div>
    <?php endif; ?>
    
    <!-- Action Buttons -->
    <div class="info-card">
        <div class="card-title">
            <i class="fas fa-bolt"></i>
            Actions
        </div>
        <div class="action-buttons">
            <?php if ($complaint['status'] == 'pending'): ?>
                <button onclick="openAssignModal(<?php echo $complaint['id']; ?>)" class="btn-primary">
                    <i class="fas fa-user-plus"></i> Assign to Contractor
                </button>
            <?php endif; ?>
            
            <?php if ($complaint['status'] == 'assigned' || $complaint['status'] == 'in_progress'): ?>
                <button onclick="openStatusModal(<?php echo $complaint['id']; ?>)" class="btn-secondary">
                    <i class="fas fa-edit"></i> Update Status
                </button>
            <?php endif; ?>
            
            <a href="manage-complaints.php" class="btn-outline">
                <i class="fas fa-arrow-left"></i> Back to Complaints
            </a>
            
            <button onclick="printReport()" class="btn-outline print-report-btn">
                <i class="fas fa-print"></i> Print Report
            </button>
        </div>
    </div>
</div>

<!-- Assign Modal - FIXED -->
<div class="modal" id="assignModal">
    <div class="modal-content">
        <div class="modal-header">
            <h3><i class="fas fa-user-plus"></i> Assign to Contractor</h3>
            <button class="close-modal" onclick="closeModal('assignModal')">&times;</button>
        </div>
        
        <form method="POST" action="manage-complaints.php">
            <input type="hidden" name="complaint_id" id="assign_complaint_id">
            <input type="hidden" name="status" value="assigned">
            
            <div class="form-group">
                <label><i class="fas fa-truck"></i> Select Contractor</label>
                <select name="contractor_id" required>
                    <option value="">-- Select Contractor --</option>
                    <?php 
                    if ($contractors && $contractors->num_rows > 0) {
                        while($con = $contractors->fetch_assoc()): 
                            $area_display = !empty($con['assigned_area']) ? ' (' . $con['assigned_area'] . ')' : '';
                    ?>
                    <option value="<?php echo $con['id']; ?>">
                        🚛 <?php echo htmlspecialchars($con['full_name']); ?><?php echo $area_display; ?> - <?php echo $con['phone']; ?>
                    </option>
                    <?php 
                        endwhile;
                    } else {
                        echo '<option value="">⚠️ No active contractors available. Please add contractors first.</option>';
                    }
                    ?>
                </select>
                <?php if (!$contractors || $contractors->num_rows == 0): ?>
                <small style="color: #dc2626; display: block; margin-top: 0.5rem;">
                    <i class="fas fa-exclamation-circle"></i> 
                    No contractors found. Please <a href="manage-users.php?role=contractor" style="color: #00A651;">add contractors</a> first and ensure their accounts are approved.
                </small>
                <?php endif; ?>
            </div>
            
            <div class="form-group">
                <label><i class="fas fa-sticky-note"></i> Remarks (Optional)</label>
                <textarea name="remarks" rows="3" placeholder="Add any notes for the contractor..."></textarea>
            </div>
            
            <button type="submit" name="update_status" class="btn-primary" style="width: 100%;">
                <i class="fas fa-check"></i> Assign Job
            </button>
        </form>
    </div>
</div>

<!-- Status Modal -->
<div class="modal" id="statusModal">
    <div class="modal-content">
        <div class="modal-header">
            <h3><i class="fas fa-edit"></i> Update Status</h3>
            <button class="close-modal" onclick="closeModal('statusModal')">&times;</button>
        </div>
        
        <form method="POST" action="manage-complaints.php">
            <input type="hidden" name="complaint_id" id="status_complaint_id">
            
            <div class="form-group">
                <label><i class="fas fa-tag"></i> New Status</label>
                <select name="status" required>
                    <option value="pending">🕐 Pending</option>
                    <option value="assigned">👷 Assigned</option>
                    <option value="in_progress">⚙️ In Progress</option>
                    <option value="completed">✅ Completed</option>
                </select>
            </div>
            
            <div class="form-group">
                <label><i class="fas fa-sticky-note"></i> Remarks</label>
                <textarea name="remarks" rows="3" placeholder="Add any notes..."></textarea>
            </div>
            
            <button type="submit" name="update_status" class="btn-primary" style="width: 100%;">
                <i class="fas fa-save"></i> Update Status
            </button>
        </form>
    </div>
</div>

<script>
function openAssignModal(complaintId) {
    document.getElementById('assign_complaint_id').value = complaintId;
    openModal('assignModal');
}

function openStatusModal(complaintId) {
    document.getElementById('status_complaint_id').value = complaintId;
    openModal('statusModal');
}

function openModal(modalId) {
    document.getElementById(modalId).classList.add('show');
    document.body.style.overflow = 'hidden';
}

function closeModal(modalId) {
    document.getElementById(modalId).classList.remove('show');
    document.body.style.overflow = 'auto';
}

function printReport() {
    var originalTitle = document.title;
    document.title = 'Service_Report';
    window.print();
    setTimeout(function() {
        document.title = originalTitle;
    }, 500);
}

window.onclick = function(event) {
    if (event.target.classList.contains('modal')) {
        event.target.classList.remove('show');
        document.body.style.overflow = 'auto';
    }
}

document.addEventListener('keydown', function(event) {
    if (event.key === 'Escape') {
        document.querySelectorAll('.modal.show').forEach(modal => {
            modal.classList.remove('show');
            document.body.style.overflow = 'auto';
        });
    }
});
</script>

<?php include '../includes/footer.php'; ?>