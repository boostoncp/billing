<?php
declare(strict_types=1);

namespace App\Controllers\Client;

use App\Core\Auth;
use App\Core\Cache;
use App\Core\Crypto;
use App\Core\Database;
use App\Core\Settings;
use App\Core\Theme;
use App\Core\Totp;
use App\Services\ConfigOptionsService;
use App\Services\MailerService;
use App\Services\ModuleLoader;
use App\Services\ProvisioningService;

final class ClientPortalController
{
    public function home(): void
    {
        if (Auth::checkClient()) {
            redirect(app_url('client'));
        }
        $groups = Database::fetchAll('SELECT * FROM product_groups WHERE hidden = 0 ORDER BY sort_order ASC, id ASC LIMIT 6');
        $announcements = Database::fetchAll('SELECT * FROM announcements WHERE published = 1 ORDER BY id DESC LIMIT 3');
        $tlds = Database::fetchAll('SELECT * FROM domain_pricing ORDER BY sort_order ASC, id ASC LIMIT 8');
        $cur = active_currency();
        $curId = (int) ($cur['id'] ?? 1);
        $rawProducts = Database::fetchAll(
            'SELECT p.*, pp.monthly, pp.annually, pp_c.monthly AS c_monthly, pp_c.annually AS c_annually
             FROM products p
             LEFT JOIN product_pricing pp ON pp.product_id = p.id AND pp.currency_id = 1
             LEFT JOIN product_pricing pp_c ON pp_c.product_id = p.id AND pp_c.currency_id = :cur
             WHERE p.hidden = 0
             ORDER BY p.sort_order ASC, p.id ASC LIMIT 12',
            ['cur' => $curId]
        );
        $featuredProducts = [];
        foreach ($rawProducts as $rp) {
            $mc = json_decode((string) ($rp['module_config'] ?? '{}'), true) ?: [];
            if (!empty($mc['retired'])) continue;
            $rp['featured'] = !empty($mc['featured']) ? 1 : 0;
            $rp['tagline'] = (string) ($mc['tagline'] ?? '');
            $rp['short_description'] = (string) ($mc['short_description'] ?? '');
            $featuredProducts[] = $rp;
        }
        usort($featuredProducts, static fn($a, $b) => ($b['featured'] <=> $a['featured']) ?: ((int) $a['id'] <=> (int) $b['id']));
        $featuredProducts = array_slice($featuredProducts, 0, 3);

        Theme::frontend('home', [
            'pageTitle'        => 'Welcome',
            'companyName'      => Settings::get('company_name', 'Booston Billing'),
            'groups'           => $groups,
            'featuredProducts' => $featuredProducts,
            'tlds'             => $tlds,
            'announcements'    => $announcements,
        ]);
    }

    public function dashboard(): void
    {
        $c = Auth::requireClient();
        $cid = (int) $c['id'];
        $stats = [
            'services' => (int) Database::fetchColumn("SELECT COUNT(*) FROM hosting_services WHERE client_id = :id AND status = 'Active'", ['id' => $cid]),
            'domains'  => (int) Database::fetchColumn("SELECT COUNT(*) FROM domains WHERE client_id = :id AND status = 'Active'", ['id' => $cid]),
            'invoices' => (int) Database::fetchColumn("SELECT COUNT(*) FROM invoices WHERE client_id = :id AND status IN ('Unpaid','Overdue')", ['id' => $cid]),
            'unpaid_sum' => (float) Database::fetchColumn("SELECT COALESCE(SUM(total), 0) FROM invoices WHERE client_id = :id AND status IN ('Unpaid','Overdue')", ['id' => $cid]),
            'tickets'  => (int) Database::fetchColumn("SELECT COUNT(*) FROM tickets WHERE client_id = :id AND status != 'Closed'", ['id' => $cid]),
        ];
        $recentServices = Database::fetchAll(
            'SELECT hs.*, p.name AS product_name, p.server_module FROM hosting_services hs LEFT JOIN products p ON p.id = hs.product_id WHERE hs.client_id = :id ORDER BY hs.id DESC LIMIT 5',
            ['id' => $cid]
        );
        $recentInvoices = Database::fetchAll('SELECT * FROM invoices WHERE client_id = :id ORDER BY id DESC LIMIT 5', ['id' => $cid]);
        $recentTickets  = Database::fetchAll('SELECT * FROM tickets WHERE client_id = :id ORDER BY last_reply_at DESC LIMIT 4', ['id' => $cid]);
        $announcements  = Database::fetchAll('SELECT * FROM announcements WHERE published = 1 ORDER BY id DESC LIMIT 3');

        Theme::client('dashboard', [
            'pageTitle'      => 'Client Area',
            'companyName'    => Settings::get('company_name', 'Booston Billing'),
            'client'         => $c,
            'stats'          => $stats,
            'recentServices' => $recentServices,
            'recentInvoices' => $recentInvoices,
            'recentTickets'  => $recentTickets,
            'announcements'  => $announcements,
        ]);
    }

    public function services(): void
    {
        $c = Auth::requireClient();
        $services = Database::fetchAll(
            'SELECT hs.*, p.name AS product_name, p.server_module FROM hosting_services hs LEFT JOIN products p ON p.id = hs.product_id WHERE hs.client_id = :id ORDER BY hs.id DESC',
            ['id' => (int) $c['id']]
        );
        Theme::client('services', [
            'pageTitle'   => 'My Services',
            'companyName' => Settings::get('company_name', 'Booston Billing'),
            'services'    => $services,
            'success'     => flash('success'),
        ]);
    }

    public function showService(array $params): void
    {
        $c = Auth::requireClient();
        $id = (int) ($params['id'] ?? 0);
        $service = Database::fetchOne(
            'SELECT hs.*, p.name AS product_name, p.server_module, p.module_config, s.hostname, s.nameserver1, s.nameserver2
             FROM hosting_services hs
             LEFT JOIN products p ON p.id = hs.product_id
             LEFT JOIN servers s ON s.id = hs.server_id
             WHERE hs.id = :id AND hs.client_id = :cid LIMIT 1',
            ['id' => $id, 'cid' => (int) $c['id']]
        );
        if (!$service) {
            redirect(app_url('client/services'));
        }

        $modCfg = json_decode((string) ($service['module_config'] ?? '{}'), true) ?: [];
        $cycle = (string) ($service['billing_cycle'] ?? 'Monthly');
        $cycleCol = ConfigOptionsService::cycleColumn($cycle)['col'];
        $upgIds = array_values(array_unique(array_filter(array_map('intval', (array) ($modCfg['upgrade_packages'] ?? [])))));
        $upgradeOptions = [];
        if (!empty($upgIds) && $service['status'] === 'Active') {
            $inSql = implode(',', $upgIds);
            $upgradeOptions = Database::fetchAll(
                "SELECT p.id, p.name, pp.{$cycleCol} AS cycle_price
                 FROM products p
                 LEFT JOIN product_pricing pp ON pp.product_id = p.id AND pp.currency_id = 1
                 WHERE p.id IN ({$inSql}) AND p.hidden = 0 ORDER BY pp.{$cycleCol} ASC, p.id ASC"
            );
            foreach ($upgradeOptions as &$uo) {
                $uo['cycle_price'] = round(convert_currency(max(0.0, (float) ($uo['cycle_price'] ?? 0))), 2);
            }
        }

        $cur = active_currency();
        $serviceConfigDetails = ConfigOptionsService::getServiceConfigDetails($id);
        $productConfigOptions = !empty($modCfg['upgrade_config_opts']) && $service['status'] === 'Active'
            ? ConfigOptionsService::getProductOptions((int) $service['product_id'], $modCfg)
            : [];
        $baseProductPrice = max(0.0, (float) Database::fetchColumn(
            "SELECT {$cycleCol} FROM product_pricing WHERE product_id = :pid AND currency_id = 1 LIMIT 1",
            ['pid' => (int) $service['product_id']]
        ));
        $currentConfigTotal = ConfigOptionsService::calculateServiceConfigTotal($id, $cycle);
        $serviceAddons = Database::fetchAll('SELECT * FROM hosting_addons WHERE service_id = :sid ORDER BY id DESC', ['sid' => $id]);
        $availableAddons = $service['status'] === 'Active'
            ? Database::fetchAll('SELECT * FROM product_addons WHERE hidden = 0 ORDER BY id ASC')
            : [];
        $customButtons = $service['status'] === 'Active' ? ModuleLoader::getServerClientButtons($id) : [];
        $vpsStats = ModuleLoader::getServerResourceSummary($id);

        // Module-driven Panel SSO / Login Link (only for Active services)
        $sso = ($service['status'] ?? '') === 'Active'
            ? ModuleLoader::runServerClientAction($id, 'ClientAreaLogin')
            : ['ok' => false, 'error' => 'Service is not active.'];

        Theme::client('service_view', [
            'pageTitle'            => $service['product_name'] ?? 'Service Details',
            'companyName'          => Settings::get('company_name', 'Booston Billing'),
            'service'              => $service,
            'sso'                  => $sso,
            'currency'             => $cur,
            'upgradeOptions'       => $upgradeOptions,
            'serviceConfigRows'    => $serviceConfigDetails['rows'],
            'productConfigOptions' => $productConfigOptions,
            'upgradeConfigOpts'    => !empty($modCfg['upgrade_config_opts']),
            'baseProductPrice'     => round(convert_currency($baseProductPrice), 2),
            'currentConfigTotal'   => round(convert_currency($currentConfigTotal), 2),
            'serviceAddons'        => $serviceAddons,
            'availableAddons'      => $availableAddons,
            'customButtons'        => $customButtons,
            'vpsStats'             => $vpsStats,
            'success'              => flash('success'),
            'error'                => flash('error'),
        ]);
    }

