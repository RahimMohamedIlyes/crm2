<?php

$autoAgents = array();

function getAgentConfirm($task) {
    $agents_confirm = '';

    foreach($task->agents_confirm as $date => $agents) {

        foreach($agents as $aid => $active) {

            if(!empty($active) && $active === '1' && $aid != '_empty_') {
                $agents_confirm .= $date.':'.$aid.',';
            }
        }
    }
    
    return $agents_confirm;
}

foreach($post->tasks as $tid => $task) {
    
    $calEventId = str_replace('auto_', '', $task->id);
    
    if(count($task->lists) > 0) {
        
        foreach($task->lists as $lid => $list) {

            $agents = '';

            foreach($list->agents as $k => $v) {
                if(!empty($v) && $v === '1' && $k != '_empty_') {
                    $agents .= $k.',';
                }
            }
            
            $agents_confirm = getAgentConfirm($task);
            
            if(empty($agents)) {
                $agents = NULL;
            }
            
            if(empty($task->is_automated) || !empty($task->id) && is_int($task->id)) {
                
                $DOM->Database->Query('
                    UPDATE cal_event_lists
                    SET 
                        cal_event_list_agents = :agents
                    WHERE
                        cal_event_list_id = :listId
                        AND organization_id = :organization_id;
                        
                    UPDATE cal_event
                    SET 
                        cal_event_agents_confirm = :confirm_agents
                    WHERE
                        cal_event_id = :calEventId
                        AND organization_id = :organization_id
                ', array(
                    ':listId' => $lid,
                    ':calEventId' => $calEventId,
                    ':agents' => $agents,
                    ':confirm_agents' => $agents_confirm,
                    ':organization_id' => $DOM->User->GetOrganizationId()
                ));
            }
            elseif($task->is_automated) {
                
                if(empty($autoAgents[$calEventId])) {
                    $autoAgents[$calEventId] = array(
                        'agents' => '',
                        'confirm_agents' => '',
                        'organization_id' => $DOM->User->GetOrganizationId()
                    );
                }
                
                foreach($agents as $aid => $active) {
        
                    if(!empty($active) && $active === '1' && $aid != '_empty_') {
                        $agents_confirm .= $date.':'.$aid.',';
                    }
                }
                $autoAgents[$calEventId]['agents'] .= $agents;
                $autoAgents[$calEventId]['confirm_agents'] .= $agents_confirm;
            }
        }
    }
    
    if(count($task->automated) > 0) {
        
        foreach($task->automated as $lid => $list) {

            $agents = '';

            foreach($list->agents as $k => $v) {
                if(!empty($v) && $v === '1' && $k != '_empty_') {
                    $agents .= $k.',';
                }
            }
            
            $agents_confirm = getAgentConfirm($task);
            
            if(empty($agents)) {
                $agents = NULL;
            }
            
            if(empty($autoAgents[$calEventId])) {
                $autoAgents[$calEventId] = array(
                    'agents' => '',
                    'confirm_agents' => '',
                    'organization_id' => $DOM->User->GetOrganizationId()
                );
            }
            
            foreach(explode(',', $agents) as $aid => $active) {
    
                if(!empty($active) && $active === '1' && $aid != '_empty_') {
                    $agents_confirm .= $date.':'.$aid.',';
                }
            }
            
            $autoAgents[$calEventId]['agents'] .= $agents;
            $autoAgents[$calEventId]['confirm_agents'] .= $agents_confirm;
        }
    }
}

foreach($autoAgents as $calEventId => $values) {
    
    $DOM->Database->Query('
        UPDATE cal_event
        SET 
            cal_event_automated_agents = :agents,
            cal_event_agents_confirm = :confirm_agents
        WHERE
            cal_event_id = :id
            AND organization_id = :organization_id
    ', array(
        ':id' => $calEventId,
        ':agents' => $values['agents'],
        ':confirm_agents' => $values['confirm_agents'],
        ':organization_id' => $values['organization_id']
    ));
}

logUserTransaction('UPDATE_TASKS', NULL, NULL, json_encode($post->tasks));