<?php

if(php_sapi_name() != 'cli'){
	die('Only CLI usage allowed');
}

@define('VIRTUALIZOR', 1);

unset($argv[0]);
	
// Get the parameters for data
foreach($argv as $k => $v){
	$v = ltrim($v, '-');
	$temp = explode('=', $v);
	$cli_data[$temp[0]] = $temp[1];
}

// Debug code in background
if(!empty($cli_data['debug']) && $cli_data['debug'] == 'died'){
	function died_cli(){
		 print_r(error_get_last());
	}
	register_shutdown_function('died_cli');
}

if(file_exists(__DIR__.'/virtualizor_conf.php')){
	include_once(__DIR__.'/virtualizor_conf.php');
}

include_once(__DIR__.'/php/module_manager.php');

$module_manager = new Module_Manager();

$force = '';
if(isset($cli_data['force'])){
	$force = 1;
}

// Update the package
$module_manager->updatepackage($force);