var moment_long_format = 'dddd [le] Do MMMM YYYY à HH:mm:ss';
var app = angular.module('intranet', [
  'ngRoute',
  'ngCookies',
  'ngSanitize',
  'cfp.hotkeys',
  'LoginControllers',
  'ClientsControllers',
  'CampaignsControllers',
  'ManageTasksControllers',
  'ManageCampaignsControllers',
  'ManageCampaignsScheduleControllers',
  'ManageCampaignsAddControllers',
  'ManageCampaignsPlanControllers',
  'ManageCampaignsScriptsControllers',
  'ManageAgentsControllers',
  'ManageListsControllers',
  'ManageRedistributionsControllers',
  'ManageClientsControllers',
  'ManageEmailsControllers',
  'ManageToolsControllers',
  'SearchClientsControllers',
  'AddClientsControllers',
  'ExportListsControllers',
  'ConfirmMeetingsControllers',
  'ConfigurationsControllers',
  'AppSocketControllers',
  'AppSoundsControllers',
  'AppTwilioControllers'
]);

var transLabel = function(str, attrs) {
    
    var l = settings.user_language;
    
    if(settings.labels !== undefined
    && typeof settings.labels[l][str] !== undefined) {

        str = settings.labels[l][str];
        
        if(attrs && str) {
            
            angular.forEach(attrs, function(v, k) {
                str = str.split(k).join(v);
            });
        }
    }

    return str;
};

