<?php

$lang = $DOM->User->GetLanguage();
$accounts = $DOM->Database->Query("SELECT * FROM twilio_accounts WHERE is_deleted = 0 AND organization_id = :organization_id",     
        [
            ':organization_id'=> $DOM->User->GetOrganizationId()
        ]
        );

$result = array(
    'accounts' => $accounts
);