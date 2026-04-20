<?php
require_once '../config/database.php';
$title = "Live Tracking";
include '../includes/header.php';

// Check if user is contractor
if ($_SESSION['user_type'] != 'contractor') {
    header("Location: ../login.php");
    exit();
}

$contractor_id = $user_id;

// Get job ID from URL
$job_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

// If no job ID, show error
if (!$job_id) {
    ?>
    <div class="error-container" style="max-width: 600px; margin: 50px auto; text-align: center;">
        <div style="background: #FEE2E2; border: 1px solid #FECACA; border-radius: 16px; padding: 2rem;">
            <i class="fas fa-exclamation-triangle" style="font-size: 3rem; color: #DC2626; margin-bottom: 1rem;"></i>
            <h3 style="color: #DC2626; margin-bottom: 0.5rem;">No Job Selected</h3>
            <p style="color: #64748b; margin-bottom: 1.5rem;">Please select a job to track from your job list.</p>
            <a href="my-jobs.php" class="btn-back" style="display: inline-block; padding: 0.6rem 1.2rem; background: #00A651; color: white; text-decoration: none; border-radius: 40px;">
                <i class="fas fa-arrow-left"></i> Go to My Jobs
            </a>
        </div>
    </div>
    <?php
    include '../includes/footer.php';
    exit();
}

// Get job details
$query = "SELECT j.*, c.description, c.location_address, c.latitude as dest_lat, c.longitude as dest_lng,
          u.full_name as resident_name, u.phone as resident_phone,
          a.area_name, c.id as complaint_id, c.complaint_no
          FROM jobs j
          JOIN complaints c ON j.complaint_id = c.id
          JOIN users u ON c.resident_id = u.id
          LEFT JOIN areas a ON c.area_id = a.id
          WHERE j.id = $job_id AND j.contractor_id = $contractor_id";
$result = $conn->query($query);

if (!$result || $result->num_rows == 0) {
    ?>
    <div class="error-container" style="max-width: 600px; margin: 50px auto; text-align: center;">
        <div style="background: #FEE2E2; border: 1px solid #FECACA; border-radius: 16px; padding: 2rem;">
            <i class="fas fa-search" style="font-size: 3rem; color: #DC2626; margin-bottom: 1rem;"></i>
            <h3 style="color: #DC2626; margin-bottom: 0.5rem;">Job Not Found</h3>
            <p style="color: #64748b; margin-bottom: 1.5rem;">The job you're looking for does not exist or is not assigned to you.</p>
            <a href="my-jobs.php" class="btn-back" style="display: inline-block; padding: 0.6rem 1.2rem; background: #00A651; color: white; text-decoration: none; border-radius: 40px;">
                <i class="fas fa-arrow-left"></i> Go to My Jobs
            </a>
        </div>
    </div>
    <?php
    include '../includes/footer.php';
    exit();
}

$job = $result->fetch_assoc();

// Check if job is started
if ($job['status'] != 'started') {
    ?>
    <div class="error-container" style="max-width: 600px; margin: 50px auto; text-align: center;">
        <div style="background: #FEF3C7; border: 1px solid #FDE68A; border-radius: 16px; padding: 2rem;">
            <i class="fas fa-clock" style="font-size: 3rem; color: #D97706; margin-bottom: 1rem;"></i>
            <h3 style="color: #D97706; margin-bottom: 0.5rem;">Tracking Not Available</h3>
            <p style="color: #64748b; margin-bottom: 1rem;">
                This job is currently <strong><?php echo ucfirst($job['status']); ?></strong>.<br>
                Live tracking is only available when job status is <strong>Started</strong>.
            </p>
            <a href="job-details.php?id=<?php echo $job_id; ?>" class="btn-back" style="display: inline-block; padding: 0.6rem 1.2rem; background: #00A651; color: white; text-decoration: none; border-radius: 40px;">
                <i class="fas fa-eye"></i> View Job Details
            </a>
            <a href="my-jobs.php" class="btn-back" style="display: inline-block; padding: 0.6rem 1.2rem; background: #f1f5f9; color: #1e293b; text-decoration: none; border-radius: 40px; margin-left: 0.5rem;">
                <i class="fas fa-arrow-left"></i> Back to Jobs
            </a>
        </div>
    </div>
    <?php
    include '../includes/footer.php';
    exit();
}

