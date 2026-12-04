<?php

// Last Updated 08-05-2025
// Version: 1.0.0

use WHMCS\Database\Capsule;

// Include the NOC API
if(!class_exists('SOFT_NOC')){
	include_once('noc_api.inc');
}

function virtualizor_licensing_configoptions(){

	$sql = Capsule::table('tblcustomfields')
			->where('type', 'product')
			->where('relid', $_REQUEST['id'])
			->where('fieldname', 'License IP')
			->get();
	
	if(empty($sql)){
		Capsule::table('tblcustomfields')
			->insert(array(
				"type" => "product",
				"relid" => $_REQUEST['id'],
				"fieldname" => "License IP",
				"fieldtype" => "text",
				"required" => "on",
				"showorder" => "on"
			));
	}

	$sql = Capsule::table('tblcustomfields')
				->where('type', 'product')
				->where('relid', $_REQUEST['id'])
				->where('fieldname', 'License Key')
				->get();
	
	if(empty($sql)){
		Capsule::table('tblcustomfields')
			->insert(array(
				"type" => "product",
				"relid" => $_REQUEST['id'],
				"fieldname" => "License Key",
				"fieldtype" => "text",
				"adminonly" => "on"
			));
	}

	$sql = Capsule::table('tblcustomfields')
				->where('type', 'product')
				->where('relid', $_REQUEST['id'])
				->where('fieldname', 'License ID')
				->get();
	
	if(empty($sql)){
		Capsule::table('tblcustomfields')
			->insert(array(
				"type" => "product",
				"relid" => $_REQUEST['id'],
				"fieldname" => "License ID",
				"fieldtype" => "text",
				"adminonly" => "on"
			));
	}

	// $sql = Capsule::table('tblcustomfields')
	// 			->where('type', 'product')
	// 			->where('relid', $_REQUEST['id'])
	// 			->where('fieldname', 'Months')
	// 			->get();
	
	// if(empty($sql)){
	// 	Capsule::table('tblcustomfields')
	// 		->insert(array(
	// 			"type" => "product",
	// 			"relid" => $_REQUEST['id'],
	// 			"fieldname" => "Months",
	// 			"fieldtype" => "dropdown",
	// 			"fieldoptions" => "1M|1 Month,2M|2 Months,3M|3 Months,4M|4 Months,5M|5 Months,6M|6 Months,7M|7 Months,8M|8 Months,9M|9 Months,10M|10 Months,11M|11 Months,1Y|12 Months"
	// 		));
	// }

	$sql = Capsule::table('tblcustomfields')
				->where('type', 'product')
				->where('relid', $_REQUEST['id'])
				->where('fieldname', 'Number of VPS')
				->get();
	
	if(empty($sql)){
		Capsule::table('tblcustomfields')
			->insert(array(
				"type" => "product",
				"relid" => $_REQUEST['id'],
				"fieldname" => "Number of VPS",
				"fieldtype" => "dropdown",
				"fieldoptions" => "0|Unlimited,1,2,3,4,5,6,7,8"
			));
	}
		
	$configarray = array(
		"Softaculous Username" => array( "Type" => "text", "Size" => "35" ),
		"Softaculous Password" => array( "Type" => "password", "Size" => "35" )
	);
	
	return $configarray;
}

function virtualizor_licensing_createaccount($params){
	
	// Initiate the class with your NOC Account Credentials
	$noc = new SOFT_NOC($params['configoption1'], $params['configoption2']);
	
	// By default it will be 1M if it is empty
	$params['customfields']['Months'] = (empty($params['customfields']['Months']) ? '1M' : $params['customfields']['Months']);

	// By default it will be 1 (Premium) if it is empty
	$type = (empty($params['configoptions']['License Type']) ? 1 : $params['configoptions']['License Type']);
	
	// Buy / renew a License
	$noc->virt_buy($params['customfields']['License IP'], $params['customfields']['Months'], 0, $params['customfields']['Number of VPS'], $type);
	
	//r_print(unserialize($noc->raw_response));
	$result = unserialize($noc->raw_response);
	
	if(empty($result['error'])){

		$sel_key = Capsule::table('tblcustomfieldsvalues')
						->join('tblcustomfields','tblcustomfields.id','=','tblcustomfieldsvalues.fieldid')
						->where('tblcustomfields.fieldname', 'License Key')
						->where('tblcustomfieldsvalues.relid', $params['serviceid'])
						->get();
		$key = 	(array) $sel_key[0];		
		
		if(!empty($key)){
			Capsule::table('tblcustomfieldsvalues')
				->join('tblcustomfields','tblcustomfields.id','=','tblcustomfieldsvalues.fieldid')
				->where('tblcustomfields.fieldname', 'License Key')
				->where('tblcustomfieldsvalues.relid', $params['serviceid'])
				->update(array(
					'tblcustomfieldsvalues.value' => $result['license']
				));
		
		}else{			
			$sel_field_id = Capsule::table('tblcustomfields')
								->select('id')
								->where('fieldname', 'License Key')
								->where('relid', $params['pid'])
								->first();
			
			$field_id = $sel_field_id->id;

			Capsule::table('tblcustomfieldsvalues')
				->insert(array(
					"fieldid" => $field_id,
					"relid" => $params['serviceid'],
					"value" => $result['license']
				));
		}

		$sel_id = Capsule::table('tblcustomfieldsvalues')
						->join('tblcustomfields','tblcustomfields.id','=','tblcustomfieldsvalues.fieldid')
						->where('tblcustomfields.fieldname', 'License ID')
						->where('tblcustomfieldsvalues.relid', $params['serviceid'])
						->get();
		$id = (array) $sel_id[0];	
		
		if(!empty($id)){
			Capsule::table('tblcustomfieldsvalues')
				->join('tblcustomfields','tblcustomfields.id','=','tblcustomfieldsvalues.fieldid')
				->where('tblcustomfields.fieldname', 'License ID')
				->where('tblcustomfieldsvalues.relid', $params['serviceid'])
				->update(array(
					'tblcustomfieldsvalues.value' => $result['lid']
				));
			
		}else{
			$sel_field_id = Capsule::table('tblcustomfields')
					->select('id')
					->where('fieldname', 'License ID')
					->where('relid', $params['pid'])
					->first();
			
			$field_id = $sel_field_id->id;

			Capsule::table('tblcustomfieldsvalues')
				->insert(array(
					"fieldid" => $field_id,
					"relid" => $params['serviceid'],
					"value" => $result['lid']
				));
		}
		
		return "success";
	}
	
	foreach($result['error'] as $value){
		return strip_tags($value);
	}
}

