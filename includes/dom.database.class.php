<?php

/**
 * Provide a connecting interface to a given database.
 */
class DOMDatabase {
  
	// The PDO object of the database
	private $pdo;
	// Define if the database is connected or not
	private $isConnected = FALSE;
	// The database connection configurations
	private $configuration = array();
	
	private $_lastRequest = NULL;
	
	private function mysql_escape_mimic($inp) { 
		
		if(is_array($inp)) {
			return array_map(__METHOD__, $inp); 
		}
		
		if(!empty($inp) && is_string($inp)) { 
			return str_replace(array('\\', "\0", "\n", "\r", "'", '"', "\x1a"), array('\\\\', '\\0', '\\n', '\\r', "\\'", '\\"', '\\Z'), $inp); 
		} 
		
		return $inp; 
	} 
	
	public function startTransaction() {
		
		// If not connected to the database, do it.
		if(!$this->IsConnected()) {
			$this->Connect();
		}
		
		$this->pdo->beginTransaction();
	}
	
	public function commit() {
		
		// If not connected to the database, do it.
		if(!$this->IsConnected()) {
			$this->Connect();
		}
		
		$this->pdo->commit();
	}
	
	/**
	* Create a new database connection.
	* 
	* @param {string} host: The database host address
	* @param {string} database: The database name
	* @param {string} username: The username to connect to the database
	* @param {string} password: The password to connect to the database
	*/
	public function __construct($host, $database, $username, $password) {
	
		if(ENABLE_MEMCACHE && class_exists('Memcached')) {
			$this->memcached = new Memcached();
			$this->memcached->addServer('localhost', 11211) or die ("Could not connect");
		}
		
		// Keep the configuration in memory
		$this->configuration = array(
			'host' => $host,
			'database' => $database,
			'username' => $username,
			'password' => $password
		);
	}
	
	/**
	* Tells if the CMS is currently connected to a database.
	* 
	* @return {bool} TRUE if connected.
	*/
	public function IsConnected() {
		return $this->isConnected;
	}
	
