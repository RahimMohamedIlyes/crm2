<?php

require_once(DOM_CMS_ROOT . 'libraries/twilio-php-master/Twilio/autoload.php');
    
use Twilio\Rest\Client;

if(empty($post->client_action_id) && !isset($post->list_id)) {
    throw new Exception('LIST_ID_NOT_PROVIDED');
}

$is_viewing_client = !empty($post->client_action_id);
$lock_file = DOM_CMS_ROOT.'tmp/get-client.lock';

if(!$is_viewing_client) {
    for($i = 0; $i <= 25; $i++) {
        if(file_exists($lock_file)) {
            usleep(250000);
            if($i === 25) {unlink($lock_file);}
        }
        else {
            break;
        }
    }
    file_put_contents($lock_file, 'LOCK');
}

$user = $DOM->User->Get();
$lang = strtolower($user->language);
$agent_id = $DOM->User->GetId();
$last_3invalid = NULL;
$tries = 0;
init_get:
    
    // Un problème semble arriver lorsque plusieurs agents sont sur la même fiche
    // et le GA load sans arrêt. Je sousçonne que le goto loop à l'infinie mais
    // je ne sais pas pourquoi... alors après 5 essais, on quite.
    if($tries > 5) {
        throw new Exception('NO_CLIENT_FOUND');
    }

$select_cel_id = '';
$hour = (int) date('H');
$cal_event_list_id = NULL;
$is_auto = (isset($post->list_id) && $post->list_id === 'auto');

$where = '';
$from = '';
$order_by = '';
$having = '';

$select_type = '(CASE WHEN ct.client_type_'.$lang.' IS NOT NULL THEN ct.client_type_'.$lang.' ELSE sf.service_fmt_'.$lang.' END)';
$join_type = 'LEFT JOIN service_fmt AS sf ON sf.id_service_fmt = ce.id_service_fmt';
$join_type .= ' LEFT JOIN client_type AS ct ON ct.client_type = ca.client_type';

if($is_auto) {
    
    $from = 'FROM client_action AS ca';
    $where = 'ca.cal_event_id = :event_id
            AND ce.cal_event_id = :event_id';
    $order_by = 'ca.first_attempt_date ASC';
}
else {
    
    $from = 'FROM cal_event_lists AS cel
        INNER JOIN cal_event_lists_clients AS celc ON celc.cal_event_list_id = cel.cal_event_list_id
        INNER JOIN client_action AS ca ON ca.client_action_id IN (celc.client_action_id) AND FIND_IN_SET(:agent_id, cel.cal_event_list_agents)';
    $where = 'cel.cal_event_list_id = :list_id ';
    $order_by = 'ca.postpone_date DESC';
}

// Have at least one valid number, not completed and not postponed
$where .= 'AND !(
                (ca.CommunicationBits & 128 = 128 OR ca.CommunicationBits & 256 = 256)
                AND (ca.CommunicationBits & 2048 = 2048 OR ca.CommunicationBits & 4096 = 4096)
                AND (ca.CommunicationBits & 32768 = 32768 OR ca.CommunicationBits & 65536 = 65536)
                AND ca.CommunicationBits > 0
                AND ca.CommunicationBits IS NOT NULL
            )
           AND ca.postpone_date IS NULL';

// Is viewing a specific customer
if($is_viewing_client) {
    
    $where = 'ca.client_action_id = :client_action_id';
    $post->list_id = '';
    $user = $DOM->User->Get();
    
    if($user->is_agent
    && !$user->permissions['search_clients']
    && !$post->from_confirm) {
        $where .= ' AND (cch.agent_id = :agent_id)';
    }
    
    $from = 'FROM client_action AS ca';
}
// Selection from list
else {
    
    $having = 'SUM(cch.status IS NOT NULL AND '.getMySQLCallingFinalStatus('cch.').') < 1 AND SUM(cch2.status IS NOT NULL AND '.getMySQLCallingFinalStatus('cch2.').') < 1';
    $post->client_action_id = '';
    $select_cel_id = 'cel.cal_event_list_id';
    
    // Read postponed to evening clients
    if($hour >= EVENING_HOUR) {
        $where .= ' AND (
            (
                (
                    DATE(ca.last_attempt_date) = CURRENT_DATE()
                    AND DATE_FORMAT(ca.last_attempt_date, "%H") < :evening_hour
                )
                OR DATE(ca.last_attempt_date) < CURRENT_DATE()
            )
            OR ca.last_attempt_date IS NULL
        )';
        $order_by .= ($order_by ? ', ' : '').'ca.postpone_evening DESC';
    }
    else {
        $where .= ' AND ca.postpone_evening = 0';
        
        // Not called yet or not called today
        $where .= ' AND (ca.last_attempt_date IS NULL OR DATE(ca.last_attempt_date) < CURRENT_DATE())';
    }
}

