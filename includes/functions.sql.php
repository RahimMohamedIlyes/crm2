<?php

function q($name, $attrs = array()) {
    global $DOM;
    $str = file_get_contents(DOM_CMS_ROOT.'/queries/'.$name.'.sql');
    return $DOM->Database->Query($str, $attrs);
}

function getClientsRdc($dealer_id) {
    
    global $DOM;
    
    return $DOM->Database->Query('
        SELECT
            c.client_id,
            CONCAT(c.client_name_first, " ", c.client_name_last) AS client_name,
            c.client_phone1,
            c.client_phone3,
            c.client_address,
            cv.VINVehicule,
            c.NumeroClientDMS
        FROM client_rdc AS cr
        LEFT JOIN client_action AS ca ON ca.client_action_id = cr.client_action_id
        LEFT JOIN `client` AS c ON c.client_id = ca.client_id
        LEFT JOIN client_vehicule AS cv ON cv.client_vehicule_id = ca.client_vehicule_id
        WHERE cr.dealer_id = :dealer_id
    ', array(
        ':dealer_id'         => $dealer_id
    ));
}

function updateRdc($client) {
    
    global $DOM;
    
    $now = date('Y-m-d H:i:s');
    $has_rdc = $client->status_phone_1 === 'rdc'
            || $client->status_phone_2 === 'rdc'
            || $client->status_phone_3 === 'rdc';
    
    $rdc = $DOM->Database->Query('
            SELECT client_action_id
            FROM client_rdc
            WHERE client_action_id = :client_action_id
    ', array(
        ':client_action_id' => $client->client_action_id
    ));
    
    if(count($rdc) > 0 && !$has_rdc) {
        
        $DOM->Database->Query('
            DELETE FROM client_rdc WHERE client_action_id = :client_action_id
        ', array(
            ':client_action_id' => $client->client_action_id
        ));
        
        /*$DOM->Database->Query('
            UPDATE client_rdc SET is_deleted = 1 WHERE NIVAuto = :niv AND crdc.NomClient = :client_name
        ', array(
            ':niv' => $client->client_action_id,
            ':client_name' => $client->client_name
        ));*/
    }
    else if(count($rdc) === 0 && $has_rdc) {
        
        $DOM->Database->Query('
            INSERT INTO client_rdc(agent_id, client_id, dealer_id, client_action_id, NumeroClientNicto, NumeroClientDMS, created_at)
            VALUES(:agent_id, :client_id, :dealer_id, :client_action_id, :NumeroClientNicto, :NumeroClientDMS, :created_at)
        ', array(
            ':agent_id' => $DOM->User->GetId(),
            ':client_id' => $client->client_id,
            ':dealer_id' => $client->dealer_id,
            ':client_action_id' => $client->client_action_id,
            ':NumeroClientNicto' => $client->NumeroClientNicto,
            ':NumeroClientDMS' => $client->NumeroClientDMS,
            ':created_at' => $now
        ));
    }
}