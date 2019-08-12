<?php

$lang = $DOM->User->GetLanguage();

$types = $DOM->Database->Query("
    SELECT 
        DISTINCT(client_type_".$lang.") AS client_type_fr,
        client_type AS type
    FROM client_type
");

$result = array(
    'types' => $types
);