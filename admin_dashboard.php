<?php
session_start();
require_once 'db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: login.php");
    exit();
}

// Fetch stats
$total_users = mysqli_fetch_array(mysqli_query($conn, "SELECT COUNT(*) FROM users"))[0] ?? 0;
$total_complaints = mysqli_fetch_array(mysqli_query($conn, "SELECT COUNT(*) FROM complaints"))[0] ?? 0;
$total_schemes = mysqli_fetch_array(mysqli_query($conn, "SELECT COUNT(*) FROM schemes"))[0] ?? 0;
$pending_apps = mysqli_fetch_array(mysqli_query($conn, "SELECT COUNT(*) FROM applications WHERE status='pending'"))[0] ?? 0;

// Tax Stats
$tax_stats = mysqli_fetch_assoc(mysqli_query($conn, "SELECT 
    SUM(CASE WHEN status = 'paid' THEN amount ELSE 0 END) as collected,
    SUM(CASE WHEN status IN ('pending', 'overdue') THEN amount ELSE 0 END) as pending,
    COUNT(CASE WHEN status = 'overdue' THEN 1 END) as overdue,
    SUM(CASE WHEN status = 'paid' AND MONTH(payment_date) = MONTH(CURRENT_DATE()) AND YEAR(payment_date) = YEAR(CURRENT_DATE()) THEN amount ELSE 0 END) as monthly
FROM tax_records"));

$total_tax_collected = $tax_stats['collected'] ?? 0;
$pending_tax = $tax_stats['pending'] ?? 0;
$overdue_tax_count = $tax_stats['overdue'] ?? 0;
$monthly_tax = $tax_stats['monthly'] ?? 0;

// Fetch complaint status counts
$complaint_stats_query = mysqli_query($conn, "SELECT status, COUNT(*) as count FROM complaints GROUP BY status");
$complaint_stats = ['pending' => 0, 'in_progress' => 0, 'resolved' => 0];
$total_complaints_for_pie = 0;
if ($complaint_stats_query) {
    while($row = mysqli_fetch_assoc($complaint_stats_query)) {
        $complaint_stats[$row['status']] = (int)$row['count'];
        $total_complaints_for_pie += (int)$row['count'];
    }
}

// Fetch user counts by role
$user_stats_query = mysqli_query($conn, "SELECT role, COUNT(*) as count FROM users GROUP BY role");
$user_stats = ['admin' => 0, 'employee' => 0, 'citizen' => 0];
if ($user_stats_query) {
    while($row = mysqli_fetch_assoc($user_stats_query)) {
        $user_stats[$row['role']] = (int)$row['count'];
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard | D-GRAM</title>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="css/dashboard.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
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
                <li><a href="admin_dashboard.php" class="nav-link active"><i class="fa-solid fa-house"></i> <span>Dashboard</span></a></li>
                <li><a href="manage_users.php" class="nav-link"><i class="fa-solid fa-users"></i> <span>Manage Users</span></a></li>
                <li><a href="manage_complaints.php" class="nav-link"><i class="fa-solid fa-circle-exclamation"></i> <span>Complaints</span></a></li>
                <li><a href="manage_applications.php" class="nav-link"><i class="fa-solid fa-file-invoice"></i> <span>Applications</span></a></li>
                <li><a href="manage_tax.php" class="nav-link"><i class="fa-solid fa-indian-rupee-sign"></i> <span>Tax Collection</span></a></li>
                <li><a href="manage_schemes.php" class="nav-link"><i class="fa-solid fa-hand-holding-heart"></i> <span>Schemes</span></a></li>
                <li><a href="view_feedback.php" class="nav-link"><i class="fa-solid fa-star"></i> <span>Citizen Feedback</span></a></li>
                <li><a href="reports.php" class="nav-link"><i class="fa-solid fa-chart-pie"></i> <span>Reports</span></a></li>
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
                <input type="text" placeholder="Search for something...">
            </div>
            <div class="topbar-right">

                <div class="user-profile">
                    <img src="https://ui-avatars.com/api/?name=Admin&background=004a99&color=fff" alt="User">
                    <div style="line-height: 1.2;">
                        <span style="display: block; font-weight: 700; font-size: 0.9rem;">Admin</span>
                        <span style="font-size: 0.75rem; color: var(--text-muted);">Super Admin <i class="fa-solid fa-chevron-down" style="font-size: 0.6rem; margin-left: 5px;"></i></span>
                    </div>
                </div>
            </div>
        </header>

        <!-- Dashboard Container -->
        <div class="dashboard-container">
            <div class="welcome-msg">
                <h1>Admin Master Control Portal</h1>
                <p>Welcome back! You have <strong><?php echo $pending_apps; ?></strong> applications awaiting your final approval.</p>
            </div>

            <!-- Main Works Grid -->
            <div class="stats-grid" style="grid-template-columns: repeat(4, 1fr); margin-bottom: 2rem;">
                <!-- 1. Building Plans -->
                <div class="stat-card" style="border-top: 4px solid #f6ad55;">
                    <div class="stat-icon icon-orange"><i class="fa-solid fa-building"></i></div>
                    <div class="stat-details">
                        <h4>Building Plans</h4>
                        <p style="font-size: 0.8rem; color: #718096; margin-bottom: 10px;">Review & Approve structural plans</p>
                        <a href="manage_applications.php?filter=verified" class="btn btn-sm btn-outline" style="font-size: 0.7rem;">Process Queue</a>
                    </div>
                </div>
                <!-- 2. Trade Licenses -->
                <div class="stat-card" style="border-top: 4px solid #48bb78;">
                    <div class="stat-icon icon-green"><i class="fa-solid fa-store"></i></div>
                    <div class="stat-details">
                        <h4>Trade Licenses</h4>
                        <p style="font-size: 0.8rem; color: #718096; margin-bottom: 10px;">Approve new business permits</p>
                        <a href="manage_applications.php?filter=verified" class="btn btn-sm btn-outline" style="font-size: 0.7rem;">Verify Permits</a>
                    </div>
                </div>
                <!-- 3. Water Connections -->
                <div class="stat-card" style="border-top: 4px solid #0bc5ea;">
                    <div class="stat-icon" style="background: rgba(11, 197, 234, 0.1); color: #0bc5ea;"><i class="fa-solid fa-faucet-drip"></i></div>
                    <div class="stat-details">
                        <h4>Water Connections</h4>
                        <p style="font-size: 0.8rem; color: #718096; margin-bottom: 10px;">Approve water supply requests</p>
                        <a href="manage_applications.php?filter=verified" class="btn btn-sm btn-outline" style="font-size: 0.7rem;">Review Apps</a>
                    </div>
                </div>
                <!-- 4. Tax Monitoring -->
                <div class="stat-card" style="border-top: 4px solid #4299e1;">
                    <div class="stat-icon icon-blue"><i class="fa-solid fa-indian-rupee-sign"></i></div>
                    <div class="stat-details">
                        <h4>Tax Monitoring</h4>
                        <div class="value" style="font-size: 1.2rem;">₹<?php echo number_format($total_tax_collected); ?></div>
                        <div style="display: flex; justify-content: space-between; align-items: center;">
                            <p style="font-size: 0.7rem; color: #48bb78; margin: 0;">This month: ₹<?php echo number_format($monthly_tax); ?></p>
                            <?php if($overdue_tax_count > 0): ?>
                                <span style="background: #fed7d7; color: #c53030; padding: 2px 6px; border-radius: 4px; font-size: 0.65rem; font-weight: 800;">! <?php echo $overdue_tax_count; ?> Overdue</span>
                            <?php endif; ?>
                        </div>
                        <a href="manage_tax.php" class="btn btn-sm btn-outline" style="font-size: 0.7rem; margin-top: 5px;">View Reports</a>
                    </div>
                </div>
            </div>

            <div class="widgets-grid">
                <!-- 4. Complaints -->
                <div class="widget-card">
                    <div class="widget-header">
                        <h3><i class="fa-solid fa-bullhorn" style="color: #f56565;"></i> Complaint Reports</h3>
                        <a href="manage_complaints.php" class="view-all">Manage All</a>
                    </div>
                    <div class="activity-list">
                        <div class="activity-item" style="padding: 10px; background: #fff5f5; border-radius: 8px; margin-bottom: 10px;">
                            <div class="activity-info">
                                <p style="font-weight: 700; margin: 0;">Open Grievances: <?php echo $total_complaints; ?></p>
                                <p style="font-size: 0.8rem; color: #718096; margin-top: 5px;">Assign tasks to employees and track resolution status in real-time.</p>
                            </div>
                        </div>
                    </div>
                    <div style="margin-top: 15px;">
                        <div style="font-size: 0.85rem; display: flex; justify-content: space-between; margin-bottom: 5px;">
                            <span>Resolution Rate</span>
                            <span>70%</span>
                        </div>
                        <div style="height: 8px; background: #edf2f7; border-radius: 4px; overflow: hidden;">
                            <div style="width: 70%; height: 100%; background: #48bb78;"></div>
                        </div>
                    </div>
                </div>

                <!-- 5. User Management -->
                <div class="widget-card">
                    <div class="widget-header">
                        <h3><i class="fa-solid fa-users" style="color: #805ad5;"></i> User Management</h3>
                        <a href="manage_users.php" class="view-all">Directory</a>
                    </div>
                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem;">
                        <div style="background: #f8f6ff; padding: 15px; border-radius: 10px; text-align: center;">
                            <div style="font-size: 1.5rem; color: #805ad5; font-weight: 700;"><?php echo $total_users; ?></div>
                            <div style="font-size: 0.75rem; color: #9f7aea;">Total Registered</div>
                        </div>
                        <div style="background: #fff; border: 1px dashed #cbd5e0; padding: 15px; border-radius: 10px; text-align: center; cursor: pointer;" onclick="location.href='manage_users.php'">
                            <div style="font-size: 1.5rem; color: #718096;"><i class="fa-solid fa-user-plus"></i></div>
                            <div style="font-size: 0.75rem; color: #718096;">Add Employee</div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Charts Section (Functional Visualization) -->
            <div class="widgets-grid" style="margin-top: 1.5rem;">
                <div class="widget-card">
                    <div class="widget-header">
                        <h3><i class="fa-solid fa-users" style="color: #805ad5;"></i> Users by Role</h3>
                    </div>
                    <div class="chart-container" style="position: relative; height: 250px; display: flex; align-items: center; justify-content: center; width: 100%;">
                        <canvas id="usersBarChart"></canvas>
                    </div>
                </div>
                <div class="widget-card">
                    <div class="widget-header">
                        <h3><i class="fa-solid fa-chart-pie" style="color: #48bb78;"></i> Complaint Status</h3>
                    </div>
                    <div style="position: relative; height: 250px; display: flex; align-items: center; justify-content: center; width: 100%;">
                        <canvas id="complaintPieChart"></canvas>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <script>
    document.addEventListener("DOMContentLoaded", function() {
        // Prepare data from PHP
        const userStats = <?php echo json_encode($user_stats); ?>;
        const complaintStats = <?php echo json_encode($complaint_stats); ?>;

        // Colors
        const brandColors = {
            admin: '#f56565',
            employee: '#f6ad55',
            citizen: '#4299e1',
            resolved: '#48bb78',
            in_progress: '#ecc94b',
            pending: '#f56565'
        };

        // Users Bar Chart
        const usersCtx = document.getElementById('usersBarChart').getContext('2d');
        new Chart(usersCtx, {
            type: 'bar',
            data: {
                labels: ['Admin', 'Employee', 'Citizen'],
                datasets: [{
                    label: 'Number of Users',
                    data: [userStats.admin, userStats.employee, userStats.citizen],
                    backgroundColor: [brandColors.admin, brandColors.employee, brandColors.citizen],
                    borderRadius: 5,
                    borderWidth: 0
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: {
                            precision: 0
                        }
                    }
                },
                plugins: {
                    legend: { display: false }
                }
            }
        });

        // Complaint Pie Chart
        const complaintCtx = document.getElementById('complaintPieChart').getContext('2d');
        new Chart(complaintCtx, {
            type: 'doughnut',
            data: {
                labels: ['Resolved', 'In Progress', 'Pending'],
                datasets: [{
                    data: [complaintStats.resolved, complaintStats.in_progress, complaintStats.pending],
                    backgroundColor: [brandColors.resolved, brandColors.in_progress, brandColors.pending],
                    borderWidth: 0
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                cutout: '65%',
                plugins: {
                    legend: {
                        position: 'right',
                        labels: {
                            usePointStyle: true,
                            padding: 20
                        }
                    }
                }
            }
        });
    });
    </script>
</body>
</html>
