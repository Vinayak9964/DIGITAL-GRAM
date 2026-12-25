<?php
session_start();
require_once 'db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'citizen') {
    header("Location: login.php");
    exit();
}

$success = "";
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['submit_complaint'])) {
    $user_id = $_SESSION['user_id'];
    $subject = mysqli_real_escape_string($conn, $_POST['subject']);
    $message = mysqli_real_escape_string($conn, $_POST['description']);
    $category = mysqli_real_escape_string($conn, $_POST['category']);
    
    // Handle GPS photo upload
    $gps_photo_path = '';
    if (isset($_FILES['gps_photo']) && $_FILES['gps_photo']['error'] == 0) {
        $allowed_types = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif'];
        $max_size = 5 * 1024 * 1024; // 5MB
        
        if (in_array($_FILES['gps_photo']['type'], $allowed_types) && $_FILES['gps_photo']['size'] <= $max_size) {
            // Create uploads directory if it doesn't exist
            if (!file_exists('uploads/complaints')) {
                mkdir('uploads/complaints', 0777, true);
            }
            
            $filename = 'gps_' . time() . '_' . $user_id . '_' . basename($_FILES['gps_photo']['name']);
            $upload_path = 'uploads/complaints/' . $filename;
            
            if (move_uploaded_file($_FILES['gps_photo']['tmp_name'], $upload_path)) {
                $gps_photo_path = $filename;
            }
        }
    }
    
    // Check if gps_image column exists, add it if it doesn't
    $check_column = mysqli_query($conn, "SHOW COLUMNS FROM complaints LIKE 'gps_image'");
    if (mysqli_num_rows($check_column) == 0) {
        mysqli_query($conn, "ALTER TABLE complaints ADD COLUMN gps_image VARCHAR(255) DEFAULT NULL AFTER message");
    }
    
    $sql = "INSERT INTO complaints (user_id, subject, message, category, gps_image, status) VALUES ($user_id, '$subject', '$message', '$category', '$gps_photo_path', 'pending')";
    if (mysqli_query($conn, $sql)) {
        $success = "Complaint registered successfully! (Ticket #" . mysqli_insert_id($conn) . ")" . ($gps_photo_path ? " with GPS photo" : "");
    }
}

require_once 'includes/header.php';
?>

<style>
    body { background-color: #fdf5e6; }
    .complaint-container {
        max-width: 800px;
        margin: 120px auto 50px;
        background: #fff;
        border-radius: 12px;
        box-shadow: 0 10px 30px rgba(0,0,0,0.1);
        overflow: hidden;
        border-left: 5px solid #e53e3e;
    }
    .c-header { background: #fff5f5; padding: 2rem; border-bottom: 1px solid #fed7d7; }
    .c-header h2 { color: #c53030; display: flex; align-items: center; gap: 1rem; }
    .c-section { padding: 2rem; }
    .form-group label { font-weight: 700; color: #4a5568; margin-bottom: 0.6rem; display: block; }
    .c-submit-btn {
        background: #e53e3e; color: white; padding: 1rem 3rem; font-size: 1.1rem;
        font-weight: 700; border: none; border-radius: 8px; cursor: pointer; display: block;
        width: 100%; transition: all 0.3s;
    }
    .c-submit-btn:hover { background: #c53030; }
</style>

<div class="container">
    <div class="complaint-container">
        <div class="c-header">
            <h2><i class="fa-solid fa-bullhorn"></i> Submit a Grievance</h2>
            <p style="margin: 0; color: #718096;">We are here to help. Please provide details about the issue you are facing.</p>
        </div>
        
        <div class="c-section">
            <?php if ($success): ?>
                <div style="text-align: center; padding: 2rem;">
                    <div style="color: #2ecc71; font-size: 4rem; margin-bottom: 1rem;"><i class="fa-solid fa-check-to-slot"></i></div>
                    <h3 style="color: #2ecc71; margin-bottom: 2rem;"><?php echo $success; ?></h3>
                    <div style="display: flex; gap: 1rem; justify-content: center;">
                        <a href="services.php" class="btn btn-outline">Back to Services</a>
                        <a href="track_status.php" class="btn btn-primary">Track My Complaints</a>
                    </div>
                </div>
            <?php else: ?>
                <form method="POST" enctype="multipart/form-data">
                    <div class="form-row" style="display: grid; grid-template-columns: 1fr 1fr; gap: 1.5rem;">
                        <div class="form-group">
                            <label>Grievance Category</label>
                            <select name="category" class="form-control" required>
                                <option value="road">Road & Potholes</option>
                                <option value="water">Water Supply Issues</option>
                                <option value="electricity">Street Lights / Electricity</option>
                                <option value="sanitation">Sanitation & Garbage</option>
                                <option value="other">Other Issues</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label>Subject / Brief Summary</label>
                            <input type="text" name="subject" class="form-control" placeholder="Short description" required>
                        </div>
                    </div>
                    <div class="form-group" style="margin-top: 1.5rem;">
                        <label>Detailed Description</label>
                        <textarea name="description" class="form-control" style="min-height: 180px;" placeholder="Please describe the issue in detail, including the exact location..." required></textarea>
                    </div>
                    <div class="form-group" style="margin-top: 1.5rem;">
                        <label><i class="fa-solid fa-camera"></i> Upload GPS Photo (Optional)</label>
                        <input type="file" name="gps_photo" class="form-control" accept="image/*" style="border: 2px dashed #cbd5e0; padding: 1rem; background: #f8fafc;">
                        <small style="color: #718096; font-size: 0.85rem; display: block; margin-top: 0.5rem;">
                            Upload a photo with GPS location data. This helps us locate the issue faster. Supported formats: JPG, PNG, GIF (Max 5MB)
                        </small>
                    </div>
                    <div style="background: #fffaf0; padding: 1rem; border-radius: 8px; margin: 1.5rem 0; border: 1px dashed #f6ad55;">
                        <p style="font-size: 0.9rem; color: #744210; margin: 0;">
                            <strong>Note:</strong> Anonymous complaints are not entertained. Your contact details will be used for verification and status updates.
                        </p>
                    </div>
                    <button type="submit" name="submit_complaint" class="c-submit-btn">Register Complaint</button>
                </form>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>
