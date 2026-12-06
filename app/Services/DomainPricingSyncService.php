<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Cache;
use App\Core\Database;
use App\Core\Settings;

/**
 * Multi-Registrar Domain Wholesale Price Sync & Tiered Profit Engine.
 * Supports Porkbun, Namecheap, NameSilo, and ResellerClub pricing APIs,
 * tiered wholesale cost slabs, gateway fee recovery, psychological rounding,
 * dry-run previews, price-locked TLD protection, and scheduled cron execution.
 */
final class DomainPricingSyncService
{
    public const CFG_SETTING_KEY = 'domain_pricing_sync_cfg';
    public const API_PROVIDERS   = ['porkbun', 'namecheap', 'namesilo', 'resellerclub'];
    public const POPULAR_TLDS    = [
        'com', 'net', 'org', 'info', 'biz', 'xyz', 'io', 'co', 'ai', 'me',
        'dev', 'app', 'shop', 'online', 'site', 'store', 'cloud', 'top', 'tech', 'club',
        'co.uk', 'org.uk', 'uk', 'us', 'ca', 'de', 'in', 'pro', 'cc', 'tv',
    ];

    public static function defaultSortOrder(string $tld, int $fallback = 500): int
    {
        $bare = ltrim(strtolower(trim($tld)), '.');
        $idx = array_search($bare, self::POPULAR_TLDS, true);
        return $idx !== false ? ($idx + 1) : $fallback;
    }

    public static function listApiProviders(): array
    {
        $meta = [
            'porkbun' => [
                'name'      => 'Porkbun',
                'auth_note' => 'Public Pricing API v3 (Works without API key)',
            ],
            'namecheap' => [
                'name'      => 'Namecheap',
                'auth_note' => 'Requires Username, API Key & Server IP Whitelist',
            ],
            'namesilo' => [
                'name'      => 'NameSilo',
                'auth_note' => 'Requires Live/Sandbox API Key',
            ],
            'resellerclub' => [
                'name'      => 'ResellerClub',
                'auth_note' => 'Requires Reseller ID & API Key',
            ],
        ];

        $out = [];
        foreach (self::API_PROVIDERS as $slug) {
            $cfg = ModuleLoader::getRegistrarSettings($slug);
            $ready = match ($slug) {
                'porkbun'      => true,
                'namecheap'    => trim((string) ($cfg['Username'] ?? $cfg['SandboxUsername'] ?? '')) !== ''
                                  && trim((string) ($cfg['Password'] ?? $cfg['SandboxPassword'] ?? '')) !== '',
                'namesilo'     => trim((string) ($cfg['Live_API_Key'] ?? $cfg['Sandbox_API_Key'] ?? '')) !== '',
                'resellerclub' => trim((string) ($cfg['reseller_id'] ?? '')) !== ''
                                  && trim((string) ($cfg['api_key'] ?? '')) !== '',
                default        => false,
            };
            $out[] = [
                'id'        => $slug,
                'name'      => $meta[$slug]['name'],
                'auth_note' => $meta[$slug]['auth_note'],
                'ready'     => $ready,
            ];
        }
        return $out;
    }

    public static function getConfig(): array
    {
        $defaults = [
            'enabled'         => false,
            'provider'        => 'porkbun',
            'schedule'        => 'daily',
            'scope'           => 'existing',
            'gateway_fee_pct' => 2.5,
            'min_profit'      => 1.00,
            'rounding'        => '99',
            'last_run_at'     => '',
            'last_summary'    => '',
            'slabs'           => [
                ['min' => 0.00,  'max' => 3.00,  'pct' => 25.0, 'fixed' => 0.90, 'min_profit' => 1.00],
                ['min' => 3.01,  'max' => 15.00, 'pct' => 15.0, 'fixed' => 0.50, 'min_profit' => 1.50],
                ['min' => 15.01, 'max' => 35.00, 'pct' => 12.0, 'fixed' => 1.00, 'min_profit' => 2.50],
                ['min' => 35.01, 'max' => 99999, 'pct' => 8.0,  'fixed' => 2.00, 'min_profit' => 4.00],
            ],
        ];
        $raw = Settings::get(self::CFG_SETTING_KEY, '');
        $decoded = $raw !== '' ? json_decode($raw, true) : null;
        if (!is_array($decoded)) {
            return $defaults;
        }
        $merged = array_merge($defaults, $decoded);
        if (empty($merged['slabs']) || !is_array($merged['slabs'])) {
            $merged['slabs'] = $defaults['slabs'];
        }
        return $merged;
    }

