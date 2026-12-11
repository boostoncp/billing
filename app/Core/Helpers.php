<?php
declare(strict_types=1);

/**
 * Global helper functions for Booston Billing.
 */

if (!function_exists('e')) {
    function e(?string $value): string
    {
        return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}

if (!function_exists('base_path')) {
    function base_path(string $path = ''): string
    {
        $root = dirname(__DIR__, 2);
        return $path === '' ? $root : $root . DIRECTORY_SEPARATOR . ltrim(str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $path), DIRECTORY_SEPARATOR);
    }
}

if (!function_exists('app_url')) {
    function app_url(string $path = ''): string
    {
        $base = defined('APP_URL') ? rtrim((string) APP_URL, '/') : '';
        if ($base === '' && isset($_SERVER['HTTP_HOST'])) {
            $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
            $scriptDir = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '')), '/');
            $scriptDir = preg_replace('#/(public|install|admin)$#', '', $scriptDir) ?? '';
            $base = $scheme . '://' . $_SERVER['HTTP_HOST'] . $scriptDir;
        }
        $cleanPath = ltrim($path, '/');
        return $cleanPath === '' ? $base : $base . '/' . $cleanPath;
    }
}

if (!function_exists('admin_url')) {
    function admin_url(string $path = ''): string
    {
        $clean = ltrim($path, '/');
        return app_url($clean === '' ? 'admin' : 'admin/' . $clean);
    }
}

if (!function_exists('brand_logo_url')) {
    /**
     * Resolves configured brand logo URL by visual background context:
     * light/default, dark (dark navbar/dark mode), auth, auth_dark, invoice, invoice_dark, email.
     */
    function brand_logo_url(string $context = 'default'): string
    {
        try {
            $keys = match ($context) {
                'dark', 'navbar_dark' => ['logo_dark_url', 'header_logo_url', 'logo_url'],
                'auth'                => ['auth_logo_url', 'logo_url', 'header_logo_url'],
                'auth_dark'           => ['auth_logo_url', 'logo_dark_url', 'header_logo_url', 'logo_url'],
                'invoice', 'email'    => ['invoice_logo_url', 'logo_url', 'header_logo_url'],
                'invoice_dark'        => ['invoice_logo_url', 'logo_dark_url', 'logo_url', 'header_logo_url'],
                default               => ['logo_url', 'header_logo_url'],
            };
            $raw = '';
            foreach ($keys as $k) {
                $val = trim(\App\Core\Settings::get($k, ''));
                if ($val !== '') {
                    $raw = $val;
                    break;
                }
            }
        } catch (\Throwable) {
            return '';
        }
        if ($raw === '') {
            return '';
        }
        return preg_match('#^https?://#i', $raw) ? $raw : app_url(ltrim($raw, '/'));
    }
}

if (!function_exists('brand_favicon_url')) {
    function brand_favicon_url(): string
    {
        try {
            $raw = trim(\App\Core\Settings::get('favicon_url', ''));
        } catch (\Throwable) {
            $raw = '';
        }
        if ($raw === '') {
            return app_url('public/assets/img/brand/icon.svg');
        }
        return preg_match('#^https?://#i', $raw) ? $raw : app_url(ltrim($raw, '/'));
    }
}

if (!function_exists('redirect')) {
    function redirect(string $url, int $status = 302): never
    {
        header('Location: ' . $url, true, $status);
        exit;
    }
}

if (!function_exists('json_response')) {
    function json_response(array $data, int $status = 200): never
    {
        while (ob_get_level() > 0) {
            ob_end_clean();
        }
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        $json = json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE);
        echo $json !== false ? $json : '{"ok":false,"message":"JSON encoding failed"}';
        exit;
    }
}

if (!function_exists('flash')) {
    function flash(string $key, ?string $message = null): ?string
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            return null;
        }
        if ($message !== null) {
            $_SESSION['_flash'][$key] = $message;
            return null;
        }
        if (!isset($_SESSION['_flash'][$key])) {
            return null;
        }
        $val = (string) $_SESSION['_flash'][$key];
        unset($_SESSION['_flash'][$key]);
        return $val;
    }
}

