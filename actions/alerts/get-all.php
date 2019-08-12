<?php

$lang = $DOM->User->GetLanguage();

$lost_postponed = $DOM->Database->Query("
    SELECT *
    FROM tmp_alerts
    WHERE organization_id = :organization_id
", array(
    ':organization_id' => $DOM->User->GetOrganizationId()
));

$result = array(
    'lost_postponed' => $lost_postponed
);