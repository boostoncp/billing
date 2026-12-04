<div class="row">
	<div class="col-md-12">
		<div class="alert alert-warning">
			Are you sure want to reinstall the OS?
		</div>
		<form method="post" action="" style="margin-top: 10px">
			<input type="hidden" name="modaction" value="{$modaction}">
			<div class="form-group">
				<label class="control-label">Please Choose OS</label>
				<select class="form-control" style="width: 25%" name="server_profile_id" required>
					<option value="" disabled selected>Choose OS</option>
					{foreach from=$options item=option}
						<option value="{$option->product_option_id}">{$option->display_name}</option>
					{/foreach}
				</select>
			</div>
			<div class="form-group">
				<button type="submit" class="btn btn-success">Yes</button>
				<button onclick="window.location = 'clientarea.php?action=productdetails&id={$params.serviceid}';" class="btn btn-danger" type="button">No</button>
			</div>
		</form>
	</div>
</div>