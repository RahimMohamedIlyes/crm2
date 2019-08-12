<?php

foreach($post->configs as $config) {
    $DOM->Database->Query('
        UPDATE ga_configs
        SET ga_config_value_fr = :value_fr,
            ga_config_value_en = :value_en
        WHERE ga_config_name = :name
    ', array(
        ':name'            => $config->name,
        ':value_fr'        => $config->value_fr,
        ':value_en'        => $config->value_en,
        ':organization_id' => $DOM->User->GetOrganizationId()
    ));
}

foreach($post->eventConfigs as $config) {
    
    $id = $DOM->Database->Query('
        SELECT id
        FROM cal_event_configs
        WHERE cal_event_id = :cal_event_id
            AND name = :name
            AND organization_id = :organization_id
    ', array(
        ':cal_event_id'    => $config->cal_event_id,
        ':name'            => $config->name,
        ':organization_id' => $DOM->User->GetOrganizationId()
    ));
    
    $DOM->Database->Query('
        INSERT INTO cal_event_configs(id, cal_event_id, type, name, value, organization_id)
            VALUES(:id, :cal_event_id, :type, :name, :value, :organization_id)
        ON DUPLICATE KEY UPDATE value=:value
    ', array(
        ':id'              => empty($id) ? '' : $id[0]['id'],
        ':cal_event_id'    => $config->cal_event_id,
        ':type'            => $config->type,
        ':name'            => $config->name,
        ':value'           => $config->value,
        ':organization_id' => $DOM->User->GetOrganizationId()
    ));
}

logUserTransaction('SAVE_CONFIG', NULL, NULL, json_encode($post->configs));