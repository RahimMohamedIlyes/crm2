<?php


//file_put_contents("test.txt", "test ".var_export($_POST,1)." \n",FILE_APPEND);


//file_put_contents("test.txt", "to_client ".$_POST['client_action_id']." \n",FILE_APPEND);
/*ibm*/
  $servername = 'mysql.fmtperformance.com';
$dbname  = 'fmtnet_fmt';
$username = 'fmtnet_vipdodge'; //  TODO Create and change user
$password = '372d85e680d83c2';

try {
    $conn = new PDO("mysql:host=$servername;dbname=$dbname", $username, $password);
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $stmt = $conn->prepare("
                SELECT 
                    ca.organization_id,
                     c.courriel,
                     c.client_name_first,
                     c.client_name_last,
                     c.client_language,
                     d.dealer_id,
                     d.dealer_storename,
                     d.dealer_city,
                     d.dealer_address,
                     d.dealer_zip,
                     d.dealer_province,
                     d.dealer_language,
                     ca.access_code_seed,
                     DATE_FORMAT(cr.rdv_date, '%Y-%m-%d %h:%i:%s') as 'full_date',
                     DATE_FORMAT(cr.rdv_date, '%d %M %Y') as 'rdv_date',
                     DATE_FORMAT(cr.rdv_date, '%h:%i %p') as 'rdv_time'
                from client as c
                join dealer as d on c.dealer_id = d.dealer_id
                join client_action as ca on c.client_id = ca.client_id
                join client_rdv as cr on c.client_id = cr.client_id
                where cr.is_deleted = 0
                and ca.client_action_id = " . $_POST['client_action_id'] . ";
               ");


    $stmt->execute();
     $data = $stmt->fetchAll(PDO::FETCH_ASSOC);

  
               // choisir le template selon la langue
               $sg_template = "d-b6bc6065da9a4c3eab9d06ea3dca1492";
               $lang_email = "fr";

               if ($data[0]['client_language'] == "FR"){
            
                   $sg_template = "d-b6bc6065da9a4c3eab9d06ea3dca1492";

                   $data[0]['rdv_date'] = dateToFrench($data[0]['full_date'], 'd F Y');

               }else if ($data[0]['client_language'] == "EN"){

                   $sg_template = "d-0ddc1946c46e4a9ebaf8c63b54a22be4";
                   $lang_email = "en";

               }else{

                   if ($data[0]['dealer_language'] == "F"){

                       $sg_template = "d-b6bc6065da9a4c3eab9d06ea3dca1492";

                       $data[0]['rdv_date'] = dateToFrench($data[0]['full_date'], 'd F Y');

                   } else if ($data[0]['dealer_language'] == "E"){

                       $sg_template = "d-0ddc1946c46e4a9ebaf8c63b54a22be4";
                       $lang_email = "en";

                   }
               }

               $data[0]['lang_email'] = $lang_email;
//file_put_contents("ilyes.txt",  " sss :".var_export($data[0],1), FILE_APPEND);
               //removeUnsubscribes($data[0]['email'], $data[0]['dealer_id']);

//file_put_contents("bruno.txt",  $data[0], FILE_APPEND);

               sg_email_rdv($data[0], $sg_template);

    
    
  }
    catch(Exception $e){ 

    echo "Email pas envoyer, Réessayer ou contacter le support technique si ça ne fonctionne pas";


    }



echo "Email envoyé avec succes";

function sg_email_rdv($data, $sg_template){

  //file_put_contents("test.txt", "data ".var_export($data,1)." \n",FILE_APPEND);
/*
if ($data['dealer_id'] == "1"){
 $dealerEmailFrom = "rappel@" . $data['dealer_url'] . ".ca"; //localhost
}else{
 $dealerEmailFrom = explode(".", $data['dealer_url'])[0] . "@" . explode(".", $data['dealer_url'])[1] . ".ca"; //vrai site
}
*/

$dealerEmailFrom = "noreply@confirmation.com";

 try{
 $curl = curl_init();

 curl_setopt_array($curl, array(
   CURLOPT_URL => "https://api.sendgrid.com/v3/mail/send",
   CURLOPT_RETURNTRANSFER => true,
   CURLOPT_ENCODING => "",
   CURLOPT_MAXREDIRS => 10,
   CURLOPT_TIMEOUT => 30,
   CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
   CURLOPT_CUSTOMREQUEST => "POST",
   CURLOPT_POSTFIELDS =>

 '{
   "personalizations": [
     {
       "to": [
         {
           "email": "' . htmlspecialchars(utf8_encode($_POST['email_send_to'])) . '",
           "name": "'. htmlspecialchars(utf8_encode($data['client_name_first'])) . ' ' . htmlspecialchars(utf8_encode($data['client_name_last'])) .'"
         }
       ],
       "dynamic_template_data": {
         "var_client_name_first":"'. htmlspecialchars(utf8_encode($data['client_name_first'])) . '",
         "var_client_name_last":"'. htmlspecialchars(utf8_encode($data['client_name_last'])) . '",
         "var_access_code_seed":"'. $data['access_code_seed'] . '",
         "var_rdv_date":"'. $data['rdv_date'] . '",
         "var_rdv_time":"'. $data['rdv_time'] . '",
         "var_dealer_storename":"'. htmlspecialchars(utf8_encode($data['dealer_storename'])) . '",
         "var_dealer_url":"'. $data['dealer_url'] . '",
         "var_dealer_id":"'. $data['dealer_id'] . '",
         "var_unsubscribe_url":"http://mkt.adnclients.com/unsub/sg_unsubscribe.php/?a=' . $data['access_code_seed'] . '&d=' . $data['dealer_id'] . '&lang=' . $data['lang_email'] . '",
         "var_img_src":"' . 'http://mkt.adnclients.com/img/'. $data['dealer_id'] .'/logo_'. $data['dealer_id'] .'.png",
         "var_reservation_url":"http://' . $data['dealer_url'] . '/wp-content/plugins/contactmodal/reservation.php?a=' . $data['access_code_seed'] . '"
         "var_dealer_address":"' . htmlspecialchars(utf8_encode($data["dealer_address"])) . '",
         "var_dealer_city":"' . htmlspecialchars(utf8_encode($data["dealer_city"])) . '",
         "var_dealer_province":"' . htmlspecialchars(utf8_encode($data["dealer_province"])) . '",
         "var_dealer_zip":"' . $data["dealer_zip"] . '"
       },
     }
   ],
   "from": {
     "email": "'. $dealerEmailFrom .'",
     "name": "'. htmlspecialchars(utf8_encode($data['dealer_storename'])) .'"
   },
   "template_id": "' . $sg_template . '"
 }',
   CURLOPT_HTTPHEADER => array(
     "authorization: Bearer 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",
     "content-type: application/json"
   ),
 ));

 $response = curl_exec($curl);
 $err = curl_error($curl);

 curl_close($curl);
 }
 catch(Exception $e){ echo $e; }
 if ($err) {
   echo "cURL Error #:" . $err;
 } else {
   echo $response;
 }



}

// Convert a date or timestamp into French.
function dateToFrench($date, $format)
{
  $english_months = array('January', 'February', 'March', 'April', 'May', 'June', 'July', 'August', 'September', 'October', 'November', 'December');
  $french_months = array('janvier', 'février', 'mars', 'avril', 'mai', 'juin', 'juillet', 'août', 'septembre', 'octobre', 'novembre', 'décembre');
  return str_replace($english_months, $french_months, date($format, strtotime($date)));
}

