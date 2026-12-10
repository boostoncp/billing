<?php
declare(strict_types=1);

namespace App\Controllers\Client;

use App\Core\Auth;
use App\Core\Cache;
use App\Core\Crypto;
use App\Core\Database;
use App\Core\HookEngine;
use App\Core\Settings;
use App\Core\Theme;
use App\Services\ConfigOptionsService;
use App\Services\MailerService;
use App\Services\ModuleLoader;
use App\Services\ProvisioningService;

final class OrderCartController
{
    public function switchCurrency(array $params): void
    {
        $code = strtoupper(trim((string) ($params['code'] ?? '')));
        foreach (all_currencies() as $cur) {
            if (strtoupper((string) $cur['code']) === $code) {
                $_SESSION['_bb_currency_id'] = (int) $cur['id'];
                $cl = Auth::client();
                if ($cl && !empty($cl['id'])) {
                    Database::execute('UPDATE clients SET currency_id = :cid WHERE id = :id', ['cid' => (int) $cur['id'], 'id' => (int) $cl['id']]);
                }
                break;
            }
        }
        $ref = (string) ($_SERVER['HTTP_REFERER'] ?? '');
        redirect($ref !== '' && str_starts_with($ref, app_url()) ? $ref : app_url('cart'));
    }

    public function index(): void
    {
        $groupId = (int) ($_GET['group'] ?? 0);
        $cur = active_currency();
        $curId = (int) ($cur['id'] ?? 1);

        $groups = Database::fetchAll(
            'SELECT pg.*,
                    (SELECT COUNT(*) FROM products p WHERE p.group_id = pg.id AND p.hidden = 0) AS prod_cnt
             FROM product_groups pg
             WHERE pg.hidden = 0
             ORDER BY pg.sort_order ASC, pg.id ASC'
        );

        if ($groupId === 0) {
            foreach ($groups as $g) {
                if ((int) ($g['prod_cnt'] ?? 0) > 0) {
                    $groupId = (int) $g['id'];
                    break;
                }
            }
            if ($groupId === 0 && !empty($groups)) {
                $groupId = (int) $groups[0]['id'];
            }
        }

        $activeGroupRow = $groupId > 0
            ? Database::fetchOne('SELECT * FROM product_groups WHERE id = :id LIMIT 1', ['id' => $groupId])
            : null;

        $sqlSelect = 'SELECT p.*,
                             pp.setup_fee, pp.monthly, pp.quarterly, pp.semiannually, pp.annually, pp.biennially, pp.triennially,
                             pp_c.setup_fee AS c_setup, pp_c.monthly AS c_monthly, pp_c.quarterly AS c_quarterly, pp_c.semiannually AS c_semiannually, pp_c.annually AS c_annually, pp_c.biennially AS c_biennially, pp_c.triennially AS c_triennially
                      FROM products p
                      LEFT JOIN product_pricing pp ON pp.product_id = p.id AND pp.currency_id = 1
                      LEFT JOIN product_pricing pp_c ON pp_c.product_id = p.id AND pp_c.currency_id = :cur';

        if ($groupId > 0) {
            $rawProducts = Database::fetchAll(
                $sqlSelect . ' WHERE p.group_id = :gid AND p.hidden = 0 ORDER BY p.sort_order ASC, p.id ASC',
                ['cur' => $curId, 'gid' => $groupId]
            );
        } else {
            // Fallback when all groups are hidden: show any non-hidden products instead of empty store
            $rawProducts = Database::fetchAll(
                $sqlSelect . ' WHERE p.hidden = 0 ORDER BY p.sort_order ASC, p.id ASC',
                ['cur' => $curId]
            );
        }

        $products = [];
        foreach ($rawProducts as $p) {
            $mc = json_decode((string) ($p['module_config'] ?? '{}'), true);
            if (!is_array($mc)) $mc = [];
            if (!empty($mc['retired'])) {
                continue;
            }
            $p['featured']          = !empty($mc['featured']) ? 1 : 0;
            $p['tagline']           = (string) ($mc['tagline'] ?? '');
            $p['short_description'] = (string) ($mc['short_description'] ?? '');
            $p['product_color']     = (string) ($mc['product_color'] ?? '');
            $products[] = $p;
        }
        usort($products, static fn(array $a, array $b): int => ($b['featured'] <=> $a['featured']) ?: ((int) $a['sort_order'] <=> (int) $b['sort_order']) ?: ((int) $a['id'] <=> (int) $b['id']));

        $tlds = Database::fetchAll('SELECT * FROM domain_pricing ORDER BY sort_order ASC, id ASC LIMIT 12');

        Theme::orderform('index', [
            'pageTitle'      => $activeGroupRow ? ($activeGroupRow['name'] . ' — Order Store') : 'Order Products & Services',
            'companyName'    => Settings::get('company_name', 'Booston Billing'),
            'groups'         => $groups,
            'activeGroup'    => $groupId,
            'activeGroupRow' => $activeGroupRow,
            'products'       => $products,
            'tlds'           => $tlds,
        ]);
    }

    public function domains(): void
    {
        $tlds = Database::fetchAll('SELECT * FROM domain_pricing ORDER BY sort_order ASC, id ASC');
        $client = Auth::client();
        Theme::orderform('domains', [
            'pageTitle'   => 'Domain Registration & Transfer',
            'companyName' => Settings::get('company_name', 'Booston Billing'),
            'tlds'        => $tlds,
            'client'      => $client,
            'gateways'    => $this->activeGateways(),
            'taxRule'     => $this->resolveTaxRule($client ? (int) $client['id'] : 0),
            'error'       => flash('error'),
        ]);
    }

    public function checkoutDomain(): void
    {
        $domain = strtolower(trim((string) ($_POST['domain'] ?? '')));
        $mode   = ($_POST['mode'] ?? 'register') === 'transfer' ? 'transfer' : 'register';
        $years  = max(1, min(5, (int) ($_POST['years'] ?? 1)));
        $epp    = trim((string) ($_POST['epp_code'] ?? ''));
        $gateway = preg_replace('/[^a-z0-9_]/i', '', (string) ($_POST['payment_method'] ?? 'banktransfer'));

        if (!preg_match('/^[a-z0-9-]+(\.[a-z]{2,})+$/i', $domain)) {
            flash('error', 'Please enter a valid domain name.');
            redirect(app_url('cart/domains'));
        }
        if ($mode === 'register' && Settings::get('allow_domain_register', '1') !== '1') {
            flash('error', 'Domain registration is currently disabled.');
            redirect(app_url('cart/domains'));
        }
        if ($mode === 'transfer' && Settings::get('allow_domain_transfer', '1') !== '1') {
            flash('error', 'Domain transfer is currently disabled.');
            redirect(app_url('cart/domains'));
        }
        if ($mode === 'transfer' && strlen($epp) < 4) {
            flash('error', 'A valid EPP / Authorization Code (min 4 characters) is required for domain transfer.');
            redirect(app_url('cart/domains?domain=' . urlencode($domain) . '&mode=transfer'));
        }
        if (Settings::get('enable_tos', '0') === '1' && empty($_POST['tos_agreed'])) {
            flash('error', 'You must accept the Terms of Service before completing your order.');
            redirect(app_url('cart/domains'));
        }

        $parts = explode('.', $domain, 2);
        $tld = '.' . ($parts[1] ?? 'com');
        $tldRow = Database::fetchOne('SELECT * FROM domain_pricing WHERE LOWER(tld) = :t LIMIT 1', ['t' => strtolower($tld)]);
        $regSlug = (string) ($tldRow['registrar'] ?? 'manual');

        if ($mode === 'transfer') {
            $probe = $this->probeDomainRdapAndRegistrar($domain, $regSlug);
            if ($probe['source'] === 'rdap' && $probe['registered'] === false) {
                flash('error', "{$domain} is not currently registered. Please choose Register New Domain instead.");
                redirect(app_url('cart/domains?domain=' . urlencode($domain) . '&mode=register'));
            }
            if ($probe['transfer_locked'] === true) {
                flash('error', "{$domain} is currently locked at its registrar (clientTransferProhibited). Please unlock it at your current registrar before transferring.");
                redirect(app_url('cart/domains?domain=' . urlencode($domain) . '&mode=transfer'));
            }
        }
        $baseUnit = $mode === 'transfer'
            ? (float) ($tldRow['transfer_price'] ?? 12.99)
            : (float) ($tldRow['register_price'] ?? 12.99);
        $renewUnit = (float) ($tldRow['renew_price'] ?? $baseUnit);

        $addonIds = (Settings::get('domain_idprotect_enabled', '1') === '1' && !empty($_POST['dom_addon_idprotect'])) ? 1 : 0;
        $addonDns = (Settings::get('domain_dns_enabled', '1') === '1' && !empty($_POST['dom_addon_dns'])) ? 1 : 0;
        $addonFwd = (Settings::get('domain_email_enabled', '1') === '1' && !empty($_POST['dom_addon_email'])) ? 1 : 0;
        $dnsUnit       = $addonDns ? convert_currency(max(0.0, (float) Settings::get('domain_dns_price', '0.00'))) : 0.0;
        $emailUnit     = $addonFwd ? convert_currency(max(0.0, (float) Settings::get('domain_email_price', '0.00'))) : 0.0;
        $idProtectUnit = $addonIds ? convert_currency(max(0.0, (float) Settings::get('domain_idprotect_price', '2.00'))) : 0.0;

        $unitPrice  = convert_currency($baseUnit);
        $renewPrice = convert_currency($renewUnit);
        $addonsRecurring = round($dnsUnit + $emailUnit + $idProtectUnit, 2);
        $recurringTotal  = round($renewPrice + $addonsRecurring, 2);
        $subtotal   = round(($unitPrice + $addonsRecurring) * $years, 2);

        $curId    = (int) (active_currency()['id'] ?? 1);
        $client   = Auth::client();
        $clientId = $client ? (int) $client['id'] : $this->resolveCheckoutClient($curId, app_url('cart/domains?domain=' . urlencode($domain) . '&mode=' . urlencode($mode)));

        $taxRule  = $this->resolveTaxRule($clientId);
        $taxRate  = (float) $taxRule['rate'];
        $taxAmt   = $taxRate > 0 ? round($subtotal * ($taxRate / 100), 2) : 0.0;
        $total    = round($subtotal + $taxAmt, 2);
        $orderNum = (string) random_int(10000000, 99999999);
        $dueDays  = max(0, (int) Settings::get('invoice_due_days', '7'));
        $useDefNs = !empty($_POST['use_default_ns']);
        $ns1 = $useDefNs ? trim(Settings::get('default_ns1', '')) : trim((string) ($_POST['ns1'] ?? Settings::get('default_ns1', '')));
        $ns2 = $useDefNs ? trim(Settings::get('default_ns2', '')) : trim((string) ($_POST['ns2'] ?? Settings::get('default_ns2', '')));
        $ns3 = trim(Settings::get('default_ns3', ''));
        $ns4 = trim(Settings::get('default_ns4', ''));

        $domAddonsNotes = [];
        if ($addonDns) $domAddonsNotes[] = 'DNS Management';
        if ($addonFwd) $domAddonsNotes[] = 'Email Forwarding';
        if ($addonIds) $domAddonsNotes[] = 'ID Protection';
        $domNotesStr = ($epp !== '' ? "EPP:{$epp}" : '') . (!empty($domAddonsNotes) ? ($epp !== '' ? ' | ' : '') . 'Addons: ' . implode(', ', $domAddonsNotes) : '');

        $invoiceId = Database::transaction(static function () use ($clientId, $domain, $mode, $years, $domNotesStr, $gateway, $regSlug, $recurringTotal, $subtotal, $taxAmt, $taxRate, $total, $orderNum, $dueDays, $ns1, $ns2, $ns3, $ns4, $domAddonsNotes, $addonDns, $addonFwd, $addonIds): int {
            Database::execute(
                'INSERT INTO invoices (client_id, date_created, due_date, subtotal, tax, tax_rate, total, payment_method, status)
                 VALUES (:cid, CURDATE(), DATE_ADD(CURDATE(), INTERVAL :dueDays DAY), :sub, :tax, :tr, :tot, :pm, :st)',
                ['cid' => $clientId, 'dueDays' => $dueDays, 'sub' => $subtotal, 'tax' => $taxAmt, 'tr' => $taxRate, 'tot' => $total, 'pm' => $gateway, 'st' => $total <= 0 ? 'Paid' : 'Unpaid']
            );
            $invId = (int) Database::lastInsertId();
            $invNum = 'INV-' . str_pad((string) $invId, 5, '0', STR_PAD_LEFT);
            Database::execute('UPDATE invoices SET invoice_num = :n WHERE id = :id', ['n' => $invNum, 'id' => $invId]);

            Database::execute(
                'INSERT INTO orders (order_num, client_id, invoice_id, payment_method, amount, status, ip_address, notes)
                 VALUES (:num, :cid, :iid, :pm, :amt, "Pending", :ip, :notes)',
                ['num' => $orderNum, 'cid' => $clientId, 'iid' => $invId, 'pm' => $gateway, 'amt' => $total, 'ip' => client_ip(), 'notes' => $domNotesStr]
            );
            $orderId = (int) Database::lastInsertId();

            Database::execute(
                'INSERT INTO domains (client_id, order_id, domain, registrar, registration_period, recurring_amount, registration_date, expiry_date, next_due_date, status, ns1, ns2, ns3, ns4, registrar_lock, dns_management, email_forwarding, id_protection)
                 VALUES (:cid, :oid, :dom, :reg, :yrs, :rec, CURDATE(), DATE_ADD(CURDATE(), INTERVAL :yrs2 YEAR), DATE_ADD(CURDATE(), INTERVAL :yrs3 YEAR), "Pending", :n1, :n2, :n3, :n4, 1, :dns, :em, :idp)',
                ['cid' => $clientId, 'oid' => $orderId, 'dom' => $domain, 'reg' => $regSlug, 'yrs' => $years, 'rec' => $recurringTotal, 'yrs2' => $years, 'yrs3' => $years, 'n1' => $ns1, 'n2' => $ns2, 'n3' => $ns3, 'n4' => $ns4, 'dns' => $addonDns, 'em' => $addonFwd, 'idp' => $addonIds]
            );
            $domId = (int) Database::lastInsertId();

            $addonSuffix = !empty($domAddonsNotes) ? ' + ' . implode(', ', $domAddonsNotes) : '';
            $desc = ($mode === 'transfer' ? 'Domain Transfer' : 'Domain Registration') . " - {$domain} ({$years} Year" . ($years > 1 ? 's' : '') . ')' . $addonSuffix;
            Database::execute(
                'INSERT INTO invoice_items (invoice_id, client_id, rel_type, rel_id, description, amount, taxed) VALUES (:iid, :cid, "Domain", :did, :d, :a, 1)',
                ['iid' => $invId, 'cid' => $clientId, 'did' => $domId, 'd' => $desc, 'a' => $subtotal]
            );
            return $invId;
        });

        Cache::forget('admin:dashboard:stats');
        HookEngine::run('AfterShoppingCartCheckout', ['invoice_id' => $invoiceId]);
        $invNum = 'INV-' . str_pad((string) $invoiceId, 5, '0', STR_PAD_LEFT);
        $ordDesc = ($mode === 'transfer' ? 'Domain Transfer' : 'Domain Registration') . " - {$domain} ({$years} Year" . ($years > 1 ? 's' : '') . ')';
        MailerService::sendTemplate('Order Confirmation', $clientId, [
            'order_num'      => $orderNum,
            'order_details'  => $ordDesc,
            'order_amount'   => format_currency($total),
            'payment_method' => ucfirst($gateway),
            'invoice_url'    => app_url("client/invoices/{$invoiceId}"),
        ]);
        MailerService::sendTemplate('Invoice Created', $clientId, [
            'invoice_num' => $invNum,
            'total'       => format_currency($total),
            'due_date'    => format_date(date('Y-m-d', strtotime("+{$invDueDays} days")), true),
            'invoice_url' => app_url("client/invoices/{$invoiceId}"),
        ]);
        MailerService::sendAdminTemplate('Admin: New Order Notification', [
            'order_num'      => $orderNum,
            'customer_name'  => (string) ($client['email'] ?? ("Client #{$clientId}")),
            'order_details'  => $ordDesc,
            'order_amount'   => format_currency($total),
            'payment_method' => ucfirst($gateway),
        ]);
        if ($total <= 0) {
            ProvisioningService::provisionPaidInvoice($invoiceId);
        }
        flash('success', "Domain order #{$orderNum} placed.");
        $autopay = ($total > 0 && Settings::get('auto_redirect_checkout', 'invoice') === 'gateway') ? '?autopay=1' : '';
        redirect(app_url("client/invoices/{$invoiceId}{$autopay}"));
    }

