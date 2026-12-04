<?php

use WHMCS\Session;
use Carbon\Carbon;
use WHMCS\Database\Capsule;

if("" == trim($_POST['hid'])){
    die("Invalid Call");
}    

require "../../../init.php";

foreach (WHMCS\Database\Capsule::table('tblhosting')->WHERE('id', $_POST['hid'])->get() as $hosting) {
    $uid = $hosting->userid;
	$hid = $hosting->id;
	$domname = $hosting->domain;
	$billcycle = $hosting->billingcycle;
	$pkg = $hosting->packageid;
	$nextdue = $hosting->nextduedate;
	$amt = $hosting->amount;
	$paymethod = $hosting->paymentmethod;
}

foreach (WHMCS\Database\Capsule::table('tblproducts')->WHERE('id', $pkg)->get() as $produk) {
    $prodname = $produk->name;
	$paytype = $produk->paytype;
}

// paytype recurring

if ($_POST['uid'] == $uid && $paytype == 'recurring' ) {

	// Generate
	$tglskr = date('Y-m-d');

	if ($billcycle == "Monthly") {
		$untildt = date('Y-m-d', strtotime("+1 month -1 day", strtotime($nextdue)));
	} elseif ($billcycle == "Quarterly") {
		$untildt = date('Y-m-d', strtotime("+3 months -1 day", strtotime($nextdue)));
	} elseif ($billcycle == "Semi-Annually") {
		$untildt = date('Y-m-d', strtotime("+6 months -1 day", strtotime($nextdue)));
	} elseif ($billcycle == "Annually") {
		$untildt = date('Y-m-d', strtotime("+1 year -1 day", strtotime($nextdue)));
	} elseif ($billcycle == "Biennially") {
		$untildt = date('Y-m-d', strtotime("+2 years -1 day", strtotime($nextdue)));
	} elseif ($billcycle == "Triennially") {
		$untildt = date('Y-m-d', strtotime("+3 years -1 day", strtotime($nextdue)));
	} else {
		$untildt = "";
	}
	
	if ($untildt <> "") {
		
		// Buat periode
		$date_format =  WHMCS\Database\Capsule::table('tblconfiguration')
              ->where('setting', '=', 'DateFormat')
              ->value('value');
		$date_format = str_replace("DD", "d", $date_format);
		$date_format = str_replace("MM", "m", $date_format);
		$date_format = str_replace("YYYY", "Y", $date_format);
			  
		$periode = date($date_format, strtotime($nextdue));
		$periode .= " - ";
		$periode .= date($date_format, strtotime($untildt));
		
		$invitemdesc = $prodname . " - " . $domname . " (" . $periode . ")";

		logactivity( 'SUITEN_GenRenew: Client ID: ' . $uid . ' Generate Early Renewal for Service ID: ' . $hid . ' due '. $nextdue, $uid);

		// Create Invoice
		$command = 'CreateInvoice';
		$postData = array(
					'userid' => $uid,
					'status' => 'Unpaid',
					'date' => $tglskr,
					'duedate' => $nextdue,
					'itemdescription1' => $invitemdesc,
					'itemamount1' => $amt,
		);
		$results = localAPI($command, $postData);

		if ($results['result'] == 'success'){
			$invbaru = $results['invoiceid'];
			$url  = WHMCS\Database\Capsule::table('tblconfiguration')->where('setting','=','SystemURL')->first();
			$system_url = $url->value;
			echo "Invoice <a href=\"" .$system_url. "/viewinvoice.php?id=".$invbaru."\">#". $invbaru . "</a> is generated";

			// update next due date hosting
			$updatedHosting = 0;
			$updatedInvoiceItems = 0;
			$nextinvdate = date('Y-m-d', strtotime("+1 day", strtotime($untildt)));
			try {				
				$updatedHosting = Capsule::table('tblhosting')
					->where('id', $hid)
					->update(
						[
							'nextinvoicedate' => $nextinvdate,
						]
					);
					
				$updatedInvoiceItems = Capsule::table('tblinvoiceitems')
					->where('invoiceid', $invbaru)
					->where('description', $invitemdesc)
					->update(
						[
							'type' => 'Hosting',
							'relid' => $hid,
							'duedate' => $nextdue,
							'paymentmethod' => $paymethod,
						]
					);
				
			} catch (\Exception $e) {
				//  echo "I could not update data. {$e->getMessage()}";
				if ($updatedHosting == 0) {
					logactivity( 'SUITEN_GenRenew: Cannot update hosting ' . $hid . ' nextinv '. $nextinvdate . ' ' . $e->getMessage(), $uid);
				} elseif ($updatedInvoiceItems == 0) {
					logactivity( 'SUITEN_GenRenew: Cannot update invoicedata ' . $hid . ' ' . $e->getMessage(), $uid);
				} else {
					logactivity( 'SUITEN_GenRenew: Cannot update data ' . $hid . ' ' . $e->getMessage(), $uid);
				}
			}
			
			// update relid invoice

		} else {
			// echo "Cannot generate Invoice [".$hid."]";
			logactivity( 'SUITEN_GenRenew: Cannot generate Invoice for Service ' . $hid, $uid);
		}	
		
	} else {
		// echo "Unknown Billing Cycle [".$hid."] ". $billcycle . ".";
		logactivity( 'SUITEN_GenRenew: Unknown Billing Cycle ' . $hid, $uid);
	}	
	
} else {
	// Invalid
	echo "Invalid Data UID " . $_POST['uid'] . "/".$uid. " paket " . $pkg . " type " . $paytype ;
}

?>