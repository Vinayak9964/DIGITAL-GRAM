<?php
/**
 * Email Helper for DGPMS
 * Sends a real email (if configured) and logs to a file for local WAMP testing.
 */
function sendOTP($email, $otp) {
    $subject = "DGPMS Account Password Reset - OTP Code";
    $message = "Your OTP for password reset is: " . $otp . "\r\n\r\n";
    $message .= "This code is valid for 15 minutes. If you did not request this, please ignore this email.\r\n";
    $message .= "Digital Gram Panchayat Management System";
    
    $headers = "From: no-reply@dgpms.portal\r\n";
    $headers .= "Reply-To: support@dgpms.portal\r\n";
    $headers .= "X-Mailer: PHP/" . phpversion();

    // 1. Log to local file (Excellent for WAMP testing)
    $log_dir = __DIR__ . '/../logs';
    if (!is_dir($log_dir)) {
        mkdir($log_dir, 0777, true);
    }
    $log_file = $log_dir . '/emails.log';
    $log_entry = "[" . date('Y-m-d H:i:s') . "] TO: $email | SUBJECT: $subject | OTP: $otp\n";
    file_put_contents($log_file, $log_entry, FILE_APPEND);

    // 2. Attempt real email sending
    // Note: mail() requires SMTP configuration in php.ini on Windows
    return @mail($email, $subject, $message, $headers);
}
?>
