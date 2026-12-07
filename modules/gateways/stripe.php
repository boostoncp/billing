<?php
declare(strict_types=1);

function stripe_config_fields(): array
{
    return [
        ['key' => 'publishable_key', 'label' => 'Stripe Publishable Key', 'type' => 'text',     'default' => ''],
        ['key' => 'secret_key',      'label' => 'Stripe Secret Key',      'type' => 'password', 'default' => ''],
    ];
}

function stripe_link(array $params): string
{
    $cfg = $params['config'] ?? [];
    if (!empty($cfg['secret_key'])) {
        $curCode = strtolower(trim((string) ($params['currency'] ?? 'usd'))) ?: 'usd';
        $post = http_build_query([
            'mode'                                           => 'payment',
            'client_reference_id'                            => (string) $params['invoice_id'],
            'metadata[invoice_id]'                           => (string) $params['invoice_id'],
            'success_url'                                    => $params['callback'] . '?invoice_id=' . $params['invoice_id'] . '&session_id={CHECKOUT_SESSION_ID}',
            'cancel_url'                                     => app_url('client/invoices/' . $params['invoice_id']),
            'line_items[0][price_data][currency]'            => $curCode,
            'line_items[0][price_data][product_data][name]'  => 'Invoice #' . $params['invoice_num'],
            'line_items[0][price_data][unit_amount]'         => (int) round(((float) $params['amount']) * 100),
            'line_items[0][quantity]'                        => 1,
        ]);
        $ch = curl_init('https://api.stripe.com/v1/checkout/sessions');
        if ($ch !== false) {
            curl_setopt_array($ch, [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_TIMEOUT        => 20,
                CURLOPT_POST           => true,
                CURLOPT_POSTFIELDS     => $post,
                CURLOPT_USERPWD        => $cfg['secret_key'] . ':',
            ]);
            $raw = curl_exec($ch);
            $res = is_string($raw) ? (json_decode($raw, true) ?: []) : [];
            if (!empty($res['url'])) {
                return '<div class="text-center py-2"><a href="' . e($res['url']) . '" class="btn btn-primary w-100">Pay with Card (Stripe) &rarr;</a></div>';
            }
        }
    }

    return '<div class="alert alert-info small mb-0"><strong>Stripe Checkout:</strong> Configure Secret Key in Gateway Settings for live Stripe Checkout. Reference: <strong>'
        . e((string) $params['invoice_num']) . '</strong>.</div>';
}

function stripe_verify(array &$payload, array $cfg = []): bool
{
    $sessionId = trim((string) ($payload['session_id'] ?? ''));
    $invId     = (int) ($payload['invoice_id'] ?? 0);
    if ($sessionId === '' || $invId <= 0 || empty($cfg['secret_key'])) {
        return false;
    }
    $ch = curl_init('https://api.stripe.com/v1/checkout/sessions/' . urlencode($sessionId));
    if ($ch === false) {
        return false;
    }
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT        => 20,
        CURLOPT_USERPWD        => $cfg['secret_key'] . ':',
    ]);
    $raw = curl_exec($ch);
    $res = is_string($raw) ? (json_decode($raw, true) ?: []) : [];
    if (($res['payment_status'] ?? '') !== 'paid') {
        return false;
    }
    $refInv = (int) ($res['client_reference_id'] ?? $res['metadata']['invoice_id'] ?? 0);
    if ($refInv > 0 && $refInv !== $invId) {
        return false;
    }
    $invRow = \App\Core\Database::fetchOne('SELECT total, status FROM invoices WHERE id = :id LIMIT 1', ['id' => $invId]);
    if (!$invRow || ($invRow['status'] ?? '') === 'Paid') {
        return false;
    }
    $paidAmt = isset($res['amount_total']) ? ((float) $res['amount_total']) / 100.0 : 0.0;
    if ($paidAmt > 0 && $paidAmt + 0.50 < (float) $invRow['total']) {
        return false;
    }
    $pi = trim((string) ($res['payment_intent'] ?? $sessionId));
    if ($pi !== '') {
        $payload['_verified_trx_id'] = $pi;
    }
    return true;
}
