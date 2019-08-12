<?php

if (!isset($post->user)) {
    throw new Exception('SERVER_ERROR');
}

$remember = isset($post->user->remember) ? $post->user->remember : FALSE;
$success = $DOM->User->Connect($post->user->username, $post->user->password, TRUE, $remember);

if (!$success) {
    $result = 'NO_MATCH';
}
else {

    $user = $DOM->User->Get();
    
    if (!$user) {
        $success = FALSE;
        $result = 'USER_NOT_FOUND';
    }
    else {
        $result = array(
            'user_language' => $DOM->User->GetLanguage(),
            'user_infos'    => $user,
        );
        
        $result['user_infos']->ip_not_authorized = $_SESSION['ip_not_authorized'];
    }

    logUserTransaction('LOGIN', 'agents', $DOM->User->GetId(), NULL);
}