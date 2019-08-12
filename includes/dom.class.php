<?php

/**
 * Contains a DOM class that provides a library of function in the entire
 * CMS execution process.
 */
class DOM {
	
	// Contains all functions that the Hook function has implemented.
	private $_hooks = array();

	/**
	 * Check for system 
	 */
	function Handle404() {
		
		$request = $_SERVER['REQUEST_URI'];
			
		$question_pos = strpos($request, '?');
		if($question_pos != FALSE) {
			$request = substr($request, 0, $question_pos);
		}
		
		if(!empty($request) && $request != '/' && !file_exists(DOM_CMS_ROOT.$request)) {
			
			header('HTTP/1.1 404 Not Found');
			require_once(DOM_CMS_ROOT.'templates/404.tpl.php');
			exit();
		}
	}
}