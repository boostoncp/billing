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

    public static function send(?int $clientId, string $toEmail, string $subject, string $htmlBody, array $opts = []): bool
    {
        self::$lastError = '';
        if (!filter_var($toEmail, FILTER_VALIDATE_EMAIL)) {
            self::$lastError = 'Invalid recipient email address.';
            return false;
        }

        $company   = Settings::get('company_name', 'Booston Billing');
        $fromEmail = trim((string) ($opts['from_email'] ?? ''));
        if ($fromEmail === '' || !filter_var($fromEmail, FILTER_VALIDATE_EMAIL)) {
            $fromEmail = Settings::get('smtp_from_email', '');
        }
        if ($fromEmail === '' || !filter_var($fromEmail, FILTER_VALIDATE_EMAIL)) {
            $fromEmail = Settings::get('system_email', 'noreply@' . ($_SERVER['HTTP_HOST'] ?? 'localhost'));
        }
        $fromName = trim((string) ($opts['from_name'] ?? '')) ?: (Settings::get('smtp_from_name', '') ?: $company);
        $wrappedBody = !empty($opts['plain_text'])
            ? strip_tags($htmlBody)
            : self::wrapHtml($htmlBody, $company, $subject, (bool) ($opts['append_signature'] ?? true));

        $driver = Settings::get('mail_driver', 'mail');
        if ($driver === 'smtp') {
            $sent = self::sendViaSmtp($toEmail, $fromEmail, $fromName, $subject, $wrappedBody);
        } else {
            $sent = self::sendViaPhpMail($toEmail, $fromEmail, $fromName, $subject, $wrappedBody);
        }

        $copyRaw = trim((string) ($opts['copy_to'] ?? ''));
        if ($sent && $copyRaw !== '') {
            foreach (array_filter(array_map('trim', explode(',', $copyRaw))) as $cc) {
                if (filter_var($cc, FILTER_VALIDATE_EMAIL) && strcasecmp($cc, $toEmail) !== 0) {
                    if ($driver === 'smtp') {
                        self::sendViaSmtp($cc, $fromEmail, $fromName, $subject, $wrappedBody);
                    } else {
                        self::sendViaPhpMail($cc, $fromEmail, $fromName, $subject, $wrappedBody);
                    }
                }
            }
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

        $tpl = Database::fetchOne('SELECT subject, message, disabled, from_name, from_email, copy_to, plain_text FROM email_templates WHERE name = :n LIMIT 1', ['n' => $templateName]);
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
            'signature'    => Settings::get('mail_signature', ''),
            'date'         => date('Y-m-d'),
            'time'         => date('H:i'),
        ], $vars);

        $hasSigToken = str_contains($message, '{$signature}');
        foreach ($mergedVars as $k => $v) {
            $placeholder = '{$' . $k . '}';
            $val = (string) $v;
            $subject = str_replace($placeholder, $val, $subject);
            $safeVal = ($k === 'signature')
                ? self::renderSignatureHtml($val)
                : htmlspecialchars($val, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
            $message = str_replace($placeholder, $safeVal, $message);
        }

        return self::send($clientId, $toEmail, $subject, $message, [
            'from_name'        => (string) ($tpl['from_name'] ?? ''),
            'from_email'       => (string) ($tpl['from_email'] ?? ''),
            'copy_to'          => (string) ($tpl['copy_to'] ?? ''),
            'plain_text'       => !empty($tpl['plain_text']),
            'append_signature' => !$hasSigToken,
        ]);
    }

    public static function sendAdminTemplate(string $templateName, array $vars = []): bool
    {
        $adminEmail = trim(Settings::get('system_email', ''));
        if (!filter_var($adminEmail, FILTER_VALIDATE_EMAIL)) {
            $adminRow = Database::fetchOne('SELECT email FROM admins ORDER BY id ASC LIMIT 1');
            $adminEmail = trim((string) ($adminRow['email'] ?? ''));
        }
        if (!filter_var($adminEmail, FILTER_VALIDATE_EMAIL)) {
            return false;
        }
        return self::sendTemplate($templateName, null, array_merge(['client_name' => 'Administrator'], $vars), $adminEmail);
    }

    public static function defaultTemplates(): array
    {
        return [
            // General Messages
            'Client Signup Welcome Email' => [
                'type'    => 'general',
                'subject' => 'Welcome to {$company_name}!',
                'message' => '<p>Dear {$client_name},</p><p>Thank you for creating an account with <strong>{$company_name}</strong>.</p><p>You can manage your hosting services, domains, invoices, and support tickets anytime from your Client Area:</p><p><a href="{$system_url}/client">{$system_url}/client</a></p>',
            ],
            'Client Email Verification' => [
                'type'    => 'general',
                'subject' => 'Confirm Your Email Address — {$company_name}',
                'message' => '<p>Dear {$client_name},</p><p>Please verify your email address to activate full access to your <strong>{$company_name}</strong> account:</p><p><a href="{$verify_url}">{$verify_url}</a></p><p>If you did not create this account, please ignore this email.</p>',
            ],
            'Client Password Reset' => [
                'type'    => 'general',
                'subject' => 'Password Reset Request — {$company_name}',
                'message' => '<p>Dear {$client_name},</p><p>We received a request to reset your Client Area password. Click the secure link below to choose a new password (valid for 60 minutes):</p><p><a href="{$reset_url}">{$reset_url}</a></p><p>If you did not request a password reset, you can safely ignore this email.</p>',
            ],
            'Order Confirmation' => [
                'type'    => 'general',
                'subject' => 'Order Confirmation (#{$order_num}) — {$company_name}',
                'message' => '<p>Dear {$client_name},</p><p>Thank you for your order <strong>#{$order_num}</strong>.</p><p><strong>Item:</strong> {$order_details}<br><strong>Amount:</strong> {$order_amount}<br><strong>Payment Method:</strong> {$payment_method}</p><p>You can view your invoice and track provisioning in your <a href="{$invoice_url}">Client Area</a>.</p>',
            ],
            'Quote Delivery' => [
                'type'    => 'general',
                'subject' => 'New Price Quote (#{$quote_id}) — {$subject}',
                'message' => '<p>Dear {$client_name},</p><p>A new quote <strong>#{$quote_id}</strong> ({$subject}) has been prepared for you.</p><p><strong>Total:</strong> {$total}<br><strong>Valid Until:</strong> {$valid_until}</p><p>Review and accept this quote in your <a href="{$quote_url}">Client Area</a>.</p>',
            ],
            'Quote Accepted' => [
                'type'    => 'general',
                'subject' => 'Quote #{$quote_id} Accepted — {$company_name}',
                'message' => '<p>Dear {$client_name},</p><p>Thank you for accepting quote <strong>#{$quote_id}</strong> ({$subject}). An invoice <strong>#{$invoice_num}</strong> has been generated for <strong>{$total}</strong>.</p><p><a href="{$invoice_url}">View &amp; Pay Invoice</a></p>',
            ],

            // Invoice Messages
            'Invoice Created' => [
                'type'    => 'invoice',
                'subject' => 'Invoice #{$invoice_num} Generated',
                'message' => '<p>Dear {$client_name},</p><p>A new invoice <strong>#{$invoice_num}</strong> has been generated for your account.</p><p><strong>Amount Due:</strong> {$total}<br><strong>Due Date:</strong> {$due_date}</p><p><a href="{$invoice_url}">View &amp; Pay Invoice</a></p>',
            ],
            'Invoice Payment Reminder' => [
                'type'    => 'invoice',
                'subject' => 'Upcoming Payment Reminder — Invoice #{$invoice_num}',
                'message' => '<p>Dear {$client_name},</p><p>This is a friendly reminder that invoice <strong>#{$invoice_num}</strong> (Amount: <strong>{$total}</strong>) is due on <strong>{$due_date}</strong>.</p><p><a href="{$invoice_url}">View &amp; Pay Invoice</a></p>',
            ],
            'First Invoice Overdue Notice' => [
                'type'    => 'invoice',
                'subject' => 'First Overdue Notice — Invoice #{$invoice_num}',
                'message' => '<p>Dear {$client_name},</p><p>Your invoice <strong>#{$invoice_num}</strong> (Amount Due: <strong>{$total}</strong>, Due Date: {$due_date}) is now past due.</p><p>Please submit payment at your earliest convenience:</p><p><a href="{$invoice_url}">Pay Invoice Now</a></p>',
            ],
            'Second Invoice Overdue Notice' => [
                'type'    => 'invoice',
                'subject' => 'Second Overdue Notice — Invoice #{$invoice_num}',
                'message' => '<p>Dear {$client_name},</p><p>This is our second notice regarding overdue invoice <strong>#{$invoice_num}</strong> (Amount Due: <strong>{$total}</strong>, Due Date: {$due_date}).</p><p>Please settle this balance promptly to avoid service interruption:</p><p><a href="{$invoice_url}">Pay Invoice Now</a></p>',
            ],
            'Third Invoice Overdue Notice' => [
                'type'    => 'invoice',
                'subject' => 'Final Overdue Notice — Invoice #{$invoice_num}',
                'message' => '<p>Dear {$client_name},</p><p>This is the final notice for overdue invoice <strong>#{$invoice_num}</strong> (Amount Due: <strong>{$total}</strong>, Due Date: {$due_date}). Associated services may be suspended automatically.</p><p><a href="{$invoice_url}">Pay Invoice Immediately</a></p>',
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
            'Invoice Refund Confirmation' => [
                'type'    => 'invoice',
                'subject' => 'Refund Processed — Invoice #{$invoice_num}',
                'message' => '<p>Dear {$client_name},</p><p>A refund of <strong>{$amount}</strong> has been processed for Invoice <strong>#{$invoice_num}</strong>.</p><p>If you have any questions, please contact our billing team.</p>',
            ],

            // Product/Service Messages
            'Hosting Account Welcome Email' => [
                'type'    => 'product',
                'subject' => 'New Account Information — {$product_name}',
                'message' => '<p>Dear {$client_name},</p><p>Your hosting service <strong>{$product_name}</strong> has been provisioned and is now <strong>Active</strong>.</p><p><strong>Domain:</strong> {$domain}<br><strong>Username:</strong> {$username}<br><strong>Server:</strong> {$server_hostname}</p><p>Login to your Client Area for one-click panel SSO access.</p>',
            ],
            'Dedicated/VPS Server Welcome Email' => [
                'type'    => 'product',
                'subject' => 'New Server Information — {$product_name}',
                'message' => '<p>Dear {$client_name},</p><p>Your server <strong>{$product_name}</strong> has been provisioned and is ready.</p><p><strong>Hostname / Domain:</strong> {$domain}<br><strong>Primary IP / Server:</strong> {$server_hostname}<br><strong>Username:</strong> {$username}</p><p>Manage your server anytime from your Client Area.</p>',
            ],
            'Reseller Account Welcome Email' => [
                'type'    => 'product',
                'subject' => 'New Reseller Account Information — {$product_name}',
                'message' => '<p>Dear {$client_name},</p><p>Your reseller hosting account <strong>{$product_name}</strong> is now <strong>Active</strong>.</p><p><strong>Primary Domain:</strong> {$domain}<br><strong>Username:</strong> {$username}<br><strong>Server:</strong> {$server_hostname}</p>',
            ],
            'Other Product/Service Welcome Email' => [
                'type'    => 'product',
                'subject' => 'Service Activated — {$product_name}',
                'message' => '<p>Dear {$client_name},</p><p>Your service <strong>{$product_name}</strong> is now <strong>Active</strong>.</p><p><strong>Reference / Domain:</strong> {$domain}</p>',
            ],
            'Service Suspension Notification' => [
                'type'    => 'product',
                'subject' => 'Service Suspension Notification — {$product_name}',
                'message' => '<p>Dear {$client_name},</p><p>Your service <strong>{$product_name}</strong> ({$domain}) has been suspended.</p><p><strong>Reason:</strong> {$suspend_reason}</p><p>Please resolve any overdue invoices in your Client Area to reactivate the service automatically.</p>',
            ],
            'Service Unsuspension Notification' => [
                'type'    => 'product',
                'subject' => 'Service Reactivated — {$product_name}',
                'message' => '<p>Dear {$client_name},</p><p>Good news! Your service <strong>{$product_name}</strong> ({$domain}) has been unsuspended and is now <strong>Active</strong> again.</p>',
            ],
            'Cancellation Request Confirmation' => [
                'type'    => 'product',
                'subject' => 'Cancellation Request Received — {$product_name}',
                'message' => '<p>Dear {$client_name},</p><p>We have received your cancellation request for <strong>{$product_name}</strong> ({$domain}).</p><p><strong>Cancellation Type:</strong> {$cancel_type}</p><p>Thank you for using {$company_name}.</p>',
            ],

            // Domain Messages
            'Domain Registration Confirmation' => [
                'type'    => 'domain',
                'subject' => 'Domain Registration Confirmation — {$domain}',
                'message' => '<p>Dear {$client_name},</p><p>Your domain <strong>{$domain}</strong> has been registered successfully for <strong>{$reg_period} Year(s)</strong>.</p><p>Manage your nameservers, registrar lock, and DNS anytime in your Client Area.</p>',
            ],
            'Domain Transfer Initiated' => [
                'type'    => 'domain',
                'subject' => 'Domain Transfer Initiated — {$domain}',
                'message' => '<p>Dear {$client_name},</p><p>Your transfer request for <strong>{$domain}</strong> has been initiated with the registrar. Please watch for any confirmation email from the current registrar.</p>',
            ],
            'Domain Transfer Completed' => [
                'type'    => 'domain',
                'subject' => 'Domain Transfer Completed — {$domain}',
                'message' => '<p>Dear {$client_name},</p><p>Your domain <strong>{$domain}</strong> transfer has completed and is now Active in your account.</p>',
            ],
            'Domain Renewal Confirmation' => [
                'type'    => 'domain',
                'subject' => 'Domain Renewal Confirmation — {$domain}',
                'message' => '<p>Dear {$client_name},</p><p>Your domain <strong>{$domain}</strong> has been renewed successfully. New Expiry Date: <strong>{$expiry_date}</strong>.</p>',
            ],
            'Upcoming Domain Renewal Notice' => [
                'type'    => 'domain',
                'subject' => 'Upcoming Domain Renewal Notice — {$domain}',
                'message' => '<p>Dear {$client_name},</p><p>Your domain <strong>{$domain}</strong> is scheduled to expire on <strong>{$expiry_date}</strong> ({$days_until} days remaining).</p><p>Please ensure your renewal invoice is paid or manage auto-renew in your <a href="{$domain_url}">Client Area</a>.</p>',
            ],
            'Expired Domain Notice' => [
                'type'    => 'domain',
                'subject' => 'Expired Domain Notice — {$domain}',
                'message' => '<p>Dear {$client_name},</p><p>Your domain <strong>{$domain}</strong> expired on <strong>{$expiry_date}</strong>. Renew as soon as possible in your <a href="{$domain_url}">Client Area</a> to prevent permanent loss.</p>',
            ],

            // Support Messages
            'Support Ticket Opened' => [
                'type'    => 'support',
                'subject' => '[Ticket #{$tid}] {$subject}',
                'message' => '<p>Dear {$client_name},</p><p>Your support ticket <strong>#{$tid}</strong> ({$subject}) has been opened. Our team will respond shortly.</p>',
            ],
            'Support Ticket Opened by Admin' => [
                'type'    => 'support',
                'subject' => '[Ticket #{$tid}] {$subject}',
                'message' => '<p>Dear {$client_name},</p><p>Our support team has opened ticket <strong>#{$tid}</strong> ({$subject}) for your account:</p><p>{$message}</p><p><a href="{$ticket_url}">View &amp; Reply to Ticket</a></p>',
            ],
            'Support Ticket Reply' => [
                'type'    => 'support',
                'subject' => '[Ticket #{$tid}] {$subject}',
                'message' => '<p>Dear {$client_name},</p><p>There is a new staff reply on ticket <strong>#{$tid}</strong>:</p><blockquote style="border-left:3px solid #1858a8;padding-left:12px;margin:12px 0;">{$message}</blockquote><p><a href="{$ticket_url}">View Ticket</a></p>',
            ],
            'Support Ticket Auto Close Notification' => [
                'type'    => 'support',
                'subject' => 'Ticket #{$tid} Closed Due to Inactivity',
                'message' => '<p>Dear {$client_name},</p><p>Your support ticket <strong>#{$tid}</strong> ({$subject}) has been automatically closed due to inactivity. You may reopen it anytime from your <a href="{$ticket_url}">Client Area</a>.</p>',
            ],

            // Admin Notifications
            'Admin: New Order Notification' => [
                'type'    => 'admin',
                'subject' => 'New Order #{$order_num} Placed ({$order_amount})',
                'message' => '<p>A new order <strong>#{$order_num}</strong> has been placed by <strong>{$customer_name}</strong>.</p><p><strong>Details:</strong> {$order_details}<br><strong>Amount:</strong> {$order_amount}<br><strong>Gateway:</strong> {$payment_method}</p>',
            ],
            'Admin: Automatic Setup Failed' => [
                'type'    => 'admin',
                'subject' => 'Automatic Setup Failed — Service #{$service_id}',
                'message' => '<p>Automatic provisioning failed for Service <strong>#{$service_id}</strong> ({$product_name} — {$domain}).</p><p><strong>Error:</strong> {$error_message}</p>',
            ],
            'Admin: New Cancellation Request' => [
                'type'    => 'admin',
                'subject' => 'New Cancellation Request — Service #{$service_id}',
                'message' => '<p>A cancellation request ({$cancel_type}) was submitted for Service <strong>#{$service_id}</strong> ({$domain}).</p><p><strong>Reason:</strong> {$reason}</p>',
            ],
            'Admin: Domain Renewal Failed' => [
                'type'    => 'admin',
                'subject' => 'Domain Renewal Failed — {$domain}',
                'message' => '<p>Automatic registrar renewal failed for domain <strong>{$domain}</strong>.</p><p><strong>Error:</strong> {$error_message}</p>',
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

    private static function renderSignatureHtml(string $sig): string
    {
        $sig = trim($sig);
        if ($sig === '') {
            return '';
        }
        $hasHtml = str_contains($sig, '<') && str_contains($sig, '>');
        return $hasHtml
            ? (string) preg_replace('#<script\b[^>]*>.*?</script>#is', '', $sig)
            : nl2br(htmlspecialchars($sig, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'));
    }

    private static function wrapHtml(string $body, string $company, string $subject, bool $appendSig = true): string
    {
        if (stripos($body, '<html') !== false || stripos($body, '<!doctype') !== false) {
            return $body;
        }
        $safeCo = htmlspecialchars($company, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        $safeSub = htmlspecialchars($subject, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        $logoUrl = brand_logo_url('dark');
        $headerCustom = trim(Settings::get('mail_header_html', ''));
        $footerCustom = trim(Settings::get('mail_footer_html', ''));
        $sig = trim(Settings::get('mail_signature', ''));

        $headerBlock = $headerCustom !== ''
            ? $headerCustom
            : ($logoUrl !== ''
                ? '<img src="' . htmlspecialchars($logoUrl, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '" alt="' . $safeCo . '" style="max-height:42px;width:auto;display:block;">'
                : $safeCo);
        $renderedSig = $appendSig ? self::renderSignatureHtml($sig) : '';
        $sigBlock = $renderedSig !== ''
            ? '<div style="margin-top:20px;padding-top:14px;border-top:1px solid #e2e8f0;font-size:13px;color:#475569;">' . $renderedSig . '</div>'
            : '';
        $footerBlock = $footerCustom !== '' ? $footerCustom : ('Sent by ' . $safeCo);

        return '<!doctype html><html><body style="margin:0;padding:24px;background:#f4f6f9;font-family:Inter,Arial,sans-serif;color:#1e293b;">'
            . '<div style="max-width:600px;margin:0 auto;background:#ffffff;border:1px solid #e2e8f0;border-radius:8px;overflow:hidden;">'
            . '<div style="background:#0f2c59;color:#ffffff;padding:18px 24px;font-size:17px;font-weight:600;">' . $headerBlock . '</div>'
            . '<div style="padding:24px;line-height:1.6;font-size:14px;"><h2 style="margin:0 0 14px;font-size:16px;color:#0f2c59;">' . $safeSub . '</h2>' . $body . $sigBlock . '</div>'
            . '<div style="padding:14px 24px;background:#f8fafc;border-top:1px solid #e2e8f0;font-size:12px;color:#64748b;">' . $footerBlock . '</div>'
            . '</div></body></html>';
    }
}
