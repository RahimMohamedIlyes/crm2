<?php

$configs = $DOM->Database->Query('
    SELECT *
    FROM cal_event_configs
    WHERE organization_id = :organization_id
        AND cal_event_id = :cal_event_id
', array(
    ':cal_event_id' => $post->cal_event_id,
    ':organization_id' => $DOM->User->GetOrganizationId()
));

$sip_configs = $DOM->Database->Query('
    SELECT ext.*
    FROM sip_extensions as ext
        LEFT JOIN cal_event AS ce ON ce.cal_event_id = :cal_event_id
        LEFT JOIN dealer AS d ON ce.dealer_id = d.dealer_id
    WHERE  (
        ext.cal_event_id = :cal_event_id
            OR (ext.cal_event_id IS NULL AND ce.dealer_id = ext.dealer_id)
            OR (ext.cal_event_id IS NULL AND ext.dealer_id IS NULL AND d.manu_id = ext.manu_id)
            OR COALESCE(ext.manu_id,ext.dealer_id,ext.cal_event_id,0) = 0
        )
        AND ext.is_deleted = 0
    ORDER BY ext.cal_event_id DESC, ext.dealer_id DESC, ext.manu_id DESC
    LIMIT 1
', array(
    ':cal_event_id' => $post->cal_event_id
));

/*$defaultConfigs = [
    ['sip', 9, 'NUMBER']
];*/
$defaultConfigs = [
    ['sip', $sip_configs[0]['phone_extn'],'NUMBER']
];
foreach($defaultConfigs as $defaultConfig) {
    $found = false;
    
    foreach($configs as $config) {
        if($config['name'] === $defaultConfig[0]) {
            $found = true;
            break;
        }
    }
    if(!$found) {
        array_push($configs, [
            'name' => $defaultConfig[0],
            'value' => $defaultConfig[1],
            'type' => $defaultConfig[2]
        ]);
    }
}

foreach($configs as $key => $config) {
    $configs[$key]['cal_event_id'] = $post->cal_event_id;
    if($config['type'] === 'NUMBER') {
        $configs[$key]['value'] = (float) $config['value'];
    }
}

$result = array(
    'configs' => $configs
);