	/**
	* Connect to another host on demand
	*/
	public function Connect() {
	
		try {
		
			$this->pdo = new PDO('mysql:host='.$this->configuration['host']
				.';dbname='.$this->configuration['database'],
			$this->configuration['username'], 
			$this->configuration['password']);
			
			$this->pdo->setAttribute(PDO::ATTR_EMULATE_PREPARES, 1);
			
			if(DEBUG_MODE) {
				$this->pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_WARNING);
			}
			
			$this->pdo->exec("set names utf8");
			
			// Set as connected
			$this->isConnected = TRUE;
		}
		catch(Exception $e) {
		
		}
	}
	
	/**
	* Change the database of the current connection.
	* 
	* @param {string} database: The database name
	*/
	public function SetDatabase($database) {
		
		// If not connected to the database, do it.
		if(!$this->isConnected) {$this->Connect();}
		
		$str = 'USE '.$database.';';
		$this->pdo->exec($str);
		
		if($this->pdo->errorCode() != 0) {
			
			$errors = $this->pdo->errorInfo();
			throw new Exception($errors[2]);
		}
		
		$this->configuration['database'] = $database;
	}
  
	/**
	* Make a query to the database
	* 
	* @param {string} $str: The SQL query
	* @param {array} $values: The values to replace in the query
	* @param {bool} $forceDatabase: Force the query to be executed in a specific daabase
	*/
	public function Query($str, $values = array(), $forceDatabase = NULL, $multiple = FALSE, $cacheTimeout = 0) {
	
			try {
			
			$currentDatabase = $this->configuration['database'];
			
			// If not connected to the database, do it.
			$this->Connect();
			
			if($this->pdo == NULL) {return;}
			
			$this->pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
			
			if($multiple) {
				
				$this->pdo->setAttribute(PDO::ATTR_EMULATE_PREPARES, 1);
			}
			
			// Prepare the object to be returned
			$return = array();
			
			// Build the query with its values
			foreach($values as $key => $value) {
				
				if($value === NULL) {
					$value = 'NULL';
				}
				else if($value != 'NULL') {
					$value = "'".$this->mysql_escape_mimic($value)."'";
				}
				
				$str = str_replace($key, $value, $str);
			}
			
			if(!empty($forceDatabase)) {
				$this->SetDatabase($forceDatabase);
			}
		
			// Try to retrieve the value from the cache first
			if(ENABLE_MEMCACHE && class_exists('Memcached')) {
			    if($cacheTimeout > 0) {
			
			        $cachekey = md5("mysql_".$str);
			        $cacheresult = $this->memcached->get($cachekey);
			        if($cacheresult) {
			            return $cacheresult;
			        }
			    }
			}
			
			if(LOG_MYSQL) {
				
				$mysql_log_dir = DOM_CMS_ROOT.'logs/mysql';
				$mysql_log_path = $mysql_log_dir.'/log.'.date('Y-m-d').'.sql';
				
				mkdir_recursive($mysql_log_dir);
				$content = trim($str).";\r\n\r\n";
				file_put_contents($mysql_log_path, $content, FILE_APPEND | LOCK_EX);
			}
		
			// Execute the query
			$this->_lastRequest = $this->pdo->query($str);
			
			if($this->pdo->errorCode() != 0) {
				$errors = $this->pdo->errorInfo();
				
				$mysql_log_dir = DOM_CMS_ROOT.'logs/mysql';
				$mysql_log_path = $mysql_log_dir.'/log.errors.'.date('Y-m-d').'.sql';
				
				mkdir_recursive($mysql_log_dir);
				$content = trim($str).";\r\n" . $errors[2].' - Query: '.$str . "\r\n\r\n\r\n\r\n";
				file_put_contents($mysql_log_path, $content, FILE_APPEND | LOCK_EX);
				
				throw new Exception($errors[2].' - Query: '.$str);
			}
		
			// Build the object
			if(is_object($this->_lastRequest)) {
				
				$row_i = 0;
				if($multiple && !isset($return[$row_i])) {
					$return[$row_i] = array();
				}
				
				$parse_data = function($data) {
					
					$parsed_result = array();
					if(is_array($data) && count($data) > 0) {
		
						$i = 0;
						foreach($data as $k => $value) {
		
							$meta = $this->_lastRequest->getColumnMeta($i);
		
							if (!is_null($value)) {
		
								if (in_array(strtolower($meta['native_type']), array('integer', 'long', 'longlong', 'newdecimal'))) {
									$parsed_result[$k] = !is_numeric($value) ? $value : intval($value);
								}
								else {
									$parsed_result[$k] = $value;
								}
							}
							else {
								$parsed_result[$k] = $value;
							}
		
							$i++;
						}
					}
					
					return $parsed_result;
				};
				
				if($multiple) {
					while($this->_lastRequest->nextRowset()) {
		 
						if($this->_lastRequest->columnCount() === 0) {continue;}
						
						$return[$row_i] = array();
						
						while($result = $this->_lastRequest->fetchAll(PDO::FETCH_ASSOC)) {
							
							foreach($result as $rk => $rv) {
								$return[$row_i][] = $parse_data($rv);
							}
						}
						
						$row_i++;
					}
				}
				else {
					$return = array();
					if($this->_lastRequest->columnCount() > 0) {
						while($result = $this->_lastRequest->fetch(PDO::FETCH_ASSOC)) {
							$return[$row_i] = $parse_data($result);
							$row_i++;
						}
					}
				}
			}
			
			if(!empty($forceDatabase)) {
				$this->_last_id = $this->pdo->lastInsertId();
				$this->SetDatabase($currentDatabase);
			}
			
			if(ENABLE_MEMCACHE && class_exists('Memcached')) {
				if($cacheTimeout > 0) {
					$this->memcached->set($cachekey, $return, $cacheTimeout * 1000);
				}
			}
		}
		catch(Exception $e) {
			
			throw new Exception($e->getMessage() . "\n\r\n\rQuery: ".$str);
		}
		
		return $return;
	}
  
	public function AffectedRows() {
	  
		return $this->_lastRequest->rowCount();
	}
	
	public function LastInsertID() {
	  
		return $this->pdo->lastInsertId() === "0" ? $this->_last_id : $this->pdo->lastInsertId();
	}
}