<?php

/**
* 1. L'agent qui a fait le report s'il travaille sur la liste actuelle du client
* 2. Un autre agent qui travaille aussi sur cette liste
* 3. L'agent qui a fait le report s'il travaille sur le même événement
* 4. Un autre agent qui travaille sur le même événement.
*/
if(!$is_auto) {

   $agent_cal_event_ids = $DOM->Database->Query('
       SELECT GROUP_CONCAT(DISTINCT cal_event_id) AS ids
       FROM cal_event_lists
       WHERE FIND_IN_SET(:agent_id, cal_event_list_agents)
   ', array(
       ':agent_id' => $agent_id
   ));

   if(count($agent_cal_event_ids) > 0) {

       // Try to find clients that are in another lists affected to the agent
       // and if there's any, load the next postponed client.
       $external_postponed_client = $DOM->Database->Query("

           START TRANSACTION;

           DROP TEMPORARY TABLE IF EXISTS get_client_".$agent_id.";
           CREATE TEMPORARY TABLE IF NOT EXISTS get_client_".$agent_id." AS (

               SELECT t.client_id, t.client_action_id, t.cal_event_list_id FROM ((SELECT
                   ca.client_id,
                   ca.client_action_id,
                   cel.cal_event_list_id
               FROM client_calling_history AS cch
               LEFT JOIN client_calling_history AS cch2 ON cch.client_action_id = cch2.client_action_id AND cch.cchid < cch2.cchid
               LEFT JOIN cal_event_lists AS cel ON cel.cal_event_list_id = cch.cal_event_list_id
               LEFT JOIN client_rdv AS cr ON cr.client_id = cch.client_id AND cr.cal_event_id = cch.cal_event_id
               INNER JOIN client_action AS ca ON ca.client_action_id = cch.client_action_id
               INNER JOIN cal_event AS ce ON ce.cal_event_id = ca.cal_event_id
               WHERE cch.is_deleted = 0
                   AND cch.postpone_date IS NOT NULL
                   AND ca.ar_obtained = 0
                   AND ca.completed_at IS NULL
                   AND ((
                           DATE_ADD(DATE(ce.cal_dateend), INTERVAL 10 DAY) >= CURDATE()
                           AND ce.is_automated = 0
                       )
                       OR ce.is_automated = 1
                   )
                   AND DATE(cch.postpone_date) <= CURRENT_DATE()
                   AND cch.postpone_date <= NOW()
                   AND cch.organization_id = :organization_id
                   AND ce.organization_id = :organization_id
                   AND ".getMySQLCallingFinalStatus('cch.', TRUE)."
                   AND (
                       cch.postpone_date > ca.last_attempt_date OR ca.last_attempt_date IS NULL
                       OR (ca.last_attempt_date IS NULL OR DATE(ca.last_attempt_date) < CURRENT_DATE())
                   )
                   AND (
                       cch.cal_event_id IN(".$agent_cal_event_ids[0]['ids'].")
                       AND (
                           (# IN LIST
                               (FIND_IN_SET(ca.reserved_agent_id, cel.cal_event_list_agents)
                               OR FIND_IN_SET(cch.agent_id, cel.cal_event_list_agents))
                               AND (ca.reserved_agent_id = :agent_id OR cch.agent_id = :agent_id)
                           )
                           OR (# NOT IN LIST
                               !FIND_IN_SET(ca.reserved_agent_id, cel.cal_event_list_agents)
                               AND !FIND_IN_SET(cch.agent_id, cel.cal_event_list_agents)

                               # BUT CURRENT USER IS IN LIST
                               AND FIND_IN_SET(:agent_id, cel.cal_event_list_agents)
                           )
                           OR (# IN EVENT
                               cch.cal_event_id IN(
                                   SELECT DISTINCT cal_event_id AS ids
                                   FROM cal_event_lists
                                   WHERE FIND_IN_SET(ca.reserved_agent_id, cal_event_list_agents)
                                         OR FIND_IN_SET(cch.agent_id, cal_event_list_agents)
                               )

                               AND (ca.reserved_agent_id = :agent_id OR cch.agent_id = :agent_id)
                           )
                           OR (# NOT IN EVENT
                               cch.cal_event_id NOT IN(
                                   SELECT DISTINCT cal_event_id AS ids
                                   FROM cal_event_lists
                                   WHERE (FIND_IN_SET(ca.reserved_agent_id, cal_event_list_agents)
                                         OR FIND_IN_SET(cch.agent_id, cal_event_list_agents))
                               )

                               # BUT CURRENT USER IS IN EVENT
                               AND cch.cal_event_id IN(
                                   SELECT DISTINCT cal_event_id AS ids
                                   FROM cal_event_lists
                                   WHERE FIND_IN_SET(:agent_id, cal_event_list_agents)
                               )
                           )
                       )
                   )
                   AND cr.client_rdv_id IS NULL
                   AND cch2.cchid IS NULL
               HAVING SUM(cch.status IS NOT NULL AND ".getMySQLCallingFinalStatus('cch.').") < 1
               ORDER BY cch.postpone_date ASC
               LIMIT 1)) AS t
           );

           SET @clientId = (SELECT client_id FROM get_client_".$agent_id.");
           ". (!$is_viewing_client ? "UPDATE client_action SET reserved_agent_id = :agent_id, ar_obtained = 1 WHERE client_action_id = (SELECT client_action_id FROM get_client_".$agent_id.");" : '') ."

           COMMIT;

           SELECT * FROM get_client_".$agent_id
       , array(
           ':agent_id'            => $agent_id,
           ':organization_id'     => $DOM->User->GetOrganizationId()
       ), NULL, TRUE);
        
       $external_postponed_client = $external_postponed_client[0];
   }
}
else {

   $agent_cal_event_ids = $DOM->Database->Query('
       SELECT GROUP_CONCAT(DISTINCT cal_event_id) AS ids
       FROM cal_event
       WHERE FIND_IN_SET(:agent_id, cal_event_automated_agents)
   ', array(
       ':agent_id' => $agent_id
   ));

   if(count($agent_cal_event_ids) > 0) {
        
       // Try to find clients that are in another lists affected to the agent
       // and if there's any, load the next postponed client.
       $external_postponed_client = $DOM->Database->Query("

           START TRANSACTION;

           DROP TEMPORARY TABLE IF EXISTS get_client_".$agent_id.";
           CREATE TEMPORARY TABLE IF NOT EXISTS get_client_".$agent_id." AS (

               SELECT t.client_id, t.client_action_id, t.cal_event_list_id FROM ((SELECT 
                   ca.client_id,
                   ca.client_action_id,
                   'auto' AS cal_event_list_id
               FROM client_calling_history AS cch
               LEFT JOIN client_calling_history AS cch2 ON cch.client_action_id = cch2.client_action_id AND cch.cchid < cch2.cchid
               INNER JOIN cal_event AS ce ON ce.cal_event_id = cch.cal_event_id
               LEFT JOIN client_rdv AS cr ON cr.client_id = cch.client_id AND cr.cal_event_id = cch.cal_event_id
               INNER JOIN client_action AS ca ON ca.client_action_id = cch.client_action_id
               WHERE cch.is_deleted = 0
                   AND ce.is_automated = 1
                   AND ca.completed_at IS NULL
                   AND ca.ar_obtained = 0
                   AND cch.postpone_date IS NOT NULL
                   AND DATE(cch.postpone_date) <= CURRENT_DATE()
                   AND ((
                           DATE_ADD(DATE(ce.cal_dateend), INTERVAL 10 DAY) >= CURDATE()
                           AND ce.is_automated = 0
                       )
                       OR ce.is_automated = 1
                   )
                   AND ".getMySQLCallingFinalStatus('cch.', TRUE)."
                   AND cch.postpone_date <= NOW()
                   AND cch.organization_id = :organization_id
                   AND ce.organization_id = :organization_id
                   AND (
                       cch.postpone_date > ca.last_attempt_date OR ca.last_attempt_date IS NULL
                       OR (ca.last_attempt_date IS NULL OR DATE(ca.last_attempt_date) < CURRENT_DATE())
                   )
                   AND (
                       cch.cal_event_id IN(".$agent_cal_event_ids[0]['ids'].")
                       AND (
                           (# IN EVENT
                               cch.cal_event_id IN(
                                   SELECT DISTINCT cal_event_id AS ids
                                   FROM cal_event
                                   WHERE FIND_IN_SET(ca.reserved_agent_id, cal_event_automated_agents)
                                         OR FIND_IN_SET(cch.agent_id, cal_event_automated_agents)
                               )

                               AND (ca.reserved_agent_id = :agent_id OR cch.agent_id = :agent_id)
                           )
                           OR (# NOT IN EVENT
                               cch.cal_event_id NOT IN(
                                   SELECT DISTINCT cal_event_id AS ids
                                   FROM cal_event
                                   WHERE (FIND_IN_SET(ca.reserved_agent_id, cal_event_automated_agents)
                                         OR FIND_IN_SET(cch.agent_id, cal_event_automated_agents))
                               )

                               # BUT CURRENT USER IS IN EVENT
                               AND cch.cal_event_id IN(
                                   SELECT DISTINCT cal_event_id AS ids
                                   FROM cal_event
                                   WHERE FIND_IN_SET(:agent_id, cal_event_automated_agents)
                               )
                           )
                       )
                   )
                   AND cr.client_rdv_id IS NULL
                   AND cch2.cchid IS NULL
               HAVING SUM(cch.status IS NOT NULL AND ".getMySQLCallingFinalStatus('cch.').") < 1
               ORDER BY cch.postpone_date ASC
               LIMIT 1)) AS t
           );

           SET @clientId = (SELECT client_id FROM get_client_".$agent_id.");
           ". (!$is_viewing_client ? "UPDATE client_action SET reserved_agent_id = :agent_id, ar_obtained = 1 WHERE client_action_id = (SELECT client_action_id FROM get_client_".$agent_id.");" : '') ."

           COMMIT;

           SELECT * FROM get_client_".$agent_id
       , array(
           ':agent_id'            => $agent_id,
           ':organization_id'     => $DOM->User->GetOrganizationId()
       ), NULL, TRUE);
       
       $external_postponed_client = $external_postponed_client[0];
   }
}

$select_cel_id = '';
if(count($external_postponed_client) > 0 && count($external_postponed_client[0]) > 0) {

   $from = 'FROM client_action AS ca';
   $where = 'ca.client_action_id = '.$external_postponed_client[0]['client_action_id'];
   $cal_event_list_id = $external_postponed_client[0]['cal_event_list_id'];

   if($cal_event_list_id === 'auto') {
       $is_auto = TRUE;
   }
}
else if($hour < EVENING_HOUR) {
   $where .= ' AND (ca.reserved_agent_id IS NULL OR ca.reserved_agent_id = :agent_id)';
}
else if($hour >= EVENING_HOUR) {
   $where .= ' AND (
           (
               ca.reserved_agent_id = :agent_id
               AND ca.postpone_evening = 1
               AND DATE(ca.last_attempt_date) = CURRENT_DATE()
           )
           OR (
               ca.reserved_agent_id IS NULL
               AND ca.postpone_evening = 0
           )
           OR ca.reserved_agent_id = :agent_id
       )';
}