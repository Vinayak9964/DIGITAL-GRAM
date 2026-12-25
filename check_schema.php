<?php
$conn = mysqli_connect('localhost', 'root', '', 'dgpms_db');
if (!$conn) {
    die("Connection failed: " . mysqli_connect_error());
}
$res = mysqli_query($conn, "SELECT email, password FROM users LIMIT 10");
while($row = mysqli_fetch_assoc($res)) {
    echo $row['email'] . ' | ' . $row['password'] . PHP_EOL;
}
?>
