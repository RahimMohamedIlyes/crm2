<?php

$lang = $DOM->User->GetLanguage();

$DOM->Database->Query("
    SET SESSION group_concat_max_len = 10000000;
");

$select_infos = 'ca.client_action_id as id,
        c.client_id AS client_id,
        ca.client_action_id,
        CONCAT(c.client_name_first, " ", c.client_name_last) AS client_name,
        c.client_name_first AS first_name,
        c.client_name_last AS last_name,
        ct.client_type_'.$lang.' AS `type`,
        cr.rdv_date AS meeting_date,
        cr.confirmed AS meeting_confirmed,
        ca.client_status AS status,
        ca.status_phone_1 AS status_1,
        ca.status_phone_2 AS status_2,
        ca.status_phone_3 AS status_3,
        ca.CommunicationBits AS communication_bits,
        cv.MarqueVehicule AS "car_brand",
        cv.ModeleVehicule AS "car_model",
        cv.AnneeVehicule AS "car_year",
        c.client_language AS language,
        c.client_phone1,
        c.client_phone3,
        c.client_address,
        cv.VINVehicule,
        c.NumeroClientDMS,
        d.dealer_id,
        d.fmt_dealer_number,
        DATE(cv.DateFinContratFinancementLocation) AS "car_contract_end_date",
        (SELECT COUNT(DISTINCT DATE(created_at)) FROM client_calling_history WHERE client_action_id = ca.client_action_id) AS call_attempts';

$from = ' FROM `client` AS c';
$joins = ' INNER JOIN client_action AS ca ON c.client_id = ca.client_id
    LEFT JOIN client_rdv AS cr ON cr.client_id = ca.client_id
    LEFT JOIN client_type AS ct ON ct.client_type = ca.client_type
    INNER JOIN cal_event AS ce ON ca.cal_event_id = ce.cal_event_id
    INNER JOIN dealer AS d ON d.dealer_id = ce.dealer_id
    LEFT JOIN client_vehicule AS cv ON ca.client_vehicule_id = cv.client_vehicule_id';

$where = ' WHERE
        ((c.client_name_first IS NOT NULL AND c.client_name_first != "")
        OR (c.client_name_last IS NOT NULL AND c.client_name_last != "")
        OR (c.NomEntreprise IS NOT NULL AND c.NomEntreprise != ""))
        AND ca.cal_event_id = :event_id
        AND ca.organization_id = :organization_id
#        AND ca.id_service_fmt = :id_service_fmt
        AND ca.ModeCommunication = :mode_communication
        AND (!(ce.cal_event_flag & 64) OR ce.cal_event_flag = -1)';

$params = array(
    ':event_id'           => $post->event_id,
//    ':id_service_fmt'     => SERVICE_PRIVATE_SALE,
    ':mode_communication' => COMM_MODE_TEL,
    ':organization_id' => $DOM->User->GetOrganizationId()
);

$clients = $DOM->Database->Query("
    SET SESSION group_concat_max_len = 1000000000;
    SELECT ".$select_infos.$from.$joins.$where." AND c.was_in_rdc = 0 GROUP BY ca.client_id
", $params, NULL, TRUE);

$clients = $clients[0];

$lists = $DOM->Database->Query('
    SELECT
        cel.cal_event_list_id as id,
        cel.cal_event_list_name as title,
        cel.cal_event_list_clients as clients
    FROM cal_event_lists AS cel
    WHERE
        cel.cal_event_id = :event_id
        AND cel.organization_id = :organization_id
', array(
    ':event_id' => $post->event_id,
    ':organization_id' => $DOM->User->GetOrganizationId()
));

$result = array(
    'clients' => $clients,
    'lists' => $lists
);