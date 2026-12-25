<?php
session_start();
require_once 'db.php';

if (isset($_SESSION['user_id'])) {
    header("Location: dashboard.php");
    exit();
}

$success = "";
$error = "";

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['register'])) {

    $name = mysqli_real_escape_string($conn, $_POST['name']);
    $email = mysqli_real_escape_string($conn, $_POST['email']);
    $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
    $role = $_POST['role'];

    // Check if email already exists
    $check_email = mysqli_query($conn, "SELECT email FROM users WHERE email='$email'");

    if (mysqli_num_rows($check_email) > 0) {

        $error = "This email address is already registered.";

    } else {

        $sql = "INSERT INTO users (name, email, password, role)
                VALUES ('$name', '$email', '$password', '$role')";

        if (mysqli_query($conn, $sql)) {

            $new_user_id = mysqli_insert_id($conn);



            $success = "Registration successful! You can now sign in.";

        } else {

            $error = "System Error: " . mysqli_error($conn);
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register | D-GRAM Portal</title>

    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;700&display=swap" rel="stylesheet">

    <link rel="stylesheet"
          href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

    <link rel="stylesheet" href="css/style.css">

    <style>

        body {
            background:
            linear-gradient(rgba(0,0,0,0.4), rgba(0,0,0,0.6)),
            url('img/vidhana_soudha.png');

            background-size: cover;
            background-position: center;
            background-attachment: fixed;

            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;

            margin: 0;
            padding: 40px 20px;

            font-family: 'DM Sans', sans-serif;
        }

        .form-card {
            background: rgba(255,255,255,0.85);
            backdrop-filter: blur(20px) saturate(180%);
            -webkit-backdrop-filter: blur(20px) saturate(180%);

            border: 1px solid rgba(255,255,255,0.4);
            border-radius: 24px;

            box-shadow: 0 40px 100px -20px rgba(0,0,0,0.4);

            width: 100%;
            max-width: 520px;

            padding: 3.5rem;

            animation: slideUp 0.8s cubic-bezier(0.2,0.8,0.2,1);
        }

        @keyframes slideUp {
            from {
                opacity: 0;
                transform: translateY(30px);
            }

            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .container {
            width: 100%;
            display: flex;
            justify-content: center;
        }

        .form-control {
            background: rgba(255,255,255,0.9);

            border: 1.5px solid #e2e8f0;
            border-radius: 12px;

            padding: 0.9rem 1.25rem;

            transition: all 0.3s ease;
        }

        .form-control:focus {
            background: #fff;

            border-color: #004a99;

            box-shadow: 0 0 0 4px rgba(0,74,153,0.1);

            outline: none;
        }

        .btn-primary {
            background: #004a99;
            color: white;

            border: none;
            border-radius: 12px;

            font-weight: 700;
            letter-spacing: 0.5px;

            cursor: pointer;

            transition: all 0.3s cubic-bezier(0.4,0,0.2,1);
        }

        .btn-primary:hover {
            transform: translateY(-2px);

            box-shadow: 0 10px 20px rgba(0,74,153,0.3);
        }

        .form-group {
            margin-bottom: 1.2rem;
        }

        label {
            display: block;
            margin-bottom: 0.5rem;
            font-weight: 600;
        }

    </style>
</head>

<body>

<div class="container">

    <div class="card form-card">

        <div style="text-align:center; margin-bottom:2rem;">

            <a href="index.php">
                <img src="img/karnataka_logo.jpg"
                     alt="Government Logo"
                     style="width:120px; margin-bottom:1.5rem;">
            </a>

            <h2 style="color:#004a99; font-weight:800;">
                Create Your Account
            </h2>

            <p style="color:#666;">
                Join the Digital Gram Panchayat Management System
            </p>

        </div>

        <?php if ($success): ?>

            <div style="
                background: rgba(72,187,120,0.1);
                color:#2f855a;
                padding:1.2rem;
                border-radius:10px;
                text-align:center;
                margin-bottom:1.5rem;
            ">

                <i class="fa-solid fa-circle-check"
                   style="font-size:2rem; margin-bottom:1rem; display:block;">
                </i>

                <p style="font-weight:600;">
                    <?php echo $success; ?>
                </p>

                <a href="login.php"
                   class="btn btn-primary"
                   style="
                        margin-top:1.5rem;
                        width:100%;
                        display:inline-block;
                        padding:1rem;
                        text-decoration:none;
                   ">
                    Sign In Now
                </a>

            </div>

        <?php else: ?>

            <?php if ($error): ?>

                <div style="
                    background: rgba(229,62,62,0.1);
                    color:#e53e3e;
                    padding:0.8rem;
                    border-radius:8px;
                    text-align:center;
                    margin-bottom:1.5rem;
                    font-size:0.9rem;
                ">

                    <i class="fa-solid fa-circle-exclamation"></i>

                    <?php echo $error; ?>

                </div>

            <?php endif; ?>

            <form method="POST">

                <div class="form-group">

                    <label>Full Name</label>

                    <div style="position:relative;">

                        <i class="fa-regular fa-user"
                           style="
                           position:absolute;
                           left:1rem;
                           top:50%;
                           transform:translateY(-50%);
                           color:#777;
                           ">
                        </i>

                        <input type="text"
                               name="name"
                               class="form-control"
                               style="padding-left:2.8rem;"
                               placeholder="John Doe"
                               required>

                    </div>

                </div>

                <div class="form-group">

                    <label>Email Address</label>

                    <div style="position:relative;">

                        <i class="fa-regular fa-envelope"
                           style="
                           position:absolute;
                           left:1rem;
                           top:50%;
                           transform:translateY(-50%);
                           color:#777;
                           ">
                        </i>

                        <input type="email"
                               name="email"
                               class="form-control"
                               style="padding-left:2.8rem;"
                               placeholder="name@example.com"
                               required>

                    </div>

                </div>

                <div class="form-group">

                    <label>Password</label>

                    <div style="position:relative;">

                        <i class="fa-solid fa-lock"
                           style="
                           position:absolute;
                           left:1rem;
                           top:50%;
                           transform:translateY(-50%);
                           color:#777;
                           ">
                        </i>

                        <input type="password"
                               name="password"
                               class="form-control"
                               style="padding-left:2.8rem;"
                               placeholder="••••••••"
                               required>

                    </div>

                </div>

                <div class="form-group">

                    <label>Register As</label>

                    <div style="position:relative;">

                        <i class="fa-solid fa-user-tag"
                           style="
                           position:absolute;
                           left:1rem;
                           top:50%;
                           transform:translateY(-50%);
                           color:#777;
                           ">
                        </i>

                        <select name="role"
                                class="form-control"
                                style="padding-left:2.8rem;"
                                required>

                            <option value="citizen">Citizen</option>
                            <option value="employee">Employee</option>
                            <option value="admin">Admin</option>

                        </select>

                    </div>

                </div>

                <button type="submit"
                        name="register"
                        class="btn btn-primary"
                        style="
                        width:100%;
                        padding:1rem;
                        font-size:1.1rem;
                        margin-top:1rem;
                        ">

                    Create Account

                </button>

            </form>

        <?php endif; ?>

        <p style="
            text-align:center;
            margin-top:2rem;
            color:#666;
        ">

            Already have an account?

            <a href="login.php"
               style="
               color:#004a99;
               font-weight:700;
               text-decoration:none;
               ">

                Sign In

            </a>

        </p>

    </div>

</div>

</body>
</html>