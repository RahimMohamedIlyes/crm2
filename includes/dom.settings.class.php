<?php

/**
 * Provide settings capabilities.
 */
class DOMSettings {
	
	// Contains all variables
	private $vars = array();
	
	/**
	 * Set a given setting.
	 * 
	 * @param {string} $name: The name of the setting.
	 * @param {mixed} $value: The value of the setting.
	 */
	public function Set($name, $value) {
		
		$this->vars[$name] = $value;
	}
	
	/**
	 * Retrieve all settings
	 */
	public function GetAll() {
		
		return $this->vars;
	}
	
	/**
	 * Prepare all current settings for the JS environment.
	 */
	public function LoadForJS() {
	
		global $DOM;
		
		$DOM->Theme->AddScript("var settings = JSON.parse('".json_encode($this->vars)."');", 'content');
	}
}