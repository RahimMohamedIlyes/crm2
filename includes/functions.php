<?php

$final_status = array('pi', 'pi-npv', 'pi-tl', 'pi-td', 'pi-i', 'pi-a', 'mec', 'nr', 'rdc', 'd', 'rdv', 'rdv_he', 'ap', 'ap-cc', 'ap-ac', 'ap-ae', 'ap-p', 'ap-a');

$status = array(
    'pl'         => 'Pas là',
    'pd'         => 'Pas disponible',
    'pdr'        => 'Pas de réponse',
    'bf'         => 'Bureau fermé',
    'lo'         => 'Ligne occupée',
    'pi'         => 'Pas intéressé',
    'pi-npv'     => 'PI - N’a plus le véhicule',
    'pi-tl'      => 'PI - Demeure trop loin',
    'pi-td'      => 'PI - Trop dispendieux',
    'pi-i'       => 'PI - Insatisfait',
    'pi-a'       => 'PI - Autre',
    'mec'        => 'MEC - Mis en contact',
    'nr'         => 'Non-rejoint',
    'rdc'        => 'RDC - Refus de communication',
    'd'          => 'Décédé',
    'rdv'        => 'Rendez-vous',
    'rdv_he'     => 'Rendez-vous hors événement',
    'confirmed'  => 'Rendez-vous confirmé',
    'cancelled'  => 'Rendez-vous annulé',
    'invalid'    => 'Numéro invalide',
    'bv'         => 'Boite vocale',
    'ap'         => 'Action déjà prise',
    'ap-cc'      => 'ADP - Ce concessionnaire',
    'ap-ac'      => 'ADP - Autre concessionnaire',
    'ap-ae'      => 'ADP - Autre entreprise',
    'ap-p'       => 'ADP - Particulier',
    'ap-a'       => 'ADP - Autre',
    'ar'         => 'Appel reporté',
    'empty'      => 'Vierge',
    'has_status' => 'Actif'
);

$communication_keys = array(
    'phone1_long_distance' => FALSE, #18
    'phone1_valid'         => FALSE, #17
    'phone1_invalid'       => FALSE, #16 / 65536
    'phone1_do_not_call'   => FALSE, #15 / 32768
    'phone2_long_distance' => FALSE, #14
    'phone2_valid'         => FALSE, #13
    'phone2_invalid'       => FALSE, #12 / 4096
    'phone2_do_not_call'   => FALSE, #11 / 2048
    'phone3_long_distance' => FALSE, #10
    'phone3_valid'         => FALSE, #9
    'phone3_invalid'       => FALSE, #8 / 256
    'phone3_do_not_call'   => FALSE, #7 / 128
    'email_valid'          => FALSE, #6
    'email_invalid'        => FALSE, #5
    'email_do_not_contact' => FALSE, #4
    'consent_email'        => TRUE,  #3
    'consent_phone'        => TRUE,  #2
    'consent_postal'       => TRUE,  #1
    'consent_sms'          => TRUE   #0
);

$permissions_keys = array(
    'search_clients',
    'export_lists',
    'confirm_meetings'
);

function getGitCommit() {
    
    $hash = '';
    $count = 0;
    
    exec('git log -1', $log);
    exec('git log --oneline | wc -l', $count);
    
    if(count($count) > 0) {
        $count = (int) $count[0];
    }
    
    if(count($log) > 0) {
        $infos = explode(' ', $log[0]);
        if(count($infos) > 0) {
            $hash = $infos[1];
        }
    }
    
    return array(
        'hash' => $hash,
        'count' => $count
    );
}

/**
 * Define a function that slug a given string.
 * 
 * @param {string} str: The string to slug.
 * @param {string} delimited: The delimiter that replace all illegal
 *                            characters. 
 */
function slug($str, $delimiter = '-') {

  $clean = iconv('UTF-8', 'ASCII//TRANSLIT', $str);
  $clean = preg_replace("/[^.a-zA-Z0-9\/_|+ -]/", '', $clean);
  $clean = strtolower(trim($clean, '-'));
  $clean = preg_replace("/[\/|+ ]+/", $delimiter, $clean);

  return $clean;
}

/**
 * Load a template.
 * 
 * @param {string} $name: The template unique name.
 */
