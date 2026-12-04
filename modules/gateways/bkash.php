<?php
declare(strict_types=1);

function bkash_config_fields(): array
{
    return [
        ['key' => 'sandbox',         'label' => 'Sandbox Mode (Enable for testing)', 'type' => 'yesno',    'default' => '0'],
        ['key' => 'app_key',         'label' => 'bKash App Key',                    'type' => 'text',     'default' => ''],
        ['key' => 'app_secret',      'label' => 'bKash App Secret',                 'type' => 'password', 'default' => ''],
        ['key' => 'username',        'label' => 'bKash Username',                   'type' => 'text',     'default' => ''],
        ['key' => 'password',        'label' => 'bKash Password',                   'type' => 'password', 'default' => ''],
        ['key' => 'usd_to_bdt_rate', 'label' => 'USD to BDT Rate (if invoice is not BDT)', 'type' => 'text', 'default' => '120'],
    ];
}

function bkash_link(array $params): string
{
    $cfg = $params['config'] ?? [];
    if (!empty($cfg['app_key']) && !empty($cfg['app_secret']) && !empty($cfg['username']) && !empty($cfg['password'])) {
        $isSandbox = !empty($cfg['sandbox']) && $cfg['sandbox'] !== '0';
        $base = $isSandbox
            ? 'https://tokenized.sandbox.bka.sh/v1.2.0-beta'
            : 'https://tokenized.pay.bka.sh/v1.2.0-beta';

        $rawAmount = (float) ($params['amount'] ?? 0);
        $curCode   = strtoupper((string) ($params['currency'] ?? 'USD'));
        $bdtAmount = $rawAmount;
        if ($curCode !== 'BDT') {
            $rate = max(1.0, (float) ($cfg['usd_to_bdt_rate'] ?? 120));
            $bdtAmount = round($rawAmount * $rate, 2);
        }

        $tokenRes = bkash_http($base . '/tokenized/checkout/token/grant', [
            'app_key'    => $cfg['app_key'],
            'app_secret' => $cfg['app_secret'],
        ], [
            'username: ' . $cfg['username'],
            'password: ' . $cfg['password'],
        ]);

        if (!empty($tokenRes['id_token'])) {
            $createRes = bkash_http($base . '/tokenized/checkout/create', [
                'mode'                  => '0011',
                'payerReference'        => (string) ($params['client']['email'] ?? ('INV' . $params['invoice_id'])),
                'callbackURL'           => $params['callback'] . '?invoice_id=' . $params['invoice_id'],
                'amount'                => number_format($bdtAmount, 2, '.', ''),
                'currency'              => 'BDT',
                'intent'                => 'sale',
                'merchantInvoiceNumber' => (string) $params['invoice_num'],
            ], [
                'Authorization: ' . $tokenRes['id_token'],
                'X-APP-Key: ' . $cfg['app_key'],
            ]);
            if (!empty($createRes['bkashURL'])) {
                $_SESSION['_bkash_token_' . $params['invoice_id']] = $tokenRes['id_token'];
                $_SESSION['_bkash_payment_id_' . $params['invoice_id']] = (string) ($createRes['paymentID'] ?? '');
                $_SESSION['_bkash_amount_' . $params['invoice_id']] = $bdtAmount;
                if (!headers_sent()) {
                    header('Location: ' . $createRes['bkashURL']);
                    exit;
                }
                return '<script>window.location.href=' . json_encode($createRes['bkashURL']) . ';</script>'
                    . '<div class="text-center py-2"><a href="' . e($createRes['bkashURL']) . '" class="btn btn-primary w-100">Proceed to bKash Payment &rarr;</a></div>';
            }
            $errMsg = trim((string) ($createRes['statusMessage'] ?? $createRes['errorMessage'] ?? ''));
            if ($errMsg !== '') {
                return '<div class="alert alert-danger small mb-0">bKash Error: ' . e($errMsg) . '</div>';
            }
        } else {
            $errMsg = trim((string) ($tokenRes['statusMessage'] ?? $tokenRes['errorMessage'] ?? ''));
            if ($errMsg !== '') {
                return '<div class="alert alert-danger small mb-0">bKash Auth Failed: ' . e($errMsg) . '</div>';
            }
        }
    }

    return '<div class="alert alert-info small mb-0"><strong>bKash Merchant Checkout:</strong> Send <strong>'
        . e(format_currency($params['amount'])) . '</strong> (Ref: <strong>' . e((string) $params['invoice_num'])
        . '</strong>) and enter your bKash TrxID below (or configure API keys in Gateway Settings for auto-checkout).</div>';
}

