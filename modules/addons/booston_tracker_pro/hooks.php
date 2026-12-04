<?php
/**
 * Hooks for Booston Tracker Pro
 */

if (!defined("WHMCS")) {
    die("This file cannot be accessed directly");
}

use Illuminate\Database\Capsule\Manager as Capsule;

/**
 * Helper function to retrieve module configuration values
 */
function booston_tracker_get_config() {
    $settings = [];
    try {
        $results = Capsule::table('tbladdonmodules')
            ->where('module', 'booston_tracker_pro')
            ->get();
        foreach ($results as $result) {
            $settings[$result->setting] = $result->value;
        }
    } catch (\Exception $e) {
        // Table or settings not ready
    }
    return $settings;
}

/**
 * Helper to SHA-256 hash personal identifiers for advanced matching
 */
function booston_tracker_hash($value) {
    if (empty($value)) return null;
    return hash('sha256', strtolower(trim($value)));
}

/**
 * Hook to inject Meta Pixel base code and PageView to Client Area
 */
add_hook('ClientAreaHeadOutput', 1, function($vars) {
    $config = booston_tracker_get_config();
    $pixelId = $config['fb_pixel_id'] ?? '';
    $enablePixel = ($config['enable_pixel'] ?? '') === 'on';

    if (!$enablePixel || empty($pixelId)) {
        return '';
    }

    // Generate unique Event ID for deduplication
    $eventId = 'PV-' . uniqid() . '-' . time();
    $_SESSION['booston_pv_event_id'] = $eventId;

    // Retrieve client details if logged in for Advanced Matching
    $userDataJs = '{}';
    $client = Menu::context('client');
    if ($client) {
        $userDataJs = json_encode([
            'em' => booston_tracker_hash($client->email),
            'ph' => booston_tracker_hash($client->phonenumber),
            'fn' => booston_tracker_hash($client->firstName),
            'ln' => booston_tracker_hash($client->lastName),
            'ct' => booston_tracker_hash($client->city),
            'st' => booston_tracker_hash($client->state),
            'zp' => booston_tracker_hash($client->postcode),
            'country' => booston_tracker_hash($client->country)
        ]);
    }

    $code = "
    <!-- Meta Pixel Code (Booston Tracker Pro Addon) -->
    <script>
    !function(f,b,e,v,n,t,s)
    {if(f.fbq)return;n=f.fbq=function(){n.callMethod?
    n.callMethod.apply(n,arguments):n.queue.push(arguments)};
    if(!f._fbq)f._fbq=n;n.push=n;n.loaded=!0;n.version='2.0';
    n.queue=[];t=b.createElement(e);t.async=!0;
    t.src=v;s=b.getElementsByTagName(e)[0];
    s.parentNode.insertBefore(t,s)}(window,document,'script',
    'https://connect.facebook.net/en_US/fbevents.js');
    fbq('init', '{$pixelId}', {$userDataJs});
    fbq('track', 'PageView', {}, {eventID: '{$eventId}'});
    </script>
    <noscript>
    <img height=\"1\" width=\"1\" src=\"https://www.facebook.com/tr?id={$pixelId}&ev=PageView&noscript=1\"/>
    </noscript>
    <!-- End Meta Pixel Code -->
    ";

    // Server-Side PageView Dispatch (Conversions API)
    $enableCapi = ($config['enable_capi'] ?? '') === 'on';
    $capiToken = $config['fb_capi_token'] ?? '';
    if ($enableCapi && !empty($capiToken)) {
        // Send async background call to Conversions API
        $ip = $_SERVER['REMOTE_ADDR'] ?? '';
        $ua = $_SERVER['HTTP_USER_AGENT'] ?? '';
        $url = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? "https" : "http") . "://$_SERVER[HTTP_HOST]$_SERVER[REQUEST_URI]";

        $user_data = [
            'client_ip_address' => $ip,
            'client_user_agent' => $ua,
        ];
        if ($client) {
            $user_data['em'] = [booston_tracker_hash($client->email)];
            $user_data['ph'] = [booston_tracker_hash($client->phonenumber)];
            $user_data['fn'] = [booston_tracker_hash($client->firstName)];
            $user_data['ln'] = [booston_tracker_hash($client->lastName)];
        }

        $payload = [
            'data' => [
                [
                    'event_name' => 'PageView',
                    'event_time' => time(),
                    'event_id' => $eventId,
                    'action_source' => 'website',
                    'event_source_url' => $url,
                    'user_data' => $user_data
                ]
            ]
        ];

        $testCode = $config['fb_test_code'] ?? '';
        if (!empty($testCode)) {
            $payload['test_event_code'] = $testCode;
        }

        // Send payload via cURL (non-blocking simulation with short timeout)
        $api_url = "https://graph.facebook.com/v19.0/{$pixelId}/events?access_token={$capiToken}";
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $api_url);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));
        curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
        curl_setopt($ch, CURLOPT_TIMEOUT, 1); // 1 sec timeout to avoid slowing page load
        curl_exec($ch);
        curl_close($ch);
    }

    return $code;
});

