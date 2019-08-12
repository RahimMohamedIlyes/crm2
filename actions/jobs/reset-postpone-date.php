<?php

$DOM->Database->Query("
    UPDATE client_action SET postpone_date = NULL WHERE DATE(postpone_date) < CURRENT_DATE()
");