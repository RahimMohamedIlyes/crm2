var clientsControllers = angular.module('ClientsControllers', ['ui.bootstrap', 'ngBootbox', 'ngCookies']);

clientsControllers.controller('ClientsViewController', ['$scope', '$http', '$filter', '$location', '$routeParams', '$rootScope', '$timeout', 'hotkeys', '$window', '$cookies', '$interval', function($s, $http, $filter, $location, $routeParams, $rs, $timeout, hotkeys, $window, $cookies, $i) {
  
    var sections;
    var calendarTimeout;
    calendarTimeoutTime = 15 * 1000;

    $s.minDate = moment()._d;
    $s.maxMeetingDate = moment()._d;
    $s.is_viewing_client = false;
    $s.seeAllMemoTypes = false;
    $s.seeAllCallTypes = false;
    $s.currentPiStatus = null;
    $s.currentApStatus = null;
    
    /**
     * Set current client sheet as faulty. Ask the user if he wants
     * to continue first.
     */
    $s.setFaulty = function() {
        
        if($s.status !== 'err') {
            
            bootbox.dialog({
                title: 'Fiche érronée',
                message: 'Désirez-vous déclarer cette fiche en temps que fiche érronée?',
                buttons: {
                    cancel: {
                        label: 'Cancel',
                        className: 'btn btn-default'
                    },
                    ok: {
                        label: 'Yes',
                        className: 'btn btn-danger',
                        callback: function() {
                            $s.setStatus('err');
                        }
                    }
                }
            });
        }
        else {
            $s.setStatus('err');
        }
    };
    
    /**
     * Search Google Maps for well-formatted addresses.
     */
    $s.findPlace = {
        visible: false,
        query: '',
        place: null,
        show: function() {
            this.visible = true;
            this.query = '';
            
            $timeout(function() {
                $('#clientsFindPlace').focus();
            });
        },
        placeChanged: function(place) {
            $s.findPlace.place = place;
        },
        cancel: function() {
            this.place = null;
            this.visible = false;
        },
        apply: function() {
            
            if(this.place) {
                
                var ac = this.place.address_components;
                var values = {
                    address: ['street_number', 'long_name'],
                    city: ['locality', 'long_name'],
                    zipcode: ['postal_code', 'long_name'],
                    province: ['administrative_area_level_1', 'short_name'],
                };
                
                angular.forEach(values, function(values, key) {
                    
                    $s.client[key] = '';
                    
                    var name = values[0];
                    var property = values[1];
                    var found = _.findWhere(ac, {types: [name]});
                    
                    if(found) {
                        $s.client[key] = found[property];
                    }
                });
                
                var address = _.findWhere(ac, {types: ['route']});
                if(address) {
                    $s.client.address += ', ' + address.long_name;
                }
            }
            
            console.log('PLACE CHANGED:', this.place);
            this.cancel();
        }
    };
    
    /**
     * Save client before exiting page.
     */
    $window.onbeforeunload = function(e) {
        $s.save($s.client);
    };
    
    $s.toggleTooltip = function(name) {
        if($s.show_tooltip !== name) {
            $s.show_tooltip = name;
        }
        else {
            $s.show_tooltip = null;
        }
    };
    
    $s.removeCall = function(call) {
        
        bootbox.confirm($rs.t('remove-status?'), function(response) {
            if(response) {
                $rs.isLoading = true;
                $http.post('/call.php', {
                    action: 'clients/remove-history',
                    call: call
                }).success(function(data, status, headers, config) {

                    if(data.success) {

                        $s.client.calls = _.without($s.client.calls, _.findWhere($s.client.calls, {cchid: call.cchid}));
                        $rs.isLoading = false;
                    }
                });
            }
        });
    };
    
    $s.loadConfigsByEvent = function(cal_event_id) {
        $http.post('/call.php', {
            action: 'configs/get-by-event',
            cal_event_id: cal_event_id
        }).success(function(data, status, headers, config) {

            if(data.success) {
                var configs = data.result.configs;
                $s.eventConfigs = {};
                configs.forEach(function(config) {
                    $s.eventConfigs[config.name] = config;
                });
            }
        });
    };
    
    $s.showMeetingWithSeller = function(client) {
        var i = client.id_service_fmt;
        return (
            (
                 client.is_from_automated_event
                 && (
                     (i >= 2 && i <= 18)
                     || (i >= 30 && i <= 40)
                     || i === 42 || i === 43
                     || (i >= 19 && i <= 20)
                     || i === 22
                     || (i >= 26 && i <= 29)
                     || i === 41
                     || (i >= 57 && i <= 58)
                     || (i >= 60 && i <= 69)
                     || i === 75
                   )
            )
        );
    };
    
    $s.showAutoCalendar = function(client) {
        
        var i = client.id_service_fmt;
        return (client.is_from_automated_event
               && (
                    (i >= 2 && i <= 18)
                    || (i >= 30 && i <= 40)
                    || i === 42 || i === 43
                  )
               );
    };
    
    $s.showAutoCalendarLink = function(client) {
        
        var i = client.id_service_fmt;
        return (
            (
                 client.is_from_automated_event
                 && (
                     (i >= 19 && i <= 20)
                     || i === 22
                     || (i >= 26 && i <= 29)
                     || i === 41
                   )
            )
            || i === 1
        );
    };
    
    $s.showAutoCSI = function(client) {
        
//        var i = client.id_service_fmt;
//        return (client.is_from_automated_event
//               && (
//                    i === 21
//                    || (i >= 23 && i <= 25)
//                    || (i >= 44 && i <= 51)
//                  )
//               );

        return true;
    };
    
    $s.goBack = function(save, alert, force, url) {
        
        save = save === undefined ? true : save;
        alert = alert === undefined ? false : alert;
        force = force === undefined ? false : force;
        url = url === undefined ? '/campaigns' : $rs.backClientUrl || url;
        
        if($s.is_viewing_client && !force) {
            
            if($s.has_update) {
                
                $s.save($s.client, function() {        
                    $timeout(function() {
                        $location.path('/campaigns');
                    }, 500);
                });
            }
            else {
                $location.path(url);
            }
            
            return false;
        }
        
        if(alert) {
            
            setTimeout(function() {
                bootbox.alert($rs.t('clients-no-more-in-list'), function() {
                    $location.path(url);
                    $s.$apply();
                });
            }, 250);
            
            return;
        }
      
        $s.checkIfReadyForNext();
        if(($s.isReadyForNext && ($s.status === 'mec' || $s.status === 'rdv'))
        || ($s.is_viewing_client && $rs.user_infos.is_agent)) {
            $s.pushErrors('#' + url);
        }
        
        if($.isEmptyObject($s.errors) || force) {
            
            $('#client_errors').modal('hide');
            
            if(save) {
                $s.save($s.client, function() {        
                    $timeout(function() {
                        $location.path('/campaigns');
                    }, 500);
                });
            }
            else {
                $location.path(url);
            }
        }
    };
    
    $s.resetVariables = function() {
        $s.show_tooltip = null;
        $s.from_another_list = false;
        $s.from_another_event = false;
        $s.memoText = '';
        $s.errors = {};
        $s.phone_round = 0;
        $s.direction_path = undefined;
        $s.meeting_options = {};
        $s.call_pushed = [];
        $s.is_auto_list = false;
        $s.clearPostpone = true;
        $s.init_clip_date = new Date();
        $s.init_meeting_date = new Date();
        $s.vendors = [];
        $s.option = undefined;
        $s.section = 1;
        $s.client = {};
        $s.call_number = undefined;
        $s.locked = true;
        $s.slots = [];
        $s.status = undefined;
        $s.isReadyForNext = false;
        $s.client.selectedSlot = undefined;
        $s.phone_idx = 0;
        $s.client.is_long_distance = false;
        $s.client.clip_date = new Date();
        $s.client.clip_hour = new Date();
        $s.is_saved = false;
        $s.has_update = false;
        $s.memoLimit = 3;
        $s.historyLimit = 3;
        $s.twilioHistoryLimit = 3;
        $s.logsLimit = 3;
        
        if($routeParams.client_action_id !== undefined) {
            $s.locked = false;
            $s.is_viewing_client = true;
        }
        
        if($routeParams.list_id === 'auto') {
            $s.is_auto_list = true;
        }
    };
    $s.resetVariables();
    
    if($routeParams.list_id) {
        if($cookies.lastCampaignOpened !== undefined
        && $cookies.lastCampaignOpened !== $routeParams.list_id) {

            bootbox.alert($rs.t('clients-just-changed-list'));
        }
        $cookies.lastCampaignOpened = $routeParams.list_id;
    }
    
    $s.setHistoryLimit = function(amount) {
        $s.historyLimit = amount;
    };
    
    $s.setLogsLimit = function(amount) {
        $s.logsLimit = amount;
    };
    
    $s.getScheduleReadableDate = function(slot) {
        
        if(slot === undefined) {return;}
        
        var hour = slot.hour.split('_');
        var m = moment(slot.date + ' ' + hour[0] + ':' + hour[1] + ':00');
        return m.format('dddd, Do MMM ') + $rs.t('to') + m.format(' HH:mm');
    };
    
    $s.checkIfReadyForNext = function() {
        
        $s.isReadyForNext = false;
        
        if(!$s.locked 
        && (
            (
                $s.hasAtLeastOneStatus($s.client.status_phone_1)
                || $s.hasAtLeastOneStatus($s.client.status_phone_2)
                || $s.hasAtLeastOneStatus($s.client.status_phone_3)
            )
            || (
                ($s.client.phone1_invalid || $s.client.phone1_do_not_call)
                && ($s.client.phone2_invalid || $s.client.phone2_do_not_call)
                && ($s.client.phone3_invalid || $s.client.phone3_do_not_call)
            )
        )) {
        
            $s.isReadyForNext = true;
        }
    };
    
    $s.moveNumber = function(idx) {
        $s.number_to_move_idx = idx;
        $s.number_to_move = eval('$s.client.phone' + idx);
        $s.show_tooltip = null;
        $('#modal_move_number').modal('show');
    };
    
    $s.moveNumberFinal = function(idx) {
        
        var first_number = $s.number_to_move;
        var last_number = eval('$s.client.phone' + idx);
        
        var first_status = eval('$s.client.status_phone_' + $s.number_to_move_idx);
        var last_status = eval('$s.client.status_phone_' + idx);
        
        var first_status = eval('$s.client.status_phone_' + $s.number_to_move_idx);
        var last_status = eval('$s.client.status_phone_' + idx);
        
        if(!last_status) {
            last_status = '';
        }
        if(!first_status) {
            first_status = '';
        }
        
        eval('$s.client.phone' + $s.number_to_move_idx + ' = \'' + last_number + '\';');
        eval('$s.client.phone' + idx + ' = \'' + first_number + '\';');
        
        eval('$s.client.status_phone_' + $s.number_to_move_idx + ' = \'' + last_status + '\';');
        eval('$s.client.status_phone_' + idx + ' = \'' + first_status + '\';');
        
        var _tmp = ['valid', 'invalid', 'do_not_call', 'long_distance', 'time_start', 'time_end'];
        for(var k in _tmp) {
            eval('$s.client.phone' + idx + '_' + _tmp[k] + ' = [$s.client.phone' + $s.number_to_move_idx + '_' + _tmp[k] + ', $s.client.phone' + $s.number_to_move_idx + '_' + _tmp[k] + ' = $s.client.phone' + idx + '_' + _tmp[k] + '][0]');
        }
        
        if($s.number_to_move_idx === $s.phone_idx) {
            $s.status = last_status;
        }
        
        $('#modal_move_number').modal('hide');
    };
    
    $s.hasAtLeastOneStatus = function(phone) {
        
        return (phone !== ''
                && phone !== null
                && phone !== undefined
                & phone !== 'invalid');
    };
    
    $s.goTo = function(idx) {
        
        var section = sections.filter('[data-rel="' + idx + '"]:visible');
        $('html,body').animate({
            scrollTop: (section.offset().top - 82) + "px"
        });
    };
    
    $s.clearHotkeys = function() {
        hotkeys.del('1');
        hotkeys.del('2');
        hotkeys.del('3');
        hotkeys.del('shift+s');
        hotkeys.del('shift+r');
    };
    $s.clearHotkeys();

    hotkeys.add({
        combo: '1',
        description: $rs.t('clients-sc-see-infos'),
        callback: function() {
            $s.goTo(1);
        }
    });
    hotkeys.add({
        combo: '2',
        description: $rs.t('clients-sc-see-details'),
        callback: function() {
            $s.goTo(2);
        }
    });
    hotkeys.add({
        combo: '3',
        description: (!$s.is_auto_list) ? $rs.t('clients-sc-meeting-date') : $rs.t('clients-sc-vouchers'),
        callback: function() {
            $s.goTo(3);
        }
    });
    if(!$s.is_viewing_client) {
        hotkeys.add({
            combo: 'shift+s',
            description: $rs.t('clients-sc-next'),
            callback: function() {
                $s.next();
            }
        });
    }
    hotkeys.add({
        combo: 'shift+r',
        description: $rs.t('clients-sc-postpone'),
        callback: function() {
            $s.openPostpone();
        }
    });
    
    $s.$on("$destroy", function() {
        $timeout.cancel(calendarTimeout);
        $rs.pageSubtitle = null;
        $s.clearHotkeys();
    });
    
    $rs.hotkeys = hotkeys;
    
    $s.openPostpone = function() {
        if(!$s.locked) {
            $('#postpone').modal('show');
        }
    };
    
    $s.getPhoneThatHasStatus = function(status) {
        if($s.getStatusPhone(1) === status) {
            return 1;
        }
        else if($s.getStatusPhone(2) === status) {
            return 2;
        }
        else if($s.getStatusPhone(3) === status) {
            return 3;
        }
        
        return false;
    };
    $s.getStatusPhone = function(idx) {
        return eval('$s.client.status_phone_' + idx);
    };
    
    $s.cancelMeetingClient = function(client, skip_mail) {
        
        bootbox.confirm($rs.t('cancel-meeting?'), function(has_confirmed) {

            if(has_confirmed) {
                
                $rs.isLoading = true;
                $http.post('/call.php', {
                    action: 'clients/cancel-meeting',
                    client: client,
                    from_sheet: true,
                    skip_mail: skip_mail
                }).success(function(data, status, headers, config) {
                    
                    if(data.success) {
                        $s.client.removed_from_validation = '1';
                        $s.resetSelectedSlot();
                        $s.pushCall('-', 'cancelled', $s.phone_idx);
                        $rs.isLoading = false;
                    }
                });
            }
        });
    };


          /*ibm*/
          /*post data to send sms*/
        $s.sendSMS = function () {
            //alert(document.getElementById("must_confirm_id").checked);

        var phone_cell_value = $('#sms_send_to').val();

       

        if( phone_cell_value !== '' && document.getElementById("must_confirm_id").checked ){
           // use $.param jQuery function to serialize data from JSON 
            var data = $.param({
                
                client_action_id: $s.client.client_action_id,
                phone_cell_value:phone_cell_value               

            });
        
            var config = {
                headers : {
                    'Content-Type': 'application/x-www-form-urlencoded;charset=utf-8;'
                }
            }

            $http.post('sendSMS.php', data, config)
            .success(function (data, status, headers, config) {
                $s.PostDataResponse = data;
                $s.textColor = {
                        "color" : "green"
                      };
            })
            .error(function (data, status, header, config) {
                $s.PostDataResponse ="Erreur d'envoi contacter le service technique";
                // this code is for debuging
                /*$s.PostDataResponse = "Data: " + data +
                    "<hr />status: " + status +
                    "<hr />headers: " + header +
                    "<hr />config: " + config;*/
            });
        }else{

            if(!document.getElementById("must_confirm_id").checked){
                 $s.PostDataResponse = "Cochez la case de confirmation";
            }
             if(phone_cell_value === ''){
                 $s.PostDataResponse = "Remplir le numéro de cellulaire";
            }

            if(phone_cell_value === '' && !document.getElementById("must_confirm_id").checked){
                 $s.PostDataResponse = "Remplir le numéro de cellulaire et cochez la case de confirmation";
            }

            $s.textColor = {
                        "color" : "red"
                      };

             
        }
        };

         /*post data to send email*/
          $s.sendEmail = function () {

            var email_send_to = $('#email_send_to').val();

            if( email_send_to !== '' && document.getElementById("must_confirm_id").checked){
           // use $.param jQuery function to serialize data from JSON 
            var data = $.param({
                
                client_action_id: $s.client.client_action_id,
                email_send_to:email_send_to               

            });
        
            var config = {
                headers : {
                    'Content-Type': 'application/x-www-form-urlencoded;charset=utf-8;'
                }
            }

            $http.post('sendEmail.php', data, config)
            .success(function (data, status, headers, config) { 
                $s.PostDataResponse = data;
                $s.textColor = {
                        "color" : "green"
                      };
            })
            .error(function (data, status, header, config) {
                 $s.PostDataResponse ="Erreur d'envoi contacter le service technique";
                // this code is for debuging
                /*$s.PostDataResponse = "Data: " + data +
                    "<hr />status: " + status +
                    "<hr />headers: " + header +
                    "<hr />config: " + config;*/
            });

             }else{

                if(!document.getElementById("must_confirm_id").checked){
                 $s.PostDataResponse = "Cochez la case de confirmation";
            }
             if(email_send_to === ''){
                 $s.PostDataResponse = "Remplir l'adresse courriel";
            }

            if(email_send_to === '' && !document.getElementById("must_confirm_id").checked){
                 $s.PostDataResponse = "Remplir l'adresse courriel et cochez la case de confirmation";
            }

            $s.textColor = {
                        "color" : "red"
                      };

             
        }
        };

        $s.clear_status_email_sms = function() {

        $s.PostDataResponse = "";
       
       };
 
           
    
    $s.cancelMeeting = function() {
        
        $s.has_update = true;
        $s.resetSelectedSlot();
        var idx = $s.getPhoneThatHasStatus('rdv');
        
        if($s.status === 'rdv') {
            $s.status = '';
            eval('$s.client.status_phone_' + $s.phone_idx + ' = \'\';');
        }
        else if($s.status === undefined) {
            $s.status = '';
            eval('$s.client.status_phone_' + idx + ' = \'\';');
        }
        if(idx) {
            var number_to_push = eval('$s.client.phone' + idx);
            $s.pushCall(number_to_push, '', idx);
        }
    };

    $s.setStatus = function(status, toggle, look_only, callback, force) {
        
        var latest_status = angular.copy($s.status, null);
        
        if(!look_only && (
            (
                $s.status === 'invalid'
                && status !== 'invalid'
                && status !== ''
            )
            //|| $s.phoneHasNoStatus($s.phone_idx)
            || (
                $s.phoneIsInvalid($s.client.call_number)
                && status !== 'invalid'
                && status !== 'rdv'
                && status !== 'rdv_he'
            )
        )) {
            return;
        }
        
        look_only = look_only === undefined ? false : look_only;
        force = force === undefined ? false : force;
        
        var _callback = function() {
            
            var was_invalid_rdv = (status === 'invalid' && $s.status === 'rdv');
            toggle = toggle === undefined ? true : toggle;

            if(!$s.locked && !was_invalid_rdv) {

                if(toggle && status === $s.status) {
                    $s.status = '';
                    status = '';
                }
                else {
                    $s.status = status;
                }
                
                $s.update();
            }
            
            if(status !== 'invalid' && eval('$s.client.phone' + $s.phone_idx + '_invalid')) {
                eval('$s.client.phone' + $s.phone_idx + '_invalid = false;');
                eval('$s.client.phone' + $s.phone_idx + '_valid = true;');
            }

            eval('$s.client.status_phone_' + $s.phone_idx + ' = status;');
            $s.checkIfReadyForNext();
            
            if(typeof callback === 'function') {
                callback();
            }
            
            if($rs.isFinalStatus(status) && status !== 'rdv') {
                $s.resetSelectedSlot();
            }
            
            if(!look_only) {
                
                if(was_invalid_rdv) {return;}
                
                if(status === 'rdc') {
                    $s.client.consent_phone = false;
                    $s.client.communication_bits_initial.consent_phone = true;
                }
                else if(latest_status === 'rdc' && status === '') {
                    $s.client.consent_phone = true;
                }
                
                $s.save($s.client, function() {
                    
                    var idx = $s.phone_idx;
                    var number_to_push = $s.client.call_number;
                    if(idx !== 2) {
                        $s.pushCall(number_to_push, status, idx, latest_status);
                    }
                    else {
                        if($s.client.call_number_ext) {
                            number_to_push += ' #' + $s.client.call_number_ext;
                        }
                        $s.pushCall(number_to_push, status, idx, latest_status);
                    }
                    
                    if(status.startsWith('ap')) {
                        $s.currentApStatus = status;
                    }
                    else {
                        $s.currentApStatus = null;
                    }
                    
                    if(status.startsWith('pi')) {
                        $s.currentPiStatus = status;
                    }
                    else {
                        $s.currentPiStatus = null;
                    }
                });
            }
        };
        
        if(!force && !look_only && $s.status !== status && status !== '' && status !== undefined && $s.status !== '' && $s.status !== null && status !== 'ar') {
            
            bootbox.confirm($rs.t('clients-alert-change-status'), function(has_confirmed) {
                
                if(has_confirmed) {
                    $s.$apply(function() {
                        _callback();
                    });
                }
            });
        }
        else {
            _callback();
        }
    };

    var nextConsentPostalIsInitial = false;
    var consentPostalInitiated = false;
    $s.toggleConsentPostal = function() {

        if(!consentPostalInitiated) {
            $s.client.consent_postal = false;
        }
        consentPostalInitiated = true;

        if(!nextConsentPostalIsInitial && !$s.client.consent_postal) {
            $s.client.consent_postal = true;
            $s.client.communication_bits_initial.consent_postal = true;
        }
        else if(!nextConsentPostalIsInitial && $s.client.consent_postal) {
            $s.client.consent_postal = false;
            $s.client.communication_bits_initial.consent_postal = true;
            nextConsentPostalIsInitial = true;
        }
        else if(nextConsentPostalIsInitial) {
            $s.client.consent_postal = false;
            $s.client.communication_bits_initial.consent_postal = false;
            nextConsentPostalIsInitial = false;
        }

        $s.update();
    };

    var nextConsentEmailIsInitial = false;
    var consentEmailInitiated = false;
    $s.toggleConsentEmail = function() {

        if(!consentEmailInitiated) {
            $s.client.consent_email = false;
        }
        consentEmailInitiated = true;

        if(!nextConsentEmailIsInitial && !$s.client.consent_email) {
            $s.client.consent_email = true;
            $s.client.communication_bits_initial.consent_email = true;
        }
        else if(!nextConsentEmailIsInitial && $s.client.consent_email) {
            $s.client.consent_email = false;
            $s.client.communication_bits_initial.consent_email = true;
            nextConsentEmailIsInitial = true;
        }
        else if(nextConsentEmailIsInitial) {
            $s.client.consent_email = false;
            $s.client.communication_bits_initial.consent_email = false;
            nextConsentEmailIsInitial = false;
        }

        $s.update();
    };

    $s.switchStatus = function(type) {

        if(type === 'email') {
            
            if($s.client.email_valid) {
                $s.client.email_valid = false;
                $s.client.email_invalid = true;
            }
            else if($s.client.email_invalid) {
                $s.client.email_invalid = false;
                $s.client.email_do_not_contact = true;
            }
            else if($s.client.email_do_not_contact) {
                $s.client.email_do_not_contact = false;
                $s.client.email_valid = false;
            }
            else {
                $s.client.email_do_not_contact = false;
                $s.client.email_valid = true;
            }
        }
        else {
            
            var idx = type.substring(5, 6);
            if(eval('$s.client.' + type + '_valid')) {
                $s.setPhoneStatus(idx, 'invalid', false);
            }
            else if(eval('$s.client.' + type + '_invalid')) {
                $s.setPhoneStatus(idx, 'do_not_call');
            }
            else if(eval('$s.client.' + type + '_do_not_call')) {
                $s.setPhoneStatus(idx, undefined);
            }
            else {
                $s.setPhoneStatus(idx, 'valid');
            }
        }
        
        $s.update();
    };
    
    $s.canPostpone = function() {
        return ((eval('$s.client.phone' + $s.phone_idx + '_valid')
                || (
                    eval('!$s.client.phone' + $s.phone_idx + '_valid')
                    && eval('!$s.client.phone' + $s.phone_idx + '_invalid')
                    && eval('!$s.client.phone' + $s.phone_idx + '_do_not_call')
                ))
            && $s.client.call_number
            );
    };
    
    var getPhoneInfos = function(idx) {
        
        return {
            status: eval('$s.client.status_phone_' + idx),
            number: eval('$s.client.phone' + idx),
            valid: eval('$s.client.phone' + idx + '_valid'),
            invalid: eval('$s.client.phone' + idx + '_invalid'),
            do_not_call: eval('$s.client.phone' + idx + '_do_not_call'),
            long_distance: eval('$s.client.phone' + idx + '_long_distance'),
            ext: eval('$s.client.phone' + idx + '_ext')
        };
    };
    
    $s.setPhoneStatus = function(idx, type, read_only) {
        
        idx = parseInt(idx);
        read_only = read_only === undefined ? true : read_only;
        var p = getPhoneInfos(idx);
        
        if(type === undefined) {
            
            var valid_callback = function() {
                if(idx === $s.phone_idx) {
                    $s.client.call_number_is_valid = false;
                }
                eval('$s.client.phone' + idx + '_valid = false;');
                eval('$s.client.phone' + idx + '_invalid = false;');
                eval('$s.client.phone' + idx + '_do_not_call = false;');
            };
            
            /*if($s.status === 'invalid' && idx === $s.phone_idx) {
                $s.setStatus('', false, read_only, function() {
                    $s.client.call_number_is_valid = false;
                    valid_callback();
                });
            }
            else {
                valid_callback();
            }*/
            valid_callback();
        }
        else if(type === 'valid') {
            
            var valid_callback = function() {
                if(idx === $s.phone_idx) {
                    $s.client.call_number_is_valid = true;
                }
                eval('$s.client.phone' + idx + '_valid = true;');
                eval('$s.client.phone' + idx + '_invalid = false;');
                eval('$s.client.phone' + idx + '_do_not_call = false;');
            };
            
            /*if($s.status === 'invalid' && idx === $s.phone_idx) {
                $s.setStatus('', false, read_only, function() {
                    $s.client.call_number_is_valid = true;
                    valid_callback();
                });
            }
            else {
                valid_callback();
            }*/
            valid_callback();
        }
        else if(type === 'invalid') {
            
            var invalid_callback = function() {
                if(idx === $s.phone_idx) {
                    $s.client.call_number_is_valid = false;
                }
                eval('$s.client.phone' + idx + '_valid = false;');
                eval('$s.client.phone' + idx + '_invalid = true;');
                eval('$s.client.phone' + idx + '_do_not_call = false;');
            };
            
            /*if(idx === $s.phone_idx) {
                $s.setStatus('invalid', false, read_only, function() {
                    $s.client.call_number_is_valid = false;
                    invalid_callback();
                });
            }
            else {
                invalid_callback();
            }*/
            invalid_callback();
        }
        else if(type === 'do_not_call') {
            
            var do_not_call_callback = function() {
                if(idx === $s.phone_idx) {
                    $s.client.call_number_is_valid = false;
                }
                eval('$s.client.phone' + idx + '_valid = false;');
                eval('$s.client.phone' + idx + '_invalid = false;');
                eval('$s.client.phone' + idx + '_do_not_call = true;');
            };
            
            /*if($s.status === 'invalid' && idx === $s.phone_idx) {
                $s.setStatus('', false, read_only, function() {
                    $s.client.call_number_is_valid = false;
                    do_not_call_callback();
                });
            }
            else {
                do_not_call_callback();
            }*/
            do_not_call_callback();
        }
        
        $s.checkIfReadyForNext();
        $s.save($s.client);
    };
    
    $s.phoneHasNoStatus = function(idx) {
        
        return (
            !eval('$s.client.phone' + idx + '_valid')
            && !eval('$s.client.phone' + idx + '_invalid')
            && !eval('$s.client.phone' + idx + '_do_not_call')
        );
    };
    
    $s.updatePhoneTime = function(idx) {
        
        if(idx === undefined) {
            eval('$s.client.phone' + $s.phone_idx + '_time_end = $rs.getNowDateTime();');
        }
        else if($s.phone_idx !== idx) {
            eval('$s.client.phone' + $s.phone_idx + '_time_end = $rs.getNowDateTime();');
            eval('$s.client.phone' + idx + '_time_start = $rs.getNowDateTime();');
        }
    };
    
    $s.getNumber = function(idx) {

        var now_moment = moment();
        $s.updatePhoneTime(idx);
        
        if(!$s.client.phone_sessions) {
            $s.client.phone_sessions = {};
        }
        
        if($s.locked && $s.client.selected_seller) {
            $s.selectSeller($s.client.selected_seller);
        }
        
        $s.phone_idx = idx;
        $s.locked = false;
        
        $s.client.is_long_distance = false;
        $s.client.call_number = '';
        $s.client.call_number_ext = '';
        $s.client.call_number_type = '';
        $s.client.call_number_is_valid = '';
        
        var status_phone = eval('$s.client.status_phone_' + idx);
        var phone = eval('$s.client.phone' + idx);
        
        $s.client.call_number = $s.formatPhoneNumber(phone);
        $s.client.call_number_ext = eval('$s.client.phone' + idx + '_ext');
        $s.client.is_long_distance = eval('$s.client.phone' + idx + '_long_distance');
        $s.client.call_number_is_valid = eval('$s.client.phone' + idx + '_valid');
        
        if(eval('$s.client.phone' + idx + '_valid')) {
            $s.client.call_number_type = 'valid';
        }
        else if(eval('$s.client.phone' + idx + '_invalid')) {
            $s.client.call_number_type = 'invalid';
        }
        else if(eval('$s.client.phone' + idx + '_do_not_call')) {
            $s.client.call_number_type = 'do_not_call';
        }
        else {
            $s.client.call_number_type = '';
        }
        
        $s.status = status_phone;
        $s.setPhoneStatus(idx, $s.client.call_number_type);
        
        $s.checkIfReadyForNext();

        if(!$s.client.selected_seller) {
            $s.getAvailableSlots();
        }
        
        if($s.client.phone_sessions[$s.client.last_phone_idx]) {
            $s.client.phone_sessions[$s.client.last_phone_idx].value += -$s.client.phone_sessions[$s.client.last_phone_idx].start.diff(now_moment, 'seconds', true);
            $s.client.phone_sessions[$s.client.last_phone_idx].start = now_moment;
        }
        if($s.client.phone_sessions[idx]) {
            $s.client.phone_sessions[idx].value += -$s.client.phone_sessions[idx].start.diff(now_moment, 'seconds', true);
            $s.client.phone_sessions[idx].start = now_moment;
        }
        else {
            
            $s.client.phone_sessions[idx] = {
                start: now_moment,
                value: 0
            };
        }
        
        $s.client.last_phone_idx = idx;
        
        // Automatically call the client
        var clientName = $s.client.first_name + ' ' + $s.client.last_name;
        if($s.client.gender === 'M') {
            clientName = $rs.t('clients-sidebar-male') + ' ' + clientName;
        }
        else if($s.client.gender === 'F') {
            clientName = $rs.t('clients-sidebar-female') + ' ' + clientName;
        } 
        
        if($s.client.twilio_settings_id !== null) {
            var twilioCallNumber = phone.replace(/[^0-9]/gi, '');
            $rs.twilio.call(twilioCallNumber, clientName, $s.client.cal_event_id, $s.client.client_action_id, $s.client.allow_custom_number);
        }
    };

    $s.formatPhoneNumber = function(str) {
        
        if(!str) {return str;}
        
        str = str.replace(/(\d{3})(\d{3})(\d{4})/, "($1) $2-$3");
        return str;
    };
    
    $s.phoneIsInvalid = function(phone_number) {
        return (phone_number === null
            || phone_number === undefined
            || phone_number.trim() === ''
            || phone_number.length < 7);
    };
    
    $s.getPhoneFromIdx = function(idx) {
        return eval('$s.client.phone' + idx);
    };
    
    $s.cleanNumber = function(number) {
        return (number || '').replace(/\D/g,'');
    };
    
    $s.pushCall = function(phone_number, status, phone_idx, latest_status) {
        
        if(
        status === 'rdv'
        || (
            phone_number !== null
            && phone_number.trim() !== ''
            && status !== undefined
            && status !== null
        )) {
            
            var call = {
                client_id: $s.client.client_id,
                cal_event_id: $s.client.cal_event_id,
                dealer_storename: $s.client.dealer_name,
                NumeroReferenceActivite: $s.client.NumeroReferenceActivite,
                client_action_id: $s.client.client_action_id,
                list_id: $s.client.cal_event_list_id || $s.client.list_id || $routeParams.list_id,
                agent_id: $rs.user_infos.id,
                phone_number: phone_number,
                created_at: moment().format('YYYY-MM-DD HH:mm:ss'),
                status: status,
                cal_event_id: $s.client.event_id,
                phone_idx: phone_idx,
                is_deleted: 0,
                in_session: true
            };
            
            var latest = _.max(_.where($s.client.calls, {phone_idx: phone_idx, in_session: true}), function(o) {return moment(o.created_at)._d.getTime();});
            
            if(!$.isEmptyObject(latest)) {
                
                latest.is_deleted = status === '' ? 1 : 0;
                latest.status = call.status;
                call = latest;
            }
            
            if(status === '' && call.is_deleted !== 1) {
                return;
            }
            
            if(status === 'ar') {
                call.postpone_date = $s.client.postpone_date;
            }
            else if(status === 'rdv') {
                call.rdv_date = $s.client.selectedSlot.date + ' ' + $s.client.selectedSlot.hour.replace('_', ':') + ':00';
                $s.client.last_rdv_phone_idx = phone_idx;
            }
            
            if(status !== 'rdv' && status !== 'invalid' && status !== 'ar') {
                angular.forEach($s.client.calls, function(v, k) {
                   if(v.status === 'rdv') {
                       $s.client.calls[k].rdv_is_deleted = true;
                       $s.resetSelectedSlot();
                   } 
                });
            }
            
            if($s.client.last_rdv_phone_idx === phone_idx && status === 'invalid') {return;}
            
            if(status === 'cancelled') {
                var tmp = _.where($s.client.calls, {status: 'rdv'});
                if(tmp.length > 0) {
                    call.phone_idx = parseInt(tmp[tmp.length - 1].phone_idx);
                }
            }
            
            $rs.isLoading = true;
            $http.post('/call.php', {
                action: 'clients/save-history',
                call: call,
                client: $s.client
            }).success(function(data, status, headers, config) {

                if(data.success) {
                    
                    if(data.result.cchid) {
                        call.cchid = data.result.cchid;
                        $s.client.calls.push(call);
                    }
                    
                    if(call.status === 'rdv' && data.result.client_rdv_id) {
                        $s.client.last_rdv_id = data.result.client_rdv_id;
                    }
                    
                    $rs.isLoading = false;
                }
            });
        }
    };

    $s.addMemo = function() {
        
        var memoText = this.memoText;
        
        if(memoText === undefined
        || memoText === null
        || memoText.trim() === '') {
        
            memoText = $('#clientDetails .memo input:visible').val().trim();
            if(memoText === null || memoText === '') {
                return;
            }
        }
        
        $s.client.memos.push({
            memo: memoText,
            created_at: moment().format('YYYY-MM-DD HH:mm:ss'),
            agent_id: $rs.user_infos.id,
            cal_event_id: $s.client.cal_event_id,
            dealer_storename: $s.client. dealer_name,
            NumeroReferenceActivite: $s.client.NumeroReferenceActivite,
            is_new: true,
            in_session: true
        });
        this.memoText = '';
        $('#clientDetails .memo input:visible').val('');
        
        $s.update();
    };
    
    $s.setOutboundMeeting = function(date, hour) {
        
        date = moment(date).format('YYYY-MM-DD');
        hour = moment(hour).format('HH_mm');
        
        $s.selectSlot(date, hour, true);
        $('#meeting_outbound').modal('hide');
    };
    
    $s.loadLogs = function(client) {
        
        $rs.isLoading = true;
        $http.post('/call.php', {
            action: 'clients/load-logs',
            client_action_id: client.client_action_id
        }).success(function(data, status, headers, config) {

            if(data.success) {
                
                $s.logs = data.result.logs;
                
                function toLogActions(logs, log) {
                    
                    var actions = [];
                    
                    actions.pushHarder = function (data) {
                        
                        if(this.indexOf(data) === -1) {
                        
                            return Array.prototype.push.call(this, data);
                        }
                        
                        return;
                    };
                    
                    function phoneType(idx) {
                        if(idx === '1') {return 'maison';}
                        else if(idx === '2') {return 'bureau';}
                        else if(idx === '3') {return 'cellulaire';}
                    };
                    
                    function nn(v, andZero) {
                        return (v !== undefined 
                            && v !== null 
                            && v !== '' 
                            && (
                                !andZero
                                || (
                                    andZero
                                    && v !== 0
                                    && v !== '0'
                                )
                            ));
                    };
                    
                    if(log.log_type === 'SAVE_CLIENT') {
                        angular.forEach(logs, function(v, k) {
                            if(k === 'postpone_date' && nn(v, true)) {
                                actions.pushHarder($rs.t('log-ar-date', {date: $rs.toCalendar(v)}));
                            }
                            if(k === 'comment' && nn(v, true)) {
                                actions.pushHarder($rs.t('log-add-comment', {':comment': v}));
                            }
                            if(k === 'completed_by' && nn(v, true)) {
                                actions.pushHarder($rs.t('log-completed-client'));
                            }
                            if(k === 'phone1_valid' && nn(v, true) && v === true) {
                                actions.pushHarder($rs.t('log-change-home-phone-valid'));
                            }
                            if(k === 'phone1_invalid' && nn(v, true) && v === true) {
                                actions.pushHarder($rs.t('log-change-home-phone-invalid'));
                            }
                            if(k === 'phone1_do_not_call' && nn(v, true) && v === true) {
                                actions.pushHarder($rs.t('log-change-home-phone-dnc'));
                            }
                            if(k === 'phone2_valid' && nn(v, true) && v === true) {
                                actions.pushHarder($rs.t('log-change-office-phone-valid'));
                            }
                            if(k === 'phone2_invalid' && nn(v, true) && v === true) {
                                actions.pushHarder($rs.t('log-change-office-phone-invalid'));
                            }
                            if(k === 'phone2_do_not_call' && nn(v, true) && v === true) {
                                actions.pushHarder($rs.t('log-change-office-phone-dnc'));
                            }
                            if(k === 'phone3_valid' && nn(v, true) && v === true) {
                                actions.pushHarder($rs.t('log-change-mobile-phone-valid'));
                            }
                            if(k === 'phone3_invalid' && nn(v, true) && v === true) {
                                actions.pushHarder($rs.t('log-change-mobile-phone-invalid'));
                            }
                            if(k === 'phone3_do_not_call' && nn(v, true) && v === true) {
                                actions.pushHarder($rs.t('log-change-mobile-phone-dnc'));
                            }
                            if(k === 'postpone_evening' && v === 1) {
                                actions.pushHarder($rs.t('log-change-postpone-evening-valid'));
                            }
                            if(k === 'postpone_evening' && v === 0) {
                                actions.pushHarder($rs.t('log-change-postpone-evening-invalid'));
                            }
                            if(k === 'PossessionVehicule') { 
                                var yesNo = ((v === 0) ? 'no' : 'yes');
                                actions.pushHarder($rs.t('log-change-possesion-vehicule', {':yesNo': yesNo}));
                            }
                            if(k === 'SatisfaitduVehicule') {
                                var yesNo = ((v === 0) ? 'no' : 'yes');
                                actions.pushHarder($rs.t('log-change-satisfait-vehicule', {':yesNo': yesNo}));
                            }
                             if(k === 'PreferancesChange') { 
                             
                                actions.pushHarder($rs.t('log-change-preferences-communication', {':changeTo': v}));
                            }
                            if(k === 'KilometrageActuelVehicule') {
                                actions.pushHarder($rs.t('log-change-kilometrage-vehicule', {':kilometrage' : v}));
                            }
                            if(k === 'FutureVehicule') {
                                actions.pushHarder($rs.t('log-change-future-vehicule', {':futur' : v}));
                            }
                            if(k === 'VehiculeRemplacePar') {
                                actions.pushHarder($rs.t('log-change-vehicule-remplace-par', {':remplacePar' : v}));
                            }
                            if(k === 'client_address') {
                                actions.pushHarder($rs.t('log-change-client-address', {':address' : v}));
                            }
                            if(k === 'client_city') {
                                actions.pushHarder($rs.t('log-change-client-city', {':city' : v}));
                            }
                            if(k === 'client_province') {
                                actions.pushHarder($rs.t('log-change-client-province', {':province' : v}));
                            }
                            if(k === 'client_zip') {
                                actions.pushHarder($rs.t('log-change-client-zip', {':zip' : v}));
                            }
                            if(k === 'client_phone1') {
                                actions.pushHarder($rs.t('log-change-client-phone-maison', {':phoneMaison' : v}));
                            }
                            if(k === 'client_phone2') {
                                actions.pushHarder($rs.t('log-change-client-phone-bureau', {':phoneBureau' : v}));
                            }
                            if(k === 'client_phone2_ext') {
                                actions.pushHarder($rs.t('log-change-client-phone-bureau-ext', {':extension' : v}));
                            }
                            if(k === 'client_phone3') {
                                actions.pushHarder($rs.t('log-change-client-phone-cell', {':phoneCell' : v}));
                            }
                            if(k === 'client_language') {
                                var language = ((v === 'FR') ? 'français' : 'anglais');
                                actions.pushHarder($rs.t('log-change-client-language', {':language' : language}));
                            }
                            if(k === 'Genre') {
                                var genre = ((v === 'M') ? 'M.' : 'Mme.');
                                actions.pushHarder($rs.t('log-change-client-genre', {':genre' : genre}));
                            }
                        });
                    }
                    else if(log.log_type === 'ADD_STATUS') {
                        var status = $rs.toStatusName(log.modifications);
                        var phoneType = phoneType(log.phone_idx);
                        var phoneNumber = log.phone_number;
                        actions.pushHarder($rs.t('log-change-logtype-add-status', {':status' : status, ':phoneType': phoneType, ':phoneNumber': phoneNumber}));
                    }
                    else if(log.log_type === 'UPDATE_STATUS') {
                        var status = $rs.toStatusName(log.status);
                        var phoneType = phoneType(log.phone_idx);
                        var phoneNumber = log.phone_number;
                        actions.pushHarder($rs.t('log-change-logtype-update-status', {':status' : status, ':phoneType': phoneType, ':phoneNumber': phoneNumber}));
                    }
                    else if(log.log_type === 'DELETE_STATUS') {
                        var status = $rs.toStatusName(log.status);
                        var phoneType = phoneType(log.phone_idx);
                        var phoneNumber = log.phone_number;
                        actions.pushHarder($rs.t('log-change-logtype-delete-status', {':status' : status, ':phoneType': phoneType, ':phoneNumber': phoneNumber}));
                    }
                    else if(log.log_type === 'SENT_TO_DEALER') {
                        //var status = $rs.toStatusName(log.modifications)
                        var date = log.modifications;
                        actions.pushHarder($rs.t('log-change-logtype-sent-to-dealer', {':status' : date}));
                    }
                    else if(log.log_type === 'CANCEL_MEETING') {
                        actions.pushHarder($rs.t('log-change-logtype-cancel-meeting', {':date' : log.rdv_date}));
                    }
                    else if(log.log_type === 'CONFIRM_MEETING') {
                        actions.pushHarder($rs.t('log-change-logtype-confirm-meeting', {':date' : log.rdv_date}));
                    }
                    else if(log.log_type === 'UPDATE_MEETING') {
                        try {
                            var modifications = JSON.parse(logs);
                            actions.pushHarder($rs.t('log-change-logtype-update-meeting', {':original' : modifications.original, ':new' : modifications.new}));
                        }
                        catch(e) {
                            
                        }
                    }
                    
                    return actions;
                };
                
                angular.forEach($s.logs, function(v, k) {
                    
                    if(['SAVE_CLIENT'].indexOf($s.logs[k].log_type) !== -1) {
                        $s.logs[k].modifications = JSON.parse($s.logs[k].modifications);
                    }
                    
                    $s.logs[k].modifications = toLogActions($s.logs[k].modifications, $s.logs[k]);
                    if($s.logs[k].modifications.length === 0) {
                        $s.logs[k].empty = true;
                    }
                });
                
                $rs.isLoading = false;
            }
        });
    };
    
    $s.postpone = function(client) {
        
        var date = moment(client.clip_date).format('YYYY-MM-DD');
        date += ' ' + moment(client.clip_hour).format('HH:mm') + ':00';

        $rs.isLoading = true;
        $http.post('/call.php', {
            action: 'clients/postpone',
            client: client,
            phone_idx: $s.phone_idx,
            is_viewing_client: $s.is_viewing_client,
            date: date
        }).success(function(data, status, headers, config) {

            if(data.success) {

                $('#postpone').modal('hide');
                $s.clearPostpone = false;
                $rs.isLoading = false;
                $s.client.postpone_date = date;
                
                $s.setStatus('ar', false);
                
                $s.checkIfReadyForNext();
                $s.update();
            }
        });
    };
    
    $s.datePast = function(date) {
        
        var d1 = new Date(date);
        var d2 = new Date();
        
        return d1 <= d2;
    };

    $s.update = function(obj) {
        
        $s.cleanErrors();
        $s.has_update = true;
        $s.is_saved = false;
    };

    $s.save = function(client, callback, showLoading) {
        
        showLoading = showLoading === undefined ? true : showLoading;
        
        if(client.telephone_preference_key) {
            client.telephone_preference = eval('client.phone' + client.telephone_preference_key);
        }
        else {
            client.telephone_preference = '';
        }
        
        if($s.client.going_next === undefined) {
            $s.client.going_next = false;
        }
        
        if(!$.isEmptyObject($s.meeting_options)
        && !$.isEmptyObject($s.client.selectedSlot)) {
    
            $s.client.selectedSlot.options = $s.meeting_options;
        }
        
        $s.updatePhoneTime();
        
        var saveCallback = function(_client) {
            
            if(showLoading) {
                $rs.isLoading = true;
            }
            
            var client_save = angular.copy(_client, {});
            
            if(client_save.last_phone_idx && client_save.phone_sessions[client_save.last_phone_idx]) {
                client_save.phone_sessions[client_save.last_phone_idx].value += -client_save.phone_sessions[client_save.last_phone_idx].start.diff(moment(), 'seconds', true);
            }
            
            $http.post('/call.php', {
                action: 'clients/save',
                client: client_save,
                is_viewing_client: $s.is_viewing_client
            }).success(function(data, status, headers, config) {
    
                if(data.success) {
                    angular.forEach(_client.memos, function(value, key) {
                        value.is_new = false;
                    });
                    
                    if(typeof callback === 'function') {
                        callback();
                    }
                    
                    $s.has_update = false;
                    $s.is_saved = true;
                    
                    if(showLoading) {
                        $rs.isLoading = false;
                    }
                }
            });
        };
        
        if(client.removed_from_validation == 1) {
            
            $rs.isLoading = false;
            bootbox.dialog({
                title: $rs.t('reactive-client?'),
                message: $rs.t('reactive-client-file'),
                buttons: {
                    no: {
                        label: $rs.t('no'),
                        callback: function() {
                            $rs.isLoading = true;
                            $s.$apply(function() {
                                saveCallback(client);
                            });
                        }
                    },
                    yes: {
                        label: $rs.t('yes'),
                        callback: function() {
                            $rs.isLoading = true;
                            $s.$apply(function() {
                                client.force_removed_from_validation = true;
                                client.removed_from_validation = 0;
                                saveCallback(client);
                            });
                        }
                    }
                }
            });
        }
        else {
            
            saveCallback(client);
        }
        
//        $('.frames iframe').each(function(){
//            console.log(this.contentWindow.connector)
//        })
    };
    
    $s.togglePreference = function(idx) {
        if($s.client.telephone_preference_key == idx) {
            $s.client.telephone_preference_key = '';
        }
    };
    
    $s.toggleCarOwnsIt = function(val) {
        if($s.client.car_owns_it == val && $s.client.car_owns_it !== '') {
            $s.client.car_owns_it = '';
        }
    };
    
    $s.toggleCarIsSatisfied = function(val) {
        if($s.client.car_is_satisfied == val) {
            $s.client.car_is_satisfied = '';
        }
    };
    
    $s.selectSlot = function(date, hour, force, options, e, forSeller) {
        
        if(e && $(e.target).parents('tr:eq(0)').hasClass('locked')
        && !$(e.target).parents('tr:eq(0)').hasClass('selected')) {return;}
        
        var is_same = $s.client.selectedSlot !== undefined
            && $s.client.selectedSlot.date === date
            && $s.client.selectedSlot.hour === hour;
        
        if($s.locked || $s.status === 'invalid') {return;}
        
        force = force === undefined ? false : force;
        
        var set_slot_callback = function() {
            
            if(!force) {

                if($s.meeting_options.date === undefined) {
                    
                    $s.meeting_options.date = date;
                    $s.meeting_options.hour = hour;
                    $s.meeting_options.must_confirm = '1';
                    $s.meeting_options.telephone_preference_other = '';

                    var choice = undefined;

                    if($s.client.telephone_preference_key !== undefined && eval('$s.client.phone' + $s.client.telephone_preference_key)) {

                        choice = 'phone' + $s.client.telephone_preference_key;
                    }
                    else {
                        choice = 'phone' + $s.phone_idx;
                        $s.client.telephone_preference_key = $s.phone_idx;
                    }
                    $s.meeting_options.telephone_preference_choice = choice;
                }
            }
        };
        
        var callback = function(date, hour) {
            
            if(is_same) {

                $s.setStatus('', undefined, false, function() {
                    $s.resetSelectedSlot();
                    set_slot_callback();
                });
            }
            else if(force || $s.hasSlotLeft(date, hour, forSeller)) {
                
                if($s.client.selected_seller) {
                    $s.client.dealer_salesrep_id = $s.client.selected_seller.dealer_salesrep_id;
                }
                
                $s.setStatus('rdv', false, false, function() {
                    if($s.client.selectedSlot === undefined) {
                        $s.client.selectedSlot = {};
                    }

                    $s.client.selectedSlot.date = date;
                    $s.client.selectedSlot.hour = hour;
                    
                    if($s.client.selected_seller) {
                        $s.client.selectedSlot.dealer_salesrep_id = $s.client.selected_seller.dealer_salesrep_id;
                    }

                    if(options !== undefined) {
                        $s.client.selectedSlot.options = options;
                    }
                    
                    set_slot_callback();
                });
            }
        };
        
        var can_overpass_slots = $rs.user_infos.is_supervisor
                                || $rs.user_infos.is_admin;
                        
        var is_past_date = date <= $rs.getTodayDate() && $rs.isHourBelowOrEqualsNow(hour)
        var has_slots_left = $s.hasSlotLeft(date, hour);
        var can_proceed = has_slots_left || can_overpass_slots;
        
        if(is_past_date && can_proceed) {
            
            bootbox.confirm($rs.t('clients-alert-meeting-past'), function(has_confirmed) {
                
                if(has_confirmed) {
                    $s.$apply(function() {
                        callback(date, hour);
                    });
                }
            });
        }
        else if(can_proceed) {
            callback(date, hour);
        }
    };
    
    $s.resetSelectedSlot = function() {
        $s.client.selectedSlot = undefined;
    };
    
    $s.hasSlotLeft = function(date, hour, forSeller) {
        
        if($s.client.id_service_fmt === 6) {
            return true;
        }
        
        if(forSeller && $s.getSellerTotalSlots(date, hour, $s.client.meeting_seller.options.slots, $s.client.meeting_seller.options.buffer) > 0) {
            return true;
        }
        
        if($s.slots[date] !== undefined
        && $s.slots[date][hour] !== undefined) {
            return ($s.slots[date][hour] > 0);
        }
        return true;
    };
    
    $s.hasSlotSelected = function() {
        return $s.client.selectedSlot !== undefined;
    };
    
    $s.isSlotSelected = function(date, hour) {
        
        if($s.client.selectedSlot === undefined) {return false;}
        
        if($s.client.selected_seller && $s.client.selected_seller.dealer_salesrep_id === $s.client.selectedSlot.dealer_salesrep_id) {
            return (date === $s.client.selectedSlot.date
                && hour === $s.client.selectedSlot.hour
                && $s.client.selected_seller.dealer_salesrep_id === $s.client.selectedSlot.dealer_salesrep_id);
        }
        
        return (date === $s.client.selectedSlot.date
                && hour === $s.client.selectedSlot.hour);
    };

    $s.getAvailableSlots = function(force, silent) {

        if($s.client.list_id !== 'auto' && (!$s.slots.length || force === true)) {

            if(!silent) {
                $timeout.cancel(calendarTimeout);
                $rs.isLoading = true;
            }

            calendarTimeout = $timeout(function() {
                $s.getAvailableSlots(force, true);
            }, calendarTimeoutTime);

            $http.post('/call.php', {
                action: 'campaigns/get-available-slots',
                list_id: $s.client.list_id,
                client_action_id: $s.client.client_action_id
            }).success(function(data, status, headers, config) {

                if(data.success) {
                    $s.slots = data.result.slots;
                    $s.slots_buffer = data.result.slots_buffer;
                    $s.no_slots = data.result.no_slots;
                    $s.slots_start_hour = data.result.start_hour;
                    $s.slots_end_hour = data.result.end_hour;
                    $s.slots_hour_slice = data.result.hour_slice;

                    if($s.client.selectedSlot
                    && $s.slots[$s.client.selectedSlot.date]
                    && $s.slots[$s.client.selectedSlot.date][$s.client.selectedSlot.hour]
                    && $s.slots[$s.client.selectedSlot.date][$s.client.selectedSlot.hour] < 1) {
                        $s.slots[$s.client.selectedSlot.date][$s.client.selectedSlot.hour] = 1;
                    }

                    $rs.isLoading = false;
                }
            });
        }
    };
    
    $s.cleanErrors = function() {
        
        var memo_val = $('#clientDetails .memo input:visible').val();
        
        if($s.client.gender) {delete $s.errors['gender'];}
        if($s.client.language) {delete $s.errors['language'];}
        if($s.client.first_name) {delete $s.errors['first_name'];}
        if($s.client.last_name) {delete $s.errors['last_name'];}
        if($s.client.address) {delete $s.errors['address'];}
        if($s.client.city) {delete $s.errors['city'];}
        if($s.client.zipcode) {delete $s.errors['zipcode'];}
        if($s.client.province) {delete $s.errors['province'];}
        if($s.client.car_owns_it) {delete $s.errors['car_owns_it'];}
        if($s.client.car_current_km) {delete $s.errors['car_current_km'];}
        if($s.client.comments) {delete $s.errors['comments'];}
        if($s.client.car_futur) {delete $s.errors['car_futur'];}
        if(memo_val.trim() !== '') {delete $s.errors['memos'];}
        if($s.client.car_is_satisfied) {delete $s.errors['car_is_satisfied'];}
        
        for(i = 1; i <= 3; i++) {
            if(eval('$s.client.status_phone_' + i)
            && (
                eval('$s.client.phone' + i + '_valid')
                || eval('$s.client.phone' + i + '_do_not_call')
                || eval('$s.client.phone' + i + 'phone1_invalid')
            )) {
                delete $s.errors['phone_state'];
            }
        }
    };
    
    $s.pushErrors = function(direction_path) {
        
        $s.errors = {};
        
        var valid_phone_status = false;
        
        var any_phone_status = function(status) {
            return $s.client.status_phone_1 === status
                || $s.client.status_phone_2 === status
                || $s.client.status_phone_3 === status;
        };
        
        if(any_phone_status('rdv') || any_phone_status('mec')) {
            
            if(!$s.client.car_futur) {$s.errors['car_futur'] = true;}
            if(!$s.client.gender) {$s.errors['gender'] = true;}
            if(!$s.client.language) {$s.errors['language'] = true;}
            if(!$s.client.address) {$s.errors['address'] = true;}
            if(!$s.client.city) {$s.errors['city'] = true;}
            if(!$s.client.zipcode) {$s.errors['zipcode'] = true;}
            if(!$s.client.province) {$s.errors['province'] = true;}
            if(!$s.client.car_owns_it) {$s.errors['car_owns_it'] = true;}
            if(!$s.client.car_current_km) {$s.errors['car_current_km'] = true;}
            if(!$s.client.car_is_satisfied) {$s.errors['car_is_satisfied'] = true;}
            
            if($s.client.selectedSlot !== undefined
            && $s.client.selectedSlot.date !== undefined
            && $s.client.selectedSlot.date > $s.client.event_startend) {
                if(!$s.client.comments) {$s.errors['comments'] = true;}
            }
            
            valid_phone_status = true;
        }
        
        if($s.client.car_owns_it === "0"
        && !$rs.isFinalStatus($s.client.status_phone_1)
        && !$rs.isFinalStatus($s.client.status_phone_2)
        && !$rs.isFinalStatus($s.client.status_phone_3)
        && !any_phone_status('ar')) {
    
            $s.errors['car_owns_it_no'] = true;
        }
        
        if(any_phone_status('rdc') || any_phone_status('nr')) {
            
            if(!$s.client.comments) {$s.errors['comments'] = true;}
        }
        
        if(any_phone_status('ar')) {
            
            if($s.client.memos.length === 0
            || _.findWhere($s.client.memos, {in_session: true}) === undefined) {
        
                $s.errors['memos'] = true;
            }
        }
        
        $s.direction_path = direction_path;
        
        if(valid_phone_status) {
            
            for(i = 1; i <= 3; i++) {
                if(eval('!$s.client.phone' + i + '_valid')
                && eval('!$s.client.phone' + i + '_do_not_call')
                && eval('!$s.client.phone' + i + '_invalid')
                ) {
                    $s.errors['phone_state_' + i] = true;
                }
            }
        }
        
        if(!$.isEmptyObject($s.errors)
        && Object.keys($s.errors).length === 1
        && !any_phone_status('pl')
        && $s.errors['car_owns_it_no'] === true) {
            
            bootbox.alert($rs.t('no-more-car-final-status'));
        }
        else if(!$.isEmptyObject($s.errors)) {
            $('#client_errors').modal('show');
        }
    };
    
    $s.next = function(must_save, force) {
        
        if($s.is_viewing_client) {return false;}
        
        $s.cleanErrors();
        
        must_save = must_save === undefined ? true : must_save;
        force = force === undefined ? false : force;
        
        var memoText = $('#clientDetails .memo input:visible').val().trim();
        if(!force && memoText !== null && memoText.length > 0) {
            
            bootbox.confirm($rs.t('clients-alert-memo-not-saved'), function(has_confirmed) {

                if(has_confirmed) {
                    $s.addMemo();
                    $s.next(must_save, force);
                }
            });
            return;
        }
        
        if(!force) {
            $s.pushErrors();
        }
        
        if(($.isEmptyObject($s.errors) && $s.isReadyForNext) || force) {
            
            if(must_save) {
                
                $s.client.going_next = true;
                
                $rs.isLoading = true;
                $s.save($s.client, function() {
                    $s.getClient();
                }, false);
            }
            else {
                $s.getClient();
            }
        }
    };

    $s.getClient = function() {

        $timeout.cancel(calendarTimeout);

        $rs.isLoading = true;
        $http.post('/call.php', {
            action: 'clients/get',
            list_id: $routeParams.list_id,
            event_id: $routeParams.event_id,
            client_action_id: $routeParams.client_action_id,
            from_confirm: $routeParams.confirm ? true : false
        }).success(function(data, status, headers, config) {
            
            if(data.success) {
                
                $s.phone_idx = 0;
                if(data.result.client.length === 0) {
                    $s.goBack(false, false);
                    return;
                }
                
                $s.resetVariables();
                
                $s.call_number = undefined;
                
                if($rs.user_infos.is_agent && $routeParams.client_id === undefined) {
                    $s.locked = true;
                }
                
                $s.memoEvents = _.uniq(data.result.client.memos, function(memo) { return memo.cal_event_id; });
                $s.callEvents = _.uniq(data.result.client.calls, function(call) { return call.cal_event_id; });
                
                $s.twilioCalls = data.result.twilioCalls;
                $s.client = data.result.client;
                $s.stats = data.result.stats;
                $s.next_postpone_date = data.result.next_postpone_date;
                $s.vendors = data.result.vendors;
                $s.vouchers = data.result.vouchers;
                
                $s.loadConfigsByEvent($s.client.cal_event_id);
                
                if($routeParams.client_action_id !== undefined) {
                    $s.getAvailableSlots();
                }
                
                $s.client.phone1 = $s.formatPhoneNumber($s.client.phone1);
                $s.client.phone2 = $s.formatPhoneNumber($s.client.phone2);
                $s.client.phone3 = $s.formatPhoneNumber($s.client.phone3);
                $s.client.telephone_preference = $s.formatPhoneNumber($s.client.telephone_preference);
                
                if($s.client.telephone_preference === $s.client.phone1) {
                   $s.client.telephone_preference_key = 1; 
                }
                else if($s.client.telephone_preference === $s.client.phone2) {
                   $s.client.telephone_preference_key = 2; 
                }
                else if($s.client.telephone_preference === $s.client.phone3) {
                   $s.client.telephone_preference_key = 3; 
                }
                
                var d = new Date();
                d.setHours(d.getHours() + 1);
                d.setMinutes(0);
                $s.client.clip_hour = d;
                $s.client.clip_date = d;
                $s.client.meeting_hour = d;
                $s.client.get_date = data.result.get_date;
                
                if($s.client.meeting_date) {
                    $s.client.meeting_date = moment($s.client.meeting_date)._d;
                }
                
                if($s.client.postpone_date) {
                    var pd = moment($s.client.postpone_date)._d;
                    $s.client.clip_hour = pd;
                    $s.client.clip_date = pd;
                    
                    if(!$s.is_viewing_client) {
                        $s.client.was_postpone_date = angular.copy($s.client.postpone_date, '');
                        $s.client.postpone_date = null;
                    }
                }
                
                $s.checkIfReadyForNext();
                
                $rs.pageTitle = $s.client.dealer_name;
                if ($s.client.id_service_fmt === 1) {
                    $rs.pageSubtitle = $s.client.client_type;
                } else {
                    $rs.pageSubtitle = $s.client.service_name;
                }
                
                if($s.client.selectedSlot) {
                    $s.meeting_options = $s.client.selectedSlot.options;
                }
                else {
                    $s.meeting_options = {
                        must_confirm: '1'
                    };
                }

                $s.maxMeetingDate = moment($s.client.event_startend).add(10, 'days')._d;

                if(!$rs.user_infos.is_agent) {
                    $s.maxMeetingDate = undefined;
                }
                
                $(window).scrollTop(0);
                
                if(!$s.is_viewing_client && $s.client.cal_event_list_id != $routeParams.list_id && $s.client.cal_event_id == $routeParams.event_id) {
                    $s.from_another_list = true;
                }
                if(!$s.is_viewing_client && $s.client.cal_event_id != $routeParams.event_id) {
                    $s.from_another_event = true;
                }
                
                if($s.client.car_seller_id !== null) {
                    $s.client.selected_seller = _.where($s.client.sellers, {dealer_salesrep_id: $s.client.car_seller_id})[0];
                    
                    if($s.is_viewing_client) {
                        $s.selectSeller($s.client.selected_seller);
                    }
                }

                // Ne devrait pas être lancé lors de l'obtention du client
                // car cela fait afficher le calendrier et un agent peut
                // affecter un rendez-vous sans numéro ce qui cause un
                // problème dans la systématique :
                //$s.getAvailableSlots(true);
                
                $rs.isLoading = false;
                setTimeout(function() {
                    $s.$apply();
                }, 100);
                
                $('#clientDetails .memo input').val('');
                
                // Update Twilio token
                $rs.twilio.updateToken($s.client.cal_event_id);
                
                // Update phone mask
                $('input[type=phone]').mask($s.client.phone_mask);
                
                console.log(data.result.client);

                 if($s.client.id_mode_communication != null){

              if($s.client.id_mode_communication == 4 || $s.client.id_mode_communication == 5){
                        $s.selectedPreferance = $s.client.id_mode_communication;
                 }else{

                    if($s.client.phone_type_pref == 'phone1'){
                       $s.selectedPreferance = 1;
                    }

                    if($s.client.phone_type_pref == 'phone2'){
                      $s.selectedPreferance = 2;
                    }

                    if($s.client.phone_type_pref == 'phone3'){
                     $s.selectedPreferance = 3;
                    }
                    if($s.client.phone_type_pref == 'other' || $s.client.phone_type_pref == null){
                      $s.selectedPreferance = 6;
                    }
                   
                 }
             }else{

                 $s.selectedPreferance = 6;

             }
              $s.isShown = $s.client.organization_id;
            }
            else {
                
                $rs.isLoading = false;
                
                if(data.result === 'NO_CLIENT_FOUND') {
                    $s.goBack(false, true);
                }
                else {
                    bootbox.alert($rs.t('error-occured:') + data.result);
                    $s.goBack(false, false);
                }
                
                return;
            }
        });
    };
    $s.getClient();
    
    $s.updateAffix = function() {
        
        function adjust_sidebar() {
            sidebar.css('width', $('#clientNavigation .left').width() - 1 + 'px');
        }
        
        $s.nav_is_affixed = false;
        var nav = $('#clientNavigation');
        var sidebar = $('#clientInfos');
        
        if(nav.length === 0) {return;}
        
        nav.affix({
            offset: {
                top: nav.offset().top
            }
        });
        nav.on('affix.bs.affix', function () {
            $s.nav_is_affixed = true;
            $s.$apply();
            adjust_sidebar();
        });
        nav.on('affixed-top.bs.affix', function () {
            $s.nav_is_affixed = false;
            $s.$apply();
            sidebar.css('width', '');
        });
        
        $(window).unbind('resize.clients').bind('resize.clients', function() {
            adjust_sidebar();
        });
    };
    
    $s.$on('$viewContentLoaded', function() {
        setTimeout(function() {
            
            var sec_pos = [];
            sections = $('#clientDetails .section');
            sections.each(function() {
                sec_pos.push($(this).offset().top);
            });
            
            var highest = 0;
            var $main = $('#main');
            $(window).scroll(function() {
                
                var y = $(this).scrollTop() + 152 + 18;
                for(k in sec_pos) {
                    if(y >= sec_pos[k]) {
                        if($s.section !== k) {
                            highest = parseInt(k) + 1;
                        }
                    }
                    else if(y <= sec_pos[0]) {
                        if($s.section !== 1) {
                            highest = 1;
                        }
                    }
                }
                
                if((window.innerHeight + window.scrollY) >= ($main.outerHeight() - 15)) {
                    highest = sections.length;
                }
                
                if(highest !== $s.section) {
                    $s.$apply(function() {
                        $s.section = highest;
                    });
                }
            });
            
            $('#clientInfos [title]').tooltip({
                placement: 'top',
                container: 'body'
            });
            
            $('#clientNavSections [title]').tooltip({
                placement: 'bottom',
                container: 'body'
            });
            
            $s.updateAffix();
        }, 1000);
    });
  
    $s.getSellerTotalSlots = function(meeting_date, hour, slots, buffer) {
        
        var _buffer = 0;
        var client_normal_date = moment(meeting_date).format('YYYY-MM-DD');
        
        if(buffer[client_normal_date] && buffer[client_normal_date][hour]) {
            _buffer = buffer[client_normal_date][hour];
        }
        
        if(slots && slots[$s.getSellerDate(meeting_date)]) {
            return slots[$s.getSellerDate(meeting_date)][hour] - _buffer;
        }
        
        return 0;
    };
    
    $s.isSellerHourLocked = function(client, hour) {
        
        var client_normal_date = moment(client.meeting_date).format('YYYY-MM-DD');
        
        return $s.getSellerTotalSlots(client.meeting_date, hour, client.meeting_seller.options.slots, client.meeting_seller.options.buffer) <= 0//client.meeting_seller.options.slots[$s.getSellerDate(client.meeting_date)][hour] === 0
        || client_normal_date < $s.getTodayDate()
        || (client_normal_date === $s.getTodayDate() && $rs.isHourBelowOrEqualsNow(hour))
        || $rs.isInHoliday((client_normal_date), hour, client.meeting_seller.options.unavailabilities);
    };
    
    $s.selectSeller = function(seller, silent) {
        
        if(seller !== null && seller !== undefined) {

            if(!silent) {
                $timeout.cancel(calendarTimeout);
                $rs.isLoading = true;
            }

            calendarTimeout = $timeout(function() {
                $s.selectSeller(seller, true);
            }, calendarTimeoutTime);

            $http.post('/call.php', {
                action: 'campaigns/get-schedule-for-seller',
                campaign_id: $s.client.cal_event_id,
                seller: seller
            }).success(function(data, status, headers, config) {

                $s.slots = data.result.slots;
                $s.slots_buffer = data.result.buffer;
                $s.client.selected_seller_id = seller.dealer_salesrep_id;
                $s.client.meeting_seller = {
                    infos: seller,
                    options: data.result
                };
                
                $rs.isLoading = false;
            });
        }
    };
    
    $s.getSellerDate = function(date) {
        
        if(!$s.client.meeting_seller) {return;}
        
        var start_date = moment(Object.keys($s.client.meeting_seller.options.slots)[0]);
        var day_range = moment(date).diff(start_date, 'days');
        var range = Math.floor(day_range / 14);
        var date_range = moment(date).add(-(range * 2), 'week');
        
        return moment(date_range).format('YYYY-MM-DD');
    };
    
    $rs.printClient = function() {
        window.print();
    };
}]).filter('filterByMemos', function() {
    return function(memos, cal_event_id, NumeroReferenceActivite, $s) {
        
        var result = [];
        
        angular.forEach(memos, function(memo, key) {
            
            if((
                memo.cal_event_id === cal_event_id
                && memo.NumeroReferenceActivite === NumeroReferenceActivite
            )
            || $s.seeAllMemoTypes) {
                result.push(memo);
            }
        });
        
        return result;
    };
}).filter('filterByCalls', function() {
    return function(calls, cal_event_id, NumeroReferenceActivite, $s) {
        
        var result = [];
        
        angular.forEach(calls, function(call, key) {
            
            if(call.is_deleted == "0"
            && (
                (
                    call.cal_event_id === cal_event_id
                    && call.NumeroReferenceActivite === NumeroReferenceActivite
                )
                || $s.seeAllCallTypes
            )) {
                result.push(call);
            }
        });
        
        return result;
    };
});;

clientsControllers.config(function(hotkeysProvider) {
    
    hotkeysProvider.template = '<div class="cfp-hotkeys-container fade" ng-class="{in: helpVisible}"><div class="cfp-hotkeys">' +
    '<h4 class="cfp-hotkeys-title">{{t(\'sc-title\')}}</h4>' +
    '<table><tbody>' +
      '<tr ng-repeat="hotkey in hotkeys | filter:{ description: \'!$$undefined$$\' }" class="shortcut_panel_{{$index}}">' +
        '<td class="cfp-hotkeys-keys">' +
          '<span ng-repeat="key in hotkey.format() track by $index" class="cfp-hotkeys-key">{{ key }}</span>' +
        '</td>' +
        '<td class="cfp-hotkeys-text">{{ hotkey.description }}</td>' +
      '</tr>' +
    '</tbody></table>' +
    '<div class="cfp-hotkeys-close" ng-click="hotkeys.toggleCheatSheet()">×</div>' +
  '</div></div>';
});