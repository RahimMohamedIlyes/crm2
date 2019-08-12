<?php

$dbs = array(DATABASE_NAME, TRAINING_DATABASE_NAME);
foreach($dbs as $k => $db) {
    
    if($k === 1 && $db[1] === $db[0]) {continue;}
    
    // Create new if no ID provided
    if(!is_array($post->agents) && !isset($post->agents->aid)) {

        $agents = $DOM->Database->Query('SELECT * FROM agents WHERE username = :username OR email = :email', array(
            ':email' => $post->agents->email,
            ':username' => $post->agents->username
        ), $db);
        
        if(count($agents) > 0) {
            $success = FALSE;
            $result = 'DUPLICATE';
        }
        else {

            $DOM->Database->Query('
                INSERT INTO agents (username, first_name, last_name, email, password, in_training, permission_bits, is_active, is_supervisor, can_see_alerts, can_sip, created_at, organization_id)
                VALUES(:username, :first_name, :last_name, :email, :password, :in_training, :permission_bits, :is_active, :is_supervisor, :can_see_alerts, :can_sip, :created_at, :organization_id)
            ', array(
                ':username' => $post->agents->username,
                ':first_name' => $post->agents->first_name,
                ':last_name' => $post->agents->last_name,
                ':email' => $post->agents->email,
                ':password' => md5($post->agents->password),
                ':in_training' => isset($post->agents->in_training) ? $post->agents->in_training : 0,
                ':permission_bits' => GetPermissionsBits($post->agents->permissions),
                ':is_active' => isset($post->agents->is_active) ? $post->agents->is_active : 0,
                ':is_supervisor' => isset($post->agents->is_supervisor) ? $post->agents->is_supervisor : 0,
                ':can_see_alerts' => isset($post->agents->can_see_alerts) ? $post->agents->can_see_alerts : 0,
                ':can_sip' => isset($agent->can_sip) ? $agent->can_sip : 0,
                ':created_at' => date('Y-m-d H:i:s'),
                ':organization_id' => $DOM->User->GetOrganizationId()
            ), $db);

            $result = array(
                'answer' => 'INSERT',
                'id' => $DOM->Database->LastInsertID()
            );
        }
    }
    // Update if ID provided
    else {

        foreach($post->agents as $agent) {
            
            $DOM->Database->Query('
                UPDATE agents
                SET
                    username = :username,
                    first_name = :first_name,
                    last_name = :last_name,
                    email = :email,
                    permission_bits = :permission_bits,
                    in_training = :in_training,
                    is_active = :is_active,
                    is_supervisor = :is_supervisor,
                    updated_at = :updated_at,
                    can_see_alerts = :can_see_alerts,
                    can_sip = :can_sip'
                    .(isset($agent->modify_password) && $agent->modify_password ? ', password = :password' : '').'
                WHERE 
                    aid = :aid
                    AND organization_id = :organization_id
            ', array(
                ':aid' => $agent->aid,
                ':username' => $agent->username,
                ':first_name' => $agent->first_name,
                ':last_name' => $agent->last_name,
                ':email' => $agent->email,
                ':permission_bits' => GetPermissionsBits($agent->permissions),
                ':in_training' => isset($agent->in_training) ? $agent->in_training : 0,
                ':is_active' => isset($agent->is_active) ? $agent->is_active : 0,
                ':is_supervisor' => isset($agent->is_supervisor) ? $agent->is_supervisor : 0,
                ':can_see_alerts' => isset($agent->can_see_alerts) ? $agent->can_see_alerts : 0,
                ':can_sip' => isset($agent->can_sip) ? $agent->can_sip : 0,
                ':updated_at' => date('Y-m-d H:i:s'),
                ':password' => (isset($agent->modify_password) && $agent->modify_password ? md5($agent->password) : ''),
                ':organization_id' => $DOM->User->GetOrganizationId()
            ), $db);
        }

        $result = array(
            'answer' => 'UPDATE'
        );
    }
}