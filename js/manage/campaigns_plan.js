var manageCampaignsPlanControllers = angular.module('ManageCampaignsPlanControllers', []);

manageCampaignsPlanControllers.controller('ManageCampaignsPlanViewController', ['$scope', '$http', '$rootScope', '$routeParams', function($scope, $http, $rootScope, $routeParams) {
	
	var old_planning = [];
	
	$scope.sort = {
	    column: 'agent_last_name',
	    descending: false
	};
	
	$scope.updated = false;
	
	$scope.update = function() {
            $scope.updated = true;
	};
	
	$scope.reset = function() {
            $scope.planning = angular.copy(old_planning, []);
            $scope.updated = false;
	};
	
	$scope.save = function(planning) {

            $rootScope.isLoading = true;
            $http.post('/call.php', {
                action: 'campaigns/save-planning',
                planning: planning,
                campaign_id: $routeParams.campaign_id
            }).success(function(data, status, headers, config) {

                    old_planning = angular.copy(planning, []);
                    $scope.updated = false;
                    $rootScope.isLoading = false;
            });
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
	    action: 'campaigns/get-planning',
	    campaign_id: $routeParams.campaign_id
	  }).success(function(data, status, headers, config) {
	    
	    if(data.success) {
	      $scope.planning = data.result.planning;
	      $scope.campaign = data.result.campaign;
	      
	      old_planning = angular.copy($scope.planning, []);
	      $scope.updated = false;
	    }
	    else {
	      alert(data.result);
	    }
            
            $rootScope.isLoading = false;
	});
}]);