<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Core\Settings;

/**
 * End-to-end WHMCS-compatible Affiliate Tracking, Commission, Clearance & Payout Service.
 */
final class AffiliateService
{
    public static function resolveAffiliate(int $refId): ?array
    {
        if ($refId <= 0) {
            return null;
        }
        return Database::fetchOne(
            'SELECT * FROM affiliates WHERE client_id = :c OR id = :i ORDER BY (client_id = :c2) DESC LIMIT 1',
            ['c' => $refId, 'i' => $refId, 'c2' => $refId]
        ) ?: null;
    }

    public static function trackVisit(int $refId): void
    {
        if ($refId <= 0 || Settings::get('affiliate_enabled', '1') !== '1') {
            return;
        }
        $aff = self::resolveAffiliate($refId);
        if (!$aff) {
            return;
        }
        if (!headers_sent()) {
            $cookieDays = max(1, (int) Settings::get('affiliate_cookie_days', '90'));
            $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
            setcookie('bb_aff', (string) $aff['id'], [
                'expires'  => time() + ($cookieDays * 86400),
                'path'     => '/',
                'secure'   => $isHttps,
                'httponly' => true,
                'samesite' => 'Lax',
            ]);
        }
        $sessKey = '_bb_aff_hit_' . (int) $aff['id'];
        if (empty($_SESSION[$sessKey])) {
            $_SESSION[$sessKey] = 1;
            Database::execute('UPDATE affiliates SET visitors = visitors + 1 WHERE id = :id', ['id' => (int) $aff['id']]);
        }
    }

    public static function attributeSignup(int $clientId): void
    {
        if ($clientId <= 0 || Settings::get('affiliate_enabled', '1') !== '1') {
            return;
        }
        $cookieRef = (int) ($_COOKIE['bb_aff'] ?? 0);
        if ($cookieRef <= 0) {
            return;
        }
        $aff = self::resolveAffiliate($cookieRef);
        if (!$aff || (int) $aff['client_id'] === $clientId) {
            return;
        }
        Database::execute('UPDATE clients SET referred_by = :aid WHERE id = :cid AND referred_by = 0', [
            'aid' => (int) $aff['id'],
            'cid' => $clientId,
        ]);
        Database::execute('UPDATE affiliates SET signups = signups + 1 WHERE id = :id', ['id' => (int) $aff['id']]);
    }

    public static function recordPaidInvoiceCommission(int $invoiceId): void
    {
        if ($invoiceId <= 0 || Settings::get('affiliate_enabled', '1') !== '1') {
            return;
        }
        if (Database::fetchColumn('SELECT id FROM affiliate_referrals WHERE invoice_id = :iid LIMIT 1', ['iid' => $invoiceId])) {
            return;
        }
        $inv = Database::fetchOne(
            'SELECT i.*, c.referred_by FROM invoices i INNER JOIN clients c ON c.id = i.client_id WHERE i.id = :iid LIMIT 1',
            ['iid' => $invoiceId]
        );
        if (!$inv || (string) ($inv['status'] ?? '') !== 'Paid') {
            return;
        }
        $affId = (int) ($inv['referred_by'] ?? 0);
        if ($affId <= 0) {
            return;
        }
        $aff = Database::fetchOne('SELECT * FROM affiliates WHERE id = :id LIMIT 1', ['id' => $affId]);
        if (!$aff || (int) $aff['client_id'] === (int) $inv['client_id']) {
            return;
        }

        $items = Database::fetchAll('SELECT * FROM invoice_items WHERE invoice_id = :iid', ['iid' => $invoiceId]);
        $globalPct = max(0.0, (float) Settings::get('affiliate_commission_pct', '10'));
        $delayDays = max(0, (int) Settings::get('affiliate_delay_days', '0'));

        $commission = 0.0;
        $commissionableBase = 0.0;
        $firstServiceId = 0;

        foreach ($items as $it) {
            $rt = (string) ($it['rel_type'] ?? '');
            $amt = (float) ($it['amount'] ?? 0);
            if ($amt <= 0 || in_array($rt, ['AddFunds', 'Promo'], true)) {
                continue;
            }
            if ($rt === 'Hosting' && (int) ($it['rel_id'] ?? 0) > 0) {
                $svcId = (int) $it['rel_id'];
                if ($firstServiceId === 0) {
                    $firstServiceId = $svcId;
                }
                $modCfgRaw = (string) (Database::fetchColumn(
                    'SELECT p.module_config FROM hosting_services hs LEFT JOIN products p ON p.id = hs.product_id WHERE hs.id = :sid LIMIT 1',
                    ['sid' => $svcId]
                ) ?: '{}');
                $mc = json_decode($modCfgRaw, true) ?: [];
                $mode = (string) ($mc['affiliate_mode'] ?? 'default');
                $pAmt = (float) ($mc['affiliate_amount'] ?? 0);

                if ($mode === 'none') {
                    continue;
                }
                $commissionableBase += $amt;
                if ($mode === 'fixed') {
                    $commission += max(0.0, $pAmt);
                } elseif ($mode === 'percentage') {
                    $commission += round($amt * (max(0.0, $pAmt) / 100), 2);
                } else {
                    $commission += round($amt * ($globalPct / 100), 2);
                }
            } else {
                $commissionableBase += $amt;
                $commission += round($amt * ($globalPct / 100), 2);
            }
        }

        $commission = round($commission, 2);
        if ($commission <= 0) {
            return;
        }

        Database::transaction(static function () use ($aff, $inv, $firstServiceId, $invoiceId, $commissionableBase, $commission, $delayDays): void {
            $immediate = ($delayDays === 0);
            $status = $immediate ? 'Completed' : 'Pending';
            $clearDate = $immediate ? date('Y-m-d') : date('Y-m-d', strtotime("+{$delayDays} days"));
            Database::execute(
                'INSERT INTO affiliate_referrals (affiliate_id, client_id, service_id, invoice_id, amount, commission, status, clear_date)
                 VALUES (:aid, :cid, :sid, :iid, :amt, :comm, :st, :cd)',
                [
                    'aid'  => (int) $aff['id'],
                    'cid'  => (int) $inv['client_id'],
                    'sid'  => $firstServiceId,
                    'iid'  => $invoiceId,
                    'amt'  => round($commissionableBase, 2),
                    'comm' => $commission,
                    'st'   => $status,
                    'cd'   => $clearDate,
                ]
            );
            if ($immediate) {
                Database::execute('UPDATE affiliates SET balance = balance + :c WHERE id = :id', [
                    'c'  => $commission,
                    'id' => (int) $aff['id'],
                ]);
            }
        });
    }