// If not viewing the client and not an automatic service
$external_postponed_client = array();
if(!SKIP_POSTPONE && !$is_viewing_client) {
    
    /**
     * **********************************************************
     * THIS INCLUDED FILE CAN ALTER THE PREVIOUS VARIABLES:
     * **********************************************************
     */
    include_once('get.postponed.php');
}

if(!$is_viewing_client && count($external_postponed_client) === 0
   && (!isset($post->list_id) || $post->list_id !== 'auto')) {
    
    $order_by .= ', celc.celcid ASC';
}

// Automated services
if($is_auto) {
    $select_cel_id = '';
}

$sql_keys = array(
    'c.client_id'                                      => 'client_id',
    'ca.client_action_id',
    ':list_id'                                         => 'list_id',
    'ca.NumeroUniqueClientAction'                      => 'client_action_unique_number',
    'cv.client_vehicule_id'                            => 'client_car_id',
    '~ce.cal_event_id'                                 => 'event_id',
    'ce.cal_event_id'                                  => 'cal_event_id',
    'ce.is_automated',
    'ca.NumeroReferenceActivite',
    'a.access_name'                                    => 'name_off_event',
    'c.Age'                                            => 'age',
    'ca.ModeCommunication',
    'ca.last_modification_date',
    'ca.removed_from_validation',
    'ca.access_code_seed',
    'c.client_address'                                 => 'address',
    'c.client_city'                                    => 'city',
    'c.client_contact_hour'                            => 'contact_hour',
    'c.client_language'                                => 'language',
    'c.client_name_first'                              => 'first_name',
    'c.NomEntreprise',
    'c.client_name_last'                               => 'last_name',
    'c.client_phone1'                                  => 'phone1',
    'c.client_phone2'                                  => 'phone2',
    'c.client_phone2_ext'                              => 'phone2_ext',
    'c.client_phone3'                                  => 'phone3',
    'c.client_province'                                => 'province',
    'c.client_zip'                                     => 'zipcode',
    'c.Courriel'                                       => 'email',
    'c.DateNaissance'                                  => 'birthdate',
    'c.Genre'                                          => 'gender',
    'c.NumeroClientDMS',
    'ca.postpone_evening',
    '(CASE WHEN ct.client_type_'.$lang.' IS NOT NULL THEN DATE(ce.cal_datestart) ELSE NULL END)' => 'event_startdate',
    '(CASE WHEN ct.client_type_'.$lang.' IS NOT NULL THEN DATE(ce.cal_dateend) ELSE NULL END)' => 'event_startend',
    'ccom.comments'                                    => 'comments',
    'ca.FutureVehicule'                                => 'car_futur',
    'ca.NumeroClientNicto',
    'a.access_name'                                    => 'event_director_name',
    'ds.dealer_salesrep_id'                            => 'dealer_salesrep_id',
    'calr.personne_resource'                           => 'event_salesrep_name',    
    'd.dealer_id',
    'd.fmt_dealer_number',
    'd.dealer_storename'                               => 'dealer_name',
    'd.dealer_address'                                 => 'dealer_address',
    'd.dealer_city'                                    => 'dealer_city',
    'd.dealer_province'                                => 'dealer_province',
    'd.dealer_zip'                                     => 'dealer_zip',
    'd.dealer_country'                                 => 'dealer_country',
    'd.dealer_phone1'                                  => 'dealer_phone1',
    'd.dealer_fax'                                     => 'dealer_fax',
    'ca.CommunicationBits'                             => 'communication_bits',
    'ca.CommunicationBits_initial'                     => 'communication_bits_initial',
    'ca.postpone_date',
    'ca.status_phone_1',
    'ca.status_phone_2',
    'ca.status_phone_3',
    'ca.phone1_time_start',
    'ca.phone1_time_end',
    'ca.phone2_time_start',
    'ca.phone2_time_end',
    'ca.phone3_time_start',
    'ca.phone3_time_end',
    'cv.MontantVersements'                             => 'car_monthly_payments',
    'cv.TermeFinancementLocation'                      => 'car_terms',
    'DATE(cv.DateFinContratFinancementLocation)'       => 'car_contract_end_date',
    'cv.PossessionVehicule'                            => 'car_owns_it',
    'cv.KilometrageActuelVehicule'                     => 'car_current_km',
    'cv.SatisfaitduVehicule'                           => 'car_is_satisfied',
    'cv.VehiculeRemplacePar'                           => 'car_replaced_by',
    'cv.MarqueVehicule'                                => 'car_brand',
    'cv.ModeleVehicule'                                => 'car_model',
    'cv.AnneeVehicule'                                 => 'car_year',
    'cv.Vendeur'                                       => 'car_seller',
    'cv.VINVehicule'                                   => 'car_vin',
    'ca.completed_by',
    'ca.reserved_agent_id',
    'ca.completed_at',
    'c.PreferenceTelephone'                            => 'telephone_preference',
    'ca.last_attempt_date',
    'ca.organization_id',
    'ce.id_service_fmt',
    'sf.service_fmt_'.$lang                            =>'service_name',
    'd.appointment_url',
    'ce.phone_mask',
    'ce.twilio_settings_id',
    'ts.allow_custom_number',
    'COUNT(cch.client_action_id)'                      => 'total_attempts',
    'NULL'                                             => 'car_road_test',
    'NULL'                                             => 'car_visit_date',
    'MAX(cr2.client_rdv_id)'                           => 'client_rdv_id',
    'cmc.id_mode_communication'                        => 'id_mode_communication',
    'pt.phone_type'                                    => 'phone_type_pref',
    '(SELECT dealer_salesrep_id FROM client_rdv_sellers WHERE client_action_id = ca.client_action_id ORDER BY client_rdv_seller_id DESC LIMIT 1)' => 'selected_seller_id',
);

