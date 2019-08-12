<?php

$lists = array(
    $post->agent_a_id => $post->agent_a_clients,
    $post->agent_b_id => $post->agent_b_clients
);

foreach($lists as $aid => $clients) {
    
    foreach($clients as $client) {
        
        $DOM->Database->Query("
            UPDATE client_action
            SET reserved_agent_id = :agent_id
            WHERE client_action_id = :client_action_id
        ", array(
            ':client_action_id' => $client->client_action_id,
            ':agent_id' => $aid
        ));
    }
}

logUserTransaction('REDISTRIBUTE_CLIENTS', NULL, NULL, json_encode($lists));