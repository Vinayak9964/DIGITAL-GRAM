<?php
/**
 * Setup security columns for forgot password functionality
 * Run this once to add security_question and security_answer columns to users table
 */

require_once 'db.php';

// Check if security_question column exists
$check_question = mysqli_query($conn, "SHOW COLUMNS FROM users LIKE 'security_question'");
$has_question = mysqli_num_rows($check_question) > 0;

// Check if security_answer column exists
$check_answer = mysqli_query($conn, "SHOW COLUMNS FROM users LIKE 'security_answer'");
$has_answer = mysqli_num_rows($check_answer) > 0;

if (!$has_question) {
    mysqli_query($conn, "ALTER TABLE users ADD COLUMN security_question VARCHAR(255) DEFAULT NULL AFTER email");
    echo "✅ Added security_question column<br>";
} else {
    echo "✓ security_question column already exists<br>";
}

if (!$has_answer) {
    mysqli_query($conn, "ALTER TABLE users ADD COLUMN security_answer VARCHAR(255) DEFAULT NULL AFTER security_question");
    echo "✅ Added security_answer column<br>";
} else {
    echo "✓ security_answer column already exists<br>";
}

echo "<br>✅ Security columns setup completed!";
echo "<br><br><a href='register.php'>Go to Registration</a> | <a href='forgot_password.php'>Test Forgot Password</a>";
?>
