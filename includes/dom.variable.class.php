<?php

/**
 * Provide a connecting interface to a given database.
 */
class DOMVariable {
	
	// Contains all variables
	private $vars = array();
	
	/**
	 * Add a variable that can be use in the template files.
	 * 
	 * @param {string} $name: The name of the variable.
	 * @param {mixed} $value: The value of the variable.
	 */
	public function Add($name, $value) {
		
		$this->vars[$name] = $value;
	}
	/**
	 * Retrieve all variables
	 */
	public function Get() {
		
		return $this->vars;
	}
}