app.run(function($rootScope, $location, AuthService, $timeout, $http, $routeParams, hotkeys, $interval, $cookies, $templateCache) {
   
    $(window).konami({
        cheat: function() {
            $rootScope.playSound('konami');
            
            setTimeout(function() {
                $location.path('/author');
                $rootScope.$apply();
            }, 6000);
        }
    });
   
    bootbox.setDefaults({
        locale: settings.user_language
    });
   
    moment.lang('fr', {
        months : "janvier_février_mars_avril_mai_juin_juillet_août_septembre_octobre_novembre_décembre".split("_"),
        monthsShort : "janv._févr._mars_avr._mai_juin_juil._août_sept._oct._nov._déc.".split("_"),
        weekdays : "dimanche_lundi_mardi_mercredi_jeudi_vendredi_samedi".split("_"),
        weekdaysShort : "dim._lun._mar._mer._jeu._ven._sam.".split("_"),
        weekdaysMin : "Di_Lu_Ma_Me_Je_Ve_Sa".split("_"),
        calendar : {
            sameDay: "[Aujourd'hui à] LT",
            nextDay: '[Demain à] LT',
            nextWeek: 'dddd [à] LT',
            lastDay: '[Hier à] LT',
            lastWeek: 'dddd [dernier à] LT',
            sameElse: 'dddd [le] Do MMMM YYYY à LT'
        }
    });
    moment.lang(settings.user_language);
	
    try {
        
        $rootScope.current_time = undefined;
        var setCurrentTime = function() {
            $rootScope.current_time = moment().add(-$rootScope.initial_server_datetime_diff + ' seconds').format('HH:mm');
        };
        
        $rootScope.initial_server_datetime = moment(settings.server_datetime);
        $rootScope.initial_datetime = moment();
        $rootScope.initial_server_datetime_diff = $rootScope.initial_datetime.diff($rootScope.initial_server_datetime, 'seconds', true);
        $interval(setCurrentTime, 1000);
        setCurrentTime();
        
        $rootScope.agents = [];
        $rootScope.pageHasUpdates = false;
        $rootScope.isEmptyObject = function(obj) {
            return $.isEmptyObject(obj);
        };
        
        $rootScope.setLanguage = function(lang) {
            $rootScope.user_language = lang;
            settings.user_language = lang;
        };
        $rootScope.setLanguage(settings.user_language);
        
        $rootScope.t = function(str, attrs) {
            return transLabel(str, attrs);
        };
        
        $rootScope.isInHoliday = function(date, hour, holidays) {

            var in_holiday = false;
            angular.forEach(holidays, function(v, k) {

                var dates = k.split('_');
                if(dates[0] <= date && dates[1] >= date
                && v.hours[hour] === false
                && v.is_deleted === 0) {
                    in_holiday = true;
                }
            });
            return in_holiday;
        };
        
        $rootScope.getNowDateTime = function(time) {
            
            if(typeof time !== 'undefined') {
                return moment(time).format('YYYY-MM-DD HH:mm:ss');
            }
            else {
                return moment().format('YYYY-MM-DD HH:mm:ss');
            }
        };
        
        $rootScope.getLastDate = function(slots) {
            var maxDate = '1900-01-01';
            angular.forEach(slots, function(value, key) {
                if(moment(maxDate) < moment(key)) {
                    maxDate = key;
                }
            });
            
            return maxDate;
        };
        
        $rootScope.toCalendar = function(input) {
            return moment(input).calendar();
        };
        
        /*if($cookies.last_update !== settings.commit_version) {
            $('#modal_ctrl_f5').modal({
                backdrop: 'static',
                keyboard: false
            });
            $cookies.last_update = settings.commit_version;
        }*/
        
        $rootScope.version = settings.commit_version;
        $rootScope.isLoading = false;
        $rootScope.userIsLogged = false;
        $rootScope.configs = [];
        $rootScope.in_training = settings.in_training;
        $rootScope.in_dev = settings.in_dev;

        $rootScope.toStatusName = function(input) {
            
            return $rootScope.t('status-' + input);
        };
        
        $rootScope.tomorrow = function(input) {
            
            return moment(input).add(1, 'days').format('YYYY-MM-DD');
        };
        
        $rootScope.toDate = function(input) {
            
            if(input === '' || input === undefined || input === null) {
                return false;
            }
            
            return moment(input).format('YYYY-MM-DD');
        };
        
        $rootScope.toTs = function(input) {
            
            if(input === '' || input === undefined || input === null) {
                return false;
            }
            
            return moment(input).unix();
        };

        $rootScope.getTodayDate = function() {
            return moment().format('YYYY-MM-DD');
        };
        
        $rootScope.getTodayHour = function() {
            return moment().format('HH');
        };
        
        $rootScope.isValidPhoneNumber = function(input) {
            
            if(input === undefined || input === null) {return input;}
            
            input = input.replace(/[^0-9]/g, '');
            return input.length >= 7;
        };

        $rootScope.disconnect = function() {
            $('#disconnect_modal').modal('show');
        };

        $rootScope.getAgentById = function(id) {
            
            var agent = _.where($rootScope.agents, {aid: id});
            if(agent.length > 0) {
                return agent[0];
            }
            
            return {
                aid: null,
                is_logged: false
            };
        };
        
        var sendToSupportTimeout;
        $rootScope.sendToSupport = function(response) {
            
            clearTimeout(sendToSupportTimeout);
            sendToSupportTimeout = setTimeout(function() {
                $http.post('/call.php', {
                    action: 'debug/send-to-support',
                    response: response
                });
            }, 1000);
        };
        
        $rootScope.setReservationTo = function(client_action_id, agent_id) {
            
            $rootScope.isLoading = true;
            $http.post('/call.php', {
                action: 'clients/set-reservation',
                client_action_id: client_action_id,
                agent_id: agent_id
            }).success(function(data, status, headers, config) {
                
                $rootScope.isLoading = false;
            });
        };
        
        $rootScope.isFinalStatus = function(status) {
            
            return settings.finalStatus.indexOf(status) !== -1;
        };
        
        $rootScope.isHourBelowOrEqualsNow = function(hour) {
            hour = hour.substring(0, 2);
            var minutes = hour.substring(3, 5);
            
            if(minutes === '') {
                minutes = '00';
            }
            
            var now_hour = moment().format('HH');
            var now_minutes = moment().format('mm');
            
            return hour <= now_hour && minutes <= now_minutes;
        };
        
        $rootScope.getScheduleHour = function(idx, fullFormat) {

            if(idx === 'NN') {return 0;}

            var seconds = idx * 30;
            var hours = Math.floor(seconds / 60);

            if(seconds === 0) {hours = 0;}

            seconds = seconds % 60;

            if(hours < 10) {hours = '0' + hours;}
            if(seconds < 10) {seconds = '0' + seconds;}

            if(fullFormat) {
                return hours + ':' + seconds;
            }
            
            return parseInt(hours);
        };
        
        $rootScope.LoadClientTypes = function() {
            
            $http.post('/call.php', {
                action: 'clients/get-types'
            }).success(function(data, status, headers, config) {

                if(data.success) {
                    $rootScope.client_types = data.result.types;
                }
            });
        };
        
        $rootScope.LoadClientModes = function() {
            
            $http.post('/call.php', {
                action: 'clients/get-modes'
            }).success(function(data, status, headers, config) {

                if(data.success) {
                    $rootScope.client_modes = data.result.modes;
                }
            });
        };
        
        $rootScope.setAlertReservationTo = function(alert, agent) {
            
            $rootScope.isLoading = true;
            $http.post('/call.php', {
                action: 'alerts/set-reservation',
                alert: alert,
                agent_id: agent.aid
            }).success(function(data, status, headers, config) {
                
                $rootScope.isLoading = false;
            });
        };
        
        var alertInterval = undefined;
        var alertIntervalSound = undefined;
        
        $rootScope.InitAlertScan = function() {
            
            if(!$rootScope.user_infos.can_see_alerts
            && (!$rootScope.user_infos.is_supervisor && !$rootScope.user_infos.is_admin)) {
                return false;
            }
            
            var alert_sound_cb = function() {
                if($rootScope.alerts.lost_postponed.length > 0) {
                    //$rootScope.playSound('alert');
                }
            };
            
            var callback = function(init) {
                
                init = init === undefined ? false : init;
                
                $http.post('/call.php', {
                    action: 'alerts/get-all'
                }).success(function(data, status, headers, config) {
                    
                    if(data.success) {
                        $rootScope.alerts = data.result;
                        $rootScope.alertPagination.pagination.pages = $rootScope.alerts.lost_postponed;
                        //console.log($rootScope.alerts);
                        if(init) {
                            alert_sound_cb();
                        }
                    }
                });
            };
            
            $interval.cancel(alertInterval);
            $interval.cancel(alertIntervalSound);
            alertInterval = $interval(function() {callback();}, (5 * 60 * 1000));
            alertIntervalSound = $interval(function() {
                alert_sound_cb();
            }, 5 * (60 * 1000));
            
            callback(true);
        };
        $rootScope.dismissAlert = function(alert){
            bootbox.confirm($rootScope.t('sure-dismiss-alert?'), function(has_confirmed) {
                if(!has_confirmed)
                    return;
                    
                $rootScope.isLoading = true;
                $http.post('/call.php', {
                    action: 'alerts/dismiss',
                    alert: alert
                }).success(function(data, status, headers, config) {
                    if(data.success) {
                        $rootScope.alerts.lost_postponed = _.without($rootScope.alerts.lost_postponed, alert);
                        $rootScope.isLoading = false;
                    }
                });
            });
        }
        $rootScope.OpenAlerts = function() {
            $('#alerts').modal('show');
        };
        $rootScope.alertPagination = {
            pagination: {
        		pages: [],
        		currentPage: 0,
        		totalItems: 0,
        		rowLimit: 10,
        		pageLimit: 5
        	},
        	setPage: function(pageIndex) {
        		$rootScope.alertPagination.pagination.currentPage = pageIndex - 1;
        	}
        };
        
        $rootScope.LoadAgentList = function(callback) {
            
            $http.post('/call.php', {
                action: 'agents/get-list'
            }).success(function(data, status, headers, config) {

                if(data.success) {
                    $rootScope.agents = data.result;
                }

                if(typeof callback === 'function') {
                    callback();
                }
            });
        };
        
        $rootScope.LoadConfigs = function(callback) {
            
            if($rootScope.configs && $rootScope.configs.length > 0) {return;}
            
            $http.post('/call.php', {
                action: 'configs/get-all'
            }).success(function(data, status, headers, config) {

                if(data.success) {

                    $rootScope.configs = data.result.configs;
                    $rootScope.old_configs = angular.copy($rootScope.configs, []);
                }
                
                if(typeof callback === 'function') {
                    callback();
                }
            });
        };

        if(typeof settings !== 'undefined') {
            if(settings.logged === 1 && settings.user !== undefined) {
                AuthService.SetLogged(true);
                $rootScope.user_infos = settings.user;
            }
        }

        var loginScope = angular.element($("#login")).scope();
        var can_access = function(next) {
            
            if(next.$$route === undefined || next.$$route.level === undefined) {
                return true;
            }
            
            if($rootScope.user_infos !== undefined
            && ((next.$$route.level === 'supervisor' && !$rootScope.user_infos.is_supervisor)
            || next.$$route.level === 'admin' && !$rootScope.user_infos.is_admin)) {
                return false;
            }
            
            return true;
        };
        
        var modals = [];
        $rootScope.$on('$routeChangeStart', function(event, next, current) {
            
            last_href = window.location.href;
            
            if (typeof(current) !== 'undefined'){
                $templateCache.remove(current.templateUrl);
            }
            
            $rootScope.isLoading = true;
            
            if($location.url() !== '/login' && !AuthService.IsLogged()) {
                
                $location.path('/login');
                $rootScope.userIsLogged = false;
            }
            else if($location.url() === '/login' && AuthService.IsLogged()) {
                $location.path('/campaigns');
            }
            else if($location.url() !== '/login') {
                
                hotkeys.del('alt+d');
                hotkeys.add({
                    combo: 'alt+d',
                    description: $rootScope.t('write-current-date'),
                    allowIn: ['INPUT', 'SELECT', 'TEXTAREA'],
                    callback: function(event, hotkey) {
                        
                        var $t = $(event.target);
                        var to_add = moment().format('YYYY-MM-DD');
                        var cpos = event.target.selectionStart;
                        var v = $t.val();
                        
                        $t.val(v.substring(0, cpos) + to_add + v.substring(cpos));
                        event.preventDefault();
                    }
                });
                
                hotkeys.del('alt+h');
                hotkeys.add({
                    combo: 'alt+h',
                    description: $rootScope.t('write-current-date-time'),
                    allowIn: ['INPUT', 'SELECT', 'TEXTAREA'],
                    callback: function(event, hotkey) {
                        
                        var $t = $(event.target);
                        var to_add = moment().format('YYYY-MM-DD HH:mm:ss');
                        var cpos = event.target.selectionStart;
                        var v = $t.val();
                        
                        $t.val(v.substring(0, cpos) + to_add + v.substring(cpos));
                        event.preventDefault();
                    }
                });
                
                var after_callback = function(init) {
                    
                    init = init === undefined ? false : true;
                    
                    if($rootScope.user_infos.is_supervisor
                    || $rootScope.user_infos.is_admin
                    || $rootScope.user_infos.can_see_alerts) {

                        if(init) {
                            $rootScope.LoadClientModes();
                            $rootScope.LoadClientTypes();
                            $rootScope.InitAlertScan();
                        }
                    }
                    
                    if($rootScope.user_infos.is_supervisor
                    || $rootScope.user_infos.is_admin) {
                        hotkeys.del('f2');
                        hotkeys.add({
                            combo: 'f2',
                            description: $rootScope.t('see-statistics'),
                            callback: function() {
                                $rootScope.openStats(true);
                            }
                        });
                        $rootScope.hotkeys = hotkeys;
                    }
                };
                
                if($rootScope.user_infos === undefined) {
                    
                    $http.post('/call.php', {
                      action: 'login/get-my-infos'
                    }).success(function(data, status, headers, config) {

                        if(data.success && data.result) {

                            $rootScope.user_infos = data.result;

                            if(!can_access(next)) {

                                $rootScope.userIsLogged = false;
                                $location.path('/login');
                            }
                            else {
                                
                                after_callback(true);
                            }
                        }
                        else {
                            $rootScope.userIsLogged = false;
                            window.location.href = '?disconnect=1';
                        }
                    });
                }
                else if(!can_access(next)) {

                    $rootScope.userIsLogged = false;
                    $location.path('/login');
                }
                else {
                    
                    after_callback(true);
                }
                
                $rootScope.LoadAgentList();
            }
            
            if(next.$$route !== undefined && next.$$route.name === 'clients') {
                
                if(current === undefined) {
                    $rootScope.backClientText = next.$$route.backTitle;
                    $rootScope.backClientUrl = '/campaigns';
                }
                else {
                    $rootScope.backClientText = current.$$route.backTitle;
                    $rootScope.backClientUrl = current.$$route.backClientUrl;
                }
            }
            
            $rootScope.LoadConfigs();
        });
        
        $rootScope.runOnUserLoaded = function(callback) {

            var speed = 0;
            var interval = undefined;
            interval = setInterval(function() {
                if($rootScope.user_infos !== undefined) {
                    clearInterval(interval);
                    callback();
                }
                speed = 100;
            }, speed);
        };
        
        $rootScope.runOnAgentsLoaded = function(callback) {

            var speed = 0;
            var interval = undefined;
            interval = setInterval(function() {
                if($rootScope.agents !== undefined) {
                    clearInterval(interval);
                    callback();
                }
                speed = 100;
            }, speed);
        };
        
        $rootScope.$on('$routeChangeSuccess', function(ev, data) {
            
            if(data.$$route && data.$$route.name) {
                $rootScope.routeName = data.$$route.name;
                $rootScope.pageTitle = data.$$route.title;

                if(AuthService.IsLogged()) {
                    $timeout(function() {
                        $rootScope.userIsLogged = true;
                    }, 500);
                }
            }
            
            // Very important for compatibility with angular
            setTimeout(function() {
                
                angular.forEach(modals, function(v, k) {
                    $('body > * #' + v.attr('id')).remove();
                });
                
                $('.modal').modal('hide');
                $('body').removeClass('modal-open');
                $('.modal-backdrop').remove();
            }, 250);
            
            $rootScope.isLoading = false;
        });
        
        $(document).on('show.bs.modal', '.modal', function(event) {
            
            if($(this).is('.stats')) {
                $(this).appendTo($('body'));
                setModalsAndBackdropsOrder();
                $(this).addClass('modal-over-' + $('.modal.in').length);
            }
        }).on('shown.bs.modal', '.modal.in', function(event) {
            $('.modal-backdrop').remove();
            if($(this).is('.stats')) {
                setModalsAndBackdropsOrder();
            }
        }).on('hidden.bs.modal', '.modal', function(event) {
            if($(this).is('.stats')) {
                setModalsAndBackdropsOrder();
                $(this).removeClass('modal-over-1 modal-over-2 modal-over-3');
            }
        });

        function setModalsAndBackdropsOrder() {  
            var modalZIndex = 1040;
                $('.modal').each(function(index) {
                    var $modal = $(this);
                    modalZIndex++;
                    $modal.css('zIndex', modalZIndex);
                    $modal.next('.modal-backdrop.in').addClass('hidden').css('zIndex', modalZIndex - 1);
                });
            $('.modal.in:visible:last').focus().next('.modal-backdrop.in').removeClass('hidden');
        }
        
        $rootScope.setNavAffix = function() {
            
            setTimeout(function() {
                
                if(document.body.scrollWidth > document.body.clientWidth) {return;}
                
                var nav = $('#navigation');
                var main = $('#main > .inner');

                main.css('min-height', (nav.outerHeight() + 75) + 'px');

                if(nav.hasClass('affix') || $(window).height() < nav.outerHeight()) {return;}

                nav.css('width', (nav.parent().innerWidth() - 15) + 'px');
                nav.affix({
                    offset: {
                        top: 85
                    }
                });
            }, 100);
        };
    }
    catch(e) {
        $location.path('/socket-error');
    }
});

