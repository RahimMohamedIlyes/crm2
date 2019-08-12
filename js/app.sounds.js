var appSoundsControllers = angular.module('AppSoundsControllers', []);

appSoundsControllers.run(function($rootScope) {
    
    $rootScope.playSound = function(name) {
        
        // Retrieve the sound object
        var player = document.getElementById('sound_' + name);
        
        // Sometimes, the browser fail at loading sound files. To prevent
        // an error, we check if its value is not null before playing it.
        if(player !== null) {
            player.load();
            player.volume = 1;
            player.play();
        }
    };
});