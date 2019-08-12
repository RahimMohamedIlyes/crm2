<?php

$user = $DOM->User->Get();
$list_id = isset($post->list_id) ? $post->list_id : NULL;
$client_action_id = isset($post->client_action_id) ? $post->client_action_id : NULL;

$from_where = 'FROM cal_event_lists AS cel
    INNER JOIN cal_event AS ce ON ce.cal_event_id = cel.cal_event_id
    WHERE cel.cal_event_list_id = :list_id';

if($client_action_id) {
    
    $from_where = 'FROM client_action AS ca
    INNER JOIN cal_event AS ce ON ce.cal_event_id = ca.cal_event_id
    WHERE
        ca.client_action_id = :client_action_id
        AND ce.organization_id = :organization_id';
}

$result = $DOM->Database->Query('
    SELECT
        ce.cal_event_id,
        ce.rdv_slots AS slots,
        ce.cal_datestart AS date_start,
        ce.cal_dateend AS date_end,
        ce.rdv_slots_per_hour AS default_value,
        ce.rdv_slots_start_hour AS start_hour,
        ce.rdv_slots_end_hour AS end_hour,
        ce.rdv_slots_hour_slice AS hour_slice,
        ce.rdv_slots_buffer AS slot_buffer
    '.$from_where, array(
        ':list_id' => $list_id,
        ':client_action_id' => $client_action_id,
        ':organization_id' => $DOM->User->GetOrganizationId()
    )
);

$tmp = $result[0]['slots'];
$default_value = $result[0]['default_value'];
if($default_value < 10) {$default_value = '0'.$default_value;}

$slots = array();
$day = $result[0]['date_start'];
$start_day = substr($day, 0, 4).'-'.substr($day, 4, 2).'-'.substr($day, 6, 2);
$day = $result[0]['date_end'];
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
        $slots[$day][$_k.'_30'] = 0;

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
            $slots[$day][$_k.'_00'] = (int) $default_value;

            if($_k == 12) {
                $slots[$day][$_k.'_00'] = 0;
            }
        }
        if(!$set_30) {
            $slots[$day][$_k.'_30'] = 0;

            if($_k == 12) {
                $slots[$day][$_k.'_30'] = 0;
            }
        }
    }
}

$start_hour = !empty($result[0]['start_hour']) ? $result[0]['start_hour'] : 9;
$end_hour = !empty($result[0]['end_hour']) ? $result[0]['end_hour'] : 21;
$hour_slice = !empty($result[0]['hour_slice']) ? $result[0]['hour_slice'] : 2;

$reserved = $DOM->Database->Query('
    SELECT
        cr.rdv_date AS meeting_date
    FROM client_rdv AS cr
    WHERE
        cr.cal_event_id = :cal_event_id
        AND cr.cancelled = 0
        AND cr.is_deleted = 0
        AND cr.organization_id = :organization_id
', array(
    ':cal_event_id' => $result[0]['cal_event_id'],
    ':organization_id' => $DOM->User->GetOrganizationId()
));

if(count($reserved) > 0) {
    foreach($reserved as $slot) {
        $date = substr($slot['meeting_date'], 0, 10);
        $hour = substr($slot['meeting_date'], 11, 2).'_'.substr($slot['meeting_date'], 14, 2);
        
        if(isset($slots[$date]) && isset($slots[$date][$hour])) {
            $slots[$date][$hour] -= 1;
        }
    }
}

// If a buffer is available for this event, substract the hours from the slot
// for the current agent.
$buffer = array();
if($user->is_agent && $result[0]['slot_buffer'] > 0) {
    
    $_buffer = $DOM->Database->Query("
        SELECT
            cr.rdv_date AS meeting_date
        FROM client_rdv AS cr
        WHERE cr.code_agent_creation = :agent_id
            AND DATE(rdv_created) = CURRENT_DATE()
            AND cal_event_id = :cal_event_id
            AND cr.organization_id = :organization_id
        ORDER BY cr.rdv_created DESC
        LIMIT ".$result[0]['slot_buffer']."
    ", array(
        ':agent_id'     => $DOM->User->GetId(),
        ':cal_event_id' => $result[0]['cal_event_id'],
        ':organization_id' => $DOM->User->GetOrganizationId()
    ));
    
    if(count($_buffer) > 0) {
        
        foreach($_buffer as $slot) {
            
            $date = substr($slot['meeting_date'], 0, 10);
            $hour = substr($slot['meeting_date'], 11, 2).'_'.substr($slot['meeting_date'], 14, 2);
            
            if(isset($slots[$date]) && isset($slots[$date][$hour])) {
                $buffer[$date][$hour] = $slots[$date][$hour];
                $slots[$date][$hour] = 0;
            }
        }
    }
}

$result = array(
    'slots'        => $slots,
    'slots_buffer' => $buffer,
    'no_slots'     => empty($slots),
    'start_hour'   => $start_hour,
    'end_hour'     => $end_hour,
    'hour_slice'   => $hour_slice
);
