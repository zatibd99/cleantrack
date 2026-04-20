<?php
require_once '../config/database.php';
$title = "Live Tracking";
include '../includes/header.php';

$job_id = isset($_GET['job']) ? intval($_GET['job']) : (isset($_GET['id']) ? intval($_GET['id']) : 0);

if (!$job_id) {
    echo '<script>window.location.href = "dashboard.php";</script>';
    exit();
}

// Get job details
$job_query = "SELECT j.*, c.description, c.location_address, c.latitude, c.longitude,
              u.full_name as contractor_name, u.phone as contractor_phone,
              a.area_name
              FROM jobs j
              JOIN complaints c ON j.complaint_id = c.id
              JOIN users u ON j.contractor_id = u.id
              LEFT JOIN areas a ON c.area_id = a.id
              WHERE j.id = $job_id AND c.resident_id = $user_id";
$job_result = $conn->query($job_query);

if (!$job_result || $job_result->num_rows == 0) {
    echo '<script>window.location.href = "dashboard.php";</script>';
    exit();
}

$job = $job_result->fetch_assoc();

// Get tracking history
$tracking_query = "SELECT * FROM tracking WHERE job_id = $job_id ORDER BY created_at DESC LIMIT 50";
$tracking_result = $conn->query($tracking_query);

// Get latest location
$latest_query = "SELECT * FROM tracking WHERE job_id = $job_id ORDER BY created_at DESC LIMIT 1";
$latest_result = $conn->query($latest_query);
$latest = $latest_result ? $latest_result->fetch_assoc() : null;

// Default coordinates (fallback)
$contractor_lat = $latest['latitude'] ?? $job['latitude'] ?? 3.0738;
$contractor_lng = $latest['longitude'] ?? $job['longitude'] ?? 101.5183;
$dest_lat = $job['latitude'] ?? 3.0760;
$dest_lng = $job['longitude'] ?? 101.5205;

// Calculate ETA (estimated time of arrival) based on distance
function calculateETA($lat1, $lng1, $lat2, $lng2) {
    $R = 6371;
    $dLat = deg2rad($lat2 - $lat1);
    $dLon = deg2rad($lng2 - $lng1);
    $a = sin($dLat/2) * sin($dLat/2) + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLon/2) * sin($dLon/2);
    $c = 2 * atan2(sqrt($a), sqrt(1-$a));
    $distance = $R * $c;
    
    // Assume average speed 30 km/h = 0.5 km per minute
    $minutes = round($distance / 0.5);
    return $minutes;
}

$eta_minutes = calculateETA($contractor_lat, $contractor_lng, $dest_lat, $dest_lng);
?>

<style>
    /* ============================================ */
    /* TRACK JOB PAGE - CONSISTENT WITH DASHBOARD */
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

    .tracking-container {
        max-width: 1200px;
        margin: 0 auto;
    }
    
    /* Page Header */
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
        gap: 5px;
    }
    
    @keyframes blink {
        0%, 100% { opacity: 1; }
        50% { opacity: 0.6; }
    }
    
    /* Map Card */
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
    
    /* Info Grid */
    .info-grid {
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
    
    .info-row a:hover {
        text-decoration: underline;
    }
    
    /* ETA Badge */
    .eta-badge {
        background: var(--alam-green);
        color: white;
        padding: 0.3rem 1rem;
        border-radius: 30px;
        font-size: 0.8rem;
        display: inline-flex;
        align-items: center;
        gap: 5px;
    }
    
    .eta-badge.warning {
        background: #F59E0B;
    }
    
    /* Progress Section */
    .progress-section {
        background: #f8fafc;
        border-radius: 16px;
        padding: 1rem;
        margin-top: 0.5rem;
    }
    
    .progress-label {
        display: flex;
        justify-content: space-between;
        font-size: 0.75rem;
        color: var(--alam-text-light);
        margin-bottom: 0.5rem;
    }
    
    .progress-bar {
        height: 8px;
        background: #e2e8f0;
        border-radius: 10px;
        overflow: hidden;
    }
    
    .progress-fill {
        height: 100%;
        background: linear-gradient(90deg, var(--alam-green), var(--alam-green-light));
        border-radius: 10px;
        transition: width 0.5s ease;
    }
    
    /* Address Detection */
    .address-detect {
        background: var(--alam-green-soft);
        border-radius: 12px;
        padding: 0.8rem;
        margin-top: 0.5rem;
        font-size: 0.8rem;
    }
    
    .address-detect i {
        color: var(--alam-green);
        margin-right: 5px;
    }
    
    .address-detect .address-text {
        color: var(--alam-text);
        font-weight: 500;
    }
    
    /* History Section */
    .history-card {
        background: white;
        border-radius: 16px;
        padding: 1.2rem;
        box-shadow: var(--alam-shadow);
        border: 1px solid var(--alam-border);
        margin-top: 1.5rem;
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
        max-height: 250px;
        overflow-y: auto;
    }
    
    .history-item {
        display: flex;
        justify-content: space-between;
        align-items: center;
        padding: 0.8rem;
        border-bottom: 1px solid var(--alam-border);
        flex-wrap: wrap;
        gap: 0.5rem;
    }
    
    .history-item:last-child {
        border-bottom: none;
    }
    
    .history-item:hover {
        background: #f8fafc;
        border-radius: 12px;
    }
    
    .history-location {
        font-size: 0.8rem;
        color: var(--alam-text);
    }
    
    .history-location i {
        color: var(--alam-green);
        margin-right: 5px;
    }
    
    .history-time {
        font-size: 0.7rem;
        color: var(--alam-text-light);
    }
    
    .empty-history {
        text-align: center;
        padding: 2rem;
        color: var(--alam-text-light);
    }
    
    /* Back Button */
    .btn-back {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        background: #f1f5f9;
        color: var(--alam-text);
        padding: 0.6rem 1.2rem;
        border-radius: 40px;
        text-decoration: none;
        font-size: 0.85rem;
        font-weight: 500;
        transition: all 0.3s;
    }
    
    .btn-back:hover {
        background: #e2e8f0;
    }
    
    /* Responsive */
    @media (max-width: 768px) {
        .info-grid {
            grid-template-columns: 1fr;
        }
        
        #map {
            height: 300px;
        }
        
        .page-header h2 {
            font-size: 1.2rem;
        }
        
        .history-item {
            flex-direction: column;
            align-items: flex-start;
        }
    }
    
    @media (max-width: 480px) {
        .map-card {
            padding: 0.8rem;
        }
        
        .info-card {
            padding: 1rem;
        }
        
        .info-row {
            gap: 0.5rem;
        }
    }
