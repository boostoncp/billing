<?php

if(!defined('WHMCS')){
	die('Unauthorized access');
}

class Module_Manager{
	
	public $version;
	public $path;
	public $module_path;
	public $cookie;
	public $module;
	public $upgrade_path;                                                                        
	
	function __construct(){
		
		$this->path = __DIR__;
		$this->upgrade_path = dirname(dirname(__DIR__));
		$this->module_path = dirname(__DIR__);
		$this->module = 'whmcs';
		
		$this->getversion();
		
	}
	
	function getversion($force = ''){
		
		if(!empty($this->version) && empty($force)){
			return $this->version;
		}
		
		$data = file_get_contents($this->module_path.'/version.json');

		$version_info = json_decode($data, 1);

		if(!(json_last_error() === JSON_ERROR_NONE)){
			return 'Invalid JSON format in version File';
		}

		$version_info = json_decode($data , 1);

		if(!array_key_exists('version', $version_info)){
			return 'Version not Present in JSON file';
		}

		$this->version = $version_info['version'];
		
		return $this->version;
	}
	
	function serverurls($todo){

		$url = '';

		switch($todo){
		
			case 'update_check':
			$url = 'http://api.virtualizor.com/whmcs-updates.php?type=whmcs';
			break;
			
			default :
			// Do nothing
		}
		
		return $url;
	}

	function check_for_updates(){

		$data = $this->get_softaculous_file($this->serverurls('update_check'));

		if(empty($data)){
			return false;
		}

		$version_update_info = json_decode($data, 1);
		if(is_array($version_update_info) && empty($version_update_info)){
			return false;
		}
		
		if(version_compare($version_update_info['version'], $this->version, '>') < 1){
			return false;
		}

		return $version_update_info;

	}

	function __curl($url, $post = '', $set_header = '', $referer_url = '', $post_type = ''){
		
		// Set the curl parameters.
		$ch = curl_init($url);
		curl_setopt($ch, CURLOPT_URL, $url);
		curl_setopt($ch, CURLOPT_VERBOSE, TRUE);

		// Turn off the server and peer verification (TrustManager Concept).
		curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, FALSE);
		curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, FALSE);

		curl_setopt($ch, CURLOPT_FOLLOWLOCATION, FALSE);

		// Is there a Cookie
		if(!empty($this->cookie)){
			curl_setopt($ch, CURLOPT_COOKIESESSION, true);
			curl_setopt($ch, CURLOPT_COOKIE, $this->cookie);
		}

		// Is there any file upload request
		if(!empty($_FILES)){
			$cFile = new CURLFile($_FILES['custom_file']['tmp_name'], $_FILES['custom_file']['type'], $_FILES['custom_file']['name']);
			$post['custom_file'] = $cFile;
		}

		// Check for post fields
		if(!empty($post)){
			if(empty($_FILES)){
				if($post_type == "json"){
					$post = json_encode($post);
					curl_setopt($ch, CURLOPT_HTTPHEADER, array('Content-Type: application/json'));
				}else{
					$post = http_build_query($post);
				}
			}
			curl_setopt($ch, CURLOPT_POST, TRUE);
			curl_setopt($ch, CURLOPT_POSTFIELDS, $post);
		}

		// Check the Header
		curl_setopt($ch, CURLOPT_HEADER, FALSE);
		if(!empty($set_header)){
			curl_setopt($ch, CURLOPT_HEADER, TRUE);
		}
		curl_setopt($ch, CURLOPT_RETURNTRANSFER, TRUE);

		if(!empty($referer_url)){
			curl_setopt($ch, CURLOPT_REFERER, $referer_url);
		}

		// UserAgent
		curl_setopt($ch, CURLOPT_USERAGENT, 'Softaculous');

		//Get response from the server.
		$resp = array();
		$resp['result'] = curl_exec($ch);
		$resp['error'] = curl_error($ch);
		$resp['info'] = curl_getinfo($ch);
		
		curl_close($ch);
		return $resp;
	}

	function get_softaculous_file($url){
	
		// Set the curl parameters.
		$ch = curl_init();
		curl_setopt($ch, CURLOPT_URL, $url);
		
		// Turn off the server and peer verification (TrustManager Concept).
		curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, FALSE);
		curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, FALSE);
	
		// Follow redirects
		curl_setopt($ch, CURLOPT_FOLLOWLOCATION, TRUE);
		
		// UserAgent and Cookies
		curl_setopt($ch, CURLOPT_USERAGENT, 'Softaculous');
		
		curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
		curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 120); // Max time to connect
	
		// Get response from the server.
		$file = curl_exec($ch);

		$meta = curl_getinfo($ch);
		$curl_errno = curl_errno($ch);
		
		curl_close($ch);
		
		return $file;
		
	}
	
	function updatepackage($force = ''){
		
		$ret = false;
		
		// Has the user disabled updates ?
		if(!empty($GLOBALS['virtualizor_conf']['disable_auto_update']) && empty($force)){
			return false;
		}
		
		//////////////////////////////
		// 1) GET the UPDATE INFO
		//////////////////////////////
		
		$info = $this->check_for_updates();
			
		//Was there some info recieved
		if(empty($info['version'])){
			return false;
		}
		
		// Got the info
		
		//Is there any updates ????
		if(empty($info['link'])){
			return false;
		}
		
		//////////////////////////////
		// 2) GET the UPGRADE Zip File
		//////////////////////////////
		
		$data = $this->get_softaculous_file($info['link']);
		
		//Did we get the file
		if(empty($data)){
			logActivity('[Virtualizor] Did not find the data from the link to update the module');
			return false;
		}
		
		$upgradefile = $this->upgrade_path.'/VIRT_MOD_('.$info['version'].').zip';
		
		//Write the file
		if(!file_put_contents($upgradefile, $data)){
			return false;
		}
		
		if(hash_file('md5', $upgradefile) != $info['hash']){
			return false;
		}
		
		// ////////////////////////////
		// // 3) UNZIP the UPGRADE File
		// ////////////////////////////
		
		$zip = new ZipArchive;
		
		$res = $zip->open($upgradefile);
		
		if($res === TRUE){
			$ret = $zip->extractTo($this->upgrade_path);
			$zip->close();
		}
		
		////////////////////////////
		// 4) CALL UPGRADE Function
		////////////////////////////
		
		//Now if there is some a file upgrade.php we need to call it
		if(is_file($this->path.'/upgrade.php')){
			@include_once($this->path.'/upgrade.php');
			if(function_exists('_upgrade')){
				//Pass what version you are upgrading from
				call_user_func('_upgrade', $this->version);
			}
		}
		
		/////////////////////////////////
		// 5) DELETE The UPGRADE Zip File
		/////////////////////////////////
		@unlink($upgradefile);
		@unlink($this->path.'/upgrade.php');
		
		return $ret;

	}
	
}
