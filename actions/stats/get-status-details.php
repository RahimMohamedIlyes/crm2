<?php

$lang = $DOM->User->GetLanguage();
$post->to_csv = isset($post->to_csv) ? $post->to_csv : 0;
$id_list = preg_replace('/[^0-9,]+/', '', $post->list);
$id_list = '('.preg_replace('/\,/','),(', $id_list).')';
$path = DOM_CMS_ROOT;

if(endsWith($id_list, ',()')) {   
    $id_list = substr($id_list, 0, -3);
}

/* create a temporary table for IDs */
$tmp_table_name = 'stats_id_list_'.date('YmdHis');

$DOM->Database->Query("
    CREATE TABLE ".$tmp_table_name." (client_action_id int PRIMARY KEY)");

$DOM->Database->Query("
    INSERT INTO ".$tmp_table_name." VALUES ".$id_list);

$select = "ca.client_action_id,
        c.client_name_first AS first_name,
        c.client_name_last AS last_name,
        cr.rdv_date AS meeting_date,
        ca.postpone_date,
        CONCAT(a.first_name, ' ', a.last_name) AS agent_name,
        a.aid AS agent_id,
        d.dealer_storename AS dealer_name,
        ct.client_type_".$lang." AS type,
        MAX(cch.created_at) AS created_at";

if($post->to_csv == 1) {
    $select = "cr.client_rdv_id AS rdv_id, cr.*, c.*, ca.*, ce.*, d.*, cv.*";
}

$status_details = $DOM->Database->Query("
    SELECT ".$select."
    FROM client_action AS ca
    INNER JOIN `client` AS c ON c.client_id = ca.client_id
    INNER JOIN cal_event AS ce ON ce.cal_event_id = ca.cal_event_id
    INNER JOIN dealer AS d ON d.dealer_id = ce.dealer_id
    INNER JOIN ".$tmp_table_name." AS tmp ON tmp.client_action_id = ca.client_action_id
    LEFT JOIN client_type AS ct ON ct.client_type = ca.client_type
    LEFT JOIN client_calling_history AS cch ON cch.client_action_id = ca.client_action_id
    LEFT JOIN client_rdv AS cr ON cr.client_action_id = ca.client_action_id AND cr.is_deleted = 0
    LEFT JOIN client_vehicule AS cv ON cv.client_vehicule_id = ca.client_vehicule_id
    LEFT JOIN agents AS a ON a.aid = ca.reserved_agent_id
    WHERE
        ca.organization_id = :organization_id
    GROUP BY ca.client_action_id
", array(
    ':organization_id' => $DOM->User->GetOrganizationId()
));

$DOM->Database->Query("
    DROP TABLE ".$tmp_table_name);

if($post->to_csv == 1) {
    
    if(count($status_details) === 0) {
        return null;
    }

    ob_start();
    $df = fopen("php://output", 'w');
    $path = DOM_CMS_ROOT.'tmp/stats-status-details.'.date('Y-m-d_H-i-s').'.csv';
    fputcsv($df, array_keys(reset($status_details)));
    foreach($status_details as $row) {
        fputcsv($df, $row);
    }
    
    fclose($df);
    
    $out = ob_get_clean();
    file_put_contents($path, $out);
}

$result = array(
    'status_details' => $status_details,
    'path' => getWebpath($path)
);