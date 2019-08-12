<?php

$DOM->Database->Query("
    UPDATE client_action SET reserved_agent_id = :agent_id WHERE client_action_id = :client_action_id
", array(
    ':client_action_id' => $post->client_action_id,
    ':agent_id'         => empty($post->agent_id) ? NULL : $post->agent_id
));

//$DOM->Database->Query("DELETE FROM client_cache AS cc INNER JOIN client_action AS ca ON ca.client_id = cc.client_id WHERE cc.client_id = ca.client_id");