// Get latest tracking location
$tracking_query = "SELECT * FROM tracking WHERE job_id = $job_id ORDER BY created_at DESC LIMIT 1";
$tracking_result = $conn->query($tracking_query);
$last_location = ($tracking_result && $tracking_result->num_rows > 0) ? $tracking_result->fetch_assoc() : null;

// Get tracking history
$history_query = "SELECT * FROM tracking WHERE job_id = $job_id ORDER BY created_at DESC LIMIT 20";
$history_result = $conn->query($history_query);

// Set initial coordinates (use last known location or destination coordinates)
$initial_lat = $last_location['latitude'] ?? $job['dest_lat'] ?? 3.1390;
$initial_lng = $last_location['longitude'] ?? $job['dest_lng'] ?? 101.6869;
?>

<style>
    /* ============================================ */
    /* TRACKING PAGE - CONSISTENT WITH DASHBOARD */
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
    }

    .tracking-container {
        max-width: 1200px;
        margin: 0 auto;
    }
    
    .page-header {
        margin-bottom: 1.5rem;
        display: flex;
        justify-content: space-between;
        align-items: center;
        flex-wrap: wrap;
        gap: 1rem;
    }
    
    .page-header h2 {
        font-size: 1.5rem;
        font-weight: 700;
        color: var(--alam-text);
        display: flex;
        align-items: center;
        gap: 10px;
    }
    
    .page-header h2 i {
        color: var(--alam-green);
        font-size: 1.5rem;
    }
    
    .live-badge {
        background: #EF4444;
        color: white;
        padding: 0.4rem 1.2rem;
        border-radius: 40px;
        font-weight: 600;
        font-size: 0.85rem;
        animation: blink 1.5s infinite;
        display: inline-flex;
        align-items: center;
        gap: 8px;
    }
    
    @keyframes blink {
        0%, 100% { opacity: 1; }
        50% { opacity: 0.6; }
    }
    
    .map-card {
        background: white;
        border-radius: 20px;
        padding: 1rem;
        box-shadow: var(--alam-shadow);
        border: 2px solid var(--alam-green);
        margin-bottom: 1.5rem;
    }
    
    #map {
        height: 400px;
        width: 100%;
        border-radius: 16px;
        z-index: 1;
    }
    
    .map-footer {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-top: 1rem;
        flex-wrap: wrap;
        gap: 1rem;
    }
    
    .last-update {
        font-size: 0.8rem;
        color: var(--alam-text-light);
    }
    
    .last-update i {
        color: var(--alam-green);
    }
    
    .refresh-btn {
        background: #f1f5f9;
        color: var(--alam-text);
        border: none;
        padding: 0.4rem 1rem;
        border-radius: 40px;
        cursor: pointer;
        font-size: 0.8rem;
        display: inline-flex;
        align-items: center;
        gap: 5px;
        transition: all 0.3s;
    }
    
    .refresh-btn:hover {
        background: var(--alam-green);
        color: white;
    }
    
    .info-panel {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 1rem;
        margin-bottom: 1.5rem;
    }
    
    .info-card {
        background: white;
        border-radius: 16px;
        padding: 1.2rem;
        box-shadow: var(--alam-shadow);
        border: 1px solid var(--alam-border);
    }
    
    .info-card h3 {
        font-size: 1rem;
        font-weight: 600;
        color: var(--alam-text);
        margin-bottom: 1rem;
        display: flex;
        align-items: center;
        gap: 8px;
        padding-bottom: 0.5rem;
        border-bottom: 2px solid var(--alam-green-soft);
    }
    
    .info-card h3 i {
        color: var(--alam-green);
    }
    
    .info-row {
        display: flex;
        align-items: center;
        gap: 0.8rem;
        margin-bottom: 0.8rem;
        flex-wrap: wrap;
    }
    
    .info-row i {
        width: 24px;
        color: var(--alam-green);
        font-size: 0.9rem;
    }
    
    .info-row .label {
        font-weight: 500;
        color: var(--alam-text-light);
        font-size: 0.8rem;
    }
    
    .info-row .value {
        color: var(--alam-text);
        font-weight: 500;
        font-size: 0.85rem;
    }
    
    .info-row a {
        color: var(--alam-green);
        text-decoration: none;
    }
    
    .stats-row {
        display: grid;
        grid-template-columns: repeat(3, 1fr);
        gap: 0.8rem;
        margin-top: 1rem;
        padding-top: 1rem;
        border-top: 1px solid var(--alam-border);
    }
    
    .stat-item {
        text-align: center;
        padding: 0.5rem;
        background: #f8fafc;
        border-radius: 12px;
    }
    
    .stat-value {
        font-size: 1.2rem;
        font-weight: 700;
        color: var(--alam-green);
    }
    
    .stat-label {
        font-size: 0.65rem;
        color: var(--alam-text-light);
        margin-top: 0.2rem;
    }
    
    .tracking-controls {
        margin-top: 1rem;
    }
    
    .toggle-switch {
        position: relative;
        width: 50px;
        height: 26px;
        background: #cbd5e1;
        border-radius: 30px;
        cursor: pointer;
        transition: all 0.3s;
        display: inline-block;
    }
    
    .toggle-switch.active {
        background: var(--alam-green);
    }
    
    .toggle-switch:after {
        content: '';
        position: absolute;
        top: 3px;
        left: 3px;
        width: 20px;
        height: 20px;
        background: white;
        border-radius: 50%;
        transition: all 0.3s;
    }
    
    .toggle-switch.active:after {
        left: 27px;
    }
    
    .btn-update {
        background: #3B82F6;
        color: white;
        padding: 0.5rem 1rem;
        border-radius: 40px;
        border: none;
        cursor: pointer;
        font-size: 0.8rem;
        font-weight: 500;
        display: inline-flex;
        align-items: center;
        gap: 8px;
        transition: all 0.3s;
        width: 100%;
        justify-content: center;
    }
    
    .btn-update:hover {
        background: #2563EB;
        transform: translateY(-2px);
    }
    
    .btn-complete {
        background: #F59E0B;
        color: white;
        padding: 0.5rem 1rem;
        border-radius: 40px;
        text-decoration: none;
        font-size: 0.8rem;
        font-weight: 500;
        display: inline-flex;
        align-items: center;
        gap: 8px;
        transition: all 0.3s;
        width: 100%;
        justify-content: center;
        margin-top: 0.8rem;
    }
    
    .btn-complete:hover {
        background: #D97706;
        transform: translateY(-2px);
    }
    
    .history-card {
        background: white;
        border-radius: 16px;
        padding: 1.2rem;
        box-shadow: var(--alam-shadow);
        border: 1px solid var(--alam-border);
        margin-bottom: 1.5rem;
    }
    
    .history-card h3 {
        font-size: 1rem;
        font-weight: 600;
        color: var(--alam-text);
        margin-bottom: 1rem;
        display: flex;
        align-items: center;
        gap: 8px;
    }
    
    .history-card h3 i {
        color: var(--alam-green);
    }
    
    .history-list {
        max-height: 200px;
        overflow-y: auto;
    }
    
    .history-item {
        display: flex;
        justify-content: space-between;
        align-items: center;
        padding: 0.6rem 0;
        border-bottom: 1px solid var(--alam-border);
        font-size: 0.8rem;
        flex-wrap: wrap;
        gap: 0.5rem;
    }
    
    .history-item:last-child {
        border-bottom: none;
    }
    
    .history-location i {
        color: var(--alam-green);
        margin-right: 5px;
    }
    
    .history-time {
        color: var(--alam-text-light);
        font-size: 0.7rem;
    }
    
    .empty-history {
        text-align: center;
        padding: 2rem;
        color: #94a3b8;
    }
    
    .btn-back {
        background: #f1f5f9;
        color: var(--alam-text);
        padding: 0.5rem 1.2rem;
        border-radius: 40px;
        text-decoration: none;
        font-size: 0.8rem;
        font-weight: 500;
        display: inline-flex;
        align-items: center;
        gap: 8px;
        transition: all 0.3s;
    }
    
    .btn-back:hover {
        background: #e2e8f0;
    }
    
    /* GPS Status */
    .gps-status {
        font-size: 0.7rem;
        padding: 0.2rem 0.5rem;
        border-radius: 30px;
        display: inline-flex;
        align-items: center;
        gap: 5px;
    }
    
    .gps-active {
        background: #D1FAE5;
        color: #059669;
    }
    
    .gps-inactive {
        background: #FEE2E2;
        color: #DC2626;
    }
    
    @media (max-width: 768px) {
        .info-panel {
            grid-template-columns: 1fr;
            gap: 0.8rem;
        }
        
        #map {
            height: 300px;
        }
        
        .page-header h2 {
            font-size: 1.2rem;
        }
        
        .stats-row {
            grid-template-columns: 1fr;
            gap: 0.5rem;
        }
        
        .history-item {
            flex-direction: column;
            align-items: flex-start;
        }
    }
