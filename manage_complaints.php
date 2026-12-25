<?php
session_start();
require_once 'db.php';

if (!isset($_SESSION['user_id']) || ($_SESSION['role'] !== 'admin' && $_SESSION['role'] !== 'employee')) {
    header("Location: login.php");
    exit();
}

$user_role = $_SESSION['role'];
$filter = $_GET['filter'] ?? 'all';
$query = "SELECT c.*, u.name as citizen_name, u.phone as citizen_phone, h.name as handler_name 
          FROM complaints c 
          JOIN users u ON c.user_id = u.user_id
          LEFT JOIN users h ON c.handled_by = h.user_id";
if ($filter !== 'all') { $query .= " WHERE c.status='$filter'"; }
$query .= " ORDER BY c.created_at DESC";
$complaints = mysqli_query($conn, $query);

require_once 'includes/header.php';
?>

<style>
    body { background-color: #f8fafc; }
    .complaint-admin-container { max-width: 1200px; margin: 120px auto 50px; padding: 0 1.5rem; }
    .page-header { background: white; padding: 1.5rem 2.5rem; border-radius: 12px; box-shadow: var(--shadow-sm); margin-bottom: 2.5rem; display: flex; justify-content: space-between; align-items: center; border-left: 6px solid #e53e3e; }
    
    .status-badge { padding: 0.3rem 0.8rem; border-radius: 20px; font-size: 0.75rem; font-weight: 700; text-transform: uppercase; }
    .status-pending { background: #fee2e2; color: #991b1b; }
    .status-in_progress { background: #fef3c7; color: #92400e; }
    .status-resolved { background: #dcfce7; color: #166534; }
    
    .complaint-table { width: 100%; border-collapse: collapse; background: white; border-radius: 12px; overflow: hidden; box-shadow: var(--shadow-md); }
    .complaint-table th { background: #f1f5f9; color: #475569; padding: 1.2rem; text-align: left; font-size: 0.9rem; }
    .complaint-table td { padding: 1.2rem; border-bottom: 1px solid #f1f5f9; }
</style>

<div class="complaint-admin-container">
    <div class="page-header">
        <div>
            <h1 style="color: #c53030; margin: 0;"><i class="fa-solid fa-triangle-exclamation"></i> Grievance Management</h1>
            <p style="color: #64748b; margin-top: 0.4rem;">Monitor and resolve citizen complaints across Panchayat wards.</p>
        </div>
        <div style="display: flex; gap: 0.5rem;">
            <a href="?filter=pending" class="btn btn-outline" style="font-size: 0.85rem;">Pending</a>
            <a href="?filter=in_progress" class="btn btn-outline" style="font-size: 0.85rem;">In Progress</a>
            <a href="?filter=resolved" class="btn btn-outline" style="font-size: 0.85rem;">Resolved</a>
            <a href="?filter=all" class="btn btn-primary" style="font-size: 0.85rem;">All Inbox</a>
        </div>
    </div>

    <table class="complaint-table">
        <thead>
            <tr>
                <th>Ticket ID</th>
                <th>Citizen Details</th>
                <th>Category</th>
                <th>Subject</th>
                <th>Photo</th>
                <th>Assigned To</th>
                <th>Status</th>
                <th>Action</th>
            </tr>
        </thead>
        <tbody>
            <?php while($row = mysqli_fetch_assoc($complaints)): ?>
                <tr>
                    <td style="font-weight: 700; color: #c53030;">#T-<?php echo $row['complaint_id']; ?></td>
                    <td>
                        <div style="font-weight: 700; color: #1e293b;"><?php echo htmlspecialchars($row['citizen_name'] ?? ''); ?></div>
                        <div style="font-size: 0.75rem; color: #64748b;">M: <?php echo htmlspecialchars($row['citizen_phone'] ?? ''); ?></div>
                    </td>
                    <td>
                        <span style="background: #fdf2f2; color: #c53030; padding: 0.2rem 0.6rem; border-radius: 4px; font-weight: 700; font-size: 0.7rem; text-transform: uppercase;">
                            <?php echo $row['category']; ?>
                        </span>
                    </td>
                    <td style="max-width: 250px; font-size: 0.9rem; color: #475569;">
                        <?php echo htmlspecialchars($row['subject'] ?? ''); ?>
                    </td>
                    <td>
                        <?php if (!empty($row['gps_image']) && file_exists('uploads/complaints/' . $row['gps_image'])): ?>
                            <img src="uploads/complaints/<?php echo htmlspecialchars($row['gps_image']); ?>" 
                                 style="width: 60px; height: 60px; object-fit: cover; border-radius: 8px; cursor: pointer;" 
                                 onclick="window.open('uploads/complaints/<?php echo htmlspecialchars($row['gps_image']); ?>', '_blank')"
                                 alt="Complaint Photo">
                        <?php else: ?>
                            <span style="color: #cbd5e0; font-size: 0.85rem;">No photo</span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <div style="font-size: 0.85rem; font-weight: 600; color: #4a5568;">
                            <?php echo $row['handler_name'] ? htmlspecialchars($row['handler_name']) : '<span style="color: #cbd5e0; font-style: italic;">Unassigned</span>'; ?>
                        </div>
                    </td>
                    <td>
                        <span class="status-badge status-<?php echo $row['status']; ?>">
                            <?php echo str_replace('_', ' ', $row['status']); ?>
                        </span>
                    </td>
                    <td>
                        <a href="view_complaint.php?id=<?php echo $row['complaint_id']; ?>" class="btn btn-outline" style="padding: 0.4rem 0.8rem; font-size: 0.85rem; white-space: nowrap;">
                            <i class="fa-solid fa-clipboard-list"></i> Take Action
                        </a>
                    </td>
                </tr>
            <?php endwhile; ?>
        </tbody>
    </table>
</div>

<?php require_once 'includes/footer.php'; ?>