    public function upgradeService(array $params): void
    {
        $c = Auth::requireClient();
        $id = (int) ($params['id'] ?? 0);
        $newPid = (int) ($_POST['target_product_id'] ?? 0);
        $service = Database::fetchOne(
            'SELECT hs.*, p.name AS product_name, p.module_config FROM hosting_services hs LEFT JOIN products p ON p.id = hs.product_id WHERE hs.id = :id AND hs.client_id = :cid LIMIT 1',
            ['id' => $id, 'cid' => (int) $c['id']]
        );
        if (!$service || $service['status'] !== 'Active' || $newPid <= 0) {
            flash('error', 'Service is not eligible for upgrade.');
            redirect(app_url("client/services/{$id}"));
        }
        $modCfg = json_decode((string) ($service['module_config'] ?? '{}'), true) ?: [];
        $allowed = array_map('intval', (array) ($modCfg['upgrade_packages'] ?? []));
        if (!in_array($newPid, $allowed, true)) {
            flash('error', 'Selected upgrade package is not permitted for this service.');
            redirect(app_url("client/services/{$id}"));
        }
        $cycle = (string) ($service['billing_cycle'] ?? 'Monthly');
        $cycleCol = ConfigOptionsService::cycleColumn($cycle)['col'];
        $target = Database::fetchOne(
            "SELECT p.id, p.name, pp.{$cycleCol} AS cycle_price FROM products p LEFT JOIN product_pricing pp ON pp.product_id = p.id AND pp.currency_id = 1 WHERE p.id = :pid LIMIT 1",
            ['pid' => $newPid]
        );
        if (!$target) {
            flash('error', 'Target product not found.');
            redirect(app_url("client/services/{$id}"));
        }
        $cfgTotalBase = ConfigOptionsService::calculateServiceConfigTotal($id, $cycle);
        $newRecurring = round(max(0.0, (float) ($target['cycle_price'] ?? 0)) + $cfgTotalBase, 2);
        $oldAmt = (float) $service['amount'];
        $diff = round(max(0.0, convert_currency($newRecurring - $oldAmt)), 2);

        if ($diff <= 0) {
            Database::execute('UPDATE hosting_services SET product_id = :pid, amount = :amt WHERE id = :id', ['pid' => $newPid, 'amt' => $newRecurring, 'id' => $id]);
            Database::execute('INSERT INTO activity_logs (client_id, description, ip_address, created_at) VALUES (:cid, :d, :ip, NOW())', ['cid' => (int) $c['id'], 'd' => "Service #{$id} switched to {$target['name']}", 'ip' => client_ip()]);
            $prov = ProvisioningService::runAction($id, 'ChangePackage');
            flash($prov['ok'] ? 'success' : 'error', $prov['ok'] ? "Service plan updated to {$target['name']}." : ("Plan updated in billing, server module: " . $prov['message']));
            redirect(app_url("client/services/{$id}"));
        }

        $invId = Database::transaction(static function () use ($c, $id, $service, $target, $newPid, $oldAmt, $newRecurring, $diff): int {
            $pm = (string) ($service['payment_method'] ?: 'banktransfer');
            Database::execute(
                'INSERT INTO invoices (client_id, date_created, due_date, subtotal, tax, tax_rate, total, payment_method, status) VALUES (:cid, CURDATE(), DATE_ADD(CURDATE(), INTERVAL 7 DAY), :sub, 0, 0, :tot, :pm, "Unpaid")',
                ['cid' => (int) $c['id'], 'sub' => $diff, 'tot' => $diff, 'pm' => $pm]
            );
            $iid = (int) Database::lastInsertId();
            $invNum = 'INV-' . str_pad((string) $iid, 5, '0', STR_PAD_LEFT);
            Database::execute('UPDATE invoices SET invoice_num = :n WHERE id = :id', ['n' => $invNum, 'id' => $iid]);
            $desc = "Plan Upgrade: {$service['product_name']} -> {$target['name']} [pid:{$newPid}]";
            Database::execute(
                'INSERT INTO invoice_items (invoice_id, client_id, rel_type, rel_id, description, amount, taxed) VALUES (:iid, :cid, "Upgrade", :rid, :d, :a, 1)',
                ['iid' => $iid, 'cid' => (int) $c['id'], 'rid' => $id, 'd' => $desc, 'a' => $diff]
            );
            Database::execute(
                'INSERT INTO upgrade_orders (invoice_id, service_id, client_id, upgrade_type, old_product_id, new_product_id, old_amount, new_amount, status) VALUES (:iid, :sid, :cid, "package", :op, :np, :oa, :na, "Pending")',
                ['iid' => $iid, 'sid' => $id, 'cid' => (int) $c['id'], 'op' => (int) $service['product_id'], 'np' => $newPid, 'oa' => $oldAmt, 'na' => $newRecurring]
            );
            return $iid;
        });
        flash('success', 'Upgrade invoice generated. Complete payment to apply the new plan automatically.');
        redirect(app_url("client/invoices/{$invId}"));
    }

    public function upgradeConfigOptions(array $params): void
    {
        $c = Auth::requireClient();
        $id = (int) ($params['id'] ?? 0);
        $service = Database::fetchOne(
            'SELECT hs.*, p.name AS product_name, p.module_config FROM hosting_services hs LEFT JOIN products p ON p.id = hs.product_id WHERE hs.id = :id AND hs.client_id = :cid LIMIT 1',
            ['id' => $id, 'cid' => (int) $c['id']]
        );
        $modCfg = json_decode((string) ($service['module_config'] ?? '{}'), true) ?: [];
        if (!$service || $service['status'] !== 'Active' || empty($modCfg['upgrade_config_opts'])) {
            flash('error', 'Configurable option upgrades are not enabled for this service.');
            redirect(app_url("client/services/{$id}"));
        }

        $postedOpts = is_array($_POST['config_opt'] ?? null) ? $_POST['config_opt'] : [];
        $cycle = (string) ($service['billing_cycle'] ?? 'Monthly');
        $cycleCol = ConfigOptionsService::cycleColumn($cycle)['col'];
        $pid = (int) $service['product_id'];

        $eval = ConfigOptionsService::evaluatePostedOptions($postedOpts, $cycle, $pid, false);
        $oldCfgTotal = ConfigOptionsService::calculateServiceConfigTotal($id, $cycle);
        $newCfgTotal = (float) $eval['total'];
        $basePkgPrice = max(0.0, (float) Database::fetchColumn(
            "SELECT {$cycleCol} FROM product_pricing WHERE product_id = :pid AND currency_id = 1 LIMIT 1",
            ['pid' => $pid]
        ));
        $newRecurring = round($basePkgPrice + $newCfgTotal, 2);
        $diff = round(max(0.0, convert_currency($newCfgTotal - $oldCfgTotal)), 2);

        if ($diff <= 0) {
            ConfigOptionsService::saveServiceConfigOptions($id, $postedOpts, $pid);
            Database::execute('UPDATE hosting_services SET amount = :amt WHERE id = :id', ['amt' => $newRecurring, 'id' => $id]);
            Database::execute('INSERT INTO activity_logs (client_id, description, ip_address, created_at) VALUES (:cid, :d, :ip, NOW())', ['cid' => (int) $c['id'], 'd' => "Service #{$id} configurable options updated", 'ip' => client_ip()]);
            $prov = ProvisioningService::runAction($id, 'ChangePackage');
            flash($prov['ok'] ? 'success' : 'error', $prov['ok'] ? 'Configurable options updated and synced to server.' : ('Options saved, server sync: ' . $prov['message']));
            redirect(app_url("client/services/{$id}"));
        }

        $invId = Database::transaction(static function () use ($c, $id, $service, $pid, $newRecurring, $diff, $postedOpts): int {
            $pm = (string) ($service['payment_method'] ?: 'banktransfer');
            Database::execute(
                'INSERT INTO invoices (client_id, date_created, due_date, subtotal, tax, tax_rate, total, payment_method, status) VALUES (:cid, CURDATE(), DATE_ADD(CURDATE(), INTERVAL 7 DAY), :sub, 0, 0, :tot, :pm, "Unpaid")',
                ['cid' => (int) $c['id'], 'sub' => $diff, 'tot' => $diff, 'pm' => $pm]
            );
            $iid = (int) Database::lastInsertId();
            $invNum = 'INV-' . str_pad((string) $iid, 5, '0', STR_PAD_LEFT);
            Database::execute('UPDATE invoices SET invoice_num = :n WHERE id = :id', ['n' => $invNum, 'id' => $iid]);
            Database::execute(
                'INSERT INTO invoice_items (invoice_id, client_id, rel_type, rel_id, description, amount, taxed) VALUES (:iid, :cid, "Upgrade", :rid, :d, :a, 1)',
                ['iid' => $iid, 'cid' => (int) $c['id'], 'rid' => $id, 'd' => "Configurable Options Upgrade: {$service['product_name']}", 'a' => $diff]
            );
            Database::execute(
                'INSERT INTO upgrade_orders (invoice_id, service_id, client_id, upgrade_type, old_product_id, new_product_id, old_amount, new_amount, new_config_json, status)
                 VALUES (:iid, :sid, :cid, "configoptions", :op, :np, :oa, :na, :cfg, "Pending")',
                ['iid' => $iid, 'sid' => $id, 'cid' => (int) $c['id'], 'op' => $pid, 'np' => $pid, 'oa' => (float) $service['amount'], 'na' => $newRecurring, 'cfg' => json_encode($postedOpts)]
            );
            return $iid;
        });
        flash('success', 'Configurable options upgrade invoice generated. Complete payment to apply automatically.');
        redirect(app_url("client/invoices/{$invId}"));
    }

