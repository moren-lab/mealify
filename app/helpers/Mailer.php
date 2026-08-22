<?php
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require_once __DIR__ . "/../../vendor/autoload.php";
require_once __DIR__ . "/env.php";

class Mailer {
    public static function send($to, $subject, $body) {
        $mail = new PHPMailer(true);

        try {
            $mail->isSMTP();
            $mail->Host = Env::get("MAIL_HOST");
            $mail->SMTPAuth = true;
            $mail->Username = Env::get("MAIL_USERNAME");
            $mail->Password = Env::get("MAIL_PASSWORD");
            $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
            $mail->Port = Env::get("MAIL_PORT");
            $mail->CharSet = 'UTF-8';

            $mail->setFrom(Env::get("MAIL_FROM"), Env::get("MAIL_FROM_NAME"));
            $mail->addAddress($to);

            $mail->isHTML(true);
            $mail->Subject = $subject;
            $mail->Body    = $body;

            $mail->send();
            return true;

        } catch (Exception $e) {
            error_log("Mailer Error: " . $mail->ErrorInfo);
            return false;
        }
    }
}
