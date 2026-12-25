<?php
session_start();
require_once 'db.php';
require_once 'includes/tax_functions.php';
if (file_exists(__DIR__ . '/config.php')) {
    require_once __DIR__ . '/config.php';
}

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'citizen') {
    header("Location: login.php");
    exit();
}

$uid = $_SESSION['user_id'];
updateOverdueTax($conn);

$active_tab = $_GET['type'] ?? 'all';

// Handle Simulated Payment
if (isset($_POST['pay_tax'])) {
    $id = intval($_POST['tax_id']);
    $payment_id = mysqli_real_escape_string($conn, $_POST['razorpay_payment_id'] ?? '');
    
    if (empty($payment_id)) {
        $error = "Payment validation failed. No transaction ID received.";
    } else {
        // Verify payment with Razorpay API
        $key_id = defined('RAZORPAY_KEY_ID') ? RAZORPAY_KEY_ID : (getenv('RAZORPAY_KEY_ID') ?: '');
        $key_secret = defined('RAZORPAY_KEY_SECRET') ? RAZORPAY_KEY_SECRET : (getenv('RAZORPAY_KEY_SECRET') ?: '');
        if (empty($key_id) || empty($key_secret)) {
            $error = "Payment gateway is not configured. Please copy config.example.php to config.php and set Razorpay keys.";
        } else {
        $url = "https://api.razorpay.com/v1/payments/" . $payment_id;
        
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_USERPWD, $key_id . ":" . $key_secret);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        $response = curl_exec($ch);
        curl_close($ch);
        
        $rzp_data = json_decode($response, true);
        
        if (isset($rzp_data['error'])) {
            $error = "Payment verification failed: " . $rzp_data['error']['description'];
        } elseif (isset($rzp_data['status']) && ($rzp_data['status'] == 'captured' || $rzp_data['status'] == 'authorized')) {
            $receipt = "ONL-" . strtoupper(bin2hex(random_bytes(4)));
            $date = date('Y-m-d');
            
            // Check if upi_id column exists, add it if it doesn't (repurposing for payment_id)
            $check_column = mysqli_query($conn, "SHOW COLUMNS FROM tax_records LIKE 'upi_id'");
            if (mysqli_num_rows($check_column) == 0) {
                mysqli_query($conn, "ALTER TABLE tax_records ADD COLUMN upi_id VARCHAR(255) DEFAULT NULL AFTER receipt_number");
            }
            
            mysqli_query($conn, "UPDATE tax_records SET status='paid', payment_date='$date', receipt_number='$receipt', upi_id='$payment_id' WHERE id=$id AND citizen_id=$uid");
            $msg = "Payment Successful! Transaction ID: $payment_id, Receipt: $receipt";
        } else {
            $error = "Payment not successful. Status: " . ($rzp_data['status'] ?? 'unknown');
        }
        }
    }
}

// Handle Self Assessment Payment
if (isset($_POST['self_assess_pay'])) {
    $type = mysqli_real_escape_string($conn, $_POST['tax_type']);
    $val = ($type == 'trade') ? mysqli_real_escape_string($conn, $_POST['trade_val']) : floatval($_POST['input_val']);
    $upi_id = mysqli_real_escape_string($conn, $_POST['upi_id']);
    
    if (empty($upi_id)) {
        $error = "UPI ID is required for payment processing.";
    } else {
        $amount = calculateTax($conn, $type, $val);
        
        $details = "";
        if ($type == 'building') $details = "Area: $val sq.ft";
        if ($type == 'trade') {
            $details = "Business Type: " . ucfirst(str_replace('_', ' ', $val));
        }
        if ($type == 'water') $details = "Usage: $val Units";
        
        $due_date = date('Y-m-d');
        $receipt = "ONL-SELF-" . strtoupper(bin2hex(random_bytes(4)));
        
        $sql = "INSERT INTO tax_records (citizen_id, tax_type, calculation_details, amount, total_amount, due_date, status, payment_date, receipt_number, upi_id) 
                VALUES ($uid, '$type', '$details', $amount, $amount, '$due_date', 'paid', '$due_date', '$receipt', '$upi_id')";
        mysqli_query($conn, $sql);
        $msg = "Self Assessment Payment Successful! Receipt Number: $receipt";
    }
    
    $msg = "Self-Assessment Payment Successful! Receipt Number: $receipt";
}

// Build query based on category
$query = "SELECT * FROM tax_records WHERE citizen_id = $uid ";
if ($active_tab !== 'all') {
    $query .= " AND tax_type = '" . mysqli_real_escape_string($conn, $active_tab) . "' ";
}
$query .= " ORDER BY id DESC";
$taxes = mysqli_query($conn, $query);

