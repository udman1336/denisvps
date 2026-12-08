<?php
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require 'vendor/autoload.php';

$mail = new PHPMailer(true);

try {
    if (empty($_REQUEST['to']) || !filter_var($_REQUEST['to'], FILTER_VALIDATE_EMAIL)) {
        throw new Exception('Invalid or missing recipient email (to)');
    }

    $to = $_REQUEST['to'];
    $altbody = isset($_REQUEST['altbody']) ? $_REQUEST['altbody'] : 'Hello! This is a simple test email from PHPMailer.';

    $mail->isSMTP();
    $mail->Host       = 'smtp.gmail.com';
    $mail->SMTPAuth   = true;
    $mail->Username   = 'esportsvatality@gmail.com';
    $mail->Password   = 'fvemklignauroftm';
    $mail->SMTPSecure = 'tls';
    $mail->Port       = 587;

    $mail->setFrom('esportsvatality@gmail.com', 'Vatality');
    $mail->addAddress($to);

    $mail->isHTML(false); 
    $mail->Subject = 'Test Email';
    $mail->Body = strip_tags($altbody);  // Plain text only since isHTML(false)
    $mail->AltBody = $altbody;

    $mail->send();
    echo 'Email sent successfully to ' . htmlspecialchars($to);
} catch (Exception $e) {
    echo "Email sending failed. Error: {$mail->ErrorInfo}";
}
