<?php

$lang = $DOM->User->GetLanguage();
$lists = $DOM->Database->Query("
    SELECT
	ce.cal_event_id AS event_id,        

        d.dealer_storename AS dealer_name,
        DATE(ce.cal_datestart) AS date_start,
        DATE(ce.cal_dateend) AS date_end,
        sf.service_fmt_".$lang." AS type,

        COUNT(DISTINCT ca.client_action_id) AS total_clients,

        COUNT(DISTINCT(CASE WHEN (cr.client_rdv_id AND cch.status = 'rdv' AND ca.CommunicationBits & 69888 != 69888) THEN cr.client_rdv_id ELSE NULL END)) AS total_meetings,
        COUNT(DISTINCT(CASE WHEN (DATE(cr.rdv_date) > DATE(ce.cal_dateend) OR DATE(cr.rdv_date) < DATE(ce.cal_datestart)) AND ca.CommunicationBits & 69888 != 69888 THEN cr.client_rdv_id ELSE NULL END)) AS total_meetings_outbound,

        COUNT(DISTINCT(CASE WHEN ca.CommunicationBits & 69888 = 69888 THEN ca.client_action_id ELSE NULL END)) AS total_invalid,
        COUNT(DISTINCT(CASE WHEN cch.status = 'mec' THEN ca.client_action_id ELSE NULL END)) AS total_mec,
        COUNT(DISTINCT(CASE WHEN cch.status = 'rdc' THEN ca.client_action_id ELSE NULL END)) AS total_rdc,
        COUNT(DISTINCT(CASE WHEN (cch.status = 'pi' OR cch.status LIKE 'pi-%') AND ((ccom.comments IS NOT NULL AND ccom.comments != '') OR cv.PossessionVehicule = 0) THEN ca.client_action_id ELSE NULL END)) AS total_pi,
        COUNT(DISTINCT(CASE WHEN cch.status = 'nr' AND (cv.PossessionVehicule = 0 OR sf.id_service_fmt != 1) THEN ca.client_action_id ELSE NULL END)) AS total_nr,
        COUNT(DISTINCT(CASE WHEN cch.status = 'd' THEN ca.client_action_id ELSE NULL END)) AS total_d,

        COUNT(DISTINCT(CASE WHEN ca.last_attempt_date IS NULL AND ca.client_action_id IS NOT NULL THEN ca.client_action_id ELSE NULL END)) AS total_empty,
        COUNT(DISTINCT(CASE WHEN cch.status != 'invalid' AND cch.status != 'ar' AND (cch.status NOT IN('pi','mec','nr','rdc','d','rdv') OR cch.status IS NULL OR cch.status LIKE 'pi-%') THEN ca.client_action_id ELSE NULL END)) AS total_has_status,
        COUNT(DISTINCT(CASE WHEN cch.status = 'ar' THEN ca.client_action_id ELSE NULL END)) AS total_postpone,
        COUNT(DISTINCT(CASE WHEN (cch.status = 'ap' OR cch.status LIKE 'ap-%') THEN ca.client_action_id ELSE NULL END)) AS total_ap,
        ce.is_automated,
        DATE(ca.time) AS event_auto_date

    FROM cal_event AS ce
    LEFT JOIN service_fmt AS sf ON sf.id_service_fmt = ce.id_service_fmt
    INNER JOIN client_action AS ca ON ca.cal_event_id = ce.cal_event_id AND (ca.sent_to_dealer IS NULL OR ca.sent_to_dealer = '0000-00-00 00:00:00')
    LEFT JOIN client_comments AS ccom ON ccom.client_id = ca.client_id AND ccom.cal_event_id = ca.cal_event_id
    INNER JOIN `client`AS c ON c.client_id = ca.client_id
    LEFT JOIN client_vehicule AS cv ON cv.client_vehicule_id = ca.client_vehicule_id
    LEFT JOIN client_calling_history AS cch ON cch.is_deleted = 0 AND cch.client_action_id = ca.client_action_id AND ca.removed_from_validation = 0 AND cch.cal_event_id = ca.cal_event_id AND cch.client_action_id = ca.client_action_id AND NOT EXISTS (SELECT 1 FROM client_calling_history WHERE is_deleted = 0 AND client_action_id = ca.client_action_id AND `status` NOT IN('confirmed', 'cancelled')AND ca.removed_from_validation = 0 AND cal_event_id = ca.cal_event_id AND client_action_id = ca.client_action_id AND cchid > cch.cchid)
    LEFT JOIN client_rdv AS cr ON cr.client_action_id = ca.client_action_id AND cr.cal_event_id = ca.cal_event_id AND cr.is_deleted = 0 AND cr.cancelled = 0
    INNER JOIN dealer AS d ON d.dealer_id = ce.dealer_id
    WHERE 
        (DATE_ADD(DATE(ce.cal_dateend), INTERVAL 10 DAY) >= CURDATE() OR ce.is_automated)
        AND ce.organization_id = :organization_id
        AND (!(ce.cal_event_flag & 64) OR ce.cal_event_flag = -1)
        AND ca.removed_from_validation = 0
        AND c.was_in_rdc = 0
        AND sf.service_fmt_".$lang." IS NOT NULL
    GROUP BY ce.cal_event_id
    ORDER BY ce.cal_dateend
", array(
    ':organization_id' => $DOM->User->GetOrganizationId(),
));

$result = array(
    'lists' => $lists
);