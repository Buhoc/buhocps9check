<?php

if (!defined('_PS_VERSION_')) {
    exit;
}

/**
 * 1.6.3 loads its CSS and JS again on PrestaShop 1.6 and 1.7, where a query
 * string in the file URL made PrestaShop drop them. Settings stay as they are.
 */
function upgrade_module_1_6_3($module)
{
    $module->sendInstallNotice('upgrade');

    return true;
}
