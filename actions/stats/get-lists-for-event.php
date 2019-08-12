<?php

$current_lists = $DOM->Database->Query("
    SELECT
        cel.cal_event_list_id AS list_id,
        cel.cal_event_list_name AS list_name
    FROM cal_event_lists AS cel
    INNER JOIN cal_event AS ce ON ce.cal_event_id = cel.cal_event_id
    WHERE
    	ce.cal_event_id = :cal_event_id
        AND DATE_ADD(DATE(ce.cal_dateend), INTERVAL 10 DAY) >= CURDATE()
        AND cel.organization_id = :organization_id
        AND ce.organization_id = :organization_id
", array(
   ':cal_event_id' => $post->event_id,
   ':organization_id' => $DOM->User->GetOrganizationId()
));

$result = array(
    'current_lists' => $current_lists
);