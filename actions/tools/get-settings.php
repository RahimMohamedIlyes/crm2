<?php

$lang = $DOM->User->GetLanguage();
$settings = $DOM->Database->Query("SELECT ts.* FROM twilio_settings AS ts INNER JOIN twilio_accounts AS ta ON ta.id = ts.twilio_account_id WHERE ts.is_deleted = 0 AND ta.organization_id = :organization_id",     
        [
            ':organization_id'=> $DOM->User->GetOrganizationId()
        ]
        );

$result = array(
    'settings' => $settings
);