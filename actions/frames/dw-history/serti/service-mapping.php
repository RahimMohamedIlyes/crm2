<?php

namespace FMT;

use FMT\Warehouse\SertiWarehouse;

//throw new \Exception('Dealer: '.$App->Action->Client->getData()['dealer_id'].' DMS #: '.$App->Action->Client->getData()['NumeroClientDMS']);

/* Fields to map:
 * VIN -> Vehicle_VIN
 * RONumber -> Repair_Order_Number
 * OpenDate -> Repair_Order_Close_Date
 * ServiceType -> Service_Pay_Type
 * IsWait -> Waiting_For_Vehicle
 * KM -> Vehicle_Odometer_Out
 * 
 * Salutation -> Buyer_Salutation
 * Term -> Contract_Term
 * APR -> APR
 * Payment -> Monthly_Payment
 * PaymentsNum -> Total_of_Payments
 * Salesrep -> Salesperson_1_Full_Name
*/
$mapper = [
    'VIN'=>'Vehicle_VIN',
    'RONumber'=>'Repair_Order_Number',
    'CloseDate'=>'Repair_Order_Close_Date',
    'IsWait'=>'Waiting_For_Vehicle',
    'KM'=>'Vehicle_Odometer_Out',
    'Make'=>'Vehicle_Make',
    'Model'=>'Vehicle_Model',
    'Year'=>'Vehicle_Model_Year',
    'Complain'=>'Customer_Comment',
    'TechComment'=>'Technician_Comment',
    'Advisor'=>'Service_Advisor_Full_Name',
    //'RODetails'=>'details'
    
    /*'Salutation'=>'Buyer_Salutation',
    'Term'=>'Contract_Term',
    'APR'=>'APR',
    'Payment'=>'Monthly_Payment',
    'PaymentsNum'=>'Total_of_Payments',
    'Salesrep'=>'Salesperson_1_Full_Name',*/
];

/* Fields to evaluate: 
 * ThisVehicle
 */

class ServiceSertiWarehouse extends SertiWarehouse {
    protected $default_date_format = 'm/d/Y';
    
    public function getServiceDate($ContractDate,$Term,$format = null) {
        if ($format == null)
            $format = $this->default_date_format;
        
        $ContractDateObj = $this->getDate($ContractDate);
        
        if ($Term > 0) {
            return $ContractDateObj->add(new \DateInterval('P'.$Term.'M'))->format($format);
        } else {
            return $ContractDateObj->format($format);
        }
    }
    
    public function getDate($date,$format = null) {
        if ($format == null)
            $format = $this->default_date_format;
        
        $datetime = new \DateTime();
        $final_date = $datetime->createFromFormat($format, $date);
        
        return $final_date;
    }
    
    public function thisVehicle($VehicleObj,$vin) {
        return ($VehicleObj->getData()['VINVehicule'] == $vin) ? true : false;
    }
    
}

$ServiceHistory = new ServiceSertiWarehouse($App->Action->Client->getData()['dealer_id'], 'service', $App->DW);

$stmt = "SELECT ser.*, GROUP_CONCAT(CONCAT(det.Service_Operation_Code,'[[[[[',det.Operation_Pay_Type,'[[[[[',det.Operation_Description,'[[[[[',det.Customer_Comment,'[[[[[',det.Technician_Comment) SEPARATOR '|||||') AS details "
        . "FROM `fmtnet_data_serti`.`serti_repair_order_service_20160502` AS ser "
        . "LEFT JOIN `fmtnet_data_serti`.`serti_repair_order_service_20160502` AS ser2 "
            . "ON ser2.IdConcessionnaire = ser.IdConcessionnaire "
                . "AND ser2.Customer_Number = ser.Customer_Number "
                . "AND ser.Repair_Order_Number = ser2.Repair_Order_Number "
                . "AND ser2.date_creation > ser.date_creation "
                . "AND ser2.inactive = 0 "
        . "LEFT JOIN `fmtnet_data_serti`.`serti_service_operation_details_20160502` AS det "
            . "ON det.Repair_Order_Number = ser.Repair_Order_Number "
                . "AND ser.IdConcessionnaire = det.IdConcessionnaire "
                . "AND det.inactive = 0 "
        . "LEFT JOIN `fmtnet_data_serti`.`serti_service_operation_details_20160502` AS det2 "
            . "ON det2.IdConcessionnaire = det.IdConcessionnaire "
                . "AND det2.Customer_Number = det.Customer_Number "
                . "AND det.Repair_Order_Number = det2.Repair_Order_Number "
                . "AND det2.date_creation > det.date_creation "
                . "AND det2.inactive = 0 "
        . "WHERE ser.IdConcessionnaire = :idconcessionnaire "
            . "AND ser.Customer_Number = :custNo "
            . "AND ser.inactive = 0 "
            . "AND det.inactive = 0 "
        . "AND ser2.id_transaction IS NULL "
        . "AND det2.id_transaction IS NULL "
        . "GROUP BY ser.Repair_Order_Number "
        . "LIMIT 100";

$ServiceHistoryData = $ServiceHistory->Query($stmt,[
            ':custNo'=>$App->Action->Client->getData()['NumeroClientDMS'],
            ':idconcessionnaire'=>$App->Action->Dealer->getData()['dealer_id']
        ]);

$App->Action->ServiceHistory = array();


//$App->Action->ServiceHistory['stmt'] = $stmt;

// set and format result data
foreach ($ServiceHistoryData as $idx=>$data) {

    $App->Action->ServiceHistory[$idx] = array();
    
    foreach ($mapper as $map=>$field) {
        $App->Action->ServiceHistory[$idx][$map] = $data[$field];
    }
    
    $App->Action->ServiceHistory[$idx]['KM'] = (int)$App->Action->ServiceHistory[$idx]['KM'];
    
    if (isset($data['details'])) {
        $elements = explode("|||||",$data['details']);
        foreach ($elements AS $idxelement=>$element) {
            $opdetails = explode("[[[[[",$element);
            $App->Action->ServiceHistory[$idx]['details'][$idxelement] = [
                'OPCode'=>$opdetails[0],
                'OPPayType'=>$opdetails[1],
                'OPDesc'=>$opdetails[2],
                'CustComm'=>$opdetails[3],
                'TechComm'=>$opdetails[4],
            ];
        }
    }
    
    // evaluate fields
    $App->Action->ServiceHistory[$idx]['CloseDate'] = $ServiceHistory->getDate($data['Repair_Order_Close_Date'])->format('Y-m-d'); // set CloseDate format
    $App->Action->ServiceHistory[$idx]['thisVehicle'] = $ServiceHistory->thisVehicle($App->Action->Vehicle,$App->Action->ServiceHistory[$idx]['VIN']);
    
}