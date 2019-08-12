<?php

$lang = $DOM->User->GetLanguage();
$accounts = $DOM->Database->Query("UPDATE twilio_settings SET is_deleted = 1 WHERE id = :id", array(
    ':id' => $post->settings->id
));

$result = array();