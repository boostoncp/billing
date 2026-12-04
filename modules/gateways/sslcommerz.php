<?php
declare(strict_types=1);

function sslcommerz_link(array $params): string
{
    return '<div class="alert alert-info small mb-0"><strong>SSLCommerz Gateway:</strong> Configure Store ID &amp; Store Password in Gateway Settings for live redirect. Reference: <strong>'
        . e((string) $params['invoice_num']) . '</strong>.</div>';
}

function sslcommerz_verify(array $payload): bool
{
    return false;
}
