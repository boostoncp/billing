<?php
declare(strict_types=1);

add_hook('AfterShoppingCartCheckout', 20, static function (array $vars): void {
    $invoiceId = (int) ($vars['invoice_id'] ?? 0);
    if ($invoiceId <= 0) {
        return;
    }
    $cfg = \App\Services\ModuleLoader::getAddonSettings('gateway_fees');
    if (($cfg['auto_apply'] ?? '0') !== '1') {
        return;
    }
    $inv = \App\Core\Database::fetchOne('SELECT id, client_id, payment_method, subtotal, tax, total, status FROM invoices WHERE id = :id LIMIT 1', ['id' => $invoiceId]);
    if (!$inv || $inv['status'] !== 'Unpaid' || (float) $inv['total'] <= 0) {
        return;
    }
    require_once __DIR__ . '/gateway_fees.php';
    $rules = gateway_fees_parse_rules((string) ($cfg['gateway_rules'] ?? ''));
    $gw = strtolower((string) $inv['payment_method']);
    if (empty($rules[$gw])) {
        return;
    }
    $fee = round(((float) $inv['total'] * ($rules[$gw]['percent'] / 100)) + $rules[$gw]['fixed'], 2);
    if ($fee <= 0) {
        return;
    }
    $label = trim((string) ($cfg['fee_label'] ?? 'Payment Gateway Processing Fee')) . ' (' . ucfirst($gw) . ')';
    \App\Core\Database::execute(
        'INSERT INTO invoice_items (invoice_id, client_id, rel_type, description, amount, taxed) VALUES (:iid, :cid, "GatewayFee", :d, :a, 0)',
        ['iid' => $invoiceId, 'cid' => (int) $inv['client_id'], 'd' => $label, 'a' => $fee]
    );
    \App\Core\Database::execute(
        'UPDATE invoices SET total = total + :f WHERE id = :id',
        ['f' => $fee, 'id' => $invoiceId]
    );
});
