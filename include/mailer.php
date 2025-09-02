<?php

require_once __DIR__ . '/config.php';

function send_mail(string $to, string $subject, string $htmlBody, ?string $textBody = null): bool {
    $from = defined('MAIL_FROM') ? MAIL_FROM : 'no-reply@localhost';
    $fromName = defined('MAIL_FROM_NAME') ? MAIL_FROM_NAME : APP_NAME;

    $boundary = md5(uniqid((string)mt_rand(), true));
    $headers = [];
    $headers[] = 'MIME-Version: 1.0';
    $headers[] = 'From: ' . sprintf('"%s" <%s>', addslashes($fromName), $from);
    $headers[] = 'Reply-To: ' . $from;
    $headers[] = 'Content-Type: multipart/alternative; boundary="' . $boundary . '"';

    $text = $textBody ?? strip_tags($htmlBody);

    $body  = "--$boundary\r\n";
    $body .= "Content-Type: text/plain; charset=utf-8\r\n\r\n";
    $body .= $text . "\r\n";
    $body .= "--$boundary\r\n";
    $body .= "Content-Type: text/html; charset=utf-8\r\n\r\n";
    $body .= $htmlBody . "\r\n";
    $body .= "--$boundary--";

    $result = @mail($to, '=?UTF-8?B?' . base64_encode($subject) . '?=', $body, implode("\r\n", $headers));
    if (defined('DEV_MODE') && DEV_MODE) {
        $log = __DIR__ . '/../mail.log';
        $stamp = date('Y-m-d H:i:s');
        @file_put_contents($log, "[$stamp] TO: $to\nSUBJECT: $subject\nRESULT: " . ($result ? 'SENT' : 'FAILED') . "\nLINKS: " . preg_replace('/\s+/', ' ', strip_tags($htmlBody)) . "\n\n", FILE_APPEND);
    }
    return $result;
}

?>
