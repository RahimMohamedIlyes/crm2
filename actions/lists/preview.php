<?php
ob_start();
header('Content-type: text/html');
?><!DOCTYPE html>
<html>
    <head>
        <title>Rapport des rendez-vous (aperçu)</title>
        <meta charset="UTF-8" />
        <link rel="stylesheet" type="text/css" href="css/report.css" />
        <link rel="stylesheet" type="text/css" href="css/export-lists.steps.css" />
        <?php if (filter_input(INPUT_GET, 'print') === '1') : ?>
            <link rel="stylesheet" type="text/css" href="css/report.print.css" />
            <link rel="stylesheet" type="text/css" href="css/export-lists.steps.print.css" />
        <?php endif; ?>
        <script type="text/javascript" src="/libraries/jquery-2.1.1.min.js"></script>
        <script type="text/javascript" src="/libraries/ckeditor/ckeditor.js"></script>
        <script type="text/javascript" src="/js/export-lists.steps.js"></script>
        <?php
        $organizationId = isset($_GET['organization_id']) ? $_GET['organization_id'] : $DOM->User->GetOrganizationId();
        $id = $_GET['id'];
        $event_id = isset($_GET['event_id']) ? $_GET['event_id'] : NULL;
        $step_idx = isset($_GET['step']) ? (int) $_GET['step'] : 1;
        $send = isset($_GET['send']) && $_GET['send'] == 1 ? 1 : 0;
        $now = date('Y-m-d H:i:s');

        $host = $_SERVER['SERVER_NAME'];
        $webpath = $_SERVER['SCRIPT_NAME'] . '?action=lists/preview&id=' . $id . '&event_id=' . $event_id . '&organization_id=' . $organizationId;

        $fullwebpath = 'http://' . $host . $webpath;
        $post = isset($_POST['message']) ? $_POST : NULL;
        if (!empty($post)) {
            $_SESSION['export-list-post'] = json_encode($post);
        }
        else if (isset($_SESSION['export-list-post'])) {
            $post = (array) json_decode($_SESSION['export-list-post']);
        }

        if (isset($_GET['init']) && $_GET['init'] === '1') {
            unset($_SESSION['export-list-post']);
            header('Location: ' . $webpath);
            exit();
        }

        $question_query = '
    SELECT
        re.id AS id,
        qe.IdQuestion AS question_id,
        qe.QuestionFr AS question_fr,
        qe.QuestionEn AS question_en,
        re.ScoreReponse AS answer,
        re.Comments AS comments
    FROM cal_event_questions AS ceq
    INNER JOIN questions_enquetes AS qe ON qe.IdQuestion = ceq.IdQuestion
    LEFT JOIN resultats_enquetes AS re ON re.IdQuestion = qe.IdQuestion AND (re.NumeroUniqueClientAction = :client_action_unique_number OR re.client_action_id = :client_action_id)
    WHERE ceq.cal_event_id = :cal_event_id AND re.ScoreReponse IS NOT NULL
    ORDER BY qe.IdQuestion