/**
 * Hook to capture Purchase event on checkout completion
 */
add_hook('ShoppingCartCheckoutCompletePage', 1, function($vars) {
    $config = booston_tracker_get_config();
    $pixelId = $config['fb_pixel_id'] ?? '';
    $capiToken = $config['fb_capi_token'] ?? '';
    $enablePixel = ($config['enable_pixel'] ?? '') === 'on';
    $enableCapi = ($config['enable_capi'] ?? '') === 'on';

    if (empty($pixelId)) {
        return '';
    }

    $orderId = $vars['orderid'] ?? 0;
    if (!$orderId) return '';

    // Fetch order details
    $order = Capsule::table('tblorders')->where('id', $orderId)->first();
    if (!$order) return '';

    $invoiceId = $order->invoiceid;
    $clientId = $order->userid;

    // Fetch invoice total
    $invoice = Capsule::table('tblinvoices')->where('id', $invoiceId)->first();
    $amount = $invoice ? $invoice->total : $order->amount;

    // Fetch client email & phone for Advanced Matching
    $client = Capsule::table('tblclients')->where('id', $clientId)->first();
    $email = $client ? $client->email : '';
    $phone = $client ? $client->phonenumber : '';

    // Fetch currency code
    $currencyId = $client ? $client->currency : 1;
    $currency = Capsule::table('tblcurrencies')->where('id', $currencyId)->first();
    $currencyCode = $currency ? $currency->code : 'USD';

    // Unique Event ID for deduplication
    $purchaseEventId = 'PUR-' . $orderId . '-' . time();

    // 1. Browser-side tracking script
    $code = "";
    if ($enablePixel) {
        $code = "
        <!-- Meta Pixel Purchase Event (Booston Tracker Pro) -->
        <script>
        if (window.fbq) {
            fbq('track', 'Purchase', {
                value: " . number_format($amount, 2, '.', '') . ",
                currency: '{$currencyCode}'
            }, {
                eventID: '{$purchaseEventId}'
            });
        }
        </script>
        ";
    }

    // 2. Server-side Conversions API dispatch
    if ($enableCapi && !empty($capiToken)) {
        $ip = $_SERVER['REMOTE_ADDR'] ?? '';
        $ua = $_SERVER['HTTP_USER_AGENT'] ?? '';
        $url = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? "https" : "http") . "://$_SERVER[HTTP_HOST]$_SERVER[REQUEST_URI]";

        $user_data = [
            'client_ip_address' => $ip,
            'client_user_agent' => $ua,
        ];
        if (!empty($email)) $user_data['em'] = [booston_tracker_hash($email)];
        if (!empty($phone)) $user_data['ph'] = [booston_tracker_hash($phone)];
        if ($client) {
            $user_data['fn'] = [booston_tracker_hash($client->firstName)];
            $user_data['ln'] = [booston_tracker_hash($client->lastName)];
            $user_data['ct'] = [booston_tracker_hash($client->city)];
            $user_data['st'] = [booston_tracker_hash($client->state)];
            $user_data['zp'] = [booston_tracker_hash($client->postcode)];
            $user_data['country'] = [booston_tracker_hash($client->country)];
        }

        $payload = [
            'data' => [
                [
                    'event_name' => 'Purchase',
                    'event_time' => time(),
                    'event_id' => $purchaseEventId,
                    'action_source' => 'website',
                    'event_source_url' => $url,
                    'user_data' => $user_data,
                    'custom_data' => [
                        'value' => number_format($amount, 2, '.', ''),
                        'currency' => $currencyCode
                    ]
                ]
            ]
        ];

        $testCode = $config['fb_test_code'] ?? '';
        if (!empty($testCode)) {
            $payload['test_event_code'] = $testCode;
        }

        $api_url = "https://graph.facebook.com/v19.0/{$pixelId}/events?access_token={$capiToken}";
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $api_url);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));
        curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
        curl_setopt($ch, CURLOPT_TIMEOUT, 3);
        curl_exec($ch);
        curl_close($ch);
    }

    return $code;
});
