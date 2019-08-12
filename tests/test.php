<?php

ini_set('session.cookie_lifetime', 3600 * (24 * 7));
ini_set('session.gc_maxlifetime', 3600 * (24 * 7));
session_set_cookie_params(3600 * (24 * 7), '/');
//session_save_path(getcwd().'/tmp');
session_start();

require_once('config.php');
require_once('includes/bootstrap.php');

$results = $DOM->Database->Query("
    START TRANSACTION;

            DROP TEMPORARY TABLE IF EXISTS get_client_32;
            CREATE TEMPORARY TABLE IF NOT EXISTS get_client_32 AS (

                SELECT t.client_id, t.client_action_id, t.cal_event_list_id FROM ((SELECT
                    ca.client_id,
                    ca.client_action_id,
                    cel.cal_event_list_id
                FROM client_calling_history AS cch
                INNER JOIN cal_event_lists AS cel ON cel.cal_event_list_id = cch.cal_event_list_id
                LEFT JOIN client_rdv AS cr ON cr.client_id = cch.client_id AND cr.cal_event_id = cch.cal_event_id
                INNER JOIN client_action AS ca ON ca.client_action_id = cch.client_action_id
                WHERE cch.is_deleted = 0
                    AND cch.postpone_date IS NOT NULL
                    AND ca.completed_at IS NULL
                    AND DATE(cch.postpone_date) = CURRENT_DATE()
                    AND cch.postpone_date <= NOW()
                    AND cch.organization_id = '1'
                    AND (cch.status NOT IN('pi','mec','nr','rdc','d','rdv','rdv_he') OR cch.status IS NULL)
                    AND (cch.postpone_date > ca.last_attempt_date OR ca.last_attempt_date IS NULL)
                    AND (
                        cch.cal_event_id IN(472,493)
                        AND (
                            (# IN LIST
                                (FIND_IN_SET(ca.reserved_agent_id, cel.cal_event_list_agents)
                                OR FIND_IN_SET(cch.agent_id, cel.cal_event_list_agents))
                                AND (ca.reserved_agent_id = '32' OR cch.agent_id = '32')
                            )
                            OR (# NOT IN LIST
                                !FIND_IN_SET(ca.reserved_agent_id, cel.cal_event_list_agents)
                                AND !FIND_IN_SET(cch.agent_id, cel.cal_event_list_agents)

                                # BUT CURRENT USER IS IN LIST
                                AND FIND_IN_SET('32', cel.cal_event_list_agents)
                            )
                            OR (# IN EVENT
                                cch.cal_event_id IN(
                                    SELECT DISTINCT cal_event_id AS ids
                                    FROM cal_event_lists
                                    WHERE FIND_IN_SET(ca.reserved_agent_id, cal_event_list_agents)
                                          OR FIND_IN_SET(cch.agent_id, cal_event_list_agents)
                                )

                                AND (ca.reserved_agent_id = '32' OR cch.agent_id = '32')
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
                                    WHERE FIND_IN_SET('32', cal_event_list_agents)
                                )
                            )
                        )
                    )
                    AND cr.client_rdv_id IS NULL
                ORDER BY cch.postpone_date ASC
                LIMIT 1)

                UNION

                (SELECT 
                    ca.client_id,
                    ca.client_action_id,
                    'auto' AS cal_event_list_id
                FROM client_calling_history AS cch
                INNER JOIN cal_event AS ce ON ce.cal_event_id = cch.cal_event_id
                LEFT JOIN client_rdv AS cr ON cr.client_id = cch.client_id AND cr.cal_event_id = cch.cal_event_id
                INNER JOIN client_action AS ca ON ca.client_action_id = cch.client_action_id
                WHERE cch.is_deleted = 0
                    AND ce.is_automated = 1
                    AND ca.completed_at IS NULL
                    AND cch.postpone_date IS NOT NULL
                    AND DATE(cch.postpone_date) = CURRENT_DATE()
                    AND (cch.status NOT IN('pi','mec','nr','rdc','d','rdv','rdv_he') OR cch.status IS NULL)
                    AND cch.postpone_date <= NOW()
                    AND cch.organization_id = '1'
                    AND (cch.postpone_date > ca.last_attempt_date OR ca.last_attempt_date IS NULL)
                    AND (
                        cch.cal_event_id IN(472,493)
                        AND (
                            (# IN EVENT
                                cch.cal_event_id IN(
                                    SELECT DISTINCT cal_event_id AS ids
                                    FROM cal_event_lists
                                    WHERE FIND_IN_SET(ca.reserved_agent_id, cal_event_list_agents)
                                          OR FIND_IN_SET(cch.agent_id, cal_event_list_agents)
                                )

                                AND (ca.reserved_agent_id = '32' OR cch.agent_id = '32')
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
                                    WHERE FIND_IN_SET('32', cal_event_list_agents)
                                )
                            )
                        )
                    )
                    AND cr.client_rdv_id IS NULL
                ORDER BY cch.postpone_date ASC
                LIMIT 1)) AS t
            );

            SET @clientId = (SELECT client_id FROM get_client_32);
            UPDATE client_action SET reserved_agent_id = '32' WHERE client_action_id = (SELECT client_action_id FROM get_client_32);

            COMMIT;

            SELECT * FROM get_client_32;
", array(), NULL, TRUE);

var_dump($results);