$sql_keys[$select_type] = 'client_type';
if(!empty($select_cel_id)) {
    array_push($sql_keys, $select_cel_id);
}

// SELECT that puts results into variables
$select_set_variables = '';
foreach($sql_keys as $k => $v) {
    if(!is_string($k)) {
        $k = $v;
    }
    $k = str_replace('~', '', $k);
    $v = str_replace('~', '', $v);
    $name = $v;
    $ccname = $v;
    $dot_pos = strpos($v, '.');
    if($dot_pos !== FALSE && $dot_pos < 4) {
        $ccname = substr($ccname, $dot_pos + 1);
        $name = substr($name, $dot_pos + 1);
    }
    $select_set_variables .= '@'.toCamelCase($ccname).':='.$k.' AS '.$name.',';
}
$select_set_variables = substr($select_set_variables, 0, -1);

// SELECT that gets all variables
$select_get_variables = '';
foreach($sql_keys as $k => $v) {
    if($k == 0) {
        $k = $v;
    }
    $k = str_replace('~', '', $k);
    $v = str_replace('~', '', $v);
    $name = $v;
    $ccname = $v;
    $dot_pos = strpos($name, '.');
    if($dot_pos !== FALSE) {
        $ccname = substr($ccname, $dot_pos + 1);
        $name = substr($name, $dot_pos + 1);
    }
    $select_get_variables .= '@'.toCamelCase($ccname).' AS '.$name.',';
}
$select_get_variables = substr($select_get_variables, 0, -1);

$client = $DOM->Database->Query('
    
    SET autocommit = 0;
    START TRANSACTION;
    
    '.(!$is_viewing_client ? ' INSERT INTO client_cache(client_id) ' : '').'
        SELECT COALESCE(@clientId, -1) FROM (
            SELECT '.$select_set_variables.'
            '.$from.'
            INNER JOIN cal_event AS ce ON ca.cal_event_id = ce.cal_event_id
            LEFT JOIN client_comments AS ccom ON ccom.client_id = ca.client_id AND ccom.cal_event_id = ca.cal_event_id AND (ca.NumeroReferenceActivite = ccom.NumeroReferenceActivite OR ccom.NumeroReferenceActivite = 0)
            LEFT JOIN client_vehicule AS cv ON cv.client_vehicule_id = ca.client_vehicule_id
            '.(!$is_viewing_client ? ' LEFT JOIN client_rdc AS crdc ON crdc.client_id = ca.client_id' : '').'
            INNER JOIN `client` AS c ON c.client_id = ca.client_id
            '.$join_type.'
            INNER JOIN dealer AS d ON d.dealer_id = ce.dealer_id
            '.((!$is_viewing_client && count($external_postponed_client) === 0) ? ' LEFT JOIN client_cache AS cc ON cc.client_id = ca.client_id' : '').'
            LEFT JOIN access AS a ON a.access_id = ce.event_director_id
            LEFT JOIN cal_resource AS calr ON calr.cal_event_id = ce.cal_event_id 
            LEFT JOIN client_rdv AS cr2 ON cr2.client_id = ca.client_id AND cr2.cal_event_id = ca.cal_event_id AND cr2.NumeroReferenceActivite = ca.NumeroReferenceActivite
            '.(!$is_viewing_client ? ' LEFT JOIN client_rdv AS cr ON cr.client_id = ca.client_id AND cr.cal_event_id = ca.cal_event_id AND cr.NumeroReferenceActivite = ca.NumeroReferenceActivite' : '').'
            LEFT JOIN client_calling_history AS cch ON (cch.client_id = ca.client_id AND cch.cal_event_id = ca.cal_event_id AND ce.konducto = 0)
            LEFT JOIN client_calling_history AS cch2 ON (cch2.client_action_id = ca.client_action_id AND ce.konducto = 1)
            LEFT JOIN dealer_salesrep AS ds ON ds.dealer_id = d.dealer_id
            LEFT JOIN twilio_settings AS ts ON ts.id = ce.twilio_settings_id
            LEFT JOIN twilio_accounts AS ta ON ta.id = ts.twilio_account_id
            LEFT JOIN client_mode_comm as cmc ON cmc.client_id = c.client_id
            LEFT JOIN phone_type as pt ON pt.client_id = c.client_id
            WHERE '.$where.' 
                AND ce.organization_id = :organization_id
                '.(!$is_viewing_client && count($external_postponed_client) === 0 ? ' AND ca.skip = 0' : '').'
                '.(!$is_viewing_client && count($external_postponed_client) === 0 ? ' AND (ca.reserved_agent_id = :agent_id OR COALESCE(ca.reserved_agent_id, 0) = 0)' : '').'
                '.(!$is_viewing_client && count($external_postponed_client) === 0 ? ' AND c.was_in_rdc = 0' : '').'
                '.(!$is_viewing_client && count($external_postponed_client) === 0 ? ' AND crdc.client_rdc_id IS NULL' : '').'
                '.(!$is_viewing_client && count($external_postponed_client) === 0 ? ' AND (cc.client_id IS NULL OR ca.reserved_agent_id = :agent_id)' : '').'
                '.(!$is_viewing_client && count($external_postponed_client) === 0 ? ' AND cr.client_rdv_id IS NULL AND ca.ModeCommunication = :mode_communication' : '').'
            GROUP BY cr2.client_id, ca.client_action_id
            '.(!empty($having) ? 'HAVING '.$having : '').'
            '.(!empty($order_by) ? 'ORDER BY ca.reserved_agent_id DESC, '.$order_by : '').'
            LIMIT 1
        ) AS t;
    
    '.(!$is_viewing_client ? ' UPDATE client_action SET reserved_agent_id = :agent_id WHERE client_action_id = @clientActionId;' : '').'

    COMMIT;

    SELECT '.$select_get_variables,
array(
    ':list_id'            => $post->list_id,
    ':event_id'           => isset($post->event_id) ? $post->event_id : NULL,
    ':agent_id'           => $agent_id,
    ':client_action_id'   => $post->client_action_id,
    ':mode_communication' => COMM_MODE_TEL,
    ':evening_hour'       => EVENING_HOUR,
    ':organization_id'    => $DOM->User->GetOrganizationId()
), NULL, TRUE);

