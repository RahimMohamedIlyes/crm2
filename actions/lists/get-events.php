<?php

$lang = $DOM->User->GetLanguage();
$include_automated = (isset($post->include_automated) && $post->include_automated === TRUE);

$events = $DOM->Database->Query('
    SELECT
        ce.cal_event_id,
        ce.cal_event_id AS id,
        CASE WHEN ce.id_service_fmt <> 1
                THEN CONCAT(d.dealer_storename, " - ",sf.service_fmt_'.$lang.', " - ", DATE(ce.cal_datestart), " '.t('date-to').' ", DATE(cal_dateend))
            ELSE CONCAT(d.dealer_storename, " - ", DATE(ce.cal_datestart), " '.t('date-to').' ", DATE(cal_dateend))
        END AS name,
        ce.code_event_fmt AS code,
        DATE(ce.cal_datestart) AS date_start,
        DATE(ce.cal_dateend) AS date_end,
        #ce.cal_note_public AS note_public,
        #ce.cal_note_intern AS note_internal,
        ce.rdv_slots AS meeting_slots,
        d.dealer_storename AS dealer_name,
        '.($include_automated
            ? 'CASE
                WHEN ce.is_automated
                    THEN CONCAT(d.dealer_storename, " - ", sf.service_fmt_'.$lang.')
                WHEN ce.id_service_fmt <> 1
                    THEN CONCAT(d.dealer_storename, " - ", sf.service_fmt_'.$lang.', " - ", DATE(ce.cal_datestart), " '.t('date-to').' ", DATE(cal_dateend))
                ELSE CONCAT(d.dealer_storename, " - ", DATE(ce.cal_datestart), " '.t('date-to').' ", DATE(cal_dateend))
            END'
            : 'CASE WHEN ce.id_service_fmt <> 1
                    THEN CONCAT(d.dealer_storename, " - ", sf.service_fmt_'.$lang.', " - ", DATE(ce.cal_datestart), " '.t('date-to').' ", DATE(cal_dateend))
                ELSE CONCAT(d.dealer_storename, " - ", DATE(ce.cal_datestart), " '.t('date-to').' ", DATE(cal_dateend))
            END'
        ).' AS complete_name,
        COUNT(c.client_id) AS total_clients
    FROM cal_event AS ce
    INNER JOIN client_action AS ca ON ca.cal_event_id = ce.cal_event_id
    INNER JOIN `client` AS c ON c.client_id = ca.client_id
    INNER JOIN dealer AS d ON d.dealer_id = ce.dealer_id
    LEFT JOIN service_fmt AS sf ON sf.id_service_fmt = ce.id_service_fmt
    WHERE
        (
            DATE_ADD(DATE(ce.cal_dateend), INTERVAL 10 DAY) >= CURDATE()
            '.($include_automated ? 'OR (ce.is_automated = 1 AND sf.service_fmt_'.$lang.' IS NOT NULL)' : '').'
        )
        AND (!(ce.cal_event_flag & 64) OR ce.cal_event_flag = -1)
        AND ce.organization_id = :organization_id
    GROUP BY ce.cal_event_id
    ORDER BY d.dealer_storename, ce.id_service_fmt, ce.cal_dateend DESC
    LIMIT 2500
', array(
    ':organization_id' => $DOM->User->GetOrganizationId()
));

$result = array(
    'events' => $events
);