<?php
declare(strict_types=1);

function bkash_link(array $params): string
{
    return '<div class="alert alert-info small mb-0"><strong>bKash Merchant Checkout:</strong> Send <strong>'
        . e(format_currency($params['amount'])) . '</strong> (Ref: <strong>' . e((string) $params['invoice_num'])
        . '</strong>) and enter your bKash TrxID below.</div>';
}

function bkash_verify(array $payload): bool
{
    // Plug live bKash Tokenized Checkout Query Payment API here
    return false;
}
