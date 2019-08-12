<?php

if(!isset($post->call)) {
    throw new Exception("No call has been provided to the query.");
}

$DOM->Database->Query("
    DELETE FROM client_calling_history WHERE cchid = :cchid
", array(
    ':cchid' => $post->call->cchid
));

if($post->call->status === 'rdv') {
    
    $DOM->Database->Query("
        DELETE FROM client_rdv WHERE client_rdv_id = :client_rdv_id
    ", array(
        ':client_rdv_id' => $post->call->client_rdv_id
    ));
}

if($post->call->status === 'ar') {
    
    $DOM->Database->Query("
        UPDATE client_action SET postpone_date = NULL WHERE client_action_id = :client_action_id
    ", array(
        ':client_action_id' => $post->call->client_action_id
    ));
}