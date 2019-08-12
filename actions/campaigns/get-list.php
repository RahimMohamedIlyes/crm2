<?php

$campaigns = $DOM->Database->Query('
    SELECT
        ce.cal_event_id AS id,
        ce.code_event_fmt AS code,
        DATE(ce.cal_datestart) AS date_start,
        DATE(ce.cal_dateend) AS date_end,
        #ce.cal_note_public AS note_public,
        #ce.cal_note_intern AS note_internal,
        ce.rdv_slots AS meeting_slots,
        d.dealer_storename AS dealer_name,
        COUNT(c.client_id) AS total_clients
    FROM cal_event AS ce
    INNER JOIN client_action AS ca ON ca.cal_event_id = ce.cal_event_id  
    LEFT JOIN client_vehicule AS cv ON ca.client_vehicule_id = cv.client_vehicule_id
    INNER JOIN `client` AS c ON c.client_id = ca.client_id
    INNER JOIN dealer AS d ON d.dealer_id = ce.dealer_id
    WHERE
        DATE_ADD(DATE(ce.cal_dateend), INTERVAL 10 DAY) >= CURDATE()
        AND ce.organization_id = :organization_id
    GROUP BY ce.cal_event_id
    ORDER BY d.dealer_storename, ce.id_service_fmt, ce.cal_dateend DESC
', array(
    ':organization_id' => $DOM->User->GetOrganizationId()
));

$dealers = array();
foreach($campaigns as $campaign) {

    $campaign = (object) $campaign;

    if(!in_array($campaign->dealer_name, $dealers)) {
        $dealers[] = $campaign->dealer_name;
    }
}

$result = array(
    'campaigns' => $campaigns,
    'dealers' => $dealers
);