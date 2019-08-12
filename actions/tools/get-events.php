<?php

$lang = $DOM->User->GetLanguage();
$events = $DOM->Database->Query('
    SELECT *,
        CASE WHEN ce.is_automated
            THEN CONCAT(sf.service_fmt_'.$lang.', " - ", d.dealer_storename)
            ELSE CONCAT(DATE(ce.cal_datestart), " '.t('date-to').' ", DATE(cal_dateend), " - ", d.dealer_storename)
        END AS name
    FROM cal_event AS ce
    INNER JOIN dealer AS d ON d.dealer_id = ce.dealer_id
    LEFT JOIN service_fmt AS sf ON sf.id_service_fmt = ce.id_service_fmt
    WHERE
        (
            DATE_ADD(DATE(ce.cal_dateend), INTERVAL 10 DAY) >= CURDATE()
            OR (ce.is_automated = 1 AND sf.service_fmt_'.$lang.' IS NOT NULL)
        )
        AND (!(ce.cal_event_flag & 64) OR ce.cal_event_flag = -1)
        AND ce.organization_id = :organization_id
    GROUP BY ce.cal_event_id
    ORDER BY ce.cal_dateend DESC, d.dealer_storename
', array(
    ':organization_id' => $DOM->User->GetOrganizationId()
));

$result = array(
    'events' => $events
);