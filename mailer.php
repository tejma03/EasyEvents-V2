<?php
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require __DIR__ . '/vendor/autoload.php';

function sendMail(string $toEmail, string $toName = '', string $subject = '', string $htmlBody = ''): array {
    $mail = new PHPMailer(true);
    try {
        $mail->isSMTP();
        $mail->Host       = 'sandbox.smtp.mailtrap.io';
        $mail->SMTPAuth   = true;
        $mail->Username   = 'f8c41839f98926'; 
        $mail->Password   = 'c2474801fa4127'; 
        $mail->Port       = 2525;             
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->CharSet       = 'UTF-8';
        $mail->Timeout       = 30;
        $mail->SMTPKeepAlive = false;

        $mail->setFrom('no-reply@easyevent.com', 'EasyEvent');
        $mail->addAddress($toEmail, $toName ?: $toEmail);

        $mail->isHTML(true);
        $mail->Subject = $subject;
        $mail->Body    = $htmlBody;

        $alt = preg_replace('/<br\s*\/?>/i', "\n", $htmlBody);
        $mail->AltBody = trim(html_entity_decode(strip_tags($alt), ENT_QUOTES, 'UTF-8'));

        $ok = $mail->send();

        $mail->clearAllRecipients();
        $mail->clearAttachments();

        return ['ok' => (bool)$ok];
    } catch (Exception $e) {
        $err = $e->getMessage();
        if (!empty($mail->ErrorInfo)) {
            $err .= ' | ' . $mail->ErrorInfo;
        }
        return ['ok' => false, 'error' => $err];
    }
}

function sendMailWithRetry(string $toEmail, string $toName = '', string $subject = '', string $htmlBody = '', int $retries = 2, int $delaySeconds = 2): array {
    $res = sendMail($toEmail, $toName, $subject, $htmlBody);
    if (!is_array($res)) { $res = ['ok' => (bool)$res]; }

    $err = isset($res['error']) ? (string)$res['error'] : '';
    $i = 0;

    while (!$res['ok'] && $i < $retries && (
        stripos($err, 'Too many emails per second') !== false ||
        stripos($err, 'rate limit') !== false
    )) {
        sleep($delaySeconds);
        $res = sendMail($toEmail, $toName, $subject, $htmlBody);
        if (!is_array($res)) { $res = ['ok' => (bool)$res]; }
        $err = isset($res['error']) ? (string)$res['error'] : '';
        $i++;
    }

    return $res;
}
