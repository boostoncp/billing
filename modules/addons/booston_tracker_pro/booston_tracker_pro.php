<?php
/**
 * Booston Tracker Pro - Meta Pixel & Conversions API Addon for WHMCS
 *
 * @package    WHMCS
 * @author     Boostonserver
 * @version    1.0.0
 */

if (!defined("WHMCS")) {
    die("This file cannot be accessed directly");
}

function booston_tracker_pro_config() {
    return [
        'name' => 'Booston Tracker Pro',
        'description' => 'Advanced Meta Pixel & Conversions API (Server-Side) tracking integration with automatic advanced matching.',
        'version' => '1.0.0',
        'author' => 'Boostonserver',
        'fields' => [
            'fb_pixel_id' => [
                'FriendlyName' => 'Facebook Pixel ID',
                'Type' => 'text',
                'Size' => '25',
                'Default' => '',
                'Description' => 'Enter your Meta Pixel ID.',
            ],
            'fb_capi_token' => [
                'FriendlyName' => 'Meta CAPI Access Token',
                'Type' => 'textarea',
                'Rows' => '5',
                'Cols' => '60',
                'Default' => '',
                'Description' => 'Enter your Meta Conversions API System User access token.',
            ],
            'fb_test_code' => [
                'FriendlyName' => 'CAPI Test Event Code (Optional)',
                'Type' => 'text',
                'Size' => '25',
                'Default' => '',
                'Description' => 'Use to test events in real-time inside Events Manager -> Test Events. Leave blank for live production.',
            ],
            'enable_pixel' => [
                'FriendlyName' => 'Enable Browser Pixel',
                'Type' => 'yesno',
                'Default' => 'yes',
                'Description' => 'Check to activate client-side browser tracking (fbq).',
            ],
            'enable_capi' => [
                'FriendlyName' => 'Enable Conversions API (CAPI)',
                'Type' => 'yesno',
                'Default' => 'yes',
                'Description' => 'Check to activate server-side event tracking via Meta Graph API.',
            ],
        ]
    ];
}

function booston_tracker_pro_activate() {
    return ['status' => 'success', 'description' => 'Booston Tracker Pro activated successfully.'];
}

function booston_tracker_pro_deactivate() {
    return ['status' => 'success', 'description' => 'Booston Tracker Pro deactivated successfully.'];
}
