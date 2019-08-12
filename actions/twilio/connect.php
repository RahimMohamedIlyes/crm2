<?php

$now = date('Y-m-d H:i:s');
$twilio = $DOM->Database->Query("
    INSERT INTO twilio_calls (id, cal_event_id, client_action_id, call_sid, phone_number, is_deleted, created_at, updated_at) VALUES('', :calEventId, :clientActionId, :callSid, :phoneNumber, 0, :now, :now)
", array(
    ':calEventId' => $post->call->calEventId,
    ':clientActionId' => $post->call->clientActionId,
    ':callSid' => $post->call->callSid,
    ':phoneNumber' => $post->call->phoneNumber,
    ':now' => $now
));