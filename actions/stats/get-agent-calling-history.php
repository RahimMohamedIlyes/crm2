<?php

$condition_dates = '';
$lang = $DOM->User->GetLanguage();

if(isset($post->date_start)
&& isset($post->date_end)) {

    $condition_dates .= '((DATE(cch.created_at) <= DATE(:date_end) AND DATE(cch.created_at) >= DATE(:date_start))';
    $condition_dates .= 'OR (DATE(cch.created_at) >= DATE(:date_start) AND DATE(cch.created_at) <= DATE(:date_end)))';
}
else {
    $condition_dates .= 'DATE_ADD(ce.cal_dateend, INTERVAL 10 DAY) >= CURDATE()';
}

$calling_history = $DOM->Database->Query("
    SELECT 
        cch.cchid,
        cch.client_action_id,
        cch.cal_event_id,
        c.client_name_first AS first_name,
        c.client_name_last AS last_name,
        GROUP_CONCAT(DISTINCT cch.phone_number) AS phone_number,
        GROUP_CONCAT(DISTINCT cch.status) AS status,
        cch.created_at,
        d.dealer_storename AS dealer_name,
        DATE(ce.cal_datestart) AS date_start,
        DATE(ce.cal_dateend) AS date_end,
        service_fmt_".$lang." AS service_fmt
    FROM client_calling_history AS cch
    INNER JOIN `client` AS c ON c.client_id = cch.client_id
    INNER JOIN client_action AS ca ON ca.client_id = cch.client_id AND ca.cal_event_id = cch.cal_event_id
    INNER JOIN cal_event AS ce ON ce.cal_event_id = ca.cal_event_id
    INNER JOIN service_fmt AS sf ON sf.id_service_fmt = ce.id_service_fmt
    INNER JOIN dealer AS d ON d.dealer_id = ce.dealer_id
    WHERE cch.agent_id = :agent_id
        AND (".$condition_dates." OR (ce.is_automated = 1 AND ce.id_service_fmt IS NOT NULL and ".$condition_dates."))
        AND cch.is_deleted = 0
        AND cch.organization_id = :organization_id
        AND ca.ModeCommunication = :modeComm
    GROUP BY cch.cchid DESC
", array(
    ':agent_id'        => $post->agent_id,
    ':date_start'      => isset($post->date_start) ? $post->date_start : '',
    ':date_end'        => isset($post->date_end) ? $post->date_end : '',
    ':organization_id' => $DOM->User->GetOrganizationId(),
    ':modeComm'        => COMM_MODE_TEL
), NULL, FALSE, 5 * 60);

$agent = $DOM->Database->Query("
    SELECT
        a.first_name,
        a.last_name
    FROM agents AS a
    WHERE
        a.aid = :agent_id
        AND a.organization_id = :organization_id
", array(
    ':agent_id' => $post->agent_id,
    ':organization_id' => $DOM->User->GetOrganizationId()
), NULL, FALSE, 30 * 60);

$result = array(
    'calling_history' => $calling_history,
    'agent'           => $agent[0]
);
