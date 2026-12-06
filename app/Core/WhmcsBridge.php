<?php
/**
 * Booston Billing WHMCS Compatibility Bridge.
 * Allows open-source WHMCS Server, Registrar, Payment Gateway, and Addon modules to run cleanly.
 */

namespace App\Core {
    final class WhmcsBridge
    {
        private static bool $booted = false;

        public static function boot(): void
        {
            if (self::$booted) {
                return;
            }
            self::$booted = true;

            if (!defined('WHMCS')) {
                define('WHMCS', true);
            }
            if (!defined('ROOTDIR')) {
                define('ROOTDIR', base_path());
            }

            if (!isset($GLOBALS['_LANG']) || !is_array($GLOBALS['_LANG'])) {
                $GLOBALS['_LANG'] = [];
            }
            $GLOBALS['_LANG'] = array_merge([
                'invoicerefnum' => 'Reference Number',
                'paynow'        => 'Pay Now',
                'invoicespaynow'=> 'Pay Now',
                'makepayment'   => 'Make Payment',
            ], $GLOBALS['_LANG']);

            require_once __DIR__ . '/WhmcsCapsuleShim.php';
        }

        public static function includeModule(string $filePath): bool
        {
            self::boot();
            if (!is_file($filePath)) {
                return false;
            }
            $head = (string) @file_get_contents($filePath, false, null, 0, 4096);
            if ((stripos($head, 'ionCube') !== false || str_contains($head, '_il_exec')) && !extension_loaded('ionCube Loader')) {
                error_log('Skipped ionCube-encoded module without loader: ' . basename($filePath));
                return false;
            }
            $dir = dirname($filePath);
            $prevInclude = get_include_path();
            set_include_path($dir . PATH_SEPARATOR . base_path() . PATH_SEPARATOR . $prevInclude);
            try {
                require_once $filePath;
                return true;
            } catch (\Throwable $e) {
                error_log('Module load error (' . basename($filePath) . '): ' . $e->getMessage());
                return false;
            } finally {
                set_include_path($prevInclude);
            }
        }
    }
}

namespace {
    use App\Core\Cache;
    use App\Core\Database;
    use App\Core\HookEngine;
    use App\Core\Settings;
    use App\Services\GatewayConfig;
    use App\Services\MailerService;
    use App\Services\ProvisioningService;

    if (!function_exists('logModuleCall')) {
        function logModuleCall($module, $action, $request, $response, $processedData = '', $replaceVars = [])
        {
            try {
                $reqStr = is_string($request) ? $request : (string) json_encode($request);
                $resStr = is_string($response) ? $response : (string) json_encode($response);
                if (is_array($replaceVars)) {
                    foreach ($replaceVars as $secret) {
                        if (is_string($secret) && $secret !== '') {
                            $reqStr = str_replace($secret, '***', $reqStr);
                            $resStr = str_replace($secret, '***', $resStr);
                        }
                    }
                }
                Database::execute(
                    'INSERT INTO gateway_logs (gateway, data, result, created_at) VALUES (:gw, :d, :r, NOW())',
                    [
                        'gw' => substr((string) $module . ':' . (string) $action, 0, 64),
                        'd'  => substr($reqStr . "\n---\n" . $resStr, 0, 16000),
                        'r'  => is_array($processedData) ? 'OK' : substr((string) $processedData, 0, 64),
                    ]
                );
            } catch (\Throwable) {
            }
        }
    }

    if (!function_exists('logTransaction')) {
        function logTransaction($gateway, $data, $result)
        {
            try {
                $str = is_string($data) ? $data : (string) json_encode($data);
                Database::execute(
                    'INSERT INTO gateway_logs (gateway, data, result, created_at) VALUES (:gw, :d, :r, NOW())',
                    [
                        'gw' => substr((string) $gateway, 0, 64),
                        'd'  => substr($str, 0, 16000),
                        'r'  => substr((string) $result, 0, 64),
                    ]
                );
            } catch (\Throwable) {
            }
        }
    }

