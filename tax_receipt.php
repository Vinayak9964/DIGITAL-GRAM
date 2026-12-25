<?php
session_start();
require_once 'db.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$tax_id = intval($_GET['id'] ?? 0);
$uid = $_SESSION['user_id'];
$role = $_SESSION['role'];

// Fetch record
$sql = "SELECT t.*, u.name, u.phone, u.address, u.email 
        FROM tax_records t 
        JOIN users u ON t.citizen_id = u.user_id 
        WHERE t.id = $tax_id";

// Citizens can only see their own receipts
if ($role == 'citizen') {
    $sql .= " AND t.citizen_id = $uid";
}

$res = mysqli_query($conn, $sql);
$record = mysqli_fetch_assoc($res);

if (!$record || $record['status'] !== 'paid') {
    die("Receipt not available or record not found.");
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Payment Receipt - #<?php echo $record['receipt_number']; ?></title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;800&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Inter', sans-serif; background: #f5f7f9; padding: 50px; }
        .receipt-container { 
            background: white; 
            max-width: 800px; 
            margin: 0 auto; 
            padding: 50px; 
            border-radius: 20px; 
            box-shadow: 0 10px 40px rgba(0,0,0,0.1); 
            border: 1px solid #e2e8f0;
            position: relative;
            overflow: hidden;
        }
        .receipt-container::before {
            content: "PAID";
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%) rotate(-30deg);
            font-size: 15rem;
            color: rgba(72, 187, 120, 0.05);
            font-weight: 800;
            z-index: 0;
            pointer-events: none;
        }
        .header { display: flex; justify-content: space-between; align-items: start; margin-bottom: 50px; border-bottom: 2px solid #f1f5f9; padding-bottom: 30px; position: relative; z-index: 1; }
        .logo-section h1 { margin: 0; color: #1e3a8a; font-size: 1.5rem; letter-spacing: -1px; }
        .logo-section p { margin: 5px 0; color: #64748b; font-size: 0.85rem; text-transform: uppercase; font-weight: 600; }
        
        .receipt-meta { text-align: right; }
        .receipt-meta h2 { margin: 0; color: #1e293b; font-size: 2rem; }
        .receipt-meta p { margin: 5px 0; color: #64748b; font-size: 0.9rem; }

        .details-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 40px; margin-bottom: 50px; position: relative; z-index: 1; }
        .detail-block h3 { font-size: 0.75rem; color: #94a3b8; text-transform: uppercase; margin-bottom: 10px; border-bottom: 1px solid #f1f5f9; padding-bottom: 5px; }
        .detail-block p { font-size: 0.95rem; color: #1e293b; font-weight: 600; margin: 2px 0; }

        .items-table { width: 100%; border-collapse: collapse; margin-bottom: 40px; position: relative; z-index: 1; }
        .items-table th { background: #f8fafc; text-align: left; padding: 15px; font-size: 0.8rem; color: #64748b; border-radius: 8px 8px 0 0; }
        .items-table td { padding: 20px 15px; border-bottom: 1px solid #f1f5f9; }
        .bill-type { font-weight: 800; color: #1e3a8a; text-transform: uppercase; font-size: 0.9rem; }
        .bill-desc { color: #64748b; font-size: 0.8rem; margin-top: 5px; }

        .total-section { display: flex; justify-content: flex-end; position: relative; z-index: 1; }
        .total-box { width: 300px; background: #f8fafc; padding: 25px; border-radius: 12px; }
        .total-row { display: flex; justify-content: space-between; margin-bottom: 10px; font-size: 0.9rem; }
        .total-row.grand { border-top: 2px solid #e2e8f0; padding-top: 15px; margin-top: 15px; font-weight: 800; font-size: 1.2rem; color: #1e3a8a; }

        .footer { margin-top: 60px; padding-top: 30px; border-top: 2px dashed #f1f5f9; text-align: center; color: #94a3b8; font-size: 0.75rem; position: relative; z-index: 1; }
        
        .print-btn { 
            position: fixed; top: 20px; right: 20px; background: #1e3a8a; color: white; padding: 12px 25px; 
            border-radius: 50px; text-decoration: none; font-weight: 700; box-shadow: 0 10px 20px rgba(30, 58, 138, 0.2);
        }

        @media print {
            body { background: white; padding: 0; }
            .receipt-container { box-shadow: none; border: none; width: 100%; max-width: 100%; border-radius: 0; }
            .print-btn { display: none; }
        }
    </style>
</head>
<body>

    <a href="javascript:void(0)" onclick="window.print()" class="print-btn">Print Receipt</a>

    <div class="receipt-container">
        <div class="header">
            <div class="logo-section">
                <h1>Digital Gram Panchayat</h1>
                <p>D-GRAM</p>
                <div style="font-size: 0.75rem; color: #94a3b8; margin-top: 10px;">Official Karnataka Govt. Compliance</div>
            </div>
            <div class="receipt-meta">
                <p>OFFICIAL RECEIPT</p>
                <h2>#<?php echo $record['receipt_number']; ?></h2>
                <p>Issued on: <?php echo date('d M Y', strtotime($record['payment_date'])); ?></p>
            </div>
        </div>

        <div class="details-grid">
            <div class="detail-block">
                <h3>Billed To (Citizen)</h3>
                <p><?php echo htmlspecialchars($record['name'] ?? ''); ?></p>
                <p style="font-size: 0.8rem; font-weight: 400; color: #64748b;"><?php echo htmlspecialchars($record['phone'] ?? ''); ?></p>
                <p style="font-size: 0.8rem; font-weight: 400; color: #64748b;"><?php echo htmlspecialchars($record['address'] ?? ''); ?></p>
            </div>
            <div class="detail-block" style="text-align: right;">
                <h3>Panchayat Authority</h3>
                <p>Panchayat Office, Block 04</p>
                <p style="font-size: 0.8rem; font-weight: 400; color: #64748b;">Verification ID: GP-<?php echo strtoupper(substr(md5($record['id']), 0, 8)); ?></p>
            </div>
        </div>

        <table class="items-table">
            <thead>
                <tr>
                    <th>DESCRIPTION</th>
                    <th style="text-align: right;">AMOUNT</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td>
                        <div class="bill-type"><?php echo $record['tax_type']; ?> TAX // FEE</div>
                        <div class="bill-desc"><?php echo $record['calculation_details']; ?></div>
                        <div class="bill-desc">Fiscal Period: <?php echo date('Y', strtotime($record['created_at'])); ?>-<?php echo date('y', strtotime($record['created_at']))+1; ?></div>
                    </td>
                    <td style="text-align: right; font-weight: 600;">₹<?php echo number_format($record['amount'], 2); ?></td>
                </tr>
                <?php if($record['fine_amount'] > 0): ?>
                <tr>
                    <td>
                        <div class="bill-type" style="color: #e53e3e;">LATE PAYMENT PENALTY</div>
                        <div class="bill-desc">Applied for delay beyond <?php echo date('d M Y', strtotime($record['due_date'])); ?></div>
                    </td>
                    <td style="text-align: right; font-weight: 600; color: #e53e3e;">₹<?php echo number_format($record['fine_amount'], 2); ?></td>
                </tr>
                <?php endif; ?>
            </tbody>
        </table>

        <div class="total-section">
            <div class="total-box">
                <div class="total-row">
                    <span>Subtotal</span>
                    <span>₹<?php echo number_format($record['amount'], 2); ?></span>
                </div>
                <div class="total-row">
                    <span>Penalty / Fine</span>
                    <span>₹<?php echo number_format($record['fine_amount'], 2); ?></span>
                </div>
                <div class="total-row grand">
                    <span>TOTAL PAID</span>
                    <span>₹<?php echo number_format($record['total_amount'], 2); ?></span>
                </div>
            </div>
        </div>

        <div class="footer">
            <p>This is a computer-generated document and does not require a physical signature.</p>
            <p>For any queries, please visit the Panchayat office with this reference number.</p>
            <p style="margin-top: 15px; font-weight: 600; color: #cbd5e0;">D-GRAM PORTAL SECURE PAYMENT RECORD</p>
        </div>
    </div>

</body>
</html>
