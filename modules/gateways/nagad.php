<?php
declare(strict_types=1);

function nagad_config_fields(): array
{
    return [
        ['key' => 'merchant_id', 'label' => 'Nagad Merchant ID',     'type' => 'text',     'default' => ''],
        ['key' => 'private_key', 'label' => 'Merchant Private Key',  'type' => 'password', 'default' => ''],
    ];
}

function nagad_link(array $params): string
{
    return '<div class="alert alert-info small mb-0"><strong>Nagad Merchant Payment:</strong> Pay <strong>'
        . e(format_currency($params['amount'])) . '</strong> (Ref: <strong>' . e((string) $params['invoice_num'])
        . '</strong>) and submit your Nagad Transaction ID below.</div>';
}

function nagad_verify(array $payload, array $cfg = []): bool
{
    return false;
}
