<?php

$DOM->Database->Query("
    UPDATE client_action SET reserved_agent_id = :agent_id WHERE client_action_id = :client_action_id
", array(
    ':client_action_id' => $post->alert->client_action_id,
    ':agent_id'         => $post->agent_id
));