    if (!function_exists('getGatewayVariables')) {
        function getGatewayVariables($gateway)
        {
            $gw = preg_replace('/[^a-z0-9_]/i', '', (string) $gateway);
            $cfg = GatewayConfig::getAll($gw);
            return array_merge([
                'type'        => 'Invoices',
                'name'        => ucfirst($gw),
                'paymentmethod' => $gw,
                'companyname' => Settings::get('company_name', 'Booston Billing'),
                'systemurl'   => rtrim(Settings::get('system_url', app_url()), '/') . '/',
            ], $cfg);
        }
    }

    if (!function_exists('checkCbInvoiceID')) {
        function checkCbInvoiceID($invoiceId, $gatewayName = '')
        {
            $iid = (int) $invoiceId;
            $exists = Database::fetchColumn('SELECT id FROM invoices WHERE id = :id LIMIT 1', ['id' => $iid]);
            if (!$exists) {
                logTransaction((string) $gatewayName, ['invoice_id' => $invoiceId], 'Invoice ID Not Found');
                http_response_code(404);
                exit('Invoice ID Not Found');
            }
            return $iid;
        }
    }

    if (!function_exists('checkCbTransID')) {
        function checkCbTransID($transId)
        {
            $tid = trim((string) $transId);
            if ($tid === '') {
                return;
            }
            $exists = Database::fetchColumn('SELECT id FROM transactions WHERE trans_id = :t LIMIT 1', ['t' => $tid]);
            if ($exists) {
                exit('Transaction ID Already Exists');
            }
        }
    }

    if (!function_exists('addInvoicePayment')) {
        function addInvoicePayment($invoiceId, $transId, $paymentAmount, $paymentFee, $gatewayModule)
        {
            $iid = (int) $invoiceId;
            $invoice = Database::fetchOne('SELECT * FROM invoices WHERE id = :id LIMIT 1', ['id' => $iid]);
            if (!$invoice || $invoice['status'] === 'Paid') {
                return;
            }
            $amt = ((float) $paymentAmount > 0) ? (float) $paymentAmount : (float) $invoice['total'];
            $fee = max(0.0, (float) $paymentFee);
            $gw  = preg_replace('/[^a-z0-9_]/i', '', (string) $gatewayModule) ?: 'gateway';
            $tid = trim((string) $transId) ?: ('TXN-' . strtoupper(bin2hex(random_bytes(4))));

            Database::transaction(static function () use ($invoice, $iid, $gw, $tid, $amt, $fee): void {
                Database::execute(
                    'INSERT INTO transactions (client_id, invoice_id, gateway, trans_id, description, amount_in, fees, date)
                     VALUES (:cid, :iid, :gw, :tid, :desc, :amt, :fee, NOW())',
                    ['cid' => (int) $invoice['client_id'], 'iid' => $iid, 'gw' => $gw, 'tid' => $tid, 'desc' => 'Gateway Payment #' . $iid, 'amt' => $amt, 'fee' => $fee]
                );
                Database::execute('UPDATE invoices SET status = "Paid", date_paid = NOW() WHERE id = :id', ['id' => $iid]);
            });
            Cache::forget('admin:dashboard:stats');
            HookEngine::run('InvoicePaid', ['invoice_id' => $iid]);
            ProvisioningService::provisionPaidInvoice($iid);
            MailerService::sendTemplate('Invoice Payment Confirmation', (int) $invoice['client_id'], [
                'invoice_num' => $invoice['invoice_num'] ?: (string) $iid,
                'amount'      => format_currency($amt),
                'gateway'     => ucfirst($gw),
                'trans_id'    => $tid,
            ]);
        }
    }

    if (!function_exists('callback3DSecureRedirect')) {
        function callback3DSecureRedirect($invoiceId, $success)
        {
            flash($success ? 'success' : 'error', $success ? 'Payment verified successfully.' : 'Payment was not completed.');
            redirect(app_url('client/invoices/' . (int) $invoiceId));
        }
    }

    if (!function_exists('logActivity')) {
        function logActivity($description, $userId = 0)
        {
            try {
                Database::execute(
                    'INSERT INTO activity_logs (client_id, description, ip_address, created_at) VALUES (:cid, :d, :ip, NOW())',
                    ['cid' => $userId > 0 ? (int) $userId : null, 'd' => substr((string) $description, 0, 500), 'ip' => client_ip()]
                );
            } catch (\Throwable) {
            }
        }
    }

