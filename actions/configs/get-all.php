<?php

$configs = $DOM->Database->Query('
    SELECT
        ga_config_id AS id,
        ga_config_type AS type,
        ga_config_name AS name,
        ga_config_datas AS datas,
        ga_config_title AS title,
        ga_config_value_fr AS value_fr,
        ga_config_value_en AS value_en
    FROM ga_configs
    WHERE organization_id = :organization_id
', array(
    ':organization_id' => $DOM->User->GetOrganizationId()
));

foreach($configs as $k => $config) {
    if(!empty($config['datas'])) {
        $configs[$k]['datas'] = explode(',', $config['datas']);
    }
    else {
        $configs[$k]['datas'] = array();
    }
}

$result = array(
    'configs' => $configs
);