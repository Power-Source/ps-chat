// Run with: node tests/mobile-shortcode-client.js
const assert = require('assert');
const fs = require('fs');
const path = require('path');
const vm = require('vm');

const source = fs.readFileSync(path.join(__dirname, '../js/psource-chat-admin-tinymce.js'), 'utf8');
const fields = [
	{ name: 'chat[mobile_styles][box_width]', type: 'size', value: '300px' },
	{ name: 'chat[mobile_styles][box_border_color]', type: 'color', value: '#abcdef' },
	{ name: 'chat[mobile_styles][row_font_family]', type: 'font', value: 'Arial' },
	{ name: 'chat[mobile_styles][box_height]', type: 'size', value: '' }
];
const handlers = {};
const document = {};
const textarea = { value: 'Text [chat id="page-1" mobile_style_box_width="300px" mobile_style_box_border_color="#12345680" mobile_style_row_font_family="Arial" ]' };
const oldShortcode = textarea.value.substring(5);
const alerts = [];
const window = {
	parent: { document: { getElementById: () => textarea }, tb_remove() {} },
	psource_chat_shortcode_str: oldShortcode,
	alert(message) { alerts.push(message); }
};

function $(target) {
	if (target === document) return { ready(callback) { callback(); } };
	if (target === window) return { on(name, callback) { handlers[name] = callback; } };
	if (typeof target === 'string') {
		if (target.startsWith('[name^=')) return {
			each(callback) {
				for (const field of fields) if (callback.call(field) === false) break;
			}
		};
		if (target === 'input#insert' || target === 'input#reset') return {
			on(name, callback) { handlers[target] = callback; }
		};
		return { val() { return undefined; } };
	}
	return {
		val(value) {
			if (value === undefined) return target.value;
			target.value = value;
			return this;
		},
		attr(name) { return name === 'data-psource-mobile-style-type' ? target.type : undefined; },
		trigger(name) { target.lastEvent = name; return this; },
		parents() { return { prop() {} }; }
	};
}

const context = {
	document,
	window,
	jQuery: $,
	psource_chat_current_options: { id: 'page-1' },
	psource_chat_default_options: { mobile_styles: '300px,#abcdef' },
	psource_chat_shortcode_pairs: {
		mobile_style_box_width: '300px',
		mobile_style_box_border_color: '#12345680',
		mobile_style_row_font_family: 'Arial'
	},
	psourceChatTinyMCE: { invalidMobileStyle: 'Ungültiger Wert' }
};
vm.runInNewContext(source, context);
handlers.load();
assert.strictEqual(fields[0].value, '300px');
assert.strictEqual(fields[1].value, '#12345680');
assert.strictEqual(fields[1].lastEvent, 'psource-chat-color-set');
assert.strictEqual(fields[3].value, '', 'Inherited fields must not be filled with chat defaults.');
const click = () => handlers['input#insert']({ preventDefault() {} });
click();
assert.strictEqual(textarea.value, 'Text [chat id="page-1" mobile_style_box_width="300px" mobile_style_box_border_color="#12345680" mobile_style_row_font_family="Arial" ]');
fields[0].value = '';
fields[1].value = '#abcdef00';
click();
assert(!textarea.value.includes('mobile_style_box_width='), 'Cleared fields must inherit.');
assert(textarea.value.includes('mobile_style_box_border_color="#abcdef00"'));
assert(!textarea.value.includes('mobile_styles='), 'The obsolete array attribute must not be serialized.');
const beforeInvalid = textarea.value;
fields[0].value = '1px" injected="yes';
click();
assert.strictEqual(textarea.value, beforeInvalid, 'Invalid values must not modify the shortcode.');
assert.deepStrictEqual(alerts, ['Ungültiger Wert']);
fields[0].value = '2001px';
click();
assert.strictEqual(textarea.value, beforeInvalid, 'Out-of-range sizes must not modify the shortcode.');
fields[0].value = '';
fields[2].value = null;
click();
assert.strictEqual(textarea.value, beforeInvalid, 'An unknown saved select value must be reported.');
assert.strictEqual(alerts.length, 3);
window.psource_chat_shortcode_str = beforeInvalid.substring(5);
handlers['input#reset']({ preventDefault() {} });
assert.strictEqual(textarea.value, 'Text [chat id="page-1" ]', 'Reset must remove individual mobile styles.');
console.log('Mobile shortcode client checks passed.');
