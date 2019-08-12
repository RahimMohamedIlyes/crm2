<?php

$today = date('Y-m-d');
$user = $DOM->User->Get();
$is_agent = $user->is_agent;
$lang = $DOM->User->GetLanguage();

$where = '';
if($is_agent) {
    $where .= '(FIND_IN_SET(CONCAT(DATE_FORMAT(cr.rdv_date, "%Y-%m-%d"), :agent_confirm), ce.cal_event_agents_confirm)
        )
        AND (';
}

/*ibm*/
$where .= ' DATE(cr.rdv_date) >= CURRENT_DATE()
            AND cr.cancelled = 0
            AND cr.confirmed = 0
            AND cr.must_confirm = 1
            AND cr.is_deleted = 0
            AND cr.organization_id = :organization_id
            AND cr.client_rdv_id = (SELECT client_rdv_id FROM client_rdv WHERE client_id = cr.client_id ORDER BY client_rdv_id DESC LIMIT 1)
            AND (cmc.id_mode_communication IN (1) OR cmc.id_mode_communication is null)';

if($is_agent) {
    $where .= ')';
}

$clients = $DOM->Database->Query("
        SELECT * FROM (SELECT
        cr.client_rdv_id,
        cr.rdv_date AS meeting_datetime,
        cr.confirmed,
        ce.is_automated,
        ca.NumeroReferenceActivite,
        cr.confirmation_telephone_preference,
        d.dealer_storename AS dealer_name,
    DATE_FORMAT(cr.rdv_date, '%Y-%m-%d') AS meeting_date,
    DATE_FORMAT(cr.rdv_date, '%k:%i') AS meeting_hour,
        c.Genre AS 'gender',
        ca.client_action_id AS client_action_id,
        c.client_id,
    c.client_name_first AS first_name,
    c.client_name_last AS last_name,
        c.client_language AS language,
        c.client_phone1 AS 'phone1',
        ca.CommunicationBits AS 'communication_bits',
        c.client_phone2 AS 'phone2',
        c.client_phone2_ext AS 'phone2_ext',
        c.client_phone3 AS 'phone3',
        CASE WHEN 
                DATE(cr.rdv_date) <= DATE(ce.cal_dateend)
                AND DATE(cr.rdv_date) >= DATE(ce.cal_datestart)
            THEN a.access_name
            ELSE calr.personne_resource
            END AS director_name,
        DATE(ce.cal_datestart) AS event_date_start,
        DATE(ce.cal_dateend) AS event_date_end,
        ce.cal_event_id,
        sf.service_fmt_".$lang." AS service_type,
        CONCAT(ds2.salesrep_first, ' ', ds2.salesrep_last) AS seller_name,
        DATE(ca.time) AS event_auto_date,
        ext.phone_extn AS sip_phone_extn
    FROM client_rdv AS cr
    INNER JOIN cal_event AS ce ON ce.cal_event_id = cr.cal_event_id
    INNER JOIN client_action AS ca ON ca.client_action_id = cr.client_action_id
    INNER JOIN `client` AS c ON c.client_id = cr.client_id
    LEFT JOIN access AS a ON a.access_id = ce.event_director_id
    LEFT JOIN cal_resource AS calr ON calr.cal_event_id = ce.cal_event_id 
    INNER JOIN dealer AS d ON d.dealer_id = ce.dealer_id
    LEFT JOIN dealer_salesrep AS ds ON ds.dealer_salesrep_id = ce.event_director_id
    LEFT JOIN service_fmt AS sf ON sf.id_service_fmt = ce.id_service_fmt
    LEFT JOIN client_rdv_sellers AS crs ON crs.client_rdv_id = cr.client_rdv_id
    LEFT JOIN dealer_salesrep AS ds2 ON ds2.dealer_salesrep_id = crs.dealer_salesrep_id
        LEFT JOIN sip_extensions as ext ON (
        ext.cal_event_id = cr.cal_event_id
            OR (ext.cal_event_id IS NULL AND ce.dealer_id = ext.dealer_id)
            OR (ext.cal_event_id IS NULL AND ext.dealer_id IS NULL AND d.manu_id = ext.manu_id)
            OR COALESCE(ext.manu_id,ext.dealer_id,ext.cal_event_id,0) = 0
        )
    LEFT JOIN client_mode_comm as cmc ON cmc.client_id = c.client_id
    WHERE ".$where."
    ORDER BY cr.client_rdv_id, ext.cal_event_id DESC, ext.dealer_id DESC, ext.manu_id DESC) AS t
    GROUP BY t.client_rdv_id
    ORDER BY t.meeting_datetime
    LIMIT 1000
", array(
    ':agent_confirm'      => ':' . $DOM->User->GetId(),
    ':mode_communication' => COMM_MODE_TEL,
    ':organization_id' => $DOM->User->GetOrganizationId()
));

$client_ids = array();
foreach($clients as $k => $client) {
    
    $communications = ReadCommunicationBits($client['communication_bits']);
    unset($client['communication_bits']);
    $clients[$k] = array_merge($client, $communications);
    array_push($client_ids, $client['client_id']);
}

if(count($client_ids) > 0) {
    $memos = $DOM->Database->Query('
        SELECT *
        FROM client_memos AS cm
        WHERE
            cm.client_id IN(' . implode(',', $client_ids) . ')
            AND cm.organization_id = :organization_id
        ORDER BY
            cm.created_at DESC
    ', array(
        ':organization_id' => $DOM->User->GetOrganizationId()
    ));
}

foreach($memos as $mk => $memo) {
    foreach($clients as $ck => $client) {
        if($client['client_id'] === $memo['client_id']
        && $client['cal_event_id'] === $memo['cal_event_id']
        && $client['NumeroReferenceActivite'] === $memo['NumeroReferenceActivite']) {
            
            if(!isset($clients[$ck]['memos'])) {
                $clients[$ck]['memos'] = array();
            }
            
            $clients[$ck]['memos'][] = $memo;
        }
    }
}

$result = array(
    'clients' => $clients
);