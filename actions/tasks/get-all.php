<?php

$lang = $DOM->User->GetLanguage();
$tasks = array();
$events = array();
$ca_where = "AND ca.ModeCommunication = :mode_communication
        AND ca.completed_at IS NULL
        AND ca.was_in_rdc = 0";

$tmp_tasks = $DOM->Database->Query('
    SELECT
        ce.cal_event_id AS id,
        d.dealer_storename AS dealer_name,
        d.dealer_id,
        cel.cal_event_list_id AS list_id,
       	cel.cal_event_list_name AS list_name,
       	cel.cal_event_list_agents AS agents_list,
        ce.cal_event_agents_confirm AS agents_confirm_list,
        DATE(cal_datestart) AS date_start,
        DATE(cal_dateend) AS date_end,
        ce.is_automated
    FROM cal_event AS ce
    INNER JOIN client_action AS ca ON ca.cal_event_id = ce.cal_event_id
    INNER JOIN cal_event_lists AS cel ON cel.cal_event_id = ce.cal_event_id
    INNER JOIN dealer AS d ON d.dealer_id = ce.dealer_id
    WHERE
        ca.cal_event_id = :event_id
        '.$ca_where.'
    GROUP BY cel.cal_event_list_id
', array(
    ':organization_id'    => $DOM->User->GetOrganizationId(),
    ':mode_communication' => COMM_MODE_TEL,
    ':event_id'           => $post->event_id
));

$automated = $DOM->Database->Query("
    SELECT
        ce.cal_event_id AS id,
        d.dealer_storename AS dealer_name,
        ce.code_event_fmt,
        d.dealer_id,
        sf.id_service_fmt,
        sf.service_fmt_".$lang." AS service_fmt,
        ce.cal_event_automated_agents AS agents,
        ce.cal_event_agents_confirm AS agents_confirm_list
    FROM cal_event AS ce
    INNER JOIN client_action AS ca ON ca.cal_event_id = ce.cal_event_id
    INNER JOIN dealer AS d ON d.dealer_id = ce.dealer_id
    INNER JOIN service_fmt AS sf ON sf.id_service_fmt = ce.id_service_fmt
    WHERE
        ce.is_automated = 1
        AND SUBSTRING(ce.code_event_fmt, 1, 5) = 'CAMA-'
        AND (!(ce.cal_event_flag & 64) OR ce.cal_event_flag = -1)
        AND ce.organization_id = :organization_id
        AND ce.cal_event_id = :event_id
        ".$ca_where."
    GROUP BY d.dealer_id, sf.service_fmt_".$lang."
", array(
    ':organization_id'    => $DOM->User->GetOrganizationId(),
    ':mode_communication' => COMM_MODE_TEL,
    ':event_id'           => $post->event_id
));

$auto_dealer_ids = array();
foreach($tmp_tasks as $k => $task) {
    
    if(!isset($tasks[$task['id']])) {

        $tasks[$task['id']] = array(
            'id'         => $task['id'],
            'name'       => $task['dealer_name'],
            'date_start' => $task['date_start'],
            'date_end'   => $task['date_end'],
            'is_automated'   => $task['is_automated'],
            'lists'      => array(),
            'automated'  => array()
        );
        
        $events[] = array(
            'id'            => $task['id'],
            'name'          => $task['dealer_name'],
            'date_start'    => $task['date_start'],
            'date_end'      => $task['date_end'],
            'is_automated'   => $task['is_automated'],
            'complete_name' => $task['date_start'].' à '.$task['date_end'].' - '.$task['dealer_name'],
        );
    }

    $agents = array();
    $agents_list = trim($task['agents_list']);
    
    if(!empty($agents_list)) {
        $_agents = explode(',', $agents_list);    
        foreach($_agents as $agent) {
            $agents[$agent] = '1';
        }
    }
    
    $agents_confirm = array();
    $agents_confirm_list = trim($task['agents_confirm_list']);
    
    if(!empty($agents_confirm_list)) {
        $t1 = explode(',', $agents_confirm_list);    
        foreach($t1 as $agent) {
            $t2 = explode(':', $agent);
            if(isset($t2[1])) {
                
                if(!isset($agents_confirm[$t2[0]])) {
                    $agents_confirm[$t2[0]] = array();
                }
                $agents_confirm[$t2[0]][$t2[1]] = '1';
            }
        }
    }
    
    $list = array(
        'lid'    => $task['list_id'],
        'name'   => $task['list_name'],
        'agents' => $agents
    );

    $tasks[$task['id']]['lists'][$task['list_id']] = $list;
    
    $arr = array_filter($automated, function($arr) {
        global $task, $auto_dealer_ids;
        return (!in_array($arr['dealer_id'], $auto_dealer_ids) && $arr['dealer_id'] === $task['dealer_id']);
    });
    if(count($arr) > 0) {
        $auto_dealer_ids[] = $task['dealer_id'];
        
        foreach($arr as $a) {
            $list_agents = explode(',', $a['agents']);
            $a['agents'] = array();
            foreach($list_agents as $ag) {
                if(empty($ag)) {continue;}
                
                $a['agents'][$ag] = '1';
            }
            
            $tasks[$task['id']]['automated'][] = $a;
        }
    }
    
    for($i = 0; $i <= 7; $i++) {
        $t = date('Y-m-d', strtotime('+'.$i.' days'));
        if(!isset($agents_confirm[$t])) {
            $tasks[$task['id']]['agents_confirm'][$t] = array();
        }
        else {
            $tasks[$task['id']]['agents_confirm'][$t] = $agents_confirm[$t];
        }
    }
}

$arr = array_filter($automated, function($arr) {
    global $auto_dealer_ids;
    return (!in_array($arr['dealer_id'], $auto_dealer_ids));
});

if(count($arr)) {
    foreach($arr as $a) {
        if(!isset($tasks['auto_'.$a['dealer_id']])) {
            $tasks['auto_'.$a['dealer_id']] = array(
                'id'        => 'auto_'.$a['id'],
                'name'      => $a['dealer_name'],
                'automated' => array(),
                'is_automated' => isset($a['is_automated']) ? $a['is_automated'] : false,
                'lists'     => array(),
                'agents'    => array()
            );
        }
        
        $list_agents = explode(',', $a['agents']);
        $a['agents'] = array();
        foreach($list_agents as $ag) {
            if(empty($ag)) {continue;}
            $a['agents'][$ag] = '1';
        }
        $tasks['auto_'.$a['dealer_id']]['automated'][] = $a;
        
        $agents_confirm = array();
        $agents_confirm_list = trim($a['agents_confirm_list']);
        
        if(!empty($agents_confirm_list)) {
            $t1 = explode(',', $agents_confirm_list);    
            foreach($t1 as $agent) {
                $t2 = explode(':', $agent);
                if(isset($t2[1])) {

                    if(!isset($agents_confirm[$t2[0]])) {
                        $agents_confirm[$t2[0]] = array();
                    }
                    $agents_confirm[$t2[0]][$t2[1]] = '1';
                }
            }
        }
        
        for($i = 0; $i <= 7; $i++) {
            $t = date('Y-m-d', strtotime('+'.$i.' days'));
            if(!isset($agents_confirm[$t])) {
                $tasks['auto_'.$a['dealer_id']]['agents_confirm'][$t] = array();
            }
            else {
                $tasks['auto_'.$a['dealer_id']]['agents_confirm'][$t] = $agents_confirm[$t];
            }
        }
    }
}

$result = array(
    'tasks' => $tasks,
    'events' => $events
);