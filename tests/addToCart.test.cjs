const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const vm = require('node:vm');
const { test } = require('node:test');

const source = fs.readFileSync(
    path.join(__dirname, '../../Js/addToCartScript.js'), 'utf8'
);

function harness({ inlineMessage = true, optIn = true, reducedMotion = false } = {}) {
    const button = { disabled: false };
    const message = inlineMessage
        ? { textContent: '', hidden: false, dataset: {} }
        : null;
    const counters = [{ textContent: '2' }, { textContent: '2' }];
    const alerts = [];
    const requests = [];
    const classes = new Set();
    const animationListeners = [];
    const handlers = new Map();

    class Form {
        action = '../Api/add_to_cart.php';
        fields = { product_id: '17', qty: '3', csrf_token: 'test-token' };
        matches(selector) {
            return selector === 'form[data-ajax-cart]' && optIn;
        }
        querySelector(selector) {
            if (selector === 'button[type="submit"]') return button;
            if (selector === '[data-cart-message]') return message;
            throw new Error('Unexpected selector: ' + selector);
        }
    }

    class FormData {
        constructor(form) {
            this.fields = { ...form.fields };
        }
        set(name, value) {
            this.fields[name] = value;
        }
    }

    const form = new Form();
    const icon = {
        classList: {
            add: value => classes.add(value),
            remove: value => classes.delete(value)
        },
        offsetWidth: 24,
        addEventListener(type, handler, options) {
            assert.equal(type, 'animationend');
            assert.equal(options.once, true);
            animationListeners.push(handler);
        }
    };

    let response = async () => ({ ok: true, json: async () => ({ ok: true, count: 5 }) });

    vm.runInNewContext(source, {
        document: {
            addEventListener: (type, handler) => {
                assert.equal(handlers.has(type), false, 'Only one submit listener');
                handlers.set(type, handler);
            },
            querySelectorAll: selector => selector === '.cart-count' ? counters : [],
            getElementById: id => id === 'cart-icon' ? icon : null
        },
        window: { matchMedia: () => ({ matches: reducedMotion }) },
        HTMLFormElement: Form,
        FormData,
        Error, SyntaxError, TypeError,
        alert: text => alerts.push(text),
        fetch: async (url, options) => {
            requests.push({ url, options });
            return response();
        }
    });

    function submit(defaultPrevented = false) {
        const event = {
            target: form,
            defaultPrevented,
            preventDefault() { this.defaultPrevented = true; }
        };
        return { event, completion: handlers.get('submit')(event) };
    }

    return {
        button, message, counters, alerts, requests, classes, animationListeners,
        submit, respondWith: fn => { response = fn; }
    };
}

test('homepage: shared handler sends existing form fields and updates all counters', async () => {
    const h = harness();
    const { event, completion } = h.submit();
    assert.equal(event.defaultPrevented, true);
    assert.equal(h.button.disabled, true);
    await completion;
    assert.equal(h.requests.length, 1);
    const { url, options } = h.requests[0];
    assert.equal(url, '../Api/add_to_cart.php');
    assert.equal(options.method, 'POST');
    assert.equal(options.credentials, 'same-origin');
    assert.equal(options.headers.Accept, 'application/json');
    assert.deepEqual(options.body.fields, {
        product_id: '17', qty: '3', csrf_token: 'test-token', ajax: '1'
    });
    assert.deepEqual(h.counters.map(c => c.textContent), ['5', '5']);
    assert.equal(h.message.hidden, true);
    assert.equal(h.alerts.length, 0);
    assert.equal(h.button.disabled, false);
    assert.equal(h.classes.has('is-shaking'), true);
    h.animationListeners[0]();
    assert.equal(h.classes.has('is-shaking'), false);
});

test('product details: same request handler works without an inline message element', async () => {
    const h = harness({ inlineMessage: false });
    await h.submit().completion;
    assert.equal(h.requests.length, 1);
    assert.equal(h.counters[0].textContent, '5');
    assert.equal(h.alerts.length, 0);
    assert.equal(h.button.disabled, false);
});

test('non-opt-in or already-handled forms are not intercepted', async () => {
    const h = harness({ optIn: false });
    const { event, completion } = h.submit();
    await completion;
    assert.equal(event.defaultPrevented, false);
    assert.equal(h.requests.length, 0);

    const other = harness();
    await other.submit(true).completion;
    assert.equal(other.requests.length, 0);
});

test('duplicate submissions are ignored while the first request is pending', async () => {
    const h = harness();
    let finish;
    h.respondWith(() => new Promise(resolve => { finish = resolve; }));
    const first = h.submit();
    await h.submit().completion;
    assert.equal(h.requests.length, 1);
    assert.equal(h.button.disabled, true);
    finish({ ok: true, json: async () => ({ ok: true, count: 5 }) });
    await first.completion;
    assert.equal(h.button.disabled, false);
});

test('API failure: homepage shows inline error and allows retry', async () => {
    const h = harness();
    h.respondWith(async () => ({ ok: false, json: async () => ({ ok: false, error: 'not_found' }) }));
    await h.submit().completion;
    assert.equal(h.message.hidden, false);
    assert.equal(h.message.dataset.state, 'error');
    assert.equal(h.message.textContent, 'not_found');
    assert.equal(h.counters[0].textContent, '2');
    assert.equal(h.button.disabled, false);
    h.respondWith(async () => ({ ok: true, json: async () => ({ ok: true, count: 5 }) }));
    await h.submit().completion;
    assert.equal(h.message.hidden, true);
    assert.equal(h.message.textContent, '');
    assert.equal(h.message.dataset.state, undefined);
});

test('product details preserves an alert on API failure', async () => {
    const h = harness({ inlineMessage: false });
    h.respondWith(async () => ({ ok: false, json: async () => ({ ok: false, error: 'not_found' }) }));
    await h.submit().completion;
    assert.deepEqual(h.alerts, ['Could not add the item to your cart: not_found']);
    assert.equal(h.button.disabled, false);
});

test('homepage distinguishes unexpected JSON and network failures', async () => {
    const h = harness();
    h.respondWith(async () => ({ ok: true, json: async () => { throw new SyntaxError('invalid JSON'); } }));
    await h.submit().completion;
    assert.match(h.message.textContent, /unexpected response/);
    h.respondWith(async () => { throw new TypeError('network failure'); });
    await h.submit().completion;
    assert.match(h.message.textContent, /Connection problem/);
    assert.equal(h.button.disabled, false);
});

test('invalid count leaves counters unchanged and reduced motion skips shaking', async () => {
    const h = harness({ reducedMotion: true });
    h.respondWith(async () => ({ ok: true, json: async () => ({ ok: true, count: -1 }) }));
    await h.submit().completion;
    assert.deepEqual(h.counters.map(c => c.textContent), ['2', '2']);
    assert.equal(h.classes.has('is-shaking'), false);
    assert.equal(h.animationListeners.length, 0);
});
