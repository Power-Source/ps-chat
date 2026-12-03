// Run with: node tests/emoji-position-client.js
const assert = require('assert');
const fs = require('fs');
const path = require('path');
const vm = require('vm');
const source = fs.readFileSync(path.join(__dirname, '../js/psource-chat.js'), 'utf8');
const start = source.indexOf('function psourceChatPositionEmojiPicker(');
const end = source.indexOf("\nif (typeof window !== 'undefined')", start);
assert(start >= 0 && end > start);
const context = { window: { innerWidth: 400, innerHeight: 600 }, document: { documentElement: {} } };
const position = vm.runInNewContext('(' + source.slice(start, end) + ')', context);
function fixture(rect, width) {
    const picker = { style: {}, getBoundingClientRect() { return { height: Math.min(300, parseFloat(this.style.maxHeight)) }; } };
    const trigger = { getBoundingClientRect() { return rect; }, closest() { return { getBoundingClientRect() { return { width }; } }; } };
    position(picker, trigger);
    return picker.style;
}
let style = fixture({ left: 310, top: 550, bottom: 570 }, 250);
assert.strictEqual(style.width, '250px');
assert.strictEqual(style.left, '142px');
assert.strictEqual(style.top, '246px', 'Picker opens directly above the trigger.');
style = fixture({ left: 5, top: 40, bottom: 60 }, 300);
assert.strictEqual(style.top, '64px', 'Picker opens below when there is too little space above.');
context.window.innerWidth = 180;
context.window.innerHeight = 200;
style = fixture({ left: 5, top: 150, bottom: 170 }, 300);
assert.strictEqual(style.width, '164px', 'Picker fits narrow viewports.');
assert.strictEqual(style.maxHeight, '142px', 'Picker is limited by the available height.');
assert.strictEqual(style.minWidth, '0', 'Mobile CSS must not force a wider picker.');

const styleStart = source.indexOf('function psourceChatPrepareEmojiPicker(picker, chatBox)');
const styleEnd = source.indexOf('function psourceChatPositionEmojiPicker(', styleStart);
assert(styleStart >= 0 && styleEnd > styleStart);
const customProperties = {};
const customClasses = new Set();
const body = {};
const styleContext = { document: { body }, window: { getComputedStyle(box) { return { getPropertyValue(name) { return box[name] || ''; } }; } } };
const preparePicker = vm.runInNewContext('(' + source.slice(styleStart, styleEnd) + ')', styleContext);
const overlay = {
    parentElement: body,
    classList: { toggle(name, enabled) { if (enabled) customClasses.add(name); else customClasses.delete(name); } },
    style: {
        setProperty(name, value) { customProperties[name] = value; },
        removeProperty(name) { delete customProperties[name]; }
    }
};
preparePicker(overlay, { '--psource-chat-emoji-background': '#123456', '--psource-chat-emoji-radius': '0', '--psource-chat-emoji-search-color': '#fedcba' });
assert.strictEqual(customProperties['--psource-chat-emoji-background'], '#123456', 'The detached overlay must receive the originating chat style.');
assert.strictEqual(customProperties['--psource-chat-emoji-radius'], '0', 'An explicit zero radius must be retained.');
assert(customClasses.has('psource-chat-emoji-has-search-color'), 'An explicit search color must enable its override.');
preparePicker(overlay, { '--psource-chat-emoji-border': '#abcdef' });
assert.strictEqual(customProperties['--psource-chat-emoji-border'], '#abcdef', 'Another chat must receive its own overlay style.');
assert(!('--psource-chat-emoji-background' in customProperties), 'Styles from the previous chat must not leak into the overlay.');
assert(!customClasses.has('psource-chat-emoji-has-search-color'), 'An unset search color must preserve the theme default.');
console.log('Emoji position checks passed.');
