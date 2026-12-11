const assert = require('assert');
const fs = require('fs');
const vm = require('vm');

function loadModule(dependencies) {
    let module;

    global.define = function define(moduleDependencies, factory) {
        module = factory(dependencies.jquery, dependencies.translate, dependencies.base64url);
    };

    vm.runInThisContext(
        fs.readFileSync('src/triplewood/magento2-admin-passkey/view/adminhtml/web/js/manage.js', 'utf8'),
        {filename: 'manage.js'}
    );

    return module;
}

function createJqueryHarness() {
    const handlers = {};
    const values = {
        '#triplewood-admin-passkey-label': 'Work key'
    };

    function wrap(element) {
        return {
            on(event, selector, handler) {
                handlers[selector] = handler;
            },
            find(selector) {
                return wrap(selector);
            },
            val() {
                return values[element] || '';
            },
            prop() {
                return this;
            },
            closest() {
                return this;
            },
            data(name) {
                return element.dataset ? element.dataset[name] : undefined;
            }
        };
    }

    const jquery = function jquery(element) {
        return wrap(element);
    };
    jquery.ajax = function ajax() {
        throw new Error('Unexpected AJAX call.');
    };

    return {jquery, handlers};
}

async function flushPromises() {
    await Promise.resolve();
    await Promise.resolve();
    await new Promise((resolve) => setTimeout(resolve, 0));
}

(async function testRegistrationTransientErrorUsesPasskeyMessage() {
    const harness = createJqueryHarness();
    const alerts = [];

    global.window = {
        FORM_KEY: 'form-key',
        PublicKeyCredential: function PublicKeyCredential() {},
        alert(message) {
            alerts.push(message);
        },
        location: {
            reload() {
                throw new Error('Page should not reload.');
            }
        }
    };
    Object.defineProperty(global, 'navigator', {
        configurable: true,
        value: {
            credentials: {
                create() {
                    return Promise.reject(new Error('The operation failed for an unknown transient reason'));
                }
            }
        }
    });

    harness.jquery.ajax = function ajax(options) {
        assert.strictEqual(options.url, '/passkey/register/options');

        return Promise.resolve({
            success: true,
            publicKey: {
                challenge: 'AQID'
            }
        });
    };

    const module = loadModule({
        jquery: harness.jquery,
        translate: (message) => message,
        base64url: {
            decodeOptions(options) {
                return options;
            },
            encodeCredential(credential) {
                return credential;
            }
        }
    });

    module({
        registerOptionsUrl: '/passkey/register/options',
        registerUrl: '/passkey/register'
    }, {});

    harness.handlers['[data-role="register-passkey"]']();
    await flushPromises();

    assert.strictEqual(alerts.length, 1);
    assert.strictEqual(
        String(alerts[0]),
        'This authenticator may already have a passkey for this admin account. Use a different device or security key, or remove the existing passkey first.'
    );
}());
