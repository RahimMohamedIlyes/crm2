<?php

function convertSlotsHour($slots) {
    
    $result = '';
    foreach($slots as $day => $hours) {
        foreach($hours as $hour) {

            if($hour == 0 || empty($hour)) {
                $result .= '00';
            }
            else if($hour < 10 && $hour > 0) {
                $result .= '0'.$hour;
            }
            else {
                $result .= $hour;
            }
        }
    }
    
    return $result;
}

function convertSlotsBool($slots) {
    
    $result = '';
    foreach($slots as $hour => $bool) {
        $result .= $bool ? '1' : '0';
    }
    
    return $result;
}

$slots = convertSlotsHour($post->slots);
$params = array(
    ':slots'              => $slots,
    ':campaign_id'        => $post->campaign_id,
    ':start_hour'         => $post->start_hour,
    ':end_hour'           => $post->end_hour,
    ':hour_slice'         => $post->hour_slice,
    ':slot_buffer'        => $post->slot_buffer,
    ':organization_id'    => $DOM->User->GetOrganizationId(),
    ':dealer_salesrep_id' => $post->seller ? $post->seller->dealer_salesrep_id : NULL
);

if($post->is_automated) {
    
    $DOM->Database->Query('
        UPDATE dealer_salesrep
        SET rdv_slots = :slots,
            rdv_slots_start_hour = :start_hour,
            rdv_slots_end_hour = :end_hour,
            rdv_slots_hour_slice = :hour_slice,
            rdv_slots_buffer = :slot_buffer
        WHERE
            dealer_salesrep_id = :dealer_salesrep_id
    ', $params);
    
    foreach($post->unavailabilities as $u) {
        
        if(!empty($u->id)) {
            
            $DOM->Database->Query('
                UPDATE dealer_salesrep_unavailabilities
                SET date_start = :date_start,
                    date_end = :date_end,
                    slots = :slots,
                    is_deleted = :is_deleted
                WHERE
                    dealer_salesrep_unavailability_id = :id
            ', array(
                ':date_start' => $u->date_start,
                ':date_end'   => $u->date_end,
                ':slots'      => convertSlotsBool($u->hours),
                ':id'         => $u->id,
                ':is_deleted' => $u->is_deleted
            ));
        }
        else {
            
            $DOM->Database->Query('
                INSERT INTO dealer_salesrep_unavailabilities(dealer_salesrep_id, date_start, date_end, slots)
                VALUES(:dealer_salesrep_id, :date_start, :date_end, :slots)
            ', array(
                ':date_start'         => $u->date_start,
                ':date_end'           => $u->date_end,
                ':slots'              => convertSlotsBool($u->hours),
                ':dealer_salesrep_id' => $post->seller ? $post->seller->dealer_salesrep_id : NULL
            ));
            
            $result = array(
                'new_unavailability' => array(
                    'date_start' => $u->date_start,
                    'date_end'   => $u->date_end,
                    'id'         => $DOM->Database->LastInsertID()
                )
            );
        }
    }
}
else {
    
    $DOM->Database->Query('
        UPDATE cal_event
        SET rdv_slots = :slots,
            rdv_slots_start_hour = :start_hour,
            rdv_slots_end_hour = :end_hour,
            rdv_slots_hour_slice = :hour_slice,
            rdv_slots_buffer = :slot_buffer
        WHERE
            cal_event_id = :campaign_id
    ', $params);
}

logUserTransaction('UPDATE_SCHEDULE', 'cal_event', $post->campaign_id, json_encode(array(
    'slots'           => $slots,
    'campaign_id'     => $post->campaign_id,
    'start_hour'      => $post->start_hour,
    'end_hour'        => $post->end_hour,
    'hour_slice'      => $post->hour_slice,
    'slot_buffer'     => $post->slot_buffer,
    'organization_id' => $DOM->User->GetOrganizationId()
)));