if (!function_exists('all_currencies')) {
    function all_currencies(): array
    {
        return \App\Core\Cache::remember('system:currencies:all', 300, static function (): array {
            try {
                $rows = \App\Core\Database::fetchAll('SELECT id, code, prefix, suffix, rate, is_default FROM currencies ORDER BY is_default DESC, id ASC');
                if (!empty($rows)) {
                    return $rows;
                }
            } catch (\Throwable) {
            }
            return [['id' => 1, 'code' => 'USD', 'prefix' => '$', 'suffix' => ' USD', 'rate' => 1.0, 'is_default' => 1]];
        });
    }
}

if (!function_exists('active_currency')) {
    function active_currency(?int $currencyId = null): array
    {
        $list = all_currencies();
        if ($currencyId !== null && $currencyId > 0) {
            foreach ($list as $c) {
                if ((int) $c['id'] === $currencyId) {
                    return $c;
                }
            }
        }
        $sessId = (int) ($_SESSION['_bb_currency_id'] ?? 0);
        if ($sessId > 0) {
            foreach ($list as $c) {
                if ((int) $c['id'] === $sessId) {
                    return $c;
                }
            }
        }
        $client = \App\Core\Auth::client();
        if ($client && !empty($client['id'])) {
            static $clientCurrencyCache = [];
            $cid = (int) $client['id'];
            if (!array_key_exists($cid, $clientCurrencyCache)) {
                $row = \App\Core\Database::fetchOne('SELECT currency_id FROM clients WHERE id = :id LIMIT 1', ['id' => $cid]);
                $clientCurrencyCache[$cid] = (int) ($row['currency_id'] ?? 0);
            }
            if ($clientCurrencyCache[$cid] > 0) {
                foreach ($list as $c) {
                    if ((int) $c['id'] === $clientCurrencyCache[$cid]) {
                        return $c;
                    }
                }
            }
        }
        foreach ($list as $c) {
            if (!empty($c['is_default'])) {
                return $c;
            }
        }
        return $list[0];
    }
}

if (!function_exists('convert_currency')) {
    function convert_currency(float|int|string $baseAmount, ?int $currencyId = null): float
    {
        $cur = active_currency($currencyId);
        $rate = max(0.000001, (float) ($cur['rate'] ?? 1.0));
        return round(((float) $baseAmount) * $rate, 2);
    }
}

if (!function_exists('format_currency')) {
    function format_currency(float|int|string $amount, ?string $prefix = null, ?string $suffix = null, ?int $currencyId = null): string
    {
        if ($prefix === null && $suffix === null) {
            $cur = active_currency($currencyId);
            $prefix = (string) ($cur['prefix'] ?? '$');
            $suffix = (string) ($cur['suffix'] ?? ' USD');
        } else {
            $prefix ??= '$';
            $suffix ??= ' USD';
        }
        $num = (float) $amount;
        $neg = $num < 0 ? '-' : '';
        return $neg . $prefix . number_format(abs($num), 2, '.', ',') . $suffix;
    }
}

if (!function_exists('format_price')) {
    function format_price(float|int|string $baseAmount, ?int $currencyId = null): string
    {
        return format_currency(convert_currency($baseAmount, $currencyId), null, null, $currencyId);
    }
}

