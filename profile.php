<?php
session_start();
require_once 'db.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$uid = $_SESSION['user_id'];
$message = "";
$messageType = "";

// Handle Profile Update
if (isset($_POST['update_profile'])) {
    $name = mysqli_real_escape_string($conn, $_POST['name']);
    $email = mysqli_real_escape_string($conn, $_POST['email']);
    $phone = mysqli_real_escape_string($conn, $_POST['phone']);
    $address = mysqli_real_escape_string($conn, $_POST['address']);
    $aadhar = mysqli_real_escape_string($conn, $_POST['aadhar_number']);
    $district = mysqli_real_escape_string($conn, $_POST['district']);
    $panchayat = mysqli_real_escape_string($conn, $_POST['panchayat']);
    $ward = mysqli_real_escape_string($conn, $_POST['ward']);

    // Check if location columns exist, add them if they don't
    $check_columns = mysqli_query($conn, "SHOW COLUMNS FROM users LIKE 'district'");
    if (mysqli_num_rows($check_columns) == 0) {
        // Add location columns if they don't exist
        mysqli_query($conn, "ALTER TABLE users ADD COLUMN district VARCHAR(100) AFTER address");
        mysqli_query($conn, "ALTER TABLE users ADD COLUMN panchayat VARCHAR(100) AFTER district");
        mysqli_query($conn, "ALTER TABLE users ADD COLUMN ward VARCHAR(50) AFTER panchayat");
    }

    $update_query = "UPDATE users SET 
                    name = '$name', 
                    email = '$email', 
                    phone = '$phone', 
                    address = '$address', 
                    aadhar_number = '$aadhar',
                    district = '$district',
                    panchayat = '$panchayat',
                    ward = '$ward'
                    WHERE user_id = '$uid'";

    if (mysqli_query($conn, $update_query)) {
        $message = "Profile updated successfully!";
        $messageType = "success";
    } else {
        $message = "Error updating profile: " . mysqli_error($conn);
        $messageType = "error";
    }
}

// Handle Photo Upload
if (isset($_FILES['profile_photo']) && $_FILES['profile_photo']['error'] == 0) {
    $allowed = ['jpg', 'jpeg', 'png', 'gif'];
    $filename = $_FILES['profile_photo']['name'];
    $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
    
    if (in_array($ext, $allowed)) {
        $new_name = "profile_" . $uid . "." . $ext;
        $target = "uploads/profiles/" . $new_name;
        
        if (move_uploaded_file($_FILES['profile_photo']['tmp_name'], $target)) {
            mysqli_query($conn, "UPDATE users SET profile_photo = '$new_name' WHERE user_id = '$uid'");
            $message = "Photo uploaded successfully!";
            $messageType = "success";
        } else {
            $message = "Failed to upload photo.";
            $messageType = "error";
        }
    } else {
        $message = "Invalid file type.";
        $messageType = "error";
    }
}

