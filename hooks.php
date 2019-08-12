<?php

$min = '';
if(DEBUG_MODE) {
  $min = '.min';
}

$DOM->Theme->AddMeta(array('charset' => 'UTF-8'));

$DOM->Theme->AddStyle('/libraries/jquery-ui-1.11.1/jquery-ui'.$min.'.css');
$DOM->Theme->AddStyle('/libraries/bootstrap-3.1.1-dist/css/bootstrap'.$min.'.css');
$DOM->Theme->AddStyle('/libraries/bootstrap-3.1.1-dist/css/bootstrap-theme'.$min.'.css');
$DOM->Theme->AddStyle('/libraries/silviomoreto-bootstrap-select-5c815e5/bootstrap-select.min.css');
$DOM->Theme->AddStyle('//fonts.googleapis.com/css?family=Droid+Sans:400,700');
$DOM->Theme->AddStyle('//fonts.googleapis.com/css?family=Roboto:400,700,300,100');
$DOM->Theme->AddStyle('/libraries/angular-hotkeys-master/build/hotkeys'.$min.'.css');
$DOM->Theme->AddStyle('/libraries/angular-bootstrap-datetimepicker-master/src/css/datetimepicker.css');
$DOM->Theme->AddStyle('/libraries/font-awesome-4.2.0/css/font-awesome'.$min.'.css');
$DOM->Theme->AddStyle('/libraries/bootstrap-switch-master/dist/css/bootstrap3/bootstrap-switch'.$min.'.css');

$DOM->Theme->AddStyle('https://unpkg.com/ng-table@2.0.2/bundles/ng-table.min.css');

$DOM->Theme->AddStyle('/css/buttons.css');
$DOM->Theme->AddStyle('/css/error.css');
$DOM->Theme->AddStyle('/css/animations.css');
$DOM->Theme->AddStyle('/css/default.css');
$DOM->Theme->AddStyle('/css/login.css');
$DOM->Theme->AddStyle('/css/campaigns.css');
$DOM->Theme->AddStyle('/css/clients.css');
$DOM->Theme->AddStyle('/css/pages.css');
$DOM->Theme->AddStyle('/css/manage/tasks.css');
$DOM->Theme->AddStyle('/css/manage/campaigns.css');
$DOM->Theme->AddStyle('/css/manage/campaigns_schedule.css');
$DOM->Theme->AddStyle('/css/manage/campaigns_add.css');
$DOM->Theme->AddStyle('/css/manage/campaigns_plan.css');
$DOM->Theme->AddStyle('/css/manage/campaigns_scripts.css');
$DOM->Theme->AddStyle('/css/manage/agents.css');
$DOM->Theme->AddStyle('/css/manage/lists.css');
$DOM->Theme->AddStyle('/css/manage/clients.css');
$DOM->Theme->AddStyle('/css/manage/configurations.css');
$DOM->Theme->AddStyle('/css/manage/redistributions.css');
$DOM->Theme->AddStyle('/css/manage/stats.css');
$DOM->Theme->AddStyle('/css/manage/alerts.css');
$DOM->Theme->AddStyle('/css/manage/emails.css');
$DOM->Theme->AddStyle('/css/manage/tools.css');
$DOM->Theme->AddStyle('/css/search-clients.css');
$DOM->Theme->AddStyle('/css/export-lists.css');
$DOM->Theme->AddStyle('/css/confirm-meetings.css');
$DOM->Theme->AddStyle('/css/chat.css');
$DOM->Theme->AddStyle('/css/twilio.css');

