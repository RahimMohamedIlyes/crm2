<?php

$event_daily = array();
$event_types = array();

$lang = $DOM->User->GetLanguage();

$find_not_final_status = '';
$not_active_status = array_merge($final_status, array('confirmed', 'cancelled'));
foreach($not_active_status AS $s) {
    if(!empty($find_not_final_status)) {
        $find_not_final_status .= ' AND ';
    }
    $find_not_final_status .= 'NOT FIND_IN_SET("'.$s.'", GROUP_CONCAT(_cch.status))';
}

$select = "
    GROUP_CONCAT(DISTINCT ca.client_action_id) AS total_clients_idx,
    GROUP_CONCAT(DISTINCT cr.client_action_id) AS total_meetings_idx,
    GROUP_CONCAT(DISTINCT(CASE cch.status WHEN 'mec' THEN cch.client_action_id ELSE NULL END)) AS total_mec_idx,
    GROUP_CONCAT(DISTINCT(CASE WHEN ca.CommunicationBits & 69888 = 69888 AND ca.CommunicationBits IS NOT NULL THEN ca.client_action_id ELSE NULL END)) AS total_invalid_idx,
    GROUP_CONCAT(DISTINCT(CASE cch.status WHEN 'rdc' THEN cch.client_action_id ELSE NULL END)) AS total_rdc_idx,
    GROUP_CONCAT(DISTINCT(CASE WHEN (cch.status = 'pi' OR cch.status LIKE 'pi-%') THEN cch.client_action_id ELSE NULL END)) AS total_pi_idx,
    GROUP_CONCAT(DISTINCT(CASE cch.status WHEN 'nr' THEN cch.client_action_id ELSE NULL END)) AS total_nr_idx,
    GROUP_CONCAT(DISTINCT(CASE cch.status WHEN 'd' THEN cch.client_action_id ELSE NULL END)) AS total_d_idx,
    GROUP_CONCAT(DISTINCT(CASE cch.status WHEN 'ap' THEN cch.client_action_id ELSE NULL END)) AS total_ap_idx,
    GROUP_CONCAT(DISTINCT(CASE WHEN cch.status IS NULL AND (ca.CommunicationBits & 69888 != 69888 AND ca.CommunicationBits IS NOT NULL) THEN ca.client_action_id ELSE NULL END)) AS total_empty_idx,
    GROUP_CONCAT(DISTINCT(SELECT (CASE WHEN ".$find_not_final_status." AND ca.CommunicationBits & 69888 != 69888 AND ca.CommunicationBits IS NOT NULL AND _cch.status IS NOT NULL THEN client_action_id ELSE NULL END) FROM client_calling_history AS _cch WHERE _cch.client_action_id = cch.client_action_id)) AS total_has_status_idx,
    GROUP_CONCAT(DISTINCT(CASE WHEN cch.status = 'ar' AND ca.postpone_date > NOW() THEN cch.client_action_id ELSE NULL END)) AS total_postpone_idx,
    GROUP_CONCAT(DISTINCT(CASE WHEN cv.PossessionVehicule = 0 THEN ca.client_action_id ELSE NULL END)) AS total_npv_idx
    ";

if($post->tab === 'event_type') {
    
    $event_types = $DOM->Database->Query("
        
        SET SESSION group_concat_max_len = 10000000;
        
        SELECT
            ct.client_type_".$lang." AS type,
            d.dealer_storename AS dealer_name,
            ".$select."
        FROM client_type AS ct
        INNER JOIN client_action AS ca ON ca.client_type = ct.client_type AND ca.cal_event_id = :event_id AND ca.ModeCommunication = :mode_communication
        INNER JOIN `client` AS c ON c.client_id = ca.client_id
        INNER JOIN cal_event AS ce ON ce.cal_event_id = ca.cal_event_id
        INNER JOIN dealer AS d ON d.dealer_id = ce.dealer_id
        LEFT JOIN client_calling_history AS cch ON cch.client_id = ca.client_id AND cch.cal_event_id = ca.cal_event_id
        LEFT JOIN client_rdv AS cr ON cr.client_id = ca.client_id AND cr.cal_event_id = ca.cal_event_id AND cr.is_deleted = 0 AND cr.cancelled = 0
        LEFT JOIN client_vehicule AS cv ON cv.client_vehicule_id = ca.client_vehicule_id
        WHERE 
            ((c.client_name_first IS NOT NULL AND c.client_name_first != '')
            OR (c.client_name_last IS NOT NULL AND c.client_name_last != ''))
            AND (!(ce.cal_event_flag & 64) OR ce.cal_event_flag = -1)
            AND c.was_in_rdc = 0
            AND ca.organization_id = :organization_id
        GROUP BY ct.client_type
    ", array(
        ':event_id'           => $post->event_id,
        ':mode_communication' => COMM_MODE_TEL,
        ':organization_id' => $DOM->User->GetOrganizationId()
    ), NULL, TRUE, 5 * 60);
    
    $event_types = $event_types[0];
}
else if($post->tab === 'event_daily') {
    
    $event_daily = $DOM->Database->Query("
        
        SET SESSION group_concat_max_len = 10000000;
        
        SELECT
            DATE(cch.created_at) AS day,
            d.dealer_storename AS dealer_name,
            ".$select."
        FROM client_action AS ca
        INNER JOIN `client` AS c ON c.client_id = ca.client_id
        INNER JOIN cal_event AS ce ON ce.cal_event_id = ca.cal_event_id
        INNER JOIN dealer AS d ON d.dealer_id = ce.dealer_id
        LEFT JOIN client_calling_history AS cch ON cch.client_action_id = ca.client_action_id AND cch.cal_event_id = ca.cal_event_id
        LEFT JOIN client_rdv AS cr ON cr.client_id = ca.client_id AND cr.cal_event_id = ca.cal_event_id AND cr.is_deleted = 0 AND cr.cancelled = 0
        LEFT JOIN client_vehicule AS cv ON cv.client_vehicule_id = ca.client_vehicule_id
        WHERE 
            ca.cal_event_id = :event_id
            AND c.was_in_rdc = 0
            AND DATE(cch.created_at) IS NOT NULL
            AND ((c.client_name_first IS NOT NULL AND c.client_name_first != '')
            OR (c.client_name_last IS NOT NULL AND c.client_name_last != ''))
            AND (!(ce.cal_event_flag & 64) OR ce.cal_event_flag = -1)
            AND ca.organization_id = :organization_id
        GROUP BY DATE(cch.created_at)
    ", array(
        ':event_id'           => $post->event_id,
        ':mode_communication' => COMM_MODE_TEL,
        ':organization_id' => $DOM->User->GetOrganizationId()
    ), NULL, TRUE, 5 * 60);
    
    $event_daily = $event_daily[0];
}

$result = array(
    'event_types' => $event_types,
    'event_daily' => $event_daily
);