<?php
session_start();
require_once 'db.php';

if (!isset($_SESSION['otp_verified']) || !isset($_SESSION['reset_email'])) {
    header("Location: forgot password.php");
    exit();
}

$error = "";
$success = "";

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['reset_password'])) {
    $email = $_SESSION['reset_email'];
    $new_pass = $_POST['new_password'];
    $conf_pass = $_POST['confirm_password'];
    
    if ($new_pass !== $conf_pass) {
        $error = "Passwords do not match.";
    } elseif (strlen($new_pass) < 6) {
        $error = "Password must be at least 6 characters long.";
    } else {
        $hashed_pass = md5($new_pass); // Using MD5 as per project pattern
        $update = mysqli_query($conn, "UPDATE users SET password='$hashed_pass', otp=NULL, reset_token_expiry=NULL WHERE email='$email'");
        
        if ($update) {
            $success = "Password reset successfully! Redirecting to login...";
            unset($_SESSION['reset_email']);
            unset($_SESSION['otp_verified']);
            header("Refresh: 3; url=login.php");
        } else {
            $error = "System Error: Failed to update password.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Set New Password | DGPMS Portal</title>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="css/style.css">
    <style>
        body {
            background: linear-gradient(rgba(0, 0, 0, 0.5), rgba(0, 0, 0, 0.5)), url('img/vidhana_background.jpg');
            background-size: cover;
            background-position: center;
            background-attachment: fixed;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0;
            padding: 20px;
        }
        .form-card {
            background: rgba(255, 255, 255, 0.9) !important;
            backdrop-filter: blur(12px);
            -webkit-backdrop-filter: blur(12px);
            border: 1px solid rgba(255, 255, 255, 0.3);
            box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.5) !important;
            margin: 0 auto !important;
            padding: 2.5rem !important;
            width: 100%;
            max-width: 450px !important;
        }
        .container {
            width: 100%;
            display: flex;
            justify-content: center;
        }
    </style>
</head>
<body>

    <div class="container">
        <div class="card form-card" style="max-width: 450px;">
            <div style="text-align: center; margin-bottom: 2rem;">
                <h2 style="color: var(--primary-blue); font-weight: 800;">Set New Password</h2>
                <p style="color: var(--text-muted); font-size: 0.95rem;">Almost there! Choose a strong password.</p>
            </div>
            
            <?php if ($success): ?>
                <div style="background: rgba(72, 187, 120, 0.1); color: #2f855a; padding: 1.2rem; border-radius: 10px; text-align: center; margin-bottom: 1.5rem;">
                    <i class="fa-solid fa-circle-check" style="font-size: 2rem; margin-bottom: 1rem; display: block;"></i>
                    <p style="font-weight: 600;"><?php echo $success; ?></p>
                </div>
            <?php else: ?>

                <?php if ($error): ?>
                    <div style="background: rgba(229, 62, 62, 0.1); color: #e53e3e; padding: 0.8rem; border-radius: 8px; text-align: center; margin-bottom: 1.5rem; font-size: 0.9rem;">
                        <i class="fa-solid fa-circle-exclamation" style="margin-right: 5px;"></i> <?php echo $error; ?>
                    </div>
                <?php endif; ?>

                <form method="POST">
                    <div class="form-group">
                        <label>New Password</label>
                        <div style="position: relative;">
                            <i class="fa-solid fa-lock" style="position: absolute; left: 1rem; top: 50%; transform: translateY(-50%); color: var(--text-muted);"></i>
                            <input type="password" name="new_password" class="form-control" style="padding-left: 2.8rem;" placeholder="••••••••" required>
                        </div>
                    </div>
                    <div class="form-group">
                        <label>Confirm New Password</label>
                        <div style="position: relative;">
                            <i class="fa-solid fa-lock" style="position: absolute; left: 1rem; top: 50%; transform: translateY(-50%); color: var(--text-muted);"></i>
                            <input type="password" name="confirm_password" class="form-control" style="padding-left: 2.8rem;" placeholder="••••••••" required>
                        </div>
                    </div>
                    <button type="submit" name="reset_password" class="btn btn-primary" style="width: 100%; padding: 1rem; font-size: 1.1rem; margin-top: 1rem;">Reset Password</button>
                </form>
            <?php endif; ?>

            <div style="margin-top: 2rem; padding-top: 1.5rem; border-top: 1px solid #edf2f7; text-align: center;">
                <a href="login.php" style="color: var(--text-muted); text-decoration: none; font-size: 0.9rem;"><i class="fa-solid fa-arrow-left" style="margin-right: 5px;"></i> Back to Login</a>
            </div>
        </div>
    </div>

</body>
</html>
