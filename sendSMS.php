<?php


/*ibm*/
$servername = 'mysql.fmtperformance.com';
$dbname  = 'fmtnet_fmt';
$username = 'fmtnet_vipdodge'; //  TODO Create and change user
$password = '372d85e680d83c2';

try {
		$conn = new PDO("mysql:host=$servername;dbname=$dbname", $username, $password);
		$conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
	  $stmt = $conn->prepare("SELECT
                                mtp.manu_twilio_phone,
                                c.client_phone3,
                                c.client_language,
                                d.dealer_language,
                                ca.cal_event_id,
                                c.client_id,
                                ca.client_action_id,
                                DATE_FORMAT(cr.rdv_date, '%d %M %Y') as 'rdv_date',
                                DATE_FORMAT(cr.rdv_date, '%h:%i %p') as 'rdv_time',
                                DATE_FORMAT(cr.rdv_date, '%Y-%m-%d %H:%i') as 'full_date',
                                c.client_name_first,
                                c.client_name_last,
                                d.dealer_storename,
                                d.dealer_address,
                                d.dealer_province,
                                d.dealer_zip,
                                d.dealer_city,
                                du.dealer_url,
                                ca.access_code_seed
                                  from client as c
                                    join dealer as d on c.dealer_id = d.dealer_id
                                    join manu_twilio_phone as mtp on mtp.manu_id = d.manu_id
                                    join dealer_url as du on d.dealer_id = du.dealer_id
                                    join client_action as ca on c.client_id = ca.client_id
                                    join client_rdv as cr on c.client_id = cr.client_id
                                      where cr.is_deleted = 0
                                      and ca.client_action_id =  " . $_POST['client_action_id'] . ";
               ");


		$stmt->execute();
    $requestResult = $stmt->fetchAll(PDO::FETCH_ASSOC);

		$from_dealer = $requestResult[0]['manu_twilio_phone'];
$to_client = $requestResult[0]['client_phone3'];
//file_put_contents("annaba.txt",  $from_dealer, FILE_APPEND);
//file_put_contents("annaba.txt",  $to_client, FILE_APPEND);
//$client_language = $requestResult[0]['client_language'];

$langue_client = $requestResult[0]['client_language'];
$langue_dealer = $requestResult[0]['dealer_language'];
$langue = '';



if($langue_client == 'FR' or $langue_client == 'EN'){

    $langue_client = $requestResult[0]['client_language'];
    $langue_client = preg_replace('/\s/', '', $langue_client);


}else{

$langue_dealer = $requestResult[0]['dealer_language'];
$langue_dealer = preg_replace('/\s/', '', $langue_dealer);

}

if($langue_client ==''){
   

if($langue_dealer =='F'){

    $langue = 'FR';
   

}else{

    $langue = 'EN';
   
}

}else{

  $langue = $langue_client; 
 
}



$cal_event_id = $requestResult[0]['cal_event_id'];
$client_id = $requestResult[0]['client_id'];
$client_action_id = $post->client->client_action_id;

// Convert a date or timestamp into French.
function dateToFrench($date, $format)
{
   $english_months = array('January', 'February', 'March', 'April', 'May', 'June', 'July', 'August', 'September', 'October', 'November', 'December');
   $french_months = array('janvier', 'février', 'mars', 'avril', 'mai', 'juin', 'juillet', 'août', 'septembre', 'octobre', 'novembre', 'décembre');
   return str_replace($english_months, $french_months, str_replace($english_days, $french_days, date($format, strtotime($date) ) ) );
}



if($langue == 'FR'){
$rdv_date = dateToFrench($requestResult[0]['full_date'], 'd F Y H:i');
}else{
$rdv_date = $requestResult[0]['full_date'];
}


$client_name_first = $requestResult[0]['client_name_first'];
$client_name_last = $requestResult[0]['client_name_last'];

$dealer_storename = $requestResult[0]['dealer_storename'];
$dealer_address = $requestResult[0]['dealer_address'];
$dealer_province = $requestResult[0]['dealer_province'];

$dealer_zip = $requestResult[0]['dealer_zip'];
$dealer_city = $requestResult[0]['dealer_city'];

//$change_url = $_POST['change_url'];

$access_code_seed = $requestResult[0]['access_code_seed'];
               // sendSMS($from['dealer_twilio_phone']);
//$change_url = "http://".$requestResult[0]['dealer_url']."/wp-content/plugins/contactmodal/reservation.php";
//$change_url = preg_replace('/\s/', '', $change_url);

$change_url = "https://contact.fmtperformance.com/contactmodal/reservation.php";



$id = "AC1e4199a001204ee542bc98453056a9c9";
$token = "ef41d80da7cd4c1e710ad90f2ccc9ff6";
//$callbackURL = "https://postb.in/MSoiSDLk"; 
$url = "https://api.twilio.com/2010-04-01/Accounts/AC1e4199a001204ee542bc98453056a9c9/Messages.json";

if($langue == 'FR' ){
    //file_put_contents("xx.txt", "template : ".$template."\n",FILE_APPEND);
$body = "Félicitations, ".utf8_encode($client_name_first)." ".utf8_encode($client_name_last).", votre rendez-vous chez  ".utf8_encode($dealer_storename)." est confirmé pour le : ".$rdv_date." à l'adresse ".utf8_encode($dealer_address).", ".utf8_encode($dealer_city).", ".utf8_encode($dealer_province).", ".utf8_encode($dealer_zip)." \n
Pour changer la date et l'heure du rendez-vous ou annuler appelez : 1 888 977-3575 \n
Pour ne plus recevoir de SMS, veuillez vous désinscrire en répondant 1";

}else{
//file_put_contents("xx.txt", "template : ".$template."\n",FILE_APPEND);
    $body = "Congratulations, ".utf8_encode($client_name_first)." ".utf8_encode($client_name_last).", your appointment at  ".utf8_encode($dealer_storename)." is confirmed for: ".$rdv_date." in ".utf8_encode($dealer_address).", ".utf8_encode($dealer_city).", ".utf8_encode($dealer_province).", ".utf8_encode($dealer_zip)." \n
To change the date and time of the appointment or to cancel, call: 1 888 977-3575 \n
To stop receiving SMS, please unsubscribe by answering 1";
}

$callbackURL = 'https://mkt.adnclients.com/Webhooks/Twilio/callbackTwilio.php';

$data = array (
    'From' => $from_dealer,
    'To' => $_POST['phone_cell_value'],
    'Body' => $body,
    'StatusCallback' => $callbackURL,
);
$post = http_build_query($data);
//file_put_contents("dd.txt", "post : ".$post."\n",FILE_APPEND);
$x = curl_init($url );
curl_setopt($x, CURLOPT_POST, true);
curl_setopt($x, CURLOPT_RETURNTRANSFER, true);
curl_setopt($x, CURLOPT_SSL_VERIFYPEER, false);
curl_setopt($x, CURLOPT_HTTPAUTH, CURLAUTH_BASIC);
curl_setopt($x, CURLOPT_USERPWD, "$id:$token");
curl_setopt($x, CURLOPT_POSTFIELDS, $post);
$y = curl_exec($x);
curl_close($x);


 $json = json_decode($y, true); 

 $stmt = $conn->prepare("
                                INSERT INTO twilio_sms_results
                                (
                                `id_twilio_result`,
                                `account_id`,
                                `auth_token`,
                                `to_origin`,
                                `from_origin`,
                                `body_origin`,
                                `Sid`,
                                `DateCreated`,
                                `DateUpdated`,
                                `DateSent`,
                                `AccountSid`,
                                `To`,
                                `From`,
                                `MessagingServiceSid`,
                                `Body`,
                                `Status`,
                                `NumSegments`,
                                `NumMedia`,
                                `Direction`,
                                `ApiVersion`,
                                `Price`,
                                `PriceUnit`,
                                `ErrorCode`,
                                `ErrorMessage`,
                                `Uri`,
                                `SubresourceUris`,
                                `ErrorMoreInfo`,
                                `ErrorStatus`,
                                `created_at`,
                                `is_deleted`,
                                `is_final_lookup`
                                )
                                VALUES (
                                null,
                                '".$id."',
                                '".$token."',
                                '".$json['to']."',
                                '".$json['from']."',
                                '".str_replace(array("&",",","'","’"),"",preg_replace('/\s/', '', htmlspecialchars($json['body'])))."',
                                '".$json['sid']."',
                                '".$json['date_created']."',
                                '".$json['date_updated']."',
                                '".$json['date_sent']."',
                                '".$json['account_sid']."',
                                '".$json['to']."',
                                '".$json['from']."',
                                '".$json['messaging_service_sid']."',
                                '".str_replace(array("&",",","'","’"),"",preg_replace('/\s/', '', htmlspecialchars($json['body'])))."',
                                '".$json['status']."',
                                '".$json['num_segments']."',
                                '".$json['num_media']."',
                                '".$json['direction']."',
                                '".$json['api_version']."',
                                '".$json['price']."',
                                '".$json['price_unit']."',
                                '".$json['error_code']."',
                                '".$json['error_message']."',
                                '".$json['uri']."',
                                '".$json['subresource_uris']['media']."',
                                null,
                                null, 
                                now(),
                                0,
                                1);");


        $stmt->execute();

        $lastId = $conn->lastInsertId();

        // file_put_contents("xx.txt", "lastRow : ".$lastRow['modification_time']."\n",FILE_APPEND);

        // add sms infos to twilio_sms table

        $stmt = $conn->prepare("
            INSERT INTO `fmtnet_fmt`.`twilio_sms` (`id`, `cal_event_id`, `client_id`, `client_action_id`, `NumeroReferenceActivite`, `id_twilio_result`, `sms_sid`, 
            `is_deleted`, `created_at`, `updated_at`)
              VALUES(null,'".$cal_event_id."','".$client_id."','".$_POST['client_action_id']."',0,'".$lastId."','".$json['sid']."',0,now(),now());");

        $stmt->execute();

		
		
	}
		catch(Exception $e){ 

			echo "SMS pas envoyer. Réessayer ou contacter le support technique si ça ne fonctionne pas";
             file_put_contents("log_erreur_sendSMS.txt", var_export($e,1)." at ".date("Y-m-d H:i:s"),FILE_APPEND);

		}

echo "SMS envoyé avec succes";

