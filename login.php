<?php
session_start();
require_once 'db.php';

if (isset($_SESSION['user_id'])) {
    header("Location: dashboard.php");
    exit();
}

$error = "";
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['login'])) {
    $email = mysqli_real_escape_string($conn, $_POST['email']);
    $sql = "SELECT * FROM users WHERE email='$email' LIMIT 1";
    $result = mysqli_query($conn, $sql);

        if ($result && mysqli_num_rows($result) == 1) {
            $user = mysqli_fetch_assoc($result);
            if (password_verify($_POST['password'], $user['password'])) {
                $_SESSION['user_id'] = $user['user_id'];
                $_SESSION['role'] = $user['role'];
                $_SESSION['name'] = $user['name'];
                header("Location: dashboard.php");
                exit();
            } else {
                $error = "Invalid password.";
            }
        } else {
            $error = "User not found.";
        }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login | D-GRAM Portal</title>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="css/style.css">
    <style>
        body {
            background: linear-gradient(rgba(0, 0, 0, 0.4), rgba(0, 0, 0, 0.6)), url('img/vidhana_soudha.png');
            background-size: cover;
            background-position: center;
            background-attachment: fixed;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0;
            padding: 20px;
            font-family: 'DM Sans', sans-serif;
        }
        .form-card {
            background: rgba(255, 255, 255, 0.85) !important;
            backdrop-filter: blur(20px) saturate(180%);
            -webkit-backdrop-filter: blur(20px) saturate(180%);
            border: 1px solid rgba(255, 255, 255, 0.4);
            border-radius: 24px !important;
            box-shadow: 0 40px 100px -20px rgba(0, 0, 0, 0.4) !important;
            width: 100%;
            max-width: 480px;
            padding: 3.5rem !important;
            animation: slideUp 0.8s cubic-bezier(0.2, 0.8, 0.2, 1);
        }
        @keyframes slideUp {
            from { opacity: 0; transform: translateY(30px); }
            to { opacity: 1; transform: translateY(0); }
        }
        .container {
            width: 100%;
            display: flex;
            justify-content: center;
        }
        .form-control {
            background: rgba(255, 255, 255, 0.9);
            border: 1.5px solid #e2e8f0;
            border-radius: 12px;
            padding: 0.9rem 1.25rem;
            transition: all 0.3s ease;
        }
        .form-control:focus {
            background: #fff;
            border-color: var(--primary-blue);
            box-shadow: 0 0 0 4px rgba(0, 74, 153, 0.1);
        }
        .btn-primary {
            border-radius: 12px;
            font-weight: 700;
            letter-spacing: 0.5px;
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        }
        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 20px rgba(0, 74, 153, 0.3) !important;
        }
    </style>
    </style>
</head>
<body>

    <div class="container">
        <div class="card form-card">
            <div style="text-align: center; margin-bottom: 2rem;">
                <a href="index.php"><img src="img/karnataka_logo.jpg" alt="Government Logo" style="width: 120px; margin-bottom: 1.5rem;"></a>
                <h2 style="color: var(--primary-blue); font-weight: 800; letter-spacing: -0.5px;">Welcome Back</h2>
                <p style="color: var(--text-muted); font-size: 0.95rem;">Log in to your DGPMS account</p>
            </div>
            
            <?php if ($error): ?>
                <div style="background: rgba(229, 62, 62, 0.1); color: #e53e3e; padding: 0.8rem; border-radius: 8px; text-align: center; margin-bottom: 1.5rem; font-size: 0.9rem;">
                    <i class="fa-solid fa-circle-exclamation" style="margin-right: 5px;"></i> <?php echo $error; ?>
                </div>
            <?php endif; ?>

            <form method="POST">
                <div class="form-group">
                    <label>Email Address</label>
                    <div style="position: relative;">
                        <i class="fa-regular fa-envelope" style="position: absolute; left: 1rem; top: 50%; transform: translateY(-50%); color: var(--text-muted);"></i>
                        <input type="email" name="email" class="form-control" style="padding-left: 2.8rem;" placeholder="name@example.com" required>
                    </div>
                </div>
                <div class="form-group" style="margin-bottom: 1.5rem;">
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.6rem;">
                        <label style="margin-bottom: 0;">Password</label>
                        <a href="forgot_password.php" style="font-size: 0.85rem; color: var(--primary-blue); text-decoration: none; font-weight: 600;">Forgot password?</a>
                    </div>
                    <div style="position: relative;">
                        <i class="fa-solid fa-lock" style="position: absolute; left: 1rem; top: 50%; transform: translateY(-50%); color: var(--text-muted);"></i>
                        <input type="password" name="password" class="form-control" style="padding-left: 2.8rem;" placeholder="••••••••" required>
                    </div>
                </div>
                
                                <button type="submit" name="login" class="btn btn-primary" style="width: 100%; padding: 1rem; font-size: 1.1rem; margin-top: 1rem; box-shadow: 0 4px 12px rgba(0, 74, 153, 0.2);">Sign In</button>
            </form>

            <p style="text-align: center; margin-top: 2rem; color: var(--text-muted); font-size: 0.95rem;">
                New to DGPMS? <a href="register.php" style="color: var(--primary-blue); font-weight: 700; text-decoration: none;">Create an account</a>
            </p>
            
            <div style="margin-top: 2rem; padding-top: 1.5rem; border-top: 1px solid #edf2f7; text-align: center;">
                <a href="index.php" style="color: var(--text-muted); text-decoration: none; font-size: 0.9rem;"><i class="fa-solid fa-arrow-left" style="margin-right: 5px;"></i> Back to Home</a>
            </div>
        </div>
    </div>

</body>
</html>
