<?php

$DOM->Database->Query("START TRANSACTION;");

$agent_id = $DOM->User->GetId();
$last_client_rdv_id = NULL;
$rdv_date = NULL;
$now = date('Y-m-d H:i:s');
$hour = (int) date('H');
$reset_validation_flags = FALSE;

$has_final_status = isFinalStatus($post->client->status_phone_1)
                    || isFinalStatus($post->client->status_phone_2)
                    || isFinalStatus($post->client->status_phone_3);

$has_status = hasStatus($post->client->status_phone_1)
                    || hasStatus($post->client->status_phone_2)
                    || hasStatus($post->client->status_phone_3);

$keep_reserved = FALSE;

$can_go_next = canGoNext(
    $post->client->status_phone_1,
    $post->client->status_phone_2,
    $post->client->status_phone_3,
    $post->client->phone1_do_not_call,
    $post->client->phone2_do_not_call,
    $post->client->phone3_do_not_call
) && $post->client->going_next;

if(!$has_final_status && $can_go_next && $hour < EVENING_HOUR && !isPostponing($post->client)) {
    $post->client->postpone_evening = 1;
    $keep_reserved = TRUE;
}
else if($can_go_next && $hour >= EVENING_HOUR) {
    $post->client->postpone_evening = 0;
}

if($can_go_next && !isPostponing($post->client) && !$post->is_viewing_client && $hour > EVENING_HOUR) {
    $post->client->postpone_date = NULL;
    $keep_reserved = FALSE;
}
else if($hour < EVENING_HOUR && !$post->is_viewing_client) {
    $keep_reserved = TRUE;
}

if($can_go_next) {
    $post->client->last_attempt_date = $now;
}

if($can_go_next && strtotime($post->client->postpone_date) <= time()) {
    $post->client->postpone_date = NULL;
}

if(isPostponing($post->client)) {
    $keep_reserved = TRUE;
}

updateRdc($post->client);

$original_client = $DOM->Database->Query("
    SELECT c.*, ca.*, cv.*, cr.rdv_date
    FROM client_action AS ca
    INNER JOIN client AS c ON c.client_id = ca.client_id
    LEFT JOIN client_vehicule AS cv ON cv.client_vehicule_id = ca.client_vehicule_id
    LEFT JOIN client_rdv AS cr ON cr.client_id = ca.client_id AND cr.is_deleted = 0
    WHERE ca.client_action_id = :client_action_id
    LIMIT 1
", array(
    ':client_action_id' => $post->client->client_action_id
));

