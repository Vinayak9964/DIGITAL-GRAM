<?php
/**
 * Clean up dummy tax data from tax_records table
 * This script removes all dummy tax bills that were auto-generated
 * Run this once to clean up the database
 */

require_once 'db.php';

echo "<h2>Cleaning Dummy Tax Data</h2>";

// Check if gps_image column exists in tax_records table
$check_column = mysqli_query($conn, "SHOW COLUMNS FROM tax_records LIKE 'calculation_details'");
$has_calculation_details = mysqli_num_rows($check_column) > 0;

if ($has_calculation_details) {
    // Delete dummy tax records with specific calculation_details patterns
    $dummy_patterns = [
        'Area: 1000 sq.ft',
        'Usage: 50 Units',
        'Building Type: Residential',
        'Property Tax: Basic Rate',
        'Water Bill: Monthly Average',
        'Trade License: Small Business'
    ];
    
    $deleted_count = 0;
    
    foreach ($dummy_patterns as $pattern) {
        $sql = "DELETE FROM tax_records WHERE calculation_details LIKE '%$pattern%' AND status = 'pending'";
        $result = mysqli_query($conn, $sql);
        $deleted = mysqli_affected_rows($conn);
        $deleted_count += $deleted;
        
        if ($deleted > 0) {
            echo "<p style='color: green;'>✅ Deleted $deleted records with pattern: '$pattern'</p>";
        }
    }
    
    echo "<p style='color: blue; font-weight: bold;'>Total dummy tax records deleted: $deleted_count</p>";
    
} else {
    echo "<p style='color: orange;'>⚠️ No calculation_details column found in tax_records table</p>";
    echo "<p style='color: gray;'>No dummy data to clean up.</p>";
}

// Also clean up any test/dummy tax records
$sql = "DELETE FROM tax_records WHERE citizen_id IN (SELECT user_id FROM users WHERE email LIKE '%@test%' OR email LIKE '%dummy%')";
$result = mysqli_query($conn, $sql);
$test_deleted = mysqli_affected_rows($conn);

if ($test_deleted > 0) {
    echo "<p style='color: green;'>✅ Also deleted $test_deleted test/dummy tax records</p>";
}

echo "<hr>";
echo "<p style='color: green; font-weight: bold;'>✅ Dummy tax data cleanup completed!</p>";
echo "<p><a href='admin_dashboard.php' style='color: blue; text-decoration: none;'>← Back to Admin Dashboard</a></p>";

?>
