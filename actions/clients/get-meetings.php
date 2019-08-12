<?php

$clients = $DOM->Database->Query('
    SELECT
        cr.client_rdv_id,
        cr.rdv_date AS meeting_datetime,
        cr.confirmed,
        cr.confirmation_telephone_preference,
        d.dealer_storename AS dealer_name,
	DATE_FORMAT(cr.rdv_date, "%Y-%m-%d") AS meeting_date,
	DATE_FORMAT(cr.rdv_date, "%k:%i") AS meeting_hour,
        c.Genre AS "gender",
        ca.client_action_id AS client_action_id,
	c.client_name_first AS first_name,
	c.client_name_last AS last_name,
        c.client_phone1 AS "phone1",
        ca.CommunicationBits AS "communication_bits",
        c.client_phone2 AS "phone2",
        c.client_phone2_ext AS "phone2_ext",
        c.client_phone3 AS "phone3"
    FROM client_rdv AS cr
    INNER JOIN client_action AS ca ON ca.client_id = cr.client_id
    INNER JOIN `client` AS c ON c.client_id = ca.client_id
    INNER JOIN cal_event AS ce ON ce.cal_event_id = cr.cal_event_id
    INNER JOIN dealer AS d ON d.dealer_id = ce.dealer_id
    WHERE 
        cr.rdv_date >= (NOW() - INTERVAL 7 DAY)
        AND cr.must_confirm = 1
        AND cr.organization_id = :organization_id
', array(
    ':organization_id' => $DOM->User->GetOrganizationId()
));

foreach($clients as $k => $client) {
    $communications = ReadCommunicationBits($client['communication_bits']);
    unset($client['communication_bits']);
    $clients[$k] = array_merge($client, $communications);
}

$result = array(
    'clients' => $clients
);