    public function checkDomain(): void
    {
        $raw = strtolower(trim((string) ($_GET['domain'] ?? '')));
        $raw = preg_replace('/^https?:\/\/(www\.)?/', '', $raw);
        $raw = rtrim($raw, '/');
        $mode = ($_GET['mode'] ?? 'register') === 'transfer' ? 'transfer' : 'register';

        if ($raw === '') {
            json_response(['ok' => false, 'message' => 'Enter a valid domain name (e.g. example.com).']);
        }

        // If user entered only a keyword without TLD (e.g. "mybrand"), default to .com or first configured TLD
        if (!str_contains($raw, '.')) {
            $firstTld = (string) (Database::fetchColumn('SELECT tld FROM domain_pricing ORDER BY sort_order ASC, id ASC LIMIT 1') ?: '.com');
            $sldClean = preg_replace('/[^a-z0-9-]/i', '', $raw);
            if ($sldClean === '') {
                json_response(['ok' => false, 'message' => 'Enter a valid domain name (e.g. example.com).']);
            }
            $domain = $sldClean . '.' . ltrim(strtolower($firstTld), '.');
        } else {
            $domain = $raw;
        }

        if (!preg_match('/^[a-z0-9-]+(\.[a-z0-9-]{2,})+$/i', $domain)) {
            json_response(['ok' => false, 'message' => 'Enter a valid domain name (e.g. example.com).']);
        }

        $cacheKey = 'dom_chk:' . $mode . ':' . $domain;
        $cached = Cache::get($cacheKey, null);
        if (is_array($cached) && !empty($cached['ok'])) {
            json_response($cached);
        }

        $parts = explode('.', $domain, 2);
        $sld = $parts[0];
        $tld = '.' . ($parts[1] ?? 'com');

        $allTlds = Database::fetchAll('SELECT * FROM domain_pricing ORDER BY sort_order ASC, id ASC');
        $tldRow = null;
        foreach ($allTlds as $r) {
            if (strtolower((string) $r['tld']) === strtolower($tld)) {
                $tldRow = $r;
                break;
            }
        }

        $regSlug = (string) ($tldRow['registrar'] ?? 'manual');
        $regPrice = convert_currency((float) ($tldRow['register_price'] ?? 12.99));
        $trnPrice = convert_currency((float) ($tldRow['transfer_price'] ?? 12.99));

        $probe = $this->probeDomainRdapAndRegistrar($domain, $regSlug);
        $available = !$probe['registered'];

        // Build alternative TLD suggestions from domain_pricing (fast DNS check per TLD)
        $suggestions = [];
        foreach ($allTlds as $row) {
            $sTld = strtolower((string) $row['tld']);
            if ($sTld === strtolower($tld)) {
                continue;
            }
            $sDom = $sld . $sTld;
            $sHasDns = checkdnsrr($sDom, 'NS');
            $sReg = convert_currency((float) ($row['register_price'] ?? 12.99));
            $sTrn = convert_currency((float) ($row['transfer_price'] ?? 12.99));
            $suggestions[] = [
                'domain'             => $sDom,
                'tld'                => $sTld,
                'available'          => !$sHasDns,
                'register_price'     => format_currency($sReg),
                'transfer_price'     => format_currency($sTrn),
                'register_price_num' => round($sReg, 2),
                'transfer_price_num' => round($sTrn, 2),
            ];
            if (count($suggestions) >= 12) {
                break;
            }
        }

        if ($mode === 'transfer') {
            if ($available) {
                $msg = "{$domain} appears unregistered — you can register it for " . format_currency($regPrice) . '/yr instead.';
            } elseif ($probe['transfer_locked'] === true) {
                $msg = "{$domain} is currently LOCKED at its registrar (clientTransferProhibited). Please unlock it before transferring.";
            } elseif ($probe['transfer_locked'] === false) {
                $msg = "{$domain} is UNLOCKED and ready to transfer (" . format_currency($trnPrice) . '/yr)!';
            } else {
                $msg = "{$domain} is registered. Ensure registrar lock is OFF and enter your EPP code (" . format_currency($trnPrice) . '/yr).';
            }
        } else {
            $msg = $available
                ? "Congratulations! {$domain} is available (" . format_currency($regPrice) . '/yr)!'
                : "{$domain} is already registered (Transfer available: " . format_currency($trnPrice) . '/yr).';
        }

        $payload = [
            'ok'                 => true,
            'domain'             => $domain,
            'sld'                => $sld,
            'tld'                => strtolower($tld),
            'available'          => $available,
            'registered'         => $probe['registered'],
            'transfer_locked'    => $probe['transfer_locked'],
            'transfer_eligible'  => $probe['registered'] && $probe['transfer_locked'] !== true,
            'rdap_statuses'      => $probe['statuses'],
            'current_registrar'  => $probe['registrar'],
            'lookup_source'      => $probe['source'],
            'register_price'     => format_currency($regPrice),
            'transfer_price'     => format_currency($trnPrice),
            'register_price_num' => round($regPrice, 2),
            'transfer_price_num' => round($trnPrice, 2),
            'suggestions'        => $suggestions,
            'message'            => $msg,
        ];
        Cache::set($cacheKey, $payload, 120);
        json_response($payload);
    }

    private function probeDomainRdapAndRegistrar(string $domain, string $regSlug = 'manual'): array
    {
        $result = [
            'registered'      => false,
            'transfer_locked' => null,
            'statuses'        => [],
            'registrar'       => '',
            'source'          => 'dns',
        ];

        // 1. Optional live Registrar CheckAvailability if module supports it
        if ($regSlug !== '' && $regSlug !== 'manual' && $regSlug !== 'email') {
            try {
                ModuleLoader::loadRegistrar($regSlug);
                $fn = $regSlug . '_CheckAvailability';
                if (function_exists($fn)) {
                    $cacheKey = 'dom_chk:' . $mode . ':' . $domain;
        $cached = Cache::get($cacheKey, null);
        if (is_array($cached) && !empty($cached['ok'])) {
            json_response($cached);
        }

        $parts = explode('.', $domain, 2);
                    $cfg = ModuleLoader::registrarConfig($regSlug);
                    $res = $fn(array_merge($cfg, [
                        'searchTerm'   => $parts[0] ?? $domain,
                        'tldsToInclude'=> ['.' . ($parts[1] ?? 'com')],
                        'domain'       => $domain,
                    ]));
                    if (is_array($res) && isset($res['available'])) {
                        $result['registered'] = !$res['available'];
                        $result['source'] = 'registrar';
                        if (!$result['registered']) {
                            return $result;
                        }
                    }
                }
            } catch (\Throwable $e) {
                // Fall through to RDAP/DNS
            }
        }

        // 2. Query RDAP (rdap.org) for authoritative registration + EPP transfer lock status
        if (function_exists('curl_init')) {
            $ch = curl_init('https://rdap.org/domain/' . rawurlencode($domain));
            if ($ch !== false) {
                curl_setopt_array($ch, [
                    CURLOPT_RETURNTRANSFER => true,
                    CURLOPT_FOLLOWLOCATION => true,
                    CURLOPT_MAXREDIRS      => 4,
                    CURLOPT_TIMEOUT        => 4,
                    CURLOPT_CONNECTTIMEOUT => 3,
                    CURLOPT_HTTPHEADER     => ['Accept: application/rdap+json, application/json'],
                    CURLOPT_USERAGENT      => 'BoostonBilling/1.0',
                ]);
                $body = curl_exec($ch);
                $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
                curl_close($ch);

                if ($code === 404) {
                    $result['registered'] = false;
                    $result['source'] = 'rdap';
                    return $result;
                }
                if ($code === 200 && is_string($body) && $body !== '') {
                    $json = json_decode($body, true);
                    if (is_array($json)) {
                        $statuses = array_values(array_filter(array_map('strval', (array) ($json['status'] ?? []))));
                        $lowerStatuses = array_map(static fn($s) => strtolower(str_replace(' ', '', $s)), $statuses);
                        $locked = false;
                        foreach ($lowerStatuses as $st) {
                            if (str_contains($st, 'transferprohibited') || $st === 'pendingtransfer') {
                                $locked = true;
                                break;
                            }
                        }
                        $regName = '';
                        foreach ((array) ($json['entities'] ?? []) as $ent) {
                            $roles = array_map('strtolower', (array) ($ent['roles'] ?? []));
                            if (in_array('registrar', $roles, true)) {
                                foreach ((array) ($ent['vcardArray'][1] ?? []) as $vc) {
                                    if (($vc[0] ?? '') === 'fn' && !empty($vc[3])) {
                                        $regName = (string) $vc[3];
                                        break 2;
                                    }
                                }
                            }
                        }
                        $result['registered']      = true;
                        $result['transfer_locked'] = $locked;
                        $result['statuses']        = $statuses;
                        $result['registrar']       = $regName;
                        $result['source']          = 'rdap';
                        return $result;
                    }
                }
            }
        }

        // 3. Fast DNS fallback when RDAP is unavailable for a TLD
        $hasDns = checkdnsrr($domain, 'ANY') || checkdnsrr($domain, 'NS') || checkdnsrr($domain, 'A');
        $result['registered'] = $hasDns;
        $result['source']     = 'dns';
        return $result;
    }

