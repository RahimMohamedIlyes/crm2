SELECT cal_event_id
FROM cal_event
WHERE is_automated = 1
    AND SUBSTRING(code_event_fmt, 1, 5) = 'CAMA-'