if (!function_exists('gateway_fee_for')) {
    function gateway_fee_for(string $gateway, float $amount): array
    {
        try {
            $gw = preg_replace('/[^a-z0-9_]/i', '', strtolower($gateway));
            if ($gw === '' || $amount <= 0 || !\App\Services\ModuleLoader::isAddonActive('gateway_fees')) {
                return ['enabled' => false, 'fee' => 0.0, 'label' => ''];
            }
            $file = base_path('modules/addons/gateway_fees/gateway_fees.php');
            \App\Core\WhmcsBridge::includeModule($file);
            $cfg = \App\Services\ModuleLoader::getAddonSettings('gateway_fees');
            if (empty($cfg['auto_apply'])) {
                return ['enabled' => false, 'fee' => 0.0, 'label' => ''];
            }
            $rawRules = (string) ($cfg['gateway_rules'] ?? '');
            $rules = function_exists('gateway_fees_parse_rules') ? gateway_fees_parse_rules($rawRules) : [];
            if (!isset($rules[$gw])) {
                return ['enabled' => false, 'fee' => 0.0, 'label' => ''];
            }
            $r = $rules[$gw];
            $fee = round($amount * ((float) ($r['percent'] ?? 0) / 100) + (float) ($r['fixed'] ?? 0), 2);
            return [
                'enabled' => $fee > 0,
                'fee'     => $fee,
                'label'   => trim((string) ($cfg['fee_label'] ?? 'Payment Gateway Processing Fee')) ?: 'Payment Gateway Processing Fee',
            ];
        } catch (\Throwable $e) {
            error_log('gateway_fee_for error: ' . $e->getMessage());
            return ['enabled' => false, 'fee' => 0.0, 'label' => ''];
        }
    }
}

if (!function_exists('default_header_menu_items')) {
    function default_header_menu_items(): array
    {
        return [
            ['label' => 'Home', 'url' => '/', 'visibility' => 'all', 'new_tab' => false, 'enabled' => true, 'children' => []],
            ['label' => 'Order Store', 'url' => 'cart', 'visibility' => 'all', 'new_tab' => false, 'enabled' => true, 'children' => []],
            ['label' => 'Domains', 'url' => 'cart/domains', 'visibility' => 'all', 'new_tab' => false, 'enabled' => true, 'children' => []],
            ['label' => 'Announcements', 'url' => 'announcements', 'visibility' => 'all', 'new_tab' => false, 'enabled' => true, 'children' => []],
            ['label' => 'Knowledgebase', 'url' => 'kb', 'visibility' => 'all', 'new_tab' => false, 'enabled' => true, 'children' => []],
            ['label' => 'Network Status', 'url' => 'network-issues', 'visibility' => 'all', 'new_tab' => false, 'enabled' => true, 'children' => []],
        ];
    }
}

if (!function_exists('resolve_menu_url')) {
    function resolve_menu_url(string $rawUrl, bool $isClientLoggedIn = false): string
    {
        $u = trim($rawUrl);
        if ($u === '#' || preg_match('#^(https?://|mailto:|tel:)#i', $u)) {
            return $u;
        }
        if ($u === '' || $u === '/') {
            return app_url($isClientLoggedIn ? 'client' : '');
        }
        return app_url(ltrim($u, '/'));
    }
}

