<?php
require 'db.php';

echo "Starting Tax Database Migration V3...\n";

// 1. Update ENUM in tax_settings
$sql1 = "ALTER TABLE tax_settings MODIFY COLUMN tax_type ENUM('building', 'trade', 'water', 'garbage', 'vehicle') NOT NULL";
if(mysqli_query($conn, $sql1)) {
    echo "Updated tax_settings ENUM.\n";
} else {
    echo "Error updating tax_settings ENUM: " . mysqli_error($conn) . "\n";
}

// 2. Update ENUM in tax_records
$sql2 = "ALTER TABLE tax_records MODIFY COLUMN tax_type ENUM('building', 'trade', 'water', 'garbage', 'vehicle') NOT NULL";
if(mysqli_query($conn, $sql2)) {
    echo "Updated tax_records ENUM.\n";
} else {
    echo "Error updating tax_records ENUM: " . mysqli_error($conn) . "\n";
}

// 3. Insert new settings if they don't exist
$settings = [
    ['building', 'tax_percentage', 10.00], // 10%
    ['garbage', 'sanitation_fee', 500.00], // 500 flat fee
    ['vehicle', 'vehicle_tax', 1000.00]   // 1000 flat fee
];

foreach ($settings as $s) {
    $type = $s[0];
    $cat = $s[1];
    $rate = $s[2];
    
    $check = mysqli_query($conn, "SELECT id FROM tax_settings WHERE tax_type='$type' AND category='$cat'");
    if(mysqli_num_rows($check) == 0) {
        $insert = "INSERT INTO tax_settings (tax_type, category, rate) VALUES ('$type', '$cat', $rate)";
        if(mysqli_query($conn, $insert)) {
            echo "Inserted $cat for $type with rate $rate.\n";
        } else {
            echo "Error inserting $cat: " . mysqli_error($conn) . "\n";
        }
    } else {
        echo "Setting $cat for $type already exists.\n";
    }
}

echo "Migration Complete.\n";
?>
