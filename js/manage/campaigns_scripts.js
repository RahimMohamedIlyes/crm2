var manageCampaignsScriptsControllers = angular.module('ManageCampaignsScriptsControllers', []);

manageCampaignsScriptsControllers.controller('ManageCampaignsScriptsViewController', ['$scope', '$http', '$rootScope', '$routeParams', function($scope, $http, $rootScope, $routeParams) {
	
	var scripts = [];
	$scope.list = ['location', 'financement', 'service', 'conquete', 'media_poste'];
	$scope.client_codes = ['monsieur_madame', 'prenom', 'nom', 'adresse', 'ville', 'code_postal', 'province', 'telephone_maison', 'telephone_bureau', 'telephone_bureau_ext', 'cellulaire', 'courriel'];
	$scope.car_codes = ['versement_mensuel', 'termes', 'echeance', 'kilometrage'];
	$scope.cotation_codes = ['marque', 'modele', 'annee', 'essai_routier', 'date_visite'];
	$scope.campaign_codes = ['date_evenement', 'directeur_evenement', 'directeur_vente', 'coordonnes_evenement'];
	
	$scope.update = {
			location: false,
			financement: false,
			service: false,
			conquete: false,
			media_poste: false,
	};
	$scope.addCode = function(code, type) {
		CKEDITOR.instances['manageCampaignsScripts_' + type].insertText('[' + code + ']');
	};
	
	$('#manageCampaignsScriptsView .nav-tabs a').click(function (e) {
	  e.preventDefault();
	  $(this).tab('show');
	});
	
	var ck_options = {
			toolbar: [
			    ['Bold', 'Italic', 'Underline'],
			    ['JustifyLeft', 'JustifyCenter', 'JustifyRight', 'JustifyBlock'],
			    ['NumberedList', 'BulletedList'],
			    ['Cut', 'Copy', 'Paste', 'PasteText', 'PasteFromWord', '-', 'Undo', 'Redo'],		  		
		  		['Format','BGColor']
		  	]
	};
	
	$scope.save = function(type) {
		
		var content = CKEDITOR.instances['manageCampaignsScripts_' + type].getData();
		
                $rootScope.isLoading = true;
		$http.post('/call.php', {
		    action: 'campaigns/save-script',
		    client_type: type,
		    content: content,
		    campaign_id: $routeParams.campaign_id
		}).success(function(data, status, headers, config) {
		    
		    if(data.success) {
		    	$scope.update[type] = false;
		    	$scope.$apply();
		    }
                    $rootScope.isLoading = false;
		});
	};
	
        $rootScope.isLoading = true;
	$http.post('/call.php', {
	    action: 'campaigns/get-all-scripts',
	    campaign_id: $routeParams.campaign_id
	}).success(function(data, status, headers, config) {
	    
	    if(data.success) {
	    	
	    	$.each($scope.list, function(k, v) {
	    		$('#manageCampaignsScripts_' + v).val(data.result.scripts[v]);
	    		
	    		CKEDITOR.replace('manageCampaignsScripts_' + v, ck_options).on('change', function() {
	    			
		    		$scope.update[v] = true;
		    		if($scope.$root.$$phase != '$apply' && $scope.$root.$$phase != '$digest') {
	    			    $scope.$apply();
	    			}
		    	});
	    	});
	    	
	    	$scope.campaign = data.result.campaign;
                
                $rootScope.isLoading = false;
	    }
	});
}]);