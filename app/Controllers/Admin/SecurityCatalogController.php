<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Auth;
use App\Core\Cache;
use App\Core\Crypto;
use App\Core\Database;
use App\Core\Settings;
use App\Core\Totp;

final class SecurityCatalogController
{
    private function base(string $title): array
    {
        return [
            'pageTitle'   => $title,
            'admin'       => Auth::requireAdmin(),
            'companyName' => Settings::get('company_name', 'Booston Billing'),
            'version'     => Settings::get('version', '1.0.0'),
            'cacheDriver' => Cache::driver(),
            'success'     => flash('success'),
            'error'       => flash('error'),
        ];
    }

    public function apiCredentials(): void
    {
        $items = Database::fetchAll(
            'SELECT ac.*, a.username AS admin_user FROM api_credentials ac LEFT JOIN admins a ON a.id = ac.admin_id ORDER BY ac.id DESC'
        );
        view('admin/setup/api_credentials', $this->base('API Credentials') + [
            'items'     => $items,
            'newSecret' => flash('new_api_secret'),
            'newIdent'  => flash('new_api_ident'),
        ]);
    }

    public function createApiCredential(): void
    {
        $admin = Auth::requireAdmin();
        $desc = trim((string) ($_POST['description'] ?? 'API Client'));
        $ident = 'bb_' . bin2hex(random_bytes(10));
        $secret = bin2hex(random_bytes(24));

        Database::execute(
            'INSERT INTO api_credentials (admin_id, description, identifier, secret_hash) VALUES (:aid, :d, :id, :sh)',
            ['aid' => (int) $admin['id'], 'd' => $desc, 'id' => $ident, 'sh' => hash('sha256', $secret)]
        );
        flash('new_api_ident', $ident);
        flash('new_api_secret', $secret);
        flash('success', 'API Credential generated. Copy the Secret below—it will not be shown again.');
        redirect(admin_url('setup/api-credentials'));
    }

    public function revokeApiCredential(array $params): void
    {
        Auth::requireAdmin();
        Database::execute('DELETE FROM api_credentials WHERE id = :id', ['id' => (int) ($params['id'] ?? 0)]);
        flash('success', 'API credential revoked.');
        redirect(admin_url('setup/api-credentials'));
    }

    public function security(): void
    {
        $ips    = Database::fetchAll('SELECT * FROM banned_ips ORDER BY id DESC');
        $emails = Database::fetchAll('SELECT * FROM banned_emails ORDER BY id DESC');
        $roles  = Database::fetchAll('SELECT * FROM admin_roles ORDER BY id ASC');
        view('admin/setup/security', $this->base('Security & Access Control') + [
            'ips'    => $ips,
            'emails' => $emails,
            'roles'  => $roles,
        ]);
    }

    public function addBannedIp(): void
    {
        Auth::requireAdmin();
        $ip = trim((string) ($_POST['ip_address'] ?? ''));
        if (filter_var($ip, FILTER_VALIDATE_IP)) {
            Database::execute(
                'INSERT IGNORE INTO banned_ips (ip_address, reason) VALUES (:ip, :r)',
                ['ip' => $ip, 'r' => trim((string) ($_POST['reason'] ?? ''))]
            );
            flash('success', "IP {$ip} banned.");
        } else {
            flash('error', 'Invalid IP address.');
        }
        redirect(admin_url('setup/security'));
    }

    public function addBannedEmail(): void
    {
        Auth::requireAdmin();
        $em = strtolower(trim((string) ($_POST['domain_or_email'] ?? '')));
        if ($em !== '') {
            Database::execute('INSERT IGNORE INTO banned_emails (domain_or_email) VALUES (:e)', ['e' => $em]);
            flash('success', "Email/domain '{$em}' banned.");
        }
        redirect(admin_url('setup/security'));
    }

