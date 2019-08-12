<?php

$lang = $DOM->User->GetLanguage();
$clients = $DOM->Database->Query("
    SELECT
	c.client_id AS id,
        ca.client_action_id,
	ca.last_attempt_date AS last_call_attempt,
        c.client_name_first AS first_name,
        c.client_name_last AS last_name,
        d.dealer_storename AS `event`,
        ct.client_type_".$lang." AS type,
        ca.postpone_evening,
        sf.service_fmt_".$lang." AS service,
        DATE(cal_datestart) AS event_date_start,
        DATE(cal_datestart) AS event_date_end
    FROM client_action AS ca
    INNER JOIN `client` AS c ON c.client_id = ca.client_id
    INNER JOIN client_type AS ct ON ct.client_type = ca.client_type
    INNER JOIN cal_event AS ce ON ce.cal_event_id = ca.cal_event_id
    INNER JOIN dealer AS d ON d.dealer_id = ce.dealer_id
    LEFT JOIN service_fmt AS sf ON sf.id_service_fmt = ce.id_service_fmt
    WHERE
	ca.reserved_agent_id = :agent_id
        AND (ca.CommunicationBits & 69888 != 69888 OR ca.CommunicationBits IS NULL)
	AND (
            (
                ca.postpone_date IS NOT NULL
                AND ca.postpone_date >= NOW()
            )
            OR (
                ca.postpone_evening = 1
                AND DATE(ca.last_attempt_date) = CURRENT_DATE()
            )
        )
        AND (!(ce.cal_event_flag & 64) OR ce.cal_event_flag = -1)
        AND ca.organization_id = :organization_id
", array(
    ':agent_id' => $post->agent_id,
    ':organization_id' => $DOM->User->GetOrganizationId()
));

$result = array(
    'clients' => $clients
);