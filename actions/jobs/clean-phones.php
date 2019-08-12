<?php

$DOM->Database->Query("
    UPDATE `client` SET client_phone1_clean = regex_replace('[^0-9]', '', client_phone1) WHERE client_phone1_clean IS NULL;
    UPDATE `client` SET client_phone2_clean = regex_replace('[^0-9]', '', client_phone2) WHERE client_phone2_clean IS NULL;
    UPDATE `client` SET client_phone3_clean = regex_replace('[^0-9]', '', client_phone3) WHERE client_phone3_clean IS NULL;
");