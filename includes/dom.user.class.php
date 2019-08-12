<?php

/**
 * Contains a class that provides access and users related functions.
 */
class DOMUser {
  
    // We need this variable to tell if the user is going to have a connection salt on the next page load.
    private $_hasConnectionSalt = FALSE;

    private $_user = array();

    /**
     * Define if the current user is logged to the system.
     * 
     * @return {bool} TRUE if the user is logged.
     */
    function IsLogged() {

        if(!isset($_SESSION['logged'])) {
            $_SESSION['logged'] = 0;
        }
        
        return $_SESSION['logged'];
    }
  
    /**
     * Try to establish a connection to the system by multiple ways. Also redirect the user to
     * the right place if he's not in his own account per example.
     */
    function TryToConnect() {
        
        global $DOM;

        if(isset($_GET['workbench']) && $_GET['workbench'] == 0) {return FALSE;}

        // There's many ways to connect to HappyBox.
        //
        //   1. The login form.
        //   2. Using the PHP Session ID.
        //   3. Using a connection salt that is inside the browser local storage.
        //
        // In this block of code, we try to retrieve the data from each alternative. After, we're going to
        // try to connect to HappyBox with the values we retrieved. 
        $_test_username = isset($_POST['login_username'])
          ? $_POST['login_username']
          : FALSE;
        $_test_password = isset($_POST['login_password'])
          ? $_POST['login_password']
          : FALSE;
        $_session_id = isset($_COOKIE['_php_session_id'])
          ? $_COOKIE['_php_session_id']
          : FALSE;
        $_session_salt = isset($_COOKIE['_php_session_salt'])
          ? $_COOKIE['_php_session_salt']
          : FALSE;
        $_session_id = ($_session_id == FALSE && isset($_SESSION['session_id']) && isset($_SESSION['session_id']))
          ? $_SESSION['session_id']
          : $_session_id;
        $_session_salt = ($_session_salt == FALSE && isset($_SESSION['session_salt']) && isset($_SESSION['session_salt']))
          ? $_SESSION['session_salt']
          : $_session_salt;
        $_connection_username = isset($_COOKIE['_hb_connection_username'])
          ? $_COOKIE['_hb_connection_username']
          : FALSE;
        $_connection_salt = isset($_COOKIE['_hb_connection_salt'])
          ? $_COOKIE['_hb_connection_salt']
          : FALSE;

        // Try to connect if username and password available
        if($_test_username && $_test_password) {
         
            $DOM->User->Connect($_test_username, $_test_password, TRUE, isset($_POST['login_remember']));
        }
        else if($_session_id && $_session_salt) {
         
            $DOM->User->ResumeSession($_session_id, $_session_salt);
        }
        else if($_connection_username && $_connection_salt) {
    
            $DOM->User->ConnectFromSalt($_connection_username, $_connection_salt);
        }
    }

