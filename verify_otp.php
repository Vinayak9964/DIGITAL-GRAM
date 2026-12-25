<?php
session_start();
require_once 'db.php';

if (!isset($_SESSION['reset_email'])) {
    header("Location: forgot password.php");
    exit();
}

$error = "";
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['verify_otp'])) {
    $email = $_SESSION['reset_email'];
    $otp = implode('', $_POST['otp_digit']); // Combine 6 digits
    
    $query = "SELECT * FROM users WHERE email='$email' AND otp='$otp' AND reset_token_expiry > NOW()";
    $result = mysqli_query($conn, $query);
    
    if (mysqli_num_rows($result) == 1) {
        $_SESSION['otp_verified'] = true;
        header("Location: reset_password.php");
        exit();
    } else {
        $error = "Invalid or expired OTP. Please try again.";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Verify OTP | D-GRAM Portal</title>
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
        .otp-inputs {
            display: flex;
            gap: 10px;
            justify-content: center;
            margin: 2rem 0;
        }
        .otp-input {
            width: 50px;
            height: 60px;
            text-align: center;
            font-size: 1.5rem;
            font-weight: 700;
            border: 2px solid #e2e8f0;
            border-radius: 12px;
            transition: all 0.2s;
            background: white;
        }
        .otp-input:focus {
            border-color: var(--primary-blue);
            box-shadow: 0 0 0 3px rgba(0, 74, 153, 0.1);
            outline: none;
        }
    </style>
</head>
<body>

    <div class="container">
        <div class="card form-card" style="max-width: 450px;">
            <div style="text-align: center; margin-bottom: 1rem;">
                <h2 style="color: var(--primary-blue); font-weight: 800;">Verify OTP</h2>
                <p style="color: var(--text-muted); font-size: 0.95rem;">We sent a code to <strong><?php echo htmlspecialchars($_SESSION['reset_email']); ?></strong></p>
            </div>
            
            <?php if ($error): ?>
                <div style="background: rgba(229, 62, 62, 0.1); color: #e53e3e; padding: 0.8rem; border-radius: 8px; text-align: center; margin-bottom: 1.5rem; font-size: 0.9rem;">
                    <i class="fa-solid fa-circle-exclamation" style="margin-right: 5px;"></i> <?php echo $error; ?>
                </div>
            <?php endif; ?>

            <form method="POST" id="otp-form">
                <div class="otp-inputs">
                    <input type="text" name="otp_digit[]" class="otp-input" maxlength="1" pattern="\d*" required>
                    <input type="text" name="otp_digit[]" class="otp-input" maxlength="1" pattern="\d*" required>
                    <input type="text" name="otp_digit[]" class="otp-input" maxlength="1" pattern="\d*" required>
                    <input type="text" name="otp_digit[]" class="otp-input" maxlength="1" pattern="\d*" required>
                    <input type="text" name="otp_digit[]" class="otp-input" maxlength="1" pattern="\d*" required>
                    <input type="text" name="otp_digit[]" class="otp-input" maxlength="1" pattern="\d*" required>
                </div>
                <button type="submit" name="verify_otp" class="btn btn-primary" style="width: 100%; padding: 1rem; font-size: 1.1rem;">Verify & Proceed</button>
            </form>

            <p style="text-align: center; margin-top: 2rem; color: var(--text-muted); font-size: 0.9rem;">
                Didn't receive the code? <a href="forgot password.php" style="color: var(--primary-blue); font-weight: 700; text-decoration: none;">Resend</a>
            </p>
            
            <div style="margin-top: 2rem; padding-top: 1.5rem; border-top: 1px solid #edf2f7; text-align: center;">
                <a href="forgot password.php" style="color: var(--text-muted); text-decoration: none; font-size: 0.9rem;"><i class="fa-solid fa-arrow-left" style="margin-right: 5px;"></i> Change Email</a>
            </div>
        </div>
    </div>

    <script>
        const inputs = document.querySelectorAll('.otp-input');
        
        inputs.forEach((input, index) => {
            input.addEventListener('input', (e) => {
                if (e.target.value.length === 1 && index < inputs.length - 1) {
                    inputs[index + 1].focus();
                }
            });

            input.addEventListener('keydown', (e) => {
                if (e.key === 'Backspace' && e.target.value.length === 0 && index > 0) {
                    inputs[index - 1].focus();
                }
            });
        });
    </script>

</body>
</html>
