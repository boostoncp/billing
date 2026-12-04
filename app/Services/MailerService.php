<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Crypto;
use App\Core\Database;
use App\Core\Settings;

/**
 * Pure PHP Transactional Email Sender (PHP mail + RFC 5321 SMTP TLS/SSL/Auth),
 * Email Template Engine, and email_logs Recorder.
 */
final class MailerService
{
    private static string $lastError = '';

    public static function lastError(): string
    {
        return self::$lastError;
    }

    public static function send(?int $clientId, string $toEmail, string $subject, string $htmlBody): bool
    {
        self::$lastError = '';
        if (!filter_var($toEmail, FILTER_VALIDATE_EMAIL)) {
            self::$lastError = 'Invalid recipient email address.';
            return false;
        }

        $company   = Settings::get('company_name', 'Booston Billing');
        $fromEmail = Settings::get('smtp_from_email', '');
        if ($fromEmail === '' || !filter_var($fromEmail, FILTER_VALIDATE_EMAIL)) {
            $fromEmail = Settings::get('system_email', 'noreply@' . ($_SERVER['HTTP_HOST'] ?? 'localhost'));
        }
        $fromName = Settings::get('smtp_from_name', '') ?: $company;
        $wrappedBody = self::wrapHtml($htmlBody, $company, $subject);

        $driver = Settings::get('mail_driver', 'mail');
        if ($driver === 'smtp') {
            $sent = self::sendViaSmtp($toEmail, $fromEmail, $fromName, $subject, $wrappedBody);
        } else {
            $sent = self::sendViaPhpMail($toEmail, $fromEmail, $fromName, $subject, $wrappedBody);
        }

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

    public static function sendTemplate(string $templateName, ?int $clientId, array $vars = [], ?string $overrideEmail = null): bool
    {
        $client = null;
        if ($clientId !== null && $clientId > 0) {
            $client = Database::fetchOne(
                'SELECT id, first_name, last_name, email FROM clients WHERE id = :id LIMIT 1',
                ['id' => $clientId]
            );
        }

        $toEmail = $overrideEmail ?: (string) ($client['email'] ?? ($vars['email'] ?? ''));
        if (!filter_var($toEmail, FILTER_VALIDATE_EMAIL)) {
            self::$lastError = 'Recipient email not found.';
            return false;
        }

        $tpl = Database::fetchOne('SELECT subject, message, disabled FROM email_templates WHERE name = :n LIMIT 1', ['n' => $templateName]);
        if ($tpl && !empty($tpl['disabled'])) {
            return false;
        }

        if ($tpl) {
            $subject = (string) $tpl['subject'];
            $message = (string) $tpl['message'];
        } else {
            $fallback = self::defaultTemplates()[$templateName] ?? null;
            if (!$fallback) {
                return false;
            }
            $subject = $fallback['subject'];
            $message = $fallback['message'];
        }

        $clientName = $client ? trim($client['first_name'] . ' ' . $client['last_name']) : ($vars['client_name'] ?? 'Customer');
        $mergedVars = array_merge([
            'company_name' => Settings::get('company_name', 'Booston Billing'),
            'system_url'   => Settings::get('system_url', app_url()),
            'client_name'  => $clientName,
            'first_name'   => (string) ($client['first_name'] ?? $clientName),
            'email'        => $toEmail,
        ], $vars);

        foreach ($mergedVars as $k => $v) {
            $placeholder = '{$' . $k . '}';
            $val = (string) $v;
            $subject = str_replace($placeholder, $val, $subject);
            $message = str_replace($placeholder, htmlspecialchars($val, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'), $message);
        }

        return self::send($clientId, $toEmail, $subject, $message);
    }

    public static function defaultTemplates(): array
    {
        return [
            'Client Signup Welcome Email' => [
                'type'    => 'general',
                'subject' => 'Welcome to {$company_name}!',
                'message' => '<p>Dear {$client_name},</p><p>Thank you for creating an account with <strong>{$company_name}</strong>.</p><p>You can manage your hosting services, domains, invoices, and support tickets anytime from your Client Area:</p><p><a href="{$system_url}/client">{$system_url}/client</a></p>',
            ],
            'Client Password Reset' => [
                'type'    => 'general',
                'subject' => 'Password Reset Request — {$company_name}',
                'message' => '<p>Dear {$client_name},</p><p>We received a request to reset your Client Area password. Click the secure link below to choose a new password (valid for 60 minutes):</p><p><a href="{$reset_url}">{$reset_url}</a></p><p>If you did not request a password reset, you can safely ignore this email.</p>',
            ],
            'Invoice Created' => [
                'type'    => 'invoice',
                'subject' => 'Invoice #{$invoice_num} Generated',
                'message' => '<p>Dear {$client_name},</p><p>A new invoice <strong>#{$invoice_num}</strong> has been generated for your account.</p><p><strong>Amount Due:</strong> {$total}<br><strong>Due Date:</strong> {$due_date}</p><p><a href="{$invoice_url}">View &amp; Pay Invoice</a></p>',
            ],
            'Invoice Overdue Notice' => [
                'type'    => 'invoice',
                'subject' => 'Overdue Notice — Invoice #{$invoice_num}',
                'message' => '<p>Dear {$client_name},</p><p>This is a reminder that invoice <strong>#{$invoice_num}</strong> (Amount Due: <strong>{$total}</strong>, Due Date: {$due_date}) is now overdue.</p><p>Please settle this invoice promptly to avoid service suspension:</p><p><a href="{$invoice_url}">Pay Invoice Now</a></p>',
            ],
            'Invoice Payment Confirmation' => [
                'type'    => 'invoice',
                'subject' => 'Payment Received — Invoice #{$invoice_num}',
                'message' => '<p>Dear {$client_name},</p><p>We have received your payment of <strong>{$amount}</strong> for Invoice <strong>#{$invoice_num}</strong>.</p><p><strong>Gateway:</strong> {$gateway}<br><strong>Transaction ID:</strong> {$trans_id}</p><p>Thank you for your business!</p>',
            ],
            'Hosting Account Welcome Email' => [
                'type'    => 'product',
                'subject' => 'New Account Information — {$product_name}',
                'message' => '<p>Dear {$client_name},</p><p>Your hosting service <strong>{$product_name}</strong> has been provisioned and is now <strong>Active</strong>.</p><p><strong>Domain:</strong> {$domain}<br><strong>Username:</strong> {$username}<br><strong>Server:</strong> {$server_hostname}</p><p>Login to your Client Area for one-click panel SSO access.</p>',
            ],
            'Support Ticket Opened' => [
                'type'    => 'support',
                'subject' => '[Ticket #{$tid}] {$subject}',
                'message' => '<p>Dear {$client_name},</p><p>Your support ticket <strong>#{$tid}</strong> ({$subject}) has been opened. Our team will respond shortly.</p>',
            ],
            'Support Ticket Reply' => [
                'type'    => 'support',
                'subject' => '[Ticket #{$tid}] {$subject}',
                'message' => '<p>Dear {$client_name},</p><p>There is a new staff reply on ticket <strong>#{$tid}</strong>:</p><blockquote style="border-left:3px solid #1858a8;padding-left:12px;margin:12px 0;">{$message}</blockquote><p><a href="{$ticket_url}">View Ticket</a></p>',
            ],
        ];
    }

    private static function sendViaPhpMail(string $toEmail, string $fromEmail, string $fromName, string $subject, string $htmlBody): bool
    {
        $headers = [
            'MIME-Version: 1.0',
            'Content-Type: text/html; charset=' . (Settings::get('mail_encoding', 'UTF-8') ?: 'UTF-8'),
            'From: ' . mb_encode_mimeheader($fromName, 'UTF-8') . " <{$fromEmail}>",
            'Reply-To: ' . $fromEmail,
            'X-Mailer: BoostonBilling/1.0',
        ];
        $bccList = self::bccAddresses();
        if (!empty($bccList)) {
            $headers[] = 'Bcc: ' . implode(', ', $bccList);
        }

        $ok = @mail($toEmail, mb_encode_mimeheader($subject, 'UTF-8'), $htmlBody, implode("\r\n", $headers));
        if (!$ok) {
            self::$lastError = 'PHP mail() returned false. Check server sendmail/postfix or switch to SMTP.';
        }
        return $ok;
    }

    private static function sendViaSmtp(string $toEmail, string $fromEmail, string $fromName, string $subject, string $htmlBody): bool
    {
        $host = trim(Settings::get('smtp_host', ''));
        $port = max(1, (int) Settings::get('smtp_port', '587'));
        $enc  = strtolower(trim(Settings::get('smtp_encryption', 'tls')));
        $user = trim(Settings::get('smtp_username', ''));
        $passEnc = Settings::get('smtp_password_enc', '');
        $pass = '';
        if ($passEnc !== '') {
            if (defined('APP_KEY') && APP_KEY !== '') {
                try {
                    $pass = Crypto::decrypt($passEnc, APP_KEY);
                } catch (\Throwable) {
                    $pass = $passEnc;
                }
            } else {
                $pass = $passEnc;
            }
        }

        if ($host === '') {
            self::$lastError = 'SMTP Host is not configured.';
            return false;
        }

        $remote = ($enc === 'ssl' ? 'ssl://' : 'tcp://') . $host . ':' . $port;
        $ctx = stream_context_create([
            'ssl' => [
                'verify_peer'      => true,
                'verify_peer_name' => true,
            ],
        ]);
        $fp = @stream_socket_client($remote, $errno, $errstr, 15, STREAM_CLIENT_CONNECT, $ctx);
        if (!$fp) {
            self::$lastError = "SMTP connection failed ({$errno}): {$errstr}";
            return false;
        }
        stream_set_timeout($fp, 15);

        $expect = static function (array $codes) use ($fp): array {
            $resp = '';
            while (($line = fgets($fp, 1024)) !== false) {
                $resp .= $line;
                if (isset($line[3]) && $line[3] === ' ') {
                    break;
                }
            }
            $code = (int) substr($resp, 0, 3);
            return [in_array($code, $codes, true), trim($resp)];
        };

        $cmd = static function (string $command, array $codes) use ($fp, $expect): bool {
            fwrite($fp, $command . "\r\n");
            [$ok, $msg] = $expect($codes);
            if (!$ok) {
                MailerService::$lastError = "SMTP error on '{$command}': {$msg}";
            }
            return $ok;
        };

        [$ok, $greet] = $expect([220]);
        if (!$ok) {
            self::$lastError = "SMTP greeting failed: {$greet}";
            fclose($fp);
            return false;
        }

        $ehloHost = preg_replace('/[^a-z0-9.-]/i', '', (string) ($_SERVER['HTTP_HOST'] ?? 'localhost')) ?: 'localhost';
        if (!$cmd("EHLO {$ehloHost}", [250])) {
            fclose($fp);
            return false;
        }

        if ($enc === 'tls') {
            if (!$cmd('STARTTLS', [220])) {
                fclose($fp);
                return false;
            }
            $cryptoOk = @stream_socket_enable_crypto($fp, true, STREAM_CRYPTO_METHOD_TLS_CLIENT);
            if (!$cryptoOk) {
                self::$lastError = 'STARTTLS negotiation failed.';
                fclose($fp);
                return false;
            }
            if (!$cmd("EHLO {$ehloHost}", [250])) {
                fclose($fp);
                return false;
            }
        }

        if ($user !== '') {
            if (!$cmd('AUTH LOGIN', [334]) || !$cmd(base64_encode($user), [334])) {
                fclose($fp);
                return false;
            }
            fwrite($fp, base64_encode($pass) . "\r\n");
            [$okAuth, $authMsg] = $expect([235]);
            if (!$okAuth) {
                self::$lastError = "SMTP authentication failed: {$authMsg}";
                fclose($fp);
                return false;
            }
        }

        $bccList = self::bccAddresses();
        if (!$cmd("MAIL FROM:<{$fromEmail}>", [250]) || !$cmd("RCPT TO:<{$toEmail}>", [250, 251])) {
            fclose($fp);
            return false;
        }
        foreach ($bccList as $bccAddr) {
            $cmd("RCPT TO:<{$bccAddr}>", [250, 251]);
        }
        if (!$cmd('DATA', [354])) {
            fclose($fp);
            return false;
        }

        $encodedFrom = mb_encode_mimeheader($fromName, 'UTF-8') . " <{$fromEmail}>";
        $encodedSubj = mb_encode_mimeheader($subject, 'UTF-8');
        $msgIdHost = explode('@', $fromEmail)[1] ?? $ehloHost;
        $headers = [
            'Date: ' . gmdate('D, d M Y H:i:s +0000'),
            "From: {$encodedFrom}",
            "To: <{$toEmail}>",
            "Reply-To: {$fromEmail}",
            "Subject: {$encodedSubj}",
            'Message-ID: <' . bin2hex(random_bytes(8)) . "@{$msgIdHost}>",
            'MIME-Version: 1.0',
            'Content-Type: text/html; charset=' . (Settings::get('mail_encoding', 'UTF-8') ?: 'UTF-8'),
            'Content-Transfer-Encoding: base64',
            'X-Mailer: BoostonBilling/1.0',
        ];

        $rawMessage = implode("\r\n", $headers) . "\r\n\r\n" . chunk_split(base64_encode($htmlBody));
        $rawMessage = str_replace("\r\n.", "\r\n..", $rawMessage);
        fwrite($fp, $rawMessage . "\r\n.\r\n");

        [$okData, $dataMsg] = $expect([250]);
        if (!$okData) {
            self::$lastError = "SMTP DATA rejected: {$dataMsg}";
            fclose($fp);
            return false;
        }

        @fwrite($fp, "QUIT\r\n");
        fclose($fp);
        return true;
    }

    private static function bccAddresses(): array
    {
        $raw = Settings::get('mail_bcc', '');
        if (trim($raw) === '') {
            return [];
        }
        $out = [];
        foreach (explode(',', $raw) as $part) {
            $addr = trim($part);
            if (filter_var($addr, FILTER_VALIDATE_EMAIL)) {
                $out[] = $addr;
            }
        }
        return array_values(array_unique($out));
    }

    private static function wrapHtml(string $body, string $company, string $subject): string
    {
        if (stripos($body, '<html') !== false || stripos($body, '<!doctype') !== false) {
            return $body;
        }
        $safeCo = htmlspecialchars($company, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        $safeSub = htmlspecialchars($subject, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        $logoUrl = trim(Settings::get('logo_url', ''));
        $headerCustom = trim(Settings::get('mail_header_html', ''));
        $footerCustom = trim(Settings::get('mail_footer_html', ''));
        $sig = trim(Settings::get('mail_signature', ''));

        $headerBlock = $headerCustom !== ''
            ? $headerCustom
            : ($logoUrl !== '' && filter_var($logoUrl, FILTER_VALIDATE_URL)
                ? '<img src="' . htmlspecialchars($logoUrl, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '" alt="' . $safeCo . '" style="max-height:36px;width:auto;display:block;">'
                : $safeCo);
        $sigBlock = $sig !== '' ? '<div style="margin-top:18px;padding-top:12px;border-top:1px solid #e2e8f0;font-size:13px;color:#475569;">' . nl2br(htmlspecialchars($sig, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')) . '</div>' : '';
        $footerBlock = $footerCustom !== '' ? $footerCustom : ('Sent by ' . $safeCo);

        return '<!doctype html><html><body style="margin:0;padding:24px;background:#f4f6f9;font-family:Inter,Arial,sans-serif;color:#1e293b;">'
            . '<div style="max-width:600px;margin:0 auto;background:#ffffff;border:1px solid #e2e8f0;border-radius:8px;overflow:hidden;">'
            . '<div style="background:#0f2c59;color:#ffffff;padding:18px 24px;font-size:17px;font-weight:600;">' . $headerBlock . '</div>'
            . '<div style="padding:24px;line-height:1.6;font-size:14px;"><h2 style="margin:0 0 14px;font-size:16px;color:#0f2c59;">' . $safeSub . '</h2>' . $body . $sigBlock . '</div>'
            . '<div style="padding:14px 24px;background:#f8fafc;border-top:1px solid #e2e8f0;font-size:12px;color:#64748b;">' . $footerBlock . '</div>'
            . '</div></body></html>';
    }
}
