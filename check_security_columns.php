<?php
/**
 * Check and add security columns to users table if missing
 * This ensures forgot password functionality works properly
 */

require_once 'db.php';

echo "<h2>Checking Security Columns</h2>";

// Check if security_question column exists
$check_question = mysqli_query($conn, "SHOW COLUMNS FROM users LIKE 'security_question'");
$has_question = mysqli_num_rows($check_question) > 0;

// Check if security_answer column exists
$check_answer = mysqli_query($conn, "SHOW COLUMNS FROM users LIKE 'security_answer'");
$has_answer = mysqli_num_rows($check_answer) > 0;

echo "<p>Security Question Column: " . ($has_question ? "✅ Exists" : "❌ Missing") . "</p>";
echo "<p>Security Answer Column: " . ($has_answer ? "✅ Exists" : "❌ Missing") . "</p>";

if (!$has_question) {
    echo "<p style='color: orange;'>Adding security_question column...</p>";
    mysqli_query($conn, "ALTER TABLE users ADD COLUMN security_question VARCHAR(255) DEFAULT NULL AFTER email");
    echo "<p style='color: green;'>✅ security_question column added</p>";
}

if (!$has_answer) {
    echo "<p style='color: orange;'>Adding security_answer column...</p>";
    mysqli_query($conn, "ALTER TABLE users ADD COLUMN security_answer VARCHAR(255) DEFAULT NULL AFTER security_question");
    echo "<p style='color: green;'>✅ security_answer column added</p>";
}

echo "<hr>";
echo "<p style='color: green; font-weight: bold;'>✅ Security columns check completed!</p>";
echo "<p><a href='forgot_password.php' style='color: blue; text-decoration: none;'>← Test Forgot Password</a></p>";

?>
