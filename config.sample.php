<?php

header('Cache-Control: no-cache, no-store, must-revalidate');
header('Pragma: no-cache');
header('Expires: 0');

// Define the global variables
define('DIR_SEP', '/');
define('DEBUG_MODE', FALSE);
define('LOG_MYSQL', TRUE);
define('NODEJS_SERVER', '');
define('DOM_CMS_ROOT', '/');
define('DATABASE_HOST', '');
define('DATABASE_NAME', '');
define('TRAINING_DATABASE_NAME', '');
define('DATABASE_USERNAME', '');
define('DATABASE_PASSWORD', '');
define('SECRET_KEY', '');
define('ENV', 'dev');
define('MYSQL_UPDATES', 1);
define('EVENING_HOUR', 18);
define('WKHTMLTOPDF_PATH', '/usr/local/bin/wkhtmltopdf');
define('DEFAULT_SLOT_VALUE', 1);
define('DEBUG_MAIL', TRUE);
define('SKIP_POSTPONE', TRUE);
define('ADD_RESOURCE_TS', TRUE);
define('SEND_EMAIL', FALSE);

// User types
define('AGENT', 1);
define('MODERATOR', 2);

// Service IDs
define('SERVICE_PRIVATE_SALE', 1);
define('SERVICE_BBACK', 6);

// Mode communication
define('COMM_MODE_TEL', 'Telephone');

// Email configurations
define('DEV_EMAIL_DUMP', 'dev@fmt2001.net');
define('MAIL_HOST', '');
define('MAIL_PORT', 0);
define('MAIL_USERNAME', '');
define('MAIL_PASSWORD', '');
define('FROM_EMAIL', '');
define('FROM_NAME', '');

define('USE_X_SERVER', TRUE);

// Define the general language
//  setlocale(LC_ALL, 'en_US.UTF8');
//  date_default_timezone_set('America/Montreal');
//  mb_internal_encoding("UTF-8");

date_default_timezone_set('America/Montreal');
mb_internal_encoding('UTF-8');
mb_http_output('UTF-8');
setlocale(LC_ALL, 'fr_CA.UTF-8', 'French_Canada.1252');
setlocale(LC_MONETARY, 'fr_CA', 'French_Canada');
