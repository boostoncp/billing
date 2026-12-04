<?php
declare(strict_types=1);

function stripe_link(array $params): string
{
    return '<div class="alert alert-info small mb-0"><strong>Stripe Checkout:</strong> Configure Publishable &amp; Secret Keys in Gateway Settings for live card processing. Reference: <strong>'
        . e((string) $params['invoice_num']) . '</strong>.</div>';
}

function stripe_verify(array $payload): bool
{
    return false;
}
