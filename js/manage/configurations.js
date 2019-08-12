var configurationsControllers = angular.module('ConfigurationsControllers', []);

configurationsControllers.controller('ConfigurationsViewController', ['$scope', '$http', '$filter', '$location', '$routeParams', '$rootScope', function($scope, $http, $filter, $location, $routeParams, $rootScope) {
    
    $scope.has_update = false;
    $rootScope.old_configs = angular.copy($rootScope.configs, []);
    $scope.sort = {
        column: 'title',
        descending: false
    };
    $scope.filters = {
        event: null
    };
    
    $rootScope.isLoading = true;
    $http.post('/call.php', {
        action: 'lists/get-events',
        include_automated: true
    }).success(function(data, status, headers, config) {

        if(data.success) {
            
            $scope.events = data.result.events;
            $rootScope.isLoading = false;
        }
    });
    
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
    
    $scope.setUpdate = function() {
        $scope.has_update = true;
        $rootScope.pageHasUpdates = true;
    };
    
    $scope.cancel = function() {
        $rootScope.configs = angular.copy($rootScope.old_configs, []);
        $scope.eventConfigs = angular.copy($scope.old_eventConfigs, []);
        $scope.has_update = false;
        $rootScope.pageHasUpdates = false;
    };
    
    $scope.addVar = function(row_idx, model, name) {
        
        angular.forEach(['fr', 'en'], function(v, k) {

            if(model.type === 'WYSIWYG') {

                var instance = $('#configurationsView table.all_configs tbody tr').eq(row_idx).find('.cke:eq(' + k + ')').attr('id');
                instance = instance.replace('cke_', '');
                if(CKEDITOR.instances[instance] !== undefined) {
                    CKEDITOR.instances[instance].insertText('[' + name + ']');
                    model['value_' + v] = CKEDITOR.instances[instance].getData();
                } 
            }
            else if(model.type === 'TEXT') {

                model['value_' + v] += '[' + name + ']';
            }
        });
        
        $scope.setUpdate();
    };
    
    $scope.getByEvent = function(event) {
        $http.post('/call.php', {
            action: 'configs/get-by-event',
            cal_event_id: event.cal_event_id
        }).success(function(data, status, headers, config) {

            if(data.success) {

                var configs = data.result.configs;
                $scope.eventConfigs = configs;
                $scope.old_eventConfigs = angular.copy($scope.eventConfigs, []);
            }
        });
    };
    
    $scope.save = function(configs, eventConfigs) {
        
        $rootScope.isLoading = true;
        $http.post('/call.php', {
            action: 'configs/save',
            configs: configs,
            eventConfigs: eventConfigs,
        }).success(function(data, status, headers, config) {

            if(data.success) {

                $rootScope.old_configs = angular.copy($rootScope.configs, []);
                $scope.old_eventConfigs = angular.copy($rootScope.eventConfigs, []);
                $scope.has_update = false;
                $rootScope.pageHasUpdates = false;
                $rootScope.isLoading = false;
            }
        });
    };
}]);