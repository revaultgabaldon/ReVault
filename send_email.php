<?php
// Load Composer's autoloader (make sure the vendor folder exists)
require 'vendor/autoload.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

// Create PHPMailer instance
$mail = new PHPMailer(true);

try {
    // Server settings
    $mail->SMTPDebug = 0;                        // 0 = off (production), 2 = debug
    $mail->isSMTP();                             // Use SMTP
    $mail->Host       = 'smtp.gmail.com';        // Gmail SMTP server
    $mail->SMTPAuth   = true;                    // Enable SMTP authentication
    $mail->Username   = 'skycyrussbuenaflor@gmail.com';   // Your Gmail
    $mail->Password   = 'etpt dmdc dnre zplb';     // Your Gmail app password
    $mail->SMTPSecure = 'tls';                   // Encryption (tls or ssl)
    $mail->Port       = 587;                     // TLS = 587, SSL = 465

    // Recipients
    $mail->setFrom('skycyrussbuenaflor@gmail.com', 'Sky'); // Sender
    $mail->addAddress('godangeloreyes@gmail.com', 'Angelo'); // Receiver

    // Email content
    $mail->isHTML(true);
    $mail->Subject = '✅ PHPMailer Gmail SMTP Test4';
    $mail->Body    = '<h3>Hello!</h3><p>This is a <b>test email</b> sent using <u>PHPMailer + Gmail SMTP</u>.</p>';
    $mail->AltBody = 'Hello! This is a test email sent using PHPMailer + Gmail SMTP.';

    // Send the message
    $mail->send();
    echo "✅ Test email has been sent successfully!";
} catch (Exception $e) {
    echo "❌ Email could not be sent. Error: {$mail->ErrorInfo}";
}