if(!$is_viewing_client && file_exists($lock_file)) {
    unlink($lock_file);
}

$client = $client[count($client) - 1];

if((!$is_viewing_client && (count($client) === 0) || $client[0]['client_id'] === NULL)) { 
    throw new Exception('NO_CLIENT_FOUND');
}

// If loaded from "view client", this variable needs to be reset to automatic
// if from an automatic event.
$is_auto = ($client[0]['is_automated'] == 1);

if(!empty($cal_event_list_id)) {
    $client[0]['list_id'] = $cal_event_list_id;
}

// Unset the postponed date
if(!$is_viewing_client) {
    
    $DOM->Database->Query('
        UPDATE client_action
        SET postpone_date = NULL
        WHERE client_action_id = :client_action_id
    ', array(
        ':client_action_id' => $client[0]['client_action_id']
    ));
}

// If an automatic client, get all vouchers
if($is_auto) {
    
    $vouchers = $DOM->Database->Query('
        SELECT
            DATE(bs.bon_service_date) AS `date`,
            svd.service_'.$lang.' AS note
        FROM bon_service AS bs
        INNER JOIN bon_service_code AS bsc ON bsc.bon_service_id = bs.bon_service_id
        INNER JOIN service_dealer AS svd ON svd.code_service_dealer = bsc.code_service_dealer
        WHERE
            bs.client_vehicule_id = :car_id
    ', array(
        ':car_id' => $client[0]['client_car_id']
    ));
    $client[0]['vouchers'] = $vouchers;
}

// If available, retrieve external frames to inject into the document
// that are related to the event
$external_frames = $DOM->Database->Query("
    SELECT result.*
    FROM (
        SELECT cef.external_url, cef.frame_height, cef.title_".$lang." AS title, cef.order_by
        FROM cal_event_frames AS cef
        WHERE cef.cal_event_id = :cal_event_id

        UNION

        SELECT cef.external_url, cef.frame_height, cef.title_".$lang." AS title, cef.order_by
        FROM cal_event AS ce
        INNER JOIN service_fmt AS sf ON sf.id_service_fmt = ce.id_service_fmt
        INNER JOIN cal_event_frames AS cef ON FIND_IN_SET(cef.name, sf.iframe_list)
        WHERE ce.cal_event_id = :cal_event_id
    ) AS result

    ORDER BY result.order_by ASC
", array(
    ':cal_event_id' => $client[0]['cal_event_id']
));

