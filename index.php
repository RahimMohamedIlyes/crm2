<?php

/**
 * Author: Danny Coulombe
 * Email: contact@dannycoulombe.com
 * Website: http://dannycoulombe.com
 * Date: June 2th 2014
 */
ini_set('session.cookie_lifetime', 3600 * (24 * 7));
ini_set('session.gc_maxlifetime', 3600 * (24 * 7));
session_set_cookie_params(3600 * (24 * 7), '/');
session_start();

ini_set('memory_limit', '256M');

require_once('config.php');
require_once('includes/bootstrap.php');

// If a disconnection cookie is set
if(isset($_GET['disconnect'])) {
    $DOM->User->Disconnect();
}

// Initialize the system
$DOM->Handle404();
$DOM->User->TryToConnect();

     
// Render the theme
$DOM->Theme->Load('main');
$DOM->Theme->Render();