<?php

    if (!isset($_REQUEST['a']) || !is_numeric($_REQUEST['a'])) die();
?>
<html ng-app="app">
    <head>
        <meta charset="UTF-8">
        <title>Valuation</title>
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <link rel="stylesheet" href="https://maxcdn.bootstrapcdn.com/bootstrap/4.0.0-alpha.6/css/bootstrap.min.css" integrity="sha384-rwoIResjU2yc3z8GV/NPeZWAv56rSmLldC3R/AZzGRnGxQQKnKkoFVhFQhNUwEyJ" crossorigin="anonymous">
        <script src="https://code.jquery.com/jquery-3.2.1.slim.min.js" integrity="sha384-KJ3o2DKtIkvYIK3UENzmM7KCkRr/rE9/Qpg6aAZGJwFDMVNA/GpGFF93hXpG5KkN" crossorigin="anonymous"></script>
        <script src="https://cdnjs.cloudflare.com/ajax/libs/tether/1.4.0/js/tether.min.js"></script>
        <script src="https://cdnjs.cloudflare.com/ajax/libs/popper.js/1.11.0/umd/popper.min.js" integrity="sha384-b/U6ypiBEHpOf/4+1nzFpr53nxSS+GLCkfwBdFNTxtclqqenISfwAzpKaMNFNmj4" crossorigin="anonymous"></script>
        <script src="https://maxcdn.bootstrapcdn.com/bootstrap/4.0.0-alpha.6/js/bootstrap.min.js" integrity="sha384-vBWWzlZJ8ea9aCX4pEW3rVHjgjt7zpkNpZk+02D9phzyeVkE+jo0ieGizqPLForn" crossorigin="anonymous"></script>
        <script src="https://ajax.googleapis.com/ajax/libs/angularjs/1.5.6/angular.min.js"></script>
        <script>
            var app = angular.module('app',[]);
            app.controller('ctrl',function($scope,$http){
                $scope.editedMileage = null;
                
                $scope.callEvaluation = function(editedMileage){
                    $scope.result = null;
                    $scope.showEditMileage = false;
                    $http.post('/call.php', {
                        action: 'frames/kbb-valuation',
                        client_action_id: <?php echo $_REQUEST['a']; ?>,
                        <?php if (isset($_REQUEST['condition'])) echo 'condition: "'.$_REQUEST['condition'].'",'; ?>
                        mileage: editedMileage
                    }).success(function(data, status, headers, config) {
                        $scope.result = data.result;
                        if (data.success == false) {
                            $scope.error = data.result;
                        }
                    }).error(function(err) {
                        $scope.result = err;
                    });
                };
                $scope.callEvaluation($scope.editedMileage);
            });
        </script>
    </head>
    <body ng-controller="ctrl">
        <div class="container" ng-cloak>
            <div class="row" ng-show="!error && !result">
                Loading...
            </div>
            <div class="row" ng-show="error">
                Error: {{ error }}
            </div>
            <div class="row" ng-show="!error && result">
                <div class="col-12" ng-if="result.LastSaleInfo.DealType">
                    Deal Type: {{ result.LastSaleInfo.DealType }} ({{ result.LastSaleInfo.FinalizedDate }})
                </div>
                <div class="col-12">
                    Mileage: {{ result.VehicleConfiguration.VehicleConfiguration.Mileage }} <a ng-click="showEditMileage = !showEditMileage" class="text-underline text-primary">Change</a>
                    <form ng-show="showEditMileage" ng-cloak>
                        <div class="form-inline">
                            <input ng-model="editedMileage" type="text" class="form-control form-control-sm">
                            <button class="form-control btn btn-primary btn-sm form-control-sm" ng-click="callEvaluation(editedMileage)">Recalculate</button>
                        </div>
                    </form>
                </div>
                <div class="col-12">
                    <h2>Value: {{ result.Valuation.GetVehicleValuesByVehicleConfigurationResult.ValuationPrices.Valuation.Value }} $</h2>
                </div>
            </div>
        </div>
    </body>
