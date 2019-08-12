var manageCampaignsAddControllers = angular.module('ManageCampaignsAddControllers', ['ui.bootstrap']);

manageCampaignsAddControllers.controller('ManageCampaignsAddViewController', ['$scope', '$http', '$filter', '$rootScope', function($scope, $http, $filter, $rootScope) {
	
	$scope.save = function(campaign) {
		
	};
	
        $rootScope.isLoading = true;
	$http.post('/call.php', {
	    action: 'campaigns/get-add-infos'
	  }).success(function(data, status, headers, config) {
	    
	    if(data.success) {
	      
	      $scope.dealers = data.result.dealers;
	      $scope.types = data.result.types;
              $rootScope.isLoading = false;
	    }
	  });
}]);