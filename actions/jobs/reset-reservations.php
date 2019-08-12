<?php

$DOM->Database->Query("
    UPDATE client_action SET reserved_agent_id = NULL WHERE organization_id IN (1, 9);
");