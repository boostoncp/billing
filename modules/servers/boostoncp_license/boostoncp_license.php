<?php
/**
 * BoostonCP Central License Reseller Provisioning Module for WHMCS
 * Version: 2.0.0 (Enterprise)
 * Compatible with WHMCS v8.x, v9.x, PHP 7.4 - PHP 8.3
 *
 * Automates the complete lifecycle of BoostonCP Server Licenses:
 * - 1-Click Automated Purchase & Instant Key Generation
 * - Automated Suspension / Unsuspension / Termination
 * - Auto-Renewal & Balance Sync
 * - In-Panel Reissue (IP / Domain Binding)
 * - Ultra-Modern Responsive Client Area Dashboard
 */

if (!defined("WHMCS")) {
    die("This file cannot be accessed directly");
}

use Illuminate\Database\Capsule\Manager as Capsule;

function boostoncp_license_MetaData() {
    return array(
        'DisplayName' => 'BoostonCP License Reseller',
        'APIVersion' => '1.1',
        'RequiresServer' => false,
        'ServiceSingleSignOn' => false,
        'AdminSingleSignOn' => false,
        'ListAccountsSupported' => false,
    );
}

/**
 * Module Configuration Options inside WHMCS Product / Services
 */
function boostoncp_license_ConfigOptions($params) {
    $endpoint = !empty($params['configoption1']) ? trim($params['configoption1']) : 'https://boostoncp.com/api/order_api.php';
    $apiKey = !empty($params['configoption2']) ? trim($params['configoption2']) : '';

    $packages = array("" => "-- Select License Tier --");
    $partnerNotice = "";

    if (!empty($apiKey)) {
        // Fetch packages dynamically from Central API
        $res = boostoncp_license_call_api($endpoint, $apiKey, 'get_packages');
        if (isset($res['status']) && $res['status'] === 'success' && !empty($res['packages'])) {
            foreach ($res['packages'] as $pkg) {
                $cost = (float)$pkg['price_monthly'] > 0 ? '$' . number_format($pkg['price_monthly'], 2) . '/mo' : 'Free';
                $packages[$pkg['id']] = $pkg['name'] . " (" . $cost . ")";
            }
        }

        // Fetch balance to display to WHMCS admin
        $balRes = boostoncp_license_call_api($endpoint, $apiKey, 'get_balance');
        if (isset($balRes['status']) && $balRes['status'] === 'success') {
            $tierName = "Level " . ($balRes['reseller_level'] ?? 0);
            if (!empty($balRes['is_special_partner'])) {
                $tierName = "VIP Partner (" . ($balRes['custom_discount_percent'] ?? 0) . "% OFF)";
            }
            $partnerNotice = "<br><span style='color: #10b981; font-weight: bold;'>[Connected: Balance $" . number_format($balRes['balance'] ?? 0, 2) . " | Partner Tier: $tierName]</span>";
        }
    }

    return array(
        "api_endpoint" => array(
            "FriendlyName" => "Central API Endpoint",
            "Type" => "text",
            "Size" => "50",
            "Default" => "https://boostoncp.com/api/order_api.php",
            "Description" => "Official BoostonCP Central License API URL.",
        ),
        "api_key" => array(
            "FriendlyName" => "Partner API Key",
            "Type" => "password",
            "Size" => "50",
            "Description" => "Your Partner Secret API Key from BoostonCP Client Portal." . $partnerNotice,
        ),
        "package_id" => array(
            "FriendlyName" => "License Tier / Plan",
            "Type" => "dropdown",
            "Options" => $packages,
            "Description" => "Select the BoostonCP License Tier to provision upon purchase.",
        ),
        "billing_cycle_mode" => array(
            "FriendlyName" => "Billing Cycle Mapping",
            "Type" => "dropdown",
            "Options" => array(
                "auto" => "Auto-Detect from WHMCS Order Cycle",
                "monthly" => "Force Monthly (30 Days)",
                "quarterly" => "Force Quarterly (90 Days)",
                "semi_annual" => "Force Semi-Annual (180 Days)",
                "annual" => "Force Annual (365 Days)",
            ),
            "Default" => "auto",
            "Description" => "How billing cycles are mapped to BoostonCP licensing engine.",
        ),
        "allow_client_reissue" => array(
            "FriendlyName" => "Allow Client IP Reissue",
            "Type" => "yesno",
            "Default" => "yes",
            "Description" => "Permit clients to change IP or Domain from the WHMCS Client Area.",
        ),
    );
}