    public static function maturePendingCommissions(): int
    {
        $due = Database::fetchAll(
            "SELECT * FROM affiliate_referrals WHERE status = 'Pending' AND clear_date IS NOT NULL AND clear_date <= CURDATE()"
        );
        $count = 0;
        foreach ($due as $ref) {
            Database::transaction(static function () use ($ref): void {
                Database::execute("UPDATE affiliate_referrals SET status = 'Completed' WHERE id = :id AND status = 'Pending'", ['id' => (int) $ref['id']]);
                Database::execute('UPDATE affiliates SET balance = balance + :c WHERE id = :aid', ['c' => (float) $ref['commission'], 'aid' => (int) $ref['affiliate_id']]);
            });
            $count++;
        }
        return $count;
    }

    public static function requestWithdrawal(int $clientId, float $amount, string $details): array
    {
        $minPayout = max(1.0, (float) Settings::get('affiliate_min_payout', '10.00'));
        $aff = Database::fetchOne('SELECT * FROM affiliates WHERE client_id = :cid LIMIT 1', ['cid' => $clientId]);
        if (!$aff) {
            return ['ok' => false, 'error' => 'Affiliate account not active.'];
        }
        $amount = round($amount, 2);
        if ($amount < $minPayout) {
            return ['ok' => false, 'error' => 'Minimum withdrawal amount is ' . format_currency($minPayout) . '.'];
        }
        if ($amount > (float) $aff['balance']) {
            return ['ok' => false, 'error' => 'Requested amount exceeds available affiliate balance.'];
        }
        $details = trim($details);
        if ($details === '') {
            return ['ok' => false, 'error' => 'Please enter payout details (e.g. bKash, Nagad, Bank, PayPal or Account Credit).'];
        }
        Database::transaction(static function () use ($aff, $clientId, $amount, $details): void {
            Database::execute('UPDATE affiliates SET balance = balance - :amt WHERE id = :id AND balance >= :amt2', [
                'amt'  => $amount,
                'id'   => (int) $aff['id'],
                'amt2' => $amount,
            ]);
            Database::execute(
                'INSERT INTO affiliate_withdrawals (affiliate_id, client_id, amount, payment_details, status) VALUES (:aid, :cid, :amt, :det, "Pending")',
                ['aid' => (int) $aff['id'], 'cid' => $clientId, 'amt' => $amount, 'det' => substr($details, 0, 255)]
            );
        });
        return ['ok' => true, 'message' => 'Withdrawal request submitted for admin approval.'];
    }

    public static function processWithdrawal(int $withdrawalId, string $decision, string $note = ''): array
    {
        $wd = Database::fetchOne('SELECT * FROM affiliate_withdrawals WHERE id = :id LIMIT 1', ['id' => $withdrawalId]);
        if (!$wd || ($wd['status'] ?? '') !== 'Pending') {
            return ['ok' => false, 'error' => 'Pending withdrawal request not found.'];
        }
        if ($decision === 'approve') {
            Database::transaction(static function () use ($wd, $note): void {
                Database::execute(
                    "UPDATE affiliate_withdrawals SET status = 'Paid', admin_note = :n, processed_at = NOW() WHERE id = :id",
                    ['n' => substr(trim($note), 0, 255), 'id' => (int) $wd['id']]
                );
                Database::execute(
                    'UPDATE affiliates SET withdrawn = withdrawn + :amt WHERE id = :aid',
                    ['amt' => (float) $wd['amount'], 'aid' => (int) $wd['affiliate_id']]
                );
            });
            return ['ok' => true, 'message' => 'Withdrawal marked as Paid.'];
        }
        if ($decision === 'reject') {
            Database::transaction(static function () use ($wd, $note): void {
                Database::execute(
                    "UPDATE affiliate_withdrawals SET status = 'Rejected', admin_note = :n, processed_at = NOW() WHERE id = :id",
                    ['n' => substr(trim($note), 0, 255), 'id' => (int) $wd['id']]
                );
                Database::execute(
                    'UPDATE affiliates SET balance = balance + :amt WHERE id = :aid',
                    ['amt' => (float) $wd['amount'], 'aid' => (int) $wd['affiliate_id']]
                );
            });
            return ['ok' => true, 'message' => 'Withdrawal rejected and funds returned to affiliate balance.'];
        }
        return ['ok' => false, 'error' => 'Invalid action.'];
    }
}
