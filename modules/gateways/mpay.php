<?php

/*
* Manual Payment Gateway Module for WHMCS.
* Mpay is very popular and important payment system in bangladesh. This module is free for all WHMCS user
*/

if (!defined("WHMCS")) die("File cannot be accessed or something error");

function Mpay_config() {

    $configarray = array(
     "FriendlyName" => array(
        "Type" => "System",
        "Value" => "Mpay"
        ),
     "instructions" => array(
        "FriendlyName" => "Mpay Payment Info",
        "Type" => "textarea",
        "Rows" => "5",
        "Value" => "Manual Wallet Info:",
        "Description" => "The Info you want displaying to customers who choose this payment method.  Customers invoice number will be shown as Mpay referral number",
        ),
    );

    return $configarray;

}

function Mpay_link($params) {
    global $_LANG;

    $code = '<p>'.nl2br($params['instructions']).'<br />'.$_LANG['invoicerefnum'].': '.$params['invoiceid'].'</p>';

    return $code;

}