    public function configure(array $params): void
    {
        $pid = (int) ($params['id'] ?? 0);
        $cur = active_currency();
        $curId = (int) ($cur['id'] ?? 1);
        $product = Database::fetchOne(
            'SELECT p.*, pg.name AS group_name,
                    pp.setup_fee, pp.monthly, pp.quarterly, pp.semiannually, pp.annually, pp.biennially, pp.triennially,
                    pp_c.setup_fee AS c_setup, pp_c.monthly AS c_monthly, pp_c.quarterly AS c_quarterly, pp_c.semiannually AS c_semiannually, pp_c.annually AS c_annually, pp_c.biennially AS c_biennially, pp_c.triennially AS c_triennially
             FROM products p
             LEFT JOIN product_groups pg ON pg.id = p.group_id
             LEFT JOIN product_pricing pp ON pp.product_id = p.id AND pp.currency_id = 1
             LEFT JOIN product_pricing pp_c ON pp_c.product_id = p.id AND pp_c.currency_id = :cid
             WHERE p.id = :id LIMIT 1',
            ['id' => $pid, 'cid' => $curId]
        );
        if (!$product) {
            redirect(app_url('cart'));
        }

        $resolveCycle = static function (string $col) use ($product, $curId): float {
            $cVal = $product['c_' . $col] ?? null;
            if ($curId !== 1 && $cVal !== null && (float) $cVal >= 0) {
                return (float) $cVal;
            }
            $base = (float) ($product[$col] ?? -1);
            return $base >= 0 ? convert_currency($base) : -1.0;
        };

        $cycles = [];
        if (($product['pay_type'] ?? 'recurring') === 'free') {
            $cycles[] = ['name' => 'Free Account', 'price' => 0.0, 'mult' => 1];
        } elseif (($product['pay_type'] ?? 'recurring') === 'onetime') {
            $m = max(0.0, $resolveCycle('monthly'));
            $cycles[] = ['name' => 'One Time', 'price' => $m, 'mult' => 1];
        } else {
            foreach ([
                'Monthly'       => ['col' => 'monthly', 'mult' => 1],
                'Quarterly'     => ['col' => 'quarterly', 'mult' => 3],
                'Semi-Annually' => ['col' => 'semiannually', 'mult' => 6],
                'Annually'      => ['col' => 'annually', 'mult' => 12],
                'Biennially'    => ['col' => 'biennially', 'mult' => 24],
                'Triennially'   => ['col' => 'triennially', 'mult' => 36],
            ] as $cName => $cMeta) {
                $val = $resolveCycle($cMeta['col']);
                if ($val >= 0) {
                    $cycles[] = ['name' => $cName, 'price' => $val, 'mult' => $cMeta['mult']];
                }
            }
            if (empty($cycles)) {
                $cycles[] = ['name' => 'Monthly', 'price' => 0.0, 'mult' => 1];
            }
        }
        $setupFee = max(0.0, $resolveCycle('setup_fee'));

        $modCfg = json_decode((string) ($product['module_config'] ?? '{}'), true) ?: [];
        $configOptions = ConfigOptionsService::getProductOptions($pid, $modCfg);
        $customFields = Database::fetchAll('SELECT * FROM product_custom_fields WHERE product_id = :pid AND admin_only = 0 AND show_order = 1 ORDER BY sort_order ASC, id ASC', ['pid' => $pid]);
        $addons = Database::fetchAll('SELECT * FROM product_addons WHERE hidden = 0 ORDER BY id ASC');
        $client = Auth::client();
        $applyTax = !isset($modCfg['apply_tax']) || !empty($modCfg['apply_tax']);
        $taxRule = $applyTax ? $this->resolveTaxRule($client ? (int) $client['id'] : 0) : ['name' => 'Tax', 'rate' => 0.0];
        $activeGateways = $this->activeGateways();
        $addonsList = Settings::get('enable_cart_recommendations', '1') === '1' ? $addons : [];

        $isServerProduct = ($product['type'] ?? '') === 'server'
            || strtolower((string) ($product['server_module'] ?? '')) === 'virtualizor';
        $requireDomain = isset($modCfg['require_domain'])
            ? !empty($modCfg['require_domain'])
            : !$isServerProduct;
        $outOfStock = !empty($product['stock_control']) && (int) ($product['qty'] ?? 0) <= 0;

        $freeMode = (string) ($modCfg['free_domain_type'] ?? ($modCfg['free_domain'] ?? 'none'));
        if ($freeMode === 'none') {
            $freeMode = '';
        }
        $rawFreeTlds = $modCfg['free_domain_tlds'] ?? [];
        $freeTldsArr = is_array($rawFreeTlds)
            ? array_values(array_filter(array_map(static fn($t) => '.' . ltrim(strtolower(trim((string) $t)), '.'), $rawFreeTlds)))
            : array_values(array_filter(array_map(static fn($t) => '.' . ltrim(strtolower(trim((string) $t)), '.'), explode(',', (string) $rawFreeTlds))));

        $clientDomains = [];
        if ($client) {
            $cid = (int) $client['id'];
            $domRows = Database::fetchAll(
                "SELECT domain FROM domains WHERE client_id = :c1 AND domain != '' AND status IN ('Active','Pending')
                 UNION
                 SELECT domain FROM hosting_services WHERE client_id = :c2 AND domain != '' AND status IN ('Active','Pending')",
                ['c1' => $cid, 'c2' => $cid]
            );
            foreach ($domRows as $dr) {
                $dVal = strtolower(trim((string) ($dr['domain'] ?? '')));
                if ($dVal !== '' && preg_match('/^[a-z0-9.-]+\.[a-z]{2,}$/i', $dVal)) {
                    $clientDomains[$dVal] = $dVal;
                }
            }
        }

        $tldsList = [];
        foreach (Database::fetchAll('SELECT tld, register_price, transfer_price, renew_price FROM domain_pricing ORDER BY sort_order ASC, id ASC') as $tl) {
            $tldsList[] = [
                'tld'      => strtolower((string) $tl['tld']),
                'register' => round(convert_currency((float) $tl['register_price']), 2),
                'transfer' => round(convert_currency((float) $tl['transfer_price']), 2),
                'renew'    => round(convert_currency((float) $tl['renew_price']), 2),
            ];
        }
        $defaultHostBase = preg_replace('/^www\./i', '', (string) (parse_url(Settings::get('domain', Settings::get('system_url', 'boostonserver.com')), PHP_URL_HOST) ?: 'boostonserver.com'));

        Theme::orderform('checkout', [
            'pageTitle'       => 'Configure & Checkout — ' . $product['name'],
            'companyName'     => Settings::get('company_name', 'Booston Billing'),
            'product'         => $product,
            'cycles'          => $cycles,
            'setupFee'        => $setupFee,
            'currency'        => $cur,
            'client'          => $client,
            'clientDomains'   => array_values($clientDomains),
            'tlds'            => $tldsList,
            'isServerProduct' => $isServerProduct,
            'requireDomain'   => $requireDomain,
            'outOfStock'      => $outOfStock,
            'defaultHostBase' => $defaultHostBase,
            'configOptions'   => $configOptions,
            'customFields'    => $customFields,
            'addons'          => $addonsList,
            'taxRule'         => $taxRule,
            'gateways'        => $activeGateways,
            'freeDomainCfg'   => [
                'mode'  => $freeMode,
                'terms' => (array) ($modCfg['free_domain_terms'] ?? []),
                'tlds'  => $freeTldsArr,
            ],
            'error'           => flash('error'),
        ]);
    }

    private function validatePromoRow(string $code, int $pid, string $cycle, int $clientId): array
    {
        if ($code === '') {
            return ['ok' => false, 'message' => 'Enter a promo code.', 'row' => null];
        }
        $pRow = Database::fetchOne('SELECT * FROM promotions WHERE code = :c LIMIT 1', ['c' => $code]);
        if (!$pRow) {
            return ['ok' => false, 'message' => 'Invalid promo code.', 'row' => null];
        }
        $today = date('Y-m-d');
        if (!empty($pRow['start_date']) && $pRow['start_date'] > $today) {
            return ['ok' => false, 'message' => 'Promo code is not active yet.', 'row' => null];
        }
        if (!empty($pRow['expires_at']) && $pRow['expires_at'] < $today) {
            return ['ok' => false, 'message' => 'Promo code has expired.', 'row' => null];
        }
        if ((int) $pRow['max_uses'] > 0 && (int) $pRow['uses'] >= (int) $pRow['max_uses']) {
            return ['ok' => false, 'message' => 'Promo code usage limit reached.', 'row' => null];
        }
        $applies = json_decode((string) ($pRow['applies_to'] ?? '[]'), true);
        if (is_array($applies) && !empty($applies) && $pid > 0 && !in_array($pid, array_map('intval', $applies), true)) {
            return ['ok' => false, 'message' => 'Promo code does not apply to this product.', 'row' => null];
        }
        $cycles = json_decode((string) ($pRow['cycles'] ?? '[]'), true);
        if (is_array($cycles) && !empty($cycles) && $cycle !== '' && !in_array($cycle, $cycles, true)) {
            return ['ok' => false, 'message' => "Promo code does not apply to {$cycle} billing cycle.", 'row' => null];
        }
        if (!empty($pRow['existing_client'])) {
            if ($clientId <= 0 || (int) Database::fetchColumn("SELECT COUNT(*) FROM orders WHERE client_id = :cid AND status = 'Active'", ['cid' => $clientId]) === 0) {
                return ['ok' => false, 'message' => 'Promo code is valid for existing active clients only.', 'row' => null];
            }
        }
        if (!empty($pRow['new_signups']) && $clientId > 0) {
            if ((int) Database::fetchColumn("SELECT COUNT(*) FROM orders WHERE client_id = :cid AND status != 'Cancelled'", ['cid' => $clientId]) > 0) {
                return ['ok' => false, 'message' => 'Promo code is valid for new signups only.', 'row' => null];
            }
        }
        if (!empty($pRow['once_per_client']) && $clientId > 0) {
            if ((int) Database::fetchColumn('SELECT COUNT(*) FROM orders WHERE client_id = :cid AND promo_code = :pc', ['cid' => $clientId, 'pc' => $code]) > 0) {
                return ['ok' => false, 'message' => 'You have already used this promo code.', 'row' => null];
            }
        }
        return ['ok' => true, 'message' => '', 'row' => $pRow];
    }

    public function checkPromo(): void
    {
        $code  = strtoupper(trim((string) ($_GET['code'] ?? '')));
        $pid   = (int) ($_GET['pid'] ?? 0);
        $cycle = trim((string) ($_GET['cycle'] ?? ''));
        $client = Auth::client();
        $cid   = $client ? (int) $client['id'] : 0;

        $check = $this->validatePromoRow($code, $pid, $cycle, $cid);
        if (!$check['ok']) {
            json_response(['ok' => false, 'message' => $check['message']]);
        }
        $pRow = $check['row'];
        $desc = $pRow['type'] === 'Percentage'
            ? ($pRow['value'] . '% off')
            : ($pRow['type'] === 'Free Setup' ? 'Free Setup' : format_currency($pRow['value']) . ' off');
        json_response([
            'ok'      => true,
            'code'    => $pRow['code'],
            'type'    => $pRow['type'],
            'value'   => (float) $pRow['value'],
            'message' => "Promo applied: {$pRow['code']} ({$desc})",
        ]);
    }

