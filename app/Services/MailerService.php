<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Core\Settings;

/**
 * Transactional email sender and email_logs recorder.
 */
final class MailerService
{
    public static function send(?int $clientId, string $toEmail, string $subject, string $htmlBody): bool
    {
        if (!filter_var($toEmail, FILTER_VALIDATE_EMAIL)) {
            return false;
        }

        $fromEmail = Settings::get('system_email', 'noreply@' . ($_SERVER['HTTP_HOST'] ?? 'localhost'));
        $company   = Settings::get('company_name', 'Booston Billing');

        $headers = [
            'MIME-Version: 1.0',
            'Content-Type: text/html; charset=UTF-8',
            'From: ' . mb_encode_mimeheader($company) . " <{$fromEmail}>",
            'Reply-To: ' . $fromEmail,
            'X-Mailer: BoostonBilling/1.0',
        ];

        $sent = @mail($toEmail, mb_encode_mimeheader($subject), $htmlBody, implode("\r\n", $headers));

        Database::execute(
            'INSERT INTO email_logs (client_id, to_email, subject, status, created_at) VALUES (:cid, :to, :sub, :st, NOW())',
            [
                'cid' => $clientId,
                'to'  => $toEmail,
                'sub' => substr($subject, 0, 250),
                'st'  => $sent ? 'sent' : 'failed',
            ]
        );

        return $sent;
    }
}
