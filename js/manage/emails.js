var emailsControllers = angular.module('ManageEmailsControllers', []);

emailsControllers.controller('EmailsViewController', ['$scope', '$http', '$filter', '$rootScope', function($scope, $http, $filter, $rootScope) {
    
    $scope.emails = [];
    $scope.filters = {
        search: ''
    };
    $scope.pagination = {
        limit: 25,
        current_page: 0,
        total_pages: 0,
        sort: {
            column: 'created_at',
            descending: true
        },
        change: function(column) {
            var sort = $scope.pagination.sort;
            if(sort.column === column) {
                sort.descending = !sort.descending;
            }
            else {
                sort.column = column;
                sort.descending = false;
            }
        },
        select: function(column) {
            return column === $scope.pagination.sort.column && 'sort-' + ($scope.pagination.sort.descending ? 'desc' : 'asc');
        },
        filter: function() {
            
            var results = $filter("filter")($scope.emails, $scope.filters.search);
            $scope.pagination.total_pages = Math.ceil(results.length / $scope.pagination.limit);

            if($scope.pagination.total_pages <= $scope.pagination.current_page) {
                $scope.pagination.current_page = $scope.pagination.total_pages - 1;
                
                if($scope.pagination.current_page < 0) {
                    $scope.pagination.current_page = 0;
                }
            }
        }
    };
    $scope.$watch('filters.search', $scope.pagination.filter);
    
    $scope.resend = function(email) {
        
        bootbox.confirm($rootScope.t('resend-email?'), function(has_confirm) {
            
            if(has_confirm) {
                $rootScope.isLoading = true;
                $http.post('/call.php', {
                    action: 'emails/resend',
                    email: email
                }).success(function(data, status, headers, config) {

                    if(data.success) {

                        bootbox.alert($rootScope.t('message-sent'));
                        $rootScope.isLoading = false;
                    }
                });
            }
        });
    };
    
    $rootScope.isLoading = true;
    $http.post('/call.php', {
        action: 'emails/get-logs'
    }).success(function(data, status, headers, config) {

        if(data.success) {

            $scope.emails = data.result.emails;
            $scope.pagination.filter();
            $rootScope.isLoading = false;
        }
    });
}]);