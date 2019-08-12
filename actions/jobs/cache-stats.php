<?php

$url = 'http://'.$_SERVER['HTTP_HOST'].'/call.php';
#die(var_dump($_SERVER));
$options = array(
    'http' => array(
        'header'  => "Content-type: application/x-www-form-urlencoded\r\n",
        'method'  => 'POST',
        'content' => http_build_query(array(
            'action' => 'stats/get-all',
            'tab' => 'event'
        )),
    ),
);
$context  = stream_context_create($options);
$result = file_get_contents($url, FALSE, $context);

var_dump($result);