/**
 * Universal cURL Caller for BoostonCP Central API
 */
function boostoncp_license_call_api($endpoint, $apiKey, $action, $postData = array()) {
    if (empty($endpoint)) {
        $endpoint = 'https://boostoncp.com/api/order_api.php';
    }

    $ch = curl_init();
    $postData['api_key'] = $apiKey;
    $postData['action'] = $action;

    curl_setopt($ch, CURLOPT_URL, $endpoint);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($postData));
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);
    curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 2);
    curl_setopt($ch, CURLOPT_TIMEOUT, 30);
    curl_setopt($ch, CURLOPT_USERAGENT, 'BoostonCP-WHMCS-License-Module/2.0');

    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $error = curl_error($ch);
    curl_close($ch);

    if ($error) {
        logModuleCall('boostoncp_license', $action, $postData, $error);
        return array('status' => 'error', 'message' => "cURL Error: $error");
    }

    $decoded = json_decode($response, true);
    logModuleCall('boostoncp_license', $action, $postData, $response, $decoded);

    if (!is_array($decoded)) {
        return array('status' => 'error', 'message' => "Invalid API Response (HTTP $httpCode): " . substr($response, 0, 100));
    }

    return $decoded;
}

/**
 * Helper to extract IP and Domain from WHMCS params
 */
function boostoncp_license_extract_details($params) {
    $ip = '';
    $domain = !empty($params['domain']) ? trim($params['domain']) : '';

    // Check custom fields for IP
    if (!empty($params['customfields'])) {
        foreach ($params['customfields'] as $key => $val) {
            $lower = strtolower(trim($key));
            if (in_array($lower, ['ip', 'server ip', 'server_ip', 'ip address', 'server ip address', 'ipv4'])) {
                if (filter_var(trim($val), FILTER_VALIDATE_IP)) {
                    $ip = trim($val);
                    break;
                }
            }
        }
    }

    // Check dedicated IP field in WHMCS
    if (empty($ip) && !empty($params['model']->dedicatedip) && filter_var(trim($params['model']->dedicatedip), FILTER_VALIDATE_IP)) {
        $ip = trim($params['model']->dedicatedip);
    }

    // If domain field itself is an IP
    if (empty($ip) && filter_var($domain, FILTER_VALIDATE_IP)) {
        $ip = $domain;
    }

    return array('ip' => $ip, 'domain' => $domain);
}

/**
 * Helper to map WHMCS billing cycles
 */
function boostoncp_license_map_cycle($whmcsCycle, $configMode) {
    if ($configMode !== 'auto' && in_array($configMode, ['monthly', 'quarterly', 'semi_annual', 'annual'])) {
        return $configMode;
    }

    $c = strtolower(trim($whmcsCycle));
    switch ($c) {
        case 'quarterly':
            return 'quarterly';
        case 'semi-annually':
        case 'semiannually':
            return 'semi_annual';
        case 'annually':
        case 'biennially':
        case 'triennially':
            return 'annual';
        case 'monthly':
        default:
            return 'monthly';
    }
}

/**
 * Helper to get or save the License Key in WHMCS
 */
function boostoncp_license_get_key($params) {
    // 1. Check WHMCS username field (Standard storage)
    if (!empty($params['username']) && strpos($params['username'], 'BST-') === 0) {
        return trim($params['username']);
    }

    // 2. Check custom fields
    if (!empty($params['customfields'])) {
        foreach ($params['customfields'] as $key => $val) {
            $lower = strtolower(trim($key));
            if (strpos($lower, 'license') !== false && !empty($val)) {
                return trim($val);
            }
        }
    }

    // 3. Check service notes or database
    try {
        $service = Capsule::table('tblhosting')->where('id', $params['serviceid'])->first();
        if ($service && !empty($service->username) && strpos($service->username, 'BST-') === 0) {
            return trim($service->username);
        }
    } catch (\Exception $e) {}

    return !empty($params['username']) ? trim($params['username']) : '';
}