function load_template($name) {
  
    global $DOM;

    // Retrieve the template path
    $path = DOM_CMS_ROOT.'templates/'.$name.'.tpl.php';

    // Set the variables
    $vars = $DOM->Variable->Get();
    if(!is_array($vars)) {
        $vars = array();
    }
    if(!empty($params['vars']) && is_array($params['vars'])) {
        $vars = array_merge($vars, $params['vars']);
    } 

    // Load the given path
    ob_start();
    include($path);
    $html = ob_get_contents();
    ob_end_clean();

    // Return the output
    return $html;
}

function is_external_link($url) {
  
    return (substr($url, 0, 1) != '/' || substr($url, 0, 2) == '//');
}

function get_campaign_infos($campaign_id) {
    
    global $DOM;

    $campaign = $DOM->Database->Query('
    SELECT
        d.dealer_storename AS name,
        DATE(ce.cal_datestart) AS date_start,
        DATE(ce.cal_dateend) AS date_end
    FROM cal_event AS ce
        INNER JOIN dealer AS d ON d.dealer_id = ce.dealer_id
        WHERE ce.cal_event_id = :cal_event_id
            AND ce.organization_id = :organization_id
        LIMIT 1
    ', array(
        ':cal_event_id' => $campaign_id,
        ':organization_id' => $DOM->User->GetOrganizationId()
    ));

    return $campaign[0];
}

function get_client_type_from_code($code) {
    
    $multiplier = 0;
    if(substr($code, 0, 1) == 'l') {$multiplier = 1;}
    else if(substr($code, 0, 1) == 'f') {$multiplier = 2;}
    else if(substr($code, 0, 1) == 's') {$multiplier = 3;}
    else if(substr($code, 0, 1) == 'c') {$multiplier = 4;}
    else if(substr($code, 0, 1) == 'm') {$multiplier = 5;}

    return ($multiplier * substr($code, 1, 1));
}

function ReadPermissions($bits) {
    
    global $permissions_keys;
    
    $permissions = array();
    foreach($permissions_keys as $k => $v) {
        SetAgentPermission($bits, $k, $v, $permissions);
    }
    
    return $permissions;
}

function GetPermissionsBits($permissions) {
    
    global $permissions_keys;
    
    $bits = '';
    foreach($permissions_keys as $k => $v) {
        $bits .= GetPermissionBit($v, $permissions);
    }
    return $bits;
}

function GetPermissionBit($name, $permissions) {
    
    if(is_array($permissions)) {
        if(isset($permissions[$name]) && $permissions[$name]) {
            return '1';
        }
        else {
            return '0';
        }
    }
    else {
        if(isset($permissions->{$name}) && $permissions->{$name}) {
            return '1';
        }
        else {
            return '0';
        }
    }
}

function SetAgentPermission($bits, $pos, $name, &$permissions) {

    if(substr($bits, $pos, 1) !== FALSE && substr($bits, $pos, 1)) {
        $permissions[$name] = TRUE;
    }
    else {
        $permissions[$name] = FALSE;
    }
}

function cleanCommunicationBits($i) {
    
    if($i === NULL) {
        $tmp = ReadCommunicationBits($i, FALSE);
        $tmp = ParseToCommunicationBits($tmp);
        $tmp = ReadCommunicationBits($tmp);
        $i = ParseToCommunicationBits($tmp);
    }
    
    return $i;
}

function ReadCommunicationBits($i, $clean = TRUE, $default = TRUE) {
    
    if($clean) {
        $i = cleanCommunicationBits($i);
    }
    
    global $communication_keys;
    $bits = decbin($i);
    
    if($i === NULL) {
        $bits = '';
    }
    
    $result = array();
    $keys = array_keys($communication_keys);
    for($y = 0; $y < count($communication_keys); $y++) {
        
        if(strlen($bits) >= ($y + 1)) {
            $o = substr($bits, -($y + 1), 1);
        }
        else {
            $o = NULL;
        }
        
        $key = $keys[count($communication_keys) - $y - 1];
        
        if($o === '1') {
            $result[$key] = TRUE;
        }
        else if($o === '0') {
            $result[$key] = FALSE;
        }
        else {
            $result[$key] = $default ? $communication_keys[$key] : FALSE;
        }
    }
    
    return $result;
}

function ParseToCommunicationBits($keys) {
    
    global $communication_keys;
    $result = '';
    foreach($communication_keys as $key => $value) {
        if(is_array($keys)) {
            $result .= ($keys[$key] === 1 || $keys[$key] === '1' || $keys[$key] === TRUE) ? '1' : '0';
        }
        else {
            $result .= ($keys->{$key} === 1 || $keys->{$key} === '1' || $keys->{$key} === TRUE) ? '1' : '0';
        }
    }
    
    return bindec($result);
}