</style>

<div class="tracking-container">
    <div class="page-header">
        <h2>
            <i class="fas fa-map-marker-alt"></i>
            Live Tracking - <?php echo $job['complaint_no']; ?>
        </h2>
        <span class="live-badge"><i class="fas fa-circle"></i> LIVE</span>
    </div>
    
    <div class="map-card">
        <div id="map"></div>
        <div class="map-footer">
            <div class="last-update">
                <i class="fas fa-satellite-dish"></i>
                Last updated: <span id="lastUpdateTime">
                    <?php echo $last_location ? date('h:i:s A', strtotime($last_location['created_at'])) : 'Waiting for signal...'; ?>
                </span>
            </div>
            <button onclick="refreshMap()" class="refresh-btn">
                <i class="fas fa-sync-alt"></i> Refresh
            </button>
        </div>
    </div>
    
    <div class="info-panel">
        <div class="info-card">
            <h3><i class="fas fa-info-circle"></i> Job Information</h3>
            
            <div class="info-row">
                <i class="fas fa-user"></i>
                <span class="label">Resident:</span>
                <span class="value"><?php echo htmlspecialchars($job['resident_name']); ?></span>
            </div>
            <div class="info-row">
                <i class="fas fa-phone"></i>
                <span class="label">Contact:</span>
                <span class="value"><a href="tel:<?php echo $job['resident_phone']; ?>"><?php echo $job['resident_phone']; ?></a></span>
            </div>
            <div class="info-row">
                <i class="fas fa-map-marker-alt"></i>
                <span class="label">Location:</span>
                <span class="value"><?php echo htmlspecialchars($job['location_address']); ?></span>
            </div>
            
            <div class="stats-row">
                <div class="stat-item">
                    <div class="stat-value" id="distanceStat">--</div>
                    <div class="stat-label">To Destination</div>
                </div>
                <div class="stat-item">
                    <div class="stat-value" id="etaStat">--</div>
                    <div class="stat-label">Est. Arrival</div>
                </div>
                <div class="stat-item">
                    <div class="stat-value" id="progressStat">0%</div>
                    <div class="stat-label">Progress</div>
                </div>
            </div>
        </div>
        
        <div class="info-card">
            <h3><i class="fas fa-sliders-h"></i> Tracking Controls</h3>
            
            <div class="info-row" style="justify-content: space-between;">
                <span><i class="fas fa-share-alt"></i> Share Location</span>
                <div class="toggle-switch active" id="locationToggle" onclick="toggleLocationSharing()"></div>
            </div>
            
            <div class="tracking-controls">
                <button onclick="updateLocationNow()" class="btn-update">
                    <i class="fas fa-sync-alt"></i> Update Location Now
                </button>
                
                <a href="complete-job.php?id=<?php echo $job['id']; ?>" class="btn-complete" onclick="return confirm('Complete this job?')">
                    <i class="fas fa-check-circle"></i> Complete Job
                </a>
            </div>
            
            <div id="gpsStatus" class="gps-status gps-inactive" style="margin-top: 0.8rem; display: inline-flex;">
                <i class="fas fa-satellite-dish"></i> GPS: Waiting...
            </div>
            
            <?php if ($last_location): ?>
            <div style="margin-top: 0.8rem; font-size: 0.7rem; color: var(--alam-text-light);">
                <i class="fas fa-map-pin"></i> Current: 
                <span id="currentCoords"><?php echo $last_location['latitude']; ?>, <?php echo $last_location['longitude']; ?></span>
            </div>
            <?php endif; ?>
        </div>
    </div>
    
    <div class="history-card">
        <h3><i class="fas fa-history"></i> Location History</h3>
        
        <div class="history-list" id="historyList">
            <?php if ($history_result && $history_result->num_rows > 0): ?>
                <?php while($track = $history_result->fetch_assoc()): ?>
                <div class="history-item">
                    <div class="history-location">
                        <i class="fas fa-map-pin"></i>
                        Lat: <?php echo $track['latitude']; ?>, Lng: <?php echo $track['longitude']; ?>
                    </div>
                    <div class="history-time">
                        <i class="far fa-clock"></i> <?php echo date('h:i:s A', strtotime($track['created_at'])); ?>
                    </div>
                </div>
                <?php endwhile; ?>
            <?php else: ?>
                <div class="empty-history">
                    <i class="fas fa-map-pin fa-2x" style="opacity: 0.3; margin-bottom: 0.5rem; display: block;"></i>
                    No location history yet. Click "Update Location Now" to share your first location.
                </div>
            <?php endif; ?>
        </div>
    </div>
    
    <div style="text-align: center;">
        <a href="my-jobs.php" class="btn-back">
            <i class="fas fa-arrow-left"></i> Back to My Jobs
        </a>
    </div>
