<?php
declare(strict_types=1);

function bkash_config_fields(): array
{
    return [
        ['key' => 'sandbox',    'label' => 'Sandbox Mode (1=Sandbox, 0=Live)', 'type' => 'text',     'default' => '1'],
        ['key' => 'app_key',    'label' => 'bKash App Key',                    'type' => 'text',     'default' => ''],
        ['key' => 'app_secret', 'label' => 'bKash App Secret',                 'type' => 'password', 'default' => ''],
        ['key' => 'username',   'label' => 'bKash Username',                   'type' => 'text',     'default' => ''],
        ['key' => 'password',   'label' => 'bKash Password',                   'type' => 'password', 'default' => ''],
    ];
}

function bkash_link(array $params): string
{
    $cfg = $params['config'] ?? [];
    if (!empty($cfg['app_key']) && !empty($cfg['app_secret']) && !empty($cfg['username']) && !empty($cfg['password'])) {
        $base = (($cfg['sandbox'] ?? '1') === '1')
            ? 'https://tokenized.sandbox.bka.sh/v1.2.0-beta'
            : 'https://tokenized.pay.bka.sh/v1.2.0-beta';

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
                'payerReference'        => (string) ($params['client']['email'] ?? 'client'),
                'callbackURL'           => $params['callback'] . '?invoice_id=' . $params['invoice_id'],
                'amount'                => number_format((float) $params['amount'], 2, '.', ''),
                'currency'              => 'BDT',
                'intent'                => 'sale',
                'merchantInvoiceNumber' => (string) $params['invoice_num'],
            ], [
                'Authorization: ' . $tokenRes['id_token'],
                'X-APP-Key: ' . $cfg['app_key'],
            ]);
            if (!empty($createRes['bkashURL'])) {
                $_SESSION['_bkash_token_' . $params['invoice_id']] = $tokenRes['id_token'];
                return '<div class="text-center py-2"><a href="' . e($createRes['bkashURL']) . '" class="btn btn-primary w-100">Proceed to bKash Payment &rarr;</a></div>';
            }
        }
    }

    return '<div class="alert alert-info small mb-0"><strong>bKash Merchant Checkout:</strong> Send <strong>'
        . e(format_currency($params['amount'])) . '</strong> (Ref: <strong>' . e((string) $params['invoice_num'])
        . '</strong>) and enter your bKash TrxID below (or configure API keys in Gateway Settings for auto-checkout).</div>';
}

function bkash_verify(array $payload, array $cfg = []): bool
{
    $paymentID = (string) ($payload['paymentID'] ?? '');
    $status    = (string) ($payload['status'] ?? '');
    $invId     = (int) ($payload['invoice_id'] ?? 0);
    if ($paymentID === '' || $status !== 'success' || empty($cfg['app_key'])) {
        return false;
    }

    $base = (($cfg['sandbox'] ?? '1') === '1')
        ? 'https://tokenized.sandbox.bka.sh/v1.2.0-beta'
        : 'https://tokenized.pay.bka.sh/v1.2.0-beta';
    $token = $_SESSION['_bkash_token_' . $invId] ?? '';
    if ($token === '') {
        return false;
    }
    $exec = bkash_http($base . '/tokenized/checkout/execute', ['paymentID' => $paymentID], [
        'Authorization: ' . $token,
        'X-APP-Key: ' . $cfg['app_key'],
    ]);
    return ($exec['transactionStatus'] ?? '') === 'Completed';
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
    curl_close($ch);
    return is_string($raw) ? (json_decode($raw, true) ?: []) : [];
}
