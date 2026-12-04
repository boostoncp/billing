<?php
/**
 * WHMCS SDK Sample Addon Module
 *
 * An addon module allows you to add additional functionality to WHMCS. It
 * can provide both client and admin facing user interfaces, as well as
 * utilise hook functionality within WHMCS.
 *
 * This sample file demonstrates how an addon module for WHMCS should be
 * structured and exercises all supported functionality.
 *
 * Addon Modules are stored in the /modules/addons/ directory. The module
 * name you choose must be unique, and should be all lowercase, containing
 * only letters & numbers, always starting with a letter.
 *
 * Within the module itself, all functions must be prefixed with the module
 * filename, followed by an underscore, and then the function name. For this
 * example file, the filename is "suiten_genrenew" and therefore all functions
 * begin "suiten_genrenew_".
 *
 * For more information, please refer to the online documentation.
 *
 * @see https://developers.whmcs.com/addon-modules/
 *
 * @copyright Copyright (c) WHMCS Limited 2017
 * @license http://www.whmcs.com/license/ WHMCS Eula
 */

/**
 * Require any libraries needed for the module to function.
 * require_once __DIR__ . '/path/to/library/loader.php';
 *
 * Also, perform any initialization required by the service's library.
 */

use WHMCS\Database\Capsule;
use WHMCS\Module\Addon\suiten_genrenew\Admin\AdminDispatcher;
use WHMCS\Module\Addon\suiten_genrenew\Client\ClientDispatcher;

if (!defined("WHMCS")) {
    die("This file cannot be accessed directly");
}

function suiten_genrenew_config()
{
    return [
        'name' => 'SUITEN GenRenew',
        'description' => 'Generate Renewal Invoice earlier by client',
        'author' => "<a href='https://www.buana.net/' target='_blank'><img width='100px' src='data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAGQAAAA1CAYAAAC3ME4GAAAAGXRFWHRTb2Z0d2FyZQBBZG9iZSBJbWFnZVJlYWR5ccllPAAAAyJpVFh0WE1MOmNvbS5hZG9iZS54bXAAAAAAADw/eHBhY2tldCBiZWdpbj0i77u/IiBpZD0iVzVNME1wQ2VoaUh6cmVTek5UY3prYzlkIj8+IDx4OnhtcG1ldGEgeG1sbnM6eD0iYWRvYmU6bnM6bWV0YS8iIHg6eG1wdGs9IkFkb2JlIFhNUCBDb3JlIDUuMy1jMDExIDY2LjE0NTY2MSwgMjAxMi8wMi8wNi0xNDo1NjoyNyAgICAgICAgIj4gPHJkZjpSREYgeG1sbnM6cmRmPSJodHRwOi8vd3d3LnczLm9yZy8xOTk5LzAyLzIyLXJkZi1zeW50YXgtbnMjIj4gPHJkZjpEZXNjcmlwdGlvbiByZGY6YWJvdXQ9IiIgeG1sbnM6eG1wPSJodHRwOi8vbnMuYWRvYmUuY29tL3hhcC8xLjAvIiB4bWxuczp4bXBNTT0iaHR0cDovL25zLmFkb2JlLmNvbS94YXAvMS4wL21tLyIgeG1sbnM6c3RSZWY9Imh0dHA6Ly9ucy5hZG9iZS5jb20veGFwLzEuMC9zVHlwZS9SZXNvdXJjZVJlZiMiIHhtcDpDcmVhdG9yVG9vbD0iQWRvYmUgUGhvdG9zaG9wIENTNiAoV2luZG93cykiIHhtcE1NOkluc3RhbmNlSUQ9InhtcC5paWQ6RkMxMjUyQzY1NDQ3MTFFQjkxRTY5NTUwQTJENDA2NTgiIHhtcE1NOkRvY3VtZW50SUQ9InhtcC5kaWQ6RkMxMjUyQzc1NDQ3MTFFQjkxRTY5NTUwQTJENDA2NTgiPiA8eG1wTU06RGVyaXZlZEZyb20gc3RSZWY6aW5zdGFuY2VJRD0ieG1wLmlpZDpGQzEyNTJDNDU0NDcxMUVCOTFFNjk1NTBBMkQ0MDY1OCIgc3RSZWY6ZG9jdW1lbnRJRD0ieG1wLmRpZDpGQzEyNTJDNTU0NDcxMUVCOTFFNjk1NTBBMkQ0MDY1OCIvPiA8L3JkZjpEZXNjcmlwdGlvbj4gPC9yZGY6UkRGPiA8L3g6eG1wbWV0YT4gPD94cGFja2V0IGVuZD0iciI/PnVRvzYAABQeSURBVHja7FwHfBTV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'></a>",
        'language' => 'english',
        'version' => '1.4',
    ];
}

function suiten_genrenew_activate()
{
return [
            // Supported values here include: success, error or info
            'status' => 'success',
            'description' => 'Activated',
        ];
}

/**
 * Deactivate.
 *
 * Called upon deactivation of the module.
 * Use this function to undo any database and schema modifications
 * performed by your module.
 *
 * This function is optional.
 *
 * @see https://developers.whmcs.com/advanced/db-interaction/
 *
 * @return array Optional success/failure message
 */
function suiten_genrenew_deactivate()
{
return [
            // Supported values here include: success, error or info
            'status' => 'success',
            'description' => 'Deactivated',
        ];
}

function suiten_genrenew_upgrade($vars)
{
    $currentlyInstalledVersion = $vars['version'];

    if ($currentlyInstalledVersion < 1.1) {
    }

    if ($currentlyInstalledVersion < 1.2) {
    }
}

function suiten_genrenew_output($vars)
{
    echo "<p>No Output</p>";
}

function suiten_genrenew_sidebar($vars)
{

    $sidebar = '<p>No Sidebar output HTML</p>';
    return $sidebar;
}

/**
 * Client Area Output.
 *
 * Called when the addon module is accessed via the client area.
 * Should return an array of output parameters.
 *
 * This function is optional.
 *
 * @see suiten_genrenew\Client\Controller::index()
 *
 * @return array
 */
function suiten_genrenew_clientarea($vars)
{
    // Get common module parameters
    $modulelink = $vars['modulelink']; // eg. index.php?m=suiten_genrenew
    $version = $vars['version']; // eg. 1.0
    $_lang = $vars['_lang']; // an array of the currently loaded language variables

    // Get module configuration parameters
    $configTextField = $vars['Text Field Name'];
    $configPasswordField = $vars['Password Field Name'];
    $configCheckboxField = $vars['Checkbox Field Name'];
    $configDropdownField = $vars['Dropdown Field Name'];
    $configRadioField = $vars['Radio Field Name'];
    $configTextareaField = $vars['Textarea Field Name'];

    /**
     * Dispatch and handle request here. What follows is a demonstration of one
     * possible way of handling this using a very basic dispatcher implementation.
     */

    $action = isset($_REQUEST['action']) ? $_REQUEST['action'] : '';

    $dispatcher = new ClientDispatcher();
    return $dispatcher->dispatch($action, $vars);
}