foreach($external_frames as $k => $v) {
    $external_frames[$k]['external_url'] = str_replace("[agent_id]", $agent_id, $external_frames[$k]['external_url']);
    $external_frames[$k]['external_url'] = str_replace("[client_action_id]", $client[0]['client_action_id'], $external_frames[$k]['external_url']);
    $external_frames[$k]['external_url'] = str_replace("[access_code_seed]", $client[0]['access_code_seed'], $external_frames[$k]['external_url']);
    $external_frames[$k]['external_url'] = str_replace("[key]", md5($_SESSION['password'] . date('Ymd')), $external_frames[$k]['external_url']);
    $external_frames[$k]['external_url'] = str_replace("[lang]", $lang, $external_frames[$k]['external_url']);
}

// All questions and answers
$satisfactions = $DOM->Database->Query('
    SELECT
        re.id AS id,
        qe.IdQuestion AS question_id,
        qe.QuestionFr AS question_fr,
        qe.QuestionEn AS question_en,
        qe.Question'.ucfirst($lang).' AS question,
        re.ScoreReponse AS answer,
        re.Comments AS comments
    FROM cal_event_questions AS ceq
    INNER JOIN questions_enquetes AS qe ON qe.IdQuestion = ceq.IdQuestion
    LEFT JOIN resultats_enquetes AS re ON re.IdQuestion = qe.IdQuestion AND (re.NumeroUniqueClientAction = :client_action_unique_number OR re.client_action_id = :client_action_id)
    WHERE ceq.cal_event_id = :cal_event_id
    ORDER BY qe.IdQuestion
', array(
    ':client_action_unique_number' => $client[0]['client_action_unique_number'],
    ':cal_event_id'                => $client[0]['cal_event_id'],
    ':client_action_id'            => $client[0]['client_action_id']
));

// Paser communication bits
$client[0]['communication_bits_initial'] = cleanCommunicationBits($client[0]['communication_bits_initial']);
$client[0]['communication_bits'] = cleanCommunicationBits($client[0]['communication_bits']);
$communications = ReadCommunicationBits($client[0]['communication_bits']);
$communications_initial = ReadCommunicationBits($client[0]['communication_bits_initial'], TRUE, FALSE);
$client[0] = array_merge($client[0], $communications);
$client[0]['communication_bits_initial'] = $communications_initial;

// Set phone as invalid is less than seven characters
for($i = 1; $i < 4; $i++) {
    if(strlen($client[0]['phone'.$i]) < 7) {
        $client[0]['phone'.$i.'_valid'] = false;
        $client[0]['phone'.$i.'_invalid'] = true;
        $client[0]['phone'.$i.'_do_not_call'] = false;
        $client[0]['status_phone_'.$i] = 'invalid';
    }
}

// If all 3 phone numbers are invalid, update the client and start the query
// again.
if(!$is_viewing_client
    && $client[0]['phone1_invalid']
    && $client[0]['phone2_invalid']
    && $client[0]['phone3_invalid']) {
    
    $client[0]['phone1_invalid'] = TRUE;
    $client[0]['phone2_invalid'] = TRUE;
    $client[0]['phone3_invalid'] = TRUE;

    $bits = ParseToCommunicationBits($client[0]);
    $DOM->Database->Query("UPDATE client_action SET CommunicationBits = :communication_bits WHERE client_action_id = :id", array(
        ':id' => $client[0]['client_action_id'],
        ':communication_bits' => $bits
    ));
    if($client[0]['client_action_id'] !== $last_3invalid) {
        $last_3invalid = $client[0]['client_action_id'];
        $tries++;
        goto init_get;
    }   
}

// Get all memos from agents
$memos = $DOM->Database->Query('
    SELECT cm.*, d.dealer_storename
    FROM client_memos AS cm
    INNER JOIN cal_event AS ce ON ce.cal_event_id = cm.cal_event_id
    INNER JOIN dealer AS d ON d.dealer_id = ce.dealer_id
    WHERE
        cm.client_id = :client_id
        AND cm.organization_id = :organization_id
    ORDER BY
        cm.created_at DESC
', array(
    ':client_id' => $client[0]['client_id'],
    ':organization_id' => $DOM->User->GetOrganizationId()
));

// Get all calls made by agents
$calls = $DOM->Database->Query('
    SELECT cch.*,
        ca.NumeroReferenceActivite,
        d.dealer_storename,
        cr.rdv_date,
        cr.rdv_date AS meeting_date,
        cr.is_deleted AS rdv_is_deleted,
        cch.client_action_id
    FROM client_calling_history AS cch
    LEFT JOIN client_rdv AS cr ON cr.client_rdv_id = cch.client_rdv_id
    INNER JOIN client_action AS ca ON ca.client_action_id = cch.client_action_id
    INNER JOIN cal_event AS ce ON ce.cal_event_id = ca.cal_event_id
    INNER JOIN dealer AS d ON d.dealer_id = ce.dealer_id
    WHERE
        cch.client_id = :client_id
        AND cch.cal_event_id = :cal_event_id
        AND cch.is_deleted = 0
        AND cch.organization_id = :organization_id
    GROUP BY cch.cchid
    ORDER BY
        cch.created_at DESC
', array(
    ':client_id'         => $client[0]['client_id'],
    ':cal_event_id'      => $client[0]['cal_event_id'],
    ':organization_id' => $DOM->User->GetOrganizationId()
));

