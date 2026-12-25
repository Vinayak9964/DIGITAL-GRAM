<?php
session_start();
require_once 'db.php';
require_once 'includes/tax_functions.php';
require_once 'includes/email_functions.php';

if (!isset($_SESSION['user_id']) || ($_SESSION['role'] !== 'admin' && $_SESSION['role'] !== 'employee')) {
    header("Location: login.php");
    exit();
}

$user_role = $_SESSION['role'];
$current_uid = $_SESSION['user_id'];

// Handle Status Updates
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_status'])) {
    $id = intval($_POST['app_id']);
    $status = mysqli_real_escape_string($conn, $_POST['status']);
    $remarks = mysqli_real_escape_string($conn, $_POST['remarks']);
    
    $update_fields = "status='$status', remarks='$remarks'";
    
    if ($user_role === 'employee') {
        $update_fields .= ", reviewed_by='$current_uid'";
    } else if ($user_role === 'admin') {
        $update_fields .= ", approved_by='$current_uid'";
    }
    
    $sql = "UPDATE applications SET $update_fields WHERE application_id=$id";
    if (mysqli_query($conn, $sql) && $status === 'approved') {
        // Fetch app details for calculation
        $app_query = mysqli_query($conn, "SELECT * FROM applications WHERE application_id=$id");
        $app_data = mysqli_fetch_assoc($app_query);
        $details = json_decode($app_data['details'], true);
        $citizen_id = $app_data['user_id'];
        $type = $app_data['type'];
        
        $input_val = 0;
        $calc_info = "";
        
        if ($type == 'building') {
            $input_val = $details['area_sqft'] ?? 0;
            $calc_info = "Area: $input_val sq.ft";
        } elseif ($type == 'water') {
            $input_val = $details['units'] ?? 0;
            $calc_info = "Usage units: $input_val";
        } elseif ($type == 'trade') {
            $input_val = $details['business_scale'] ?? 'small';
            $calc_info = "Scale: " . ucfirst($input_val);
        }
        
        if ($input_val) {
            $amount = calculateTax($conn, $type, $input_val);
            $due_date = date('Y-m-d', strtotime('+30 days'));
            mysqli_query($conn, "INSERT INTO tax_records (citizen_id, tax_type, calculation_details, amount, total_amount, due_date, status) 
                                VALUES ($citizen_id, '$type', '$calc_info', $amount, $amount, '$due_date', 'pending')");
        }
    }
    
    // Fetch user details for email notification if status is approved or rejected
    if (in_array($status, ['approved', 'rejected'])) {
        $user_query = mysqli_query($conn, "SELECT u.email, u.name, a.type FROM applications a JOIN users u ON a.user_id = u.user_id WHERE a.application_id = $id");
        if ($user_data = mysqli_fetch_assoc($user_query)) {
            $to_email = $user_data['email'];
            $citizen_name = explode(' ', trim($user_data['name']))[0];
            $app_type = ucfirst($user_data['type']);
            
            $subject = "Update on your $app_type Application - D-GRAM";
            $title = "Application " . ucfirst($status);
            
            if ($status === 'approved') {
                $message_body = "Hello $citizen_name,<br><br>Good news! Your recent application for a <strong>$app_type</strong> service has been officially <strong>APPROVED</strong> by the Panchayat Administration.<br><br>Please log in to your dashboard to view the details or pay any associated fees.";
            } else {
                $message_body = "Hello $citizen_name,<br><br>Your recent application for a <strong>$app_type</strong> service has been <strong>REJECTED</strong>. <br><br>Official Remarks: <em>" . htmlspecialchars($remarks) . "</em><br><br>Please log in to your dashboard to review the remarks and re-apply if necessary.";
            }
            
            sendCitizenEmail($to_email, $subject, $title, $message_body);
        }
    }
    
    header("Location: manage_applications.php?msg=Status updated successfully");
    exit();
}

// Role-based filtering
$filter = $_GET['filter'] ?? 'all';
$query = "SELECT a.*, u.name as citizen_name, u.email as citizen_email, u.phone as citizen_phone, u.aadhar_number 
          FROM applications a 
          JOIN users u ON a.user_id = u.user_id";