app.config(['$httpProvider', '$sceDelegateProvider', function($httpProvider, $sceDelegateProvider) {

    $sceDelegateProvider.resourceUrlWhitelist(['self', '*://api.twilio.com/**']);

    var interceptor = ['$q', '$rootScope', function($q, $rootScope) {
        return {
            request: function(config) {
                return config || $q.when(config);
            },
            requestError: function(rejection) {
                return $q.reject(rejection);
            },
            response: function(response) {
                return response;
            },
            responseError: function(rejection) {
                
                if(rejection.status === 600) {
                    
                    $rootScope.isLoading = false;
                    bootbox.alert($rootScope.t('session-expired'), function() {
                        window.location.href = '/';
                    });
                }
                
                return $q.reject(rejection);
            }
        };
    }];

    $httpProvider.interceptors.push(interceptor);
}]);
app.config(['$routeProvider', '$compileProvider', function($routeProvider, $compileProvider) {
    
    var v = '?v=' + settings.commit_version;
    
    $compileProvider.aHrefSanitizationWhitelist(/^\s*(https?|ftp|mailto|chrome-extension|sip):/);
    
    $routeProvider.when('/login', {
        templateUrl: 'partials/login.html',
        name: 'login',
        title: transLabel('title-login')
    }).when('/campaigns', {
        templateUrl: 'partials/campaigns.html',
        name: 'campaigns',
        title: transLabel('title-my-tasks'),
        backTitle: transLabel('back-title-my-tasks')
    }).when('/search-clients', {
        templateUrl: 'partials/search-clients.html',
        name: 'search_clients',
        title: transLabel('title-search'),
        backTitle: transLabel('back-title-search'),
        backClientUrl: '/search-clients'
    }).when('/export-lists/:list_id?', {
        templateUrl: 'partials/export-lists.html',
        name: 'export_lists',
        title: transLabel('title-export'),
        backTitle: transLabel('back-title-export'),
        backClientUrl: '/export-lists'
    }).when('/confirm-meetings', {
        templateUrl: 'partials/confirm-meetings.html',
        name: 'confirm_meetings',
        title: transLabel('title-confirm'),
        backTitle: transLabel('back-title-confirm'),
        backClientUrl: '/confirm-meetings'
    }).when('/add-client', {
        templateUrl: 'partials/add-client.html',
        name: 'add_client',
        title: transLabel('title-add-client')
    }).when('/campaigns/do/:list_id/:event_id', {
        templateUrl: 'partials/clients.html',
        name: 'clients',
        title: transLabel('title-campaign'),
        controller: 'ClientsViewController',
        backTitle: transLabel('back-title-campaign')
    }).when('/client/view/:client_action_id/:confirm?', {
        templateUrl: 'partials/clients.html',
        name: 'clients',
        title: transLabel('title-do-client'),
        controller: 'ClientsViewController',
        backTitle: transLabel('back-title-do-client')
    }).when('/manage/clients', {
        templateUrl: 'partials/manage/clients.html',
        name: 'manage_clients',
        title: transLabel('title-manage-clients'),
        level: 'supervisor',
        backTitle: transLabel('back-title-manage-clients'),
        backClientUrl: '/manage/clients'
    }).when('/manage/tasks/:list_id?', {
        templateUrl: 'partials/manage/tasks.html',
        name: 'manage_tasks',
        title: transLabel('title-manage-tasks'),
        level: 'supervisor',
        backTitle: transLabel('back-title-manage-tasks'),
        backClientUrl: '/manage/tasks'
    }).when('/manage/campaigns/schedule', {
        templateUrl: 'partials/manage/campaigns_schedule.html',
        name: 'manage_schedule',
        title: transLabel('title-manage-schedule'),
        level: 'supervisor'
    }).when('/manage/lists', {
        templateUrl: 'partials/manage/lists.html',
        name: 'manage_lists',
        title: transLabel('title-manage-lists'),
        level: 'supervisor',
        backTitle: transLabel('back-title-manage-lists'),
        backClientUrl: '/manage/lists'
    }).when('/manage/redistributions', {
        templateUrl: 'partials/manage/redistributions.html',
        name: 'manage_redistributions',
        title: transLabel('title-redist'),
        level: 'supervisor',
        backTitle: transLabel('back-title-redist'),
        backClientUrl: '/manage/redistributions'
    }).when('/manage/agents', {
        templateUrl: 'partials/manage/agents.html',
        name: 'manage_agents',
        title: transLabel('title-manage-agents'),
        level: 'admin'
    }).when('/manage/configurations', {
        templateUrl: 'partials/manage/configurations.html',
        name: 'manage_configurations',
        title: transLabel('title-manage-configs'),
        level: 'admin'
    }).when('/manage/emails', {
        templateUrl: 'partials/manage/emails.html',
        name: 'manage_emails',
        title: transLabel('title-manage-emails'),
        level: 'admin'
    }).when('/manage/tools', {
        templateUrl: 'partials/manage/tools.html',
        name: 'manage_tools',
        title: transLabel('title-manage-tools'),
        level: 'admin'
    }).when('/author', {
        templateUrl: 'partials/author.html',
        title: transLabel('title-author'),
        name: 'author'
    }).when('/socket-error', {
        templateUrl: 'partials/socket_error.html' + v
    }).otherwise({
        redirectTo: '/campaigns'
    });
}]);