';

        function getClients($id, $event_id, $lang, $organizationId) {

            global $DOM;

            $clients_query = '';
            if ($id !== 'auto' && !empty($id)) {

                $clients_query = "
            SELECT ca.client_action_id
            FROM cal_event_lists_clients AS celc
            INNER JOIN client_action AS ca ON ca.client_action_id = celc.client_action_id
            INNER JOIN cal_event AS ce ON ce.cal_event_id = ca.cal_event_id
            WHERE 
                celc.cal_event_list_id = :cal_event_list_id
                AND ca.organization_id = :organization_id
                AND ca.export = 1
        ";
            }
            else {

                $clients_query = "
            SELECT ca.client_action_id
            FROM cal_event AS ce
            INNER JOIN client_action AS ca ON ce.cal_event_id = ca.cal_event_id
            WHERE 
                ce.cal_event_id = :cal_event_id
                AND ce.organization_id = :organization_id
                AND ca.validated = 1
                AND ca.export = 1
                " . (empty($id) ? '' : 'AND ca.ModeCommunication = :mode_communication') . "
        ";
            }

            return $DOM->Database->Query("
        SELECT
            _r.*,
            UNIX_TIMESTAMP(MAX(cch.created_at)) AS last_call_timestamp,
            (SELECT status FROM client_calling_history WHERE client_action_id = _r.client_action_id AND is_deleted = 0 ORDER BY cchid DESC LIMIT 1) AS last_call_status,
            (SELECT status FROM client_calling_history WHERE client_action_id = _r.client_action_id AND phone_idx = 1 AND is_deleted = 0 ORDER BY cchid DESC LIMIT 1) AS last_call_status_phone1,
            (SELECT status FROM client_calling_history WHERE client_action_id = _r.client_action_id AND phone_idx = 2 AND is_deleted = 0 ORDER BY cchid DESC LIMIT 1) AS last_call_status_phone2,
            (SELECT status FROM client_calling_history WHERE client_action_id = _r.client_action_id AND phone_idx = 3 AND is_deleted = 0 ORDER BY cchid DESC LIMIT 1) AS last_call_status_phone3
        FROM (

            SELECT
                _r.*,
                CONCAT(ds3.salesrep_first, ' ', ds3.salesrep_last) AS dealer_seller_name,
                ds2.salesrep_first AS salesrep2_first,
                ds2.salesrep_last AS salesrep2_last,
                ds2.salesrep_email AS salesrep2_email,
                ds3.salesrep_email AS salesrep3_email,
                ds4.salesrep_email AS salesrep4_email
            FROM (
                
                SELECT 
                    _r.*,
                    crs_ds.salesrep_first AS crs_salesrep_first,
                    crs_ds.salesrep_last AS crs_salesrep_last,
                    crs_ds.salesrep_email AS crs_salesrep_email,
                    UNIX_TIMESTAMP(cr.rdv_date) AS meeting_date
                FROM (

                    SELECT 
                        c.client_language,
                        c.client_id,
                        ds.salesrep_email AS seller_email,
                        a.access_email AS event_director_email,
                        a.access_name AS event_director_name,
                        ca.client_action_id,
                        ca.FutureVehicule AS car_futur,
                        CONCAT(c.client_name_first, ' ', c.client_name_last) AS complete_name,
						c.NomEntreprise,
                        ca.NumeroUniqueClientAction AS 'client_action_unique_number',
                        cv.MarqueVehicule AS 'car_brand',
                        cv.ModeleVehicule AS 'car_model',
                        cv.AnneeVehicule AS 'car_year',
                        cv.KilometrageActuelVehicule AS 'car_current_km',
                        cv.PossessionVehicule AS 'car_owns_it',
                        cv.SatisfaitduVehicule AS 'car_is_satisfied',
                        cv.VehiculeRemplacePar AS 'car_replaced_by',
                        cv.VINVehicule AS 'car_vin',
                        cv.TermeFinancementLocation AS 'car_term',
                        cv.MontantVersements AS 'car_payment',
                        cv.DateFinContratFinancementLocation AS 'car_end_date',
                        cv.Vendeur AS 'car_seller',
                        c.client_phone1_clean AS 'phone1',
                        c.client_phone2_clean AS 'phone2',
                        c.client_phone2_ext AS 'phone2_ext',
                        c.client_phone3_clean AS 'phone3',
                        ca.status_phone_1,
                        ca.status_phone_2,
                        ca.status_phone_3,
                        ct.client_type_" . $lang . " AS client_type,
                        ccom.comments,
                        d.dealer_storename,
                        calr.personne_resource,
                        calr.resource2_id AS seller_2,
                        calr.resource3_id AS seller_3,
                        calr.resource4_id AS seller_4,
                        ca.CommunicationBits AS 'communication_bits',
                        ca.cal_event_id,
                        ca.NumeroReferenceActivite
                    FROM client_action AS ca
                    LEFT JOIN client_comments AS ccom ON ccom.client_id = ca.client_id AND ccom.cal_event_id = ca.cal_event_id
                    LEFT JOIN client_type AS ct ON ct.client_type = ca.client_type
                    INNER JOIN `client` AS c ON c.client_id = ca.client_id
                    LEFT JOIN client_vehicule AS cv ON cv.client_vehicule_id = ca.client_vehicule_id
                    INNER JOIN cal_event AS ce ON ce.cal_event_id = ca.cal_event_id
                    LEFT JOIN access AS a ON a.access_id = ce.event_director_id
                    INNER JOIN dealer AS d ON d.dealer_id = ce.dealer_id
                    LEFT JOIN dealer_salesrep AS ds ON ds.dealer_id = d.dealer_id AND ds.salesrep_email IS NOT NULL AND ds.salesrep_email != ''
                    LEFT JOIN cal_resource AS calr ON calr.cal_event_id = ce.cal_event_id 
                    WHERE ca.client_action_id IN(
                        " . $clients_query . "
                    )
                ) AS _r
                LEFT JOIN client_rdv AS cr ON cr.client_id = _r.client_id AND cr.cal_event_id = _r.cal_event_id AND cr.NumeroReferenceActivite = _r.NumeroReferenceActivite AND cr.is_deleted = 0
                LEFT JOIN client_rdv_sellers AS crs ON crs.client_rdv_id = cr.client_rdv_id
                LEFT JOIN dealer_salesrep AS crs_ds ON crs_ds.dealer_salesrep_id = crs.dealer_salesrep_id
            ) AS _r
            LEFT JOIN dealer_salesrep AS ds2 ON ds2.dealer_salesrep_id = _r.seller_2
            LEFT JOIN dealer_salesrep AS ds3 ON ds3.dealer_salesrep_id = _r.seller_3
            LEFT JOIN dealer_salesrep AS ds4 ON ds4.dealer_salesrep_id = _r.seller_4

        ) AS _r
        LEFT JOIN client_calling_history AS cch ON cch.client_action_id = _r.client_action_id AND cch.is_deleted = 0

        GROUP BY _r.client_action_id
        ORDER BY last_call_status
    ", array(
                        ':cal_event_list_id' => $id,
                        ':cal_event_id' => $event_id,
                        ':mode_communication' => COMM_MODE_TEL,
                        ':organization_id' => $organizationId
            ));
        }

        $select_event = 'ce.cal_event_id AS event_id,        
    d.dealer_storename AS dealer_name,
    DATE(ce.cal_datestart) AS date_start,
    DATE(ce.cal_dateend) AS date_end,
    ds.salesrep_email,
    ds.salesrep_first,
    ds.salesrep_last,
    d.dealer_language';

        $from_event = 'FROM cal_event_lists AS cel
    INNER JOIN cal_event AS ce ON ce.cal_event_id = cel.cal_event_id';
        $where_event = 'cel.cal_event_list_id = :list_id
    AND DATE_ADD(DATE(ce.cal_dateend), INTERVAL 10 DAY) >= CURDATE()';

        if ($id === 'auto') {
            $from_event = 'FROM cal_event AS ce
        INNER JOIN service_fmt AS sf ON sf.id_service_fmt = ce.id_service_fmt';
            $where_event = 'ce.cal_event_id = :event_id';
            $select_event .= ', (CASE WHEN d.dealer_language = "EN" THEN sf.service_fmt_en ELSE sf.service_fmt_fr END) AS list_name,
            (SELECT COUNT(client_rdv_id) FROM client_rdv WHERE cal_event_id = :event_id) AS total_meetings';
        }
