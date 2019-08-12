var searchClientsControllers = angular.module('SearchClientsControllers', ['ui.bootstrap']);

searchClientsControllers.controller('SearchClientsViewController', ['$scope', '$http', '$filter', '$location', '$routeParams', '$rootScope', '$cookies', function($scope, $http, $filter, $location, $routeParams, $rootScope, $cookies) {
  
    $scope.clients = [];
    $scope.limit = 50;
    $scope.current_page = 0;
    $scope.total_pages = 0;
    $scope.sort = {
        column: '',
        descending: false
    };
    
    $scope.dateFormat = 'yyyy-MM-dd';
    
    var ds = new Date();
    ds.setMonth(ds.getMonth() - 3);
    var de = new Date();
    de.setMonth(de.getMonth() + 1);
    
    $scope.date_start = ds;
    $scope.date_end = de;
    
    $scope.dateOptions = {
        formatYear: 'yy',
        startingDay: 1
    };
    
    $scope.openDatePicker = function($event, idx) {
        $event.preventDefault();
        $event.stopPropagation();

        eval('$scope.dpOpened' + idx + ' = !$scope.dpOpened' + idx);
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

    $scope.isPreferedNumber = function(client, number) {
        return (number === client.telephone_preference);
    };

    $scope.paginationFilter = function() {
        $scope.total_pages = Math.ceil(results.length / $scope.limit);
    };

    $scope.selectedCls = function(column) {
        return column === $scope.sort.column && 'sort-' + ($scope.sort.descending ? 'desc' : 'asc');
    };
    
    $scope.search = function(keywords, mode, type, date_start, date_end, phone, code, vin) {

        type = type === undefined || type === null ? undefined : type.type;
        mode = mode === undefined || mode === null ? undefined : mode.mode;

        var infos = {
            action: 'clients/search',
            keywords: keywords,
            phone_number: phone,
            code: code,
            mode: mode,
            type: type,
            date_start: date_start,
            date_end: date_end,
            vin: vin
        };

        $rootScope.isLoading = true;
        $http.post('/call.php', infos).success(function(data, status, headers, config) {

            if(data.success) {
                $scope.filter_dealer = '';
                $scope.changeSorting('');
                $scope.clients = data.result.clients;
                $scope.dealers = data.result.dealers;
                $rootScope.isLoading = false;
                
                $cookies.last_search_client = JSON.stringify(infos);
                
                console.log(data.result);
            }
        });
    };
    
    if($cookies.last_search_client) {
         var infos = JSON.parse($cookies.last_search_client);
         $scope.keywords = infos.keywords;
         $scope.filter_mode = infos.mode;
         $scope.filter_type = infos.type;
         $scope.date_start = moment(infos.date_start)._d;
         $scope.date_end = moment(infos.date_end)._d;
         //$scope.search(infos.keywords, infos.mode, infos.type, infos.date_start, infos.date_end);
    }
}]);