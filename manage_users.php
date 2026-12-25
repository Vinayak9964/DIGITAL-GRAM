<?php
session_start();
require_once 'db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: login.php");
    exit();
}

$success = "";
$error = "";

// Handle Add User
if (isset($_POST['add_user'])) {
    $name = mysqli_real_escape_string($conn, $_POST['name']);
    $email = mysqli_real_escape_string($conn, $_POST['email']);
    $password = md5($_POST['password']);
    $role = mysqli_real_escape_string($conn, $_POST['role']);
    $phone = mysqli_real_escape_string($conn, $_POST['phone']);
    
    $check = mysqli_query($conn, "SELECT email FROM users WHERE email='$email'");
    if (mysqli_num_rows($check) > 0) {
        $error = "User with this email already exists!";
    } else {
        $sql = "INSERT INTO users (name, email, password, role, phone) VALUES ('$name', '$email', '$password', '$role', '$phone')";
        if (mysqli_query($conn, $sql)) {
            $success = "User added successfully!";
        } else {
            $error = "Error adding user: " . mysqli_error($conn);
        }
    }
}

// Handle Delete User
if (isset($_GET['delete'])) {
    $id = intval($_GET['delete']);
    // Check if trying to delete self
    if ($id == $_SESSION['user_id']) {
        $error = "You cannot delete your own account!";
    } else {
        mysqli_query($conn, "DELETE FROM users WHERE user_id=$id");
        header("Location: manage_users.php?msg=User deleted");
        exit();
    }
}

$users = mysqli_query($conn, "SELECT * FROM users ORDER BY user_id DESC");

require_once 'includes/header.php';
?>

