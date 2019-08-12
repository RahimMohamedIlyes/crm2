<?php

$modes = array();
$results = $DOM->Database->Query("
    SELECT DISTINCT(ModeCommunication) AS mode
    FROM client_action;
");

foreach($results as $k => $mode) {
    if(empty($mode['mode'])) {continue;}
    $modes[$k] = array('mode' => t('mode_comm_'.strtolower($mode['mode'])));
}

$result = array(
    'modes' => $modes
);