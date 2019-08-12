<?php


$result_events = $DOM->Database->Query(
  "SELECT ce.cal_event_id, 
          d.dealer_id, 
          d.dealer_storename, 
          ce.cal_datestart, 
          ce.cal_dateend 
FROM cal_event as ce 
join dealer as d on d.dealer_id = ce.dealer_id 
where cal_dateend >= NOW() 
and d.dealer_id = :dealer_id 
and ce.konducto not in(1)"
, 
array(

  ':dealer_id' => $post->dealer_id
));

$events = array();
   
    for ($x = 0; $x < count($result_events); $x++) {

        $item = new stdClass();
        $item->cal_event_id  =   $result_events[$x]['cal_event_id'];
        $item->cal_datestart  =  dateToFrench($result_events[$x]['cal_datestart'], 'd F Y');
        $item->cal_dateend    =  dateToFrench($result_events[$x]['cal_dateend'], 'd F Y');

        array_push($events,$item);
    }

$result = array(
    'events' => $events
);