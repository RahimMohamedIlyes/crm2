<?php

namespace FMT;

use FMT\Warehouse\SertiWarehouse;

//throw new \Exception('Dealer: '.$App->Action->Client->getData()['dealer_id'].' DMS #: '.$App->Action->Client->getData()['NumeroClientDMS']);

/* Fields to map:
 * VIN -> VIN
 * DealNumber -> Deal_Number
 * ContractType -> Contract_Type
 * ContractDate -> Contract_Date
 * DealStatus -> Deal_Status
 * NewUsed -> New_or_Used
 * Salutation -> Buyer_Salutation
 * Term -> Contract_Term
 * APR -> APR
 * Payment -> Monthly_Payment
 * PaymentsNum -> Total_of_Payments
 * Salesrep -> Salesperson_1_Full_Name
*/
$mapper = [
    'VIN'=>'VIN',
    'DealNumber'=>'Deal_Number',
    'ContractType'=>'Contract_Type',
    'ContractDate'=>'Contract_Date',
    'DealStatus'=>'Deal_Status',
    'NewUsed'=>'New_or_Used',
    'Term'=>'Contract_Term',
    'APR'=>'APR',
    'Payment'=>'Monthly_Payment',
    'PaymentsNum'=>'Total_of_Payments',
    'Salesrep'=>'Salesperson_1_Full_Name',
    'Make'=>'Make',
    'Model'=>'Model',
    'Year'=>'Year',
];

/* Fields to calculate: 
 * ContractDateEnd
 * PaymentFrequency
 * RemainingMonths
 * RemainingPC
 * ThisVehicle
 */

class SalesSertiWarehouse extends SertiWarehouse {
    protected $default_date_format = 'Y-m-d';
    
    public function getContractDateEnd($ContractDate,$Term,$format = null) {
        if ($format == null)
            $format = $this->default_date_format;
        
        $ContractDateObj = $this->getDate($ContractDate);
        
        if ($Term > 0) {
            return $ContractDateObj->add(new \DateInterval('P'.$Term.'M'))->format($format);
        } else {
            return $ContractDateObj->format($format);
        }
    }
    
    private function getDate($date,$format = null) {
        if ($format == null)
            $format = $this->default_date_format;
        
        $datetime = new \DateTime();
        $final_date = $datetime->createFromFormat($format, $date);
        
        return $final_date;
    }
    
    public function getRemaining($endDate,$Term) {
        $endDateTime = new \DateTime($endDate);
        $datetime = new \DateTime("now");
        if ($endDateTime < $datetime) {
            return [
                'months'=>0,
                'pc'=>100,
                'endDate'=>$endDateTime,
                'today'=>$datetime,
                'Term'=>$Term
            ];
        }
        
        $interval = $datetime->diff($endDateTime);
        $remainingMonths = $interval->format('%y')*12+$interval->format('%m');
        $pcCompleted = round((1-$remainingMonths/$Term)*100,0);
        
        return [
            'months'=>$remainingMonths,
            'pc'=>$pcCompleted,
            'endDate'=>$endDateTime,
            'today'=>$datetime,
            'Term'=>$Term,
        ];
    }
    
    public function getPaymentFrequency($PaymentsNum,$Term) {
        $payments_per_year = ($Term > 0) ? round($PaymentsNum/$Term*12) : 0;
        
        switch ($payments_per_year) {
            case 0:
                return "cash";
            case 12:
                return "montly";
            case 24:
                return "bi-monthly";
            case 26:
                return "two weeks";
            case 52:
                return "weekly";
            default:
                return "n/a";
        }
    }
    
    public function thisVehicle($VehicleObj,$vin) {
        return ($VehicleObj->getData()['VINVehicule'] == $vin) ? true : false;
    }
}

$SalesHistory = new SalesSertiWarehouse($App->Action->Client->getData()['dealer_id'], 'sales', $App->DW);

$SalesHistory->getFromId($App->Action->Client->getData()['NumeroClientDMS'],'`Buyer_Contact_ID`');

$App->Action->SalesHistory = array();

foreach ($SalesHistory->getData() as $idx=>$data) {

    $App->Action->SalesHistory[$idx] = array();
    
    foreach ($mapper as $map=>$field) {
        $App->Action->SalesHistory[$idx][$map] = $data[$field];
    }
    
    $App->Action->SalesHistory[$idx]['ContractDateEnd'] = $SalesHistory->getContractDateEnd($data['Contract_Date'], $data['Contract_Term']);
    $App->Action->SalesHistory[$idx]['PaymentFrequency'] = $SalesHistory->getPaymentFrequency($data['Total_of_Payments'], $data['Contract_Term']);
    
    $remaining = $SalesHistory->getRemaining($App->Action->SalesHistory[$idx]['ContractDateEnd'], $data['Contract_Term']);
    
    $App->Action->SalesHistory[$idx]['RemainingMonths'] = $remaining['months'];
    $App->Action->SalesHistory[$idx]['RemainingPCCompleted'] = $remaining['pc'];
    $App->Action->SalesHistory[$idx]['thisVehicle'] = $SalesHistory->thisVehicle($App->Action->Vehicle,$App->Action->SalesHistory[$idx]['VIN']);
}