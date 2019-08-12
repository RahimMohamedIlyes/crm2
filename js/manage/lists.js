var manageListDragDropEnabled = false;
var DragCollection = window.DragCollection = [];
var manageListsControllers = angular.module('ManageListsControllers', []);

manageListsControllers.controller('ManageListsViewController', ['$scope', '$http', '$routeParams', '$timeout', '$filter', '$rootScope', function($scope, $http, $routeParams, $timeout, $filter, $rootScope) {
    
    $('#manageListsView [title]').tooltip({
        placement: 'top',
        container: 'body'
    });
    
    $scope.totalDisplayed = 30000;
    $scope.scroll_max_left = 25;
    $scope.scroll_max_right = 25;
    
    $scope.filters = [{
        id: 'type',
        name: 'type',
        title: $rootScope.t('list-type'),
        sort: 'asc'
    }, {
        id: 'call-attempts',
        name: 'call_attempts',
        title: $rootScope.t('call-attemps'),
        sort: 'asc'
    }, {
        id: 'car-year',
        name: 'car_year',
        title: $rootScope.t('car-year'),
        sort: 'desc'
    }, {
        id: 'car-model',
        name: 'car_model',
        title: $rootScope.t('car-model'),
        sort: 'asc'
    }, {
        id: 'car-brand',
        name: 'car_brand',
        title: $rootScope.t('car-brand'),
        sort: 'asc'
    }, {
        id: 'car-contract-end-date',
        name: 'car_contract_end_date',
        title: $rootScope.t('car-contract-end-date'),
        sort: 'asc'
    }, {
        id: 'language',
        name: 'language',
        title: $rootScope.t('language'),
        sort: 'asc'
    }, {
        id: 'first-name',
        name: 'first_name',
        title: $rootScope.t('first-name'),
        sort: 'asc'
    }, {
        id: 'last-name',
        name: 'last_name',
        title: $rootScope.t('last-name'),
        sort: 'asc'
    }];
    
    $scope.event_custom_filters = angular.copy($scope.filters, []);
    $scope.event_custom_filters_final = angular.copy($scope.filters, []);
    $scope.list_custom_filters = angular.copy($scope.filters, []);
    $scope.list_custom_filters_final = angular.copy($scope.filters, []);
    $scope.event_order_by = '';
    $scope.list_order_by = '';
    $scope.filter_type = '';
    $scope.old_event_clients = [];
    $scope.old_list_clients = [];
    $scope.old_event_clients_tmp = [];
    $scope.old_list_clients_tmp = [];
    $scope.lists = [];
    $scope.erase = [];
    $scope.eventSelected = false;
    $scope.listSelected = false;
    $scope.has_update = false;
    $rootScope.pageHasUpdates = false;
    $scope.is_saved = false;
    $scope.is_new = false;
    $scope.event_clients_all = [];
    $scope.event_clients_tmp = [];
    $scope.event_clients = [];
    $scope.list_clients = [];
    $scope.list_clients_tmp = [];
    $scope.current_list = {};
    $scope.firstColUniq = [];
    
    manageListDragDropEnabled = false;
    
    $scope.openFilter = function(type, filters) {
        
        $scope.filter_type = type;
        $scope.filter_list = filters;
        $scope.old_filter_list = angular.copy(filters, []);
        $('#list_filters').modal('show');
    };
    $scope.toggleSortFilter = function(filter) {
        
        if(filter.sort === 'asc') {
            filter.sort = 'desc';
        }
        else {
            filter.sort = 'asc';
        }
    };
    
    $scope.updateFirstColSplitter = function(type) {
        
        if(type === 'event') {
            $scope.firstColUniqLeft = _.uniq($scope.event_clients, function(client) {
                return client[$scope.event_custom_filters_final[0].name];
            });
            $scope.selected_first_col_moving_left = '';
        }
        else if(type === 'list') {
            $scope.firstColUniqRight = _.uniq($scope.list_clients, function(client) {
                return client[$scope.list_custom_filters_final[0].name];
            });
            $scope.selected_first_col_moving_right = '';
        }
    };
    
    $scope.moveFirstColLeft = function(selection) {
        
        if(!isNaN(selection)) {
            selection = parseInt(selection);
        }
        
        bootbox.confirm($rootScope.t('manage-list-confirm-move-left', {':value': selection}), function(has_confirmed) {

            if(has_confirmed) {
                
                $scope.$apply(function() {
                    var o = {};
                    o[$scope.list_custom_filters_final[0].name] = selection;
                    var to_move = _.where($scope.list_clients, o);
                    $scope.event_clients = $scope.event_clients.concat(to_move);
                    $scope.list_clients = _.difference($scope.list_clients, to_move);
                    $scope.update_collections();
                    $scope.set_update();
                    $('#manageListsView .list.right table .selected').removeClass('selected');
                    $scope.total_selection_right = 0;
                    $scope.selected_first_col_moving_right = '';
                    $scope.updateFirstColSplitter('list');
                    $scope.updateFirstColSplitter('event');
                });
            }
        });
    };
    
    $scope.moveFirstColRight = function(selection) {
        
        if(!isNaN(selection)) {
            selection = parseInt(selection);
        }
        
        bootbox.confirm($rootScope.t('manage-list-confirm-move-right', {':value': selection}), function(has_confirmed) {

            if(has_confirmed) {
                
                $scope.$apply(function() {
                    var o = {};
                    o[$scope.event_custom_filters_final[0].name] = selection;
                    var to_move = _.where($scope.event_clients, o);
                    $scope.list_clients = $scope.list_clients.concat(to_move);
                    $scope.event_clients = _.difference($scope.event_clients, to_move);
                    $scope.update_collections();
                    $scope.set_update();
                    $('#manageListsView .list.left table .selected').removeClass('selected');
                    $scope.total_selection_left = 0;
                    $scope.selected_first_col_moving_left = '';
                    $scope.updateFirstColSplitter('list');
                    $scope.updateFirstColSplitter('event');
                });
            }
        });
    };
    
    $scope.moveToList = function(id, type) {
        
        var list = _.where($scope.lists, {id: parseInt(id)})[0];
        var direction = (type === 'event') ? 'left' : 'right';
        
        if($('#manageListsView .list.' + direction + ' table .selected').length === 0) {
            bootbox.alert($rootScope.t('select-clients'));
            return;
        }
        
        bootbox.confirm($rootScope.t('manage-list-move-to-list', {':list': list.title}), function(has_confirmed) {

            if(has_confirmed) {
                
                $scope.$apply(function() {
                    
                    var to_move = [];
                    $('#manageListsView .list.' + direction + ' table .selected').each(function() {
                        var found = false;
                        if(type === 'event') {
                            found = _.where($scope.event_clients, {client_action_id: parseInt($(this).attr('id').replace(/\D+/, ''))});
                        }
                        else {
                            found = _.where($scope.list_clients, {client_action_id: parseInt($(this).attr('id').replace(/\D+/, ''))});
                        }
                        
                        if(found.length > 0) {
                            to_move.push(found[0]);
                        }
                        
                       $(this).removeClass('selected'); 
                    });
                    
                    if(type === 'event') {
                        list.clients += to_move.map(function(el) {return el.client_action_id;}).join(',') + ',';
                        $scope.event_clients = _.difference($scope.event_clients, to_move);
                        
                        $scope.total_selection_left = 0;
                        $scope.selected_list_moving_1 = '';
                    }
                    else {
                        list.clients += to_move.map(function(el) {return el.client_action_id;}).join(',') + ',';
                        $scope.list_clients = _.difference($scope.list_clients, to_move);
                        
                        $scope.total_selection_right = 0;
                        $scope.selected_list_moving_1 = '';
                    }
                    
                    var clients_for_save = $scope.getClientsFromIds($scope.event_clients_all, list.clients.split(','));
                    $scope.save(list, clients_for_save, true, function() {
                        $scope.save($scope.current_list, $scope.list_clients);
                    });
                    
                    $scope.update_collections();
                    $scope.set_update();
                    
                    $scope.updateFirstColSplitter('list');
                    $scope.updateFirstColSplitter('event');
                });
            }
        });
    };
    
    $scope.applyFilters = function(type, filters) {
        
        $rootScope.isLoading = true;
        
        $timeout(function() {
            
            var order_by = [];
            angular.forEach(filters, function(value, key) {
                var id = value.id.replace(/-/g, '_');
                if(value.sort === 'desc') {
                    order_by.push('-' + id);
                }
                else {
                    order_by.push('+' + id);
                }
            });

            if(type === 'list') {
                
                var tmp = $scope.list_clients.concat($scope.list_clients_tmp);
                $scope.list_clients = $filter('orderBy')(tmp, order_by);
                $scope.list_clients_tmp = [];
                $scope.list_custom_filters_final = angular.copy($scope.list_custom_filters, []);
                $scope.updateFirstColSplitter('list');
                $('#manageListsView .list.right table .selected').removeClass('selected');
                $scope.total_selection_right = 0;
                
                $scope.set_update();
            }
            else if(type === 'event') {

                var tmp = $scope.event_clients.concat($scope.event_clients_tmp);
                $scope.event_clients = $filter('orderBy')(tmp, order_by);
                $scope.event_clients_tmp = [];
                $scope.event_custom_filters_final = angular.copy($scope.event_custom_filters, []);
                $scope.updateFirstColSplitter('event');
                $('#manageListsView .list.left table .selected').removeClass('selected');
                $scope.total_selection_left = 0;
            }

            $scope.update_collections();

            $('#list_filters').modal('hide');
            $rootScope.isLoading = false;
        }, 10);
    };
    $scope.cancelFilters = function(type) {
        
        if($scope.old_filter_list === undefined) {return;}
        
        if(type === 'event') {
            $scope.event_custom_filters = angular.copy($scope.old_filter_list, []);
            $scope.event_order_by = '';
        }
        else if(type === 'list') {
            $scope.list_custom_filters = angular.copy($scope.old_filter_list, []);
            $scope.list_order_by = '';
        }
        
        $('#list_filters').modal('hide');
        $scope.update_collections();
    };
    
    $scope.loadMore = function(type) {
        
        if(type === 'event') {
            $scope.scroll_max_left += 25;
        }
        else if(type === 'list') {
            $scope.scroll_max_right += 25;
        }
    };
    
    $scope.getStats = function(list) {
        
        var result = {
            total_invalid: 0,
            total_meetings: 0,
            total_completed: 0,
            total_left: list.length
        };
        angular.forEach(list, function(value, key) {
            
            if(value.meeting_date) {
                result.total_meetings++;
            }
            if(value.phone1_invalid) {
                result.total_invalid++;
            }
            if(value.phone2_invalid) {
                result.total_invalid++;
            }
            if(value.phone3_invalid) {
                result.total_invalid++;
            }
            if($rootScope.isFinalStatus(value.status_1)
            || $rootScope.isFinalStatus(value.status_2)
            || $rootScope.isFinalStatus(value.status_3)
            || value.meeting_date) {
                result.total_completed++;
            }
        });
        
        result.total_left -= result.total_completed;
        
        return result;
    };
    
    $scope.limitClients = function() {
        
        var max = $scope.totalDisplayed;
        var cl = $scope.event_clients.length;
        var ll = $scope.list_clients.length;
        
        if(cl > max) {
            var exceed = $scope.event_clients.slice(max);
            $scope.event_clients_tmp = exceed.concat($scope.event_clients_tmp);
            $scope.event_clients = $scope.event_clients.slice(0, max);
        }
        else if(cl < max) {
            var missing = $scope.event_clients_tmp.slice(0, max - cl);
            $scope.event_clients_tmp = $scope.event_clients_tmp.slice(max - cl);
            $scope.event_clients = $scope.event_clients.concat(missing);
        }
        
        if(ll > max) {
            var exceed = $scope.list_clients.slice(max);
            $scope.list_clients_tmp = exceed.concat($scope.list_clients_tmp);
            $scope.list_clients = $scope.list_clients.slice(0, max);
        }
        else if(ll < max) {
            var missing = $scope.list_clients_tmp.slice(0, max - ll);
            $scope.list_clients_tmp = $scope.list_clients_tmp.slice(max - ll);
            $scope.list_clients = $scope.list_clients.concat(missing);
        }
        
        if($scope.old_event_clients_tmp === null) {
            $scope.old_event_clients = angular.copy($scope.event_clients, []);
            $scope.old_event_clients_tmp = angular.copy($scope.event_clients_tmp, []);
        }
        if($scope.old_list_clients_tmp === null) {
            $scope.old_list_clients = angular.copy($scope.list_clients, []);
            $scope.old_list_clients_tmp = angular.copy($scope.list_clients_tmp, []);
        }
    };
    
    $scope.readjustClients = function() {
        
        var client_ids_from_list = '';
        angular.forEach($scope.lists, function(value, key) {
            if(value === '') {return;}
            client_ids_from_list += value.clients;
        });

        $scope.event_clients = $scope.removeClientFromEvent($scope.event_clients, client_ids_from_list.split(','));
    };
    
    $scope.removeClientFromEvent = function(event_clients, clients_ids_to_remove) {
        
        angular.forEach(clients_ids_to_remove, function(value, key) {
            if(value === '') {return;}
            event_clients = _.without(event_clients, _.findWhere(event_clients, {id: parseInt(value)}));
        });
        
        return event_clients;
    };
    
    $scope.getClientsFromIds = function(all_clients, clients_idx) {
        
        var clients = [];
        angular.forEach(clients_idx, function(value, key) {
            if(value === '') {return;}
            var c = _.findWhere(all_clients, {id: parseInt(value)});
            if(c !== undefined) {
                clients.push(c);
            }
        });
        
        return clients;
    };
    
    $scope.loadLists = function() {
        
        $scope.lists.push({
            id: 'create',
            title: '+ ' + $rootScope.t('create-new-list')
        });
    };
    
    $scope.update_collections = function() {
        
        $scope.limitClients();
        
        DragCollection['event_clients'] = {
            collection: $scope.event_clients || [],
            bin: undefined,
            set_update: true
        };
        DragCollection['list_clients'] = {
            collection: $scope.list_clients || [],
            bin: undefined,
            set_update: true
        };
        DragCollection['event_custom_filters'] = {
            collection: $scope.event_custom_filters || [],
            bin: undefined,
            set_update: false
        };
        DragCollection['list_custom_filters'] = {
            collection: $scope.list_custom_filters || [],
            bin: undefined,
            set_update: false
        };
    };
    $scope.update_collections();
    
    var table_callback = function($table) {
        $table.find('thead, tbody').width($table.width() + $table.scrollLeft());
    };
    
    $scope.toggleDragDrop = function() {
        
        $timeout(function() {
            var enable = true;
            var lists = $('#manageListsView .list');
            var sortable_lists = lists.find('[sortable]');
            lists.each(function() {
                if(!$(this).hasClass('enabled')) {
                    enable = false;
                }
            });

            if(enable) {
                sortable_lists.sortable('enable');
                lists.addClass('drag_drop');
                manageListDragDropEnabled = true;
            }
            else {
                sortable_lists.sortable('disable');
                lists.removeClass('drag_drop');
                manageListDragDropEnabled = false;
            }
        }, 150);
    };
    
    $scope.shuffle = function(list) {
        
        var m = list.length, ms = 0, msarr = [], t, i;
        var $ms = $('#list_clients tr.selected');
        
        $ms.each(function() {
            msarr.push($(this).index());
            ms++;
        });

        // If one selection or less has been made, shuffle the whole thing
        if(ms <= 1) {
            
            //list = list.concat($scope.list_clients_tmp);
            
            // While there remain elements to shuffle
            while(m) {

                // Pick a remaining element.
                i = Math.floor(Math.random() * m--);

                // And swap it with the current element.
                t = list[m];
                list[m] = list[i];
                list[i] = t;
            }
            
            //$scope.update_collections();
        }
        else {
            
            while(ms) {

                // Pick a remaining element.
                i = Math.floor(Math.random() * ms--);

                // And swap it with the current element.
                t = list[msarr[ms]];
                list[msarr[ms]] = list[msarr[i]];
                list[msarr[i]] = t;
            }
        }
        
        $scope.set_update();

        return list;
    };
    
    $scope.set_update = function() {
        $scope.has_update = true;
        $rootScope.pageHasUpdates = true;
        $scope.deleted = false;
        $scope.is_saved = false;
    };
    
    $scope.cancel = function() {
        
        $scope.event_clients = angular.copy($scope.old_event_clients, []);
        $scope.list_clients = angular.copy($scope.old_list_clients, []);
        
        $scope.event_clients_tmp = angular.copy($scope.old_event_clients_tmp, []);
        $scope.list_clients_tmp = angular.copy($scope.old_list_clients_tmp, []);
        
        $scope.cancelFilters('list');
        
        if($scope.is_new) {
            $scope.listSelected = false;
        }
        $scope.has_update = false;
        $rootScope.pageHasUpdates = false;
        $scope.is_saved = false;
        $scope.is_new = false;
        $scope.deleted = false;

        $('#manageListsView table .selected').removeClass('selected');
        $scope.total_selection_left = 0;
        $scope.total_selection_right = 0;
        
        $scope.scroll_max_left = 25;
        $scope.scroll_max_right = 25;
        
        $scope.update_collections();
        $scope.toggleDragDrop();
    };
    
    $scope.save = function(list, clients, no_update, callback) {
        
        no_update = no_update || false;
        
        $rootScope.isLoading = true;
        $http.post('/call.php', {
            action: 'lists/save',
            list: list,
            clients: clients,
            event_id: $scope.selected_event.id
        }).success(function(data, status, headers, config) {

            if(data.success) {

                if(data.result.answer === 'INSERT') {
                    list.id = data.result.id;
                }

                list.clients = data.result.clients;
                
                if(!no_update) { 
                    $scope.old_list_clients = angular.copy($scope.list_clients, []);
                    $scope.old_event_clients_tmp = null;
                    $scope.old_list_clients_tmp = null;
                    $scope.has_update = false;
                    $scope.is_saved = true;
                    $scope.is_new = false;
                    $scope.deleted = false;
                    $scope.toggleDragDrop();
                    $rootScope.pageHasUpdates = false;
                }
                
                $rootScope.isLoading = false;
                
                $scope.update_collections();
                
                if(typeof callback === 'function') {
                    callback();
                }
            }
        });
    };
    
    $scope.delete = function(list, skipWarning) {

        if(!skipWarning) {

            $scope.erase = list;
            $('#delete_list').modal('show');  
        }
        else {
            
            $rootScope.isLoading = true;
            $http.post('/call.php', {
                action: 'lists/delete',
                id: list.id
            }).success(function(data, status, headers, config) {
                
                if(data.success) {
                    
                    $scope.event_clients = angular.copy($scope.event_clients_all, []);
                    $scope.lists.splice($scope.lists.indexOf(list), 1);
                    $scope.list_clients = [];
                    
                    $('#delete_list').modal('hide');
                    $scope.toggleDragDrop();
                    $scope.deleted = true;
                    $scope.is_saved = false;
                    $scope.has_update = false;
                    $rootScope.pageHasUpdates = false;
                    $scope.listSelected = false;
                    $scope.total_selection_right = 0;
                    
                    $scope.cancelFilters('list');
                    
                    $scope.readjustClients();
                    
                    $scope.update_collections();
                    
                    $rootScope.isLoading = false;
                }
            });
        }
    };
    
    $scope.addList = function(name) {
        
        if(name.trim() === '') {return false;}
        
        var list = {id: 'new', title: name, clients: ''};
        $scope.lists.push(list);
        $scope.selected_list = list;
        $scope.selectList(list);
        $scope.new_list_name = '';
        
        $scope.set_update();
        
        $scope.is_new = true;
        $scope.total_selection_right = 0;
        
        $scope.cancelFilters('list');
    };
    
    $scope.selectList = function(list) {
        
        $rootScope.isLoading = true;
        
        $timeout(function() {
            $scope.list_clients = [];
            $scope.listSelected = false;

            if(list === null || list.id === undefined) {

                $scope.toggleDragDrop();
            }
            else if(list.id === 'create') {

                setTimeout(function() {
                    $('#manage_lists_add_list').trigger('focus');
                }, 100);
                $scope.toggleDragDrop();
            }
            else {

                if(list.clients !== undefined) {
                    $scope.selected_list_moving_2 = '';
                    $scope.current_list = list;
                    $scope.list_clients = $scope.getClientsFromIds($scope.event_clients_all, list.clients.split(','));
                    $scope.list_clients_tmp = [];
                    $scope.old_list_clients = angular.copy($scope.list_clients.concat($scope.list_clients_tmp), []);
                    $scope.cancelFilters('list');
                    $scope.total_selection_right = 0;
                    $scope.updateFirstColSplitter('list');
                }

                $scope.listSelected = true;
                $scope.toggleDragDrop();
                $scope.update_collections();
            }
            $rootScope.isLoading = false;
        }, 10);
    };
    
    $scope.selectEvent = function(event) {
        
        if(event === null) {
            $scope.eventSelected = false;
            $scope.event_clients = [];
            $scope.old_event_clients = [];
            return;
        }
        
        $scope.selected_list_moving_1 = undefined;
        $scope.selected_list_moving_2 = undefined;
        
        $rootScope.isLoading = true;
        $http.post('/call.php', {
            action: 'lists/get-infos-for-event',
            event_id: event.id
        }).success(function(data, status, headers, config) {

            if(data.success) {
                
                $scope.event_clients_all = angular.copy(data.result.clients, []);
                $scope.event_clients = data.result.clients;
                $scope.lists = data.result.lists;
                $scope.list_clients = [];
                
                $scope.readjustClients();
                
                $scope.old_list_clients = angular.copy($scope.list_clients, []);
                $scope.old_event_clients = angular.copy($scope.event_clients, []);
                $scope.old_list_clients_tmp = null;
                $scope.old_event_clients_tmp = null;
                
                $scope.eventSelected = true;
                $scope.toggleDragDrop();
                
                $scope.cancelFilters('list');
                
                $(window).resize(function() {
                    table_callback($("#manageListsView .list table"));
                });
                $("#manageListsView .list table").scroll(function() {
                    table_callback($(this));
                });
                
                $scope.loadLists();
                $scope.updateFirstColSplitter('event');
                $scope.updateFirstColSplitter('list');
                
                console.log(data.result);
                
                $rootScope.isLoading = false;
            }
        });
    };
    
    $rootScope.isLoading = true;
    $http.post('/call.php', {
        action: 'lists/get-events'
    }).success(function(data, status, headers, config) {

        if(data.success) {
            
            $scope.events = data.result.events;
            
            $scope.cancelFilters('event');
            $scope.cancelFilters('list');
            $rootScope.isLoading = false;
        }
    });
}]);






























