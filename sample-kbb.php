<?php

namespace FMT;

/* 
 * To change this license header, choose License Headers in Project Properties.
 * To change this template file, choose Tools | Templates
 * and open the template in the editor.
 */

require_once 'libraries/FMT/autoload.php';

use FMT\FMT;
use FMT\KBB\KBB;
use FMT\KBB\Login\KBBLogin;

$App = new FMT();
$App->KBB = new KBB("MSS Auto","x6QBeN+q");

//header('Content-type: text/xml');
//$App->KBB->Login = new KBBLogin("MSS Auto","x6QBeN+q");
//var_dump($App->KBB->Login->result);
//echo $App->KBB->GetAvailableMethods();
//var_dump($App->KBB->ValidateVIN('1G6AG1RX8G0131700'));
var_dump($App->KBB);
//var_dump($App->KBB,$App->KBB->GetTrimsAndVehicleIdsByYearAndModel('UsedCar','Consumer',17,2016,date('Y-m-d', time()-3*3600)));
//var_dump($App->KBB->GetVehicleConfigurationByVINAndClass('YS3FB49Y091004652','07755'));

//$App->KBB->Value = $App->KBB->GetVehicleValuesByVIN('2GEXG6U38H9600002','12345','07712');

//var_dump($App->KBB);