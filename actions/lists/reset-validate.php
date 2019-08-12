<?php

$ids = array();
foreach($post->clients as $client) {
    $ids[] = $client->client_action_id;
}

if(!empty($ids)) {
    $DOM->Database->Query("
        UPDATE client_action SET sent_to_dealer = NULL WHERE client_action_id IN (".implode(',', $ids).")
    ", array(
        
    ));
    
    logUserTransaction('RESET_VALIDATE', NULL, NULL, implode(',', $ids));
}