<?php
session_start();
require_once 'db.php';

if (!isset($_SESSION['user_id']) || !in_array($_SESSION['role'], ['admin', 'employee'])) {
    header("Location: login.php");
    exit();
}

// 🚀 CSV Export Handler
if (isset($_GET['export'])) {
    $export_type = $_GET['export'];
    
    // Clear Output Buffer
    ob_clean();
    
    $filename = "DGPMS_" . ucfirst($export_type) . "_Report_" . date('Ymd_His') . ".csv";
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    
    $output = fopen('php://output', 'w');
    
    if ($export_type == 'users') {
        fputcsv($output, ['User ID', 'Name', 'Email', 'Phone', 'Role', 'Joined Date']);
        $res = mysqli_query($conn, "SELECT user_id, name, email, phone, role, created_at FROM users");
        while($row = mysqli_fetch_assoc($res)) fputcsv($output, $row);
    } 
    elseif ($export_type == 'tax') {
        fputcsv($output, ['Tax ID', 'Citizen', 'Tax Type', 'Details', 'Amount', 'Status', 'Date']);
        $res = mysqli_query($conn, "SELECT t.id, u.name, t.tax_type, t.calculation_details, t.total_amount, t.status, t.created_at FROM tax_records t JOIN users u ON t.citizen_id = u.user_id");
        while($row = mysqli_fetch_assoc($res)) fputcsv($output, $row);
    }
    elseif ($export_type == 'apps') {
        fputcsv($output, ['App ID', 'Citizen', 'Service Type', 'Status', 'Applied Date']);
        $res = mysqli_query($conn, "SELECT a.application_id, u.name, a.type, a.status, a.created_at FROM applications a JOIN users u ON a.user_id = u.user_id");
        while($row = mysqli_fetch_assoc($res)) fputcsv($output, $row);
    }
    
    fclose($output);
    exit();
}

// 📊 Statistics Fetching
$user_counts = [];
$res = mysqli_query($conn, "SELECT role, COUNT(*) as count FROM users GROUP BY role");
while($row = mysqli_fetch_assoc($res)) $user_counts[$row['role']] = $row['count'];

$app_status = [];
$res = mysqli_query($conn, "SELECT status, COUNT(*) as count FROM applications GROUP BY status");
while($row = mysqli_fetch_assoc($res)) $app_status[$row['status']] = $row['count'];

$role_labels = array_keys($user_counts);
$role_data = array_values($user_counts);

$status_labels = array_keys($app_status);
$status_data = array_values($app_status);

require_once 'includes/header.php';
?>

<style>
    body { background-color: #f8fafc; }
    .reports-container { max-width: 1200px; margin: 120px auto 50px; padding: 0 1.5rem; }
    
    .reports-header { background: white; padding: 2rem; border-radius: 12px; box-shadow: var(--shadow-sm); margin-bottom: 2rem; border-left: 6px solid var(--primary-blue); display: flex; justify-content: space-between; align-items: center; }
    
    .report-tabs { display: flex; gap: 1rem; border-bottom: 2px solid #e2e8f0; margin-bottom: 2rem; }
    .tab-btn { padding: 0.8rem 1.5rem; text-decoration: none; color: #64748b; font-weight: 600; font-size: 0.95rem; border-bottom: 3px solid transparent; transition: all 0.3s; cursor: pointer; }
    .tab-btn.active { color: var(--primary-blue); border-bottom-color: var(--primary-blue); }

    .report-card { background: white; padding: 2.5rem; border-radius: 15px; box-shadow: var(--shadow-md); }
    .grid-2 { display: grid; grid-template-columns: 1fr 1fr; gap: 2.5rem; }
    
    .export-buttons { display: flex; gap: 1rem; margin-top: 2rem; }
    .export-btn { display: flex; align-items: center; gap: 8px; padding: 0.8rem 1.2rem; border-radius: 10px; font-weight: 700; font-size: 0.85rem; cursor: pointer; border: none; text-decoration: none; transition: 0.3s; }
    .btn-csv { background: #10b981; color: white; }
    .btn-csv:hover { background: #059669; transform: translateY(-2px); }
</style>

<div class="reports-container">
    <div class="reports-header">
        <div>
            <h1 style="color: var(--primary-blue); margin: 0;"><i class="fa-solid fa-chart-pie"></i> System Analytics Center</h1>
            <p style="color: #64748b; margin-top: 0.4rem;">Performance metrics, service trends, and data exporting.</p>
        </div>
        <div class="export-buttons" style="margin-top: 0;">
            <a href="?export=users" class="export-btn btn-csv"><i class="fa-solid fa-file-csv"></i> Export Users</a>
            <a href="?export=tax" class="export-btn btn-csv"><i class="fa-solid fa-file-csv"></i> Export Taxes</a>
            <a href="?export=apps" class="export-btn btn-csv"><i class="fa-solid fa-file-csv"></i> Export Apps</a>
        </div>
    </div>

    <!-- Analytics Dashboard -->
    <div class="report-card" style="margin-bottom: 2rem;">
        <h3 style="margin-top: 0; color: #1e293b; margin-bottom: 2rem;">Overview Analytics</h3>
        <div class="grid-2">
            <div style="height: 350px;">
                <h4 style="text-align: center; color: #64748b; margin-bottom: 1.5rem;">User Distribution</h4>
                <canvas id="userChart"></canvas>
            </div>
            <div style="height: 350px;">
                <h4 style="text-align: center; color: #64748b; margin-bottom: 1.5rem;">Application Success Ratio</h4>
                <canvas id="appChart"></canvas>
            </div>
        </div>
    </div>
</div>

<!-- Chart Script -->
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
    // User Chart
    new Chart(document.getElementById('userChart'), {
        type: 'doughnut',
        data: {
            labels: <?php echo json_encode($role_labels); ?>,
            datasets: [{
                data: <?php echo json_encode($role_data); ?>,
                backgroundColor: ['#fdba74', '#93c5fd', '#dcfce7']
            }]
        },
        options: { responsive: true, maintainAspectRatio: false }
    });

    // App Chart
    new Chart(document.getElementById('appChart'), {
        type: 'bar',
        data: {
            labels: <?php echo json_encode($status_labels); ?>,
            datasets: [{
                label: 'Application Count',
                data: <?php echo json_encode($status_data); ?>,
                backgroundColor: '#3b82f6',
                borderRadius: 8
            }]
        },
        options: { 
            responsive: true, 
            maintainAspectRatio: false,
            scales: { y: { beginAtZero: true } }
        }
    });
</script>

<?php require_once 'includes/footer.php'; ?>

