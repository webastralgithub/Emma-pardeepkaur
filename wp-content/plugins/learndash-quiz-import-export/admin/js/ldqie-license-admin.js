/**
 * LearnDash Quiz Import/Export — License Tab JS
 * AJAX-based license activation/deactivation with live UI state updates.
 */
jQuery(document).ready(function ($) {
    var licenseForm       = $('.wn-ldqie-license-form');
    var messageContainer  = $('#ldqie-license-message');
    var messageTimeout;

    if ( ! licenseForm.length ) return;

    // Intercept default form submission (e.g. Enter key)
    licenseForm.on('submit', function (e) {
        e.preventDefault();
        var activeBtn = licenseForm.find('input[type="submit"]:visible');
        if (activeBtn.length > 0) {
            activeBtn.click();
        }
    });

    // -------------------------------------------------------------------------
    // Helper: switch UI state between activated / deactivated
    // -------------------------------------------------------------------------
    function updateUIState(action, delayMessage) {
        var keyField = $('#wn-ldqie-license-key-field');
        var btn      = licenseForm.find('input[type="submit"]');
        var heading  = licenseForm.find('.ldqie-license-heading');

        if (action === 'activate') {
            // Deactivated → Activated
            keyField.prop('readonly', true).addClass('readonly-field');
            if (keyField.next('.wn-license-activated-icon').length === 0) {
                keyField.after('<span class="dashicons dashicons-saved wn-license-activated-icon"></span>');
            }
            btn.val(ldqie_license_obj.labels.deactivate || 'Deactivate');
            btn.attr('name', 'wn_ldqie_license_deactivate');
            btn.removeClass('button-primary').addClass('button-secondary');

            if (ldqie_license_obj.labels.active_heading) {
                heading.text(ldqie_license_obj.labels.active_heading);
            }

            if (ldqie_license_obj.labels.success_msg_status) {
                clearTimeout(messageTimeout);
                if (delayMessage) {
                    messageTimeout = setTimeout(function () {
                        showMessage('success', ldqie_license_obj.labels.success_msg_status);
                    }, 5000);
                } else {
                    showMessage('success', ldqie_license_obj.labels.success_msg_status);
                }
            }

        } else {
            // Activated → Deactivated
            keyField.prop('readonly', false).removeClass('readonly-field');
            $('.wn-license-activated-icon').remove();
            btn.val(ldqie_license_obj.labels.activate || 'Activate');
            btn.attr('name', 'wn_ldqie_license_activate');
            btn.removeClass('button-secondary').addClass('button-primary');

            if (ldqie_license_obj.labels.inactive_heading) {
                heading.text(ldqie_license_obj.labels.inactive_heading);
            }

            if (ldqie_license_obj.labels.info_msg_status) {
                clearTimeout(messageTimeout);
                if (delayMessage) {
                    messageTimeout = setTimeout(function () {
                        showMessage('info', ldqie_license_obj.labels.info_msg_status);
                    }, 5000);
                } else {
                    showMessage('info', ldqie_license_obj.labels.info_msg_status);
                }
            }
        }
    }

    // -------------------------------------------------------------------------
    // Activate License
    // -------------------------------------------------------------------------
    $(document).on('click', 'input[name="wn_ldqie_license_activate"]', function (e) {
        e.preventDefault();
        var btn          = $(this);
        var originalText = btn.val();
        var keyField     = $('#wn-ldqie-license-key-field');
        var licenseKey   = keyField.val().trim();

        if (licenseKey === '') {
            showMessage('error', ldqie_license_obj.messages.empty_key || 'License key is missing.');
            return;
        }

        clearTimeout(messageTimeout);
        btn.val(ldqie_license_obj.labels.activating || 'Activating...').prop('disabled', true);

        $.ajax({
            url:      ldqie_license_obj.ajaxurl,
            type:     'POST',
            dataType: 'json',
            data: {
                action:   'wn_ldqie_activate_license',
                license:  licenseKey,
                security: ldqie_license_obj.nonce
            },
            success: function (response) {
                if (response.success) {
                    showMessage('success', response.data.message);
                    btn.prop('disabled', false);
                    setTimeout(function () {
                        updateUIState('activate', true);
                    }, 100);
                } else {
                    showMessage('error', response.data.message);
                    btn.val(originalText).prop('disabled', false);
                }
            },
            error: function () {
                showMessage('error', 'An error occurred, please try again.');
                btn.val(originalText).prop('disabled', false);
            }
        });
    });

    // -------------------------------------------------------------------------
    // Deactivate License
    // -------------------------------------------------------------------------
    $(document).on('click', 'input[name="wn_ldqie_deactivate_license"], input[name="wn_ldqie_license_deactivate"]', function (e) {
        e.preventDefault();
        var btn          = $(this);
        var originalText = btn.val();

        if (!confirm('Are you sure you want to deactivate this license?')) {
            return;
        }

        clearTimeout(messageTimeout);
        btn.val(ldqie_license_obj.labels.deactivating || 'Deactivating...').prop('disabled', true);

        $.ajax({
            url:      ldqie_license_obj.ajaxurl,
            type:     'POST',
            dataType: 'json',
            data: {
                action:   'wn_ldqie_deactivate_license',
                security: ldqie_license_obj.nonce
            },
            success: function (response) {
                if (response.success) {
                    showMessage('success', response.data.message);
                    btn.prop('disabled', false);
                    setTimeout(function () {
                        var currentKey = $('#wn-ldqie-license-key-field').val();
                        updateUIState('deactivate', true);
                        $('#wn-ldqie-license-key-field').val(currentKey);
                    }, 100);
                } else {
                    showMessage('error', response.data.message);
                    btn.val(originalText).prop('disabled', false);
                }
            },
            error: function () {
                showMessage('error', 'An error occurred, please try again.');
                btn.val(originalText).prop('disabled', false);
            }
        });
    });

    // -------------------------------------------------------------------------
    // showMessage helper
    // -------------------------------------------------------------------------
    function showMessage(type, message) {
        if (!message) return;

        var iconClass;
        if (type === 'success') {
            iconClass = 'dashicons-yes-alt';
        } else if (type === 'error') {
            iconClass = 'dashicons-warning';
        } else {
            iconClass = 'dashicons-info';
        }

        var html = '<span class="dashicons ' + iconClass + ' ldqie-info-icon"></span>'
                 + '<div class="ldqie-info-content">'
                 + (message.indexOf('<p>') === -1 ? '<p>' + message + '</p>' : message)
                 + '</div>';

        messageContainer.stop(true, true).fadeOut(200, function () {
            $(this).removeClass('success error info')
                   .addClass(type)
                   .html(html)
                   .css('display', 'flex')
                   .hide()
                   .fadeIn(200);
        });
    }
});
