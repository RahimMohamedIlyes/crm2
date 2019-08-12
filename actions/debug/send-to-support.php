<?php

$DOM->Mail->Send('no-reply@fmt2001.net', 'Groupe FMT 2001', DEV_EMAIL_DUMP, 'Groupe FMT 2001: An error occured!', json_encode($post->response), array(), array(
    'skip-cc' => true,
    'skip-log' => true
));