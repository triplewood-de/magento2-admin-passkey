define([], function () {
    'use strict';

    function toBuffer(value) {
        var base64 = value.replace(/-/g, '+').replace(/_/g, '/');
        var padding = base64.length % 4;
        var binary;
        var bytes;
        var i;

        if (padding) {
            base64 += '='.repeat(4 - padding);
        }

        binary = window.atob(base64);
        bytes = new Uint8Array(binary.length);
        for (i = 0; i < binary.length; i += 1) {
            bytes[i] = binary.charCodeAt(i);
        }

        return bytes.buffer;
    }

    function fromBuffer(buffer) {
        var bytes = new Uint8Array(buffer);
        var binary = '';
        var i;

        for (i = 0; i < bytes.byteLength; i += 1) {
            binary += String.fromCharCode(bytes[i]);
        }

        return window.btoa(binary).replace(/\+/g, '-').replace(/\//g, '_').replace(/=+$/g, '');
    }

    function decodeOptions(publicKey) {
        var options = Object.assign({}, publicKey);

        options.challenge = toBuffer(options.challenge);
        if (options.user && options.user.id) {
            options.user = Object.assign({}, options.user, {id: toBuffer(options.user.id)});
        }
        ['allowCredentials', 'excludeCredentials'].forEach(function (key) {
            if (!Array.isArray(options[key])) {
                return;
            }
            options[key] = options[key].map(function (credential) {
                return Object.assign({}, credential, {id: toBuffer(credential.id)});
            });
        });

        return options;
    }

    function encodeResponse(response) {
        var encoded = {};
        var fields = [
            'clientDataJSON',
            'attestationObject',
            'authenticatorData',
            'signature',
            'userHandle'
        ];

        function encodeField(key) {
            if (response[key] instanceof ArrayBuffer) {
                encoded[key] = fromBuffer(response[key]);
                return;
            }
            if (response[key] !== null && response[key] !== undefined) {
                encoded[key] = response[key];
            }
        }

        fields.forEach(encodeField);
        Object.keys(response).forEach(function (key) {
            if (encoded[key] !== undefined) {
                return;
            }
            encodeField(key);
        });

        return encoded;
    }

    function encodeCredential(credential) {
        var encoded = {
            id: credential.id,
            rawId: fromBuffer(credential.rawId),
            type: credential.type,
            response: encodeResponse(credential.response),
            clientExtensionResults: credential.getClientExtensionResults()
        };

        if (typeof credential.response.getTransports === 'function') {
            encoded.response.transports = credential.response.getTransports();
        }

        return encoded;
    }

    return {
        toBuffer: toBuffer,
        fromBuffer: fromBuffer,
        decodeOptions: decodeOptions,
        encodeCredential: encodeCredential
    };
});
