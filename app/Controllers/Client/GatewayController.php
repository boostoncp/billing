<?php
declare(strict_types=1);

namespace App\Controllers\Client;

use App\Core\Auth;
use App\Core\Cache;
use App\Core\Database;
use App\Core\HookEngine;
use App\Core\Settings;
use App\Core\Theme;
use App\Core\WhmcsBridge;
use App\Services\GatewayConfig;
use App\Services\MailerService;
use App\Services\ProvisioningService;

final class GatewayController
{
    public function pay(array $params): void
    {
        $client = Auth::requireClient();
        $id = (int) ($params['id'] ?? 0);
        if (!\App\Core\Csrf::verify()) {
            flash('error', 'Session expired. Please try again.');
            redirect(app_url("client/invoices/{$id}"));
        }
        $gateway = preg_replace('/[^a-z0-9_]/i', '', (string) ($_POST['gateway'] ?? 'banktransfer'));

        $activeRows = Database::fetchAll("SELECT module_name FROM module_configs WHERE module_type = 'gateway' AND setting_key = 'active' AND setting_value = '1'");
        $allowed = !empty($activeRows) ? array_column($activeRows, 'module_name') : ['banktransfer'];
        if (!in_array($gateway, $allowed, true)) {
            flash('error', 'Selected payment gateway is not active.');
            redirect(app_url("client/invoices/{$id}"));
        }

        $invoice = Database::fetchOne(
            'SELECT * FROM invoices WHERE id = :id AND client_id = :cid LIMIT 1',
            ['id' => $id, 'cid' => (int) $client['id']]
        );
        if (!$invoice || $invoice['status'] === 'Paid') {
            redirect(app_url("client/invoices/{$id}"));
        }

        $gwFile = base_path("modules/gateways/{$gateway}.php");
        $gwCfg  = GatewayConfig::getAll($gateway);
        $companyName = Settings::get('company_name', 'Booston Billing');
        $systemUrl = rtrim(Settings::get('system_url', app_url()), '/') . '/';
        $fullClient = Database::fetchOne('SELECT * FROM clients WHERE id = :id LIMIT 1', ['id' => (int) $client['id']]) ?: $client;
        $invNum = $invoice['invoice_num'] ?: (string) $id;
        $instructions = 'Please complete payment using ' . ucfirst($gateway) . '.';

        // Recompute optional gateway surcharge cleanly on the base unpaid invoice amount
        Database::execute("DELETE FROM invoice_items WHERE invoice_id = :id AND rel_type = 'GatewayFee'", ['id' => $id]);
        $itemCount = (int) (Database::fetchColumn('SELECT COUNT(*) FROM invoice_items WHERE invoice_id = :id', ['id' => $id]) ?: 0);
        if ($itemCount > 0) {
            $baseSubtotal = (float) (Database::fetchColumn('SELECT COALESCE(SUM(amount), 0) FROM invoice_items WHERE invoice_id = :id', ['id' => $id]) ?: 0);
            $appliedCred  = max(0.0, (float) ($invoice['credit'] ?? 0));
            $baseTotal    = round(max(0.0, $baseSubtotal + (float) ($invoice['tax'] ?? 0) - $appliedCred), 2);
        } else {
            $baseTotal = round(max(0.0, (float) $invoice['total']), 2);
        }

        $feeInfo = function_exists('gateway_fee_for')
            ? gateway_fee_for($gateway, $baseTotal)
            : ['enabled' => false, 'fee' => 0.0, 'label' => 'Gateway Processing Fee'];

        $payableTotal = $baseTotal;
        if (!empty($feeInfo['enabled']) && (float) ($feeInfo['fee'] ?? 0) > 0) {
            $feeAmt = round((float) $feeInfo['fee'], 2);
            $payableTotal = round($baseTotal + $feeAmt, 2);
            Database::execute(
                'INSERT INTO invoice_items (invoice_id, client_id, rel_type, rel_id, description, amount, taxed)
                 VALUES (:iid, :cid, "GatewayFee", 0, :desc, :amt, 0)',
                [
                    'iid'  => $id,
                    'cid'  => (int) $fullClient['id'],
                    'desc' => (string) ($feeInfo['label'] ?? 'Gateway Processing Fee') . ' (' . ucfirst($gateway) . ')',
                    'amt'  => $feeAmt,
                ]
            );
        }

        Database::execute(
            'UPDATE invoices SET payment_method = :gw, total = :tot WHERE id = :id',
            ['gw' => $gateway, 'tot' => $payableTotal, 'id' => $id]
        );
        $invoice['total'] = $payableTotal;

        $activeCur = active_currency((int) ($fullClient['currency_id'] ?? 1));
        $currencyCode = strtoupper((string) ($activeCur['code'] ?? 'USD')) ?: 'USD';

        if (WhmcsBridge::includeModule($gwFile)) {
            $fn = $gateway . '_link';
            if (function_exists($fn)) {
                $paramsData = array_merge($gwCfg, [
                    // Booston Native
                    'invoice_id'    => $id,
                    'invoice_num'   => $invNum,
                    'amount'        => number_format($payableTotal, 2, '.', ''),
                    'client'        => $fullClient,
                    'config'        => $gwCfg,
                    'callback'      => app_url("gateway/callback/{$gateway}"),
                    // WHMCS Compat
                    'invoiceid'     => $id,
                    'description'   => "{$companyName} - Invoice #{$invNum}",
                    'currency'      => $currencyCode,
                    'companyname'   => $companyName,
                    'systemurl'     => $systemUrl,
                    'returnurl'     => app_url("client/invoices/{$id}"),
                    'langpaynow'    => 'Pay Now',
                    'paymentmethod' => $gateway,
                    'clientdetails' => [
                        'userid'      => (int) $fullClient['id'],
                        'firstname'   => (string) ($fullClient['first_name'] ?? ''),
                        'lastname'    => (string) ($fullClient['last_name'] ?? ''),
                        'email'       => (string) ($fullClient['email'] ?? ''),
                        'address1'    => (string) ($fullClient['address1'] ?? ''),
                        'city'        => (string) ($fullClient['city'] ?? ''),
                        'state'       => (string) ($fullClient['state'] ?? ''),
                        'postcode'    => (string) ($fullClient['postcode'] ?? ''),
                        'country'     => (string) ($fullClient['country'] ?? 'BD'),
                        'phonenumber' => (string) ($fullClient['phone'] ?? ''),
                    ],
                ]);
                $instructions = (string) $fn($paramsData);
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
        $payload = array_merge($_GET, $_POST);

        Database::execute(
            'INSERT INTO gateway_logs (gateway, data, result) VALUES (:gw, :d, :r)',
            ['gw' => $gateway, 'd' => json_encode($payload), 'r' => 'Received']
        );

        $invoiceId = (int) ($payload['invoice_id'] ?? 0);
        if ($invoiceId <= 0 && !empty($payload['tran_id']) && preg_match('/^INV(\d+)-/i', (string) $payload['tran_id'], $im)) {
            $invoiceId = (int) $im[1];
            $payload['invoice_id'] = $invoiceId;
        }
        $transId   = trim((string) ($payload['trans_id'] ?? $payload['paymentID'] ?? $payload['val_id'] ?? $payload['session_id'] ?? ''));

        $gwFile = base_path("modules/gateways/{$gateway}.php");
        $gwCfg  = GatewayConfig::getAll($gateway);
        $cbFile = base_path("modules/gateways/callback/{$gateway}.php");

        if (is_file($gwFile) && WhmcsBridge::includeModule($gwFile)) {
            $verifyFn = $gateway . '_verify';
            if (function_exists($verifyFn)) {
                if ($invoiceId > 0 && $transId !== '' && $verifyFn($payload, $gwCfg)) {
                    $finalTid = trim((string) ($payload['_verified_trx_id'] ?? $transId));
                    $dup = Database::fetchColumn('SELECT id FROM transactions WHERE trans_id = :t LIMIT 1', ['t' => $finalTid]);
                    if ($dup) {
                        flash('error', 'Duplicate transaction ID detected.');
                        redirect(app_url("client/invoices/{$invoiceId}"));
                    }
                    addInvoicePayment($invoiceId, $finalTid, 0, 0, $gateway);
                    flash('success', 'Payment completed successfully via ' . ucfirst($gateway) . '!');
                    redirect(app_url("client/invoices/{$invoiceId}"));
                }
                if ($invoiceId > 0 && isset($payload['status']) && in_array(strtolower((string) $payload['status']), ['cancel', 'failure', 'failed'], true)) {
                    flash('error', ucfirst($gateway) . ' payment was cancelled or failed.');
                    redirect(app_url("client/invoices/{$invoiceId}"));
                }
            } elseif (is_file($cbFile)) {
                WhmcsBridge::boot();
                require $cbFile;
                return;
            }
        } elseif (is_file($cbFile)) {
            WhmcsBridge::boot();
            require $cbFile;
            return;
        }

        if ($invoiceId > 0) {
            flash('success', 'Payment reference submitted for verification.');
            redirect(app_url("client/invoices/{$invoiceId}"));
        }
        redirect(app_url('client/invoices'));
    }

    public function whmcsCallback(array $params): void
    {
        $file = preg_replace('/[^a-z0-9_]/i', '', basename((string) ($params['file'] ?? ''), '.php'));
        $cbFile = base_path("modules/gateways/callback/{$file}.php");
        if ($file !== '' && is_file($cbFile)) {
            WhmcsBridge::boot();
            require $cbFile;
            return;
        }
        http_response_code(404);
        echo 'Callback handler not found.';
    }
}
