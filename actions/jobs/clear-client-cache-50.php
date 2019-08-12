<?php
// DELETE X last rows from client_cache table.
$total = $DOM->Database->Query('SELECT COUNT(*) AS total FROM client_cache');
$limit = 50;
$diff = $total[0]['total'] - $limit;
if($diff > 0){
	$DOM->Database->Query('DELETE from client_cache ORDER BY ccid ASC LIMIT '.$diff);
}