</div>

<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">

<script>
// Configuration
const jobId = <?php echo $job_id; ?>;
let contractorLat = <?php echo $initial_lat; ?>;
let contractorLng = <?php echo $initial_lng; ?>;
const destLat = <?php echo $job['dest_lat'] ?? 3.1390; ?>;
const destLng = <?php echo $job['dest_lng'] ?? 101.6869; ?>;
let trackingActive = true;
let trackingInterval = null;
let watchId = null;

let map, contractorMarker, destMarker;

// Initialize map
document.addEventListener('DOMContentLoaded', function() {
    initMap();
    startTracking();
    updateDistanceAndETA(contractorLat, contractorLng);
    updateGPSStatus('waiting');
});

function initMap() {
    const centerLat = (contractorLat + destLat) / 2;
    const centerLng = (contractorLng + destLng) / 2;
    
    map = L.map('map').setView([centerLat, centerLng], 14);
    
    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        attribution: '© OpenStreetMap contributors'
    }).addTo(map);
    
    // Custom truck icon
    const truckIcon = L.divIcon({
        className: 'custom-truck-icon',
        html: '<i class="fas fa-truck" style="font-size: 24px; color: #00A651;"></i>',
        iconSize: [40, 40],
        iconAnchor: [20, 20],
        popupAnchor: [0, -20]
    });
    
    // Custom home icon
    const homeIcon = L.divIcon({
        className: 'custom-home-icon',
        html: '<i class="fas fa-home" style="font-size: 24px; color: #EF4444;"></i>',
        iconSize: [40, 40],
        iconAnchor: [20, 20],
        popupAnchor: [0, -20]
    });
    
    contractorMarker = L.marker([contractorLat, contractorLng], { icon: truckIcon }).addTo(map)
        .bindPopup('Your Location');
    
    destMarker = L.marker([destLat, destLng], { icon: homeIcon }).addTo(map)
        .bindPopup('Resident: <?php echo addslashes($job['resident_name']); ?>');
    
    const bounds = L.latLngBounds([[contractorLat, contractorLng], [destLat, destLng]]);
    map.fitBounds(bounds, { padding: [50, 50] });
}

