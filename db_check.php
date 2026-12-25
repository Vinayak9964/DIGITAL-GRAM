<?php
require_once 'db.php';
$r = mysqli_query($conn, 'DESCRIBE applications');
echo "<table border=1>";
while($row = mysqli_fetch_assoc($r)) {
    echo "<tr><td>".$row['Field']."</td><td>".$row['Type']."</td></tr>";
}
echo "</table>";
?>
