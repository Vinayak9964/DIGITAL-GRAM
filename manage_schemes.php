<?php
session_start();
require_once 'db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: login.php");
    exit();
}

if (isset($_POST['add_scheme'])) {
    $name = mysqli_real_escape_string($conn, $_POST['scheme_name']);
    $desc = mysqli_real_escape_string($conn, $_POST['description']);
    $last_date = $_POST['last_date'];
    
    mysqli_query($conn, "INSERT INTO schemes (scheme_name, description, last_date) VALUES ('$name', '$desc', '$last_date')");
    header("Location: manage_schemes.php"); exit();
}

if (isset($_GET['delete'])) {
    $scheme_id = (int)$_GET['delete'];
    mysqli_query($conn, "DELETE FROM schemes WHERE scheme_id = $scheme_id");
    header("Location: manage_schemes.php"); exit();
}

$schemes = mysqli_query($conn, "SELECT * FROM schemes ORDER BY scheme_id DESC");

require_once 'includes/header.php';
?>

<div class="container" style="padding-top: 100px;">
    <div style="display: flex; justify-content: space-between; align-items: center;">
        <h1>Manage Schemes</h1>
        <button onclick="document.getElementById('modal').style.display='block'" class="btn btn-primary">Add New Scheme</button>
    </div>

    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); gap: 2rem; margin-top: 2rem;">
        <?php while($row = mysqli_fetch_assoc($schemes)): ?>
        <div class="card" style="padding: 1.5rem; background: white;">
            <h3><?php echo htmlspecialchars($row['scheme_name']); ?></h3>
            <p style="margin: 1rem 0;"><?php echo htmlspecialchars($row['description']); ?></p>
            <p><strong>Last Date:</strong> <?php echo $row['last_date']; ?></p>
            <a href="?delete=<?php echo $row['scheme_id']; ?>" class="btn btn-outline" style="color: red; border-color: red;">Delete</a>
        </div>
        <?php endwhile; ?>
    </div>
</div>

<div id="modal" style="display:none; position:fixed; top:0; left:0; width:100%; height:100%; background:rgba(0,0,0,0.5); z-index:1000;">
    <div class="card" style="width: 450px; margin: 80px auto; padding: 2rem; background: white;">
        <h3>Add New Scheme</h3>
        <form method="POST">
            <div class="form-group">
                <label>Scheme Name</label>
                <input type="text" name="scheme_name" class="form-control" required>
            </div>
            <div class="form-group">
                <label>Description</label>
                <textarea name="description" class="form-control" required></textarea>
            </div>
            <div class="form-group">
                <label>Last Date</label>
                <input type="date" name="last_date" class="form-control" required>
            </div>
            <button type="submit" name="add_scheme" class="btn btn-primary" style="width: 100%;">Add Scheme</button>
            <button type="button" onclick="document.getElementById('modal').style.display='none';" class="btn btn-outline" style="width: 100%; margin-top: 10px;">Cancel</button>
        </form>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>