function updateContractorLocation(lat, lng) {
    if (contractorMarker) {
        contractorMarker.setLatLng([lat, lng]);
        
        const bounds = L.latLngBounds([[lat, lng], [destLat, destLng]]);
        map.fitBounds(bounds, { padding: [50, 50] });
        
        updateDistanceAndETA(lat, lng);
        
        document.getElementById('currentCoords').innerHTML = `${lat.toFixed(6)}, ${lng.toFixed(6)}`;
    }
}

function updateDistanceAndETA(lat, lng) {
    const R = 6371;
    const dLat = (destLat - lat) * Math.PI / 180;
    const dLon = (destLng - lng) * Math.PI / 180;
    const a = Math.sin(dLat/2) * Math.sin(dLat/2) +
              Math.cos(lat * Math.PI / 180) * Math.cos(destLat * Math.PI / 180) *
              Math.sin(dLon/2) * Math.sin(dLon/2);
    const c = 2 * Math.atan2(Math.sqrt(a), Math.sqrt(1-a));
    const distance = R * c;
    
    document.getElementById('distanceStat').innerHTML = distance.toFixed(1) + ' km';
    
    // Calculate ETA in minutes (assuming 30 km/h = 2 min per km)
    const etaMinutes = Math.round(distance * 2);
    
    // Convert to hours and minutes format
    let etaDisplay = '';
    if (etaMinutes >= 60) {
        const hours = Math.floor(etaMinutes / 60);
        const minutes = etaMinutes % 60;
        etaDisplay = hours + 'h ' + minutes + 'm';
    } else {
        etaDisplay = etaMinutes + ' min';
    }
    
    document.getElementById('etaStat').innerHTML = etaDisplay;
    
    // Calculate progress (assuming 5km total journey)
    const totalDist = 5;
    let progress = Math.max(0, Math.min(100, ((totalDist - distance) / totalDist) * 100));
    progress = Math.min(95, progress);
    document.getElementById('progressStat').innerHTML = Math.round(progress) + '%';
}

