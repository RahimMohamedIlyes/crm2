var campaignsControllers = angular.module('CampaignsControllers', []);

campaignsControllers.controller('CampaignsViewController', ['$scope', '$http', '$filter', '$rootScope', '$location', '$timeout', '$modal', function($scope, $http, $filter, $rootScope, $location, $timeout, $modal) {

    $scope.updateTooltips = function() {
        setTimeout(function() {
            $('#campaignsView [title]').tooltip({
                placement: 'top',
                container: 'body'
            });
        }, 250);
    };

    $scope.lists = [];
    $scope.sort = {
        column: 'date_start',
        descending: false
    };
    $scope.client_sort = {
        column: 'created_at',
        descending: true
    };
    
    $scope.isDatePast = function(date) {
        
        return (moment(date)._d <= moment()._d);
    };
    
    
    $scope.searchClient = function(list) {
        
        $rootScope.isLoading = true;
        $http.post('/call.php', {
            action: 'clients/get-completed',
            list_id: list.lid,
            event_id: list.event_id
        }).success(function(data, status, headers, config) {

            if(data.success) {
                
                $('#find_client').modal('show');
                
                $scope.clients = [];
                $scope.clients = data.result.clients;
                
                setTimeout(function() {
                    $scope.$apply();
                }, 500);
                
                $rootScope.isLoading = false;
            }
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
    
    $scope.changeClientSorting = function(column) {
        var sort = $scope.client_sort;
        if(sort.column === column) {
            sort.descending = !sort.descending;
        }
        else {
            sort.column = column;
            sort.descending = false;
        }
    };
    
    $scope.selectedCls = function(column) {
        return column === $scope.sort.column && 'sort-' + ($scope.sort.descending ? 'desc' : 'asc');
    };
    $scope.selectedClientCls = function(column) {
        return column === $scope.client_sort.column && 'sort-' + ($scope.client_sort.descending ? 'desc' : 'asc');
    };

    $rootScope.isLoading = true;
    $http.post('/call.php', {
      action: 'campaigns/get-my-list'
    }).success(function(data, status, headers, config) {

        if(data.success) {
            $scope.total_pages = Math.ceil(data.result.lists.length / $scope.limit);
            $scope.lists = data.result.lists;
            $scope.updateTooltips();
            $rootScope.isLoading = false;
        }
    });
}]);