$summary = mysqli_fetch_assoc(mysqli_query($conn, "SELECT 
    SUM(CASE WHEN status IN ('pending', 'overdue') THEN total_amount ELSE 0 END) as total_payable,
    COUNT(CASE WHEN status = 'overdue' THEN 1 END) as overdue_count
FROM tax_records WHERE citizen_id = $uid"));

require_once 'includes/header.php';
?>

<style>
    :root { --primary-blue: #004a99; --accent-orange: #f6ad55; }
    body { background-color: #f7fafc; }
    .citizen-tax-container { max-width: 1100px; margin: 120px auto 50px; padding: 0 1.5rem; }
    
    .category-tabs { display: flex; gap: 15px; margin-bottom: 2rem; overflow-x: auto; padding-bottom: 10px; }
    .cat-btn { 
        padding: 0.8rem 1.5rem; background: white; border: 1px solid #e2e8f0; border-radius: 12px; 
        color: #64748b; font-weight: 700; text-decoration: none; display: flex; align-items: center; gap: 10px;
        transition: all 0.3s; white-space: nowrap;
    }
    .cat-btn.active { background: var(--primary-blue); color: white; border-color: var(--primary-blue); transform: translateY(-2px); box-shadow: 0 4px 12px rgba(0, 74, 153, 0.2); }
    .cat-btn i { font-size: 1.1rem; }

    .tax-grid-layout { display: grid; grid-template-columns: 2.5fr 1fr; gap: 2rem; }
    .bill-card { background: white; padding: 1.8rem; border-radius: 18px; box-shadow: 0 4px 6px rgba(0,0,0,0.03); margin-bottom: 1.5rem; border-left: 6px solid #e2e8f0; position: relative; }
    .bill-card.status-paid { border-left-color: #48bb78; }
    .bill-card.status-pending { border-left-color: #f6ad55; }
    .bill-card.status-overdue { border-left-color: #e53e3e; }
    
    .bill-details { display: grid; grid-template-columns: repeat(2, 1fr); gap: 1.5rem; margin-top: 1rem; }
    .bill-label { font-size: 0.75rem; color: #94a3b8; text-transform: uppercase; font-weight: 700; }
    .bill-value { font-size: 1rem; color: #2d3748; font-weight: 600; }

    .receipt-link { 
        display: inline-flex; align-items: center; gap: 8px; color: var(--primary-blue); 
        text-decoration: none; font-weight: 700; font-size: 0.85rem; padding: 8px 15px; 
        background: #ebf8ff; border-radius: 8px; transition: 0.2s;
    }
    .receipt-link:hover { background: #bee3f8; }

    .action-badge { position: absolute; top: 1.5rem; right: 1.5rem; }
</style>

<div class="citizen-tax-container">
    <div class="page-header" style="margin-bottom: 3rem;">
        <h2 style="color: #1a365d; display: flex; align-items: center; gap: 15px; font-size: 2rem;">
            <i class="fa-solid fa-file-invoice-dollar" style="color: var(--primary-blue);"></i> Service Payments
        </h2>
        <p style="color: #718096;">Manage your building approvals, water connections, and trade license fees.</p>
    </div>

    <!-- Category Tabs -->
    <div class="category-tabs">
        <a href="?type=all" class="cat-btn <?php echo $active_tab == 'all' ? 'active' : ''; ?>"><i class="fa-solid fa-list-ul"></i> All Payments</a>
        <a href="?type=building" class="cat-btn <?php echo $active_tab == 'building' ? 'active' : ''; ?>"><i class="fa-solid fa-building"></i> Building Tax</a>
        <a href="?type=water" class="cat-btn <?php echo $active_tab == 'water' ? 'active' : ''; ?>"><i class="fa-solid fa-droplet"></i> Water Connection</a>
        <a href="?type=trade" class="cat-btn <?php echo $active_tab == 'trade' ? 'active' : ''; ?>"><i class="fa-solid fa-shop"></i> Trade License</a>
    </div>

    <?php if(isset($msg)): ?>
        <div style="background: #c6f6d5; color: #22543d; padding: 1.2rem; border-radius: 12px; margin-bottom: 2rem; font-weight: 700; border-left: 5px solid #48bb78;">
            <i class="fa-solid fa-circle-check"></i> <?php echo $msg; ?>
        </div>
    <?php endif; ?>

    <div class="tax-grid-layout">
        <div>
            <?php if(mysqli_num_rows($taxes) > 0): ?>
                <?php while($row = mysqli_fetch_assoc($taxes)): ?>
                    <div class="bill-card status-<?php echo $row['status']; ?>">
                        <div style="display: flex; align-items: center; gap: 15px; margin-bottom: 1rem;">
                            <div style="width: 40px; height: 40px; border-radius: 10px; display: flex; align-items: center; justify-content: center; background: #f1f5f9; color: var(--primary-blue);">
                                <?php 
                                    if($row['tax_type'] == 'building') echo '<i class="fa-solid fa-building"></i>';
                                    elseif($row['tax_type'] == 'trade') echo '<i class="fa-solid fa-shop"></i>';
                                    else echo '<i class="fa-solid fa-droplet"></i>';
                                ?>
                            </div>
                            <div>
                                <h4 style="margin:0; text-transform: uppercase; font-size: 0.9rem; color: #1a365d;"><?php echo $row['tax_type']; ?> Service #<?php echo $row['id']; ?></h4>
                                <span style="font-size: 0.75rem; color: #94a3b8;">Created: <?php echo date('d M Y', strtotime($row['created_at'])); ?></span>
                            </div>
                        </div>

                        <div class="bill-details">
                            <div><div class="bill-label">Calculation Details</div><div class="bill-value"><?php echo $row['calculation_details']; ?></div></div>
                            <div><div class="bill-label">Fine Amount</div><div class="bill-value" style="color: #e53e3e;">₹<?php echo number_format($row['fine_amount']); ?></div></div>
                            <div><div class="bill-label">Due Date</div><div class="bill-value"><?php echo date('d M Y', strtotime($row['due_date'])); ?></div></div>
                            <div><div class="bill-label">Final Amount</div><div class="bill-value" style="font-size: 1.2rem; color: #1a365d; font-weight: 800;">₹<?php echo number_format($row['total_amount']); ?></div></div>
                        </div>

                        <div style="margin-top: 1.5rem; padding-top: 1.2rem; border-top: 1px solid #f1f5f9; display: flex; justify-content: space-between; align-items: center;">
                            <div>
                                <?php if($row['status'] == 'paid'): ?>
                                    <a href="tax_receipt.php?id=<?php echo $row['id']; ?>" target="_blank" class="receipt-link">
                                        <i class="fa-solid fa-file-pdf"></i> Download Receipt
                                    </a>
                                <?php endif; ?>
                            </div>
                            
                            <div class="action-section">
                                <?php if($row['status'] != 'paid'): ?>
                                    <form method="POST" style="display:inline;" id="pay_form_<?php echo $row['id']; ?>">
                                        <input type="hidden" name="tax_id" value="<?php echo $row['id']; ?>">
                                        <input type="hidden" name="razorpay_payment_id" id="rzp_id_<?php echo $row['id']; ?>">
                                        <button type="button" onclick="openRazorpay(<?php echo $row['id']; ?>, <?php echo $row['total_amount']; ?>, '<?php echo $row['tax_type']; ?> Service Tax')" class="btn btn-primary" style="padding: 0.7rem 2.5rem; background: #2f855a; font-weight: 700; border: none; border-radius: 10px; box-shadow: 0 4px 12px rgba(47, 133, 90, 0.2);">
                                            <i class="fa-solid fa-credit-card"></i> Pay Now
                                        </button>
                                        <button type="submit" name="pay_tax" id="submit_btn_<?php echo $row['id']; ?>" style="display:none;"></button>
                                    </form>
                                <?php else: ?>
                                    <div style="display: flex; align-items: center; gap: 8px; color: #48bb78; font-weight: 800;">
                                        <i class="fa-solid fa-circle-check"></i> PAYMENT COMPLETED
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                <?php endwhile; ?>
            <?php else: ?>
                <div style="text-align:center; padding: 5rem; background: white; border-radius: 20px; box-shadow: 0 4px 6px rgba(0,0,0,0.02);">
                    <i class="fa-solid fa-folder-open" style="font-size: 6rem; color: #cbd5e0; margin-bottom: 1.5rem; display: block;"></i>
                    <h3 style="color: #1a365d;">No <?php echo $active_tab !== 'all' ? ucfirst($active_tab) : ''; ?> records found.</h3>
                    <p style="color: #718096;">You don't have any outstanding or past bills for this category.</p>
                </div>
            <?php endif; ?>
        </div>

        <div>
            <div style="background: var(--primary-blue); color: white; padding: 2rem; border-radius: 20px; box-shadow: 0 10px 20px rgba(0, 74, 153, 0.1); margin-bottom: 2rem;">
                <h4 style="margin-top: 0; color: #ebf8ff; opacity: 0.8;">Outstanding Balance</h4>
                <div style="font-size: 2.2rem; font-weight: 800; margin: 0.5rem 0;">₹<?php echo number_format($summary['total_payable'] ?? 0); ?></div>
                <div style="background: rgba(255,255,255,0.1); padding: 10px 15px; border-radius: 8px; font-size: 0.85rem; margin-top: 1rem;">
                    <i class="fa-solid fa-warning" style="color: #f6ad55;"></i> Overdue Items: <?php echo $summary['overdue_count'] ?? 0; ?>
                </div>
            </div>

            <!-- Tax Estimator tool -->
            <form method="POST" style="background: white; padding: 1.5rem; border-radius: 18px; border: 1.5px solid #edf2f7; margin-bottom: 2rem;">
                <h4 style="margin-top:0;"><i class="fa-solid fa-calculator" style="color: var(--primary-blue);"></i> Calculate & Pay Tax</h4>
                <p style="font-size: 0.8rem; color: #718096; margin-bottom: 1rem;">Self-assess and pay your service fees instantly.</p>
                
                <div style="margin-bottom: 1rem;">
                    <label style="font-size: 0.75rem; font-weight: 700; color: #4a5568;">Service Type</label>
                    <select id="est_type" name="tax_type" class="form-control" style="width:100%; padding: 0.5rem; border-radius: 8px; font-size: 0.85rem;" onchange="updateEstLabel()" required>
                        <option value="building">Building (per sq.ft)</option>
                        <option value="water">Water (per unit)</option>
                        <option value="trade">Trade License</option>
                    </select>
                </div>

                <div id="est_val_grp" style="margin-bottom: 1rem;">
                    <label id="est_label" style="font-size: 0.75rem; font-weight: 700; color: #4a5568;">Area (sq.ft)</label>
                    <input type="number" id="est_val" name="input_val" class="form-control" style="width:100%; padding: 0.5rem; border-radius: 8px; font-size: 0.85rem;" placeholder="e.g. 500" oninput="runEst()">
                </div>

                <div id="est_trade_grp" style="margin-bottom: 1rem; display:none;">
                    <label style="font-size: 0.75rem; font-weight: 700; color: #4a5568;">Business Size</label>
                    <select id="est_trade_size" name="trade_val" class="form-control" style="width:100%; padding: 0.5rem; border-radius: 8px; font-size: 0.85rem;" onchange="runEst()">
                        <option value="small_shop">Small Shop (₹1,000)</option>
                        <option value="medium_business">Medium Business (₹3,000)</option>
                        <option value="large_business">Large Business (₹5,000)</option>
                    </select>
                </div>

                <div style="text-align: center; margin-bottom: 1.5rem; display: block;" id="qr_container">
                    <p style="font-size: 0.75rem; font-weight: 700; color: #4a5568; margin-bottom: 8px;"><i class="fa-solid fa-qrcode"></i> Scan to Pay via UPI</p>
                    <img id="upi_qr" src="https://api.qrserver.com/v1/create-qr-code/?size=150x150&data=upi://pay?pa=dgram@upi%26pn=DGRAM%20Services%26am=0" alt="UPI QR Code" style="border: 2px solid #edf2f7; border-radius: 10px; padding: 5px; width: 150px; height: 150px; transition: 0.3s; opacity: 0.5;">
                    <p id="qr_hint" style="font-size: 0.7rem; color: #718096; margin-top: 5px;">Enter calculation details to generate your payable QR code.</p>
                </div>

                <div style="margin-bottom: 1rem;">
                    <label style="font-size: 0.75rem; font-weight: 700; color: #4a5568;">UPI Transaction ID / UPI ID *</label>
                    <input type="text" name="upi_id" class="form-control" style="width:100%; padding: 0.5rem; border-radius: 8px; font-size: 0.85rem;" placeholder="e.g. yourname@upi or 123456789012" required>
                </div>

                <div style="background: #f8fafc; padding: 1rem; border-radius: 10px; text-align: center; margin-bottom: 1rem;">
                    <div style="font-size: 0.7rem; color: #64748b; font-weight: 700; text-transform: uppercase;">Total Amount to Pay</div>
                    <div id="est_result" style="font-size: 1.5rem; font-weight: 800; color: var(--primary-blue);">₹0</div>
                </div>
                
                <button type="submit" name="self_assess_pay" class="btn btn-primary" style="width:100%; padding: 0.8rem; background: #2f855a; border: none; border-radius: 8px; font-weight: 700; box-shadow: 0 4px 12px rgba(47, 133, 90, 0.2);">
                    <i class="fa-solid fa-credit-card"></i> Pay Now
                </button>
            </form>

            <!-- Help Section -->
            <div style="background: white; padding: 1.5rem; border-radius: 18px; border: 1.5px solid #edf2f7;">
                <h4 style="margin-top:0;">Need Assistance?</h4>
                <p style="font-size: 0.85rem; color: #718096; margin-bottom: 1.5rem;">If you see a discrepancy in your bills or have issues with payment, please contact our helpdesk.</p>
                <a href="contact.php" style="color: var(--primary-blue); font-weight: 700; text-decoration: none; font-size: 0.9rem;">
                    Contact Support <i class="fa-solid fa-arrow-right" style="font-size: 0.75rem;"></i>
                </a>
            </div>
        </div>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>

<?php
$rates = [];
$res_rates = mysqli_query($conn, "SELECT * FROM tax_settings");
while ($r = mysqli_fetch_assoc($res_rates)) {
    $rates[$r['tax_type']][$r['category']] = $r['rate'];
}
?>
<script src="https://checkout.razorpay.com/v1/checkout.js"></script>
<script>
// Razorpay Integration
function openRazorpay(taxId, amount, description) {
    var options = {
        "key": "<?php echo htmlspecialchars(defined('RAZORPAY_KEY_ID') ? RAZORPAY_KEY_ID : (getenv('RAZORPAY_KEY_ID') ?: ''), ENT_QUOTES, 'UTF-8'); ?>",
        "amount": amount * 100, // Amount is in paise
        "currency": "INR",
        "name": "D-GRAM Panchayat Services",
        "description": description,
        "image": "img/karnataka_logo.jpg",
        "handler": function (response){
            // Save payment ID and submit form
            document.getElementById('rzp_id_' + taxId).value = response.razorpay_payment_id;
            document.getElementById('submit_btn_' + taxId).click();
        },
        "theme": {
            "color": "#004a99"
        }
    };
    var rzp1 = new Razorpay(options);
    rzp1.open();
}

const taxRates = <?php echo json_encode($rates); ?>;


function updateEstLabel() {
    const type = document.getElementById('est_type').value;
    const label = document.getElementById('est_label');
    const valGrp = document.getElementById('est_val_grp');
    const tradeGrp = document.getElementById('est_trade_grp');
    const estValInput = document.getElementById('est_val');
    
    if (type === 'trade') {
        valGrp.style.display = 'none';
        tradeGrp.style.display = 'block';
        estValInput.required = false;
    } else {
        valGrp.style.display = 'block';
        tradeGrp.style.display = 'none';
        label.innerText = type === 'building' ? 'Area (sq.ft)' : 'Usage (Units)';
        estValInput.required = true;
    }
    runEst();
}

function runEst() {
    const type = document.getElementById('est_type').value;
    const resultDisp = document.getElementById('est_result');
    let total = 0;
    
    if (type === 'trade') {
        const size = document.getElementById('est_trade_size').value;
        total = parseFloat(taxRates['trade'][size]) || 0;
    } else if (type === 'building') {
        const val = parseFloat(document.getElementById('est_val').value) || 0;
        const rate = parseFloat(taxRates['building']['rate_per_sqft']) || 0;
        const pct = parseFloat(taxRates['building']['tax_percentage']) || 10;
        total = val * rate * (pct / 100);
    } else if (type === 'water') {
        const val = parseFloat(document.getElementById('est_val').value) || 0;
        const rate = parseFloat(taxRates['water']['rate_per_unit']) || 0;
        total = val * rate;
    }
    
    resultDisp.innerText = '₹' + total.toLocaleString();
    
    // Update QR Code
    const qrImg = document.getElementById('upi_qr');
    const qrHint = document.getElementById('qr_hint');
    if (total > 0) {
        qrImg.src = 'https://api.qrserver.com/v1/create-qr-code/?size=150x150&data=upi://pay?pa=dgram@upi%26pn=DGRAM%20Services%26am=' + total.toFixed(2);
        qrImg.style.opacity = '1';
        qrHint.style.display = 'none';
    } else {
        qrImg.src = 'https://api.qrserver.com/v1/create-qr-code/?size=150x150&data=upi://pay?pa=dgram@upi%26pn=DGRAM%20Services%26am=0';
        qrImg.style.opacity = '0.5';
        qrHint.style.display = 'block';
    }
}
</script>