$DOM->Database->Query('
    UPDATE client_action AS ca
    INNER JOIN `client` AS c ON c.client_id = ca.client_id
    LEFT JOIN client_vehicule AS cv ON cv.client_vehicule_id = ca.client_vehicule_id
    SET
        c.client_name_first = :first_name,
        c.client_name_last = :last_name,
        c.NomEntreprise = :NomEntreprise,
        c.client_address = :address,
        c.client_city = :city,
        c.client_province = :province,
        c.client_zip = :zipcode,
        c.Genre = :gender,
        c.client_language = :language,
        c.client_phone1 = :phone1,
        c.client_phone2 = :phone2,
        c.client_phone2_ext = :phone_ext2,
        c.client_phone3 = :phone3,
        c.client_phone1_clean = :clean_phone1,
        c.client_phone2_clean = :clean_phone2,
        c.client_phone3_clean = :clean_phone3,
        c.Courriel = :email,
        ca.skip = 0,
        ca.CommunicationBits = :communication_bits,
        ca.CommunicationBits_initial = :_communication_bits_initial,
        ca.status_phone_1 = :status_phone_1,
        ca.status_phone_2 = :status_phone_2,
        ca.status_phone_3 = :status_phone_3,
        ca.FutureVehicule = :car_futur,
        cv.SatisfaitduVehicule = :car_is_satisfied,
        cv.KilometrageActuelVehicule = :car_current_km,
        cv.VehiculeRemplacePar = :car_replaced_by,
        cv.PossessionVehicule = :car_owns_it,
        ca.phone1_time_start = :_phone1_time_start,
        ca.phone1_time_end = :_phone1_time_end,
        ca.phone2_time_start = :_phone2_time_start,
        ca.phone2_time_end = :_phone2_time_end,
        ca.removed_from_validation = :removed_from_validation,
        ca.phone3_time_start = :_phone3_time_start,
        ca.phone3_time_end = :_phone3_time_end,
        '.($can_go_next ? 'ca.ar_obtained = 0,' : '').'
        '.($can_go_next || isPostponing($post->client) ? 'ca.postpone_date = :postpone_date,' : '').'
        '.($can_go_next || isPostponing($post->client) ? 'ca.reserved_agent_id = :reserved_agent_id,' : '').'
        '.($can_go_next && $has_final_status ? 'ca.completed_by = :completed_by,' : '').'
        '.($can_go_next && $has_final_status ? 'ca.completed_at = :completed_at,' : '').'
        c.PreferenceTelephone = :telephone_preference,
        ca.postpone_evening = :postpone_evening,
        ca.first_attempt_date = IF(ca.first_attempt_date IS NULL, NOW(), ca.first_attempt_date),
        ca.last_attempt_date = :last_attempt_date'
    .' WHERE
        ca.client_action_id = :client_action_id
', array(
    ':client_action_id'            => $post->client->client_action_id,
    ':first_name'                  => $post->client->first_name,
    ':last_name'                   => $post->client->last_name,
    ':NomEntreprise'               => $post->client->NomEntreprise,
    ':address'                     => $post->client->address,
    ':city'                        => $post->client->city,
    ':province'                    => $post->client->province,
    ':zipcode'                     => $post->client->zipcode,
    ':gender'                      => $post->client->gender,
    ':language'                    => $post->client->language,
    ':phone1'                      => preg_replace("/[^0-9]/", '', $post->client->phone1),
    ':phone2'                      => preg_replace("/[^0-9]/", '', $post->client->phone2),
    ':phone_ext2'                  => preg_replace("/[^0-9]/", '', $post->client->phone2_ext),
    ':phone3'                      => preg_replace("/[^0-9]/", '', $post->client->phone3),
    ':clean_phone1'                => preg_replace("/[^0-9]/", '', $post->client->phone1),
    ':clean_phone2'                => preg_replace("/[^0-9]/", '', $post->client->phone2),
    ':clean_phone3'                => preg_replace("/[^0-9]/", '', $post->client->phone3),
    ':email'                       => $post->client->email,
    ':communication_bits'          => ParseToCommunicationBits($post->client),
    ':_communication_bits_initial' => ParseToCommunicationBits($post->client->communication_bits_initial),
    ':status_phone_1'              => $post->client->status_phone_1 ? $post->client->status_phone_1 : NULL,
    ':status_phone_2'              => $post->client->status_phone_2 ? $post->client->status_phone_2 : NULL,
    ':status_phone_3'              => $post->client->status_phone_3 ? $post->client->status_phone_3 : NULL,
    ':_phone1_time_start'          => $post->client->phone1_time_start,
    ':_phone1_time_end'            => $post->client->phone1_time_end,
    ':_phone2_time_start'          => $post->client->phone2_time_start,
    ':_phone2_time_end'            => $post->client->phone2_time_end,
    ':_phone3_time_start'          => $post->client->phone3_time_start,
    ':_phone3_time_end'            => $post->client->phone3_time_end,
    ':car_is_satisfied'            => $post->client->car_is_satisfied,
    ':car_current_km'              => $post->client->car_current_km,
    ':car_replaced_by'             => $post->client->car_replaced_by,
    ':car_owns_it'                 => $post->client->car_owns_it,
    ':car_futur'                   => $post->client->car_futur,
    ':postpone_date'               => $post->client->postpone_date,
    ':agent_id'                    => $agent_id,
    ':date'                        => $now,
    ':reserved_agent_id'           => $keep_reserved ? $agent_id : NULL,
    ':completed_by'                => $agent_id,
    ':completed_at'                => $now,
    ':removed_from_validation'     => $post->client->removed_from_validation,
    ':postpone_evening'            => $post->client->postpone_evening,
    ':telephone_preference'        => substr(preg_replace("/[^0-9]/", '', $post->client->telephone_preference), 0, 10),
    ':last_attempt_date'           => $post->client->last_attempt_date
));

