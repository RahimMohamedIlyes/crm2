<?php

/**
 * Contains all themes based functions and processes.
 */
class DOMTheme {
	
	// Contains all themes configurations
	private $_zone_classes = array();
	private $_zone_attributes = array();
	private $_title = '';
	private $_favicon = '';
	private $_metas = array();
	private $_links = array();
	private $_scripts = array();
	private $_styles = array();
	private $_blocks = array();
	private $_settings = array();
	private $_body = array();
	
	// Final HTML result
	private $_html = '';
	
	public $_hasRendered = array(
		'html' => FALSE,
		'styles' => FALSE,
		'scripts' => FALSE,
		'links' => FALSE,
		'metas' => FALSE,
	);

	/**
	 * Output the final HTML result to the browser.
	 */
	public function Render() {
		
		global $DOM;

		header("Content-type:text/html; charset: utf-8");

		// Prepare output buffering
		$html = load_template('boot');
		$this->_hasRendered['html'] = TRUE;
		
		$html = str_replace('=[DOM_TITLE]=', '<title>'.$this->GetTitle().'</title>', $html);
		$html = str_replace('=[DOM_METAS]=', $this->RenderMetas(), $html);
		$html = str_replace('=[DOM_FAVICON]=', $this->RenderFavicon(), $html);
		$html = str_replace('=[DOM_LINKS]=', $this->RenderLinks(), $html);
		$html = str_replace('=[DOM_STYLES]=', $this->RenderStyles(), $html);
		$html = str_replace('=[DOM_SCRIPTS]=', $this->RenderScripts(), $html);
		$html = preg_replace_callback('|=\[DOM_ATTRIBUTES:([^\)]+)\]=|', function($matches) {
			
			return $this->RenderAttributes($matches[1]);
		}, $html);
		
		echo $html;
	}
	
	/**
	 * Load a theme from a specific instance.
	 * 
	 * @param {string} $instance: The instance from which to load the theme.
	 */
	public function Load($instance = null) {
		
		global $DOM;
		
		// Add HappyBox metas
		$this->AddMeta(array(
			'name' => 'generator',
			'content' => 'DOM Element (http://domelement.com/)'
		));
		
		if(!isset($_SERVER['HTTP_X_REQUESTED_WITH'])
		|| strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) !== 'xmlhttprequest') {
			
			// Run the hooks if available
			$hooks_path = DOM_CMS_ROOT.'hooks.php';
			if(file_exists($hooks_path)) {
				require_once($hooks_path);
			}
		}
		
