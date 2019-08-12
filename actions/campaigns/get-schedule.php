<?php

$sellers = array();
$query = $DOM->Database->Query('
    SELECT
        ce.cal_event_id,
        ce.rdv_slots AS slots,
        ce.is_automated,
        ce.cal_datestart AS date_start,
        ce.cal_dateend AS date_end,
        ce.rdv_slots_per_hour AS default_value,
        ce.rdv_slots_start_hour AS start_hour,
        ce.rdv_slots_end_hour AS end_hour,
        ce.rdv_slots_hour_slice AS hour_slice,
        ce.rdv_slots_buffer AS slot_buffer
    FROM cal_event AS ce
    WHERE
        ce.cal_event_id = :campaign_id
        AND ce.organization_id = :organization_id
    ORDER BY ce.cal_dateend DESC
', array(
    ':campaign_id' => $post->campaign_id,
    ':organization_id' => $DOM->User->GetOrganizationId()
)
);

if($query[0]['is_automated']) {
    
    $sellers = $DOM->Database->Query("
        SELECT 
            ds.dealer_salesrep_id,
            CONCAT(ds.salesrep_first, ' ', ds.salesrep_last) AS name,
            ds.salesrep_first,
            ds.salesrep_last
        FROM cal_event AS ce
        LEFT JOIN dealer AS d ON d.dealer_id = ce.dealer_id
        LEFT JOIN dealer_salesrep AS ds ON ds.dealer_id = d.dealer_id
        WHERE ce.cal_event_id = :cal_event_id
        ORDER BY ds.salesrep_first, ds.salesrep_last
    ", array(
        ':cal_event_id' => $post->campaign_id
    ));
    
    $result = array(
        'is_automated'    => $query[0]['is_automated'],
        'sellers'         => $sellers
    );
}
else {
    $tmp = $query[0]['slots'];

    $slots = array();
    $day = $query[0]['date_start'];
    $start_day = substr($day, 0, 4).'-'.substr($day, 4, 2).'-'.substr($day, 6, 2);
    $day = $query[0]['date_end'];
    $end_day = substr($day, 0, 4).'-'.substr($day, 4, 2).'-'.substr($day, 6, 2);

    $dStart = new DateTime($start_day);
    $dEnd  = new DateTime($end_day);
    $dDiff = $dStart->diff($dEnd);

    for($i = 0; $i <= $dDiff->days; $i++) {

        if($i > 31) {continue;}

        $day = date('Y-m-d', strtotime('+'.$i.' day', strtotime($start_day)));
        for($k = 0; $k < 24; $k++) {

            $_k = $k;
            if($_k < 10) {$_k = '0'.$_k;}

            $set_00 = FALSE;
            $set_30 = FALSE;

            $slots[$day][$_k.'_00'] = 0;
            $slots[$day][$_k.'_30'] = 'NN';

            if(substr($tmp, 0, 2) !== FALSE && substr($tmp, 0, 2) != 'NN') {

                $slots[$day][$_k.'_00'] = (int) substr($tmp, 0, 2);
                $set_00 = TRUE;
            }
            if(substr($tmp, 2, 2) !== FALSE && substr($tmp, 2, 2) != 'NN') {
                $slots[$day][$_k.'_30'] = (int) substr($tmp, 2, 2);
                $set_30 = TRUE;
            }

            $tmp = substr($tmp, 4);

            if(!$set_00) {
                $slots[$day][$_k.'_00'] = DEFAULT_SLOT_VALUE;

                if($_k == 12) {
                    $slots[$day][$_k.'_00'] = 0;
                }
            }
            if(!$set_30) {
                $slots[$day][$_k.'_30'] = 'NN';

                if($_k == 12) {
                    $slots[$day][$_k.'_30'] = 0;
                }
            }
        }
    }

    $buffer = array();
    $outbound_buffer = array();
    $_buffer = $DOM->Database->Query("
        SELECT
            cr.rdv_date AS meeting_date
        FROM client_rdv AS cr
        WHERE cal_event_id = :cal_event_id
            AND cr.cancelled = 0
            AND cr.is_deleted = 0
        ORDER BY cr.rdv_created DESC
    ", array(
        ':cal_event_id'           => $post->campaign_id
    ));

    if(count($_buffer) > 0) {

        foreach($_buffer as $slot) {

            $date = substr($slot['meeting_date'], 0, 10);
            $hour = substr($slot['meeting_date'], 11, 2).'_'.substr($slot['meeting_date'], 14, 2);

            if(isset($slots[$date]) && isset($slots[$date][$hour])) {
                if(!isset($buffer[$date])) {
                    $buffer[$date] = array();
                }
                $buffer[$date][$hour] = (!isset($buffer[$date][$hour])) ? 1 : $buffer[$date][$hour] + 1;
            }

            $_hour = substr($hour, 3);
            if($_hour !== '00' && $_hour !== '30' || $date > $end_day || $date < $start_day) {
                if(!isset($outbound_buffer[$date])) {
                    $outbound_buffer[$date] = array();
                }
                $t_hour = str_replace('_', ':', $hour);
                $outbound_buffer[$date][$t_hour] = (!isset($outbound_buffer[$date][$t_hour])) ? 1 : $outbound_buffer[$date][$t_hour] + 1;
            }
        }
    }

    foreach($buffer as $date => $values) {
        if(empty($buffer[$date]['total'])) {
            $buffer[$date]['total'] = 0;
        }
        foreach($values as $k => $total) {
            $buffer[$date]['total'] += $total;
        }
    }
    
    $result = array(
        'is_automated'    => $query[0]['is_automated'],
        'slots'           => $slots,
        'start_hour'      => !empty($query[0]['start_hour']) ? (int) $query[0]['start_hour'] : 9,
        'end_hour'        => !empty($query[0]['end_hour']) ? (int) $query[0]['end_hour'] : 20,
        'hour_slice'      => !empty($query[0]['hour_slice']) ? (int) $query[0]['hour_slice'] : 2,
        'slot_buffer'     => !empty($query[0]['slot_buffer']) || $query[0]['slot_buffer'] <= 0 ? (int) $query[0]['slot_buffer'] : 3,
        'campaign'        => get_campaign_infos($post->campaign_id),
        'buffer'          => $buffer,
        'outbound_buffer' => $outbound_buffer
    );
}