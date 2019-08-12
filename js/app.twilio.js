var appTwilioControllers = angular.module('AppTwilioControllers', []);
appTwilioControllers.run(['$rootScope', '$http', function($rs, $http) {
    
    // Global Twilio object
    $rs.twilio = {
        nameOrNumber: null,
        isReady: false,
        onCall: false,
        activeConnection: null
    };
    
    // Generate a new Twilio token
    $rs.twilio.updateToken = function(cal_event_id, callback) {
        
        // Get a Twilio Client token with an AJAX request
        $http.post('/call.php', {
            action: 'twilio/token',
            cal_event_id: cal_event_id,
            forPage: window.location.pathname
        }).success(function(data) {
            Twilio.Device.setup(data.result.token);
            callback && callback(data.result.token);
        });
    };
    
    // Call a customer from a support ticket
    $rs.twilio.call = function(number, nameOrNumber = 'Unknown', calEventId, clientActionId, allowCustomNumber = false) {
        
        number = number.replace(/[^0-9]/gi, '').trim();
        if(!number) {return;}
        
        if(allowCustomNumber) {
            $rs.twilio.debugCall(number, calEventId, clientActionId);
            return;
        }
        
        var updateTokenCallback = function() {
            $rs.twilio.updateToken(calEventId, function(token) {
                Twilio.Device.ready(function(device) {
                    callCallback();
                });
            });
        };
        var callCallback = function() {
            try {
                Twilio.Device.connect({
                    "phoneNumber": number,
                    "calEventId": calEventId,
                    "clientActionId": clientActionId
                });
                
                $rs.twilio.nameOrNumber = nameOrNumber;
            }
            catch(e) {
                $rs.twilio.hangUp();
                bootbox.alert(e.message);
            }
        };
        try {
            if(Twilio.Device.status() !== 'ready') {
                updateTokenCallback();
            }
            else {
                callCallback();
            }
        }
        catch(e) {
            updateTokenCallback();
        }
    };
    
    // Press a digit [0-9*#]
    $rs.twilio.press = function(digit) {
        
        digit = digit.toString().replace(/[^0-9*#]/gi, '').trim();
        if(digit) {
            $rs.twilio.activeConnection.sendDigits(digit);
        }
    };
    
    // Allow to call a number manually
    $rs.twilio.debugCall = function(number, calEventId, clientActionId) {
        
        bootbox.prompt({
            title: "Enter a phone number (must be this format: 5145554444):",
            value: number || '',
            callback: function(result) {
                
                if(!result) {return;}
                
                $rs.twilio.call(result, 'CUSTOM CALL', calEventId, clientActionId);
            }
        });
    };
    
    // End a call
    $rs.twilio.hangUp = function () {
        Twilio.Device.disconnectAll();
    };
    
    // Callback to let us know Twilio Client is ready
    Twilio.Device.ready(function (device) {
        $rs.twilio.isReady = true;
    });
    
    // Callback when event is cancelled
    Twilio.Device.cancel(function (device) {
        $rs.twilio.hangUp();
    });
    
    // Callback when a connection is disconnected
    Twilio.Device.disconnect(function (device) {
        $rs.twilio.onCall = false;
        !$rs.$$phase && $rs.$digest();
    });
    
    // Callback when any error occurs
    Twilio.Device.error(function(device) {
        bootbox.alert("Twilio error code: " + device.code + "<br />Message: " + device.message);
        $rs.twilio.hangUp();
    });
    
    // Callback for when Twilio Client initiates a new connection
    Twilio.Device.connect(function (connection) {
        
        $rs.twilio.onCall = true;
        $rs.twilio.activeConnection = connection;
        
        $rs.isLoading = true;
        $http.post('/call.php', {
            action: 'twilio/connect',
            call: {
                callSid: connection.mediaStream.callSid,
                calEventId: connection.message.calEventId,
                clientActionId: connection.message.clientActionId,
                phoneNumber: connection.message.phoneNumber,
            }
        }).success(function(data, status, headers, config) {
            $rs.isLoading = false;
        });
        
        !$rs.$$phase && $rs.$digest();
    });
    
    // Callback for when Twilio Client receives a new incoming call
    Twilio.Device.incoming(function(connection) {
        
        connection.accept();
        $rs.twilio.onCall = true;
        $rs.twilio.activeConnection = connection;
        console.log(connection);
    });
}]);