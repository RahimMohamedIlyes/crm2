<?php

$client_validated = array(0 => array(), 1 => array());
$client_export = array(0 => array(), 1 => array());

foreach($post->clients as $client) {
    
    array_push($client_validated[$client->validated ? 1 : 0], $client->client_action_id);
    array_push($client_export[$client->export ? 1 : 0], $client->client_action_id);
}

if(count($client_validated[1]) > 0) {
    $DOM->Database->Query("UPDATE client_action AS ca SET ca.validated = 1 WHERE ca.client_action_id IN (".implode(',', $client_validated[1]).")");
}
if(count($client_validated[0]) > 0) {
    $DOM->Database->Query("UPDATE client_action AS ca SET ca.validated = 0 WHERE ca.client_action_id IN (".implode(',', $client_validated[0]).")");
}
if(count($client_export[1]) > 0) {
    $DOM->Database->Query("UPDATE client_action AS ca SET ca.export = 1 WHERE ca.client_action_id IN (".implode(',', $client_export[1]).")");
}
if(count($client_export[0]) > 0) {
    $DOM->Database->Query("UPDATE client_action AS ca SET ca.export = 0 WHERE ca.client_action_id IN (".implode(',', $client_export[0]).")");
}

logUserTransaction('VALIDATE_CLIENTS', NULL, NULL, json_encode(array('validated' => $client_validated, 'export' => $client_export)));