function boostoncp_license_save_key($serviceId, $licenseKey, $ip = '') {
    try {
        // Save to username column so WHMCS lists it
        $update = ['username' => $licenseKey];
        if (!empty($ip)) {
            $update['dedicatedip'] = $ip;
        }
        Capsule::table('tblhosting')->where('id', $serviceId)->update($update);

        // Also update custom field if "License Key" exists
        $cf = Capsule::table('tblcustomfields')
            ->where('relid', Capsule::table('tblhosting')->where('id', $serviceId)->value('packageid'))
            ->where('type', 'product')
            ->where('fieldname', 'LIKE', '%License%')
            ->first();

        if ($cf) {
            Capsule::table('tblcustomfieldsvalues')->updateOrInsert(
                ['fieldid' => $cf->id, 'relid' => $serviceId],
                ['value' => $licenseKey]
            );
        }
    } catch (\Exception $e) {}
}

/**
 * CREATE ACCOUNT: Provision License via Central API
 */
function boostoncp_license_CreateAccount($params) {
    $endpoint = !empty($params['configoption1']) ? trim($params['configoption1']) : 'https://boostoncp.com/api/order_api.php';
    $apiKey = !empty($params['configoption2']) ? trim($params['configoption2']) : '';
    $packageId = !empty($params['configoption3']) ? trim($params['configoption3']) : '';
    $cycleMode = !empty($params['configoption4']) ? trim($params['configoption4']) : 'auto';

    if (empty($apiKey)) return "Partner API Key is required in Module Settings.";
    if (empty($packageId)) return "Please select a License Tier / Plan in Module Settings.";

    $details = boostoncp_license_extract_details($params);
    $cycle = boostoncp_license_map_cycle($params['model']->billingcycle ?? '', $cycleMode);

    $postData = array(
        'package_id' => $packageId,
        'billing_cycle' => $cycle,
        'domain' => $details['domain'],
        'ip' => $details['ip'],
    );

    $res = boostoncp_license_call_api($endpoint, $apiKey, 'buy_license', $postData);

    if (isset($res['status']) && $res['status'] === 'success') {
        $licenseKey = $res['license_key'] ?? '';
        if ($licenseKey) {
            boostoncp_license_save_key($params['serviceid'], $licenseKey, $details['ip']);
        }
        return 'success';
    }

    return $res['message'] ?? 'Failed to provision license: Unknown central API error';
}

/**
 * SUSPEND ACCOUNT
 */
function boostoncp_license_SuspendAccount($params) {
    $endpoint = !empty($params['configoption1']) ? trim($params['configoption1']) : 'https://boostoncp.com/api/order_api.php';
    $apiKey = !empty($params['configoption2']) ? trim($params['configoption2']) : '';
    $licenseKey = boostoncp_license_get_key($params);

    if (empty($licenseKey)) return "License Key not found on this service.";

    $res = boostoncp_license_call_api($endpoint, $apiKey, 'suspend', array('license_key' => $licenseKey));
    return (isset($res['status']) && $res['status'] === 'success') ? 'success' : ($res['message'] ?? 'Failed to suspend license');
}

/**
 * UNSUSPEND ACCOUNT
 */
function boostoncp_license_UnsuspendAccount($params) {
    $endpoint = !empty($params['configoption1']) ? trim($params['configoption1']) : 'https://boostoncp.com/api/order_api.php';
    $apiKey = !empty($params['configoption2']) ? trim($params['configoption2']) : '';
    $licenseKey = boostoncp_license_get_key($params);

    if (empty($licenseKey)) return "License Key not found on this service.";

    $res = boostoncp_license_call_api($endpoint, $apiKey, 'unsuspend', array('license_key' => $licenseKey));
    return (isset($res['status']) && $res['status'] === 'success') ? 'success' : ($res['message'] ?? 'Failed to unsuspend license');
}

/**
 * TERMINATE ACCOUNT
 */
