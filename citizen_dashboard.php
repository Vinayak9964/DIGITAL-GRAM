<?php
session_start();
require_once 'db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'citizen') {
    header("Location: login.php");
    exit();
}

$uid = $_SESSION['user_id'];
$res = mysqli_query($conn, "SELECT * FROM users WHERE user_id = '$uid'");
$user = mysqli_fetch_assoc($res);

// Fetch stats for citizen
$total_apps = mysqli_fetch_array(mysqli_query($conn, "SELECT COUNT(*) FROM applications WHERE user_id='$uid'"))[0];
$total_comps = mysqli_fetch_array(mysqli_query($conn, "SELECT COUNT(*) FROM complaints WHERE user_id='$uid'"))[0];
$approved_apps = mysqli_fetch_array(mysqli_query($conn, "SELECT COUNT(*) FROM applications WHERE user_id='$uid' AND status='approved'"))[0];

// Fetch tax stats
$tax_pending = mysqli_fetch_array(mysqli_query($conn, "SELECT SUM(total_amount) FROM tax_records WHERE citizen_id='$uid' AND status IN ('pending', 'overdue')"))[0] ?? 0;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Citizen Dashboard | D-GRAM</title>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="css/dashboard.css">
</head>
<body class="dashboard-body">

    <!-- Sidebar -->
    <aside class="sidebar">
        <div class="sidebar-header">
            <img src="img/logo.png" alt="Logo">
            <h2>D-GRAM</h2>
        </div>
        <nav class="sidebar-nav">
            <ul>
                <li><a href="citizen_dashboard.php" class="nav-link active"><i class="fa-solid fa-house"></i> <span>Dashboard</span></a></li>
                <li><a href="services.php" class="nav-link"><i class="fa-solid fa-gear"></i> <span>Digital Services</span></a></li>
                <li><a href="citizen_tax.php" class="nav-link"><i class="fa-solid fa-indian-rupee-sign"></i> <span>Tax & Bills</span></a></li>
                <li><a href="track_status.php" class="nav-link"><i class="fa-solid fa-magnifying-glass-location"></i> <span>Track Status</span></a></li>
                <li><a href="complaint.php" class="nav-link"><i class="fa-solid fa-comment-dots"></i> <span>My Complaints</span></a></li>
                <li><a href="view_schemes.php" class="nav-link"><i class="fa-solid fa-hand-holding-heart"></i> <span>Welfare Schemes</span></a></li>
                <li><a href="contact.php" class="nav-link"><i class="fa-solid fa-headset"></i> <span>Need Help?</span></a></li>
                <li><a href="feedback.php" class="nav-link"><i class="fa-solid fa-star"></i> <span>Rate Services</span></a></li>
                <li><a href="profile.php" class="nav-link"><i class="fa-solid fa-user-gear"></i> <span>My Profile</span></a></li>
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
                <input type="text" placeholder="Search services...">
            </div>
            <div class="topbar-right">

                <div class="user-profile" onclick="location.href='profile.php'">
                    <img src="<?php echo $user['profile_photo'] ? 'uploads/profiles/'.$user['profile_photo'] : 'https://ui-avatars.com/api/?name='.urlencode($user['name']).'&background=004a99&color=fff'; ?>" alt="User">
                    <div style="line-height: 1.2;">
                        <span style="block; font-weight: 700; font-size: 0.9rem;"><?php echo htmlspecialchars($user['name'] ?? ''); ?></span>
                        <span style="font-size: 0.75rem; color: var(--text-muted);">Citizen <i class="fa-solid fa-chevron-down" style="font-size: 0.6rem; margin-left: 5px;"></i></span>
                    </div>
                </div>
            </div>
        </header>

        <div class="dashboard-container">
            <div class="welcome-msg">
                <h1>Welcome, <?php echo explode(' ', trim($user['name']))[0]; ?>!</h1>
                <p>Track your applications and access Panchayat services online.</p>
            </div>

            <!-- Stats Grid -->
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-icon icon-blue"><i class="fa-solid fa-file-invoice"></i></div>
                    <div class="stat-details">
                        <h4>Total Applications</h4>
                        <div class="value"><?php echo $total_apps; ?></div>
                    </div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon icon-green"><i class="fa-solid fa-circle-check"></i></div>
                    <div class="stat-details">
                        <h4>Approved</h4>
                        <div class="value"><?php echo $approved_apps; ?></div>
                    </div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon icon-orange"><i class="fa-solid fa-comment-dots"></i></div>
                    <div class="stat-details">
                        <h4>Complaints</h4>
                        <div class="value"><?php echo $total_comps; ?></div>
                    </div>
                </div>
                <div class="stat-card" onclick="location.href='citizen_tax.php'" style="cursor: pointer;">
                    <div class="stat-icon icon-purple"><i class="fa-solid fa-indian-rupee-sign"></i></div>
                    <div class="stat-details">
                        <h4>Tax Dues</h4>
                        <div class="value" style="<?php echo $tax_pending > 0 ? 'color: #e53e3e;' : ''; ?>">₹<?php echo number_format($tax_pending); ?></div>
                    </div>
                </div>
            </div>

            <!-- Widgets Grid -->
            <div class="widgets-grid">
                <!-- Service Summary -->
                <div class="widget-card">
                    <div class="widget-header">
                        <h3><i class="fa-solid fa-info-circle" style="color: #4299e1;"></i> Personal Summary</h3>
                    </div>
                    <div style="display: flex; gap: 2rem; align-items: start;">
                        <div style="width: 100px; height: 100px; background: #f0f4f8; border-radius: 15px; display: flex; align-items: center; justify-content: center; font-size: 2.5rem; color: var(--primary-blue);">
                            <i class="fa-solid fa-id-card"></i>
                        </div>
                        <div style="flex: 1;">
                            <style>
                                .profile-info p { margin-bottom: 0.8rem; display: flex; justify-content: space-between; border-bottom: 1px dashed #edf2f7; padding-bottom: 0.4rem; }
                                .profile-info strong { color: var(--text-dark); }
                                .profile-info span { color: var(--text-muted); }
                            </style>
                            <div class="profile-info">
                                <p><strong>District:</strong> <span><?php echo htmlspecialchars($user['district'] ?? 'Not Set'); ?></span></p>
                                <p><strong>Panchayat:</strong> <span><?php echo htmlspecialchars($user['panchayat'] ?? 'Not Set'); ?></span></p>
                                <p><strong>Ward:</strong> <span><?php echo htmlspecialchars($user['ward'] ?? 'Not Set'); ?></span></p>
                                <p><strong>Aadhar:</strong> <span><?php echo $user['aadhar_number'] ? '•••• •••• ' . substr($user['aadhar_number'], -4) : 'Not Linked'; ?></span></p>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Recent Activity -->
                <div class="widget-card">
                    <div class="widget-header">
                        <h3><i class="fa-solid fa-clock-rotate-left" style="color: #f6ad55;"></i> My Recent Activity</h3>
                        <a href="track_status.php" class="view-all">View All</a>
                    </div>
                    <div class="activity-list">
                        <?php
                        $activities = mysqli_query($conn, "
                            (SELECT 'app' as act_type, type as sub, status, created_at FROM applications WHERE user_id='$uid')
                            UNION
                            (SELECT 'comp' as act_type, subject as sub, status, created_at FROM complaints WHERE user_id='$uid')
                            ORDER BY created_at DESC LIMIT 3
                        ");
                        
                        if(mysqli_num_rows($activities) > 0):
                            while($act = mysqli_fetch_assoc($activities)):
                                $icon = $act['act_type'] == 'app' ? 'fa-file-pen' : 'fa-comment';
                                $color = $act['act_type'] == 'app' ? 'blue' : 'orange';
                                if($act['status'] == 'approved' || $act['status'] == 'resolved') { $icon = 'fa-check'; $color = 'green'; }
                                
                                $time_ago = floor((time() - strtotime($act['created_at'])) / 86400);
                                $time_text = $time_ago == 0 ? "Today" : ($time_ago == 1 ? "Yesterday" : "$time_ago days ago");
                        ?>
                            <div class="activity-item">
                                <div class="stat-icon icon-<?php echo $color; ?>" style="width: 35px; height: 35px; font-size: 0.8rem;"><i class="fa-solid <?php echo $icon; ?>"></i></div>
                                <div class="activity-info">
                                    <p><?php echo $act['act_type'] == 'app' ? 'Applied for' : 'Grievance'; ?> <span><?php echo htmlspecialchars($act['sub']); ?></span> <?php echo $act['status']; ?>.</p>
                                    <div class="activity-time"><?php echo $time_text; ?></div>
                                </div>
                            </div>
                        <?php endwhile; else: ?>
                            <p style="text-align: center; color: var(--text-muted); font-size: 0.9rem; padding: 1rem;">No recent activities found.</p>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </main>

</body>
</html>
