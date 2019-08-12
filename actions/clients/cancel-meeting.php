<?php

$now = date('Y-m-d H:i:s');

$params = array(
    ':client_id' => $post->client->client_id,
    ':organization_id' => $DOM->User->GetOrganizationId()
);

$DOM->Database->Query("
    UPDATE client_rdv
    SET cancelled = 1,
        is_deleted = 1
    WHERE
        client_id = :client_id
        AND organization_id = :organization_id
", $params);

if(!isset($post->from_sheet)) {
    
    $DOM->Database->Query('UPDATE client_action SET removed_from_validation = 1 WHERE client_action_id = :client_action_id', array(
        ':client_action_id' => $post->client->client_action_id
    ));
    
    $DOM->Database->Query('UPDATE client_calling_history SET is_last = 0 WHERE client_action_id = :client_action_id', array(
        ':client_action_id' => $post->client->client_action_id
    ));
    
    $DOM->Database->Query("
        INSERT INTO client_calling_history(client_id, client_action_id, cal_event_id, cal_event_list_id, agent_id, phone_number, status, created_at, organization_id, client_rdv_id, is_last)
        VALUES(:client_id, :client_action_id, :cal_event_id, :cal_event_list_id, :agent_id, :phone_number, :status, :now, :organization_id, :client_rdv_id, :is_last)
    ", array(
        ':client_id'         => $post->client->client_id,
        ':cal_event_list_id' => !empty($post->client->cal_event_list_id) ? $post->client->cal_event_list_id : NULL,
        ':agent_id'          => $DOM->User->GetId(),
        //':phone_number'      => $post->client->confirmation_telephone_preference ? $post->client->confirmation_telephone_preference : 'Inconnu',
        ':phone_number'      => '-',
        ':status'            => 'cancelled',
        ':now'               => $now,
        ':client_action_id'  => $post->client->client_action_id,
        ':cal_event_id'      => $post->client->cal_event_id,
        ':client_rdv_id'      => $post->client->client_rdv_id,
        ':organization_id' => $DOM->User->GetOrganizationId(),
        ':is_last' => 1
    ));
}

$infos = $DOM->Database->Query('
    SELECT 
	d.dealer_storename AS dealer_name,
        a.access_email AS event_director_email,
        ds.salesrep_email AS salesrep_email,
        ca.comment AS comment,
	c.client_name_first AS client_first_name,
	c.client_name_last AS client_last_name,
	cr.rdv_date AS meeting_date_original,
        ds2.salesrep_email AS dealer_salesrep_email2,
        ds3.salesrep_email AS dealer_salesrep_email3,
        ds4.salesrep_email AS dealer_salesrep_email4,
        DATE(ce.cal_datestart) AS date_start,
        DATE(ce.cal_dateend) AS date_end,
        d.dealer_language
    FROM client_rdv AS cr
    INNER JOIN client_action AS ca ON ca.client_action_id = cr.client_action_id
    INNER JOIN `client` AS c ON c.client_id = ca.client_id
    INNER JOIN cal_event AS ce ON ce.cal_event_id = cr.cal_event_id
    LEFT JOIN access AS a ON a.access_id = ce.event_director_id
    LEFT JOIN cal_resource AS calr ON calr.cal_event_id = ce.cal_event_id 
    LEFT JOIN dealer_salesrep AS ds2 ON ds2.dealer_salesrep_id = calr.resource2_id
    LEFT JOIN dealer_salesrep AS ds3 ON ds3.dealer_salesrep_id = calr.resource3_id
    LEFT JOIN dealer_salesrep AS ds4 ON ds4.dealer_salesrep_id = calr.resource4_id
    INNER JOIN dealer AS d ON d.dealer_id = ce.dealer_id
    INNER JOIN dealer_salesrep AS ds ON ds.dealer_salesrep_id = cr.dealer_salesrep_id
    WHERE
        cr.client_rdv_id = :client_rdv_id
        AND cr.organization_id = :organization_id
', array(
    ':client_rdv_id' => $post->client->client_rdv_id,
    ':organization_id' => $DOM->User->GetOrganizationId()
));

$infos = $infos[0];

// Send an alert message to the dealer
$dl = strtolower($infos['dealer_language']) === 'e' ? 'en' : 'fr';
$configs = getAllConfigs($dl);
$message = $configs['ALERT_RDVDATE_CANCELLED'];
$subject = $configs['ALERT_RDVDATE_CANCELLED_SUBJECT'];
$email = $infos['dealer_salesrep_email2'];

$date_original = date('Y-m-d', strtotime($infos['meeting_date_original']));
$date_original .= ' à '.date('H:i', strtotime($infos['meeting_date_original']));

$message = str_replace('[dealer_name]', $infos['dealer_name'], $message);
$message = str_replace('[client_first_name]', $infos['client_first_name'], $message);
$message = str_replace('[client_last_name]', $infos['client_last_name'], $message);
$message = str_replace('[comment]', $infos['comment'], $message);
$message = str_replace('[meeting_date_original]', $date_original, $message);

$subject = str_replace('[dealer_name]', $infos['dealer_name'], $subject);
$subject = str_replace('[date_start]', $infos['date_start'], $subject);
$subject = str_replace('[date_end]', $infos['date_end'], $subject);

$more = array('cc' => array());
if(ENV === 'prod') {
    
    array_push($more['cc'], 
        $infos['event_director_email'],
        $infos['dealer_salesrep_email3'],
        $infos['dealer_salesrep_email4']
    );
}

if(!isset($post->skip_mail) || $post->skip_mail === FALSE) {
    $DOM->Mail->Send(FROM_EMAIL, FROM_NAME, $email, $subject, $message, array(), $more);
}

logUserTransaction('CANCEL_MEETING', 'client_rdv', $post->client->client_rdv_id, NULL);