app.animation('.slide', function() {
    var NgHideClassName = 'ng-hide';
    return {
        beforeAddClass: function(element, className, done) {
            if(className === NgHideClassName) {
                jQuery(element).slideUp(done);
            }
        },
        removeClass: function(element, className, done) {
            if(className === NgHideClassName) {
                jQuery(element).hide().slideDown(done);
            }
        }
    };
});

app.filter('clientType', function($rootScope) {
  return function(input) {
      
      if(!input) {return 'Aucun';}
      
      var result = _.find($rootScope.client_types, {type: parseInt(input)});
      
      return (result) ? result.client_type_fr : input;
  };
});
app.filter('phoneFormat', function () {
    return function (tel) {
        
        if(!tel) {return '';}

        var value = tel.toString().trim().replace(/^\+/, '');
        
        if(value.match(/[^0-9]/)) {
            return tel;
        }

        return '(' + value.slice(0, 3) + ') ' + value.slice(3, 6) + '-' + value.slice(6, 12);
    };
});

app.filter('normalDate', function() {
  return function(input) {
    return moment(input).format('YYYY-MM-DD');
  };
});

app.filter('normalDateLong', function() {
  return function(input) {
    return moment(input).format('YYYY-MM-DD HH:mm');
  };
});

app.filter('momentCalendar', function() {
  return function(input) {
    return moment(input).calendar();
  };
});