function updateGPSStatus(status) {
    const gpsDiv = document.getElementById('gpsStatus');
    if (status === 'active') {
        gpsDiv.innerHTML = '<i class="fas fa-satellite-dish"></i> GPS: Active';
        gpsDiv.className = 'gps-status gps-active';
    } else if (status === 'error') {
        gpsDiv.innerHTML = '<i class="fas fa-exclamation-triangle"></i> GPS: Error';
        gpsDiv.className = 'gps-status gps-inactive';
    } else {
        gpsDiv.innerHTML = '<i class="fas fa-spinner fa-spin"></i> GPS: Getting location...';
        gpsDiv.className = 'gps-status gps-inactive';
    }
}

function toggleLocationSharing() {
    const toggle = document.getElementById('locationToggle');
    toggle.classList.toggle('active');
    
    if (toggle.classList.contains('active')) {
        startTracking();
    } else {
        stopTracking();
    }
}

function startTracking() {
    if (!navigator.geolocation) {
        alert('Geolocation is not supported by your browser');
        updateGPSStatus('error');
        return;
    }
    
    trackingActive = true;
    updateGPSStatus('waiting');
    
    // Use watchPosition for continuous tracking
    if (watchId !== null) {
        navigator.geolocation.clearWatch(watchId);
    }
    
    watchId = navigator.geolocation.watchPosition(
        function(position) {
            // Success - got location
            const lat = position.coords.latitude;
            const lng = position.coords.longitude;
            
            sendLocation(lat, lng);
            updateContractorLocation(lat, lng);
            
            const now = new Date();
            document.getElementById('lastUpdateTime').innerHTML = now.toLocaleTimeString();
            addToHistory(lat, lng);
            updateGPSStatus('active');
        },
        function(error) {
            // Error getting location
            console.error('GPS Error:', error.code, error.message);
            let errorMsg = '';
            switch(error.code) {
                case error.PERMISSION_DENIED:
                    errorMsg = 'Please enable location access in browser settings';
                    break;
                case error.POSITION_UNAVAILABLE:
                    errorMsg = 'Location unavailable - GPS signal weak';
                    break;
                case error.TIMEOUT:
                    errorMsg = 'Location request timed out';
                    break;
                default:
                    errorMsg = error.message;
            }
            updateGPSStatus('error');
            console.error('GPS Error:', errorMsg);
        },
        {
            enableHighAccuracy: true,
            timeout: 30000,
            maximumAge: 0
        }
    );
}