if (!function_exists('header_menu_items')) {
    function header_menu_items(bool $onlyVisible = true): array
    {
        $raw = \App\Core\Settings::get('header_menu_json', '');
        $decoded = $raw !== '' ? json_decode($raw, true) : null;
        $items = (is_array($decoded) && !empty($decoded)) ? $decoded : default_header_menu_items();

        $isClient = (bool) \App\Core\Auth::client();
        $out = [];
        foreach ($items as $it) {
            if (!is_array($it)) {
                continue;
            }
            $label = trim((string) ($it['label'] ?? ''));
            if ($label === '') {
                continue;
            }
            $vis = in_array($it['visibility'] ?? 'all', ['all', 'guest', 'client'], true) ? (string) $it['visibility'] : 'all';
            $enabled = !array_key_exists('enabled', $it) || !empty($it['enabled']);
            if ($onlyVisible) {
                if (!$enabled) {
                    continue;
                }
                if ($vis === 'client' && !$isClient) {
                    continue;
                }
                if ($vis === 'guest' && $isClient) {
                    continue;
                }
            }

            $rawUrl = trim((string) ($it['url'] ?? '/'));
            $children = [];
            if (!empty($it['children']) && is_array($it['children'])) {
                foreach ($it['children'] as $ch) {
                    if (!is_array($ch)) {
                        continue;
                    }
                    $cLabel = trim((string) ($ch['label'] ?? ''));
                    if ($cLabel === '') {
                        continue;
                    }
                    $cUrl = trim((string) ($ch['url'] ?? '#'));
                    $children[] = [
                        'label'   => $cLabel,
                        'url'     => $cUrl,
                        'href'    => resolve_menu_url($cUrl, $isClient),
                        'new_tab' => !empty($ch['new_tab']),
                    ];
                }
            }

            if ($onlyVisible && empty($children)) {
                $normUrl = trim($rawUrl, '/');
                if ($normUrl === 'cart') {
                    try {
                        $visGroups = \App\Core\Database::fetchAll('SELECT id, name FROM product_groups WHERE hidden = 0 ORDER BY sort_order ASC, id ASC');
                        foreach ($visGroups as $vg) {
                            $gUrl = 'cart?group=' . (int) $vg['id'];
                            $children[] = [
                                'label'   => (string) $vg['name'],
                                'url'     => $gUrl,
                                'href'    => resolve_menu_url($gUrl, $isClient),
                                'new_tab' => false,
                            ];
                        }
                        if (!empty($children)) {
                            $children[] = [
                                'label'   => 'All Hosting & Services',
                                'url'     => 'cart',
                                'href'    => resolve_menu_url('cart', $isClient),
                                'new_tab' => false,
                            ];
                        }
                    } catch (\Throwable $e) {}
                } elseif ($normUrl === 'cart/domains') {
                    if (\App\Core\Settings::get('allow_domain_register', '1') === '1') {
                        $children[] = [
                            'label'   => 'Register a New Domain',
                            'url'     => 'cart/domains?mode=register',
                            'href'    => resolve_menu_url('cart/domains?mode=register', $isClient),
                            'new_tab' => false,
                        ];
                    }
                    if (\App\Core\Settings::get('allow_domain_transfer', '1') === '1') {
                        $children[] = [
                            'label'   => 'Transfer Domains to Us',
                            'url'     => 'cart/domains?mode=transfer',
                            'href'    => resolve_menu_url('cart/domains?mode=transfer', $isClient),
                            'new_tab' => false,
                        ];
                    }
                    if ($isClient) {
                        $children[] = [
                            'label'   => 'My Domains',
                            'url'     => 'client/domains',
                            'href'    => resolve_menu_url('client/domains', $isClient),
                            'new_tab' => false,
                        ];
                    }
                }
            }

            $out[] = [
                'label'      => $label,
                'url'        => $rawUrl,
                'href'       => resolve_menu_url($rawUrl, $isClient),
                'visibility' => $vis,
                'new_tab'    => !empty($it['new_tab']),
                'enabled'    => $enabled,
                'children'   => $children,
            ];
        }
        return $out;
    }
}

