<?php
session_start();
require_once 'db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'employee') {
    header("Location: login.php");
    exit();
}

$uid = $_SESSION['user_id'];
$res = mysqli_query($conn, "SELECT * FROM users WHERE user_id = '$uid'");
$user = mysqli_fetch_assoc($res);

// Fetch stats for employee
$pending_apps = mysqli_fetch_array(mysqli_query($conn, "SELECT COUNT(*) FROM applications WHERE status='pending'"))[0];
$total_verified = mysqli_fetch_array(mysqli_query($conn, "SELECT COUNT(*) FROM applications WHERE reviewed_by='$uid'"))[0];
$total_comps = mysqli_fetch_array(mysqli_query($conn, "SELECT COUNT(*) FROM complaints WHERE status='pending'"))[0];
$performance = ($total_verified > 0) ? 98 : 0; // Simulated performance
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Employee Dashboard | D-GRAM</title>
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
                <li><a href="employee_dashboard.php" class="nav-link active"><i class="fa-solid fa-gauge-high"></i> <span>Dashboard</span></a></li>
                <li><a href="manage_applications.php" class="nav-link"><i class="fa-solid fa-list-check"></i> <span>Work Queue</span></a></li>
                <li><a href="manage_tax.php" class="nav-link"><i class="fa-solid fa-indian-rupee-sign"></i> <span>Tax Collection</span></a></li>
                <li><a href="manage_complaints.php" class="nav-link"><i class="fa-solid fa-comment-dots"></i> <span>Complaints</span></a></li>
                <li><a href="reports.php" class="nav-link"><i class="fa-solid fa-chart-line"></i> <span>My Reports</span></a></li>
                <li><a href="view_feedback.php" class="nav-link"><i class="fa-solid fa-star"></i> <span>Citizen Feedback</span></a></li>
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
                <input type="text" placeholder="Search tasks...">
            </div>
            <div class="topbar-right">

                <div class="user-profile" onclick="location.href='profile.php'">
                    <img src="<?php echo $user['profile_photo'] ? 'uploads/profiles/'.$user['profile_photo'] : 'https://ui-avatars.com/api/?name='.urlencode($user['name']).'&background=004a99&color=fff'; ?>" alt="User">
                    <div style="line-height: 1.2;">
                        <span style="display: block; font-weight: 700; font-size: 0.9rem;"><?php echo htmlspecialchars($user['name'] ?? ''); ?></span>
                        <span style="font-size: 0.75rem; color: var(--text-muted);">Employee ID: E-1024 <i class="fa-solid fa-chevron-down" style="font-size: 0.6rem; margin-left: 5px;"></i></span>
                    </div>
                </div>
            </div>
        </header>

        <div class="dashboard-container">
            <div class="welcome-msg">
                <h1>Hello, <?php echo explode(' ', trim($user['name']))[0]; ?>!</h1>
                <p>Welcome to your work hub. You have <strong><?php echo $pending_apps; ?></strong> applications awaiting review.</p>
            </div>

            <!-- Stats Grid -->
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-icon icon-blue"><i class="fa-solid fa-clipboard-list"></i></div>
                    <div class="stat-details">
                        <h4>Pending Tasks</h4>
                        <div class="value"><?php echo $pending_apps; ?></div>
                    </div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon icon-green"><i class="fa-solid fa-check-double"></i></div>
                    <div class="stat-details">
                        <h4>Success Rate</h4>
                        <div class="value"><?php echo $performance; ?>%</div>
                    </div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon icon-orange"><i class="fa-solid fa-clock"></i></div>
                    <div class="stat-details">
                        <h4>Avg. Response</h4>
                        <div class="value">4.2h</div>
                    </div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon icon-purple"><i class="fa-solid fa-trophy"></i></div>
                    <div class="stat-details">
                        <h4>Verified by Me</h4>
                        <div class="value"><?php echo $total_verified; ?></div>
                    </div>
                </div>
            </div>

            <!-- Work Queue -->
            <div class="widget-card" style="margin-bottom: 1.5rem;">
                <div class="widget-header">
                    <h3><i class="fa-solid fa-layer-group" style="color: var(--primary-blue);"></i> My Work Queue</h3>
                    <a href="manage_applications.php" class="view-all">Open Full Manager</a>
                </div>
                <style>
                    .task-table { width: 100%; border-collapse: collapse; }
                    .task-table th { text-align: left; padding: 1rem; color: var(--text-muted); font-size: 0.85rem; text-transform: uppercase; border-bottom: 1px solid #edf2f7; }
                    .task-table td { padding: 1rem; border-bottom: 1px solid #edf2f7; font-size: 0.95rem; }
                    .priority-tag { padding: 0.3rem 0.8rem; border-radius: 20px; font-size: 0.75rem; font-weight: 700; }
                </style>
                <table class="task-table">
                    <thead>
                        <tr>
                            <th>Task ID</th>
                            <th>Type</th>
                            <th>Citizen</th>
                            <th>Priority</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php 
                        $queue_res = mysqli_query($conn, "SELECT a.*, u.name FROM applications a JOIN users u ON a.user_id = u.user_id WHERE a.status='pending' LIMIT 5");
                        if (mysqli_num_rows($queue_res) > 0):
                            while($q = mysqli_fetch_assoc($queue_res)):
                        ?>
                            <tr>
                                <td>#<?php echo $q['application_id']; ?></td>
                                <td><span style="text-transform: capitalize;"><?php echo $q['type']; ?></span> Admission</td>
                                <td><?php echo htmlspecialchars($q['name'] ?? ''); ?></td>
                                <td><span class="priority-tag" style="background: rgba(66, 153, 225, 0.1); color: #3182ce;">NORMAL</span></td>
                                <td><a href="manage_applications.php" class="btn btn-primary" style="padding: 0.4rem 1rem; font-size: 0.85rem;">Process</a></td>
                            </tr>
                        <?php 
                            endwhile;
                        else:
                        ?>
                            <tr><td colspan="5" style="text-align:center; color: var(--text-muted);">No pending tasks in queue.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <div class="widgets-grid">
                
                <div class="widget-card">
                    <div class="widget-header">
                        <h3><i class="fa-solid fa-envelope-open-text" style="color: #f6ad55;"></i> Internal Communications</h3>
                        <a href="#" class="view-all">Inbox</a>
                    </div>
                    <div class="activity-list">
                        <div class="activity-item">
                            <img src="https://ui-avatars.com/api/?name=Admin&background=004a99&color=fff" alt="Admin">
                            <div class="activity-info">
                                <p><span>Admin</span> requested a review for Ward 04 reports.</p>
                                <div class="activity-time">9:30 AM</div>
                            </div>
                        </div>
                        <div class="activity-item">
                            <img src="https://ui-avatars.com/api/?name=System&background=cbd5e0&color=2d3748" alt="System">
                            <div class="activity-info">
                                <p>Scheduled <span>Downtime</span> for maintenance tonight.</p>
                                <div class="activity-time">Yesterday</div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </main>

</body>
</html>