    private function resolveTaxRule(int $clientId): array
    {
        if (Settings::get('enable_invoice_tax', '1') !== '1') {
            return ['name' => 'Tax', 'rate' => 0.0];
        }
        $country = '';
        if ($clientId > 0) {
            $cl = Database::fetchOne('SELECT country, tax_exempt FROM clients WHERE id = :id LIMIT 1', ['id' => $clientId]);
            if ($cl && !empty($cl['tax_exempt'])) {
                return ['name' => 'Tax Exempt', 'rate' => 0.0];
            }
            $country = strtoupper(trim((string) ($cl['country'] ?? '')));
        }
        if ($country !== '') {
            $rule = Database::fetchOne('SELECT name, rate FROM tax_rules WHERE UPPER(country) = :c ORDER BY level ASC, id ASC LIMIT 1', ['c' => $country]);
            if ($rule) {
                return ['name' => (string) $rule['name'], 'rate' => (float) $rule['rate']];
            }
        }
        $fallback = Database::fetchOne("SELECT name, rate FROM tax_rules WHERE country = '' ORDER BY level ASC, id ASC LIMIT 1");
        return $fallback
            ? ['name' => (string) $fallback['name'], 'rate' => (float) $fallback['rate']]
            : ['name' => 'Tax', 'rate' => 0.0];
    }

    private function activeGateways(): array
    {
        $rows = Database::fetchAll("SELECT module_name FROM module_configs WHERE module_type = 'gateway' AND setting_key = 'active' AND setting_value = '1' ORDER BY module_name ASC");
        if (!empty($rows)) {
            return array_column($rows, 'module_name');
        }
        return ['banktransfer'];
    }

    public function checkout(): void
    {
        $pid     = (int) ($_POST['product_id'] ?? 0);
        $domain  = trim((string) ($_POST['domain'] ?? ''));
        $cycle   = trim((string) ($_POST['billing_cycle'] ?? 'Monthly'));
        $promo   = strtoupper(trim((string) ($_POST['promo_code'] ?? '')));
        $gateway = preg_replace('/[^a-z0-9_]/i', '', (string) ($_POST['payment_method'] ?? 'banktransfer'));

        $cur = active_currency();
        $curId = (int) ($cur['id'] ?? 1);
        $product = Database::fetchOne(
            'SELECT p.*, pp.setup_fee, pp.monthly, pp.quarterly, pp.semiannually, pp.annually, pp.biennially, pp.triennially,
                    pp_c.setup_fee AS c_setup, pp_c.monthly AS c_monthly, pp_c.quarterly AS c_quarterly, pp_c.semiannually AS c_semiannually, pp_c.annually AS c_annually, pp_c.biennially AS c_biennially, pp_c.triennially AS c_triennially
             FROM products p
             LEFT JOIN product_pricing pp ON pp.product_id = p.id AND pp.currency_id = 1
             LEFT JOIN product_pricing pp_c ON pp_c.product_id = p.id AND pp_c.currency_id = :cid
             WHERE p.id = :id LIMIT 1',
            ['id' => $pid, 'cid' => $curId]
        );
        if (!$product) {
            redirect(app_url('cart'));
        }

        $modCfg = json_decode((string) ($product['module_config'] ?? '{}'), true) ?: [];
        if (!empty($product['stock_control']) && (int) ($product['qty'] ?? 0) <= 0) {
            flash('error', 'Sorry, this product is currently out of stock.');
            redirect(app_url("cart/configure/{$pid}"));
        }

        if (Settings::get('enable_tos', '0') === '1' && empty($_POST['tos_agreed'])) {
            flash('error', 'You must accept the Terms of Service before completing your order.');
            redirect(app_url("cart/configure/{$pid}"));
        }

        $domainMode = trim((string) ($_POST['domain_mode'] ?? 'existing'));
        if ($domainMode === 'register' || $domainMode === 'transfer') {
            $sld = preg_replace('/[^a-z0-9-]/i', '', strtolower(trim((string) ($_POST['domain_sld'] ?? ''))));
            $tld = '.' . ltrim(strtolower(trim((string) ($_POST['domain_tld'] ?? '.com'))), '.');
            if ($sld !== '' && strlen($tld) > 1) {
                $domain = $sld . $tld;
            }
        } elseif ($domainMode === 'vps_subdomain') {
            $prefix = preg_replace('/[^a-z0-9-]/i', '', strtolower(trim((string) ($_POST['hostname_prefix'] ?? ''))));
            $baseDom = strtolower(trim((string) ($_POST['hostname_base_domain'] ?? '')));
            if ($prefix !== '' && $baseDom !== '') {
                $domain = $prefix . '.' . $baseDom;
            }
        } elseif ($domainMode === 'vps_custom') {
            $cand = strtolower(trim((string) ($_POST['custom_hostname'] ?? '')));
            if ($cand !== '') {
                $domain = $cand;
            }
        } elseif ($domainMode === 'existing') {
            $cand = strtolower(trim((string) ($_POST['existing_domain'] ?? '')));
            if ($cand !== '') {
                $domain = $cand;
            }
        }
        $domain = strtolower(trim($domain));

        $isServerProduct = ($product['type'] ?? '') === 'server'
            || strtolower((string) ($product['server_module'] ?? '')) === 'virtualizor';
        $requireDomain = isset($modCfg['require_domain']) ? !empty($modCfg['require_domain']) : !$isServerProduct;
        if ($requireDomain && $domain === '') {
            flash('error', 'Please enter or select a domain name for this service.');
            redirect(app_url("cart/configure/{$pid}"));
        }

        if (Settings::get('block_existing_domains', '0') === '1' && $domain !== '') {
            $existsDom = Database::fetchColumn(
                "SELECT id FROM hosting_services WHERE LOWER(domain) = :d AND status IN ('Active','Pending') LIMIT 1",
                ['d' => strtolower($domain)]
            );
            if ($existsDom) {
                flash('error', 'That domain is already registered in an active service on our system.');
                redirect(app_url("cart/configure/{$pid}"));
            }
        }

        $client = Auth::client();
        $clientId = $client ? (int) $client['id'] : $this->resolveCheckoutClient($curId, app_url("cart/configure/{$pid}"));

        $cycleMap = [
            'Monthly'       => ['col' => 'monthly', 'mult' => 1, 'due' => '+1 month'],
            'Quarterly'     => ['col' => 'quarterly', 'mult' => 3, 'due' => '+3 months'],
            'Semi-Annually' => ['col' => 'semiannually', 'mult' => 6, 'due' => '+6 months'],
            'Annually'      => ['col' => 'annually', 'mult' => 12, 'due' => '+1 year'],
            'Biennially'    => ['col' => 'biennially', 'mult' => 24, 'due' => '+2 years'],
            'Triennially'   => ['col' => 'triennially', 'mult' => 36, 'due' => '+3 years'],
            'One Time'      => ['col' => 'monthly', 'mult' => 1, 'due' => '+10 years'],
            'Free Account'  => ['col' => 'free', 'mult' => 1, 'due' => '+10 years'],
        ];
        if (!isset($cycleMap[$cycle])) {
            $cycle = 'Monthly';
        }
        $meta = $cycleMap[$cycle];
        $resolvePrice = static function (string $col) use ($product, $curId): float {
            if ($col === 'free') {
                return 0.0;
            }
            $cVal = $product['c_' . $col] ?? null;
            if ($curId !== 1 && $cVal !== null && (float) $cVal >= 0) {
                return (float) $cVal;
            }
            $base = (float) ($product[$col] ?? -1);
            return $base >= 0 ? convert_currency($base) : 0.0;
        };
        $baseAmount = ($product['pay_type'] ?? 'recurring') === 'free' ? 0.0 : $resolvePrice($meta['col']);
        $setupFee   = ($product['pay_type'] ?? 'recurring') === 'free' ? 0.0 : max(0.0, $resolvePrice('setup_fee'));

        $discount = 0.0;
        if ($promo !== '') {
            $pCheck = $this->validatePromoRow($promo, $pid, $cycle, $clientId);
            if ($pCheck['ok'] && !empty($pCheck['row'])) {
                $pRow = $pCheck['row'];
                if ($pRow['type'] === 'Percentage') {
                    $discount = round($baseAmount * ((float) $pRow['value'] / 100), 2);
                } elseif ($pRow['type'] === 'Fixed Amount') {
                    $discount = min($baseAmount, convert_currency((float) $pRow['value']));
                } elseif ($pRow['type'] === 'Free Setup') {
                    $setupFee = 0.0;
                }
                Database::execute('UPDATE promotions SET uses = uses + 1 WHERE id = :id', ['id' => (int) $pRow['id']]);
            }
        }

        // Configurable options & product addons
        $cycleMult = $meta['mult'];
        $extraItems = [];
        if ($setupFee > 0) {
            $extraItems[] = [
                'rel_type' => 'SetupFee',
                'rel_id'   => $pid,
                'desc'     => $product['name'] . ' — One-Time Setup Fee',
                'amount'   => $setupFee,
            ];
        }
        $postedOpts = is_array($_POST['config_opt'] ?? null) ? $_POST['config_opt'] : [];
        $evalOpts = ConfigOptionsService::evaluatePostedOptions($postedOpts, $cycle, $pid, true);
        $extraItems = array_merge($extraItems, $evalOpts['items']);
        $savedConfigOpts = $evalOpts['saved'];
        $configOptsTotal = (float) $evalOpts['total'];

        // Handle bundled Domain Registration / Transfer if selected during product order
        $bundledDomain = null;
        if (($domainMode === 'register' || $domainMode === 'transfer') && $domain !== '' && str_contains($domain, '.')) {
            $domTld = '.' . strtolower(explode('.', $domain, 2)[1]);
            $tldRow = Database::fetchOne('SELECT * FROM domain_pricing WHERE LOWER(tld) = :t LIMIT 1', ['t' => $domTld]);
            $regSlug = (string) ($tldRow['registrar'] ?? 'manual');

            if ($domainMode === 'transfer') {
                $eppCode = trim((string) ($_POST['epp_code'] ?? ''));
                if (strlen($eppCode) < 4) {
                    flash('error', 'A valid EPP / Authorization Code (min 4 characters) is required when transferring a domain.');
                    redirect(app_url("cart/configure/{$pid}"));
                }
                $probe = $this->probeDomainRdapAndRegistrar($domain, $regSlug);
                if ($probe['source'] === 'rdap' && $probe['registered'] === false) {
                    flash('error', "{$domain} is not registered yet. Please select Register New Domain.");
                    redirect(app_url("cart/configure/{$pid}"));
                }
                if ($probe['transfer_locked'] === true) {
                    flash('error', "{$domain} is currently locked at its registrar (clientTransferProhibited). Please unlock it before transferring.");
                    redirect(app_url("cart/configure/{$pid}"));
                }
            }

            $regCost = convert_currency((float) ($domainMode === 'transfer' ? ($tldRow['transfer_price'] ?? 12.99) : ($tldRow['register_price'] ?? 12.99)));
            $renCost = convert_currency((float) ($tldRow['renew_price'] ?? ($tldRow['register_price'] ?? 13.99)));

            $freeType = (string) ($modCfg['free_domain_type'] ?? ($modCfg['free_domain'] ?? 'none'));
            $freeTerms = (array) ($modCfg['free_domain_terms'] ?? []);
            $rawFreeTlds = $modCfg['free_domain_tlds'] ?? [];
            $freeTlds = is_array($rawFreeTlds)
                ? array_map(static fn($x) => '.' . ltrim(strtolower(trim((string) $x)), '.'), $rawFreeTlds)
                : array_map(static fn($x) => '.' . ltrim(strtolower(trim((string) $x)), '.'), array_filter(explode(',', (string) $rawFreeTlds)));
            $termOk = empty($freeTerms) || in_array($cycle, $freeTerms, true);
            $tldOk  = empty($freeTlds) || in_array($domTld, $freeTlds, true);
            $isFreeDomain = in_array($freeType, ['once', 'recurring'], true) && $termOk && $tldOk;

            $chargeDom = $isFreeDomain ? 0.0 : round($regCost, 2);
            $bundledDomain = [
                'domain'    => $domain,
                'mode'      => $domainMode,
                'registrar' => (string) ($tldRow['registrar'] ?? 'manual'),
                'renew'     => ($freeType === 'recurring' && $termOk && $tldOk) ? 0.0 : round($renCost, 2),
                'charge'    => $chargeDom,
                'is_free'   => $isFreeDomain,
            ];
        }

        $postedAddons = is_array($_POST['addons'] ?? null) ? array_map('intval', $_POST['addons']) : [];
        if (!empty($postedAddons)) {
            $allAddons = Database::fetchAll('SELECT * FROM product_addons WHERE hidden = 0');
            foreach ($allAddons as $ad) {
                if (in_array((int) $ad['id'], $postedAddons, true)) {
                    $extraItems[] = [
                        'rel_type' => 'Addon',
                        'rel_id'   => (int) $ad['id'],
                        'desc'     => 'Addon: ' . $ad['name'] . ' (' . $ad['billing_cycle'] . ')',
                        'amount'   => convert_currency((float) $ad['price']),
                    ];
                }
            }
        }

        $extrasSum = array_sum(array_column($extraItems, 'amount')) + ($bundledDomain ? (float) $bundledDomain['charge'] : 0.0);
        $discountedProduct = max(0.0, $baseAmount - $discount);
        $subtotal = round($discountedProduct + $extrasSum, 2);
        $applyTax = !isset($modCfg['apply_tax']) || !empty($modCfg['apply_tax']);
        $taxRule  = $applyTax ? $this->resolveTaxRule($clientId) : ['rate' => 0.0];
        $taxRate  = (float) $taxRule['rate'];
        $taxAmt   = $taxRate > 0 ? round($subtotal * ($taxRate / 100), 2) : 0.0;
        $finalAmount = round($subtotal + $taxAmt, 2);

        $orderNum = (string) random_int(10000000, 99999999);
        $dueDate  = date('Y-m-d', strtotime($meta['due']));
        $invDueDays = max(0, (int) Settings::get('invoice_due_days', '7'));
        $orderNotes = trim((string) ($_POST['order_notes'] ?? ''));

        $createdServiceId = 0;
        $invoiceId = Database::transaction(static function () use ($clientId, $pid, $domain, $cycle, $gateway, $promo, $discountedProduct, $subtotal, $taxAmt, $taxRate, $finalAmount, $orderNum, $dueDate, $invDueDays, $orderNotes, $product, $extraItems, $bundledDomain, $savedConfigOpts, &$createdServiceId): int {
            Database::execute(
                'INSERT INTO invoices (client_id, date_created, due_date, subtotal, tax, tax_rate, total, payment_method, status)
                 VALUES (:cid, CURDATE(), DATE_ADD(CURDATE(), INTERVAL :dueDays DAY), :sub, :tax, :tr, :tot, :pm, :st)',
                ['cid' => $clientId, 'dueDays' => $invDueDays, 'sub' => $subtotal, 'tax' => $taxAmt, 'tr' => $taxRate, 'tot' => $finalAmount, 'pm' => $gateway, 'st' => $finalAmount <= 0 ? 'Paid' : 'Unpaid']
            );
            $invId = (int) Database::lastInsertId();
            $invNum = 'INV-' . str_pad((string) $invId, 5, '0', STR_PAD_LEFT);
            Database::execute('UPDATE invoices SET invoice_num = :n WHERE id = :id', ['n' => $invNum, 'id' => $invId]);

            Database::execute(
                'INSERT INTO orders (order_num, client_id, invoice_id, payment_method, amount, promo_code, status, ip_address)
                 VALUES (:num, :cid, :iid, :pm, :amt, :pr, "Pending", :ip)',
                ['num' => $orderNum, 'cid' => $clientId, 'iid' => $invId, 'pm' => $gateway, 'amt' => $finalAmount, 'pr' => $promo, 'ip' => client_ip()]
            );
            $orderId = (int) Database::lastInsertId();

            $assignedSrv = ProvisioningService::pickDefaultServer((string) ($product['server_module'] ?: 'boostoncp'), (int) ($product['server_group_id'] ?? 0));
            $assignedSrvId = $assignedSrv ? (int) $assignedSrv['id'] : null;
            $svcUser = 'u' . $clientId . substr(bin2hex(random_bytes(3)), 0, 5);
            $svcPassEnc = defined('APP_KEY') && APP_KEY !== '' ? Crypto::encrypt(bin2hex(random_bytes(6)), APP_KEY) : '';
            $svcAmount = round($discountedProduct + $configOptsTotal, 2);
            Database::execute(
                'INSERT INTO hosting_services (client_id, order_id, product_id, server_id, domain, username, password_enc, billing_cycle, first_payment_amount, amount, next_due_date, status)
                 VALUES (:cid, :oid, :pid, :sid, :dom, :u, :p, :cyc, :fpa, :amt, :due, "Pending")',
                ['cid' => $clientId, 'oid' => $orderId, 'pid' => $pid, 'sid' => $assignedSrvId, 'dom' => $domain, 'u' => $svcUser, 'p' => $svcPassEnc, 'cyc' => $cycle, 'fpa' => $svcAmount + $setupFee, 'amt' => $svcAmount, 'due' => $dueDate]
            );
            $serviceId = (int) Database::lastInsertId();
            $createdServiceId = $serviceId;

            if (!empty($product['stock_control'])) {
                Database::execute('UPDATE products SET qty = GREATEST(0, qty - 1) WHERE id = :id', ['id' => $pid]);
            }
            foreach ($savedConfigOpts as $sco) {
                Database::execute('INSERT INTO hosting_config_options (service_id, config_id, option_id, qty) VALUES (:s, :c, :o, :q)', ['s' => $serviceId, 'c' => $sco['config_id'], 'o' => $sco['option_id'], 'q' => $sco['qty']]);
            }

            $desc = $product['name'] . ($domain !== '' ? " - {$domain}" : '') . " ({$cycle})";
            Database::execute(
                'INSERT INTO invoice_items (invoice_id, client_id, rel_type, rel_id, description, amount, taxed) VALUES (:iid, :cid, "Hosting", :sid, :d, :a, 1)',
                ['iid' => $invId, 'cid' => $clientId, 'sid' => $serviceId, 'd' => $desc, 'a' => $discountedProduct]
            );
            foreach ($extraItems as $ei) {
                Database::execute(
                    'INSERT INTO invoice_items (invoice_id, client_id, rel_type, rel_id, description, amount, taxed) VALUES (:iid, :cid, :rt, :rid, :d, :a, 1)',
                    ['iid' => $invId, 'cid' => $clientId, 'rt' => $ei['rel_type'], 'rid' => $ei['rel_id'], 'd' => $ei['desc'], 'a' => $ei['amount']]
                );
            }
            if ($bundledDomain) {
                Database::execute(
                    'INSERT INTO domains (client_id, order_id, domain, registrar, registration_period, recurring_amount, registration_date, expiry_date, next_due_date, status)
                     VALUES (:cid, :oid, :dom, :reg, 1, :ren, CURDATE(), DATE_ADD(CURDATE(), INTERVAL 1 YEAR), DATE_ADD(CURDATE(), INTERVAL 1 YEAR), "Pending")',
                    ['cid' => $clientId, 'oid' => $orderId, 'dom' => $bundledDomain['domain'], 'reg' => $bundledDomain['registrar'], 'ren' => $bundledDomain['renew']]
                );
                $domId = (int) Database::lastInsertId();
                $domDesc = 'Domain ' . ucfirst($bundledDomain['mode']) . ' - ' . $bundledDomain['domain'] . ' (1 Year)' . ($bundledDomain['is_free'] ? ' [Free Domain]' : '');
                Database::execute(
                    'INSERT INTO invoice_items (invoice_id, client_id, rel_type, rel_id, description, amount, taxed) VALUES (:iid, :cid, "Domain", :did, :d, :a, 1)',
                    ['iid' => $invId, 'cid' => $clientId, 'did' => $domId, 'd' => $domDesc, 'a' => $bundledDomain['charge']]
                );
            }
            return $invId;
        });

        Cache::forget('admin:dashboard:stats');
        HookEngine::run('AfterShoppingCartCheckout', ['invoice_id' => $invoiceId]);
        if ($finalAmount <= 0) {
            ProvisioningService::provisionPaidInvoice($invoiceId);
        } elseif (($product['auto_setup'] ?? '') === 'on_order' && $createdServiceId > 0) {
            ProvisioningService::runAction($createdServiceId, 'CreateAccount');
        }
        $invNum = 'INV-' . str_pad((string) $invoiceId, 5, '0', STR_PAD_LEFT);
        $postedCustom = is_array($_POST['custom_field'] ?? null) ? $_POST['custom_field'] : [];
        $cfPairs = [];
        if (!empty($postedCustom)) {
            $pCustomDefs = Database::fetchAll('SELECT id, field_name, field_type FROM product_custom_fields WHERE product_id = :pid', ['pid' => $pid]);
            foreach ($pCustomDefs as $cfDef) {
                $cfKey = (int) $cfDef['id'];
                if (isset($postedCustom[$cfKey]) && trim((string) $postedCustom[$cfKey]) !== '') {
                    $rawCfVal = trim((string) $postedCustom[$cfKey]);
                    if ($createdServiceId > 0) {
                        Database::execute(
                            'INSERT INTO custom_field_values (field_id, rel_id, value) VALUES (:fid, :rid, :v)',
                            ['fid' => $cfKey, 'rid' => $createdServiceId, 'v' => $rawCfVal]
                        );
                    }
                    $cfVal = $cfDef['field_type'] === 'password' ? '***' : $rawCfVal;
                    $cfPairs[] = $cfDef['field_name'] . ': ' . substr($cfVal, 0, 100);
                }
            }
        }
        if ($orderNotes !== '' || !empty($cfPairs)) {
            $noteParts = [];
            if ($orderNotes !== '') $noteParts[] = 'Notes: ' . substr($orderNotes, 0, 300);
            if (!empty($cfPairs)) $noteParts[] = 'Fields [' . implode('; ', $cfPairs) . ']';
            Database::execute(
                'INSERT INTO activity_logs (client_id, description, ip_address, created_at) VALUES (:cid, :d, :ip, NOW())',
                ['cid' => $clientId, 'd' => "Order #{$orderNum} " . substr(implode(' | ', $noteParts), 0, 450), 'ip' => client_ip()]
            );
        }
        $ordDesc = $product['name'] . ($domain !== '' ? " - {$domain}" : '') . " ({$cycle})";
        MailerService::sendTemplate('Order Confirmation', $clientId, [
            'order_num'      => $orderNum,
            'order_details'  => $ordDesc,
            'order_amount'   => format_currency($finalAmount),
            'payment_method' => ucfirst($gateway),
            'invoice_url'    => app_url("client/invoices/{$invoiceId}"),
        ]);
        MailerService::sendTemplate('Invoice Created', $clientId, [
            'invoice_num' => $invNum,
            'total'       => format_currency($finalAmount),
            'due_date'    => format_date(date('Y-m-d', strtotime("+{$invDueDays} days")), true),
            'invoice_url' => app_url("client/invoices/{$invoiceId}"),
        ]);
        MailerService::sendAdminTemplate('Admin: New Order Notification', [
            'order_num'      => $orderNum,
            'customer_name'  => (string) ($client['email'] ?? ("Client #{$clientId}")),
            'order_details'  => $ordDesc,
            'order_amount'   => format_currency($finalAmount),
            'payment_method' => ucfirst($gateway),
        ]);
        $redirMode = Settings::get('auto_redirect_checkout', 'invoice');
        if ($redirMode === 'complete') {
            flash('success', "Order #{$orderNum} placed successfully!");
            redirect(app_url("client/invoices/{$invoiceId}"));
        }
        $autopay = ($finalAmount > 0 && $redirMode === 'gateway') ? '?autopay=1' : '';
        redirect(app_url("client/invoices/{$invoiceId}{$autopay}"));
    }

