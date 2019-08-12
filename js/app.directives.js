app.directive('googleAddress', ['$timeout', function($t) {
    return {
        restrict: 'A',
        scope: {
        	placeChanged: '='
        },
        link: function($s, $e, attrs) {
            
            /**
             * Automatic geolocalisation of the user
             */
            var geolocate = function(e) {
                
                if (navigator.geolocation) {
                  
                    navigator.geolocation.getCurrentPosition(function(position) {
                        
                        var geolocation = {
                            lat: position.coords.latitude,
                            lng: position.coords.longitude
                        };
                        var circle = new google.maps.Circle({
                            center: geolocation,
                            radius: position.coords.accuracy
                        });
                        
                        autocomplete.setBounds(circle.getBounds());
                    });
                }
            }
            
            var autocomplete = new google.maps.places.Autocomplete($e[0], {
                types: ['geocode']
            });
        
            // When the user selects an address from the dropdown, populate the address
            // fields in the form.
            autocomplete.addListener('place_changed', function() {
                
                if($s.placeChanged) {
                    
                    var place = autocomplete.getPlace();
                    $s.placeChanged(place);
                }
            });
            
            // Geolocate on focus
            $e.focus(geolocate);
        }
    };
}]).directive('pages', ['$timeout', function($t) {
	return {
		restrict: 'E',
		scope: {
			model: '=ngModel',
			onChange: '=',
			pageLimit: '=',
			rowLimit: '=',
			totalItems: '='
		},
		template: '<div class="pages-info pull-left">'
					+ 'Showing {{ startItem }} to {{ toItem }}<span ng-if="totalItems"> of {{ totalItems }} entries</span>'
				+ '</div>'
				+ '<ul class="pages noselect pull-right">'
					+ '<li class="first" ng-click="setPage(1)" ng-disabled="currentPage === 1" ng-if="!noFirstButton">First</li>'		
					+ '<li class="prev" ng-click="prev()" ng-disabled="currentPage === 1">Previous</li>'
					+ '<li class="page" ng-click="setPage(page)" ng-disabled="currentPage === page" ng-repeat="page in getPages() track by $index">{{page}}</li>'
					+ '<li class="prev" ng-click="next()" ng-disabled="currentPage === totalPages">Next</li>'
					+ '<li class="last" ng-click="setPage(totalPages)" ng-disabled="currentPage === totalPages" ng-if="!noLastButton">Last</li>'
				+ '</ul>',
		link: function(scope, element, attrs) {

			scope.totalPages = 1;
			scope.currentPage = 1;
			
			scope.noFirstButton = attrs.noFirstButton !== undefined;
			scope.noLastButton = attrs.noLastButton !== undefined;
			
			// Get the list of pages to display in the pagination widget.
			scope.getPages = function() {
				
				var pages = [];
				var offset = 1;
				var diff = Math.floor(scope.pageLimit / 2);
				
				if(scope.totalPages > scope.pageLimit) {
					offset = scope.currentPage - diff;
					offset < 1 && (offset = 1);
				}
				
			    for(var i = offset; i < (scope.pageLimit + offset); i++) {
			    	i <= scope.totalPages && pages.push(i);
			    }  
			    return pages;
			}
			
			// Listen to the ngModel for changes and recalculate the total amount of pages
			scope.$watch('model', function(nv, ol) {
				
				scope.totalPages = Math.ceil(nv.length / scope.rowLimit);
				if(scope.currentPage > 1 && scope.currentPage > scope.totalPages) {
					scope.currentPage = scope.totalPages;
					scope.currentPage === 0 && (scope.currentPage = 1);
				}
				
				scope.toItem = (scope.currentPage * scope.rowLimit) > scope.totalItems ? scope.totalItems : scope.currentPage * scope.rowLimit;
				scope.startItem = scope.toItem > 0 ? (scope.currentPage - 1) * scope.rowLimit + 1 : 0;
				
			});
			
			// Go to previous page
			scope.prev = function() {
				if(scope.currentPage > 1) {
					scope.setPage(scope.currentPage - 1);
				}
			};
			
			// Go to next page
			scope.next = function() {
				if(scope.currentPage < scope.totalPages) {
					scope.setPage(scope.currentPage + 1);
				}
			};
			
			// Go to specific page
			scope.setPage = function(index) {
				
				scope.currentPage = index;
				scope.onChange(index);
			};
		}
	}
}]).directive('stopPropagation', function() {
    return {
        link: function($s, $e, attrs){
            $e.on(attrs.stopPropagation, function(e) {
                e.stopPropagation();
            });
        }
    };
});