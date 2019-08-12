<?php

/* 
 * FMT Valuation from KBB
 * Author: Philippe Gagnon
 * Must be logged in to GA.
 * Must provide client_action_id in request.
 * Returns KBB results and valuation calculation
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
use FMT\Client\Client;
use FMT\Client\Action\Action;
use FMT\Client\Vehicle\Vehicle;
use FMT\Dealer\Dealer;

use FMT\KBB\KBB;
use FMT\KBB\Get\GetVehicleTypicalMileageByVehicleId;

//$post = new \stdClass();
//$post->client_action_id = $_REQUEST['client_action_id'];

if (!isset($post->client_action_id) || !is_numeric($post->client_action_id))
    throw new \Exception('No valid action ID specified.');

$action_id = $post->client_action_id;

$App = new FMT();
$App->DB = new Database(DATABASE_HOST, DATABASE_NAME, DATABASE_USERNAME, DATABASE_PASSWORD);
$App->DW = new Database(DATABASE_HOST, "fmtnet_data_dealer_vault", DATABASE_USERNAME, DATABASE_PASSWORD);
$App->KBB = new KBB("MSS Auto","x6QBeN+q");

if ($App->KBB->Login->isFaulty()) throw new \Exception($App->KBB->Login->GetFaultString());

$App->Action = new Action($action_id,$App->DB);

if (!isset($App->Action->getData()['client_action_id'])) 
    throw new \Exception('Action ID doesn\'t exist.');
    
$App->Action->Vehicle = new Vehicle($App->Action->getData()['client_vehicule_id'],$App->DB);
$App->Action->Client = new Client($App->Action->getData()['client_id'],$App->DB);
$App->Action->Dealer = new Dealer($App->Action->Client->getData()['dealer_id'],$App->DB);

$App->Action->SalesHistory = new DealerVaultWarehouse($App->Action->Client->getData()['dealer_id'], 'sales', $App->DW);
$App->Action->ServiceHistory = new DealerVaultWarehouse($App->Action->Client->getData()['dealer_id'], 'service', $App->DW);

$App->Action->SalesHistory->getFromId($App->Action->Client->getData()['NumeroClientDMS'],'`Customer Number`');
$App->Action->ServiceHistory->getFromId($App->Action->Client->getData()['NumeroClientDMS'],'`Customer Number`');

// prepare get info from vehicle
$vin = $App->Action->Vehicle->getData()['VINVehicule'];
$make = $App->Action->Vehicle->getData()['MarqueVehicule'];
$model = $App->Action->Vehicle->getData()['ModeleVehicule'];
$year = $App->Action->Vehicle->getData()['AnneeVehicule'];
$mileage = $App->Action->Vehicle->getData()['KilometrageActuelVehicule'];
$zipcode = $App->Action->Dealer->getData()['dealer_zip'];
$creation_time = new \DateTime($App->Action->getData()['time']);
$VersionDate = $creation_time->format('Y-m-d');
$VehicleClass = "UsedCar";
$ApplicationCategory = "Consumer";

$VehicleCondition = isset($post->condition) ? $post->condition : 'Fair';

$lastsale = [];
foreach ($App->Action->SalesHistory->getData() as $Sale) {
    if ($Sale['VIN'] === $vin) {
        $lastsale = (isset($lastsale['Finalized Date']) && strtotime($lastsale['Finalized Date']) > strtotime($Sale['Finalized Date'])) ? $lastsale : $Sale;
    }
}
if ($lastsale !== []) {
    $lastsale = [
        'FinalizedDate'=>$lastsale['Finalized Date'],
        'DealType'=>$lastsale['Deal Type']
        ];
}
$lastservice = [];
foreach ($App->Action->ServiceHistory->getData() as $Service) {
    if ($Service['VIN'] === $vin) {
        $lastservice = (isset($lastservice['Mileage Out']) && $lastservice['Mileage Out'] > $Service['Mileage Out']) ? $lastservice : $Service;
    }
}
if ($lastservice !== []) {
    $lastservice = [
            'MileageOut'=>$lastservice['Mileage Out'],
        ];
    $mileage = $lastservice['MileageOut'];
}

if (isset($post->mileage) && is_numeric($post->mileage) && $post->mileage > 0)
        $mileage = $post->mileage;

// Step 1: Validate VIN
$App->KBB->ValidateVIN($vin);
if ($App->KBB->isFaulty()) throw new \Exception ($App->KBB->getFaultString());
if ($App->KBB->getResult()['ValidateVINResult'] !== 'V') 
    throw new \Exception('VIN is invalid.');

// Step 2: try to get Configuration from VIN
$App->KBB->GetVehicleConfigurationByVINAndClass($vin,$zipcode,$VersionDate,$VehicleClass);
if ($App->KBB->isFaulty()) throw new \Exception ($App->KBB->getFaultString());
$VehicleConfiguration = $App->KBB->getResult()['GetVehicleConfigurationByVINAndClassResult'];

// if no mileage in file, use default mileage
if ($mileage === null) {
    $VehicleId = $App->KBB->getResult()['GetVehicleConfigurationByVINAndClassResult']['VehicleConfiguration']['Id'];
    $App->KBB->GetVehicleTypicalMileageByVehicleId = new GetVehicleTypicalMileageByVehicleId($App->KBB->GetAPIkey(),$VehicleId, $VersionDate);
    if ($App->KBB->GetVehicleTypicalMileageByVehicleId->isFaulty()) throw new \Exception ('['.$App->KBB->GetVehicleTypicalMileageByVehicleId->getAction().'] '.$App->KBB->GetVehicleTypicalMileageByVehicleId->getFaultString());
    
    $mileage = $App->KBB->GetVehicleTypicalMileageByVehicleId->getResult()['GetVehicleTypicalMileageByVehicleIdResult'];
}

if (isset($VehicleConfiguration['VehicleConfiguration']['Mileage'])) {
    $VehicleConfiguration['VehicleConfiguration']['Mileage'] = $mileage;
}

// checks if we have a configuration
if (isset($VehicleConfiguration['VehicleConfiguration']['Id']) && $VehicleConfiguration['VehicleConfiguration']['Id'] != '0') goto GetValueByConfig;

// Step 3 (optionnal): if configuration not found, find it by year and model
throw new \Exception ('No configuration found from VIN.');


GetValueByConfig:
//header("Content-type: text/xml");echo $App->KBB->getRawResult();die();
$App->KBB->GetVehicleValuesByVehicleConfiguration($VehicleConfiguration,$ApplicationCategory,$VehicleCondition,$zipcode,$VersionDate);
if ($App->KBB->isFaulty()) throw new \Exception ($App->KBB->getFaultString());


$result = [
    'VehicleConfiguration'=>$VehicleConfiguration,
    'ApplicationCategory'=>$ApplicationCategory,
    'LastSaleInfo'=>$lastsale,
    'LastServiceInfo'=>$lastservice,
    'VehicleCondition'=>$VehicleCondition,
    'ZipCode'=>$zipcode,
    'VersionDate'=>$VersionDate,
    'Valuation'=>$App->KBB->getResult()
];