</style>

<div class="tracking-container">
    <div class="page-header">
        <h2>
            <i class="fas fa-map-marker-alt"></i>
            Live Tracking - Job #<?php echo str_pad($job['complaint_id'], 4, '0', STR_PAD_LEFT); ?>
        </h2>
        <?php if ($job['status'] == 'started'): ?>
            <span class="live-badge"><i class="fas fa-circle"></i> LIVE</span>
        <?php else: ?>
            <span class="status-badge status-<?php echo $job['status']; ?>">
                <i class="fas fa-<?php echo $job['status'] == 'assigned' ? 'clock' : 'check'; ?>"></i>
                <?php echo ucfirst($job['status']); ?>
            </span>
        <?php endif; ?>
    </div>
    
    <!-- Map Card -->
    <div class="map-card">
        <div id="map"></div>
        <div class="map-footer">
            <div class="last-update">
                <i class="fas fa-satellite-dish"></i>
                Last updated: <span id="lastUpdateTime">
                    <?php echo $latest ? date('h:i:s A', strtotime($latest['created_at'])) : 'Waiting for signal...'; ?>
                </span>
            </div>
            <button onclick="refreshMap()" class="refresh-btn">
                <i class="fas fa-sync-alt"></i> Refresh
            </button>
        </div>
    </div>
    
    <!-- Info Grid -->
    <div class="info-grid">
        <!-- Contractor Info -->
        <div class="info-card">
            <h3><i class="fas fa-truck"></i> Contractor Details</h3>
            <div class="info-row">
                <i class="fas fa-user"></i>
                <span class="label">Name:</span>
                <span class="value"><?php echo htmlspecialchars($job['contractor_name']); ?></span>
            </div>
            <div class="info-row">
                <i class="fas fa-phone"></i>
                <span class="label">Contact:</span>
                <span class="value"><a href="tel:<?php echo $job['contractor_phone']; ?>"><?php echo $job['contractor_phone']; ?></a></span>
            </div>
            <div class="info-row">
                <i class="fas fa-tag"></i>
                <span class="label">Area:</span>
                <span class="value"><?php echo $job['area_name'] ?? 'Not assigned'; ?></span>
            </div>
            
            <!-- ETA -->
            <?php if ($job['status'] == 'started'): ?>
            <div class="progress-section">
                <div class="progress-label">
                    <span><i class="fas fa-clock"></i> Estimated arrival</span>
                    <span id="etaDisplay" class="eta-badge">
                        <i class="fas fa-hourglass-half"></i> ~<?php echo $eta_minutes; ?> min
                    </span>
                </div>
                <div class="progress-bar">
                    <div class="progress-fill" id="progressBar" style="width: 0%;"></div>
                </div>
            </div>
            <?php endif; ?>
        </div>
        
        <!-- Job Details -->
        <div class="info-card">
            <h3><i class="fas fa-file-alt"></i> Job Details</h3>
            <div class="info-row">
                <i class="fas fa-map-marker-alt"></i>
                <span class="label">Location:</span>
                <span class="value"><?php echo htmlspecialchars($job['location_address']); ?></span>
            </div>
            <div class="info-row">
                <i class="fas fa-calendar"></i>
                <span class="label">Started:</span>
                <span class="value"><?php echo $job['started_at'] ? date('d M Y, h:i A', strtotime($job['started_at'])) : 'Not started'; ?></span>
            </div>
            <div class="info-row">
                <i class="fas fa-align-left"></i>
                <span class="label">Issue:</span>
                <span class="value"><?php echo htmlspecialchars(substr($job['description'], 0, 60)); ?>...</span>
            </div>
            
            <!-- Address Detection -->
            <div class="address-detect" id="addressDetect">
                <i class="fas fa-map-pin"></i>
                <span>Detecting contractor's current location...</span>
                <div class="address-text" id="detectedAddress"></div>
            </div>
        </div>
    </div>
    
    <!-- History Card -->
    <div class="history-card">
        <h3><i class="fas fa-history"></i> Location History</h3>
        <div class="history-list" id="historyList">
            <?php if ($tracking_result && $tracking_result->num_rows > 0): ?>
                <?php while($track = $tracking_result->fetch_assoc()): ?>
                <div class="history-item">
                    <div class="history-location">
                        <i class="fas fa-map-pin"></i>
                        <?php echo $track['latitude']; ?>, <?php echo $track['longitude']; ?>
                    </div>
                    <div class="history-time">
                        <i class="far fa-clock"></i> <?php echo date('h:i:s A', strtotime($track['created_at'])); ?>
                    </div>
                </div>
                <?php endwhile; ?>
            <?php else: ?>
                <div class="empty-history">
                    <i class="fas fa-map-pin fa-2x" style="opacity: 0.3; margin-bottom: 0.5rem; display: block;"></i>
                    No location history available yet
                </div>
            <?php endif; ?>
        </div>
    </div>
    
    <!-- Back Button -->
    <div style="text-align: center; margin-top: 1.5rem;">
        <a href="my-complaints.php" class="btn-back">
            <i class="fas fa-arrow-left"></i> Back to My Complaints
        </a>
    </div>
