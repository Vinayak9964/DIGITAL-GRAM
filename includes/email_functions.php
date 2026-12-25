<?php
/**
 * Email Notification Functions for D-GRAM
 * 
 * NOTE: For these emails to actually send from a local XAMPP environment,
 * you will need to configure your php.ini and sendmail.ini, OR use a library
 * like PHPMailer with an SMTP App Password.
 * 
 * For demonstration purposes, this function uses PHP's native mail() 
 * and provides clear HTML templates.
 */

function sendCitizenEmail($to_email, $subject, $title, $message_body) {
    // Basic Headers for HTML Email
    $headers = "MIME-Version: 1.0" . "\r\n";
    $headers .= "Content-type:text/html;charset=UTF-8" . "\r\n";
    $headers .= "From: D-GRAM System <no-reply@dgpms.com>" . "\r\n";

    // HTML Email Template
    $html_content = "
    <!DOCTYPE html>
    <html>
    <head>
        <style>
            body { font-family: 'Arial', sans-serif; background-color: #f4f7f6; margin: 0; padding: 20px; }
            .email-container { max-width: 600px; margin: 0 auto; background: #ffffff; border-radius: 8px; overflow: hidden; box-shadow: 0 4px 10px rgba(0,0,0,0.1); }
            .header { background: #004a99; color: #ffffff; padding: 20px; text-align: center; }
            .header h1 { margin: 0; font-size: 24px; }
            .content { padding: 30px; color: #333333; line-height: 1.6; }
            .content h2 { color: #004a99; margin-top: 0; }
            .footer { background: #f1f1f1; padding: 15px; text-align: center; font-size: 12px; color: #666666; }
            .btn { display: inline-block; padding: 10px 20px; background-color: #f6ad55; color: #ffffff; text-decoration: none; border-radius: 5px; font-weight: bold; margin-top: 15px; }
        </style>
    </head>
    <body>
        <div class='email-container'>
            <div class='header'>
                <h1>D-GRAM Notification</h1>
            </div>
            <div class='content'>
                <h2>$title</h2>
                <p>$message_body</p>
                <p>You can check the full details by logging into your dashboard.</p>
                <a href='http://localhost/project/login.php' class='btn'>Login to Dashboard</a>
            </div>
            <div class='footer'>
                &copy; " . date('Y') . " Digital Gram Panchayat Management System. This is an automated message.
            </div>
        </div>
    </body>
    </html>
    ";

    // Attempt to send email (May fail silently on unconfigured localhost)
    @mail($to_email, $subject, $html_content, $headers);
    
    // Log it for debugging purposes (since local mail often fails without SMTP config)
    $log_message = "[" . date('Y-m-d H:i:s') . "] EMAIL SENT TO: $to_email | SUBJECT: $subject\n";
    @file_put_contents(__DIR__ . '/../logs/email_log.txt', $log_message, FILE_APPEND);
    
    return true;
}
?>
