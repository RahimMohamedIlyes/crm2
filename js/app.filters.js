app.filter('toEventName', ['$rootScope', function($rs) {
    return function(eventId) {
        
        
    };
}]).filter('slice', function() {
    return function(arr, start, end) {
    	return (arr || []).slice(start, end);
    };
}).filter('duration', function() {
    return function(seconds) {
    	return moment().startOf('day')
                .seconds(seconds)
                .format('HH:mm:ss');
    };
});


