<?php
declare(strict_types=1);

function banktransfer_link(array $params): string
{
    return '<div class="alert alert-info small mb-0"><strong>Bank Transfer / Manual Deposit:</strong> Transfer <strong>'
        . e(format_currency($params['amount'])) . '</strong> using reference <strong>#' . e((string) $params['invoice_num'])
        . '</strong> and submit your Transaction ID below for verification.</div>';
}

function banktransfer_verify(array $payload): bool
{
    return false; // Manual admin approval required
}