</div>

<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">

<script>
// Configuration
const jobId = <?php echo $job_id; ?>;
let contractorLat = <?php echo $contractor_lat; ?>;
let contractorLng = <?php echo $contractor_lng; ?>;
const destLat = <?php echo $dest_lat; ?>;
const destLng = <?php echo $dest_lng; ?>;

let map, contractorMarker, destMarker;
let autoRefreshInterval;

// Initialize map
document.addEventListener('DOMContentLoaded', function() {
    initMap();
    startAutoRefresh();
    updateProgress();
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
        html: '<i class="fas fa-truck" style="font-size: 20px; color: #00A651;"></i>',
        iconSize: [40, 40],
        iconAnchor: [20, 20],
        popupAnchor: [0, -20]
    });
    
    // Custom home icon
    const homeIcon = L.divIcon({
        className: 'custom-home-icon',
        html: '<i class="fas fa-home" style="font-size: 20px; color: #EF4444;"></i>',
        iconSize: [40, 40],
        iconAnchor: [20, 20],
        popupAnchor: [0, -20]
    });
    
    contractorMarker = L.marker([contractorLat, contractorLng], { icon: truckIcon }).addTo(map)
        .bindPopup('Contractor: <?php echo addslashes($job['contractor_name']); ?>');
    
    destMarker = L.marker([destLat, destLng], { icon: homeIcon }).addTo(map)
        .bindPopup('Your Location');
    
    const bounds = L.latLngBounds([[contractorLat, contractorLng], [destLat, destLng]]);
    map.fitBounds(bounds, { padding: [50, 50] });
    
    // Reverse geocode initial location
    reverseGeocode(contractorLat, contractorLng);
}

// Reverse geocoding to get address from coordinates
async function reverseGeocode(lat, lng) {
    const addressDetect = document.getElementById('addressDetect');
    const detectedAddress = document.getElementById('detectedAddress');
    
    try {
        // Using OpenStreetMap Nominatim API (free, no API key needed)
        const response = await fetch(`https://nominatim.openstreetmap.org/reverse?format=json&lat=${lat}&lon=${lng}&zoom=18&addressdetails=1`);
        const data = await response.json();
        
        if (data && data.display_name) {
            // Shorten the address
            let shortAddress = data.display_name.split(',')[0];
            if (data.road) shortAddress = data.road;
            if (data.suburb) shortAddress = data.suburb + ', ' + (data.city || '');
            
            detectedAddress.innerHTML = `<i class="fas fa-location-dot"></i> ${shortAddress}`;
            addressDetect.querySelector('span').innerHTML = 'Contractor is currently at:';
        } else {
            detectedAddress.innerHTML = `Lat: ${lat.toFixed(6)}, Lng: ${lng.toFixed(6)}`;
        }
    } catch (error) {
        console.error('Reverse geocoding error:', error);
        detectedAddress.innerHTML = `Lat: ${lat.toFixed(6)}, Lng: ${lng.toFixed(6)}`;
    }
}

