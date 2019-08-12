<?php

function getSlots($_slots, $day_idx) {
    
    $slots = array();
    $_slots = substr($_slots, ($day_idx * (24 * 4)));
    for($k = 0; $k < 24; $k++) {

        if($k < 10) {$k = '0'.$k;}

        $set_00 = FALSE;
        $set_30 = FALSE;

        $slots[$k.'_00'] = 0;
        $slots[$k.'_30'] = 'NN';

        if(substr($_slots, 0, 2) !== FALSE && substr($_slots, 0, 2) != 'NN') {

            $slots[$k.'_00'] = (int) substr($_slots, 0, 2);
            $set_00 = TRUE;
        }
        if(substr($_slots, 2, 2) !== FALSE && substr($_slots, 2, 2) != 'NN') {
            
            $slots[$k.'_30'] = (int) substr($_slots, 2, 2);
            $set_30 = TRUE;
        }

        $_slots = substr($_slots, 4);

        if(!$set_00) {
            $slots[$k.'_00'] = DEFAULT_SLOT_VALUE;

            if($k == 12) {
                $slots[$k.'_00'] = 0;
            }
        }
        if(!$set_30) {
            $slots[$k.'_30'] = 'NN';

            if($k == 12) {
                $slots[$k.'_30'] = 0;
            }
        }
    }
    
    return $slots;
}

function getSlotsBool($_slots) {
    
    $slots = array();
    $l = strlen($_slots);
    for($k = 0; $k < $l; $k++) {
        
        $value = substr($_slots, 0, 1);
        $hour = floor($k / 2);
        $min = ($k % 2) === 0 ? '00' : '30';
        
        if($hour < 10) {$hour = '0'.$hour;}
        
        $slots[$hour.'_'.$min] = $value === '1' ? TRUE : FALSE;
        
        $_slots = substr($_slots, 1);
    }
    
    return $slots;
}

$query = $DOM->Database->Query("
    SELECT
        ds.dealer_salesrep_id,
        ds.rdv_slots AS slots,
        ds.rdv_slots_start_hour AS start_hour,
        ds.rdv_slots_end_hour AS end_hour,
        ds.rdv_slots_hour_slice AS hour_slice,
        ds.rdv_slots_buffer AS slot_buffer
    FROM dealer_salesrep AS ds
    WHERE
        ds.dealer_salesrep_id = :dealer_salesrep_id
", array(
    ':dealer_salesrep_id' => $post->seller->dealer_salesrep_id
));

$tmp = $query[0]['slots'];
$unavailabilities = array();
$q_unavailabilities = $DOM->Database->Query("
    SELECT
        dealer_salesrep_unavailability_id AS id,
        DATE(date_start) AS date_start,
        DATE(date_end) AS date_end,
        slots
    FROM dealer_salesrep_unavailabilities
    WHERE dealer_salesrep_id = :dealer_salesrep_id
        AND is_deleted = 0
", array(
    ':dealer_salesrep_id' => $post->seller->dealer_salesrep_id
));

foreach($q_unavailabilities as $u) {
    
    $unavailabilities[$u['date_start'] . '_' . $u['date_end']] = array(
        'id'         => $u['id'],
        'date_start' => $u['date_start'],
        'date_end'   => $u['date_end'],
        'hours'      => getSlotsBool($u['slots']),
        'is_deleted' => 0
    );
}

$period = (int) date('W');
$week_start = new DateTime();
$week_start->setISODate(date('Y'), $period);
$start_day = $week_start->format('Y-m-d');
$end_day = $week_start->modify('+2 week')->format('Y-m-d');

$slots = array();
for($i = 0; $i <= 13; $i++) {
    $day = date('Y-m-d', strtotime('+'.$i.' day', strtotime($start_day)));
    $slots[$day] = getSlots($query[0]['slots'], $i);
}

$buffer = array();
$_buffer = array();
$outbound_buffer = array();
if(isset($post->campaign_id)) {
    
    $_buffer = $DOM->Database->Query("
        SELECT
            cr.rdv_date AS meeting_date
        FROM client_rdv AS cr
        WHERE cal_event_id = :cal_event_id
            AND cr.cancelled = 0
            AND cr.is_deleted = 0
            AND cr.dealer_salesrep_id = :dealer_salesrep_id
            AND code_agent_creation != :online_registration_id
        ORDER BY cr.rdv_created DESC
    ", array(
        ':cal_event_id'           => $post->campaign_id,
        ':online_registration_id' => ONLINE_REGISTRATION_ID,
        ':dealer_salesrep_id' => $post->seller->dealer_salesrep_id
    ));
}

if(count($_buffer) > 0) {

    foreach($_buffer as $slot) {

        $date = substr($slot['meeting_date'], 0, 10);
        $hour = substr($slot['meeting_date'], 11, 2).'_'.substr($slot['meeting_date'], 14, 2);

        #if(isset($slots[$date]) && isset($slots[$date][$hour])) {
            if(!isset($buffer[$date])) {
                $buffer[$date] = array();
            }
            $buffer[$date][$hour] = (!isset($buffer[$date][$hour])) ? 1 : $buffer[$date][$hour] + 1;
        #}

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
    'is_automated'     => isset($query[0]['is_automated']) ? $query[0]['is_automated'] : FALSE,
    'slots'            => $slots,
    'start_hour'       => !empty($query[0]['start_hour']) ? (int) $query[0]['start_hour'] : 9,
    'end_hour'         => !empty($query[0]['end_hour']) ? (int) $query[0]['end_hour'] : 20,
    'hour_slice'       => !empty($query[0]['hour_slice']) ? (int) $query[0]['hour_slice'] : 2,
    'slot_buffer'      => !empty($query[0]['slot_buffer']) ? (int) $query[0]['slot_buffer'] : 3,
    'campaign'         => isset($post->campaign_id) ? get_campaign_infos($post->campaign_id) : array(),
    'buffer'           => $buffer,
    'outbound_buffer'  => $outbound_buffer,
    'unavailabilities' => (object) $unavailabilities
);
