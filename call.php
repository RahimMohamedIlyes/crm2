<?php

ini_set('session.cookie_lifetime', 3600 * (24 * 7));
ini_set('session.gc_maxlifetime', 3600 * (24 * 7));
session_set_cookie_params(3600 * (24 * 7), '/');
//session_save_path(getcwd().'/tmp');
session_start();

require_once('config.php');
require_once('includes/bootstrap.php');

if(isset($_SESSION['in_training']) && $_SESSION['in_training']) {
    $DOM->Database->SetDatabase(TRAINING_DATABASE_NAME);
}

// Log errors
if(DEBUG_MODE) {
  error_reporting(E_ALL); 
  ini_set('display_errors', '1');
}
 
header('Content-type: text/json');
header('Content-type: application/json');

global $DOM;

// Prepare the variables for the future JSON call
$post = json_decode(file_get_contents("php://input"));
$action = isset($post) ? $post->action : $_GET['action'];
$action_path = '';
$return = array();
$result = '';
$success = TRUE;

try {
  
  // Check if the action has been determined.
  if(empty($action)) {
    
    throw new Exception('No action has been determined.');
  }
  else {
    
    $user = $DOM->User->Get();
    
    // Check if the action PHP script is existing.
    if(!$DOM->User->IsLogged()
    && $action != 'login/try'
    && (!empty($user) && $user->is_active)
    && filter_input(INPUT_GET, 'SECRET_KEY') !== SECRET_KEY) {
      
      // Custom response code for forcing user logout
      http_response_code(600);
      throw new Exception('You do not have the required rights to perform this action.');
    }
    
    // OK, the action has been defined.
    $action_path = DOM_CMS_ROOT.'actions/'.$action.'.php';
  }
  
  // Check if the action PHP script is existing.
  if(!file_exists($action_path)) {
    throw new Exception('This action doesn\'t exists.');
  }
  
  // Initiate the action
  require_once($action_path);
}
catch(Exception $e) {
  
  // Capture the error message
  $success = FALSE;
  $result = $e->getMessage();
}

// Return the message in a JSON format
$return['success'] = $success;
$return['result'] = $result;
$return = json_encode($return);

// Kill the process and print the JSON message
die($return);