// Update contractor location on map
function updateContractorLocation(lat, lng) {
    if (contractorMarker) {
        contractorLat = lat;
        contractorLng = lng;
        contractorMarker.setLatLng([lat, lng]);
        
        // Update bounds
        const bounds = L.latLngBounds([[lat, lng], [destLat, destLng]]);
        map.fitBounds(bounds, { padding: [50, 50] });
        
        // Update progress
        updateProgress();
        
        // Reverse geocode new location
        reverseGeocode(lat, lng);
    }
}

// Calculate and update progress percentage
function updateProgress() {
    const R = 6371;
    const dLat = (destLat - contractorLat) * Math.PI / 180;
    const dLon = (destLng - contractorLng) * Math.PI / 180;
    const a = Math.sin(dLat/2) * Math.sin(dLat/2) +
              Math.cos(contractorLat * Math.PI / 180) * Math.cos(destLat * Math.PI / 180) *
              Math.sin(dLon/2) * Math.sin(dLon/2);
    const c = 2 * Math.atan2(Math.sqrt(a), Math.sqrt(1-a));
    const distance = R * c;
    
    // Estimate total distance (approx 5km typical journey)
    const totalDistance = 5;
    let progress = Math.max(0, Math.min(100, ((totalDistance - distance) / totalDistance) * 100));
    progress = Math.min(95, progress);
    
    const progressBar = document.getElementById('progressBar');
    if (progressBar) {
        progressBar.style.width = progress + '%';
    }
    
    // Update ETA
    const etaMinutes = Math.round(distance / 0.5); // 30 km/h = 0.5 km/min
    const etaDisplay = document.getElementById('etaDisplay');
    if (etaDisplay && etaMinutes <= 30) {
        etaDisplay.innerHTML = `<i class="fas fa-hourglass-half"></i> ~${etaMinutes} min`;
        if (etaMinutes <= 5) {
            etaDisplay.classList.add('warning');
        }
    }
}

// Refresh tracking data from server
async function refreshTracking() {
    try {
        const response = await fetch(`get-tracking.php?job_id=${jobId}&_=${Date.now()}`);
        const data = await response.json();
        
        if (data.success && data.latitude && data.longitude) {
            const newLat = parseFloat(data.latitude);
            const newLng = parseFloat(data.longitude);
            
            // Update if location changed significantly
            if (Math.abs(newLat - contractorLat) > 0.0001 || Math.abs(newLng - contractorLng) > 0.0001) {
                updateContractorLocation(newLat, newLng);
                
                // Add to history
                addToHistory(newLat, newLng, data.timestamp);
            }
            
            // Update last update time
            const lastUpdateSpan = document.getElementById('lastUpdateTime');
            if (lastUpdateSpan && data.timestamp) {
                lastUpdateSpan.innerText = data.timestamp;
            }
        }
    } catch (error) {
        console.error('Error fetching tracking data:', error);
    }
}

// Add location to history list
function addToHistory(lat, lng, timestamp) {
    const historyList = document.getElementById('historyList');
    const emptyState = historyList.querySelector('.empty-history');
    
    if (emptyState) {
        emptyState.remove();
    }
    
    const newItem = document.createElement('div');
    newItem.className = 'history-item';
    newItem.innerHTML = `
        <div class="history-location">
            <i class="fas fa-map-pin"></i>
            ${lat.toFixed(6)}, ${lng.toFixed(6)}
        </div>
        <div class="history-time">
            <i class="far fa-clock"></i> ${timestamp || new Date().toLocaleTimeString()}
        </div>
    `;
    
    historyList.insertBefore(newItem, historyList.firstChild);
    
    // Keep only last 20 items
    while (historyList.children.length > 20) {
        historyList.removeChild(historyList.lastChild);
    }
}

// Manual refresh
function refreshMap() {
    refreshTracking();
}

// Auto refresh every 10 seconds
function startAutoRefresh() {
    if (autoRefreshInterval) clearInterval(autoRefreshInterval);
    autoRefreshInterval = setInterval(refreshTracking, 10000);
}

// Cleanup on page unload
window.addEventListener('beforeunload', function() {
    if (autoRefreshInterval) clearInterval(autoRefreshInterval);
});
</script>

<?php include '../includes/footer.php'; ?>