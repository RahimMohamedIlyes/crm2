<?php

// Load some libraries
require_once(DOM_CMS_ROOT.'libraries/Browser.php');

if(DEBUG_MODE) {
	require_once(DOM_CMS_ROOT.'libraries/krumo/class.krumo.php');
}

// Retrieve the main classes and functions
require_once(DOM_CMS_ROOT.'includes/functions.php');
require_once(DOM_CMS_ROOT.'includes/functions.sql.php');
require_once(DOM_CMS_ROOT.'includes/dom.class.php');
require_once(DOM_CMS_ROOT.'includes/dom.database.class.php');
require_once(DOM_CMS_ROOT.'includes/dom.mail.class.php');
require_once(DOM_CMS_ROOT.'includes/dom.settings.class.php');
require_once(DOM_CMS_ROOT.'includes/dom.theme.class.php');
require_once(DOM_CMS_ROOT.'includes/dom.user.class.php');
require_once(DOM_CMS_ROOT.'includes/dom.variable.class.php');

// Prepare the DOM objects
$DOM = new DOM();
$DOM->Database = new DOMDatabase(
	DATABASE_HOST,
	DATABASE_NAME,
	DATABASE_USERNAME,
	DATABASE_PASSWORD
);

$DOM->Mail = new DOMMail();
$DOM->Settings = new DOMSettings();
$DOM->Theme = new DOMTheme();
$DOM->User = new DOMUser();
$DOM->Variable = new DOMVariable();

// Log errors
if(DEBUG_MODE) {
	error_reporting(E_ALL); 
	ini_set('display_errors', '1');
}
else {
	error_reporting(0);
	ini_set('display_errors', '0');
}