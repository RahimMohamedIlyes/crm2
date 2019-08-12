<?php

$dbs = array(DATABASE_NAME, TRAINING_DATABASE_NAME);
foreach($dbs as $k => $db) {
    
    if($k === 1 && $db[1] === $db[0]) {continue;}
    
    $DOM->Database->Query('
        UPDATE agents
        SET is_active = 0    
        WHERE
            aid = :aid
            AND organization_id = :organization_id
    ', array(
        ':aid' => $post->aid,
        ':organization_id' => $DOM->User->GetOrganizationId()
    ), $db);

    $result = 'DESACTIVATED';
}