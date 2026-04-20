<?php
require_once '../config/database.php';
$title = "Report Complaint";
include '../includes/header.php';

// Function to get coordinates from address using OpenStreetMap Nominatim
function getCoordinatesFromAddress($address, $postcode, $state) {
    $full_address = $address . ', ' . $postcode . ', ' . $state . ', Malaysia';
    $encoded_address = urlencode($full_address);
    $url = "https://nominatim.openstreetmap.org/search?format=json&q={$encoded_address}&limit=1";
    
    // Use cURL
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_USERAGENT, 'CleanTrack/1.0');
    curl_setopt($ch, CURLOPT_TIMEOUT, 10);
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    
    if ($httpCode == 200 && $response) {
        $data = json_decode($response, true);
        if (!empty($data) && isset($data[0]['lat'])) {
            return [
                'latitude' => floatval($data[0]['lat']),
                'longitude' => floatval($data[0]['lon'])
            ];
        }
    }
    
    return ['latitude' => null, 'longitude' => null];
}

// Check if form submitted
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $location_address = mysqli_real_escape_string($conn, $_POST['location_address']);
    $postcode = mysqli_real_escape_string($conn, $_POST['postcode']);
    $state = mysqli_real_escape_string($conn, $_POST['state']);
    $description = mysqli_real_escape_string($conn, $_POST['description']);
    $area_id = !empty($_POST['area_id']) ? intval($_POST['area_id']) : 'NULL';
    $waste_type = $_POST['waste_type'];
    
    // Generate complaint number
    $complaint_no = 'CMP' . date('Ymd') . rand(100, 999);
    
    // Get coordinates from address
    $coordinates = getCoordinatesFromAddress($location_address, $postcode, $state);
    $latitude = $coordinates['latitude'] !== null ? $coordinates['latitude'] : 'NULL';
    $longitude = $coordinates['longitude'] !== null ? $coordinates['longitude'] : 'NULL';
    
    // Handle image upload - REQUIRED
    $image_url = 'NULL';
    $upload_error = false;
    
    if (isset($_FILES['image']) && $_FILES['image']['error'] == 0) {
        $target_dir = "../uploads/complaints/";
        if (!file_exists($target_dir)) {
            mkdir($target_dir, 0777, true);
        }
        
        // Check file size (max 5MB)
        if ($_FILES['image']['size'] > 5 * 1024 * 1024) {
            $error = "Image size must be less than 5MB";
            $upload_error = true;
        }
        
        // Check file type
        $allowed_types = ['image/jpeg', 'image/png', 'image/jpg', 'image/gif'];
        if (!in_array($_FILES['image']['type'], $allowed_types)) {
            $error = "Only JPG, PNG, GIF files are allowed";
            $upload_error = true;
        }
        
        if (!$upload_error) {
            $image_name = time() . '_' . preg_replace('/[^a-zA-Z0-9._-]/', '', basename($_FILES['image']['name']));
            $target_file = $target_dir . $image_name;
            
            if (move_uploaded_file($_FILES['image']['tmp_name'], $target_file)) {
                $image_url = "'" . $image_name . "'";
            } else {
                $error = "Failed to upload image. Please try again.";
                $upload_error = true;
            }
        }
    } else {
        // Image is REQUIRED
        $error = "Please upload a photo of the issue. Photos help us process your complaint faster!";
        $upload_error = true;
    }
    
    // Insert complaint if no upload error
    if (!$upload_error) {
        $insert_query = "INSERT INTO complaints (complaint_no, resident_id, area_id, location_address, postcode, state, description, waste_type, image_url, latitude, longitude, status, created_at) 
                         VALUES ('$complaint_no', $user_id, $area_id, '$location_address', '$postcode', '$state', '$description', '$waste_type', $image_url, $latitude, $longitude, 'pending', NOW())";
        
        if ($conn->query($insert_query)) {
            $complaint_id = $conn->insert_id;
            
            // Create notification for admin
            $notify_query = "INSERT INTO notifications (user_id, title, message, type, created_at) 
                             SELECT id, 'New Complaint', 'New complaint filed by $user_name from $postcode, $state', 'complaint', NOW()
                             FROM users WHERE user_type = 'admin'";
            $conn->query($notify_query);
            
            // Simple success message
            $_SESSION['success'] = "Complaint submitted successfully! Your complaint number: <strong>$complaint_no</strong>";
            
            echo '<script>window.location.href = "my-complaints.php";</script>';
            exit();
        } else {
            $error = "Database error: " . $conn->error;
        }
    }
}

