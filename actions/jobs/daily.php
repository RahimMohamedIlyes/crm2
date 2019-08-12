<?php

$host = $_SERVER['SERVER_NAME'];
$webpath = 'http://'.$host.$_SERVER['SCRIPT_NAME'];

require_once('reset-reservations.php');
require_once('reset-postpone-evening.php');
require_once('reset-postpone-date.php');
require_once('reset-ar-obtained.php');
require_once('reset-tasks-attributions.php');
require_once('clear-client-cache.php');
require_once('clone-database.php');
//require_once('clean-phones.php'); moved to 5 minutes