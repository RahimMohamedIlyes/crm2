<?php

$hour = date('H');
$lang = $DOM->User->GetLanguage();
$rdc = array();
$limit = ($hour >= 22 || $hour < 6) ? 10000 : 250;
$ids_to_check = array();
$clients_to_check = $DOM->Database->Query('
    SELECT c.client_id
    FROM `client` AS c
    WHERE c.has_check_rdc = 0
    LIMIT '.$limit.'
');

foreach($clients_to_check as $client) {
    $ids_to_check[] = $client['client_id'];
}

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
        OR (c.client_name_last IS NOT NULL AND c.client_name_last != ""))
        AND ca.organization_id = :organization_id
        AND (!(ce.cal_event_flag & 64) OR ce.cal_event_flag = -1)';

$params = array(
    ':organization_id' => $DOM->User->GetOrganizationId()
);

function in_multiarray($elem, $array, $field) {
    
    $top = sizeof($array) - 1;
    $bottom = 0;
    
    if(empty($elem)) {return false;}
    
    while($bottom <= $top) {
        
        if(!empty($elem)) {
            if(quickTranslit(strtoupper(trim($array[$bottom][$field]))) == quickTranslit(strtoupper(trim($elem)))) {
                return TRUE;
            }
            else {
                if(is_array($array[$bottom][$field])) {
                    if(in_multiarray($elem, ($array[$bottom][$field]))) {
                        return TRUE;
                    }
                }
            }
        }
        
        $bottom++;
    }
    
    return false;
}

if(!empty($ids_to_check)) {
    
    $DOM->Database->Query("START TRANSACTION;");
    
    foreach($ids_to_check as $id) {

        $_params = array_merge($params, array(':client_id' => $id));

        $in_old_rdc_ids = $DOM->Database->Query('SELECT '.$select_infos.$from.$joins.' LEFT JOIN client_rdc_BDaccess AS crdc USE INDEX(client_rdc_all_idx) ON crdc.is_deleted = 0 AND crdc.NIVAuto = cv.VINVehicule AND crdc.CodeConc = d.fmt_dealer_number AND crdc.NomClient = CONCAT(c.client_name_first, " ", c.client_name_last) AND crdc.StatutAppel IN (14,16) '.$where.' AND crdc.NomClient IS NOT NULL AND c.client_id = :client_id', $_params);

        $is_in_rdc = array();
        foreach($in_old_rdc_ids as $k => $client) {

            $communications = ReadCommunicationBits($client['communication_bits']);
            unset($client[0]['communication_bits']);
            $client[0] = array_merge($client, $communications);

            if(
                (
                    in_multiarray($client['client_name'], $rdc, 'client_name')
                    && (
                        in_multiarray($client['client_phone1'], $rdc, 'client_phone1')
                        || in_multiarray($client['client_phone3'], $rdc, 'client_phone3')
                    )
                )
                || (
                    in_multiarray($client['client_name'], $rdc, 'client_name')
                    && in_multiarray($client['client_address'], $rdc, 'client_address')
                )
                || (
                    in_multiarray($client['client_name'], $rdc, 'client_name')
                    && in_multiarray($client['VINVehicule'], $rdc, 'VINVehicule')
                )
                || (
                    in_multiarray($client['client_id'], $rdc, 'client_id')
                )
                || (
                    in_multiarray($client['NumeroClientDMS'], $rdc, 'NumeroClientDMS')
                )
            ) {
                $is_in_rdc[] = $client['client_id'];
                array_splice($in_old_rdc_ids, $k, 1);
            }
        }

        // Update the clients' RDC flag
        if(count($is_in_rdc) > 0) {
            $DOM->Database->Query("
                SET SESSION group_concat_max_len = 10000000;
                UPDATE `client` SET was_in_rdc = 1 WHERE client_id IN(".implode(',', $is_in_rdc).");
                UPDATE client_action SET was_in_rdc = 1 WHERE client_id IN(".implode(',', $is_in_rdc).");
            ");
        }

        // Update the clients' RDC flag
        if(count($in_old_rdc_ids) > 0 && !empty($in_old_rdc_ids[0]['client_ids'])) {
            $DOM->Database->Query("
                SET SESSION group_concat_max_len = 10000000;
                UPDATE `client` SET was_in_rdc = 1 WHERE client_id IN(".$in_old_rdc_ids[0]['client_ids'].");
                UPDATE client_action SET was_in_rdc = 1 WHERE client_id IN(".$in_old_rdc_ids[0]['client_ids'].");
            ");
        }

        $DOM->Database->Query("
            UPDATE `client` SET has_check_rdc = 1 WHERE client_id = :client_id
        ", $_params);
    }
    
    $DOM->Database->Query("COMMIT;");
}