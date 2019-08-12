var manageCampaignsControllers = angular.module('ManageCampaignsControllers', []);

manageCampaignsControllers.controller('ManageCampaignsViewController', ['$scope', '$http', '$filter', '$location', '$rootScope', function($scope, $http, $filter, $location, $rootScope) {
  
    $scope.campaigns = [];
    $scope.sort = {
        column: 'date_start',
        descending: false
    };
    
    $scope.dayDiff = function(first, second) {
        return (new Date(second) - new Date(first)) / (1000 * 60 * 60 * 24);
    };
  
    $scope.delete = function(campaign, skipWarning) {

        if(!skipWarning) {

            $scope.erase = campaign;
            $('#delete_campaign').modal('show');  
        }
        else {
            
            $rootScope.isLoading = true;
            $http.post('/call.php', {
                action: 'campaigns/delete',
                id: campaign.id
            }).success(function(data, status, headers, config) {

                if(data.success) {

                    $scope.campaigns.splice($scope.campaigns.indexOf(campaign), 1);
                    $('#delete_campaign').modal('hide');
                    $rootScope.isLoading = false;
                }
            });
        }
    };
  
    $scope.changeSorting = function(column) {
        var sort = $scope.sort;
        if(sort.column == column) {
            sort.descending = !sort.descending;
        }
        else {
            sort.column = column;
            sort.descending = false;
        }
    };
  
    $scope.selectedCls = function(column) {
        return column == $scope.sort.column && 'sort-' + ($scope.sort.descending ? 'desc' : 'asc');
    };
	
    $rootScope.isLoading = true;
    $http.post('/call.php', {
        action: 'campaigns/get-list'
    }).success(function(data, status, headers, config) {

        if(data.success) {

            $scope.campaigns = data.result.campaigns;
            $scope.dealers = data.result.dealers;
            $scope.types = data.result.types;
            $rootScope.isLoading = false;
        }
    });
}]);