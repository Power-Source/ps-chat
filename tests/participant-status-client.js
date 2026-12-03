// Run with: node tests/participant-status-client.js
const assert = require('assert');
const fs = require('fs');
const path = require('path');
const vm = require('vm');
const source = fs.readFileSync(path.join(__dirname, '../js/psource-chat.js'), 'utf8');
const start = source.indexOf('    chat_session_add_user_to_list: function');
const end = source.indexOf('    chat_session_remove_user_from_list: function', start);
const statusStart = source.indexOf('    chat_process_user_status_change: function');
const statusEnd = source.indexOf('    update_profile_status_widgets: function', statusStart);
assert(start >= 0 && end > start && statusStart >= 0 && statusEnd > statusStart);

let items = [];
let request;
let errors = [];
let widgetValue;
let messageValue = '';
class Element {
    constructor(tag, attributes = {}) {
        this.tag = tag;
        this.attributes = attributes;
        this.handlers = {};
        this.elements = [];
        this.dataValues = {};
        this.styles = {};
        this.length = 1;
        this[0] = this;
    }
    addClass() { return this; }
    removeClass() { return this; }
    attr(key, value) { if (value === undefined) return this.attributes[key]; this.attributes[key] = value; return this; }
    data(key, value) { if (value === undefined) return this.dataValues[key]; this.dataValues[key] = value; return this; }
    append(...elements) { this.elements.push(...elements); return this; }
    appendTo(parent) { parent.append(this); return this; }
    text(value) { this.attributes.text = value; return this; }
    on(name, callback) { this.handlers[name] = callback; return this; }
    off() { return this; }
    prop(name, value) { if (value === undefined) return this[name]; this[name] = value; return this; }
    empty() { this.elements = []; return this; }
    children() { return { length: this.elements.length }; }
    css(values) { Object.assign(this.styles, values); return this; }
    find() { return empty; }
    filter() { return this; }
    first() { return this; }
    last() { return this; }
    querySelector() { return { getBoundingClientRect: () => ({ top: 10, bottom: 30, right: 100 }) }; }
    contains(target) { return target === this; }
    getBoundingClientRect() {
        return this.tag === 'details'
            ? { left: 0, top: 0, width: 120, height: 100 }
            : { left: 20, top: 30, bottom: 50, right: 100 };
    }
    trigger() { return this; }
    val(value) { if (value === undefined) return this.value; this.value = value; widgetValue = value; return this; }
}
const empty = new Element('empty');
empty.length = 0;
const list = new Element('ul');
list.append = function (item) { items.push(item); return this; };
const box = new Element('box');
box.clientWidth = 200;
box.clientHeight = 250;
box.clientLeft = 0;
box.clientTop = 0;
function jquery(selector, attributes) {
    if (selector instanceof Element) return selector;
    if (selector === context.window) return new Element('window');
    if (selector.startsWith('<')) return new Element(selector.slice(1, -1), attributes);
    if (selector.includes('li#psource-chat-user-')) return empty;
    if (selector.includes('ul.psource-chat-')) return list;
    if (selector === 'div.psource-chat-box details.psource-chat-participant-menu[open]') {
        return { not() { return { prop() {} }; } };
    }
    if (selector === '#psource-chat-box-room') return box;
    if (selector === '#psource-chat-box-room textarea.psource-chat-send') {
        const textarea = new Element('textarea');
        textarea.val = function (value) { if (value === undefined) return messageValue; messageValue = value; return this; };
        return textarea;
    }
    if (selector === 'select.psource-chat-status-widget') {
        const widget = new Element('select');
        widget.length = 0;
        return widget;
    }
    return empty;
}
jquery.ajax = options => { request = options; };
const session = {
    users_list_position: 'above', users_list_show: 'name', session_type: 'site',
    users_list_context_actions: { wordpress: ['status'], public_user: ['status'] }
};
const windowEvents = {};
const documentEvents = {};
const context = {
    jQuery: jquery,
    window: {
        innerWidth: 800, innerHeight: 600, alert: message => errors.push(message),
        addEventListener(name, callback) { windowEvents[name] = callback; },
        removeEventListener(name, callback) { if (windowEvents[name] === callback) delete windowEvents[name]; }
    },
    document: {
        addEventListener(name, callback) { documentEvents[name] = callback; },
        removeEventListener(name, callback) { if (documentEvents[name] === callback) delete documentEvents[name]; }
    },
    setTimeout, clearTimeout,
    psource_chat_localized: { settings: {
        ajax_url: '/ajax', nonce: 'nonce', REQUEST_URI: '/',
        participant_menu: {
            title: 'Actions', mention: 'Mention', status: 'Chat status', empty: 'None', invite: 'Invite',
            status_error: 'Status failed', statuses: { available: 'Online', unavailable: 'Away', away: 'Offline', custom: 'Custom' }
        }
    } }
};
context.psource_chat = vm.runInNewContext('({' + source.slice(start, end) + source.slice(statusStart, statusEnd) + '})', context);
const chat = context.psource_chat;
chat.settings = { auth: { type: 'wordpress', auth_hash: 'self', chat_status: 'available' } };
chat.chat_session_get_session_by_id = () => session;
chat.update_profile_status_widgets = () => {};
chat.persist_auth_cookie = () => {};
function add(hash, type) {
    chat.chat_session_add_user_to_list('room', { auth_hash: hash, name: hash, user_type: type }, 'users');
    return items[items.length - 1];
}
function menu(item) { return item.data('participantMenu'); }
function open(item) {
    const details = menu(item);
    details.open = true;
    details.handlers.toggle.call(details);
    return details.elements[1].elements;
}
const own = add('self', 'wordpress');
let entries = open(own);
let status = entries[0];
let select = status.elements[1];
assert.deepStrictEqual(select.elements.map(option => option.attributes.text), ['Online', 'Away', 'Offline', 'Custom']);
assert.strictEqual(status.elements[0].attributes.class, 'psource-chat-ab-icon psource-chat-ab-icon-available');
assert.strictEqual(select.val(), 'available');
assert.strictEqual(entries[1].attributes.text, '@: Mention');
assert.strictEqual(own.elements[0].attributes['aria-expanded'], 'true');
assert.strictEqual(menu(own).elements[0].attributes.text, undefined, 'The menu must not render an ellipsis.');
assert(box.elements.includes(menu(own)), 'The menu must be attached to the chat box, outside the scrolling participant list.');
assert.strictEqual(menu(own).styles.left, '0px');
assert.strictEqual(menu(own).styles.top, '20px');
assert.strictEqual(menu(own).elements[1].styles.maxHeight, '250px', 'Menu height must be bounded by the chat box.');
assert(windowEvents.scroll && documentEvents.click, 'Opening must listen for scrolling and outside clicks.');
documentEvents.click({ target: new Element('outside') });
assert(!menu(own).open, 'Clicking outside closes the participant menu.');
menu(own).handlers.toggle.call(menu(own));
assert(!windowEvents.scroll && !documentEvents.click, 'Closing must remove positioning and outside-click listeners.');
entries = open(own);
select = entries[0].elements[1];
entries[1].handlers.click();
assert.strictEqual(messageValue, '@self ', 'The menu must preserve mentioning a participant.');
select.val('away');
select.handlers.change.call(select);
assert.strictEqual(request.data.function, 'chat_update_user_status');
assert.strictEqual(request.data['psource-chat-user-status'], 'away');
request.success({ success: true, data: { status: 'away' } });
assert.strictEqual(chat.settings.auth.chat_status, 'away');
entries = open(own);
select = entries[0].elements[1];
assert.strictEqual(select.val(), 'away');
select.val('unavailable');
select.handlers.change.call(select);
request.success({ success: false });
assert.strictEqual(chat.settings.auth.chat_status, 'away');
assert.strictEqual(widgetValue, 'away');
assert.deepStrictEqual(errors, ['Status failed']);
select.val('unavailable');
select.handlers.change.call(select);
request.error();
assert.deepStrictEqual(errors, ['Status failed', 'Status failed']);
assert(!menu(add('other', 'wordpress')), 'A self-only action must not create a menu for other participants.');
session.users_list_context_actions.wordpress = ['status', 'invite'];
let invited;
chat.chat_process_private_invite = hash => { invited = hash; };
entries = open(add('other', 'wordpress'));
assert.deepStrictEqual(entries.map(button => button.attributes.text), ['Invite', '@: Mention'], 'Other participants must not receive personal status controls.');
entries[0].handlers.click();
assert.strictEqual(invited, 'other');
entries = open(add('self', ''));
assert.strictEqual(entries.length, 2, 'Legacy own invitation records must still allow changing status.');
session.users_list_context_actions.wordpress = [];
const noMenu = add('self', 'wordpress');
assert(!menu(noMenu), 'The setting must disable the own status menu.');
noMenu.elements[0].handlers.click({ preventDefault() {} });
assert.strictEqual(messageValue, '@self  @self ', 'Clicking without a menu must still insert a mention.');
chat.settings.auth = { type: 'public_user', auth_hash: 'guest' };
assert(!menu(add('guest', 'public_user')), 'Guests must not get a member status menu.');
console.log('Participant status menu checks passed.');
