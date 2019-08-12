var loginControllers = angular.module('LoginControllers', ['ngAnimate']);

loginControllers.controller('LoginFormController', ['$scope', '$http', function($scope, $http) {
  $scope.submitted = false;
  $scope.isLogged = false;
  
  setTimeout(function() {
	  $scope.$apply(function() {
		  $scope.isLoaded = true;  
	  });
  }, 100);
}]);

loginControllers.service('AuthService', function($rootScope) {

    this.isLogged = false;
    
    this.SetLogged = function(logged) {
      this.isLogged = logged;
    };
    
    this.IsLogged = function() {
      return this.isLogged || settings.logged;
    };
});

loginControllers.directive('shakeThat', ['$animate', '$http', '$location', '$rootScope', 'AuthService', '$timeout', function($animate, $http, $location, $rootScope, AuthService, $timeout) {
	
  return {
    require: '^form',
    link: function($scope, element, attrs, form) {
      
      element.on('submit', function() {
        
        $scope.$apply(function() {
          
          var shake_callback = function() {
            $animate.addClass(element, 'shake', function() {
              $animate.removeClass(element, 'shake');
            });
          };
          
          if(!form.$valid) {
            shake_callback();
          }
          else {
           
            $rootScope.isLoading = true;
            $http.post('/call.php', {
              action: 'login/try',
              user: $scope.user
            }).success(function(data, status, headers, config) {
                
                //bootbox.alert(data.result);
              
              if(data.success) {
                  
                  $rootScope.configs = [];
                  
                  if(data.result.user_language && data.result.user_language !== settings.user_language) {
                      settings.user_language = data.result.user_language;
                  }
            	
            	  $rootScope.LoadAgentList(function() {
              		AuthService.SetLogged(true);
              		$scope.isLogged = true;
              		$rootScope.user_infos = data.result.user_infos;
                        
                        $rootScope.in_training = $rootScope.user_infos.in_training;
                        
              		$timeout(function() {
                            $location.path("/campaigns");
                            
                            if(data.result.user_infos.ip_not_authorized === 1) {
                                $timeout(function() {
                                    
                                    bootbox.dialog({
                                        message: $rootScope.t('unknown-ip-address-add?'),
                                        title: $rootScope.t('unknown-ip-address'),
                                        buttons: {
                                          success: {
                                            label: $rootScope.t('add-to-whitelist'),
                                            className: "btn-primary",
                                            callback: function() {
                                                
                                                $rootScope.isLoading = true;
                                                $http.post('/call.php', {
                                                  action: 'login/authorize-ip'
                                                }).success(function(data, status, headers, config) {

                                                    $rootScope.isLoading = false;
                                                });
                                            }
                                          },
                                          main: {
                                            label: $rootScope.t('continue'),
                                            className: "btn-default",
                                            callback: function() {
                                              
                                            }
                                          }
                                        }
                                    });
                                }, 500);
                            }
                	}, 500);
              	  });
              }
              else {
                  
                  if(data.result === 'UNAUTHORIZED_IP') {
                      bootbox.alert($rootScope.t('unauthorized_ip'));
                  }
                  
                form.$setValidity(data.result, false);
                form.$valid = true;
                shake_callback();
              }
              
              $rootScope.isLoading = false;
            }).error(function(data, status, headers, config) {
              
              form.$setValidity(data.result, false);
              form.$valid = true;
              shake_callback();
            });
            
            $scope.submitted = true;
          }
        });
      });
    }
  };
}]);