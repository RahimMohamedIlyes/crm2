<?php

if(isset($post->id)) {
    
    $DOM->Database->Query('DELETE FROM cal_event_lists WHERE cal_event_list_id = :id AND organization_id = :organization_id', array(
        ':id' => $post->id,
        ':organization_id' => $DOM->User->GetOrganizationId()
    ));
    
    logUserTransaction('DELETE_LIST', 'cal_event_lists', $post->id, NULL);
    
    $result = array(
        'DELETED'
    );
}