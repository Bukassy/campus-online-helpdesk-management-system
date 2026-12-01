<?php
declare(strict_types=1);

/**
 * The mail transport.
 *
 * With mail_enabled false the message is written to storage/logs/mail.log
 * rather than sent, which is what lets the system be demonstrated on a
 * laptop with no mail server while still proving that FR-10 fired. With it
 * true the message goes out over authenticated SMTP through PHPMailer; the
 * PHP mail function is not used, because it offers no authentication and
 * its messages are routinely rejected as spam.
 *
 * Nothing here ever throws. The caller has already committed a ticket by
 * the time it is reached, and FR-10 is explicit that a mail failure must
 * not cost the student their ticket.
 */
final class Mailer
{
    public static function send(string $to, string $subject, string $body): bool
    {
        try {
            if (!Config::get('mail_enabled')) {
                return self::toLog($to, $subject, $body, 'queued (mail disabled)');
            }
            if (!class_exists(\PHPMailer\PHPMailer\PHPMailer::class)) {
                return self::toLog($to, $subject, $body,
                    'not sent: PHPMailer is not installed');
            }
            return self::overSmtp($to, $subject, $body);
        } catch (Throwable $e) {
            // Logged, not raised.
            self::toLog($to, $subject, $body, 'failed: ' . $e->getMessage());
            return false;
        }
    }

    private static function overSmtp(string $to, string $subject, string $body): bool
    {
        $class = \PHPMailer\PHPMailer\PHPMailer::class;
        $mail  = new $class(true);

        $mail->isSMTP();
        $mail->Host       = Config::get('smtp_host');
        $mail->SMTPAuth   = true;
        $mail->Username   = Config::get('smtp_user');
        $mail->Password   = Config::get('smtp_pass');
        $mail->SMTPSecure = 'tls';
        $mail->Port       = (int) Config::get('smtp_port');
        $mail->Timeout    = 8;          // never hold the page open for long

        $mail->setFrom(Config::get('mail_from'), APP_NAME);
        $mail->addAddress($to);
        $mail->Subject = $subject;
        $mail->Body    = $body;
        $mail->send();

        self::toLog($to, $subject, $body, 'sent');
        return true;
    }

    private static function toLog(string $to, string $subject, string $body, string $status): bool
    {
        $entry = sprintf(
            "[%s] %s\nTo: %s\nSubject: %s\n%s\n%s\n\n",
            date('c'), $status, $to, $subject, str_repeat('-', 60), $body
        );
        @file_put_contents(STORAGE_PATH . '/logs/mail.log', $entry, FILE_APPEND | LOCK_EX);
        return $status === 'sent' || str_starts_with($status, 'queued');
    }
}
