<?php

// We shouldn't have to do this, but the table gets corrupted often and we
// need to re-create it every day.
$DOM->Database->Query('DROP TABLE IF EXISTS tmp_alerts');
$DOM->Database->Query("
    CREATE TABLE `tmp_alerts` (
      `client_action_id` int(11) unsigned NOT NULL AUTO_INCREMENT,
      `cal_event_list_id` int(11) NOT NULL,
      `postpone_date` datetime NOT NULL,
      `first_name` varchar(32) COLLATE utf8_unicode_ci NOT NULL DEFAULT '',
      `last_name` varchar(32) COLLATE utf8_unicode_ci NOT NULL DEFAULT '',
      `dealer_name` varchar(48) COLLATE utf8_unicode_ci NOT NULL DEFAULT '',
      `list_name` varchar(32) COLLATE utf8_unicode_ci NOT NULL DEFAULT '',
      `organization_id` int(11) NOT NULL,
      PRIMARY KEY (`client_action_id`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_unicode_ci;
");

$DOM->Database->Query("
    INSERT INTO tmp_alerts
    SELECT
        ca.client_action_id,
        cel.cal_event_list_id,
        cch.postpone_date,
        c.client_name_first AS first_name,
        c.client_name_last AS last_name,
        d.dealer_storename AS dealer_name,
        #cel.cal_event_list_name AS list_name
        CASE WHEN cel.cal_event_list_name IS NOT NULL
            THEN cel.cal_event_list_name
            ELSE sf.service_fmt_fr
        END AS list_name,
        ce.organization_id
    FROM client_calling_history AS cch
    LEFT JOIN client_calling_history AS cch2 ON cch2.client_id = cch.client_id AND cch.cal_event_id = cch2.cal_event_id AND (cch2.status = 'rdv' OR cch.cchid < cch2.cchid) AND cch2.is_deleted = 0
    INNER JOIN cal_event AS ce ON ce.cal_event_id = cch.cal_event_id
    INNER JOIN `client` AS c ON c.client_id = cch.client_id
    INNER JOIN client_action AS ca ON ca.client_action_id = cch.client_action_id
    INNER JOIN dealer AS d ON d.dealer_id = ce.dealer_id
    LEFT JOIN service_fmt AS sf ON sf.id_service_fmt = ce.id_service_fmt
    LEFT JOIN cal_event_lists_clients AS celc ON celc.client_action_id = cch.client_action_id
    LEFT JOIN cal_event_lists AS cel ON cel.cal_event_list_id = celc.cal_event_list_id
    #LEFT JOIN cal_event_lists AS celList ON cel.cal_event_id = ce.cal_event_id
    LEFT JOIN agents AS ag ON FIND_IN_SET(ag.aid, cel.cal_event_list_agents)
    LEFT JOIN agents AS agR ON agR.aid = ca.reserved_agent_id
    
    WHERE 
        cch.postpone_date IS NOT NULL
        AND cch2.cchid IS NULL
        AND cch.postpone_date <= DATE_ADD(CURDATE(),INTERVAL 1 DAY)
        AND cch.status = 'ar'
        AND cch.is_deleted = 0
        AND ca.completed_at IS NULL
        AND ca.completed_by IS NULL
        AND ca.dismiss_alert = 0
        AND (ca.reserved_agent_id IS NULL 
                OR DATE_ADD(agR.last_login, INTERVAL 3 HOUR) <= CURDATE()
                OR cch.postpone_date <= DATE_SUB(CURDATE(),INTERVAL 1 HOUR)
            )
        AND ((
                DATE_ADD(DATE(ce.cal_dateend), INTERVAL 10 DAY) >= CURDATE()
                AND ce.is_automated = 0
            )
            OR ce.is_automated = 1
        )
    GROUP BY cch.cal_event_id, cch.client_id
    #HAVING
	#    COUNT(celList.cal_event_list_agents) = 0
");