<style>
    body { background-color: #f8fafc; }
    .manage-users-container { max-width: 1200px; margin: 120px auto 50px; padding: 0 1.5rem; }
    .page-header { background: white; padding: 1.5rem 2.5rem; border-radius: 12px; box-shadow: var(--shadow-sm); margin-bottom: 2.5rem; display: flex; justify-content: space-between; align-items: center; }
    
    .user-table-card { background: white; border-radius: 12px; box-shadow: var(--shadow-md); overflow: hidden; }
    .user-table { width: 100%; border-collapse: collapse; }
    .user-table th { background: #f1f5f9; color: #475569; padding: 1.2rem; text-align: left; }
    .user-table td { padding: 1.2rem; border-bottom: 1px solid #f1f5f9; vertical-align: middle; }
    
    .role-badge { padding: 0.3rem 0.8rem; border-radius: 20px; font-size: 0.7rem; font-weight: 800; text-transform: uppercase; }
    .role-admin { background: #fee2e2; color: #991b1b; }
    .role-employee { background: #e0f2fe; color: #0369a1; }
    .role-citizen { background: #dcfce7; color: #166534; }
    
    .action-btn { padding: 0.4rem; border-radius: 6px; cursor: pointer; transition: all 0.2s; border: 1px solid transparent; background: transparent; }
    .btn-delete { color: #e53e3e; }
    .btn-delete:hover { background: #fff5f5; border-color: #feb2b2; }
</style>

<div class="manage-users-container">
    <div class="page-header">
        <div>
            <h1 style="color: #1e293b; margin: 0;"><i class="fa-solid fa-users-gear" style="color: #805ad5;"></i> User Administration</h1>
            <p style="color: #64748b; margin-top: 0.4rem;">Manage access controls for Citizens, Employees and Admins.</p>
        </div>
        <button onclick="document.getElementById('addUserModal').style.display='block'" class="btn btn-primary">
            <i class="fa-solid fa-user-plus"></i> Add New User
        </button>
    </div>

    <?php if($success): ?> <div style="background: #dcfce7; color: #166534; padding: 1rem; border-radius: 8px; margin-bottom: 1.5rem;"><?php echo $success; ?></div> <?php endif; ?>
    <?php if($error): ?> <div style="background: #fee2e2; color: #991b1b; padding: 1rem; border-radius: 8px; margin-bottom: 1.5rem;"><?php echo $error; ?></div> <?php endif; ?>

    <div class="user-table-card">
        <table class="user-table">
            <thead>
                <tr>
                    <th>Identity</th>
                    <th>Contact Info</th>
                    <th>System Role</th>
                    <th>Joined Date</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php while($row = mysqli_fetch_assoc($users)): ?>
                <tr>
                    <td>
                        <div style="display: flex; align-items: center; gap: 1rem;">
                            <img src="https://ui-avatars.com/api/?name=<?php echo urlencode($row['name']); ?>&background=random" style="width: 40px; height: 40px; border-radius: 50%;">
                            <div>
                                <div style="font-weight: 700; color: #1e293b;"><?php echo htmlspecialchars($row['name']); ?></div>
                                <div style="font-size: 0.75rem; color: #64748b;">UID: #<?php echo $row['user_id']; ?></div>
                            </div>
                        </div>
                    </td>
                    <td>
                        <div style="font-size: 0.9rem; color: #475569;"><i class="fa-regular fa-envelope"></i> <?php echo htmlspecialchars($row['email']); ?></div>
                        <div style="font-size: 0.8rem; color: #718096;"><i class="fa-solid fa-phone"></i> <?php echo htmlspecialchars($row['phone'] ?? 'N/A'); ?></div>
                    </td>
                    <td>
                        <span class="role-badge role-<?php echo $row['role']; ?>">
                            <?php echo $row['role']; ?>
                        </span>
                    </td>
                    <td style="font-size: 0.85rem; color: #64748b;">
                        <?php echo date('d M Y', strtotime($row['created_at'])); ?>
                    </td>
                    <td>
                        <div style="display: flex; gap: 0.5rem;">
                            <a href="?delete=<?php echo $row['user_id']; ?>" onclick="return confirm('Are you sure you want to remove this user?')" class="action-btn btn-delete" title="Remove User">
                                <i class="fa-solid fa-trash-can"></i>
                            </a>
                        </div>
                    </td>
                </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Add User Modal -->
<div id="addUserModal" style="display:none; position:fixed; inset:0; background:rgba(0,0,0,0.6); z-index:1100; backdrop-filter: blur(4px);">
    <div style="background: white; width: 500px; margin: 60px auto; border-radius: 15px; overflow: hidden; box-shadow: var(--shadow-xl);">
        <div style="background: #805ad5; color: white; padding: 1.5rem; display: flex; justify-content: space-between;">
            <h3 style="margin: 0;">Add New System User</h3>
            <span onclick="document.getElementById('addUserModal').style.display='none'" style="cursor: pointer;"><i class="fa-solid fa-xmark"></i></span>
        </div>
        <form method="POST" style="padding: 2rem;">
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem; margin-bottom: 1.5rem;">
                <div class="form-group">
                    <label style="display: block; font-weight: 700; margin-bottom: 0.5rem;">Full Name</label>
                    <input type="text" name="name" class="form-control" style="width: 100%; padding: 0.6rem; border: 1.5px solid #edf2f7; border-radius: 8px;" required>
                </div>
                <div class="form-group">
                    <label style="display: block; font-weight: 700; margin-bottom: 0.5rem;">Role</label>
                    <select name="role" class="form-control" style="width: 100%; padding: 0.6rem; border: 1.5px solid #edf2f7; border-radius: 8px;" required>
                        <option value="citizen">Citizen</option>
                        <option value="employee">Employee</option>
                        <option value="admin">Admin</option>
                    </select>
                </div>
            </div>
            <div class="form-group" style="margin-bottom: 1.5rem;">
                <label style="display: block; font-weight: 700; margin-bottom: 0.5rem;">Email Address</label>
                <input type="email" name="email" class="form-control" style="width: 100%; padding: 0.6rem; border: 1.5px solid #edf2f7; border-radius: 8px;" required>
            </div>
            <div class="form-group" style="margin-bottom: 1.5rem;">
                <label style="display: block; font-weight: 700; margin-bottom: 0.5rem;">Phone Number</label>
                <input type="text" name="phone" class="form-control" style="width: 100%; padding: 0.6rem; border: 1.5px solid #edf2f7; border-radius: 8px;" required>
            </div>
            <div class="form-group" style="margin-bottom: 2rem;">
                <label style="display: block; font-weight: 700; margin-bottom: 0.5rem;">Initial Password</label>
                <input type="password" name="password" class="form-control" style="width: 100%; padding: 0.6rem; border: 1.5px solid #edf2f7; border-radius: 8px;" placeholder="Min 6 characters" required>
            </div>
            <button type="submit" name="add_user" class="btn btn-primary" style="width: 100%; padding:1rem; background: #805ad5; border: none; font-weight: 700; border-radius: 10px; color: white; cursor: pointer;">Register User</button>
        </form>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>
