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
            if (!empty($res['failedreason'])) {
                return '<div class="alert alert-danger small mb-0">SSLCommerz Error: ' . e((string) $res['failedreason']) . '</div>';
            }
        }
    }

    return '<div class="alert alert-info small mb-0"><strong>SSLCommerz Gateway:</strong> Configure Store ID &amp; Password in Gateway Settings for live redirect. Reference: <strong>'
        . e((string) $params['invoice_num']) . '</strong>.</div>';
}

function sslcommerz_verify(array &$payload, array $cfg = []): bool
{
    $valId = trim((string) ($payload['val_id'] ?? ''));
    $invId = (int) ($payload['invoice_id'] ?? 0);
    if ($valId === '' || $invId <= 0 || empty($cfg['store_id']) || empty($cfg['store_pass'])) {
        return false;
    }
    $base = (($cfg['sandbox'] ?? '1') === '1')
        ? 'https://sandbox.sslcommerz.com/validator/api/validationserverAPI.php'
        : 'https://securepay.sslcommerz.com/validator/api/validationserverAPI.php';
    $url = $base . '?val_id=' . urlencode($valId) . '&store_id=' . urlencode($cfg['store_id']) . '&store_passwd=' . urlencode($cfg['store_pass']) . '&format=json';

    $ch = curl_init($url);
    if ($ch === false) {
        return false;
    }
    curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 20]);
    $raw = curl_exec($ch);
    $res = is_string($raw) ? (json_decode($raw, true) ?: []) : [];
    if (!in_array($res['status'] ?? '', ['VALID', 'VALIDATED'], true)) {
        return false;
    }
    $tranId = (string) ($res['tran_id'] ?? '');
    if ($tranId !== '' && !str_starts_with($tranId, 'INV' . $invId . '-')) {
        return false;
    }
    $invRow = \App\Core\Database::fetchOne('SELECT total, status FROM invoices WHERE id = :id LIMIT 1', ['id' => $invId]);
    if (!$invRow || ($invRow['status'] ?? '') === 'Paid') {
        return false;
    }
    $paidAmt = (float) ($res['amount'] ?? $res['currency_amount'] ?? 0);
    if ($paidAmt > 0 && $paidAmt + 0.50 < (float) $invRow['total']) {
        return false;
    }
    $verifiedTid = trim((string) ($res['bank_tran_id'] ?? $res['tran_id'] ?? $valId));
    if ($verifiedTid !== '') {
        $payload['_verified_trx_id'] = $verifiedTid;
    }
    return true;
}