    /**
     * Connect a given user to the system.
     * 
     * @param {string} $username: The username.
     * @param {string} $password: The password.
     * @param {bool} $encrypt: If TRUE, the password will be encrypted
     *                         before validation.
     * 
     * @return {bool} TRUE if succeed.
     */
    function Connect($username, $password, $encrypt = TRUE, $remember = FALSE) {

        global $DOM;

        // By default, the user hasn't succeeded login in
        $success = FALSE;

        // Encrypt the password if necessary
        if($encrypt) {
            $password = md5($password);
        }
        
        $result = $DOM->Database->Query('SELECT * FROM agents WHERE username = :username AND password = :password AND is_active = 1', array(
            ':username' => $username,
            ':password' => $password
        ), DATABASE_NAME);
        
        $success = count($result) > 0;

        if($success) {
            $_SESSION['id'] = $result[0]['aid'];
            $_SESSION['organization_id'] = $result[0]['organization_id'];

            if($result[0]['is_supervisor'] == 1) {
                $_SESSION['user_level'] = MODERATOR;
            }
            else {
                $_SESSION['user_level'] = AGENT;
            }

            $_SESSION['user_type'] = AGENT;

            $_SESSION['in_training'] = $result[0]['in_training'];
            $this->UpdateLastLogin($username);
        }

        // If a user with the related password has been found, set the user
        // as logged.
        if($success) {
            
            $allow_ips = $DOM->Database->Query('SELECT DISTINCT(allow_ip) AS ips FROM allowed_ips');
            
            $_SESSION['ip_not_authorized'] = 1;
            
            foreach ($allow_ips as $allowed_ip) {
                if (getUserIp() == $allowed_ip['ips']) $_SESSION['ip_not_authorized'] = 0;
            }
            if($_SESSION['ip_not_authorized'] == 1 && $result[0]['is_admin'] != 1) {
                throw new Exception('UNAUTHORIZED_IP');
            }

            // Prepare all the session variables
            $_SESSION['session_id'] = session_id();
            $_SESSION['session_salt'] = time();
            $_SESSION['username'] = $username;
            $_SESSION['password'] = $password;
            $_SESSION['logged'] = 1;

            if($remember) {
                $time = time() + (60 * 60 * 24 * 365);
                setcookie('_php_session_id', $_SESSION['session_id'], $time, '/');
                setcookie('_php_session_salt', $_SESSION['session_salt'], $time, '/');
            }

            $this->_user = $result[0];
            
            if(isset($this->_user['in_training']) && $this->_user['in_training']) {
                $DOM->Database->SetDatabase(TRAINING_DATABASE_NAME);
            }
        }

        return $success;
    }

    /**
     * Establish a connection to HappyBox from a connection salt.
     * 
     * @param {string} $salt: The connection salt.
     * 
     * @return {bool} TRUE if success, FALSE if not.
     */
    function ConnectFromSalt($username, $salt) {

        global $DOM;

        // Try to retrieve a user from the given variables
        $result = $DOM->Database->Query('SELECT * FROM users WHERE (username = :username OR email = :username) AND connection_salt = :connection_salt AND is_active = 1', array(
            ':username' => $username,
            ':connection_salt' => $salt,
        ));

        if(count($result) > 0) {

            return $this->Connect($result[0]['username'], $result[0]['password'], FALSE);
        }

        return FALSE;
    }
  
    /**
     * Resume the last user session.
     *
     * @param {string} $id: The session ID to resume.
     * @param {string} $salt: The salt related to the session.
     */
    function ResumeSession($id, $salt) {

        if(isset($_SESSION['session_salt']) && $_SESSION['session_salt'] == $salt) {
            $this->Connect($_SESSION['username'], $_SESSION['password'], FALSE);
        }
    }

    /**
     * Prepare cookies for automatic connection without connecting the user on this specific request.
     *
     * @param $username: The username of the user. 
     * @param $salt: The secret connection salt.
     */
    function PrepareConnection($username, $salt = '') {

        global $DOM;

        $time = time() + (60 * 60 * 24 * 365);

        setcookie('_hb_connection_username', $username, $time, '/');
        setcookie('_hb_connection_salt', $salt, $time, '/');

        $_SESSION['_hb_connection_username'] = $username;
        $_SESSION['_hb_connection_salt'] = $salt;

        $this->_hasConnectionSalt = TRUE;
    }
  
