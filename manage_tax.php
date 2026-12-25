<?php
session_start();
require_once 'db.php';
require_once 'includes/tax_functions.php';

if (!isset($_SESSION['user_id']) || !in_array($_SESSION['role'], ['admin', 'employee'])) {
    header("Location: login.php");
    exit();
}

$role = $_SESSION['role'];

updateOverdueTax($conn); // Auto-update fine status on load

$msg = "";
$active_tab = $_GET['tab'] ?? 'dashboard';

// Handle Tax Setting Update
if (isset($_POST['update_rates'])) {
    foreach ($_POST['rates'] as $id => $rate) {
        mysqli_query($conn, "UPDATE tax_settings SET rate = " . floatval($rate) . " WHERE id = " . intval($id));
    }
    header("Location: manage_tax.php?tab=settings&msg=Rates updated successfully");
    exit();
}

// Handle Bill Generation
if (isset($_POST['generate_bill'])) {
    $citizen_id = intval($_POST['citizen_id']);
    $type = mysqli_real_escape_string($conn, $_POST['tax_type']);
    $val = floatval($_POST['input_val']);
    $due_date = mysqli_real_escape_string($conn, $_POST['due_date']);
    
    $amount = calculateTax($conn, $type, $val);
    $details = "";
    if ($type == 'building') $details = "Area: $val sq.ft";
    if ($type == 'trade') $details = "Business Type: $val"; // In this case $val is the category string from POST
    if ($type == 'water') $details = "Usage: $val Units";
    
    // In trade case, val might be the category name
    if($type == 'trade') {
        $category = mysqli_real_escape_string($conn, $_POST['trade_category']);
        $amount = calculateTax($conn, 'trade', $category);
        $details = "Business Type: " . ucfirst(str_replace('_', ' ', $category));
    }

    $sql = "INSERT INTO tax_records (citizen_id, tax_type, calculation_details, amount, total_amount, due_date, status) 
            VALUES ($citizen_id, '$type', '$details', $amount, $amount, '$due_date', 'pending')";
    
    if (mysqli_query($conn, $sql)) {
        header("Location: manage_tax.php?tab=billing&msg=Bill generated successfully");
        exit();
    }
}

// Handle Payment
if (isset($_POST['record_payment'])) {
    $id = intval($_POST['tax_id']);
    $receipt = mysqli_real_escape_string($conn, $_POST['receipt']);
    $date = date('Y-m-d');
    mysqli_query($conn, "UPDATE tax_records SET status='paid', payment_date='$date', receipt_number='$receipt' WHERE id=$id");
    header("Location: manage_tax.php?msg=Payment recorded");
    exit();
}

$stats = getTaxStats($conn);
$settings = mysqli_query($conn, "SELECT * FROM tax_settings");
$taxes = mysqli_query($conn, "SELECT t.*, u.name as citizen_name FROM tax_records t JOIN users u ON t.citizen_id = u.user_id ORDER BY t.id DESC");
$citizens = mysqli_query($conn, "SELECT user_id, name FROM users WHERE role='citizen'");

require_once 'includes/header.php';
?>

