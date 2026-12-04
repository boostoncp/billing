<?php

if (!defined("WHMCS")) {
    die("This file cannot be accessed directly");
}

define('ENVIRONMENT', 'production');

// relative path to the module directory
$path_to_module = substr(__DIR__, strlen($_SERVER['DOCUMENT_ROOT']));
$api_url = '';
if (ENVIRONMENT == 'local') {
    $api_url = 'https://api.wowrack.com';
} else if (ENVIRONMENT == 'production') {
    $api_url = 'https://api.wowrack.com';
} else {
	die('Invalid application environment.');
}