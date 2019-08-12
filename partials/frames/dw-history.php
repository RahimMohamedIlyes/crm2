<?php

    if (!isset($_REQUEST['a']) || !is_numeric($_REQUEST['a'])) die();
    if (!isset($_REQUEST['system'])) die();
?>
<html ng-app="app">
    <head>
        <meta charset="UTF-8">
        <title>Historique</title>
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <link href="https://maxcdn.bootstrapcdn.com/font-awesome/4.6.3/css/font-awesome.min.css" rel="stylesheet" integrity="sha384-T8Gy5hrqNKT+hzMclPo118YTQO6cYprQmhrYwIiQ/3axmI1hQomh7Ud2hPOy8SP1" crossorigin="anonymous">
        <link rel="stylesheet" href="https://maxcdn.bootstrapcdn.com/bootstrap/4.0.0/css/bootstrap.min.css" integrity="sha384-Gn5384xqQ1aoWXA+058RXPxPg6fy4IWvTNh0E263XmFcJlSAwiGgFAW/dAiS6JXm" crossorigin="anonymous">
        <script src="https://code.jquery.com/jquery-3.2.1.slim.min.js" integrity="sha384-KJ3o2DKtIkvYIK3UENzmM7KCkRr/rE9/Qpg6aAZGJwFDMVNA/GpGFF93hXpG5KkN" crossorigin="anonymous"></script>
        <script src="https://cdnjs.cloudflare.com/ajax/libs/popper.js/1.12.9/umd/popper.min.js" integrity="sha384-ApNbgh9B+Y1QKtv3Rn7W3mgPxhU9K/ScQsAP7hUibX39j7fakFPskvXusvfa0b4Q" crossorigin="anonymous"></script>
        <script src="https://maxcdn.bootstrapcdn.com/bootstrap/4.0.0/js/bootstrap.min.js" integrity="sha384-JZR6Spejh4U02d8jOt6vLEHfe/JQGiRRSQQxSfFWpi1MquVdAyjUar5+76PVCmYl" crossorigin="anonymous"></script>
        <script src="https://ajax.googleapis.com/ajax/libs/angularjs/1.5.6/angular.min.js"></script>
        <script>       
            $(function () {
                $('[data-toggle="tooltip"]').tooltip();
            });
            
            var app = angular.module('app',[]);
            app.controller('ctrl',function($scope,$http){
                
                $scope.callHistory = function(){
                    $scope.result = null;
                    $http.post('/call.php', {
                        action: 'frames/dw-history',
                        client_action_id: <?php echo $_REQUEST['a']; ?>,
                        system: <?php echo json_encode($_REQUEST['system']) ?>,
                    }).success(function(data, status, headers, config) {
                        $scope.result = data.result;
                        console.log(data);
                        if (data.success == false) {
                            $scope.error = data.result;
                        }
                    }).error(function(err) {
                        $scope.result = err;
                    });
                };
                $scope.callHistory();
                
                $scope.activeTab = "<?php echo (isset($_REQUEST['active'])) ? $_REQUEST['active'] : ''; ?>"
                
                $scope.highlight = function(text,search) {
                    if(!search.length) {
                        return text;
                    }
                    
                    return text;
                    return text.replace(new RegExp(search, "gi"), match => {
                        return '<span class="mark">' + match + '</span>';
                    });
                };

                
            });
        </script>
    </head>
    <body ng-controller="ctrl">
        <div class="container-fluid" ng-cloak>
            <div class="row" ng-show="!error && !result">
                Loading...
            </div>
            <div class="row" ng-show="error">
                Error: {{ error }}
            </div>
            <div class="row" ng-show="!error && result">
                <div class="col">
                    <ul class="nav nav-tabs" id="historySelector" role="tablist">
                        <li class="nav-item" ng-show="result.sales.length">
                            <a class="nav-link" id="sales-tab" href="#sales" data-toggle="tab" role="tab" ng-class="(activeTab === 'sales') ? 'active' : ''">
                                Ventes <span class="badge badge-secondary" ng-show="result.sales.length">{{ result.sales.length }}</span>
                            </a>
                        </li>
                        <li class="nav-item" ng-show="result.services.length">
                            <a class="nav-link" id="service-tab" href="#service" data-toggle="tab" role="tab" ng-class="(activeTab === 'service') ? 'active' : ''">
                                Service <span class="badge badge-secondary" ng-show="result.services.length">{{ result.services.length }}</span>
                            </a>
                        </li>
                        <li class="nav-item" ng-show="result.appts.length">
                            <a class="nav-link" id="appts-tab" href="#appts" data-toggle="tab" role="tab">
                                Rendez-vous futurs <span class="badge badge-secondary" ng-show="result.appts.length">{{ result.appts.length }}</span>
                            </a>
                        </li>
                    </ul>
                    <div class="tab-content" id="historyTab">
                        <div class="tab-pane fade" id="sales" role="tabpanel" aria-labelledby="sales-tab" ng-class="(activeTab === 'sales') ? 'show active' : ''">
                            <div class="row">
                                <div class="col">
                                    <form class="form">
                                        <label class="sr-only" for="searchBarSales">Sales search</label>
                                        <div class="input-group mt-3">
                                          <div class="input-group-prepend">
                                            <div class="input-group-text"><i class="fa fa-search"></i></div>
                                          </div>
                                          <input type="text" class="form-control" id="searchBarHistory" placeholder="Search ..." ng-model="salesSearchText" ng-init="salesSearchText = ''">
                                        </div>
                                    </form>
                                </div>
                            </div>
                            <div class="card mt-3" ng-repeat="sale in result.sales | orderBy : sale.ContractDate : true | filter: salesSearchText">
                                <div class="card-body">
                                    <div class="row">
                                        <div class="col-6">
                                            <h5 class="card-title">{{ sale.Make }} {{ sale.Model }} {{ sale.Year }} <span class="badge badge-success" ng-show="sale.thisVehicle">Ce véhicule</span><span class="badge badge-warning" ng-show="sale.thisVehicle == false">Autre véhicule</span> <small ng-show="sale.NewUsed">({{ sale.NewUsed }})</small></h5>
                                            <h6 class="card-subtitle mb-2 text-muted">VIN: {{ sale.VIN }}</h6>
                                        </div>
                                        <div class="col-6">
                                            <h5 class="card-title text-right">{{ sale.ContractDate }}</h5>
                                            <div class="progress" ng-show="sale.PaymentFrequency != 'cash'">
                                                <div class="progress-bar" role="progressbar" style="width: {{ sale.RemainingPCCompleted }}%;" aria-valuenow="{{ sale.RemainingPCCompleted }}" aria-valuemin="0" aria-valuemax="100">{{ sale.RemainingMonths }} mois restants</div>
                                            </div>
                                            <h6 class="card-subtitle mb-2 text-muted text-right" ng-show="sale.PaymentFrequency == 'cash'">Payé comptant</h6>
                                        </div>
                                    </div>
                                    <div ng-show="sale.PaymentFrequency != 'cash'">
                                        <p class="card-text border-top">
                                            <h5 class="card-title" >Informations de paiement</h5>
                                            <dl class="row mb-0" ng-show="sale.ContractDateEnd">
                                                <dt class="col-sm-4">Date de fin de contrat estimée</dt>
                                                <dd class="col-sm-8">{{ sale.ContractDateEnd }}</dd>
                                            </dl>
                                            <dl class="row mb-0" ng-show="sale.Payment">
                                                <dt class="col-sm-4">Paiement</dt>
                                                <dd class="col-sm-8">{{ sale.Payment }}$</dd>
                                            </dl>
                                            <dl class="row mb-0" ng-show="sale.APR">
                                                <dt class="col-sm-4">Taux d'intérêt</dt>
                                                <dd class="col-sm-8">{{ sale.APR }}%</dd>
                                            </dl>
                                            <dl class="row mb-0" ng-show="sale.PaymentFrequency">
                                                <dt class="col-sm-4">Fréquence</dt>
                                                <dd class="col-sm-8">{{ sale.PaymentFrequency }}</dd>
                                            </dl>
                                            <dl class="row mb-0" ng-show="sale.Term">
                                                <dt class="col-sm-4">Terme restant</dt>
                                                <dd class="col-sm-8">{{ sale.RemainingMonths }} / {{ sale.Term }}</dd>
                                            </dl>
                                        </p>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="tab-pane fade" id="service" role="tabpanel" aria-labelledby="service-tab" ng-class="(activeTab === 'service') ? 'show active' : ''">
                            <div class="row">
                                <div class="col">
                                    <form class="form">
                                        <label class="sr-only" for="searchBarHistory">History search</label>
                                        <div class="input-group mt-3">
                                          <div class="input-group-prepend">
                                            <div class="input-group-text"><i class="fa fa-search"></i></div>
                                          </div>
                                          <input type="text" class="form-control" id="searchBarHistory" placeholder="Search ..." ng-model="historySearchText" ng-init="historySearchText = ''">
                                        </div>
                                    </form>
                                </div>
                            </div>
                            <div class="card mt-3" ng-repeat="service in result.services | orderBy : service.OpenDate : true | filter: historySearchText">
                                <div class="card-body">
                                    <div class="row">
                                        <div class="col-6">
                                            <h5 class="card-title">{{ service.Make }} {{ service.Model }} {{ service.Year }} <span class="badge badge-success" ng-show="service.thisVehicle">Ce véhicule</span><span class="badge badge-warning" ng-show="service.thisVehicle == false">Autre véhicule</span> <span class="badge badge-info" ng-show="service.IsWait == 'Y'">WAIT</span></h5>
                                            <h6 class="card-subtitle mb-2 text-muted">Aviseur: {{ service.Advisor }}</h6>
                                        </div>
                                        <div class="col-6 text-right" ng-init="showDetails = false">
                                            <h6 class="card-subtitle mb-2 text-muted">{{ service.CloseDate }}<!-- <span class="badge badge-pill badge-secondary" data-toggle="tooltip" title="{{ service.Complain }}">i</span>--><br><small>{{ service.KM }} km</small></h6>
                                            <i class="fa fa-chevron-down mt-3" ng-show="!showDetails" ng-click="showDetails=!showDetails"></i>
                                            <i class="fa fa-chevron-up mt-3" ng-show="showDetails" ng-click="showDetails=!showDetails"></i>
                                        </div>
                                    </div>
                                    <p class="card-text mb-0" ng-show="service.Complain.length"><u>Description</u>: {{ service.Complain }}</p>
                                    <p class="card-text" ng-show="service.TechComment.length"><u>Commentaire</u>: {{ service.TechComment }}</p>
                                </div>
                                <div class="card-footer text-muted" ng-show="showDetails || historySearchText.length ">
                                    <dl class="row mb-0" ng-repeat="operation in service.details">
                                        <dt class="col-sm-2">{{ highlight(operation.OPCode,historySearchText) }} [{{ operation.OPPayType }}]</dt>
                                        <dd class="col-sm-10">{{ operation.OPDesc }}<br/><u>Commentaire du technicien</u>: {{ operation.TechComm }}</dd>
                                    </dl>
                                </div>
                            </div>
                        </div>
                        <div class="tab-pane fade" id="appts" role="tabpanel" aria-labelledby="appts-tab" ng-class="(activeTab === 'appts') ? 'show active' : ''">
                            
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </body>
</html>