if($post->client->comments !== NULL) {
    $DOM->Database->Query('
        INSERT INTO client_comments(client_id, cal_event_id, comments) VALUES(:client_id, :cal_event_id, :comments)
        ON DUPLICATE KEY UPDATE comments = VALUES(comments)
    ', array(
        ':client_id'    => $post->client->client_id,
        ':cal_event_id' => $post->client->cal_event_id,
        ':comments'     => $post->client->comments
        //':NumeroReferenceActivite' => $post->client->NumeroReferenceActivite
    ));
}

foreach($post->client->satisfactions as $s) {
    
    $results = $DOM->Database->Query('
        SELECT *
        FROM resultats_enquetes 
        WHERE
            (NumeroUniqueClientAction = :client_action_unique_number
            OR client_action_Id = :client_action_id)
            AND IdQuestion = :question_id
        LIMIT 1
    ', array(
        ':client_action_unique_number' => $post->client->client_action_unique_number,
        ':client_action_id'            => $post->client->client_action_id,
        ':question_id'                 => $s->question_id,
    ));

    if(count($results) > 0) {
        
        $DOM->Database->Query('
            UPDATE resultats_enquetes
            SET
                ScoreReponse = :answer,
                Comments = :comments,
                DateReponse = :date
            WHERE
                '. ($post->client->client_action_unique_number === NULL
                    ? 'NumeroUniqueClientAction IS NULL'
                    : 'NumeroUniqueClientAction = :client_action_unique_number').'
                AND client_action_id = :client_action_id
                AND IdQuestion = :question_id
        ', array(
            ':client_action_unique_number' => $post->client->client_action_unique_number,
            ':client_action_id'            => $post->client->client_action_id,
            ':question_id'                 => $s->question_id,
            ':date'                        => $now,
            ':answer'                      => $s->answer,
            ':comments'                    => $s->comments,
        ));

        logUserTransaction('UPDATE_ANSWER', 'resultats_enquetes', $post->client->client_action_unique_number.'_'.$s->question_id, json_encode(array(
            'answer' => $s->answer,
            'comments' => $s->comments,
        )));
    }
    else if(!empty($s->answer) || !empty($s->comments)) {
        
        $DOM->Database->Query('
            INSERT INTO resultats_enquetes(NumeroUniqueClientAction, client_action_id, DateReponse, IdQuestion, ScoreReponse, Comments)
            VALUES(:client_action_unique_number, :client_action_id, :date, :question_id, :answer, :comments)
        ', array(
            ':client_action_unique_number' => $post->client->client_action_unique_number,
            ':client_action_id'            => $post->client->client_action_id,
            ':date'                        => $now,
            ':question_id'                 => $s->question_id,
            ':answer'                      => $s->answer,
            ':comments'                    => $s->comments
        ));

        $last_resultats_enquetes_id = $DOM->Database->LastInsertID();
        
        logUserTransaction('ADD_ANSWER', 'resultats_enquetes', $last_resultats_enquetes_id, NULL);
    }
}

/*ibm*/

$service_fmt = $DOM->Database->Query("
    SELECT id_service_fmt
    FROM client_action AS ca
    WHERE ca.client_action_id = :client_action_id
", array(
    ':client_action_id' => $post->client->client_action_id
));


