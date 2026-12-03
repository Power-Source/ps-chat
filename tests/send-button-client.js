// Run with: node tests/send-button-client.js
const assert = require('assert');
const fs = require('fs');
const path = require('path');
const vm = require('vm');
const source = fs.readFileSync(path.join(__dirname, '../js/psource-chat.js'), 'utf8');
const start = source.indexOf('    chat_session_handle_send_button: function');
const next = source.indexOf('\n    },', start);
assert(start >= 0 && next > start);
let handler;
let finishUpload;
let failUpload;
let sent;
let button;
let textarea;
const box = { find() { return textarea; } };
const context = {
	PSChatUpload: {
		uploadQueue: [{ status: 'queued', chatBox: { is: value => value === box } }],
		processQueueOnSend(value, callback, onError) { assert.strictEqual(value, box); finishUpload = callback; failUpload = onError; },
		cleanMessageText(value) { return value; }
	},
	psource_chat: {
		chat_session_get_session_by_id() { return { id: 'room' }; },
		chat_session_enqueue_message(value) { sent = value; }
	}
};
context.jQuery = function (value) {
	if (value === button || value === textarea) return value;
	if (value === 'div#psource-chat-box-room') return box;
	if (typeof value === 'string' && value.includes('button.psource-chat-send-button')) return {
		length: 1,
		on(event, callback) { handler = callback; }
	};
	return { html() {} };
};
const chat = vm.runInNewContext('({' + source.slice(start, next + 6) + '})', context);
for (const inline of [true, false]) {
	sent = null;
	textarea = { value: 'Hallo', val(value) { if (value === undefined) return this.value; this.value = value; return this; }, trigger() { return this; } };
	button = {
		content: '<svg><path></path></svg>', disabled: false, attributes: {},
		html(value) { if (value === undefined) return this.content; this.content = value; return this; },
		prop(name, value) { this[name] = value; return this; },
		attr(name, value) { this.attributes[name] = value; return this; },
		removeAttr(name) { delete this.attributes[name]; return this; },
		text(value) { this.content = value; return this; },
		closest() { return { length: inline ? 1 : 0 }; }
	};
	chat.chat_session_handle_send_button('room');
	handler.call(button, { preventDefault() {} });
	assert(button.disabled && button.attributes['aria-busy'] === 'true');
	if (inline) assert.strictEqual(button.content, '<svg><path></path></svg>', 'Inline icon must remain visible during uploads.');
	finishUpload(['[upload]']);
	assert.strictEqual(sent, 'Hallo [upload]');
	assert.strictEqual(button.content, '<svg><path></path></svg>', 'Icon must be restored after uploads.');
	assert.strictEqual(button.disabled, false);
	assert(!('aria-busy' in button.attributes));
	textarea.value = 'Entwurf';
	handler.call(button, { preventDefault() {} });
	failUpload(new Error('Upload fehlgeschlagen'));
	assert.strictEqual(button.disabled, false, 'An upload failure must make the button usable again.');
	assert.strictEqual(button.content, '<svg><path></path></svg>');
	assert.strictEqual(textarea.value, 'Entwurf', 'An upload failure must preserve the draft.');
	assert(!('aria-busy' in button.attributes));
}

const uploadSource = fs.readFileSync(path.join(__dirname, '../js/psource-chat-upload.js'), 'utf8');
const uploadStart = uploadSource.indexOf('        processQueueOnSend: function');
const uploadEnd = uploadSource.indexOf('\n        },', uploadStart);
assert(uploadStart >= 0 && uploadEnd > uploadStart);
let reportedError;
const upload = {
	uploadQueue: [{ status: 'queued', chatBox: { is: value => value === box } }],
	uploadSingleFile() { return Promise.reject(new Error('Netzwerkfehler')); },
	showError(value, message) { assert.strictEqual(value, box); reportedError = message; }
};
const uploadContext = { PSChatUpload: upload, Promise, console: { error() {} } };
Object.assign(upload, vm.runInNewContext('({' + uploadSource.slice(uploadStart, uploadEnd + 10) + '})', uploadContext));
let failureCallback = false;
upload.processQueueOnSend(box, () => { throw new Error('Failure must not send a message.'); }, () => { failureCallback = true; });
setImmediate(() => {
	assert(failureCallback && reportedError.includes('Netzwerkfehler'), 'Upload errors must be reported and notify the caller.');
	assert.strictEqual(upload.uploadQueue[0].status, 'queued', 'Failed uploads must be available for retry.');
	console.log('Send button client checks passed.');
});
