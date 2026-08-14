(function($){
    $(document).ready(function(){
            class ConnectToApp {
        aiStatus = $('#ai-status');
        confirmBar = $('#disconnect-confirm');
        confirmBtn = $('#confirm-disconnect');
        ai_nonce = AI_Quiz.nonce
        
        init() {
            this.addEvents()
        }

        addEvents() {
            let btn = $('#ai-connect-btn')
            btn.on('click', () => {
                if (btn.hasClass('disconnect')) {
                    this.confirmBar.removeClass('hidden');
                } else {
                    // We want to connect the app
                    this.makeRequest('connect', function() {
                        // Connecting state
                        appConnect.aiStatus.text("Connecting...");
                        appConnect.aiStatus[0].className = "status connecting";
                        btn.text("Connecting...");
                        btn.prop('disabled', true);

                    }, function(response) {
                        btn.prop('disabled', false);
                        if (response.status) {
                            appConnect.aiStatus.text("Connected");
                            appConnect.aiStatus[0].className = "status connected";
                            btn.text("Disconnect App");
                            btn.addClass('disconnect');
                            appConnect.showErrorMsg('WooNinjas EzQuizzes App has been successfully connected.', true)
                        } else {
                            appConnect.aiStatus.text("Disconnected");
                            appConnect.aiStatus[0].className = "status disconnected";
                            btn.text("Connect App");
                            btn.removeClass('disconnect connecting');
                            appConnect.showErrorMsg(response?.message || 'Unknown error occured in app connecting.')
                        }
                    })
                }
            })
            this.confirmBtn.on('click', () => this.confirmDisconnection(btn));
            
            $("#cancel-disconnect").on("click", function() {
                appConnect.confirmBar.addClass('hidden');
            });
        }

        confirmDisconnection(btn) {

            this.makeRequest('disconnect', function() {
                appConnect.aiStatus.text("Diconnecting...");
                appConnect.aiStatus[0].className = "status connecting";
                btn.text("Diconnecting...");
                btn.prop('disabled', true);
            }, function(response) {
                btn.prop('disabled', false);
                appConnect.confirmBar.addClass('hidden');
                if (response.status) {
                    appConnect.aiStatus.text("Disconnected");
                    appConnect.aiStatus[0].className = "status disconnected";
                    btn.text("Connect App");
                    btn.removeClass('disconnect connecting');
                    appConnect.showErrorMsg('EzQuizzes App has been successfully diconnected.', true)
                    
                } else {
                    appConnect.aiStatus.text("Connected");
                    appConnect.aiStatus[0].className = "status connected";
                    btn.text("Disconnect App");
                    btn.addClass('disconnect');
                    appConnect.showErrorMsg(response?.message || 'There is an unknown error occured in disconnecting from app.', false)
                }
            })
            // We need to confirm here 
        }
        makeRequest(action = 'connect', beforeSend = undefined, callBack = undefined) {
            let data = {
                action: 'ai_quiz_app_connect',
                nonce: appConnect.ai_nonce,
                sub_action: action
            }

            // if (this.api_key) {
            //     data['api_key'] = appConnect.api_key;
            // }

            $.ajax({
                type: 'POST',
                url: AI_Quiz.ajax_url,
                data: data,
                beforeSend: beforeSend,
                complete: function(xhr) {
                    if (xhr?.responseJSON) {
                        let response = typeof xhr?.responseJSON === "string" ? JSON.parse(xhr?.responseJSON) : xhr?.responseJSON;
                        if (callBack) {
                            callBack(response);
                        }
                    }
                },
                error: function() {
                    let response = { 
                        status: false 
                    };
                    if(callBack)
                        callBack(response)
                }
            })
        }
        hideMessage() {
            $('.alert-success').css('display', 'none');
            $('.alert-error').css('display', 'none');
        }
        showErrorMsg(message, status = false) {
            this.hideMessage();
            let elem = $(
                `.alert-${status ? 'success' : 'error'}`
            );
            elem.css('display', '').html(
                message
            )

            elem[0].scrollIntoView({
                behavior: 'smooth',
            });
        }

    }
        let appConnect = new ConnectToApp();
        appConnect.init();
    })
})(jQuery)
    