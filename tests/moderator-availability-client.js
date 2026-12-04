// Run with: node tests/moderator-availability-client.js
const assert = require('assert');
const fs = require('fs');
const vm = require('vm');
const source = fs.readFileSync(require('path').join(__dirname, '../js/psource-chat.js'), 'utf8');
const start = source.indexOf('    chat_session_message_update: function');
const end = source.indexOf('    chat_session_apply_session_update: function', start);
assert(start >= 0 && end > start);

let state = 'waiting';
let text = 'Warten';
let minimized = true;
let viewUpdates = 0;
const requests = [];
const session = { id: 'room', blog_id: 1, session_type: 'site', poll_max_min: 'disabled' };
const jquery = function (selector) {
    return {
        length: 1,
        hasClass(name) { return name === 'psource-chat-box-min' && minimized; },
        attr(name, value) {
            if (value !== undefined) { if (name === 'data-state') state = value; return this; }
            if (name === 'data-state') return state;
            if (name === 'data-error-message') return 'Status nicht prüfbar';
        },
        text(value) { text = value; return this; }
    };
};
jquery.ajax = function (options) {
    const request = { options };
    requests.push(request);
    return {
        done(callback) { request.done = callback; return this; },
        fail(callback) { request.fail = callback; return this; },
        always(callback) { request.always = callback; return this; }
    };
};
const chat = {
    settings: { sessions: { room: session }, auth: {} },
    timers: { invites: Date.now() / 1000, users: Date.now() / 1000, meta: 0 },
    pids: { chat_session_message_update: '' },
    errors: { chat_session_message_update: 0 },
    chat_session_get_modern_sessions() { return {}; },
    chat_session_get_legacy_sessions(sessions) { return sessions; },
    chat_session_is_minimized() { return minimized; },
    mobile_grouping_update_availability() {},
    chat_session_set_auth_view() { viewUpdates++; },
    chat_session_apply_session_update(id, payload) {
        state = payload.meta['moderator-availability'].state;
        text = payload.meta['moderator-availability'].message;
    }
};
const context = { psource_chat: chat, jQuery: jquery, console, setTimeout() {}, psource_chat_localized: { settings: {
    ajax_url: '/ajax', nonce: 'nonce', REQUEST_URI: '/', session_poll_interval_messages: 3,
    session_poll_interval_users: 5, session_poll_interval_meta: 5, session_poll_interval_invites: 3
} } };
Object.assign(chat, vm.runInNewContext('({' + source.slice(start, end) + '})', context));
chat.chat_session_message_update();
const statusRequest = requests.find(request => request.options.data.function === 'chat_availability_update');
const normalRequest = requests.find(request => request.options.data.function === 'chat_messages_update');
assert(statusRequest, 'Minimized chats need a lightweight status request.');
assert.strictEqual(statusRequest.options.data['psource-chat-sessions'].room.id, 'room');
assert(!normalRequest.options.data['psource-chat-sessions'].room, 'Message polling must remain disabled while minimized.');
statusRequest.done({ sessions: { room: { meta: { 'moderator-availability': { state: 'available', message: 'Wir sind da' } } } } });
assert.strictEqual(state, 'available');
assert.strictEqual(text, 'Wir sind da');
statusRequest.fail();
assert.strictEqual(state, 'error');
assert.strictEqual(text, 'Status nicht prüfbar');
assert.strictEqual(viewUpdates, 1, 'A failed status check must update the view.');
minimized = false;
statusRequest.done({ sessions: { room: { meta: { 'moderator-availability': { state: 'waiting', message: 'Alt' } } } } });
assert.strictEqual(state, 'error', 'A late minimized response must not overwrite an expanded chat.');
const applyStart = source.indexOf('    chat_session_apply_session_update: function');
const applyEnd = source.indexOf('    chat_session_message_update_modern: function', applyStart);
chat.chat_session_get_session_by_id = () => session;
Object.assign(chat, vm.runInNewContext('({' + source.slice(applyStart, applyEnd) + '})', context));
chat.chat_session_apply_session_update('room', { meta: { 'moderator-availability': { state: 'available', message: '<b>Hallo</b>' } } }, {});
assert.strictEqual(state, 'available');
assert.strictEqual(text, '<b>Hallo</b>', 'Status text must be inserted as text, not HTML.');
assert.strictEqual(viewUpdates, 2, 'A status update must refresh the existing authorization view.');

const groupStart = source.indexOf('    mobile_grouping_update_availability: function');
const groupEnd = source.indexOf('    mobile_grouping_expand: function', groupStart);
let mobileState, mobileText, mobileHidden;
const mobileIndicator = {
    prop(name, value) { mobileHidden = value; return this; },
    attr(name, value) { mobileState = value; return this; },
    text(value) { mobileText = value; return this; }
};
chat.mobile_group = { minimized: true, items: { room: {
    box: { find() { return { first() { return { length: 1, attr() { return state; }, text() { return text; } }; } }; } },
    tab: { find() { return mobileIndicator; } }
} } };
chat.mobile_grouping_contains = id => id === 'room';
Object.assign(chat, vm.runInNewContext('({' + source.slice(groupStart, groupEnd) + '})', context));
chat.mobile_grouping_update_availability('room');
assert.strictEqual(mobileText, '<b>Hallo</b>', 'The grouped mobile tab must show the status as text.');
assert.strictEqual(mobileState, 'available');
assert.strictEqual(mobileHidden, false);
assert.strictEqual(chat.chat_session_is_minimized('room'), true, 'A minimized mobile group counts as minimized even when its panel does not.');
chat.mobile_group.minimized = false;
assert.strictEqual(chat.chat_session_is_minimized('room'), false);

const ackStart = source.indexOf('    chat_session_acknowledge_messages: function');
const ackEnd = source.indexOf('    chat_session_messages_send: function', ackStart);
chat.send_data = { room: { one: 'sent', two: 'waiting' } };
Object.assign(chat, vm.runInNewContext('({' + source.slice(ackStart, ackEnd) + '})', context));
chat.chat_session_acknowledge_messages({ room: { one: true, two: false } });
assert.deepStrictEqual(chat.send_data.room, { two: 'waiting' }, 'A partial failure must not resend messages already saved.');
const uploadSource = fs.readFileSync(require('path').join(__dirname, '../js/psource-chat-upload.js'), 'utf8');
const uploadStart = uploadSource.indexOf('        uploadSingleFile: function');
const uploadEnd = uploadSource.indexOf('        /**\n         * Upload-Vorschau', uploadStart);
assert(uploadStart >= 0 && uploadEnd > uploadStart);
const uploadContext = {
    FormData: class { append() {} },
    psource_chat_localized: { nonce: 'nonce', ajax_url: '/ajax' },
    $: { ajax(options) { options.error({ responseJSON: { data: 'Warte auf Moderator' } }, 'error', 'Forbidden'); } }
};
const upload = vm.runInNewContext('({' + uploadSource.slice(uploadStart, uploadEnd) + '})', uploadContext);
upload.uploadSingleFile({ file: {}, sessionId: 'room' }).then(
    () => { throw new Error('Rejected uploads must not succeed.'); },
    error => { assert.strictEqual(error.message, 'Warte auf Moderator', 'The upload must show the server error, not a generic network error.'); }
).then(() => console.log('Moderator availability client checks passed.')).catch(error => { console.error(error); process.exitCode = 1; });
