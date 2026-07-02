define([
    'jquery',
    'mage/translate',
    'Triplewood_AdminPasskey/js/base64url'
], function ($, $t, base64url) {
    'use strict';

    function formKey() {
        return window.FORM_KEY || $('input[name="form_key"]').val() || '';
    }

    function fail(message) {
        window.alert(message || $t('Passkey login failed.'));
    }

    return function (config, element) {
        var $button = $(element);

        if (!window.PublicKeyCredential || !navigator.credentials) {
            $button.prop('disabled', true);
            return;
        }

        $button.on('click', function () {
            $button.prop('disabled', true);

            Promise.resolve($.ajax({
                url: config.optionsUrl,
                type: 'POST',
                dataType: 'json',
                data: {form_key: formKey()}
            })).then(function (response) {
                if (!response.success) {
                    throw new Error(response.message || $t('Passkey login failed.'));
                }

                return navigator.credentials.get({
                    publicKey: base64url.decodeOptions(response.publicKey)
                });
            }).then(function (credential) {
                return $.ajax({
                    url: config.verifyUrl,
                    type: 'POST',
                    dataType: 'json',
                    data: {
                        form_key: formKey(),
                        credential: JSON.stringify(base64url.encodeCredential(credential))
                    }
                });
            }).then(function (response) {
                if (!response.success) {
                    throw new Error(response.message || $t('Passkey login failed.'));
                }

                window.location.href = response.redirectUrl;
            }).catch(function (error) {
                fail(error.message);
            }).then(function () {
                $button.prop('disabled', false);
            });
        });
    };
});