/**
 * Create all required directories for the given path.
 *
 * @param {string} $path: The path to create.
 */
function mkdir_recursive($path) {

    // Divide the path by its slashes
    $blocks = explode(DIR_SEP, $path);
    $block_path = '';

    // Browse each block
    foreach($blocks as $block) {

        // Skip if block empty
        if(trim($block) == '') {continue;}

        // Windows starts with a letter + :, not a "/"
        if(!strpos($block, ':')) {
            $block_path .= DIR_SEP.$block;

            // If the directory doesn't exists, create it
            if(!file_exists($block_path)) {
                mkdir($block_path);
            }
        }
        else {
            $block_path .= $block;
        }
    }
}

function validPhone($number) {
    return strlen($number) >= 7;
}

function formatPhone($number, $int = FALSE) {
    
    return ($int ? '1 ' : '').'('.substr($number, 0, 3).') '.substr($number, 3, 3).'-'.substr($number, 6, 4);
}

function getAllStatus() {
    global $status;
    return $status;
}
function escapeJsonString($value) { # list from www.json.org: (\b backspace, \f formfeed)
    $escapers = array("\\", "\"", "\n", "\r", "\t", "\x08", "\x0c", "'");
    $replacements = array("\\\\", "\\\"", "\\n", "\\r", "\\t", "\\f", "\\b", "’");
    $result = str_replace($escapers, $replacements, $value);
    return $result;
}

$labels_loaded = FALSE;
$labels = array(
    'en' => array(),
    'fr' => array()
);
function getAllLabels() {
    
    global $DOM, $labels, $labels_loaded;
    
    if($labels_loaded) {return $labels;}
    
    $tmp = $DOM->Database->Query("SELECT * FROM labels");

    foreach($tmp as $v) {
        $labels['en'][$v['name']] = escapeJsonString($v['lang_en']);
        $labels['fr'][$v['name']] = escapeJsonString($v['lang_fr']);
    }
    
    $labels_loaded = TRUE;
    
    return $labels;
}

function t($str, $attrs = array(), $lang = NULL) {
    
    global $DOM, $labels, $labels_loaded;
    
    if(empty($lang)) {
        $lang = $DOM->User->GetLanguage();
    }
    
    $label = $str;
    if(!$labels_loaded) {
        $labels = getAllLabels();
    }
    
    if(isset($labels[$lang][$str])) {
        $label = $labels[$lang][$str];
    }
    foreach($attrs as $k => $v) {
        $label = str_replace($k, $v, $label);
    }
    
    return $label;
}

function getStatusName($key) {
    global $status;
    
    if(isset($status[$key])) {
        return $status[$key];
    }
    
    return;
}

function getFinalStatusName($list_status) {
    
    global $final_status;
    
    $split_status = explode(',', $list_status);
    foreach($split_status as $s) {
        if(isFinalStatus($s)) {
            return getStatusName($s);
        }
    }
    
    return getStatusName($list_status);
}

function hasStatus($key) {
    global $status;
    $check_status = $status;
    
    foreach($check_status as $k => $s) {
        if($k === $key) {
            return TRUE;
        }
    }
    
    return FALSE;
}

function isFinalStatus($key) {
    global $final_status;
    return in_array($key, $final_status);
}


function canGoNext($s1, $s2, $s3, $dnc1, $dnc2, $dnc3) {
    
    global $status;
    $valid_status = $status;
    unset($valid_status['invalid']);
    
    return (isset($valid_status[$s1])
            || isset($valid_status[$s2])
            || isset($valid_status[$s3])
            )
        || (
            ($s1 === 'invalid' || $dnc1)
            && ($s2 === 'invalid' || $dnc2)
            && ($s3 === 'invalid' || $dnc3)
        );
}

function isPostponing($client) {
    
    return (
                $client->status_phone_1 === 'ar'
                || $client->status_phone_2 === 'ar'
                || $client->status_phone_3 === 'ar'
            );
}

