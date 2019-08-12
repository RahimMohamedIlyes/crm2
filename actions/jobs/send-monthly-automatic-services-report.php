<?php

$services = q('automatic-services.get-all');
foreach($services as $service) {
    file_get_contents($webpath.'?action=report/automatic-services&id='.$service['cal_event_id']);
}