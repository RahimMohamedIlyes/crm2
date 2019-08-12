<?php

$user = $DOM->User->Get();
if($user->is_admin) {
    $DOM->Database->Query("INSERT INTO allowed_ips(allow_ip, notes) VALUES(:ip, :notes)", array(
        ':ip' => getUserIp(),
        ':notes' => 'ADDED BY '.$user->username.' ('.$user->id.')'
    ));
}