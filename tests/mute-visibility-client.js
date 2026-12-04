// Run with: node tests/mute-visibility-client.js
const assert = require('assert');
const fs = require('fs');
const vm = require('vm');
const source = fs.readFileSync(require('path').join(__dirname, '../js/psource-chat.js'), 'utf8');
const start = source.indexOf('    chat_session_apply_session_update: function');
const end = source.indexOf('    // Called to dynamically add new private chats', start);
assert(start >= 0 && end > start);

let rows = ['old content'];
let error = '';
let errorVisible = false;
const pending = [];
const session = { id: 'room', last_row_id: 8, moderator: 'yes', box_sound: 'disabled' };
const jquery = function (selector) {
    return {
        length: selector.includes('div.psource-chat-row') ? rows.length : 1,
        empty() { rows = []; return this; },
        html(value) { error = value; return this; },
        show() { errorVisible = true; return this; },
        hide() { errorVisible = false; return this; }
    };
};
jquery.ajax = function () {
    const request = {};
    pending.push(request);
    return {
        done(callback) { request.done = callback; return this; },
        fail(callback) { request.fail = callback; return this; }
    };
};
const psource_chat = {
    settings: { sessions: { room: session }, user: { room: {} } },
    chat_session_get_session_by_id() { return session; },
    chat_session_ensure_rest_token() { return { done(callback) { callback(); } }; },
    chat_session_get_rest_headers() { return {}; },
    chat_session_availability_error() {},
    mobile_grouping_update_availability() {},
    chat_session_process_rows(chat, incoming) { rows.push(...Object.values(incoming)); return false; },
    chat_session_click_avatar_row() {},
    chat_session_admin_row_actions() {},
    chat_session_sanction_actions() {},
    chat_session_report_actions() {}
};
const context = { psource_chat, jQuery: jquery, console, psource_chat_localized: { settings: { rest_url: '/' } } };
Object.assign(psource_chat, vm.runInNewContext('({' + source.slice(start, end) + '})', context));

psource_chat.chat_session_apply_session_update('room', { meta: { 'mute-visibility': 'first' }, rows: { 9: 'stale' } }, {});
assert.deepStrictEqual(rows, []);
assert.strictEqual(session.last_row_id, '__EMPTY__');
psource_chat.chat_session_apply_session_update('room', { meta: { 'mute-visibility': 'first' }, rows: { 9: 'visible' } }, {});
assert.deepStrictEqual(rows, ['visible']);
psource_chat.chat_session_apply_session_update('room', { meta: { 'mute-visibility': 'changed' }, rows: { 10: 'stale' } }, {});
assert.deepStrictEqual(rows, []);

const poll = () => psource_chat.chat_session_message_update_modern({ room: { id: 'room', last_row_id: 0 } }, { messages: 1, users: 0 });
poll();
poll();
pending[1].done({ data: { meta: { 'mute-visibility': 'changed' }, rows: { 10: 'new' } } });
pending[0].done({ data: { meta: { 'mute-visibility': 'first' }, rows: { 9: 'old' } } });
assert.deepStrictEqual(rows, ['new'], 'An older response must not restore stale content.');
poll();
pending[2].fail({ status: 500, responseJSON: { code: 'sanctions_unavailable', message: 'Moderation unavailable' } }, 'error', 'failed');
assert.deepStrictEqual(rows, []);
assert.strictEqual(error, 'Moderation unavailable');
assert.strictEqual(errorVisible, true);
poll();
pending[3].done({ data: { meta: { 'mute-visibility': 'changed' }, rows: { 10: 'refetched' } } });
assert.strictEqual(errorVisible, false, 'The moderation error must clear when the service recovers.');
poll();
pending[4].done({ data: { meta: { 'mute-visibility': 'changed' }, rows: { 10: 'refetched' } } });
assert.deepStrictEqual(rows, ['refetched']);
console.log('Mute visibility client checks passed.');