// TODO: FIX CRITIQUE POUR PRÉVENIR LES RDC ET AUTRES STATUTS FINAUX
if(!$is_viewing_client) {
    foreach($calls as $call) {
        if(isFinalStatus($call['status']) && $call['client_action_id'] == $client[0]['client_action_id']) {
            $DOM->Database->Query("UPDATE client_action SET skip = 1 WHERE client_action_id = :client_action_id", array(
                ':client_action_id' => $client[0]['client_action_id']
            ));
            $tries++;
            goto init_get;
        }
    }
}

// Retrieve all Twilio SMS
$twilioSMS = $DOM->Database->Query('
SELECT 
        sms.*,
        smsr.*,
        ca.NumeroReferenceActivite,
        d.dealer_storename,
        sms.client_action_id
    FROM twilio_sms AS sms
    INNER JOIN twilio_sms_results AS smsr ON ((COALESCE(TRIM(sms.sms_sid),"") = "" AND smsr.id_twilio_result = sms.id_twilio_result) || (sms.sms_sid IS NOT NULL AND smsr.Sid = sms.sms_sid))
    LEFT JOIN twilio_sms_results AS smsrf ON COALESCE(TRIM(sms.sms_sid),"") <> "" AND smsr.Sid = smsrf.Sid AND smsrf.created_at > smsr.created_at
    INNER JOIN client_action AS ca ON ca.client_action_id = sms.client_action_id
    INNER JOIN cal_event AS ce ON ce.cal_event_id = ca.cal_event_id
    INNER JOIN dealer AS d ON d.dealer_id = ce.dealer_id
    WHERE
        sms.client_id = :client_id
        AND sms.cal_event_id = :cal_event_id
        AND sms.is_deleted = 0
        AND smsrf.id_twilio_result IS NULL
    ORDER BY
        sms.created_at DESC
', array(
    ':client_id'         => $client[0]['client_id'],
    ':cal_event_id'      => $client[0]['cal_event_id'],
    //':organization_id' => $DOM->User->GetOrganizationId()
));

// Remove auth_token and account_id from result set
foreach ($twilioSMS AS $smsk=>$smstmp) {
    unset($twilioSMS[$smsk]['auth_token']);
    unset($twilioSMS[$smsk]['account_id']);
}

$client[0]['is_from_automated_event'] = ($is_auto);
$client[0]['memos'] = $memos;
$client[0]['calls'] = $calls;
$client[0]['smss'] = $twilioSMS;
$client[0]['satisfactions'] = $satisfactions; 
$client[0]['frames'] = $external_frames; 

// Get the latest meeting
$rdv = $DOM->Database->Query('
    SELECT 
        rdv_date AS rdv_date,
        confirmation_telephone_preference,
        must_confirm,
        is_deleted
    FROM client_rdv
    WHERE client_id = :client_id
        AND cal_event_id = :cal_event_id
        AND organization_id = :organization_id
        AND NumeroReferenceActivite = :NumeroReferenceActivite
        AND cancelled = 0
        AND is_deleted = 0
    ORDER BY client_rdv_id DESC
    LIMIT 1
', array(
    ':client_id' => $client[0]['client_id'],
    ':cal_event_id' => $client[0]['event_id'],
    ':NumeroReferenceActivite' => $client[0]['NumeroReferenceActivite'],
    ':organization_id' => $DOM->User->GetOrganizationId()
));

if(count($rdv) > 0 && $rdv[0]['is_deleted'] !== '1') {
    
    $choice = NULL;

     if((!empty($client[0]['id_mode_communication']) && $client[0]['id_mode_communication'] == 4) || (!empty($client[0]['id_mode_communication']) && $client[0]['id_mode_communication'] == 5)){

         if( $client[0]['id_mode_communication'] == 4){
                $choice = 'email';
            }
             if( $client[0]['id_mode_communication'] == 5){
                $choice = 'sms';
            }
     }
        else if ((!empty($client[0]['id_mode_communication']) && $client[0]['id_mode_communication'] == 1)){

                $choice = $client[0]['phone_type_pref'];
           
        }

    $client[0]['meeting_date'] = $rdv[0]['rdv_date'];
    $client[0]['selectedSlot'] = array(
        'date' => substr($rdv[0]['rdv_date'], 0, 10),
        'hour' => substr($rdv[0]['rdv_date'], 11, 2).'_'.substr($rdv[0]['rdv_date'], 14, 2),
        'options' => array(
            'must_confirm' => $rdv[0]['must_confirm'],
            'telephone_preference_choice' => $choice,
            'telephone_preference_other' => $choice === 'other' ? $rdv[0]['confirmation_telephone_preference'] : ''
        )
    );
}

