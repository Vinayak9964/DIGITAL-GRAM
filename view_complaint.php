<?php
session_start();
require_once 'db.php';

if (!isset($_SESSION['user_id']) || ($_SESSION['role'] !== 'admin' && $_SESSION['role'] !== 'employee')) {
    header("Location: login.php");
    exit();
}

$id = intval($_GET['id']);
$uid = $_SESSION['user_id'];

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_complaint'])) {
    $status = mysqli_real_escape_string($conn, $_POST['status']);
    $response = mysqli_real_escape_string($conn, $_POST['response']);
    $assigned_to = (!empty($_POST['assigned_to'])) ? intval($_POST['assigned_to']) : $uid;
    
    $sql = "UPDATE complaints SET status='$status', response='$response', handled_by='$assigned_to' WHERE complaint_id=$id";
    mysqli_query($conn, $sql);
    header("Location: manage_complaints.php?msg=Complaint updated");
    exit();
}

$res = mysqli_query($conn, "SELECT c.*, u.name as citizen_name, u.email as citizen_email, u.phone as citizen_phone, h.name as handler_name 
                             FROM complaints c 
                             JOIN users u ON c.user_id = u.user_id 
                             LEFT JOIN users h ON c.handled_by = h.user_id
                             WHERE c.complaint_id = $id");
$comp = mysqli_fetch_assoc($res);

if (!$comp) {
    header("Location: manage_complaints.php");
    exit();
}

// Fetch all employees for assignment (Admin only)
$employees = [];
if ($_SESSION['role'] === 'admin') {
    $emp_res = mysqli_query($conn, "SELECT user_id, name FROM users WHERE role='employee' AND is_active=1");
    while($e = mysqli_fetch_assoc($emp_res)) { $employees[] = $e; }
}

require_once 'includes/header.php';
?>

<style>
    body { background-color: #f8fafc; }
    .complaint-view-container { max-width: 900px; margin: 120px auto 50px; padding: 0 1.5rem; }
    .complaint-card { background: white; border-radius: 12px; box-shadow: var(--shadow-md); overflow: hidden; }
    .card-header { background: #fee2e2; padding: 2rem; border-bottom: 2px solid #fecaca; display: flex; justify-content: space-between; align-items: start; }
    .card-body { padding: 3rem; }
    .status-badge { padding: 0.4rem 1rem; border-radius: 20px; font-size: 0.8rem; font-weight: 800; text-transform: uppercase; }
    .status-pending { background: #fee2e2; color: #991b1b; }
    .status-in_progress { background: #fef3c7; color: #92400e; }
    .status-resolved { background: #dcfce7; color: #166534; }
    
    .citizen-badge { background: #eff6ff; color: #1d4ed8; padding: 1.5rem; border-radius: 12px; margin-bottom: 2rem; display: flex; gap: 1.5rem; }
    .form-group label { font-weight: 700; color: #1e293b; margin-bottom: 0.6rem; display: block; }
</style>

<div class="complaint-view-container">
    <div class="complaint-card">
        <div class="card-header">
            <div>
                <h2 style="color: #c53030; margin: 0;">Ticket #T-<?php echo $comp['complaint_id']; ?>: <?php echo htmlspecialchars($comp['subject'] ?? ''); ?></h2>
                <p style="margin: 0.5rem 0 0; color: #718096; font-weight: 600;">Category: <?php echo strtoupper($comp['category']); ?></p>
            </div>
            <span class="status-badge status-<?php echo $comp['status']; ?>"><?php echo $comp['status']; ?></span>
        </div>
        
        <div class="card-body">
            <div class="citizen-badge">
                <img src="https://ui-avatars.com/api/?name=<?php echo urlencode($comp['citizen_name']); ?>&background=1d4ed8&color=fff" style="width: 60px; height: 60px; border-radius: 50%;">
                <div>
                    <h3 style="margin: 0;"><?php echo htmlspecialchars($comp['citizen_name'] ?? ''); ?></h3>
                    <p style="margin: 0.2rem 0; font-size: 0.9rem; color: #3b82f6;"><strong>Email:</strong> <?php echo htmlspecialchars($comp['citizen_email'] ?? ''); ?> | <strong>Phone:</strong> <?php echo htmlspecialchars($comp['citizen_phone'] ?? ''); ?></p>
                    <p style="margin: 0; font-size: 0.8rem; color: #64748b;">Grievance Submitted: <?php echo date('d M Y, h:i A', strtotime($comp['created_at'])); ?></p>
                </div>
            </div>

            <div style="background: #fdf5e6; padding: 2.5rem; border-radius: 12px; border: 1px solid #fed7d7; margin-bottom: 3rem;">
                <h4 style="margin-top:0; color: #c05621; border-bottom: 1px dashed #feb2b2; padding-bottom: 0.8rem; margin-bottom: 1.2rem;"><i class="fa-solid fa-comment-dots"></i> Citizen Statement</h4>
                <p style="font-size: 1.1rem; line-height: 1.8; color: #2d3748; white-space: pre-wrap;"><?php echo htmlspecialchars($comp['message'] ?? ''); ?></p>
            </div>

            <hr style="border: none; border-top: 1px solid #edf2f7; margin-bottom: 3rem;">

            <form method="POST">
                <h3 style="color: #1a202c; border-left: 5px solid #2ecc71; padding-left: 1rem; margin-bottom: 2rem;">Official Action & Assignment</h3>
                
                <?php if ($_SESSION['role'] === 'admin'): ?>
                <div class="form-group" style="margin-bottom: 2rem;">
                    <label>Assign to Specialist / Employee</label>
                    <select name="assigned_to" class="form-control" style="width: 100%; padding: 0.8rem; border-radius: 10px; border: 2px solid #edf2f7;">
                        <option value="">-- Select Employee --</option>
                        <?php foreach($employees as $emp): ?>
                            <option value="<?php echo $emp['user_id']; ?>" <?php echo ($comp['handled_by'] == $emp['user_id'] ? 'selected' : ''); ?>>
                                <?php echo htmlspecialchars($emp['name']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <?php endif; ?>

                <div class="form-group" style="margin-bottom: 2rem;">
                    <label>Workflow Status</label>
                    <div style="display: flex; gap: 1rem;">
                        <label style="flex:1; border: 2px solid #edf2f7; padding: 1rem; border-radius: 10px; cursor: pointer; text-align: center;">
                            <input type="radio" name="status" value="pending" <?php echo ($comp['status'] == 'pending' ? 'checked' : ''); ?>> <br><b>Pending</b>
                        </label>
                        <label style="flex:1; border: 2px solid #edf2f7; padding: 1rem; border-radius: 10px; cursor: pointer; text-align: center;">
                            <input type="radio" name="status" value="in_progress" <?php echo ($comp['status'] == 'in_progress' ? 'checked' : ''); ?>> <br><b>In Progress</b>
                        </label>
                        <label style="flex:1; border: 2px solid #edf2f7; padding: 1rem; border-radius: 10px; cursor: pointer; text-align: center;">
                            <input type="radio" name="status" value="resolved" <?php echo ($comp['status'] == 'resolved' ? 'checked' : ''); ?>> <br><b>Resolved</b>
                        </label>
                    </div>
                </div>

                <div class="form-group">
                    <label>Official Resolution / Communication</label>
                    <textarea name="response" class="form-control" rows="5" placeholder="Detail the steps taken or message to citizen..." required><?php echo htmlspecialchars($comp['response'] ?? ''); ?></textarea>
                </div>

                <div style="display: flex; gap: 1rem; margin-top: 3rem;">
                    <button type="submit" name="update_complaint" class="btn btn-primary" style="flex: 1; padding: 1rem; background: #c53030; border: none; font-weight:700; color:white; border-radius:10px; font-size: 1.1rem; cursor:pointer;">Update Record</button>
                    <a href="manage_complaints.php" class="btn btn-outline" style="flex: 0.5; padding: 1rem; display: flex; align-items: center; justify-content: center; text-decoration:none; color:#64748b; border: 1px solid #edf2f7; border-radius:10px;">Back to Inbox</a>
                </div>
            </form>
        </div>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>