function bkash_verify(array &$payload, array $cfg = []): bool
{
    $paymentID = trim((string) ($payload['paymentID'] ?? ''));
    $status    = strtolower(trim((string) ($payload['status'] ?? '')));
    $invId     = (int) ($payload['invoice_id'] ?? 0);
    if ($paymentID === '' || $status !== 'success' || $invId <= 0 || empty($cfg['app_key'])) {
        return false;
    }

    // Prevent cross-invoice paymentID replay when session is present
    $expectedPid = (string) ($_SESSION['_bkash_payment_id_' . $invId] ?? '');
    if ($expectedPid !== '' && !hash_equals($expectedPid, $paymentID)) {
        return false;
    }

    $invRow = \App\Core\Database::fetchOne('SELECT invoice_num, status FROM invoices WHERE id = :id LIMIT 1', ['id' => $invId]);
    if (!$invRow || ($invRow['status'] ?? '') === 'Paid') {
        return false;
    }

    $isSandbox = !empty($cfg['sandbox']) && $cfg['sandbox'] !== '0';
    $base = $isSandbox
        ? 'https://tokenized.sandbox.bka.sh/v1.2.0-beta'
        : 'https://tokenized.pay.bka.sh/v1.2.0-beta';
    $token = (string) ($_SESSION['_bkash_token_' . $invId] ?? '');
    if ($token === '' && !empty($cfg['app_secret']) && !empty($cfg['username']) && !empty($cfg['password'])) {
        $tokenRes = bkash_http($base . '/tokenized/checkout/token/grant', [
            'app_key'    => $cfg['app_key'],
            'app_secret' => $cfg['app_secret'],
        ], [
            'username: ' . $cfg['username'],
            'password: ' . $cfg['password'],
        ]);
        $token = (string) ($tokenRes['id_token'] ?? '');
    }
    if ($token === '') {
        return false;
    }
    $exec = bkash_http($base . '/tokenized/checkout/execute', ['paymentID' => $paymentID], [
        'Authorization: ' . $token,
        'X-APP-Key: ' . $cfg['app_key'],
    ]);
    if (($exec['transactionStatus'] ?? '') !== 'Completed') {
        return false;
    }

    // Verify invoice number & paid amount
    $invNum = (string) ($invRow['invoice_num'] ?: $invId);
    if (!empty($exec['merchantInvoiceNumber']) && (string) $exec['merchantInvoiceNumber'] !== $invNum) {
        return false;
    }
    $paidBdt = (float) ($exec['amount'] ?? 0);
    $expectedBdt = (float) ($_SESSION['_bkash_amount_' . $invId] ?? 0);
    if ($paidBdt <= 0 || ($expectedBdt > 0 && $paidBdt + 0.50 < $expectedBdt)) {
        return false;
    }

    if (!empty($exec['trxID'])) {
        $payload['_verified_trx_id'] = (string) $exec['trxID'];
    }
    unset($_SESSION['_bkash_token_' . $invId], $_SESSION['_bkash_payment_id_' . $invId], $_SESSION['_bkash_amount_' . $invId]);
    return true;
}

function bkash_http(string $url, array $body, array $extraHeaders = []): array
{
    $ch = curl_init($url);
    if ($ch === false) {
        return [];
    }
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT        => 20,
        CURLOPT_POST           => true,
        CURLOPT_POSTFIELDS     => json_encode($body),
        CURLOPT_HTTPHEADER     => array_merge(['Content-Type: application/json', 'Accept: application/json'], $extraHeaders),
    ]);
    $raw = curl_exec($ch);
    return is_string($raw) ? (json_decode($raw, true) ?: []) : [];
}
