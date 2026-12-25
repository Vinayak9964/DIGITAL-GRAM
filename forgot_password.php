<?php
session_start();
require_once 'db.php';

$error = "";
$success = "";
$step = 1; // 1: Email, 2: New Password, 3: Success

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['check_email'])) {
        $email = mysqli_real_escape_string($conn, $_POST['email']);
        $res = mysqli_query($conn, "SELECT * FROM users WHERE email='$email' LIMIT 1");
        
        if ($user = mysqli_fetch_assoc($res)) {
            $_SESSION['reset_email'] = $email;
            $_SESSION['reset_uid'] = $user['user_id'];
            $step = 2; // Move to new password step
        } else {
            $error = "No account found with this email address.";
            $step = 1;
        }
    } 
    elseif (isset($_POST['reset_password'])) {
        $pass = $_POST['password'];
        $confirm = $_POST['confirm_password'];
        
        if ($pass !== $confirm) {
            $error = "Passwords do not match.";
            $step = 2;
        } else {
            $uid = $_SESSION['reset_uid'];
            $hashed = password_hash($pass, PASSWORD_DEFAULT);
            
            mysqli_query($conn, "UPDATE users SET password='$hashed' WHERE user_id=$uid");
            
            unset($_SESSION['reset_uid']);
            unset($_SESSION['reset_email']);
            
            $step = 3; // Done
            $success = "Password updated successfully!<br><br>You can now log in with your new password.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reset Password | D-GRAM</title>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;600;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --primary: #004a99;
            --orange: #f6ad55;
            --glass: rgba(255, 255, 255, 0.9);
        }
        * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Outfit', sans-serif; }
        body {
            background-image: linear-gradient(rgba(0,0,0,0.5), rgba(0,0,0,0.5)), url('https://images.unsplash.com/photo-1590059392234-fd6d76a91722?q=80&w=2070');
            background-size: cover;
            background-position: center;
            height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .container {
            background: var(--glass);
            backdrop-filter: blur(10px);
            width: 90%;
            max-width: 450px;
            padding: 3rem;
            border-radius: 30px;
            box-shadow: 0 25px 50px -12px rgba(0,0,0,0.5);
            text-align: center;
        }
        .logo { width: 80px; margin-bottom: 1.5rem; }
        h2 { color: var(--primary); font-size: 2rem; margin-bottom: 0.5rem; font-weight: 800; }
        p { color: #64748b; margin-bottom: 2rem; font-size: 0.95rem; line-height: 1.5; }
        
        .form-group { text-align: left; margin-bottom: 1.5rem; }
        label { display: block; margin-bottom: 0.6rem; color: #475569; font-weight: 600; font-size: 0.9rem; }
        .form-control {
            width: 100%; padding: 1rem; border-radius: 12px; border: 2px solid #e2e8f0;
            font-size: 1rem; transition: 0.3s;
        }
        .form-control:focus { outline: none; border-color: var(--primary); box-shadow: 0 0 0 4px rgba(0, 74, 153, 0.1); }
        
        .btn {
            width: 100%; padding: 1.1rem; border: none; border-radius: 12px;
            background: var(--primary); color: white; font-weight: 700; font-size: 1rem;
            cursor: pointer; transition: 0.3s; box-shadow: 0 10px 15px -3px rgba(0, 74, 153, 0.3);
        }
        .btn:hover { transform: translateY(-2px); box-shadow: 0 20px 25px -5px rgba(0, 74, 153, 0.4); }
        
        .alert { padding: 1rem; border-radius: 12px; margin-bottom: 1.5rem; font-size: 0.9rem; }
        .alert-error { background: #fee2e2; color: #b91c1c; border: 1px solid #fecaca; }
        .alert-success { background: #dcfce7; color: #166534; border: 1px solid #bbf7d0; }
        
        .back-link { display: inline-block; margin-top: 1.5rem; color: var(--primary); text-decoration: none; font-weight: 600; font-size: 0.9rem; }
        .back-link:hover { text-decoration: underline; }
    </style>
</head>
<body>
    <div class="container">
        <img src="img/logo.png" alt="Logo" class="logo">
        
        <?php if ($step == 3): ?>
            <h2>Success!</h2>
            <div class="alert alert-success"><?php echo $success; ?></div>
            <a href="login.php" class="btn" style="text-decoration:none; display:block;">Return to Login</a>
        <?php elseif ($step == 2): ?>
            <h2>Create New Password</h2>
            <p>Please enter your new password below.</p>
            <?php if ($error): ?> <div class="alert alert-error"><?php echo $error; ?></div> <?php endif; ?>
            <form method="POST">
                <div class="form-group">
                    <label><i class="fa-solid fa-lock"></i> New Password</label>
                    <input type="password" name="password" class="form-control" placeholder="••••••••" required>
                </div>
                <div class="form-group">
                    <label><i class="fa-solid fa-shield"></i> Confirm Password</label>
                    <input type="password" name="confirm_password" class="form-control" placeholder="••••••••" required>
                </div>
                <button type="submit" name="reset_password" class="btn">Update Password</button>
            </form>
        <?php else: ?>
            <h2>Forgot Password?</h2>
            <p>Enter your registered email to reset your password.</p>

            <?php if ($error): ?> <div class="alert alert-error"><?php echo $error; ?></div> <?php endif; ?>

            <form method="POST">
                <div class="form-group">
                    <label><i class="fa-solid fa-envelope"></i> Email Address</label>
                    <input type="email" name="email" class="form-control" placeholder="example@gmail.com" required>
                </div>
                <button type="submit" name="check_email" class="btn">Proceed</button>
            </form>
        <?php endif; ?>
        
        <a href="login.php" class="back-link"><i class="fa-solid fa-arrow-left"></i> Back to Login</a>
    </div>
</body>
</html>
