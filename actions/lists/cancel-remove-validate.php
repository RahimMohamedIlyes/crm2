<?php

$ids = array();
foreach($post->clients as $client) {
    $ids[] = $client->client_action_id;
}

if(!empty($ids)) {
    $DOM->Database->Query("
        UPDATE client_action SET removed_from_validation = 0 WHERE client_action_id IN (".implode(',', $ids).")
    ", array(
        
    ));
    
    logUserTransaction('CANCEL_REMOVE_VALIDATE', NULL, NULL, implode(',', $ids));
}