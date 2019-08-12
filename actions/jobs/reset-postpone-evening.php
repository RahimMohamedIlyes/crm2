<?php

$DOM->Database->Query("
    UPDATE client_action SET postpone_evening = 0
");