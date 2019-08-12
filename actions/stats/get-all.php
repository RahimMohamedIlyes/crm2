<?php

$_5min = 5 * 60;
$lists = NULL;
$events = NULL;
$agents = NULL;
$agents_substats = array();
$lang = $DOM->User->GetLanguage();

function getMatchQuery($str, $tables) {
    
    $keywords = explode(' ', trim($str));
    $keywords_match = '';
    foreach($keywords AS $k) {

        $k = trim($k);
        if(!empty($k)) {
            $keywords_match .= '+'.$k.'* ';
        }
    }
    return "MATCH(".$tables.") AGAINST('".$keywords_match."' IN BOOLEAN MODE)";
}

$find_not_final_status = '';
$not_active_status = array_merge($final_status, array('confirmed'));
foreach($not_active_status AS $s) {
    if(!empty($find_not_final_status)) {
        $find_not_final_status .= ' AND ';
    }
    $find_not_final_status .= 'NOT FIND_IN_SET("'.$s.'", GROUP_CONCAT(_cch.status))';
}

$select = "
    GROUP_CONCAT(DISTINCT ca.client_action_id) AS total_clients_idx,
    GROUP_CONCAT(DISTINCT(CASE WHEN (cch.is_last = 1 OR cch.is_last IS NULL) AND cch.status = 'err' THEN cch.client_action_id ELSE NULL END)) AS total_clients_deleted_idx,

    GROUP_CONCAT(DISTINCT(CASE WHEN cr.cancelled = 0 THEN cr.client_action_id ELSE NULL END)) AS total_meetings_idx,
    GROUP_CONCAT(DISTINCT(CASE WHEN (cch.is_last = 1 OR cch.is_last IS NULL) AND cch.status = 'cancelled' AND (cch.is_last = 1 OR cch.is_last IS NULL) THEN cch.client_action_id ELSE NULL END)) AS total_meetings_deleted_idx,
    GROUP_CONCAT(DISTINCT(CASE WHEN (cch.is_last = 1 OR cch.is_last IS NULL) AND cv.PossessionVehicule = 0 THEN cch.client_action_id ELSE NULL END)) AS total_no_car_idx,
    GROUP_CONCAT(DISTINCT(CASE WHEN (cch.is_last = 1 OR cch.is_last IS NULL) AND cch.status = 'mec' THEN cch.client_action_id ELSE NULL END)) AS total_mec_idx,
    GROUP_CONCAT(DISTINCT(CASE WHEN (cch.is_last = 1 OR cch.is_last IS NULL) AND ca.CommunicationBits & 69888 = 69888 AND ca.CommunicationBits IS NOT NULL THEN ca.client_action_id ELSE NULL END)) AS total_invalid_idx,
    GROUP_CONCAT(DISTINCT(CASE WHEN (cch.is_last = 1 OR cch.is_last IS NULL) AND cch.status = 'rdc' THEN cch.client_action_id ELSE NULL END)) AS total_rdc_idx,
    GROUP_CONCAT(DISTINCT(CASE WHEN (cch.is_last = 1 OR cch.is_last IS NULL) AND (cch.status = 'pi' OR cch.status LIKE 'pi-%') THEN cch.client_action_id ELSE NULL END)) AS total_pi_idx,
    GROUP_CONCAT(DISTINCT(CASE WHEN (cch.is_last = 1 OR cch.is_last IS NULL) AND cch.status = 'nr' THEN cch.client_action_id ELSE NULL END)) AS total_nr_idx,
    GROUP_CONCAT(DISTINCT(CASE WHEN (cch.is_last = 1 OR cch.is_last IS NULL) AND cch.status = 'd' THEN cch.client_action_id ELSE NULL END)) AS total_d_idx,
    GROUP_CONCAT(DISTINCT(CASE WHEN cch.status IS NULL AND (ca.CommunicationBits & 69888 != 69888 AND ca.CommunicationBits IS NOT NULL) THEN ca.client_action_id ELSE NULL END)) AS total_empty_idx,
    GROUP_CONCAT(DISTINCT(SELECT (CASE WHEN (cch.is_last = 1 OR cch.is_last IS NULL) AND ".$find_not_final_status." AND ca.CommunicationBits & 69888 != 69888 AND ca.CommunicationBits IS NOT NULL AND _cch.status IS NOT NULL THEN client_action_id ELSE NULL END) FROM client_calling_history AS _cch WHERE _cch.client_action_id = cch.client_action_id)) AS total_has_status_idx,
    GROUP_CONCAT(DISTINCT(SELECT (CASE WHEN (cch.is_last = 1 OR cch.is_last IS NULL) AND ".$find_not_final_status." AND DATE(ca.last_attempt_date) != CURRENT_DATE() AND ca.CommunicationBits & 69888 != 69888 AND ca.CommunicationBits IS NOT NULL AND _cch.status IS NOT NULL THEN client_action_id ELSE NULL END) FROM client_calling_history AS _cch WHERE _cch.client_action_id = cch.client_action_id)) AS total_has_status_not_touched_idx,
    GROUP_CONCAT(DISTINCT(CASE WHEN (cch.is_last = 1 OR cch.is_last IS NULL) AND cch.status = 'ar' AND ca.postpone_date > NOW() THEN cch.client_action_id ELSE NULL END)) AS total_postpone_idx,
    GROUP_CONCAT(DISTINCT(CASE WHEN (cch.is_last = 1 OR cch.is_last IS NULL) AND (cch.status = 'ap' OR cch.status LIKE 'ap-%') THEN cch.client_action_id ELSE NULL END)) AS total_ap_idx
