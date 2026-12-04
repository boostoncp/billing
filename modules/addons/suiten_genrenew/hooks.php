<?php

add_hook('ClientAreaProductDetailsOutput', 1, function($service) {
    if (!is_null($service)) {
        $serviceID = $service['service']->id;
		$userID = $service['service']->userid;
		$htmlret = '';
		if ($service['service']->nextDueDate < $service['service']->nextInvoiceDate) {
			// Masih ada unpaid invoice
			// $htmlret .= 'Unpaid<br/><br/>' . $service['service']->nextDueDate . ' inv ' . $service['service']->nextInvoiceDate
		} elseif ($service['service']->domainStatus != 'Active') {
			// Layanan tidak Aktif
		} elseif ($service['service']->billingCycle == 'Free Account') {
			// Free Service
		} else {
			// Aktifkan tombol generate
			
		$htmlret = '<script type="text/javascript">
                
                function genRenewInv() {
                    $(\'#s10_geninv\').hide().removeClass(\'cshown\');
                    $(\'#actions_details\').replaceWith(\'<div id="actions_details" style="padding: 10px;">Generating Invoice... <i class="fa fa-spinner fa-spin"></i>' . '' . '</div>\');
					$.post(\'modules/addons/suiten_genrenew/s10_dorenew.php\',
					{
						hid:'.$serviceID.',
						uid:'.$userID.'
					}, function(data){
						$(\'#actions_details\').empty().append( data );
					});
					$(\'#s10_geninvbutton\').hide().removeClass(\'cshown\');
                }
                function InvGenPop(force) {
                    $(\'#actions_details\').replaceWith(\'<div id="actions_details"></div>\');
                    if(force || $(\'#s10_geninv\').hasClass(\'cshown\')) {
                        $(\'#s10_geninv\').hide().removeClass(\'cshown\');
                        $(\'.cpm_ip\').val(\'\');
                    }else{
                        $(\'#s10_geninv\').show().addClass(\'cshown\');
                    }
                }
                
            </script>';			

    $htmlret .= '<div id="s10_geninvbutton" style="padding: 10px;"><input class="button" style="color: white; background-color: #008CBA; border-radius: 8px;" type="button" onclick="InvGenPop(); return false;" value="Generate Renewal Invoice" role="button" /></div>';
    $htmlret .= '<div id="s10_geninv" style="display: none; padding: 10px;">Next Invoice Due Date: '.$service['service']->nextInvoiceDate .'
        <input class="button" type="button" value="Confirm Generate" role="button" onclick="genRenewInv()" />
        <input class="button" type="button" onclick="InvGenPop(true); return false;" value="Cancel" role="button" />
    </div>
    <div id="actions_details"></div>';
			
			// $htmlret .= '<a href="#" class="btn btn-default" target="_blank">Generate Renewal Invoice</a><br/><br/>';
		}
		// $htmlret = 'ServiceID ' . $serviceID;
        return $htmlret;
    }
    return '';
});


add_hook('InvoiceCancelled', 1, function($vars) {

    if (!is_null($vars)) {

		$invid = $vars['invoiceid'];
		
		// logactivity( 'SUITEN_GenRenew: Revert product next due date related with Invoice ID: '.$invid);
		// Set each item next invoice date to next due date
		foreach (WHMCS\Database\Capsule::table('tblinvoiceitems')->WHERE([['invoiceid', $invid],['relid','>',0],['type','Hosting']])->get() as $invitem) {

			$relid = $invitem->relid;
			$nextdue = $invitem->duedate;
			
			$updatedUserCount = WHMCS\Database\Capsule::table('tblhosting')
				->where('id', $relid)
				->where('nextinvoicedate','>',$nextdue)
				->update(
					[
						'nextinvoicedate' => $nextdue,
					]
				);
			
			if ($updatedUserCount > 0) {
				logactivity( 'SUITEN_GenRenew: Revert Hosting duedate to ' . $nextdue . ' Invoice ID: '.$invid . ' Service ID: ' . $relid . " [" . $updatedUserCount. "]");
			}
		}
		
    }
    return '';
});