function boostoncp_license_TerminateAccount($params) {
    $endpoint = !empty($params['configoption1']) ? trim($params['configoption1']) : 'https://boostoncp.com/api/order_api.php';
    $apiKey = !empty($params['configoption2']) ? trim($params['configoption2']) : '';
    $licenseKey = boostoncp_license_get_key($params);

    if (empty($licenseKey)) return "License Key not found on this service.";

    $res = boostoncp_license_call_api($endpoint, $apiKey, 'terminate', array('license_key' => $licenseKey));
    return (isset($res['status']) && $res['status'] === 'success') ? 'success' : ($res['message'] ?? 'Failed to terminate license');
}

/**
 * RENEW LICENSE (Auto-renewal on invoice payment)
 */
function boostoncp_license_Renew($params) {
    $endpoint = !empty($params['configoption1']) ? trim($params['configoption1']) : 'https://boostoncp.com/api/order_api.php';
    $apiKey = !empty($params['configoption2']) ? trim($params['configoption2']) : '';
    $cycleMode = !empty($params['configoption4']) ? trim($params['configoption4']) : 'auto';
    $licenseKey = boostoncp_license_get_key($params);

    if (empty($licenseKey)) return "License Key not found on this service.";

    $cycle = boostoncp_license_map_cycle($params['model']->billingcycle ?? '', $cycleMode);

    $res = boostoncp_license_call_api($endpoint, $apiKey, 'renew', array(
        'license_key' => $licenseKey,
        'billing_cycle' => $cycle,
    ));

    return (isset($res['status']) && $res['status'] === 'success') ? 'success' : ($res['message'] ?? 'Failed to renew license');
}

/**
 * ADMIN CUSTOM BUTTONS
 */
function boostoncp_license_AdminCustomButtonArray() {
    return array(
        "Sync Central Info" => "SyncLicense",
        "Check Reseller Balance" => "CheckBalance",
        "Reissue (Change IP/Domain)" => "AdminReissue",
    );
}

function boostoncp_license_SyncLicense($params) {
    $endpoint = !empty($params['configoption1']) ? trim($params['configoption1']) : 'https://boostoncp.com/api/order_api.php';
    $apiKey = !empty($params['configoption2']) ? trim($params['configoption2']) : '';
    $licenseKey = boostoncp_license_get_key($params);

    if (empty($licenseKey)) return "License Key is missing.";

    $res = boostoncp_license_call_api($endpoint, $apiKey, 'get_license', array('license_key' => $licenseKey));
    if (isset($res['status']) && $res['status'] === 'success' && !empty($res['license'])) {
        $lic = $res['license'];
        $msg = "CENTRAL SYNC SUCCESSFUL!\n";
        $msg .= "Key: " . $lic['license_key'] . "\n";
        $msg .= "Status: " . strtoupper($lic['status']) . "\n";
        $msg .= "IP Address: " . ($lic['ipv4_address'] ?: 'Not Bound') . "\n";
        $msg .= "Domain: " . ($lic['domain'] ?: 'Not Bound') . "\n";
        $msg .= "Expires: " . ($lic['expires_at'] ?: 'Lifetime') . "\n";
        $msg .= "Cycle: " . ucfirst($lic['billing_cycle'] ?? 'monthly');

        // Update dedicatedip if set
        if (!empty($lic['ipv4_address'])) {
            Capsule::table('tblhosting')->where('id', $params['serviceid'])->update(['dedicatedip' => $lic['ipv4_address']]);
        }
        return $msg;
    }
    return $res['message'] ?? 'Unable to retrieve license details';
}

function boostoncp_license_CheckBalance($params) {
    $endpoint = !empty($params['configoption1']) ? trim($params['configoption1']) : 'https://boostoncp.com/api/order_api.php';
    $apiKey = !empty($params['configoption2']) ? trim($params['configoption2']) : '';

    $res = boostoncp_license_call_api($endpoint, $apiKey, 'get_balance');
    if (isset($res['status']) && $res['status'] === 'success') {
        $msg = "PARTNER ACCOUNT BALANCE:\n";
        $msg .= "Email: " . $res['email'] . "\n";
        $msg .= "Available Balance: $" . number_format($res['balance'], 2) . "\n";
        $msg .= "Total Paid Licenses: " . $res['total_paid_licenses'] . "\n";
        $msg .= "Reseller Tier: Level " . $res['reseller_level'];
        if (!empty($res['is_special_partner'])) {
            $msg .= " (VIP Special: " . $res['custom_discount_percent'] . "% OFF)";
        }
        return $msg;
    }
    return $res['message'] ?? 'Failed to retrieve balance';
}

