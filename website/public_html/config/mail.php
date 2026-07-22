<?php
declare(strict_types=1);

require_once __DIR__ . '/app.php';

if (!defined('MAIL_HOST')) define('MAIL_HOST', (string) env_value('MAIL_HOST', 'smtp.example.com'));
if (!defined('MAIL_PORT')) define('MAIL_PORT', (int) env_value('MAIL_PORT', 465));
if (!defined('MAIL_USERNAME')) define('MAIL_USERNAME', (string) env_value('MAIL_USERNAME', 'no-reply@deepworld.site'));
if (!defined('MAIL_PASSWORD')) define('MAIL_PASSWORD', (string) env_value('MAIL_PASSWORD', ''));
if (!defined('MAIL_FROM')) define('MAIL_FROM', (string) env_value('MAIL_FROM', 'no-reply@deepworld.site'));
if (!defined('MAIL_FROM_NAME')) define('MAIL_FROM_NAME', (string) env_value('MAIL_FROM_NAME', 'DeepWorld'));
if (!defined('MAIL_SECURE')) define('MAIL_SECURE', (string) env_value('MAIL_SECURE', 'ssl'));

function sendEmail(string|array $to, string $subject, string $body, bool $isHTML = true): bool
{
    require_once __DIR__ . '/../PHPMailer/src/Exception.php';
    require_once __DIR__ . '/../PHPMailer/src/PHPMailer.php';
    require_once __DIR__ . '/../PHPMailer/src/SMTP.php';

    $mail = new PHPMailer\PHPMailer\PHPMailer(true);
    try {
        $mail->isSMTP();
        $mail->Host = MAIL_HOST;
        $mail->SMTPAuth = true;
        $mail->Username = MAIL_USERNAME;
        $mail->Password = MAIL_PASSWORD;
        $mail->SMTPSecure = MAIL_SECURE;
        $mail->Port = MAIL_PORT;
        $mail->Timeout = 10;
        $mail->CharSet = 'UTF-8';
        $mail->setFrom(MAIL_FROM, MAIL_FROM_NAME);

        foreach (is_array($to) ? $to : [$to] as $email => $name) {
            $address = is_int($email) ? (string) $name : (string) $email;
            $displayName = is_int($email) ? '' : (string) $name;
            if (filter_var($address, FILTER_VALIDATE_EMAIL)) {
                $mail->addAddress($address, $displayName);
            }
        }
        if ($mail->getToAddresses() === []) return false;

        $mail->isHTML($isHTML);
        $mail->Subject = mb_substr(str_replace(["\r", "\n"], ' ', $subject), 0, 190);
        $mail->Body = $body;
        $mail->AltBody = $isHTML ? trim(html_entity_decode(strip_tags($body), ENT_QUOTES | ENT_HTML5, 'UTF-8')) : $body;
        return $mail->send();
    } catch (Throwable $exception) {
        error_log('Mail [' . (function_exists('request_id') ? request_id() : '-') . ']: ' . $mail->ErrorInfo . ' / ' . $exception->getMessage());
        return false;
    }
}