$log_type = 'GET_CLIENT';
if($is_viewing_client) {
    $log_type = 'VIEW_CLIENT';
}
logUserTransaction($log_type, 'client_action', $client[0]['client_action_id'], NULL);

$client[0]['status_phone_1'] = NULL;
$client[0]['status_phone_2'] = NULL;
$client[0]['status_phone_3'] = NULL;

if(empty($post->client_action_id) && !isset($client[0]['cal_event_list_id'])) {
    $client[0]['cal_event_list_id'] = $cal_event_list_id;
}

$stats_select = 'cel.cal_event_list_id AS list_id,';
$stats_joins = 'INNER JOIN cal_event_lists AS cel ON FIND_IN_SET(a.aid, cel.cal_event_list_agents)
        INNER JOIN cal_event_lists_clients AS celc ON celc.cal_event_list_id = cel.cal_event_list_id
        INNER JOIN client_action AS ca ON ca.cal_event_id = cel.cal_event_id AND ca.client_action_id IN(celc.client_action_id) AND (ca.reserved_agent_id = a.aid OR ca.completed_by = a.aid)';
$stats_where = 'AND cel.cal_event_list_id = :list_id';

if($is_auto) {
    $stats_select = '\'auto\' AS list_id,';
    $stats_joins = 'INNER JOIN client_action AS ca ON ca.cal_event_id = :event_id AND (ca.reserved_agent_id = a.aid OR ca.completed_by = a.aid)';    
    $stats_where = '';
}

// Get current stats
$stats = $DOM->Database->Query('
    SELECT 
	'.$stats_select.'
        COUNT(DISTINCT cr.client_rdv_id) AS total_meetings,
        COUNT(DISTINCT CASE WHEN DATE(ca.postpone_date) = CURRENT_DATE() AND ca.postpone_date >= NOW() THEN ca.client_action_id ELSE NULL END) AS total_postpone_date,
        COUNT(DISTINCT CASE WHEN ca.postpone_evening = 1 AND (ca.reserved_agent_id = :agent_id OR COALESCE(ca.reserved_agent_id, 0) = 0) AND (ca.CommunicationBits & 69888 != 69888 OR ca.CommunicationBits IS NULL) AND DATE(ca.last_attempt_date) = CURRENT_DATE() THEN ca.client_action_id ELSE NULL END) AS total_postpone_evening
    FROM agents AS a
    '.$stats_joins.'
    LEFT JOIN client_rdv AS cr ON cr.code_agent_creation = a.aid AND cr.client_action_id = ca.client_action_id AND cr.cal_event_id = ca.cal_event_id AND cr.is_deleted = 0 AND DATE(cr.rdv_created) = CURRENT_DATE()
    WHERE
        a.aid = :agent_id
        '.$stats_where.'
        AND a.organization_id = :organization_id
', array(
    ':agent_id'        => $DOM->User->GetId(),
    ':list_id'         => $post->list_id,
    ':list_id'         => $post->list_id,
    ':organization_id' => $DOM->User->GetOrganizationId(),
    ':event_id'        => isset($post->event_id) ? $post->event_id : NULL
));

$next_postpone_date = $DOM->Database->Query('
    (
        SELECT ca.postpone_date
        FROM agents AS a
        '.$stats_joins.'
        WHERE
            ca.postpone_date IS NOT NULL
            AND ca.postpone_date > NOW()
            AND DATE(ca.postpone_date) = CURRENT_DATE()
            AND a.aid = :agent_id
            AND (ca.reserved_agent_id = :agent_id OR COALESCE(ca.reserved_agent_id, 0) = 0)
            '.$stats_where.'
            AND a.organization_id = :organization_id
        ORDER BY ca.postpone_date
        LIMIT 1
    )
    
    UNION
    
    (
        SELECT ca.postpone_date
        FROM agents AS a
        INNER JOIN cal_event AS ce ON FIND_IN_SET(a.aid, ce.cal_event_automated_agents)        	
        INNER JOIN client_action AS ca ON ca.cal_event_id = ce.cal_event_id
        WHERE
            ca.postpone_date IS NOT NULL
            AND ca.cal_event_id = :event_id
            AND ca.postpone_date > NOW()
            AND DATE(ca.postpone_date) = CURRENT_DATE()
            AND a.aid = :agent_id
            AND a.organization_id = :organization_id
        ORDER BY ca.postpone_date
        LIMIT 1
    )
', array(
    ':agent_id' => $DOM->User->GetId(),
    ':list_id'  => $post->list_id,
    ':organization_id' => $DOM->User->GetOrganizationId(),
    ':event_id'        => isset($post->event_id) ? $post->event_id : NULL
));

