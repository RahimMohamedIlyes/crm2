<?php

$attachments = array();
$more = array();

if(!empty($post->email->fullpath)) {
    $attachments[] = array(
        'path' => $post->email->fullpath,
        'filename' => getFilename($post->email->fullpath)
    );
}

if(!empty($post->email->cc)) {
    $more['cc'] = array();
    foreach($post->email->cc as $cc) {
        $more['cc'][] = $cc;
    }
}

$DOM->Mail->Send(FROM_EMAIL, FROM_NAME, $post->email->to, $post->email->subject, $post->email->body, $attachments, $more);

$result = 200;