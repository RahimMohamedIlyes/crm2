<?php

$select = 'cel.cal_event_list_name AS list_name,';
$from = 'FROM client_calling_history AS cch
         LEFT JOIN cal_event_lists AS cel ON cel.cal_event_list_id = :list_id';
$where = 'cch.cal_event_list_id = :list_id';
$lang = $DOM->User->GetLanguage();

if($post->list_id === 'auto') {
    $select = 'sf.service_fmt_'.$lang.' AS list_name,';
    $where = 'cch.cal_event_id = :event_id';
}

$clients = $DOM->Database->Query('
    SELECT
        '.$select.'
        ca.client_action_id,
        c.client_name_first AS "first_name",
        c.client_name_last AS "last_name",
        cch.created_at,
        d.dealer_storename AS dealer_name,
        (SELECT status FROM client_calling_history WHERE client_action_id = ca.client_action_id AND (cal_event_id = :event_id) AND agent_id = :agent_id AND phone_idx = 1 AND is_deleted = 0 ORDER BY cchid DESC LIMIT 1) AS status_phone_1,
        (SELECT status FROM client_calling_history WHERE client_action_id = ca.client_action_id AND (cal_event_id = :event_id) AND agent_id = :agent_id AND phone_idx = 2 AND is_deleted = 0 ORDER BY cchid DESC LIMIT 1) AS status_phone_2,
        (SELECT status FROM client_calling_history WHERE client_action_id = ca.client_action_id AND (cal_event_id = :event_id) AND agent_id = :agent_id AND phone_idx = 3 AND is_deleted = 0 ORDER BY cchid DESC LIMIT 1) AS status_phone_3
    '.$from.'
    INNER JOIN client_action AS ca ON ca.client_action_id = cch.client_action_id
    INNER JOIN `client` AS c ON c.client_id = ca.client_id
    INNER JOIN cal_event AS ce ON ce.cal_event_id = ca.cal_event_id
    LEFT JOIN service_fmt AS sf ON sf.id_service_fmt = sf.id_service_fmt
    INNER JOIN dealer AS d ON d.dealer_id = ce.dealer_id
    WHERE 
        '.$where.'
	AND cch.agent_id = :agent_id
        AND DATE(cch.created_at) = CURDATE()
        AND cch.organization_id = :organization_id
        AND cch.is_deleted = 0
    GROUP BY cch.client_action_id, cch.created_at
', array(
    ':agent_id' => $DOM->User->GetId(),
    ':list_id'  => $post->list_id,
    ':event_id' => $post->event_id,
    ':organization_id' => $DOM->User->GetOrganizationId()
));

$result = array(
    'clients' => $clients
);
