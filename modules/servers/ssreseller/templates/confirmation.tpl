<div class="row">
	<div class="col-md-12">
		<div class="alert alert-warning">
			{$question}
		</div>
		<form method="post" action="" style="margin-top: 10px">
			<input type="hidden" name="modaction" value="{$modaction}">
			<div class="col-md-12 text-center">
				<button type="submit" class="btn btn-success">Yes</button>
				<button onclick="window.location = 'clientarea.php?action=productdetails&id={$params.serviceid}';" class="btn btn-danger" type="button">No</button>
			</div>
		</form>
	</div>
</div>