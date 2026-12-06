<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Database;

/**
 * Unified Configurable Options lookup, 6-cycle pricing, display formatting, and server module param builder.
 */
final class ConfigOptionsService
{
    public static function splitNameLabel(string $raw): array
    {
        $raw = trim($raw);
        if (str_contains($raw, '|')) {
            [$apiKey, $label] = explode('|', $raw, 2);
            return [trim($apiKey), trim($label) !== '' ? trim($label) : trim($apiKey)];
        }
        return [$raw, $raw];
    }

    public static function cycleColumn(string $cycle): array
    {
        return match ($cycle) {
            'Quarterly'     => ['col' => 'quarterly',    'mult' => 3],
            'Semi-Annually' => ['col' => 'semiannually', 'mult' => 6],
            'Annually'      => ['col' => 'annually',     'mult' => 12],
            'Biennially'    => ['col' => 'biennially',   'mult' => 24],
            'Triennially'   => ['col' => 'triennially',  'mult' => 36],
            default         => ['col' => 'monthly',      'mult' => 1],
        };
    }

    /**
     * Maps a billing cycle string to a strtotime() offset, or null for non-recurring cycles.
     */
    public static function cycleDateOffset(string $cycle): ?string
    {
        return match ($cycle) {
            'Monthly'       => '+1 month',
            'Quarterly'     => '+3 months',
            'Semi-Annually' => '+6 months',
            'Annually'      => '+1 year',
            'Biennially'    => '+2 years',
            'Triennially'   => '+3 years',
            default         => null,
        };
    }

    public static function getProductOptions(int $productId, ?array $modCfg = null): array
    {
        if ($productId <= 0) {
            return [];
        }
        if ($modCfg === null) {
            $rawMc = (string) (Database::fetchColumn('SELECT module_config FROM products WHERE id = :id LIMIT 1', ['id' => $productId]) ?: '{}');
            $modCfg = json_decode($rawMc, true) ?: [];
        }
        $assignedCogIds = array_map('intval', (array) ($modCfg['config_option_groups'] ?? []));
        foreach (Database::fetchAll('SELECT id, assigned_products FROM configurable_option_groups') as $cgRow) {
            $ap = json_decode((string) ($cgRow['assigned_products'] ?? '[]'), true);
            if (is_array($ap) && in_array($productId, array_map('intval', $ap), true)) {
                $assignedCogIds[] = (int) $cgRow['id'];
            }
        }
        $assignedCogIds = array_values(array_unique(array_filter($assignedCogIds)));
        if (empty($assignedCogIds)) {
            return [];
        }
        $inSql = implode(',', $assignedCogIds);
        $rows = Database::fetchAll("SELECT * FROM configurable_options WHERE group_id IN ({$inSql}) AND hidden = 0 ORDER BY sort_order ASC, id ASC");
        foreach ($rows as &$r) {
            $r['parsed_subs'] = self::parseSubOptions((string) ($r['sub_options'] ?? '[]'), true);
        }
        return $rows;
    }

    public static function parseSubOptions(string $json, bool $excludeHidden = true): array
    {
        $rawSubs = json_decode($json ?: '[]', true);
        if (!is_array($rawSubs)) {
            return [];
        }
        $list = [];
        foreach ($rawSubs as $rawIdx => $sv) {
            if (!is_array($sv)) {
                continue;
            }
            if ($excludeHidden && !empty($sv['hidden'])) {
                continue;
            }
            $sv['orig_idx'] = (int) $rawIdx;
            $list[] = $sv;
        }
        usort($list, static function (array $a, array $b): int {
            $cmp = ((int) ($a['sort_order'] ?? 0)) <=> ((int) ($b['sort_order'] ?? 0));
            return $cmp !== 0 ? $cmp : ($a['orig_idx'] <=> $b['orig_idx']);
        });
        return $list;
    }

    public static function subCyclePrices(array $sub, float $fallbackMonthly = 0.0): array
    {
        $m = (float) ($sub['monthly'] ?? $fallbackMonthly);
        $get = static function (string $col, int $mult) use ($sub, $m): float {
            if (isset($sub[$col]) && (float) $sub[$col] > 0) {
                return (float) $sub[$col];
            }
            if (isset($sub[$col]) && (float) $sub[$col] === 0.0 && $m === 0.0) {
                return 0.0;
            }
            return isset($sub[$col]) && (float) $sub[$col] >= 0 && $col === 'monthly'
                ? (float) $sub[$col]
                : (isset($sub[$col]) && (float) $sub[$col] > 0 ? (float) $sub[$col] : max(0.0, $m * $mult));
        };
        return [
            'monthly'      => max(0.0, $m),
            'quarterly'    => isset($sub['quarterly']) && (float) $sub['quarterly'] >= 0 ? (float) $sub['quarterly'] : max(0.0, $m * 3),
            'semiannually' => isset($sub['semiannually']) && (float) $sub['semiannually'] >= 0 ? (float) $sub['semiannually'] : max(0.0, $m * 6),
            'annually'     => isset($sub['annually']) && (float) $sub['annually'] >= 0 ? (float) $sub['annually'] : max(0.0, $m * 12),
            'biennially'   => isset($sub['biennially']) && (float) $sub['biennially'] >= 0 ? (float) $sub['biennially'] : max(0.0, $m * 24),
            'triennially'  => isset($sub['triennially']) && (float) $sub['triennially'] >= 0 ? (float) $sub['triennially'] : max(0.0, $m * 36),
        ];
    }