function curl_download($Url){
 
    // is cURL installed yet?
    if (!function_exists('curl_init')){
        die('Sorry cURL is not installed!');
    }
 
    // OK cool - then let's create a new cURL resource handle
    $ch = curl_init();
 
    // Now set some options (most are optional)
 
    // Set URL to download
    curl_setopt($ch, CURLOPT_URL, $Url);
 
    // Set a referer
    curl_setopt($ch, CURLOPT_REFERER, "http://www.example.org/yay.htm");
 
    // User agent
    curl_setopt($ch, CURLOPT_USERAGENT, "MozillaXYZ/1.0");
 
    // Include header in result? (0 = yes, 1 = no)
    curl_setopt($ch, CURLOPT_HEADER, 0);
 
    // Should cURL return or print out the data? (true = return, false = print)
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
 
    // Timeout in seconds
    curl_setopt($ch, CURLOPT_TIMEOUT, 10);
 
    // Download the given URL, and return output
    $output = curl_exec($ch);
 
    // Close the cURL resource, and free system resources
    curl_close($ch);
 
    return $output;
}

function getAllConfigs($lang = 'fr') {
    
    global $DOM;
    
    $configs = array();
    $result = $DOM->Database->Query('
        SELECT
            ga_config_id AS id,
            ga_config_type AS type,
            ga_config_name AS name,
            ga_config_title AS title,
            ga_config_value_fr AS value_fr,
            ga_config_value_en AS value_en,
            ga_config_value_'.$lang.' AS value
        FROM ga_configs
        WHERE organization_id = :organization_id
    ', array(
        ':organization_id' => $DOM->User->GetOrganizationId()
    ));
    
    foreach($result as $config) {
        $configs[$config['name']] = $config['value'];
    }
    
    return $configs;
}

function getUserIp() {
    
    if(!empty($_SERVER['HTTP_CLIENT_IP'])) {
        return $_SERVER['HTTP_CLIENT_IP'];
    }
    elseif(!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
        return $_SERVER['HTTP_X_FORWARDED_FOR'];
    }
    else {
        return $_SERVER['REMOTE_ADDR'];
    }
}

function logUserTransaction($type, $assoc_name, $assoc_id, $value, $agent_id = NULL) {
    
    global $DOM;
    
    $now = date('Y-m-d H:i:s');
    $computer_ip = getUserIp();
    
    $DOM->Database->Query("
        INSERT INTO logs(agent_id, log_type, log_assoc_name, log_assoc_id, log_value, created_at, computer_ip, organization_id, environment)
        VALUES(:agent_id, :type, :assoc_name, :assoc_id, :value, :now, :computer_ip, :organization_id, :environment)
    ", array(
        ':agent_id'    => !empty($agent_id) ? $agent_id : $DOM->User->GetId(),
        ':type'        => $type,
        ':assoc_name'  => $assoc_name,
        ':assoc_id'    => $assoc_id,
        ':value'       => $value,
        ':now'         => $now,
        ':computer_ip' => $computer_ip,
        ':organization_id' => $DOM->User->GetOrganizationId(),
        ':environment'     => getFirstSubDomain()
    ));
}

function getFirstSubDomain() {
    
    $split = explode('.', $_SERVER['SERVER_NAME']);
    return $split[0];
}

function getMySQLHasStatusQuery($prefix = '', $not = FALSE) {
    
    global $status;
    
    $query = '';
    $orAnd = $not ? 'AND' : 'OR';
    $mustNot = $not ? 'NOT ' : '';
    $list = '';
    foreach($status as $k => $s) {
        $list .= "'".$k."'".',';
    }
    $list = substr($list, 0, -1);
    
    $query .= '('.$prefix."status_phone_1 ".$mustNot."IN(".$list.")".($not ? ' AND status_phone_1 IS NOT NULL' : '').") ".$orAnd." ";
    $query .= '('.$prefix."status_phone_2 ".$mustNot."IN(".$list.")".($not ? ' AND status_phone_2 IS NOT NULL' : '').") ".$orAnd." ";
    $query .= '('.$prefix."status_phone_3 ".$mustNot."IN(".$list.")".($not ? ' AND status_phone_3 IS NOT NULL' : '').")";
    
    return $query;
}

