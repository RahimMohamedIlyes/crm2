<?php

$lang = $DOM->User->GetLanguage();
$clients = $DOM->Database->Query("
    SELECT
	ca.client_action_id,
        c.client_name_first AS first_name,
        c.client_name_last AS last_name,
        ca.completed_at,
        ca.removed_from_validation,
        ca.last_attempt_date AS last_call_attempt,
        ca.validated,
        ca.export,
        ca.sent_to_dealer,
        cv.PossessionVehicule AS still_owns_car,
        ccom.comments AS comment,
        CASE WHEN ct.client_type_".$lang." IS NULL THEN 'Aucun' ELSE ct.client_type_".$lang." END AS client_type,
        d.dealer_storename AS dealer_name,
        ca.ModeCommunication AS mode,
        cr.rdv_date AS meeting_date,
        (CASE WHEN ca.CommunicationBits & 69888 = 69888 THEN 1 ELSE 0 END) is_invalid,
        DATE(cr.rdv_date) AS meeting_date_date,
        DATE(ce.cal_datestart) AS date_start,
        DATE(ce.cal_dateend) AS date_end,
        COUNT(cr.client_rdv_id) AS total_meetings,
        SUM(cch.status = 'mec') AS total_mec,
        SUM(ca.CommunicationBits & 69888 = 69888) AS total_invalid,
        SUM(cch.status = 'rdc') AS total_rdc,
        SUM(cch.status = 'pl') AS total_pl,
        SUM(cch.status = 'ar') AS total_ar,
        SUM((cch.status = 'pi' OR cch.status LIKE 'pi-%') AND
            ((ccom.comments IS NOT NULL AND ccom.comments != '') OR cv.PossessionVehicule = 0)
        ) AS total_pi,
        SUM(cch.status = 'nr' AND (cv.PossessionVehicule = 0 OR s.id_service_fmt != 1)) AS total_nr,
        SUM(cch.status = 'd') AS total_d,
        SUM(cch.status = 'ap' OR cch.status LIKE 'ap-%') AS total_ap,
        GROUP_CONCAT(cch.status) AS all_status,
        ce.is_automated,
        DATE(ca.time) AS event_auto_date
    FROM cal_event AS ce
    LEFT JOIN service_fmt AS s ON s.id_service_fmt = ce.id_service_fmt
    INNER JOIN client_action AS ca ON ca.cal_event_id = ce.cal_event_id
    LEFT JOIN client_type AS ct ON ct.client_type = ca.client_type
    LEFT JOIN client_comments AS ccom ON ccom.client_id = ca.client_id AND ccom.cal_event_id = ca.cal_event_id
    INNER JOIN `client`AS c ON c.client_id = ca.client_id
    LEFT JOIN client_vehicule AS cv ON cv.client_vehicule_id = ca.client_vehicule_id
    LEFT JOIN client_calling_history AS cch ON cch.is_deleted = 0 AND cch.client_action_id = ca.client_action_id AND cch.cal_event_id = ca.cal_event_id AND cch.client_action_id = ca.client_action_id AND NOT EXISTS (SELECT 1 FROM client_calling_history WHERE is_deleted = 0 AND client_action_id = ca.client_action_id AND `status` NOT IN('confirmed', 'cancelled') AND cal_event_id = ca.cal_event_id AND client_action_id = ca.client_action_id AND cchid > cch.cchid)
    LEFT JOIN client_rdv AS cr ON cr.client_action_id = ca.client_action_id AND cr.cal_event_id = ca.cal_event_id AND cr.is_deleted = 0 AND cr.cancelled = 0
    INNER JOIN dealer AS d ON d.dealer_id = ce.dealer_id
    WHERE 
        (DATE_ADD(DATE(ce.cal_dateend), INTERVAL 10 DAY) >= CURDATE() OR ce.is_automated)
    	AND ce.cal_event_id = :cal_event_id AND ce.organization_id = :organization_id
        AND (!(ce.cal_event_flag & 64) OR ce.cal_event_flag = -1)
        AND c.was_in_rdc = 0
    GROUP BY ca.client_action_id
    HAVING
    	total_meetings > 0
    	OR total_mec > 0
    	OR total_rdc > 0
    	OR total_d > 0
    	OR total_invalid > 0
    	OR total_pi > 0
    	OR total_pl > 0
    	OR total_nr > 0
    	OR total_ap > 0
    	OR total_ar > 0
", array(
    ':cal_event_id'       => $post->event_id,
    ':organization_id' => $DOM->User->GetOrganizationId()
));

function hasValidStatus($status) {
    return isFinalStatus($status) || in_array($status, ['ar', 'pl']);
}

$status = array();
$is_he = FALSE;
foreach($clients as $k => $client) {
    
    // Flag if the client has been validated or not
    $clients[$k]['validated'] = $clients[$k]['validated'] === "1" ? "1" : "0";
    
    // If client has invalid number, add invalid as one of its status
    if($clients[$k]['is_invalid']) {
        $clients[$k]['all_status'] = 'invalid';
        //continue;
    }
    
    // If there are already status for this client
    if(!empty($clients[$k]['all_status'])) {
        
        $is_he = $client['is_automated'] !== '1' && !empty($client['meeting_date_date']) && ($client['date_end'] < $client['meeting_date_date'] || $client['date_start'] > $client['meeting_date_date']);
        
        $all_status = explode(',', $clients[$k]['all_status']);
        foreach($all_status as $s) {
            
            if($s === 'rdv' && $is_he) {
                $s = 'rdv_he';
            }
            
            if(!in_array($s, $status) && (hasValidStatus($s) || $s === 'invalid')) {
                array_push($status, $s);
            }
            
            if(hasValidStatus($s)) {
                $clients[$k]['all_status'] = $s;
            }
        }
        
        if(!in_array('rdv', $all_status) && !empty($client['meeting_date'])) {
            $clients[$k]['all_status'] = $is_he ? 'rdv_he' : 'rdv';
        }
    }
//    else {
//        if(!in_array('empty', $status)) {
//            array_push($status, 'empty');
//        }
//        $clients[$k]['all_status'] = 'empty';
//    }
    
    if(!in_array('rdv', $status) && !empty($client['meeting_date'])) {
        array_push($status, 'rdv');
        $clients[$k]['all_status'] = $is_he ? 'rdv_he' : 'rdv';
    }
    
    $all = explode(',', $clients[$k]['all_status']);
    foreach($all as $ak => $av) {
        if(in_array($av, array('rdv', 'rdv_he', 'mec', 'rdc', 'd', 'invalid', 'pi', 'pi-npv', 'pi-tl', 'pi-td', 'pi-i', 'pi-a', 'nr', 'ap', 'ap-cc', 'ap-ac', 'ap-ae', 'ap-p', 'ap-a', 'ar', 'pl'))) {
            $clients[$k]['all_status'] = $av;
            break;
        }
    }
}

$result = array(
    'clients' => $clients,
    'all_status' => $status
);