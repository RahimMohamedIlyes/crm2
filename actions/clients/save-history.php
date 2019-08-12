<?php

$now = date('Y-m-d H:i:s');
$client_rdv_id = NULL;
$last_cchid = NULL;

if(!empty($post->call->phone_number)) {
    
    $client_rdv_id = NULL;
    if($post->call->status === 'rdv') {
        
        $s_slot = FALSE;
        $rdv_date = NULL;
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
                    if($ck !== 'other') {
                        $confirmation_telephone_preference = preg_replace("/[^0-9]/", '', $post->client->{$ck});
                    }
                    else {
                        $confirmation_telephone_preference = preg_replace("/[^0-9]/", '', $options->telephone_preference_other);
                    }
                }
            }
        }

        $DOM->Database->Query('
            INSERT INTO client_rdv(client_id, client_action_id, cal_event_id, dealer_salesrep_id, rdv_date, rdv_created, code_agent_creation, client_rdv_flag, must_confirm, confirmation_telephone_preference, organization_id, NumeroReferenceActivite)
            VALUES(:client_id, :client_action_id, :cal_event_id, :dealer_salesrep_id, :rdv_date, :now, :code_agent_creation, :client_rdv_flag, :must_confirm, :confirmation_telephone_preference, :organization_id, :NumeroReferenceActivite)
        ', array(
            ':client_id'                         => $post->client->client_id,
            ':NumeroReferenceActivite'           => $post->client->NumeroReferenceActivite,
            ':client_action_id'                  => $post->client->client_action_id,
            ':cal_event_id'                      => $post->client->event_id,
            ':dealer_salesrep_id'                => $post->client->dealer_salesrep_id,
            ':rdv_date'                          => $rdv_date,
            ':now'                               => $now,
            ':code_agent_creation'               => $DOM->User->GetId(),
            ':client_rdv_flag'                   => -1,
            ':must_confirm'                      => $must_confirm,
            ':confirmation_telephone_preference' => substr($confirmation_telephone_preference, 0, 10),
            ':organization_id'                   => $DOM->User->GetOrganizationId()
        ));
        
        $client_rdv_id = $DOM->Database->LastInsertID();
        
        $DOM->Database->Query('
            UPDATE client_rdv
            SET is_deleted = 1
            WHERE client_action_id = :client_action_id
                AND client_rdv_id != :client_rdv_id
                AND NumeroReferenceActivite = :NumeroReferenceActivite
                AND cal_event_id = :cal_event_id
            ORDER BY client_rdv_id DESC
        ', array(
            ':client_action_id'             => $post->client->client_action_id,
            ':NumeroReferenceActivite'      => $post->client->NumeroReferenceActivite,
            ':cal_event_id'                 => $post->client->cal_event_id,
            ':client_rdv_id'                => $client_rdv_id
        ));
        
        if(!empty($post->client->selected_seller_id)) {
            
            $DOM->Database->Query('
                INSERT INTO client_rdv_sellers(client_rdv_id, dealer_salesrep_id, client_action_id, client_id, created_at, cal_event_id, NumeroReferenceActivite)
                VALUES(:client_rdv_id, :dealer_salesrep_id, :client_action_id, :client_id, :created_at, :cal_event_id, :NumeroReferenceActivite)
            ', array(
                ':client_rdv_id'            => $client_rdv_id,
                ':dealer_salesrep_id'       => $post->client->selected_seller_id,
                ':client_action_id'         => $post->client->client_action_id,
                ':client_id'                => $post->client->client_id,
                ':cal_event_id'             => $post->client->cal_event_id,
                ':NumeroReferenceActivite'  => $post->client->NumeroReferenceActivite,
                ':created_at'               => $now
            ));
        }
    }
    // Email du Tue, Sep 19, 2017 at 4:29 PM, Marc confirme qu'il faut permettre
    // aux AR d'annuler les précédents rendez-vous.
    else if($post->call->status !== 'rdv') {// && $post->call->status !== 'ar') {
        
        if($post->call->status !== 'invalid' || $post->call->phone_idx === $post->client->last_rdv_phone_idx) {
            
            $DOM->Database->Query('
                UPDATE client_rdv
                SET is_deleted = 1
                WHERE client_action_id = :client_action_id
                    AND cal_event_id = :cal_event_id
                    AND NumeroReferenceActivite = :NumeroReferenceActivite
                ORDER BY client_rdv_id DESC
            ', array(
                ':client_action_id'     => $post->client->client_action_id,
                ':cal_event_id'         => $post->client->cal_event_id,
                ':NumeroReferenceActivite' => $post->client->NumeroReferenceActivite
            ));
        }
    }

    if(isset($post->call->cchid) && $post->call->status === 'cancelled') {
        
        $DOM->Database->Query('
            UPDATE client_calling_history
            SET ' . ($post->call->is_deleted ? '' : 'status = :status,') . '
                is_deleted = :is_deleted,
                client_rdv_id = :client_rdv_id,
                postpone_date = :postpone_date,
                phone_idx = :phone_idx
            WHERE
                cchid = :cchid
                AND organization_id = :organization_id
        ', array(
            ':cchid'         => $post->call->cchid,
            ':status'        => $post->call->status !== '' ? $post->call->status : NULL,
            ':client_rdv_id' => $post->call->status === 'rdv' ? $client_rdv_id : NULL,
            ':postpone_date' => $post->call->status === 'ar' ? $post->call->postpone_date : NULL,
            ':is_deleted'    => $post->call->is_deleted,
            ':phone_idx'     => $post->call->phone_idx,
            ':organization_id' => $DOM->User->GetOrganizationId()
        ));
        
        if($post->call->is_deleted) {
            logUserTransaction('DELETE_STATUS', 'client_calling_history', $post->call->cchid, NULL);
        }
        else {
            logUserTransaction('UPDATE_STATUS', 'client_calling_history', $post->call->cchid, $post->call->status);
        }
    }
    else if(!empty($post->call->status)) {
        
        $DOM->Database->Query('UPDATE client_calling_history SET is_last = 0 WHERE client_action_id = :client_action_id', array(
            ':client_action_id' => $post->call->client_action_id
        ));
        
        $DOM->Database->Query('
            INSERT INTO client_calling_history(client_id, agent_id, phone_number, status, created_at, cal_event_id, cal_event_list_id, client_action_id, client_rdv_id, postpone_date, phone_idx, organization_id, is_last)
            VALUES(:client_id, :agent_id, :phone_number, :status, :date, :cal_event_id, :cal_event_list_id, :client_action_id, :client_rdv_id, :postpone_date, :phone_idx, :organization_id, :is_last)
        ', array(
            ':client_id'         => $post->call->client_id,
            ':cal_event_list_id' => isset($post->call->list_id) && $post->call->list_id !== 'auto' ? $post->call->list_id : NULL,
            ':agent_id'          => $DOM->User->GetId(),
            ':phone_number'      => $post->call->phone_number,
            ':status'            => $post->call->status,
            ':date'              => date('Y-m-d H:i:s'),
            ':client_rdv_id'     => $post->call->status === 'rdv' ? $client_rdv_id : NULL,
            ':postpone_date'     => $post->call->status === 'ar' ? $post->call->postpone_date : NULL,
            ':cal_event_id'      => $post->call->cal_event_id,
            ':client_action_id'  => $post->call->client_action_id,
            ':phone_idx'         => $post->call->phone_idx,
            ':organization_id' => $DOM->User->GetOrganizationId(),
            ':is_last' => 1
        ));

        $last_cchid = $DOM->Database->LastInsertID();
        
        logUserTransaction('ADD_STATUS', 'client_calling_history', $last_cchid, $post->call->status);
    }
    
    // If status is not final, set completed_at at NULL
    if(!isFinalStatus($post->call->status)) {
        
        $DOM->Database->Query("
            UPDATE `client_action` SET completed_at = NULL WHERE client_action_id = :client_action_id
        ", array(
            ':client_action_id'   => $post->call->client_action_id
        ));
    }
    
    // Set the client as deceased if last status is so...
    $DOM->Database->Query("
        UPDATE `client` SET is_deceased = :is_deceased WHERE client_id = :client_id
    ", array(
        ':is_deceased' => $post->call->status === 'd' ? 1 : 0,
        ':client_id'   => $post->call->client_id
    ));
}

$result = array(
    'cchid' => $last_cchid,
    'client_rdv_id' => $client_rdv_id
);