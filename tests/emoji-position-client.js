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
console.log('Emoji position checks passed.');