function getMySQLFinalStatusQuery($prefix = '', $not = FALSE) {
    
    global $final_status;
    
    $query = '';
    $orAnd = $not ? 'AND' : 'OR';
    $mustNot = $not ? 'NOT ' : '';
    $list = '';
    foreach($final_status as $f) {
        $list .= "'".$f."'".',';
    }
    $list = substr($list, 0, -1);
    
    $query .= '('.$prefix."status_phone_1 ".$mustNot."IN(".$list.")".($not ? ' OR status_phone_1 IS NULL' : '').") ".$orAnd." ";
    $query .= '('.$prefix."status_phone_2 ".$mustNot."IN(".$list.")".($not ? ' OR status_phone_2 IS NULL' : '').") ".$orAnd." ";
    $query .= '('.$prefix."status_phone_3 ".$mustNot."IN(".$list.")".($not ? ' OR status_phone_3 IS NULL' : '').")";
    
    return $query;
}

function getMySQLFinalStatusList() {
    
    global $final_status;
    
    $list = '';
    foreach($final_status as $f) {
        $list .= "'".$f."'".',';
    }
    return substr($list, 0, -1);
}

function getMySQLCallingFinalStatus($prefix = '', $not = FALSE) {
    
    global $final_status;
    
    $query = '';
    $orAnd = $not ? 'AND' : 'OR';
    $mustNot = $not ? 'NOT ' : '';
    $list = '';
    foreach($final_status as $f) {
        $list .= "'".$f."'".',';
    }
    $list = substr($list, 0, -1);
    
    $query .= '('.$prefix."status ".$mustNot."IN(".$list.")".($not ? ' OR '.$prefix.'status IS NULL' : '').")";
    
    return $query;
}

function quickTranslit($str) {
    
    return strtr(utf8_decode($str), 
        utf8_decode(
        'ŠŒŽšœžŸ¥µÀÁÂÃÄÅÆÇÈÉÊËÌÍÎÏÐÑÒÓÔÕÖØÙÚÛÜÝßàáâãäåæçèéêëìíîïðñòóôõöøùúûüýÿ'),
        'SOZsozYYuAAAAAAACEEEEIIIIDNOOOOOOUUUUYsaaaaaaaceeeeiiiionoooooouuuuyy');
}

function startsWith($haystack, $needle) {
    // search backwards starting from haystack length characters from the end
    return $needle === "" || strrpos($haystack, $needle, -strlen($haystack)) !== FALSE;
}
function endsWith($haystack, $needle) {
    // search forward starting from end minus needle length characters
    return $needle === "" || strpos($haystack, $needle, strlen($haystack) - strlen($needle)) !== FALSE;
}

/**
 * Give the webpath of a full path.
 * 
 * @return {string} $path: The filepath of the file (if possible).
 */
function getWebpath($path) {
  
    if(DOM_CMS_ROOT == '') {return $path;}
    
    $pos = strpos($path, DOM_CMS_ROOT);
    
    if($pos === 0) {
        return substr($path, strlen(DOM_CMS_ROOT));
    }
    
    return $path;
}

/**
 * Give the filename of a full path.
 * 
 * @return {string} The filename of the file (if possible).
 */
function getFilename($path) {
  
    // Try to retrieve the last slash
    $filename = $path;
    $last_slash_pos = strrpos($path, '/');
    
    // If a slash has been found
    if($last_slash_pos !== FALSE) {
        $filename = substr($path, $last_slash_pos + 1);
    }
    
    // Return the filename
    return $filename;
}

function toCamelCase($string, $char = '_', $capitalizeFirstCharacter = false) 
{

    $str = str_replace(' ', '', ucwords(str_replace($char, ' ', $string)));

    if (!$capitalizeFirstCharacter) {
        $str[0] = strtolower($str[0]);
    }

    return $str;
}

/*ibm*/

function updateCommunicationMode($client_comm_mode, $client_id, $dealer_id, $cal_event_id, $service_fmt){
global $DOM;

              

       $client_comm = '';
       $result = "";
       
          
       
               $stmt = 'SELECT * FROM client_mode_comm where client_id=:client_id and dealer_id=:dealer_id and cal_event_id=:cal_event_id';
               $client_comm = $DOM->Database->query($stmt, array(':client_id'=>$client_id, ':dealer_id'=> $dealer_id, ':cal_event_id' => $cal_event_id));

               //print_r($client_comm); die();



       // si le client existe dans client_mode_comm
       if ($client_comm){
           //file_put_contents("alert.txt", $client_comm_mode, FILE_APPEND);
          try {
                   $stmt = 'UPDATE  client_mode_comm
                           SET id_mode_communication=:id_mode_communication ,id_service_fmt=:id_service_fmt
                           where client_id=:client_id
                           and dealer_id=:dealer_id
                           and cal_event_id=:cal_event_id';
                $DOM->Database->query($stmt, array(':id_mode_communication'=>$client_comm_mode, ':client_id'=>$client_id, ':dealer_id'=> $dealer_id, ':cal_event_id' => $cal_event_id, ':id_service_fmt' => $service_fmt));



           } catch (Exception $e) {
                //echo $e;
           }
       }
       else{ // si le client n'existe pas dans client_mode_comm
           try {
                   $stmt = 'INSERT INTO client_mode_comm SET id_mode_communication=:id_mode_communication, client_id=:client_id, dealer_id=:dealer_id, creation_time=NOW(), cal_event_id=:cal_event_id, id_service_fmt=:id_service_fmt';
                $DOM->Database->query($stmt, array(':id_mode_communication'=>$client_comm_mode, ':client_id'=>$client_id, ':dealer_id'=> $dealer_id, ':cal_event_id' => $cal_event_id, ':id_service_fmt' => $service_fmt));



           } catch (Exception $e) {
                //echo $e;
           } 
       }


}

