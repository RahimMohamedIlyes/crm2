var manageToolsControllers = angular.module('ManageToolsControllers', []);

manageToolsControllers.controller('ManageToolsViewController', ['$scope', '$http', '$filter', '$timeout', '$rootScope', function($s, $http, $f, $t, $rs) {
    
    $s.completed = false;
    
    $s.saved = {
        account: false,
        settings: false,
        events: false
    };
    $s.configs = {
        twilio: {
            account: '',
            settings: '',
            event: ''
        }
    };
    $s.lists = {
        twilio: {
            accounts: [],
            settings: [],
            events: []
        }
    };
    
    $s.$watch('configs.twilio.account', function(nv, ov) {
        if(JSON.stringify(nv) !== JSON.stringify(ov)) {
            $s.saved.account = false;
        }
    });
    $s.$watch('configs.twilio.settings', function(nv, ov) {
        if(JSON.stringify(nv) !== JSON.stringify(ov)) {
            $s.saved.settings = false;
        }
    });
    
    $s.accounts = {
        
        load: function() {
            
            $rs.isLoading = true;
            $http.post('/call.php', {
                action: 'tools/get-accounts',
            }).success(function(data, status, headers, config) {
                $s.lists.twilio.accounts = data.result.accounts;
                $rs.isLoading = false;
            });
        },
        
        save: function(account) {
            
            $rs.isLoading = true;
            $http.post('/call.php', {
                action: 'tools/save-account',
                account: account
            }).success(function(data, status, headers, config) {
                account.id = data.result;
                $s.saved.account = true;
                $rs.isLoading = false;
            });
        },
        
        /**
         * Add new account in the list
         */
        add: function() {
            
            bootbox.prompt("Name of the account?", function(name) {
                if(name) {
                    
                    $s.lists.twilio.accounts.push({
                        name: name
                    });
                    $s.configs.twilio.account = $s.lists.twilio.accounts[$s.lists.twilio.accounts.length - 1];
                }
            })
        },
        
        /**
         * Remove an account from the list
         */
        remove: function(account) {
            
            bootbox.confirm('Are you sure you want to delete this account?', function(answer) {
                if(answer) {
                    $rs.isLoading = true;
                    $http.post('/call.php', {
                        action: 'tools/remove-account',
                        account: account
                    }).success(function(data, status, headers, config) {
                        $s.lists.twilio.accounts = _.without($s.lists.twilio.accounts, _.findWhere($s.lists.twilio.accounts, {id: account.id}));
                        $s.configs.twilio.account = false;
                        $rs.isLoading = false;
                    });
                }
            });
        }
    };
    
    $s.settings = {
        
        load: function() {
            
            $rs.isLoading = true;
            $http.post('/call.php', {
                action: 'tools/get-settings',
            }).success(function(data, status, headers, config) {
                $s.lists.twilio.settings = data.result.settings;
                $rs.isLoading = false;
            });
        },
        
        save: function(settings) {
            
            $rs.isLoading = true;
            $http.post('/call.php', {
                action: 'tools/save-settings',
                settings: settings
            }).success(function(data, status, headers, config) {
                settings.id = data.result;
                $s.saved.settings = true;
                $rs.isLoading = false;
            });
        },
        
        /**
         * Add new setting in the list
         */
        add: function() {
            
            bootbox.prompt("Name of the setting?", function(name) {
                if(name) {
                    
                    $s.lists.twilio.settings.push({
                        name: name
                    });
                    
                    $s.configs.twilio.settings = $s.lists.twilio.settings[$s.lists.twilio.settings.length - 1];
                }
            })
        },
        
        /**
         * Remove an setting from the list
         */
        remove: function(settings) {
            
            bootbox.confirm('Are you sure you want to delete this account?', function(answer) {
                if(answer) {
                    $rs.isLoading = true;
                    $http.post('/call.php', {
                        action: 'tools/remove-settings',
                        settings: settings
                    }).success(function(data, status, headers, config) {
                        $s.lists.twilio.settings = _.without($s.lists.twilio.settings, _.findWhere($s.lists.twilio.settings, {id: settings.id}));
                        $s.configs.twilio.settings = false;
                        $rs.isLoading = false;
                    });
                }
            });
        }
    };
    
    $s.events = {
        
        load: function() {
            
            $rs.isLoading = true;
            $http.post('/call.php', {
                action: 'tools/get-events',
            }).success(function(data, status, headers, config) {
                $s.lists.twilio.events = data.result.events;
                $rs.isLoading = false;
            });
        },
        
        save: function(event) {
            
            $rs.isLoading = true;
            $http.post('/call.php', {
                action: 'tools/save-event',
                event: event
            }).success(function(data, status, headers, config) {
                $s.saved.event = true;
                $rs.isLoading = false;
            });
        }
    };
    
    /**
     * Execute a job
     */
    $s.job = function(name) {
        
        bootbox.dialog({
            title: 'Command execution',
            message: 'This action can take time, do you wish to continue?',
            buttons: {
                cancel: {
                    label: 'Cancel',
                    className: 'btn btn-default'
                },
                yes: {
                    label: 'Continue',
                    className: 'btn btn-warning',
                    callback: function() {
                        
                        $rs.isLoading = true;
                        $http.post('/call.php', {
                            action: 'jobs/' + name
                        }).success(function(data, status, headers, config) {
                            $rs.isLoading = false;
                            $s.completed = true;
                        });
                    }
                }
            }
        });
    };
    
    $s.restartMySQL = function() {
        
        bootbox.dialog({
            title: 'Restart MySQL',
            message: 'Make sure you are not doing anything important. If somebody is using the system, ask him to stop while MySQL is restarting. Do you wish to continue?',
            buttons: {
                cancel: {
                    label: 'Cancel',
                    className: 'btn btn-default'
                },
                yes: {
                    label: 'Restart MySQL',
                    className: 'btn btn-danger',
                    callback: function() {
                        
                        $rs.isLoading = true;
                        $http.post('/call.php', {
                            action: 'jobs/restart-mysql'
                        }).success(function(data, status, headers, config) {
                            
                            if(!data.success) {
                                bootbox.alert(data.result);
                            }
                            
                            $rs.isLoading = false;
                            $s.completed = true;
                        });
                    }
                }
            }
        });
    };
    
    // Load lists
    $s.accounts.load();
    $s.settings.load();
    $s.events.load();
}]);