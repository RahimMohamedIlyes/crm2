<?php

$emails = $DOM->Database->Query("
    SELECT l.*,
        CONCAT(a.first_name, ' ', a.last_name) AS agent_name
    FROM logs AS l
    INNER JOIN agents AS a ON a.aid = l.agent_id
    WHERE l.log_type = 'SEND_EMAIL'
        AND l.organization_id = :organization_id
        AND l.created_at >= DATE_SUB(NOW(), INTERVAL 30 day)
    ORDER BY l.created_at DESC
", array(
    ':organization_id' => $DOM->User->GetOrganizationId()
));

foreach($emails as $k => $v) {
    
    $data = (array) json_decode($emails[$k]['log_value']);
    $emails[$k] = array_merge($emails[$k], $data);
    unset($emails[$k]['log_value']);
    
    $emails[$k]['fullpath'] = $emails[$k]['filepath'];
    $emails[$k]['filepath'] = getWebpath($emails[$k]['filepath']);
}

$result = array(
    'emails' => $emails
);