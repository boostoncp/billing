<?php

/**
 * Author: Kaushal Vora
 * Purpose: To Integrate Complete Billing Solution of Virtualizor to WHMCS
 * Version: 1.1
 * Date: 13-11-2018 (DD-MM-YYYY)
 * Updated By: 
*/

// use WHMCS\Database\Capsule;

include_once('virtualizor_cloud_account_conf.php');

///////////////////////////////////
// DO NOT EDIT BEYOND THIS LINE 
///////////////////////////////////

if(empty($virtualizor_conf['callback_hash_key']) || empty($virtualizor_conf['callback_connection_ip'])){
	virt_callback_die('<error>ERROR: Auth NOT configured</error>');
}

function virt_cidr_match($ip, $range){

	list ($subnet, $bits) = explode('/', $range);

	if ($bits === null) {
		$bits = 32;
	}

	$ip = ip2long($ip);
	$subnet = ip2long($subnet);
	$mask = -1 << (32 - $bits);
	$subnet &= $mask; # nb: in case the supplied subnet wasn't correctly aligned
	
	return ($ip & $mask) == $subnet;
}

function virt_callback_die($msg){
	die($msg);
}

$is_valid_ip = false;
// Handle CloudFlare IPs
$cloudflare_ips = [
	'173.245.48.0/20',
	'103.21.244.0/22',
	'103.22.200.0/22',
	'103.31.4.0/22',
	'141.101.64.0/18',
	'108.162.192.0/18',
	'190.93.240.0/20',
	'188.114.96.0/20',
	'197.234.240.0/22',
	'198.41.128.0/17',
	'162.158.0.0/15',
	'104.16.0.0/13',
	'104.24.0.0/14',
	'172.64.0.0/13',
	'131.0.72.0/22',
];

// Check if its cloudflare
if(!empty($cloudflare_ips) && (isset($_SERVER['HTTP_CF_CONNECTING_IP']) && !empty($_SERVER['HTTP_CF_CONNECTING_IP'])) && filter_var($_SERVER['REMOTE_ADDR'], FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)){
	foreach($cloudflare_ips as $ck => $cv){
		
		// If we found match then only we will set the REMOTE_ADDR
		if(virt_cidr_match($_SERVER['REMOTE_ADDR'], $cv)){
			$is_valid_ip = true;
			break;
		}
	}
}

// Is the request from a valid server ?
if(in_array($_SERVER['REMOTE_ADDR'], $virtualizor_conf['callback_connection_ip'])){
        $is_valid_ip = true;
}

if(!$is_valid_ip){
    virt_callback_die('<error>ERROR: Connection from an INVALID IP !</error>');
}

// Get the variables
$hash = $_POST['hash'];
$act = $_POST['act'];
$extra = $_POST['data'];

if(!empty($extra)){
	$extra_var = unserialize(base64_decode($extra), ['allowed_classes' => false]);
}

// Does the KEY MATCH ?
if(!in_array($hash, $virtualizor_conf['callback_hash_key'])){
	virt_callback_die('<error>ERROR: Your security HASH does not match</error>');
}

// Include the WHMCS files
if(file_exists('../../../init.php')){
	require('../../../init.php');
}else{
	require('../../../dbconnect.php');
	require('../../../includes/functions.php');
}

switch ($act){

	//===============
	// Validate Login
	//===============
	case 'validate_login':

		$command = 'ValidateLogin';
		$postData = array(
			'email' => $extra_var['email'],
			'password2' => $extra_var['password'],
		);
		$output = localAPI($command, $postData, $virtualizor_conf['callback_admin_user']);
		
		$data = array();
		if($output['result'] == "success"){
			$data['result'] = $output['result'];
			$data['userid'] = $output['userid'];
		}else{
			$data['result'] = 'failed';
		}

		echo json_encode($data);

		break;

	// =====================================
	// Create Invoice for Cloud Billing User
	// =====================================
	case 'create_invoice':

		$output = array();
		$data = array();

		$command = 'GetClientsDetails';
		
		$postData = array(
			'email' => $extra_var['email'],
		);

		$output = localAPI($command, $postData, $virtualizor_conf['callback_admin_user']);
		
		// Now get the balance of the Client
		if($output['result'] == "success"){
			
			// Now create the invoice 
			$command = 'CreateInvoice';

			$postData = array(
				'userid' => $output['client_id'],
				'status' => 'Unpaid',
				'sendinvoice' => '1',
				'date' => $extra_var['date'],
				'duedate' => $extra_var['date'],
				'itemdescription1' => 'Cloud Billing',
				'itemamount1' => $extra_var['amount'],
				'itemtaxed1' => '1',
				'autoapplycredit' => '1'
			);
		
			$output = array();
			$output = localAPI($command, $postData, $virtualizor_conf['callback_admin_user']);
			
			if($output['result'] == "success"){
				$data['result'] = $output['result'];
				$data['invoiceid'] = $output['invoiceid'];
			}else{
				$data['result'] = 'failed';
			}
		}else{
			$data[$uk]['result'] = 'failed';
		}

		echo json_encode($data);

		break;

	case 'get_balance':

		$data = array();

		$userdata = $extra_var['userdata'];

		$command = 'GetClientsDetails';
		
		foreach($userdata as $uk => $uv){

			$postData = array(
				'email' => $uv['whmcs_email'],
			);
	
			$output = localAPI($command, $postData, $virtualizor_conf['callback_admin_user']);
			// Now get the balance of the Client
			if($output['result'] == "success"){
				$data[$uk]['result'] = $output['result'];
				$data[$uk]['balance'] = $output['credit'];
			}else{
				$data[$uk]['result'] = 'failed';
			}

		}

		echo json_encode($data);

		break;

	// ==================================
	// Get Client ID of Virtualizor Users
	// ==================================
	case 'get_client_id':

		$data = array();

		$userdata = $extra_var['userdata'];
		
		$command = 'GetClientsDetails';

		foreach($userdata as $uk => $uv){
			$postData = array(
				'email' => $uv
			);
			
			$output = localAPI($command, $postData, $virtualizor_conf['callback_admin_user']);

			if($output['result'] == 'success'){	
				$data[$uk]['result'] = $output['result'];
				$data[$uk]['userid'] = $output['userid'];
			}else{
				$data[$uk]['result'] = 'failed';
			}
		}

		echo json_encode($data);

		break;	
		
	//==================
	// Default Scenario
	//==================
	default:
		echo 'failed';
}// End of Switch

