const assert = require('assert');
const fs = require('fs');
const vm = require('vm');

function arrayBuffer(bytes) {
    const buffer = Uint8Array.from(bytes);

    return buffer.buffer.slice(buffer.byteOffset, buffer.byteOffset + buffer.byteLength);
}

function loadModule() {
    let module;

    global.window = {
        atob: (value) => Buffer.from(value, 'base64').toString('binary'),
        btoa: (value) => Buffer.from(value, 'binary').toString('base64')
    };
    global.define = function define(dependencies, factory) {
        module = factory();
    };

    vm.runInThisContext(
        fs.readFileSync('src/triplewood/magento2-admin-passkey/view/adminhtml/web/js/base64url.js', 'utf8'),
        {filename: 'base64url.js'}
    );

    return module;
}

function responseWithHiddenBuffers(fields) {
    const response = {};

    Object.keys(fields).forEach((key) => {
        Object.defineProperty(response, key, {
            value: fields[key],
            enumerable: false
        });
    });

    return response;
}

const base64url = loadModule();

{
    const response = responseWithHiddenBuffers({
        clientDataJSON: arrayBuffer([1, 2, 3]),
        attestationObject: arrayBuffer([4, 5, 6])
    });
    response.getTransports = () => ['internal'];

    const credential = {
        id: 'AQID',
        rawId: arrayBuffer([1, 2, 3]),
        type: 'public-key',
        response,
        getClientExtensionResults: () => ({})
    };

    const encoded = base64url.encodeCredential(credential);

    assert.strictEqual(encoded.response.clientDataJSON, 'AQID');
    assert.strictEqual(encoded.response.attestationObject, 'BAUG');
    assert.deepStrictEqual(encoded.response.transports, ['internal']);
}

{
    const response = responseWithHiddenBuffers({
        clientDataJSON: arrayBuffer([1, 2, 3]),
        authenticatorData: arrayBuffer([4, 5, 6]),
        signature: arrayBuffer([7, 8, 9]),
        userHandle: arrayBuffer([10, 11, 12])
    });

    const credential = {
        id: 'AQID',
        rawId: arrayBuffer([1, 2, 3]),
        type: 'public-key',
        response,
        getClientExtensionResults: () => ({})
    };

    const encoded = base64url.encodeCredential(credential);

    assert.strictEqual(encoded.response.clientDataJSON, 'AQID');
    assert.strictEqual(encoded.response.authenticatorData, 'BAUG');
    assert.strictEqual(encoded.response.signature, 'BwgJ');
    assert.strictEqual(encoded.response.userHandle, 'CgsM');
}
