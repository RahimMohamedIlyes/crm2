var exportListsControllers = angular.module('ExportListsControllers', []);

exportListsControllers.controller('ExportListsViewController', ['$scope', '$http', '$filter', '$location', '$routeParams', '$rootScope', '$timeout', function($scope, $http, $filter, $location, $routeParams, $rootScope, $timeout) {
  
    $scope.see_empty = false;
    $scope.lists = [];
    $scope.limit = 100000;
    $scope.current_page = 0;
    $scope.total_pages = 0;
    $scope.sort = {
        column: 'date_start',
        descending: false
    };
    $scope.validate = {
        seeEmpty: false,
        status_all: [],
        clients: [],
        limit: 50,
        current_page: 0,
        total_pages: 0,
        sort: {
            column: 'completed_at',
            descending: true
        }
    };
    
    $scope.resetFilters = function() {
        $scope.filters = {
            search: '',
            validated: '',
            sent: 'null',
            status: '',
            type: ''
        };
    };
    $scope.resetFilters();
    
    $scope.initList = function(list) {
        
        list.total_others = list.total_nr + list.total_pi + list.total_d;
        
        list.total_meetings -= list.total_meetings_outbound;
        if(list.total_meetings < 0) {
            list.total_meetings = 0;
        }
    };
    
    $scope.resetSelected = function(clients) {
        
        var _clients = _.where(clients, {validated: '1', export: '1'});
        
        bootbox.confirm($rootScope.t('reset-all-clients-from-validation?', {':amount': _clients.length}), function(confirm) {
            if(confirm) {
                
                $rootScope.isLoading = true;
                $http.post('/call.php', {
                    action: 'lists/reset-validate',
                    clients: _clients
                }).success(function(data, status, headers, config) {

                    if(data.success) {
                        angular.forEach(clients, function(client, k) {   
                            if(clients[k].validated === '1' && clients[k].export === '1') {
                                clients[k].sent_to_dealer = null;
                                clients[k].validated = '0';
                                clients[k].export = '0';
                            }
                        });
                    }
                    $rootScope.isLoading = false;
                });
            }
        });
    };
    
    $scope.hasRemoveAll = false;
    $scope.removeAll = function(clients) {
        
        var _clients = _.where(clients, {validated: '0', export: '0'});
        
        bootbox.confirm($rootScope.t('remove-all-clients-from-validation?', {':amount': _clients.length}), function(confirm) {
            if(confirm) {
                
                $rootScope.isLoading = true;
                $http.post('/call.php', {
                    action: 'lists/remove-validate',
                    clients: _clients
                }).success(function(data, status, headers, config) {

                    if(data.success) {
                        angular.forEach(clients, function(client, k) {
                            if(clients[k].validated === '0' && clients[k].export === '0') {
                                clients[k].removed = true;
                            }
                        });
                    }
                    $rootScope.isLoading = false;
                    $scope.hasRemoveAll = true;
                });
            }
        });
    };
    
    $scope.cancelRemoveAll = function(clients) {
        
        var _clients = _.where(clients, {removed: true});
        
        $rootScope.isLoading = true;
        $http.post('/call.php', {
            action: 'lists/cancel-remove-validate',
            clients: _clients
        }).success(function(data, status, headers, config) {

            if(data.success) {
                angular.forEach(clients, function(client, k) {
                    if(clients[k].removed) {
                        clients[k].removed = false;
                    }
                });
            }
            $rootScope.isLoading = false;
            $scope.hasRemoveAll = false;
        });
    };
    
    $scope.remove = function(client) {
        
        bootbox.confirm($rootScope.t('remove-client-from-validation?'), function(confirm) {
            if(confirm) {
                
                $rootScope.isLoading = true;
                $http.post('/call.php', {
                    action: 'lists/remove-validate',
                    clients: [{client_action_id: client.client_action_id}]
                }).success(function(data, status, headers, config) {

                    if(data.success) {
                        client.removed = true;
                    }
                    $rootScope.isLoading = false;
                });
            }
        });
    };
    
    $scope.cancelRemove = function(client) {
     
        $rootScope.isLoading = true;
        $http.post('/call.php', {
            action: 'lists/cancel-remove-validate',
            clients: [{client_action_id: client.client_action_id}]
        }).success(function(data, status, headers, config) {

            if(data.success) {
                client.removed = false;
            }
            $rootScope.isLoading = false;
        });
    };
    
    $scope.parseFilters = function() {
        
        var tmp_dates = [];
        angular.forEach($scope.validate.clients, function(value, key) {
            
            if(!value.sent_to_dealer) {return;}
            var date = value.sent_to_dealer;
            
            if(tmp_dates.indexOf(date) === -1) {
                tmp_dates.push(date);
            }
        });
        
        tmp_dates = tmp_dates.sort();
        $scope.sent_filter_dates = tmp_dates;
    };
    
    $scope.allTotals = function(list) {
        return (
                parseInt(list.total_meetings)
                + parseInt(list.total_rdc)
                + parseInt(list.total_invalid)
                + parseInt(list.total_mec)
                + parseInt(list.total_nr)
                + parseInt(list.total_pi)
                + parseInt(list.total_d)
                + parseInt(list.total_ap)
            );
    };
    
    $scope.applyValidated = function(client) {
        if(client.validated === '1' && client.export === '1') {
            client.export = '0';
        }
        client.is_updated = true;
    };
    
    $scope.validateCheckAll = function(clients, type) {
        
        var set_at = !$scope.isAllChecked(clients, type);
        angular.forEach(clients, function(value, key) {
            
            if($('#validate_' + value.client_action_id).is(':visible')) {
                
                if(type === 'verify') {
                    value.validated = set_at ? '1' : '0';
                    
                    if(value.validated === '0' && value.export === '1') {
                        value.export = '0';
                    }
                }
                else if(type === 'export' && value.validated === '1') {
                    value.export = set_at ? '1' : '0';
                }
                
                value.is_updated = true;
            }
        });
    };
    $scope.isAllChecked = function(clients, type) {
        var all_checked = true;
        var i = 0;
        
        angular.forEach(clients, function(value, key) {
            if($('#validate_' + value.client_action_id).is(':visible')) {
                if(type === 'verify' && value.validated !== '1') {
                    all_checked = false;
                }
                else if(type === 'export' && value.export !== '1' && value.validated === '1') {
                    all_checked = false;
                }
                i++;
            }
        });
        
        return i > 0 && all_checked;
    };
    
    $scope.is_previewing = false;
    if($routeParams.list_id !== undefined) {
        $scope.is_previewing = true;
    }

    $scope.changeSorting = function(column) {
        var sort = $scope.sort;
        if(sort.column === column) {
            sort.descending = !sort.descending;
        }
        else {
            sort.column = column;
            sort.descending = false;
        }
    };
    $scope.paginationFilter = function() {
        var results = $filter("filter")($scope.lists, $scope.search);
        $scope.total_pages = Math.ceil(results.length / $scope.limit);
    };
    $scope.selectedCls = function(column) {
        return column === $scope.sort.column && 'sort-' + ($scope.sort.descending ? 'desc' : 'asc');
    };
    $scope.$watch('search', $scope.paginationFilter);
    
    $scope.changeValidateClientSorting = function(column) {
        var sort = $scope.validate.sort;
        if(sort.column === column) {
            sort.descending = !sort.descending;
        }
        else {
            sort.column = column;
            sort.descending = false;
        }
    };
    $scope.paginationValidateFilter = function() {
        
        var results = $filter("filter")($scope.validate.clients, $scope.filters.search);
        results = $filter("filter")(results, {validated: $scope.filters.validated});
        results = $filter("hasSentFilter")(results, $scope.filters.sent);
        results = $filter("filter")(results, {all_status: $scope.filters.status});
        results = $filter("filter")(results, {client_type: $scope.filters.type});
        results = $filter("seeEmpty")(results, $scope.validate.seeEmpty);
        
        $scope.validate.total_pages = Math.ceil(results.length / $scope.validate.limit);
        
        if($scope.validate.total_pages <= $scope.validate.current_page) {
            $scope.validate.current_page = $scope.validate.total_pages - 1;
            
            if($scope.validate.current_page < 0) {
                $scope.validate.current_page = 0;
            }
        }
    };
    $scope.$watch('filters.search', $scope.paginationValidateFilter);
    $scope.$watch('filters.validated', $scope.paginationValidateFilter);
    $scope.$watch('filters.sent', $scope.paginationValidateFilter);
    $scope.$watch('filters.status', $scope.paginationValidateFilter);
    $scope.$watch('filters.type', $scope.paginationValidateFilter);
    $scope.$watch('validate.seeEmpty', $scope.paginationValidateFilter);
    $scope.selectedValidateClientCls = function(column) {
        return column === $scope.validate.sort.column && 'sort-' + ($scope.validate.sort.descending ? 'desc' : 'asc');
    };
    $scope.$watch('search_validate', $scope.paginationValidateFilter);
    
    $scope.getClientStatus = function(client) {
        
        var status = (client.all_status || '').split(',');
        var final = '-';
        angular.forEach(status, function(value, key) {

            final = $rootScope.toStatusName(value);
            return;
        });
        
        if(final === '-' && status.indexOf('invalid') !== -1) {
            final = $rootScope.toStatusName('invalid');
        }
        
        return final;
    };
    
    $scope.doValidate = function(list, clean) {
        
        $scope.validate.clients = [];
        $rootScope.isLoading = true;
        $http.post('/call.php', {
            action: 'lists/get-meetings-clients',
            event_id: list.event_id
        }).success(function(data, status, headers, config) {

            if(data.success) {
                
                $scope.resetFilters();
                
                $scope.to_validate_event_name = '';
                $scope.validate.clients = [];
                $scope.validate.status_all = [];
                
                if(data.result.clients.length !== 0) {
                    
                    $scope.to_validate_event_name = data.result.clients[0].dealer_name;
                    $scope.validate.clients = data.result.clients;
                    $scope.validate.status_all = data.result.all_status;
                    
                    var types = _.countBy(data.result.clients, "client_type");
                    $scope.filter_types = Object.keys(types);
                }
                
                $scope.paginationValidateFilter();
                $scope.parseFilters();
                $rootScope.isLoading = false;
                
                $('#validate_sheets').modal('show');
            }
        });
    };
    
    $scope.applyValidation = function(clients) {
        
        var _clients = _.where(clients, {is_updated: true});
        
        $rootScope.isLoading = true;
        $http.post('/call.php', {
            action: 'lists/save-meeting-validations',
            clients: _clients
        }).success(function(data, status, headers, config) {

            if(data.success) {
                
                angular.forEach(clients, function(client, key) {
                    client.is_updated = false;
                });
                
                $('.validate_sheets_modal').modal('hide');
                $rootScope.isLoading = false;
            }
        });
    };
    
    $scope.getLists = function() {

        $rootScope.isLoading = true;
        $http.post('/call.php', {
            action: 'lists/get-meetings'
        }).success(function(data, status, headers, config) {

            if(data.success) {
                $scope.lists = data.result.lists;
                console.log(data.result);
                $rootScope.isLoading = false;
            }
        });
    };
    
    $scope.getLists();
    
}]).filter('seeEmpty', ['$rootScope', function($rs) {
    return function(clients, seeEmpty) {
        
        if(!seeEmpty) {
            return _.where(clients || [], {removed_from_validation: '0'});
        }
        
        return clients;
    };
}]);