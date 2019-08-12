<?php

require_once(DOM_CMS_ROOT . 'libraries/twilio-php-master/Twilio/autoload.php');

use Twilio\Twiml;

$numberToCall = $_REQUEST['phoneNumber'];
$twilioNumber = TWILIO_NUMBER;
$record = true;

if($_REQUEST['calEventId']) {
    $twilio = $DOM->Database->Query("
        SELECT ts.*, ta.*
        FROM cal_event AS ce
        INNER JOIN twilio_settings AS ts ON ts.id = ce.twilio_settings_id
        INNER JOIN twilio_accounts AS ta ON ta.id = ts.twilio_account_id
        WHERE ce.cal_event_id = :cal_event_id
            AND ts.is_deleted = 0
            AND ta.is_deleted = 0
    ", array(
        ':cal_event_id' => $_REQUEST['calEventId']  
    ));
    
    if($twilio[0]) {
        $twilioNumber = $twilio[0]['twilio_number'];
        $record = $twilio[0]['twilio_record'] == 1 ? true : false;
        $numberToCall = $twilio[0]['twilio_number_prefix'] . $numberToCall;
    }
}

$response = new Twiml();
$dial = $response->dial(['callerId' => $twilioNumber, 'record' => $record]);

if (isset($numberToCall)) {
    $dial->number($numberToCall);
} else {
    $dial->client('support_agent');
}

header('Content-Type: text/xml');
die($response);