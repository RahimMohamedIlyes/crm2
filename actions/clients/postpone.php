<?php

$postpone_date = $post->date;

$DOM->Database->Query('
    UPDATE client_action
    SET 
        postpone_date = :postpone_date
        '.(!$post->is_viewing_client ? ', reserved_agent_id = :agent_id' : '').'
    WHERE client_action_id = :client_action_id
', array(
    ':postpone_date' => $postpone_date,
    ':client_action_id' => $post->client->client_action_id,
    ':agent_id' => $DOM->User->GetId()
));

logUserTransaction('POSTPONE_CLIENT', 'client_action', $post->client->client_action_id, NULL);