    /**
     * Update the last login date of the given username.
     * 
     * @global type $DOM
     * @param type $username
     */
    function UpdateLastLogin($username) {

        global $DOM;

        $DOM->Database->Query('
            UPDATE agents
            SET
                last_login = :last_login
            WHERE
                username = :username
        ', array(
            ':username' => $username,
            ':last_login' => date('Y-m-d H:i:s')
        ));
    }
  
    /**
     * Disconnect the current user from the HappyBox
     * 
     * @param {string} $domain: The domain to disconnect from.
     */
    function Disconnect() {

        logUserTransaction('DISCONNECT', 'agents', $_SESSION['id'], NULL, $_SESSION['id']);
        
        if(isset($_SERVER['HTTP_COOKIE'])) {

            $cookies = explode(';', $_SERVER['HTTP_COOKIE']);
            foreach($cookies as $cookie) {
                $parts = explode('=', $cookie);
                $name = trim($parts[0]);

                setcookie($name, '', time() - 1000, '/');
            }
        }
        
        session_unset();
        session_destroy();
        session_regenerate_id(true);
        session_write_close();

        header('Location: /');
        exit();
    }

    /**
     * Get all user's informations.
     * 
     * @return multitype:
     */
    function Get() {

        if(empty($this->_user) && $this->IsLogged()) {
            $this->Load($this->GetUsername());
        }
        
        if(empty($this->_user)) {
            return FALSE;
        }

        $user = new stdClass();

        $user->id = $this->_user['aid'];
        $user->organization_id = $this->_user['organization_id'];
        $user->is_agent = FALSE;
        $user->is_supervisor = FALSE;
        $user->in_training = (bool) $this->_user['in_training'];
        $user->can_see_alerts = (bool) $this->_user['can_see_alerts'];
        $user->can_sip = (bool) $this->_user['can_sip'];
        $user->language = $this->_user['language'];

        if($_SESSION['user_type'] == MODERATOR) {

            $user->username = $this->_user['username'];
            $user->complete_name = $this->_user['first_name'].' '.$this->_user['last_name'];
        }
        else if($_SESSION['user_type'] == AGENT) {

            $user->username = $this->_user['username'];
            $user->complete_name = $this->_user['first_name'].' '.$this->_user['last_name'];
        }

        if($_SESSION['user_level'] == MODERATOR) {

            $user->type = 'supervisor';
            $user->is_supervisor = TRUE;
            $user->permissions = ReadPermissions('1111111111111111111111111111111111111111111111111111');
        }
        else if($_SESSION['user_level'] == AGENT) {

            $user->is_agent = TRUE;
            $user->type = 'agent';
            $user->permissions = ReadPermissions($this->_user['permission_bits']);
        }
        
        $user->is_admin = (bool) $this->_user['is_admin'];
        if($user->is_admin) {
            $user->type = 'admin';
        }
        
        return $user;
    }
    
    function GetLanguage() {
        if(isset($this->_user['language'])) {
            return strtolower($this->_user['language']);
        }
        
        return 'fr';
    }
  
    function GetId() {
        
        if(!isset($_SESSION['id']) || empty($_SESSION['id'])) {
            throw new Exception('SESSION_EXPIRED');
        }
        
        return $_SESSION['id'];
    }
    
    function GetOrganizationId() {
        
        if(!isset($_SESSION['organization_id'])) {
            return NULL;
        }
        
        return $_SESSION['organization_id'];
    }

    /**
     * Tells if the current user has the given permission
     * 
     * @param string $name: The name of the permission
     * 
     * @return bool
     */
    function HasPermission($name) {
        
        if(!isset($_SESSION['user_type']) || empty($_SESSION['user_type'])) {
            throw new Exception('SESSION_EXPIRED');
        }

        if($_SESSION['user_type'] == AGENT) {

            $permissions = ReadPermissions($this->_user['permission_bits']);
            return isset($permissions[$name]) && $permissions[$name] == '1';
        }

        return TRUE;
    }
  
    /**
     * Load the given username as current user.
     * 
     * @param {string} $username
     */
    function Load($username) {

        global $DOM;
        
        $result = $DOM->Database->Query('SELECT * FROM agents WHERE username = :username', array(
            ':username' => $username
        ));
        
        if(count($result) > 0) {
            $this->_user = $result[0];
        }
    }

    /**
     * Get the current logged username.
     * 
     * @return {string} The username (FALSE if not set)
     */
    function GetUsername() {
        
        if(!isset($_SESSION['username'])) {
            return FALSE;
        }

        return $_SESSION['username'];
    }
}