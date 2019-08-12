<?php

$lang = $DOM->User->GetLanguage();

$likes = '';
$k_phone = '';
$keywords_match = '';
$keywords = strtolower(trim(addslashes($post->keywords)));
$phoneNumber = preg_replace('/[^0-9]/', '', trim(isset($post->phone_number) ? $post->phone_number : ''));
$code = trim(isset($post->code) ? $post->code : '');
$mode = isset($post->mode) ? $post->mode : '';
$vin = isset($post->vin) ? $post->vin : '';

if(!empty($keywords)) {
    
    // Ugly fix to find phone numbers with an hyphen (-)
    if(preg_replace('/[^a-zA-Z]/', '', trim($keywords)) === '') {
        $keywords = preg_replace('/[^0-9- ]/', '', trim($keywords));
        $keywords = str_replace('-', ' ', $keywords);
    }
    
    $k_phone = preg_replace('/[^0-9]/', '', trim($keywords));
    
    foreach(explode(' ', $keywords) AS $k) {
        
        $k = trim($k);
        $k = str_replace('(', '', $k);
        $k = str_replace('-', ' ', $k);
        $k = str_replace(')', '', $k);
        if(!empty($k) && strlen($k) > 1) {
            $likes .= 'ca.access_code LIKE "'.$k.'" OR ';
            
            if(strpos($k, '-')) {
                $keywords_match .= '"'.$k.'"';
            }
            else {
                $keywords_match .= '+'.$k.'* ';
            }
        }
    }
}

$likes = substr($likes, 0, -4);
$keywords_match = trim($keywords_match);
$keyword_phone = '%'.$k_phone.'%';

$where_phone = '';
if(!empty($k_phone) && strlen($k_phone) >= 7 && strlen($k_phone) <= 10) {
    $where_phone = 'OR c.client_phone1_clean LIKE :keyword_phone
                    OR c.client_phone2_clean LIKE :keyword_phone
                    OR c.client_phone3_clean LIKE :keyword_phone';
}

// TOFIX: This is hackable:
$clients = $DOM->Database->Query("
    SELECT
        c.client_id AS id,
        ce.cal_event_id,
        ".(!empty($keywords_match) ? "MATCH(c.client_name_last, c.client_name_first, c.client_phone1, c.client_phone2, c.client_phone3) AGAINST('".$keywords."' IN BOOLEAN MODE) AS relevance," : "")."
        ca.client_action_id AS client_action_id,
        c.client_name_last AS last_name,
        c.client_name_first AS first_name,
        c.client_phone1 AS phone_home,
        c.client_phone2 AS phone_office,
        c.client_phone2_ext AS phone_office_ext,
        c.client_phone3 AS phone_mobile,
        cv.MarqueVehicule AS \"car_brand\",
        cv.ModeleVehicule AS \"car_model\",
        cv.AnneeVehicule AS \"car_year\",
        ca.access_code AS code,
        ca.ModeCommunication AS communication_mode,
        ca.CommunicationBits AS 'communication_bits',
        d.dealer_id,
        d.dealer_storename AS event_name,
        ca.client_type,
        sf.service_fmt_".$lang." AS service_fmt,
        c.PreferenceTelephone AS telephone_preference,
        DATE(ce.cal_datestart) AS event_date_start,
        DATE(ce.cal_dateend) AS event_date_end,
        ce.is_automated,
        DATE(ca.time) AS event_auto_date
    FROM `client_action` AS ca
    INNER JOIN client AS c ON c.client_id = ca.client_id
    INNER JOIN cal_event AS ce ON ce.cal_event_id = ca.cal_event_id
    INNER JOIN service_fmt AS sf ON sf.id_service_fmt = ce.id_service_fmt
    INNER JOIN dealer AS d ON d.dealer_id = ce.dealer_id
    INNER JOIN client_vehicule AS cv ON cv.client_vehicule_id = ca.client_vehicule_id
    WHERE (
            ".(!empty($keywords_match) ? "(MATCH (c.client_name_last, c.client_name_first, c.client_phone1, c.client_phone2, c.client_phone3) AGAINST('".$keywords_match."' IN BOOLEAN MODE) " . $where_phone . ") OR " . $likes : "")."
            ".(!empty($keywords_match) && !empty($phoneNumber) ? " OR " : "")."
            ".(!empty($phoneNumber) ? "c.client_phone1_clean = '".$phoneNumber."'
                    OR c.client_phone2_clean = '".$phoneNumber."'
                    OR c.client_phone3_clean = '".$phoneNumber."'" : "")
            .""
            .((!empty($keywords_match) || !empty($phoneNumber)) && !empty($code) ? " OR " : "")
            .""
            .(!empty($code) ? "ca.access_code = '".$code."'" : "")
            .""
            .((!empty($keywords_match) || !empty($phoneNumber)) && !empty($vin) ? " OR " : "")
            .""
            .(!empty($vin) ? "cv.VINVehicule = '".$vin."'" : "")
            
            ."
        )
        AND (
            (
                DATE(ce.cal_datestart) <= :date_end
                AND DATE(ce.cal_datestart) >= :date_start
            )
            OR
            (
                DATE(ce.cal_dateend) >= :date_start
                AND DATE(ce.cal_dateend) <= :date_end
            )
            OR ce.is_automated = 1
        )
        ".(isset($post->mode) ? 'AND ca.ModeCommunication = :mode' : '')."
        AND (!(ce.cal_event_flag & 64) OR ce.cal_event_flag = -1)
        AND ca.organization_id = :organization_id
    ORDER BY ce.cal_dateend DESC,
        ".(!empty($keywords_match) ? "relevance DESC," : "")."
        c.client_id
    LIMIT 250
", array(
    ':keyword_phone' => $keyword_phone,
    ':date_start'    => $post->date_start,
    ':date_end'      => $post->date_end,
    ':phone_number'  => $phoneNumber,
    ':code'          => $code,
    ':mode'          => $mode,
    ':vin'          => $vin,
    ':organization_id' => $DOM->User->GetOrganizationId()
));

$dealers = array();
$tmp_dealers = array();


foreach($clients as $k => $client) {
    $communications = ReadCommunicationBits($client['communication_bits']);
    unset($client['communication_bits']);
    $clients[$k] = array_merge($client, $communications);
    
    $tmp_dealers[$client['cal_event_id']] = array(
        'start_date' => $client['event_date_start'],
        'end_date' => $client['event_date_end'],
        'title' => $client['event_name']
    );
}
foreach($tmp_dealers as $k => $d) {
    $dealers[] = array(
        'id'           => $k,
        'display_name' => ($d['start_date'] ? $d['start_date'] . ' au ' . $d['end_date'] : 'Service automatisé') . ' - ' . $d['title'],
        'title'        => $d['title']
    );
}

logUserTransaction('SEARCH_CLIENTS', NULL, NULL, $post->keywords);

$result = array(
    'clients' => $clients,
    'dealers' => $dealers
);