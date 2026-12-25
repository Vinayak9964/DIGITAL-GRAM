<?php
require_once 'db.php';

// Update applications status ENUM
$sql1 = "ALTER TABLE applications MODIFY COLUMN status ENUM('pending', 'under_review', 'verified', 'approved', 'rejected', 'completed') DEFAULT 'pending'";
if (mysqli_query($conn, $sql1)) {
    echo "Applications table updated successfully.<br>";
} else {
    echo "Error updating applications table: " . mysqli_error($conn) . "<br>";
}

// Ensure complaints status is correct
$sql2 = "ALTER TABLE complaints MODIFY COLUMN status ENUM('pending', 'in_progress', 'resolved') DEFAULT 'pending'";
if (mysqli_query($conn, $sql2)) {
    echo "Complaints table updated successfully.<br>";
} else {
    echo "Error updating complaints table: " . mysqli_error($conn) . "<br>";
}

echo "<br>Migration completed.";
?>