    public function orderServiceAddon(array $params): void
    {
        $c = Auth::requireClient();
        $id = (int) ($params['id'] ?? 0);
        $addonId = (int) ($_POST['addon_id'] ?? 0);
        $service = Database::fetchOne('SELECT * FROM hosting_services WHERE id = :id AND client_id = :cid LIMIT 1', ['id' => $id, 'cid' => (int) $c['id']]);
        $addon = $addonId > 0 ? Database::fetchOne('SELECT * FROM product_addons WHERE id = :aid AND hidden = 0 LIMIT 1', ['aid' => $addonId]) : null;
        if (!$service || $service['status'] !== 'Active' || !$addon) {
            flash('error', 'Addon cannot be ordered for this service.');
            redirect(app_url("client/services/{$id}"));
        }
        $amt = round(convert_currency(max(0.0, (float) ($addon['price'] ?? 0))), 2);
        $invId = Database::transaction(static function () use ($c, $id, $service, $addon, $addonId, $amt): int {
            $pm = (string) ($service['payment_method'] ?: 'banktransfer');
            $adCycle  = (string) ($addon['billing_cycle'] ?? 'Monthly');
            $adOffset = ConfigOptionsService::cycleDateOffset($adCycle);
            $nextDue  = $adOffset !== null ? date('Y-m-d', strtotime($adOffset)) : null;
            Database::execute(
                'INSERT INTO hosting_addons (service_id, addon_id, name, billing_cycle, recurring, next_due_date, status) VALUES (:sid, :aid, :n, :bc, :rec, :due, "Pending")',
                ['sid' => $id, 'aid' => $addonId, 'n' => (string) $addon['name'], 'bc' => $adCycle, 'rec' => $amt, 'due' => $nextDue]
            );
            $haId = (int) Database::lastInsertId();
            Database::execute(
                'INSERT INTO invoices (client_id, date_created, due_date, subtotal, tax, tax_rate, total, payment_method, status) VALUES (:cid, CURDATE(), DATE_ADD(CURDATE(), INTERVAL 7 DAY), :sub, 0, 0, :tot, :pm, "Unpaid")',
                ['cid' => (int) $c['id'], 'sub' => $amt, 'tot' => $amt, 'pm' => $pm]
            );
            $iid = (int) Database::lastInsertId();
            $invNum = 'INV-' . str_pad((string) $iid, 5, '0', STR_PAD_LEFT);
            Database::execute('UPDATE invoices SET invoice_num = :n WHERE id = :id', ['n' => $invNum, 'id' => $iid]);
            Database::execute(
                'INSERT INTO invoice_items (invoice_id, client_id, rel_type, rel_id, description, amount, taxed) VALUES (:iid, :cid, "Addon", :aid, :d, :a, 1)',
                ['iid' => $iid, 'cid' => (int) $c['id'], 'aid' => $addonId, 'd' => "Addon: {$addon['name']} ({$service['domain']}) [ha:{$haId}]", 'a' => $amt]
            );
            return $iid;
        });
        flash('success', "Addon order invoice generated for {$addon['name']}.");
        redirect(app_url("client/invoices/{$invId}"));
    }

    public function serviceModuleAction(array $params): void
    {
        $c = Auth::requireClient();
        $id = (int) ($params['id'] ?? 0);
        $service = Database::fetchOne('SELECT id, status FROM hosting_services WHERE id = :id AND client_id = :cid LIMIT 1', ['id' => $id, 'cid' => (int) $c['id']]);
        if (!$service) {
            redirect(app_url('client/services'));
        }
        $action = (string) ($_POST['module_action'] ?? '');
        if ($action === 'ChangePassword') {
            if (($service['status'] ?? '') !== 'Active') {
                flash('error', 'Service must be Active before changing panel password.');
                redirect(app_url("client/services/{$id}"));
            }
            $newPw = (string) ($_POST['new_password'] ?? '');
            if (strlen($newPw) < 8) {
                flash('error', 'New hosting password must be at least 8 characters.');
                redirect(app_url("client/services/{$id}"));
            }
            $res = ModuleLoader::runServerClientAction($id, 'ChangePassword', ['new_password' => $newPw]);
            if (!empty($res['ok']) && defined('APP_KEY') && APP_KEY !== '') {
                Database::execute(
                    'UPDATE hosting_services SET password_enc = :p WHERE id = :id AND client_id = :cid',
                    ['p' => Crypto::encrypt($newPw, APP_KEY), 'id' => $id, 'cid' => (int) $c['id']]
                );
            }
            flash(!empty($res['ok']) ? 'success' : 'error', !empty($res['ok']) ? 'Hosting panel password updated.' : ($res['error'] ?: 'Password change failed.'));
        } elseif ($service['status'] === 'Active') {
            $allowedBtns = array_values(ModuleLoader::getServerClientButtons($id));
            if ($action !== '' && in_array($action, $allowedBtns, true)) {
                $res = ModuleLoader::runServerClientAction($id, $action);
                $ok = !empty($res['ok']) || ($res['data'] ?? '') === '';
                flash($ok ? 'success' : 'error', $ok ? ("Command '{$action}' executed successfully.") : ($res['error'] ?: "Command '{$action}' failed."));
            } else {
                flash('error', 'Unsupported module action.');
            }
        }
        redirect(app_url("client/services/{$id}"));
    }

    public function requestCancellation(array $params): void
    {
        $c = Auth::requireClient();
        $id = (int) ($params['id'] ?? 0);
        if (Settings::get('allow_client_cancel', '1') !== '1') {
            flash('error', 'Online cancellation requests are disabled. Please open a support ticket.');
            redirect(app_url("client/services/{$id}"));
        }
        $service = Database::fetchOne(
            'SELECT hs.id, hs.domain, p.name AS product_name FROM hosting_services hs LEFT JOIN products p ON p.id = hs.product_id WHERE hs.id = :id AND hs.client_id = :cid LIMIT 1',
            ['id' => $id, 'cid' => (int) $c['id']]
        );
        if ($service) {
            $type = ($_POST['type'] ?? '') === 'Immediate' ? 'Immediate' : 'End of Billing Period';
            $reason = trim((string) ($_POST['reason'] ?? ''));
            Database::execute(
                'INSERT INTO cancellation_requests (client_id, service_id, type, reason) VALUES (:cid, :sid, :t, :r)',
                ['cid' => (int) $c['id'], 'sid' => $id, 't' => $type, 'r' => $reason]
            );
            MailerService::sendTemplate('Cancellation Request Confirmation', (int) $c['id'], [
                'product_name' => (string) ($service['product_name'] ?: 'Hosting Service'),
                'domain'       => (string) ($service['domain'] ?: '—'),
                'cancel_type'  => $type,
            ]);
            MailerService::sendAdminTemplate('Admin: New Cancellation Request', [
                'service_id'  => (string) $id,
                'domain'      => (string) ($service['domain'] ?: '—'),
                'cancel_type' => $type,
                'reason'      => $reason !== '' ? $reason : 'No reason provided',
            ]);
            flash('success', 'Cancellation request submitted.');
        }
        redirect(app_url("client/services/{$id}"));
    }

    public function domains(): void
    {
        $c = Auth::requireClient();
        $domains = Database::fetchAll('SELECT * FROM domains WHERE client_id = :id ORDER BY id DESC', ['id' => (int) $c['id']]);
        Theme::client('domains', [
            'pageTitle'   => 'My Domains',
            'companyName' => Settings::get('company_name', 'Booston Billing'),
            'domains'     => $domains,
            'success'     => flash('success'),
            'error'       => flash('error'),
        ]);
    }

    public function bulkDomains(): void
    {
        $c = Auth::requireClient();
        $cid = (int) $c['id'];
        $ids = array_values(array_unique(array_filter(array_map('intval', (array) ($_POST['dom_ids'] ?? [])), static fn($v) => $v > 0)));
        $act = (string) ($_POST['bulk_action'] ?? '');
        if (empty($ids) || $act === '') {
            flash('error', 'Select at least one domain and an action.');
            redirect(app_url('client/domains'));
        }
        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        $rows = Database::fetchAll("SELECT * FROM domains WHERE client_id = ? AND id IN ({$placeholders})", array_merge([$cid], $ids));
        $done = 0;

        foreach ($rows as $dom) {
            if ($act === 'lock' || $act === 'unlock') {
                $lk = $act === 'lock';
                ModuleLoader::runRegistrarAction($dom, 'SaveRegistrarLock', ['lock' => $lk]);
                Database::execute('UPDATE domains SET registrar_lock = :lk WHERE id = :id', ['lk' => $lk ? 1 : 0, 'id' => (int) $dom['id']]);
                $done++;
            } elseif ($act === 'autorenew_on' || $act === 'autorenew_off') {
                Database::execute('UPDATE domains SET do_not_renew = :dnr WHERE id = :id', ['dnr' => $act === 'autorenew_off' ? 1 : 0, 'id' => (int) $dom['id']]);
                $done++;
            } elseif ($act === 'nameservers') {
                $ns1 = trim((string) ($_POST['ns1'] ?? ''));
                $ns2 = trim((string) ($_POST['ns2'] ?? ''));
                if ($ns1 !== '' && $ns2 !== '') {
                    ModuleLoader::runRegistrarAction($dom, 'SaveNameservers', ['ns1' => $ns1, 'ns2' => $ns2, 'ns3' => '', 'ns4' => '']);
                    Database::execute('UPDATE domains SET ns1 = :n1, ns2 = :n2 WHERE id = :id', ['n1' => $ns1, 'n2' => $ns2, 'id' => (int) $dom['id']]);
                    $done++;
                }
            }
        }
        flash($done > 0 ? 'success' : 'error', $done > 0 ? "Updated {$done} domain(s) successfully." : 'No domains were updated (check nameserver inputs).');
        redirect(app_url('client/domains'));
    }