    if (!function_exists('sendadminnotification')) {
        function sendadminnotification($to = 'system', $subject = '', $message = '')
        {
            logActivity('Admin Notification (' . (string) $to . '): ' . trim(strip_tags((string) $subject . ' - ' . (string) $message)));
            return true;
        }
    }

    if (!function_exists('localAPI')) {
        function localAPI($command, $postData = [], $adminUsername = '')
        {
            $cmd = strtolower((string) $command);
            if ($cmd === 'addinvoicepayment') {
                addInvoicePayment($postData['invoiceid'] ?? 0, $postData['transid'] ?? '', $postData['amount'] ?? 0, $postData['fees'] ?? 0, $postData['gateway'] ?? 'manual');
                return ['result' => 'success'];
            }
            if ($cmd === 'getinvoice') {
                $iid = (int) ($postData['invoiceid'] ?? 0);
                $inv = Database::fetchOne('SELECT * FROM invoices WHERE id = :id LIMIT 1', ['id' => $iid]);
                if (!$inv) {
                    return ['result' => 'error', 'message' => 'Invoice ID Not Found'];
                }
                $paid = ($inv['status'] === 'Paid') ? (float) $inv['total'] : 0.0;
                $bal  = ($inv['status'] === 'Paid') ? 0.0 : (float) $inv['total'];
                return [
                    'result'        => 'success',
                    'invoiceid'     => $iid,
                    'invoicenum'    => (string) ($inv['invoice_num'] ?: $iid),
                    'userid'        => (int) $inv['client_id'],
                    'date'          => (string) ($inv['date_created'] ?? ''),
                    'duedate'       => (string) ($inv['due_date'] ?? ''),
                    'subtotal'      => (string) $inv['subtotal'],
                    'tax'           => (string) $inv['tax'],
                    'total'         => (string) $inv['total'],
                    'balance'       => number_format($bal, 2, '.', ''),
                    'credit'        => number_format($paid, 2, '.', ''),
                    'status'        => (string) $inv['status'],
                    'paymentmethod' => (string) ($inv['payment_method'] ?? ''),
                ];
            }
            if ($cmd === 'gettransactions') {
                $tid = trim((string) ($postData['transid'] ?? ''));
                $iid = (int) ($postData['invoiceid'] ?? 0);
                if ($tid !== '') {
                    $rows = Database::fetchAll('SELECT * FROM transactions WHERE trans_id = :t', ['t' => $tid]);
                } elseif ($iid > 0) {
                    $rows = Database::fetchAll('SELECT * FROM transactions WHERE invoice_id = :i', ['i' => $iid]);
                } else {
                    $rows = [];
                }
                return [
                    'result'       => 'success',
                    'totalresults' => count($rows),
                    'transactions' => ['transaction' => $rows],
                ];
            }
            if ($cmd === 'logactivity') {
                logActivity($postData['description'] ?? '', (int) ($postData['clientid'] ?? 0));
                return ['result' => 'success'];
            }
            return ['result' => 'success'];
        }
    }

    if (!function_exists('select_query')) {
        function select_query($table, $fields = '*', $where = [])
        {
            $q = \Illuminate\Database\Capsule\Manager::table((string) $table);
            if (is_array($where)) {
                foreach ($where as $k => $v) {
                    $q->where((string) $k, $v);
                }
            }
            $rows = $q->get();
            return $rows;
        }
    }

    if (!function_exists('update_query')) {
        function update_query($table, $values, $where = [])
        {
            $q = \Illuminate\Database\Capsule\Manager::table((string) $table);
            if (is_array($where)) {
                foreach ($where as $k => $v) {
                    $q->where((string) $k, $v);
                }
            }
            return $q->update((array) $values);
        }
    }

    if (!function_exists('insert_query')) {
        function insert_query($table, $values)
        {
            return \Illuminate\Database\Capsule\Manager::table((string) $table)->insertGetId((array) $values);
        }
    }

    if (!function_exists('full_query')) {
        function full_query($sql)
        {
            try {
                return Database::pdo()->query((string) $sql);
            } catch (\Throwable) {
                return false;
            }
        }
    }
}