    public function addToCart(): void
    {
        if (!isset($_SESSION['_bb_cart']) || !is_array($_SESSION['_bb_cart'])) {
            $_SESSION['_bb_cart'] = [];
        }
        $cartType = trim((string) ($_POST['cart_type'] ?? ''));
        $pid = (int) ($_POST['product_id'] ?? 0);

        if ($cartType === 'domain_renew') {
            $client = Auth::requireClient();
            $domId = (int) ($_POST['domain_id'] ?? 0);
            $years = max(1, min(5, (int) ($_POST['years'] ?? 1)));
            $domRow = Database::fetchOne(
                'SELECT * FROM domains WHERE id = :id AND client_id = :cid LIMIT 1',
                ['id' => $domId, 'cid' => (int) $client['id']]
            );
            if (!$domRow) {
                flash('error', 'Domain not found.');
                redirect(app_url('client/domains'));
            }
            $_SESSION['_bb_cart'][] = [
                'type'      => 'domain_renew',
                'domain_id' => $domId,
                'domain'    => (string) $domRow['domain'],
                'years'     => $years,
            ];
            flash('success', $domRow['domain'] . ' renewal added to cart.');
            redirect(app_url('cart/view'));
        }

        if ($pid > 0) {
            $product = Database::fetchOne('SELECT * FROM products WHERE id = :id AND hidden = 0 LIMIT 1', ['id' => $pid]);
            if (!$product) {
                flash('error', 'Product not found.');
                redirect(app_url('cart'));
            }
            if (!empty($product['stock_control']) && (int) ($product['qty'] ?? 0) <= 0) {
                flash('error', 'This product is currently out of stock.');
                redirect(app_url("cart/configure/{$pid}"));
            }
            $domainMode = trim((string) ($_POST['domain_mode'] ?? 'existing'));
            $domain = '';
            if ($domainMode === 'register' || $domainMode === 'transfer') {
                $sld = preg_replace('/[^a-z0-9-]/i', '', strtolower(trim((string) ($_POST['domain_sld'] ?? ''))));
                $tld = '.' . ltrim(strtolower(trim((string) ($_POST['domain_tld'] ?? '.com'))), '.');
                if ($sld !== '' && strlen($tld) > 1) {
                    $domain = $sld . $tld;
                }
            } elseif ($domainMode === 'vps_subdomain') {
                $prefix = preg_replace('/[^a-z0-9-]/i', '', strtolower(trim((string) ($_POST['hostname_prefix'] ?? ''))));
                $baseDom = strtolower(trim((string) ($_POST['hostname_base_domain'] ?? '')));
                if ($prefix !== '' && $baseDom !== '') {
                    $domain = $prefix . '.' . $baseDom;
                }
            } elseif ($domainMode === 'vps_custom') {
                $domain = strtolower(trim((string) ($_POST['custom_hostname'] ?? '')));
            } else {
                $domain = strtolower(trim((string) ($_POST['existing_domain'] ?? '')));
            }
            $epp = trim((string) ($_POST['epp_code'] ?? ''));
            $domain = strtolower(trim($domain));
            $modCfg = json_decode((string) ($product['module_config'] ?? '{}'), true) ?: [];
            $isServerProduct = ($product['type'] ?? '') === 'server'
                || strtolower((string) ($product['server_module'] ?? '')) === 'virtualizor';
            $requireDomain = isset($modCfg['require_domain']) ? !empty($modCfg['require_domain']) : !$isServerProduct;
            if ($requireDomain && $domain === '') {
                flash('error', 'Please enter or select a domain name for this service.');
                redirect(app_url("cart/configure/{$pid}"));
            }
            if ($domainMode === 'transfer' && strlen($epp) < 4) {
                flash('error', 'A valid EPP / Authorization Code is required for domain transfer.');
                redirect(app_url("cart/configure/{$pid}"));
            }

            $_SESSION['_bb_cart'][] = [
                'type'          => 'product',
                'product_id'    => $pid,
                'billing_cycle' => trim((string) ($_POST['billing_cycle'] ?? 'Monthly')),
                'domain'        => $domain,
                'domain_mode'   => $domainMode,
                'epp_code'      => $epp,
                'config_opt'    => is_array($_POST['config_opt'] ?? null) ? $_POST['config_opt'] : [],
                'addons'        => is_array($_POST['addons'] ?? null) ? array_map('intval', $_POST['addons']) : [],
                'custom_field'  => is_array($_POST['custom_field'] ?? null) ? $_POST['custom_field'] : [],
                'order_notes'   => trim((string) ($_POST['order_notes'] ?? '')),
            ];
            flash('success', $product['name'] . ' added to cart.');
            redirect(($_POST['after_add'] ?? '') === 'continue' ? app_url('cart') : app_url('cart/view'));
        }

        // Domain-only cart item
        $isAjax = strtolower((string) ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '')) === 'xmlhttprequest';
        $domain = strtolower(trim((string) ($_POST['domain'] ?? '')));
        $mode   = ($_POST['mode'] ?? 'register') === 'transfer' ? 'transfer' : 'register';
        $years  = max(1, min(5, (int) ($_POST['years'] ?? 1)));
        $epp    = trim((string) ($_POST['epp_code'] ?? ''));
        if (!preg_match('/^[a-z0-9-]+(\.[a-z0-9-]{2,})+$/i', $domain)) {
            if ($isAjax) json_response(['ok' => false, 'message' => 'Please enter a valid domain name.']);
            flash('error', 'Please enter a valid domain name.');
            redirect(app_url('cart/domains'));
        }
        if ($mode === 'transfer' && strlen($epp) < 4) {
            if ($isAjax) json_response(['ok' => false, 'message' => 'EPP / Authorization Code is required for transfers (configure it below before adding).']);
            flash('error', 'A valid EPP / Authorization Code is required for domain transfer.');
            redirect(app_url('cart/domains?domain=' . urlencode($domain) . '&mode=transfer'));
        }
        $useDefNs = !empty($_POST['use_default_ns']);
        $ns1 = $useDefNs ? trim(Settings::get('default_ns1', '')) : trim((string) ($_POST['ns1'] ?? Settings::get('default_ns1', '')));
        $ns2 = $useDefNs ? trim(Settings::get('default_ns2', '')) : trim((string) ($_POST['ns2'] ?? Settings::get('default_ns2', '')));
        $addons = array_values(array_filter([
            (Settings::get('domain_dns_enabled', '1') === '1' && !empty($_POST['dom_addon_dns'])) ? 'DNS Management' : null,
            (Settings::get('domain_email_enabled', '1') === '1' && !empty($_POST['dom_addon_email'])) ? 'Email Forwarding' : null,
            (Settings::get('domain_idprotect_enabled', '1') === '1' && !empty($_POST['dom_addon_idprotect'])) ? 'ID Protection' : null,
        ]));

