var confirmMeetingsControllers = angular.module('ConfirmMeetingsControllers', []);

confirmMeetingsControllers.controller('ConfirmMeetingsViewController', ['$scope', '$http', '$filter', '$location', '$routeParams', '$rootScope', '$timeout', function($scope, $http, $filter, $location, $routeParams, $rootScope, $timeout) {
  
    $scope.memoLimit = 3;
    $scope.clients = [];
    $scope.limit = 10;
    $scope.filter_event = false;
    $scope.filter_date = '';
    $scope.filter_events = [];
    $scope.filter_dates = [];
    $scope.filter_confirmed = '0';
    $scope.client_confirm = {};
    $scope.current_page = 0;
    $scope.total_pages = 0;
    $scope.init_clip_date = new Date();
    $scope.minDate = moment().format('YYYY-MM-DD');
    $scope.sort = {
        column: 'meeting_datetime',
        descending: false
    };
    
    $scope.isPreferedNumber = function(client, number) {
        return (number === client.confirmation_telephone_preference);
    };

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
    
    $scope.cleanNumber = function(number) {
        return (number || '').replace(/\D/g,'');
    };
    
    $scope.parseFilters = function() {

        var tmp_events = [];
        var tmp_dates = [], dates = [], events = [], eventsAutomated = [];
        angular.forEach($scope.clients, function(value, key) {
            var date = moment(value.meeting_date).format("YYYY-MM-DD");
            
            if(tmp_dates.indexOf(date) === -1) {
                tmp_dates.push(date);
            }
            if(tmp_events.indexOf(value.cal_event_id) === -1) {

                if(value.is_automated !== '1') {
                    events.push({
                        value: value,
                        label: value.dealer_name + ' - ' + value.event_date_start + ' ' + $rootScope.t('to') + ' ' + value.event_date_end  
                    });
                }
                else {
                    eventsAutomated.push({
                        value: value,
                        label: value.dealer_name + ' - ' + value.service_type 
                    });
                }

                tmp_events.push(value.cal_event_id);
            }
        });

        events = _.sortBy(events, function(event) {
            return event.value.dealer_name;
        });


       var index_eventsAutomated = -1;
        eventsAutomated = _.sortBy(eventsAutomated, function(event) {
            index_eventsAutomated++;
            return eventsAutomated[index_eventsAutomated].value.dealer_name;
        });

        events = eventsAutomated.concat(events);
        
        var index_all_events= -1;
        events = _.sortBy(events, function(event) {
            index_all_events++;
            return events[index_all_events].label;
        });

        var today = moment().format("YYYY-MM-DD");
        
        tmp_dates = tmp_dates.sort();
        for(k in tmp_dates) {
            var _d = tmp_dates[k];
            var title = _d;
            if(tmp_dates[k] === today) {
                title += ' (' + $rootScope.t('today') + ')';
            }
            dates.push({id: k, title: title, date: _d});
        }
        
        $scope.filter_dates = dates;
        $scope.filter_events = events;
    };

    $scope.paginationFilter = function() {
        
        var filter_date = '';
        if($scope.filter_event === null) {$scope.filter_event = '';}
        if($scope.filter_date !== null) {
            filter_date = $scope.filter_date.date;
        }
        
        var results = $filter("filter")($scope.clients, $scope.search);
        if($scope.filter_event) {
            results = $filter("filter")(results, {cal_event_id: $scope.filter_event.value.cal_event_id});
        }
        results = $filter("filter")(results, {meeting_date: filter_date});
        results = $filter("filter")(results, {confirmed: $scope.filter_confirmed});
        
        $scope.total_pages = Math.ceil(results.length / $scope.limit);
        
        if($scope.total_pages < $scope.current_page) {
            $scope.current_page = $scope.total_pages - 1;
        }
    };
    $scope.$watch('search', $scope.paginationFilter);
    $scope.$watch('filter_event', $scope.paginationFilter);
    $scope.$watch('filter_date', $scope.paginationFilter);
    $scope.$watch('filter_confirmed', $scope.paginationFilter);

    $scope.selectedCls = function(column) {
        return column === $scope.sort.column && 'sort-' + ($scope.sort.descending ? 'desc' : 'asc');
    };
    
    $scope.modify = function(client) {
        
        $scope.client_confirm = client;

        var d = moment(client.meeting_datetime)._d;

        $scope.client_confirm._meeting_date = d;
        $scope.client_confirm._meeting_hour = d;

        $('#confirm_meeting').modal('show');
    };
    
    $scope.confirm = function(client, is_modifying) {
        
        var _client = angular.copy(client);
        
        _client.meeting_date = moment(client._meeting_date).format('YYYY-MM-DD');
        _client.meeting_hour = moment(client._meeting_hour).format('HH:mm:ss');

        $rootScope.isLoading = true;
        $http.post('/call.php', {
            action: 'clients/confirm-meeting',
            client: _client,
            is_modifying: is_modifying || false
        }).success(function(data, status, headers, config) {

            if(data.success) {
                
                $timeout(function() {
                    client.is_saving = false;
                    client.confirmed = '1';
                }, 3000);
                
                client.completed = true;
                $('#confirm_meeting').modal('hide');
                $rootScope.isLoading = false;
            }
        });  
    };
    
    $scope.cancel = function(client) {
        
        bootbox.confirm($rootScope.t('sure-cancel-meeting?'), function(has_confirmed) {

            if(has_confirmed) {
                $rootScope.isLoading = true;
                $http.post('/call.php', {
                    action: 'clients/cancel-meeting',
                    client: client
                }).success(function(data, status, headers, config) {

                    if(data.success) {
                        
                        $timeout(function() {
                            $scope.clients = _.without($scope.clients, _.findWhere($scope.clients, {client_rdv_id: client.client_rdv_id}));
                        }, 3000);
                        client.completed = true;
                        
                        $rootScope.isLoading = false;
                    }
                });
            }
        });
    };
    
    $scope.getMeetings = function() {

        $rootScope.isLoading = true;
        $http.post('/call.php', {
            action: 'tasks/get-meetings'
        }).success(function(data, status, headers, config) {

            if(data.success) {
                
                console.log(data.result);
            
                $scope.clients = data.result.clients;
                $scope.paginationFilter();
                $scope.parseFilters();
                $rootScope.isLoading = false;                
            }
        });
    };
    $scope.getMeetings();
}]);