// INBOUND
        else if (empty($id)) {
            $from_event = 'FROM cal_event AS ce
        INNER JOIN service_fmt AS sf ON sf.id_service_fmt = ce.id_service_fmt';
            $where_event = 'ce.cal_event_id = :event_id';
            $select_event .= ', (CASE WHEN d.dealer_language = "EN" THEN sf.service_fmt_en ELSE sf.service_fmt_fr END)  AS list_name';
        }
        else {
            $select_event .= ',cel.cal_event_list_id as id,
        cel.cal_event_list_name as list_name,
        (SELECT COUNT(client_rdv_id) FROM client_rdv WHERE FIND_IN_SET(client_id, cel.cal_event_list_clients)) AS total_meetings';
        }
        $event = $DOM->Database->Query('
    SELECT
       ' . $select_event . '
    ' . $from_event . '
    INNER JOIN dealer AS d ON d.dealer_id = ce.dealer_id
    LEFT JOIN dealer_salesrep AS ds ON ds.dealer_id = d.dealer_id
    WHERE
        ' . $where_event . '
    LIMIT 1
', array(
            ':list_id' => $id,
            ':event_id' => $event_id
        ));

        $event = $event[0];
        $dl = strtolower($event['dealer_language']) === 'e' ? 'en' : 'fr';
        $configs = getAllConfigs($dl);

        $clients = getClients($id, $event_id, $dl, $organizationId);

        if (empty($post['to_email'])) {
            $post['to_email'] = isset($clients[0]['salesrep2_email']) ? $clients[0]['salesrep2_email'] : '';
        }
        if (empty($post['copy_email'])) {
            $post['copy_email'] = $configs['EXPORT_COPY_EMAIL'];
        }
        if (empty($post['subject'])) {
            $post['subject'] = $configs['EXPORT_DEFAULT_SUBJECT'];

            if (isset($event)) {
                $post['subject'] = str_replace('[dealer_name]', $event['dealer_name'], $post['subject']);
                $post['subject'] = str_replace('[date_start]', $event['date_start'], $post['subject']);
                $post['subject'] = str_replace('[date_end]', $event['date_end'], $post['subject']);
            }
        }
        if (empty($post['message'])) {
            $post['message'] = $configs['EXPORT_DEFAULT_MESSAGE'];

            if (isset($event)) {
                $post['message'] = str_replace('[contact_first_name]', isset($clients[0]['salesrep2_first']) ? $clients[0]['salesrep2_first'] : '?', $post['message']);
                $post['message'] = str_replace('[contact_last_name]', isset($clients[0]['salesrep2_last']) ? $clients[0]['salesrep2_last'] : '?', $post['message']);
                $post['message'] = str_replace('[date_start]', $event['date_start'], $post['message']);
                $post['message'] = str_replace('[date_end]', $event['date_end'], $post['message']);
            }
        }

        if ($send === 1 && count($clients) > 0) {

            $print_path = $fullwebpath . '&SECRET_KEY=' . SECRET_KEY . '&print=1';
            $pdf_path = DOM_CMS_ROOT . 'tmp/fiches-clients.' . date('Y-m-d_H:i:s') . '.pdf';

            if (file_exists($pdf_path)) {
                unlink($pdf_path);
            }

            if (empty($post)) {
                header('Location: ' . $webpath . '&step=3');
                exit();
            } else {

                $prefix_command = '';
                if (USE_X_SERVER) {
                    $prefix_command = 'xvfb-run --server-args="-screen 0, 1024x768x24" ';
                }
                shell_exec($prefix_command . WKHTMLTOPDF_PATH . ' --margin-bottom 0mm --margin-top 0mm --margin-left 0mm --margin-right 0mm "' . $print_path . '" "' . $pdf_path . '"');

                $to_email = $post['to_email'];
                if (ENV === 'prod') {

                    $more = array(
                        'cc' => array()    
                    );
                    if (!empty($post['copy_email'])) {
                        $more['cc'] = array($post['copy_email']);
                    }

                    array_push($more['cc'], $clients[0]['event_director_email'], $clients[0]['salesrep3_email'], $clients[0]['salesrep4_email']
                    );
                }

                try {
                    $DOM->Mail->Send(FROM_EMAIL, FROM_NAME, $to_email, $post['subject'], $post['message'], array(
                        array(
                            'path' => $pdf_path,
                            'filename' => 'fiches-clients.' . date('Y-m-d_H:i:s') . '.pdf'
                        )
                    ), $more);
                    
                    foreach ($clients as $client) {
    
                        $DOM->Database->Query("
                            UPDATE client_action
                            SET sent_to_dealer = :now,
                                export = 0,
                                validated = 0
                            WHERE client_action_id = :client_action_id
                        ", array(
                            ':now' => $now,
                            ':client_action_id' => $client['client_action_id']
                        ));
    
                        logUserTransaction('SENT_TO_DEALER', 'client_action', $client['client_action_id'], $now);
                    }
                    
                } catch (phpmailerException $e) {
                    die($e->errorMessage());
                } catch (Exception $e) {
                    die($e->getMessage());
                }
            }
        }

        if ($send === 1) {
            unset($_SESSION['export-list-post']);
            header('Location: ' . $webpath . '&step=4');
            exit();
        }
        ?>
    </head>
    <body id="step<?= $step_idx; ?>">
        <?php if ($step_idx < 4) : ?>
            <a id="back" href="/#/export-lists">&laquo; Retour</a>
        <?php endif; ?>

        <?php if (count($clients) > 0) : ?>
            <div id="steps">
                <div class="row">

                    <div class="left">
                        <?php if ($step_idx > 1 && $step_idx < 4) : ?>
                            <a class="btn" href="<?= $webpath . '&step=' . ($step_idx - 1); ?>">&lt; Étape précédente</a>
                        <?php elseif ($step_idx === 1) : ?>
                            <a class="btn" href="" onclick="printPages();
                                    return false;">Imprimer</a>
                            <a class="btn" href="">Rafraîchir</a>
                        <?php endif ?>
                    </div>

                    <div class="middle">
                        <?php if ($step_idx < 4) : ?>
                            <strong>Étape <?= $step_idx; ?> / 3</strong>
                        <?php endif ?>

                        <?php if ($step_idx === 1) : ?>
                            <h2>Validez les fiches</h2>
                        <?php elseif ($step_idx === 2) : ?>
                            <h2>Préparez le courriel</h2>
                        <?php elseif ($step_idx === 3) : ?>
                            <h2>Confirmez les informations</h2>
                        <?php elseif ($step_idx === 4) : ?>
                            <h2>Fiches envoyés!</h2>
                        <?php endif ?>

                    </div>
                    <div class="right">
                        <?php if ($step_idx < 3 && $step_idx !== 2) : ?>
                            <a class="btn" href="<?= $webpath . '&step=' . ($step_idx + 1); ?>">Étape suivante &gt;</a>
                        <?php elseif ($step_idx === 2) : ?>
                            <a class="btn" onclick="return postEmail('sendEmailForm', true);" href="">Étape suivante &gt;</a>
                        <?php elseif ($step_idx === 3) : ?>
                            <a class="btn danger" onclick="return postEmail('sendEmailForm');" href="">Envoyez les fiches</a>
                        <?php endif ?>
                    </div>
                </div>
            </div>
        <?php endif ?>

        <?php if ($step_idx === 1) : ?>
            <div class="pages">

                <?php if (count($clients) === 0) : ?>
                    <div class="empty" style='text-align: center;'>
                        Aucun client à traiter pour l'instant. Avez-vous coché les clients à vérifiez?
                    </div>
                <?php endif ?>

                <?php foreach ($clients as $k => $client) : ?>

                    <?php
                    $questions = $DOM->Database->Query($question_query, array(
                        ':client_action_unique_number' => $client['client_action_unique_number'],
                        ':client_action_id' => $client['client_action_id'],
                        ':cal_event_id' => $event_id
                    ));

                    $communications = ReadCommunicationBits($client['communication_bits']);
                    unset($client['communication_bits']);
                    $client = array_merge($client, $communications);
                    ?>

                    <div class="page">

                        <ul class="admin">
                            <li><a class="btn" href="/#/client/view/<?= $client['client_action_id']; ?>" target="_blank"><?= t('modify', array(), $dl); ?></a></li>
                        </ul>

                        <div class="header">
                            <div class="inner">
                                <div class="left">
                                    <img src="images/logo.png" height="40" />
                                </div>
                                <div class="right">
                                    <h3><?= $client['dealer_storename']; ?></h3>

                                    <?php if (empty($event['list_name'])) : ?>
                                        INBOUND
                                    <?php elseif ($event['list_name'] === 'auto') : ?>
                                        Service automatisé
                                    <?php else : ?>
                                        <?= $client['client_type'] ?>
                                    <?php endif ?>
                                </div>
                            </div>
                        </div>

                        <div class="infos">
                            <div class="inner car">

                                <h4><?= $client['complete_name'] ?></h4>
								<?php if (isset($client['NomEntreprise']) && $client['NomEntreprise'] != "") : ?>
								<h4><small><?= $client['NomEntreprise'] ?></small></h4>
								<?php endif ?>

                                <div class="left">
                                    <p>
                                        <?php if (!empty($client['car_year'])) : ?><strong><?= t('export-year', array(), $dl); ?></strong> <?= $client['car_year'] ?><br /><?php endif; ?>
                                        <?php if (!empty($client['car_model'])) : ?><strong><?= t('export-model', array(), $dl); ?></strong> <?= $client['car_model'] ?><br /><?php endif; ?>
                                        <?php if (!empty($client['car_brand'])) : ?><strong><?= t('export-brand', array(), $dl); ?></strong> <?= $client['car_brand'] ?><br /><?php endif; ?>
                                        <?php if (!empty($client['car_vin'])) : ?><strong><?= t('export-vin', array(), $dl); ?></strong> <?= $client['car_vin'] ?><br /><?php endif; ?>
                                        <?php if (!empty($client['car_end_date'])) : ?><strong><?= t('export-end-date', array(), $dl); ?></strong> <?= $client['car_end_date'] ?><br /><?php endif; ?>
                                        <?php if (!empty($client['car_term'])) : ?><strong><?= t('export-term', array(), $dl); ?></strong> <?= $client['car_term'] ?> X <?= $client['car_payment'] ?>$<br /><?php endif; ?>
                                        <?php if (!empty($client['car_seller'])) : ?><strong><?= t('export-seller', array(), $dl); ?></strong> <?= ucwords(strtolower($client['car_seller'])) ?><?php endif; ?>
                                    </p>
                                    <p>

                                        <?php if(!empty($client['last_call_timestamp'])) : ?>
                                            <strong><?= t('export-last-call', array(), $dl); ?> </strong><?= empty($client['last_call_timestamp']) ? t('never-contacted', array(), $dl) : date('Y-m-d H:m', $client['last_call_timestamp']) ?>
                                        <?php endif ?>

                                        <?php if (!empty($client['last_call_status_phone1'])) : ?><br /><strong><?= t('export-status-home', array(), $dl); ?></strong> <?= getFinalStatusName($client['last_call_status_phone1']); ?><?php endif ?>
                                        <?php if (!empty($client['last_call_status_phone2'])) : ?><br /><strong><?= t('export-status-office', array(), $dl); ?></strong> <?= getFinalStatusName($client['last_call_status_phone2']); ?><?php endif ?>
                                        <?php if (!empty($client['last_call_status_phone3'])) : ?><br /><strong><?= t('export-status-mobile', array(), $dl); ?></strong> <?= getFinalStatusName($client['last_call_status_phone3']); ?><?php endif ?>
                                    </p>

                                    <!--<label>Vendeur :</label> <?= $client['dealer_seller_name']; ?>-->
                                </div>
                                <div class="right">
                                    <p>
                                        <?php if (validPhone($client['phone1'])) : ?><label><?= t('export-home', array(), $dl); ?></label> <?php if ($client['phone1_invalid']) : ?><span class="x">X</span><?php endif ?> <?= formatPhone($client['phone1'], $communications['phone1_long_distance']); ?><?php endif ?>
                                        <?php if (validPhone($client['phone2'])) : ?><br /><label><?= t('export-office', array(), $dl); ?></label> <?php if ($client['phone2_invalid']) : ?><span class="x">X</span><?php endif ?> <?= formatPhone($client['phone2'], $communications['phone2_long_distance']); ?><?php endif ?>
                                        <?php if (validPhone($client['phone3'])) : ?><br /><label><?= t('export-mobile', array(), $dl); ?></label> <?php if ($client['phone3_invalid']) : ?><span class="x">X</span><?php endif ?> <?= formatPhone($client['phone3'], $communications['phone3_long_distance']); ?><?php endif ?>
                                    </p>

                                    <?php if (!empty($client['client_language'])) : ?>
                                        <div class="language">
                                            <label><?= t('export-language', array(), $dl); ?></label>
                                            <?php if (strtoupper($client['client_language']) === 'FR') : ?>
                                                <?= t('export-french', array(), $dl); ?>
                                            <?php elseif (strtoupper($client['client_language']) === 'EN') : ?>
                                                <?= t('export-english', array(), $dl); ?>
                                            <?php endif ?>
                                        </div>
                                    <?php endif ?>
                                </div>
                            </div>

                            <div class="inner">
                                <fieldset class="box questions">
                                    <legend><?= t('export-questions', array(), $dl) ?></legend>

                                    <div class="inner">
                                        <div class="field inline">
                                            <div class="left">
                                                <label><?= t('export-car-owning', array(), $dl) ?></label>
                                            </div>
                                            <div class="right">
                                                <p class="answer">
                                                    <?=
                                                        isset($client['car_owns_it'])
                                                            ? ($client['car_owns_it']) ? t('yes', array(), $dl) : t('no', array(), $dl)
                                                            : '?'
                                                    ?>
                                                </p>
                                            </div>
                                        </div>

                                        <div class="field inline">
                                            <div class="left">
                                                <label><?= t('export-are-you-satisfy', array(), $dl) ?></label>
                                            </div>
                                            <div class="right">
                                                <p class="answer">
                                                    <?=
                                                        isset($client['car_is_satisfied'])
                                                            ? $client['car_is_satisfied'] ? t('yes', array(), $dl) : t('no', array(), $dl)
                                                            : '?'
                                                    ?>
                                                </p>
                                            </div>
                                        </div>

                                        <div class="field inline">
                                            <div class="left">
                                                <label><?= t('export-how-many-miles', array(), $dl) ?></label>
                                            </div>
                                            <div class="right">
                                                <p class="answer"><?= isset($client['car_current_km']) ? $client['car_current_km'].' KM' : '?'; ?></p>
                                            </div>
                                        </div>

                                        <div class="field inline">
                                            <div class="left">
                                                <label><?= t('export-futur', array(), $dl) ?></label>
                                            </div>
                                            <div class="right">
                                                <p class="answer"><?= !empty($client['car_futur']) ? $client['car_futur'] : '?' ?></p>
                                            </div>
                                        </div>

                                        <div class="field inline">
                                            <div class="left">
                                                <label><?= t('export-replace-by', array(), $dl) ?></label>
                                            </div>
                                            <div class="right">
                                                <p class="answer"><?= !empty($client['car_replaced_by']) ? $client['car_replaced_by'] : '?'; ?></p>
                                            </div>
                                        </div>

                                        <div class="field inline">
                                            <div class="answer full"><?= t('export-comments', array(), $dl) ?></div>
                                            <div class="value"><?= !empty($client['comments']) ? $client['comments'] : '?' ?></div>
                                        </div>

                                        <?php foreach ($questions as $y => $question) : ?>
                                            <div class="field inline <?php
                                            if ($y == count($questions) - 1) {
                                                echo 'last';
                                            }
                                            ?>">
                                                <label><?= $question['question_fr']; ?></label>
                                                <div class="answer"><?= $question['answer']; ?> / 10</div>
                                                <?php if (!empty($question['comments'])) : ?>
                                                    <div class="value"><?= t('export-comments', array(), $dl) ?> <?= $question['comments']; ?></div>
                                                <?php endif ?>
                                            </div>
                                        <?php endforeach ?>
                                    </div>
                                </fieldset>

                                <?php if (!empty($client['meeting_date'])) : ?>
                                    <fieldset class="box meeting">
                                        <legend><?= t('export-meeting', array(), $dl) ?><?php if (date('Y-m-d', $client['meeting_date']) > date('Y-m-d', strtotime($event['date_end']))) : ?> (<?= t('export-outbound-event', array(), $dl) ?>)<?php endif ?></legend>

                                        <div class="inner">
                                            <div class="left">
                                                <strong><?= t('date', array(), $dl) ?></strong>
                                                <br /><?= date('Y-m-d', $client['meeting_date']); ?>
                                            </div>
                                            <div class="middle">
                                                <strong><?= t('hour', array(), $dl) ?></strong>
                                                <br /><?= date('H:i', $client['meeting_date']); ?>
                                            </div>
                                            <div class="right">
                                                <?php if (!empty($client['crs_salesrep_first']) || !empty($client['crs_salesrep_last'])) : ?>
                                                    <strong><?= t('export-seller', array(), $dl) ?></strong>
                                                <?php else : ?>
                                                    <strong><?= t('director', array(), $dl) ?></strong>
                                                <?php endif ?>   
                                                <br />
                                                <?php if (!empty($client['crs_salesrep_first']) || !empty($client['crs_salesrep_last'])) : ?>
                                                    <?= $client['crs_salesrep_first']; ?> <?= $client['crs_salesrep_last']; ?>
                                                <?php elseif (date('Y-m-d', $client['meeting_date']) <= date('Y-m-d', strtotime($event['date_end'])) && date('Y-m-d', $client['meeting_date']) >= date('Y-m-d', strtotime($event['date_start']))) : ?>
                                                    <?= $client['event_director_name']; ?>
                                                <?php else : ?>
                                                    <?= $client['personne_resource']; ?>
                                                <?php endif ?>    
                                            </div>
                                        </div>
                                    </fieldset>
                                <?php endif ?>
                            </div>
                        </div>

                        <div class="footer">
                            <div class="inner">
                                <div class="left">
                                    Légende : <span class="x">X</span> = Numéro invalide
                                </div>
                                <div class="right">
                                    <?= t('page', array(), $dl) ?> <?= ($k + 1); ?> / <?= count($clients); ?>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach ?>
            </div>
        <?php elseif ($step_idx === 2 || $step_idx === 3) : ?>

            <div class="central <?php echo ($step_idx === 3) ? 'hide' : ''; ?>">
                <form id="sendEmailForm" action="<?= $webpath . ($step_idx === 2 ? '&step=3' : '&step=4&send=1'); ?>" method="post">
                    <div class="field">
                        <label>Courriel :</label>
                        <input type="email" value="<?= $post['to_email'] ?>" placeholder="ex: courriel@domaine.com" name="to_email" />
                    </div>
                    <div class="field">
                        <label>Envoyez une copie à :</label>
                        <input type="email" value="<?= $post['copy_email'] ?>" placeholder="ex: courriel@domaine.com" name="copy_email" />
                    </div>
                    <div class="field">
                        <label>Sujet du courriel :</label>
                        <input type="text" value="<?= $post['subject'] ?>" placeholder="Le sujet de votre message" name="subject" />
                    </div>
                    <div class="field">
                        <textarea name="message" id="exportListEmail"><?= $post['message'] ?></textarea>
                    </div>
                </form>
            </div>

            <?php if ($step_idx === 3) : ?>
                <div class="central">

                    <div class="left">
                        <h2>Formulaire de contact</h2>

                        <div class="field inline clear">
                            <label>Destinataire :</label>
                            <p class="limited"><?= $post['to_email'] ?></p>
                        </div>
                        <div class="field inline clear">
                            <label>Copie-conforme :</label>
                            <p class="limited"><?= $post['copy_email'] ?></p>
                            <?php if (!empty($clients[0]['event_director_email'])) : ?>
                                <label>Copie-conforme :</label>
                                <p class="limited"><?= $clients[0]['event_director_email']; ?></p>
                            <?php endif ?>
                            <?php if (!empty($clients[0]['salesrep3_email'])) : ?>
                                <label>Copie-conforme :</label>
                                <p class="limited"><?= $clients[0]['salesrep3_email']; ?></p>
                            <?php endif ?>
                            <?php if (!empty($clients[0]['salesrep4_email'])) : ?>
                                <label>Copie-conforme :</label>
                                <p class="limited"><?= $clients[0]['salesrep4_email']; ?></p>
                            <?php endif ?>
                        </div>
                        <div class="field inline clear">
                            <label>Sujet du courriel :</label>
                            <p class="limited"><?= $post['subject'] ?></p>
                        </div>
                    </div>

                    <div class="right">
                        <h2>Événement</h2>

                        <div class="field inline">
                            <label>Revendeur :</label>
                            <p class="limited"><?= $event['dealer_name']; ?></p>
                        </div>
                        <div class="field inline">
                            <label>Durée :</label>
                            <p class="limited">
                                <?php if (!empty($event['date_end'])) : ?>Du <?= $event['date_start']; ?> au <?= $event['date_end']; ?><?php endif ?>
                                <?php if (empty($event['date_end'])) : ?>Indéfinie<?php endif ?>
                            </p>
                        </div>
                        <!--<div class="field inline">
                            <label>Rendez-vous :</label>
                            <p class="limited"><?= $event['total_meetings']; ?> au total</p>
                        </div>-->
                    </div>

                    <div class="bottom">
                        <h2>Message</h2>
                        <div><?= $post['message'] ?></div>

                    </div>
                </div>
            <?php endif ?>

        <?php elseif ($step_idx === 4) : ?>

            <div class="central center">
                <p class="alert alert-success">Super ! Toutes les fiches clients ont été envoyés au destinataire.</p>
                <a class="btn bold" href="/#/export-lists">Retour à la gestion des appels</a>
            </div>

        <?php endif ?>

    </body>
</html>
<?php exit(); ?>
