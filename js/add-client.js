var app = angular.module('AddClientsControllers', ['ngTable']);

app.controller('AddClientsViewController', ['$scope', '$filter','$http','NgTableParams', function ($scope, $filter, $http,ngTableParams) {
	
	$scope.currentPage = 0;
	$scope.pageSize = 10;
	$scope.data = [];
	$scope.q = '';
	$scope.is_cal_event_selected = false;
	$scope.styleLi = {'font': '18px arial, sans-serif','padding-top':'10px','padding-bottom':'10px','padding-left':'10px','color':'black','list-style': 'none','border-bottom':'1px solid black'};
	$scope.styleTrDate  = {'font': '18px arial, sans-serif','padding-top':'10px','padding-bottom':'10px','color':'black','border-bottom':'1px solid black'};
	$scope.styleSpan = {'font': '18px arial, sans-serif','color':'black'}; 
	$scope.styleEvents = {'overflow-y': 'auto'};
	$scope.styleTableEvent = {'width': '100%'};
	$scope.styleUl = {'padding-left': '0%'};
	$scope.selected_event_id;
	
	$scope.planets = [];


	$scope.getData = function () {
		return $filter('filter')($scope.data, $scope.q)
	}

	$scope.numberOfPages=function(){
		return Math.ceil($scope.getData().length/$scope.pageSize);
	}

	$http.post('/call.php', {
                action: 'clients/get-dealers'
                }).success(function(data) {
                	
                	var resultDealers = JSON.parse(JSON.stringify(data));

                    if(data.success) {

                        var numberOfDealers = resultDealers.result.dealers.length;
						for (var i = 0; i < numberOfDealers; i++){
							var dealer_storename = resultDealers.result.dealers[i].dealer_storename;
	                        var dealer_id = resultDealers.result.dealers[i].dealer_id;

							$scope.data.push(dealer_id+"+"+dealer_storename);

						}
                    }
                });

    

	$scope.selectEvent = function(event) {

        $scope.selected_event_text = event.target.innerHTML;
        $scope.is_cal_event_selected = false;
         $('.contentEvents').remove();
        
        var divDealersHeight = $('#divDealers').height();
	    $("#divEvents").height(divDealersHeight);

        $http.post('/call.php', {
            action: 'clients/get-event',
            dealer_id : event.target.id

        }).success(function(data) {
        	$scope.planets = [];
        
        	if(data.success) {

				var resultEvents = JSON.parse(JSON.stringify(data));
                var numberOfEvents = resultEvents.result.events.length;

                if(numberOfEvents != 0){
					for (var i = 0; i < numberOfEvents; i++){

						$scope.planets[i] = resultEvents.result.events[i];

					}
			    }else{
                    $('#tableOfEvents').append('<tr class="contentEvents"><th>Aucune événement touvé</th></tr>');
			    }
            }
        	
        });

	}

	$scope.selectDateEvent = function(event) {

       $scope.selected_event_id = event.target.id;
       $scope.is_cal_event_selected = true;

	}

	$scope.mouseenterAppearance = function(event) {
		//document.getElementById(event.target.id).style.backgroundColor = '#1E90FF';
		$("#"+event.target.id).css("background-color", "#1E90FF");
		$("#"+event.target.id).css("color", "white");
		$("#"+event.target.id).css('border-radius', '10px');
   		
    };

    $scope.mouseleaveAppearance = function() {
   		$("#"+event.target.id).css("background-color", "#fff");
   		$("#"+event.target.id).css("color", "black");
   		$("#"+event.target.id).css('border-radius', '0px');
    };


   $scope.$watch('q', function(newValue,oldValue){                       
   	if(oldValue != newValue){
   		$scope.currentPage = 0;
   	}
   },true);
   }]);

app.filter('startFrom', function() {
	return function(input, start) {
		if (input) {
			start = +start;	// parse to int
			return input.slice(start);
		}
		return [];
	}
});
