app.run(function($rootScope, $http, $timeout, $filter) {
    
    $rootScope.stats_events_details_section = 'type';
    $rootScope.cch_pagination = {
        limit: 50,
        current_page: 0,
        total_pages: 0
    };
    $rootScope.cchPaginationFilter = function() {
        
        if(!$rootScope.stats) {return;}
        
        var results = $filter("filter")($rootScope.stats.calling_history, $rootScope.stats.statsAgentHistorySearch);
        $rootScope.cch_pagination.total_pages = Math.ceil(results.length / $rootScope.cch_pagination.limit);
        
        if($rootScope.cch_pagination.total_pages <= $rootScope.cch_pagination.current_page) {
            $rootScope.cch_pagination.current_page = $rootScope.cch_pagination.total_pages - 1;
        }
    };
    $rootScope.$watch('stats.statsAgentHistorySearch', $rootScope.cchPaginationFilter);
    
    $rootScope.runOnUserLoaded(function() {

        if($rootScope.user_infos.is_agent) {return;}
        
        $rootScope.getTotal = function(obj, key, notFromIdx) {
            
            var total = 0;
            var suffix = notFromIdx ? '' : '_idx'; 
            angular.forEach(obj, function(v, k) {
                if(v[key + suffix] !== undefined && v[key + suffix] !== null) {
                    
                    if(suffix === '' || typeof v[key + suffix] === 'number') {
                        total += parseInt(v[key + suffix]);
                    }
                    else if(typeof v[key + suffix] === 'string') {
                        var splitted = v[key + suffix].split(',').length;
                        if(splitted) {
                            total += splitted;
                        }
                    }
                }
            });
            
            return total;
        };
        
        $rootScope.countStats = function(obj) {
            
            obj.total_clients = $rootScope.getTotal([obj], 'total_clients');
            obj.total_clients_deleted = $rootScope.getTotal([obj], 'total_clients_deleted');
            obj.total_clients_agent = $rootScope.getTotal([obj], 'total_clients_agent');
            obj.total_clients_agent_deleted = $rootScope.getTotal([obj], 'total_clients_agent_deleted');
            obj.total_no_car = $rootScope.getTotal([obj], 'total_no_car');
            obj.total_meetings = $rootScope.getTotal([obj], 'total_meetings');
            obj.total_meetings_deleted = $rootScope.getTotal([obj], 'total_meetings_deleted');
            obj.total_mec = $rootScope.getTotal([obj], 'total_mec');
            obj.total_invalid = $rootScope.getTotal([obj], 'total_invalid');
            obj.total_rdc = $rootScope.getTotal([obj], 'total_rdc');
            obj.total_pi = $rootScope.getTotal([obj], 'total_pi');
            obj.total_nr = $rootScope.getTotal([obj], 'total_nr');
            obj.total_d = $rootScope.getTotal([obj], 'total_d');
            obj.total_ap = $rootScope.getTotal([obj], 'total_ap');
            obj.total_empty = $rootScope.getTotal([obj], 'total_empty');
            obj.total_postpone = $rootScope.getTotal([obj], 'total_postpone');
            obj.total_npv = $rootScope.getTotal([obj], 'total_npv');
            
            if($rootScope.stats.data.agents_substats) {
                var ss = $rootScope.stats.data.agents_substats[obj.aid];
                obj.total_postpone_evening = 0;
                if(ss) {
                    obj.total_postpone_evening = ss;
                }
            }
            obj.total_has_status = $rootScope.getTotal([obj], 'total_has_status');
            obj.total_has_status_not_touched = $rootScope.getTotal([obj], 'total_has_status_not_touched');
            
            return obj;
        };
        
        $rootScope.exportSubstats = function(list) {
            
            if(!list) {return;}
            
            $rootScope.isLoading = true;
            $http.post('/call.php', {
                action: 'stats/get-status-details',
                list: list,
                to_csv: 1
            }).success(function(data, status, headers, config) {

                if(data.success) {
                    window.location.href = data.result.path;
                }

                $rootScope.isLoading = false;
            });
        };
        
        $rootScope.openSubstats = function(list, name, _status) {
            
            if(!list) {return;}
            
            $rootScope.isLoading = true;
            $http.post('/call.php', {
                action: 'stats/get-status-details',
                list: list
            }).success(function(data, status, headers, config) {

                if(data.success) {
                    
                    $rootScope.stats.status_details_list = list;
                    $rootScope.stats.status_details_title = name;
                    $rootScope.stats.status_details_status = _status;
                    
                    $rootScope.stats.status_details = data.result.status_details;

                    $('#stats_status_details').modal({
                        show: true
                    });
                    
                    $rootScope.stats.searchStatusDetailsSearch = '';
                }

                $rootScope.isLoading = false;
            });
        };
        
        $rootScope.bindStatsTooltips = function(container) {
            $(container + ' thead th.data, ' + container + ' thead th.simple_data').each(function() {
                $(this).attr('title', $(this).attr('title') || $(this).text());
                $(this).tooltip({
                    container: container
                });
            });
        };
        
        $rootScope.setTotalHasStatus = function(obj) {
            
            obj.total_has_status = obj.total_clients
                - obj.total_meetings
                - obj.total_mec
                - obj.total_invalid
                - obj.total_rdc
                - obj.total_pi
                - obj.total_nr
                - obj.total_d
                - obj.total_ap
                - obj.total_empty
                - obj.total_postpone;
        };
        
        $rootScope.stats_agents_cal = {};
        $rootScope.stats_agents_cal.date_format = 'yyyy-MM-dd';
        $rootScope.stats_agents_cal.date_start = new Date();
        $rootScope.stats_agents_cal.date_end = new Date();
        $rootScope.stats_agents_cal.max_date = new Date();
        $rootScope.stats_agents_cal.date_options = {
            formatYear: 'yy',
            startingDay: 1
        };
        $rootScope.$watch('stats_agents_cal.date_start', function(newValue, oldValue) {
            if(newValue !== oldValue) {
                $rootScope.loadStats(true, false, undefined, 'agents');
            }
        });
        $rootScope.$watch('stats_agents_cal.date_end', function(newValue, oldValue) {
            if(newValue !== oldValue) {
                $rootScope.loadStats(true, false, undefined, 'agents');
            }
        });
        $rootScope.statsAgentsOpenDatePicker = function($event, idx) {
            $event.preventDefault();
            $event.stopPropagation();
            
            eval('$rootScope.stats_agents_cal.dp_opened' + idx + ' = !$rootScope.stats_agents_cal.dp_opened' + idx);
        };
        
        $rootScope.stats_events_cal = {};
        $rootScope.stats_events_cal.date_format = 'yyyy-MM-dd';
        $rootScope.stats_events_cal.date_start = null;
        $rootScope.stats_events_cal.date_end = new Date();
        $rootScope.stats_events_cal.max_date = new Date();
        $rootScope.stats_events_cal.date_options = {
            formatYear: 'yy',
            startingDay: 1
        };
        $rootScope.statsEventsOpenDatePicker = function($event, idx) {
            $event.preventDefault();
            $event.stopPropagation();
            
            eval('$rootScope.stats_events_cal.dp_opened' + idx + ' = !$rootScope.stats_events_cal.dp_opened' + idx);
        };
        
        $rootScope.stats_lists_cal = {};
        $rootScope.stats_lists_cal.date_format = 'yyyy-MM-dd';
        $rootScope.stats_lists_cal.date_start = null;
        $rootScope.stats_lists_cal.date_end = new Date();
        $rootScope.stats_lists_cal.max_date = new Date();
        $rootScope.stats_lists_cal.date_options = {
            formatYear: 'yy',
            startingDay: 1
        };
        $rootScope.statsListsOpenDatePicker = function($event, idx) {
            $event.preventDefault();
            $event.stopPropagation();
            
            eval('$rootScope.stats_lists_cal.dp_opened' + idx + ' = !$rootScope.stats_lists_cal.dp_opened' + idx);
        };



        var old_stats_options = undefined;
        $rootScope.refreshStats = function() {
            var tab = $('#stats .main-nav-tabs li.active').attr('data-rel');
            $rootScope.loadStats(true, false, undefined, tab, old_stats_options);
        };
        
        $('#stats').on('shown.bs.modal', function() {
            $rootScope.bindStatsTooltips('#stats');
            $rootScope.$$phase || $rootScope.$apply();
        });

        $rootScope.loadStats = function(showLoading, openModal, callback, tab, _options) {

            tab = tab === undefined ? 'events' : tab;
            showLoading = showLoading === undefined ? true : showLoading;
            openModal = openModal === undefined ? false : openModal;

            if(showLoading) {
                $rootScope.isLoading = true;
            }

            var options = {};
            if($rootScope.stats && $rootScope.stats.agentFilterEvent) {
                options.agent_event = $rootScope.stats.agentFilterEvent;
            }
            if($rootScope.stats && $rootScope.stats.agentFilterEventList) {
                options.agent_list = $rootScope.stats.agentFilterEventList;
            }
            options.agent_date_start = $rootScope.getNowDateTime($rootScope.stats_agents_cal.date_start);
            options.agent_date_end = $rootScope.getNowDateTime($rootScope.stats_agents_cal.date_end);
            
            if($rootScope.stats && $rootScope.stats.searchEvents) {
                options.event_search = $rootScope.stats.searchEvents;
            }
            if($rootScope.stats_events_cal.date_start) {
                options.event_date_start = $rootScope.getNowDateTime($rootScope.stats_events_cal.date_start);
            }
            if($rootScope.stats_events_cal.date_end) {
                options.event_date_end = $rootScope.getNowDateTime($rootScope.stats_events_cal.date_end);
            }
            
            if($rootScope.stats && $rootScope.stats.searchLists) {
                options.list_search = $rootScope.stats.searchLists;
            }
            if($rootScope.stats_lists_cal.date_start) {
                options.list_date_start = $rootScope.getNowDateTime($rootScope.stats_lists_cal.date_start);
            }
            if($rootScope.stats_lists_cal.date_end) {
                options.list_date_end = $rootScope.getNowDateTime($rootScope.stats_lists_cal.date_end);
            }
            
            if(_options !== undefined) {
                options = _options;
            }

            $http.post('/call.php', {
                action: 'stats/get-all',
                options: options,
                tab: tab
            }).success(function(data, status, headers, config) {

                if(data.success) {

                    old_stats_options = options;

                    if(openModal) {

                        $rootScope.stats = {
                            data: {}
                        };

                        $('#stats').modal('show')
                    }

                    if(Array.isArray(data.result.data.events)) {
                        $rootScope.stats.data.events = data.result.data.events;
                    }
                    if(Array.isArray(data.result.data.lists)) {
                        $rootScope.stats.data.lists = data.result.data.lists;
                    }
                    if(Array.isArray(data.result.data.agents)) {
                        $rootScope.stats.data.agents = data.result.data.agents;
                        $rootScope.stats.data.agents_substats = data.result.data.agents_substats;
                    }
                    if(!$rootScope.stats.current_events && Array.isArray(data.result.current_events)) {
                        $rootScope.stats.current_events = data.result.current_events;
                    }
                    
                    if(typeof callback === 'function') {
                        callback();
                    }
                }

                if(showLoading) {
                    $rootScope.isLoading = false;
                }
            });
        };

        $rootScope.openStats = function(reset) {

            reset = reset === undefined ? false : reset;

            if(reset) {
                $rootScope.stats = {
                    data: {}
                };
            }
            else if($rootScope.stats) {
                $('#stats').modal('show');
            }

            $timeout(function() {
                
                $('#stats .main-nav-tabs a').click(function (e) {
                    e.preventDefault();
                    
                    
                    var rel = $(this).parent().attr('data-rel');
                    
                    if(!$rootScope.stats.data[rel]) {
                        //$rootScope.loadStats(!$rootScope.stats.data[rel], false, function() {
                            $(this).tab('show');
                            $rootScope.bindStatsTooltips('#stats');
                        //}, rel);
                    }
                });
            }, 500);

            var tab = $('#stats .main-nav-tabs li.active').attr('data-rel');
            $('#stats').modal('show');
            //$rootScope.loadStats(reset, reset, undefined, tab);
        };

        $rootScope.statsAgentLoadEvent = function(event) {

            $rootScope.isLoading = true;
            $http.post('/call.php', {
                action: 'stats/get-lists-for-event',
                event_id: event
            }).success(function(data, status, headers, config) {

                if(data.success) {

                    $rootScope.stats.agentFilterEventList = '';
                    $rootScope.stats.current_lists = data.result.current_lists;
                    $rootScope.isLoading = false;
                    $rootScope.loadStats(true, false, undefined, 'agents');
                }
                else {
                    $rootScope.isLoading = false;
                }
            });
        };

        $rootScope.statsAgentLoadList = function(event) {
            $rootScope.loadStats(true, false, undefined, 'agents');
        };
        
        $('#stats_event_types').on('shown.bs.modal', function() {
            $rootScope.bindStatsTooltips('#stats_event_types');
            $rootScope.stats.searchEventsTypes = '';
            $rootScope.stats.searchEventsDaily = '';
            $rootScope.$$phase || $rootScope.$apply();
        });
//        $('#stats_event_types .event-nav-tabs a').click(function (e) {
//            e.preventDefault();
//            $(this).tab('show');
//            $rootScope.bindStatsTooltips('#stats_event_types');
//
//            var rel = $(this).parent().attr('data-rel');
//            $rootScope.openEventTypes($rootScope.stats.event_details, rel);
//            $rootScope.$$phase || $rootScope.$apply();
//        });

        $rootScope.openEventTypes = function(event, tab) {

            tab = tab === undefined ? $('#stats_event_types .event-nav-tabs li.active').attr('data-rel') : tab;

            $rootScope.isLoading = true;
            $http.post('/call.php', {
                action: 'stats/get-event-details',
                event_id: event.event_id,
                tab: tab
            }).success(function(data, status, headers, config) {

                if(data.success) {

                    if(tab === 'event_type') {
                        $rootScope.stats.event_types = data.result.event_types;
                    }
                    else if(tab === 'event_daily') {
                        $rootScope.stats.event_daily = data.result.event_daily;
                    }
                    
                    $rootScope.stats.event_details = event;
                    
                    if(!$("#stats_event_types").hasClass('in')) {
                        
                        $('#stats_event_types').modal({
                            show: true
                        });
                    }
                }

                $rootScope.isLoading = false;
            });
        };

        $rootScope.openCallingHistory = function(agent) {

            $rootScope.isLoading = true;
            $http.post('/call.php', {
                action: 'stats/get-agent-calling-history',
                agent_id: agent.aid,
                date_start: $rootScope.getNowDateTime($rootScope.stats_agents_cal.date_start),
                date_end: $rootScope.getNowDateTime($rootScope.stats_agents_cal.date_end)
            }).success(function(data, status, headers, config) {

                if(data.success) {

                    $rootScope.stats.calling_history = data.result.calling_history;
                    $rootScope.stats.calling_history_agent = data.result.agent;

                    $('#stats_calling_history').modal({
                        show: true
                    });
                    
                    $rootScope.stats.statsAgentHistorySearch = '';
                    $rootScope.cchPaginationFilter();
                }

                $rootScope.isLoading = false;
            });
        };






        $rootScope.statsSortList = {
            column: 'dealer_name',
            descending: false
        };
        $rootScope.changeStatsListSorting = function(column) {
            var sort = $rootScope.statsSortList;
            if(sort.column === column) {
                sort.descending = !sort.descending;
            }
            else {
                sort.column = column;
                sort.descending = false;
            }
        };
        $rootScope.selectedStatsListCls = function(column) {
            return column === $rootScope.statsSortList.column && 'sort-' + ($rootScope.statsSortList.descending ? 'desc' : 'asc');
        };

        $rootScope.statsSortEvent = {
            column: 'dealer_name',
            descending: false
        };
        $rootScope.changeStatsEventSorting = function(column) {
            var sort = $rootScope.statsSortEvent;
            if(sort.column === column) {
                sort.descending = !sort.descending;
            }
            else {
                sort.column = column;
                sort.descending = false;
            }
        };
        $rootScope.selectedStatsEventCls = function(column) {
            return column === $rootScope.statsSortEvent.column && 'sort-' + ($rootScope.statsSortEvent.descending ? 'desc' : 'asc');
        };

        $rootScope.statsSortAgent = {
            column: 'first_name',
            descending: false
        };
        $rootScope.changeStatsAgentSorting = function(column) {
            var sort = $rootScope.statsSortAgent;
            if(sort.column === column) {
                sort.descending = !sort.descending;
            }
            else {
                sort.column = column;
                sort.descending = false;
            }
        };
        $rootScope.selectedStatsAgentCls = function(column) {
            return column === $rootScope.statsSortAgent.column && 'sort-' + ($rootScope.statsSortAgent.descending ? 'desc' : 'asc');
        };

        $rootScope.alerts_postponed_sort = {
            column: 'postpone_date',
            descending: false
        };
        $rootScope.changeAlertPostponeSorting = function(column) {
            var sort = $rootScope.alerts_postponed_sort;
            if(sort.column === column) {
                sort.descending = !sort.descending;
            }
            else {
                sort.column = column;
                sort.descending = false;
            }
        };
        $rootScope.selectedAlertPostponeCls = function(column) {
            return column === $rootScope.alerts_postponed_sort.column && 'sort-' + ($rootScope.alerts_postponed_sort.descending ? 'desc' : 'asc');
        };

        $rootScope.statsSortEventTypes = {
            column: 'type',
            descending: false
        };
        $rootScope.changeStatsEventTypesSorting = function(column) {
            var sort = $rootScope.statsSortEventTypes;
            if(sort.column === column) {
                sort.descending = !sort.descending;
            }
            else {
                sort.column = column;
                sort.descending = false;
            }
        };
        $rootScope.selectedStatsEventTypesCls = function(column) {
            return column === $rootScope.statsSortEventTypes.column && 'sort-' + ($rootScope.statsSortEventTypes.descending ? 'desc' : 'asc');
        };
        
        $rootScope.statsSortEventDaily = {
            column: 'day',
            descending: true
        };
        $rootScope.changeStatsEventDailySorting = function(column) {
            var sort = $rootScope.statsSortEventDaily;
            if(sort.column === column) {
                sort.descending = !sort.descending;
            }
            else {
                sort.column = column;
                sort.descending = false;
            }
        };
        $rootScope.selectedStatsEventDailyCls = function(column) {
            return column === $rootScope.statsSortEventDaily.column && 'sort-' + ($rootScope.statsSortEventDaily.descending ? 'desc' : 'asc');
        };
        
        $rootScope.statsSortAgentCallingHistory = {
            column: 'created_at',
            descending: true
        };
        $rootScope.changeStatsAgentCallingHistorySorting = function(column) {
            var sort = $rootScope.statsSortAgentCallingHistory;
            if(sort.column === column) {
                sort.descending = !sort.descending;
            }
            else {
                sort.column = column;
                sort.descending = false;
            }
        };
        $rootScope.selectedStatsAgentCallingHistoryCls = function(column) {
            return column === $rootScope.statsSortAgentCallingHistory.column && 'sort-' + ($rootScope.statsSortAgentCallingHistory.descending ? 'desc' : 'asc');
        };
        
        $rootScope.statsSortStatusDetails = {
            column: 'created_at',
            descending: true
        };
        $rootScope.changeStatsStatusDetailsSorting = function(column) {
            var sort = $rootScope.statsSortStatusDetails;
            if(sort.column === column) {
                sort.descending = !sort.descending;
            }
            else {
                sort.column = column;
                sort.descending = false;
            }
        };
        $rootScope.selectedStatsStatusDetailsCls = function(column) {
            return column === $rootScope.statsSortStatusDetails.column && 'sort-' + ($rootScope.statsSortStatusDetails.descending ? 'desc' : 'asc');
        };
    });
});