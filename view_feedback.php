<?php
session_start();
require_once 'db.php';

if (!isset($_SESSION['user_id']) || ($_SESSION['role'] !== 'admin' && $_SESSION['role'] !== 'employee')) {
    header("Location: login.php");
    exit();
}

$query = "SELECT f.*, u.name as citizen_name 
          FROM feedback f 
          JOIN users u ON f.user_id = u.user_id
          ORDER BY f.created_at DESC";
$feedbacks = mysqli_query($conn, $query);

require_once 'includes/header.php';
?>

<style>
    body { background-color: #f8fafc; }
    .feedback-admin-container { max-width: 1200px; margin: 120px auto 50px; padding: 0 1.5rem; }
    .page-header { background: white; padding: 1.5rem 2.5rem; border-radius: 12px; box-shadow: var(--shadow-sm); margin-bottom: 2.5rem; border-left: 6px solid #ecc94b; }
    
    .feedback-table { width: 100%; border-collapse: collapse; background: white; border-radius: 12px; overflow: hidden; box-shadow: var(--shadow-md); }
    .feedback-table th { background: #f1f5f9; color: #475569; padding: 1.2rem; text-align: left; font-size: 0.9rem; }
    .feedback-table td { padding: 1.2rem; border-bottom: 1px solid #f1f5f9; vertical-align: top; }
</style>

<div class="feedback-admin-container">
    <div class="page-header">
        <h1 style="color: #b7791f; margin: 0;"><i class="fa-solid fa-star"></i> Citizen Feedback & Reviews</h1>
        <p style="color: #64748b; margin-top: 0.4rem;">Monitor what citizens think about the services provided by the Panchayat.</p>
    </div>

    <table class="feedback-table">
        <thead>
            <tr>
                <th width="20%">Citizen Details</th>
                <th width="20%">Service Category</th>
                <th width="15%">Rating</th>
                <th width="35%">Comments</th>
                <th width="10%">Date</th>
            </tr>
        </thead>
        <tbody>
            <?php while($row = mysqli_fetch_assoc($feedbacks)): ?>
                <tr>
                    <td>
                        <div style="font-weight: 700; color: #1e293b;"><?php echo htmlspecialchars($row['citizen_name'] ?? 'Unknown'); ?></div>
                        <div style="font-size: 0.75rem; color: #64748b;">ID: <?php echo $row['user_id']; ?></div>
                    </td>
                    <td>
                        <span style="background: #fdf6e3; color: #b7791f; padding: 0.3rem 0.6rem; border-radius: 4px; font-weight: 700; font-size: 0.75rem;">
                            <?php echo htmlspecialchars($row['subject']); ?>
                        </span>
                    </td>
                    <td>
                        <div style="color: #ecc94b; font-size: 1.1rem;">
                            <?php 
                                for($i=0; $i<$row['rating']; $i++) echo '<i class="fa-solid fa-star"></i>'; 
                                for($i=0; $i<(5-$row['rating']); $i++) echo '<i class="fa-regular fa-star"></i>'; 
                            ?>
                        </div>
                    </td>
                    <td>
                        <p style="margin: 0; font-size: 0.9rem; color: #4a5568; line-height: 1.5;">
                            "<?php echo nl2br(htmlspecialchars($row['message'])); ?>"
                        </p>
                    </td>
                    <td>
                        <div style="font-size: 0.8rem; color: #a0aec0; white-space: nowrap;">
                            <?php echo date('M d, Y', strtotime($row['created_at'])); ?>
                        </div>
                    </td>
                </tr>
            <?php endwhile; ?>
            <?php if(mysqli_num_rows($feedbacks) == 0): ?>
                <tr>
                    <td colspan="5" style="text-align: center; padding: 3rem; color: #a0aec0;">
                        No feedback has been submitted yet.
                    </td>
                </tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<?php require_once 'includes/footer.php'; ?>
