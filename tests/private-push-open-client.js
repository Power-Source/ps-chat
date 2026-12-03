// Run with: node tests/private-push-open-client.js
const assert = require('assert');
const fs = require('fs');
const path = require('path');
const vm = require('vm');
const source = fs.readFileSync(path.join(__dirname, '../js/psource-chat.js'), 'utf8');
const start = source.indexOf('    open_push_chat: function');
const end = source.indexOf('    chat_session_message_update: function', start);
assert(start >= 0 && end > start);
let opened = '';
let replaced = '';
let box = false;
const context = {
    URL,
    document: { getElementById: () => box ? {} : null },
    window: {
        location: { href: 'https://example.test/chat?x=1&psource_chat_open=private-target' },
        history: { state: null, replaceState: (state, title, url) => { replaced = url; } }
    }
};
context.psource_chat = vm.runInNewContext('({' + source.slice(start, end) + '})', context);
const chat = context.psource_chat;
chat.push_open_chat = 'private-target';
chat.settings = { sessions: {} };
chat.chat_session_site_max = id => { opened = id; };
chat.open_push_chat();
assert.strictEqual(chat.push_open_chat, 'private-target', 'Wait until the requested chat has loaded.');
chat.settings.sessions['private-target'] = { session_type: 'site' };
box = true;
chat.open_push_chat();
assert.strictEqual(opened, '', 'Never open a non-private session.');
chat.settings.sessions['private-target'].session_type = 'private';
chat.open_push_chat();
assert.strictEqual(opened, 'private-target');
assert.strictEqual(chat.push_open_chat, '');
assert.strictEqual(replaced, 'https://example.test/chat?x=1');
console.log('Private push opening client checks passed.');
