<?php
session_start();
require_once 'db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'citizen') {
    header("Location: login.php");
    exit();
}

$success = "";
$error = "";
$type = $_GET['type'] ?? 'building';
$scheme_id = $_GET['scheme_id'] ?? null;

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['submit_app'])) {
    $user_id = $_SESSION['user_id'];
    $details = mysqli_real_escape_string($conn, $_POST['details']);
    
    // File Upload Handling
    $target_dir = "uploads/";
    $file_name = time() . "_" . basename($_FILES["document"]["name"]);
    $target_file = $target_dir . $file_name;
    
    if (move_uploaded_file($_FILES["document"]["tmp_name"], $target_file)) {
        if (isset($_POST['scheme_id']) && !empty($_POST['scheme_id'])) {
            // Scheme Application
            $s_id = intval($_POST['scheme_id']);
            $sql = "INSERT INTO scheme_applications (user_id, scheme_id, reason, document_path, status) 
                    VALUES ($user_id, $s_id, '$details', '$target_file', 'pending')";
        } else {
            // General Service Application
            $app_type = $_POST['app_type'];
            $sql = "INSERT INTO applications (user_id, type, details, document_path, status) 
                    VALUES ($user_id, '$app_type', '$details', '$target_file', 'pending')";
        }
        
        if (mysqli_query($conn, $sql)) {
            $success = "Application submitted successfully!";
        } else {
            $error = "Database error: " . mysqli_error($conn);
        }
    } else {
        $error = "File upload failed.";
    }
}

require_once 'includes/header.php';
?>

<div class="container" style="padding-top: 100px;">
    <div class="card form-card" style="max-width: 600px;">
        <h2 style="text-align: center; margin-bottom: 2rem; color: var(--primary);">Service Application</h2>
        
        <?php if ($success): ?>
            <p style="color: #2ecc71; text-align: center; margin-bottom: 1.5rem;"><?php echo $success; ?></p>
            <div style="text-align: center;"><a href="dashboard.php" class="btn btn-primary">Back to Dashboard</a></div>
        <?php else: ?>

            <?php if ($error): ?>
                <p style="color: #e74c3c; text-align: center; margin-bottom: 1rem;"><?php echo $error; ?></p>
            <?php endif; ?>

            <form method="POST" enctype="multipart/form-data">
                <?php if ($scheme_id): ?>
                    <input type="hidden" name="scheme_id" value="<?php echo $scheme_id; ?>">
                    <div class="form-group">
                        <label>Scheme ID</label>
                        <input type="text" class="form-control" value="Applying for Scheme #<?php echo $scheme_id; ?>" disabled>
                    </div>
                <?php else: ?>
                    <div class="form-group">
                        <label>Application Type</label>
                        <select name="app_type" class="form-control">
                            <option value="building" <?php echo ($type == 'building' ? 'selected' : ''); ?>>Building Approval</option>
                            <option value="trade" <?php echo ($type == 'trade' ? 'selected' : ''); ?>>Trade License</option>
                            <option value="water" <?php echo ($type == 'water' ? 'selected' : ''); ?>>Water Connection</option>
                        </select>
                    </div>
                <?php endif; ?>
                
                <div class="form-group">
                    <label>Additional Details / Reason</label>
                    <textarea name="details" class="form-control" style="min-height: 100px;" required></textarea>
                </div>
                <div class="form-group">
                    <label>Supporting Document</label>
                    <input type="file" name="document" class="form-control" required>
                </div>
                <button type="submit" name="submit_app" class="btn btn-primary" style="width: 100%; margin-top: 1rem;">Submit Application</button>
            </form>
        <?php endif; ?>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>
