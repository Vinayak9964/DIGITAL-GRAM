<?php
$conn = mysqli_connect('localhost', 'root', '', 'dgpms_db');
if (!$conn) {
    die("Connection failed: " . mysqli_connect_error());
}
$sql = "ALTER TABLE users ADD COLUMN otp VARCHAR(10) AFTER reset_token";
if (mysqli_query($conn, $sql)) {
    echo "SUCCESS: OTP column added.";
} else {
    echo "ERROR: " . mysqli_error($conn);
}
?>