    public function showDomain(array $params): void
    {
        $c = Auth::requireClient();
        $id = (int) ($params['id'] ?? 0);
        $domain = Database::fetchOne('SELECT * FROM domains WHERE id = :id AND client_id = :cid LIMIT 1', ['id' => $id, 'cid' => (int) $c['id']]);
        if (!$domain) {
            redirect(app_url('client/domains'));
        }
        $regSlug = preg_replace('/[^a-z0-9_]/i', '', (string) ($domain['registrar'] ?: 'manual')) ?: 'manual';
        $caps    = ModuleLoader::registrarCapabilities($regSlug);
        $allowClientWhois = Settings::get('allow_client_whois_edit', '0') === '1';
        if (!$allowClientWhois) {
            $caps['ContactDetails'] = false;
        }
        $tab = (string) ($_GET['tab'] ?? 'nameservers');
        if ($tab === 'contacts' && !$allowClientWhois) {
            $tab = 'nameservers';
        }

        $domCacheKey = 'dom_live:' . $id;
        $cachedMeta = !isset($_GET['refresh']) ? Cache::get($domCacheKey, null) : null;
        if (is_array($cachedMeta) && isset($cachedMeta['ns'], $cachedMeta['lock'])) {
            $nsRes   = $cachedMeta['ns'];
            $lockRes = $cachedMeta['lock'];
        } else {
            $nsRes   = ModuleLoader::runRegistrarAction($domain, 'GetNameservers');
            $lockRes = ModuleLoader::runRegistrarAction($domain, 'GetRegistrarLock');
            Cache::set($domCacheKey, ['ns' => $nsRes, 'lock' => $lockRes], 90);
        }
        $eppRes  = isset($_GET['epp']) ? ModuleLoader::runRegistrarAction($domain, 'GetEPPCode') : null;

        $defaultNs = array_values(array_filter([
            trim(Settings::get('default_ns1', '')),
            trim(Settings::get('default_ns2', '')),
            trim(Settings::get('default_ns3', '')),
            trim(Settings::get('default_ns4', '')),
        ]));
        if ($regSlug === 'namecheap' && empty($defaultNs)) {
            $defaultNs = ['dns1.registrar-servers.com', 'dns2.registrar-servers.com'];
        }

        $dnsRecords = [];
        $dnsError = '';
        if ($tab === 'dns' && !empty($caps['DNSManagement'])) {
            $dnsRes = ModuleLoader::runRegistrarAction($domain, 'GetDNS');
            if (!empty($dnsRes['ok']) && is_array($dnsRes['data'])) {
                $dnsRecords = array_values(array_filter($dnsRes['data'], 'is_array'));
            } elseif (!empty($dnsRes['error'])) {
                $dnsError = (string) $dnsRes['error'];
            }
        }

        $emailForwarders = [];
        $emailError = '';
        if ($tab === 'email' && !empty($caps['EmailForwarding'])) {
            $emRes = ModuleLoader::runRegistrarAction($domain, 'GetEmailForwarding');
            if (!empty($emRes['ok']) && is_array($emRes['data'])) {
                $emailForwarders = array_values(array_filter($emRes['data'], 'is_array'));
            } elseif (!empty($emRes['error'])) {
                $emailError = (string) $emRes['error'];
            }
        }

        $contactDetails = [];
        $contactError = '';
        if ($tab === 'contacts' && !empty($caps['ContactDetails'])) {
            $ctRes = ModuleLoader::runRegistrarAction($domain, 'GetContactDetails');
            if (!empty($ctRes['ok']) && is_array($ctRes['data'])) {
                $contactDetails = $ctRes['data'];
            } elseif (!empty($ctRes['error'])) {
                $contactError = (string) $ctRes['error'];
            }
        }

        Theme::client('domain_view', [
            'pageTitle'       => $domain['domain'],
            'companyName'     => Settings::get('company_name', 'Booston Billing'),
            'domain'          => $domain,
            'caps'            => $caps,
            'activeTab'       => $tab,
            'defaultNs'       => $defaultNs,
            'nameservers'     => is_array($nsRes['data'] ?? null) ? $nsRes['data'] : [],
            'locked'          => (bool) ($lockRes['data']['locked'] ?? $domain['registrar_lock']),
            'eppCode'         => $eppRes['data']['eppcode'] ?? null,
            'eppError'        => $eppRes['error'] ?? null,
            'dnsRecords'      => $dnsRecords,
            'dnsError'        => $dnsError,
            'emailForwarders' => $emailForwarders,
            'emailError'      => $emailError,
            'contactDetails'  => $contactDetails,
            'contactError'    => $contactError,
            'success'         => flash('success'),
            'error'           => flash('error'),
        ]);
    }

    public function updateDomain(array $params): void
    {
        $c = Auth::requireClient();
        $id = (int) ($params['id'] ?? 0);
        $domain = Database::fetchOne('SELECT * FROM domains WHERE id = :id AND client_id = :cid LIMIT 1', ['id' => $id, 'cid' => (int) $c['id']]);
        if (!$domain) {
            redirect(app_url('client/domains'));
        }
        $regSlug = preg_replace('/[^a-z0-9_]/i', '', (string) ($domain['registrar'] ?: 'manual')) ?: 'manual';
        $act = (string) ($_POST['action'] ?? '');
        $tab = preg_replace('/[^a-z0-9_]/i', '', (string) ($_POST['tab'] ?? 'nameservers')) ?: 'nameservers';
        Cache::forget('dom_live:' . $id);

        if ($act === 'save_ns') {
            $nsMode = (string) ($_POST['ns_mode'] ?? 'custom');
            if ($nsMode === 'default') {
                $ns = [
                    'ns1' => trim(Settings::get('default_ns1', $regSlug === 'namecheap' ? 'dns1.registrar-servers.com' : '')),
                    'ns2' => trim(Settings::get('default_ns2', $regSlug === 'namecheap' ? 'dns2.registrar-servers.com' : '')),
                    'ns3' => trim(Settings::get('default_ns3', '')),
                    'ns4' => trim(Settings::get('default_ns4', '')),
                    'ns5' => '',
                ];
                if ($regSlug === 'namecheap') {
                    $ns['ns1'] = 'dns1.registrar-servers.com';
                    $ns['ns2'] = 'dns2.registrar-servers.com';
                    $ns['ns3'] = '';
                    $ns['ns4'] = '';
                }
            } else {
                $ns = [
                    'ns1' => trim((string) ($_POST['ns1'] ?? '')),
                    'ns2' => trim((string) ($_POST['ns2'] ?? '')),
                    'ns3' => trim((string) ($_POST['ns3'] ?? '')),
                    'ns4' => trim((string) ($_POST['ns4'] ?? '')),
                    'ns5' => trim((string) ($_POST['ns5'] ?? '')),
                ];
            }
            $res = ModuleLoader::runRegistrarAction($domain, 'SaveNameservers', $ns);
            if ($res['ok']) {
                Database::execute('UPDATE domains SET ns1=:n1, ns2=:n2, ns3=:n3, ns4=:n4 WHERE id=:id', ['n1' => $ns['ns1'], 'n2' => $ns['ns2'], 'n3' => $ns['ns3'], 'n4' => $ns['ns4'], 'id' => $id]);
                flash('success', 'Nameservers updated via ' . ucfirst($regSlug) . '.');
            } else {
                flash('error', $res['error'] ?: 'Failed to update nameservers.');
            }
        } elseif ($act === 'toggle_lock') {
            $newLock = !empty($domain['registrar_lock']) ? 0 : 1;
            $res = ModuleLoader::runRegistrarAction($domain, 'SaveRegistrarLock', ['lock' => (bool) $newLock]);
            if ($res['ok']) {
                Database::execute('UPDATE domains SET registrar_lock = :l WHERE id = :id', ['l' => $newLock, 'id' => $id]);
                flash('success', $newLock ? 'Registrar Lock enabled.' : 'Registrar Lock disabled.');
            } else {
                flash('error', $res['error'] ?: 'Failed to update Registrar Lock.');
            }
        } elseif ($act === 'toggle_renew') {
            $dnr = !empty($domain['do_not_renew']) ? 0 : 1;
            Database::execute('UPDATE domains SET do_not_renew = :d WHERE id = :id', ['d' => $dnr, 'id' => $id]);
            flash('success', $dnr ? 'Auto-renew disabled.' : 'Auto-renew enabled.');
        } elseif ($act === 'register_ns') {
            $tab = 'privatens';
            $host = strtolower(trim((string) ($_POST['ns_host'] ?? '')));
            $ip   = trim((string) ($_POST['ns_ip'] ?? ''));
            $fqdn = str_contains($host, '.') ? $host : ($host . '.' . $domain['domain']);
            if ($host === '' || !filter_var($ip, FILTER_VALIDATE_IP)) {
                flash('error', 'Valid nameserver prefix/hostname and IP address are required.');
            } else {
                $res = ModuleLoader::runRegistrarAction($domain, 'RegisterNameserver', ['nameserver' => $fqdn, 'ipaddress' => $ip]);
                flash($res['ok'] ? 'success' : 'error', $res['ok'] ? "Private nameserver {$fqdn} ({$ip}) registered." : ($res['error'] ?: 'Failed to register private nameserver.'));
            }
        } elseif ($act === 'modify_ns') {
            $tab = 'privatens';
            $host  = strtolower(trim((string) ($_POST['ns_host'] ?? '')));
            $oldIp = trim((string) ($_POST['current_ip'] ?? ''));
            $newIp = trim((string) ($_POST['new_ip'] ?? ''));
            $fqdn  = str_contains($host, '.') ? $host : ($host . '.' . $domain['domain']);
            if ($host === '' || !filter_var($oldIp, FILTER_VALIDATE_IP) || !filter_var($newIp, FILTER_VALIDATE_IP)) {
                flash('error', 'Valid nameserver, current IP, and new IP address are required.');
            } else {
                $res = ModuleLoader::runRegistrarAction($domain, 'ModifyNameserver', ['nameserver' => $fqdn, 'currentipaddress' => $oldIp, 'newipaddress' => $newIp]);
                flash($res['ok'] ? 'success' : 'error', $res['ok'] ? "Private nameserver {$fqdn} updated to {$newIp}." : ($res['error'] ?: 'Failed to modify private nameserver.'));
            }
        } elseif ($act === 'delete_ns') {
            $tab = 'privatens';
            $host = strtolower(trim((string) ($_POST['ns_host'] ?? '')));
            $fqdn = str_contains($host, '.') ? $host : ($host . '.' . $domain['domain']);
            if ($host === '') {
                flash('error', 'Nameserver hostname is required.');
            } else {
                $res = ModuleLoader::runRegistrarAction($domain, 'DeleteNameserver', ['nameserver' => $fqdn]);
                flash($res['ok'] ? 'success' : 'error', $res['ok'] ? "Private nameserver {$fqdn} deleted." : ($res['error'] ?: 'Failed to delete private nameserver.'));
            }
        } elseif ($act === 'save_dns') {
            $tab = 'dns';
            $hosts = (array) ($_POST['dns_host'] ?? []);
            $types = (array) ($_POST['dns_type'] ?? []);
            $addrs = (array) ($_POST['dns_addr'] ?? []);
            $prios = (array) ($_POST['dns_prio'] ?? []);
            $records = [];
            foreach ($hosts as $i => $h) {
                $hn = trim((string) $h);
                $tp = strtoupper(trim((string) ($types[$i] ?? 'A')));
                $ad = trim((string) ($addrs[$i] ?? ''));
                $pr = trim((string) ($prios[$i] ?? ''));
                if ($hn !== '' && $ad !== '') {
                    $records[] = ['hostname' => $hn, 'type' => $tp, 'address' => $ad, 'priority' => $pr !== '' ? (int) $pr : 10];
                }
            }
            $res = ModuleLoader::runRegistrarAction($domain, 'SaveDNS', ['dnsrecords' => $records]);
            flash($res['ok'] ? 'success' : 'error', $res['ok'] ? 'DNS host records saved.' : ($res['error'] ?: 'Failed to save DNS records.'));
        } elseif ($act === 'save_email') {
            $tab = 'email';
            $prefixes = array_values(array_map('trim', (array) ($_POST['prefix'] ?? [])));
            $targets  = array_values(array_map('trim', (array) ($_POST['forwardto'] ?? [])));
            $res = ModuleLoader::runRegistrarAction($domain, 'SaveEmailForwarding', ['prefix' => $prefixes, 'forwardto' => $targets]);
            flash($res['ok'] ? 'success' : 'error', $res['ok'] ? 'Email forwarding rules updated.' : ($res['error'] ?: 'Failed to save email forwarding.'));
        } elseif ($act === 'save_contacts') {
            if (Settings::get('allow_client_whois_edit', '0') !== '1') {
                flash('error', 'WHOIS contact editing is disabled by administrator policy (prevents accidental ICANN verification lock).');
                redirect(app_url("client/domains/{$id}?tab=nameservers"));
            }
            $tab = 'contacts';
            $postedContacts = is_array($_POST['contactdetails'] ?? null) ? $_POST['contactdetails'] : [];
            $res = ModuleLoader::runRegistrarAction($domain, 'SaveContactDetails', ['contactdetails' => $postedContacts]);
            flash($res['ok'] ? 'success' : 'error', $res['ok'] ? 'WHOIS contact details saved. Check registrant email for any ICANN verification confirmation link.' : ($res['error'] ?: 'Failed to save WHOIS contact details.'));
        } elseif ($act === 'toggle_idprotect' && !empty($domain['id_protection'])) {
            $tab = 'nameservers';
            if (!empty(ModuleLoader::registrarCapabilities($regSlug)['IDProtectToggle'])) {
                $curVal = !empty($domain['id_protection']) ? 1 : 0;
                $res = ModuleLoader::runRegistrarAction($domain, 'IDProtectToggle', ['protectenable' => (bool) $curVal]);
                flash($res['ok'] ? 'success' : 'error', $res['ok'] ? 'WHOIS ID Protection synced with registrar.' : ($res['error'] ?: 'ID Protection sync failed.'));
            }
        }
        redirect(app_url("client/domains/{$id}?tab=" . urlencode($tab)));
    }