    public static function saveConfig(array $cfg): void
    {
        Settings::set(self::CFG_SETTING_KEY, json_encode($cfg, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
    }

    public static function calculateSellPrice(float $wholesaleCost, array $cfg): array
    {
        if ($wholesaleCost <= 0) {
            return ['sell' => 0.0, 'profit' => 0.0];
        }

        $slabs = is_array($cfg['slabs'] ?? null) ? $cfg['slabs'] : [];
        $matched = null;
        foreach ($slabs as $s) {
            $min = (float) ($s['min'] ?? 0);
            $max = (float) ($s['max'] ?? 99999);
            if ($wholesaleCost >= $min && $wholesaleCost <= $max) {
                $matched = $s;
                break;
            }
        }
        if ($matched === null && !empty($slabs)) {
            $matched = end($slabs);
        }

        $pct        = (float) ($matched['pct'] ?? 15.0);
        $fixed      = (float) ($matched['fixed'] ?? 0.0);
        $slabFloor  = (float) ($matched['min_profit'] ?? 0.0);
        $globalMin  = (float) ($cfg['min_profit'] ?? 1.00);
        $gwPct      = max(0.0, min(20.0, (float) ($cfg['gateway_fee_pct'] ?? 0.0)));
        $floor      = max($globalMin, $slabFloor);

        $candidate     = $wholesaleCost + ($wholesaleCost * ($pct / 100.0)) + $fixed;
        $minNetTarget  = ($wholesaleCost + $floor) / max(0.5, 1.0 - ($gwPct / 100.0));
        $rawSell       = max($candidate, $minNetTarget);

        $rounding = (string) ($cfg['rounding'] ?? '99');
        $sell = match ($rounding) {
            '99'    => self::roundTo99($rawSell, $minNetTarget),
            '49_99' => self::roundTo49or99($rawSell, $minNetTarget),
            'whole' => (float) ceil($rawSell),
            default => round($rawSell, 2),
        };

        $netProfit = round(($sell * (1.0 - ($gwPct / 100.0))) - $wholesaleCost, 2);
        return ['sell' => round($sell, 2), 'profit' => $netProfit];
    }

    private static function roundTo99(float $val, float $floor): float
    {
        $r = floor($val) + 0.99;
        if ($r + 0.001 < $floor) {
            $r += 1.0;
        }
        return round($r, 2);
    }

    private static function roundTo49or99(float $val, float $floor): float
    {
        $base = floor($val);
        $c49  = $base + 0.49;
        $c99  = $base + 0.99;
        if ($c49 + 0.001 >= $floor && ($val - $base) <= 0.49) {
            return round($c49, 2);
        }
        if ($c99 + 0.001 >= $floor) {
            return round($c99, 2);
        }
        return round($base + 1.49, 2);
    }

    public static function previewOrApply(array $cfg, bool $apply = false, ?string $forceProvider = null): array
    {
        $provider = $forceProvider ?? (string) ($cfg['provider'] ?? 'porkbun');
        $scope    = (string) ($cfg['scope'] ?? 'existing');

        $existingRows = Database::fetchAll('SELECT * FROM domain_pricing ORDER BY sort_order ASC, id ASC');
        $existingMap  = [];
        foreach ($existingRows as $r) {
            $bare = ltrim(strtolower((string) $r['tld']), '.');
            if ($bare !== '') {
                $existingMap[$bare] = $r;
            }
        }

        $feeds = [];
        $errors = [];

        if ($provider === 'auto') {
            $neededProviders = [];
            foreach ($existingMap as $r) {
                $regSlug = strtolower(trim((string) ($r['registrar'] ?? '')));
                if (in_array($regSlug, self::API_PROVIDERS, true)) {
                    $neededProviders[$regSlug] = true;
                }
            }
            if (empty($neededProviders)) {
                $neededProviders['porkbun'] = true;
            }
            foreach (array_keys($neededProviders) as $pSlug) {
                $res = self::fetchWholesaleCatalog($pSlug);
                if (!empty($res['ok'])) {
                    $feeds[$pSlug] = $res['prices'];
                } else {
                    $errors[] = ucfirst($pSlug) . ': ' . ($res['error'] ?? 'Fetch failed');
                }
            }
        } else {
            if (!in_array($provider, self::API_PROVIDERS, true)) {
                return ['ok' => false, 'message' => 'Selected registrar does not expose a wholesale pricing API.', 'diffs' => []];
            }
            $res = self::fetchWholesaleCatalog($provider);
            if (empty($res['ok'])) {
                return ['ok' => false, 'message' => ucfirst($provider) . ' API failed: ' . ($res['error'] ?? 'Unknown error'), 'diffs' => []];
            }
            $feeds[$provider] = $res['prices'];
        }

        if (empty($feeds)) {
            return ['ok' => false, 'message' => implode(' | ', $errors) ?: 'No registrar pricing feed succeeded.', 'diffs' => []];
        }

        $targets = [];

        if ($provider === 'auto') {
            foreach (self::POPULAR_TLDS as $bare) {
                $r = $existingMap[$bare] ?? null;
                if (!$r) continue;
                $regSlug = strtolower(trim((string) ($r['registrar'] ?? '')));
                if (isset($feeds[$regSlug])) {
                    $targets[$bare] = $regSlug;
                }
            }
            foreach ($existingMap as $bare => $r) {
                $bare = (string) $bare;
                if (isset($targets[$bare])) continue;
                $regSlug = strtolower(trim((string) ($r['registrar'] ?? '')));
                if (isset($feeds[$regSlug])) {
                    $targets[$bare] = $regSlug;
                }
            }
        } else {
            $catalog = $feeds[$provider];
            if ($scope === 'existing') {
                foreach (self::POPULAR_TLDS as $bare) {
                    if (isset($existingMap[$bare])) {
                        $targets[$bare] = $provider;
                    }
                }
                foreach (array_keys($existingMap) as $bare) {
                    $targets[(string) $bare] = $provider;
                }
            } elseif ($scope === 'all') {
                foreach (self::POPULAR_TLDS as $bare) {
                    $targets[$bare] = $provider;
                }
                foreach (array_keys($existingMap) as $bare) {
                    $targets[(string) $bare] = $provider;
                }
                $ascii = [];
                $idn   = [];
                foreach (array_keys($catalog) as $bare) {
                    $bare = (string) $bare;
                    if ($bare === '' || isset($targets[$bare])) continue;
                    if (str_starts_with($bare, 'xn--')) {
                        $idn[] = $bare;
                    } else {
                        $ascii[] = $bare;
                    }
                }
                sort($ascii, SORT_STRING);
                sort($idn, SORT_STRING);
                foreach (array_merge($ascii, $idn) as $bare) {
                    $targets[(string) $bare] = $provider;
                }
            } else {
                foreach (array_merge(self::POPULAR_TLDS, array_keys($existingMap)) as $bare) {
                    $bare = (string) $bare;
                    if ($bare !== '') {
                        $targets[$bare] = $provider;
                    }
                }
            }
        }

        $diffs = [];
        $writeRows = [];
        $updated = 0;
        $lockedSkipped = 0;

        foreach ($targets as $bare => $srcProv) {
            $bare = (string) $bare;
            if (!isset($feeds[$srcProv][$bare])) {
                continue;
            }
            $w = $feeds[$srcProv][$bare];
            $wReg = (float) ($w['register'] ?? 0);
            $wRen = (float) ($w['renew'] ?? $wReg);
            $wTrn = (float) ($w['transfer'] ?? $wReg);
            if ($wReg <= 0) {
                continue;
            }

            $existing = $existingMap[$bare] ?? null;
            if ($existing && !empty($existing['price_locked'])) {
                $lockedSkipped++;
                continue;
            }

            $calcReg = self::calculateSellPrice($wReg, $cfg);
            $calcRen = self::calculateSellPrice($wRen, $cfg);
            $calcTrn = self::calculateSellPrice($wTrn, $cfg);
            $tldDot  = '.' . $bare;

            $diffs[] = [
                'tld'         => $tldDot,
                'provider'    => $srcProv,
                'is_new'      => $existing === null,
                'cost_reg'    => $wReg,
                'cost_ren'    => $wRen,
                'old_reg'     => $existing ? (float) $existing['register_price'] : null,
                'new_reg'     => $calcReg['sell'],
                'profit_reg'  => $calcReg['profit'],
                'old_trn'     => $existing ? (float) $existing['transfer_price'] : null,
                'new_trn'     => $calcTrn['sell'],
                'old_ren'     => $existing ? (float) $existing['renew_price'] : null,
                'new_ren'     => $calcRen['sell'],
                'profit_ren'  => $calcRen['profit'],
            ];

            if ($apply) {
                $regAssigned = $existing ? (string) ($existing['registrar'] ?: $srcProv) : $srcProv;
                $writeRows[$bare] = [
                    't'  => $tldDot,
                    'r'  => $regAssigned,
                    'rp' => $calcReg['sell'],
                    'tp' => $calcTrn['sell'],
                    'np' => $calcRen['sell'],
                    'lc' => round($wReg, 2),
                    'so' => self::defaultSortOrder($bare, 500),
                ];
            }
        }

        if ($apply) {
            Database::transaction(static function (\PDO $pdo) use ($writeRows, $existingMap, &$updated): void {
                if (!empty($writeRows)) {
                    $stmt = $pdo->prepare(
                        'INSERT INTO domain_pricing (tld, registrar, register_price, transfer_price, renew_price, last_cost, sort_order, last_synced_at)
                         VALUES (:t, :r, :rp, :tp, :np, :lc, :so, NOW())
                         ON DUPLICATE KEY UPDATE
                           register_price = VALUES(register_price),
                           transfer_price = VALUES(transfer_price),
                           renew_price    = VALUES(renew_price),
                           last_cost      = VALUES(last_cost),
                           sort_order     = VALUES(sort_order),
                           last_synced_at = NOW()'
                    );
                    foreach ($writeRows as $row) {
                        $stmt->execute($row);
                        $updated++;
                    }
                }
                // Normalize any legacy sort_order=0 rows not rewritten above so popular TLDs (1..30) always rank first
                $normStmt = null;
                foreach ($existingMap as $bare => $r) {
                    $bare = (string) $bare;
                    if (isset($writeRows[$bare]) || (int) ($r['sort_order'] ?? 0) !== 0) {
                        continue;
                    }
                    if ($normStmt === null) {
                        $normStmt = $pdo->prepare('UPDATE domain_pricing SET sort_order = :so WHERE id = :id AND sort_order = 0');
                    }
                    $normStmt->execute([
                        'so' => self::defaultSortOrder($bare, 50),
                        'id' => (int) $r['id'],
                    ]);
                }
            });

            $cfg['last_run_at']  = date('Y-m-d H:i:s');
            $cfg['last_summary'] = "Updated {$updated} TLD(s) via " . ($provider === 'auto' ? 'Auto Multi-Registrar' : ucfirst($provider)) . ($lockedSkipped > 0 ? " ({$lockedSkipped} locked skipped)" : '');
            self::saveConfig($cfg);
        }

        return [
            'ok'             => true,
            'updated'        => $updated,
            'locked_skipped' => $lockedSkipped,
            'errors'         => $errors,
            'diffs'          => $diffs,
        ];
    }

    public static function runScheduledIfDue(): int
    {
        $cfg = self::getConfig();
        if (empty($cfg['enabled'])) {
            return 0;
        }
        $intervalHours = match ((string) ($cfg['schedule'] ?? 'daily')) {
            '3days'   => 72,
            'weekly'  => 168,
            'monthly' => 720,
            default   => 24,
        };
        $lastTs = !empty($cfg['last_run_at']) ? strtotime((string) $cfg['last_run_at']) : 0;
        if ($lastTs > 0 && (time() - $lastTs) < ($intervalHours * 3600)) {
            return 0;
        }
        $res = self::previewOrApply($cfg, true);
        if (!empty($res['ok']) && (int) ($res['updated'] ?? 0) > 0) {
            Database::execute(
                'INSERT INTO activity_logs (description, ip_address, created_at) VALUES (:d, :ip, NOW())',
                ['d' => 'Scheduled TLD Auto-Pricing: ' . ($cfg['last_summary'] ?? ('Updated ' . $res['updated'] . ' TLDs')), 'ip' => 'cron']
            );
            return (int) $res['updated'];
        }
        return 0;
    }

    public static function fetchWholesaleCatalog(string $provider): array
    {
        $cacheKey = 'tld_api_feed:' . $provider;
        $cached = Cache::get($cacheKey, null);
        if (is_array($cached) && !empty($cached)) {
            return ['ok' => true, 'provider' => $provider, 'prices' => $cached];
        }

        $res = match ($provider) {
            'porkbun'      => self::fetchPorkbun(),
            'namesilo'     => self::fetchNameSilo(),
            'namecheap'    => self::fetchNamecheap(),
            'resellerclub' => self::fetchResellerClub(),
            default        => ['ok' => false, 'error' => 'Unsupported provider'],
        };

        if (!empty($res['ok']) && !empty($res['prices'])) {
            Cache::set($cacheKey, $res['prices'], 600);
        }
        return $res;
    }

    private static function fetchPorkbun(): array
    {
        $raw = self::httpGet('https://api.porkbun.com/api/json/v3/pricing/get');
        if ($raw['error'] !== '') {
            return ['ok' => false, 'error' => $raw['error']];
        }
        $json = json_decode($raw['body'], true);
        if (!is_array($json) || strtoupper((string) ($json['status'] ?? '')) !== 'SUCCESS' || !is_array($json['pricing'] ?? null)) {
            return ['ok' => false, 'error' => 'Invalid Porkbun response'];
        }
        $prices = [];
        foreach ($json['pricing'] as $tld => $p) {
            $bare = ltrim(strtolower((string) $tld), '.');
            if ($bare === '' || !is_array($p)) continue;
            $reg = (float) ($p['registration'] ?? 0);
            if ($reg <= 0) continue;
            $prices[$bare] = [
                'register' => $reg,
                'renew'    => (float) ($p['renewal'] ?? $reg),
                'transfer' => (float) ($p['transfer'] ?? $reg),
            ];
        }
        return ['ok' => true, 'provider' => 'porkbun', 'prices' => $prices];
    }

    private static function fetchNameSilo(): array
    {
        $cfg = ModuleLoader::getRegistrarSettings('namesilo');
        $test = !empty($cfg['Test_Mode']);
        $apiKey = trim((string) ($test ? ($cfg['Sandbox_API_Key'] ?? '') : ($cfg['Live_API_Key'] ?? '')));
        if ($apiKey === '') {
            return ['ok' => false, 'error' => 'NameSilo API key is not configured under Domain Registrars.'];
        }
        $base = $test ? 'https://sandbox.namesilo.com' : 'https://www.namesilo.com';
        $raw = self::httpGet($base . '/api/getPrices?version=1&type=xml&key=' . urlencode($apiKey));
        if ($raw['error'] !== '') {
            return ['ok' => false, 'error' => $raw['error']];
        }
        $xml = @simplexml_load_string($raw['body']);
        if (!$xml || !isset($xml->reply)) {
            return ['ok' => false, 'error' => 'Invalid XML response from NameSilo'];
        }
        if ((int) ($xml->reply->code ?? 0) !== 300) {
            return ['ok' => false, 'error' => (string) ($xml->reply->detail ?? 'NameSilo API error')];
        }
        $prices = [];
        foreach ($xml->reply->children() as $node) {
            if ($node->count() >= 3 && isset($node->registration)) {
                $bare = ltrim(strtolower($node->getName()), '.');
                $reg = (float) str_replace(',', '', (string) $node->registration);
                if ($bare === '' || $reg <= 0) continue;
                $prices[$bare] = [
                    'register' => $reg,
                    'renew'    => (float) str_replace(',', '', (string) ($node->renew ?? $reg)),
                    'transfer' => (float) str_replace(',', '', (string) ($node->transfer ?? $reg)),
                ];
            }
        }
        return ['ok' => true, 'provider' => 'namesilo', 'prices' => $prices];
    }

    private static function fetchNamecheap(): array
    {
        $cfg = ModuleLoader::getRegistrarSettings('namecheap');
        $test = !empty($cfg['TestMode']);
        $user = trim((string) ($test ? ($cfg['SandboxUsername'] ?? '') : ($cfg['Username'] ?? '')));
        $key  = trim((string) ($test ? ($cfg['SandboxPassword'] ?? '') : ($cfg['Password'] ?? '')));
        if ($user === '' || $key === '') {
            return ['ok' => false, 'error' => 'Namecheap Username or API Key is not configured under Domain Registrars.'];
        }
        $clientIp = self::detectOutboundIp();
        $base = $test ? 'https://api.sandbox.namecheap.com/xml.response' : 'https://api.namecheap.com/xml.response';
        $qs = http_build_query([
            'ApiUser'     => $user,
            'UserName'    => $user,
            'ApiKey'      => $key,
            'ClientIp'    => $clientIp,
            'Command'     => 'namecheap.users.getPricing',
            'ProductType' => 'DOMAIN',
        ]);
        $raw = self::httpGet($base . '?' . $qs);
        if ($raw['error'] !== '') {
            return ['ok' => false, 'error' => $raw['error']];
        }
        $xml = @simplexml_load_string($raw['body']);
        if (!$xml) {
            return ['ok' => false, 'error' => 'Invalid XML response from Namecheap'];
        }
        if ((string) ($xml['Status'] ?? '') !== 'OK') {
            $errMsg = isset($xml->Errors->Error) ? (string) $xml->Errors->Error : 'Namecheap API error';
            return ['ok' => false, 'error' => $errMsg];
        }
        $prices = [];
        $cats = $xml->CommandResponse->UserGetPricingResult->ProductType->ProductCategory ?? [];
        foreach ($cats as $cat) {
            $action = strtoupper((string) ($cat['Name'] ?? ''));
            $field = match ($action) {
                'REGISTER' => 'register',
                'RENEW'    => 'renew',
                'TRANSFER' => 'transfer',
                default    => '',
            };
            if ($field === '') continue;
            foreach ($cat->Product as $prod) {
                $bare = ltrim(strtolower((string) ($prod['Name'] ?? '')), '.');
                if ($bare === '') continue;
                foreach ($prod->Price as $pNode) {
                    if ((string) ($pNode['Duration'] ?? '') === '1' && strtoupper((string) ($pNode['DurationType'] ?? '')) === 'YEAR') {
                        $val = (float) ($pNode['YourPrice'] ?? ($pNode['Price'] ?? 0));
                        if ($val > 0) {
                            $prices[$bare][$field] = $val;
                        }
                        break;
                    }
                }
            }
        }
        foreach ($prices as $b => $arr) {
            if (empty($arr['register'])) {
                unset($prices[$b]);
                continue;
            }
            $prices[$b]['renew']    = $arr['renew'] ?? $arr['register'];
            $prices[$b]['transfer'] = $arr['transfer'] ?? $arr['register'];
        }
        return ['ok' => true, 'provider' => 'namecheap', 'prices' => $prices];
    }

    private static function fetchResellerClub(): array
    {
        $cfg = ModuleLoader::getRegistrarSettings('resellerclub');
        $rid = trim((string) ($cfg['reseller_id'] ?? ''));
        $key = trim((string) ($cfg['api_key'] ?? ''));
        if ($rid === '' || $key === '') {
            return ['ok' => false, 'error' => 'ResellerClub Reseller ID or API Key is not configured under Domain Registrars.'];
        }
        $url = 'https://httpapi.com/api/products/reseller-cost-price.json?' . http_build_query([
            'auth-userid' => $rid,
            'api-key'     => $key,
        ]);
        $raw = self::httpGet($url);
        if ($raw['error'] !== '') {
            return ['ok' => false, 'error' => $raw['error']];
        }
        $json = json_decode($raw['body'], true);
        if (!is_array($json)) {
            return ['ok' => false, 'error' => 'Invalid JSON response from ResellerClub'];
        }
        if (isset($json['status']) && strtoupper((string) $json['status']) === 'ERROR') {
            return ['ok' => false, 'error' => (string) ($json['message'] ?? 'ResellerClub API error')];
        }
        $prices = [];
        foreach ($json as $prodKey => $data) {
            if (!is_array($data)) continue;
            $reg = (float) ($data['addnewdomain']['1'] ?? 0);
            if ($reg <= 0) continue;
            $bare = strtolower((string) $prodKey);
            if ($bare === 'domcno') $bare = 'com';
            elseif ($bare === 'domorg') $bare = 'org';
            elseif ($bare === 'domnet') $bare = 'net';
            elseif ($bare === 'dominfo') $bare = 'info';
            elseif ($bare === 'dombiz') $bare = 'biz';
            elseif (str_starts_with($bare, 'dot')) $bare = substr($bare, 3);
            $bare = preg_replace('/[^a-z0-9.-]/', '', $bare);
            if ($bare === '') continue;
            $prices[$bare] = [
                'register' => $reg,
                'renew'    => (float) ($data['renewdomain']['1'] ?? $reg),
                'transfer' => (float) ($data['addtransferdomain']['1'] ?? $reg),
            ];
        }
        return ['ok' => true, 'provider' => 'resellerclub', 'prices' => $prices];
    }

    private static function detectOutboundIp(): string
    {
        $cached = Cache::get('system:outbound_ip', '');
        if (is_string($cached) && filter_var($cached, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)) {
            return $cached;
        }
        $ipRes = self::httpGet('https://api.ipify.org');
        $ip = trim($ipRes['body']);
        if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)) {
            Cache::set('system:outbound_ip', $ip, 3600);
            return $ip;
        }
        return (string) ($_SERVER['SERVER_ADDR'] ?? '127.0.0.1');
    }

    private static function httpGet(string $url): array
    {
        if (!function_exists('curl_init')) {
            return ['body' => '', 'error' => 'cURL extension is not enabled.'];
        }
        $ch = curl_init($url);
        if ($ch === false) {
            return ['body' => '', 'error' => 'Failed to initialize cURL.'];
        }
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => 20,
            CURLOPT_CONNECTTIMEOUT => 6,
            CURLOPT_SSL_VERIFYPEER => false,
            CURLOPT_HTTPHEADER     => ['Accept: application/json, application/xml, text/xml', 'User-Agent: BoostonBilling/1.0'],
        ]);
        $raw  = curl_exec($ch);
        $err  = curl_error($ch);
        $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        if (!is_string($raw) || $raw === '') {
            return ['body' => '', 'error' => $err ?: ("HTTP {$code} empty response")];
        }
        return ['body' => $raw, 'error' => ''];
    }
}
