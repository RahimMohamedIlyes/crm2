<?php

$logs = array();
$ids = $DOM->Database->Query("
    SELECT GROUP_CONCAT(cchid) AS cchids,
        GROUP_CONCAT(client_rdv_id) AS client_rdvs
    FROM client_calling_history
    WHERE client_action_id = :client_action_id
", array(
    ':client_action_id' => $post->client_action_id
));

$or_1 = '';
if(!empty($ids[0]['cchids'])) {
    $or_1 = "OR (
        l.log_type IN('UPDATE_STATUS', 'ADD_STATUS', 'DELETE_STATUS')
        AND l.log_assoc_id IN(".$ids[0]['cchids'].")
    )";
}
$or_2 = '';
if(!empty($ids[0]['client_rdvs'])) {
    $or_2 = "OR (
        l.log_type IN('CANCEL_MEETING', 'CONFIRM_MEETING', 'UPDATE_MEETING')
        AND l.log_assoc_id IN(".$ids[0]['client_rdvs'].")
    )";
}

if(count($ids) > 0) {
    $logs = $DOM->Database->Query("
        SELECT
            l.log_id,
            l.agent_id,
            l.log_type,
            l.log_value AS modifications,
            l.log_assoc_id,
            l.log_assoc_name,
            l.created_at,
            cch.status,
            cch.phone_idx,
            cch.phone_number,
            DATE(l.created_at) AS cur_day,
            cr.rdv_date
        FROM logs AS l
        LEFT JOIN client_calling_history AS cch ON (l.log_assoc_id = cch.client_action_id AND l.log_assoc_name = 'client_action')
        LEFT JOIN client_rdv AS cr ON (l.log_assoc_id = cr.client_rdv_id AND l.log_assoc_name = 'client_rdv')
        WHERE 
            (
                l.log_assoc_id = :client_action_id
                AND l.log_type IN ('SAVE_CLIENT', 'SENT_TO_DEALER')
            )
            ".$or_1."
            ".$or_2."
        AND l.organization_id = 1
        GROUP BY l.created_at
        ORDER BY l.created_at DESC
        LIMIT 250

    ", array(
        ':client_action_id' => $post->client_action_id,
        ':organization_id' => $DOM->User->GetOrganizationId()
    ));
    
    if(count($logs) > 0) {
       
       $ids = '';
        foreach($logs as $key => $log) {
            if($log['log_type'] != 'VIEW_CLIENT' and $log['log_type'] != 'GET_CLIENT') {

                $ids .= $log['log_assoc_id'] . ',';
            }
           
        }
        
        if(count($ids) > 0) {
            $cchLogs = $DOM->Database->Query("
                SELECT *
                FROM client_calling_history
                WHERE cchid IN (".substr($ids, 0, -1).")
            ");
            
            foreach($logs as $key => $log) {
                $i = 0;
                if($log['log_assoc_name'] === 'client_calling_history') {
                    
                    $logs[$key]['phone_idx'] = $cchLogs[$i]['phone_idx'];
                    $logs[$key]['phone_number'] = $cchLogs[$i]['phone_number'];
                    $logs[$key]['status'] = $cchLogs[$i]['status'];
                    $i++;
                }
            }
        }
    }
}

$result = array(
    'logs' => $logs
);