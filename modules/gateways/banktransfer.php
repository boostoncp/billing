<?php
declare(strict_types=1);

function banktransfer_config_fields(): array
{
    return [
        ['key' => 'instructions', 'label' => 'Bank Deposit Instructions', 'type' => 'text', 'default' => 'Send payment and submit your Transaction Reference ID.'],
    ];
}

function banktransfer_link(array $params): string
{
    $note = $params['config']['instructions'] ?? 'Transfer the invoice total and submit your Transaction ID below for verification.';
    return '<div class="alert alert-info small mb-0"><strong>Bank Transfer / Manual:</strong> ' . e($note)
        . ' (Amount: <strong>' . e(format_currency($params['amount'])) . '</strong>, Ref: <strong>#' . e((string) $params['invoice_num']) . '</strong>)</div>';
}

function banktransfer_verify(array $payload, array $cfg = []): bool
{
    return false;
}