if ($user_role === 'employee') {
    // Employees primarily see pending tasks
    if ($filter == 'all') {
        $query .= " WHERE a.status IN ('pending', 'under_review')";
    } else {
        $query .= " WHERE a.status='$filter'";
    }
} elseif ($user_role === 'admin') {
    // Admins primarily see verified tasks for final approval
    if ($filter == 'all') {
        $query .= " WHERE a.status IN ('verified', 'approved', 'rejected')";
    } else {
        $query .= " WHERE a.status='$filter'";
    }
}

$query .= " ORDER BY a.created_at DESC";
$result = mysqli_query($conn, $query);

require_once 'includes/header.php';
?>

<style>
    body { background-color: #f8fafc; }
    .admin-container { max-width: 1200px; margin: 120px auto 50px; padding: 0 1.5rem; }
    .page-header { background: white; padding: 1.5rem 2.5rem; border-radius: 12px; box-shadow: var(--shadow-sm); margin-bottom: 2rem; display: flex; justify-content: space-between; align-items: center; }
    .page-header h1 { color: var(--primary-blue); font-size: 1.8rem; margin: 0; }
    
    .filter-bar { display: flex; gap: 1rem; margin-bottom: 2rem; }
    .filter-btn { padding: 0.6rem 1.2rem; border-radius: 8px; text-decoration: none; font-weight: 600; font-size: 0.9rem; transition: all 0.3s; }
    .filter-btn.active { background: var(--primary-blue); color: white; }
    .filter-btn:not(.active) { background: white; color: var(--text-muted); border: 1px solid #e2e8f0; }
    
    .app-table-card { background: white; border-radius: 12px; box-shadow: var(--shadow-md); overflow: hidden; }
    .app-table { width: 100%; border-collapse: collapse; }
    .app-table th { background: #f1f5f9; color: #475569; padding: 1.2rem; text-align: left; font-weight: 700; border-bottom: 2px solid #e2e8f0; }
    .app-table td { padding: 1.2rem; border-bottom: 1px solid #f1f5f9; vertical-align: middle; }
    
    .status-pill { padding: 0.4rem 1rem; border-radius: 20px; font-size: 0.75rem; font-weight: 800; text-transform: uppercase; }
    .status-pending { background: #fef3c7; color: #92400e; }
    .status-verified { background: #e0f2fe; color: #0369a1; }
    .status-approved { background: #dcfce7; color: #166534; }
    .status-rejected { background: #fee2e2; color: #991b1b; }
    .status-under_review { background: #f3f4f6; color: #374151; }
    
    .action-btn { background: var(--primary-blue); color: white; padding: 0.5rem 1rem; border-radius: 6px; text-decoration: none; font-size: 0.85rem; font-weight: 600; cursor: pointer; border: none; }
    .doc-link { color: #3182ce; text-decoration: none; font-weight: 700; display: flex; align-items: center; gap: 5px; }
    .doc-link:hover { text-decoration: underline; }
</style>

<div class="admin-container">
    <div class="page-title-section" style="margin-bottom: 2rem;">
        <h2 style="color: #1e293b; display: flex; align-items: center; gap: 10px;">
            <i class="fa-solid fa-briefcase" style="color: var(--primary-blue);"></i> 
            <?php echo ucfirst($user_role); ?> Workstation
        </h2>
        <p style="color: #64748b;">Review and process citizen service requests.</p>
    </div>

    <div class="filter-bar">
        <a href="?filter=all" class="filter-btn <?php echo ($filter == 'all' ? 'active' : ''); ?>">Work Queue</a>
        <a href="?filter=pending" class="filter-btn <?php echo ($filter == 'pending' ? 'active' : ''); ?>">Pending</a>
        <a href="?filter=verified" class="filter-btn <?php echo ($filter == 'verified' ? 'active' : ''); ?>">Verified</a>
        <a href="?filter=approved" class="filter-btn <?php echo ($filter == 'approved' ? 'active' : ''); ?>">Approved</a>
    </div>

    <div class="app-table-card">
        <table class="app-table">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Citizen Details</th>
                    <th>Service Type</th>
                    <th>Status</th>
                    <th>Workflow Action</th>
                </tr>
            </thead>
            <tbody>
                <?php while($row = mysqli_fetch_assoc($result)): ?>
                    <tr>
                        <td style="font-weight: 700; color: #64748b;">#<?php echo $row['application_id']; ?></td>
                        <td>
                            <div style="font-weight: 700; color: #1e293b;"><?php echo htmlspecialchars($row['citizen_name'] ?? ''); ?></div>
                            <div style="font-size: 0.8rem; color: #64748b;">Phone: <?php echo htmlspecialchars($row['citizen_phone'] ?? ''); ?></div>
                        </td>
                        <td>
                            <strong style="text-transform: uppercase; color: var(--primary-blue); font-size: 0.8rem;">
                                <?php echo $row['type']; ?>
                            </strong>
                        </td>
                        <td>
                            <span class="status-pill status-<?php echo $row['status']; ?>">
                                <?php echo str_replace('_', ' ', $row['status']); ?>
                            </span>
                        </td>
                        <td>
                            <?php 
                            $safe_row = htmlspecialchars(json_encode($row), ENT_QUOTES, 'UTF-8');
                            ?>
                            <button onclick='showDetails(<?php echo $safe_row; ?>, "<?php echo $user_role; ?>")' class="action-btn">
                                <i class="fa-solid fa-magnifying-glass"></i> Inspect & Update
                            </button>
                        </td>
                    </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Details Modal -->
<div id="detailsModal" class="modal" style="display: none; position: fixed; inset: 0; background: rgba(0,0,0,0.6); z-index: 1100; backdrop-filter: blur(4px);">
    <div class="modal-content" style="background: white; width: 90%; max-width: 850px; margin: 40px auto; border-radius: 15px; overflow: hidden; box-shadow: 0 25px 50px -12px rgba(0,0,0,0.25);">
        <div class="modal-header" style="background: var(--primary-blue); color: white; padding: 1.5rem; display: flex; justify-content: space-between; align-items: center;">
            <h3 id="modalTitle">Application Inspection</h3>
            <span onclick="closeModal()" style="cursor: pointer; font-size: 1.5rem;"><i class="fa-solid fa-xmark"></i></span>
        </div>
        <div class="modal-body" style="padding: 2.5rem; overflow-y: auto; max-height: 80vh;">
            <div id="applicationInfo" style="display: grid; grid-template-columns: 1fr 1fr; gap: 2rem; margin-bottom: 2rem;"></div>
            
            <div id="jsonDetails" style="background: #f8fafc; padding: 1.5rem; border-radius: 12px; margin-bottom: 2rem; border: 1px solid #e2e8f0;">
                <h4 style="margin-top: 0; color: var(--primary-blue); margin-bottom: 1.5rem; border-bottom: 1px solid #e2e8f0; padding-bottom: 10px;"><i class="fa-solid fa-info-circle"></i> Service Specific Information</h4>
                <div id="specificFields" style="display: grid; grid-template-columns: 1fr 1fr; gap: 1.5rem;"></div>
            </div>

            <div id="workflowSection" style="background: #fffaf0; padding: 2rem; border-radius: 12px; border: 1px solid #feebc8;">
                <h4 id="workflowTitle" style="margin-top: 0; color: #c05621; margin-bottom: 1.5rem;">Decision & Remarks</h4>
                <form method="POST">
                    <input type="hidden" name="app_id" id="form_app_id">
                    <div class="form-group" style="margin-bottom: 1.5rem;">
                        <label style="font-weight: 700; display: block; margin-bottom: 0.5rem;">Decision</label>
                        <select name="status" id="action_select" class="form-control" style="width: 100%; padding: 0.8rem; border-radius: 8px; border: 1px solid #cbd5e0;" required></select>
                    </div>
                    <div class="form-group">
                        <label style="font-weight: 700; display: block; margin-bottom: 0.5rem;">Official Remarks (Mandatory for rejection)</label>
                        <textarea name="remarks" id="remarks_field" class="form-control" rows="3" style="width: 100%; padding: 0.8rem; border-radius: 8px; border: 1px solid #cbd5e0;" placeholder="Detail findings or reason for decision..." required></textarea>
                    </div>
                    <div style="display: flex; gap: 1rem; margin-top: 2rem;">
                        <button type="submit" name="update_status" class="btn btn-primary" style="flex: 1; padding: 1rem; background: var(--primary-blue); color: white; border: none; border-radius: 8px; font-weight: 700; cursor: pointer;">Update Status</button>
                        <button type="button" onclick="closeModal()" class="btn btn-outline" style="border: 1px solid #cbd5e0; flex: 0.5; padding: 1rem; border-radius: 8px; background: white; cursor: pointer;">Cancel</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
    function showDetails(app, role) {
        const modal = document.getElementById('detailsModal');
        const infoDiv = document.getElementById('applicationInfo');
        const specDiv = document.getElementById('specificFields');
        const actionSelect = document.getElementById('action_select');
        const workflowTitle = document.getElementById('workflowTitle');
        const remarksField = document.getElementById('remarks_field');
        
        document.getElementById('form_app_id').value = app.application_id;
        remarksField.value = app.remarks || "";
        
        // Basic Info
        infoDiv.innerHTML = `
            <div><label style="display:block; font-size: 0.7rem; color: #64748b; font-weight: 700; text-transform: uppercase;">Citizen Name</label><strong>${app.citizen_name}</strong></div>
            <div><label style="display:block; font-size: 0.7rem; color: #64748b; font-weight: 700; text-transform: uppercase;">Aadhar Number</label><strong>${app.aadhar_number || "N/A"}</strong></div>
            <div><label style="display:block; font-size: 0.7rem; color: #64748b; font-weight: 700; text-transform: uppercase;">Applied On</label><strong>${new Date(app.created_at).toLocaleDateString()}</strong></div>
            <div><label style="display:block; font-size: 0.7rem; color: #64748b; font-weight: 700; text-transform: uppercase;">Current Status</label><span class="status-pill status-${app.status}">${app.status.toUpperCase()}</span></div>
        `;

        // Service Specific JSON Info
        let details = {};
        try { details = JSON.parse(app.details); } catch(e) { details = { info: app.details }; }
        let specHtml = "";
        for (let [key, value] of Object.entries(details)) {
            let label = key.replace(/_/g, ' ').toUpperCase();
            let content = value;
            
            // Check if value is a filename (ends with extensions like .jpg, .png, .pdf)
            if (typeof value === 'string' && (value.includes('.') && (value.toLowerCase().endsWith('.jpg') || value.toLowerCase().endsWith('.png') || value.toLowerCase().endsWith('.pdf') || value.toLowerCase().endsWith('.jpeg')))) {
                content = `<a href="uploads/${value}" target="_blank" class="doc-link"><i class="fa-solid fa-file-lines"></i> View Document</a>`;
            }
            
            specHtml += `<div><label style="display:block; font-size: 0.7rem; color: #64748b;">${label}</label><strong>${content}</strong></div>`;
        }
        
        // Add direct document path if not in details
        if (app.document_path && !specHtml.includes(app.document_path)) {
            specHtml += `<div><label style="display:block; font-size: 0.7rem; color: #64748b;">PRIMARY DOCUMENT</label><strong><a href="uploads/${app.document_path}" target="_blank" class="doc-link"><i class="fa-solid fa-file-pdf"></i> View Primary Doc</a></strong></div>`;
        }
        
        specDiv.innerHTML = specHtml;

        // Workflow Logic
        let options = "";
        if (role === 'employee') {
            workflowTitle.innerHTML = `<i class="fa-solid fa-user-shield"></i> Employee Verification Stage`;
            options = `
                <option value="verified">Verify & Send to Admin</option>
                <option value="under_review">Needs Further Review</option>
                <option value="rejected">Reject Application</option>
            `;
        } else if (role === 'admin') {
            workflowTitle.innerHTML = `<i class="fa-solid fa-crown" style="color: #ecc94b;"></i> Admin Final Approval`;
            options = `
                <option value="approved">Grant Final Approval ✅</option>
                <option value="rejected">Reject Application ❌</option>
                <option value="under_review">Send back for Review 🔄</option>
            `;
        }
        actionSelect.innerHTML = options;

        modal.style.display = 'block';
    }

    function closeModal() { document.getElementById('detailsModal').style.display = 'none'; }
</script>

<?php require_once 'includes/footer.php'; ?>