		// Add the browser classes
		$this->AddBrowserClasses();
	}

	/**
	 * Add the browser classes to the HTML tag.
	 */
	private function AddBrowserClasses() {
		
		$browser = new Browser();
		$version = $browser->getVersion();

		if(strpos($browser->getVersion(), '.')) {
			$version = substr($version, 0, strpos($version, '.'));
		}
		
		$this->AddClassToZone('html', slug($browser->getPlatform()));
		$this->AddClassToZone('html', slug($browser->getBrowser()));
		$this->AddClassToZone('html', slug($browser->getBrowser().$version));
		
		// Add the mobile class if necessary
		if($browser->isMobile()) {
			$this->AddClassToZone('html', 'mobile');
		}
	}
	
	/**
	 * Set the current website favicon.
	 * 
	 * @param {string} $url: The URL of the favicon file to set.
	 */
	public function SetFavicon($url) {
		
		$this->_favicon = $url;
	}
	
	/**
	 * Render the favicon marup in HTML.
	 * 
	 * @return {string} The favicon markup in HTML.
	 */
	public function RenderFavicon() {
		
		// Add the favicon timestamp to prevent browser caching (if possible)
		if(ADD_RESOURCE_TS && file_exists('/'.$this->_favicon)) {
			$this->_favicon + '?t=' + filemtime('/'.$this->_favicon);
		}
		
		return '<link rel="shortcut icon" href="'.$this->_favicon.'" type="image/x-icon" />'
			.'<link rel="icon" href="'.$this->_favicon.'" type="image/x-icon" />';
	}
	
	/**
	 * Add HTML to a specific part of the body tag.
	 * 
	 * @param {string} $html: The HTML to add.
	 * @param {string} $position: Where to add it. (prepend|append)
	 */
	public function AddBody($html, $position = 'append') {
		
		$this->_body[$position][] = $html;
	}
	
	/**
	 * Add a new link relationship markup in the document.
	 * 
	 * @param {array} $attributes: A key/value paired array.
	 *                             ex: array(
	 *                               'name' => 'content', 'value' => 'hello'
	 *                             )
	 */
	public function AddLink($attributes) {
		
		$this->_links[] = $attributes;
	}
	
	/**
	 * Render the links in a HTML string.
	 * 
	 * @return {string} The links rendered for HTML.
	 */
	public function RenderLinks() {
		
		$html = '';
		
		foreach($this->_links as $attributes) {
			
			$html .= '<link ';
			
			foreach($attributes as $key => $value) {
				
				$html .= $key.'="'.$value.'" ';
			}
			$html .= '/>'."\n";
		}
		
		// Flag links as rendered
		$this->_hasRendered['links'] = TRUE;
		
		return $html;
	}
	
	/**
	 * Add a meta tag in the document
	 * 
	 * @param {array} $attributes: A key/value paired array.
	 *                             ex: array(
	 *                               'name' => 'content', 'value' => 'hello'
	 *                             )
	 */
	public function AddMeta($attributes) {
		
		$this->_metas[] = $attributes;
	}
	
	/**
	 * Verify if a meta property has been declared in the current theme.
	 * 
	 * @param {string} $property: The name of the property to reset.
	 * @param {string} $value: The value of the property.
	 * 
	 * @param {bool} If the property name has been found and the value
	 *               is matching, TRUE will be returned. FALSE instead.
	 */
	public function HasMeta($property, $value) {
		
		foreach($this->_metas as $meta) {
			
			if(isset($meta[$property]) && $meta[$property] == $value) {
				return TRUE;
			}
		}
		
		return FALSE;
	}
	
	/**
	 * Render the metas in a HTML string.
	 * 
	 * @return {string} The metas rendered for HTML.
	 */
	public function RenderMetas() {
		
		$html = '';
		
		foreach($this->_metas as $attributes) {
			
			$html .= '<meta ';
			
			foreach($attributes as $key => $value) {
				
				$html .= $key.'="'.$value.'" ';
			}
			$html .= '/>'."\n";
		}
		
		// Flag metas as rendered
		$this->_hasRendered['metas'] = TRUE;
		
		return $html;
	}
	
	/**
	 * Set attributes in the html or body tag
	 * 
	 * @param {string} $zone: The name of the zone.
	 * @param {string} $name: The name of the attribute.
	 * @param {string} $value: The value of the attribute.
	 */
	public function SetAttribute($zone, $name, $value) {
		
		$this->_zone_attributes[$zone][$name] = $value;
	}
	
	/**
	 * Render the attributes of a specific zone.
	 * 
	 * @param {string} $zone: The name of the zone.
	 * 
	 * @return {string} A HTML ready attributes declaration.
	 */
	public function RenderAttributes($zone) {
		
		$attr = '';
		$classes = '';
		if(isset($this->_zone_classes[$zone])) {
			foreach($this->_zone_classes[$zone] as $class) {

				if(!isset($this->_zone_attributes[$zone]['class'])) {
					$this->_zone_attributes[$zone]['class'] = '';
				}
				
				$this->_zone_attributes[$zone]['class'] .= ' '.$class;
			}
		}
		
		if(isset($this->_zone_attributes[$zone])) {
			foreach($this->_zone_attributes[$zone] as $k => $v) {
				$attr .= $k.'="'.trim(str_replace('"', '\"', $v)).'" ';
			}
		}
		
		if(strlen($attr) > 0) {
			$attr = ' '.trim(strtolower($attr));
		}
		
		return $attr;
	}
	
	/**
	 * Add a class in a particular zone of the document.
	 * 
	 * @param {string} $zone: The zone name.
	 * @param {string} $value: The value of the class to add.
	 */
	public function AddClassToZone($zone, $value) {
		
		$this->_zone_classes[$zone][] = $value;
	}
	
	/**
	 * Return all classes from a given zone.
	 * 
	 * @param {string} $zone: The zone to retrieve.
	 * 
	 * @return {string} The classes in a string.
	 */
	public function GetZoneClasses($zone) {
		
		return implode(' ', $this->_zone_classes[$zone]);
	}
	
	/**
	 * Add a JS script in the document
	 * 
	 * @param {string} $path: The script path.
	 * @param {string} $type: How this script will be added in the document.
	 *                          - link: A URL in the script tag.
	 *                          - content: Content in a script tag.
	 * @param {array} $attributes: Optional attributes to add in the DOM object.
	 */
	public function AddScript($path, $type = 'link', $attributes = array()) {
		
		if($type == 'link') {
			$path = $path;
		}
		
		if(!in_array($path, $this->_scripts)) {
			
			$this->_scripts[] = array(
				'content' => $path,
				'type' => $type,
				'attributes' => $attributes
			);
		}
	}
	
	/**
	 * Render the scripts in a HTML string.
	 * 
	 * @return {string} The scripts rendered for HTML.
	 */
	public function RenderScripts($asArray = FALSE) {
		
		$html = '';
		
		foreach($this->_scripts as $script) {
			
			$attrs = '';
			foreach($script['attributes'] as $attr => $value) {
				$attrs .= ' '.$attr.'="'.$value.'"';
			}
			
			if($script['type'] == 'link') {
				
				// To prevent the browser from caching the altered JS files,
				// add the timestamp of the file as a parameter
				$path = $script['content'];
				if(file_exists(getcwd().$path) && !$asArray) {
					$arg = strpos($path, '?') !== FALSE ? '&' : '?';
					if(ADD_RESOURCE_TS) {$path .= $arg.'t='.filemtime(getcwd().$path);}
				}
				
				$html .= '<script type="text/javascript" src="'.$path.'"'.$attrs.'></script>'."\n";
			}
			else if($script['type'] == 'content') {
				$html .= '<script type="text/javascript"'.$attrs.'>'.$script['content'].'</script>'."\n";
			}
		}
		
		// Flag scripts as rendered
		$this->_hasRendered['scripts'] = TRUE;
		
		return $html;
	}
	
	/**
	 * Add a CSS style in the document
	 * 
	 * @param {string} $path: The style path.
	 * @param {array} $attributes: Optional attributes
	 */
	public function AddStyle($path, $attributes = array()) {
		
		if(!in_array($path, $this->_styles)) {
			
			$this->_styles[] = array(
				'path' => $path,
				'attributes' => $attributes
			);
		}
	}
	
	/**
	 * Render the CSS styles in a HTML string.
	 * 
	 * @return {string} The styles rendered for HTML.
	 */
	public function RenderStyles($asArray = FALSE) {
		
		global $DOM;
		
		$html = '';
		$attrs = '';
		
		foreach($this->_styles as $k => $values) {
			
			if(!is_external_link($values['path']) && !file_exists(DOM_CMS_ROOT.$values['path'])) {continue;}
			
			// To prevent the browser from caching the altered CSS files,
			// add the timestamp of the file as a parameter
			$path = $values['path'];
			if(file_exists(getcwd().$path)) {
				$arg = strpos($path, '?') !== FALSE ? '&' : '?';
				if(ADD_RESOURCE_TS) {$path .= $arg.'t='.filemtime(getcwd().$path);}
			}
			
			foreach($values['attributes'] as $attr => $value) {
				$attrs .= ' '.$attr.'="'.$value.'"';
			}
			
			$html .= '@import url("'.$path.'");'."\n";
		}
		
		// Flag styles as rendered
		$html = '<style type="text/css"'.$attrs.'>'."\n".$html.'</style>';
		$this->_hasRendered['styles'] = TRUE;
		
		return $html;
	}

	/**
	 * Add a new block of content in the memory.
	 * 
	 * @param {string} $name: The name of the block to create.
	 * @param {string} $html: Its HTML content.
	 */
	public function AddBlock($name, $html) {
		
		if(isset($this->_blocks[$name])) {
			$this->_blocks[$name] .= $html;
		}
		else {
			$this->_blocks[$name] = $html;
		}
	}
	
	/**
	 * Return the given block HTML.
	 * 
	 * @param {string} $name: The name of the block.
	 * 
	 * @return {string} The block's HTML
	 */
	public function RenderBlock($name) {
		
		if(isset($this->_blocks[$name])) {
			return $this->_blocks[$name];
		}
		
		return NULL;
	}
	
	/**
	 * Set the current page title.
	 * 
	 * @param {string} $title: The title to apply.
	 */
	public function SetTitle($title) {
		
		$this->_title = $title;
	}
	
	/**
	 * Get the current page title.
	 * 
	 * @return {string} The current title.
	 */
	public function GetTitle() {
		
		return $this->_title;
	}
}
