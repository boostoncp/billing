<?php

use WHMCS\Database\Capsule;

if("" == trim($_GET['uid'])){
    die("Invalid Call");
}
$uid = $_GET['uid'];
require "../../../init.php";

# Check Unpaid Add Funds
$adaunpaid = 0;
foreach (WHMCS\Database\Capsule::table('tblinvoices')->WHERE('userid', $uid)->WHERE('status','Unpaid')->get() as $unpaidinv) {
  $getUnpaidAddFund = Capsule::table('tblinvoiceitems')->where('type', 'AddFunds')->where('invoiceid',$unpaidinv->id)->get();
  if ($getUnpaidAddFund->count() > 0) {
	  $adaunpaid = 1;

			try {				
				$updatedUserCount = Capsule::table('tblinvoices')
					->where('id', $unpaidinv->id)
					->update(
						[
							'status' => 'Cancelled',
						]
					);
									
			} catch (\Exception $e) {
				echo "I could not update data. {$e->getMessage()}";
			}
  }
}

$url  = WHMCS\Database\Capsule::table('tblconfiguration')->where('setting','=','SystemURL')->first();
$system_url = $url->value;
 
header( "Location: ".$system_url. "clientarea.php" );
exit;

?>