<style>
    :root { --primary-green: #38a169; --bg-light: #f8fafc; }
    body { background-color: var(--bg-light); }
    .tax-container { max-width: 1200px; margin: 120px auto 50px; padding: 0 1.5rem; }
    
    .tab-nav { display: flex; gap: 10px; margin-bottom: 2rem; border-bottom: 2px solid #e2e8f0; padding-bottom: 10px; }
    .tab-btn { padding: 0.8rem 1.5rem; border-radius: 8px; font-weight: 700; color: #64748b; text-decoration: none; transition: all 0.2s; }
    .tab-btn.active { background: var(--primary-green); color: white; }
    
    .tax-card { background: white; padding: 1.5rem; border-radius: 12px; box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1); }
    .stat-box { display: grid; grid-template-columns: repeat(4, 1fr); gap: 1.5rem; margin-bottom: 2rem; }
    .stat-item { background: white; padding: 1.5rem; border-radius: 12px; display: flex; align-items: center; gap: 1rem; box-shadow: 0 1px 3px rgba(0,0,0,0.1); }
    .stat-item .icon { width: 45px; height: 45px; border-radius: 10px; display: flex; align-items: center; justify-content: center; font-size: 1.2rem; }
    
    .table-custom { width: 100%; border-collapse: collapse; margin-top: 1rem; }
    .table-custom th { background: #f1f5f9; padding: 1rem; text-align: left; color: #475569; font-size: 0.85rem; }
    .table-custom td { padding: 1rem; border-bottom: 1px solid #f1f5f9; }
    
    .status-badge { padding: 0.3rem 0.8rem; border-radius: 20px; font-size: 0.7rem; font-weight: 800; text-transform: uppercase; }
    .status-paid { background: #dcfce7; color: #166534; }
    .status-pending { background: #fef3c7; color: #92400e; }
    .status-overdue { background: #fee2e2; color: #991b1b; }
</style>

<div class="tax-container">
    <div class="header-section" style="margin-bottom: 2.5rem;">
        <h2 style="display: flex; align-items: center; gap: 15px; color: #1e293b;">
            <i class="fa-solid fa-coins" style="color: var(--primary-green);"></i> Tax Administration System
        </h2>
        <p style="color: #64748b;">Manage revenue collection, set rates, and monitor citizen tax compliance.</p>
    </div>

    <!-- Tabs -->
    <div class="tab-nav">
        <a href="?tab=dashboard" class="tab-btn <?php echo $active_tab == 'dashboard' ? 'active' : ''; ?>">Dashboard</a>
        <?php if($role == 'admin'): ?>
            <a href="?tab=billing" class="tab-btn <?php echo $active_tab == 'billing' ? 'active' : ''; ?>">Generate Billing</a>
            <a href="?tab=settings" class="tab-btn <?php echo $active_tab == 'settings' ? 'active' : ''; ?>">Tax Settings</a>
        <?php endif; ?>
    </div>

    <?php if($active_tab == 'dashboard'): ?>
        <!-- Stats -->
        <div class="stat-box">
            <div class="stat-item">
                <div class="icon" style="background: #dcfce7; color: #166534;"><i class="fa-solid fa-vault"></i></div>
                <div><h4 style="margin:0; font-size:0.75rem; color:#64748b;">COLLECTED</h4><div style="font-size:1.25rem; font-weight:800;">₹<?php echo number_format($stats['collected']); ?></div></div>
            </div>
            <div class="stat-item">
                <div class="icon" style="background: #fef3c7; color: #92400e;"><i class="fa-solid fa-clock-rotate-left"></i></div>
                <div><h4 style="margin:0; font-size:0.75rem; color:#64748b;">PENDING</h4><div style="font-size:1.25rem; font-weight:800;">₹<?php echo number_format($stats['pending']); ?></div></div>
            </div>
            <div class="stat-item">
                <div class="icon" style="background: #fee2e2; color: #991b1b;"><i class="fa-solid fa-triangle-exclamation"></i></div>
                <div><h4 style="margin:0; font-size:0.75rem; color:#64748b;">OVERDUE</h4><div style="font-size:1.25rem; font-weight:800;"><?php echo $stats['overdue_count']; ?> Cases</div></div>
            </div>
            <div class="stat-item">
                <div class="icon" style="background: #e0f2fe; color: #0369a1;"><i class="fa-solid fa-hand-holding-dollar"></i></div>
                <div><h4 style="margin:0; font-size:0.75rem; color:#64748b;">FINES</h4><div style="font-size:1.25rem; font-weight:800;">₹<?php echo number_format($stats['total_fines']); ?></div></div>
            </div>
        </div>

        <!-- Recent Records -->
        <div class="tax-card">
            <h3 style="margin-top:0; margin-bottom:1.5rem; font-size:1.1rem;">Recent Tax Records</h3>
            <table class="table-custom">
                <thead>
                    <tr>
                        <th>Tax ID</th>
                        <th>Citizen</th>
                        <th>Type</th>
                        <th>Amount</th>
                        <th>Fine</th>
                        <th>Total</th>
                        <th>Status</th>
                        <th>Ref / Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while($row = mysqli_fetch_assoc($taxes)): ?>
                    <tr>
                        <td style="font-weight:700; color:#64748b;">#TX-<?php echo $row['id']; ?></td>
                        <td><div style="font-weight:700;"><?php echo htmlspecialchars($row['citizen_name']); ?></div></td>
                        <td><span style="text-transform: capitalize; font-size:0.85rem;"><?php echo $row['tax_type']; ?></span></td>
                        <td>₹<?php echo number_format($row['amount']); ?></td>
                        <td style="color:#e53e3e;">₹<?php echo number_format($row['fine_amount']); ?></td>
                        <td><strong style="color:#1e293b;">₹<?php echo number_format($row['total_amount']); ?></strong></td>
                        <td><span class="status-badge status-<?php echo $row['status']; ?>"><?php echo $row['status']; ?></span></td>
                        <td>
                            <?php if($row['status'] != 'paid'): ?>
                                <button onclick='openPaymentModal(<?php echo $row['id']; ?>, "<?php echo $row['citizen_name']; ?>", <?php echo $row['total_amount']; ?>)' class="btn btn-primary btn-sm">Pay</button>
                            <?php else: ?>
                                <div style="display: flex; flex-direction: column; gap: 5px;">
                                    <div style="font-size:0.75rem; color:#64748b;">Ref: <?php echo $row['receipt_number']; ?></div>
                                    <a href="tax_receipt.php?id=<?php echo $row['id']; ?>" target="_blank" class="btn btn-outline btn-sm" style="font-size: 0.7rem; padding: 2px 8px;"><i class="fa-solid fa-file-invoice"></i> Receipt</a>
                                </div>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>

    <?php elseif($active_tab == 'billing'): ?>
        <div class="tax-card" style="max-width: 600px; margin: 0 auto;">
            <h3 style="margin-top:0; margin-bottom:2rem;">Generate New Tax Bill</h3>
            <form method="POST">
                <div class="form-group" style="margin-bottom:1.5rem;">
                    <label style="display:block; margin-bottom:0.5rem; font-weight:700;">Select Citizen</label>
                    <select name="citizen_id" class="form-control" required style="width:100%; padding:0.8rem; border-radius:8px;">
                        <?php while($c = mysqli_fetch_assoc($citizens)): ?>
                            <option value="<?php echo $c['user_id']; ?>"><?php echo htmlspecialchars($c['name']); ?></option>
                        <?php endwhile; ?>
                    </select>
                </div>
                <div class="form-group" style="margin-bottom:1.5rem;">
                    <label style="display:block; margin-bottom:0.5rem; font-weight:700;">Tax Type</label>
                    <select name="tax_type" id="tax_type_sel" class="form-control" required style="width:100%; padding:0.8rem; border-radius:8px;" onchange="toggleInputs()">
                        <option value="building">Building Tax (sq.ft)</option>
                        <option value="trade">Trade License Fee</option>
                        <option value="water">Water Tax (Units)</option>
                    </select>
                </div>
                
                <div id="val_input_group" class="form-group" style="margin-bottom:1.5rem;">
                    <label id="val_label" style="display:block; margin-bottom:0.5rem; font-weight:700;">Total Area (sq.ft)</label>
                    <input type="number" name="input_val" class="form-control" style="width:100%; padding:0.8rem; border-radius:8px;" placeholder="Enter value">
                </div>

                <div id="trade_group" class="form-group" style="margin-bottom:1.5rem; display:none;">
                    <label style="display:block; margin-bottom:0.5rem; font-weight:700;">Business Size</label>
                    <select name="trade_category" class="form-control" style="width:100%; padding:0.8rem; border-radius:8px;">
                        <option value="small_shop">Small Shop</option>
                        <option value="medium_business">Medium Business</option>
                        <option value="large_business">Large Business</option>
                    </select>
                </div>

                <div class="form-group" style="margin-bottom:2rem;">
                    <label style="display:block; margin-bottom:0.5rem; font-weight:700;">Due Date</label>
                    <input type="date" name="due_date" class="form-control" required style="width:100%; padding:0.8rem; border-radius:8px;" value="<?php echo date('Y-m-d', strtotime('+30 days')); ?>">
                </div>

                <button type="submit" name="generate_bill" class="btn btn-primary" style="width:100%; padding:1rem; font-weight:800; background: var(--primary-green); border:none;">Generate & Send Bill</button>
            </form>
        </div>

    <?php elseif($active_tab == 'settings'): ?>
        <div class="tax-card" style="max-width: 700px; margin: 0 auto;">
            <h3 style="margin-top:0; margin-bottom:2rem;">Configure Tax Rates</h3>
            <form method="POST">
                <table class="table-custom">
                    <thead>
                        <tr>
                            <th>Tax Type</th>
                            <th>Category</th>
                            <th>Rate (₹)</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while($s = mysqli_fetch_assoc($settings)): ?>
                        <tr>
                            <td style="text-transform: capitalize;"><?php echo $s['tax_type']; ?></td>
                            <td><?php echo str_replace('_', ' ', $s['category']); ?></td>
                            <td>
                                <input type="number" step="0.01" name="rates[<?php echo $s['id']; ?>]" value="<?php echo $s['rate']; ?>" class="form-control" style="width:100px; padding:0.4rem; border-radius:5px; border:1px solid #cbd5e0;">
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
                <button type="submit" name="update_rates" class="btn btn-primary" style="margin-top:2rem; padding:1rem 2rem; background: var(--primary-green); border:none; border-radius:8px; font-weight:700;">Save All Rate Changes</button>
            </form>
        </div>
    <?php endif; ?>
</div>

<div id="payModal" style="display:none; position:fixed; inset:0; background:rgba(0,0,0,0.6); z-index:2000; backdrop-filter: blur(4px);">
    <div style="background:white; width:400px; margin: 15% auto; padding:2rem; border-radius:15px;">
        <h3>Record Offline Payment</h3>
        <p id="pay_info" style="color:#64748b; margin-bottom:1.5rem;"></p>
        <form method="POST">
            <input type="hidden" name="tax_id" id="pay_id">
            <div class="form-group" style="margin-bottom:1.2rem;">
                <label>Receipt Number</label>
                <input type="text" name="receipt" class="form-control" required style="width:100%; padding:0.8rem; border-radius:8px; border:1px solid #cbd5e0;">
            </div>
            <button type="submit" name="record_payment" class="btn btn-primary" style="width:100%; padding:0.8rem; background:var(--primary-green); border:none; border-radius:8px;">Confirm Payment</button>
            <button type="button" onclick="document.getElementById('payModal').style.display='none'" style="width:100%; margin-top:10px; background:none; border:none; color:#64748b; cursor:pointer;">Cancel</button>
        </form>
    </div>
</div>

<script>
function toggleInputs() {
    const type = document.getElementById('tax_type_sel').value;
    const valInput = document.getElementById('val_input_group');
    const tradeGroup = document.getElementById('trade_group');
    const label = document.getElementById('val_label');
    
    if (type === 'trade') {
        valInput.style.display = 'none';
        tradeGroup.style.display = 'block';
    } else {
        valInput.style.display = 'block';
        tradeGroup.style.display = 'none';
        label.innerText = type === 'building' ? 'Total Area (sq.ft)' : 'Water Usage (Units)';
    }
}

function openPaymentModal(id, name, amount) {
    document.getElementById('pay_id').value = id;
    document.getElementById('pay_info').innerText = "Recording collection of ₹" + amount + " from " + name;
    document.getElementById('payModal').style.display = 'block';
}
</script>

<?php require_once 'includes/footer.php'; ?>