// Fetch Latest User Data
$res = mysqli_query($conn, "SELECT * FROM users WHERE user_id = '$uid'");
$user = mysqli_fetch_assoc($res);
$role = $user['role'];
$dashboard_link = ($role === 'admin') ? 'admin_dashboard.php' : (($role === 'employee') ? 'employee_dashboard.php' : 'citizen_dashboard.php');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Profile | DGPMS</title>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="css/dashboard.css">
    <style>
        .profile-container {
            max-width: 900px;
            margin: 0 auto;
        }
        .profile-header-card {
            background: linear-gradient(135deg, var(--primary-blue), #0062cc);
            color: white;
            padding: 3rem 2rem;
            border-radius: 20px;
            margin-bottom: 2rem;
            display: flex;
            align-items: center;
            gap: 2rem;
            position: relative;
            overflow: hidden;
        }
        .profile-header-card::after {
            content: '';
            position: absolute;
            right: -50px;
            bottom: -50px;
            width: 200px;
            height: 200px;
            background: rgba(255,255,255,0.1);
            border-radius: 50%;
        }
        .profile-img-container {
            position: relative;
            width: 120px;
            height: 120px;
        }
        .profile-img-container img {
            width: 120px;
            height: 120px;
            border-radius: 50%;
            border: 4px solid rgba(255,255,255,0.3);
            object-fit: cover;
        }
        .upload-btn {
            position: absolute;
            bottom: 0;
            right: 0;
            background: white;
            color: var(--primary-blue);
            width: 35px;
            height: 35px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
        }
        .form-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 1.5rem;
        }
        .form-group {
            margin-bottom: 1.25rem;
        }
        .form-group label {
            display: block;
            margin-bottom: 0.5rem;
            font-weight: 600;
            font-size: 0.9rem;
            color: var(--text-main);
        }
        .form-group input, .form-group textarea, .form-group select {
            width: 100%;
            padding: 0.75rem 1rem;
            border: 1px solid #e2e8f0;
            border-radius: 10px;
            font-size: 0.95rem;
            transition: var(--transition);
        }
        .form-group input:focus {
            outline: none;
            border-color: var(--primary-blue);
            box-shadow: 0 0 0 3px rgba(0, 74, 153, 0.1);
        }
        .btn-save {
            background: var(--primary-blue);
            color: white;
            padding: 0.8rem 2rem;
            border: none;
            border-radius: 10px;
            font-weight: 700;
            cursor: pointer;
            transition: var(--transition);
        }
        .btn-save:hover {
            opacity: 0.9;
            transform: translateY(-2px);
        }
        .alert {
            padding: 1rem;
            border-radius: 10px;
            margin-bottom: 1.5rem;
            font-weight: 500;
        }
        .alert-success { background: #c6f6d5; color: #22543d; border-left: 5px solid #48bb78; }
        .alert-error { background: #fed7d7; color: #822727; border-left: 5px solid #f56565; }
        
        @media (max-width: 768px) {
            .form-grid { grid-template-columns: 1fr; }
            .profile-header-card { flex-direction: column; text-align: center; }
        }
    </style>
</head>
<body class="dashboard-body">

    <!-- Sidebar (Same as Dashboard for consistency) -->
    <aside class="sidebar">
        <div class="sidebar-header">
            <img src="img/logo.png" alt="Logo">
            <h2>DGPMS</h2>
        </div>
        <nav class="sidebar-nav">
            <ul>
                <li><a href="<?php echo $dashboard_link; ?>" class="nav-link"><i class="fa-solid fa-house"></i> <span>Dashboard</span></a></li>
                <?php if ($role === 'citizen'): ?>
                <li><a href="services.php" class="nav-link"><i class="fa-solid fa-gear"></i> <span>Digital Services</span></a></li>
                <li><a href="track_status.php" class="nav-link"><i class="fa-solid fa-magnifying-glass-location"></i> <span>Track Status</span></a></li>
                <li><a href="complaint.php" class="nav-link"><i class="fa-solid fa-comment-dots"></i> <span>My Complaints</span></a></li>
                <?php endif; ?>
                <li><a href="profile.php" class="nav-link active"><i class="fa-solid fa-user-gear"></i> <span>My Profile</span></a></li>
            </ul>
        </nav>
        <div style="padding: 2rem;">
            <a href="logout.php" class="nav-link" style="color: #e53e3e;"><i class="fa-solid fa-right-from-bracket"></i> <span>Logout</span></a>
        </div>
    </aside>

    <!-- Main Content -->
    <main class="main-content">
        <!-- Top Bar -->
        <header class="topbar">
            <div class="search-bar">
                <i class="fa-solid fa-magnifying-glass"></i>
                <input type="text" placeholder="Search...">
            </div>
            <div class="topbar-right">
                <div class="user-profile">
                    <img src="<?php echo $user['profile_photo'] ? 'uploads/profiles/'.$user['profile_photo'] : 'https://ui-avatars.com/api/?name='.urlencode($user['name']).'&background=004a99&color=fff'; ?>" alt="User">
                    <span style="font-weight: 700;"><?php echo htmlspecialchars($user['name']); ?></span>
                </div>
            </div>
        </header>

        <div class="dashboard-container">
            <div class="profile-container">
                <?php if ($message): ?>
                    <div class="alert alert-<?php echo $messageType; ?>"><?php echo $message; ?></div>
                <?php endif; ?>

                <div class="profile-header-card">
                    <div class="profile-img-container">
                        <img src="<?php echo $user['profile_photo'] ? 'uploads/profiles/'.$user['profile_photo'] : 'https://ui-avatars.com/api/?name='.urlencode($user['name']).'&background=fff&color=004a99'; ?>" alt="Profile">
                        <label for="photo-upload" class="upload-btn">
                            <i class="fa-solid fa-camera"></i>
                        </label>
                        <form action="" method="POST" enctype="multipart/form-data" id="photo-form">
                            <input type="file" name="profile_photo" id="photo-upload" style="display:none" onchange="document.getElementById('photo-form').submit()">
                        </form>
                    </div>
                    <div>
                        <h1 style="font-size: 2rem; margin-bottom: 0.5rem;"><?php echo htmlspecialchars($user['name']); ?></h1>
                        <p style="opacity: 0.9;"><?php echo ucfirst($user['role']); ?> • Resident of <?php echo htmlspecialchars($user['panchayat'] ?? 'Gram Panchayat'); ?></p>
                    </div>
                </div>

                <div class="widget-card">
                    <div class="widget-header">
                        <h3><i class="fa-solid fa-id-card" style="color: var(--primary-blue);"></i> Personal Information</h3>
                    </div>
                    
                    <form action="" method="POST">
                        <div class="form-grid">
                            <div class="form-group">
                                <label>Full Name</label>
                                <input type="text" name="name" value="<?php echo htmlspecialchars($user['name']); ?>" required>
                            </div>
                            <div class="form-group">
                                <label>Email Address</label>
                                <input type="email" name="email" value="<?php echo htmlspecialchars($user['email']); ?>" required>
                            </div>
                            <div class="form-group">
                                <label>Phone Number</label>
                                <input type="text" name="phone" value="<?php echo htmlspecialchars($user['phone'] ?? ''); ?>" placeholder="99XXXXXX00">
                            </div>
                            <div class="form-group">
                                <label>Aadhar Number</label>
                                <input type="text" name="aadhar_number" value="<?php echo htmlspecialchars($user['aadhar_number'] ?? ''); ?>" placeholder="12-digit number">
                            </div>
                        </div>

                        <div class="form-group">
                            <label>Residential Address</label>
                            <textarea name="address" rows="3"><?php echo htmlspecialchars($user['address'] ?? ''); ?></textarea>
                        </div>

                        <div class="form-grid" style="grid-template-columns: repeat(3, 1fr);">
                            <div class="form-group">
                                <label>District</label>
                                <input type="text" name="district" value="<?php echo htmlspecialchars($user['district'] ?? ''); ?>" placeholder="Enter District">
                            </div>
                            <div class="form-group">
                                <label>Gram Panchayat</label>
                                <input type="text" name="panchayat" value="<?php echo htmlspecialchars($user['panchayat'] ?? ''); ?>" placeholder="Enter Panchayat">
                            </div>
                            <div class="form-group">
                                <label>Ward Number</label>
                                <input type="text" name="ward" value="<?php echo htmlspecialchars($user['ward'] ?? ''); ?>" placeholder="e.g. 04">
                            </div>
                        </div>

                        <div style="margin-top: 1rem;">
                            <button type="submit" name="update_profile" class="btn-save">Save Changes</button>
                        </div>
                    </form>
                </div>

                <!-- Password Section can be added here if needed -->
            </div>
        </div>
    </main>

</body>
</html>