    public function invoices(): void
    {
        $c = Auth::requireClient();
        $invoices = Database::fetchAll('SELECT * FROM invoices WHERE client_id = :id ORDER BY id DESC', ['id' => (int) $c['id']]);
        Theme::client('invoices', [
            'pageTitle'   => 'My Invoices',
            'companyName' => Settings::get('company_name', 'Booston Billing'),
            'invoices'    => $invoices,
        ]);
    }

    public function showInvoice(array $params): void
    {
        $c = Auth::requireClient();
        $id = (int) ($params['id'] ?? 0);
        $invoice = Database::fetchOne('SELECT * FROM invoices WHERE id = :id AND client_id = :cid LIMIT 1', ['id' => $id, 'cid' => (int) $c['id']]);
        if (!$invoice) {
            redirect(app_url('client/invoices'));
        }
        $items = Database::fetchAll('SELECT * FROM invoice_items WHERE invoice_id = :id ORDER BY id ASC', ['id' => $id]);
        $activeGateways = Database::fetchAll("SELECT module_name FROM module_configs WHERE module_type = 'gateway' AND setting_key = 'active' AND setting_value = '1' ORDER BY module_name ASC");
        if (empty($activeGateways)) {
            $activeGateways = [['module_name' => 'banktransfer']];
        }
        Theme::client('invoice_view', [
            'pageTitle'    => 'Invoice #' . ($invoice['invoice_num'] ?: $id),
            'companyName'  => Settings::get('company_name', 'Booston Billing'),
            'invoice'      => $invoice,
            'items'        => $items,
            'gateways'     => $activeGateways,
            'clientCredit' => (float) ($c['credit'] ?? 0),
            'success'      => flash('success'),
            'error'        => flash('error'),
        ]);
    }

    public function applyCredit(array $params): void
    {
        $c = Auth::requireClient();
        $id = (int) ($params['id'] ?? 0);
        $reqAmt = (float) ($_POST['credit_amount'] ?? 0);

        $becamePaid = false;
        $appliedAmt = 0.0;
        $errMsg = null;

        Database::transaction(static function () use ($c, $id, $reqAmt, &$becamePaid, &$appliedAmt, &$errMsg): void {
            $cl = Database::fetchOne('SELECT id, credit FROM clients WHERE id = :id FOR UPDATE', ['id' => (int) $c['id']]);
            $inv = Database::fetchOne('SELECT * FROM invoices WHERE id = :id AND client_id = :cid FOR UPDATE', ['id' => $id, 'cid' => (int) $c['id']]);
            if (!$cl || !$inv) {
                $errMsg = 'Invoice not found.';
                return;
            }
            if (!in_array($inv['status'], ['Unpaid', 'Overdue'], true)) {
                $errMsg = 'Credit can only be applied to unpaid invoices.';
                return;
            }
            $avail = (float) $cl['credit'];
            $due   = (float) $inv['total'];
            if ($avail <= 0 || $due <= 0) {
                $errMsg = 'No available credit or zero balance due.';
                return;
            }
            $appliedAmt = $reqAmt > 0 ? min($avail, $due, round($reqAmt, 2)) : min($avail, $due);
            if ($appliedAmt <= 0) {
                $errMsg = 'Invalid credit amount.';
                return;
            }
            $newTotal = max(0.0, round($due - $appliedAmt, 2));
            $becamePaid = $newTotal <= 0;

            Database::execute('UPDATE clients SET credit = ROUND(credit - :a, 2) WHERE id = :id', ['a' => $appliedAmt, 'id' => (int) $c['id']]);
            Database::execute(
                'UPDATE invoices SET credit = ROUND(credit + :a, 2), total = :t' . ($becamePaid ? ', status = "Paid", date_paid = NOW(), payment_method = "credit"' : '') . ' WHERE id = :id',
                ['a' => $appliedAmt, 't' => $newTotal, 'id' => $id]
            );
            Database::execute(
                'INSERT INTO transactions (client_id, invoice_id, gateway, trans_id, description, amount_in, fees, date)
                 VALUES (:cid, :iid, "credit", :tid, :d, :amt, 0, NOW())',
                [
                    'cid' => (int) $c['id'],
                    'iid' => $id,
                    'tid' => 'CRD-' . $id . '-' . time(),
                    'd'   => 'Credit Applied to Invoice #' . ($inv['invoice_num'] ?: $id),
                    'amt' => $appliedAmt,
                ]
            );
        });

        if ($errMsg !== null) {
            flash('error', $errMsg);
            redirect(app_url("client/invoices/{$id}"));
        }
        if ($becamePaid) {
            ProvisioningService::provisionPaidInvoice($id);
            $inv = Database::fetchOne('SELECT invoice_num FROM invoices WHERE id = :id LIMIT 1', ['id' => $id]);
            MailerService::sendTemplate('Invoice Payment Confirmation', (int) $c['id'], [
                'invoice_num' => (string) ($inv['invoice_num'] ?? ('INV-' . $id)),
                'amount'      => format_currency($appliedAmt),
                'gateway'     => 'Account Credit',
                'trans_id'    => 'CRD-' . $id,
            ]);
            flash('success', 'Account credit applied — invoice is now Paid!');
        } else {
            flash('success', format_currency($appliedAmt) . ' account credit applied to this invoice.');
        }
        redirect(app_url("client/invoices/{$id}"));
    }

    public function printInvoice(array $params): void
    {
        $c = Auth::requireClient();
        $id = (int) ($params['id'] ?? 0);
        $invoice = Database::fetchOne(
            'SELECT i.*, c.first_name, c.last_name, c.company_name, c.email, c.address1, c.city, c.postcode, c.country
             FROM invoices i LEFT JOIN clients c ON c.id = i.client_id
             WHERE i.id = :id AND i.client_id = :cid LIMIT 1',
            ['id' => $id, 'cid' => (int) $c['id']]
        );
        if (!$invoice) {
            redirect(app_url('client/invoices'));
        }
        $items = Database::fetchAll('SELECT * FROM invoice_items WHERE invoice_id = :id ORDER BY id ASC', ['id' => $id]);
        $transactions = Database::fetchAll('SELECT * FROM transactions WHERE invoice_id = :id ORDER BY id DESC', ['id' => $id]);
        $companyName = Settings::get('company_name', 'Booston Billing');
        $companyEmail = Settings::get('system_email', '');
        $backUrl = app_url("client/invoices/{$id}");
        require base_path('templates/shared/invoice_print.php');
    }

