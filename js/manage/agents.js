var manageAgentsControllers = angular.module('ManageAgentsControllers', []);

manageAgentsControllers.controller('ManageAgentsViewController', ['$scope', '$http', '$filter', '$timeout', '$rootScope', function($scope, $http, $filter, $timeout, $rootScope) {
    
    $timeout(function() {
        $('#manageAgentsView [title]').tooltip({
            placement: 'top',
            container: 'body'
        });
    }, 250);
    
    $scope.filter_active = '1';
    $scope.old_agents = [];
    $scope.has_modifications = false;
    $scope.agents = [];
    $scope.limit = 10000;
    $scope.current_page = 0;
    $scope.total_pages = 0;
    $scope.sort = {
        column: 'first_name',
        descending: false
    };
    $scope.saved = false;
    $scope.add_agent = {};
    $scope.reset_add_agent = function() {
        $scope.add_agent = {
            first_name: '',
            last_name: '',
            email: '',
            email_changed: false,
            username: '',
            username_changed: false,
            password: '',
            is_active: '1',
            permissions: {
                search_clients: false
            }
        };
    };
    $scope.reset_add_agent();
    
    $scope.cancel = function() {
        $scope.saved = false;
        $scope.has_modifications = false;
        $rootScope.pageHasUpdates = false;
        $scope.agents = angular.copy($scope.old_agents, []);
    };
    $scope.setAutoValue = function(agent) {

        var username = '';
        if(agent.first_name.length > 0) {
            username += agent.first_name.substring(0, 1).toLowerCase();
        }
        if(agent.last_name.length > 0) {
            username += agent.last_name.toLowerCase();
        }
        if(!agent.email_changed) {
            $scope.add_agent.email = username + '@fmt2001.com';
        }
        if(!agent.username_changed) {
            $scope.add_agent.username = username;
        }
    };
    $scope.setModifications = function(val) {
        $scope.has_modifications = val;
        $rootScope.pageHasUpdates = val;
        $scope.saved = false;
    };
    $scope.setPassword = function($event, agent) {
        agent.modify_password = true;
        $timeout(function() {
            $event.target.nextElementSibling.focus();
        }, 100);
    };

    $scope.save = function(agents) {

        $rootScope.isLoading = true;
        $http.post('/call.php', {
            action: 'agents/save',
            agents: agents
        }).success(function(data, status, headers, config) {

            if(data.success) {

                if(data.result.answer === 'INSERT') {

                    agents.aid = data.result.id;
                    $scope.agents.push(agents);
                    $scope.reset_add_agent();
                    agents.modify_password = false;
                }
                else {
                    $scope.has_modifications = false;
                    $rootScope.pageHasUpdates = false;
                }
                
                $scope.saved = true;
                $scope.old_agents = angular.copy($scope.agents, []);
                $rootScope.agents = angular.copy(agents, []);
            }
            else {

                if(data.result === 'DUPLICATE') {
                    $('#duplicate_agent').modal('show');
                }
            }
            
            $rootScope.isLoading = false;
        });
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

    $scope.paginationFilter = function() {

        var results = $filter("filter")($scope.agents, $scope.search);
        results = $filter("filter")(results, $scope.filter_type);
        
        $scope.total_pages = Math.ceil(results.length / $scope.limit);
    };

    $scope.$watch('search', $scope.paginationFilter);
    $scope.$watch('filter_type', $scope.paginationFilter);

    $scope.selectedCls = function(column) {
        return column === $scope.sort.column && 'sort-' + ($scope.sort.descending ? 'desc' : 'asc');
    };

    $rootScope.isLoading = true;
    $http.post('/call.php', {
        action: 'agents/get-list',
        limit: $scope.limit,
        page: $scope.current_page 
    }).success(function(data, status, headers, config) {

        if(data.success) {

            $scope.total_pages = Math.ceil(data.result.length / $scope.limit);
            $scope.agents = data.result;
            $scope.old_agents = angular.copy($scope.agents, []);
            
            $rootScope.isLoading = false;
        }
    });
}]);

manageAgentsControllers.filter('range', function() {
  return function(input, total) {
    total = parseInt(total);
    for (var i=0; i<total; i++)
      input.push(i);
    return input;
  };
});

manageAgentsControllers.filter('startFrom', function() {
  return function(input, start) {
    if(input) {
        start = +start;
        return input.slice(start);
    }
    return [];
  };
});