<?php

if(!defined('WHMCS')){
	die('Unauthorized access');
}

//////////////////////////////////////////////////////////////
//===========================================================
// softaculous_extra.php
//===========================================================
// SOFTACULOUS 
// Version : 1.1
// Inspired by the DESIRE to be the BEST OF ALL
// ----------------------------------------------------------
// Started by: Alons
// Date:       10th Jan 2009
// Time:       21:00 hrs
// Site:       http://www.softaculous.com/ (SOFTACULOUS)
// ----------------------------------------------------------
// Please Read the Terms of use at http://www.softaculous.com
// ----------------------------------------------------------
//===========================================================
// (c)Softaculous Inc.
//===========================================================
//////////////////////////////////////////////////////////////

global $virtualizor_conf;


// If You want to give custom names to the Custom Fields
// Uncomment the fields and change the values as per the discription on the wiki : http://virtualizor.com/wiki/WHMCS_Module


// Configurable Options
$virtualizor_conf['fields']['ips'] = 'Number of IPs';
$virtualizor_conf['fields']['ips6'] = 'Number of IPv6 Address';
$virtualizor_conf['fields']['ips6_subnet'] = 'Number of IPv6 Subnet';
$virtualizor_conf['fields']['ips_int'] = 'Number of Internal IP Address';
$virtualizor_conf['fields']['space'] = 'Space';
$virtualizor_conf['fields']['ram'] = 'RAM';
$virtualizor_conf['fields']['bandwidth'] = 'Bandwidth';
$virtualizor_conf['fields']['cores'] = 'CPU Cores';
$virtualizor_conf['fields']['network_speed'] = 'Network Speed';
$virtualizor_conf['fields']['OS'] = 'Operating System';
$virtualizor_conf['fields']['ctrlpanel'] = 'Control Panel';
$virtualizor_conf['fields']['slave_server'] = 'Server';
$virtualizor_conf['fields']['server_group'] = 'Region';
$virtualizor_conf['fields']['cpu_percent'] = 'CPU Percent';
$virtualizor_conf['fields']['total_iops_sec'] = 'Total I/Os per sec';
$virtualizor_conf['fields']['read_bytes_sec'] = 'Read Mega Bytes/s';
$virtualizor_conf['fields']['write_bytes_sec'] = 'Write Mega Bytes/s';
$virtualizor_conf['fields']['upload_speed'] = 'Upload Speed (KB)';

// Control Panel API Keys
$virtualizor_conf['cp']['buy_cpanel_login'] = '';
$virtualizor_conf['cp']['buy_cpanel_apikey'] = '';

// Node Selection Algo
$virtualizor_conf['node_ram_select'] = 0;

// Enable/Disable Display Enduser Operations.
// Disable = 0
// Enable = 1
$virtualizor_conf['client_ui']['control_panel_install'] = 1;
$virtualizor_conf['client_ui']['os_reinstall'] = 1;
$virtualizor_conf['client_ui']['backups'] = 1;
$virtualizor_conf['client_ui']['hostname'] = 1;
$virtualizor_conf['client_ui']['novnc'] = 1; // 0 hides noVNC in the WHMCS client area and blocks its launch
$virtualizor_conf['client_ui']['openvz_ram_graph_hide'] = 0;

// VM Termination
// Disable = 1
// Enable = 0
$virtualizor_conf['admin_ui']['disable_terminate'] = 0;

//Preserve Information about the VS
// No = 0 (Default)
// Yes = 1
$virtualizor_conf['admin_ui']['preserve_info'] = 0;

// Log Level
$virtualizor_conf['loglevel'] = 0;

$virtualizor_conf['client_ui']['direct_login'] = 0;

$virtualizor_conf['client_ui']['disable_sso'] = 0;

// Custom VPS Hostname Control
// If enabled, VPS Hostname will be generated as the text you define here e.g. 
// If you set the value vps{ID}-{RAND3} then the VPS Hostname will be vps31-xsg
$virtualizor_conf['vps_control']['custom_hname'] = '';

// Load as per old module
$virtualizor_conf['no_virt_plans'] = 0;

// Remove left side bar options (Like Start VPS, Change Password)
// No = 0 (Default)
// Yes = 1
$virtualizor_conf['client_ui']['hide_sidebar'] = 0;
// If enabled, the SSO / Login to Virtualizor links use the standard HTTPS port (443) instead of 4083.
// No = 0 (Default)
// Yes = 1
$virtualizor_conf['use_sso_on_80'] = 0;

// Public address of the enduser panel for the SSO / Login to Virtualizor links, e.g.
// https://panel.example.com (when the panel is behind a proxy like Cloudflare). Empty = the server
// hostname with use_sso_on_80 above. The API calls always go to the server IP on port 4083.
$virtualizor_conf['sso_public_url'] = '';


// cPanels Manage2 API details and configuration setting
$virtualizor_conf['cp']['cpanel_manage2_username'] = '';
$virtualizor_conf['cp']['cpanel_manage2_password'] = '';

//cPanel Manage2 account's Group Name
$virtualizor_conf['cp']['cpanel_manage2_group'] = '';
//cPanel Manage2 account's Package Name
$virtualizor_conf['cp']['cpanel_manage2_pkg'] = '';

//Are we providing ram in GBs
$virtualizor_conf['ram_in_gb'] = 0;

// Bandwidth Overusage Charges Per GB
$virtualizor_conf['bandwidth_overusage_charge'] = 0;

// Custom language set by the clients
// Value must be the matched by the individual language folder in the module
$virtualizor_conf['default_language'] = '';
$virtualizor_conf['enable_admin_sso'] = 0;

// If set to 1, then it will create "serid" custom field which will store the server ID where the VM is provisioned
$virtualizor_conf['add_serid_custom_field'] = 0;

// To force the theme mode. Values will be light/dark. By default it will be blank, if its blank then user can set theme by clicking on icon
$virtualizor_conf['theme_mode'] = '';

// Set the alias for VPS 
$virtualizor_conf['vm_short'] = '';

// Set the alias for VPS server
$virtualizor_conf['vm_long'] = '';

// Disable setup wizard
$virtualizor_conf['disable_setup_wizard'] = 1;
$virtualizor_conf['disable_toggle_theme'] = 0;

// Callback settings
$virtualizor_conf['callback_admin_user'] = 'admin';
$virtualizor_conf['callback_hash_key'] = [];
$virtualizor_conf['callback_connection_ip'] = [];

// Use 443 port for VNC console (Default it will use 4083 which might not work if cloudflare (free) is enabled)
$virtualizor_conf['novnc_use_443'] = 0;

// Disable auto update of the module. If you want to update the module manually, then set this value to 1. By default it is set to 0 which means auto update is enabled.
$virtualizor_conf['disable_auto_update'] = 0;