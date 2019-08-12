<?php

$agents = array();
$datas = $DOM->Database->Query('
    SELECT
        aid,
        username,
        first_name,
        last_name,
        CONCAT(first_name, " ", last_name) AS complete_name,
        email,
        permission_bits,
        in_training,
        has_inbound,
        is_active,
        is_supervisor,
        is_admin,
        is_system,
        can_see_alerts,
        can_sip
    FROM `agents`
    WHERE organization_id = :organization_id
    ORDER BY first_name, last_name
', array(
    ':organization_id' => $DOM->User->GetOrganizationId()
));

foreach($datas as $k => $v) {
    $datas[$k]['permissions'] = ReadPermissions($v['permission_bits']);
    unset($datas[$k]['permission_bits']);
    $datas[$k]['is_logged'] = false;
    $datas[$k]['messages'] = array();
    
    if(!$datas[$k]['is_supervisor'] && !$datas[$k]['is_admin']) {
        $datas[$k]['is_agent'] = '1';
    }
    else {
        $datas[$k]['is_agent'] = '0';
    }
}

$result = $datas;