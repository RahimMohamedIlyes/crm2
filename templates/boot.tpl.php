<!DOCTYPE html>
<html=[DOM_ATTRIBUTES:html]= ng-app="intranet" ng-class="routeName">
	<head>
		<title ng-bind="pageTitle"></title>
		=[DOM_METAS]=
		=[DOM_LINKS]=
		=[DOM_STYLES]=
		
		<link rel="shortcut icon" href="/favicon.png" type="image/x-icon" />
		<link rel="icon" href="/favicon.png" type="image/x-icon" />
		
		<meta http-equiv="cache-control" content="max-age=0" />
		<meta http-equiv="cache-control" content="no-cache" />
		<meta http-equiv="expires" content="0" />
		<meta http-equiv="expires" content="Tue, 01 Jan 1980 1:00:00 GMT" />
		<meta http-equiv="pragma" content="no-cache" />
	</head>
	<body=[DOM_ATTRIBUTES:body]= ng-class="{is_logged: userIsLogged, 'in_training': in_training, 'in_dev': in_dev}">

		<div id="in_training" ng-class="{show: in_training}">
			{{t('training-mode')}}
		</div>
		
		<div id="in_dev" ng-class="{show: in_dev}">
			{{t('dev-env')}}
		</div>
		
		<div ng-show="userIsLogged" ng-include="'partials/manage/stats.html?v=' + version"></div>
		<div ng-show="userIsLogged" ng-include="'partials/manage/alerts.html?v=' + version"></div>
		
		<div ng-show="isLoading" id="loading" class="loader-container">
			    <svg class="loader" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 340 340">
			       <circle cx="170" cy="170" r="160" stroke="#f67f21"/>
			       <circle cx="170" cy="170" r="135" stroke="#fdb813"/>
			       <circle cx="170" cy="170" r="110" stroke="#00b4ef"/>
			       <circle cx="170" cy="170" r="85" stroke="#004153"/>
			    </svg>
			    <div ng-bind-html="t('please-wait...')" class="loader-msg"></div>
				<a class="close_loading" href="" ng-click="isLoading = false">X</a>
		</div>
		
		<div id="main">
				
			<div ng-show="userIsLogged" ng-include="'partials/header.html?v=' + version"></div>
				
			<div class="inner" ng-view></div>
				
			<div ng-show="userIsLogged" id="footer" ng-include="'partials/footer.html?v=' + version"></div>
		</div>
			
		<div ng-include="'partials/chat.html?v=' + version"></div>
		
		<!-- DO CTRL + F5 -->
		<div class="modal fade" id="modal_ctrl_f5" tabindex="-1" role="dialog" aria-labelledby="myModalLabel" aria-hidden="true">
			<div class="modal-dialog">
				<div class="modal-content">
					<div class="modal-header">
						<h4 class="modal-title" id="myModalLabel">Mise à jour disponible</h4>
					</div>
					<div class="modal-body">
						<p>Une nouvelle version de ce logiciel est disponible. Veuillez effectuer la combinaison CTRL+F5 pour faire la mise à jour.</p>
						<p><img width="300" src="/images/ctrl-f5.png" /></p>
					</div>
				</div>
			</div>
		</div>
		
		<!-- DISCONNECT MODAL -->
		<div class="modal fade" id="disconnect_modal" tabindex="-1" role="dialog" aria-labelledby="myModalLabel" aria-hidden="true">
			<div class="modal-dialog">
				<div class="modal-content">
					<div class="modal-header">
						<button type="button" class="close" data-dismiss="modal"><span aria-hidden="true">&times;</span><span class="sr-only">{{t('modal-close')}}</span></button>
						<h4 class="modal-title" id="myModalLabel">{{t('disconnect')}}</h4>
					</div>
					<div class="modal-body">
						 {{t('are-you-sure-disconnect')}}
					</div>
					<div class="modal-footer">
						<button type="button" class="btn btn-default" data-dismiss="modal">{{t('modal-cancel')}}</button>
						<a type="button" class="btn btn-danger" href="?disconnect=1">{{t('modal-confirm')}}</a>
					</div>
				</div>
			</div>
		</div>
		
		<div id="sounds">
			<audio id="sound_alert" rel="happy" src="/sounds/alert.mp3" preload="auto" autobuffer></audio>
			<audio id="sound_chat" rel="happy" src="/sounds/chat.mp3" preload="auto" autobuffer></audio>
			<audio id="sound_konami" rel="happy" src="/sounds/konami.mp3" preload="auto" autobuffer></audio>
		</div>
		
		<div ng-cloak class="twilio-container" ng-show="twilio.onCall">
			<div class="twilio-content">
				On call with: <span class="twilio-client-name">{{ twilio.nameOrNumber }}</span>
				<button class="btn btn-danger" ng-click="twilio.hangUp()"><i class="glyphicon glyphicon-phone-alt"></i> Hang Up</button>
				
				<div class="btn-group dropup">
					<button class="btn btn-default btn-lg dropdown-toggle" type="button" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
						<i class="glyphicon glyphicon-th nomargin"></i>
					</button>
					<div class="dropdown-menu pull-right" stop-propagation="click">
						<div class="row">
							<div class="col-xs-4">
								<button class="btn btn-default" ng-click="twilio.press(1)">1</button>
							</div>
							<div class="col-xs-4">
								<button class="btn btn-default" ng-click="twilio.press(2)">2</button>
							</div>
							<div class="col-xs-4">
								<button class="btn btn-default" ng-click="twilio.press(3)">3</button>
							</div>
						</div>
						<div class="row">
							<div class="col-xs-4">
								<button class="btn btn-default" ng-click="twilio.press(4)">4</button>
							</div>
							<div class="col-xs-4">
								<button class="btn btn-default" ng-click="twilio.press(5)">5</button>
							</div>
							<div class="col-xs-4">
								<button class="btn btn-default" ng-click="twilio.press(6)">6</button>
							</div>
						</div>
						<div class="row">
							<div class="col-xs-4">
								<button class="btn btn-default" ng-click="twilio.press(7)">7</button>
							</div>
							<div class="col-xs-4">
								<button class="btn btn-default" ng-click="twilio.press(8)">8</button>
							</div>
							<div class="col-xs-4">
								<button class="btn btn-default" ng-click="twilio.press(9)">9</button>
							</div>
						</div>
						<div class="row">
							<div class="col-xs-4">
								<button class="btn btn-default" ng-click="twilio.press('*')">*</button>
							</div>
							<div class="col-xs-4">
								<button class="btn btn-default" ng-click="twilio.press(0)">0</button>
							</div>
							<div class="col-xs-4">
								<button class="btn btn-default" ng-click="twilio.press('#')">#</button>
							</div>
						</div>
					</div>
				</div>
			</div>
		</div>
		
		<div id="scripts">
			=[DOM_SCRIPTS]=
		</div>
	</body>
</html>