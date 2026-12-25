<?php
session_start();
require_once 'db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'citizen') {
    header("Location: login.php");
    exit();
}

$uid = $_SESSION['user_id'];

// Fetch Applications
$apps_res = mysqli_query($conn, "SELECT * FROM applications WHERE user_id = '$uid' ORDER BY created_at DESC");

// Fetch Complaints
$comps_res = mysqli_query($conn, "SELECT * FROM complaints WHERE user_id = '$uid' ORDER BY created_at DESC");

require_once 'includes/header.php';
?>

<style>
    body { background-color: #fdf5e6; }
    .status-container {
        max-width: 1000px;
        margin: 120px auto 50px;
        background: #fff;
        border-radius: 12px;
        box-shadow: 0 10px 30px rgba(0,0,0,0.1);
        padding: 2.5rem;
    }
    .status-header {
        border-bottom: 2px solid #edf2f7;
        margin-bottom: 2rem;
        padding-bottom: 1rem;
        display: flex;
        justify-content: space-between;
        align-items: center;
    }
    .status-header h2 { color: var(--primary-blue); font-size: 1.8rem; margin: 0; }
    
    .status-table { width: 100%; border-collapse: collapse; margin-bottom: 3rem; }
    .status-table th { background: var(--primary-blue); color: white; padding: 1rem; text-align: left; }
    .status-table td { padding: 1rem; border-bottom: 1px solid #edf2f7; vertical-align: middle; }
    
    .status-badge {
        padding: 0.4rem 0.8rem;
        border-radius: 20px;
        font-size: 0.8rem;
        font-weight: 700;
        text-transform: uppercase;
    }
    .status-pending { background: #fffaf0; color: #d69e2e; border: 1px solid #fbd38d; }
    .status-verified { background: #e0f2fe; color: #0369a1; border: 1px solid #7dd3fc; }
    .status-approved { background: #f0fff4; color: #2f855a; border: 1px solid #9ae6b4; }
    .status-rejected { background: #fff5f5; color: #c53030; border: 1px solid #feb2b2; }
    .status-under_review { background: #ebf8ff; color: #2b6cb0; border: 1px solid #90cdf4; }
    .status-completed { background: #f3f4f6; color: #374151; border: 1px solid #d1d5db; }
    .status-in_progress { background: #fefcbf; color: #744210; border: 1px solid #faf089; }
    .status-resolved { background: #c6f6d5; color: #22543d; border: 1px solid #9ae6b4; }
    
    .service-type { font-weight: 700; color: var(--primary-blue); text-transform: capitalize; }
    .empty-msg { text-align: center; color: #a0aec0; padding: 2rem; font-style: italic; }
</style>

<div class="container">
    <div class="status-container">
        <!-- Applications Section -->
        <div class="status-header">
            <h2><i class="fa-solid fa-file-invoice"></i> Service Applications</h2>
            <a href="services.php" class="btn btn-outline btn-sm">New Application</a>
        </div>
        
        <?php if (mysqli_num_rows($apps_res) > 0): ?>
            <table class="status-table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Service Type</th>
                        <th>Applied On</th>
                        <th>Status</th>
                        <th>Details</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while($app = mysqli_fetch_assoc($apps_res)): 
                        $details = json_decode($app['details'], true);
                    ?>
                        <tr>
                            <td>#<?php echo $app['application_id']; ?></td>
                            <td><span class="service-type"><?php echo $app['type']; ?> Approval</span></td>
                            <td><?php echo date('d M Y, h:i A', strtotime($app['created_at'])); ?></td>
                            <td>
                                <span class="status-badge status-<?php echo $app['status']; ?>">
                                    <?php 
                                        if ($app['status'] == 'verified') echo "Verified (Waiting for Admin)";
                                        else echo str_replace('_', ' ', $app['status']); 
                                    ?>
                                </span>
                            </td>
                            <td>
                                <?php $safe_details = htmlspecialchars(json_encode($details), ENT_QUOTES, 'UTF-8'); ?>
                                <button class="btn btn-outline" style="padding: 0.3rem 0.7rem; font-size: 0.8rem;" onclick='showDetails(<?php echo $safe_details; ?>, "<?php echo $app['type']; ?>")'>View Details</button>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        <?php else: ?>
            <div class="empty-msg">No service applications found.</div>
        <?php endif; ?>

        <!-- Complaints Section -->
        <div class="status-header" style="margin-top: 4rem;">
            <h2><i class="fa-solid fa-bullhorn"></i> My Complaints</h2>
            <a href="complaint.php" class="btn btn-outline btn-sm">New Complaint</a>
        </div>
        
        <?php if (mysqli_num_rows($comps_res) > 0): ?>
            <table class="status-table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Category</th>
                        <th>Subject</th>
                        <th>Status</th>
                        <th>Response</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while($comp = mysqli_fetch_assoc($comps_res)): ?>
                        <tr>
                            <td>#<?php echo $comp['complaint_id']; ?></td>
                            <td><span style="text-transform: capitalize; font-weight: 600;"><?php echo $comp['category']; ?></span></td>
                            <td><?php echo htmlspecialchars($comp['subject'] ?? ''); ?></td>
                            <td>
                                <span class="status-badge status-<?php echo $comp['status']; ?>">
                                    <?php echo str_replace('_', ' ', $comp['status']); ?>
                                </span>
                            </td>
                            <td>
                                <?php if ($comp['response']): ?>
                                    <span style="font-size: 0.9rem; color: #4a5568;"><?php echo htmlspecialchars($comp['response'] ?? ''); ?></span>
                                <?php else: ?>
                                    <span style="font-style: italic; color: #a0aec0; font-size: 0.85rem;">Awaiting response...</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        <?php else: ?>
            <div class="empty-msg">No complaints registered.</div>
        <?php endif; ?>
    </div>
</div>

<!-- Details Modal -->
<div id="detailsModal" class="modal" style="display: none; position: fixed; inset: 0; background: rgba(0,0,0,0.6); z-index: 1100; backdrop-filter: blur(4px);">
    <div class="modal-content" style="background: white; width: 90%; max-width: 600px; margin: 80px auto; border-radius: 12px; overflow: hidden; box-shadow: 0 25px 50px -12px rgba(0,0,0,0.25);">
        <div class="modal-header" style="background: var(--primary-blue); color: white; padding: 1.2rem 1.5rem; display: flex; justify-content: space-between; align-items: center;">
            <h3 id="modalTitle" style="margin: 0; font-size: 1.2rem;"><i class="fa-solid fa-list"></i> Application Details</h3>
            <span onclick="closeModal()" style="cursor: pointer; font-size: 1.2rem;"><i class="fa-solid fa-xmark"></i></span>
        </div>
        <div class="modal-body" style="padding: 2rem; overflow-y: auto; max-height: 70vh;">
            <div id="specificFields" style="display: grid; grid-template-columns: 1fr; gap: 1rem;"></div>
        </div>
        <div style="padding: 1rem 2rem; background: #f8fafc; text-align: right; border-top: 1px solid #edf2f7;">
            <button class="btn btn-primary" onclick="closeModal()">Close</button>
        </div>
    </div>
</div>

<script>
    function showDetails(detailsObj, type) {
        const modal = document.getElementById('detailsModal');
        const specDiv = document.getElementById('specificFields');
        const title = document.getElementById('modalTitle');
        
        title.innerHTML = `<i class="fa-solid fa-list"></i> ${type.charAt(0).toUpperCase() + type.slice(1)} Application Details`;
        
        let html = '';
        if (detailsObj && typeof detailsObj === 'object') {
            for (let key in detailsObj) {
                let value = detailsObj[key];
                let label = key.replace(/_/g, ' ').toUpperCase();
                html += `
                    <div style="background: #f8fafc; padding: 1rem; border-radius: 8px; border: 1px solid #e2e8f0; display: flex; flex-direction: column;">
                        <span style="font-size: 0.75rem; color: #64748b; font-weight: 700; margin-bottom: 0.3rem;">${label}</span>
                        <span style="color: #1e293b; font-size: 1rem;">${value || 'N/A'}</span>
                    </div>
                `;
            }
        } else {
            html = `<p style="color: #64748b;">No extra details available.</p>`;
        }
        
        specDiv.innerHTML = html;
        modal.style.display = 'block';
    }

    function closeModal() {
        document.getElementById('detailsModal').style.display = 'none';
    }
</script>

<?php require_once 'includes/footer.php'; ?>
