/**
 * SelfHosted SMS for Magento 2 - Admin JavaScript
 */

define([
    'jquery',
    'mage/translate',
    'Magento_Ui/js/modal/alert'
], function($, $t, alert) {
    'use strict';

    return {
        /**
         * Initialize SMS functionality
         */
        init: function() {
            this.bindEvents();
        },

        /**
         * Bind event handlers
         */
        bindEvents: function() {
            var self = this;

            // Send SMS from order page
            $(document).on('click', '.apitosms-send-btn', function(e) {
                e.preventDefault();
                self.showSendModal($(this).data('order-id'), $(this).data('phone'));
            });

            // Resend SMS
            $(document).on('click', '.apitosms-resend-btn', function(e) {
                e.preventDefault();
                self.resendSms($(this).data('log-id'));
            });
        },

        /**
         * Show send SMS modal
         */
        showSendModal: function(orderId, phone) {
            // Implementation for modal popup
            console.log('Send SMS to:', phone, 'for order:', orderId);
        },

        /**
         * Resend SMS
         */
        resendSms: function(logId) {
            var self = this;

            $.ajax({
                url: window.apitosmsResendUrl,
                type: 'POST',
                data: {
                    log_id: logId,
                    form_key: FORM_KEY
                },
                dataType: 'json',
                beforeSend: function() {
                    $('body').trigger('processStart');
                },
                success: function(response) {
                    if (response.success) {
                        alert({
                            title: $t('Success'),
                            content: response.message
                        });
                    } else {
                        alert({
                            title: $t('Error'),
                            content: response.message
                        });
                    }
                },
                error: function() {
                    alert({
                        title: $t('Error'),
                        content: $t('An error occurred. Please try again.')
                    });
                },
                complete: function() {
                    $('body').trigger('processStop');
                }
            });
        },

        /**
         * Validate phone number
         */
        validatePhone: function(phone) {
            return /^\+?[0-9]{6,20}$/.test(phone.replace(/\s/g, ''));
        },

        /**
         * Format phone number
         */
        formatPhone: function(phone) {
            return phone.replace(/[^0-9+]/g, '');
        }
    };
});
