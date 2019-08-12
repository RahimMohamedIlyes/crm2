var manageClientsControllers = angular.module('ManageClientsControllers', []);

manageClientsControllers.controller('ManageClientsViewController', ['$scope', '$http', '$filter', '$timeout', '$rootScope', function($scope, $http, $filter, $timeout, $rootScope) {
    
    $scope.filter_is_reserved = '1';
    $scope.clients = [];
    $scope.limit = 10;
    $scope.current_page = 0;
    $scope.total_pages = 0;
    $scope.sort = {
        column: 'reserved_agent_id',
        descending: false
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
        var results = $filter("filter")($scope.clients, $scope.search);
        results = $filter("filter")(results, {is_reserved: $scope.filter_is_reserved});
        $scope.total_pages = Math.ceil(results.length / $scope.limit);
        
        $scope.current_page = 0;
    };
    $scope.$watch('search', $scope.paginationFilter);
    $scope.$watch('filter_is_reserved', $scope.paginationFilter);
    
    $scope.free = function(client, force) {
        
        force = force === undefined ? false : force;
        
        if(force) {
            
            $http.post('/call.php', {
                action: 'clients/free',
                client: client
            }).success(function(data, status, headers, config) {

                if(data.success) {
                    client.is_reserved = '0';
                    $('#free_client').modal('hide');
                }
            });
        }
        else {
            
            $scope.free_client = client;
            $('#free_client').modal('show');
        }
    };

    $scope.selectedCls = function(column) {
        return column === $scope.sort.column && 'sort-' + ($scope.sort.descending ? 'desc' : 'asc');
    };
    
    $scope.create_client = {};
    $scope.createClient = function(client, force) {
        
        client = client === undefined ? undefined : client;
        force = force === undefined ? false : force;
        
        if(!force) {
            $('#create_client').modal('show');
        }
        else {
            
            $('#create_client').modal('hide');
        }
    };

    $rootScope.isLoading = true;
    $http.post('/call.php', {
        action: 'clients/get-list'
    }).success(function(data, status, headers, config) {

        if(data.success) {

            $scope.clients = data.result.clients;
            $scope.paginationFilter();
            $rootScope.isLoading = false;
        }
    });
}]);