<?php
declare(strict_types=1);

/**
 * Gateway Processing Fees Addon (MIT Open-Source for Booston Billing)
 * Configure per-gateway percentage or fixed surcharges added cleanly on invoice checkout.
 */

function gateway_fees_config(): array
{
    return [
        'name'        => 'Payment Gateway Fees',
        'description' => 'Configure percentage and fixed processing fees per payment gateway (MIT Native Addon).',
        'version'     => '1.0.0',
        'author'      => 'Booston Billing',
        'fields'      => [
            'fee_label' => [
                'FriendlyName' => 'Fee Line Item Label',
                'Type'         => 'text',
                'Default'      => 'Payment Gateway Processing Fee',
            ],
            'gateway_rules' => [
                'FriendlyName' => 'Gateway Rules (gateway:percent+fixed per line)',
                'Type'         => 'text',
                'Default'      => 'bkash:1.85+0, sslcommerz:2.5+0, stripe:2.9+0.30, paypal:3.4+0.30',
                'Description'  => 'Example: bkash:1.85+0, stripe:2.9+0.30',
            ],
            'auto_apply' => [
                'FriendlyName' => 'Auto-Apply Fee on Unpaid Invoices',
                'Type'         => 'yesno',
                'Description'  => 'Automatically add configured fee line item when a customer selects that gateway on checkout.',
            ],
        ],
    ];
}

function gateway_fees_activate(): array
{
    return ['status' => 'success', 'description' => 'Payment Gateway Fees addon activated.'];
}

function gateway_fees_deactivate(): array
{
    return ['status' => 'success', 'description' => 'Payment Gateway Fees addon deactivated.'];
}

function gateway_fees_parse_rules(string $raw): array
{
    $out = [];
    foreach (preg_split('/[\r\n,;]+/', $raw) ?: [] as $part) {
        $part = trim($part);
        if (!str_contains($part, ':')) {
            continue;
        }
        [$gw, $formula] = array_map('trim', explode(':', $part, 2));
        $gw = preg_replace('/[^a-z0-9_]/i', '', strtolower($gw));
        if ($gw === '') {
            continue;
        }
        [$pct, $fix] = array_pad(explode('+', $formula, 2), 2, '0');
        $out[$gw] = ['percent' => max(0.0, (float) $pct), 'fixed' => max(0.0, (float) $fix)];
    }
    return $out;
}

function gateway_fees_output(array $vars): void
{
    $rules = gateway_fees_parse_rules((string) ($vars['gateway_rules'] ?? ''));
    ?>
    <div class="card">
      <div class="card-header"><h3 class="card-title mb-0">Configured Gateway Fee Rules</h3></div>
      <div class="table-responsive">
        <table class="table table-sm mb-0">
          <thead><tr><th>Gateway Slug</th><th>Percentage Fee</th><th>Fixed Fee</th><th>Example ($100 Invoice)</th></tr></thead>
          <tbody>
            <?php foreach ($rules as $gw => $r):
              $ex = round(100 * ($r['percent'] / 100) + $r['fixed'], 2);
            ?>
              <tr>
                <td class="fw-medium"><code><?= e($gw) ?></code></td>
                <td><?= e((string) $r['percent']) ?>%</td>
                <td><?= e(format_currency($r['fixed'])) ?></td>
                <td class="fw-medium">+<?= e(format_currency($ex)) ?> (Total: <?= e(format_currency(100 + $ex)) ?>)</td>
              </tr>
            <?php endforeach; ?>
            <?php if (empty($rules)): ?><tr><td colspan="4" class="text-center text-secondary py-3">No fee rules parsed. Edit settings on the Addons page.</td></tr><?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
    <?php
}
