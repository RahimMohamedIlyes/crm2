var manageCampaignsScheduleControllers = angular.module('ManageCampaignsScheduleControllers', ['frapontillo.bootstrap-switch']);

manageCampaignsScheduleControllers.controller('ManageCampaignsScheduleViewController', ['$scope', '$http', '$routeParams', '$rootScope', function($scope, $http, $routeParams, $rootScope) {
    
    var old_slots = [];
    
    $('#schedule_options .dropdown-menu').click(function(event) {
        event.stopPropagation();
    });
    
    $scope.dp = {
        format: 'yyyy-MM-dd',
        options: {
            format_year: 'yy',
            starting_day: 1
        },
        is_opened: false
    };
    
    $scope.openDatePicker = function($event, idx) {
        $event.preventDefault();
        $event.stopPropagation();
        
        eval('$scope.dp.is_opened_' + idx + ' = !$scope.dp.is_opened_' + idx + ';');
    };
    
    $scope.resetVariables = function() {
        $scope.dpOpened = false;
        $scope.updated = false;
        $scope.holidays = {};
        $scope.holiday_edit = {
            date_start: moment().format('YYYY-MM-DD'),
            date_end: moment().format('YYYY-MM-DD')
        };
        $scope.has_saved = false;
        $scope.h_idx = -1;
        $scope.v_idx = -1;
        $scope.applyToColumnDate = -1;
        $scope.applyToRowHour = -1;
        $scope.applyToColumnNumber = 0;
        $scope.applyToRowNumber = 0;
        $scope.applyToAllNumber = 0;
        $scope.start_hour = 9;
        $scope.end_hour = 21;
        $scope.hour_slice = 2;
        $scope.slot_buffer = 3;
        $scope.is_automated = undefined;
        $scope.current_seller = undefined;
        $scope.selected_seller = undefined;
        $scope.slots = [];
        $scope.old_start_hour = $scope.start_hour;
        $scope.old_end_hour = $scope.end_hour;
        $scope.old_hour_slice = $scope.hour_slice;
        $scope.old_slot_buffer = $scope.slot_buffer;
        $scope.hightlight_all = false;
        $scope.highlight_holiday = false;
    };
    $scope.resetVariables();
    
    var now = moment().format('YYYY-MM-DD');
    $scope.editHoliday = function(holiday) {
        
        if(holiday === null) {
            
            var hours = {};
            for(var i = 0; i < 48; i++) {
                var hour = Math.floor(i / 2);
                var min = (i % 2) === 0 ? '00' : '30';
                hour = hour < 10 ? '0' + hour : hour;
                hours[hour + '_' + min] = true;
            }
            
            holiday = {
                in_creation: true,
                is_deleted: 0,
                date_start: now,
                date_end: now,
                hours: hours
            };
        }
        
        $scope.holiday_edit = angular.copy(holiday, {});
        $('#edit_holidays').modal('show');
    };
    
    $scope.removeHoliday = function(holiday) {
        
        $scope.holidays[holiday.date_start + '_' + holiday.date_end].is_deleted = 1;
        $('#edit_holidays').modal('hide');
        $scope.update();
    };
    
    $scope.toggleHolidays = function() {
        
        var new_value = false;
        _.filter($scope.holiday_edit.hours, function(val) {
            if(!val) {
                new_value = true;
            }
        });
        
        angular.forEach($scope.holiday_edit.hours, function(v, k) {
            $scope.holiday_edit.hours[k] = new_value;
        });
    };
    
    $scope.applyHoliday = function(holiday) {
        
        holiday.date_start = moment(holiday.date_start).format('YYYY-MM-DD');
        holiday.date_end = moment(holiday.date_end).format('YYYY-MM-DD');
        holiday.in_creation = false;
        
        $scope.holidays[holiday.date_start + '_' + holiday.date_end] = holiday;
        $('#edit_holidays').modal('hide');
        $scope.update();
    };
    
    $scope.highlight_all = function(bool) {
        $scope.hightlight_all = bool;
    };
    $scope.highlight_col = function(idx) {
        $scope.v_idx = idx;
    };
    $scope.highlight_row = function(idx) {
        $scope.h_idx = idx;
    };
    $scope.applyHighlite = function(col, row) {
        if($scope.hightlight_all) {
            return 'highlight';
        }
        else if($scope.v_idx === col) {
            return 'highlight';
        }
        else if($scope.h_idx === row) {
            return 'highlight';
        }
        return '';
    };
    $scope.applyToColumn = function(date) {
        
        angular.forEach($scope.slots[date], function(key, value) {
            $scope.slots[date][value] = ($scope.buffer[date] && $scope.buffer[date][value] && $scope.applyToColumnNumber < $scope.buffer[date][value]) ? $scope.buffer[date][value] : $scope.applyToColumnNumber;
        });
        
        $scope.update();
        $('#apply_to_column').modal('hide');
    };
    $scope.showApplyAllDialog = function(date) {
        $('#apply_to_all').modal('show');
        
        setTimeout(function() {
            $('#apply_to_all input[type=number]').focus().select();
        }, 500);
    };
    $scope.applyToAll = function() {
        
        angular.forEach($scope.slots, function(dkey, dvalue) {
            angular.forEach($scope.slots[dvalue], function(hkey, hvalue) {
                $scope.slots[dvalue][hvalue] = ($scope.buffer[dvalue] && $scope.buffer[dvalue][hvalue] && $scope.applyToAllNumber < $scope.buffer[dvalue][hvalue]) ? $scope.buffer[dvalue][hvalue] : $scope.applyToAllNumber;
            });
        });
        
        $scope.update();
        $('#apply_to_all').modal('hide');
    };
    $scope.showApplyColumnDialog = function(date) {
        $scope.applyToColumnNumber = 0;
        $scope.applyToColumnDate = date;
        $('#apply_to_column').modal('show');
        
        setTimeout(function() {
            $('#apply_to_column input[type=number]').focus().select();
        }, 500);
    };
    $scope.applyToRow = function(hour) {
        
        angular.forEach($scope.slots, function(dkey, dvalue) {
            angular.forEach($scope.slots[dvalue], function(hkey, hvalue) {
                if(hvalue === hour) {
                    $scope.slots[dvalue][hvalue] = ($scope.buffer[dvalue] && $scope.buffer[dvalue][hvalue] && $scope.applyToRowNumber < $scope.buffer[dvalue][hvalue]) ? $scope.buffer[dvalue][hvalue] : $scope.applyToRowNumber;
                }
            });
        });
        
        $scope.update();
        $('#apply_to_row').modal('hide');
    };
    $scope.showApplyRowDialog = function(hour) {
        $scope.applyToRowNumber = 0;
        $scope.applyToRowHour = hour;
        $('#apply_to_row').modal('show');
        
        setTimeout(function() {
            $('#apply_to_row input[type=number]').focus().select();
        }, 500);
    };

    $scope.update = function() {
        $scope.has_update = true;
        $rootScope.pageHasUpdates = true;
        $scope.has_saved = false;
    };

    $scope.reset = function() {
        
        $scope.start_hour = $scope.old_start_hour;
        $scope.end_hour = $scope.old_end_hour;
        $scope.hour_slice = $scope.old_hour_slice;
        $scope.slot_buffer = $scope.old_slot_buffer;
        
        $scope.slots = angular.copy(old_slots, {});
        $scope.has_update = false;
        $rootScope.pageHasUpdates = false;
        $scope.has_saved = false;
    };

    $scope.save = function(event, slots, start_hour, end_hour, hour_slice, slot_buffer) {

        $rootScope.isLoading = true;
        $http.post('/call.php', {
            action: 'campaigns/save-schedule',
            slots: slots,
            campaign_id: event.id,
            start_hour: start_hour,
            end_hour: end_hour,
            hour_slice: hour_slice,
            slot_buffer: slot_buffer,
            is_automated: $scope.is_automated,
            seller: $scope.current_seller,
            unavailabilities: $scope.holidays
        }).success(function(data, status, headers, config) {

            if(data.result) {
                
                var nu = data.result.new_unavailability;
                if(nu) {
                    
                    angular.forEach($scope.holidays, function(v, k) {
                        if(nu.date_start === v.date_start && nu.date_end === v.date_end && !v.id) {
                            v.id = nu.id;
                        }
                    });
                }
            }

            old_slots = angular.copy(slots, {});
            $scope.has_update = false;
            $rootScope.pageHasUpdates = false;
            $scope.has_saved = true;
            $rootScope.isLoading = false;
        });
    };
    
    $scope.selectSeller = function(seller) {
        
        if(seller !== null) {
            
            $rootScope.isLoading = true;
            
            $scope.current_seller = seller;
            $scope.holidays = {};
            
            $http.post('/call.php', {
                action: 'campaigns/get-schedule-for-seller',
                seller: seller
            }).success(function(data, status, headers, config) {
                
                if(data.success) {
                    
                    $scope.holidays = data.result.unavailabilities;
                    $scope.slots = data.result.slots;
                    $scope.buffer = data.result.buffer;
                    $scope.outbound_buffer = data.result.outbound_buffer;
                    $scope.start_hour = data.result.start_hour;
                    $scope.end_hour = data.result.end_hour;
                    $scope.hour_slice = data.result.hour_slice;
                    $scope.slot_buffer = data.result.slot_buffer;
                    $scope.campaign = data.result.campaign;

                    $scope.old_start_hour = data.result.start_hour;
                    $scope.old_end_hour = data.result.end_hour;
                    $scope.old_hour_slice = data.result.hour_slice;
                    $scope.old_slot_buffer = data.result.slot_buffer;

                    old_slots = angular.copy($scope.slots, {});
                    
                    $scope.updated = false;
                    
                    console.log(data.result);
                    
                    $rootScope.isLoading = false;
                }
            });
        }
    };
    
    $scope.selectEvent = function(event) {
        
        $scope.resetVariables();
        
        if(event === null) {return;}
        
        $rootScope.isLoading = true;

        $http.post('/call.php', {
            action: 'campaigns/get-schedule',
            campaign_id: event.id
        }).success(function(data, status, headers, config) {

            if(data.success) {

                $scope.is_automated = data.result.is_automated;

                if($scope.is_automated === '1') {
                    $scope.sellers = data.result.sellers;
                }
                else {

                    $scope.slots = data.result.slots;
                    $scope.buffer = data.result.buffer;
                    $scope.outbound_buffer = data.result.outbound_buffer;
                    $scope.start_hour = data.result.start_hour;
                    $scope.end_hour = data.result.end_hour;
                    $scope.hour_slice = data.result.hour_slice;
                    $scope.slot_buffer = data.result.slot_buffer;
                    $scope.campaign = data.result.campaign;

                    $scope.old_start_hour = data.result.start_hour;
                    $scope.old_end_hour = data.result.end_hour;
                    $scope.old_hour_slice = data.result.hour_slice;
                    $scope.old_slot_buffer = data.result.slot_buffer;

                    old_slots = angular.copy($scope.slots, {});
                }

                $scope.updated = false;

                console.log(data.result);

                $rootScope.isLoading = false;
            }
        });
    };
    
    $rootScope.isLoading = true;
    $http.post('/call.php', {
        action: 'lists/get-events-for-schedule'
    }).success(function(data, status, headers, config) {

        if(data.success) {
            $scope.events = data.result.events;
            
            $rootScope.isLoading = false;
        }
    });
}]);