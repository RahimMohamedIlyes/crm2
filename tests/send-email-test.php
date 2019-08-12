<?php

/**
 * Author: Danny Coulombe
 * Email: contact@dannycoulombe.com
 * Website: http://dannycoulombe.com
 * Date: June 2th 2014
 */
//session_save_path(getcwd().'/tmp');
session_start();

ini_set('memory_limit', '256M');

require_once('config.php');
require_once('includes/bootstrap.php');

$email = $_GET['email'];
$DOM->Mail->Send(FROM_EMAIL, FROM_NAME, $email, 'TEST DE COURRIEL', 'CONTENU');