$must_confirm = 0;
$confirmation_telephone_preference = NULL;
if(isset($post->client->selectedSlot) && !empty($post->client->selectedSlot)) {

    $s_slot = $post->client->selectedSlot;

    if(isset($s_slot->hour)) {

        $options = isset($s_slot->options) ? $s_slot->options : NULL;
        $tmp = explode('_', $s_slot->hour);
        $rdv_date = $s_slot->date.' '.$tmp[0].':'.$tmp[1].':00';
        $must_confirm = (isset($options->must_confirm) && $options->must_confirm == 1) ? 1 : 0;
         
        if($must_confirm && isset($options->telephone_preference_choice) && !empty($options->telephone_preference_choice)) {

            $ck = $options->telephone_preference_choice;
           
        // file_put_contents("ilyes.txt", "options : ".$ck."\n",FILE_APPEND);
            if($ck !== 'sms' && $ck !== 'email') {

              if($ck !== 'other') {
                $confirmation_telephone_preference = preg_replace("/[^0-9]/", '', isset($post->client->{$ck}) ? $post->client->{$ck} : NULL);
            }
            else {
                $confirmation_telephone_preference = preg_replace("/[^0-9]/", '', $options->telephone_preference_other);
            }
            

            }else{

              if($ck == 'sms'){

               $confirmation_telephone_preference = "sms";

              }else if ($ck == 'email'){
             
               $confirmation_telephone_preference = "email";

              }

            }
           
        }
    }
    
if(isModeCommCanged($ck,$post->client->client_id,$post->client->dealer_id,$post->client->cal_event_id) =='Changed'){

        if($ck == 'phone1'){
            $changeTo = 'Téléphone de Maison';
        }
        if($ck == 'phone2'){
            $changeTo = 'Téléphone de Travail';
        }
        if($ck == 'phone3'){
            $changeTo = 'Cellulaire';
        }
        if($ck == 'sms'){
            $changeTo = 'SMS';
        }
         if($ck == 'email'){
            $changeTo = 'Email';
        }

         logUserTransaction('SAVE_CLIENT', 'client_action', $post->client->client_action_id, json_encode(array(
            'PreferancesChange' => $changeTo,
        )));

      }

    if($ck !== 'sms' && $ck !== 'email') {
       
        $DOM->Database->Query('
        UPDATE client_rdv
        SET code_agent_modified = :agent_id,
            must_confirm = :must_confirm,
            confirmation_telephone_preference = :confirmation_telephone_preference
        WHERE
            client_id = :client_id
            AND organization_id = :organization_id
        ORDER BY client_rdv_id DESC
        LIMIT 1
    ', array(
        ':agent_id'                          => $agent_id,
        ':must_confirm'                      => $must_confirm,
        ':confirmation_telephone_preference' => substr($confirmation_telephone_preference, 0, 10),
        ':client_id'                         => $post->client->client_id,
        ':organization_id'                   => $DOM->User->GetOrganizationId()
    ));

      updateCommunicationMode(1, $post->client->client_id, $post->client->dealer_id, $post->client->cal_event_id, $service_fmt[0]['id_service_fmt']);

      updateCommunicationMode_cell($post->client->client_id,$ck);
    }

           if($ck == 'sms' ){

                updateCommunicationMode(5, $post->client->client_id, $post->client->dealer_id, $post->client->cal_event_id, $service_fmt[0]['id_service_fmt']);


             
            }

            if($ck == 'email'){

                updateCommunicationMode(4, $post->client->client_id, $post->client->dealer_id, $post->client->cal_event_id, $service_fmt[0]['id_service_fmt']);

              
                removeUnsubscribes($post->client->email, $post->client->dealer_id);
             

              }

            
    
    
}


foreach($post->client->memos as $m) {
    
    if(isset($m->is_new) && $m->is_new) {
        
        $DOM->Database->Query('
            INSERT INTO client_memos(client_id, agent_id, memo, created_at, organization_id, cal_event_id, client_action_id, NumeroReferenceActivite)
            VALUES(:client_id, :agent_id, :memo, :date, :organization_id, :cal_event_id, :client_action_id, :NumeroReferenceActivite)
        ', array(
            ':client_id' => $post->client->client_id,
            ':agent_id'  => $agent_id,
            ':memo'      => $m->memo,
            ':date'      => $now,
            ':organization_id' => $DOM->User->GetOrganizationId(),
            ':cal_event_id' => $post->client->cal_event_id,
            ':client_action_id' => $post->client->client_action_id,
            ':NumeroReferenceActivite' => $post->client->NumeroReferenceActivite
        ));

        $last_client_memos_id = $DOM->Database->LastInsertID();
        
        logUserTransaction('ADD_MEMO', 'client_memos', $last_client_memos_id, NULL);
    }
}

$new_client = $DOM->Database->Query("
    SELECT c.*, ca.*, cv.*, cr.rdv_date
    FROM client_action AS ca
    INNER JOIN client AS c ON c.client_id = ca.client_id
    LEFT JOIN client_vehicule AS cv ON cv.client_vehicule_id = ca.client_vehicule_id
    LEFT JOIN client_rdv AS cr ON cr.client_id = ca.client_id
    WHERE ca.client_action_id = :client_action_id
    LIMIT 1
", array(
    ':client_action_id' => $post->client->client_action_id
));

