<?php

namespace FMT\Twilio;
//header("Content-Type: text/html");

require_once(DOM_CMS_ROOT . 'libraries/twilio-php-master/Twilio/autoload.php');
require_once(DOM_CMS_ROOT . 'libraries/FMT/autoload.php');

use Twilio\Twiml;
use FMT\FMT;
use FMT\Database;
use FMT\Client\Action\Action;

class Inbound {
    protected $dealer_id = null;
    protected $organization_id = null;
    protected $phone = null;
    protected $calledPhone = null;
    protected $redirect_phone = null;
    protected $record_call = null;
    protected $data = [];
    protected $requestData = [];
    protected $db = null;
    
    /**
     * Construct inbound object from $_REQUEST
     */
     public function __construct($request, $db = null) {
         
         if ($db != null) {
             $this->db = $db;
         }
         
         $this->manageRequest($request);
         
         if ($this->phone !== null) {
             $this->search();
         }
     }
     
     /**
      * Prepare query from parameters
      * @param array $request
      */
     private function manageRequest($request) {
         
         $this->requestData = $request;
         
         $this->dealer_id = (isset($request['dealer_id'])) ? $request['dealer_id'] : $this->dealer_id;
         $this->organization_id = (isset($request['organization_id'])) ? $request['organization_id'] : $this->organization_id;
         $this->phone = (isset($request['From'])) ? $request['From'] : $this->phone;
         $this->calledPhone = (isset($request['To'])) ? $request['To'] : $this->calledPhone;
         $this->redirect_phone = (isset($request['redirect'])) ? $request['redirect'] : $this->redirect_phone;
     }
     
     /**
      * Execute FMT\Action\searchByPhone function
      */
     private function search() {
         $this->Actions = new Action(null,$this->db);
         $this->Actions->searchByPhone($this->phone,['dealer_id'=>$this->dealer_id,'organization_id'=>$this->organization_id,'limit'=>10]);
     }
}

$App = new FMT();
$App->DB = new Database(DATABASE_HOST, DATABASE_NAME, DATABASE_USERNAME, DATABASE_PASSWORD);
$App->Inbound = new Inbound($_REQUEST,$App->DB);

$response = new Twiml();

if (isset($_REQUEST['redirect'])) {
    
    $record_params = (isset($_REQUEST['record']) && $_REQUEST['record'] == 1) ? ['record' => 'record-from-answer-dual'] : [];
    
    $response->dial($_REQUEST['redirect'], $record_params);
    $response->hangup();
}

header('Content-type: text/xml');
echo $response;
die();

/** 
* This section actually sends the email. 
*/

/* Authenticate */
//if (!isset($_GET['auth']) || $_GET['auth'] != 'xyz1234') die();

if (isset($_GET['to'])) {
    $to = $_GET['to'];
} else {
    $to = 'philippe.gagnon@adnclients.com';
}

/* Your email address */
$subject = "Message"; 
$message = "You have received a message. Body: ".serialize($_REQUEST); 
$headers = "From: sa@adnclients.com"; // Who should it come from?

//var_dump($to, $subject, $message, $headers);

mail($to, $subject, $message, $headers); 
die();

