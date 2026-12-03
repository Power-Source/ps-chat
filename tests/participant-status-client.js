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
        this.length = 1;
        this[0] = this;
    }
    addClass() { return this; }
    attr(key, value) { if (value === undefined) return this.attributes[key]; this.attributes[key] = value; return this; }
    append(...elements) { this.elements.push(...elements); return this; }
    appendTo(parent) { parent.append(this); return this; }
    text(value) { this.attributes.text = value; return this; }
    on(name, callback) { this.handlers[name] = callback; return this; }
    prop(name, value) { if (value === undefined) return this[name]; this[name] = value; return this; }
    empty() { this.elements = []; return this; }
    children() { return { length: this.elements.length }; }
    css() { return this; }
    find() { return empty; }
    filter() { return this; }
    first() { return this; }
    last() { return this; }
    querySelector() { return { getBoundingClientRect: () => ({ top: 10, bottom: 30, right: 100 }) }; }
    getBoundingClientRect() { return { top: 10, bottom: 30, right: 100 }; }
    trigger() { return this; }
    val(value) { widgetValue = value; return this; }
}
const empty = new Element('empty');
empty.length = 0;
const list = new Element('ul');
list.append = function (item) { items.push(item); return this; };
function jquery(selector, attributes) {
    if (selector instanceof Element) return selector;
    if (selector.startsWith('<')) return new Element(selector.slice(1, -1), attributes);
    if (selector.includes('li#psource-chat-user-')) return empty;
    if (selector.includes('ul.psource-chat-')) return list;
    if (selector === 'div.psource-chat-box details.psource-chat-participant-menu[open]') {
        return { not() { return { prop() {} }; } };
    }
    if (selector === '#psource-chat-box-room') return new Element('box');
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
const context = {
    jQuery: jquery,
    window: { innerWidth: 800, innerHeight: 600, alert: message => errors.push(message) },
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
function menu(item) { return item.elements.find(element => element.tag === 'details'); }
function open(item) {
    const details = menu(item);
    details.open = true;
    details.handlers.toggle.call(details);
    return details.elements[1].elements.filter(element => element.tag === 'button');
}
const own = add('self', 'wordpress');
let buttons = open(own);
assert.deepStrictEqual(buttons.map(button => button.attributes.text), ['Online', 'Away', 'Offline', 'Custom', 'Mention']);
assert.strictEqual(own.elements[0].attributes['aria-expanded'], 'true');
assert.strictEqual(menu(own).elements[0].attributes.text, undefined, 'The menu must not render an ellipsis.');
buttons[4].handlers.click();
assert.strictEqual(messageValue, '@self ', 'The menu must preserve mentioning a participant.');
assert.strictEqual(buttons[0].attributes['aria-pressed'], 'true');
buttons[2].handlers.click();
assert.strictEqual(request.data.function, 'chat_update_user_status');
assert.strictEqual(request.data['psource-chat-user-status'], 'away');
request.success({ success: true, data: { status: 'away' } });
assert.strictEqual(chat.settings.auth.chat_status, 'away');
buttons = open(own);
assert.strictEqual(buttons[2].attributes['aria-pressed'], 'true');
buttons[1].handlers.click();
request.success({ success: false });
assert.strictEqual(chat.settings.auth.chat_status, 'away');
assert.strictEqual(widgetValue, 'away');
assert.deepStrictEqual(errors, ['Status failed']);
buttons[1].handlers.click();
request.error();
assert.deepStrictEqual(errors, ['Status failed', 'Status failed']);
assert(!menu(add('other', 'wordpress')), 'A self-only action must not create a menu for other participants.');
session.users_list_context_actions.wordpress = ['status', 'invite'];
let invited;
chat.chat_process_private_invite = hash => { invited = hash; };
buttons = open(add('other', 'wordpress'));
assert.deepStrictEqual(buttons.map(button => button.attributes.text), ['Invite', 'Mention'], 'Other participants must not receive personal status controls.');
buttons[0].handlers.click();
assert.strictEqual(invited, 'other');
buttons = open(add('self', ''));
assert.strictEqual(buttons.length, 5, 'Legacy own invitation records must still allow changing status.');
session.users_list_context_actions.wordpress = [];
const noMenu = add('self', 'wordpress');
assert(!menu(noMenu), 'The setting must disable the own status menu.');
noMenu.elements[0].handlers.click({ preventDefault() {} });
assert.strictEqual(messageValue, '@self  @self ', 'Clicking without a menu must still insert a mention.');
chat.settings.auth = { type: 'public_user', auth_hash: 'guest' };
assert(!menu(add('guest', 'public_user')), 'Guests must not get a member status menu.');
console.log('Participant status menu checks passed.');