app.filter('fromJSON', function() {
  return function(input) {
    return JSON.parse(input);
  };
});

app.filter('momentDayOfWeek', function() {
    return function(input) {
        return moment(input).format('dddd');
    };
});

app.filter('toStatusName', function($rootScope) {
    
    return function(input) {
      
        return $rootScope.t('status-' + input);
    };
});

app.directive('ckEditor', function() {
    
    var ck_options = {
        toolbar: [
            ['Bold', 'Italic', 'Underline'],
            ['JustifyLeft', 'JustifyCenter', 'JustifyRight', 'JustifyBlock'],
            ['NumberedList', 'BulletedList'],
            ['Cut', 'Copy', 'Paste', 'PasteText', 'PasteFromWord', '-', 'Undo', 'Redo'],
            ['Format', 'BGColor']
        ]
    };
    
    return {
        require: '?ngModel',
        link: function($scope, element, attr, ngModel, ngModelCtrl, $timeout) {
            
            if(!ngModel) {return;}

            setTimeout(function() {
                
                $scope.$apply(function() {
                    
                    var ck = CKEDITOR.replace(element[0], ck_options);

                    ck.on('instanceReady', function() {
                        ck.setData(ngModel.$viewValue);
                    });

                    function updateModel() {
                        $scope.$apply(function() {
                            if(ck.getData().length) {
                                ngModel.$setViewValue(ck.getData());
                            }
                        });
                    }

                    ck.on('pasteState', updateModel);
                    ck.on('change', updateModel);
                    ck.on('key', updateModel);
                    ck.on('dataReady', updateModel);

                    ngModel.$render = function() {
                        ck.setData(ngModel.$modelValue);
                    };
                });
            }, 25);
        }
    };
});