if (!function_exists('client_ip')) {
    function client_ip(): string
    {
        return (string) ($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0');
    }
}

if (!function_exists('view')) {
    function view(string $template, array $data = []): void
    {
        $file = base_path('templates/' . ltrim($template, '/') . '.php');
        if (!is_file($file)) {
            throw new RuntimeException('Template not found: ' . $template);
        }
        extract($data, EXTR_SKIP);
        require $file;
    }
}

if (!function_exists('format_date')) {
    function format_date(?string $date, bool $clientFacing = false): string
    {
        $raw = trim((string) $date);
        if ($raw === '' || str_starts_with($raw, '0000-00-00')) {
            return '—';
        }
        $ts = strtotime($raw);
        if ($ts === false) {
            return e($raw);
        }
        $fmt = \App\Core\Settings::get('date_format', 'Y-m-d');
        if ($clientFacing) {
            $cf = \App\Core\Settings::get('client_date_format', 'same');
            if ($cf !== '' && $cf !== 'same') {
                $fmt = $cf;
            }
        }
        $allowed = ['Y-m-d', 'd/m/Y', 'm/d/Y', 'd.m.Y', 'j M Y', 'M j, Y'];
        if (!in_array($fmt, $allowed, true)) {
            $fmt = 'Y-m-d';
        }
        return date($fmt, $ts);
    }
}

if (!function_exists('generate_ticket_tid')) {
    function generate_ticket_tid(): string
    {
        $mask = trim(\App\Core\Settings::get('support_ticket_mask', 'TKT-%n'));
        if ($mask === '') {
            $mask = 'TKT-%n';
        }
        $digits = str_pad((string) random_int(100000, 999999), 6, '0', STR_PAD_LEFT);
        $alpha  = strtoupper(substr(bin2hex(random_bytes(4)), 0, 6));
        $tid = str_replace(['%n', '%A', '%a'], [$digits, $alpha, $alpha], $mask);
        if ($tid === $mask) {
            $tid = $mask . '-' . $digits;
        }
        return substr($tid, 0, 24);
    }
}

if (!function_exists('check_password_policy')) {
    function check_password_policy(string $password): ?string
    {
        $minLen = max(6, min(64, (int) \App\Core\Settings::get('password_min_length', '8')));
        if (strlen($password) < $minLen) {
            return "Password must be at least {$minLen} characters long.";
        }
        if (\App\Core\Settings::get('password_require_strong', '0') === '1') {
            if (!preg_match('/[A-Z]/', $password) || !preg_match('/[a-z]/', $password) || !preg_match('/\d/', $password)) {
                return 'Password must contain uppercase, lowercase, and at least one number.';
            }
        }
        return null;
    }
}

if (!function_exists('render_captcha_widget')) {
    function render_captcha_widget(): string
    {
        $type = \App\Core\Settings::get('captcha_type', 'off');
        $site = trim(\App\Core\Settings::get('captcha_site_key', ''));
        if ($type === 'off' || $site === '') {
            return '';
        }
        $safeSite = e($site);
        if ($type === 'turnstile') {
            return '<div class="mb-3"><div class="cf-turnstile" data-sitekey="' . $safeSite . '"></div></div>'
                . '<script src="https://challenges.cloudflare.com/turnstile/v0/api.js" async defer></script>';
        }
        if ($type === 'recaptcha') {
            return '<div class="mb-3"><div class="g-recaptcha" data-sitekey="' . $safeSite . '"></div></div>'
                . '<script src="https://www.google.com/recaptcha/api.js" async defer></script>';
        }
        return '';
    }
}

if (!function_exists('verify_captcha')) {
    function verify_captcha(): bool
    {
        $type = \App\Core\Settings::get('captcha_type', 'off');
        $site = trim(\App\Core\Settings::get('captcha_site_key', ''));
        if ($type === 'off' || $site === '') {
            return true;
        }
        $secretEnc = \App\Core\Settings::get('captcha_secret_key_enc', '');
        if ($secretEnc === '') {
            return true;
        }
        $secret = $secretEnc;
        if (defined('APP_KEY') && APP_KEY !== '') {
            try {
                $secret = \App\Core\Crypto::decrypt($secretEnc, APP_KEY);
            } catch (\Throwable) {
                $secret = $secretEnc;
            }
        }
        $token = $type === 'turnstile'
            ? trim((string) ($_POST['cf-turnstile-response'] ?? ''))
            : trim((string) ($_POST['g-recaptcha-response'] ?? ''));
        if ($token === '') {
            return false;
        }
        $endpoint = $type === 'turnstile'
            ? 'https://challenges.cloudflare.com/turnstile/v0/siteverify'
            : 'https://www.google.com/recaptcha/api/siteverify';
        $payload = http_build_query([
            'secret'   => $secret,
            'response' => $token,
            'remoteip' => client_ip(),
        ]);
        $raw = false;
        if (function_exists('curl_init')) {
            $ch = curl_init($endpoint);
            if ($ch) {
                curl_setopt_array($ch, [
                    CURLOPT_POST           => true,
                    CURLOPT_POSTFIELDS     => $payload,
                    CURLOPT_RETURNTRANSFER => true,
                    CURLOPT_TIMEOUT        => 8,
                ]);
                $raw = curl_exec($ch);
            }
        }
        if (!is_string($raw) || $raw === '') {
            return false;
        }
        $json = json_decode($raw, true);
        return !empty($json['success']);
    }
}

if (!function_exists('render_social_links')) {
    function render_social_links(): string
    {
        $items = [
            'social_twitter'  => ['icon' => 'bi-twitter-x', 'label' => 'X / Twitter'],
            'social_facebook' => ['icon' => 'bi-facebook', 'label' => 'Facebook'],
            'social_linkedin' => ['icon' => 'bi-linkedin', 'label' => 'LinkedIn'],
            'social_youtube'  => ['icon' => 'bi-youtube', 'label' => 'YouTube'],
        ];
        $html = '';
        foreach ($items as $key => $meta) {
            $url = trim(\App\Core\Settings::get($key, ''));
            if ($url !== '' && filter_var($url, FILTER_VALIDATE_URL)) {
                $html .= '<a href="' . e($url) . '" target="_blank" rel="noopener noreferrer" class="text-secondary text-decoration-none" title="' . e($meta['label']) . '"><i class="bi ' . $meta['icon'] . '"></i></a>';
            }
        }
        return $html;
    }
}

if (!function_exists('render_ga_snippet')) {
    function render_ga_snippet(): string
    {
        $id = trim(\App\Core\Settings::get('ga_measurement_id', ''));
        if ($id === '' || !preg_match('/^(G|GT|UA)-[A-Z0-9-]+$/i', $id)) {
            return '';
        }
        $safeId = e($id);
        return "<script async src=\"https://www.googletagmanager.com/gtag/js?id={$safeId}\"></script>"
            . "<script>window.dataLayer=window.dataLayer||[];function gtag(){dataLayer.push(arguments);}gtag('js',new Date());gtag('config','{$safeId}');</script>";
    }
}

if (!function_exists('gateway_display_name')) {
    function gateway_display_name(string $slug): string
    {
        $k = strtolower(trim($slug));
        $map = [
            'bkash'            => 'bKash',
            'bkashcheckouturl' => 'bKash Checkout',
            'nagad'            => 'Nagad',
            'rocket'           => 'DBBL Rocket',
            'sslcommerz'       => 'SSLCommerz',
            'uddoktapay'       => 'UddoktaPay',
            'stripe'           => 'Credit / Debit Card (Stripe)',
            'paypal'           => 'PayPal',
            'paypalcheckout'   => 'PayPal Express',
            'banktransfer'     => 'Bank Transfer',
            'blockonomics'     => 'Bitcoin (BTC)',
            'coinbasecommerce' => 'Crypto (Coinbase)',
            'payeer'           => 'Payeer',
            'credit'           => 'Account Credit',
        ];
        if (isset($map[$k])) {
            return $map[$k];
        }
        return ucwords(str_replace(['_', '-'], ' ', $slug));
    }
}

if (!function_exists('billing_countries')) {
    function billing_countries(): array
    {
        return [
            'BD' => 'Bangladesh',
            'US' => 'United States',
            'GB' => 'United Kingdom',
            'CA' => 'Canada',
            'AU' => 'Australia',
            'IN' => 'India',
            'PK' => 'Pakistan',
            'SG' => 'Singapore',
            'MY' => 'Malaysia',
            'AE' => 'United Arab Emirates',
            'SA' => 'Saudi Arabia',
            'DE' => 'Germany',
            'FR' => 'France',
            'NL' => 'Netherlands',
            'JP' => 'Japan',
            'TR' => 'Turkey',
            'ID' => 'Indonesia',
            'NG' => 'Nigeria',
            'ZA' => 'South Africa',
        ];
    }
}

if (!function_exists('paginate_params')) {
    /**
     * Compute clamped SQL pagination bounds from Settings / query params.
     */
    function paginate_params(int $total, ?int $reqPage = null, ?int $reqPerPage = null): array
    {
        $defaultPerPage = max(10, min(200, (int) \App\Core\Settings::get('records_per_page', '25')));
        $perPage = max(10, min(200, (int) ($reqPerPage ?? ($_GET['per_page'] ?? $defaultPerPage))));
        $page    = max(1, (int) ($reqPage ?? ($_GET['page'] ?? 1)));
        $totalPages = max(1, (int) ceil(max(0, $total) / $perPage));
        if ($page > $totalPages) {
            $page = $totalPages;
        }
        return [
            'total'      => max(0, $total),
            'page'       => $page,
            'perPage'    => $perPage,
            'totalPages' => $totalPages,
            'offset'     => ($page - 1) * $perPage,
        ];
    }
}

if (!function_exists('admin_pagination_url')) {
    function admin_pagination_url(string $adminRoute, int $page, array $query = [], ?int $perPage = null): string
    {
        $clean = [];
        foreach ($query as $k => $v) {
            if ($v !== null && $v !== '' && $v !== 0 && $v !== '0') {
                $clean[$k] = $v;
            }
        }
        if ($perPage !== null && $perPage > 0) {
            $clean['per_page'] = $perPage;
        }
        $clean['page'] = max(1, $page);
        $qs = http_build_query($clean);
        return admin_url($adminRoute . ($qs !== '' ? '?' . $qs : ''));
    }
}

if (!function_exists('admin_pagination_html')) {
    /**
     * Render compact numbered Bootstrap pager matching Booston admin theme.
     */
    function admin_pagination_html(string $adminRoute, int $curPage, int $totalPages, int $perPage, array $query = []): string
    {
        if ($totalPages <= 1) {
            return '';
        }
        $curPage = max(1, min($totalPages, $curPage));
        $startPage = max(1, $curPage - 2);
        $endPage   = min($totalPages, $curPage + 2);

        $html = '<div class="btn-group btn-group-sm" role="navigation" aria-label="Pagination">';
        $prevDis = $curPage <= 1 ? ' disabled' : '';
        $html .= '<a href="' . e(admin_pagination_url($adminRoute, max(1, $curPage - 1), $query, $perPage)) . '" class="btn btn-outline-secondary' . $prevDis . '">&laquo; Prev</a>';
        if ($startPage > 1) {
            $html .= '<a href="' . e(admin_pagination_url($adminRoute, 1, $query, $perPage)) . '" class="btn btn-outline-secondary">1</a>';
            if ($startPage > 2) {
                $html .= '<span class="btn btn-outline-secondary disabled">&hellip;</span>';
            }
        }
        for ($i = $startPage; $i <= $endPage; $i++) {
            $cls = $i === $curPage ? 'btn-primary' : 'btn-outline-secondary';
            $html .= '<a href="' . e(admin_pagination_url($adminRoute, $i, $query, $perPage)) . '" class="btn ' . $cls . '">' . $i . '</a>';
        }
        if ($endPage < $totalPages) {
            if ($endPage < $totalPages - 1) {
                $html .= '<span class="btn btn-outline-secondary disabled">&hellip;</span>';
            }
            $html .= '<a href="' . e(admin_pagination_url($adminRoute, $totalPages, $query, $perPage)) . '" class="btn btn-outline-secondary">' . $totalPages . '</a>';
        }
        $nextDis = $curPage >= $totalPages ? ' disabled' : '';
        $html .= '<a href="' . e(admin_pagination_url($adminRoute, min($totalPages, $curPage + 1), $query, $perPage)) . '" class="btn btn-outline-secondary' . $nextDis . '">Next &raquo;</a>';
        $html .= '</div>';
        return $html;
    }
}
