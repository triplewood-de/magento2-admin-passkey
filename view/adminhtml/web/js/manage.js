define([
    'jquery',
    'mage/translate',
    'Triplewood_AdminPasskey/js/base64url'
], function ($, $t, base64url) {
    'use strict';

    function formKey() {
        return window.FORM_KEY || $('input[name="form_key"]').val() || '';
    }

    function notify(message) {
        window.alert(message);
    }

    function post(url, data) {
        return Promise.resolve($.ajax({
            url: url,
            type: 'POST',
            dataType: 'json',
            data: Object.assign({form_key: formKey()}, data || {})
        }));
    }

    return function (config, element) {
        var $root = $(element);

        if (!window.PublicKeyCredential || !navigator.credentials) {
            $root.find('[data-role="register-passkey"], [data-role="remove-passkey-with-passkey"]').prop('disabled', true);
        }

        $root.on('click', '[data-role="register-passkey"]', function () {
            var label = $root.find('#triplewood-admin-passkey-label').val();

            post(config.registerOptionsUrl).then(function (response) {
                if (!response.success) {
                    throw new Error(response.message || $t('Could not start passkey registration.'));
                }

                return navigator.credentials.create({
                    publicKey: base64url.decodeOptions(response.publicKey)
                });
            }).then(function (credential) {
                return post(config.registerUrl, {
                    label: label,
                    credential: JSON.stringify(base64url.encodeCredential(credential))
                });
            }).then(function (response) {
                if (!response.success) {
                    throw new Error(response.message || $t('Could not save passkey.'));
                }

                window.location.reload();
            }).catch(function (error) {
                notify(error.message);
            });
        });

        $root.on('click', '[data-role="remove-passkey"]', function () {
            var $button = $(this);
            var password = $button.closest('td').find('.triplewood-admin-passkey-password').val();

            post(config.removeUrl, {
                passkey_id: $button.data('passkey-id'),
                password: password
            }).then(function (response) {
                if (!response.success) {
                    throw new Error(response.message || $t('Could not remove passkey.'));
                }

                window.location.reload();
            }).catch(function (error) {
                notify(error.message);
            });
        });

        $root.on('click', '[data-role="remove-passkey-with-passkey"]', function () {
            var passkeyId = $(this).data('passkey-id');

            post(config.removeOptionsUrl).then(function (response) {
                if (!response.success) {
                    throw new Error(response.message || $t('Could not start passkey confirmation.'));
                }

                return navigator.credentials.get({
                    publicKey: base64url.decodeOptions(response.publicKey)
                });
            }).then(function (credential) {
                return post(config.removeUrl, {
                    passkey_id: passkeyId,
                    credential: JSON.stringify(base64url.encodeCredential(credential))
                });
            }).then(function (response) {
                if (!response.success) {
                    throw new Error(response.message || $t('Could not remove passkey.'));
                }

                window.location.reload();
            }).catch(function (error) {
                notify(error.message);
            });
        });
    };
});