function updateCommunicationMode_cell($client_id, $phone_type){
global $DOM;

       $client_comm = '';
       $result = "";
       
          
       
               $stmt = 'SELECT * FROM phone_type where client_id=:client_id';
               $client_comm = $DOM->Database->query($stmt, array(':client_id'=>$client_id));

               //print_r($client_comm); die();



       // si le client existe dans client_mode_comm
       if ($client_comm){
           //file_put_contents("alert.txt", $client_comm_mode, FILE_APPEND);
          try {
                   $stmt = 'UPDATE  phone_type
                           SET phone_type=:phone_type 
                           where client_id=:client_id';
                $DOM->Database->query($stmt, array(':phone_type'=>$phone_type, ':client_id'=>$client_id));



           } catch (Exception $e) {
                //echo $e;
           }
       }
       else{ // si le client n'existe pas dans client_mode_comm
           try {
                   $stmt = 'INSERT INTO phone_type SET  client_id=:client_id, phone_type=:phone_type';
                $DOM->Database->query($stmt, array(':client_id'=>$client_id, ':phone_type'=>$phone_type));



           } catch (Exception $e) {
                //echo $e;
           }
       }


}

function isModeCommCanged($client_comm_mode, $client_id, $dealer_id, $cal_event_id){

               global $DOM;

               $actualSelected =0;    
                if( $client_comm_mode == 'phone1' )
                    $actualSelected = 1;
                if( $client_comm_mode == 'phone2')
                    $actualSelected = 2;
                if( $client_comm_mode == 'phone3')
                    $actualSelected = 3;
                if( $client_comm_mode == 'sms')
                    $actualSelected = 5;
                if( $client_comm_mode == 'email')
                    $actualSelected = 4; 

               $stmt = 'SELECT * FROM client_mode_comm where client_id=:client_id and dealer_id=:dealer_id and cal_event_id=:cal_event_id';
               $client_comm = $DOM->Database->query($stmt, array(':client_id'=>$client_id, ':dealer_id'=> $dealer_id, ':cal_event_id' => $cal_event_id));

         $changed ='noCanged';      

         $bddSelected =0;

        
    if($client_comm[0]['id_mode_communication'] == 1){
               $phone_type_stmt = 'SELECT phone_type FROM phone_type where client_id=:client_id';
               $phone_type = $DOM->Database->query($phone_type_stmt , array(':client_id'=>$client_id));

              if($phone_type[0]['phone_type'] == 'phone1')
               $bddSelected = 1;
              
              if($phone_type[0]['phone_type'] == 'phone2')
               $bddSelected = 2;
                
              if($phone_type[0]['phone_type'] == 'phone3')
               $bddSelected = 3;      
    }
    else{

        $bddSelected = $client_comm[0]['id_mode_communication'] ;

    }

              
       if ($client_comm){ // si le client existe dans client_mode_comm

        if( $bddSelected != $actualSelected)
        {

        $changed ='Changed';

        }
         
       }
       else{ // si le client n'existe pas dans client_mode_comm
          $changed ='Changed';
       }


       return $changed;


}