if($is_auto) {
    
    $sellers = $DOM->Database->Query("
        SELECT 
            ds.dealer_salesrep_id,
            CONCAT(ds.salesrep_first, ' ', ds.salesrep_last) AS name,
            ds.salesrep_first,
            ds.salesrep_last
        FROM cal_event AS ce
        LEFT JOIN dealer AS d ON d.dealer_id = ce.dealer_id
        LEFT JOIN dealer_salesrep AS ds ON ds.dealer_id = d.dealer_id
        WHERE ce.cal_event_id = :cal_event_id
        ORDER BY ds.salesrep_first, ds.salesrep_last
    ", array(
        ':cal_event_id' => $client[0]['cal_event_id']
    ));
    
    $client[0]['car_seller_id'] = null;
    
    if(!empty($client[0]['selected_seller_id'])) {
        $client[0]['car_seller_id'] = $client[0]['selected_seller_id'];
    }
    else {
        
        foreach($sellers as $k => $s) {
            $s_name = $s['salesrep_first'].' '.$s['salesrep_last'];
            $percent = 0;
            $char_amount = similar_text(strtolower($s_name), strtolower($client[0]['car_seller']), $percent);

            if($percent > 75) {
                $client[0]['car_seller_id'] = $s['dealer_salesrep_id'];
                $sellers[$k]['name'] .= ' (vendeur actuel)';
            }
        }
    }
    
    $client[0]['sellers'] = $sellers;
}

// Auto URL generation
$client[0]['appointment_url'] = str_replace("[agent_id]", $agent_id, $client[0]['appointment_url']);
$client[0]['appointment_url'] = str_replace("[access_code_seed]", $client[0]['access_code_seed'], $client[0]['appointment_url']);

// Retrieve all Twilio calls
$twilioCalls = array();
if(!$user->is_agent) {
    
    $tmpTwilioCalls = $DOM->Database->Query("
        SELECT ta.*, account.twilio_account_sid, account.twilio_auth_token, d.dealer_storename
        FROM twilio_calls AS ta
        INNER JOIN cal_event AS ce ON ce.cal_event_id = ta.cal_event_id
        INNER JOIN client_action AS ca ON ca.client_id = :client_id AND ca.cal_event_id = ta.cal_event_id
        INNER JOIN client_action AS ca2 ON ca2.client_id = ca.client_id AND ca.client_action_id = ta.client_action_id
        INNER JOIN dealer AS d ON d.dealer_id = ce.dealer_id
        INNER JOIN twilio_settings AS ts ON ts.id = ce.twilio_settings_id
        INNER JOIN twilio_accounts AS account ON account.id = ts.twilio_account_id
        WHERE ta.cal_event_id = :cal_event_id
            AND ta.is_deleted = 0
            AND ts.is_deleted = 0
            AND account.is_deleted = 0
        GROUP BY ta.id
    ", array(
        ':client_id'    => $client[0]['client_id'],
        ':cal_event_id' => $client[0]['cal_event_id'] 
    ));
    
    if(count($tmpTwilioCalls) > 0) {
        foreach($tmpTwilioCalls as $call) {
            $callClient = new Client($call['twilio_account_sid'], $call['twilio_auth_token']);
            
            try {
                foreach ($callClient->account->recordings->read(array('callSid' => $call['call_sid'])) as $recording) {
                    array_push($twilioCalls, array(
                        'apiVersion' => $recording->apiVersion,
                        'accountSid' => $recording->accountSid,
                        'callSid' => $recording->callSid,
                        'dateCreated' => twilio_record_change_timezone($recording->dateCreated),
                        //'dateCreated' => $recording->dateCreated,
                        'dateUpdated' => $recording->dateUpdated,
                        'phoneNumber' => $call['phone_number'],
                        'duration' => $recording->duration,
                        'sid' => $recording->sid,
                        'event' => $call['dealer_storename']
                    ));
                }
            } catch (Exception $e) {
                echo "Error: " . $e->getMessage();
            }
        }
    }
}

/*
 * Date Array that contains
 * dateCreated:
 *    date: "2019-02-06 19:27:42.000000"
 *    timezone: "+00:00"
 *    timezone_type: 1	
 * $final_timezone contains "America/New_York" for example for GMT-5
 */
function twilio_record_change_timezone($dateObject, $final_timezone = "America/New_York") {
    
    $dateObject->setTimezone(new DateTimeZone($final_timezone));
    
    return $dateObject;
}

$result = array(
    'twilioCalls' => $twilioCalls,
    'client' => $client[0],
    'stats' => (count($stats) > 0) ? $stats[0] : NULL,
    'get_date' => date('Y-m-d H:i:s'),
    'next_postpone_date' => (count($next_postpone_date) > 0) ? $next_postpone_date[0]['postpone_date'] : NULL
    //'vendors' => $vendors
);