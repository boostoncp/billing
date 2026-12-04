<?php

/*
* Rocket (DBBL) Payment gateway for WHMCS
* Developed by: NaxHost
* www.naxhost.com
*/

if (!defined("WHMCS")) die("This file cannot be accessed directly");

function rocket_config() {

    $configarray = array(
     "FriendlyName" => array(
        "Type" => "System",
        "Value" => "Rocket Payment"
        ),
     "instructions" => array(
        "FriendlyName" => "Rocket Payment Instructions",
        "Type" => "textarea",
        "Rows" => "5",
        "Value" => "Rocket no:",
        "Description" => "The instructions you want displaying to customers who choose this payment method - the invoice number will be shown as Rocket referral number",
        ),
    );

    return $configarray;

}

function rocket_link($params) {
    global $_LANG;

    $code = '<p>'.nl2br($params['instructions']).'<br />'.$_LANG['invoicerefnum'].': '.$params['invoiceid'].'</p>';

    return $code;

}