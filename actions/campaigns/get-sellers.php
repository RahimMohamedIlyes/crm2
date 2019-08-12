<?php

$sellers = $DOM->Database->Query("
    SELECT 
        ds.dealer_salesrep_id,
        CONCAT(ds.salesrep_first, ' ', ds.salesrep_last) AS name,
        ds.salesrep_first,
        ds.salesrep_last
    FROM cal_event AS ce
    LEFT JOIN dealer AS d ON d.dealer_id = ce.dealer_id
    LEFT JOIN dealer_salesrep AS ds ON ds.dealer_id = d.dealer_id
    WHERE ce.cal_event_id = :cal_event_id
    ORDER BY ds.salesrep_first, ds.salesrep_last
", array(
    ':cal_event_id' => $post->campaign_id
));

$result = array(
    'sellers' => $sellers
);