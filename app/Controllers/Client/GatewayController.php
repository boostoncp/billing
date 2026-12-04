<?php
declare(strict_types=1);

namespace App\Controllers\Client;

use App\Core\Auth;
use App\Core\Cache;
use App\Core\Database;
use App\Core\HookEngine;
use App\Core\Settings;
use App\Core\Theme;
use App\Services\GatewayConfig;
use App\Services\MailerService;
use App\Services\ProvisioningService;

final class GatewayController
{
    public function pay(array $params): void
    {
        $client = Auth::requireClient();
        $id = (int) ($params['id'] ?? 0);
        $gateway = preg_replace('/[^a-z0-9_]/i', '', (string) ($_POST['gateway'] ?? 'banktransfer'));

        $invoice = Database::fetchOne(
            'SELECT * FROM invoices WHERE id = :id AND client_id = :cid LIMIT 1',
            ['id' => $id, 'cid' => (int) $client['id']]
        );
        if (!$invoice || $invoice['status'] === 'Paid') {
            redirect(app_url("client/invoices/{$id}"));
        }

        $gwFile = base_path("modules/gateways/{$gateway}.php");
        $gwCfg  = GatewayConfig::getAll($gateway);
        $instructions = 'Please complete payment using ' . ucfirst($gateway) . '.';
        if (is_file($gwFile)) {
            require_once $gwFile;
            $fn = $gateway . '_link';
            if (function_exists($fn)) {
                $instructions = (string) $fn([
                    'invoice_id'  => $id,
                    'invoice_num' => $invoice['invoice_num'] ?: $id,
                    'amount'      => (float) $invoice['total'],
                    'client'      => $client,
                    'config'      => $gwCfg,
                    'callback'    => app_url("gateway/callback/{$gateway}"),
                ]);
            }
        }

        Theme::orderform('gateway_pay', [
            'pageTitle'    => 'Pay Invoice #' . ($invoice['invoice_num'] ?: $id),
            'companyName'  => Settings::get('company_name', 'Booston Billing'),
            'invoice'      => $invoice,
            'gateway'      => $gateway,
            'instructions' => $instructions,
        ]);
    }

    public function callback(array $params): void
    {
        $gateway = preg_replace('/[^a-z0-9_]/i', '', (string) ($params['gateway'] ?? ''));
        $payload = $_POST ?: $_GET;

        Database::execute(
            'INSERT INTO gateway_logs (gateway, data, result) VALUES (:gw, :d, :r)',
            ['gw' => $gateway, 'd' => json_encode($payload), 'r' => 'Received']
        );

        $invoiceId = (int) ($payload['invoice_id'] ?? 0);
        $transId   = trim((string) ($payload['trans_id'] ?? $payload['paymentID'] ?? $payload['val_id'] ?? $payload['session_id'] ?? ''));

        $gwFile = base_path("modules/gateways/{$gateway}.php");
        $gwCfg  = GatewayConfig::getAll($gateway);
        if ($invoiceId > 0 && $transId !== '' && is_file($gwFile)) {
            require_once $gwFile;
            $verifyFn = $gateway . '_verify';
            if (function_exists($verifyFn) && $verifyFn($payload, $gwCfg)) {
                $invoice = Database::fetchOne('SELECT * FROM invoices WHERE id = :id LIMIT 1', ['id' => $invoiceId]);
                if ($invoice && $invoice['status'] !== 'Paid') {
                    Database::transaction(static function () use ($invoice, $invoiceId, $gateway, $transId): void {
                        Database::execute(
                            'INSERT INTO transactions (client_id, invoice_id, gateway, trans_id, description, amount_in, date)
                             VALUES (:cid, :iid, :gw, :tid, :desc, :amt, NOW())',
                            ['cid' => (int) $invoice['client_id'], 'iid' => $invoiceId, 'gw' => $gateway, 'tid' => $transId, 'desc' => 'Gateway Payment #' . $invoiceId, 'amt' => (float) $invoice['total']]
                        );
                        Database::execute('UPDATE invoices SET status = "Paid", date_paid = NOW() WHERE id = :id', ['id' => $invoiceId]);
                    });
                    Cache::forget('admin:dashboard:stats');
                    HookEngine::run('InvoicePaid', ['invoice_id' => $invoiceId]);
                    ProvisioningService::provisionPaidInvoice($invoiceId);
                    MailerService::sendTemplate('Invoice Payment Confirmation', (int) $invoice['client_id'], [
                        'invoice_num' => $invoice['invoice_num'] ?: (string) $invoiceId,
                        'amount'      => format_currency($invoice['total']),
                        'gateway'     => ucfirst($gateway),
                        'trans_id'    => $transId,
                    ]);
                }
            }
        }

        if ($invoiceId > 0) {
            flash('success', 'Payment reference submitted for verification.');
            redirect(app_url("client/invoices/{$invoiceId}"));
        }
        redirect(app_url('client/invoices'));
    }
}
