// Run with: node tests/participant-menu-client.js
const assert = require('assert');
const fs = require('fs');
const vm = require('vm');
const path = require('path');
const source = fs.readFileSync(path.join(__dirname, '../js/psource-chat.js'), 'utf8');
const start = source.indexOf('    chat_session_bind_participant_menu: function');
const end = source.indexOf('    chat_session_remove_user_from_list: function', start);
assert(start >= 0 && end > start);

let time = 0;
let nextTimer = 1;
const timers = new Map();
function tick(ms) {
    const target = time + ms;
    while (true) {
        const due = [...timers.entries()].filter(([, timer]) => timer.at <= target).sort((a, b) => a[1].at - b[1].at)[0];
        if (!due) break;
        time = due[1].at;
        timers.delete(due[0]);
        due[1].callback();
    }
    time = target;
}
const context = {
    setTimeout(callback, delay) {
        const id = nextTimer++;
        timers.set(id, { callback, at: time + delay });
        return id;
    },
    clearTimeout(id) { timers.delete(id); }
};
const chat = vm.runInNewContext('({' + source.slice(start, end) + '})', context);
function fixture() {
    const handlers = {};
    const link = {
        addClass() { return this; },
        on(names, handler) {
            names.split(' ').forEach(name => { (handlers[name] ||= []).push(handler); });
            return this;
        },
        trigger(name) { fire(name); return this; }
    };
    const menu = {
        open: false,
        handlers: {},
        on(name, handler) { this.handlers[name] = handler; return this; },
        prop(name, value) { if (value === undefined) return this[name]; this[name] = value; return this; }
    };
    chat.chat_session_bind_participant_menu(link, menu);
    function fire(name, touches = [], key) {
        const event = {
            key,
            originalEvent: { touches },
            prevented: false,
            stopped: false,
            preventDefault() { this.prevented = true; },
            stopImmediatePropagation() { this.stopped = true; }
        };
        for (const handler of handlers[name] || []) {
            handler(event);
            if (event.stopped) break;
        }
        return event;
    }
    return { menu, fire };
}
const touch = (x, y) => [{ clientX: x, clientY: y }];
let test = fixture();
assert(test.fire('click').prevented, 'Clicking a participant must prevent navigation.');
assert(test.menu.open, 'Clicking a participant opens the menu.');
test.fire('click');
assert(!test.menu.open, 'Clicking the same participant closes the menu.');
assert(test.fire('keydown', [], ' ').prevented, 'Space must activate the menu button.');
assert(test.menu.open, 'Space opens the participant menu.');
assert(test.fire('keydown', [], 'Escape').prevented, 'Escape on the trigger must be handled.');
assert(!test.menu.open, 'Escape on the trigger closes the menu.');
test.fire('click');
let escaped = false;
test.menu.handlers.keydown({ key: 'Escape', preventDefault() { escaped = true; } });
assert(escaped && !test.menu.open, 'Escape closes the menu.');
assert(test.fire('contextmenu').prevented, 'Right-click must suppress the browser menu.');
assert(test.menu.open, 'Right-click opens the participant menu.');
test.menu.open = false;
test.fire('touchstart', touch(20, 20));
tick(599);
assert(!test.menu.open, 'The menu must not open before the hold threshold.');
tick(1);
assert(test.menu.open, 'Holding a participant opens the menu.');
test.fire('touchend');
assert(test.fire('click').prevented, 'The synthetic click after a hold must be suppressed.');
assert(test.menu.open, 'The synthetic click must not close the menu.');
test.fire('touchstart', touch(20, 20));
test.fire('touchend');
test.fire('click');
assert(!test.menu.open, 'A subsequent short tap toggles the menu.');

test = fixture();
test.fire('touchstart', touch(20, 20));
test.fire('touchmove', touch(31, 20));
tick(700);
assert(!test.menu.open, 'Scrolling or dragging cancels a hold.');
test.fire('touchstart', touch(20, 20));
test.fire('touchcancel');
tick(700);
assert(!test.menu.open, 'A cancelled touch must not open the menu.');
test.fire('touchstart', [touch(1, 1)[0], touch(2, 2)[0]]);
tick(700);
assert(!test.menu.open, 'A multi-touch gesture must not open the menu.');
test.fire('touchstart', touch(20, 20));
test.fire('contextmenu', touch(20, 20));
assert(test.menu.open, 'A native touch context-menu event opens the participant menu.');
test.fire('touchend');
test.fire('click');
assert(test.menu.open, 'A synthetic click after the native context menu must not close it.');
console.log('Participant menu gesture checks passed.');