if(count($original_client) > 0 && count($new_client) > 0) {
    $diff = array_diff_assoc($new_client[0], $original_client[0]);
    
    $cb_new = ReadCommunicationBits(ParseToCommunicationBits($post->client));
    $cb_old = ReadCommunicationBits($original_client[0]['CommunicationBits']);
    $cb_diff = array_diff_assoc($cb_new, $cb_old);
    
    $diff = array_merge($diff, $cb_diff);
    
    // Update client_phone_numbers table if any number changed
    foreach(array('client_phone1', 'client_phone2', 'client_phone3', 'CommunicationBits') as $c) {
        if(array_key_exists($c, $diff)) {
            
        }
    }
    
    if(!empty($diff)) {
        logUserTransaction('SAVE_CLIENT', 'client_action', $post->client->client_action_id, json_encode($diff));
        
        foreach(array('client_address', 'client_city', 'client_province', 'client_zip', 'client_phone1', 'client_phone2', 'client_phone3', 'client_language', 'Courriel', 'Genre', 'PreferenceTelephone', 'CommunicationBits') as $c) {
            if(array_key_exists($c, $diff)) {
                $DOM->Database->Query("UPDATE client_action SET modifications_applied = 1, last_modification_date = :date WHERE client_action_id = :id", array(
                    ':id' => $post->client->client_action_id,
                    ':date' => $now
                ));
                break;
            }
        }
    }
    
    foreach(array('status_phone_1', 'status_phone_2', 'status_phone_3') as $c) {
        if(array_key_exists($c, $diff)) {

            if(isFinalStatus($diff[$c]) && !$post->client->force_removed_from_validation) {
                $reset_validation_flags = TRUE;
            }

            break;
        }
    }
    
    if($original_client[0]['rdv_date'] !== $rdv_date && isset($post->client->force_removed_from_validation) && !$post->client->force_removed_from_validation) {
        $reset_validation_flags = TRUE;
    }
}

if($reset_validation_flags && isset($post->client->force_removed_from_validation) && !$post->client->force_removed_from_validation) {
    $DOM->Database->Query("
        UPDATE client_action
        SET removed_from_validation = 0,
            sent_to_dealer = NULL
        WHERE client_action_id = :id
    ", array(
        ':id' => $post->client->client_action_id
    ));
}

// Save the end time of the last calling number
if(!$post->is_viewing_client && $can_go_next) {
    
    $DOM->Database->Query("
        INSERT INTO client_calling_sessions(agent_id, client_id, client_action_id, cal_event_id, dealer_id, phone_1_seconds, phone_2_seconds, phone_3_seconds, phone_1_status, phone_2_status, phone_3_status, client_rdv_id, start_date, end_date)
        VALUES(:agent_id, :client_id, :client_action_id, :cal_event_id, :dealer_id, :phone_1_seconds, :phone_2_seconds, :phone_3_seconds, :phone_1_status, :phone_2_status, :phone_3_status, :client_rdv_id, :start_date, :end_date)
    ", array(
        ':agent_id'         => $agent_id,
        ':client_id'        => $post->client->client_id,
        ':client_action_id' => $post->client->client_action_id,
        ':cal_event_id'     => $post->client->cal_event_id,
        ':dealer_id'        => $post->client->dealer_id,
        ':phone_1_seconds'  => isset($post->client->phone_sessions->{'1'}) ? $post->client->phone_sessions->{'1'}->value : NULL,
        ':phone_2_seconds'  => isset($post->client->phone_sessions->{'2'}) ? $post->client->phone_sessions->{'2'}->value : NULL,
        ':phone_3_seconds'  => isset($post->client->phone_sessions->{'3'}) ? $post->client->phone_sessions->{'3'}->value : NULL,
        ':phone_1_status'   => $post->client->status_phone_1,
        ':phone_2_status'   => $post->client->status_phone_2,
        ':phone_3_status'   => $post->client->status_phone_3,
        ':client_rdv_id'    => isset($post->client->last_rdv_id) ? $post->client->last_rdv_id : NULL,
        ':start_date'       => $post->client->get_date,
        ':end_date'         => $now
    ));
}



$DOM->Database->Query("COMMIT;");

$result = array(
    'last_client_rdv_id' => $last_client_rdv_id
);


