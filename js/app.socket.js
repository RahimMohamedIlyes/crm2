var appSocketControllers = angular.module('AppSocketControllers', []);

appSocketControllers.run(function($rootScope, $timeout) {
    
    $rootScope.chatWindows = [];
    
    $timeout(function() {
        
        $rootScope.runOnUserLoaded(function() {
            $rootScope.runOnAgentsLoaded(function() {
                
                if(typeof io !== 'undefined') {
                    $rootScope.socket = io(settings.nodejs_server);
                    
                    $rootScope.socket.emit('login', {
                        user_id: $rootScope.user_infos.id,
                        public_infos: {
                            first_name: $rootScope.user_infos.first_name,
                            last_name: $rootScope.user_infos.last_name
                        }
                    });

                    $rootScope.socket.on('load_agents', function(agents) {

                        angular.forEach(agents, function(data, id) {
                           $rootScope.getAgentById(parseInt(id)).is_logged = true;
                        });

                        $rootScope.$apply();
                    });

                    $rootScope.socket.on('add_agent', function(id) {
                        $rootScope.getAgentById(parseInt(id)).is_logged = true;
                        $rootScope.$apply();
                    });

                    $rootScope.socket.on('message_sent', function(data) {
                        $rootScope.addMessage(data);
                        $rootScope.$apply();
                    });
                    $rootScope.socket.on('send_message', function(data) {
                        $rootScope.addMessage(data);
                        $rootScope.$apply();
                    });
                    $rootScope.socket.on('load_messages', function(data) {
                        $rootScope.loadMessages(data);
                        $rootScope.$apply();
                    });
                    $rootScope.socket.on('disconnection', function(data) {
                        $rootScope.disconnection(data);
                        $rootScope.$apply();
                    });
                }

                $rootScope.addMessage = function(data) {
                    
                    var message = {
                        content: data.message,
                        timestamp: data.timestamp,
                        from_user_id: data.from_user_id
                    };
                    
                    // Sender
                    if(data.from_user_id === $rootScope.user_infos.id) {
                        
                        _.where($rootScope.chatWindows, {aid: data.to_user_id})[0].messages.push(message);
                        
                        $timeout(function() {
                            $('#chat_window_messages_' + data.to_user_id).scrollTop(9999999999);
                        }, 15);
                    }
                    // Receiver
                    else {
                        
                        var win = _.where($rootScope.chatWindows, {aid: data.from_user_id});
                        if(win.length === 0) {
                            
                            var agent = $rootScope.getAgentById(parseInt(data.from_user_id));
                            
                            if(agent.chat !== undefined && agent.chat.conversation_loaded === true) {
                                agent.messages.push(message);
                            }
                            $rootScope.openChat(agent, true);
                        }
                        else {
                            win[0].messages.push(message);
                        }
                        
                        $timeout(function() {
                            $('#chat_window_messages_' + data.from_user_id).scrollTop(9999999999);
                        }, 15);
                    }
                };
                
                $rootScope.disconnection = function(user_id) {
                    $rootScope.getAgentById(parseInt(user_id)).is_logged = false;
                };
                
                $rootScope.openChat = function(agent, is_new) {

                    is_new = is_new === undefined ? false : is_new;

                    if(_.where($rootScope.chatWindows, {aid: agent.aid}).length === 0) {
                        
                        if(agent.chat === undefined) {
                            agent.chat = {};
                        }
                        
                        if(agent.chat.conversation_loaded === undefined) {
                            agent.chat.conversation_loaded = false;
                        }
                        
                        if(!agent.chat.conversation_loaded) {
                            
                            $rootScope.socket.emit('load_messages', {
                                from_user_id: agent.aid,
                                to_user_id: $rootScope.user_infos.id
                            });
                        }
                        
                        agent.chat.opened_at = new Date().getTime();
                        agent.chat.is_new = is_new;
                        $rootScope.chatWindows.push(agent);
                        
                        if(is_new) {
                            $rootScope.playSound('chat');
                        }
                        else {
                            
                            $timeout(function() {
                                $('#chat_window_input_' + agent.aid).focus();
                            }, 15);
                        }
                    }
                };
                
                $rootScope.sendChatMessage = function(agent) {
                    
                    if(agent.send_message === null || agent.send_message === '' || agent.send_message.trim() === '') {return;}
                    
                    $rootScope.socket.emit('send_message', {
                        from_user_id: $rootScope.user_infos.id,
                        to_user_id: agent.aid,
                        message: agent.send_message.trim()
                    });
                    agent.send_message = null;
                };
                
                $rootScope.loadMessages = function(messages) {
                    
                    var _a = undefined;
                    
                    for(k in messages) {
                        
                        var user_id = messages[k].from_user_id;
                        var is_me = true;

                        messages[k].from_user_id = messages[k].from_user_id;
                        messages[k].to_user_id = messages[k].to_user_id;

                        if(messages[k].from_user_id === $rootScope.user_infos.id) {
                            user_id = messages[k].to_user_id;
                            is_me = false;
                        }

                        var agent = $rootScope.getAgentById(parseInt(user_id));
                        agent.messages.push(messages[k]);
                        
                        if(!is_me && !agent.chat.conversation_loaded) {
                            agent.chat.conversation_loaded = true;
                            _a = agent;
                        }
                    }
                    
                    if(_a !== undefined) {
                        $timeout(function() {
                            $('#chat_window_messages_' + _a.aid).scrollTop(9999999999);
                        }, 15);
                    }
                };

                $rootScope.closeChat = function(agent) {
                    $rootScope.chatWindows = _.without($rootScope.chatWindows, _.findWhere($rootScope.chatWindows, {aid: agent.aid}));
                };
            });
        });
    }, 1000);
    
});

app.filter('chatAgent', [function () {
    return function(agents, is_agent) {
        
        if(!is_agent) {return agents;}
        
        function isNot(val) {
            return (val === null || val === '0' || val === 'null');
        };
        
        var _agents = [];
        angular.forEach(agents, function(agent, key) {
            if(is_agent && (!isNot(agent.is_supervisor) || !isNot(agent.is_admin))) {
            
                _agents.push(agent);
            }
        });
        
        return _agents;
    };
}]);