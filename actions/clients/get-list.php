<?php

$clients = $DOM->Database->Query('
    SELECT
        ca.client_action_id,
        c.client_name_first AS first_name,
        c.client_name_last AS last_name,
        ca.completed_at,
        ca.reserved_agent_id,
        (ca.reserved_agent_id IS NOT NULL) AS is_reserved,
        CONCAT(a.first_name, " ", a.last_name) AS reserved_by_agent_name,
        d.dealer_storename AS dealer_name,
        cel.cal_event_list_name AS list_name,
        DATE(cal_datestart) AS event_date_start,
        DATE(cal_datestart) AS event_date_end
    FROM cal_event AS ce
    INNER JOIN client_action AS ca ON ca.cal_event_id = ce.cal_event_id
    INNER JOIN `client` AS c ON c.client_id = ca.client_id
    LEFT JOIN client_vehicule AS cv ON ca.client_vehicule_id = cv.client_vehicule_id
    INNER JOIN dealer AS d ON d.dealer_id = ce.dealer_id
    INNER JOIN cal_event_lists AS cel ON cel.cal_event_id = ca.cal_event_id AND FIND_IN_SET(ca.client_action_id, cel.cal_event_list_clients)
    LEFT JOIN agents AS a ON a.aid = ca.reserved_agent_id
    WHERE
        c.client_name_first IS NOT NULL AND c.client_name_first != ""
        AND c.client_name_last IS NOT NULL AND c.client_name_last != ""
        AND DATE_ADD(DATE(ce.cal_dateend), INTERVAL 10 DAY) >= CURDATE()
        AND ce.organization_id = :organization_id
', array(
    ':organization_id' => $DOM->User->GetOrganizationId()
));

$result = array(
    'clients' => $clients
);