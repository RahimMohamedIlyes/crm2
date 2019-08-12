<?php

$list_stats = $DOM->Database->Query("
    SELECT
	cel.cal_event_list_id as id,
        ce.cal_event_id AS event_id,        
        cel.cal_event_list_name as list_name,
        DATE(ce.cal_datestart) AS date_start,
        DATE(ce.cal_dateend) AS date_end,
        ROUND((LENGTH(cel.cal_event_list_clients) - LENGTH(REPLACE(cel.cal_event_list_clients, ',', ''))) / LENGTH(',')) AS total_clients,
        (SELECT COUNT(client_action_id) FROM client_action WHERE FIND_IN_SET(client_action_id, cel.cal_event_list_clients) AND last_attempt_date IS NULL) AS total_not_called,
        (SELECT COUNT(client_action_id) FROM client_action WHERE FIND_IN_SET(client_action_id, cel.cal_event_list_clients) AND (status_phone_1 IS NOT NULL OR status_phone_1 IS NOT NULL OR status_phone_1 IS NOT NULL)) AS total_has_status,
        (SELECT COUNT(_cr.client_rdv_id) FROM client_rdv AS _cr INNER JOIN client_action AS _ca ON _ca.client_action_id = _cr.client_action_id WHERE _ca.last_attempt_date IS NOT NULL AND FIND_IN_SET(_ca.client_action_id, cel.cal_event_list_clients)) AS total_meetings,
        (SELECT COUNT(_cr.client_rdv_id) FROM client_rdv AS _cr INNER JOIN client_action AS _ca ON _ca.client_action_id = _cr.client_action_id WHERE _cr.confirmed = 0 AND _cr.must_confirm = 1 AND _ca.last_attempt_date IS NOT NULL AND FIND_IN_SET(_ca.client_action_id, cel.cal_event_list_clients)) AS total_meetings_to_confirm,
        (SELECT COUNT(client_action_id) FROM client_action WHERE FIND_IN_SET(client_action_id, cel.cal_event_list_clients) AND cal_event_id = cel.cal_event_id AND last_attempt_date IS NOT NULL AND (status_phone_1 = 'invalid' || status_phone_2 = 'invalid' ||status_phone_3 = 'invalid')) AS total_invalid,
        (SELECT COUNT(client_action_id) FROM client_action WHERE FIND_IN_SET(client_action_id, cel.cal_event_list_clients) AND cal_event_id = cel.cal_event_id AND last_attempt_date IS NOT NULL AND (status_phone_1 = 'rdc' || status_phone_2 = 'rdc' ||status_phone_3 = 'rdc')) AS total_rdc,
        (SELECT COUNT(client_action_id) FROM client_action WHERE FIND_IN_SET(client_action_id, cel.cal_event_list_clients) AND cal_event_id = cel.cal_event_id AND last_attempt_date IS NOT NULL AND (status_phone_1 = 'mec' || status_phone_2 = 'mec' ||status_phone_3 = 'mec')) AS total_mec
    FROM cal_event_lists AS cel
    INNER JOIN cal_event AS ce ON ce.cal_event_id = cel.cal_event_id
    INNER JOIN dealer AS d ON d.dealer_id = ce.dealer_id
    WHERE 
        DATE_ADD(DATE(ce.cal_dateend), INTERVAL 10 DAY) >= CURDATE()
        AND ce.cal_event_id = :cal_event_id
        AND cel.organization_id = :organization_id
        AND ce.organization_id = :organization_id
", array(
    ':cal_event_id' => $post->event_id,
    ':organization_id' => $DOM->User->GetOrganizationId()
));

$result = array(
    'list_stats' => $list_stats
);