app.filter('split', function() {
    return function(input) {
        
        if(typeof input !== 'string') {
            return input;
        }
        
        var result = input.split(',').filter(Boolean);
        return result;
    };
});

app.filter('distinct', function() {
    return function(input) {
        
        if(typeof input !== 'array') {
            return input;
        }
        
        return _.uniq(input);
    };
});

app.filter('sepCount', function() {
    return function(input) {
        
        if(typeof input !== 'string') {
            return 0;
        }
        
        return input.split(',').length;
    };
});

app.filter('ucwords', function() {
    return function(input) {
        
        if(typeof input !== 'string') {return input;}
        
        return input.toLowerCase().replace(/\b[a-z]/g, function(letter) {
            return letter.toUpperCase();
        });
    };
});

app.filter('has_one_of_all_status', function($filter) {
    return function(items, input) {
        
        if(input === undefined || input.trim() === '') {
            return items;
        }
        
        var results = [];
        angular.forEach(items, function(value, key) {
            if(value.all_status) {
                var as = value.all_status.split(',');
                angular.forEach(as, function(sv, sk) {
                    if(sv.trim() === input.trim()) {
                        results.push(value);
                    }
                });
            }
        });
        return results;
    };
});

app.directive('fixedTable', function($timeout) {
    return {
        restrict: 'A',
        link: function(scope, element, attrs) {
            
            element.fixedHeaderTable({
                footer: Boolean(attrs.footer),
                cloneHeadToFoot: Boolean(attrs.cloneHeadToFoot),
                fixedColumn: Boolean(attrs.fixedColumn),
                height: parseInt(attrs.height)
            });
        }
    };
});

app.filter('hasSentFilter', function () {
    return function(items, filter) {
        
        if(items === undefined) {return;}
        
        var filtered = [];
        angular.forEach(items, function(item) {
            
            if((item.sent_to_dealer === null && filter === 'null')
            || filter === ''
            || (filter === 'null' && item.sent_to_dealer === '0000-00-00 00:00:00')
            || item.sent_to_dealer === filter) {
                filtered.push(item);
            }
        });
        return filtered;
    };
});

app.directive('popup', function($timeout) {
    return {
        restrict: 'A',
        link: function(scope, element, attrs) {
            
            element.tooltip({
                title: attrs.popup,
                placement: attrs.placement,
                container: 'body'
            });
        }
    };
});

app.filter('trustAsResourceUrl', ['$sce', function($sce) {
    return function(val) {
        return $sce.trustAsResourceUrl(val);
    };
}]);
