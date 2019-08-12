<?php

$DOM->Database->Query("
    UPDATE cal_event_lists SET cal_event_list_agents = NULL WHERE organization_id IN (1, 9);
    UPDATE cal_event SET cal_event_automated_agents = NULL WHERE organization_id IN (1, 9);
");