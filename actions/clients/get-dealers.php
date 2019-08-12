<?php

$result_users = $DOM->Database->Query("SELECT dealer_id, dealer_storename FROM dealer", array());
$dealers = array();
   
    for ($x = 0; $x < count($result_users); $x++) {

        $item = new stdClass();
        $item->dealer_id         =$result_users[$x]['dealer_id'];
        $item->dealer_storename  =$result_users[$x]['dealer_storename'];
        array_push($dealers,$item);
    } 

$result = array(
    'dealers' => $dealers
);  