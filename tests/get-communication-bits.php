<?php

/**
 * Author: Danny Coulombe
 * Email: contact@dannycoulombe.com
 * Website: http://dannycoulombe.com
 */
//session_save_path(getcwd().'/tmp');
session_start();

ini_set('memory_limit', '256M');

require_once('../config.php');
require_once('../includes/bootstrap.php');

for($i = 0; $i < count($communication_keys); $i++) {
    $keys = array_keys($communication_keys);
    $bits = str_repeat('0', count($communication_keys));
    $bits = substr_replace($bits, '1', $i, 1);
    
    echo $keys[$i].' = '.bindec($bits).'<br />';
}