$DOM->Theme->AddScript('/libraries/jquery-2.1.1.min.js');
$DOM->Theme->AddScript('/libraries/jquery-ui-1.11.1/jquery-ui'.$min.'.js');
$DOM->Theme->AddScript('/libraries/lodash.min.js');
$DOM->Theme->AddScript('/libraries/bootstrap-3.1.1-dist/js/bootstrap'.$min.'.js');
$DOM->Theme->AddScript('/libraries/silviomoreto-bootstrap-select-5c815e5/bootstrap-select.min.js');
$DOM->Theme->AddScript('/libraries/angular-1.2.16/angular'.$min.'.js');
$DOM->Theme->AddScript('/libraries/angular-1.2.16/angular-animate'.$min.'.js');
$DOM->Theme->AddScript('/libraries/angular-1.2.16/angular-route'.$min.'.js');
$DOM->Theme->AddScript('/libraries/angular-1.2.16/angular-cookies'.$min.'.js');
$DOM->Theme->AddScript('/libraries/angular-1.2.16/angular-sanitize'.$min.'.js');
$DOM->Theme->AddScript('/libraries/angular-file-upload-master/dist/angular-file-upload-html5-shim'.$min.'.js');
$DOM->Theme->AddScript('/libraries/angular-file-upload-master/dist/angular-file-upload'.$min.'.js');
$DOM->Theme->AddScript('/libraries/angular-hotkeys-master/build/hotkeys'.$min.'.js');
$DOM->Theme->AddScript('/libraries/ui-bootstrap-tpls-0.12.0.min.js');
$DOM->Theme->AddScript('/libraries/moment.js');
$DOM->Theme->AddScript('/libraries/twilio.js');
//$DOM->Theme->AddScript('/libraries/ng-table.js');
$DOM->Theme->AddScript('/libraries/bootbox.min.js');
$DOM->Theme->AddScript('/libraries/ngBootbox-master/dist/ngBootbox.min.js');
$DOM->Theme->AddScript('/libraries/ckeditor/ckeditor.js');
$DOM->Theme->AddScript('/libraries/ui-sortable-master/src/sortable.js');
$DOM->Theme->AddScript('/libraries/jQuery-Mask-Plugin-master 2/src/jquery.mask.js');
$DOM->Theme->AddScript('/libraries/konami-code-master/src/jquery.konami'.$min.'.js');
$DOM->Theme->AddScript('/libraries/Fixed-Header-Table-master/jquery.fixedheadertable'.$min.'.js');
$DOM->Theme->AddScript('/libraries/bootstrap-switch-master/dist/js/bootstrap-switch'.$min.'.js');
$DOM->Theme->AddScript('/libraries/angular-bootstrap-switch-develop/dist/angular-bootstrap-switch'.$min.'.js');
$DOM->Theme->AddScript('/libraries/twilio.js');
$DOM->Theme->AddScript('https://unpkg.com/ng-table@2.0.2/bundles/ng-table.min.js');

//$DOM->Theme->AddScript(NODEJS_SERVER.'/socket.io/socket.io.js');
$DOM->Theme->AddScript('https://maps.googleapis.com/maps/api/js?key=AIzaSyBXBXHxrJbp1uJ_xeCs-XINUl8RVgpGZfs&signed_in=true&libraries=places');
$DOM->Theme->AddScript('/js/app.js');
$DOM->Theme->AddScript('/js/app.interceptor.js');
$DOM->Theme->AddScript('/js/app.filters.js');
$DOM->Theme->AddScript('/js/login.js');
$DOM->Theme->AddScript('/js/campaigns.js');
$DOM->Theme->AddScript('/js/clients.js');
$DOM->Theme->AddScript('/js/manage/tasks.js');
$DOM->Theme->AddScript('/js/manage/campaigns.js');
$DOM->Theme->AddScript('/js/manage/campaigns_schedule.js');
$DOM->Theme->AddScript('/js/manage/campaigns_add.js');
$DOM->Theme->AddScript('/js/manage/campaigns_plan.js');
$DOM->Theme->AddScript('/js/manage/campaigns_scripts.js');
$DOM->Theme->AddScript('/js/manage/agents.js');
$DOM->Theme->AddScript('/js/manage/lists.js');
$DOM->Theme->AddScript('/js/manage/clients.js');
$DOM->Theme->AddScript('/js/manage/configurations.js');
$DOM->Theme->AddScript('/js/manage/redistributions.js');
$DOM->Theme->AddScript('/js/manage/stats.js');
$DOM->Theme->AddScript('/js/manage/emails.js');
$DOM->Theme->AddScript('/js/manage/tools.js');
$DOM->Theme->AddScript('/js/search-clients.js');
$DOM->Theme->AddScript('/js/add-client.js');
$DOM->Theme->AddScript('/js/export-lists.js');
$DOM->Theme->AddScript('/js/confirm-meetings.js');
$DOM->Theme->AddScript('/js/app.socket.js');
$DOM->Theme->AddScript('/js/app.sounds.js');
$DOM->Theme->AddScript('/js/app.directives.js');
$DOM->Theme->AddScript('/js/app.twilio.js');

$DOM->Settings->Set('user_language', 'fr');

if($DOM->User->IsLogged()) {
  
    $user = $DOM->User->Get();
    $DOM->Settings->Set('logged', true);
    $DOM->Settings->Set('in_training', (bool) $_SESSION['in_training']);
    $DOM->Settings->Set('in_dev', ENV === 'dev');
    $DOM->Settings->Set('user', $user);
    $DOM->Settings->Set('user_language', strtolower($DOM->User->GetLanguage()));
}

global $final_status;
$DOM->Settings->Set('server_datetime', date('Y-m-d H:i:s'));
$DOM->Settings->Set('status', getAllStatus());
$DOM->Settings->Set('finalStatus', $final_status);
$DOM->Settings->Set('labels', getAllLabels());
$DOM->Settings->Set('commit', getGitCommit());
$DOM->Settings->Set('nodejs_server', NODEJS_SERVER);

$DOM->Settings->LoadForJS();