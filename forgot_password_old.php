<?php
session_start();
require_once 'db.php';

$message = "";
$error = "";

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['reset_request'])) {
    $email = mysqli_real_escape_string($conn, $_POST['email']);
    
    // Check if email exists
    $result = mysqli_query($conn, "SELECT * FROM users WHERE email='$email'");
    if (mysqli_num_rows($result) > 0) {
        $otp = rand(100000, 999999);
        $expiry = date("Y-m-d H:i:s", strtotime("+15 minutes"));
        
        $update = mysqli_query($conn, "UPDATE users SET otp='$otp', reset_token_expiry='$expiry' WHERE email='$email'");
        
        if ($update) {
            $_SESSION['reset_email'] = $email;
            
            // Send OTP via email (Real + Local Log)
            require_once 'includes/mail_helper.php';
            sendOTP($email, $otp);
            
            $message = "A 6-digit OTP has been sent to your email. Redirecting...";
            header("Refresh: 2; url=verify_otp.php");
        } else {
            $error = "System Error: Failed to generate OTP.";
        }
    } else {
        $error = "This email is not registered in our system.";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reset Password | DGPMS Portal</title>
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
            max-width: 480px !important;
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
            padding: 1rem;
            font-size: 1.1rem;
            margin-top: 1rem;
        }
        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 20px rgba(0, 74, 153, 0.3) !important;
        }
    </style>
</head>
<body>

    <div class="container">
        <div class="card form-card" style="max-width: 450px;">
            <div style="text-align: center; margin-bottom: 2rem;">
                <a href="index.php"><img src="img/karnataka_logo.jpg" alt="Government Logo" style="width: 120px; margin-bottom: 1.5rem;"></a>
                <h2 style="color: var(--primary-blue); font-weight: 800; letter-spacing: -0.5px;">Reset Your Password</h2>
                <p style="color: var(--text-muted); font-size: 0.95rem;">Enter your email to receive recovery instructions</p>
            </div>
            
            <?php if ($message): ?>
                <div style="background: rgba(72, 187, 120, 0.1); color: #2f855a; padding: 1rem; border-radius: 10px; text-align: center; margin-bottom: 1.5rem; font-size: 0.95rem;">
                    <i class="fa-solid fa-circle-check" style="margin-right: 5px;"></i> <?php echo $message; ?>
                </div>
            <?php endif; ?>

            <?php if ($error): ?>
                <div style="background: rgba(229, 62, 62, 0.1); color: #e53e3e; padding: 0.8rem; border-radius: 8px; text-align: center; margin-bottom: 1.5rem; font-size: 0.9rem;">
                    <i class="fa-solid fa-circle-exclamation" style="margin-right: 5px;"></i> <?php echo $error; ?>
                </div>
            <?php endif; ?>

            <form method="POST">
                <div class="form-group">
                    <label>Registered Email</label>
                    <div style="position: relative;">
                        <i class="fa-regular fa-envelope" style="position: absolute; left: 1rem; top: 50%; transform: translateY(-50%); color: var(--text-muted);"></i>
                        <input type="email" name="email" class="form-control" style="padding-left: 2.8rem;" placeholder="name@example.com" required>
                    </div>
                </div>
                <button type="submit" name="reset_request" class="btn btn-primary" style="width: 100%; padding: 1rem; font-size: 1.1rem; margin-top: 1rem;">Send OTP</button>
            </form>

            <div style="margin-top: 2rem; padding-top: 1.5rem; border-top: 1px solid #edf2f7; text-align: center;">
                <a href="login.php" style="color: var(--primary-blue); text-decoration: none; font-size: 0.95rem; font-weight: 600;"><i class="fa-solid fa-chevron-left" style="margin-right: 5px; font-size: 0.8rem;"></i> Return to Login</a>
            </div>
        </div>
    </div>

</body>
</html>