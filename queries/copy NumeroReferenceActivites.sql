UPDATE client_calling_history AS cch
INNER JOIN client_action AS ca ON ca.client_action_id = cch.client_action_id
SET cch.NumeroReferenceActivite = ca.NumeroReferenceActivite
WHERE cch.client_action_id = ca.client_action_id
	AND ca.NumeroReferenceActivite != '0'
	
	
	
UPDATE client_memos AS cch
INNER JOIN client_action AS ca ON ca.client_id = cch.client_id
SET cch.NumeroReferenceActivite = ca.NumeroReferenceActivite
WHERE ca.NumeroReferenceActivite != '0'



UPDATE client_comments AS cch
INNER JOIN client_action AS ca ON ca.client_id = cch.client_id AND ca.cal_event_id = cch.cal_event_id
SET cch.NumeroReferenceActivite = ca.NumeroReferenceActivite
WHERE ca.NumeroReferenceActivite != '0'



UPDATE client_calling_sessions AS cch
INNER JOIN client_action AS ca ON ca.client_action_id = cch.client_action_id
SET cch.NumeroReferenceActivite = ca.NumeroReferenceActivite
WHERE ca.NumeroReferenceActivite != '0'



UPDATE client_rdv AS cch
INNER JOIN client_action AS ca ON ca.client_action_id = cch.client_action_id
SET cch.NumeroReferenceActivite = ca.NumeroReferenceActivite
WHERE ca.NumeroReferenceActivite != '0'



UPDATE client_rdv_sellers AS cch
INNER JOIN client_action AS ca ON ca.client_action_id = cch.client_action_id
SET cch.NumeroReferenceActivite = ca.NumeroReferenceActivite
WHERE ca.NumeroReferenceActivite != '0'