function sendLocation(lat, lng) {
    fetch('update-location.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ job_id: jobId, latitude: lat, longitude: lng })
    })
    .then(response => response.json())
    .then(data => {
        if (!data.success) {
            console.error('Location update failed:', data.error);
        }
    })
    .catch(error => console.error('Error:', error));
}

function updateLocationNow() {
    if (!navigator.geolocation) {
        alert('Geolocation is not supported');
        return;
    }
    
    updateGPSStatus('waiting');
    
    navigator.geolocation.getCurrentPosition(
        function(position) {
            const lat = position.coords.latitude;
            const lng = position.coords.longitude;
            
            sendLocation(lat, lng);
            updateContractorLocation(lat, lng);
            
            const now = new Date();
            document.getElementById('lastUpdateTime').innerHTML = now.toLocaleTimeString();
            addToHistory(lat, lng);
            updateGPSStatus('active');
            
            alert('Location updated successfully!');
        },
        function(error) {
            let errorMsg = '';
            switch(error.code) {
                case error.PERMISSION_DENIED:
                    errorMsg = 'Please enable location access';
                    break;
                case error.POSITION_UNAVAILABLE:
                    errorMsg = 'Location unavailable - GPS signal weak';
                    break;
                case error.TIMEOUT:
                    errorMsg = 'Location request timed out';
                    break;
                default:
                    errorMsg = error.message;
            }
            alert('GPS Error: ' + errorMsg);
            updateGPSStatus('error');
        },
        { enableHighAccuracy: true, timeout: 30000 }
    );
}

function addToHistory(lat, lng) {
    const historyList = document.getElementById('historyList');
    const emptyState = historyList.querySelector('.empty-history');
    if (emptyState) emptyState.remove();
    
    const newItem = document.createElement('div');
    newItem.className = 'history-item';
    newItem.innerHTML = `
        <div class="history-location"><i class="fas fa-map-pin"></i> Lat: ${lat.toFixed(6)}, Lng: ${lng.toFixed(6)}</div>
        <div class="history-time"><i class="far fa-clock"></i> ${new Date().toLocaleTimeString()}</div>
    `;
    historyList.insertBefore(newItem, historyList.firstChild);
    
    // Keep only last 20 items
    while (historyList.children.length > 20) {
        historyList.removeChild(historyList.lastChild);
    }
}

function stopTracking() {
    trackingActive = false;
    if (watchId !== null) {
        navigator.geolocation.clearWatch(watchId);
        watchId = null;
    }
    updateGPSStatus('inactive');
}

function refreshMap() {
    location.reload();
}

// Clean up on page unload
window.addEventListener('beforeunload', function() {
    if (watchId !== null) {
        navigator.geolocation.clearWatch(watchId);
    }
});
</script>

<?php include '../includes/footer.php'; ?>