    /**
     * Resolves a single posted/stored option selection against its cycle pricing (converted to active currency).
     */
    public static function resolveSelection(array $opt, string $cycleCol, int $cycleMult, mixed $rawVal, bool $applyCurrency = true): ?array
    {
        $oid   = (int) $opt['id'];
        $oType = (string) ($opt['option_type'] ?? 'dropdown');
        $subs  = json_decode((string) ($opt['sub_options'] ?? '[]'), true);
        if (!is_array($subs)) {
            $subs = [];
        }
        [, $friendlyOpt] = self::splitNameLabel((string) ($opt['option_name'] ?? 'Option'));

        $conv = static fn(float $base): float => round($applyCurrency ? convert_currency($base) : $base, 2);

        if (in_array($oType, ['dropdown', 'radio'], true) && !empty($subs)) {
            $sIdx = (int) $rawVal - 1;
            if ($sIdx < 0 || !isset($subs[$sIdx])) {
                return null;
            }
            $sub = $subs[$sIdx];
            $prices = self::subCyclePrices($sub, (float) ($opt['monthly_price'] ?? 0));
            $baseAmt = max(0.0, (float) ($prices[$cycleCol] ?? ($prices['monthly'] * $cycleMult)));
            [, $friendlyVal] = self::splitNameLabel((string) ($sub['name'] ?? 'Selected'));
            return [
                'config_id' => $oid,
                'option_id' => $sIdx + 1,
                'qty'       => 1,
                'desc'      => $friendlyOpt . ': ' . $friendlyVal,
                'amount'    => $conv($baseAmt),
            ];
        }

        $minQ = max(0, (int) ($opt['qty_minimum'] ?? 0));
        $maxQ = max(0, (int) ($opt['qty_maximum'] ?? 0));
        $qty  = (int) $rawVal;
        if ($oType === 'yesno') {
            $qty = $qty > 0 ? 1 : 0;
        } elseif ($oType === 'quantity') {
            if ($qty <= 0) {
                return null;
            }
            if ($minQ > 0 && $qty < $minQ) {
                $qty = $minQ;
            }
            if ($maxQ > 0 && $qty > $maxQ) {
                $qty = $maxQ;
            }
        }
        if ($qty <= 0) {
            return null;
        }

        $unitSub = !empty($subs) && is_array($subs[0]) ? $subs[0] : [];
        $fallbackM = max(0.0, (float) ($opt['monthly_price'] ?? 0));
        if (!empty($unitSub)) {
            $prices = self::subCyclePrices($unitSub, $fallbackM);
            $unitBase = max(0.0, (float) ($prices[$cycleCol] ?? ($prices['monthly'] * $cycleMult)));
        } else {
            $unitBase = $fallbackM * $cycleMult;
        }

        return [
            'config_id' => $oid,
            'option_id' => 0,
            'qty'       => $qty,
            'desc'      => $friendlyOpt . ($qty > 1 ? " x{$qty}" : ''),
            'amount'    => $conv($unitBase * $qty),
        ];
    }

    /**
     * Evaluates all posted config_opt values for an order item, optionally restricting to allowed product options.
     */
    public static function evaluatePostedOptions(array $postedOpts, string $cycle, int $productId = 0, bool $applyCurrency = true): array
    {
        $meta = self::cycleColumn($cycle);
        $opts = $productId > 0
            ? self::getProductOptions($productId)
            : Database::fetchAll('SELECT * FROM configurable_options ORDER BY sort_order ASC, id ASC');

        $items = [];
        $saved = [];
        $total = 0.0;
        foreach ($opts as $opt) {
            $oid = (int) $opt['id'];
            if (!array_key_exists($oid, $postedOpts)) {
                continue;
            }
            $res = self::resolveSelection($opt, $meta['col'], $meta['mult'], $postedOpts[$oid], $applyCurrency);
            if ($res === null) {
                continue;
            }
            $total += $res['amount'];
            $items[] = [
                'rel_type' => 'ConfigOption',
                'rel_id'   => $oid,
                'desc'     => $res['desc'],
                'amount'   => $res['amount'],
            ];
            $saved[] = [
                'config_id' => $res['config_id'],
                'option_id' => $res['option_id'],
                'qty'       => $res['qty'],
            ];
        }
        return ['items' => $items, 'saved' => $saved, 'total' => round($total, 2)];
    }

