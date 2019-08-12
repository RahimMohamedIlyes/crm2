<?php

$event = $DOM->Database->Query("
    UPDATE cal_event SET twilio_settings_id = :twilio_settings_id WHERE cal_event_id = :id
", array(
    ':id' => $post->event->cal_event_id,
    ':twilio_settings_id' => $post->event->twilio_settings_id,
));

$result = array();