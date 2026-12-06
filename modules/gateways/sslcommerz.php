<?php
declare(strict_types=1);

function sslcommerz_config_fields(): array
{
    return [
        ['key' => 'sandbox',    'label' => 'Sandbox Mode (1=Sandbox, 0=Live)', 'type' => 'text',     'default' => '1'],
        ['key' => 'store_id',   'label' => 'SSLCommerz Store ID',              'type' => 'text',     'default' => ''],
        ['key' => 'store_pass', 'label' => 'SSLCommerz Store Password',        'type' => 'password', 'default' => ''],
    ];
}

function sslcommerz_link(array $params): string
{
    $cfg = $params['config'] ?? [];
    if (!empty($cfg['store_id']) && !empty($cfg['store_pass'])) {
        $base = (($cfg['sandbox'] ?? '1') === '1')
            ? 'https://sandbox.sslcommerz.com/gwprocess/v4/api.php'
            : 'https://securepay.sslcommerz.com/gwprocess/v4/api.php';

        $cl = $params['client'] ?? [];
        $curCode = strtoupper((string) ($params['currency'] ?? 'BDT')) ?: 'BDT';
        $post = [
            'store_id'         => $cfg['store_id'],
            'store_passwd'     => $cfg['store_pass'],
            'total_amount'     => number_format((float) $params['amount'], 2, '.', ''),
            'currency'         => $curCode,
            'tran_id'          => 'INV' . $params['invoice_id'] . '-' . time(),
            'success_url'      => $params['callback'] . '?invoice_id=' . $params['invoice_id'],
            'fail_url'         => app_url('client/invoices/' . $params['invoice_id'] . '?status=failed'),
            'cancel_url'       => app_url('client/invoices/' . $params['invoice_id'] . '?status=cancelled'),
            'cus_name'         => trim(($cl['first_name'] ?? 'Client') . ' ' . ($cl['last_name'] ?? '')),
            'cus_email'        => (string) ($cl['email'] ?? 'client@example.com'),
            'cus_add1'         => (string) ($cl['address1'] ?: 'Dhaka'),
            'cus_city'         => (string) ($cl['city'] ?: 'Dhaka'),
            'cus_country'      => (string) ($cl['country'] ?: 'Bangladesh'),
            'cus_phone'        => (string) ($cl['phone'] ?: '01700000000'),
            'shipping_method'  => 'NO',
            'product_name'     => 'Invoice #' . $params['invoice_num'],
            'product_category' => 'Hosting',
            'product_profile'  => 'non-physical-goods',
        ];
        $ch = curl_init($base);
        if ($ch !== false) {
            curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 20, CURLOPT_POST => true, CURLOPT_POSTFIELDS => $post]);
            $raw = curl_exec($ch);
            $res = is_string($raw) ? (json_decode($raw, true) ?: []) : [];
            if (!empty($res['GatewayPageURL'])) {
                return '<div class="text-center py-2"><a href="' . e($res['GatewayPageURL']) . '" class="btn btn-primary w-100">Pay via SSLCommerz &rarr;</a></div>';
            }
        }
    }

    return '<div class="alert alert-info small mb-0"><strong>SSLCommerz Gateway:</strong> Configure Store ID &amp; Password in Gateway Settings for live redirect. Reference: <strong>'
        . e((string) $params['invoice_num']) . '</strong>.</div>';
}

function sslcommerz_verify(array $payload, array $cfg = []): bool
{
    $valId = (string) ($payload['val_id'] ?? '');
    if ($valId === '' || empty($cfg['store_id']) || empty($cfg['store_pass'])) {
        return false;
    }
    $base = (($cfg['sandbox'] ?? '1') === '1')
        ? 'https://sandbox.sslcommerz.com/validator/api/validationserverAPI.php'
        : 'https://securepay.sslcommerz.com/validator/api/validationserverAPI.php';
    $url = $base . '?val_id=' . urlencode($valId) . '&store_id=' . urlencode($cfg['store_id']) . '&store_passwd=' . urlencode($cfg['store_pass']) . '&format=json';
    $raw = @file_get_contents($url);
    $res = is_string($raw) ? (json_decode($raw, true) ?: []) : [];
    return in_array($res['status'] ?? '', ['VALID', 'VALIDATED'], true);
}