        $replaced = false;
        foreach ($_SESSION['_bb_cart'] as &$exItem) {
            if (($exItem['type'] ?? '') === 'domain' && strtolower((string) ($exItem['domain'] ?? '')) === $domain) {
                $exItem['mode'] = $mode;
                $exItem['years'] = $years;
                $exItem['epp_code'] = $epp;
                $exItem['ns1'] = $ns1;
                $exItem['ns2'] = $ns2;
                $exItem['dom_addons'] = $addons;
                $replaced = true;
                break;
            }
        }
        unset($exItem);
        if (!$replaced) {
            $_SESSION['_bb_cart'][] = [
                'type'       => 'domain',
                'domain'     => $domain,
                'mode'       => $mode,
                'years'      => $years,
                'epp_code'   => $epp,
                'ns1'        => $ns1,
                'ns2'        => $ns2,
                'dom_addons' => $addons,
            ];
        }
        if ($isAjax) {
            json_response(['ok' => true, 'cart_count' => count($_SESSION['_bb_cart']), 'domain' => $domain, 'message' => "{$domain} added to cart."]);
        }
        flash('success', "{$domain} added to cart.");
        redirect(($_POST['after_add'] ?? '') === 'continue' ? app_url('cart/domains') : app_url('cart/view'));
    }

    public function updateCartYears(): void
    {
        $idx = (int) ($_POST['idx'] ?? -1);
        $yrs = max(1, min(5, (int) ($_POST['years'] ?? 1)));
        if (isset($_SESSION['_bb_cart'][$idx]) && in_array($_SESSION['_bb_cart'][$idx]['type'] ?? '', ['domain', 'domain_renew'], true)) {
            $_SESSION['_bb_cart'][$idx]['years'] = $yrs;
            flash('success', 'Registration period updated.');
        }
        redirect(app_url('cart/view'));
    }

    private function resolveCheckoutClient(int $curId, string $failUrl): int
    {
        $authMode = (string) ($_POST['auth_mode'] ?? 'register');
        if ($authMode === 'login') {
            $email = trim((string) ($_POST['login_email'] ?? ''));
            $pass  = (string) ($_POST['login_password'] ?? '');
            $status = Auth::attemptClientStatus($email, $pass);
            if ($status === 'unverified') {
                flash('error', 'Please verify your email address before signing in.');
                redirect(app_url('login'));
            }
            if ($status === '2fa') {
                $_SESSION['_bb_after_login_url'] = $failUrl;
                flash('error', 'Two-Factor Authentication is enabled on your account. Please enter your 6-digit code to return to checkout.');
                redirect(app_url('2fa'));
            }
            if ($status !== 'ok') {
                flash('error', 'Invalid email or password. Please check your credentials and try again.');
                redirect($failUrl);
            }
            $cl = Auth::client();
            return (int) ($cl['id'] ?? 0);
        }

        $first = trim((string) ($_POST['first_name'] ?? ''));
        $last  = trim((string) ($_POST['last_name'] ?? ''));
        $comp  = trim((string) ($_POST['company_name'] ?? ''));
        $email = trim((string) ($_POST['email'] ?? ''));
        $phone = trim((string) ($_POST['phone'] ?? ''));
        $addr1 = trim((string) ($_POST['address1'] ?? ''));
        $city  = trim((string) ($_POST['city'] ?? ''));
        $state = trim((string) ($_POST['state'] ?? ''));
        $zip   = trim((string) ($_POST['postcode'] ?? ''));
        $ctry  = strtoupper(substr(preg_replace('/[^a-z]/i', '', (string) ($_POST['country'] ?? Settings::get('default_country', 'BD'))), 0, 2)) ?: 'BD';
        $pass  = (string) ($_POST['password'] ?? '');
        $pwErr = check_password_policy($pass);
        if ($first === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || $pwErr !== null) {
            flash('error', $pwErr ?: 'Please sign in or enter valid registration details.');
            redirect($failUrl);
        }
        if ($phone === '' || $addr1 === '' || $city === '' || $zip === '') {
            flash('error', 'Please fill in your Phone Number and Billing Address (Street, City, Postcode).');
            redirect($failUrl);
        }
        if (Database::fetchColumn('SELECT id FROM clients WHERE LOWER(email) = :e LIMIT 1', ['e' => strtolower($email)])) {
            flash('error', 'An account with this email already exists. Switch to the "Existing Customer" tab above to sign in.');
            redirect($failUrl);
        }
        $verifyEnabled = Settings::get('enable_email_verification', '1') === '1';
        Database::execute(
            'INSERT INTO clients (first_name, last_name, company_name, email, email_verified, password_hash, address1, city, state, postcode, country, phone, currency_id, status, created_at)
             VALUES (:fn, :ln, :co, :em, :ev, :pw, :a1, :ct, :st, :zp, :cn, :ph, :cur, "Active", NOW())',
            [
                'fn'  => $first,
                'ln'  => $last,
                'co'  => $comp,
                'em'  => $email,
                'ev'  => $verifyEnabled ? 0 : 1,
                'pw'  => Auth::hashPassword($pass),
                'a1'  => $addr1,
                'ct'  => $city,
                'st'  => $state,
                'zp'  => $zip,
                'cn'  => $ctry,
                'ph'  => $phone,
                'cur' => $curId,
            ]
        );
        $clientId = (int) Database::lastInsertId();
        \App\Services\AffiliateService::attributeSignup($clientId);
        Cache::forget('admin:dashboard:stats');
        HookEngine::run('ClientAdd', ['client_id' => $clientId, 'email' => $email]);
        MailerService::sendTemplate('Client Signup Welcome Email', $clientId);
        if ($verifyEnabled) {
            ClientAuthController::issueEmailVerification($clientId);
        }
        Auth::loginClientById($clientId);
        return $clientId;
    }

    public function removeFromCart(array $params): void
    {
        $idx = (int) ($params['idx'] ?? -1);
        if (isset($_SESSION['_bb_cart'][$idx])) {
            unset($_SESSION['_bb_cart'][$idx]);
            $_SESSION['_bb_cart'] = array_values($_SESSION['_bb_cart']);
            flash('success', 'Item removed from cart.');
        }
        redirect(app_url('cart/view'));
    }

    public function emptyCart(): void
    {
        $_SESSION['_bb_cart'] = [];
        flash('success', 'Shopping cart cleared.');
        redirect(app_url('cart/view'));
    }

    private function priceCartItems(array $cart, int $curId): array
    {
        $cycleMap = [
            'Monthly'       => ['col' => 'monthly', 'mult' => 1, 'due' => '+1 month'],
            'Quarterly'     => ['col' => 'quarterly', 'mult' => 3, 'due' => '+3 months'],
            'Semi-Annually' => ['col' => 'semiannually', 'mult' => 6, 'due' => '+6 months'],
            'Annually'      => ['col' => 'annually', 'mult' => 12, 'due' => '+1 year'],
            'Biennially'    => ['col' => 'biennially', 'mult' => 24, 'due' => '+2 years'],
            'Triennially'   => ['col' => 'triennially', 'mult' => 36, 'due' => '+3 years'],
            'One Time'      => ['col' => 'monthly', 'mult' => 1, 'due' => '+10 years'],
            'Free Account'  => ['col' => 'free', 'mult' => 1, 'due' => '+10 years'],
        ];
        $allAddons = Database::fetchAll('SELECT * FROM product_addons WHERE hidden = 0');
        $priced = [];
        $subtotal = 0.0;

        foreach ($cart as $idx => $item) {
            $type = (string) ($item['type'] ?? '');
            if ($type === 'domain') {
                $dom = (string) $item['domain'];
                $yrs = max(1, min(5, (int) ($item['years'] ?? 1)));
                $mode = ($item['mode'] ?? 'register') === 'transfer' ? 'transfer' : 'register';
                $tld = '.' . strtolower(explode('.', $dom, 2)[1] ?? 'com');
                $tldRow = Database::fetchOne('SELECT * FROM domain_pricing WHERE LOWER(tld) = :t LIMIT 1', ['t' => $tld]);
                $unit = convert_currency((float) ($mode === 'transfer' ? ($tldRow['transfer_price'] ?? 12.99) : ($tldRow['register_price'] ?? 12.99)));
                $ren  = convert_currency((float) ($tldRow['renew_price'] ?? ($tldRow['register_price'] ?? 13.99)));
                $domAddons = array_values(array_filter((array) ($item['dom_addons'] ?? [])));
                $hasDns    = in_array('DNS Management', $domAddons, true) ? 1 : 0;
                $hasEmail  = in_array('Email Forwarding', $domAddons, true) ? 1 : 0;
                $hasIdp    = in_array('ID Protection', $domAddons, true) ? 1 : 0;
                $dnsCost   = $hasDns ? convert_currency(max(0.0, (float) Settings::get('domain_dns_price', '0.00'))) : 0.0;
                $emCost    = $hasEmail ? convert_currency(max(0.0, (float) Settings::get('domain_email_price', '0.00'))) : 0.0;
                $idProtCost = $hasIdp ? convert_currency(max(0.0, (float) Settings::get('domain_idprotect_price', '2.00'))) : 0.0;
                $addonsUnit = $dnsCost + $emCost + $idProtCost;
                $lineTotal = round(($unit + $addonsUnit) * $yrs, 2);
                $subtotal += $lineTotal;
                $priced[] = [
                    'idx'          => $idx,
                    'type'         => 'domain',
                    'title'        => ($mode === 'transfer' ? 'Domain Transfer' : 'Domain Registration') . " — {$dom}",
                    'meta'         => "{$yrs} Year(s)" . (!empty($domAddons) ? ' + ' . implode(', ', $domAddons) : ''),
                    'years'        => $yrs,
                    'unit'         => round($unit + $addonsUnit, 2),
                    'amount'       => $lineTotal,
                    'recurring'    => round($ren + $addonsUnit, 2),
                    'registrar'    => (string) ($tldRow['registrar'] ?? 'manual'),
                    'has_dns'      => $hasDns,
                    'has_email'    => $hasEmail,
                    'has_idprotect'=> $hasIdp,
                    'raw'          => $item,
                ];
            } elseif ($type === 'domain_renew') {
                $dom = (string) $item['domain'];
                $yrs = max(1, min(5, (int) ($item['years'] ?? 1)));
                $tld = '.' . strtolower(explode('.', $dom, 2)[1] ?? 'com');
                $tldRow = Database::fetchOne('SELECT * FROM domain_pricing WHERE LOWER(tld) = :t LIMIT 1', ['t' => $tld]);
                $domDb = Database::fetchOne('SELECT recurring_amount FROM domains WHERE id = :id LIMIT 1', ['id' => (int) ($item['domain_id'] ?? 0)]);
                $unit = $tldRow ? convert_currency((float) ($tldRow['renew_price'] ?? 12.99)) : (float) ($domDb['recurring_amount'] ?? convert_currency(12.99));
                $lineTotal = round($unit * $yrs, 2);
                $subtotal += $lineTotal;
                $priced[] = [
                    'idx'    => $idx,
                    'type'   => 'domain_renew',
                    'title'  => "Domain Renewal — {$dom}",
                    'meta'   => "{$yrs} Year(s)",
                    'amount' => $lineTotal,
                    'raw'    => $item,
                ];
            } elseif ($type === 'product') {
                $pid = (int) ($item['product_id'] ?? 0);
                $product = Database::fetchOne(
                    'SELECT p.*, pp.setup_fee, pp.monthly, pp.quarterly, pp.semiannually, pp.annually, pp.biennially, pp.triennially,
                            pp_c.setup_fee AS c_setup, pp_c.monthly AS c_monthly, pp_c.quarterly AS c_quarterly, pp_c.semiannually AS c_semiannually, pp_c.annually AS c_annually, pp_c.biennially AS c_biennially, pp_c.triennially AS c_triennially
                     FROM products p
                     LEFT JOIN product_pricing pp ON pp.product_id = p.id AND pp.currency_id = 1
                     LEFT JOIN product_pricing pp_c ON pp_c.product_id = p.id AND pp_c.currency_id = :cur
                     WHERE p.id = :id LIMIT 1',
                    ['id' => $pid, 'cur' => $curId]
                );
                if (!$product) continue;
                $cycle = (string) ($item['billing_cycle'] ?? 'Monthly');
                if (!isset($cycleMap[$cycle])) $cycle = 'Monthly';
                $meta = $cycleMap[$cycle];
                $resolvePrice = static function (string $col) use ($product, $curId): float {
                    if ($col === 'free') return 0.0;
                    $cv = $product['c_' . $col] ?? null;
                    if ($curId !== 1 && $cv !== null && (float) $cv >= 0) return (float) $cv;
                    $bv = (float) ($product[$col] ?? -1);
                    return $bv >= 0 ? convert_currency($bv) : 0.0;
                };
                $baseAmt  = ($product['pay_type'] ?? 'recurring') === 'free' ? 0.0 : $resolvePrice($meta['col']);
                $setupFee = ($product['pay_type'] ?? 'recurring') === 'free' ? 0.0 : max(0.0, $resolvePrice('setup_fee'));
                $postedOpts = is_array($item['config_opt'] ?? null) ? $item['config_opt'] : [];
                $evalOpts = ConfigOptionsService::evaluatePostedOptions($postedOpts, $cycle, (int) $product['id'], true);
                $extras = $evalOpts['items'];
                $savedOpts = $evalOpts['saved'];
                $configTotal = (float) $evalOpts['total'];
                $extraSum = $configTotal;
                foreach ((array) ($item['addons'] ?? []) as $adId) {
                    foreach ($allAddons as $ad) {
                        if ((int) $ad['id'] === (int) $adId) {
                            $amt = convert_currency((float) $ad['price']);
                            $extraSum += $amt;
                            $extras[] = ['rel_type' => 'Addon', 'rel_id' => (int) $ad['id'], 'desc' => 'Addon: ' . $ad['name'], 'amount' => $amt, 'addon_name' => (string) $ad['name'], 'addon_cycle' => (string) ($ad['billing_cycle'] ?? 'Monthly')];
                        }
                    }
                }
                $domCharge = 0.0;
                $domBundled = null;
                $dom = (string) ($item['domain'] ?? '');
                $dMode = (string) ($item['domain_mode'] ?? 'existing');
                if (($dMode === 'register' || $dMode === 'transfer') && str_contains($dom, '.')) {
                    $dTld = '.' . strtolower(explode('.', $dom, 2)[1]);
                    $tldRow = Database::fetchOne('SELECT * FROM domain_pricing WHERE LOWER(tld) = :t LIMIT 1', ['t' => $dTld]);
                    $mc = json_decode((string) ($product['module_config'] ?? '{}'), true) ?: [];
                    $fType = (string) ($mc['free_domain_type'] ?? 'none');
                    $fTerms = (array) ($mc['free_domain_terms'] ?? []);
                    $rawFTlds = $mc['free_domain_tlds'] ?? [];
                    $fTlds = is_array($rawFTlds)
                        ? array_map(static fn($x) => '.' . ltrim(strtolower(trim((string) $x)), '.'), $rawFTlds)
                        : array_map(static fn($x) => '.' . ltrim(strtolower(trim((string) $x)), '.'), array_filter(explode(',', (string) $rawFTlds)));
                    $isFree = in_array($fType, ['once', 'recurring'], true) && (empty($fTerms) || in_array($cycle, $fTerms, true)) && (empty($fTlds) || in_array($dTld, $fTlds, true));
                    $regCost = convert_currency((float) ($dMode === 'transfer' ? ($tldRow['transfer_price'] ?? 12.99) : ($tldRow['register_price'] ?? 12.99)));
                    $renCost = convert_currency((float) ($tldRow['renew_price'] ?? ($tldRow['register_price'] ?? 13.99)));
                    $domCharge = $isFree ? 0.0 : round($regCost, 2);
                    $domBundled = ['domain' => $dom, 'mode' => $dMode, 'registrar' => (string) ($tldRow['registrar'] ?? 'manual'), 'renew' => ($fType === 'recurring' && $isFree) ? 0.0 : round($renCost, 2), 'charge' => $domCharge, 'is_free' => $isFree];
                }
                $lineTotal = round($baseAmt + $setupFee + $extraSum + $domCharge, 2);
                $subtotal += $lineTotal;
                $priced[] = [
                    'idx'          => $idx,
                    'type'         => 'product',
                    'product'      => $product,
                    'title'        => $product['name'] . ($dom !== '' ? " ({$dom})" : ''),
                    'meta'         => $cycle . ($setupFee > 0 ? ' + Setup ' . format_currency($setupFee) : '') . ($domBundled ? ' + Domain' . ($domBundled['is_free'] ? ' (FREE)' : '') : ''),
                    'base'         => $baseAmt,
                    'config_total' => $configTotal,
                    'setup'        => $setupFee,
                    'extras'       => $extras,
                    'saved_opts'   => $savedOpts,
                    'bundled_dom'  => $domBundled,
                    'due_offset'   => $meta['due'],
                    'cycle'        => $cycle,
                    'amount'       => $lineTotal,
                    'raw'          => $item,
                ];
            }
        }
        return ['items' => $priced, 'subtotal' => round($subtotal, 2)];
    }

    public function viewCart(): void
    {
        $cart = is_array($_SESSION['_bb_cart'] ?? null) ? $_SESSION['_bb_cart'] : [];
        $cur = active_currency();
        $curId = (int) ($cur['id'] ?? 1);
        $client = Auth::client();
        $calc = $this->priceCartItems($cart, $curId);
        $taxRule = $this->resolveTaxRule($client ? (int) $client['id'] : 0);

        Theme::orderform('view_cart', [
            'pageTitle'   => 'Shopping Cart & Checkout',
            'companyName' => Settings::get('company_name', 'Booston Billing'),
            'items'       => $calc['items'],
            'subtotal'    => $calc['subtotal'],
            'taxRule'     => $taxRule,
            'client'      => $client,
            'gateways'    => $this->activeGateways(),
            'success'     => flash('success'),
            'error'       => flash('error'),
        ]);
    }

    public function checkoutCart(): void
    {
        $cart = is_array($_SESSION['_bb_cart'] ?? null) ? $_SESSION['_bb_cart'] : [];
        if (empty($cart)) {
            flash('error', 'Your shopping cart is empty.');
            redirect(app_url('cart'));
        }
        if (Settings::get('enable_tos', '0') === '1' && empty($_POST['tos_agreed'])) {
            flash('error', 'You must accept the Terms of Service.');
            redirect(app_url('cart/view'));
        }

        $cur = active_currency();
        $curId = (int) ($cur['id'] ?? 1);
        $client = Auth::client();
        $clientId = $client ? (int) $client['id'] : $this->resolveCheckoutClient($curId, app_url('cart/view'));

        $calc = $this->priceCartItems($cart, $curId);
        $subtotal = $calc['subtotal'];
        $promo = strtoupper(trim((string) ($_POST['promo_code'] ?? '')));
        $discount = 0.0;
        if ($promo !== '') {
            $pRow = Database::fetchOne('SELECT * FROM promotions WHERE UPPER(code) = :c LIMIT 1', ['c' => $promo]);
            if ($pRow && (empty($pRow['expiration_date']) || $pRow['expiration_date'] >= date('Y-m-d'))) {
                if ($pRow['type'] === 'Percentage') {
                    $discount = round($subtotal * ((float) $pRow['value'] / 100), 2);
                } elseif ($pRow['type'] === 'Fixed Amount') {
                    $discount = min($subtotal, convert_currency((float) $pRow['value']));
                }
                if ($discount > 0) {
                    Database::execute('UPDATE promotions SET uses = uses + 1 WHERE id = :id', ['id' => (int) $pRow['id']]);
                }
            }
        }

        $taxable = max(0.0, round($subtotal - $discount, 2));
        $taxRule = $this->resolveTaxRule($clientId);
        $taxRate = (float) ($taxRule['rate'] ?? 0);
        $taxAmt  = $taxRate > 0 ? round($taxable * ($taxRate / 100), 2) : 0.0;
        $total   = round($taxable + $taxAmt, 2);
        $gateway = preg_replace('/[^a-z0-9_]/i', '', (string) ($_POST['payment_method'] ?? 'banktransfer'));
        $orderNum = (string) random_int(10000000, 99999999);
        $dueDays  = max(0, (int) Settings::get('invoice_due_days', '7'));

        $onOrderSvcIds = [];
        $invoiceId = Database::transaction(static function () use ($clientId, $calc, $discount, $promo, $taxable, $taxAmt, $taxRate, $total, $gateway, $orderNum, $dueDays, &$onOrderSvcIds): int {
            Database::execute(
                'INSERT INTO invoices (client_id, date_created, due_date, subtotal, tax, tax_rate, total, payment_method, status)
                 VALUES (:cid, CURDATE(), DATE_ADD(CURDATE(), INTERVAL :dueDays DAY), :sub, :tax, :tr, :tot, :pm, :st)',
                ['cid' => $clientId, 'dueDays' => $dueDays, 'sub' => $taxable, 'tax' => $taxAmt, 'tr' => $taxRate, 'tot' => $total, 'pm' => $gateway, 'st' => $total <= 0 ? 'Paid' : 'Unpaid']
            );
            $invId = (int) Database::lastInsertId();
            $invNum = 'INV-' . str_pad((string) $invId, 5, '0', STR_PAD_LEFT);
            Database::execute('UPDATE invoices SET invoice_num = :n WHERE id = :id', ['n' => $invNum, 'id' => $invId]);

            $eppNotes = '';
            foreach ($calc['items'] as $ci) {
                if (!empty($ci['raw']['epp_code'])) {
                    $eppNotes = 'EPP:' . trim((string) $ci['raw']['epp_code']);
                    break;
                }
            }
            Database::execute(
                'INSERT INTO orders (order_num, client_id, invoice_id, payment_method, amount, promo_code, status, ip_address, notes)
                 VALUES (:num, :cid, :iid, :pm, :amt, :pr, "Pending", :ip, :notes)',
                ['num' => $orderNum, 'cid' => $clientId, 'iid' => $invId, 'pm' => $gateway, 'amt' => $total, 'pr' => $promo, 'ip' => client_ip(), 'notes' => $eppNotes]
            );
            $orderId = (int) Database::lastInsertId();

            foreach ($calc['items'] as $it) {
                if ($it['type'] === 'domain') {
                    $r = $it['raw'];
                    $yrs = (int) $r['years'];
                    Database::execute(
                        'INSERT INTO domains (client_id, order_id, domain, registrar, registration_period, recurring_amount, registration_date, expiry_date, next_due_date, status, ns1, ns2, registrar_lock, dns_management, email_forwarding, id_protection)
                         VALUES (:cid, :oid, :dom, :reg, :yrs, :rec, CURDATE(), DATE_ADD(CURDATE(), INTERVAL :yrs2 YEAR), DATE_ADD(CURDATE(), INTERVAL :yrs3 YEAR), "Pending", :n1, :n2, 1, :dns, :em, :idp)',
                        ['cid' => $clientId, 'oid' => $orderId, 'dom' => $r['domain'], 'reg' => $it['registrar'], 'yrs' => $yrs, 'rec' => $it['recurring'], 'yrs2' => $yrs, 'yrs3' => $yrs, 'n1' => $r['ns1'] ?? '', 'n2' => $r['ns2'] ?? '', 'dns' => (int) ($it['has_dns'] ?? 0), 'em' => (int) ($it['has_email'] ?? 0), 'idp' => (int) ($it['has_idprotect'] ?? 0)]
                    );
                    $domId = (int) Database::lastInsertId();
                    Database::execute(
                        'INSERT INTO invoice_items (invoice_id, client_id, rel_type, rel_id, description, amount, taxed) VALUES (:iid, :cid, "Domain", :did, :d, :a, 1)',
                        ['iid' => $invId, 'cid' => $clientId, 'did' => $domId, 'd' => $it['title'] . ' (' . $it['meta'] . ')', 'a' => $it['amount']]
                    );
                } elseif ($it['type'] === 'domain_renew') {
                    $r = $it['raw'];
                    Database::execute(
                        'INSERT INTO invoice_items (invoice_id, client_id, rel_type, rel_id, description, amount, taxed) VALUES (:iid, :cid, "Domain", :did, :d, :a, 1)',
                        ['iid' => $invId, 'cid' => $clientId, 'did' => (int) $r['domain_id'], 'd' => $it['title'] . ' (' . $it['meta'] . ')', 'a' => $it['amount']]
                    );
                } elseif ($it['type'] === 'product') {
                    $p = $it['product'];
                    $r = $it['raw'];
                    $dueDate = date('Y-m-d', strtotime($it['due_offset']));
                    $assignedSrv = ProvisioningService::pickDefaultServer((string) ($p['server_module'] ?: 'boostoncp'), (int) ($p['server_group_id'] ?? 0));
                    $assignedSrvId = $assignedSrv ? (int) $assignedSrv['id'] : null;
                    $domClean = preg_replace('/[^a-z0-9]/', '', explode('.', strtolower((string) $r['domain']))[0]);
                    $uname = ($domClean !== '' && ctype_alpha($domClean[0]))
                        ? (substr($domClean, 0, 6) . random_int(10, 99))
                        : ('u' . $clientId . substr(bin2hex(random_bytes(2)), 0, 4));
                    $svcPassEnc = defined('APP_KEY') && APP_KEY !== '' ? Crypto::encrypt(bin2hex(random_bytes(6)), APP_KEY) : '';
                    $svcAmount = round((float) $it['base'] + (float) ($it['config_total'] ?? 0), 2);
                    Database::execute(
                        'INSERT INTO hosting_services (client_id, order_id, product_id, server_id, domain, username, password_enc, billing_cycle, first_payment_amount, amount, next_due_date, status, notes)
                         VALUES (:cid, :oid, :pid, :sid, :dom, :un, :pw, :bc, :fpa, :amt, :ndd, "Pending", :notes)',
                        ['cid' => $clientId, 'oid' => $orderId, 'pid' => (int) $p['id'], 'sid' => $assignedSrvId, 'dom' => $r['domain'], 'un' => $uname, 'pw' => $svcPassEnc, 'bc' => $it['cycle'], 'fpa' => $it['amount'], 'amt' => $svcAmount, 'ndd' => $dueDate, 'notes' => $r['order_notes'] ?? '']
                    );
                    $svcId = (int) Database::lastInsertId();
                    if (($p['auto_setup'] ?? '') === 'on_order') {
                        $onOrderSvcIds[] = $svcId;
                    }
                    if (!empty($p['stock_control'])) {
                        Database::execute('UPDATE products SET qty = GREATEST(0, qty - 1) WHERE id = :id', ['id' => (int) $p['id']]);
                    }
                    foreach ($it['saved_opts'] as $so) {
                        Database::execute('INSERT INTO hosting_config_options (service_id, config_id, option_id, qty) VALUES (:sid, :cid, :oid, :q)', ['sid' => $svcId, 'cid' => $so['config_id'], 'oid' => $so['option_id'], 'q' => $so['qty']]);
                    }
                    $taxedFlag = !empty($p['apply_tax']) ? 1 : 0;
                    Database::execute(
                        'INSERT INTO invoice_items (invoice_id, client_id, rel_type, rel_id, description, amount, taxed) VALUES (:iid, :cid, "Hosting", :sid, :d, :a, :tx)',
                        ['iid' => $invId, 'cid' => $clientId, 'sid' => $svcId, 'd' => $p['name'] . ($r['domain'] !== '' ? " - {$r['domain']}" : '') . " ({$it['cycle']})", 'a' => $it['base'] + $it['setup'], 'tx' => $taxedFlag]
                    );
                    foreach ($it['extras'] as $ex) {
                        $exDesc = (string) $ex['desc'];
                        if (($ex['rel_type'] ?? '') === 'Addon' && (int) ($ex['rel_id'] ?? 0) > 0) {
                            $adCycle  = (string) ($ex['addon_cycle'] ?? 'Monthly');
                            $adOffset = ConfigOptionsService::cycleDateOffset($adCycle);
                            $adDue    = $adOffset !== null ? date('Y-m-d', strtotime($adOffset)) : null;
                            Database::execute(
                                'INSERT INTO hosting_addons (service_id, addon_id, name, billing_cycle, recurring, next_due_date, status) VALUES (:sid, :aid, :n, :bc, :rec, :due, "Pending")',
                                ['sid' => $svcId, 'aid' => (int) $ex['rel_id'], 'n' => (string) ($ex['addon_name'] ?? $exDesc), 'bc' => $adCycle, 'rec' => (float) $ex['amount'], 'due' => $adDue]
                            );
                            $haId = (int) Database::lastInsertId();
                            $exDesc .= " [ha:{$haId}]";
                        }
                        Database::execute('INSERT INTO invoice_items (invoice_id, client_id, rel_type, rel_id, description, amount, taxed) VALUES (:iid, :cid, :rt, :ri, :d, :a, :tx)', ['iid' => $invId, 'cid' => $clientId, 'rt' => $ex['rel_type'], 'ri' => $ex['rel_id'], 'd' => $exDesc, 'a' => $ex['amount'], 'tx' => $taxedFlag]);
                    }
                    if (!empty($it['bundled_dom'])) {
                        $bd = $it['bundled_dom'];
                        Database::execute(
                            'INSERT INTO domains (client_id, order_id, domain, registrar, registration_period, recurring_amount, registration_date, expiry_date, next_due_date, status, registrar_lock)
                             VALUES (:cid, :oid, :dom, :reg, 1, :rec, CURDATE(), DATE_ADD(CURDATE(), INTERVAL 1 YEAR), DATE_ADD(CURDATE(), INTERVAL 1 YEAR), "Pending", 1)',
                            ['cid' => $clientId, 'oid' => $orderId, 'dom' => $bd['domain'], 'reg' => $bd['registrar'], 'rec' => $bd['renew']]
                        );
                        $bDomId = (int) Database::lastInsertId();
                        Database::execute(
                            'INSERT INTO invoice_items (invoice_id, client_id, rel_type, rel_id, description, amount, taxed) VALUES (:iid, :cid, "Domain", :did, :d, :a, 1)',
                            ['iid' => $invId, 'cid' => $clientId, 'did' => $bDomId, 'd' => ($bd['mode'] === 'transfer' ? 'Domain Transfer' : 'Domain Registration') . " - {$bd['domain']}" . ($bd['is_free'] ? ' (Free Domain)' : ''), 'a' => $bd['charge']]
                        );
                    }
                }
            }
            if ($discount > 0) {
                Database::execute('INSERT INTO invoice_items (invoice_id, client_id, rel_type, rel_id, description, amount, taxed) VALUES (:iid, :cid, "Promo", NULL, :d, :a, 0)', ['iid' => $invId, 'cid' => $clientId, 'd' => "Promo Discount ({$promo})", 'a' => -$discount]);
            }
            return $invId;
        });

        $_SESSION['_bb_cart'] = [];
        Cache::forget('admin:dashboard:stats');
        HookEngine::run('AfterShoppingCartCheckout', ['invoice_id' => $invoiceId]);
        if ($total <= 0) {
            ProvisioningService::provisionPaidInvoice($invoiceId);
        } else {
            foreach ($onOrderSvcIds as $svId) {
                ProvisioningService::runAction($svId, 'CreateAccount');
            }
        }
        $invNum = 'INV-' . str_pad((string) $invoiceId, 5, '0', STR_PAD_LEFT);
        MailerService::sendTemplate('Order Confirmation', $clientId, ['order_num' => $orderNum, 'order_details' => count($calc['items']) . ' item(s)', 'order_amount' => format_currency($total), 'payment_method' => ucfirst($gateway), 'invoice_url' => app_url("client/invoices/{$invoiceId}")]);
        MailerService::sendTemplate('Invoice Created', $clientId, ['invoice_num' => $invNum, 'total' => format_currency($total), 'due_date' => format_date(date('Y-m-d', strtotime("+{$dueDays} days")), true), 'invoice_url' => app_url("client/invoices/{$invoiceId}")]);
        flash('success', "Order #{$orderNum} placed successfully!");
        $autopay = ($total > 0 && Settings::get('auto_redirect_checkout', 'invoice') === 'gateway') ? '?autopay=1' : '';
        redirect(app_url("client/invoices/{$invoiceId}{$autopay}"));
    }
}
