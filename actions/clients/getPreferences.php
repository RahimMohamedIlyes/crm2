<?php


 $servername = 'localhost';
$dbname  = 'fmtnet_fmt';
$username = 'fmtnet_vipdodge'; 
$password = '372d85e680d83c2';
try {
    $conn = new PDO("mysql:host=$servername;dbname=$dbname", $username, $password);
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $stmt = $conn->prepare("SELECT phone_type FROM phone_type WHERE client_id=".$_POST['client_id']);


    $stmt->execute();
    $requestResult = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $phone_type = $requestResult[0]['phone_type'];
    
  }
    catch(Exception $e){ 
file_put_contents("test.txt", "\nmode ".var_export($e, 1)."\n",FILE_APPEND);

    }


  
  if($phone_type== 'phone1')
    echo '1';
  if($phone_type == 'phone2')
    echo '2';
  if($phone_type == 'phone3')
    echo '3';