function sg_email_rdv($data, $sg_template){

if ($data['dealer_id'] == "1"){
 $dealerEmailFrom = "rappel@" . $data['dealer_url'] . ".ca"; //localhost
}else{
 $dealerEmailFrom = explode(".", $data['dealer_url'])[0] . "@" . explode(".", $data['dealer_url'])[1] . ".ca"; //vrai site
}
 try{
 $curl = curl_init();

 curl_setopt_array($curl, array(
   CURLOPT_URL => "https://api.sendgrid.com/v3/mail/send",
   CURLOPT_RETURNTRANSFER => true,
   CURLOPT_ENCODING => "",
   CURLOPT_MAXREDIRS => 10,
   CURLOPT_TIMEOUT => 30,
   CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
   CURLOPT_CUSTOMREQUEST => "POST",
   CURLOPT_POSTFIELDS =>

 '{
   "personalizations": [
     {
       "to": [
         {
           "email": "' . htmlspecialchars($data['courriel']) . '",
           "name": "'. htmlspecialchars($data['client_name_first']) . ' ' . htmlspecialchars($data['client_name_last']) .'"
         }
       ],
       "dynamic_template_data": {
         "var_client_name_first":"'. htmlspecialchars($data['client_name_first']) . '",
         "var_client_name_last":"'. htmlspecialchars($data['client_name_last']) . '",
         "var_access_code_seed":"'. $data['access_code_seed'] . '",
         "var_rdv_date":"'. $data['rdv_date'] . '",
         "var_rdv_time":"'. $data['rdv_time'] . '",
         "var_dealer_storename":"'. htmlspecialchars($data['dealer_storename']) . '",
         "var_dealer_url":"'. $data['dealer_url'] . '",
         "var_dealer_id":"'. $data['dealer_id'] . '",
         "var_unsubscribe_url":"http://' . $data['dealer_url'] . '/wp-content/plugins/contactmodal/sg_unsubscribe.php?a=' . $data['access_code_seed'] . '&d=' . $data['dealer_id'] . '&lang=' . $data['lang_email'] . '",
         "var_img_src":"' . 'http://mkt.adnclients.com/img/'. $data['dealer_id'] .'/logo_'. $data['dealer_id'] .'.png",
         "var_reservation_url":"http://' . $data['dealer_url'] . '/wp-content/plugins/contactmodal/reservation.php?a=' . $data['access_code_seed'] . '"
         "var_dealer_address":"' . htmlspecialchars($data["dealer_address"]) . '",
         "var_dealer_city":"' . htmlspecialchars($data["dealer_city"]) . '",
         "var_dealer_province":"' . htmlspecialchars($data["dealer_province"]) . '",
         "var_dealer_zip":"' . $data["dealer_zip"] . '"
       },
     }
   ],
   "from": {
     "email": "'. $dealerEmailFrom .'",
     "name": "'. htmlspecialchars($data['dealer_storename']) .'"
   },
   "template_id": "' . $sg_template . '"
 }',
   CURLOPT_HTTPHEADER => array(
     "authorization: Bearer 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",
     "content-type: application/json"
   ),
 ));

 $response = curl_exec($curl);
 $err = curl_error($curl);

 curl_close($curl);
 }
 catch(Exception $e){ echo $e; }
 if ($err) {
   echo "cURL Error #:" . $err;
 } else {
   echo $response;
 }



}

// Convert a date or timestamp into French.
function dateToFrench($date, $format)
{
   $english_months = array('January', 'February', 'March', 'April', 'May', 'June', 'July', 'August', 'September', 'October', 'November', 'December');
   $french_months = array('janvier', 'février', 'mars', 'avril', 'mai', 'juin', 'juillet', 'août', 'septembre', 'octobre', 'novembre', 'décembre');
   return str_replace($english_months, $french_months, str_replace($english_days, $french_days, date($format, strtotime($date) ) ) );
}

function removeUnsubscribes($email, $dealer_id){

global $DOM;
    
       try {
               $stmt = 'SELECT * FROM unsubscribes where email=:email and dealer_id=:dealer_id';
               $result = $DOM->Database->Query($stmt, array(':dealer_id'=> $dealer_id, ':email' => $email));


       } catch (Exception $e) {
            //echo $e;
       }

       // si le email existe dans unsubscribes
       if ($result){
           //file_put_contents("alert.txt", $client_comm_mode, FILE_APPEND);
          try {
                   $stmt = 'UPDATE unsubscribes
                             SET
                             is_deleted = 1
                             WHERE dealer_id = :dealer_id
                             and email = :email;';

                   $DOM->Database->Query($stmt, array(':dealer_id'=> $dealer_id, ':email'=> $email));



           } catch (Exception $e) {
                //echo $e;
           }
       }

      
}
