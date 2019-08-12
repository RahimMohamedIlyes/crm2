<?php

$params = array(
    ':client_action_id' => $post->alert->client_action_id
);

$DOM->Database->Query("
    UPDATE client_action
    SET dismiss_alert = 1
    WHERE
        client_action_id = :client_action_id
", $params);