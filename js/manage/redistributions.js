var manageRedistributionsDragDropEnabled = false;
var DragCollection = window.DragCollection = [];
var manageRedistributionsControllers = angular.module('ManageRedistributionsControllers', []);

manageRedistributionsControllers.controller('ManageRedistributionsViewController', ['$scope', '$http', '$routeParams', '$timeout', '$filter', '$rootScope', function($scope, $http, $routeParams, $timeout, $filter, $rootScope) {
        
    $scope.totalDisplayed = 250;
    $scope.has_update = false;
    $scope.deleted = false;
    $scope.is_saved = false;
    $scope.agent_a_clients = [];
    $scope.agent_b_clients = [];
    $scope.old_agent_a_clients = [];
    $scope.old_agent_b_clients = [];
    
    var table_callback = function($table) {
        $table.find('thead, tbody').width($table.width() + $table.scrollLeft());
    };
    
    $scope.not = function(obj) {
        
        if(obj === undefined || obj === null || obj.complete_name === undefined) {
            return '';
        }
        
        return '!' + obj.complete_name;
    };
    
    $scope.sort1 = {
        column: 'last_call_attempt',
        descending: true
    };
    $scope.changeSorting1 = function(column) {
        var sort = $scope.sort1;
        if(sort.column === column) {
            sort.descending = !sort.descending;
        }
        else {
            sort.column = column;
            sort.descending = false;
        }
    };
    $scope.selectedCls1 = function(column) {
        return column === $scope.sort1.column && 'sort-' + ($scope.sort1.descending ? 'desc' : 'asc');
    };
    
    $scope.sort2 = {
        column: 'last_call_attempt',
        descending: true
    };
    $scope.changeSorting2 = function(column) {
        var sort = $scope.sort2;
        if(sort.column === column) {
            sort.descending = !sort.descending;
        }
        else {
            sort.column = column;
            sort.descending = false;
        }
    };
    $scope.selectedCls2 = function(column) {
        return column === $scope.sort2.column && 'sort-' + ($scope.sort2.descending ? 'desc' : 'asc');
    };
    
    
    $scope.update_collections = function() {
        
        DragCollection['agent_a_clients'] = {
            collection: $scope.agent_a_clients || [],
            bin: undefined,
            set_update: true
        };
        DragCollection['agent_b_clients'] = {
            collection: $scope.agent_b_clients || [],
            bin: undefined,
            set_update: true
        };
    };
    $scope.update_collections();
    
    $scope.toggleDragDrop = function() {
        
        $timeout(function() {
            var enable = true;
            var lists = $('#manageRedistributionsView .list');
            var sortable_lists = lists.find('[red-sortable]');
            
            lists.each(function() {
                if(!$(this).hasClass('enabled')) {
                    enable = false;
                }
            });

            if(enable) {
                sortable_lists.sortable('enable');
                lists.addClass('drag_drop');
                manageRedistributionsDragDropEnabled = true;
            }
            else {
                sortable_lists.sortable('disable');
                lists.removeClass('drag_drop');
                manageRedistributionsDragDropEnabled = false;
            }
        }, 150);
    };
    
    $scope.set_update = function() {
        $scope.has_update = true;
        $rootScope.pageHasUpdates = true;
        $scope.deleted = false;
        $scope.is_saved = false;
    };
    
    $scope.cancel = function() {
        
        $scope.agent_a_clients = angular.copy($scope.old_agent_a_clients, []);
        $scope.agent_b_clients = angular.copy($scope.old_agent_b_clients, []);
        
        $scope.has_update = false;
        $rootScope.pageHasUpdates = false;
        $scope.is_saved = false;
        $scope.deleted = false;
        
        $scope.update_collections();
        $scope.toggleDragDrop();
    };
    
    $scope.save = function(agent_a, agent_a_clients, agent_b, agent_b_clients) {
        
        $rootScope.isLoading = true;
        $http.post('/call.php', {
            action: 'lists/save-clients-redistribution',
            agent_a_id: agent_a.aid,
            agent_b_id: agent_b.aid,
            agent_a_clients: agent_a_clients,
            agent_b_clients: agent_b_clients
        }).success(function(data, status, headers, config) {

            if(data.success) {
                
                $scope.old_agent_a_clients = angular.copy($scope.agent_a_clients, []);
                $scope.old_agent_b_clients = angular.copy($scope.agent_b_clients, []);
                
                $scope.has_update = false;
                $rootScope.pageHasUpdates = false;
                $scope.is_saved = true;
                $scope.deleted = false;
                $scope.toggleDragDrop();
                
                $rootScope.isLoading = false;
            }
        });
    };
    
    $scope.loadClients = function(agent, section) {
        
        eval('$scope.agent_' + section + '_clients = [];');
        
        if(agent === null) {return;}
        
        $rootScope.isLoading = true;
        $http.post('/call.php', {
            action: 'lists/load-clients-for-redistribution',
            agent_id: agent.aid
        }).success(function(data, status, headers, config) {
            
            if(data.success) {
                
                eval('$scope.agent_' + section + '_clients = data.result.clients;');
                eval('$scope.old_agent_' + section + '_clients = angular.copy($scope.agent_' + section + '_clients, []);');
                
                $scope.update_collections();
                $scope.toggleDragDrop();
                $rootScope.isLoading = false;
            }
        });
    };
    
    $(window).resize(function() {
        table_callback($("#manageRedistributionsView .list table"));
    });
    $("#manageRedistributionsView .list table").scroll(function() {
        table_callback($(this));
    });
    
}]);

manageRedistributionsControllers.directive('redSortable', function () {
    return {
        scope: {
            collection: '=',
            drop: '&',
            bin: '=',
            set_update: '=',
            agent_a_clients: '=',
            agent_b_clients: '=',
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
                    && manageRedistributionsDragDropEnabled) {
                        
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
                    }
                });
            }
            
            element.sortable({
                connectWith: "[red-sortable]",
                delay: 150,
                revert: 150,
                tolerance: "pointer",
                scrollSensitivity: 10,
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
                    var helper = $('<' + helperTag + '/>');
                    return helper.append(elements);
                },
                stop: function (e, ui) {
                    
                    scope.$root.isLoading = true;
                    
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
                            scope.$parent.set_update();
                        }
                    });

                    var temp = scope.collection.slice(0);
                    scope.$apply(function(scope) {
                        while (scope.collection.length) scope.collection.pop();
                    });
                    scope.$apply(function(scope) {
                        for (var i = 0; i < temp.length; i++) scope.collection.push(temp[i]);
                        
                        scope.$root.isLoading = false;
                    });

                    ui.item.closest(elementTagName).find('> .selected').removeClass('selected');
                }
            });
        }
    };
});

manageRedistributionsControllers.filter('redistType', [function () {
    return function(clients, filter) {
        
        function isNot(val) {
            return (val === null || val === '0' || val === 'null');
        };
        
        var _clients = [];
        angular.forEach(clients, function(client, key) {
            if(filter === '' || filter === null || filter === undefined
            || (filter === '1' && client.postpone_evening !== '1' && !isNot(client.postpone_date))
            || (filter === '2' && client.postpone_evening === '1')) {
            
                _clients.push(client);
            }
        });
        
        return _clients;
    };
}]);