";

if($post->tab === 'events') {
    
    $condition_search = '';
    $condition_dates = '';
    $condition_date_start = '';
    $condition_date_end = '';
    if(isset($post->options->event_search)) {
        $condition_search = getMatchQuery($post->options->event_search, 'd.dealer_storename').' AND ';
    }
    if(isset($post->options->event_date_start)) {
        $condition_date_start = '(DATE(cch.created_at) >= DATE(:date_start) OR cch.created_at IS NULL) AND ';
    }
    if(isset($post->options->event_date_end)) {
        $condition_date_end = '(DATE(cch.created_at) <= DATE(:date_end) OR cch.created_at IS NULL) AND ';
    }
    $condition_dates = $condition_date_start.$condition_date_end;
    
    if(isset($post->options->event_date_start)
    && isset($post->options->event_date_end)) {
        
        $condition_dates .= '((DATE(ce.cal_datestart) <= DATE(:date_end) AND DATE(ce.cal_datestart) >= DATE(:date_start))';
        $condition_dates .= 'OR (DATE(ce.cal_dateend) >= DATE(:date_start) AND DATE(ce.cal_dateend) <= DATE(:date_end))';
        $condition_dates .= 'OR (ce.is_automated = 1 AND ce.id_service_fmt IS NOT NULL))';
    }
    else {
        $condition_dates .= '(DATE_ADD(ce.cal_dateend, INTERVAL 10 DAY) >= CURDATE()';
        $condition_dates .= 'OR (ce.is_automated = 1 AND ce.id_service_fmt IS NOT NULL AND (DATE(cch.created_at) = DATE(:date_end) OR cch.created_at IS NULL)))';
    }

    $events = $DOM->Database->Query("
        SET SESSION group_concat_max_len = 10000000;

        SELECT
            ce.cal_event_id AS event_id,
            d.dealer_storename AS dealer_name,
            DATE(ce.cal_datestart) AS date_start,
            DATE(ce.cal_dateend) AS date_end,
            sf.service_fmt_".$lang." AS type,
            ".$select."

        FROM cal_event AS ce
        INNER JOIN dealer AS d ON d.dealer_id = ce.dealer_id
        LEFT JOIN service_fmt AS sf ON sf.id_service_fmt = ce.id_service_fmt
        INNER JOIN client_action AS ca ON ca.cal_event_id = ce.cal_event_id AND (ca.ModeCommunication = 'Telephone' OR (ca.client_rdv_id > 1))
        LEFT JOIN client_calling_history AS cch ON cch.client_action_id = ca.client_action_id AND cch.cal_event_id = ca.cal_event_id AND cch.is_deleted = 0
        LEFT JOIN client_rdv AS cr ON cr.client_rdv_id = cch.client_rdv_id AND cr.is_deleted = 0
        LEFT JOIN client_vehicule AS cv ON ca.client_vehicule_id = cv.client_vehicule_id

        WHERE
            ".$condition_search."
            ".$condition_dates."
            AND (!(ce.cal_event_flag & 64) OR ce.cal_event_flag = -1)
            AND ce.organization_id = :organization_id
        GROUP BY ca.cal_event_id
    ", array(
        ':date_start'         => isset($post->options->event_date_start) ? $post->options->event_date_start : '',
        ':date_end'           => isset($post->options->event_date_end) ? $post->options->event_date_end : '',
        ':organization_id'    => $DOM->User->GetOrganizationId()
    ), NULL, TRUE, $_5min);
}
else if($post->tab === 'lists') {

    $condition_search = '';
    $condition_dates = '';
    $condition_date_start = '';
    $condition_date_end = '';
    if(isset($post->options->list_search)) {
        $condition_search = getMatchQuery($post->options->list_search, 'cel.cal_event_list_name').' AND ';
    }
    if(isset($post->options->list_date_start)) {
        $condition_date_start = '(DATE(cch.created_at) >= DATE(:date_start) OR cch.created_at IS NULL) AND ';
    }
    if(isset($post->options->list_date_end)) {
        $condition_date_end = '(DATE(cch.created_at) <= DATE(:date_end) OR cch.created_at IS NULL) AND ';
    }
    $condition_dates = $condition_date_start.$condition_date_end;
    
    if(isset($post->options->list_date_start)
    && isset($post->options->list_date_end)) {
        
        $condition_dates .= '((DATE(ce.cal_datestart) <= DATE(:date_end) AND DATE(ce.cal_datestart) >= DATE(:date_start))';
        $condition_dates .= 'OR (DATE(ce.cal_dateend) >= DATE(:date_start) AND DATE(ce.cal_dateend) <= DATE(:date_end)))';
    }
    else {
        $condition_dates .= 'DATE_ADD(DATE(ce.cal_dateend), INTERVAL 10 DAY) >= CURDATE()';
    }

    $lists = $DOM->Database->Query("
        SET SESSION group_concat_max_len = 10000000;

        SELECT
            cel.cal_event_list_id as id,
            ce.cal_event_id AS event_id,
            DATE(ce.cal_datestart) AS date_start,
            DATE(ce.cal_dateend) AS date_end,
            cel.cal_event_list_name as list_name,
            d.dealer_storename AS dealer_name,
            DATE(ce.cal_datestart) AS date_start,
            DATE(ce.cal_dateend) AS date_end,
            ".$select."

        FROM cal_event_lists AS cel
        INNER JOIN cal_event_lists_clients AS celc ON celc.cal_event_list_id = cel.cal_event_list_id
        INNER JOIN cal_event AS ce ON ce.cal_event_id = cel.cal_event_id
        INNER JOIN client_action AS ca ON ca.cal_event_id = ce.cal_event_id AND ca.client_action_id IN(celc.client_action_id) AND ca.ModeCommunication = :mode_communication
        #INNER JOIN `client` AS c ON c.client_id = ca.client_id
        LEFT JOIN client_vehicule AS cv ON ca.client_vehicule_id = cv.client_vehicule_id
        LEFT JOIN client_calling_history AS cch ON cch.client_action_id = ca.client_action_id AND cch.cal_event_id = ca.cal_event_id
        LEFT JOIN client_rdv AS cr ON cr.client_rdv_id = cch.client_rdv_id AND cr.is_deleted = 0 AND cr.cancelled = 0
        INNER JOIN dealer AS d ON d.dealer_id = ce.dealer_id
        WHERE
            ".$condition_search."
            ".$condition_dates."
            AND (!(ce.cal_event_flag & 64) OR ce.cal_event_flag = -1)
            #AND c.was_in_rdc = 0
            AND cel.organization_id = :organization_id
        GROUP BY cel.cal_event_list_id
    ", array(
        ':date_start'         => isset($post->options->list_date_start) ? $post->options->list_date_start : '',
        ':date_end'           => isset($post->options->list_date_end) ? $post->options->list_date_end : '',
        ':organization_id'    => $DOM->User->GetOrganizationId(),
        ':mode_communication' => COMM_MODE_TEL
    ), NULL, TRUE, $_5min);
}
else if($post->tab === 'agents') {

    $agent_cal_event_id = -1;
    $agent_cal_event_list_id = -1;
    $agent_date_start = $post->options->agent_date_start;
    $agent_date_end = $post->options->agent_date_end;
    
    $condition_dates_cch = '((DATE(cch.created_at) <= DATE(:date_end) AND DATE(cch.created_at) >= DATE(:date_start))';
    $condition_dates_cch .= 'OR (DATE(cch.created_at) >= DATE(:date_start) AND DATE(cch.created_at) <= DATE(:date_end)))';
    
    $condition_dates_cr = '((DATE(cr.rdv_created) <= DATE(:date_end) AND DATE(cr.rdv_created) >= DATE(:date_start))';
    $condition_dates_cr .= 'OR (DATE(cr.rdv_created) >= DATE(:date_start) AND DATE(cr.rdv_created) <= DATE(:date_end)))';
    
    if(isset($post->options) && isset($post->options->agent_event)) {
        $agent_cal_event_id = $post->options->agent_event;
    }
    
    if(isset($post->options) && isset($post->options->agent_list)) {
        $agent_cal_event_list_id = $post->options->agent_list;
    }


    $agents = $DOM->Database->Query("
        SET SESSION group_concat_max_len = 10000000;

        SELECT
            a.aid,
            a.first_name,
            a.last_name,
            a.is_admin,
            a.is_supervisor,

            ".$select.",
            
            COUNT(DISTINCT(CASE WHEN cch.is_deleted = 0 THEN cch.cchid ELSE NULL END)) AS total_calls,
            COUNT(DISTINCT(CASE WHEN cv.PossessionVehicule = 0 THEN cv.client_vehicule_id ELSE NULL END)) AS total_no_car

        FROM agents AS a
        LEFT JOIN client_calling_history AS cch ON cch.is_deleted = 0 AND cch.agent_id = a.aid AND ".$condition_dates_cch.($agent_cal_event_id > 0 ? ' AND cch.cal_event_id = '.$agent_cal_event_id : '').($agent_cal_event_list_id > 0 ? ' AND cch.cal_event_list_id = '.$agent_cal_event_list_id : '')."
        LEFT JOIN cal_event AS ce ON ce.cal_event_id = cch.cal_event_id
        LEFT JOIN client_action AS ca ON ca.cal_event_id = ce.cal_event_id AND cch.client_action_id = ca.client_action_id
        INNER JOIN `client` AS c ON c.client_id = ca.client_id
        LEFT JOIN client_vehicule AS cv ON cv.client_vehicule_id = ca.client_vehicule_id
        LEFT JOIN client_rdv AS cr ON cr.client_rdv_id = cch.client_rdv_id AND cr.is_deleted = 0

        WHERE
            a.is_active = 1
            AND a.in_training = 0
            AND (!(ce.cal_event_flag & 64) OR ce.cal_event_flag = -1)
            AND c.was_in_rdc = 0
            AND a.organization_id = :organization_id
        GROUP BY a.aid
    ", array(
        ':date_start'         => substr($agent_date_start, 0, 10),
        ':date_end'           => substr($agent_date_end, 0, 10),
        ':organization_id'    => $DOM->User->GetOrganizationId()
    ), NULL, TRUE, $_5min);

    $_agents_substats = $DOM->Database->Query("
        SET SESSION group_concat_max_len = 10000000;
        
        SELECT
            ca.reserved_agent_id AS aid,
            COUNT(DISTINCT client_action_id) AS total
        FROM client_action AS ca
        WHERE ca.postpone_evening = 1
            AND (ca.CommunicationBits & 69888 != 69888 OR ca.CommunicationBits IS NULL)
            AND DATE(ca.last_attempt_date) = CURRENT_DATE()
            AND DATE_FORMAT(ca.last_attempt_date, '%H') < :evening_hour
            AND ca.organization_id = :organization_id
            ".($agent_cal_event_id > 0 ? ' AND ca.cal_event_id = '.$agent_cal_event_id : '')."
        GROUP BY ca.reserved_agent_id
    ", array(
        ':organization_id'     => $DOM->User->GetOrganizationId(),
        ':evening_hour'        => EVENING_HOUR,
        ':$agent_cal_event_id' => $agent_cal_event_id
    ), NULL, TRUE, $_5min);
    
    foreach($_agents_substats[0] as $row) {
        $agents_substats[$row['aid']] = $row['total'];
    }
}

$current_events = $DOM->Database->Query("
    SELECT
        ce.cal_event_id AS event_id,
        d.dealer_storename AS dealer_name,
        DATE(ce.cal_datestart) AS date_start,
        DATE(ce.cal_dateend) AS date_end,
        sf.service_fmt_".$lang." AS type,
        sf.id_service_fmt
    FROM cal_event AS ce
    INNER JOIN dealer AS d ON d.dealer_id = ce.dealer_id
    LEFT JOIN service_fmt AS sf ON sf.id_service_fmt = ce.id_service_fmt
    WHERE
        DATE_ADD(DATE(ce.cal_dateend), INTERVAL 10 DAY) >= CURDATE()
        AND ce.organization_id = :organization_id
    GROUP BY ce.cal_event_id
    ORDER BY ce.cal_dateend ASC
", array(
    ':organization_id' => $DOM->User->GetOrganizationId()
), NULL, FALSE, $_5min);

$result = array(
    'data' => array(
        'lists'           => $lists[0],
        'events'          => $events[0],
        'agents'          => $agents[0],
        'agents_substats' => $agents_substats
    ),
    'current_events' => $current_events
);