    public function toggle2fa(): void
    {
        $admin = Auth::requireAdmin();
        $action = (string) ($_POST['action'] ?? '');
        if ($action === 'disable') {
            Database::execute('UPDATE admins SET two_factor_secret = NULL WHERE id = :id', ['id' => (int) $admin['id']]);
            flash('success', 'Two-Factor Authentication disabled.');
        } elseif ($action === 'enable') {
            $secret = trim((string) ($_POST['secret'] ?? ''));
            $code   = trim((string) ($_POST['code'] ?? ''));
            if ($secret !== '' && Totp::verify($secret, $code)) {
                $stored = (defined('APP_KEY') && APP_KEY !== '') ? Crypto::encrypt($secret, APP_KEY) : $secret;
                Database::execute('UPDATE admins SET two_factor_secret = :s WHERE id = :id', ['s' => $stored, 'id' => (int) $admin['id']]);
                flash('success', 'Two-Factor Authentication enabled!');
            } else {
                flash('error', 'Invalid 6-digit verification code. 2FA not enabled.');
            }
        }
        redirect(admin_url('my-account'));
    }

    public function domainPricing(): void
    {
        Auth::requireAdmin();
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            \App\Core\Csrf::verifyRequest();
            $act = (string) ($_POST['action'] ?? 'save');
            $dpIds = array_values(array_unique(array_filter(array_map('intval', (array) ($_POST['dp_ids'] ?? [])), static fn($v) => $v > 0)));

            if ($act === 'delete') {
                $did = (int) ($_POST['id'] ?? 0);
                if ($did > 0) {
                    Database::execute('DELETE FROM domain_pricing WHERE id = :id', ['id' => $did]);
                    flash('success', 'TLD pricing deleted.');
                }
                redirect(admin_url('setup/domain-pricing'));
            }

            if ($act === 'bulk_registrar') {
                $newReg = preg_replace('/[^a-z0-9_]/i', '', strtolower(trim((string) ($_POST['bulk_registrar'] ?? ''))));
                if (empty($dpIds) || $newReg === '') {
                    flash('error', 'Select at least one TLD and a target registrar.');
                } else {
                    $inSql = implode(',', $dpIds);
                    Database::execute("UPDATE domain_pricing SET registrar = :r WHERE id IN ({$inSql})", ['r' => $newReg]);
                    flash('success', 'Updated registrar to "' . $newReg . '" for ' . count($dpIds) . ' TLD(s).');
                }
                redirect(admin_url('setup/domain-pricing'));
            }

            if ($act === 'bulk_adjust') {
                $pct = (float) ($_POST['adjust_pct'] ?? 0);
                if (empty($dpIds) || $pct < -90 || $pct > 500 || $pct == 0.0) {
                    flash('error', 'Select TLDs and enter a non-zero percentage adjustment (-90 to +500).');
                } else {
                    $mult = 1 + ($pct / 100);
                    $inSql = implode(',', $dpIds);
                    Database::execute(
                        "UPDATE domain_pricing SET
                            register_price = ROUND(register_price * :m1, 2),
                            transfer_price = ROUND(transfer_price * :m2, 2),
                            renew_price    = ROUND(renew_price * :m3, 2)
                         WHERE id IN ({$inSql})",
                        ['m1' => $mult, 'm2' => $mult, 'm3' => $mult]
                    );
                    flash('success', 'Adjusted prices by ' . ($pct > 0 ? '+' : '') . $pct . '% on ' . count($dpIds) . ' TLD(s).');
                }
                redirect(admin_url('setup/domain-pricing'));
            }

            if ($act === 'bulk_delete') {
                if (($_POST['_danger_verified'] ?? '') !== '1') {
                    flash('error', 'Security captcha verification is required before bulk deleting TLDs.');
                } elseif (empty($dpIds)) {
                    flash('error', 'Select at least one TLD to delete.');
                } else {
                    $inSql = implode(',', $dpIds);
                    Database::execute("DELETE FROM domain_pricing WHERE id IN ({$inSql})");
                    flash('success', 'Permanently deleted ' . count($dpIds) . ' TLD(s).');
                }
                redirect(admin_url('setup/domain-pricing'));
            }

            if ($act === 'toggle_lock') {
                $did = (int) ($_POST['id'] ?? 0);
                if ($did > 0) {
                    Database::execute('UPDATE domain_pricing SET price_locked = IF(price_locked = 1, 0, 1) WHERE id = :id', ['id' => $did]);
                    flash('success', 'TLD price lock toggled.');
                }
                redirect(admin_url('setup/domain-pricing'));
            }

            if ($act === 'bulk_lock' || $act === 'bulk_unlock') {
                $val = $act === 'bulk_lock' ? 1 : 0;
                if (empty($dpIds)) {
                    flash('error', 'Select at least one TLD.');
                } else {
                    $inSql = implode(',', $dpIds);
                    Database::execute("UPDATE domain_pricing SET price_locked = {$val} WHERE id IN ({$inSql})");
                    flash('success', ($val ? 'Locked ' : 'Unlocked ') . count($dpIds) . ' TLD(s) for auto-sync.');
                }
                redirect(admin_url('setup/domain-pricing'));
            }

            if (in_array($act, ['save_sync_cfg', 'sync_preview', 'sync_now'], true)) {
                $curCfg = \App\Services\DomainPricingSyncService::getConfig();
                $slabsIn = $_POST['slabs'] ?? [];
                $slabs = [];
                if (is_array($slabsIn)) {
                    foreach ($slabsIn as $s) {
                        if (!is_array($s)) continue;
                        $slabs[] = [
                            'min'        => max(0.0, (float) ($s['min'] ?? 0)),
                            'max'        => max(0.01, (float) ($s['max'] ?? 99999)),
                            'pct'        => max(0.0, min(500.0, (float) ($s['pct'] ?? 0))),
                            'fixed'      => max(0.0, min(500.0, (float) ($s['fixed'] ?? 0))),
                            'min_profit' => max(0.0, min(500.0, (float) ($s['min_profit'] ?? 0))),
                        ];
                    }
                }
                usort($slabs, static fn($a, $b) => $a['min'] <=> $b['min']);
                $prov = (string) ($_POST['sync_provider'] ?? 'porkbun');
                $allowedProvs = array_merge(['auto'], \App\Services\DomainPricingSyncService::API_PROVIDERS);
                $newCfg = [
                    'enabled'         => !empty($_POST['sync_enabled']),
                    'provider'        => in_array($prov, $allowedProvs, true) ? $prov : 'porkbun',
                    'schedule'        => in_array($_POST['sync_schedule'] ?? '', ['daily', '3days', 'weekly', 'monthly'], true) ? (string) $_POST['sync_schedule'] : 'daily',
                    'scope'           => in_array($_POST['sync_scope'] ?? '', ['existing', 'popular', 'all'], true) ? (string) $_POST['sync_scope'] : 'existing',
                    'gateway_fee_pct' => max(0.0, min(20.0, (float) ($_POST['gateway_fee_pct'] ?? 2.5))),
                    'min_profit'      => max(0.0, min(200.0, (float) ($_POST['min_profit'] ?? 1.00))),
                    'rounding'        => in_array($_POST['price_rounding'] ?? '', ['none', '99', '49_99', 'whole'], true) ? (string) $_POST['price_rounding'] : '99',
                    'last_run_at'     => (string) ($curCfg['last_run_at'] ?? ''),
                    'last_summary'    => (string) ($curCfg['last_summary'] ?? ''),
                    'slabs'           => !empty($slabs) ? $slabs : $curCfg['slabs'],
                ];
                \App\Services\DomainPricingSyncService::saveConfig($newCfg);

                if ($act === 'sync_preview') {
                    try {
                        $res = \App\Services\DomainPricingSyncService::previewOrApply($newCfg, false);
                        json_response($res);
                    } catch (\Throwable $e) {
                        json_response(['ok' => false, 'message' => 'Preview error: ' . $e->getMessage(), 'diffs' => []]);
                    }
                }
                if ($act === 'sync_now') {
                    try {
                        $res = \App\Services\DomainPricingSyncService::previewOrApply($newCfg, true);
                    } catch (\Throwable $e) {
                        $res = ['ok' => false, 'message' => 'Sync error: ' . $e->getMessage()];
                    }
                    if (!empty($res['ok'])) {
                        $msg = "Synced {$res['updated']} TLD price(s) automatically!";
                        if (!empty($res['locked_skipped'])) $msg .= " ({$res['locked_skipped']} locked skipped)";
                        if (!empty($res['errors'])) $msg .= ' Notes: ' . implode('; ', $res['errors']);
                        flash('success', $msg);
                    } else {
                        flash('error', (string) ($res['message'] ?? 'Price sync failed.'));
                    }
                    redirect(admin_url('setup/domain-pricing'));
                }
                flash('success', 'Auto-pricing rules & cron schedule saved.');
                redirect(admin_url('setup/domain-pricing'));
            }

            $tld = '.' . ltrim(strtolower(trim((string) ($_POST['tld'] ?? ''))), '.');
            if (strlen($tld) > 1) {
                $so = \App\Services\DomainPricingSyncService::defaultSortOrder($tld, 50);
                Database::execute(
                    'INSERT INTO domain_pricing (tld, registrar, register_price, transfer_price, renew_price, sort_order)
                     VALUES (:t, :reg, :rp, :tp, :np, :so)
                     ON DUPLICATE KEY UPDATE registrar=VALUES(registrar), register_price=VALUES(register_price), transfer_price=VALUES(transfer_price), renew_price=VALUES(renew_price), sort_order=IF(sort_order = 0, VALUES(sort_order), sort_order)',
                    [
                        't'   => $tld,
                        'reg' => trim((string) ($_POST['registrar'] ?? 'manual')),
                        'rp'  => (float) ($_POST['register_price'] ?? 12.99),
                        'tp'  => (float) ($_POST['transfer_price'] ?? 12.99),
                        'np'  => (float) ($_POST['renew_price'] ?? 12.99),
                        'so'  => $so,
                    ]
                );
                flash('success', "Domain pricing for {$tld} saved.");
            }
            redirect(admin_url('setup/domain-pricing'));
        }
        $registrars = [];
        foreach (\App\Services\ModuleLoader::listRegistrarModules() as $slug) {
            $schema = \App\Services\ModuleLoader::getRegistrarSchema($slug);
            $vals   = \App\Services\ModuleLoader::getRegistrarSettings($slug);
            $active = ($slug === 'manual') || !empty(array_filter($vals, static fn($x) => $x !== ''));
            $registrars[] = ['id' => $slug, 'name' => $schema['name'] ?? ucfirst($slug), 'active' => $active];
        }
        usort($registrars, static fn($a, $b) => ($b['active'] <=> $a['active']) ?: strcmp($a['id'], $b['id']));
        $items = Database::fetchAll('SELECT * FROM domain_pricing ORDER BY sort_order ASC, id ASC');
        view('admin/setup/domain_pricing', $this->base('Domain Pricing') + [
            'items'        => $items,
            'registrars'   => $registrars,
            'syncCfg'      => \App\Services\DomainPricingSyncService::getConfig(),
            'apiProviders' => \App\Services\DomainPricingSyncService::listApiProviders(),
        ]);
    }

    public function configurableOptions(): void
    {
        $baseData = $this->base('Configurable Option Groups');
        $action   = (string) ($_GET['action'] ?? '');

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!\App\Core\Csrf::verify()) {
                flash('error', 'Invalid CSRF token.');
                redirect(admin_url('setup/configurable-options'));
            }
            $act = (string) ($_POST['act'] ?? '');

            if ($act === 'save_group') {
                $gid  = (int) ($_POST['group_id'] ?? 0);
                $name = trim((string) ($_POST['name'] ?? ''));
                $desc = trim((string) ($_POST['description'] ?? ''));
                $prods = array_values(array_map('intval', (array) ($_POST['assigned_products'] ?? [])));
                if ($name === '') {
                    flash('error', 'Group name is required.');
                    redirect(admin_url('setup/configurable-options?action=newgroup'));
                }
                if ($gid > 0) {
                    Database::execute(
                        'UPDATE configurable_option_groups SET name = :n, description = :d, assigned_products = :ap WHERE id = :id',
                        ['n' => $name, 'd' => $desc, 'ap' => json_encode($prods), 'id' => $gid]
                    );
                    flash('success', "Group '{$name}' updated.");
                } else {
                    Database::execute(
                        'INSERT INTO configurable_option_groups (name, description, assigned_products) VALUES (:n, :d, :ap)',
                        ['n' => $name, 'd' => $desc, 'ap' => json_encode($prods)]
                    );
                    $gid = (int) Database::lastInsertId();
                    flash('success', "Group '{$name}' created.");
                }
                // Save sort_order / hidden flags on child options if posted
                foreach ((array) ($_POST['opt_sort'] ?? []) as $oid => $sv) {
                    Database::execute(
                        'UPDATE configurable_options SET sort_order = :so, hidden = :hd WHERE id = :id AND group_id = :gid',
                        ['so' => (int) $sv, 'hd' => !empty($_POST['opt_hidden'][(int) $oid]) ? 1 : 0, 'id' => (int) $oid, 'gid' => $gid]
                    );
                }
                redirect(admin_url("setup/configurable-options?action=managegroup&id={$gid}"));
            } elseif ($act === 'duplicate_group') {
                $srcGid = (int) ($_POST['source_group_id'] ?? 0);
                $newName = trim((string) ($_POST['new_name'] ?? ''));
                $src = Database::fetchOne('SELECT * FROM configurable_option_groups WHERE id = :id LIMIT 1', ['id' => $srcGid]);
                if ($src) {
                    $gName = $newName !== '' ? $newName : ($src['name'] . ' (Copy)');
                    Database::execute(
                        'INSERT INTO configurable_option_groups (name, description, assigned_products) VALUES (:n, :d, :ap)',
                        ['n' => $gName, 'd' => $src['description'], 'ap' => $src['assigned_products']]
                    );
                    $newGid = (int) Database::lastInsertId();
                    foreach (Database::fetchAll('SELECT * FROM configurable_options WHERE group_id = :gid', ['gid' => $srcGid]) as $op) {
                        Database::execute(
                            'INSERT INTO configurable_options (group_id, group_name, option_name, option_type, monthly_price, sort_order, hidden, sub_options)
                             VALUES (:gid, :gn, :on, :ot, :mp, :so, :hd, :sub)',
                            ['gid' => $newGid, 'gn' => $gName, 'on' => $op['option_name'], 'ot' => $op['option_type'], 'mp' => $op['monthly_price'], 'so' => (int) $op['sort_order'], 'hd' => (int) $op['hidden'], 'sub' => $op['sub_options']]
                        );
                    }
                    flash('success', "Group duplicated as '{$gName}'.");
                    redirect(admin_url("setup/configurable-options?action=managegroup&id={$newGid}"));
                }
            } elseif ($act === 'delete_group') {
                $gid = (int) ($_POST['group_id'] ?? 0);
                if ($gid > 0) {
                    Database::execute('DELETE FROM configurable_options WHERE group_id = :gid', ['gid' => $gid]);
                    Database::execute('DELETE FROM configurable_option_groups WHERE id = :id', ['id' => $gid]);
                    flash('success', 'Configurable option group deleted.');
                }
                redirect(admin_url('setup/configurable-options'));
            } elseif ($act === 'save_option') {
                $gid   = (int) ($_POST['group_id'] ?? 0);
                $oid   = (int) ($_POST['option_id'] ?? 0);
                $oName = trim((string) ($_POST['option_name'] ?? ''));
                $oType = in_array($_POST['option_type'] ?? 'dropdown', ['dropdown', 'radio', 'quantity', 'yesno'], true) ? (string) $_POST['option_type'] : 'dropdown';
                $qMin  = max(0, (int) ($_POST['qty_minimum'] ?? 0));
                $qMax  = max(0, (int) ($_POST['qty_maximum'] ?? 0));
                $grp   = Database::fetchOne('SELECT name FROM configurable_option_groups WHERE id = :id LIMIT 1', ['id' => $gid]);
                $gName = $grp ? (string) $grp['name'] : 'Default';

                $subNames = is_array($_POST['sub_name'] ?? null) ? $_POST['sub_name'] : [];
                $subHiddenArr = is_array($_POST['sub_hidden'] ?? null) ? $_POST['sub_hidden'] : [];
                $subs = [];
                $firstMonthly = 0.0;
                foreach ($subNames as $idx => $sn) {
                    $sn = trim((string) $sn);
                    if ($sn === '') continue;
                    $mPrice = (float) ($_POST['sub_monthly'][$idx] ?? 0);
                    if (empty($subs)) $firstMonthly = $mPrice;
                    $subs[] = [
                        'name'         => $sn,
                        'monthly'      => $mPrice,
                        'quarterly'    => (float) ($_POST['sub_quarterly'][$idx] ?? 0),
                        'semiannually' => (float) ($_POST['sub_semiannually'][$idx] ?? 0),
                        'annually'     => (float) ($_POST['sub_annually'][$idx] ?? 0),
                        'biennially'   => (float) ($_POST['sub_biennially'][$idx] ?? 0),
                        'triennially'  => (float) ($_POST['sub_triennially'][$idx] ?? 0),
                        'sort_order'   => (int) ($_POST['sub_order'][$idx] ?? 0),
                        'hidden'       => !empty($subHiddenArr[$idx]) ? 1 : 0,
                    ];
                }

                $newSub = trim((string) ($_POST['new_sub_name'] ?? ''));
                if ($newSub !== '') {
                    $mPrice = (float) ($_POST['new_sub_monthly'] ?? 0);
                    if (empty($subs)) $firstMonthly = $mPrice;
                    $subs[] = [
                        'name'         => $newSub,
                        'monthly'      => $mPrice,
                        'quarterly'    => (float) ($_POST['new_sub_quarterly'] ?? 0),
                        'semiannually' => (float) ($_POST['new_sub_semiannually'] ?? 0),
                        'annually'     => (float) ($_POST['new_sub_annually'] ?? 0),
                        'biennially'   => (float) ($_POST['new_sub_biennially'] ?? 0),
                        'triennially'  => (float) ($_POST['new_sub_triennially'] ?? 0),
                        'sort_order'   => (int) ($_POST['new_sub_order'] ?? 0),
                        'hidden'       => !empty($_POST['new_sub_hidden']) ? 1 : 0,
                    ];
                }

                if ($oName !== '' && $gid > 0) {
                    if ($oid > 0) {
                        Database::execute(
                            'UPDATE configurable_options SET group_id=:gid, group_name=:gn, option_name=:on, option_type=:ot, monthly_price=:mp, qty_minimum=:qmin, qty_maximum=:qmax, sub_options=:sub WHERE id=:id',
                            ['gid' => $gid, 'gn' => $gName, 'on' => $oName, 'ot' => $oType, 'mp' => $firstMonthly, 'qmin' => $qMin, 'qmax' => $qMax, 'sub' => json_encode($subs), 'id' => $oid]
                        );
                    } else {
                        Database::execute(
                            'INSERT INTO configurable_options (group_id, group_name, option_name, option_type, monthly_price, qty_minimum, qty_maximum, sub_options)
                             VALUES (:gid, :gn, :on, :ot, :mp, :qmin, :qmax, :sub)',
                            ['gid' => $gid, 'gn' => $gName, 'on' => $oName, 'ot' => $oType, 'mp' => $firstMonthly, 'qmin' => $qMin, 'qmax' => $qMax, 'sub' => json_encode($subs)]
                        );
                        $oid = (int) Database::lastInsertId();
                    }
                    flash('success', "Configurable option '{$oName}' saved.");
                    redirect(admin_url("setup/configurable-options?action=manageoptions&gid={$gid}&oid={$oid}"));
                }
                redirect(admin_url("setup/configurable-options?action=managegroup&id={$gid}"));
            } elseif ($act === 'delete_option') {
                $oid = (int) ($_POST['option_id'] ?? 0);
                $gid = (int) ($_POST['group_id'] ?? 0);
                if ($oid > 0) {
                    Database::execute('DELETE FROM configurable_options WHERE id = :id', ['id' => $oid]);
                    flash('success', 'Option deleted.');
                }
                redirect(admin_url($gid > 0 ? "setup/configurable-options?action=managegroup&id={$gid}" : 'setup/configurable-options'));
            }
        }

        $allProducts = Database::fetchAll(
            'SELECT p.id, p.name, pg.name AS group_name FROM products p LEFT JOIN product_groups pg ON pg.id = p.group_id ORDER BY pg.sort_order ASC, p.name ASC'
        );

        if ($action === 'manageoptions') {
            $gid = (int) ($_GET['gid'] ?? 0);
            $oid = (int) ($_GET['oid'] ?? 0);
            $group = Database::fetchOne('SELECT * FROM configurable_option_groups WHERE id = :id LIMIT 1', ['id' => $gid]);
            $opt   = $oid > 0 ? Database::fetchOne('SELECT * FROM configurable_options WHERE id = :id LIMIT 1', ['id' => $oid]) : null;
            view('admin/setup/configurable_options', $baseData + [
                'mode'    => 'manageoptions',
                'group'   => $group,
                'option'  => $opt,
                'subs'    => $opt ? (json_decode((string) ($opt['sub_options'] ?? '[]'), true) ?: []) : [],
            ]);
            return;
        }

        if ($action === 'managegroup' || $action === 'newgroup') {
            $gid = (int) ($_GET['id'] ?? 0);
            $group = $gid > 0 ? Database::fetchOne('SELECT * FROM configurable_option_groups WHERE id = :id LIMIT 1', ['id' => $gid]) : null;
            $opts = $gid > 0 ? Database::fetchAll('SELECT * FROM configurable_options WHERE group_id = :gid ORDER BY sort_order ASC, id ASC', ['gid' => $gid]) : [];
            view('admin/setup/configurable_options', $baseData + [
                'mode'        => 'managegroup',
                'group'       => $group,
                'options'     => $opts,
                'allProducts' => $allProducts,
            ]);
            return;
        }

        $groups = Database::fetchAll('SELECT * FROM configurable_option_groups ORDER BY id DESC');
        view('admin/setup/configurable_options', $baseData + [
            'mode'   => 'list',
            'groups' => $groups,
        ]);
    }

    public function productAddons(): void
    {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $n = trim((string) ($_POST['name'] ?? ''));
            if ($n !== '') {
                Database::execute(
                    'INSERT INTO product_addons (name, description, billing_cycle, price) VALUES (:n, :d, :b, :p)',
                    ['n' => $n, 'd' => trim((string) ($_POST['description'] ?? '')), 'b' => trim((string) ($_POST['billing_cycle'] ?? 'Monthly')), 'p' => (float) ($_POST['price'] ?? 0)]
                );
                flash('success', 'Product addon created.');
            }
            redirect(admin_url('setup/product-addons'));
        }
        $items = Database::fetchAll('SELECT * FROM product_addons ORDER BY id DESC');
        view('admin/setup/product_addons', $this->base('Product Addons') + ['items' => $items]);
    }
}