// This will be called when the monthly Invoice is paid by the user
function virtualizor_licensing_renew($params){
	
	// Initiate the class with your NOC Account Credentials
	$noc = new SOFT_NOC($params['configoption1'], $params['configoption2']);
	
	// By default it will be 1M if it is empty
	$params['customfields']['Months'] = (empty($params['customfields']['Months']) ? '1M' : $params['customfields']['Months']);

	// By default it will be 1 (Premium) if it is empty
	$type = (empty($params['configoptions']['License Type']) ? 1 : $params['configoptions']['License Type']);
	
	// Buy / renew a License
	$noc->virt_buy($params['customfields']['License IP'], $params['customfields']['Months'], 0, $params['customfields']['Number of VPS'], $type);
	
	//r_print(unserialize($noc->raw_response));
	$result = unserialize($noc->raw_response);
	
	if(empty($result['error'])){
		return "success";
	}
	
	foreach($result['error'] as $value){
		return strip_tags($value);
	}
}

function virtualizor_licensing_terminateaccount($params){
	
	// Initiate the class with your NOC Account Credentials
	$noc = new SOFT_NOC($params['configoption1'], $params['configoption2']);
		
	$noc->virt_refund_and_cancel($params['customfields']['License Key']);
		
	$result = unserialize($noc->raw_response);
	
	if(empty($result['error'])){
		return "success";
	}
	
	foreach($result['error'] as $value){
		return strip_tags($value);
	}
}

function virtualizor_licensing_suspendaccount($params){
	
	// Initiate the class with your NOC Account Credentials
	$noc = new SOFT_NOC($params['configoption1'], $params['configoption2']);
	
	$noc->virt_removeautorenewal($params['customfields']['License Key']);
		
	//r_print(unserialize($noc->raw_response));
	$result = unserialize($noc->raw_response);
	
	if(empty($result['error'])){
		return "success";
	}
	
	foreach($result['error'] as $value){
		return strip_tags($value);
	}
}

function virtualizor_licensing_unsuspendaccount($params){
	return true;
}

function virtualizor_licensing_view($params){
	// WHMCS does not allow to redirect
	echo '<script>window.location = "http://www.softaculous.com/noc?ca=virtlicense&lid='.$params['customfields']['License ID'].'";</script>';
	exit;
}

function virtualizor_licensing_admincustombuttonarray(){
	return array("View License" => "view");
}

function virtualizor_licensing_update($params){
	
	// Initiate the class with your NOC Account Credentials
	$noc = new SOFT_NOC($params['configoption1'], $params['configoption2']);
	
	$noc->virt_editips($params['customfields']['License ID'], $_GET['licenseip']);

	//r_print(unserialize($noc->raw_response));
	$result = unserialize($noc->raw_response);
	
	if (empty($result['error'])){
		Capsule::table('tblcustomfieldsvalues')
				->join('tblcustomfields','tblcustomfields.id','=','tblcustomfieldsvalues.fieldid')
				->where('tblcustomfields.fieldname', 'License IP')
				->where('tblcustomfieldsvalues.relid', $params['serviceid'])
				->update(array(
					'tblcustomfieldsvalues.value' => mysqli_real_escape_string($_GET['licenseip'])
				));

		return "success";
	}else{
		foreach($result['error'] as $value){
			return strip_tags($value);
		}
	}
}

function virtualizor_licensing_clientareacustombuttonarray(){
	return array("Update" => "update");
}

function virtualizor_licensing_ClientArea($params){
		
	$code = '<table width="550" align="center">
			<tr>
				<td align="center"><h3>Enter the IP to Change the License IP </h3></td>
			</tr>
			<tr>
				<td>License IP : <input type="text" name="licenseip" value="'.$params['customfields']['License IP'].'" size="30" id="licenseip"/></td><td><input type="submit" name="submitip" value="Change IP" class="btn" onClick="window.location=\'clientarea.php?action=productdetails&id='.$params['serviceid'] . '&modop=custom&a=update&licenseip=\'+licenseip.value"/></td>
			</tr>';
	
	if($_GET['a'] == 'update'){
		$theme = virtualizor_licensing_update($params);
	}
	
	// Show a Form
	if(!empty($theme)){		
		$code .= $theme;
	}
	
	$code .= '</table>';
	return $code;
}

?>