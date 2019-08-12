SELECT
    ce.cal_event_id AS id,
    d.dealer_id,
    d.dealer_storename AS dealer_name,
    sf.service_fmt_fr AS service_fmt
FROM cal_event AS ce
INNER JOIN dealer AS d ON d.dealer_id = ce.dealer_id
INNER JOIN service_fmt AS sf ON sf.id_service_fmt = ce.id_service_fmt
WHERE
    ce.cal_event_id = :cal_event_id