function boostoncp_license_AdminReissue($params) {
    $endpoint = !empty($params['configoption1']) ? trim($params['configoption1']) : 'https://boostoncp.com/api/order_api.php';
    $apiKey = !empty($params['configoption2']) ? trim($params['configoption2']) : '';
    $licenseKey = boostoncp_license_get_key($params);

    if (empty($licenseKey)) return "License Key is missing.";

    $details = boostoncp_license_extract_details($params);
    $res = boostoncp_license_call_api($endpoint, $apiKey, 'reissue', array(
        'license_key' => $licenseKey,
        'ip' => $details['ip'],
        'domain' => $details['domain'],
    ));

    return (isset($res['status']) && $res['status'] === 'success') ? "Reissue Successful! IP bound to: " . ($details['ip'] ?: 'Unassigned') : ($res['message'] ?? 'Reissue failed');
}

/**
 * CLIENT AREA DASHBOARD
 */
function boostoncp_license_ClientArea($params) {
    $endpoint = !empty($params['configoption1']) ? trim($params['configoption1']) : 'https://boostoncp.com/api/order_api.php';
    $apiKey = !empty($params['configoption2']) ? trim($params['configoption2']) : '';
    $allowReissue = !empty($params['configoption5']);
    $licenseKey = boostoncp_license_get_key($params);

    $reissueSuccess = false;
    $reissueError = '';

    // Handle Client-Side Reissue Request
    if ($allowReissue && isset($_POST['boostoncp_reissue_action']) && $_POST['boostoncp_reissue_action'] === 'reissue_ip') {
        check_token(); // CSRF protection
        $newIp = trim($_POST['boostoncp_new_ip'] ?? '');
        $newDomain = trim($_POST['boostoncp_new_domain'] ?? '');

        if (empty($newIp) && empty($newDomain)) {
            $reissueError = 'Please specify at least a new Server IP or Domain.';
        } else {
            $reissueRes = boostoncp_license_call_api($endpoint, $apiKey, 'reissue', array(
                'license_key' => $licenseKey,
                'ip' => $newIp,
                'domain' => $newDomain,
            ));

            if (isset($reissueRes['status']) && $reissueRes['status'] === 'success') {
                $reissueSuccess = true;
                if (!empty($newIp)) {
                    Capsule::table('tblhosting')->where('id', $params['serviceid'])->update(['dedicatedip' => $newIp]);
                }
                if (!empty($newDomain)) {
                    Capsule::table('tblhosting')->where('id', $params['serviceid'])->update(['domain' => $newDomain]);
                }
            } else {
                $reissueError = $reissueRes['message'] ?? 'Reissue failed.';
            }
        }
    }

    // Fetch real-time license status from Central API
    $licenseInfo = array(
        'license_key' => $licenseKey,
        'status' => 'active',
        'ipv4_address' => $params['model']->dedicatedip ?? '',
        'domain' => $params['domain'] ?? '',
        'expires_at' => '',
        'package_name' => $params['package'] ?? 'BoostonCP Master License',
    );

    if (!empty($licenseKey) && !empty($apiKey)) {
        $apiInfo = boostoncp_license_call_api($endpoint, $apiKey, 'get_license', array('license_key' => $licenseKey));
        if (isset($apiInfo['status']) && $apiInfo['status'] === 'success' && !empty($apiInfo['license'])) {
            $licenseInfo = array_merge($licenseInfo, $apiInfo['license']);
        }
    }

    return array(
        'templatefile' => 'license_view',
        'vars' => array(
            'license' => $licenseInfo,
            'allow_reissue' => $allowReissue,
            'reissue_success' => $reissueSuccess,
            'reissue_error' => $reissueError,
            'install_command' => 'curl -sSL https://get.boostoncp.com/install.sh | sudo bash -s -- --license=' . $licenseKey,
            'docs_url' => 'https://boostoncp.com/docs',
            'api_docs_url' => 'https://boostoncp.com/api_docs',
        ),
    );
}