manageListsControllers.directive('sortable', function () {
    return {
        scope: {
            collection: '=',
            drop: '&',
            bin: '=',
            set_update: '=',
            event_clients: '=',
            list_clients: '=',
            disableMultiple: '='
        },
        link: function (scope, element, attrs) {
            
            var draggedEls = [];
            var prevPosition = null;
            var draggedElements;

            var elementTagName = element.prop('tagName');
            var helperTag = attrs.helperTag || 'tr';

            if (!scope.disableMultiple) {
                
                element.on('click', attrs.childrenTag || 'tr', function (e) {
                    
                    var $this = $(this);
                    var tag = $this[0].nodeName;

                    var last_clicked = $this.parent().find('.last_clicked');
                    var was_selected = $this.hasClass('selected');
                    var has_more_than_one = false;
                    
                    if ($(e.toElement).closest('.task-controls').length === 0
                    && manageListDragDropEnabled) {
                        
                        if(e.shiftKey && last_clicked.length > 0) {
                            
                            if(last_clicked.index() > $this.index()) {
                                var _tmp = $this.parent().find(tag + ':lt(' + last_clicked.index() + '):gt(' + $this.index() + ')');
                                _tmp.addClass("selected");
                            }
                            else {
                                var _tmp = $this.parent().find(tag + ':lt(' + $this.index() + '):gt(' + last_clicked.index() + ')');
                                _tmp.addClass("selected");
                            }
                        }
                        else {
                            
                            var _tmp = $this.parent().find('.selected').not($this[0]);
                            _tmp.removeClass('selected');
                            
                            has_more_than_one = _tmp.length > 0;
                        }
                        
                        if(!e.shiftKey && was_selected && has_more_than_one) {
                            $this.addClass("selected");
                        }
                        else {
                            $this.toggleClass("selected");
                        }

                        last_clicked.removeClass('last_clicked');
                        $this.addClass('last_clicked');
                        
                        var list = $this.parents('.list:eq(0)');
                        if(list.hasClass('left')) {
                            scope.$parent.total_selection_left = list.find('.selected').length;
                        }
                        else {
                            scope.$parent.total_selection_right = list.find('.selected').length;
                        }
                        
                        scope.$apply();
                    }
                });
            }

            element.sortable({
                connectWith: ".sortable_list",
                delay: 150,
                revert: 150,
                tolerance: "pointer",
                scroll: false,
                start: function (e, ui) {
                    
                    DragCollection[attrs.id].collection = scope.collection || [];
                    DragCollection[attrs.id].bin = scope.bin;

                    prevPosition = ui.item.index();
                    ui.placeholder.height(ui.item.height());
                },
                helper: function (e, item) {

                    // Basically, if you grab an unhighlighted item to drag,
                    // it will deselect (unhighlight) everything else
                    if (!item.hasClass('selected')) {
                        item.addClass('selected').siblings().removeClass('selected');
                    }

                    //////////////////////////////////////////////////////////////////////
                    // HERE'S HOW TO PASS THE SELECTED ITEMS TO THE `stop()` FUNCTION:

                    // Clone the selected items into an array
                    var elements = item.parent().children('.selected').clone();

                    // Add a property to `item` called 'multidrag` that contains the
                    // selected items, then remove the selected items from the source list
                    item.data('multidrag', elements);
                    draggedElements = item.siblings('.selected').clone();
                    item.siblings('.selected').addClass('dragged');

                    // Now the selected items exist in memory, attached to the `item`,
                    // so we can access them later when we get to the `stop()` callback
                    
                    //Create the helper
                    var helper = $('<div>');
                    return helper.append(elements);
                },
                stop: function (e, ui) {
                    
                    scope.$root.isLoading = true;
                    
                    if(ui.item.parents('.list:eq(0)').hasClass('left')) {
                        scope.$parent.total_selection_left = 0;
                    }
                    else {
                        scope.$parent.total_selection_right = 0;
                    }
                    
                    var elements = ui.item.data('multidrag'),
                        destination = DragCollection[ui.item.closest(
                        elementTagName + ':not(#' + ui.item.attr('id') + ')').attr('id')],
                        destinationCollection = destination.collection,
                        destinationBin = destination.bin,
                        newPostion = ui.item.index(),
                        i = 0;

                    // For each moved element we need to update collections
                    elements.each(function () {
                        // find proper moved object
                        var id = $(this).attr('id').split('_')[1];

                        var find = _.find(scope.collection, function (element) {
                            return element.id == id;
                        });

                        draggedEls.push(find);
                        i++;
                    });
                    
                    ui.item.detach();

                    //remove all dragged elements from source collection
                    for (var j = 0; j < draggedEls.length; j++) {
                        for (var k = 0; k < scope.collection.length; k++) {
                            if (scope.collection[k].id === draggedEls[j].id) {
                                scope.collection.splice(k, 1);
                            }
                        }
                    }

                    for (var r = 0; r < draggedEls.length; r++) {
                        destinationCollection.splice(newPostion + r, 0, draggedEls[r]);
                    }
                    
                    // call the passed drop function
                    scope.$apply(function (scope) {
                        var fn = scope.drop();
                        if ('undefined' !== typeof fn) {
                            fn(draggedEls,
                            destinationBin,
                            destinationCollection[newPostion - 1],
                            destinationCollection[newPostion + i]);
                        }
                        draggedEls = [];
                        
                        if(destination.set_update) {
                            scope.$parent.scroll_max_left = 25;
                            scope.$parent.scroll_max_right = 25;
                            
                            scope.$parent.set_update();
                        }
                    });

                    var temp = scope.collection.slice(0);
                    scope.$apply(function(scope) {
                        while (scope.collection.length) scope.collection.pop();
                    });
                    scope.$apply(function(scope) {
                        for (var i = 0; i < temp.length; i++) scope.collection.push(temp[i]);
                        
                        $('#manageListsView table .selected').removeClass('selected');
                        scope.$parent.total_selection_left = 0;
                        scope.$parent.total_selection_right = 0;
                        
                        scope.$parent.update_collections();
                        
                        scope.$parent.updateFirstColSplitter('event');
                        scope.$parent.updateFirstColSplitter('list');
                        
                        scope.$root.isLoading = false;
                        
                    });
                    
                    ui.item.closest(elementTagName).find('> .selected').removeClass('selected');
                }
            });
        }
    };
});

manageListsControllers.directive('whenScrolled', function() {
    return function(scope, elm, attr) {
        var raw = elm[0];
        
        elm.bind('scroll', function() {
            if((raw.scrollTop + raw.offsetHeight + 5) >= raw.scrollHeight) {
                scope.$apply(attr.whenScrolled);
            }
        });
    };
});