    /**
     * Builds WHMCS-compatible $params['configoptions'] array and human-readable detail rows for a service.
     */
    public static function getServiceConfigDetails(int $serviceId): array
    {
        if ($serviceId <= 0) {
            return ['params' => [], 'rows' => []];
        }
        $rows = Database::fetchAll(
            'SELECT hco.id AS hco_id, hco.config_id, hco.option_id, hco.qty, co.option_name, co.option_type, co.sub_options, co.monthly_price, co.qty_minimum, co.qty_maximum
             FROM hosting_config_options hco
             INNER JOIN configurable_options co ON co.id = hco.config_id
             WHERE hco.service_id = :sid
             ORDER BY co.sort_order ASC, co.id ASC',
            ['sid' => $serviceId]
        );
        $params = [];
        $display = [];
        foreach ($rows as $r) {
            [$rawOptKey, $friendlyOpt] = self::splitNameLabel((string) $r['option_name']);
            $oType = (string) ($r['option_type'] ?? 'dropdown');
            $subs = json_decode((string) ($r['sub_options'] ?? '[]'), true);
            if (!is_array($subs)) {
                $subs = [];
            }

            if (in_array($oType, ['dropdown', 'radio'], true)) {
                $idx = (int) $r['option_id'] - 1;
                $sub = $subs[$idx] ?? null;
                $rawSub = $sub ? (string) ($sub['name'] ?? '') : ('Option #' . (int) $r['option_id']);
                [$apiVal, $friendlyVal] = self::splitNameLabel($rawSub);
                $params[$rawOptKey] = $apiVal;
                $params[$r['option_name']] = $apiVal;
                $displayVal = $friendlyVal;
            } elseif ($oType === 'yesno') {
                $on = ((int) $r['qty'] > 0) ? 1 : 0;
                $params[$rawOptKey] = $on;
                $params[$r['option_name']] = $on;
                $displayVal = $on ? 'Yes' : 'No';
            } else {
                $q = (int) $r['qty'];
                $params[$rawOptKey] = $q;
                $params[$r['option_name']] = $q;
                $displayVal = (string) $q;
            }

            $display[] = [
                'config_id'     => (int) $r['config_id'],
                'option_id'     => (int) $r['option_id'],
                'qty'           => (int) $r['qty'],
                'option_type'   => $oType,
                'option_name'   => $friendlyOpt,
                'raw_name'      => (string) $r['option_name'],
                'display_value' => $displayVal,
                'sub_options'   => self::parseSubOptions((string) ($r['sub_options'] ?? '[]'), false),
                'qty_minimum'   => (int) ($r['qty_minimum'] ?? 0),
                'qty_maximum'   => (int) ($r['qty_maximum'] ?? 0),
            ];
        }
        return ['params' => $params, 'rows' => $display];
    }

    /**
     * Calculates recurring configurable option total for an existing service at the given billing cycle.
     */
    public static function calculateServiceConfigTotal(int $serviceId, string $cycle = 'Monthly'): float
    {
        $details = self::getServiceConfigDetails($serviceId);
        if (empty($details['rows'])) {
            return 0.0;
        }
        $sel = [];
        foreach ($details['rows'] as $row) {
            $cid = (int) $row['config_id'];
            $sel[$cid] = in_array($row['option_type'], ['dropdown', 'radio'], true) ? (int) $row['option_id'] : (int) $row['qty'];
        }
        $svcPid = (int) Database::fetchColumn('SELECT product_id FROM hosting_services WHERE id = :id LIMIT 1', ['id' => $serviceId]);
        $eval = self::evaluatePostedOptions($sel, $cycle, $svcPid, false);
        return (float) $eval['total'];
    }

    /**
     * Replaces hosting_config_options rows for a service from posted/upgrade selection array.
     */
    public static function saveServiceConfigOptions(int $serviceId, array $selections, int $productId = 0): float
    {
        if ($serviceId <= 0) {
            return 0.0;
        }
        $svc = Database::fetchOne('SELECT product_id, billing_cycle FROM hosting_services WHERE id = :id LIMIT 1', ['id' => $serviceId]);
        $pid = $productId > 0 ? $productId : (int) ($svc['product_id'] ?? 0);
        $cycle = (string) ($svc['billing_cycle'] ?? 'Monthly');

        $eval = self::evaluatePostedOptions($selections, $cycle, $pid, false);
        Database::execute('DELETE FROM hosting_config_options WHERE service_id = :sid', ['sid' => $serviceId]);
        foreach ($eval['saved'] as $sv) {
            Database::execute(
                'INSERT INTO hosting_config_options (service_id, config_id, option_id, qty) VALUES (:s, :c, :o, :q)',
                ['s' => $serviceId, 'c' => $sv['config_id'], 'o' => $sv['option_id'], 'q' => $sv['qty']]
            );
        }
        return (float) $eval['total'];
    }
}