// Get districts first (group by district)
$districts_query = "SELECT DISTINCT district FROM areas WHERE state = 'Pahang' ORDER BY district";
$districts_result = $conn->query($districts_query);

// Get areas for dropdown (will be filtered by JS)
$areas_query = "SELECT id, area_name, district FROM areas WHERE state = 'Pahang' ORDER BY district, area_name";
$areas_result = $conn->query($areas_query);

// Store areas in array for JavaScript
$areas_array = [];
if ($areas_result && $areas_result->num_rows > 0) {
    while($area = $areas_result->fetch_assoc()) {
        $areas_array[] = $area;
    }
}
?>

<style>
    /* ============================================ */
    /* REPORT PAGE - CONSISTENT WITH DASHBOARD */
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

    .report-container {
        max-width: 800px;
        margin: 0 auto;
    }
    
    .report-header {
        text-align: center;
        margin-bottom: 2rem;
    }
    
    .report-header h2 {
        font-size: 1.8rem;
        font-weight: 700;
        color: var(--alam-text);
        margin-bottom: 0.5rem;
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 10px;
    }
    
    .report-header h2 i {
        color: var(--alam-green);
        font-size: 2rem;
    }
    
    .report-header p {
        color: var(--alam-text-light);
        font-size: 0.95rem;
    }
    
    .form-card {
        background: white;
        border-radius: 24px;
        padding: 2rem;
        box-shadow: var(--alam-shadow);
        border: 1px solid var(--alam-border);
    }
    
    .form-group {
        margin-bottom: 1.5rem;
    }
    
    .form-group label {
        display: block;
        margin-bottom: 0.5rem;
        color: var(--alam-text);
        font-weight: 600;
        font-size: 0.9rem;
    }
    
    .form-group label .required {
        color: #EF4444;
        margin-left: 3px;
    }
    
    .form-group label i {
        color: var(--alam-green);
        margin-right: 8px;
        width: 20px;
    }
    
    .form-group input,
    .form-group select,
    .form-group textarea {
        width: 100%;
        padding: 0.8rem 1rem;
        border: 1.5px solid var(--alam-border);
        border-radius: 12px;
        font-size: 0.95rem;
        transition: all 0.2s;
        font-family: inherit;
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
    
    .form-row {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 1.5rem;
    }
    
    /* Waste Type - Simple horizontal buttons */
    .waste-type-grid {
        display: flex;
        flex-wrap: wrap;
        gap: 0.8rem;
    }
    
    .waste-type-option {
        background: #fafbfc;
        border: 1.5px solid var(--alam-border);
        border-radius: 40px;
        padding: 0.6rem 1.2rem;
        cursor: pointer;
        transition: all 0.2s;
        flex: 0 0 auto;
    }
    
    .waste-type-option:hover {
        border-color: var(--alam-green);
        background: var(--alam-green-soft);
        transform: translateY(-2px);
    }
    
    .waste-type-option.selected {
        border-color: var(--alam-green);
        background: var(--alam-green-soft);
    }
    
    .waste-type-option input {
        display: none;
    }
    
    .waste-type-name {
        font-weight: 500;
        color: var(--alam-text);
        font-size: 0.85rem;
    }
    
    /* Image Upload */
    .upload-area {
        border: 2px dashed var(--alam-border);
        border-radius: 16px;
        padding: 1.5rem;
        text-align: center;
        cursor: pointer;
        transition: all 0.2s;
        background: #fafbfc;
    }
    
    .upload-area:hover {
        border-color: var(--alam-green);
        background: var(--alam-green-soft);
    }
    
    .upload-area i {
        font-size: 2rem;
        color: var(--alam-text-light);
        margin-bottom: 0.5rem;
    }
    
    .upload-area p {
        color: var(--alam-text-light);
        font-size: 0.85rem;
        margin: 0;
    }
    
    .upload-area .file-name {
        font-size: 0.8rem;
        color: var(--alam-green);
        margin-top: 0.5rem;
        font-weight: 500;
    }
    
    .image-preview {
        margin-top: 1rem;
        display: none;
        text-align: center;
    }
    
    .image-preview img {
        max-width: 100%;
        max-height: 200px;
        border-radius: 12px;
        box-shadow: 0 2px 8px rgba(0,0,0,0.1);
    }
    
    .remove-image {
        background: #EF4444;
        color: white;
        border: none;
        padding: 0.3rem 1rem;
        border-radius: 30px;
        font-size: 0.7rem;
        cursor: pointer;
        margin-top: 0.5rem;
    }
    
    .remove-image:hover {
        background: #DC2626;
    }
    
    .btn-submit {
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
    }
    
    .btn-submit:hover {
        background: var(--alam-green-dark);
        transform: translateY(-2px);
        box-shadow: 0 5px 20px rgba(0,166,81,0.3);
    }
    
    .btn-submit:disabled {
        background: #94a3b8;
        cursor: not-allowed;
        transform: none;
    }
    
    .info-box {
        background: #F0FDF4;
        border-radius: 12px;
        padding: 1rem;
        margin-top: 1rem;
        display: flex;
        align-items: flex-start;
        gap: 10px;
        border: 1px solid #DCFCE7;
    }
    
    .info-box i {
        color: var(--alam-green);
        font-size: 1.2rem;
    }
    
    .info-box p {
        font-size: 0.8rem;
        color: var(--alam-text);
        margin: 0;
    }
    
    .info-box p strong {
        color: var(--alam-green);
    }
    
    .alert-success {
        background: #D1FAE5;
        color: #059669;
        padding: 1rem;
        border-radius: 12px;
        margin-bottom: 1.5rem;
        border-left: 4px solid #10B981;
        display: flex;
        align-items: center;
        gap: 10px;
    }
    
    .alert-error {
        background: #FEE2E2;
        color: #DC2626;
        padding: 1rem;
        border-radius: 12px;
        margin-bottom: 1.5rem;
        border-left: 4px solid #EF4444;
        display: flex;
        align-items: center;
        gap: 10px;
    }
    
    @media (max-width: 768px) {
        .form-card {
            padding: 1.5rem;
        }
        
        .form-row {
            grid-template-columns: 1fr;
            gap: 1rem;
        }
        
        .report-header h2 {
            font-size: 1.4rem;
        }
    }
    
    @media (max-width: 480px) {
        .form-card {
            padding: 1rem;
        }
        
        .waste-type-option {
            padding: 0.5rem 1rem;
        }
        
        .waste-type-name {
            font-size: 0.75rem;
        }
    }
</style>

<div class="report-container">
    <div class="report-header">
        <h2>
            <i class="fas fa-exclamation-triangle"></i>
            Report Waste Collection Issue
        </h2>
        <p>Help us improve our service by reporting any issues in your area</p>
    </div>
    
    <div class="form-card">
        <?php if (isset($error)): ?>
            <div class="alert-error">
                <i class="fas fa-exclamation-circle"></i>
                <?php echo $error; ?>
            </div>
        <?php endif; ?>
        
        <?php if (isset($_SESSION['success'])): ?>
            <div class="alert-success">
                <i class="fas fa-check-circle"></i>
                <?php echo $_SESSION['success']; unset($_SESSION['success']); ?>
            </div>
        <?php endif; ?>
        
        <form method="POST" action="" enctype="multipart/form-data" id="complaintForm">
            <!-- Location Address -->
            <div class="form-group">
                <label>
                    <i class="fas fa-map-marker-alt"></i>
                    Street Address <span class="required">*</span>
                </label>
                <input type="text" name="location_address" 
                       placeholder="e.g., No 24, Jalan Sultan Abu Bakar" 
                       value="<?php echo isset($_POST['location_address']) ? htmlspecialchars($_POST['location_address']) : ''; ?>" 
                       required>
            </div>
            
            <!-- Postcode and State -->
            <div class="form-row">
                <div class="form-group">
                    <label>
                        <i class="fas fa-mail-bulk"></i>
                        Postcode <span class="required">*</span>
                    </label>
                    <input type="text" name="postcode" 
                           placeholder="e.g., 26600" 
                           maxlength="5" 
                           pattern="[0-9]{5}"
                           title="Please enter 5-digit postcode"
                           value="<?php echo isset($_POST['postcode']) ? htmlspecialchars($_POST['postcode']) : ''; ?>" 
                           required>
                </div>
                
                <div class="form-group">
                    <label>
                        <i class="fas fa-map"></i>
                        State <span class="required">*</span>
                    </label>
                    <select name="state" required>
                        <option value="">Select State</option>
                        <option value="Pahang" <?php echo (isset($_POST['state']) && $_POST['state'] == 'Pahang') ? 'selected' : ''; ?>>Pahang</option>
                        <option value="Selangor" <?php echo (isset($_POST['state']) && $_POST['state'] == 'Selangor') ? 'selected' : ''; ?>>Selangor</option>
                        <option value="Johor" <?php echo (isset($_POST['state']) && $_POST['state'] == 'Johor') ? 'selected' : ''; ?>>Johor</option>
                        <option value="Kuala Lumpur" <?php echo (isset($_POST['state']) && $_POST['state'] == 'Kuala Lumpur') ? 'selected' : ''; ?>>Kuala Lumpur</option>
                        <option value="Penang" <?php echo (isset($_POST['state']) && $_POST['state'] == 'Penang') ? 'selected' : ''; ?>>Penang</option>
                        <option value="Perak" <?php echo (isset($_POST['state']) && $_POST['state'] == 'Perak') ? 'selected' : ''; ?>>Perak</option>
                        <option value="Kedah" <?php echo (isset($_POST['state']) && $_POST['state'] == 'Kedah') ? 'selected' : ''; ?>>Kedah</option>
                        <option value="Negeri Sembilan" <?php echo (isset($_POST['state']) && $_POST['state'] == 'Negeri Sembilan') ? 'selected' : ''; ?>>Negeri Sembilan</option>
                        <option value="Melaka" <?php echo (isset($_POST['state']) && $_POST['state'] == 'Melaka') ? 'selected' : ''; ?>>Melaka</option>
                        <option value="Terengganu" <?php echo (isset($_POST['state']) && $_POST['state'] == 'Terengganu') ? 'selected' : ''; ?>>Terengganu</option>
                        <option value="Kelantan" <?php echo (isset($_POST['state']) && $_POST['state'] == 'Kelantan') ? 'selected' : ''; ?>>Kelantan</option>
                        <option value="Sabah" <?php echo (isset($_POST['state']) && $_POST['state'] == 'Sabah') ? 'selected' : ''; ?>>Sabah</option>
                        <option value="Sarawak" <?php echo (isset($_POST['state']) && $_POST['state'] == 'Sarawak') ? 'selected' : ''; ?>>Sarawak</option>
                    </select>
                </div>
            </div>
            
            <!-- District and Area -->
            <div class="form-row">
                <div class="form-group">
                    <label>
                        <i class="fas fa-city"></i>
                        District <span class="required">*</span>
                    </label>
                    <select id="districtSelect" required>
                        <option value="">Select District</option>
                        <?php 
                        if ($districts_result && $districts_result->num_rows > 0) {
                            $districts_result->data_seek(0);
                            while($district = $districts_result->fetch_assoc()): 
                        ?>
                            <option value="<?php echo htmlspecialchars($district['district']); ?>">
                                <?php echo htmlspecialchars($district['district']); ?>
                            </option>
                        <?php 
                            endwhile;
                        } 
                        ?>
                    </select>
                </div>
                
                <div class="form-group">
                    <label>
                        <i class="fas fa-tag"></i>
                        Area <span class="required">*</span>
                    </label>
                    <select name="area_id" id="areaSelect" required disabled>
                        <option value="">Select District first</option>
                    </select>
                </div>
            </div>
            
            <!-- Waste Type -->
            <div class="form-group">
                <label>
                    <i class="fas fa-trash-alt"></i>
                    Waste Type <span class="required">*</span>
                </label>
                <div class="waste-type-grid">
                    <div class="waste-type-option <?php echo (!isset($_POST['waste_type']) || $_POST['waste_type'] == 'household') ? 'selected' : ''; ?>">
                        <input type="radio" name="waste_type" value="household" 
                               <?php echo (!isset($_POST['waste_type']) || $_POST['waste_type'] == 'household') ? 'checked' : ''; ?>>
                        <span class="waste-type-name">🏠 Household Waste</span>
                    </div>
                    <div class="waste-type-option <?php echo (isset($_POST['waste_type']) && $_POST['waste_type'] == 'bulky') ? 'selected' : ''; ?>">
                        <input type="radio" name="waste_type" value="bulky"
                               <?php echo (isset($_POST['waste_type']) && $_POST['waste_type'] == 'bulky') ? 'checked' : ''; ?>>
                        <span class="waste-type-name">🛋️ Bulky Waste</span>
                    </div>
                    <div class="waste-type-option <?php echo (isset($_POST['waste_type']) && $_POST['waste_type'] == 'garden') ? 'selected' : ''; ?>">
                        <input type="radio" name="waste_type" value="garden"
                               <?php echo (isset($_POST['waste_type']) && $_POST['waste_type'] == 'garden') ? 'checked' : ''; ?>>
                        <span class="waste-type-name">🌿 Garden Waste</span>
                    </div>
                    <div class="waste-type-option <?php echo (isset($_POST['waste_type']) && $_POST['waste_type'] == 'recyclable') ? 'selected' : ''; ?>">
                        <input type="radio" name="waste_type" value="recyclable"
                               <?php echo (isset($_POST['waste_type']) && $_POST['waste_type'] == 'recyclable') ? 'checked' : ''; ?>>
                        <span class="waste-type-name">♻️ Recyclable</span>
                    </div>
                    <div class="waste-type-option <?php echo (isset($_POST['waste_type']) && $_POST['waste_type'] == 'others') ? 'selected' : ''; ?>">
                        <input type="radio" name="waste_type" value="others"
                               <?php echo (isset($_POST['waste_type']) && $_POST['waste_type'] == 'others') ? 'checked' : ''; ?>>
                        <span class="waste-type-name">📦 Others</span>
                    </div>
                </div>
            </div>
            
            <!-- Description -->
            <div class="form-group">
                <label>
                    <i class="fas fa-pencil-alt"></i>
                    Description <span class="required">*</span>
                </label>
                <textarea name="description" rows="4" 
                          placeholder="Please describe the issue in detail..." 
                          required><?php echo isset($_POST['description']) ? htmlspecialchars($_POST['description']) : ''; ?></textarea>
            </div>
            
            <!-- Photo Upload - REQUIRED -->
            <div class="form-group">
                <label>
                    <i class="fas fa-camera"></i>
                    Upload Photo <span class="required" style="color: #EF4444;">* Required</span>
                </label>
                <div class="upload-area" id="uploadArea">
                    <i class="fas fa-cloud-upload-alt"></i>
                    <p>Click or drag & drop to upload photo</p>
                    <p style="font-size: 0.7rem;">JPG, PNG, GIF (Max 5MB)</p>
                    <div class="file-name" id="fileName"></div>
                </div>
                <input type="file" name="image" id="imageInput" accept="image/*" style="display: none;" required>
                <div class="image-preview" id="imagePreview">
                    <img src="" alt="Preview">
                    <button type="button" class="remove-image" id="removeImage">Remove Photo</button>
                </div>
            </div>
            
            <!-- Info Box -->
            <div class="info-box">
                <i class="fas fa-lightbulb"></i>
                <p>
                    <strong>Why do we need a photo?</strong> Photos help us understand the issue better and process your complaint <strong>2x faster</strong>.
                </p>
            </div>
            
            <!-- Submit Button -->
            <div class="form-group" style="margin-top: 1.5rem;">
                <button type="submit" class="btn-submit" id="submitBtn">
                    <i class="fas fa-paper-plane"></i>
                    Submit Complaint
                </button>
            </div>
            
            <div class="info-box" style="background: #F8FAFC; border-color: #E2E8F0;">
                <i class="fas fa-clock"></i>
                <p>Your complaint will be processed within <strong>24-48 hours</strong>. You will receive updates via email and notification.</p>
            </div>
        </form>
    </div>
</div>

<script>
// Store areas data from PHP
const areasData = <?php echo json_encode($areas_array); ?>;

// Waste type selection
document.querySelectorAll('.waste-type-option').forEach(option => {
    option.addEventListener('click', function() {
        document.querySelectorAll('.waste-type-option').forEach(opt => {
            opt.classList.remove('selected');
        });
        this.classList.add('selected');
        this.querySelector('input').checked = true;
    });
});

// District and Area filtering
const districtSelect = document.getElementById('districtSelect');
const areaSelect = document.getElementById('areaSelect');

districtSelect.addEventListener('change', function() {
    const selectedDistrict = this.value;
    
    if (selectedDistrict === '') {
        areaSelect.disabled = true;
        areaSelect.innerHTML = '<option value="">Select District first</option>';
        return;
    }
    
    // Filter areas by district
    const filteredAreas = areasData.filter(area => area.district === selectedDistrict);
    
    // Populate area dropdown
    areaSelect.disabled = false;
    areaSelect.innerHTML = '<option value="">Select Area</option>';
    
    filteredAreas.forEach(area => {
        const option = document.createElement('option');
        option.value = area.id;
        option.textContent = area.area_name;
        areaSelect.appendChild(option);
    });
});

// Image upload handling - REQUIRED
const uploadArea = document.getElementById('uploadArea');
const imageInput = document.getElementById('imageInput');
const imagePreview = document.getElementById('imagePreview');
const fileName = document.getElementById('fileName');
const removeBtn = document.getElementById('removeImage');

uploadArea.addEventListener('click', () => {
    imageInput.click();
});

// Drag & drop
uploadArea.addEventListener('dragover', (e) => {
    e.preventDefault();
    uploadArea.style.borderColor = '#00A651';
    uploadArea.style.background = '#E8F5E9';
});

uploadArea.addEventListener('dragleave', (e) => {
    e.preventDefault();
    uploadArea.style.borderColor = '#e2e8f0';
    uploadArea.style.background = '#fafbfc';
});

uploadArea.addEventListener('drop', (e) => {
    e.preventDefault();
    uploadArea.style.borderColor = '#e2e8f0';
    uploadArea.style.background = '#fafbfc';
    
    const file = e.dataTransfer.files[0];
    if (file && file.type.startsWith('image/')) {
        handleImageFile(file);
    } else {
        alert('Please upload an image file (JPG, PNG, GIF)');
    }
});

imageInput.addEventListener('change', function(e) {
    if (this.files && this.files[0]) {
        handleImageFile(this.files[0]);
    }
});

function handleImageFile(file) {
    // Check file size (max 5MB)
    if (file.size > 5 * 1024 * 1024) {
        alert('Image size must be less than 5MB');
        imageInput.value = '';
        return;
    }
    
    // Check file type
    if (!file.type.startsWith('image/')) {
        alert('Please upload an image file (JPG, PNG, GIF)');
        imageInput.value = '';
        return;
    }
    
    fileName.textContent = file.name;
    uploadArea.classList.add('has-file');
    
    const reader = new FileReader();
    reader.onload = function(e) {
        imagePreview.style.display = 'block';
        imagePreview.querySelector('img').src = e.target.result;
        uploadArea.style.display = 'none';
    }
    reader.readAsDataURL(file);
    
    // Mark as valid - remove required attribute after file is selected
    imageInput.removeAttribute('required');
}

removeBtn.addEventListener('click', function() {
    imageInput.value = '';
    imagePreview.style.display = 'none';
    uploadArea.style.display = 'block';
    uploadArea.classList.remove('has-file');
    fileName.textContent = '';
    imageInput.setAttribute('required', 'required');
});

// Form submission validation
document.getElementById('complaintForm').addEventListener('submit', function(e) {
    const btn = document.getElementById('submitBtn');
    
    // Check if image is uploaded
    if (!imageInput.files || imageInput.files.length === 0) {
        e.preventDefault();
        alert('Please upload a photo of the issue. Photos help us process your complaint faster!');
        return false;
    }
    
    btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Submitting...';
    btn.disabled = true;
});

// Active menu highlighting
document.addEventListener('DOMContentLoaded', function() {
    const currentPage = 'report.php';
    const menuLinks = document.querySelectorAll('.header-menu a');
    menuLinks.forEach(link => {
        if (link.getAttribute('href') === currentPage) {
            link.classList.add('active');
        }
    });
});
</script>

<?php include '../includes/footer.php'; ?>