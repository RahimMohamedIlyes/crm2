<?php
    ob_start();
    header('Content-type: text/html');
?><!DOCTYPE html>
<html>
  <head>
    <title>Rapport des services automatisés</title>
    <meta charset="UTF-8" />
    <link rel="stylesheet" type="text/css" href="css/report.css" />
    <?php if(filter_input(INPUT_GET, 'print') === '1') : ?>
        <link rel="stylesheet" type="text/css" href="css/report.print.css" />
    <?php endif; ?>
    <script type="text/javascript" src="/libraries/jquery-2.1.1.min.js"></script>
<?php
    
    $id = filter_input(INPUT_GET, 'id');
    $send = filter_input(INPUT_GET, 'send') ? 1 : 0;
    $host = $_SERVER['SERVER_NAME'];
    $webpath = $_SERVER['SCRIPT_NAME'].'?action=report/automatic-services&id='.$id;
    $fullwebpath = 'http://'.$host.$webpath;
    $now = date('Y-m-d H:i:s');
    
    $clients = q('report.automatic-services.get', array(
        ':cal_event_id' => $id
    ));
    
    if(count($clients) === 0) {
        exit();
    }
    
    $total_pages = 0;
    
    if($send === 1) {
        
        $print_path = $fullwebpath.'&SECRET_KEY='.SECRET_KEY.'&print=1';
        $pdf_path = DOM_CMS_ROOT.'tmp/report.pdf';

        if(file_exists($pdf_path)) {
            unlink($pdf_path);
        }
        
        $prefix_command = '';
        if(USE_X_SERVER) {
            $prefix_command = 'xvfb-run --server-args="-screen 0, 1024x768x24" ';
        }
        shell_exec($prefix_command.WKHTMLTOPDF_PATH.' --margin-bottom 0mm --margin-top 0mm --margin-left 0mm --margin-right 0mm "'.$print_path.'" "'.$pdf_path.'"');
        
        $to_email = $post['to_email'];
        if(ENV !== 'prod') {
            $to_email = DEV_EMAIL_DUMP;
        }

        $DOM->Mail->Send(FROM_EMAIL, FROM_NAME, $to_email, $post['subject'], $post['message'], array(
            array(
                'path' => $pdf_path,
                'filename' => 'results.pdf'
            )
        ));
    }
    
?>
    
        <div class="pages">
            <div class="page">
                <div class="header">
                    <div class="inner">
                        <div class="left">
                            <img src="images/logo.png" height="40" />
                        </div>
                        <div class="right">
                            <h3><?= $clients[0]['dealer_name']; ?></h3>
                            <?= $clients[0]['service_fmt']; ?>
                        </div>
                    </div>
                </div>

                <div class="infos">
                    <div class="inner">
                        <table>
                            <thead>
                                <tr>
                                    <th>1</th>
                                    <th>2</th>
                                    <th>3</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach($clients as $k => $client) : ?>
                                <tr>
                                    <td></td>
                                    <td></td>
                                    <td></td>
                                </tr>
                                <?php endforeach ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <div class="footer">
                    <div class="inner">
                        <div class="left">
                            
                        </div>
                        <div class="right">
                            <?= t('page', array()) ?> <?= ($k + 1); ?> / <?= count($total_pages); ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    
    </body>
</html>
<?php exit();