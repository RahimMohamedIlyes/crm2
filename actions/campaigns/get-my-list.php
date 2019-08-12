<?php

$lang = $DOM->User->GetLanguage();

$lists = $DOM->Database->Query("
    (SELECT
        cel.cal_event_list_id AS lid,
        d.dealer_storename AS dealer_name,
	cel.cal_event_list_name AS list_name,
        sf.service_fmt_".$lang." AS list_type,
        ce.cal_event_id AS event_id,
        COUNT(DISTINCT cr.client_rdv_id) AS total_meetings,
        COUNT(DISTINCT CASE WHEN ca.postpone_evening = 1 AND (ca.reserved_agent_id = :agent_id OR ca.reserved_agent_id IS NULL) AND (ca.CommunicationBits & 69888 != 69888 OR ca.CommunicationBits IS NULL) AND DATE(ca.last_attempt_date) = CURRENT_DATE() THEN ca.client_action_id ELSE NULL END) AS total_postpone_evening,
        COUNT(DISTINCT CASE WHEN DATE(cch.created_at) = CURRENT_DATE() THEN cch.client_action_id ELSE NULL END) AS total_clients_contacted,
        COUNT(DISTINCT CASE WHEN DATE(ca.completed_at) = CURRENT_DATE() THEN ca.client_action_id ELSE NULL END) AS total_clients_completed,
        COUNT(DISTINCT CASE WHEN DATE(ca.postpone_date) = CURRENT_DATE() AND ca.reserved_agent_id = :agent_id THEN ca.client_action_id ELSE NULL END) AS total_clients_postponed,
        DATE(ce.cal_datestart) AS date_start, 
        DATE(ce.cal_dateend) AS date_end
    FROM cal_event_lists AS cel
    INNER JOIN cal_event_lists_clients AS celc ON celc.cal_event_list_id = cel.cal_event_list_id
    INNER JOIN cal_event AS ce ON ce.cal_event_id = cel.cal_event_id
    LEFT JOIN service_fmt AS sf ON sf.id_service_fmt = ce.id_service_fmt
    LEFT JOIN client_action AS ca ON ca.cal_event_id = cel.cal_event_id AND ca.client_action_id IN(celc.client_action_id) AND (ca.reserved_agent_id = :agent_id OR ca.completed_by = :agent_id OR ca.completed_by IS NULL)    
    LEFT JOIN client_calling_history AS cch ON cch.client_action_id = ca.client_action_id AND cch.agent_id = :agent_id
    INNER JOIN dealer AS d ON d.dealer_id = ce.dealer_id
    LEFT JOIN client_rdv AS cr ON cr.code_agent_creation = :agent_id AND cr.client_action_id = ca.client_action_id AND cr.cal_event_id = ca.cal_event_id AND cr.is_deleted = 0 AND DATE(cr.rdv_created) = CURRENT_DATE()
    WHERE 
        CONCAT(',', cel.cal_event_list_agents) LIKE '%,".$DOM->User->GetId().",%'
        AND DATE_ADD(DATE(ce.cal_dateend), INTERVAL 10 DAY) >= CURDATE()
        AND cel.organization_id = :organization_id
    GROUP BY cel.cal_event_list_id)
    
    UNION
    
    (SELECT
        'auto' AS lid,
        d.dealer_storename AS dealer_name,
        sf.service_fmt_".$lang." AS list_name,
        sf.service_fmt_".$lang." AS list_type,
        ce.cal_event_id AS event_id,
        COUNT(DISTINCT cr.client_rdv_id) AS total_meetings,
        COUNT(DISTINCT CASE WHEN ca.postpone_evening = 1 AND (ca.reserved_agent_id = :agent_id OR ca.reserved_agent_id IS NULL) AND (ca.CommunicationBits & 69888 != 69888 OR ca.CommunicationBits IS NULL) AND DATE(ca.last_attempt_date) = CURRENT_DATE() THEN ca.client_action_id ELSE NULL END) AS total_postpone_evening,
        COUNT(DISTINCT CASE WHEN DATE(cch.created_at) = CURRENT_DATE() AND cch.agent_id = :agent_id THEN cch.client_action_id ELSE NULL END) AS total_clients_contacted,
        COUNT(DISTINCT CASE WHEN DATE(ca.completed_at) = CURRENT_DATE() THEN ca.client_action_id ELSE NULL END) AS total_clients_completed,
        COUNT(DISTINCT CASE WHEN DATE(ca.postpone_date) = CURRENT_DATE() AND ca.reserved_agent_id = :agent_id THEN ca.client_action_id ELSE NULL END) AS total_clients_postponed,
        DATE(ce.cal_datestart) AS date_start, 
        DATE(ce.cal_dateend) AS date_end
    FROM cal_event AS ce
    INNER JOIN client_action AS ca ON ca.cal_event_id = ce.cal_event_id AND (ca.reserved_agent_id = :agent_id OR ca.completed_by = :agent_id OR ca.completed_by IS NULL)    
    LEFT JOIN client_calling_history AS cch ON cch.client_action_id = ca.client_action_id AND cch.agent_id = :agent_id
    INNER JOIN dealer AS d ON d.dealer_id = ce.dealer_id
    LEFT JOIN client_rdv AS cr ON cr.code_agent_creation = :agent_id AND cr.client_action_id = ca.client_action_id AND cr.cal_event_id = ca.cal_event_id AND cr.is_deleted = 0 AND DATE(cr.rdv_created) = CURRENT_DATE()
    INNER JOIN service_fmt AS sf ON sf.id_service_fmt = ce.id_service_fmt
    WHERE 
        CONCAT(',', ce.cal_event_automated_agents) LIKE '%,".$DOM->User->GetId().",%'
        AND ce.organization_id = :organization_id
    GROUP BY ce.cal_event_id)
", array(
    ':agent_id' => $DOM->User->GetId(),
    ':organization_id' => $DOM->User->GetOrganizationId()
));

$result = array(
  'lists' => $lists
);