    public function addFunds(): void
    {
        $c = Auth::requireClient();
        if (Settings::get('credit_enabled', '1') !== '1') {
            flash('error', 'Account credit deposits are currently disabled.');
            redirect(app_url('client'));
        }
        $minDep = max(0.01, (float) Settings::get('credit_min_deposit', '1.00'));
        $maxDep = max($minDep, (float) Settings::get('credit_max_deposit', '5000.00'));
        $maxBal = max(0.0, (float) Settings::get('credit_max_balance', '10000.00'));
        $clientRow = Database::fetchOne('SELECT credit FROM clients WHERE id = :id LIMIT 1', ['id' => (int) $c['id']]);
        $currentBal = (float) ($clientRow['credit'] ?? 0);

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (Settings::get('credit_require_active_order', '0') === '1') {
                $activeSvc = (int) Database::fetchColumn(
                    "SELECT COUNT(*) FROM hosting_services WHERE client_id = :cid AND status = 'Active'",
                    ['cid' => (int) $c['id']]
                );
                if ($activeSvc < 1) {
                    flash('error', 'An active service or domain order is required before adding funds.');
                    redirect(app_url('client/add-funds'));
                }
            }
            $amt = (float) ($_POST['amount'] ?? 0);
            $gw  = preg_replace('/[^a-z0-9_]/i', '', (string) ($_POST['gateway'] ?? 'banktransfer'));
            if ($amt < $minDep || $amt > $maxDep) {
                flash('error', 'Deposit amount must be between ' . format_currency($minDep) . ' and ' . format_currency($maxDep) . '.');
                redirect(app_url('client/add-funds'));
            }
            if ($maxBal > 0 && ($currentBal + $amt) > $maxBal) {
                flash('error', 'Deposit would exceed maximum allowed credit balance (' . format_currency($maxBal) . ').');
                redirect(app_url('client/add-funds'));
            }
            $invId = Database::transaction(static function () use ($c, $amt, $gw): int {
                Database::execute(
                    'INSERT INTO invoices (client_id, date_created, due_date, subtotal, total, payment_method, status) VALUES (:cid, CURDATE(), CURDATE(), :s, :t, :pm, "Unpaid")',
                    ['cid' => (int) $c['id'], 's' => $amt, 't' => $amt, 'pm' => $gw]
                );
                $id = (int) Database::lastInsertId();
                $num = 'INV-' . str_pad((string) $id, 5, '0', STR_PAD_LEFT);
                Database::execute('UPDATE invoices SET invoice_num = :n WHERE id = :id', ['n' => $num, 'id' => $id]);
                Database::execute(
                    'INSERT INTO invoice_items (invoice_id, client_id, rel_type, description, amount) VALUES (:iid, :cid, "AddFunds", "Account Credit Deposit", :amt)',
                    ['iid' => $id, 'cid' => (int) $c['id'], 'amt' => $amt]
                );
                return $id;
            });
            redirect(app_url("client/invoices/{$invId}"));
        }
        $activeGwRows = Database::fetchAll("SELECT module_name FROM module_configs WHERE module_type = 'gateway' AND setting_key = 'active' AND setting_value = '1' ORDER BY module_name ASC");
        $activeGwList = !empty($activeGwRows) ? array_column($activeGwRows, 'module_name') : ['banktransfer'];
        Theme::client('add_funds', [
            'pageTitle'   => 'Add Funds',
            'companyName' => Settings::get('company_name', 'Booston Billing'),
            'credit'      => $currentBal,
            'gateways'    => $activeGwList,
            'error'       => flash('error'),
        ]);
    }

    public function quotes(): void
    {
        $c = Auth::requireClient();
        $quotes = Database::fetchAll('SELECT * FROM quotes WHERE client_id = :id ORDER BY id DESC', ['id' => (int) $c['id']]);
        Theme::client('quotes', [
            'pageTitle'   => 'My Quotes',
            'companyName' => Settings::get('company_name', 'Booston Billing'),
            'quotes'      => $quotes,
            'success'     => flash('success'),
            'error'       => flash('error'),
        ]);
    }

    public function printQuote(array $params): void
    {
        $c = Auth::requireClient();
        $qid = (int) ($params['id'] ?? 0);
        $q = Database::fetchOne('SELECT * FROM quotes WHERE id = :id AND client_id = :cid LIMIT 1', ['id' => $qid, 'cid' => (int) $c['id']]);
        if (!$q) {
            redirect(app_url('client/quotes'));
        }
        $co = Settings::get('company_name', 'Booston Billing');
        $logoUrl = brand_logo_url('invoice');
        echo '<!doctype html><html><head><meta charset="utf-8"><title>Quote #' . (int) $q['id'] . '</title>'
            . '<style>body{font-family:Inter,Arial,sans-serif;color:#1e293b;margin:32px;background:#fff} .box{max-width:740px;margin:0 auto;border:1px solid #cbd5e1;border-radius:8px;padding:28px} @media print{.no-print{display:none!important} body{margin:0} .box{border:none}}</style>'
            . '</head><body><div class="box">'
            . '<div style="display:flex;justify-content:space-between;align-items:center;border-bottom:2px solid #0f2c59;padding-bottom:14px;margin-bottom:18px;">'
            . '<div>' . ($logoUrl !== '' ? '<img src="' . e($logoUrl) . '" style="max-height:42px;">' : '<strong style="font-size:20px;color:#0f2c59;">' . e($co) . '</strong>') . '</div>'
            . '<div style="text-align:right;"><div style="font-size:18px;font-weight:700;color:#0f2c59;">QUOTE #' . (int) $q['id'] . '</div><div style="font-size:12px;color:#64748b;">Stage: ' . e($q['stage']) . ' &bull; Valid Until: ' . e(substr((string) ($q['valid_until'] ?? 'N/A'), 0, 10)) . '</div></div>'
            . '</div>'
            . '<div style="margin-bottom:14px;"><strong>Prepared For:</strong> ' . e(trim($c['first_name'] . ' ' . $c['last_name']) . ' (' . $c['email'] . ')') . '</div>'
            . '<h3 style="margin:0 0 8px;">' . e($q['subject']) . '</h3>'
            . '<div style="white-space:pre-wrap;line-height:1.6;padding:12px;background:#f8fafc;border:1px solid #e2e8f0;border-radius:6px;">' . e((string) ($q['proposal'] ?? '')) . '</div>'
            . '<div style="margin-top:18px;text-align:right;font-size:18px;font-weight:700;">Total: ' . e(format_currency($q['total'])) . '</div>'
            . '<div class="no-print" style="margin-top:20px;text-align:right;"><button onclick="window.print()" style="background:#1858a8;color:#fff;border:none;padding:8px 16px;border-radius:6px;cursor:pointer;">Print / Save as PDF</button></div>'
            . '</div></body></html>';
    }

    public function acceptQuote(array $params): void
    {
        $c = Auth::requireClient();
        if (!\App\Core\Csrf::verify()) {
            flash('error', 'Invalid CSRF token.');
            redirect(app_url('client/quotes'));
        }
        $qid = (int) ($params['id'] ?? 0);
        $cid = (int) $c['id'];
        $q = Database::fetchOne('SELECT * FROM quotes WHERE id = :id AND client_id = :cid LIMIT 1', ['id' => $qid, 'cid' => $cid]);
        if (!$q || !in_array($q['stage'], ['Draft', 'Delivered', 'On Hold'], true)) {
            flash('error', 'Quote cannot be accepted.');
            redirect(app_url('client/quotes'));
        }

        $amt = max(0.0, (float) ($q['total'] ?? 0));
        $dueDays = max(0, (int) Settings::get('invoice_due_days', '7'));
        $invId = Database::transaction(static function () use ($cid, $qid, $q, $amt, $dueDays): int {
            Database::execute(
                'INSERT INTO invoices (client_id, date_created, due_date, subtotal, total, payment_method, status)
                 VALUES (:cid, CURDATE(), DATE_ADD(CURDATE(), INTERVAL :due DAY), :sub, :tot, "banktransfer", :st)',
                ['cid' => $cid, 'due' => $dueDays, 'sub' => $amt, 'tot' => $amt, 'st' => $amt <= 0 ? 'Paid' : 'Unpaid']
            );
            $id = (int) Database::lastInsertId();
            $invNum = 'INV-' . str_pad((string) $id, 5, '0', STR_PAD_LEFT);
            Database::execute('UPDATE invoices SET invoice_num = :n WHERE id = :id', ['n' => $invNum, 'id' => $id]);
            Database::execute(
                'INSERT INTO invoice_items (invoice_id, client_id, rel_type, rel_id, description, amount, taxed)
                 VALUES (:iid, :cid, "Quote", :qid, :desc, :amt, 0)',
                ['iid' => $id, 'cid' => $cid, 'qid' => $qid, 'desc' => 'Quote #' . $qid . ': ' . $q['subject'], 'amt' => $amt]
            );
            Database::execute("UPDATE quotes SET stage = 'Accepted' WHERE id = :id", ['id' => $qid]);
            return $id;
        });

        $invNum = 'INV-' . str_pad((string) $invId, 5, '0', STR_PAD_LEFT);
        MailerService::sendTemplate('Quote Accepted', $cid, [
            'quote_id'    => (string) $qid,
            'subject'     => (string) $q['subject'],
            'invoice_num' => $invNum,
            'total'       => format_currency($amt),
            'invoice_url' => app_url("client/invoices/{$invId}"),
        ]);
        flash('success', "Quote #{$qid} accepted and invoice #{$invNum} created.");
        redirect(app_url("client/invoices/{$invId}"));
    }

    public function transactions(): void
    {
        $c = Auth::requireClient();
        $txs = Database::fetchAll('SELECT * FROM transactions WHERE client_id = :id ORDER BY id DESC', ['id' => (int) $c['id']]);
        Theme::client('transactions', ['pageTitle' => 'Transaction History', 'companyName' => Settings::get('company_name', 'Booston Billing'), 'transactions' => $txs]);
    }

    public function affiliates(): void
    {
        $c = Auth::requireClient();
        if (Settings::get('affiliate_enabled', '1') !== '1') {
            flash('error', 'Affiliate program is currently disabled.');
            redirect(app_url('client'));
        }
        $cid = (int) $c['id'];
        \App\Services\AffiliateService::maturePendingCommissions();
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $act = (string) ($_POST['action'] ?? 'activate');
            if ($act === 'withdraw') {
                $amt = (float) ($_POST['amount'] ?? 0);
                $det = trim((string) ($_POST['payment_details'] ?? ''));
                $res = \App\Services\AffiliateService::requestWithdrawal($cid, $amt, $det);
                flash($res['ok'] ? 'success' : 'error', (string) ($res['message'] ?? $res['error'] ?? 'Request failed.'));
            } else {
                $exists = Database::fetchColumn('SELECT id FROM affiliates WHERE client_id = :cid LIMIT 1', ['cid' => $cid]);
                if (!$exists) {
                    $bonus = max(0.0, (float) Settings::get('affiliate_bonus_deposit', '0'));
                    Database::execute('INSERT INTO affiliates (client_id, balance) VALUES (:cid, :bal)', ['cid' => $cid, 'bal' => $bonus]);
                }
                flash('success', 'Affiliate account activated!');
            }
            redirect(app_url('client/affiliates'));
        }
        $aff = Database::fetchOne('SELECT * FROM affiliates WHERE client_id = :cid LIMIT 1', ['cid' => $cid]);
        $referrals = [];
        $withdrawals = [];
        $pendingMaturation = 0.0;
        if ($aff) {
            $aid = (int) $aff['id'];
            $referrals = Database::fetchAll(
                'SELECT ar.*, c.first_name, c.last_name, hs.domain, p.name AS product_name
                 FROM affiliate_referrals ar
                 LEFT JOIN clients c ON c.id = ar.client_id
                 LEFT JOIN hosting_services hs ON hs.id = ar.service_id
                 LEFT JOIN products p ON p.id = hs.product_id
                 WHERE ar.affiliate_id = :aid ORDER BY ar.id DESC LIMIT 50',
                ['aid' => $aid]
            );
            $withdrawals = Database::fetchAll(
                'SELECT * FROM affiliate_withdrawals WHERE affiliate_id = :aid ORDER BY id DESC LIMIT 30',
                ['aid' => $aid]
            );
            $pendingMaturation = (float) Database::fetchColumn(
                "SELECT COALESCE(SUM(commission), 0) FROM affiliate_referrals WHERE affiliate_id = :aid AND status = 'Pending'",
                ['aid' => $aid]
            );
        }
        Theme::client('affiliates', [
            'pageTitle'         => 'Affiliates',
            'companyName'       => Settings::get('company_name', 'Booston Billing'),
            'affiliate'         => $aff,
            'referrals'         => $referrals,
            'withdrawals'       => $withdrawals,
            'pendingMaturation' => $pendingMaturation,
            'minPayout'         => max(1.0, (float) Settings::get('affiliate_min_payout', '10.00')),
            'commPct'           => (float) Settings::get('affiliate_commission_pct', '10'),
            'refUrl'            => app_url('cart?aff=' . $cid),
            'success'           => flash('success'),
            'error'             => flash('error'),
        ]);
    }

    public function contacts(): void
    {
        $c = Auth::requireClient();
        if (Settings::get('allow_client_contacts', '1') !== '1') {
            redirect(app_url('client/profile'));
        }
        $cid = (int) $c['id'];
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $fn = trim((string) ($_POST['first_name'] ?? ''));
            $em = trim((string) ($_POST['email'] ?? ''));
            if ($fn !== '' && filter_var($em, FILTER_VALIDATE_EMAIL)) {
                Database::execute(
                    'INSERT INTO client_contacts (client_id, first_name, last_name, email, phone) VALUES (:cid, :fn, :ln, :em, :ph)',
                    ['cid' => $cid, 'fn' => $fn, 'ln' => trim((string) ($_POST['last_name'] ?? '')), 'em' => $em, 'ph' => trim((string) ($_POST['phone'] ?? ''))]
                );
                flash('success', 'Contact added.');
            }
            redirect(app_url('client/contacts'));
        }
        $contacts = Database::fetchAll('SELECT * FROM client_contacts WHERE client_id = :cid ORDER BY id DESC', ['cid' => $cid]);
        Theme::client('contacts', ['pageTitle' => 'Contacts / Sub-Users', 'companyName' => Settings::get('company_name', 'Booston Billing'), 'contacts' => $contacts, 'success' => flash('success')]);
    }

    public function security(): void
    {
        $c = Auth::requireClient();
        $cid = (int) $c['id'];
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $act = (string) ($_POST['action'] ?? '');
            if ($act === 'change_password') {
                $cur = (string) ($_POST['current_password'] ?? '');
                $new = (string) ($_POST['new_password'] ?? '');
                $row = Database::fetchOne('SELECT password_hash FROM clients WHERE id = :id LIMIT 1', ['id' => $cid]);
                if (!$row || !Auth::verifyPassword($cur, (string) $row['password_hash'])) {
                    flash('error', 'Current password is incorrect.');
                } elseif (strlen($new) < 8) {
                    flash('error', 'New password must be at least 8 characters.');
                } else {
                    Database::execute('UPDATE clients SET password_hash = :p WHERE id = :id', ['p' => Auth::hashPassword($new), 'id' => $cid]);
                    flash('success', 'Password changed successfully.');
                }
            } elseif ($act === 'enable_2fa') {
                $sec  = trim((string) ($_POST['secret'] ?? ''));
                $code = trim((string) ($_POST['code'] ?? ''));
                if ($sec !== '' && Totp::verify($sec, $code)) {
                    $enc = (defined('APP_KEY') && APP_KEY !== '') ? Crypto::encrypt($sec, APP_KEY) : $sec;
                    Database::execute('UPDATE clients SET two_factor_secret = :s WHERE id = :id', ['s' => $enc, 'id' => $cid]);
                    flash('success', 'Two-Factor Authentication enabled!');
                } else {
                    flash('error', 'Invalid 6-digit code.');
                }
            } elseif ($act === 'disable_2fa') {
                Database::execute('UPDATE clients SET two_factor_secret = NULL WHERE id = :id', ['id' => $cid]);
                flash('success', 'Two-Factor Authentication disabled.');
            }
            redirect(app_url('client/security'));
        }
        $row = Database::fetchOne('SELECT two_factor_secret FROM clients WHERE id = :id LIMIT 1', ['id' => $cid]);
        $has2fa = !empty($row['two_factor_secret']);
        Theme::client('security', [
            'pageTitle'   => 'Security & 2FA',
            'companyName' => Settings::get('company_name', 'Booston Billing'),
            'has2fa'      => $has2fa,
            'newSecret'   => $has2fa ? '' : Totp::generateSecret(),
            'success'     => flash('success'),
            'error'       => flash('error'),
        ]);
    }

    public function emails(): void
    {
        $c = Auth::requireClient();
        $emails = Database::fetchAll('SELECT * FROM email_logs WHERE client_id = :id ORDER BY id DESC LIMIT 50', ['id' => (int) $c['id']]);
        Theme::client('emails', ['pageTitle' => 'Email History', 'companyName' => Settings::get('company_name', 'Booston Billing'), 'emails' => $emails]);
    }

    public function tickets(): void
    {
        $c = Auth::requireClient();
        $whereClosed = Settings::get('show_closed_tickets', '1') === '1' ? '' : " AND t.status != 'Closed'";
        $tickets = Database::fetchAll(
            "SELECT t.*, td.name AS dept_name FROM tickets t LEFT JOIN ticket_departments td ON td.id = t.department_id WHERE t.client_id = :id{$whereClosed} ORDER BY t.last_reply_at DESC",
            ['id' => (int) $c['id']]
        );
        Theme::client('tickets', ['pageTitle' => 'Support Tickets', 'companyName' => Settings::get('company_name', 'Booston Billing'), 'tickets' => $tickets, 'success' => flash('success')]);
    }

    public function showOpenTicket(): void
    {
        Auth::requireClient();
        $depts = Database::fetchAll('SELECT id, name FROM ticket_departments WHERE hidden = 0 ORDER BY sort_order ASC, id ASC');
        $kbSuggestions = Settings::get('kb_suggest_on_ticket', '1') === '1'
            ? Database::fetchAll('SELECT id, title FROM knowledgebase_articles ORDER BY id DESC LIMIT 5')
            : [];
        Theme::client('ticket_open', [
            'pageTitle'     => 'Open Support Ticket',
            'companyName'   => Settings::get('company_name', 'Booston Billing'),
            'depts'         => $depts,
            'kbSuggestions' => $kbSuggestions,
            'error'         => flash('error'),
        ]);
    }

    public function storeTicket(): void
    {
        $c = Auth::requireClient();
        $deptId   = max(1, (int) ($_POST['department_id'] ?? 1));
        $subject  = trim((string) ($_POST['subject'] ?? ''));
        $priority = in_array($_POST['priority'] ?? 'Medium', ['Low', 'Medium', 'High'], true) ? (string) $_POST['priority'] : 'Medium';
        $message  = trim((string) ($_POST['message'] ?? ''));

        if ($subject === '' || $message === '') {
            flash('error', 'Subject and message are required.');
            redirect(app_url('client/tickets/open'));
        }

        $spamRules = Database::fetchAll('SELECT type, content FROM ticket_spam_filters');
        foreach ($spamRules as $sr) {
            $needle = strtolower(trim((string) $sr['content']));
            if ($needle === '') continue;
            $hit = match ($sr['type']) {
                'sender'  => str_contains(strtolower((string) $c['email']), $needle),
                'subject' => str_contains(strtolower($subject), $needle),
                'phrase'  => str_contains(strtolower($subject . ' ' . $message), $needle),
                default   => false,
            };
            if ($hit) {
                Database::execute('INSERT INTO activity_logs (client_id, description, ip_address, created_at) VALUES (:cid, :d, :ip, NOW())', ['cid' => (int) $c['id'], 'd' => "Ticket blocked by spam filter ({$sr['type']})", 'ip' => client_ip()]);
                flash('error', 'Your ticket submission was blocked by spam protection.');
                redirect(app_url('client/tickets/open'));
            }
        }

        $tid = generate_ticket_tid();
        $attBlock = $this->handleTicketAttachments();
        $fullMsg = $message . $attBlock;
        $ticketId = Database::transaction(static function () use ($tid, $deptId, $c, $subject, $priority, $fullMsg): int {
            Database::execute(
                'INSERT INTO tickets (tid, department_id, client_id, name, email, subject, priority, status, last_reply_at)
                 VALUES (:tid, :did, :cid, :name, :email, :sub, :pri, "Open", NOW())',
                ['tid' => $tid, 'did' => $deptId, 'cid' => (int) $c['id'], 'name' => $c['first_name'] . ' ' . $c['last_name'], 'email' => $c['email'], 'sub' => $subject, 'pri' => $priority]
            );
            $id = (int) Database::lastInsertId();
            Database::execute('INSERT INTO ticket_replies (ticket_id, client_id, message) VALUES (:tid, :cid, :msg)', ['tid' => $id, 'cid' => (int) $c['id'], 'msg' => $fullMsg]);
            return $id;
        });

        Cache::forget('admin:dashboard:stats');
        MailerService::sendTemplate('Support Ticket Opened', (int) $c['id'], [
            'tid'     => $tid,
            'subject' => $subject,
        ]);
        flash('success', "Ticket #{$tid} opened.");
        redirect(app_url("client/tickets/{$ticketId}"));
    }

    public function showTicket(array $params): void
    {
        $c = Auth::requireClient();
        $id = (int) ($params['id'] ?? 0);
        $ticket = Database::fetchOne(
            'SELECT t.*, td.name AS dept_name FROM tickets t LEFT JOIN ticket_departments td ON td.id = t.department_id WHERE t.id = :id AND t.client_id = :cid LIMIT 1',
            ['id' => $id, 'cid' => (int) $c['id']]
        );
        if (!$ticket) {
            redirect(app_url('client/tickets'));
        }
        $replies = Database::fetchAll(
            'SELECT tr.*, a.username AS admin_user FROM ticket_replies tr LEFT JOIN admins a ON a.id = tr.admin_id WHERE tr.ticket_id = :id ORDER BY tr.id ASC',
            ['id' => $id]
        );
        Theme::client('ticket_view', ['pageTitle' => "Ticket #{$ticket['tid']}", 'companyName' => Settings::get('company_name', 'Booston Billing'), 'ticket' => $ticket, 'replies' => $replies, 'success' => flash('success')]);
    }

    public function replyTicket(array $params): void
    {
        $c = Auth::requireClient();
        $id = (int) ($params['id'] ?? 0);
        $ticket = Database::fetchOne('SELECT id FROM tickets WHERE id = :id AND client_id = :cid LIMIT 1', ['id' => $id, 'cid' => (int) $c['id']]);
        if (!$ticket) {
            redirect(app_url('client/tickets'));
        }
        $msg = trim((string) ($_POST['message'] ?? ''));
        $attBlock = $this->handleTicketAttachments();
        if ($msg !== '' || $attBlock !== '') {
            $fullMsg = ($msg !== '' ? $msg : 'Attached file(s)') . $attBlock;
            Database::execute('INSERT INTO ticket_replies (ticket_id, client_id, message) VALUES (:tid, :cid, :msg)', ['tid' => $id, 'cid' => (int) $c['id'], 'msg' => $fullMsg]);
            Database::execute('UPDATE tickets SET status = "Customer-Reply", last_reply_at = NOW() WHERE id = :id', ['id' => $id]);
            Cache::forget('admin:dashboard:stats');
            flash('success', 'Reply sent.');
        }
        redirect(app_url("client/tickets/{$id}"));
    }

    private function handleTicketAttachments(): string
    {
        if (empty($_FILES['attachments']) || !is_array($_FILES['attachments']['name'] ?? null)) {
            return '';
        }
        $allowed = ['jpg', 'jpeg', 'png', 'gif', 'webp', 'pdf', 'txt', 'log', 'zip'];
        $dir = base_path('public/uploads/tickets');
        if (!is_dir($dir)) {
            @mkdir($dir, 0755, true);
        }
        $out = '';
        $count = min(3, count($_FILES['attachments']['name']));
        for ($i = 0; $i < $count; $i++) {
            $err  = (int) ($_FILES['attachments']['error'][$i] ?? UPLOAD_ERR_NO_FILE);
            $size = (int) ($_FILES['attachments']['size'][$i] ?? 0);
            $tmp  = (string) ($_FILES['attachments']['tmp_name'][$i] ?? '');
            $orig = basename((string) ($_FILES['attachments']['name'][$i] ?? ''));
            if ($err !== UPLOAD_ERR_OK || $size <= 0 || $size > 5 * 1024 * 1024 || !is_uploaded_file($tmp)) {
                continue;
            }
            $ext = strtolower(pathinfo($orig, PATHINFO_EXTENSION));
            if (!in_array($ext, $allowed, true)) {
                continue;
            }
            $safeName = date('YmdHis') . '_' . bin2hex(random_bytes(6)) . '.' . $ext;
            if (@move_uploaded_file($tmp, $dir . DIRECTORY_SEPARATOR . $safeName)) {
                $cleanOrig = str_replace(['[', ']', '|'], '_', $orig);
                $out .= "\n[Attachment: {$cleanOrig}|uploads/tickets/{$safeName}]";
            }
        }
        return $out;
    }

    public function profile(): void
    {
        $c = Auth::requireClient();
        $client = Database::fetchOne('SELECT * FROM clients WHERE id = :id LIMIT 1', ['id' => (int) $c['id']]);
        Theme::client('profile', ['pageTitle' => 'Edit Account Details', 'companyName' => Settings::get('company_name', 'Booston Billing'), 'client' => $client, 'success' => flash('success'), 'error' => flash('error')]);
    }

    public function updateProfile(): void
    {
        $c = Auth::requireClient();
        $cid = (int) $c['id'];
        $emailSql = '';
        $params = [
            'fn' => trim((string) ($_POST['first_name'] ?? '')),
            'ln' => trim((string) ($_POST['last_name'] ?? '')),
            'co' => trim((string) ($_POST['company_name'] ?? '')),
            'ph' => trim((string) ($_POST['phone'] ?? '')),
            'a1' => trim((string) ($_POST['address1'] ?? '')),
            'ci' => trim((string) ($_POST['city'] ?? '')),
            'pc' => trim((string) ($_POST['postcode'] ?? '')),
            'id' => $cid,
        ];
        if (Settings::get('allow_client_email_change', '1') === '1' && isset($_POST['email'])) {
            $newEmail = trim((string) $_POST['email']);
            if (!filter_var($newEmail, FILTER_VALIDATE_EMAIL)) {
                flash('error', 'Please enter a valid email address.');
                redirect(app_url('client/profile'));
            }
            $dupe = Database::fetchColumn('SELECT id FROM clients WHERE email = :e AND id != :id LIMIT 1', ['e' => $newEmail, 'id' => $cid]);
            if ($dupe) {
                flash('error', 'That email address is already registered to another account.');
                redirect(app_url('client/profile'));
            }
            $emailSql = ', email = :em';
            $params['em'] = $newEmail;
        }
        Database::execute(
            "UPDATE clients SET first_name = :fn, last_name = :ln, company_name = :co, phone = :ph, address1 = :a1, city = :ci, postcode = :pc{$emailSql} WHERE id = :id",
            $params
        );
        flash('success', 'Profile updated.');
        redirect(app_url('client/profile'));
    }

    public function announcements(): void
    {
        $items = Database::fetchAll('SELECT * FROM announcements WHERE published = 1 ORDER BY id DESC LIMIT 20');
        Theme::frontend('public_info', ['pageTitle' => 'Announcements', 'companyName' => Settings::get('company_name', 'Booston Billing'), 'mode' => 'announcements', 'items' => $items]);
    }

    public function knowledgebase(): void
    {
        $items = Database::fetchAll('SELECT ka.*, kc.name AS cat_name FROM knowledgebase_articles ka LEFT JOIN knowledgebase_categories kc ON kc.id = ka.category_id ORDER BY ka.id DESC LIMIT 50');
        Theme::frontend('public_info', ['pageTitle' => 'Knowledgebase', 'companyName' => Settings::get('company_name', 'Booston Billing'), 'mode' => 'kb', 'items' => $items]);
    }

    public function networkIssues(): void
    {
        $items = Database::fetchAll('SELECT * FROM network_issues ORDER BY id DESC LIMIT 20');
        Theme::frontend('public_info', ['pageTitle' => 'Network Status', 'companyName' => Settings::get('company_name', 'Booston Billing'), 'mode' => 'network', 'items' => $items]);
    }

    public function downloads(): void
    {
        $items = Database::fetchAll('SELECT * FROM downloads ORDER BY category ASC, id DESC LIMIT 100');
        Theme::frontend('downloads', [
            'pageTitle'   => 'Downloads',
            'companyName' => Settings::get('company_name', 'Booston Billing'),
            'items'       => $items,
        ]);
    }

    public function downloadFile(array $params): void
    {
        $id  = (int) ($params['id'] ?? 0);
        $row = $id > 0 ? Database::fetchOne('SELECT * FROM downloads WHERE id = :id LIMIT 1', ['id' => $id]) : null;
        if (!$row || empty($row['file_url'])) {
            flash('error', 'Download file not found.');
            redirect(app_url('downloads'));
        }
        $url = trim((string) $row['file_url']);
        if (!preg_match('#^(https?://|/)#i', $url)) {
            flash('error', 'Invalid download URL.');
            redirect(app_url('downloads'));
        }
        Database::execute('UPDATE downloads SET downloads_count = downloads_count + 1 WHERE id = :id', ['id' => $id]);
        $target = preg_match('#^https?://#i', $url) ? $url : app_url(ltrim($url, '/'));
        redirect($target, 302);
    }
}
