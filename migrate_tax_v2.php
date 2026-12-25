<?php
require 'db.php';

// 1. Create tax_settings table
$sql1 = "CREATE TABLE IF NOT EXISTS tax_settings (
    id INT AUTO_INCREMENT PRIMARY KEY,
    tax_type ENUM('building', 'trade', 'water') NOT NULL,
    category VARCHAR(100) NOT NULL,
    rate DECIMAL(10,2) NOT NULL,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
)";
mysqli_query($conn, $sql1);

// 2. Insert default rates if empty
$check_settings = mysqli_query($conn, "SELECT COUNT(*) FROM tax_settings");
$count = mysqli_fetch_array($check_settings)[0];
if ($count == 0) {
    $sql2 = "INSERT INTO tax_settings (tax_type, category, rate) VALUES
    ('building', 'rate_per_sqft', 5.00),
    ('trade', 'small_shop', 1000.00),
    ('trade', 'medium_business', 3000.00),
    ('trade', 'large_business', 5000.00),
    ('water', 'rate_per_unit', 10.00)";
    mysqli_query($conn, $sql2);
}

// 3. Create tax_records table (Follow user's suggestion)
$sql3 = "CREATE TABLE IF NOT EXISTS tax_records (
    id INT AUTO_INCREMENT PRIMARY KEY,
    citizen_id INT NOT NULL,
    tax_type ENUM('building', 'trade', 'water') NOT NULL,
    calculation_details TEXT, -- Stores 'Area: 1000', 'Units: 50', etc.
    amount DECIMAL(10,2) NOT NULL,
    due_date DATE NOT NULL,
    status ENUM('pending', 'paid', 'overdue') DEFAULT 'pending',
    fine_amount DECIMAL(10,2) DEFAULT 0.00,
    total_amount DECIMAL(10,2) NOT NULL,
    payment_date DATE DEFAULT NULL,
    receipt_number VARCHAR(100) DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (citizen_id) REFERENCES users(user_id) ON DELETE CASCADE
)";
mysqli_query($conn, $sql3);

// 4. Optionally migrate old tax data if any
$check_old = mysqli_query($conn, "SHOW TABLES LIKE 'tax'");
if (mysqli_num_rows($check_old) > 0) {
    // Check if tax_records is empty
    $check_new = mysqli_query($conn, "SELECT COUNT(*) FROM tax_records");
    $new_count = mysqli_fetch_array($check_new)[0];
    if ($new_count == 0) {
        $migrate_sql = "INSERT INTO tax_records (citizen_id, tax_type, calculation_details, amount, due_date, status, fine_amount, total_amount, payment_date, receipt_number, created_at)
                        SELECT user_id, 'building', CONCAT('Area: ', area_sqft, ' sqft, Type: ', property_type), amount, DATE_ADD(created_at, INTERVAL 30 DAY), 
                        IF(payment_status='paid', 'paid', 'pending'), penalty, total_amount, payment_date, receipt_number, created_at FROM tax";
        mysqli_query($conn, $migrate_sql);
        echo "Migration from 'tax' to 'tax_records' completed.\n";
    }
}

echo "Database Migration Successful.\n";
?>
