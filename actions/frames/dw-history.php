<?php

/* 
 * History from KONDUCTO's DataWarehouse
 * Author: Philippe Gagnon
 * Must be logged in to GA.
 * Must provide client_action_id in request.
 * Returns Full Customer history based on DMS CustomerNumber
 */

/* Expected request:
 * client_action_id: action number in DB, will extract Customer Number
 * system: array -> sales, service, appts
 *          possible values: rnr, serti, cdk, cdkm (manual extract), dv (dealervault)
 */

namespace FMT;

global $DOM;

$user = $DOM->User->Get(); // ensure that the file is called from call.php
if ($user === false) throw new \Exception('Not connected.'); // and that this is a connected user

require_once 'libraries/FMT/autoload.php';
//require_once '../../config.php';

use FMT\FMT;
use FMT\Database;
use FMT\Warehouse\DealerVaultWarehouse;
use FMT\Warehouse\CDKWarehouse;
use FMT\Warehouse\RNRWarehouse;
use FMT\Client\Client;
use FMT\Client\Action\Action;
use FMT\Client\Vehicle\Vehicle;
use FMT\Dealer\Dealer;

/** FOR DEBUGGING PURPOSE */
/*$post = new \stdClass();
$post->client_action_id = $_REQUEST['client_action_id'];
$post->system = $_REQUEST['system'];*/

if (!isset($post->client_action_id) || !is_numeric($post->client_action_id))
    throw new \Exception('No valid action ID specified.');

$action_id = $post->client_action_id;

$App = new FMT();
$App->DB = new Database(DATABASE_HOST, DATABASE_NAME, DATABASE_USERNAME, DATABASE_PASSWORD);
$App->DW = new Database(DATABASE_HOST, DATABASE_NAME, DATABASE_USERNAME, DATABASE_PASSWORD);

$App->Action = new Action($action_id,$App->DB);

if (!isset($App->Action->getData()['client_action_id'])) 
    throw new \Exception('Action ID doesn\'t exist.');
    
$App->Action->Vehicle = new Vehicle($App->Action->getData()['client_vehicule_id'],$App->DB);
$App->Action->Client = new Client($App->Action->getData()['client_id'],$App->DB);
$App->Action->Dealer = new Dealer($App->Action->Client->getData()['dealer_id'],$App->DB);

// prepare get info from vehicle
$vin = $App->Action->Vehicle->getData()['VINVehicule'];
$customerNum = $App->Action->Client->getData()['NumeroClientDMS'];

if (!isset($post->system))
    throw new \Exception('DMS systems not defined.');

// store DMS history in $App->Action->[Sales,Service,Appts]History
foreach ($post->system as $type=>$system) {
    $file = 'actions/frames/dw-history/'.$system.'/'.$type.'-mapping.php';
    
    if (!file_exists($file))
        throw new \Exception('DMS Mapping for system: '.$system.' with type: '.$type.' doesn\'t exists.');
    
    include $file;
}

$result = [
    'sales'=>$App->Action->SalesHistory,
    'services'=>$App->Action->ServiceHistory,
    //'appts'=>$App->Action->ApptsHistory->getData(),
];