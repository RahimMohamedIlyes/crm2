<?php

require_once(DOM_CMS_ROOT . 'libraries/twilio-php-master/Twilio/autoload.php');

use Twilio\Jwt\ClientToken;

$sid = TWILIO_ACCOUNT_SID;
$authToken = TWILIO_AUTH_TOKEN;
$appSid = TWILIO_APP_SID;

if($post->cal_event_id) {
    $twilio = $DOM->Database->Query("
        SELECT ts.*, ta.*
        FROM cal_event AS ce
        INNER JOIN twilio_settings AS ts ON ts.id = ce.twilio_settings_id
        INNER JOIN twilio_accounts AS ta ON ta.id = ts.twilio_account_id
        WHERE ce.cal_event_id = :cal_event_id
            AND ts.is_deleted = 0
            AND ta.is_deleted = 0
    ", array(
        ':cal_event_id' => $post->cal_event_id    
    ));
    
    if(isset($twilio[0])) {
        $sid = $twilio[0]['twilio_account_sid'];
        $authToken = $twilio[0]['twilio_auth_token'];
        $appSid = $twilio[0]['twilio_app_sid'];
    }
    else {
        $success = false;
        $result = array();
        return;
    }
}

$clientToken = new ClientToken($sid, $authToken);
$clientToken->allowClientOutgoing($appSid);
$token = $clientToken->generateToken();

$result = array(
    'token' => $token
);