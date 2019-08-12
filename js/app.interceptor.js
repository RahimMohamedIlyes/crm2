app.factory('httpInterceptor', ['$q', '$rootScope', function($q, $rs) {

    $rs.loading = 0;
    
    var errorHandling = function(response) {
        
        var message = {
            response: response,
            user: $rs.user_infos,
            href: window.location.href,
            timestamp: moment().unix()
        };
        
        console.error('Response error', message);
        
        $rs.sendToSupport(message);
    };
    
    var interceptor = {
        'request': function(config) {
            
            if(!config.silent) {
                $rs.loading++;
            }
            
            return config;
        },
        'response': function(response) {

            if(!response.config.silent) {
                $rs.loading--;
            }
            
            if (response.config.url.indexOf('call.php') !== -1
            && (response.status !== 200 || typeof response.data.success !== 'boolean')) {

                $rs.isLoading = false;
                
                if(response.data.result === 'SESSION_EXPIRED') {
                    
                    window.location.href = '/?disconnect=1';
                }
                else if(response.data.result !== 'NO_CLIENT_FOUND') {
                    
                    errorHandling({
                        config: response.config.data,
                        data: response.data
                    });
                }
                
                return $q.reject(response);
            }

            return response;
        },
        'requestError': function(response) {

            if(!response.config.silent) {
                $rs.loading--;
            }
            
            return $q.reject(response);
        },
        'responseError': function(response) {

            if(!response.config.silent) {
                $rs.loading--;
            }
            
            $rs.isLoading = false;
            errorHandling({
                config: response.config.data,
                data: response.data
            });

            return $q.reject(response);
        }
    };
    
    return interceptor;
}]);

app.config(function($httpProvider) {
    $httpProvider.interceptors.push('httpInterceptor');
});
