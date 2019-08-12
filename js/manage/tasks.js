var manageTasksControllers = angular.module('ManageTasksControllers', []);

manageTasksControllers.controller('ManageTasksViewController', ['$scope', '$http', '$routeParams', '$timeout', '$rootScope', '$filter', function($scope, $http, $routeParams, $timeout, $rootScope, $filter) {
    
    $scope.filter = {
        agent: '',
        event: '',
        type: ''
    };
    
    $rootScope.runOnAgentsLoaded(function() {
        
        var adjust_event_size_timeout;
        var adjust_event_size_callback = function(speed) {
            adjust_event_size_timeout = setTimeout(function() {
                var $event = $('#manageTasksView .event');
                $event.each(function() {
                    var $event_name = $(this).find('.event_name span');
                    $event_name.css('height', '').css('height', ($(this).outerHeight() - 2) + 'px');
                });
            }, speed ? speed : 250);
        };
        $(window).resize(adjust_event_size_callback);
        adjust_event_size_callback(0);

        $scope.dates = [];
        $scope.list_id = $routeParams.list_id;
        $scope.old_tasks = [];
        $scope.tasks = [];
        $scope.has_update = false;
        $rootScope.pageHasUpdates = false;
        $scope.has_saved = false;

        $scope.getLength = function(obj) {
            return Object.keys(obj).length;
        };
        
        $scope.createArraySize = function(size) {
            var arr = [];
            for(var i = 0; i < size; i++) {
                arr.push(i);
            }
            return arr;
        };

        var dates = [];
        for(i = 1; i <= 7; i++) {
            var t = moment().add(i, 'days').format('YYYY-MM-DD');
            dates.push({id: -i, title: t, date: t});
        }
        $scope.dates = dates;

        // Retrieve only active agents
        $scope.agents = _.filter($rootScope.agents, function(item) {
            return item.is_active === '1';
        });

        $scope.set_change = function() {
            $scope.has_update = true;
            $rootScope.pageHasUpdates = true;
            $scope.has_saved = false;
        };

        $scope.cancel = function() {
            $scope.has_update = false;
            $rootScope.pageHasUpdates = false;
            $scope.has_saved = false;
            $scope.tasks = angular.copy($scope.old_tasks, []);
        };
        
        $scope.hasListOrAuto = function(event) {
            
            var has_list = (
                    (typeof event.lists === 'object' && !$.isEmptyObject(event.lists))
                    || (typeof event.lists === 'array' && event.lists.length > 0)
                );
            var has_automated = (
                    (typeof event.automated === 'object' && !$.isEmptyObject(event.automated))
                    || (typeof event.automated === 'array' && event.automated.length > 0)
                );
        
            return has_list || has_automated;
        };

        $scope.save = function(tasks, agents) {

            $rootScope.isLoading = true;
            $http.post('/call.php', {
                action: 'tasks/save',
                tasks: tasks,
                agents: agents
            }).success(function(data, status, headers, config) {

                if(data.success) {

                    $scope.has_update = false;
                    $rootScope.pageHasUpdates = false;
                    $scope.has_saved = true;
                    $scope.old_tasks = angular.copy(tasks, []);
                    $rootScope.isLoading = false;

                    $rootScope.InitAlertScan();
                }
            });
        };
        
        $rootScope.isLoading = true;
        $http.post('/call.php', {
            action: 'lists/get-events',
            include_automated: true
        }).success(function(data, status, headers, config) {

            if(data.success) {
                
                $scope.events = data.result.events;
                $rootScope.isLoading = false;
            }
        });
        
        $scope.getTasks = function(event) {
            
            $rootScope.isLoading = true;
            $http.post('/call.php', {
                action: 'tasks/get-all',
                event_id: event.id
            }).success(function(data, status, headers, config) {

                if(data.success) {

                    var tasks = [];
                    var _t = data.result.tasks;
                    angular.forEach(_t, function(value, key) {
                        tasks.push(value);
                    });

                    $scope.tasks = tasks;
                    $scope.old_tasks = angular.copy(tasks, []);
                    $rootScope.isLoading = false;

                    console.log(data.result);

                    $timeout(function() {

                        var $table = angular.element('#manageTasksView table');
                        var $table_clone = $table.clone(true);
                        $table_clone.addClass('clone').find('tbody,tfoot').remove();
                    }, 100);
                }
            });
        };
    });
}]);