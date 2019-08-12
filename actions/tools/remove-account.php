<?php

$lang = $DOM->User->GetLanguage();
$accounts = $DOM->Database->Query("UPDATE twilio_accounts SET is_deleted = 1 WHERE id = :id", array(
    ':id' => $post->account->id
));

$result = array();