<?php

$clients = '';
$list_id = $post->list->id;
$t = array();
foreach($post->clients as $client) {
    $t[] = $client->id;
}
$t = array_unique($t);
foreach($t as $client_id) {
    $clients .= $client_id.',';
}

if($post->list->id === 'new') {
    
    $DOM->Database->Query('
        INSERT INTO cal_event_lists(cal_event_id, cal_event_list_name, cal_event_list_clients, created_at, organization_id)
        VALUES(:event_id, :list_name, :clients, :created_at, :organization_id)
    ', array(
        ':event_id' => $post->event_id,
        ':list_name' => $post->list->title,
        ':clients' => $clients,
        ':created_at' => date('Y-m-d H:i:s'),
        ':organization_id' => $DOM->User->GetOrganizationId()
    ));

    $list_id = $DOM->Database->LastInsertID();
    $result = array(
        'answer' => 'INSERT',
        'clients' => $clients,
        'id' => $DOM->Database->LastInsertID()
    );
    
    logUserTransaction('CREATE_LIST', 'cal_event_lists', $list_id, $clients);
}
else {
    
    $DOM->Database->Query('DELETE FROM cal_event_lists_clients WHERE cal_event_list_id = :list_id', array(
        ':list_id' => $post->list->id,
    ));
    
    $DOM->Database->Query('
        UPDATE cal_event_lists
        SET
            cal_event_list_clients = :clients, 
            updated_at = :updated_at
        WHERE
            cal_event_list_id = :list_id
            AND organization_id = :organization_id
    ', array(
        ':list_id' => $post->list->id,
        ':clients' => $clients,
        ':updated_at' => date('Y-m-d H:i:s'),
        ':organization_id' => $DOM->User->GetOrganizationId()
    ));
    
    $result = array(
        'answer' => 'UPDATE',
        'clients' => $clients
    );
    
    logUserTransaction('UPDATE_LIST', 'cal_event_lists', $post->list->id, $clients);
}

$values = '';
foreach($post->clients as $client) {
    $values .= '('.$list_id.', '.$client->id.'),';
}
if(!empty($values)) {
    for($i = 0; $i < 25; $i++) {
        $values = str_replace(',,', ',', $values);
    }
    $DOM->Database->Query('INSERT INTO cal_event_lists_clients(cal_event_list_id, client_action_id) VALUES'.substr($values, 0, -1));
}