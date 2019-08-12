<?php

// 30 minutes max execution time
set_time_limit(60 * 30);

$host = $_SERVER['SERVER_NAME'];
$webpath = 'http://'.$host.$_SERVER['SCRIPT_NAME'];

require_once('send-monthly-automatic-services-report.php');