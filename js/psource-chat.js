/**
 * PSOURCE   WordPress Chat plugin javascript
 *
 * @author    Paul Menard <paul@incsub.com>
 * @since    2.0.0
 */
//"use strict";
var psource_chat = jQuery.extend(psource_chat || {}, {
    settings: {},
    pids: {},
    errors: {},
    timers: {},
    send_data: {},
    rest_state: {},
//	init_users: true,
    popouts: {},
    bound: false,
    isPlaceholderSupported: true,
    Sounds: [],
    mobile_group: { items: {}, active: '', minimized: null, container: null },
    push_open_chat: '',
    init: function () {
        var requestedChat = new URLSearchParams(window.location.search).get('psource_chat_open') || '';
        psource_chat.push_open_chat = /^private-[a-zA-Z0-9_-]+$/.test(requestedChat) && requestedChat.length <= 40 ? requestedChat : '';

        if ((psource_chat_localized['settings']['session_poll_interval_messages'] == undefined) || (psource_chat_localized['settings']['session_poll_interval_messages'] < 1)) {
            psource_chat_localized['settings']['session_poll_interval_messages'] = 1;
        }
        if ((psource_chat_localized['settings']['session_poll_interval_invites'] == undefined) || (psource_chat_localized['settings']['session_poll_interval_invites'] < 1)) {
            psource_chat_localized['settings']['session_poll_interval_invites'] = 3;
        }
        if ((psource_chat_localized['settings']['session_poll_interval_meta'] == undefined) || (psource_chat_localized['settings']['session_poll_interval_meta'] < 1)) {
            psource_chat_localized['settings']['session_poll_interval_meta'] = 5;
        }
        if ((psource_chat_localized['settings']['session_poll_interval_users'] == undefined) || (psource_chat_localized['settings']['session_poll_interval_users'] < 1)) {
            psource_chat_localized['settings']['session_poll_interval_user'] = 5;
        }

        jQuery(window).off('resize.psourceChatLayout').on('resize.psourceChatLayout', function () {
            clearTimeout(psource_chat.timers.mobile_layout);
            psource_chat.timers.mobile_layout = setTimeout(function () {
                psource_chat.chat_session_size_box();
            }, 120);
        });
        //console.log('wp_is_mobile['+psource_chat_localized['settings']['wp_is_mobile']+']');

        psource_chat_localized['settings']['screen_width'] = jQuery(window).width();
        psource_chat_localized['settings']['screen_height'] = jQuery(window).height();
        //console.log('screen_width['+psource_chat_localized['settings']['screen_width']+'] screen_height['+psource_chat_localized['settings']['screen_height']+']');

        psource_chat.isPlaceholderSupported = 'placeholder' in document.createElement('input');

        psource_chat.settings['sessions'] = {};
        if (psource_chat_localized['sessions'] != undefined) {
            for (var chat_id in psource_chat_localized['sessions']) {
                if (!psource_chat_localized['sessions'].hasOwnProperty(chat_id)) continue;

                psource_chat.settings['sessions'][chat_id] = psource_chat_localized['sessions'][chat_id];

                // Set this flag on initial page load. Prevents the ping sound.
                psource_chat.settings['sessions'][chat_id]['has_send_message'] = true;
            }
        }

        psource_chat.settings['user'] = {};
        if (psource_chat_localized['user'] != undefined) {
            //psource_chat.settings['user'] = psource_chat_localized['user'];
            for (var chat_id in psource_chat_localized['user']) {
                if (!psource_chat_localized['user'].hasOwnProperty(chat_id)) continue;

                psource_chat.settings['user'][chat_id] = psource_chat_localized['user'][chat_id];
            }
        }
        psource_chat.cookie('psource-chat-user', JSON.stringify(psource_chat.settings['user']), {
            path: psource_chat_localized['settings']['cookiepath'],
            domain: psource_chat_localized['settings']['cookie_domain']
        });

        psource_chat.settings['auth'] = {};
        if ((psource_chat_localized['auth'] != 'undefined' ) /*&& (!jQuery.isEmptyObject(psource_chat_localized['auth'])) */) {
            if (psource_chat_localized['auth']['type'] != 'invalid') {
                psource_chat.settings['auth'] = psource_chat_localized['auth'];
            }
        } else {
            var auth_cookie = psource_chat.cookie('psource-chat-auth');
            if ((auth_cookie != undefined) && (!jQuery.isEmptyObject(auth_cookie))) {
                psource_chat.settings['auth'] = JSON.parse(auth_cookie);
            }
        }
        psource_chat.cookie('psource-chat-auth', JSON.stringify(psource_chat.settings['auth']), {
            path: psource_chat_localized['settings']['cookiepath'],
            domain: psource_chat_localized['settings']['cookie_domain']
        });

        if (psource_chat.settings['auth']['rest_tokens'] == undefined) {
            psource_chat.settings['auth']['rest_tokens'] = {};
        }

        psource_chat.rest_state['token_requests'] = {};
        psource_chat.rest_state['send_requests'] = {};
        psource_chat.rest_state['revoke_request'] = '';

        //var auth_cookie = psource_chat.cookie('psource-chat-auth');
        //var auth_cookie_parsed = JSON.parse(auth_cookie);

        psource_chat.timers['messages'] = 0;
        psource_chat.timers['invites'] = 0;
        psource_chat.timers['meta'] = 0;
        psource_chat.timers['users'] = 0;

        psource_chat.pids['chat_session_message_update'] = '';
        psource_chat.pids['chat_sessions_init'] = '';
        psource_chat.pids['chat_session_messages_send'] = '';

        psource_chat.errors['chat_session_message_update'] = 0;
        psource_chat.errors['chat_sessions_init'] = 0;
        psource_chat.errors['chat_session_messages_send'] = 0;

        psource_chat.chat_privite_invite_click();
        psource_chat.chat_private_invites_init();

        // Initialize avatar fallback system
        psource_chat.init_avatar_fallbacks();

        psource_chat.chat_sessions_init();
        psource_chat.chat_session_prefetch_rest_tokens();
        //psource_chat.chat_session_message_update();
    },
    mobile_grouping_contains: function (chat_id) {
        return Object.prototype.hasOwnProperty.call(psource_chat.mobile_group.items, chat_id);
    },
    mobile_grouping_save: function () {
        var group = psource_chat.mobile_group;
        var options = {
            path: psource_chat_localized.settings.cookiepath,
            domain: psource_chat_localized.settings.cookie_domain
        };
        psource_chat.cookie('psource-chat-mobile-active', group.active, options);
        psource_chat.cookie('psource-chat-mobile-state', group.minimized ? 'min' : 'max', options);
    },
    mobile_grouping_clear_unread: function (chat_id) {
        jQuery('#psource-chat-box-' + chat_id + ' .psource-chat-title-count')
            .empty().attr('last_row_count', '0').hide();
    },
    mobile_grouping_update_availability: function (chat_id) {
        var item = psource_chat.mobile_group.items[chat_id];
        if (!item) return;
        var source = item.box.find('.psource-chat-moderator-availability').first();
        item.tab.find('.psource-chat-mobile-availability')
            .prop('hidden', !source.length)
            .attr('data-state', source.attr('data-state') || '')
            .text(source.text());
    },
    chat_session_is_minimized: function (chat_id) {
        return jQuery('#psource-chat-box-' + chat_id).hasClass('psource-chat-box-min')
            || (psource_chat.mobile_grouping_contains(chat_id) && psource_chat.mobile_group.minimized);
    },
    mobile_grouping_expand: function (chat_id) {
        var box = jQuery('#psource-chat-box-' + chat_id);
        box.removeClass('psource-chat-box-min').addClass('psource-chat-box-max');
        box.find('.psource-chat-module-min-hidden').removeClass('psource-chat-module-min-hidden').show();
        box.find('.psource-chat-min').show();
        box.find('.psource-chat-max').hide();
        box.find('li.psource-chat-actions-settings, li.psource-chat-private-invite').show();
    },
    mobile_grouping_render: function () {
        var group = psource_chat.mobile_group;
        if (!group.container) return;
        group.container.toggleClass('psource-chat-mobile-minimized', group.minimized);
        group.toggle.text(group.minimized ? psource_chat_localized.settings.mobile_chat_restore_label : psource_chat_localized.settings.mobile_chat_minimize_label)
            .attr('aria-expanded', group.minimized ? 'false' : 'true');
        var focusedTab = group.tabs.children('[role="tab"]').filter(function () {
            return this === document.activeElement;
        })[0];
        Object.keys(group.items).forEach(function (chat_id) {
            var item = group.items[chat_id];
            var selected = group.active === chat_id;
            item.tab.find('.psource-chat-mobile-tab-title').text(item.box.find('.psource-chat-title-text').first().text() || item.box.attr('aria-label'));
            psource_chat.mobile_grouping_update_availability(chat_id);
            item.box.attr('hidden', selected && !group.minimized ? null : 'hidden');
            var tabStop = focusedTab ? item.tab[0] === focusedTab : selected;
            item.tab.attr({ 'aria-selected': selected ? 'true' : 'false', tabindex: tabStop ? '0' : '-1' });
            var count = parseInt(item.box.find('.psource-chat-title-count').attr('last_row_count'), 10) || 0;
            if (item.badge.text() !== String(count)) {
                item.badge.text(count).attr('aria-label', count + ' ' + psource_chat_localized.settings.mobile_chat_unread_label);
            }
            item.badge.prop('hidden', count === 0);
        });
        if (group.items[group.active]) {
            var activeBox = group.items[group.active].box;
            var header = activeBox.find('.psource-chat-module-header').first()[0];
            var title = activeBox.find('.psource-chat-module-header-title').first()[0];
            if (header && title) {
                var headerStyle = window.getComputedStyle(header);
                var titleStyle = window.getComputedStyle(title);
                var groupWidth = window.getComputedStyle(activeBox[0]).getPropertyValue('--psource-chat-mobile-group-width').trim();
                var activeSession = psource_chat.settings.sessions[group.active];
                group.container.css({
                    width: groupWidth || '',
                    maxWidth: groupWidth ? '100%' : '',
                    left: groupWidth && activeSession && activeSession.box_position_h !== 'left' ? 'auto' : '',
                    right: groupWidth && activeSession && activeSession.box_position_h === 'left' ? 'auto' : ''
                });
                group.container[0].style.setProperty('--psource-chat-mobile-header-height', headerStyle.height);
                group.container[0].style.setProperty('--psource-chat-mobile-header-background', headerStyle.backgroundColor);
                group.container[0].style.setProperty('--psource-chat-mobile-header-color', titleStyle.color);
                group.container[0].style.setProperty('--psource-chat-mobile-header-font-family', titleStyle.fontFamily);
                group.container[0].style.setProperty('--psource-chat-mobile-header-font-size', titleStyle.fontSize);
            }
        }
        psource_chat.chat_session_size_message_list();
    },
    mobile_grouping_activate: function (chat_id) {
        var group = psource_chat.mobile_group;
        if (!psource_chat.mobile_grouping_contains(chat_id)) return;
        group.active = chat_id;
        group.restore_active = '';
        group.minimized = false;
        group.container.find('.psource-chat-actions-settings-menu').hide();
        psource_chat.mobile_grouping_clear_unread(chat_id);
        psource_chat.mobile_grouping_render();
        psource_chat.mobile_grouping_save();
    },
    mobile_grouping_minimize: function (minimized) {
        var group = psource_chat.mobile_group;
        group.minimized = minimized;
        if (minimized && group.panels[0].contains(document.activeElement)) {
            group.toggle.trigger('focus');
        }
        if (!minimized) psource_chat.mobile_grouping_clear_unread(group.active);
        psource_chat.mobile_grouping_render();
        psource_chat.mobile_grouping_save();
    },
    mobile_grouping_sync: function () {
        var group = psource_chat.mobile_group;
        var settings = psource_chat_localized.settings;
        Object.keys(group.items).forEach(function (chat_id) {
            var item = group.items[chat_id];
            if (document.documentElement.contains(item.box[0])) return;
            item.tab.remove();
            item.marker.remove();
            delete group.items[chat_id];
        });
        var boxesForLayout = jQuery('.psource-chat-box-site').not('.psource-chat-box-pop-out').filter(function () {
            return this.style.display !== 'none';
        });
        var layoutWidth = 0;
        var edgeOffsets = { left: 0, right: 0 };
        boxesForLayout.each(function () {
            var id = this.id.replace('psource-chat-box-', '');
            layoutWidth += psource_chat.mobile_grouping_contains(id)
                ? group.items[id].desktopBoxWidth : jQuery(this).outerWidth();
            var session = psource_chat.settings.sessions[id];
            if (session) {
                var side = session.box_position_h === 'left' ? 'left' : 'right';
                edgeOffsets[side] = Math.max(edgeOffsets[side], parseInt(session.box_offset_h, 10) || 0);
            }
        });
        layoutWidth += Math.max(0, boxesForLayout.length - 1) * 10 + edgeOffsets.left + edgeOffsets.right;
        var enabled = settings.mobile_chat_grouping === 'tabs'
            && (window.innerWidth <= settings.mobile_chat_grouping_breakpoint
                || (boxesForLayout.length > 1 && layoutWidth > document.documentElement.clientWidth))
            && !jQuery('body').hasClass('psource-chat-pop-out');
        if (!enabled) {
            if (!group.container) return;
            Object.keys(group.items).forEach(function (chat_id) {
                var item = group.items[chat_id];
                item.marker.parentNode.insertBefore(item.box[0], item.marker);
                item.marker.remove();
                item.box.removeClass('psource-chat-mobile-panel');
                // Native removal avoids jQuery Migrate's boolean-attribute warning for "hidden".
                item.box.each(function () {
                    this.hidden = false;
                    this.removeAttribute('aria-labelledby');
                    this.removeAttribute('tabindex');
                });
                item.box.attr('role', item.role);
                item.box.attr('style', item.style === undefined ? null : item.style);
                delete group.items[chat_id];
                if (psource_chat.settings.user[chat_id].status_max_min === 'max') {
                    psource_chat.chat_session_site_max(chat_id);
                } else {
                    psource_chat.chat_session_site_min(chat_id);
                }
            });
            group.container.remove();
            group.container = null;
            psource_chat.chat_session_set_auth_view();
            return;
        }
        // chat_init reveals startup placeholders before they can be grouped.
        var boxes = jQuery('.psource-chat-box-site').not('.psource-chat-box-pop-out').filter(function () {
            return this.style.display !== 'none';
        });
        if (!boxes.length && !group.container) return;
        if (!group.container) {
            group.container = jQuery('<div>', { id: 'psource-chat-mobile-group', 'class': 'psource-chat-mobile-group' }).appendTo('body');
            var toolbar = jQuery('<div>', { 'class': 'psource-chat-mobile-toolbar' }).appendTo(group.container);
            group.tabs = jQuery('<div>', {
                'class': 'psource-chat-mobile-tabs', role: 'tablist',
                'aria-label': settings.mobile_chat_tabs_label, 'aria-orientation': 'horizontal'
            }).appendTo(toolbar);
            group.toggle = jQuery('<button>', { type: 'button', 'class': 'psource-chat-mobile-toggle', 'aria-controls': 'psource-chat-mobile-panels' })
                .appendTo(toolbar).on('click.psourceChatMobile', function () {
                    psource_chat.mobile_grouping_minimize(!group.minimized);
                });
            group.panels = jQuery('<div>', { id: 'psource-chat-mobile-panels', 'class': 'psource-chat-mobile-panels' }).appendTo(group.container);
            if (group.minimized === null) {
                var saved = psource_chat.cookie('psource-chat-mobile-state');
                group.active = psource_chat.cookie('psource-chat-mobile-active') || '';
                group.restore_active = group.active;
                group.minimized = saved === 'min' || (saved !== 'max' && !boxes.filter('.psource-chat-box-max').length);
            }
            group.tabs.on('click.psourceChatMobile', '[role="tab"]', function () {
                psource_chat.mobile_grouping_activate(jQuery(this).data('chat-id'));
            }).on('keydown.psourceChatMobile', '[role="tab"]', function (event) {
                var tabs = group.tabs.children('[role="tab"]');
                var index = tabs.index(this);
                switch (event.key) {
                    case 'ArrowLeft': index = (index + tabs.length - 1) % tabs.length; break;
                    case 'ArrowRight': index = (index + 1) % tabs.length; break;
                    case 'Home': index = 0; break;
                    case 'End': index = tabs.length - 1; break;
                    case 'Enter':
                    case ' ':
                        event.preventDefault();
                        psource_chat.mobile_grouping_activate(jQuery(this).data('chat-id'));
                        return;
                    default: return;
                }
                event.preventDefault();
                tabs.attr('tabindex', '-1').eq(index).attr('tabindex', '0').trigger('focus');
                tabs[index].scrollIntoView({ block: 'nearest', inline: 'nearest' });
            });
        }
        var added = false;
        boxes.each(function () {
            var box = jQuery(this);
            var chat_id = this.id.replace('psource-chat-box-', '');
            if (psource_chat.mobile_grouping_contains(chat_id) || !psource_chat.settings.sessions[chat_id]) return;
            var marker = document.createComment('psource-chat-mobile-position');
            this.parentNode.insertBefore(marker, this);
            var tab_id = this.id + '-mobile-tab';
            var tab = jQuery('<button>', {
                type: 'button', id: tab_id, role: 'tab', 'aria-controls': this.id,
                'class': 'psource-chat-mobile-tab'
            }).data('chat-id', chat_id).appendTo(group.tabs);
            jQuery('<span>', { 'class': 'psource-chat-mobile-tab-title' }).appendTo(tab);
            var badge = jQuery('<span>', { 'class': 'psource-chat-mobile-unread', 'aria-label': settings.mobile_chat_unread_label, 'aria-live': 'polite' }).appendTo(tab);
            jQuery('<span>', { 'class': 'psource-chat-mobile-availability', 'aria-live': 'polite', hidden: true }).appendTo(tab);
            group.items[chat_id] = {
                box: box, marker: marker, tab: tab, badge: badge,
                style: box.attr('style'), role: box.attr('role'), desktopWidth: box.outerWidth(true),
                desktopBoxWidth: box.outerWidth()
            };
            if (box.data('ui-resizable')) box.resizable('destroy');
            box.addClass('psource-chat-mobile-panel').attr({ role: 'tabpanel', 'aria-labelledby': tab_id, tabindex: '0' }).appendTo(group.panels);
            psource_chat.mobile_grouping_expand(chat_id);
            added = true;
        });
        var ids = Object.keys(group.items);
        if (!ids.length) {
            group.container.remove();
            group.container = null;
            return;
        }
        if (group.restore_active && psource_chat.mobile_grouping_contains(group.restore_active)) {
            group.active = group.restore_active;
            group.restore_active = '';
        }
        if (!psource_chat.mobile_grouping_contains(group.active)) {
            group.active = ids.filter(function (chat_id) {
                return psource_chat.settings.user[chat_id].status_max_min === 'max';
            })[0] || ids[0];
        }
        if (added) psource_chat.chat_session_set_auth_view();
        if (!group.minimized) psource_chat.mobile_grouping_clear_unread(group.active);
        psource_chat.mobile_grouping_render();
    },
    persist_auth_cookie: function () {
        psource_chat.cookie('psource-chat-auth', JSON.stringify(psource_chat.settings['auth']), {
            path: psource_chat_localized['settings']['cookiepath'],
            domain: psource_chat_localized['settings']['cookie_domain']
        });
    },
    chat_session_should_use_rest: function (chat_id) {
        var chat_session = psource_chat.chat_session_get_session_by_id(chat_id);

        if (chat_session == undefined) {
            return false;
        }

        if (psource_chat_localized['settings']['ajax_type'] != 'modern') {
            return false;
        }

        if ((psource_chat.settings['auth'] == undefined) || (psource_chat.settings['auth']['type'] != 'public_user')) {
            return false;
        }

        if ((psource_chat_localized['settings']['rest_url'] == undefined) || (psource_chat_localized['settings']['rest_auth_url'] == undefined)) {
            return false;
        }

        return true;
    },
    chat_session_is_rest_token_valid: function (chat_id) {
        var token_data = psource_chat.settings['auth']['rest_tokens'][chat_id];
        var expires_at = 0;

        if ((token_data == undefined) || (token_data['token'] == undefined) || (token_data['token'] == '')) {
            return false;
        }

        if (token_data['expires_at'] != undefined) {
            if (!isNaN(parseInt(token_data['expires_at'], 10)) && (token_data['expires_at'].toString().indexOf('-') === -1)) {
                expires_at = parseInt(token_data['expires_at'], 10);
            } else {
                expires_at = Math.round(Date.parse(token_data['expires_at']) / 1000);
            }
        }

        if (expires_at < 1) {
            return true;
        }

        return expires_at > (Math.round((new Date()).getTime() / 1000) + 30);
    },
    chat_session_get_rest_headers: function (chat_id) {
        var headers = {};

        if (psource_chat_localized['settings']['rest_nonce'] != undefined) {
            headers['X-WP-Nonce'] = psource_chat_localized['settings']['rest_nonce'];
        }

        if (psource_chat.chat_session_is_rest_token_valid(chat_id)) {
            headers['Authorization'] = 'Bearer ' + psource_chat.settings['auth']['rest_tokens'][chat_id]['token'];
        }

        return headers;
    },
    chat_session_ensure_rest_token: function (chat_id) {
        var deferred = jQuery.Deferred();
        var chat_session = psource_chat.chat_session_get_session_by_id(chat_id);

        if (!psource_chat.chat_session_should_use_rest(chat_id) || (chat_session == undefined)) {
            deferred.reject();
            return deferred.promise();
        }

        if (psource_chat.chat_session_is_rest_token_valid(chat_id)) {
            deferred.resolve(psource_chat.settings['auth']['rest_tokens'][chat_id]['token']);
            return deferred.promise();
        }

        if (psource_chat.rest_state['token_requests'][chat_id] != undefined) {
            return psource_chat.rest_state['token_requests'][chat_id];
        }

        if ((psource_chat.settings['auth']['name'] == undefined) || (psource_chat.settings['auth']['email'] == undefined)) {
            deferred.reject();
            return deferred.promise();
        }

        psource_chat.rest_state['token_requests'][chat_id] = jQuery.ajax({
            type: 'POST',
            url: psource_chat_localized['settings']['rest_auth_url'],
            dataType: 'json',
            cache: false,
            data: {
                session_id: chat_session['id'],
                name: psource_chat.settings['auth']['name'],
                email: psource_chat.settings['auth']['email']
            }
        }).done(function (reply_data) {
            if ((reply_data != undefined) && (reply_data['success'] == true) && (reply_data['data'] != undefined) && (reply_data['data']['token'] != undefined)) {
                psource_chat.settings['auth']['rest_tokens'][chat_id] = {
                    token: reply_data['data']['token'],
                    expires_at: reply_data['data']['expires_at']
                };
                psource_chat.persist_auth_cookie();
                deferred.resolve(reply_data['data']['token']);
            } else {
                delete psource_chat.settings['auth']['rest_tokens'][chat_id];
                deferred.reject(reply_data);
            }
        }).fail(function (jqXHR, textStatus, errorThrown) {
            console.log('chat_session_ensure_rest_token: error HTTP Status[' + jqXHR.status + '] ' + errorThrown);
            deferred.reject(jqXHR);
        }).always(function () {
            delete psource_chat.rest_state['token_requests'][chat_id];
        });

        return deferred.promise();
    },
    chat_session_prefetch_rest_tokens: function () {
        if ((psource_chat.settings['sessions'] == undefined) || (psource_chat.settings['auth']['type'] != 'public_user')) {
            return;
        }

        for (var chat_id in psource_chat.settings['sessions']) {
            if (!psource_chat.settings['sessions'].hasOwnProperty(chat_id)) continue;

            if (psource_chat.chat_session_should_use_rest(chat_id)) {
                psource_chat.chat_session_ensure_rest_token(chat_id);
            }
        }
    },
    chat_session_revoke_rest_tokens: function () {
        if ((psource_chat.settings['auth'] == undefined) || (psource_chat.settings['auth']['rest_tokens'] == undefined) || (psource_chat_localized['settings']['rest_revoke_url'] == undefined)) {
            return;
        }

        for (var chat_id in psource_chat.settings['auth']['rest_tokens']) {
            if (!psource_chat.settings['auth']['rest_tokens'].hasOwnProperty(chat_id)) continue;

            var token_data = psource_chat.settings['auth']['rest_tokens'][chat_id];
            if ((token_data == undefined) || (token_data['token'] == undefined) || (token_data['token'] == '')) {
                continue;
            }

            jQuery.ajax({
                type: 'POST',
                url: psource_chat_localized['settings']['rest_revoke_url'],
                dataType: 'json',
                cache: false,
                headers: {
                    Authorization: 'Bearer ' + token_data['token']
                },
                data: {
                    token: token_data['token']
                }
            });
        }

        psource_chat.settings['auth']['rest_tokens'] = {};
        psource_chat.persist_auth_cookie();
    },
    chat_session_get_modern_sessions: function (sessions_data) {
        var modern_sessions = {};

        for (var chat_id in sessions_data) {
            if (!sessions_data.hasOwnProperty(chat_id)) continue;

            if (psource_chat.chat_session_should_use_rest(chat_id)) {
                modern_sessions[chat_id] = sessions_data[chat_id];
            }
        }

        return modern_sessions;
    },
    chat_session_get_legacy_sessions: function (sessions_data) {
        var legacy_sessions = {};

        for (var chat_id in sessions_data) {
            if (!sessions_data.hasOwnProperty(chat_id)) continue;

            if (!psource_chat.chat_session_should_use_rest(chat_id)) {
                legacy_sessions[chat_id] = sessions_data[chat_id];
            }
        }

        return legacy_sessions;
    },
    chat_sessions_init: function () {

        var sessions_data = {};

        if ((psource_chat.settings['sessions'] != undefined) && (Object.keys(psource_chat.settings['sessions']).length > 0)) {
            for (var chat_id in psource_chat.settings['sessions']) {
                //sessions_data[chat_id] = psource_chat.settings['sessions'][chat_id];
                var chat_session = psource_chat.settings['sessions'][chat_id];
                sessions_data[chat_id] = {};
                sessions_data[chat_id]['id'] = chat_session['id'];
                sessions_data[chat_id]['blog_id'] = chat_session['blog_id'];
                sessions_data[chat_id]['session_type'] = chat_session['session_type'];
            }
        }
        if (Object.keys(sessions_data).length > 0) {

            if (jQuery('body').hasClass('psource-chat-pop-out')) {
                var preloaded_session_ids = Object.keys(sessions_data);
                var has_preloaded_boxes = true;
                for (var preloaded_chat_id in sessions_data) {
                    if (!sessions_data.hasOwnProperty(preloaded_chat_id)) continue;
                    var preloaded_box = document.getElementById('psource-chat-box-' + preloaded_chat_id);
                    if (!preloaded_box || !preloaded_box.children.length) {
                        has_preloaded_boxes = false;
                        break;
                    }
                }
                if (has_preloaded_boxes) {
                    psource_chat.chat_sessions_init_complete(preloaded_session_ids);
                    return;
                }
            }

            if ((psource_chat.pids['chat_sessions_init'] == '') && (psource_chat.errors['chat_sessions_init'] < 10)) {
                //console.log('chat_sessions_init: consecutive errors['+psource_chat.errors['chat_sessions_init']+']');

                psource_chat.pids['chat_sessions_init'] = jQuery.ajax({

                    type: "POST",
                    url: psource_chat_localized['settings']["ajax_url"],
                    dataType: "json",
                    cache: false,
                    data: {
                        'function': 'chat_init',
                        'action': 'chatProcess',
                        'psource-chat-sessions': sessions_data,
                        'psource-chat-settings-request-uri': psource_chat_localized['settings']['REQUEST_URI']
                    },
                    error: function (jqXHR, textStatus, errorThrown) {
                        psource_chat.pids['chat_sessions_init'] = '';
                        psource_chat.errors['chat_sessions_init'] = parseInt(psource_chat.errors['chat_sessions_init']) + 1;
                        console.log('init: error HTTP Status[' + jqXHR.status + '] ' + errorThrown);

                        var poll_interval = 1;
                        setTimeout(function () {
                            psource_chat.chat_sessions_init();
                        }, poll_interval * 1000);
                    },
                    success: function (reply_data) {

                        psource_chat.pids['chat_sessions_init'] = '';
                        if (reply_data != undefined) {

                            if (reply_data['performance'] != undefined) {
                                console.log('performance: chat_init: %o', reply_data['performance']);
                            }

                            psource_chat.errors['chat_sessions_init'] = 0;
                            if (reply_data['sessions'] != undefined) {
                                for (var chat_id in reply_data['sessions']) {
                                    var chat_reply_data = reply_data['sessions'][chat_id];
                                    if (chat_reply_data['users_list_position'] !== undefined && psource_chat.settings.sessions[chat_id]) {
                                        psource_chat.settings.sessions[chat_id].users_list_position = chat_reply_data['users_list_position'];
                                    }
                                    if (chat_reply_data['can_sanction'] !== undefined && psource_chat.settings.sessions[chat_id]) {
                                        psource_chat.settings.sessions[chat_id].can_sanction = chat_reply_data['can_sanction'];
                                    }
                                    if (chat_reply_data['can_manage_allowlist'] !== undefined && psource_chat.settings.sessions[chat_id]) {
                                        psource_chat.settings.sessions[chat_id].can_manage_allowlist = chat_reply_data['can_manage_allowlist'];
                                    }
                                    if (chat_reply_data['can_delete_accounts'] !== undefined && psource_chat.settings.sessions[chat_id]) {
                                        psource_chat.settings.sessions[chat_id].can_delete_accounts = chat_reply_data['can_delete_accounts'];
                                    }
                                    if (chat_reply_data['html'] != undefined) {
                                        jQuery('div#psource-chat-box-' + chat_id).html(chat_reply_data['html']);
                                    }
                                    if (chat_reply_data['css'] != undefined) {
                                        jQuery('div#psource-chat-box-' + chat_id).after(chat_reply_data['css']);
                                    }
                                }
                            }
                            psource_chat.chat_sessions_init_complete(Object.keys(reply_data['sessions'] || {}));
                        } else {
                            psource_chat.errors['chat_sessions_init'] = parseInt(psource_chat.errors['chat_sessions_init']) + 1;
                            var poll_interval = 1;
                            setTimeout(function () {
                                psource_chat.chat_sessions_init();
                            }, poll_interval * 1000);
                        }
                    }
                });
            }
        } else {
            psource_chat.chat_session_message_update();
        }
    },
    chat_sessions_init_complete: function (chat_session_ids) {
        for (var index in chat_session_ids) {
            if (!chat_session_ids.hasOwnProperty(index)) continue;
            var chat_id = chat_session_ids[index];
            psource_chat.chat_session_box_actions(chat_id);

            if (psource_chat.isPlaceholderSupported == false) {
                jQuery('div#psource-chat-box-' + chat_id + ' div.psource-chat-module-login div.chat-login-wrap label.psource-chat-login-label').show();
            }

            jQuery('div#psource-chat-box-' + chat_id).show();
        }

        psource_chat.chat_session_set_auth_view();
        psource_chat.chat_session_sound_setup(0);
        psource_chat.chat_session_init_resizable();
        psource_chat.chat_session_size_box();
        psource_chat.chat_session_size_message_list();
        psource_chat.open_push_chat();
        psource_chat.chat_session_message_update();
    },
    open_push_chat: function () {
        var chat_id = psource_chat.push_open_chat;
        var session = chat_id && psource_chat.settings.sessions[chat_id];
        if (!session || session.session_type !== 'private' || !document.getElementById('psource-chat-box-' + chat_id)) return;
        psource_chat.chat_session_site_max(chat_id);
        psource_chat.push_open_chat = '';
        var url = new URL(window.location.href);
        url.searchParams.delete('psource_chat_open');
        window.history.replaceState(window.history.state, '', url.href);
    },
    chat_session_message_update: function () {

        var sessions_data = {};
        var minimized_availability = {};

        // First loop through each session. Get the last row ID to seed the 'since' variable sent to the server. Controls the last message timestamp.
        if (psource_chat.settings['sessions'] != undefined) {
            for (var chat_id in psource_chat.settings['sessions']) {
                var chat_session = psource_chat.settings['sessions'][chat_id];
                //If chat box exists for a chat session
                if (jQuery('div#psource-chat-box-' + chat_id + ' div.psource-chat-module-messages-list').length) {

                    //Skip loop if polling is disabled for minimized chats
                    if ((chat_session['poll_max_min'] != undefined) && (chat_session['poll_max_min'] == "disabled") && psource_chat.chat_session_is_minimized(chat_id)) {
                        if (jQuery('#psource-chat-box-' + chat_id + ' .psource-chat-moderator-availability').length) {
                            minimized_availability[chat_id] = {
                                id: chat_session['id'],
                                blog_id: chat_session['blog_id'],
                                session_type: chat_session['session_type']
                            };
                        }
                        continue;
                    }

                    // IF this is a Dashboard widget we check of the parent wrapper is closed.
                    if (jQuery('div#psource-chat-box-' + chat_id + '.psource-chat-box').hasClass('psource-chat-dashboard-widget')) {
                        var postbox = jQuery('div#psource-chat-box-' + chat_id + '.psource-chat-box').parents('div.postbox');
                        if (postbox != undefined) {
                            if ((jQuery(postbox).hasClass('closed')) || ((!jQuery(postbox).is(":visible"))))
                                continue;
                        }
                    }

                    //Skip popout chats
                    if (jQuery('div#psource-chat-box-' + chat_id + '.psource-chat-box').hasClass('psource-chat-box-pop-out')) {
                        continue;
                    }

                    sessions_data[chat_id] = {};
                    sessions_data[chat_id]['id'] = chat_session['id'];
                    sessions_data[chat_id]['blog_id'] = chat_session['blog_id'];
                    sessions_data[chat_id]['session_type'] = chat_session['session_type'];

                    //if there are any messages in the chat box
                    if (jQuery('div#psource-chat-box-' + chat_id + ' div.psource-chat-module-messages-list div.psource-chat-row').length) {
                        if (chat_session['box_input_position'] == "top") {
                            var last_row_timestamp_id = jQuery('div#psource-chat-box-' + chat_id + ' div.psource-chat-module-messages-list div.psource-chat-row').first().attr('id').replace('psource-chat-row-', '');
                        } else {
                            var last_row_timestamp_id = jQuery('div#psource-chat-box-' + chat_id + ' div.psource-chat-module-messages-list div.psource-chat-row').last().attr('id').replace('psource-chat-row-', '');
                        }
                        if (last_row_timestamp_id != undefined) {
                            var last_row_data = last_row_timestamp_id.split('-');
                            if (last_row_data[1] != undefined)
                                sessions_data[chat_id]['last_row_id'] = last_row_data[1];
                        }
                    } else {
                        sessions_data[chat_id]['last_row_id'] = '__EMPTY__';
                    }

                    if (jQuery('body').hasClass('psource-chat-pop-out'))
                        sessions_data[chat_id]['template'] = "psource-chat-pop-out";
                }
            }
            /* End of for loop */
        }

        var timers = {};
        timers['messages'] = 0;
        timers['users'] = 0;
        timers['invites'] = 0;
        timers['meta'] = 0;

        var current_ts = Math.round((new Date()).getTime() / 1000);

        if (Object.keys(sessions_data).length) {
            timers['messages'] = 1;
        }

        if ((current_ts - psource_chat_localized['settings']['session_poll_interval_invites']) > psource_chat.timers['invites']) {
            timers['invites'] = 1;
            psource_chat.timers['invites'] = current_ts;
        }

        if ((current_ts - psource_chat_localized['settings']['session_poll_interval_meta']) > psource_chat.timers['meta']) {
            timers['meta'] = 1;
            psource_chat.timers['meta'] = current_ts;
        }

        if ((current_ts - psource_chat_localized['settings']['session_poll_interval_users']) > psource_chat.timers['users']) {
            timers['users'] = 1;
            psource_chat.timers['users'] = current_ts;
        }

        var availability_interval = Math.max(3, Number(psource_chat_localized['settings']['session_poll_interval_meta']) || 5);
        if (timers['meta'] == 1 && Object.keys(minimized_availability).length && !psource_chat.availability_request
            && current_ts - (psource_chat.availability_last_requested || 0) >= availability_interval) {
            psource_chat.availability_last_requested = current_ts;
            var mark_minimized_errors = function () {
                Object.keys(minimized_availability).forEach(function (id) {
                    if (psource_chat.chat_session_is_minimized(id)) psource_chat.chat_session_availability_error(id);
                });
            };
            psource_chat.availability_request = jQuery.ajax({
                type: 'POST',
                url: psource_chat_localized['settings']['ajax_url'],
                dataType: 'json',
                data: {
                    'action': 'chatProcess',
                    'function': 'chat_availability_update',
                    'nonce': psource_chat_localized['settings']['nonce'],
                    'psource-chat-sessions': minimized_availability,
                    'psource-chat-settings-request-uri': psource_chat_localized['settings']['REQUEST_URI']
                }
            }).done(function (reply) {
                if (!reply || reply.errorStatus || !reply.sessions) {
                    console.error('PS Chat: Verfügbarkeit konnte nicht aktualisiert werden.');
                    mark_minimized_errors();
                    return;
                }
                Object.keys(reply.sessions).forEach(function (id) {
                    if (psource_chat.chat_session_is_minimized(id)) {
                        psource_chat.chat_session_apply_session_update(id, reply.sessions[id], {});
                    }
                });
            }).fail(function () {
                console.error('PS Chat: Verfügbarkeit konnte nicht aktualisiert werden.');
                mark_minimized_errors();
            }).always(function () {
                psource_chat.availability_request = null;
            });
        }

        var modern_sessions_data = psource_chat.chat_session_get_modern_sessions(sessions_data);
        var legacy_sessions_data = psource_chat.chat_session_get_legacy_sessions(sessions_data);

        if (((timers['messages'] == 1) || (timers['users'] == 1)) && (Object.keys(modern_sessions_data).length > 0)) {
            psource_chat.chat_session_message_update_modern(modern_sessions_data, timers);

            if (Object.keys(legacy_sessions_data).length == 0) {
                timers['messages'] = 0;
                timers['users'] = 0;
            }
        }

        if ((psource_chat.pids['chat_session_message_update'] == '') && (psource_chat.errors['chat_session_message_update'] < 10)) {
            // If our timers are all unset then wait for the next interval.
            if ((timers['users'] == 0) && (timers['meta'] == 0) && (timers['invites'] == 0) && (timers['messages'] == 0)) {
                if (psource_chat.settings['auth']['type'] != undefined) {
                    var poll_interval = psource_chat_localized['settings']['session_poll_interval_messages'];
                } else {
                    var poll_interval = psource_chat_localized['settings']['session_poll_interval_messages'] * 3;
                }
                poll_interval = 5;
                setTimeout(function () {
                    psource_chat.chat_session_message_update();
                }, poll_interval * 1000);
            } else {

                psource_chat.pids['chat_session_message_update'] = jQuery.ajax({
                    type: "POST",
                    url: psource_chat_localized['settings']['ajax_url'],
                    dataType: "json",
                    cache: false,
                    data: {
                        'function': 'chat_messages_update',
                        'action': 'chatProcess',
                        'nonce': psource_chat_localized['settings']['nonce'],
                        'timers': timers,
                        'psource-chat-open': psource_chat.push_open_chat,
                        'psource-chat-sessions': legacy_sessions_data,
                        'psource-chat-settings-request-uri': psource_chat_localized['settings']['REQUEST_URI']
                    },
                    error: function (jqXHR, textStatus, errorThrown) {
                        psource_chat.errors['chat_session_message_update'] = parseInt(psource_chat.errors['chat_session_message_update']) + 1;
                        Object.keys(legacy_sessions_data).forEach(psource_chat.chat_session_availability_error);
                        console.log('chat_session_message_update: error HTTP Status[' + jqXHR.status + '] ' + errorThrown);
                    },
                    success: function (reply_data) {
                        var play_new_messages_sound = {};

                        if (reply_data != undefined) {
                            psource_chat.errors['chat_session_message_update'] = 0;

                            // Poll diagnostics removed after fix

                            //Check for new invites
                            if (reply_data['invites'] != undefined) {

                                for (var chat_id in reply_data['invites']) {
                                    //Skip if chat id does not exists
                                    if (!reply_data['invites'].hasOwnProperty(chat_id)) {
                                        continue;
                                    }

                                    //If chat box already exists
                                    if (psource_chat.settings['sessions'][chat_id] != undefined) {
                                        console.log('chat_session [' + chat_id + '] already exists');
                                        continue;
                                    } else {
                                        //Otherwise add a new invite window to user screen
                                        psource_chat.chat_session_add_item(chat_id, reply_data['invites'][chat_id]);

                                        // Clue in the box actions for processing.
                                        psource_chat.chat_session_box_actions(chat_id);
                                    }
                                }
                                psource_chat.chat_session_size_box();
                                psource_chat.open_push_chat();
                            }

                            if (reply_data['sessions'] != undefined) {
                                for (var chat_id in reply_data['sessions']) {
                                    psource_chat.chat_session_apply_session_update(chat_id, reply_data['sessions'][chat_id], play_new_messages_sound);
                                }
                                if (Object.keys(play_new_messages_sound).length > 0) {
                                    psource_chat.chat_session_sound_play();
                                }
                            }

                            // We update out wp toolbar on each meta cycle!
                            psource_chat.wp_admin_bar_setup();

                            psource_chat.chat_session_set_auth_view();
                        } else {
                            psource_chat.errors['chat_session_message_update'] = parseInt(psource_chat.errors['chat_session_message_update']) + 1;
                        }

                        // Just in case thee are messages to be sent
                        psource_chat.chat_session_messages_send();
                    },
                    complete: function (e, xhr, settings) {

                        psource_chat.pids['chat_session_message_update'] = '';
                        if (Object.keys(psource_chat.settings['sessions']).length > 0) {

                            //if (psource_chat.settings['auth']['type'] != undefined) {
                            var poll_interval = psource_chat_localized['settings']['session_poll_interval_messages'];
                            //} else {
                            //	var poll_interval = psource_chat_localized['settings']['session_poll_interval_messages']*3;
                            //}
                        } else {
                            if (psource_chat_localized['settings']['session_poll_interval_messages'] < 5)
                                poll_interval = 5;
                            else
                                poll_interval = psource_chat_localized['settings']['session_poll_interval_messages'];
                        }
                        setTimeout(function () {
                            psource_chat.chat_session_message_update();
                        }, poll_interval * 1000);
                    }
                });
            }
        }
    }, /* End of function chat_session_message_update */
    chat_session_availability_error: function (chat_id) {
        var indicator = jQuery('#psource-chat-box-' + chat_id + ' .psource-chat-moderator-availability');
        if (indicator.length) {
            indicator.attr('data-state', 'error').text(indicator.attr('data-error-message'));
            psource_chat.mobile_grouping_update_availability(chat_id);
            psource_chat.chat_session_set_auth_view();
        }
    },
    chat_session_apply_session_update: function (chat_id, chat_reply_data, play_new_messages_sound) {
        var chat_session = psource_chat.chat_session_get_session_by_id(chat_id);

        if (chat_session == undefined) {
            return;
        }

        if (chat_reply_data.meta && chat_reply_data.meta['mute-visibility'] !== undefined) {
            if (chat_reply_data.meta['mute-visibility-error']) {
                chat_reply_data.errorStatus = true;
                chat_reply_data.errorText = chat_reply_data.meta['mute-visibility-error'];
                chat_session.mute_visibility_error = true;
            } else if (chat_session.mute_visibility_error) {
                delete chat_session.mute_visibility_error;
                if (!chat_reply_data.errorStatus) {
                    jQuery('#psource-chat-box-' + chat_id + ' .psource-chat-session-user-status-message').hide();
                }
            }
            var visibility = chat_reply_data.meta['mute-visibility'];
            if (chat_session.mute_visibility_token !== visibility && (chat_session.mute_visibility_token !== undefined || jQuery('#psource-chat-box-' + chat_id + ' div.psource-chat-module-messages-list div.psource-chat-row').length)) {
                jQuery('#psource-chat-box-' + chat_id + ' div.psource-chat-module-messages-list').empty();
                chat_session.last_row_id = '__EMPTY__';
                delete chat_reply_data.rows;
                delete chat_reply_data.last_row_id;
            }
            chat_session.mute_visibility_token = visibility;
        }

        if (chat_reply_data['errorStatus']) {
            jQuery('#psource-chat-box-' + chat_id + ' .psource-chat-session-user-status-message p').html(chat_reply_data['errorText']);
            jQuery('#psource-chat-box-' + chat_id + ' .psource-chat-session-user-status-message').show();
        }

        if (chat_reply_data['last_row_id'] != undefined) {
            psource_chat.settings['sessions'][chat_id]['last_row_id'] = chat_reply_data['last_row_id'];
        }

        if (chat_reply_data['rows'] != undefined) {
            if (chat_reply_data['rows'] == '__EMPTY__') {
                if (psource_chat.settings['sessions'][chat_id]['last_row_id'] != '__EMPTY__') {
                    psource_chat.settings['sessions'][chat_id]['last_row_id'] = chat_reply_data['rows'];
                    jQuery('div#psource-chat-box-' + chat_id + ' div.psource-chat-module-messages-list').empty();
                    jQuery('div#psource-chat-box-' + chat_id + ' div.psource-chat-module-session-generic-message p').html(chat_session['session_cleared_message']);
                    jQuery('div#psource-chat-box-' + chat_id + ' div.psource-chat-module-session-generic-message').show().delay(5000).fadeOut(psource_chat.chat_session_size_message_list);
                }
            } else if (Object.keys(chat_reply_data['rows']).length) {
                var has_new_messages = psource_chat.chat_session_process_rows(chat_session, chat_reply_data['rows']);

                if (has_new_messages == true) {
                    if ((psource_chat.settings['sessions'][chat_id]['box_sound'] == 'enabled') && (psource_chat.settings['user'][chat_id]['sound_on_off'] == 'on')) {
                        if (!jQuery('div#psource-chat-box-' + chat_id + '.psource-chat-box').hasClass('psource-chat-box-pop-out')) {
                            if (chat_session['has_send_message'] == true) {
                                psource_chat.settings['sessions'][chat_id]['has_send_message'] = false;
                            } else {
                                play_new_messages_sound[chat_id] = true;
                            }
                        }
                    }
                }
            }

            psource_chat.chat_session_click_avatar_row(chat_id);
            psource_chat.chat_session_admin_row_actions(chat_id);
            psource_chat.chat_session_sanction_actions(chat_id);
            psource_chat.chat_session_report_actions(chat_id);

            if (chat_session['moderator'] == 'no') {
                var footers = jQuery('div#psource-chat-box-' + chat_id + ' div.psource-chat-module-messages-list div.psource-chat-row ul.psource-chat-row-footer');
                footers.children(':not(.psource-chat-sanction-footer):not(.psource-chat-report-footer)').remove();
            }
        }

        if ((chat_reply_data['meta'] != undefined) && (Object.keys(chat_reply_data['meta']).length)) {
            if (chat_reply_data['meta']['session-status'] != undefined) {
                if (chat_session['session_type'] == 'private') {
                    if (chat_reply_data['meta']['session-status'] == 'yes') {
                        psource_chat.chat_session_remove_item(chat_id);
                        return;
                    }
                } else {
                    psource_chat.chat_session_process_status_change(chat_id, chat_reply_data['meta']['session-status']);
                }
            }

            if (chat_reply_data['meta']['users-active'] != undefined) {
                psource_chat.chat_session_process_users_list(chat_id, chat_reply_data['meta']['users-active']);
            }

            if (chat_reply_data['meta']['deleted-rows'] != undefined) {
                psource_chat.chat_session_admin_process_row_delete_actions(chat_id, chat_reply_data['meta']['deleted-rows']);
            }
        }

        if (chat_reply_data['global'] != undefined) {
            if (chat_reply_data['global']['current-ip-blocked'] != undefined) {
                psource_chat.chat_session_admin_process_blocked_ip_addresses(chat_id, chat_reply_data['global']['blocked-ip-rows'], chat_reply_data['global']['current-ip-blocked']);
            }

            if (chat_reply_data['global']['current-user-blocked'] != undefined) {
                psource_chat.chat_session_admin_process_blocked_users(chat_id, chat_reply_data['global']['blocked-user-rows'], chat_reply_data['global']['current-user-blocked']);
            }
        }
        if (chat_reply_data.meta && chat_reply_data.meta['moderator-availability']) {
            var availability = chat_reply_data.meta['moderator-availability'];
            jQuery('#psource-chat-box-' + chat_id + ' .psource-chat-moderator-availability')
                .attr('data-state', availability.state).text(availability.message);
            psource_chat.mobile_grouping_update_availability(chat_id);
            psource_chat.chat_session_set_auth_view();
        }
    },
    chat_session_message_update_modern: function (sessions_data, timers) {
        var play_new_messages_sound = {};

        for (var chat_id in sessions_data) {
            if (!sessions_data.hasOwnProperty(chat_id)) continue;

            (function (current_chat_id) {
                var session = psource_chat.chat_session_get_session_by_id(current_chat_id);
                var request_sequence = 0;
                if (session && timers['messages'] == 1) {
                    session.mute_visibility_request_sequence = (session.mute_visibility_request_sequence || 0) + 1;
                    request_sequence = session.mute_visibility_request_sequence;
                }
                psource_chat.chat_session_ensure_rest_token(current_chat_id).done(function () {
                    if (timers['messages'] == 1) {
                        jQuery.ajax({
                            type: 'GET',
                            url: psource_chat_localized['settings']['rest_url'] + 'messages',
                            dataType: 'json',
                            cache: false,
                            headers: psource_chat.chat_session_get_rest_headers(current_chat_id),
                            data: {
                                session_id: sessions_data[current_chat_id]['id'],
                                last_id: sessions_data[current_chat_id]['last_row_id']
                            }
                        }).done(function (reply_data) {
                            var current_session = psource_chat.chat_session_get_session_by_id(current_chat_id);
                            if (!current_session || request_sequence < (current_session.mute_visibility_applied_sequence || 0)) {
                                return;
                            }
                            current_session.mute_visibility_applied_sequence = request_sequence;
                            var payload = ((reply_data != undefined) && (reply_data['data'] != undefined)) ? reply_data['data'] : reply_data;

                            if (payload != undefined) {
                                psource_chat.chat_session_apply_session_update(current_chat_id, payload, play_new_messages_sound);

                                if (Object.keys(play_new_messages_sound).length > 0) {
                                    psource_chat.chat_session_sound_play();
                                    play_new_messages_sound = {};
                                }
                            }
                        }).fail(function (jqXHR, textStatus, errorThrown) {
                            var current_session = psource_chat.chat_session_get_session_by_id(current_chat_id);
                            if (current_session && request_sequence >= (current_session.mute_visibility_applied_sequence || 0)) {
                                psource_chat.chat_session_availability_error(current_chat_id);
                            }
                            if (current_session && request_sequence >= (current_session.mute_visibility_applied_sequence || 0)
                                && jqXHR.responseJSON && jqXHR.responseJSON.code === 'sanctions_unavailable') {
                                current_session.mute_visibility_applied_sequence = request_sequence;
                                psource_chat.chat_session_apply_session_update(current_chat_id, {
                                    meta: {
                                        'mute-visibility': 'unavailable',
                                        'mute-visibility-error': jqXHR.responseJSON.message
                                    }
                                }, {});
                            }
                            console.log('chat_session_message_update_modern: error HTTP Status[' + jqXHR.status + '] ' + errorThrown);
                        });
                    }

                    if (timers['users'] == 1) {
                        jQuery.ajax({
                            type: 'GET',
                            url: psource_chat_localized['settings']['rest_url'] + 'users',
                            dataType: 'json',
                            cache: false,
                            headers: psource_chat.chat_session_get_rest_headers(current_chat_id),
                            data: {
                                session_id: sessions_data[current_chat_id]['id']
                            }
                        }).done(function (reply_data) {
                            var payload = ((reply_data != undefined) && (reply_data['data'] != undefined)) ? reply_data['data'] : reply_data;

                            if (payload != undefined) {
                                psource_chat.chat_session_process_users_list(current_chat_id, payload);
                            }
                        }).fail(function (jqXHR, textStatus, errorThrown) {
                            console.log('chat_session_users_update_modern: error HTTP Status[' + jqXHR.status + '] ' + errorThrown);
                        });
                    }
                });
            })(chat_id);
        }
    },
    // Called to dynamically add new private chats to the user's screen
    chat_session_add_item: function (chat_id, chat_item) {

        // Double check we don't already have this session in our array/object
        if (psource_chat.chat_session_get_session_by_id(chat_id) != undefined)
            return;

        // Add the new chat session to our sessions list
        psource_chat.settings['sessions'][chat_id] = chat_item['session'];

        // Add the new chat session to our users settings list...and update the cookie
        psource_chat.settings['user'][chat_id] = chat_item['user'];

        //If invitation is not declined add Chat window
        if (psource_chat.settings['user'][chat_id]['invite-status']['invite-status'] !== 'declined') {
            psource_chat.cookie('psource-chat-user', JSON.stringify(psource_chat.settings['user']), {
                path: psource_chat_localized['settings']['cookiepath'],
                domain: psource_chat_localized['settings']['cookie_domain']
            });

            var chat_session = chat_item['session'];

            // Add the new session to our site container
            var items_cnt = 0;
            var item_offset_h = 0;

            jQuery('.psource-chat-box-site').each(function () {
                items_cnt += 1;
                var existing_id = this.id.replace('psource-chat-box-', '');
                item_offset_h += psource_chat.mobile_grouping_contains(existing_id)
                    ? psource_chat.mobile_group.items[existing_id].desktopWidth : jQuery(this).outerWidth(true);
            });

            if ((chat_item['html'] != undefined) && ((chat_item['html'] != undefined) != '')) {
                jQuery("body").append(chat_item['html']);
            }

            if ((chat_item['css'] != undefined) && ((chat_item['css'] != undefined) != '')) {
                // Yes, we add the CSS after the div in the body. Not into the <head></head>
                jQuery('div#psource-chat-box-' + chat_id).after(chat_item['css']);
            }

            // We don't position the first element. Because it will be handled by CSS
            if (items_cnt > 0) {

                item_offset_h += parseInt(chat_session['box_offset_h']) + ( items_cnt ) * 10;

                if (chat_session['box_position_h'] == "left") {
                    jQuery('#psource-chat-box-' + chat_session['id']).css('left', item_offset_h + 'px');
                }
                else {
                    jQuery('#psource-chat-box-' + chat_session['id']).css('right', item_offset_h + 'px');
                }
            }
            jQuery('#psource-chat-box-' + chat_session['id']).show();
            psource_chat.chat_session_init_resizable(chat_session['id']);
            psource_chat.chat_session_size_box();
        }
    },
    // Called when the user leaves a private chat via menu option
    chat_session_remove_item: function (chat_id) {
        var sessions_data = {};

        var chat_session = psource_chat.settings['sessions'][chat_id];
        sessions_data[chat_id] = {};
        sessions_data[chat_id]['id'] = chat_session['id'];
        sessions_data[chat_id]['blog_id'] = chat_session['blog_id'];
        sessions_data[chat_id]['session_type'] = chat_session['session_type'];

        jQuery.ajax({
            type: "POST",
            url: psource_chat_localized['settings']["ajax_url"],
            dataType: "json",
            cache: false,
            data: {
                'function': 'chat_meta_leave_private_session',
                'action': 'chatProcess',
                'psource-chat-sessions': sessions_data,
                //'psource-chat-auth': psource_chat.settings['auth'],
                //'psource-chat-settings': psource_chat_localized['settings']
                //'psource-chat-settings-abspath': psource_chat_localized['settings']['ABSPATH'],
                'psource-chat-settings-request-uri': psource_chat_localized['settings']['REQUEST_URI']
            },
            success: function (reply_data) {
                if (reply_data != undefined) {
                    if (reply_data['errorStatus'] != undefined) {
                        if (reply_data['errorStatus'] == true) {
                            if (reply_data['errorText'] != undefined) {
                                //console.log("Chat: chat_meta_delete_session: reply [%s]", reply_data['errorText']);
                            }
                        } else if (reply_data['errorStatus'] == false) {

                            if (reply_data['sessions'] != undefined) {
                                for (var chat_id in reply_data['sessions']) {
                                    //console.log('post AJAX processing chat_id['+chat_id+']');

                                    // IF no error then we remove the box!

                                    // Remove the item from the DOM
                                    var chat_box = jQuery('div#psource-chat-box-' + chat_id);
                                    if (!jQuery.isEmptyObject(chat_box)) {
                                        chat_box.find('details.psource-chat-participant-menu').each(function () {
                                            var cleanup = jQuery(this).data('participantMenuCleanup');
                                            if (cleanup) cleanup();
                                        });
                                        jQuery(chat_box).remove();
                                    }

                                    var chat_box_css = jQuery('style#psource-chat-box-' + chat_id + '-css');
                                    if (!jQuery.isEmptyObject(chat_box_css)) {
                                        jQuery(chat_box_css).remove();
                                    }


                                    // Remove the item from our internal lists.
                                    //var chat_id = jQuery(chat_box).attr('id').replace('psource-chat-box-', '');
                                    delete psource_chat.settings['sessions'][chat_id];

                                    delete psource_chat.settings['user'][chat_id];
                                    psource_chat.chat_session_size_box();
                                    psource_chat.cookie('psource-chat-user', JSON.stringify(psource_chat.settings['user']), {
                                        path: psource_chat_localized['settings']['cookiepath'],
                                        domain: psource_chat_localized['settings']['cookie_domain']
                                    });
                                }
                            }

                        }
                    }
                }
            }
        });
    },
    chat_session_update_user_invite_status: function (chat_id, invite_status) {
        jQuery.ajax({
            type: "POST",
            url: psource_chat_localized['settings']["ajax_url"],
            dataType: "json",
            cache: false,
            data: {
                'function': 'chat_invite_update_user_status',
                'action': 'chatProcess',
                'chat-id': chat_id,
                'invite-status': invite_status,
                'nonce': psource_chat_localized['settings']['nonce'],
                //'psource-chat-settings': psource_chat_localized['settings']
                //'psource-chat-settings-abspath': psource_chat_localized['settings']['ABSPATH'],
                'psource-chat-settings-request-uri': psource_chat_localized['settings']['REQUEST_URI']
            },
            success: function (reply_data) {
                if (reply_data != undefined) {
                    if (reply_data['errorStatus'] != undefined) {
                        if (reply_data['errorStatus'] == true) {
                            if (reply_data['errorText'] != undefined) {
                                //console.log("Chat: chat_invite_update_user_status: reply [%s]", reply_data['errorText']);
                            }
                        }
                    }
                }
            }
        });
    },
    chat_session_size_box: function () {
        //if (psource_chat_localized['settings']['wp_is_mobile'] == false) return;

        // Ignore resize for popout chats.
        if (jQuery('body').hasClass('psource-chat-pop-out')) {
            //console.log('window is popout');
            return;
        }
        psource_chat.mobile_grouping_sync();

        psource_chat_localized['settings']['screen_width'] = jQuery(window).outerWidth(true); //width();
        psource_chat_localized['settings']['screen_height'] = jQuery(window).outerHeight(true); //height();
        var isAdminContext = (psource_chat_localized['settings'] != undefined) && (psource_chat_localized['settings']['is_admin'] == true);

        for (var chat_id in psource_chat.settings['sessions']) {
            if (psource_chat.mobile_grouping_contains(chat_id)) continue;
            var chat_session = psource_chat.settings['sessions'][chat_id];

            var chat_session_box_width = parseInt(chat_session['box_width']);
            if (chat_session['box_shadow_show'] == 'enabled') {
                chat_session_box_width = chat_session_box_width + parseInt(chat_session['box_shadow_h']);
            }

            var chat_session_box_height = parseInt(chat_session['box_height']);
            if (chat_session['box_shadow_show'] == 'enabled') {
                chat_session_box_height = chat_session_box_height + parseInt(chat_session['box_shadow_v']);
            }
            // If the current width is larger then the screen then do the user a favor and set the width to the screen width. D'oh
            if (chat_session['box_width_mobile_adjust'] == 'window') {
                if (chat_session_box_width > psource_chat_localized['settings']['screen_width']) {
                    jQuery('#psource-chat-box-' + chat_id).css('width', parseInt(psource_chat_localized['settings']['screen_width']) - 5);

                    if ((jQuery('div#psource-chat-box-' + chat_session['id']).hasClass('psource-chat-box-site')) && (chat_session['box_position_adjust_mobile'] == 'enabled')) {
                        jQuery('#psource-chat-box-' + chat_id).css({'position': 'relative', 'margin': '0'});

                        if (chat_session['box_position_h'] == 'right') {
                            jQuery('#psource-chat-box-' + chat_id).css('right', '0');
                        } else if (chat_session['box_position_h'] == 'left') {
                            jQuery('#psource-chat-box-' + chat_id).css('left', '0');
                        }

                        if (chat_session['box_shadow_show'] == 'enabled') {
                            jQuery('#psource-chat-box-' + chat_id).css('box-shadow', 'none');
                        }
                    }

                } else {
                    //Styling for Site wide chats
                    jQuery('#psource-chat-box-' + chat_id).css('width', chat_session['box_width']);

                    var chat_id_selector = jQuery('div#psource-chat-box-' + chat_session['id']);
                    if (chat_id_selector.hasClass('psource-chat-box-site') && chat_session['box_position_adjust_mobile'] == 'enabled') {
                        //If not private chat, make it fixed
                        if (!chat_id_selector.hasClass('psource-chat-box-private')) {
                            jQuery('#psource-chat-box-' + chat_id).css('position', 'fixed');
                            if (chat_session['box_position_h'] == 'right') {
                                if (isAdminContext) {
                                    jQuery('#psource-chat-box-' + chat_id).css({'margin': '0', 'left': 'auto'});
                                    jQuery('#psource-chat-box-' + chat_id).css('right', chat_session['box_offset_h']);
                                } else {
                                    jQuery('#psource-chat-box-' + chat_id).css('margin', '0 0 0 ' + chat_session['box_offset_h']);
                                    jQuery('#psource-chat-box-' + chat_id).css('right', chat_session['box_offset_h']);
                                }
                                //
                            } else if (chat_session['box_position_h'] == 'left') {
                                if (isAdminContext) {
                                    jQuery('#psource-chat-box-' + chat_id).css({'margin': '0', 'right': 'auto'});
                                    jQuery('#psource-chat-box-' + chat_id).css('left', chat_session['box_offset_h']);
                                } else {
                                    jQuery('#psource-chat-box-' + chat_id).css('margin', '0 ' + chat_session['box_offset_h'] + ' 0 0');
                                    jQuery('#psource-chat-box-' + chat_id).css('left', chat_session['box_offset_h']);
                                }
                            }
                        } else {
                            if (chat_session['box_position_h'] == 'right') {
                                jQuery('#psource-chat-box-' + chat_id).css({
                                    'margin': '0 0 0 ' + chat_session['box_offset_h'],
                                    float: 'right'
                                });
                                //jQuery('#psource-chat-box-' + chat_id).css('right', parseInt( chat_session['box_offset_h'] ) + 10);
                            } else if (chat_session['box_position_h'] == 'left') {
                                jQuery('#psource-chat-box-' + chat_id).css({
                                    'margin': '0 ' + chat_session['box_offset_h'] + ' 0 0',
                                    float: 'left'
                                });
                                //jQuery('#psource-chat-box-' + chat_id).css('left', parseInt( chat_session['box_offset_h'] ) + 10);
                            }
                        }
                        if (chat_session['box_shadow_show'] == 'enabled') {
                            jQuery('#psource-chat-box-' + chat_id).css('box-shadow', chat_session['box_shadow_v'] + ' ' + chat_session['box_shadow_h'] + ' ' + chat_session['box_shadow_blur'] + ' ' + chat_session['box_shadow_spread'] + ' ' + chat_session['box_shadow_color']);
                        }
                    }
                }
            }

            if (chat_session['box_height_mobile_adjust'] == 'window') {
                if (!jQuery('div#psource-chat-box-' + chat_session['id']).hasClass('psource-chat-box-min')) {
                    if (chat_session_box_height > psource_chat_localized['settings']['screen_height']) {
                        jQuery('#psource-chat-box-' + chat_id).css('height', psource_chat_localized['settings']['screen_height']);
                        if (chat_session['box_shadow_show'] == 'enabled') {
                            jQuery('#psource-chat-box-' + chat_id).css('box-shadow', 'none');
                        }
                        if (chat_session['box_position_v'] == 'bottom') {
                            //jQuery('#psource-chat-box-' + chat_id).css('bottom', '0');
                        } else if (chat_session['box_position_v'] == 'top') {
                            jQuery('#psource-chat-box-' + chat_id).css('top', '0');
                        }
                    } else {
                        jQuery('#psource-chat-box-' + chat_id).css('height', chat_session['box_height']);
                        if (chat_session['box_shadow_show'] == 'enabled') {
                            jQuery('#psource-chat-box-' + chat_id).css('box-shadow', chat_session['box_shadow_v'] + ' ' + chat_session['box_shadow_h'] + ' ' + chat_session['box_shadow_blur'] + ' ' + chat_session['box_shadow_spread'] + ' ' + chat_session['box_shadow_color']);
                        }
                        if (chat_session['box_position_v'] == 'bottom') {
                            jQuery('#psource-chat-box-' + chat_id).css('margin', '0 0 ' + chat_session['box_offset_v'] + ' 0');
                            //jQuery('#psource-chat-box-' + chat_id).css('bottom', chat_session['box_offset_v']);

                        } else if (chat_session['box_position_v'] == 'top') {
                            jQuery('#psource-chat-box-' + chat_id).css('margin', chat_session['box_offset_v'] + ' 0 0 0');
                            jQuery('#psource-chat-box-' + chat_id).css('top', chat_session['box_offset_v']);
                        }
                    }
                }
            }
        }
        psource_chat.mobile_grouping_sync();
        var previous = { left: null, right: null };
        jQuery('.psource-chat-box-site').not('.psource-chat-mobile-panel, .psource-chat-box-pop-out').filter(':visible').each(function () {
            var box = jQuery(this);
            var id = this.id.replace('psource-chat-box-', '');
            var session = psource_chat.settings.sessions[id];
            if (!session || box.css('position') !== 'fixed') return;
            var side = session.box_position_h === 'left' ? 'left' : 'right';
            if (previous[side]) {
                var previousRect = previous[side].getBoundingClientRect();
                if (side === 'left') {
                    box.css({ left: (previousRect.right + 10) + 'px', right: 'auto', marginLeft: 0 });
                } else {
                    box.css({ right: (window.innerWidth - previousRect.left + 10) + 'px', left: 'auto', marginRight: 0 });
                }
            }
            previous[side] = this;
        });
        psource_chat.chat_session_size_message_list();
    },
    chat_session_init_resizable: function (chat_id) {
        if (jQuery('body').hasClass('psource-chat-pop-out')) {
            return;
        }

        if ((psource_chat_localized['settings'] != undefined) && (psource_chat_localized['settings']['wp_is_mobile'] == true)) {
            return;
        }

        if (typeof jQuery.fn.resizable !== 'function') {
            return;
        }

        var applyResizableToChat = function (target_chat_id) {
            var chat_session = psource_chat.chat_session_get_session_by_id(target_chat_id);
            if (chat_session == undefined) {
                return;
            }

            var chat_box = jQuery('#psource-chat-box-' + target_chat_id);
            if (!chat_box.length) {
                return;
            }
            if (psource_chat.mobile_grouping_contains(target_chat_id)) return;

            if (chat_box.hasClass('psource-chat-box-min')) {
                if (chat_box.data('ui-resizable')) {
                    chat_box.resizable('destroy');
                }
                return;
            }

            if ((chat_session['box_resizable'] == undefined) || (chat_session['box_resizable'] != 'enabled')) {
                if (chat_box.data('ui-resizable')) {
                    chat_box.resizable('destroy');
                }
                return;
            }

            if (chat_box.data('ui-resizable')) {
                chat_box.resizable('destroy');
            }

            chat_box.resizable({
                handles: 'n,e,s,w,se,sw,nw,ne',
                minWidth: 220,
                minHeight: 160,
                start: function () {
                    chat_box.addClass('psource-chat-box-resizing');
                },
                stop: function () {
                    chat_box.removeClass('psource-chat-box-resizing');

                    psource_chat.settings['sessions'][target_chat_id]['box_width'] = chat_box.outerWidth() + 'px';
                    psource_chat.settings['sessions'][target_chat_id]['box_height'] = chat_box.outerHeight() + 'px';

                    psource_chat.chat_session_size_box();
                }
            });
        };

        if (chat_id != undefined) {
            applyResizableToChat(chat_id);
            return;
        }

        for (var current_chat_id in psource_chat.settings['sessions']) {
            if (!psource_chat.settings['sessions'].hasOwnProperty(current_chat_id)) continue;
            applyResizableToChat(current_chat_id);
        }
    },
    chat_session_size_message_list: function () {

        for (var chat_id in psource_chat.settings['sessions']) {
            var chat_session = psource_chat.settings['sessions'][chat_id];

            if (!jQuery('div#psource-chat-box-' + chat_id + ' div.psource-chat-module-messages-list').is(":visible"))
                continue;

            var chat_session_current_height = jQuery('#psource-chat-box-' + chat_id).height();
            var chat_session_current_width = jQuery('#psource-chat-box-' + chat_id).width();
            //console.log('chat_session_size_message_list: chat_id['+chat_id+'] h['+chat_session_current_height+'] w['+chat_session_current_width+']');

//			if (chat_session_current_height > psource_chat_localized['settings']['screen_height']) {
//				console.log('chat_id: ['+chat_id+'] adjusting height  '+chat_session_current_height+' > '+psource_chat_localized['settings']['screen_height']);
//				jQuery('#psource-chat-box-'+chat_id).css('max-height', psource_chat_localized['settings']['screen_height']-5);
//			}
//			if (chat_session_current_width > psource_chat_localized['settings']['screen_width']) {
//				console.log('chat_id: ['+chat_id+'] adjusting width  '+chat_session_current_width+' > '+psource_chat_localized['settings']['screen_width']);
//				jQuery('#psource-chat-box-'+chat_id).css('max-width', psource_chat_localized['settings']['screen_width']-5);
//			}

            var chat_session_wrap_height = 0;
            jQuery('#psource-chat-box-' + chat_id + ' .psource-chat-module').each(function () {
                if ((!jQuery(this).hasClass('psource-chat-module-messages-list')) && (!jQuery(this).hasClass('psource-chat-module-users-list')) && (jQuery(this).is(":visible"))) {
                    chat_session_wrap_height += jQuery(this).outerHeight(true);
                }
            });
            //console.log('chat_session_size_message_list: chat_session_wrap_height['+chat_session_wrap_height+']');

            if (chat_session['users_list_position'] == "none") {
                if (chat_session_wrap_height < chat_session_current_height) {
                    var height_diff = chat_session_current_height - chat_session_wrap_height;
                    jQuery('div#psource-chat-box-' + chat_id + ' div.psource-chat-module-messages-list').height(height_diff + 1);
                } else if (chat_session_wrap_height > chat_session_current_height) {
                    var height_diff = chat_session_current_height - chat_session_wrap_height;
                    jQuery('div#psource-chat-box-' + chat_id + ' div.psource-chat-module-messages-list').height(height_diff + 1);
                }

            } else if ((chat_session['users_list_position'] == "left") || (chat_session['users_list_position'] == "right")) {

                if ((jQuery('#psource-chat-box-' + chat_id + ' div.psource-chat-module-messages-list')) && (jQuery('#psource-chat-box-' + chat_id + ' div.psource-chat-module-messages-list').is(":visible"))) {
                    var messages_list_height = jQuery('#psource-chat-box-' + chat_id + ' div.psource-chat-module-messages-list').outerHeight(true);
                } else {
                    var messages_list_height = 0;
                }

                if ((jQuery('#psource-chat-box-' + chat_id + ' div.psource-chat-module-users-list')) && (jQuery('#psource-chat-box-' + chat_id + ' div.psource-chat-module-users-list').is(":visible"))) {
                    var users_list_height = jQuery('#psource-chat-box-' + chat_id + ' div.psource-chat-module-users-list').outerHeight(true);
                } else {
                    var users_list_height = 0;
                }
                //console.log('chat_session_size_message_list: chat_id['+chat_id+'] messages_list_height['+messages_list_height+'] users_list_height['+users_list_height+']');

                if (messages_list_height == users_list_height) {
                    chat_session_wrap_height += messages_list_height;
                } else if (messages_list_height > users_list_height) {
                    chat_session_wrap_height += messages_list_height;
                    jQuery('#psource-chat-box-' + chat_id + ' div.psource-chat-module-users-list').height(messages_list_height);
                } else if (messages_list_height < users_list_height) {
                    chat_session_wrap_height += users_list_height;
                    jQuery('#psource-chat-box-' + chat_id + ' div.psource-chat-module-messages-list').height(users_list_height);
                }

                var message_list_height = jQuery('div#psource-chat-box-' + chat_id + ' div.psource-chat-module-messages-list').outerHeight(true);
                if (chat_session_wrap_height < chat_session_current_height) {
                    var height_diff = chat_session_current_height - chat_session_wrap_height;
                    //console.log('chat_session_size_message_list: message_list_height['+message_list_height+'] height_diff['+height_diff+']');

                    jQuery('div#psource-chat-box-' + chat_id + ' div.psource-chat-module-messages-list').height(message_list_height + height_diff);
                    jQuery('div#psource-chat-box-' + chat_id + ' div.psource-chat-module-users-list').height(message_list_height + height_diff);
                } else if (chat_session_wrap_height > chat_session_current_height) {
                    var height_diff = chat_session_current_height - chat_session_wrap_height;
                    jQuery('div#psource-chat-box-' + chat_id + ' div.psource-chat-module-messages-list').height(message_list_height + height_diff);
                    jQuery('div#psource-chat-box-' + chat_id + ' div.psource-chat-module-users-list').height(message_list_height + height_diff);
                }

            } else if ((chat_session['users_list_position'] == "above") || (chat_session['users_list_position'] == "below")) {

                if ((jQuery('#psource-chat-box-' + chat_id + ' div.psource-chat-module-users-list')) && (jQuery('#psource-chat-box-' + chat_id + ' div.psource-chat-module-users-list').is(":visible"))) {
                    chat_session_wrap_height += jQuery('#psource-chat-box-' + chat_id + ' div.psource-chat-module-users-list').outerHeight(true);
                }
                if ((jQuery('#psource-chat-box-' + chat_id + ' div.psource-chat-module-messages-list')) && (jQuery('#psource-chat-box-' + chat_id + ' div.psource-chat-module-messages-list').is(":visible"))) {
                    var messages_list_height = jQuery('#psource-chat-box-' + chat_id + ' div.psource-chat-module-messages-list').outerHeight(true);
                } else {
                    var messages_list_height = 0;
                }
                chat_session_wrap_height += messages_list_height;

                if (chat_session_wrap_height < chat_session_current_height) {
                    var height_diff = chat_session_current_height - chat_session_wrap_height;
                    jQuery('div#psource-chat-box-' + chat_id + ' div.psource-chat-module-messages-list').height(messages_list_height + height_diff + 1);
                } else if (chat_session_wrap_height > chat_session_current_height) {
                    var height_diff = chat_session_current_height - chat_session_wrap_height;
                    jQuery('div#psource-chat-box-' + chat_id + ' div.psource-chat-module-messages-list').height(messages_list_height + height_diff + 1);
                }
            }
        }
    },
    chat_session_apply_toolbar_permissions: function (chat_id, chat_session) {
        var chat_box = jQuery('#psource-chat-box-' + chat_id);
        var auth_type = psource_chat.settings['auth']['type'];
        var permission_group = auth_type === 'public_user' ? 'public_user' : 'wordpress';
        var permissions = chat_session['toolbar_permissions'] && chat_session['toolbar_permissions'][permission_group];
        var is_allowed = function (feature) {
            return !Array.isArray(permissions) || permissions.indexOf(feature) !== -1;
        };
        var uploads_enabled = chat_session['file_uploads_enabled'] === 'enabled'
            && psource_chat_localized.upload_settings
            && psource_chat_localized.upload_settings.enabled;
        var allow_uploads = is_allowed('uploads') && uploads_enabled;
        var allow_emojis = is_allowed('emojis') && chat_session['box_emoticons'] === 'enabled';
        var allow_markup = is_allowed('markup')
            && (chat_session['buttonbar'] === 'markup' || chat_session['buttonbar'] === 'enabled');
        var allow_links = is_allowed('links')
            && (chat_session['buttonbar'] === 'markup' || chat_session['buttonbar'] === 'enabled');

        chat_box.find('.psource-chat-action-menu-item-file-upload, .psource-chat-upload-container').toggle(allow_uploads);
        chat_box.find('.psource-chat-send-input-emoticons').toggleClass('psource-chat-auth-disabled', !allow_emojis);
        var emoji_picker = jQuery('.psource-chat-emoji-picker').filter(function () {
            return String(jQuery(this).attr('data-chat-id')) === String(chat_id);
        });
        if (!allow_emojis) {
            emoji_picker.removeClass('active').removeAttr('style');
        }
        emoji_picker.toggleClass('psource-chat-auth-disabled', !allow_emojis);

        var markup_buttons = chat_box.find('.psource-chat-markup-toolbar button');
        markup_buttons.each(function () {
            var is_link_button = jQuery(this).attr('data-markup-action') === 'link';
            jQuery(this).toggle(is_link_button ? allow_links : allow_markup);
        });
        chat_box.find('.psource-chat-markup-toolbar').toggle(markup_buttons.filter(function () {
            return jQuery(this).css('display') !== 'none';
        }).length > 0);
    },

    // This function contains somewhat funky logic. Its role is to keep certain module visible based on the users auth ability.
    // This function also considers the site type sessions which might be minimized.
    chat_session_set_auth_view: function () {

        jQuery('div.psource-chat-box-site.psource-chat-box-min div.psource-chat-module-login').hide();

        jQuery('div.psource-chat-box.psource-chat-box-max.psource-chat-session-closed div.psource-chat-module-session-status').show();
        jQuery('div.psource-chat-box.psource-chat-box-max.psource-chat-session-open div.psource-chat-module-session-status').hide();
        jQuery('div.psource-chat-box.psource-chat-box-min.psource-chat-session-closed div.psource-chat-module-session-status').hide();

        if (psource_chat.settings['auth']['type'] != undefined) {

            // Hide the chat module for login because the user is already there.
            jQuery('div.psource-chat-box div.psource-chat-module-login').hide();
            jQuery('div.psource-chat-box div.psource-chat-module-login-prompt').hide();
            jQuery('div.psource-chat-box div.psource-chat-module-sticky-message').hide();

            //jQuery('div.psource-chat-box div.psource-chat-module-header ul.psource-chat-actions-menu li.psource-chat-actions-settings-pop-out').show();
            if (jQuery('body').hasClass('psource-chat-pop-out'))
                jQuery('body.psource-chat-pop-out div.psource-chat-box div.psource-chat-module-header ul.psource-chat-actions-menu li.psource-chat-actions-settings-pop-out').hide();
            else
                jQuery('div.psource-chat-box div.psource-chat-module-header ul.psource-chat-actions-menu li.psource-chat-actions-settings-pop-out').show();

            // For WordPress type users we don't provide a login/logout functionality.
            if (psource_chat.settings['auth']['type'] == "wordpress") {
                jQuery('div.psource-chat-box ul.psource-chat-actions-menu li.psource-chat-action-menu-item-login').hide();
                jQuery('div.psource-chat-box ul.psource-chat-actions-menu li.psource-chat-action-menu-item-logout').hide();
            } else {
                jQuery('div.psource-chat-box ul.psource-chat-actions-menu li.psource-chat-action-menu-item-login').hide();

                jQuery('div.psource-chat-box ul.psource-chat-actions-menu li.psource-chat-action-menu-item-logout').show();
                jQuery('div.psource-chat-box-private ul.psource-chat-actions-menu li.psource-chat-action-menu-item-logout').hide();
            }

            for (var chat_id in psource_chat.settings['sessions']) {
                if (!jQuery('div#psource-chat-box-' + chat_id).length)
                    continue;

                var chat_session = psource_chat.settings['sessions'][chat_id];
                if (chat_session == undefined) continue;

                this.chat_session_apply_toolbar_permissions(chat_id, chat_session);

                if (jQuery('div#psource-chat-box-' + chat_session['id']).hasClass('psource-chat-session-ip-blocked')) {
                    if (chat_session['moderator'] == "no") {

                        jQuery('div#psource-chat-box-' + chat_session['id'] + '.psource-chat-session-ip-blocked div.psource-chat-module-banned-status').show();
                        jQuery('div#psource-chat-box-' + chat_session['id'] + '.psource-chat-session-ip-blocked div.psource-chat-module-messages-list').hide();
                        jQuery('div#psource-chat-box-' + chat_session['id'] + '.psource-chat-session-ip-blocked div.psource-chat-module-users-list').hide();
                        jQuery('div#psource-chat-box-' + chat_session['id'] + '.psource-chat-session-ip-blocked div.psource-chat-module-message-area').hide();
                        jQuery('div#psource-chat-box-' + chat_session['id'] + '.psource-chat-session-ip-blocked div.psource-chat-module-login').hide();
                    }
                } else if (jQuery('div#psource-chat-box-' + chat_session['id']).hasClass('psource-chat-session-user-blocked')) {
                    if (chat_session['moderator'] == "no") {

                        jQuery('div#psource-chat-box-' + chat_session['id'] + '.psource-chat-session-user-blocked div.psource-chat-module-banned-status').show();
                        jQuery('div#psource-chat-box-' + chat_session['id'] + '.psource-chat-session-user-blocked div.psource-chat-module-messages-list').hide();
                        jQuery('div#psource-chat-box-' + chat_session['id'] + '.psource-chat-session-user-blocked div.psource-chat-module-users-list').hide();
                        jQuery('div#psource-chat-box-' + chat_session['id'] + '.psource-chat-session-user-blocked div.psource-chat-module-message-area').hide();
                        jQuery('div#psource-chat-box-' + chat_session['id'] + '.psource-chat-session-user-blocked div.psource-chat-module-login').hide();
                    }
                } else {

                    //jQuery('div.psource-chat-box-'+chat_session['id']+' ul.psource-chat-actions-menu li.psource-chat-actions-settings').show();

                    if (chat_session['moderator'] == "no") {
                        jQuery('div#psource-chat-box-' + chat_session['id'] + ' div.psource-chat-module-banned-status').hide();

                        //if (chat_session['session_status'] == 'closed') {
                        if (jQuery('div#psource-chat-box-' + chat_session['id']).hasClass('psource-chat-session-closed')) {
                            jQuery('div#psource-chat-box-' + chat_session['id'] + ' div.psource-chat-module-message-area').hide();
                            jQuery('div#psource-chat-box-' + chat_session['id'] + ' div.psource-chat-module-sticky-message').hide();
                        } else {
                            jQuery('div#psource-chat-box-' + chat_session['id'] + ' div.psource-chat-module-message-area').show();

                            /*
                             if (chat_session['box_input_moderator_hide'] == 'enabled') {
                             if ((chat_session['users'] == undefined) || (chat_session['users']['moderators'] == undefined) || (jQuery.isEmptyObject(chat_session['users']['moderators']))) {
                             jQuery('div#psource-chat-box-'+chat_session['id']+' div.psource-chat-module-message-area').hide();
                             if (chat_session['session_type'] != 'private') {
                             jQuery('div#psource-chat-box-'+chat_id+' div.psource-chat-session-user-status-message').empty();
                             jQuery('div#psource-chat-box-'+chat_id+' div.psource-chat-session-user-status-message').html('<p>'+chat_session['box_input_moderator_hide_label']+'</p>');
                             jQuery('div#psource-chat-box-'+chat_id+' div.psource-chat-session-user-status-message').show();
                             psource_chat.chat_session_size_message_list;
                             }
                             } else {
                             var active_moderator_count = 0;

                             if ((Object.keys(chat_session['users']['moderators']).length > 0)) {
                             for (var user_id in chat_session['users']['moderators']) {
                             if (!chat_session['users']['moderators'].hasOwnProperty(user_id)) continue;
                             var chat_user = chat_session['users']['moderators'][user_id];
                             if (chat_user['connect_status'] == 'accepted') {
                             active_moderator_count += 1;
                             }
                             }
                             }

                             if (active_moderator_count == 0) {
                             jQuery('div#psource-chat-box-'+chat_session['id']+' div.psource-chat-module-message-area').hide();

                             if (chat_session['session_type'] != 'private') {
                             jQuery('div#psource-chat-box-'+chat_id+' div.psource-chat-session-user-status-message').empty();
                             jQuery('div#psource-chat-box-'+chat_id+' div.psource-chat-session-user-status-message').html('<p>'+chat_session['box_input_moderator_hide_label']+'</p>');
                             jQuery('div#psource-chat-box-'+chat_id+' div.psource-chat-session-user-status-message').show();
                             psource_chat.chat_session_size_message_list;
                             }

                             } else {
                             jQuery('div#psource-chat-box-'+chat_session['id']+' div.psource-chat-module-message-area').show();

                             if (chat_session['session_type'] != 'private') {
                             jQuery('div#psource-chat-box-'+chat_id+' div.psource-chat-session-user-status-message').hide();
                             }
                             }
                             }
                             } else {
                             jQuery('div#psource-chat-box-'+chat_session['id']+' div.psource-chat-module-message-area').show();
                             }
                             */
                        }
                    }

                    //if ((chat_session['session_type'] == "site") || (chat_session['session_type'] == "private")) {
                    if ((jQuery('div#psource-chat-box-' + chat_session['id']).hasClass('psource-chat-box-site')) || (jQuery('div#psource-chat-box-' + chat_session['id']).hasClass('psource-chat-box-private'))) {
                        // If the site chat box is minimized then we don't show the modules
                        if (jQuery('div#psource-chat-box-' + chat_session['id']).hasClass('psource-chat-box-min')) {
                            jQuery('div#psource-chat-box-' + chat_session['id'] + ' div.psource-chat-module-messages-list').hide();
                            jQuery('div#psource-chat-box-' + chat_session['id'] + ' div.psource-chat-module-users-list').hide();
                            jQuery('div#psource-chat-box-' + chat_session['id'] + ' div.psource-chat-module-message-area').hide();

                            jQuery('div#psource-chat-box-' + chat_session['id'] + ' ul.psource-chat-actions-menu li.psource-chat-actions-settings').hide();
                            jQuery('div#psource-chat-box-' + chat_session['id'] + ' ul.psource-chat-actions-menu li.psource-chat-actions-settings-pop-out').hide();
                        } else {
                            jQuery('div#psource-chat-box-' + chat_session['id'] + ' div.psource-chat-module-users-list').show();
                            jQuery('div#psource-chat-box-' + chat_session['id'] + ' div.psource-chat-module-messages-list').show();
                            jQuery('div#psource-chat-box-' + chat_session['id'] + ' div.psource-chat-module-message-area').show();

                            if (chat_session['moderator'] == "no") {
                                if (jQuery('div#psource-chat-box-' + chat_session['id']).hasClass('psource-chat-session-closed')) {
                                    jQuery('div#psource-chat-box-' + chat_session['id'] + ' div.psource-chat-module-message-area').hide();
                                } else {
                                    jQuery('div#psource-chat-box-' + chat_session['id'] + ' div.psource-chat-module-message-area').show();
                                }
                            }
                            jQuery('div#psource-chat-box-' + chat_session['id'] + ' ul.psource-chat-actions-menu li.psource-chat-actions-settings').show();

                            if (jQuery('body').hasClass('psource-chat-pop-out'))
                                jQuery('div#psource-chat-box-' + chat_session['id'] + ' ul.psource-chat-actions-menu li.psource-chat-actions-settings-pop-out').hide();
                            else
                                jQuery('div#psource-chat-box-' + chat_session['id'] + ' ul.psource-chat-actions-menu li.psource-chat-actions-settings-pop-out').show();
                        }
                    } else {
                        jQuery('div#psource-chat-box-' + chat_session['id'] + ' div.psource-chat-module-header ul.psource-chat-actions-menu li.psource-chat-actions-settings').show();
                        jQuery('div#psource-chat-box-' + chat_session['id'] + ' div.psource-chat-module-users-list').show();
                        jQuery('div#psource-chat-box-' + chat_session['id'] + ' div.psource-chat-module-messages-list').show();
                    }
                }
            }

        } else {
            // If the user id not authenticated we hide the status about the session being closed. Too many prompts
            jQuery('div.psource-chat-box div.psource-chat-module-session-status').hide();

            // Show the login menu. Hide the logout
            jQuery('div.psource-chat-box ul.psource-chat-actions-menu li.psource-chat-action-menu-item-login').show();
            jQuery('div.psource-chat-box ul.psource-chat-actions-menu li.psource-chat-action-menu-item-logout').hide();

            jQuery('div.psource-chat-box div.psource-chat-module-header ul.psource-chat-actions-menu li.psource-chat-actions-settings-pop-out').hide();

            for (var chat_id in psource_chat.settings['sessions']) {
                if (!jQuery('div#psource-chat-box-' + chat_id).length)
                    continue;

                var chat_session = psource_chat.settings['sessions'][chat_id];
                if (chat_session == undefined) continue;

                if ((jQuery('div#psource-chat-box-' + chat_session['id']).hasClass('psource-chat-session-ip-blocked'))
                    && (chat_session['moderator'] == "no")) {

                    jQuery('div#psource-chat-box-' + chat_session['id'] + '.psource-chat-session-ip-blocked div.psource-chat-module-banned-status').show();
                    jQuery('div#psource-chat-box-' + chat_session['id'] + '.psource-chat-session-ip-blocked div.psource-chat-module-login-prompt').hide();
                    jQuery('div#psource-chat-box-' + chat_session['id'] + '.psource-chat-session-ip-blocked div.psource-chat-module-messages-list').hide();
                    jQuery('div#psource-chat-box-' + chat_session['id'] + '.psource-chat-session-ip-blocked div.psource-chat-module-users-list').hide();
                    jQuery('div#psource-chat-box-' + chat_session['id'] + '.psource-chat-session-ip-blocked div.psource-chat-module-message-area').hide();
                    jQuery('div#psource-chat-box-' + chat_session['id'] + '.psource-chat-session-ip-blocked div.psource-chat-module-login').hide();
                    jQuery('div#psource-chat-box-' + chat_session['id'] + '.psource-chat-session-ip-blocked ul.psource-chat-actions-menu').hide();

                } else {
                    //Commented out as it shows the settings menu back, as soon as ajax request is sent
                    //jQuery('div#psource-chat-box-' + chat_session['id'] + ' ul.psource-chat-actions-menu').show();

                    jQuery('div#psource-chat-box-' + chat_session['id'] + ' div.psource-chat-module-message-area').hide();

                    if (((chat_session['session_type'] == "site") || (chat_session['session_type'] == "private")) && (jQuery('div#psource-chat-box-' + chat_session['id']).hasClass('psource-chat-box-min'))) {
                        jQuery('div#psource-chat-box-' + chat_session['id'] + ' div.psource-chat-module-login-prompt').hide();
                    } else {
                        if (chat_session['noauth_view'] == "default") {
                            if (jQuery('div#psource-chat-box-' + chat_session['id'] + ' div.psource-chat-module-login').is(":visible")) {
                                jQuery('div#psource-chat-box-' + chat_session['id'] + ' div.psource-chat-module-login-prompt').hide();
                                jQuery('div#psource-chat-box-' + chat_session['id'] + ' div.psource-chat-module-message-list').hide();
                                jQuery('div#psource-chat-box-' + chat_session['id'] + ' div.psource-chat-module-users-list').hide();
                            } else {
                                jQuery('div#psource-chat-box-' + chat_session['id'] + ' div.psource-chat-module-messages-list').show();
                                jQuery('div#psource-chat-box-' + chat_session['id'] + ' div.psource-chat-module-users-list').show();
                                jQuery('div#psource-chat-box-' + chat_session['id'] + ' div.psource-chat-module-login-prompt').show();
                            }
                            jQuery('div#psource-chat-box-' + chat_session['id'] + ' ul.psource-chat-actions-menu li.psource-chat-actions-settings').show();
                        } else if (chat_session['noauth_view'] == "login-only") {
                            jQuery('div#psource-chat-box-' + chat_session['id'] + ' div.psource-chat-module-login').show();
                            jQuery('div#psource-chat-box-' + chat_session['id'] + ' div.psource-chat-module-login button.psource-chat-login-cancel').hide();
                            jQuery('div#psource-chat-box-' + chat_session['id'] + ' div.psource-chat-module-messages-list').hide();
                            jQuery('div#psource-chat-box-' + chat_session['id'] + ' div.psource-chat-module-users-list').hide();
                            jQuery('div#psource-chat-box-' + chat_session['id'] + ' ul.psource-chat-actions-menu li.psource-chat-actions-settings').hide();
                        } else if (chat_session['noauth_view'] == "no-login") {
                            jQuery('div#psource-chat-box-' + chat_session['id'] + ' div.psource-chat-module-login-prompt').hide();
                            jQuery('div#psource-chat-box-' + chat_session['id'] + ' div.psource-chat-module-login').hide();
                            jQuery('div#psource-chat-box-' + chat_session['id'] + ' div.psource-chat-module-sticky-message').hide();

                            jQuery('div.psource-chat-box ul.psource-chat-actions-menu li.psource-chat-action-menu-item-login').hide();
                            jQuery('div.psource-chat-box ul.psource-chat-actions-menu li.psource-chat-action-menu-item-logout').hide();

                        } else if (chat_session['noauth_view'] == "sticky-message") {
                            var sticky_chat_box = jQuery('div#psource-chat-box-' + chat_session['id']);
                            sticky_chat_box.find('div.psource-chat-module-sticky-message').show();
                            sticky_chat_box.find('div.psource-chat-module-messages-list').hide();
                            sticky_chat_box.find('div.psource-chat-module-users-list').hide();
                            if (sticky_chat_box.find('div.psource-chat-module-login').is(':visible')) {
                                sticky_chat_box.find('div.psource-chat-module-login-prompt').hide();
                            } else {
                                sticky_chat_box.find('div.psource-chat-module-login-prompt').show();
                            }
                        }
                    }
                }
            }
        }

        psource_chat.chat_session_size_message_list();

        for (var chat_id in psource_chat.settings['sessions']) {
            if (!jQuery('div#psource-chat-box-' + chat_id).length)
                continue;

            var chat_session = psource_chat.settings['sessions'][chat_id];
            if (chat_session == undefined) continue;

            var availability_state = jQuery('#psource-chat-box-' + chat_id + ' .psource-chat-moderator-availability').attr('data-state');
            if (availability_state && availability_state !== 'available' && chat_session['moderator'] !== 'yes') {
                jQuery('#psource-chat-box-' + chat_id + ' div.psource-chat-module-message-area').hide();
            }

            var chat_box_width = jQuery('div#psource-chat-box-' + chat_id).width();
            var chat_box_menu_width = jQuery('div#psource-chat-box-' + chat_id + ' div.psource-chat-module-header div.psource-chat-module-header-actions').width();
            jQuery('div#psource-chat-box-' + chat_id + ' div.psource-chat-module-header div.psource-chat-module-header-title').width(chat_box_width - (chat_box_menu_width) - 5);
        }
    },

    chat_session_handle_keydown: function (event) {

        var chat_box_id = jQuery(this).parents('div.psource-chat-box').attr('id');
        var chat_id = chat_box_id.replace('psource-chat-box-', '');
        ;
        var chat_session = psource_chat.chat_session_get_session_by_id(chat_id);
        if (chat_session != undefined) {

            // http://stackoverflow.com/questions/23503254/not-working-jquery-enter-key-and-shift-enter-key
            // event.shiftKey check if shift+CR was used.

            var code = event.keyCode ? event.keyCode : event.which;

            if ((code.toString() != 13) || ((code.toString() == 13) && (event.shiftKey))) {
                // If the key is not CR or if the key is CR+shift
                var message_text = jQuery(this).val();
                if (chat_session['row_message_input_length'] > 0) {
                    if (message_text.length > chat_session['row_message_input_length']) {
                        var message_text_new = message_text.substr(0, chat_session['row_message_input_length']);
                        jQuery(this).val(message_text_new);
                        jQuery('#' + chat_box_id + ' div.psource-chat-module-message-area ul.psource-chat-send-meta li.psource-chat-send-input-length span.psource-chat-character-count').html(message_text_new.length);
                        //event.preventDefault();
                    } else {
                        jQuery('#' + chat_box_id + ' div.psource-chat-module-message-area ul.psource-chat-send-meta li.psource-chat-send-input-length span.psource-chat-character-count').html(message_text.length);
                    }
                } else {
                    jQuery('#' + chat_box_id + ' div.psource-chat-module-message-area ul.psource-chat-send-meta li.psource-chat-send-input-length span.psource-chat-character-count').html(message_text.length);
                }

            } else {
                // If the key is CR check if the chat session uses the send key.
                if (!jQuery('div#psource-chat-box-' + chat_id + '.psource-chat-box div.psource-chat-module-message-area button.psource-chat-send-button').length) {

                    event.preventDefault();

                    var $chatBox = jQuery('div#psource-chat-box-' + chat_id);
                    var message_text = jQuery(this).val().trim();
                    
                    console.log('Enter key - Message:', message_text);

                    // Prüfe ob Upload-System verfügbar ist und Queue-Uploads vorhanden sind
                    var hasUploads = false;
                    if (typeof PSChatUpload !== 'undefined') {
                        console.log('PSChatUpload available, checking queue...');
                        hasUploads = PSChatUpload.uploadQueue.some(function(item) {
                            return item.status === 'queued' && item.chatBox.is($chatBox);
                        });
                        console.log('Has uploads:', hasUploads);
                    }

                    // Senden nur wenn Text ODER Uploads vorhanden sind
                    if (message_text === '' && !hasUploads) {
                        console.log('Nothing to send via Enter');
                        return;
                    }

                    // IF we are NOT using the send button we want to remove the
                    //message_text = message_text.replace('\n', '');

                    if (typeof PSChatUpload !== 'undefined' && hasUploads) {
                        console.log('Processing uploads via Enter...');
                        
                        PSChatUpload.processQueueOnSend($chatBox, function(uploadReferences) {
                            console.log('Enter Upload callback - References:', uploadReferences);
                            // Text ohne Dateinamen (nur echten Text behalten)
                            var cleanMessage = PSChatUpload.cleanMessageText(message_text);
                            console.log('Enter Clean message:', cleanMessage);
                            
                            // Upload-Referenzen zur Nachricht hinzufügen
                            var finalMessage = cleanMessage;
                            if (uploadReferences && uploadReferences.length > 0) {
                                finalMessage = cleanMessage ? cleanMessage + ' ' + uploadReferences.join(' ') : uploadReferences.join(' ');
                            }
                            console.log('Enter Final message:', finalMessage);
                            
                            // Nachricht senden
                            if (finalMessage.trim() !== '') {
                                console.log('Sending final message via Enter:', finalMessage);
                                psource_chat.chat_session_enqueue_message(finalMessage, chat_session);
                                jQuery($chatBox.find('textarea.psource-chat-send')).val('').trigger('input');
                                jQuery('#' + chat_box_id + ' div.psource-chat-module-message-area ul.psource-chat-send-meta li.psource-chat-send-input-length span.psource-chat-character-count').html('0');
                            } else {
                                console.log('Final message is empty, not sending');
                            }
                        });
                    } else {
                        // Fallback: normales Verhalten
                        if (message_text != '') {
                            psource_chat.chat_session_enqueue_message(message_text, chat_session);
                            jQuery(this).val('').trigger('input');
                            jQuery('#' + chat_box_id + ' div.psource-chat-module-message-area ul.psource-chat-send-meta li.psource-chat-send-input-length span.psource-chat-character-count').html('0');
                        }
                    }
                } else {

                }
            }
        }
    },
    chat_session_handle_markup_toolbar: function (chat_id) {
        var chatBox = jQuery('#psource-chat-box-' + chat_id);
        var textarea = chatBox.find('textarea.psource-chat-send').first();

        if (!textarea.length) {
            return;
        }

        chatBox.find('button.psource-chat-markup-button')
            .off('click.psourceChatMarkup')
            .on('click.psourceChatMarkup', function (event) {
                event.preventDefault();

                var textareaElement = textarea.get(0);
                var start = textareaElement.selectionStart || 0;
                var end = textareaElement.selectionEnd || start;
                var selectedText = textarea.val().substring(start, end);
                var openMarkup = jQuery(this).attr('data-markup-open') || '';
                var closeMarkup = jQuery(this).attr('data-markup-close') || '';

                if (jQuery(this).attr('data-markup-action') === 'link') {
                    var linkUrl = window.prompt(jQuery(this).attr('data-markup-prompt'), 'https://');
                    if (!linkUrl) {
                        textarea.trigger('focus');
                        return;
                    }

                    linkUrl = jQuery.trim(linkUrl);
                    if (!/^https?:\/\//i.test(linkUrl)) {
                        linkUrl = 'https://' + linkUrl;
                    }

                    openMarkup = '[url=' + linkUrl + ']';
                    closeMarkup = '[/url]';
                    if (!selectedText) {
                        selectedText = linkUrl;
                    }
                }

                var replacement = openMarkup + selectedText + closeMarkup;
                var newValue = textarea.val().substring(0, start) + replacement + textarea.val().substring(end);
                textarea.val(newValue).trigger('input').trigger('focus');

                var selectionStart = start + openMarkup.length;
                var selectionEnd = selectionStart + selectedText.length;
                textareaElement.setSelectionRange(selectionStart, selectionEnd);
            });
    },
    chat_session_update_character_count: function (textarea) {
        var input = jQuery(textarea);
        var chatBox = input.closest('div.psource-chat-box');
        var counter = chatBox.find('li.psource-chat-send-input-length').first();

        if (!counter.length) {
            return;
        }

        var currentLength = input.val().length;
        var maximumLength = parseInt(input.attr('maxlength'), 10) || 0;
        var warningLength = maximumLength > 0 ? Math.ceil(maximumLength * 0.9) : 0;

        counter.find('.psource-chat-character-count').text(currentLength);
        counter.toggleClass('psource-chat-character-warning', warningLength > 0 && currentLength >= warningLength);
        counter.toggleClass('psource-chat-character-limit', maximumLength > 0 && currentLength >= maximumLength);
    },
    chat_session_handle_character_count: function (chat_id) {
        var textarea = jQuery('#psource-chat-box-' + chat_id + ' textarea.psource-chat-send').first();

        textarea.off('input.psourceChatCounter').on('input.psourceChatCounter', function () {
            psource_chat.chat_session_update_character_count(this);
        });
        psource_chat.chat_session_update_character_count(textarea);
    },
    chat_session_handle_send_button: function (chat_id) {
        var chat_session = psource_chat.chat_session_get_session_by_id(chat_id);

        if (jQuery('div#psource-chat-box-' + chat_id + '.psource-chat-box div.psource-chat-module-message-area button.psource-chat-send-button').length) {
            jQuery('div#psource-chat-box-' + chat_id + '.psource-chat-box div.psource-chat-module-message-area button.psource-chat-send-button').on( "click", function (event) {
                event.preventDefault();

                var $chatBox = jQuery('div#psource-chat-box-' + chat_id);
                var chat_textarea = $chatBox.find('textarea.psource-chat-send');
                var message_text = chat_textarea.val().trim();
                
                // Prüfe ob Upload-System verfügbar ist und Queue-Uploads vorhanden sind
                var hasUploads = false;
                if (typeof PSChatUpload !== 'undefined') {
                    hasUploads = PSChatUpload.uploadQueue.some(function(item) {
                        return item.status === 'queued' && item.chatBox.is($chatBox);
                    });
                }
                
                // Senden nur wenn Text ODER Uploads vorhanden sind
                if (message_text === '' && !hasUploads) {
                    return; // Nichts zu senden
                }
                
                // Prüfe ob Upload-System verfügbar ist
                if (typeof PSChatUpload !== 'undefined' && hasUploads) {
                    // Button deaktivieren während Upload/Send
                    var $sendButton = jQuery(this);
                    var originalButtonContent = $sendButton.html();
                    $sendButton.prop('disabled', true).attr('aria-busy', 'true');
                    if (!$sendButton.closest('.psource-chat-input-inline').length) {
                        $sendButton.text('Wird gesendet...');
                    }
                    function restoreSendButton() {
                        $sendButton.prop('disabled', false).removeAttr('aria-busy').html(originalButtonContent);
                    }
                    
                    PSChatUpload.processQueueOnSend($chatBox, function(uploadReferences) {
                        // Text ohne Dateinamen (nur echten Text behalten)
                        var cleanMessage = PSChatUpload.cleanMessageText(message_text);
                        
                        // Upload-Referenzen zur Nachricht hinzufügen
                        var finalMessage = cleanMessage;
                        if (uploadReferences && uploadReferences.length > 0) {
                            finalMessage = cleanMessage ? cleanMessage + ' ' + uploadReferences.join(' ') : uploadReferences.join(' ');
                        }
                        
                        // Nachricht senden
                        if (finalMessage.trim() !== '') {
                            psource_chat.chat_session_enqueue_message(finalMessage, chat_session);
                            chat_textarea.val('').trigger('input');
                            jQuery('#psource-chat-box-' + chat_id + ' div.psource-chat-module-message-area ul.psource-chat-send-meta li.psource-chat-send-input-length span.psource-chat-character-count').html('0');
                        }
                        
                        // Button wieder aktivieren
                        restoreSendButton();
                    }, restoreSendButton);
                } else {
                    // Fallback: normales Verhalten ohne Upload-System
                    if (message_text != '') {
                        psource_chat.chat_session_enqueue_message(message_text, chat_session);
                        jQuery(chat_textarea).val('').trigger('input');
                        jQuery('#psource-chat-box-' + chat_id + ' div.psource-chat-module-message-area ul.psource-chat-send-meta li.psource-chat-send-input-length span.psource-chat-character-count').html('0');
                    }
                }
            });
        } else {
            //jQuery('div#psource-chat-box-'+chat_id+'.psource-chat-box div.psource-chat-module-message-area textarea.psource-chat-send').on('keyup', psource_chat.chat_session_handle_keyup);
            jQuery('div#psource-chat-box-' + chat_id + '.psource-chat-box div.psource-chat-module-message-area textarea.psource-chat-send').on('keydown', psource_chat.chat_session_handle_keydown);
        }
    },
    /* Get a specific chat_session from out settings list by chat_id */
    chat_session_get_session_by_id: function (chat_id) {
        if (psource_chat.settings['sessions'][chat_id] != undefined)
            return psource_chat.settings['sessions'][chat_id];
    },
    /* Assign a chat_session to our settings list */
    chat_session_set_session_by_id: function (chat_id, chat_session) {
        psource_chat.settings['sessions'][chat_id] = chat_session;
    },
    chat_session_get_auth_type: function () {
        if (psource_chat.settings['auth']['type'] == undefined)
            return '';
        else
            return psource_chat.settings['auth']['type'];
    },
    chat_session_enqueue_message: function (message, chat_session) {

        var chat_id = chat_session['id'];

        if (psource_chat.send_data[chat_id] == undefined)
            psource_chat.send_data[chat_id] = {};

        if (message.length) {
            var microtime_timestamp = psource_chat.microtime(true);
            psource_chat.send_data[chat_id][microtime_timestamp] = message;
        }
        psource_chat.chat_session_messages_send();
    },
    chat_session_restore_blocked_messages: function (chat_id, message_ids) {
        var queued = psource_chat.send_data[chat_id];
        var textarea = jQuery('#psource-chat-box-' + chat_id + ' textarea.psource-chat-send').first();
        if (!queued || !textarea.length) return false;
        var messages = [];
        message_ids.forEach(function (id) {
            if (queued[id] !== undefined) {
                messages.push(queued[id]);
                delete queued[id];
            }
        });
        if (messages.length) {
            var current = textarea.val();
            textarea.val(messages.join('\n') + (current ? '\n' + current : '')).trigger('input');
        }
        return true;
    },
    chat_session_acknowledge_messages: function (messages) {
        Object.keys(messages || {}).forEach(function (chat_id) {
            if (!psource_chat.send_data[chat_id]) return;
            Object.keys(messages[chat_id]).forEach(function (id) {
                if (messages[chat_id][id] === true) delete psource_chat.send_data[chat_id][id];
            });
        });
    },
    chat_session_messages_send: function () {

        if (psource_chat.pids['chat_session_messages_send'] != '')
            return;

        var legacy_sessions_data = {};
        var modern_messages = [];

        if ((psource_chat.settings['sessions'] != undefined) && (Object.keys(psource_chat.settings['sessions']).length > 0)) {
            for (var chat_id in psource_chat.settings['sessions']) {
                if ((psource_chat.send_data[chat_id] != undefined) && (Object.keys(psource_chat.send_data[chat_id]).length > 0)) {
                    var chat_session = psource_chat.settings['sessions'][chat_id];

                    if (psource_chat.chat_session_should_use_rest(chat_id)) {
                        for (var message_id in psource_chat.send_data[chat_id]) {
                            if (!psource_chat.send_data[chat_id].hasOwnProperty(message_id)) continue;

                            modern_messages.push({
                                chat_id: chat_id,
                                message_id: message_id,
                                message: psource_chat.send_data[chat_id][message_id]
                            });
                        }
                    } else {
                        legacy_sessions_data[chat_id] = {};
                        legacy_sessions_data[chat_id]['id'] = chat_session['id'];
                        legacy_sessions_data[chat_id]['blog_id'] = chat_session['blog_id'];
                        legacy_sessions_data[chat_id]['session_type'] = chat_session['session_type'];
                    }

                    // Set a flag for this session so we don't make a sound when we update the message rows.
                    //commented out, as it plays the sound twice
                    //psource_chat.settings['sessions'][chat_id]['has_send_message'] = true;
                }
            }
        }

        if ((modern_messages.length > 0) && (psource_chat.errors['chat_session_messages_send'] < 10)) {
            psource_chat.pids['chat_session_messages_send'] = 'modern';

            var pending_requests = modern_messages.length;
            var on_modern_complete = function () {
                pending_requests -= 1;

                if (pending_requests < 1) {
                    psource_chat.pids['chat_session_messages_send'] = '';

                    if (Object.keys(legacy_sessions_data).length > 0) {
                        psource_chat.chat_session_messages_send();
                    } else {
                        setTimeout(function () {
                            psource_chat.chat_session_messages_send();
                        }, 1000);
                    }
                }
            };

            for (var modern_idx = 0; modern_idx < modern_messages.length; modern_idx++) {
                psource_chat.chat_session_send_message_modern(modern_messages[modern_idx]).always(on_modern_complete);
            }

            if (Object.keys(legacy_sessions_data).length == 0) {
                return;
            }
        }

        if ((Object.keys(legacy_sessions_data).length > 0) && (psource_chat.pids['chat_session_messages_send'] == '') && (psource_chat.errors['chat_session_messages_send'] < 10)) {
            psource_chat.chat_session_messages_send_legacy(legacy_sessions_data);
        }
    },
    chat_session_send_message_modern: function (message_data) {
        var deferred = jQuery.Deferred();
        var chat_session = psource_chat.chat_session_get_session_by_id(message_data['chat_id']);

        if (chat_session == undefined) {
            deferred.reject();
            return deferred.promise();
        }

        psource_chat.chat_session_ensure_rest_token(message_data['chat_id']).done(function () {
            jQuery.ajax({
                type: 'POST',
                url: psource_chat_localized['settings']['rest_url'] + 'messages',
                dataType: 'json',
                cache: false,
                headers: psource_chat.chat_session_get_rest_headers(message_data['chat_id']),
                data: {
                    session_id: chat_session['id'],
                    message: message_data['message']
                }
            }).done(function (reply_data) {
                if ((reply_data != undefined) && (reply_data['success'] == true)) {
                    if ((psource_chat.send_data[message_data['chat_id']] != undefined) && (psource_chat.send_data[message_data['chat_id']][message_data['message_id']] != undefined)) {
                        delete psource_chat.send_data[message_data['chat_id']][message_data['message_id']];
                    }
                    psource_chat.errors['chat_session_messages_send'] = 0;
                    deferred.resolve(reply_data);
                } else {
                    psource_chat.errors['chat_session_messages_send'] = parseInt(psource_chat.errors['chat_session_messages_send']) + 1;
                    deferred.reject(reply_data);
                }
            }).fail(function (jqXHR, textStatus, errorThrown) {
                if (jqXHR.responseJSON && (jqXHR.responseJSON.code === 'ip_blocked' || jqXHR.responseJSON.code === 'user_blocked' || jqXHR.responseJSON.code === 'moderator_unavailable')) {
                    if (!psource_chat.chat_session_restore_blocked_messages(message_data['chat_id'], [message_data['message_id']])) {
                        psource_chat.errors['chat_session_messages_send'] = 10;
                    }
                    window.alert(jqXHR.responseJSON.message);
                } else {
                    psource_chat.errors['chat_session_messages_send'] = parseInt(psource_chat.errors['chat_session_messages_send']) + 1;
                }
                console.log('chat_session_send_message_modern: error HTTP Status[' + jqXHR.status + '] ' + errorThrown);
                deferred.reject(jqXHR);
            });
        }).fail(function () {
            psource_chat.errors['chat_session_messages_send'] = parseInt(psource_chat.errors['chat_session_messages_send']) + 1;
            deferred.reject();
        });

        return deferred.promise();
    },
    chat_session_messages_send_legacy: function (sessions_data) {

            psource_chat.pids['chat_session_messages_send'] = jQuery.ajax({
                type: "POST",
                url: psource_chat_localized['settings']["ajax_url"],
                dataType: "json",
                cache: false,
                data: {
                    'function': 'chat_message_send',
                    'action': 'chatProcess',
                    'nonce': psource_chat_localized['settings']['nonce'],
                    'psource-chat-sessions': sessions_data,
                    'chat_messages': psource_chat.send_data,
                    'psource-chat-settings-request-uri': psource_chat_localized['settings']['REQUEST_URI']
                },
                error: function (jqXHR, textStatus, errorThrown) {
                    psource_chat.errors['chat_session_messages_send'] = parseInt(psource_chat.errors['chat_session_messages_send']) + 1;
                    console.log('chat_message_send: error HTTP Status[' + jqXHR.status + '] ' + errorThrown);
                },
                success: function (reply_data) {
                    psource_chat.pids['chat_session_messages_send'] = '';
                    if (reply_data != undefined) {
                        psource_chat.errors['chat_session_messages_send'] = 0;
                        psource_chat.chat_session_acknowledge_messages(reply_data['chat_messages']);

                        if (reply_data['errorStatus'] != undefined) {
                            if (reply_data['errorStatus'] == true) {
                                if (reply_data['errorText'] != undefined) {
                                    if (reply_data['errorCode'] === 'ip_blocked' || reply_data['errorCode'] === 'user_blocked' || reply_data['errorCode'] === 'moderator_unavailable') {
                                        var blocked_id = reply_data['chat_id'];
                                        if (psource_chat.send_data[blocked_id]) {
                                            if (!psource_chat.chat_session_restore_blocked_messages(blocked_id, Object.keys(psource_chat.send_data[blocked_id]))) {
                                                psource_chat.errors['chat_session_messages_send'] = 10;
                                            }
                                        } else {
                                            psource_chat.errors['chat_session_messages_send'] = 10;
                                        }
                                        window.alert(reply_data['errorText']);
                                    }
                                }
                            }
                        }
                    } else {
                        psource_chat.errors['chat_session_messages_send'] = parseInt(psource_chat.errors['chat_session_messages_send']) + 1;
                    }

                    var poll_interval = 1;
                    setTimeout(function () {
                        psource_chat.chat_session_messages_send();
                    }, poll_interval * 1000);
                },
                complete: function (e, xhr, settings) {
                    psource_chat.pids['chat_session_messages_send'] = '';
                    var poll_interval = 1;
                    setTimeout(function () {
                        psource_chat.chat_session_messages_send();
                    }, poll_interval * 1000);
                }
            });
    },

    /* Appends rows from AJAX reply to chat -box */
    chat_session_process_rows: function (chat_session, rows) {
        var updateContent = '';
        var chat_id = chat_session['id'];

        var new_rows_count = 0;

        for (var i in rows) {
            if (rows.hasOwnProperty(i)) {
                if (!jQuery('#psource-chat-box-' + chat_id + ' div.psource-chat-module-messages-list div#psource-chat-row-' + i).length) {
                    new_rows_count += 1;
                    if (chat_session['box_input_position'] == "top") {
                        updateContent = rows[i] + updateContent;
                    } else {
                        updateContent = updateContent + rows[i];
                    }
                }
            }
        }

        if (updateContent !== '') {
            var force_scroll_bottom = true;

            var container = jQuery('#psource-chat-box-' + chat_id + ' div.psource-chat-module-messages-list');
            var c_height = container.height();
            var row = jQuery('div.psource-chat-row', container).last();

            if (jQuery(row).length) {
                var r_height = jQuery(row).height();
                var r_offset = row.offset();

                var c_offset = container.offset();

                var diff_offset = r_offset.top - c_offset.top;
                if (diff_offset < c_height)
                    force_scroll_bottom = true;
                else
                    force_scroll_bottom = false
            }
            if (chat_session['box_input_position'] == "top") {
                jQuery('#psource-chat-box-' + chat_id + ' div.psource-chat-module-messages-list').prepend(updateContent);
                // Refresh avatar fallbacks for new content
                psource_chat.refresh_avatar_fallbacks();

            } else if (chat_session['box_input_position'] == "bottom") {
                jQuery('#psource-chat-box-' + chat_id + ' div.psource-chat-module-messages-list').append(updateContent);
                // Refresh avatar fallbacks for new content
                psource_chat.refresh_avatar_fallbacks();

                //Check User preference
                $auto_scroll = jQuery('.manage-auto-scroll').attr('data-auto_scroll');
                $auto_scroll = typeof( $auto_scroll ) != 'undefined' && $auto_scroll == 'on' ? true : false;

                if (force_scroll_bottom == true && $auto_scroll) {
                    var row = jQuery('#psource-chat-box-' + chat_id + ' div.psource-chat-module-messages-list div.psource-chat-row').last();
                    if (row.length) {
                        var r_position = row.position();
                        var c_scrollTop = container.scrollTop() + r_position.top;

                        jQuery('#psource-chat-box-' + chat_id + ' div.psource-chat-module-messages-list').animate({scrollTop: c_scrollTop}, 1000);
                    }
                }
            }

            // This will limit the number of message show to the user on entry and page reload. Default 100 per settings.
            if (chat_session['log_limit'] != undefined) {
                while (jQuery('#psource-chat-box-' + chat_id + ' div.psource-chat-module-messages-list div.psource-chat-row').length > chat_session['log_limit']) {
                    if (chat_session['box_input_position'] == "bottom") {
                        jQuery('#psource-chat-box-' + chat_id + ' div.psource-chat-module-messages-list div.psource-chat-row').eq(0).remove();
                    } else if (chat_session['box_input_position'] == "top") {
                        jQuery('#psource-chat-box-' + chat_id + ' div.psource-chat-module-messages-list div.psource-chat-row').last().remove();
                    }
                }
            }

            var grouped = psource_chat.mobile_grouping_contains(chat_id);
            var unread = grouped
                ? (psource_chat.mobile_group.minimized || psource_chat.mobile_group.active !== chat_id)
                : jQuery('#psource-chat-box-' + chat_id).hasClass('psource-chat-box-min');
            if ((new_rows_count > 0) && unread) {
                var prev_rows_count = jQuery('#psource-chat-box-' + chat_id + ' div.psource-chat-module-header span.psource-chat-title-count').attr('last_row_count');
                if ((prev_rows_count == '') || (prev_rows_count == undefined)) {
                    prev_rows_count = 0;
                } else {
                    prev_rows_count = parseInt(prev_rows_count);
                }
                var rows_count = new_rows_count + prev_rows_count;
                jQuery('#psource-chat-box-' + chat_id + ' div.psource-chat-module-header span.psource-chat-title-count').html('(' + rows_count + ')');
                jQuery('#psource-chat-box-' + chat_id + ' div.psource-chat-module-header span.psource-chat-title-count').attr('last_row_count', rows_count);
                if (grouped) psource_chat.mobile_grouping_render();
            }

            return true;
        }
    },
    chat_session_sanction_actions: function (chat_id) {
        var session = psource_chat.chat_session_get_session_by_id(chat_id);
        var box = jQuery('#psource-chat-box-' + chat_id);
        var auth = psource_chat.settings['auth'] || {};
        if (!session || !session.can_sanction || auth.type !== 'wordpress' || !auth.auth_hash) {
            box.find('.psource-chat-sanction-footer').remove();
            return;
        }
        box.addClass('psource-chat-can-sanction');
        box.find('.psource-chat-ban-menu').off('toggle.psourceBanMenu').on('toggle.psourceBanMenu', function () {
            if (!this.open) return;
            var menu = jQuery(this).find('.psource-chat-ban-options');
            var rect = this.querySelector('summary').getBoundingClientRect();
            var width = Math.min(Math.max(menu.outerWidth(), 192), window.innerWidth - 16);
            var spaceBelow = window.innerHeight - rect.bottom - 8;
            var spaceAbove = rect.top - 8;
            var useAbove = spaceBelow < 180 && spaceAbove > spaceBelow;
            var available = Math.max(0, useAbove ? spaceAbove : spaceBelow);
            menu.css({
                position: 'fixed', right: 'auto',
                left: Math.max(8, Math.min(rect.right - width, window.innerWidth - width - 8)) + 'px',
                top: useAbove ? 'auto' : rect.bottom + 'px',
                bottom: useAbove ? (window.innerHeight - rect.top) + 'px' : 'auto',
                maxHeight: Math.min(288, available) + 'px'
            });
        });
        box.find('.psource-chat-module-messages-list').off('scroll.psourceBanMenu').on('scroll.psourceBanMenu', function () {
            box.find('.psource-chat-ban-menu[open]').prop('open', false);
        });
        box.find('.psource-chat-sanction-footer').each(function () {
            var footer = jQuery(this);
            if (footer.attr('data-author') === auth.auth_hash) {
                footer.remove();
                return;
            }
            footer.show();
            footer.find('.psource-chat-allowlist-action').toggle(!!session.can_manage_allowlist);
            footer.find('.psource-chat-delete-account-action').toggle(!!session.can_delete_accounts);
            if (session.moderator !== 'yes') {
                footer.closest('ul').css('display', 'flex');
            }
        });
        box.find('.psource-chat-sanction-action').off('click.psourceSanction').on('click.psourceSanction', function () {
            var button = jQuery(this);
            var settings = psource_chat_localized.settings;
            button.closest('.psource-chat-ban-menu').prop('open', false);
            if ((button.closest('.psource-chat-sanction-footer').attr('data-guest') === '1' || button.attr('data-target') === 'ip') && !window.confirm(settings.sanction_guest_warning)) return;
            var permanent = button.attr('data-duration') === 'permanent';
            if (permanent && !window.confirm(settings.sanction_permanent_confirm)) return;
            var minutes = permanent ? '0' : window.prompt(settings.sanction_duration, '60');
            if (minutes === null) return;
            if (!/^(?:0|[1-9][0-9]{0,6})$/.test(minutes) || (!permanent && minutes === '0') || Number(minutes) > 5256000) {
                window.alert(settings.sanction_error);
                return;
            }
            var readDenied = button.attr('data-kind') === 'ban' && window.confirm(settings.sanction_read);
            var reason = window.prompt(settings.sanction_reason, '');
            if (reason === null) return;
            button.prop('disabled', true);
            jQuery.ajax({
                type: 'POST',
                url: settings.ajax_url,
                dataType: 'json',
                data: {
                    action: 'chatProcess', 'function': 'chat_session_sanction_user',
                    nonce: settings.nonce, chat_id: chat_id, chat_session: session,
                    message_id: button.closest('.psource-chat-sanction-footer').attr('data-message-id'),
                    kind: button.attr('data-kind'), target: button.attr('data-target') || 'author', minutes: minutes,
                    read_denied: readDenied ? '1' : '0', reason: reason
                }
            }).done(function (response) {
                window.alert(response && response.success ? settings.sanction_saved : (response && response.data) || settings.sanction_error);
            }).fail(function (xhr) {
                window.alert((xhr.responseJSON && (xhr.responseJSON.data || xhr.responseJSON.errorText)) || settings.sanction_error);
            }).always(function () {
                button.prop('disabled', false);
            });
        });
        box.find('.psource-chat-allowlist-action').off('click.psourceAllowlist').on('click.psourceAllowlist', function () {
            var button = jQuery(this);
            var settings = psource_chat_localized.settings;
            button.closest('.psource-chat-ban-menu').prop('open', false);
            if (!window.confirm(settings.allowlist_confirm)) return;
            button.prop('disabled', true);
            jQuery.ajax({
                type: 'POST', url: settings.ajax_url, dataType: 'json',
                data: {
                    action: 'chatProcess', 'function': 'chat_session_allow_target',
                    nonce: settings.nonce, chat_id: chat_id, chat_session: session,
                    message_id: button.closest('.psource-chat-sanction-footer').attr('data-message-id'),
                    target: button.attr('data-target')
                }
            }).done(function (response) {
                window.alert(response && response.success ? settings.allowlist_saved : (response && response.data) || settings.allowlist_error);
            }).fail(function (xhr) {
                window.alert((xhr.responseJSON && (xhr.responseJSON.data || xhr.responseJSON.errorText)) || settings.allowlist_error);
            }).always(function () {
                button.prop('disabled', false);
            });
        });
        box.find('.psource-chat-delete-account-action').off('click.psourceDeleteAccount').on('click.psourceDeleteAccount', function () {
            var button = jQuery(this);
            var settings = psource_chat_localized.settings;
            button.closest('.psource-chat-ban-menu').prop('open', false);
            if (!window.confirm(settings.delete_account_confirm)) return;
            button.prop('disabled', true);
            jQuery.ajax({
                type: 'POST', url: settings.ajax_url, dataType: 'json',
                data: {
                    action: 'chatProcess', 'function': 'chat_session_delete_account_link',
                    nonce: settings.nonce, chat_id: chat_id, chat_session: session,
                    message_id: button.closest('.psource-chat-sanction-footer').attr('data-message-id')
                }
            }).done(function (response) {
                if (response && response.success && response.data && response.data.url) {
                    window.location.assign(response.data.url);
                } else {
                    window.alert((response && response.data) || settings.delete_account_error);
                }
            }).fail(function (xhr) {
                window.alert((xhr.responseJSON && (xhr.responseJSON.data || xhr.responseJSON.errorText)) || settings.delete_account_error);
            }).always(function () {
                button.prop('disabled', false);
            });
        });
    },
    chat_session_report_actions: function (chat_id) {
        var session = psource_chat.chat_session_get_session_by_id(chat_id);
        var box = jQuery('#psource-chat-box-' + chat_id);
        var auth = psource_chat.settings.auth || {};
        var settings = psource_chat_localized.settings;
        var reasons = settings.report_reasons;
        if (!session || auth.type !== 'wordpress' || !auth.auth_hash || !Array.isArray(reasons) || !reasons.length) {
            box.find('.psource-chat-report-footer').remove();
            return;
        }
        box.find('.psource-chat-report-footer').each(function () {
            var footer = jQuery(this);
            if (footer.attr('data-author') === auth.auth_hash) {
                footer.remove();
                return;
            }
            footer.show().closest('ul').css('display', 'flex');
        });
        box.find('.psource-chat-report-action').off('click.psourceReport').on('click.psourceReport', function () {
            var button = jQuery(this);
            var choices = reasons.map(function (reason, index) { return (index + 1) + '. ' + reason; }).join('\n');
            var selected = window.prompt(settings.report_prompt + '\n\n' + choices);
            if (selected === null) return;
            if (!/^[1-9][0-9]*$/.test(selected) || Number(selected) > reasons.length) {
                window.alert(settings.report_error);
                return;
            }
            button.prop('disabled', true);
            jQuery.ajax({
                type: 'POST', url: settings.ajax_url, dataType: 'json',
                data: {
                    action: 'chatProcess', 'function': 'chat_session_report_message', nonce: settings.nonce,
                    chat_id: chat_id, chat_session: session,
                    message_id: button.closest('.psource-chat-report-footer').attr('data-message-id'),
                    reason_index: String(Number(selected) - 1)
                }
            }).done(function (response) {
                window.alert(response && response.success ? settings.report_saved + ' #' + response.data.ticket_id : (response && response.data) || settings.report_error);
            }).fail(function (xhr) {
                window.alert((xhr.responseJSON && (xhr.responseJSON.data || xhr.responseJSON.errorText)) || settings.report_error);
            }).always(function () {
                button.prop('disabled', false);
            });
        });
    },
    chat_session_admin_row_actions: function (chat_id) {

        psource_chat.chat_session_friendship_actions(chat_id);

        if (psource_chat.settings['auth']['auth_hash'] != undefined) {
            jQuery('div#psource-chat-box-' + chat_id + '.psource-chat-box-moderator div.psource-chat-module-messages-list div.psource-chat-row ul.psource-chat-row-footer li.psource-chat-user-invite a[rel="' + psource_chat.settings['auth']['auth_hash'] + '"]').each(function () {
                jQuery(this).parents('li.psource-chat-user-invite').hide();
            });
        }


        var selector = 'div#psource-chat-box-' + chat_id + '.psource-chat-box-moderator div.psource-chat-module-messages-list div.psource-chat-row ul.psource-chat-row-footer li.psource-chat-admin-actions-item a';
        jQuery(selector).off('click');
        jQuery(selector).on( "click", function (event) {
            event.preventDefault();

            var row_id = jQuery(this).parents('.psource-chat-row').attr('id').replace('psource-chat-row-', '');
            var chat_session = psource_chat.chat_session_get_session_by_id(chat_id);
            if (chat_session == undefined) return false;

            if (jQuery(this).hasClass('psource-chat-user-invite')) {
                var user_hash = jQuery(this).attr('rel');
                if (user_hash && user_hash !== psource_chat.settings['auth']['auth_hash']) {
                    psource_chat.chat_process_private_invite(user_hash);
                }
            } else if (jQuery(this).hasClass('psource-chat-admin-actions-item-delete')) {
                if (jQuery('div#psource-chat-box-' + chat_id + '.psource-chat-box-moderator div.psource-chat-module-messages-list #psource-chat-row-' + row_id).hasClass('psource-chat-row-deleted'))
                    var admin_action = "undelete";
                else
                    var admin_action = "delete";

                //console.log('chat_session_moderate_message: row_id['+row_id+']');
                jQuery.ajax({
                    type: "POST",
                    url: psource_chat_localized['settings']["ajax_url"],
                    cache: false,
                    dataType: "json",
                    data: {
                        'action': 'chatProcess',
                        'function': 'chat_session_moderate_message',
                        'nonce': psource_chat_localized['settings']['nonce'],
                        'chat_id': chat_id,
                        'chat_session': chat_session,
                        'row_id': row_id,
                        'moderate_action': admin_action,
                        //'psource-chat-auth': psource_chat.settings['auth'],
                        //'psource-chat-settings': psource_chat_localized['settings']
                        //'psource-chat-settings-abspath': psource_chat_localized['settings']['ABSPATH'],
                        'psource-chat-settings-request-uri': psource_chat_localized['settings']['REQUEST_URI']
                    },
                    success: function (reply_data) {
                        if (reply_data != undefined) {
                            if (reply_data['errorStatus'] != undefined) {
                                if (reply_data['errorStatus'] == true) {
                                    if (reply_data['errorText'] != undefined) {
                                        //console.log("Chat: chat_session_moderate_message: reply [%s]", reply_data['errorText']);
                                    }
                                }
                            }
                        }
                    }
                });

            } else if (jQuery(this).hasClass('psource-chat-admin-actions-item-block-ip')) {
                if (jQuery('div#psource-chat-box-' + chat_id + '.psource-chat-box-moderator div.psource-chat-module-messages-list #psource-chat-row-' + row_id).hasClass('psource-chat-row-ip-blocked'))
                    var admin_action = "unblock-ip";
                else
                    var admin_action = "block-ip";

                jQuery.ajax({
                    type: "POST",
                    url: psource_chat_localized['settings']["ajax_url"],
                    cache: false,
                    dataType: "json",
                    data: {
                        'action': 'chatProcess',
                        'function': 'chat_session_moderate_ipaddress',
                        'nonce': psource_chat_localized['settings']['nonce'],
                        'chat_id': chat_id,
                        'chat_session': chat_session,
                        'row_id': row_id,
                        'moderate_action': admin_action,
                        //'psource-chat-auth': psource_chat.settings['auth'],
                        //'psource-chat-settings': psource_chat_localized['settings']
                        //'psource-chat-settings-abspath': psource_chat_localized['settings']['ABSPATH'],
                        'psource-chat-settings-request-uri': psource_chat_localized['settings']['REQUEST_URI']
                    },
                    success: function (reply_data) {
                        if (!reply_data || !reply_data.success) {
                            window.alert((reply_data && reply_data.data) || psource_chat_localized['settings']['ip_moderation_error']);
                        }
                    },
                    error: function (xhr) {
                        window.alert((xhr.responseJSON && (xhr.responseJSON.data || xhr.responseJSON.errorText)) || psource_chat_localized['settings']['ip_moderation_error']);
                    }
                });
            } else if (jQuery(this).hasClass('psource-chat-admin-actions-item-block-user')) {
                if (jQuery('div#psource-chat-box-' + chat_id + '.psource-chat-box-moderator div.psource-chat-module-messages-list #psource-chat-row-' + row_id).hasClass('psource-chat-row-user-blocked'))
                    var moderate_action = "unblock-user";
                else
                    var moderate_action = "block-user";

                jQuery.ajax({
                    type: "POST",
                    url: psource_chat_localized['settings']["ajax_url"],
                    cache: false,
                    dataType: "json",
                    data: {
                        'action': 'chatProcess',
                        'function': 'chat_session_moderate_user',
                        'nonce': psource_chat_localized['settings']['nonce'],
                        'chat_id': chat_id,
                        'chat_session': chat_session,
                        'row_id': row_id,
                        'moderate_action': moderate_action,
                        //'psource-chat-auth': psource_chat.settings['auth'],
                        //'psource-chat-settings': psource_chat_localized['settings']
                        //'psource-chat-settings-abspath': psource_chat_localized['settings']['ABSPATH'],
                        'psource-chat-settings-request-uri': psource_chat_localized['settings']['REQUEST_URI']
                    },
                    success: function (reply_data) {
                        if (!reply_data || !reply_data.success) {
                            window.alert((reply_data && reply_data.data) || psource_chat_localized['settings']['user_moderation_error']);
                        }
                    },
                    error: function (xhr) {
                        window.alert((xhr.responseJSON && (xhr.responseJSON.data || xhr.responseJSON.errorText)) || psource_chat_localized['settings']['user_moderation_error']);
                    }
                });
            }
            return false;
        });
    },
    chat_session_friendship_actions: function (chat_id) {
        var session = psource_chat.chat_session_get_session_by_id(chat_id);
        if (!session || session.moderator !== 'yes' || session.session_type === 'private') return;

        var $box = jQuery('#psource-chat-box-' + chat_id);
        var $items = $box.find('.psource-chat-friendship-action').filter(function () {
            return !jQuery(this).data('friendshipRequested');
        }).slice(0, 50);
        if (!$items.length) return;
        var ids = [];
        $items.each(function () {
            var $item = jQuery(this);
            $item.data('friendshipRequested', true);
            ids.push($item.attr('data-message-id'));
        });
        var settings = psource_chat_localized.settings;
        jQuery.ajax({
            type: 'POST',
            url: settings.ajax_url,
            dataType: 'json',
            data: {
                action: 'chatProcess',
                function: 'chat_session_friendship_status',
                nonce: settings.nonce,
                chat_id: chat_id,
                chat_session: session,
                message_ids: ids
            }
        }).done(function (reply) {
            if (!reply || !reply.success || !reply.data) {
                window.alert(reply && reply.data && reply.data.message ? reply.data.message : settings.friendship.error);
                return;
            }
            $items.each(function () {
                var $item = jQuery(this);
                var info = reply.data[$item.attr('data-message-id')];
                if (!info) return;
                var $button = $item.find('button');
                $button.empty();
                if (info.state === 'add') {
                    $button.append('<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><circle cx="9" cy="7" r="3.5"></circle><path d="M2.5 20v-1.5a6.5 6.5 0 0 1 13 0V20M19 10v7m-3.5-3.5h7"></path></svg>');
                } else {
                    $button.text(info.state === 'friend' ? '✓' : '…');
                }
                $button.off('click').prop('disabled', false)
                    .attr({title: info.label, 'aria-label': info.label, 'aria-disabled': info.state !== 'add' ? 'true' : 'false'});
                $item.show();
                if (info.state === 'add') {
                    $button.on('click', function () {
                        $button.prop('disabled', true);
                        jQuery.ajax({
                            type: 'POST',
                            url: settings.ajax_url,
                            dataType: 'text',
                            data: {
                                action: 'cpc_friends_add',
                                security: settings.friendship.nonce,
                                user_id: info.user_id
                            }
                        }).done(function (response) {
                            if (!/^[1-9][0-9]*$/.test(response.trim())) {
                                $button.prop('disabled', false);
                                window.alert(settings.friendship.send_error);
                                return;
                            }
                            $box.find('.psource-chat-friendship-action').removeData('friendshipRequested');
                            psource_chat.chat_session_friendship_actions(chat_id);
                        }).fail(function () {
                            $button.prop('disabled', false);
                            window.alert(settings.friendship.send_error);
                        });
                    });
                }
            });
            psource_chat.chat_session_friendship_actions(chat_id);
        }).fail(function (xhr) {
            var message = xhr.responseJSON && xhr.responseJSON.data && xhr.responseJSON.data.message;
            window.alert(message || settings.friendship.error);
        });
    },
    // Process Deleted Rows from AJAX meta information
    chat_session_admin_process_row_delete_actions: function (chat_id, deleted_rows) {
        var delete_row_class = 'psource-chat-row-deleted';

        jQuery('#psource-chat-box-' + chat_id + ' div.psource-chat-module-messages-list div.psource-chat-row').each(function () {
            var row_id_full = jQuery(this).attr('id');
            var row_id = row_id_full.replace('psource-chat-row-', '');
            var item_found = jQuery.inArray(row_id, deleted_rows);
            if (item_found == -1) {
                jQuery('#psource-chat-box-' + chat_id + ' div.psource-chat-module-messages-list #' + row_id_full).removeClass(delete_row_class);
                jQuery('#psource-chat-box-' + chat_id + ' div.psource-chat-module-messages-list #' + row_id_full + " ul.psource-chat-row-footer li.psource-chat-admin-actions-item a.psource-chat-admin-actions-item-delete").attr({'title': psource_chat_localized['settings']["row_delete_text"], 'aria-label': psource_chat_localized['settings']["row_delete_text"]});
            } else {
                jQuery('#psource-chat-box-' + chat_id + ' div.psource-chat-module-messages-list #' + row_id_full).addClass(delete_row_class);
                jQuery('#psource-chat-box-' + chat_id + ' div.psource-chat-module-messages-list #' + row_id_full + " ul.psource-chat-row-footer li.psource-chat-admin-actions-item a.psource-chat-admin-actions-item-delete").attr({'title': psource_chat_localized['settings']["row_undelete_text"], 'aria-label': psource_chat_localized['settings']["row_undelete_text"]});
            }
        });
    },
    // Process Blocked IP Addresses from AJAX meta information
    chat_session_admin_process_blocked_ip_addresses: function (chat_id, blocked_rows, current_blocked) {
        var box = jQuery('#psource-chat-box-' + chat_id);
        box.toggleClass('psource-chat-session-ip-blocked', !!current_blocked);
        if (!Array.isArray(blocked_rows)) return;
        box.find('div.psource-chat-module-messages-list div.psource-chat-row').each(function () {
            var row_id = jQuery(this).attr('id').replace('psource-chat-row-', '');
            jQuery(this).toggleClass('psource-chat-row-ip-blocked', jQuery.inArray(row_id, blocked_rows) !== -1);
        });
    },
    chat_session_admin_process_blocked_users: function (chat_id, blocked_rows, current_blocked) {
        var box = jQuery('#psource-chat-box-' + chat_id);
        box.toggleClass('psource-chat-session-user-blocked', !!current_blocked);
        if (!Array.isArray(blocked_rows)) return;
        box.find('div.psource-chat-module-messages-list div.psource-chat-row').each(function () {
            var row_id = jQuery(this).attr('id').replace('psource-chat-row-', '');
            jQuery(this).toggleClass('psource-chat-row-user-blocked', jQuery.inArray(row_id, blocked_rows) !== -1);
        });
    },
    chat_session_process_status_change: function (chat_id, chat_session_status) {

        psource_chat.settings['sessions'][chat_id]['session_status'] = chat_session_status;
        if (chat_session_status == "open") {
            jQuery('div#psource-chat-box-' + chat_id).removeClass('psource-chat-session-closed');
            jQuery('div#psource-chat-box-' + chat_id).addClass('psource-chat-session-open');
        } else {
            jQuery('div#psource-chat-box-' + chat_id).removeClass('psource-chat-session-open');
            jQuery('div#psource-chat-box-' + chat_id).addClass('psource-chat-session-closed');
        }
    },
    chat_session_status_update: function (chat_id, chat_session_status) {

        // We are closing the chat session
        jQuery.ajax({
            type: "POST",
            url: psource_chat_localized['settings']["ajax_url"],
            cache: false,
            dataType: "json",
            data: {
                'action': 'chatProcess',
                'function': 'chat_session_moderate_status',
                'nonce': psource_chat_localized['settings']['nonce'],
                'chat_session': psource_chat.chat_session_get_session_by_id(chat_id),
                'chat_session_status': chat_session_status,
                //'psource-chat-auth': psource_chat.settings['auth'],
                //'psource-chat-settings': psource_chat_localized['settings']
                //'psource-chat-settings-abspath': psource_chat_localized['settings']['ABSPATH'],
                'psource-chat-settings-request-uri': psource_chat_localized['settings']['REQUEST_URI']
            },
            success: function (reply_data) {
                if (reply_data != undefined) {
                    if (reply_data['errorStatus'] != undefined) {
                        if (reply_data['errorStatus'] == true) {
                            if (reply_data['errorText'] != undefined) {
                                //console.log("Chat: chat_session_moderate_user: reply [%s]", reply_data['errorText']);
                            }
                        }
                    }
                }
            }
        });
    },
    chat_session_click_avatar_row: function (chat_id) {
        // We unbind the click first to prevent previous events bindings.
        //jQuery('div#psource-chat-box-'+chat_id+' div.psource-chat-module-messages-list .psource-chat-row-avatar a.psource-chat-user-avatar').off('click'); // Works for jQuery 1.4.2

        // Then setup a new click binding.
        jQuery('div#psource-chat-box-' + chat_id + ' div.psource-chat-module-messages-list div.psource-chat-row p.psource-chat-message a.psource-chat-user').off('click');
        jQuery('div#psource-chat-box-' + chat_id + ' div.psource-chat-module-messages-list div.psource-chat-row p.psource-chat-message a.psource-chat-user').on( "click", function (event) {
            event.preventDefault();

            var name_title = jQuery(this).attr('title');
            if (name_title != '') {
                var textarea_el = jQuery('#psource-chat-box-' + chat_id + ' textarea.psource-chat-send');
                var existing_text = jQuery(textarea_el).val();
                if (psource_chat.isPlaceholderSupported == false) {
                    //console.log('isPlaceholderSupported is FALSE');

                    var placeholder_text = jQuery(textarea_el).attr('placeholder');
                    //console.log('placeholder_text['+placeholder_text+'] existing_text['+existing_text+']');
                    if (placeholder_text == existing_text) {
                        existing_text = '';
                    }
                }
                if (existing_text != '') existing_text = existing_text + ' ';
                existing_text = existing_text + name_title + ' ';
                //psource_chat.moveCaretToEnd(textarea_el);
                jQuery(textarea_el).val(existing_text).trigger('focus');
            }
            event.preventDefault();
            return false;
        });
    },
    chat_session_add_user_to_list: function (chat_id, user, user_type) {
        var chat_session = psource_chat.chat_session_get_session_by_id(chat_id);
        if (chat_session == undefined) return;

        if (chat_session['users_list_position'] == "none") return;

        var user_id = user.auth_hash;

        if (!jQuery('div#psource-chat-box-' + chat_id + ' div.psource-chat-module-users-list ul.psource-chat-' + user_type).length) {
            jQuery('div#psource-chat-box-' + chat_id + ' div.psource-chat-module-users-list').append('<ul class="psource-chat-' + user_type + '"></ul>');
        }

        if (!jQuery('div#psource-chat-box-' + chat_id + ' div.psource-chat-module-users-list ul.psource-chat-' + user_type + ' li#psource-chat-user-' + user_id).length) {
            var $user_item = jQuery('<li>', {
                id: 'psource-chat-user-' + user_id,
                class: 'psource-chat-user'
            });
            var $user_link = jQuery('<a>', { href: '#' }).attr('title', '@' + user.name);
            var $avatar;

            if (user.avatar) {
                $avatar = jQuery(user.avatar).filter('img').first();
                if (!$avatar.length) {
                    $avatar = jQuery(user.avatar).find('img').first();
                }
            }

            if (chat_session.users_list_show == 'avatar') {
                if ($avatar && $avatar.length) {
                    $user_item.addClass('psource-chat-user-avatar-only');
                    $user_link.append($avatar);
                } else {
                    $user_item.addClass('psource-chat-user-avatar-fallback');
                    $user_link.text(user.name);
                }
            } else if (chat_session.users_list_show == 'avatar_name' && $avatar && $avatar.length) {
                $user_item.addClass('psource-chat-user-avatar-name');
                $user_link.append(jQuery('<span>', { class: 'psource-chat-user-avatar-wrap' }).append($avatar));
                $user_link.append(jQuery('<span>', {
                    class: 'psource-chat-user-name-label',
                    text: user.name
                }));
            } else if (chat_session.users_list_show == 'avatar_name') {
                $user_item.addClass('psource-chat-user-avatar-fallback');
                $user_link.text(user.name);
            } else {
                $user_item.addClass('psource-chat-user-name');
                $user_link.text(user.name);
            }

            $user_item.append($user_link);
            var auth = psource_chat.settings.auth || {};
            var configured = chat_session.users_list_context_actions;
            var isSelf = !!auth.auth_hash && user_id === auth.auth_hash;
            var actionType = isSelf && auth.type === 'wordpress' ? 'wordpress' : user.user_type;
            var enabled = configured && Array.isArray(configured[actionType]) ? configured[actionType] : [];
            var showOwnStatus = isSelf && auth.type === 'wordpress' && enabled.indexOf('status') !== -1;
            var showOtherActions = !isSelf && (user.user_type === 'wordpress' || user.user_type === 'public_user') && enabled.some(function (action) { return action !== 'status'; });
            function mentionUser() {
                var name_title = $user_link.attr('title');
                if (name_title != '') {
                    var textarea_el = jQuery('#psource-chat-box-' + chat_id + ' textarea.psource-chat-send');
                    var existing_text = jQuery(textarea_el).val();
                    if (psource_chat.isPlaceholderSupported == false) {
                        var placeholder_text = jQuery(textarea_el).attr('placeholder');
                        if (placeholder_text == existing_text) {
                            existing_text = '';
                        }
                    }
                    if (existing_text != '') existing_text = existing_text + ' ';
                    existing_text = existing_text + name_title + ' ';
                    jQuery(textarea_el).val(existing_text).trigger('focus');
                }
            }
            if (showOwnStatus || showOtherActions) {
                var menuText = psource_chat_localized.settings.participant_menu;
                var $menu = jQuery('<details>', {class: 'psource-chat-participant-menu'});
                var $summary = jQuery('<summary>', {'aria-hidden': 'true', tabindex: '-1'});
                var optionsId = 'psource-chat-participant-options-' + chat_id + '-' + user_id;
                var $options = jQuery('<div>', {id: optionsId, class: 'psource-chat-participant-options'});
                var $box = jQuery('#psource-chat-box-' + chat_id);
                var resizeObserver = null;
                function positionMenu() {
                    if (!$menu.prop('open')) return;
                    var boxElement = $box[0];
                    var boxRect = boxElement.getBoundingClientRect();
                    var anchor = $user_link[0].getBoundingClientRect();
                    var boxLeft = boxRect.left + boxElement.clientLeft;
                    var boxTop = boxRect.top + boxElement.clientTop;
                    var leftLimit = Math.max(0, -boxLeft);
                    var topLimit = Math.max(0, -boxTop);
                    var rightLimit = Math.min(boxElement.clientWidth, window.innerWidth - boxLeft);
                    var bottomLimit = Math.min(boxElement.clientHeight, window.innerHeight - boxTop);
                    var width = Math.max(0, rightLimit - leftLimit);
                    var height = Math.max(0, bottomLimit - topLimit);
                    $menu.css({maxWidth: width + 'px', maxHeight: height + 'px'});
                    $options.css({maxWidth: width + 'px', maxHeight: height + 'px'});
                    var menuRect = $menu[0].getBoundingClientRect();
                    var left = anchor.left - boxLeft;
                    var below = anchor.bottom - boxTop;
                    var above = anchor.top - boxTop - menuRect.height;
                    var top = below + menuRect.height <= bottomLimit ? below : (above >= topLimit ? above : below);
                    $menu.css({
                        left: Math.max(leftLimit, Math.min(left, rightLimit - menuRect.width)) + 'px',
                        top: Math.max(topLimit, Math.min(top, bottomLimit - menuRect.height)) + 'px'
                    });
                }
                function stopPositioning() {
                    jQuery(window).off('resize', positionMenu);
                    window.removeEventListener('scroll', positionMenu, true);
                    document.removeEventListener('click', closeOnOutsideClick);
                    if (resizeObserver) {
                        resizeObserver.disconnect();
                        resizeObserver = null;
                    }
                }
                function closeOnOutsideClick(event) {
                    if (!$menu[0].contains(event.target) && !$user_link[0].contains(event.target)) {
                        $menu.prop('open', false);
                    }
                }
                $user_link.attr('role', 'button').attr('aria-expanded', 'false').attr('aria-controls', optionsId)
                    .attr('aria-label', user.name + ': ' + menuText.title);
                $menu.append($summary, $options).on('toggle', function () {
                    $user_link.attr('aria-expanded', this.open ? 'true' : 'false');
                    if (!this.open) {
                        stopPositioning();
                        return;
                    }
                    jQuery('div.psource-chat-box details.psource-chat-participant-menu[open]').not(this).prop('open', false);
                    $options.empty();
                    var row = $box.find('.psource-chat-module-messages-list .psource-chat-row').filter(function () {
                        return jQuery(this).hasClass('psource-chat-row-auth_hash-' + user_id) && jQuery(this).attr('data-user-type') === user.user_type;
                    }).last();
                    function addAction(label, callback, current) {
                        if (!label) return;
                        var attributes = {type: 'button', text: label};
                        if (typeof current === 'boolean') attributes['aria-pressed'] = current ? 'true' : 'false';
                        jQuery('<button>', attributes).on('click', function () {
                            $menu.prop('open', false);
                            callback();
                        }).appendTo($options);
                    }
                    function addExisting(element) {
                        if (!element.length || element.css('display') === 'none' || element.prop('disabled') || element.attr('aria-disabled') === 'true') return;
                        var label = element.attr('aria-label') || element.attr('title') || element.text().trim();
                        addAction(label, function () { element.trigger('click'); });
                    }
                    if (showOwnStatus) {
                        var $status = jQuery('<div>', {class: 'psource-chat-participant-status'});
                        var $indicator = jQuery('<span>', {class: 'psource-chat-ab-icon psource-chat-ab-icon-' + psource_chat.settings.auth.chat_status, 'aria-hidden': 'true'});
                        var $select = jQuery('<select>', {class: 'psource-chat-status-widget psource-chat-participant-status-select', 'aria-label': menuText.status});
                        Object.keys(menuText.statuses || {}).forEach(function (status) {
                            jQuery('<option>', {value: status, text: menuText.statuses[status]}).appendTo($select);
                        });
                        $select.val(psource_chat.settings.auth.chat_status).on('change', function () {
                            if (psource_chat.settings.auth.chat_status !== jQuery(this).val()) {
                                psource_chat.chat_process_user_status_change(jQuery(this).val());
                            }
                        });
                        $status.append($indicator, $select).appendTo($options);
                    }
                    if (showOtherActions && enabled.indexOf('invite') !== -1 && auth.type === 'wordpress' && chat_session.session_type !== 'private') {
                        addAction(menuText.invite, function () { psource_chat.chat_process_private_invite(user_id); });
                    }
                    if (showOtherActions && enabled.indexOf('friend') !== -1) addExisting(row.find('.psource-chat-friendship-action:visible button').first());
                    if (showOtherActions && enabled.indexOf('report') !== -1) addExisting(row.find('.psource-chat-report-footer:visible .psource-chat-report-action').first());
                    if (showOtherActions && enabled.indexOf('hide') !== -1 && $box.hasClass('psource-chat-box-moderator')) addExisting(row.find('.psource-chat-admin-actions-item-delete a').first());
                    if (showOtherActions && enabled.indexOf('mute') !== -1) addExisting(row.find('.psource-chat-sanction-footer:visible > .psource-chat-sanction-action').first());
                    if (showOtherActions && enabled.indexOf('ban') !== -1) {
                        row.find('.psource-chat-sanction-footer:visible .psource-chat-ban-options button').each(function () {
                            addExisting(jQuery(this));
                        });
                    }
                    if (!$options.children().length) $options.text(menuText.empty);
                    addAction('@: ' + menuText.mention, mentionUser);
                    positionMenu();
                    jQuery(window).on('resize', positionMenu);
                    window.addEventListener('scroll', positionMenu, true);
                    document.addEventListener('click', closeOnOutsideClick);
                    if (window.ResizeObserver) {
                        resizeObserver = new window.ResizeObserver(positionMenu);
                        resizeObserver.observe($box[0]);
                    }
                });
                $menu.data('participantMenuCleanup', stopPositioning);
                $box.append($menu);
                $user_item.data('participantMenu', $menu).data('participantMenuCleanup', stopPositioning);
                psource_chat.chat_session_bind_participant_menu($user_link, $menu);
            } else {
                $user_link.on('click', function (event) {
                    event.preventDefault();
                    mentionUser();
                });
            }
            jQuery('div#psource-chat-box-' + chat_id + ' div.psource-chat-module-users-list ul.psource-chat-' + user_type).append($user_item);
        }
    },
    chat_session_bind_participant_menu: function ($link, $menu) {
        var holdTimer = null;
        var clickTimer = null;
        var startTouch = null;
        var suppressClick = false;
        function cancelHold() {
            clearTimeout(holdTimer);
            holdTimer = null;
            startTouch = null;
        }
        function openMenu() {
            $menu.prop('open', true);
        }
        $link.addClass('psource-chat-participant-menu-trigger');
        $link.on('keydown', function (event) {
            if (event.key === ' ') {
                event.preventDefault();
                $link.trigger('click');
            } else if (event.key === 'Escape' && $menu.prop('open')) {
                event.preventDefault();
                $menu.prop('open', false);
            }
        });
        $menu.on('keydown', function (event) {
            if (event.key === 'Escape' && $menu.prop('open')) {
                event.preventDefault();
                $menu.prop('open', false);
                $link.trigger('focus');
            }
        });
        $link.on('contextmenu', function (event) {
            event.preventDefault();
            if (startTouch) {
                suppressClick = true;
                clearTimeout(clickTimer);
                clickTimer = setTimeout(function () { suppressClick = false; }, 1000);
            }
            cancelHold();
            openMenu();
        });
        $link.on('touchstart', function (event) {
            cancelHold();
            clearTimeout(clickTimer);
            suppressClick = false;
            var touches = event.originalEvent.touches;
            if (touches.length !== 1) return;
            startTouch = {x: touches[0].clientX, y: touches[0].clientY};
            holdTimer = setTimeout(function () {
                holdTimer = null;
                suppressClick = true;
                openMenu();
            }, 600);
        });
        $link.on('touchmove', function (event) {
            var touches = event.originalEvent.touches;
            if (!startTouch || touches.length !== 1 || Math.abs(touches[0].clientX - startTouch.x) > 10 || Math.abs(touches[0].clientY - startTouch.y) > 10) {
                cancelHold();
            }
        });
        $link.on('touchend touchcancel', function () {
            cancelHold();
            if (suppressClick) {
                clickTimer = setTimeout(function () { suppressClick = false; }, 1000);
            }
        });
        $link.on('click', function (event) {
            event.preventDefault();
            if (suppressClick) {
                suppressClick = false;
                clearTimeout(clickTimer);
                return;
            }
            $menu.prop('open', !$menu.prop('open'));
        });
    },
    chat_session_remove_user_from_list: function (chat_id, user_id, user_type) {
        var chat_session = psource_chat.chat_session_get_session_by_id(chat_id);
        if (chat_session == undefined) return;

        if (chat_session['users_list_position'] == "none") return;

        var $item = jQuery('div#psource-chat-box-' + chat_id + ' div.psource-chat-module-users-list ul.psource-chat-' + user_type + ' li#psource-chat-user-' + user_id);
        var cleanup = $item.data('participantMenuCleanup');
        if (cleanup) cleanup();
        var menu = $item.data('participantMenu');
        if (menu) menu.remove();
        $item.remove();
    },
    chat_session_private_update_title: function (chat_session) {

        // Update the private chat itle to show the users active in chat
        if (chat_session['session_type'] != "private") return;

        var user_text = '';
        var chat_id = chat_session['id'];

        // First from out internal session users list we check each type and user against the active_users received from the server. Remove items not found.
        if ((Object.keys(chat_session['users']).length > 0)) {
            for (var user_type in chat_session['users']) {
                if (!chat_session['users'].hasOwnProperty(user_type)) continue;

                if ((Object.keys(chat_session['users'][user_type]).length > 0)) {

                    for (var user_id in chat_session['users'][user_type]) {
                        if (!chat_session['users'][user_type].hasOwnProperty(user_id)) continue;

                        //var user = chat_session['users'][user_type][user_id];
                        if (chat_session['users'][user_type][user_id]['auth_hash'] != psource_chat.settings['auth']['auth_hash']) {
                            if (user_text != '') user_text = user_text + ',';
                            user_text = user_text + chat_session['users'][user_type][user_id]['name'];
                        }
                    }
                }
            }
        }
        if (user_text != '')
            jQuery('div#psource-chat-box-' + chat_id + ' div.psource-chat-module-header span.psource-chat-private-attendees').html(user_text);
        else
            jQuery('div#psource-chat-box-' + chat_id + ' div.psource-chat-module-header span.psource-chat-private-attendees').html('');

        if (psource_chat.mobile_grouping_contains(chat_id)) psource_chat.mobile_grouping_render();
    },
    chat_session_process_users_list: function (chat_id, active_users) {
        var chat_session = psource_chat.chat_session_get_session_by_id(chat_id);
        if (chat_session == undefined) return;

        var chat_user_entered_messages = '';
        var chat_user_exited_messages = '';
        var chat_user_declined_messages = '';
        var chat_user_pending_messages = '';

        if (chat_session['users'] == undefined) {
            chat_session['users'] = {};
        }

        // First from out internal session users list we check each type and user against the active_users received from the server. Remove items not found.
        if ((Object.keys(chat_session['users']).length > 0)) {
            for (var user_type in chat_session['users']) {
                if (!chat_session['users'].hasOwnProperty(user_type)) continue;

                if ((Object.keys(chat_session['users'][user_type]).length > 0)) {

                    for (var user_id in chat_session['users'][user_type]) {
                        if (!chat_session['users'][user_type].hasOwnProperty(user_id)) continue;

                        if (active_users[user_type][user_id] == undefined) {
                            // Remove from our visible list of users/moderators
                            psource_chat.chat_session_remove_user_from_list(chat_id, user_id, user_type);

                            if (chat_session['users'][user_type][user_id] != undefined) {
                                // We don't show ourselves to ourselves
                                if (user_id != psource_chat.settings['auth']['auth_hash']) {
                                    if (chat_user_exited_messages != '') chat_user_exited_messages += ', ';
                                    chat_user_exited_messages += chat_session['users'][user_type][user_id]['name'];
                                }

                                delete chat_session['users'][user_type][user_id];
                            }
                        }
                    }
                }
            }
        }

        // Second loop over the active_users list and add any new users.
        for (var user_type in active_users) {
            if (!active_users.hasOwnProperty(user_type)) return;

            if (chat_session['users'][user_type] == undefined) {
                chat_session['users'][user_type] = {};
            }

            if ((Object.keys(active_users[user_type]).length > 0)) {

                //var active_users_list = active_users[user_type];
                for (var user_id in active_users[user_type]) {
                    if (!active_users[user_type].hasOwnProperty(user_id)) continue;

                    var current_auth_hash = psource_chat.settings['auth']['auth_hash'];
                    if (current_auth_hash !== undefined && user_id == current_auth_hash) {
                        if (active_users[user_type][user_id]['connect_status'] == 'accepted') {
                            psource_chat.chat_session_add_user_to_list(chat_id, active_users[user_type][user_id], user_type);
                        }
                        continue;
                    }

                    // Track other participants without treating the current user as an arrival.
                    var connect_status = '';
                    if (chat_session['users'][user_type][user_id] == undefined) {
                        chat_session['users'][user_type][user_id] = active_users[user_type][user_id];
                        connect_status = active_users[user_type][user_id]['connect_status'];
                    } else {
                        if (chat_session['users'][user_type][user_id]['connect_status'] != active_users[user_type][user_id]['connect_status']) {
                            chat_session['users'][user_type][user_id] = active_users[user_type][user_id];
                            connect_status = active_users[user_type][user_id]['connect_status'];
                        } else if ((active_users[user_type][user_id]['connect_status'] == "pending") || (active_users[user_type][user_id]['connect_status'] == "declined")) {
                            connect_status = active_users[user_type][user_id]['connect_status'];
                        } else if (active_users[user_type][user_id]['connect_status'] == "exited") {
                            connect_status = active_users[user_type][user_id]['connect_status'];
                        }
                    }

                    if (connect_status == 'accepted') {
                        if (chat_user_entered_messages != '') chat_user_entered_messages += ', ';
                        chat_user_entered_messages += active_users[user_type][user_id]['name'];

                        psource_chat.chat_session_add_user_to_list(chat_id, active_users[user_type][user_id], user_type);

                    } else if (connect_status == 'pending') {
                        if (chat_user_pending_messages != '') chat_user_pending_messages += ', ';
                        chat_user_pending_messages += active_users[user_type][user_id]['name'];

                    } else if (connect_status == 'declined') {
                        if (chat_user_declined_messages != '') chat_user_declined_messages += ', ';
                        chat_user_declined_messages += active_users[user_type][user_id]['name'];

                    } else if (connect_status == 'exited') {
                        if (chat_user_exited_messages != '') chat_user_exited_messages += ', ';
                        chat_user_exited_messages += active_users[user_type][user_id]['name'];
                    }
                }
            } else {
                //if (chat_session['users'][user_type+'_active_count'] == undefined) {
                //	chat_session['users'][user_type+'_active_count'] = 0;
                //}
            }
        }

        if ((chat_session['users_enter_exit_status'] == 'enabled') && (psource_chat.settings['auth']['type'] != undefined)) {

            var users_enter_exit_delay = chat_session['users_enter_exit_delay'];
            users_enter_exit_delay = 1000 * users_enter_exit_delay;
            //console.log('users_enter_exit_delay['+users_enter_exit_delay+']');

            if (chat_user_entered_messages != '') {

                chat_user_entered_messages = psource_chat_localized['settings']['user_entered_chat'] + ': ' + chat_user_entered_messages;
                //console.log('chat_user_entered_messages['+chat_user_entered_messages+']');
                jQuery('div#psource-chat-box-' + chat_id + ' div.psource-chat-session-user-status-message').empty();
                jQuery('div#psource-chat-box-' + chat_id + ' div.psource-chat-session-user-status-message').html('<p>' + chat_user_entered_messages + '</p>');
                if (chat_session['session_type'] == 'private') {
                    //jQuery('div#psource-chat-box-'+chat_id+' div.psource-chat-session-user-status-message').show();
                    //psource_chat.chat_session_size_message_list();
                    jQuery('div#psource-chat-box-' + chat_id + ' div.psource-chat-session-user-status-message').show().delay(users_enter_exit_delay).fadeOut(psource_chat.chat_session_size_message_list);

                } else {
                    jQuery('div#psource-chat-box-' + chat_id + ' div.psource-chat-session-user-status-message').show().delay(users_enter_exit_delay).fadeOut(psource_chat.chat_session_size_message_list);
                }
            }

            if (chat_user_exited_messages != '') {
                chat_user_exited_messages = psource_chat_localized['settings']['user_exited_chat'] + ': ' + chat_user_exited_messages;

                //console.log('chat_user_exited_messages['+chat_user_exited_messages+']');
                jQuery('div#psource-chat-box-' + chat_id + ' div.psource-chat-session-user-status-message').empty();
                jQuery('div#psource-chat-box-' + chat_id + ' div.psource-chat-session-user-status-message').html('<p>' + chat_user_exited_messages + '</p>');
                //jQuery('div#psource-chat-box-'+chat_id+' div.psource-chat-session-user-status-message').show().delay(users_enter_exit_delay).fadeOut(psource_chat.chat_session_size_message_list);
                if (chat_session['session_type'] == 'private') {
                    jQuery('div#psource-chat-box-' + chat_id + ' div.psource-chat-session-user-status-message').show();
                    psource_chat.chat_session_size_message_list();
                } else {
                    jQuery('div#psource-chat-box-' + chat_id + ' div.psource-chat-session-user-status-message').show().delay(users_enter_exit_delay).fadeOut(psource_chat.chat_session_size_message_list);
                }

            }

            if (chat_session['session_type'] == 'private') {
                var chat_user_pending_declined_messages = '';
                if ((chat_user_pending_messages != '') || (chat_user_declined_messages != '')) {

                    if (chat_user_pending_messages != '') {
                        chat_user_pending_declined_messages += psource_chat_localized['settings']['user_pending_chat'] + ': ' + chat_user_pending_messages;
                    }

                    if (chat_user_declined_messages != '') {
                        chat_user_pending_declined_messages += psource_chat_localized['settings']['user_declined_chat'] + ': ' + chat_user_declined_messages;
                    }

                    if (chat_user_pending_declined_messages != '') {
                        //console.log('chat_user_pending_declined_messages['+chat_user_pending_declined_messages+']');
                        jQuery('div#psource-chat-box-' + chat_id + ' div.psource-chat-session-user-status-message').empty();
                        jQuery('div#psource-chat-box-' + chat_id + ' div.psource-chat-session-user-status-message').html('<p>' + chat_user_pending_declined_messages + '</p>');
                        //jQuery('div#psource-chat-box-'+chat_id+' div.psource-chat-session-user-status-message').show().delay(users_enter_exit_delay).fadeOut(psource_chat.chat_session_size_message_list);
                        jQuery('div#psource-chat-box-' + chat_id + ' div.psource-chat-session-user-status-message').show();
                    }
                } else {
                    //jQuery('div#psource-chat-box-'+chat_id+' div.psource-chat-session-user-status-message').empty();
                    //jQuery('div#psource-chat-box-'+chat_id+' div.psource-chat-session-user-status-message').hide();
                }
            }
        }

        psource_chat.chat_session_set_session_by_id(chat_id, chat_session);
        psource_chat.chat_session_private_update_title(chat_session);
    },
    chat_process_private_invite: function (user_hash) {

        if (user_hash != '') {
            //console.log('user_hash=['+user_hash+']');

            jQuery.ajax({
                type: "POST",
                url: psource_chat_localized['settings']["ajax_url"],
                cache: false,
                dataType: "json",
                data: {
                    'action': 'chatProcess',
                    'function': 'chat_session_invite_private',
                    'psource-chat-to-user': user_hash,
                    'nonce': psource_chat_localized['settings']['nonce'],
                    //'psource-chat-settings': psource_chat_localized['settings']
                    //'psource-chat-settings-abspath': psource_chat_localized['settings']['ABSPATH'],
                    'psource-chat-settings-request-uri': psource_chat_localized['settings']['REQUEST_URI']
                },
                success: function (reply_data) {
                    if (!reply_data || reply_data.success === false || reply_data.errorStatus === true) {
                        var error = reply_data && (reply_data.errorText || (reply_data.data && reply_data.data.message));
                        window.alert(error || psource_chat_localized.settings.private_invite_messages.send_error);
                    }
                },
                error: function (xhr) {
                    var reply = xhr.responseJSON;
                    window.alert(reply && reply.data && reply.data.message ? reply.data.message : psource_chat_localized.settings.private_invite_messages.send_error);
                }
            });
        }
    },

    chat_private_invites_init: function () {
        var messages = psource_chat_localized['settings']['private_invite_messages'];

        jQuery(document).on('click', '.psource-chat-private-invite-toggle', function (event) {
            event.preventDefault();
            event.stopPropagation();

            var button = jQuery(this);
            var item = button.closest('.psource-chat-private-invite');
            var panel = item.find('.psource-chat-private-invite-panel');
            var open = panel.prop('hidden');

            jQuery('.psource-chat-private-invite-panel').prop('hidden', true);
            jQuery('.psource-chat-private-invite-toggle').attr('aria-expanded', 'false');
            panel.prop('hidden', !open);
            button.attr('aria-expanded', open ? 'true' : 'false');

            if (!open) {
                return;
            }

            var rect = this.getBoundingClientRect();
            var viewportWidth = window.innerWidth || document.documentElement.clientWidth;
            var viewportHeight = window.innerHeight || document.documentElement.clientHeight;
            var width = Math.min(260, Math.max(0, viewportWidth - 16));
            var left = Math.max(8, Math.min(rect.right - width, viewportWidth - width - 8));
            var spaceBelow = viewportHeight - rect.bottom - 12;
            var spaceAbove = rect.top - 12;
            var above = spaceBelow < 180 && spaceAbove > spaceBelow;
            panel.css({
                position: 'fixed',
                left: left + 'px',
                right: 'auto',
                top: above ? 'auto' : (rect.bottom + 4) + 'px',
                bottom: above ? (viewportHeight - rect.top + 4) + 'px' : 'auto',
                width: width + 'px',
                maxHeight: Math.max(0, above ? spaceAbove : spaceBelow) + 'px'
            });

            var source = item.attr('data-invite-source');
            if ((source === 'friends' || source === 'both') && item.data('friends-loaded') !== true) {
                psource_chat.chat_private_invite_load_users(item, 'friends', '');
            } else if (source === 'users') {
                item.find('.psource-chat-private-invite-status').text(messages.search_min);
            }
        });

        jQuery(document).on('click', function (event) {
            if (!jQuery(event.target).closest('.psource-chat-private-invite').length) {
                jQuery('.psource-chat-private-invite-panel').prop('hidden', true);
                jQuery('.psource-chat-private-invite-toggle').attr('aria-expanded', 'false');
            }
        });

        jQuery(document).on('input', '.psource-chat-private-invite-search', function () {
            var input = jQuery(this);
            var item = input.closest('.psource-chat-private-invite');
            var status = item.find('.psource-chat-private-invite-status');
            var query = input.val().toString().trim();

            window.clearTimeout(input.data('search-timer'));
            item.data('invite-search-request-id', (item.data('invite-search-request-id') || 0) + 1);
            if (query.length < 2) {
                item.find('.psource-chat-private-invite-results').empty();
                status.text(messages.search_min);
                return;
            }

            status.text(messages.searching);
            input.data('search-timer', window.setTimeout(function () {
                psource_chat.chat_private_invite_load_users(item, 'search', query);
            }, 250));
        });

        jQuery(document).on('click', '.psource-chat-private-invite-user', function () {
            var button = jQuery(this);
            var item = button.closest('.psource-chat-private-invite');
            psource_chat.chat_private_invite_send(item, button.attr('data-user-hash'), button.attr('data-source'), button);
        });

        jQuery(document).on('change', '.psource-chat-private-invite-friends', function () {
            jQuery(this).closest('.psource-chat-private-invite').find('.psource-chat-private-invite-friend-send').prop('disabled', !this.value);
        });

        jQuery(document).on('click', '.psource-chat-private-invite-friend-send', function () {
            var button = jQuery(this);
            var item = button.closest('.psource-chat-private-invite');
            psource_chat.chat_private_invite_send(item, item.find('.psource-chat-private-invite-friends').val(), 'friends', button);
        });
    },

    chat_private_invite_load_users: function (item, source, query) {
        var messages = psource_chat_localized['settings']['private_invite_messages'];
        var requestKey = 'invite-' + source + '-request-id';
        var requestId = (item.data(requestKey) || 0) + 1;
        var status = item.find(source === 'friends' ? '.psource-chat-private-invite-friends-status' : '.psource-chat-private-invite-status');
        item.data(requestKey, requestId);
        if (source === 'search') item.find('.psource-chat-private-invite-results').empty();
        status.text(messages.loading);

        jQuery.ajax({
            type: 'POST',
            url: psource_chat_localized['settings']['ajax_url'],
            dataType: 'json',
            cache: false,
            data: {
                action: 'chatProcess',
                function: 'chat_private_invite_get_users',
                nonce: psource_chat_localized['settings']['nonce'],
                'chat-id': item.attr('data-chat-id'),
                source: source,
                query: query
            }
        }).done(function (reply) {
            if (item.data(requestKey) !== requestId) {
                return;
            }

            if (!reply || reply.success !== true || !reply.data || !jQuery.isArray(reply.data.users)) {
                var error = reply && reply.data && reply.data.message ? reply.data.message : messages.load_error;
                status.text(error);
                return;
            }

            if (source === 'friends') {
                item.data('friends-loaded', true);
            }

            if (!reply.data.users.length) {
                status.text(messages.no_results);
                return;
            }

            var results = item.find('.psource-chat-private-invite-results');
            var friends = item.find('.psource-chat-private-invite-friends');
            jQuery.each(reply.data.users, function (index, user) {
                if (source === 'friends') {
                    friends.append(jQuery('<option></option>').val(user.user_hash).text(user.name));
                    return;
                }
                var result = jQuery('<button type="button"></button>')
                    .addClass('psource-chat-private-invite-user')
                    .attr('data-user-hash', user.user_hash)
                    .attr('data-source', user.source)
                    .attr('role', 'option')
                    .text(user.name);
                results.append(result);
            });
            if (source === 'friends') friends.prop('disabled', false);
            status.text('');
        }).fail(function (xhr) {
            if (item.data(requestKey) !== requestId) {
                return;
            }
            var response = xhr.responseJSON;
            var error = response && response.data && response.data.message ? response.data.message : messages.load_error;
            status.text(error);
        });
    },

    chat_private_invite_send: function (item, userHash, source, button) {
        var messages = psource_chat_localized['settings']['private_invite_messages'];
        if (!userHash || !source) {
            return;
        }

        button.prop('disabled', true);
        item.find('.psource-chat-private-invite-status').text(messages.sending);
        jQuery.ajax({
            type: 'POST',
            url: psource_chat_localized['settings']['ajax_url'],
            dataType: 'json',
            cache: false,
            data: {
                action: 'chatProcess',
                function: 'chat_private_invite_add_user',
                nonce: psource_chat_localized['settings']['nonce'],
                'chat-id': item.attr('data-chat-id'),
                'user-hash': userHash,
                source: source
            }
        }).done(function (reply) {
            if (reply && reply.success === true) {
                if (source === 'friends') {
                    item.find('.psource-chat-private-invite-friends option').filter(function () {
                        return this.value === userHash;
                    }).remove();
                    item.find('.psource-chat-private-invite-friends').val('');
                    button.prop('disabled', true);
                } else {
                    button.remove();
                }
                item.find('.psource-chat-private-invite-user').filter(function () {
                    return jQuery(this).attr('data-user-hash') === userHash;
                }).remove();
                item.find('.psource-chat-private-invite-friends option').filter(function () {
                    return this.value === userHash;
                }).remove();
                item.find('.psource-chat-private-invite-status').text(reply.data && reply.data.message ? reply.data.message : messages.invite_sent);
                return;
            }

            button.prop('disabled', false);
            var error = reply && reply.data && reply.data.message ? reply.data.message : messages.send_error;
            item.find('.psource-chat-private-invite-status').text(error);
        }).fail(function (xhr) {
            button.prop('disabled', false);
            var response = xhr.responseJSON;
            var error = response && response.data && response.data.message ? response.data.message : messages.send_error;
            item.find('.psource-chat-private-invite-status').text(error);
        });
    },

    chat_process_user_status_change: function (user_new_status) {
        if (user_new_status != '') {

            jQuery.ajax({
                type: "POST",
                url: psource_chat_localized['settings']["ajax_url"],
                cache: false,
                dataType: "json",
                data: {
                    'action': 'chatProcess',
                    'function': 'chat_update_user_status',
                    'psource-chat-user-status': user_new_status,
                    'nonce': psource_chat_localized['settings']['nonce'],
                    //'psource-chat-settings': psource_chat_localized['settings']
                    //'psource-chat-settings-abspath': psource_chat_localized['settings']['ABSPATH'],
                    'psource-chat-settings-request-uri': psource_chat_localized['settings']['REQUEST_URI']
                },
                success: function (reply_data) {
                    if ((reply_data == undefined) || (reply_data.success !== true)) {
                        window.alert(psource_chat_localized.settings.participant_menu.status_error);
                        jQuery('select.psource-chat-status-widget').val(psource_chat.settings.auth.chat_status);
                        return;
                    }

                    if (jQuery('#wp-toolbar li#wp-admin-bar-psource-chat-container div.ab-item span.psource-chat-user-status-current span.psource-chat-ab-icon').length) {
                        jQuery('#wp-toolbar li#wp-admin-bar-psource-chat-container div.ab-item span.psource-chat-user-status-current span.psource-chat-ab-icon').removeClass('psource-chat-ab-icon-' + psource_chat.settings['auth']['chat_status']);
                        jQuery('#wp-toolbar li#wp-admin-bar-psource-chat-container div.ab-item span.psource-chat-user-status-current span.psource-chat-ab-icon').addClass('psource-chat-ab-icon-' + user_new_status);

                        jQuery('#wp-toolbar li#wp-admin-bar-psource-chat-container div.ab-sub-wrapper li#wp-admin-bar-psource-chat-user-statuses div.ab-sub-wrapper li#wp-admin-bar-psource-chat-user-status-change-' + psource_chat.settings['auth']['chat_status']).removeClass('psource-chat-user-status-current');
                        jQuery('#wp-toolbar li#wp-admin-bar-psource-chat-container div.ab-sub-wrapper li#wp-admin-bar-psource-chat-user-statuses div.ab-sub-wrapper li#wp-admin-bar-psource-chat-user-status-change-' + user_new_status).addClass('psource-chat-user-status-current');

                        var current_label = jQuery('#wp-toolbar li#wp-admin-bar-psource-chat-container div.ab-sub-wrapper li#wp-admin-bar-psource-chat-user-statuses div.ab-sub-wrapper li.psource-chat-user-status-current span.psource-chat-ab-label').html();
                        if (current_label != '') {
                            jQuery('#wp-toolbar li#wp-admin-bar-psource-chat-container div.ab-sub-wrapper li#wp-admin-bar-psource-chat-user-statuses div.ab-item span.psource-chat-current-status-label').html(current_label);
                        }
                    }

                    if (jQuery('select.psource-chat-status-widget').length) {
                        jQuery('select.psource-chat-status-widget').val(user_new_status);

                        if (user_new_status == 'available') {
                            jQuery('select.psource-chat-status-widget').addClass('psource-chat-status-widget-available');
                        } else {
                            jQuery('select.psource-chat-status-widget').removeClass('psource-chat-status-widget-available');
                        }
                    }

                    psource_chat.update_profile_status_widgets(user_new_status);
                    jQuery('.psource-chat-participant-status .psource-chat-ab-icon')
                        .removeClass('psource-chat-ab-icon-' + psource_chat.settings.auth.chat_status)
                        .addClass('psource-chat-ab-icon-' + user_new_status);

                    // Update our internal settings...and update the cookie
                    psource_chat.settings['auth']['chat_status'] = user_new_status;
                    psource_chat.persist_auth_cookie();

                },
                error: function () {
                    window.alert(psource_chat_localized.settings.participant_menu.status_error);
                    jQuery('select.psource-chat-status-widget').val(psource_chat.settings.auth.chat_status);
                }
            });
        }

    },
    update_profile_status_widgets: function (user_new_status) {
        if (!jQuery('.cpc-pschat-profile-status').length) {
            return;
        }

        jQuery('.cpc-pschat-profile-status')
            .removeClass('cpc-pschat-status-available cpc-pschat-status-unavailable cpc-pschat-status-away')
            .addClass('cpc-pschat-status-' + user_new_status);
    },
    /*
     Play a sound when new messages are received. Note we don't care about which session has sound since that was determined in 'chat_session_setup_sound' function.
     The fact that pingSound object is not false tells os we have one session with sound enabled.
     */
    chat_session_sound_play: function () {

        //if (psource_chat.Sounds['ping']) {
        //    psource_chat.Sounds['ping'].play();
        //}
        if (psource_chat.Sounds['chime'] ) {
        	psource_chat.Sounds['chime'].play();
        }
    },

    /* We loop through the chat sessions. If we find just one that has sound enabled we setup the sound engine */
    chat_session_sound_setup: function (try_count) {

        //console.log('try_count=['+try_count+']');
        try {
            //psource_chat.Sounds['ping'] = new buzz.sound(psource_chat_localized['settings']['plugin_url'] + 'audio/ping', {
            //    formats: ["mp3", "wav", "ogg"]
            //});
            psource_chat.Sounds['chime'] = new buzz.sound(psource_chat_localized['settings']['plugin_url'] + 'audio/chime', {
                formats: [ "mp3","wav","ogg" ]
            });

        } catch (err) {
            if (psource_chat_localized['settings']['soundManager-js'] !== undefined) {
                jQuery.getScript(psource_chat_localized['settings']['soundManager-js'], function (data, textStatus, jqxhr) {
                    // We set this to prevent looping in the case where the sound lib could not be loaded. Some
                    // browsers (IE9) don't always play well with getScript()
                    if (try_count == 0) {
                        psource_chat.chat_session_sound_setup(try_count + 1);
                    }
                });
            }
        }
    },
    chat_session_box_actions: function (chat_id) {

        var chat_session = psource_chat.chat_session_get_session_by_id(chat_id);

//		var quicktags_settings = {
//	        id : 'psource-chat-send-'+chat_id,
//	        buttons: "strong,em,link,block"
//	    }
//	    QTags(quicktags_settings);
        //edToolbar('#'+chat_box_id+'.psource-chat-box div.psource-chat-module-message-area textarea.psource-chat-send').

        // Just in case we received wrong status from the server. Go through the Site floating windows and set open or closed.
        if (jQuery('body').hasClass('psource-chat-pop-out')) {
            psource_chat.mobile_grouping_expand(chat_id);
            jQuery('#psource-chat-box-' + chat_id + ' li.psource-chat-private-invite').show();
        } else if (psource_chat.mobile_grouping_contains(chat_id)) {
            psource_chat.mobile_grouping_expand(chat_id);
            psource_chat.chat_session_set_auth_view();
        } else if (psource_chat.settings['user'][chat_id]['status_max_min'] == "max") {
            psource_chat.chat_session_site_max(chat_id);
        } else if (psource_chat.settings['user'][chat_id]['status_max_min'] == "min") {
            psource_chat.chat_session_site_min(chat_id);
        }

        //console.log('setup for settings gear icon events');
        // Handle the Settings 'gear' click events. We use clicks instead of hover.
        jQuery('div#psource-chat-box-' + chat_id + '.psource-chat-box div.psource-chat-module-header ul.psource-chat-actions-menu li.psource-chat-actions-settings ul.psource-chat-actions-settings-menu').css({display: "none"});
        jQuery('div#psource-chat-box-' + chat_id + '.psource-chat-box div.psource-chat-module-header ul.psource-chat-actions-menu li.psource-chat-actions-settings a.psource-chat-actions-settings-button').on( "click", function (event) {

            event.preventDefault();
            event.stopPropagation();

            //console.log('click event settings gear [%o]', event);
            var settingsMenu = jQuery(this).next();
            var chatElement = jQuery(this).closest('.psource-chat-box')[0];
            if (chatElement && chatElement.parentElement) {
                var themeStyle = window.getComputedStyle(chatElement.parentElement);
                chatElement.style.setProperty('--psource-chat-theme-font', themeStyle.fontFamily);
                chatElement.style.setProperty('--psource-chat-theme-size', themeStyle.fontSize);
            }
            
            // Alle anderen offenen Menüs schließen
            jQuery('.psource-chat-actions-settings-menu').not(settingsMenu).slideUp(200);
            
            // Dieses Menü umschalten
            settingsMenu.slideToggle(400);
        });

        // Klick außerhalb des Menüs schließt es
        jQuery(document).on('click.chat-settings-' + chat_id, function(event) {
            var target = jQuery(event.target);
            var chatBox = jQuery('div#psource-chat-box-' + chat_id);
            
            // Wenn Klick nicht innerhalb des Settings-Menüs oder Settings-Buttons
            if (!target.closest('.psource-chat-actions-settings').length) {
                chatBox.find('.psource-chat-actions-settings-menu:visible').slideUp(200);
            }
        });

        // Verhindere dass Klicks innerhalb des Menüs es schließen (außer bei spezifischen Aktionen)
        jQuery('div#psource-chat-box-' + chat_id + ' .psource-chat-actions-settings-menu').on('click', function(event) {
            // Nur bei bestimmten Aktionen nicht stoppen
            if (!jQuery(event.target).closest('.psource-chat-action-sound, .psource-chat-action-logout, .psource-chat-action-login, .psource-chat-action-exit, .psource-chat-action-session-open, .psource-chat-action-session-closed, .psource-chat-action-session-clear, .psource-chat-action-session-archive, .manage-auto-scroll a').length) {
                event.stopPropagation();
            }
        });

        // Handle the Emoticons click/hover.
        jQuery('div#psource-chat-box-' + chat_id + ' div.psource-chat-module-message-area ul.psource-chat-send-meta li.psource-chat-send-input-emoticons ul.psource-chat-emoticons-list').css({display: "none"});
        jQuery('div#psource-chat-box-' + chat_id + ' div.psource-chat-module-message-area ul.psource-chat-send-meta li.psource-chat-send-input-emoticons').on( "click", function (event) {
            event.preventDefault();

            // Prefer the modern emoji picker when available.
            var modernPicker = jQuery(this).closest('.psource-chat-module-message-area').find('.psource-chat-emoji-picker').first();
            if (!modernPicker.length) {
                modernPicker = jQuery('div#psource-chat-box-' + chat_id + ' .psource-chat-emoji-picker').first();
            }
            if (!modernPicker.length) {
                modernPicker = jQuery('.psource-chat-emoji-picker').first();
            }

            if (modernPicker.length) {
                // Do not toggle here: the delegated modern handler on
                // '.psource-chat-emoticons-menu' controls modal position/size.
                return;
            }

            jQuery('ul.psource-chat-emoticons-list', this).slideToggle(400);
            return false;
        });
        // Emoticons child item. When clicked will close the parent UL
        jQuery('div#psource-chat-box-' + chat_id + ' div.psource-chat-module-message-area ul.psource-chat-send-meta li.psource-chat-send-input-emoticons ul.psource-chat-emoticons-list li').on( "click", function (event) {
            event.preventDefault();
            event.stopPropagation();
            jQuery('div#psource-chat-box-' + chat_id + ' div.psource-chat-module-message-area ul.psource-chat-send-meta li.psource-chat-send-input-emoticons ul.psource-chat-emoticons-list').css({display: "none"});
        });

        jQuery('div#psource-chat-box-' + chat_id + '.psource-chat-box div.psource-chat-module-header ul.psource-chat-actions-menu li.psource-chat-actions-settings-pop-out a').on( "click", function (event) {
            event.preventDefault();
            var popup_href = jQuery(this).attr('href');

            var chat_session = psource_chat.chat_session_get_session_by_id(chat_id);

            var popup_width = 500;
            if (psource_chat_localized['settings']['screen_width'] < 500) {
                popup_width = psource_chat_localized['settings']['screen_width'];
            }

            var popup_height = 500;
            if (psource_chat_localized['settings']['screen_height'] < 500) {
                popup_height = psource_chat_localized['settings']['screen_height'];
            }


            var popup_chat = window.open(popup_href, chat_session['box_title'], "width=" + popup_width + ",height=" + popup_height + ",resizable=yes,scrollbars=yes");
            if ((popup_chat == null || typeof(popup_chat) == 'undefined')) {
                alert("Your browser has blocked a popup window\n\nWhen try to open the following url:\n" + popup_href);
                window.location.href = popup_href;

            } else {
                psource_chat.popouts[chat_id] = popup_chat;

                jQuery('div#psource-chat-box-' + chat_id + '.psource-chat-box').hide();
                jQuery('div#psource-chat-box-' + chat_id + '.psource-chat-box').addClass('psource-chat-box-pop-out');

                var pollTimer = window.setInterval(function () {
                    if (popup_chat.closed !== false) {
                        jQuery('div#psource-chat-box-' + chat_id + '.psource-chat-box').show();
                        jQuery('div#psource-chat-box-' + chat_id + '.psource-chat-box').removeClass('psource-chat-box-pop-out');
                        psource_chat.popouts[chat_id] = '';
                        window.clearInterval(pollTimer);
                    } else {
                        //console.log("Pop-up is open");
                    }
                }, 1000);
            }
        });

        if (jQuery('div#psource-chat-box-' + chat_id + '.psource-chat-box-private').hasClass('psource-chat-box-invite-pending')) {
            jQuery('div#psource-chat-box-' + chat_id + '.psource-chat-box-private.psource-chat-box-invite-pending div.psource-chat-module-invite-prompt button').on( "click", function (event) {
                event.preventDefault();
                if (jQuery(this).hasClass('psource-chat-invite-accept')) {
                    psource_chat.chat_session_update_user_invite_status(chat_id, 'accepted');
                    jQuery('div#psource-chat-box-' + chat_id + '.psource-chat-box-private').removeClass('psource-chat-box-invite-pending');
                    jQuery('div#psource-chat-box-' + chat_id + '.psource-chat-box-private').addClass('psource-chat-box-invite-accepted');
                } else if (jQuery(this).hasClass('psource-chat-invite-declined')) {
                    console.log('Declined');
                    psource_chat.chat_session_update_user_invite_status(chat_id, 'declined');
                    psource_chat.chat_session_remove_item(chat_id);
                }
            });
        } else {
            jQuery('div#psource-chat-box-' + chat_id + '.psource-chat-box-private div.psource-chat-module-invite-prompt').hide();
        }


        // Close the Pop-out window
        jQuery('body.psource-chat-pop-out div#psource-chat-box-' + chat_id + '.psource-chat-box div.psource-chat-module-header ul.psource-chat-actions-menu li.psource-chat-actions-settings-pop-in a').on( "click", function (event) {
            event.preventDefault();
            window.close();
        });

        jQuery(window).on( "resize", function() {
            if (!jQuery('body').hasClass('psource-chat-pop-out')) {
                return;
            }

            jQuery('body.psource-chat-pop-out div#psource-chat-box-'+chat_id+'.psource-chat-box').height(jQuery(window).height());
            jQuery('body.psource-chat-pop-out div#psource-chat-box-'+chat_id+'.psource-chat-box').width(jQuery(window).innerWidth());
        });
        
        psource_chat.chat_session_handle_send_button(chat_id);
        psource_chat.chat_session_handle_markup_toolbar(chat_id);
        psource_chat.chat_session_handle_character_count(chat_id);


        if (psource_chat.isPlaceholderSupported == false) {
            //console.log('placeholder text is NOT supported');
            var txtval = jQuery('div#psource-chat-box-' + chat_id + '.psource-chat-box div.psource-chat-module-message-area textarea.psource-chat-send').attr('placeholder');

            var currentValue = jQuery('div#psource-chat-box-' + chat_id + '.psource-chat-box div.psource-chat-module-message-area textarea.psource-chat-send').val();
            if (currentValue == '')
                jQuery('div#psource-chat-box-' + chat_id + '.psource-chat-box div.psource-chat-module-message-area textarea.psource-chat-send').val(txtval);

            jQuery('div#psource-chat-box-' + chat_id + '.psource-chat-box div.psource-chat-module-message-area textarea.psource-chat-send').on('focus', function () {
                if (jQuery(this).val() == txtval) {
                    jQuery(this).val('')
                }
            });
            jQuery('div#psource-chat-box-' + chat_id + '.psource-chat-box div.psource-chat-module-message-area textarea.psource-chat-send').on('blur', function () {
                if (jQuery(this).val() == "") {
                    jQuery(this).val(txtval);
                }
            });
        }

        // Handle Minimize/Maximize of the Site floating chat windows.
        //if ((chat_session['session_type'] == 'private') || (chat_session['session_type'] == 'site')) {
        if (jQuery('div#psource-chat-box-' + chat_id + '.psource-chat-box').hasClass('psource-chat-box-can-minmax')) {

            jQuery('div#psource-chat-box-' + chat_id + '.psource-chat-box .psource-chat-module-header ul.psource-chat-actions-menu li.psource-chat-min-max a').on( "click", function (event) {
                //console.log('click event min-max [%o]', event);
                event.preventDefault();
                psource_chat.chat_session_site_change_minmax(chat_id, event);
            });

            jQuery('div#psource-chat-box-' + chat_id + '.psource-chat-box .psource-chat-module-header div.psource-chat-module-header-title').on( "click", function (event) {
                //console.log('click event min-max [%o]', event);
                event.preventDefault();
                psource_chat.chat_session_site_change_minmax(chat_id, event);
            });
        }
        /*
         jQuery('div#psource-chat-box-'+chat_id+'.psource-chat-box .psource-chat-module-header ul.psource-chat-actions-menu li.psource-chat-min-max a').on( "click", function(event) {
         // FPM
         console.log('click event min-max [%o]', event);

         event.preventDefault();

         var chat_box_id 	= jQuery(this).parents('.psource-chat-box').attr('id');
         //var chat_id 		= chat_box_id.replace('psource-chat-box-', '');

         //var chat_box_id = 'div#psource-chat-box-'+chat_id+'..psource-chat-box';
         var chat_site_display_status = '';

         if (jQuery('#'+chat_box_id).hasClass('psource-chat-box-min')) {
         psource_chat.chat_session_site_max(chat_id);
         chat_site_display_status = "max";
         jQuery('#'+chat_box_id+' ul.psource-chat-actions-menu li.psource-chat-actions-settings').show();

         } else if (jQuery('#'+chat_box_id).hasClass('psource-chat-box-max')) {
         psource_chat.chat_session_site_min(chat_id);
         chat_site_display_status = "min";
         jQuery('#'+chat_box_id+' ul.psource-chat-actions-menu li.psource-chat-actions-settings').hide();
         }
         psource_chat.settings['user'][chat_id]['status_max_min'] = chat_site_display_status;
         psource_chat.cookie('psource-chat-user', JSON.stringify(psource_chat.settings['user']), { path: psource_chat_localized['settings']['cookiepath'], domain: psource_chat_localized['settings']['cookie_domain']});
         });
         */

        // Event handler when the login event is clicked (updated for new toggle system)
        jQuery('div#psource-chat-box-' + chat_id + '.psource-chat-box').on('click', 'ul.psource-chat-actions-settings-menu li.psource-chat-action-menu-item-auth-toggle a.psource-chat-action-login', function (event) {
            event.preventDefault();
            event.stopPropagation();

            //Hide settings menu
            jQuery(this).closest('.psource-chat-actions-settings-menu').slideUp(200);

            var chat_box_id = jQuery(this).parents('.psource-chat-box').attr('id');

            jQuery('div#psource-chat-box-' + chat_id + ' div.psource-chat-module-messages-list').hide();
            jQuery('div#psource-chat-box-' + chat_id + ' div.psource-chat-module-users-list').hide();
            jQuery('div#psource-chat-box-' + chat_id + ' div.psource-chat-module-login').show();
            jQuery('div#psource-chat-box-' + chat_id + ' div.psource-chat-module-login-prompt').hide();

            jQuery('div#psource-chat-box-' + chat_id + ' div.psource-chat-module-login input.psource-chat-login-name').trigger('focus');

            return false;
        });

        // Event handler when logout is clicked (updated for new toggle system)
        jQuery('div#psource-chat-box-' + chat_id + '.psource-chat-box').on('click', 'ul.psource-chat-actions-settings-menu li.psource-chat-action-menu-item-auth-toggle a.psource-chat-action-logout', function (event) {
            event.preventDefault();
            event.stopPropagation();

            if (psource_chat.settings['auth']['type'] == "wordpress") {
                // There is no logout for wordpress users.
                return;
            }

            var logout_link = jQuery(this);
            var finish_logout = function () {
                if (psource_chat.settings['auth']['type'] == "public_user") {
                    psource_chat.chat_session_revoke_rest_tokens();
                    psource_chat.settings['auth'] = {};
                }

                psource_chat.persist_auth_cookie();
                logout_link.closest('.psource-chat-actions-settings-menu').slideUp(200);

                var auth_menu_item = logout_link.closest('li.psource-chat-action-menu-item-auth-toggle');
                var current_icon = logout_link.find('span[class*="psource-chat-icon-"]');
                auth_menu_item.removeClass('logged-in').addClass('logged-out');
                current_icon.removeClass('psource-chat-icon-logout').addClass('psource-chat-icon-login');
                logout_link.removeClass('psource-chat-action-logout').addClass('psource-chat-action-login');
                logout_link.attr('title', 'Im Chat anmelden');
                logout_link.contents().filter(function () {
                    return this.nodeType === 3;
                }).first().replaceWith('Anmelden');
                psource_chat.chat_session_site_reload(chat_id);
            };

            if (psource_chat.settings['auth']['type'] == "public_user") {
                jQuery.ajax({
                    type: 'POST',
                    url: psource_chat_localized['settings']['ajax_url'],
                    dataType: 'json',
                    data: {
                        action: 'chatProcess',
                        function: 'chat_guest_logout',
                        nonce: psource_chat_localized['settings']['nonce'],
                        chat_id: chat_id,
                        chat_session: psource_chat.settings['sessions'][chat_id]
                    }
                }).done(function (reply) {
                    if (reply && reply.errorStatus === false) {
                        finish_logout();
                        return;
                    }
                    window.alert(reply && reply.errorText ? reply.errorText : 'Die Abmeldung ist fehlgeschlagen.');
                }).fail(function (xhr) {
                    var error = xhr.responseJSON;
                    var message = error && error.errorText ? error.errorText : '';
                    if (!message && error && typeof error.data === 'string') {
                        message = error.data;
                    }
                    window.alert(message || 'Die Abmeldung ist fehlgeschlagen. Bitte versuche es erneut.');
                });
            } else {
                finish_logout();
            }

            return false;
        });

        jQuery('div#psource-chat-box-' + chat_id + '.psource-chat-box ul.psource-chat-actions-settings-menu li.psource-chat-action-menu-item-exit a.psource-chat-action-exit').on( "click", function (event) {
            event.preventDefault();

            //var chat_id = jQuery(this).parents('.psource-chat-box').attr('id').replace('psource-chat-box-', '');
            psource_chat.chat_session_remove_item(chat_id);
        });

        jQuery('div#psource-chat-box-' + chat_id + '.psource-chat-box').on('click', 'button.psource-chat-login-open', function (event) {
            event.preventDefault();
            var chat_box = jQuery(this).closest('.psource-chat-box');
            jQuery(this).attr('aria-expanded', 'true');
            chat_box.find('div.psource-chat-module-login-prompt').hide();
            chat_box.find('div.psource-chat-module-login').show();
            chat_box.find('div.psource-chat-module-login input.psource-chat-login-name, div.psource-chat-module-login input.psource-chat-login-email').filter(':visible').first().trigger('focus');
        });

        // From the login form if the Cancel button is clicked. Cancel and return to default view.
        jQuery('div#psource-chat-box-' + chat_id + '.psource-chat-box button.psource-chat-login-cancel').on( "click", function () {
            var chat_box = jQuery(this).parents('.psource-chat-box');
            jQuery('button.psource-chat-login-open', chat_box).attr('aria-expanded', 'false');
            jQuery('div.psource-chat-module-login', chat_box).hide();
            psource_chat.chat_session_set_auth_view();
            return false;
        });

        // Event handler for Sound Off/On click
        jQuery('div#psource-chat-box-' + chat_id + '.psource-chat-box a.psource-chat-action-sound').on( "click", psource_chat.chat_session_site_change_sound);

        // From the login form if the Submit button is clicked. Validate the info and take the needed action.
        jQuery('div#psource-chat-box-' + chat_id + '.psource-chat-box button.psource-chat-login-submit').on( "click", function () {
            var chat_box_id = jQuery(this).parents('.psource-chat-box').attr('id');
            //var chat_id 		= chat_box_id.replace('psource-chat-box-', '');

            var form_name = jQuery('#' + chat_box_id + ' input.psource-chat-login-name').val();
            var form_email = jQuery('#' + chat_box_id + ' input.psource-chat-login-email').val();
            form_name = form_name || '';
            form_email = form_email || '';

            var user_info = {};
            user_info['type'] = 'public_user';
            user_info['id'] = '';
            user_info['name'] = form_name;
            user_info['profile_link'] = '';
            user_info['avatar'] = form_email;
            user_info['email'] = form_email;

//			jQuery('#'+chat_box_id+' .psource-chat-login-error').html('');
//			jQuery('#'+chat_box_id+' .psource-chat-login-error').hide();
            var replyText = psource_chat.chat_session_user_login(user_info, chat_box_id);
//			if ((replyText != '') && (replyText != undefined)) {
//				jQuery('#'+chat_box_id+' .psource-chat-login-error').html(replyText);
//				jQuery('#'+chat_box_id+' .psource-chat-login-error').show();
//			}
        });

        //jQuery('div.psource-chat-box div.psource-chat-module-message-area ul.psource-chat-send-meta ul.psource-chat-emoticons-list img').off('click');
        jQuery('div#psource-chat-box-' + chat_id + '.psource-chat-box div.psource-chat-module-message-area ul.psource-chat-send-meta ul.psource-chat-emoticons-list li').on( "click", function (event) {
            var chat_box_id = jQuery(this).parents('.psource-chat-box').attr('id');
            //var chat_id 		= chat_box_id.replace('psource-chat-box-', '');
            //jQuery('#'+chat_box_id+'.psource-chat-box div.psource-chat-module-message-area ul.psource-chat-send-meta ul.psource-chat-emoticons-list').css('display', 'none');
            var current_msg_box = jQuery('#' + chat_box_id + '.psource-chat-box div.psource-chat-module-message-area textarea.psource-chat-send');

            var current_msg_box_val = current_msg_box.val();

            //Check if undefined, it causes issue in safari
            current_msg_box_val = 'undefined' != typeof current_msg_box_val ? current_msg_box_val : '';

            //Update the value in input field
            var emoji = jQuery(this).find('img').attr('alt');

            //Fix for Safari
            if( 'undefined' == typeof emoji ) {
                emoji = jQuery(this).html();
            }
            current_msg_box.val(current_msg_box_val + ' ' + emoji );

            jQuery('#' + chat_box_id + '.psource-chat-box div.psource-chat-module-message-area textarea.psource-chat-send').trigger('focus');
            return false;

        });

        // ADMIN: Session Status Toggle (neue Version)
        jQuery('div#psource-chat-box-' + chat_id + '.psource-chat-box').on('click', 'ul.psource-chat-actions-settings-menu li.psource-chat-action-menu-item-session-toggle a.psource-chat-action-session-open', function (event) {
            event.preventDefault();
            event.stopPropagation();
            
            var chat_session_status = 'open';
            psource_chat.chat_session_status_update(chat_id, chat_session_status);
            
            // Menü-Inhalt sofort aktualisieren
            var sessionMenuItem = jQuery(this).closest('li.psource-chat-action-menu-item-session-toggle');
            var currentIcon = jQuery(this).find('span[class*="psource-chat-icon-lock"]');
            var linkElement = jQuery(this);
            
            // Zu "schließen" Option wechseln
            sessionMenuItem.removeClass('session-closed').addClass('session-open');
            currentIcon.removeClass('psource-chat-icon-lock-closed').addClass('psource-chat-icon-lock-open');
            linkElement.removeClass('psource-chat-action-session-open').addClass('psource-chat-action-session-closed');
            linkElement.attr('title', 'Chat für andere Benutzer schließen');
            linkElement.contents().filter(function() {
                return this.nodeType === 3; // Text nodes
            }).first().replaceWith('Chat schließen');
            
            // Chat-Box Klassen aktualisieren
            jQuery('#psource-chat-box-' + chat_id).removeClass('psource-chat-session-closed').addClass('psource-chat-session-open');

            return false;
        });

        jQuery('div#psource-chat-box-' + chat_id + '.psource-chat-box').on('click', 'ul.psource-chat-actions-settings-menu li.psource-chat-action-menu-item-session-toggle a.psource-chat-action-session-closed', function (event) {
            event.preventDefault();
            event.stopPropagation();
            
            var chat_session_status = 'closed';
            psource_chat.chat_session_status_update(chat_id, chat_session_status);
            
            // Menü-Inhalt sofort aktualisieren
            var sessionMenuItem = jQuery(this).closest('li.psource-chat-action-menu-item-session-toggle');
            var currentIcon = jQuery(this).find('span[class*="psource-chat-icon-lock"]');
            var linkElement = jQuery(this);
            
            // Zu "öffnen" Option wechseln
            sessionMenuItem.removeClass('session-open').addClass('session-closed');
            currentIcon.removeClass('psource-chat-icon-lock-open').addClass('psource-chat-icon-lock-closed');
            linkElement.removeClass('psource-chat-action-session-closed').addClass('psource-chat-action-session-open');
            linkElement.attr('title', 'Chat für andere Benutzer öffnen');
            linkElement.contents().filter(function() {
                return this.nodeType === 3; // Text nodes
            }).first().replaceWith('Chat öffnen');
            
            // Chat-Box Klassen aktualisieren
            jQuery('#psource-chat-box-' + chat_id).removeClass('psource-chat-session-open').addClass('psource-chat-session-closed');

            return false;
        });

        // ADMIN: Clear menu options
        jQuery('div#psource-chat-box-' + chat_id).on('click', 'a.psource-chat-action-session-clear', function (event) {
            event.preventDefault();
            event.stopPropagation();

            var chat_box_id = jQuery(this).parents('.psource-chat-box').attr('id');

            var chat_session = psource_chat.chat_session_get_session_by_id(chat_id);
            if (chat_session != undefined) {

                var sessions_data = {};
                //sessions_data[chat_id] = chat_session;
                sessions_data[chat_id] = {};
                sessions_data[chat_id]['id'] = chat_session['id'];
                sessions_data[chat_id]['blog_id'] = chat_session['blog_id'];
                sessions_data[chat_id]['session_type'] = chat_session['session_type'];

                jQuery.ajax({
                    type: "POST",
                    url: psource_chat_localized['settings']["ajax_url"],
                    cache: false,
                    dataType: "json",
                    data: {
                        'action': 'chatProcess',
                        'function': 'chat_messages_clear',
                        'nonce': psource_chat_localized['settings']['nonce'],
                        'psource-chat-sessions': sessions_data,
                        //'psource-chat-auth': psource_chat.settings['auth'],
                        //'psource-chat-settings': psource_chat_localized['settings']
                        //'psource-chat-settings-abspath': psource_chat_localized['settings']['ABSPATH'],
                        'psource-chat-settings-request-uri': psource_chat_localized['settings']['REQUEST_URI']
                    },
                    success: function (reply_data) {
                        if (reply_data != undefined) {
                            if (reply_data['errorStatus'] != undefined) {
                                if (reply_data['errorStatus'] == true) {
                                    if (reply_data['errorText'] != undefined) {
                                        //console.log("Chat: chat_session_moderate_user: reply [%s]", reply_data['errorText']);
                                    }
                                } else {
                                    // Nachrichten sofort aus der UI entfernen
                                    jQuery('div#psource-chat-box-' + chat_id + ' ul.psource-chat-message-list').empty();
                                }
                            }
                        }
                    }
                });
            }
            return false;
        });


        // ADMIN: Archive menu option
        //jQuery('div.psource-chat-box div.psource-chat-module-header ul.psource-chat-actions-settings-menu li.psource-chat-action-menu-item-session-archive a.psource-chat-action-session-archive').off('click');
        jQuery('div#psource-chat-box-' + chat_id + '.psource-chat-box div.psource-chat-module-header ul.psource-chat-actions-settings-menu li.psource-chat-action-menu-item-session-archive a.psource-chat-action-session-archive').on( "click", function () {
            var chat_box_id = jQuery(this).parents('.psource-chat-box').attr('id');
            //var chat_id 		= chat_box_id.replace('psource-chat-box-', '');

            var chat_session = psource_chat.chat_session_get_session_by_id(chat_id);
            if (chat_session != undefined) {

                var sessions_data = {};
                //sessions_data[chat_id] = chat_session;
                sessions_data[chat_id] = {};
                sessions_data[chat_id]['id'] = chat_session['id'];
                sessions_data[chat_id]['blog_id'] = chat_session['blog_id'];
                sessions_data[chat_id]['session_type'] = chat_session['session_type'];

                jQuery.ajax({
                    type: "POST",
                    url: psource_chat_localized['settings']["ajax_url"],
                    cache: false,
                    dataType: "json",
                    data: {
                        'action': 'chatProcess',
                        'function': 'chat_messages_archive',
                        'psource-chat-sessions': sessions_data,
                        //'psource-chat-auth': psource_chat.settings['auth'],
                        //'psource-chat-settings': psource_chat_localized['settings']
                        //'psource-chat-settings-abspath': psource_chat_localized['settings']['ABSPATH'],
                        'psource-chat-settings-request-uri': psource_chat_localized['settings']['REQUEST_URI']
                    },
                    success: function (reply_data) {
                        if (reply_data != undefined) {
                            if (reply_data['errorStatus'] != undefined) {
                                if (reply_data['errorStatus'] == true) {
                                    if (reply_data['errorText'] != undefined) {
                                        //console.log("Chat: chat_session_moderate_user: reply [%s]", reply_data['errorText']);
                                    }
                                }
                            }
                        }
                    }
                });
 }
            return false;
        });
    },
    chat_session_site_change_minmax: function (chat_id, event) {
        if (psource_chat.mobile_grouping_contains(chat_id)) {
            psource_chat.mobile_grouping_minimize(!psource_chat.mobile_group.minimized);
            return;
        }

        var chat_site_display_status = '';

        if (jQuery('div#psource-chat-box-' + chat_id).hasClass('psource-chat-box-min')) {
            psource_chat.chat_session_site_max(chat_id);
            chat_site_display_status = "max";
            jQuery('div#psource-chat-box-' + chat_id + ' ul.psource-chat-actions-menu li.psource-chat-actions-settings').show();

        } else if (jQuery('div#psource-chat-box-' + chat_id).hasClass('psource-chat-box-max')) {
            psource_chat.chat_session_site_min(chat_id);
            chat_site_display_status = "min";
            jQuery('div#psource-chat-box-' + chat_id + ' ul.psource-chat-actions-menu li.psource-chat-actions-settings').hide();
        }
        psource_chat.settings['user'][chat_id]['status_max_min'] = chat_site_display_status;
        psource_chat.cookie('psource-chat-user', JSON.stringify(psource_chat.settings['user']), {
            path: psource_chat_localized['settings']['cookiepath'],
            domain: psource_chat_localized['settings']['cookie_domain']
        });

    },
    chat_session_site_change_sound: function (event) {
        event.preventDefault();
        event.stopPropagation(); // Verhindert Event Bubbling, das das Menü schließt

        var chat_box = jQuery(this).parents('.psource-chat-box');
        var chat_id = jQuery(chat_box).attr('id').replace('psource-chat-box-', '');

        if (jQuery(chat_box).hasClass('psource-chat-box-sound-on')) {
            jQuery(chat_box).removeClass('psource-chat-box-sound-on');
            jQuery(chat_box).addClass('psource-chat-box-sound-off');

            psource_chat.settings['user'][chat_id]['sound_on_off'] = "off";

        } else if (jQuery(chat_box).hasClass('psource-chat-box-sound-off')) {
            jQuery(chat_box).removeClass('psource-chat-box-sound-off');
            jQuery(chat_box).addClass('psource-chat-box-sound-on');

            psource_chat.settings['user'][chat_id]['sound_on_off'] = "on";
        }
        psource_chat.cookie('psource-chat-user', JSON.stringify(psource_chat.settings['user']), {
            path: psource_chat_localized['settings']['cookiepath'],
            domain: psource_chat_localized['settings']['cookie_domain']
        });

        // Menü-Inhalt sofort aktualisieren
        var soundMenuItem = jQuery(this).closest('li.psource-chat-action-menu-item-sound-toggle');
        var currentIcon = jQuery(this).find('span[class*="psource-chat-icon-sound"]');
        var linkText = jQuery(this);
        
        if (jQuery(chat_box).hasClass('psource-chat-box-sound-on')) {
            // Sound ist jetzt AN - zeige "ausschalten" Option
            soundMenuItem.removeClass('sound-inactive').addClass('sound-active');
            currentIcon.removeClass('psource-chat-icon-sound-off').addClass('psource-chat-icon-sound-on');
            linkText.attr('title', psource_chat_localized['sound_off_title'] || 'Chat-Sound ausschalten');
            linkText.contents().filter(function() {
                return this.nodeType === 3; // Text nodes
            }).first().replaceWith('Sound ausschalten');
        } else {
            // Sound ist jetzt AUS - zeige "einschalten" Option  
            soundMenuItem.removeClass('sound-active').addClass('sound-inactive');
            currentIcon.removeClass('psource-chat-icon-sound-on').addClass('psource-chat-icon-sound-off');
            linkText.attr('title', psource_chat_localized['sound_on_title'] || 'Chat-Sound einschalten');
            linkText.contents().filter(function() {
                return this.nodeType === 3; // Text nodes
            }).first().replaceWith('Sound einschalten');
        }

        // Menü offen halten - Return false verhindert weitere Event-Handler
        return false;

    },
    chat_session_site_max: function (chat_id) {
        if (psource_chat.mobile_grouping_contains(chat_id)) {
            psource_chat.mobile_grouping_activate(chat_id);
            return;
        }
        if (jQuery('body').hasClass('psource-chat-pop-out'))
            return;

        var chat_session = psource_chat.chat_session_get_session_by_id(chat_id);

        if (chat_session == undefined) return;

        var chat_box = jQuery('#psource-chat-box-' + chat_id);
        jQuery(chat_box).removeClass('psource-chat-box-min');
        jQuery(chat_box).addClass('psource-chat-box-max');

        if (chat_session['box_height'] != undefined) {
            jQuery(chat_box).height(chat_session['box_height']);
        }

        jQuery('.psource-chat-module', chat_box).each(function () {
            if (jQuery(this).hasClass('psource-chat-module-min-hidden')) {
                jQuery(this).removeClass('psource-chat-module-min-hidden');
                jQuery(this).show();
            }
        });

        // Swap our corner images - Maximiert: zeige Minimize-Button (rotes -), verstecke Maximize-Button
        jQuery('.psource-chat-module-header span.psource-chat-min', chat_box).show();
        jQuery('.psource-chat-module-header span.psource-chat-max', chat_box).hide();
        jQuery('.psource-chat-module-header li.psource-chat-private-invite', chat_box).show();

        jQuery('.psource-chat-module-header span.psource-chat-title-count', chat_box).html('');
        jQuery('.psource-chat-module-header span.psource-chat-title-count', chat_box).attr('last_row_count', '0');
        jQuery('.psource-chat-module-header span.psource-chat-title-count', chat_box).hide();
        //jQuery('.psource-chat-module-header span.psource-chat-title-count', chat_box).attr('last_row_index_viewed', '');
        //jQuery('.psource-chat-module-header span.psource-chat-title-count', chat_box).attr('last_row_id_viewed', '');

        // Let the chat_session_set_auth function figure out what modules to show.
        psource_chat.chat_session_set_auth_view();

        psource_chat.chat_session_init_resizable(chat_id);
    },
    chat_session_site_min: function (chat_id) {
        if (psource_chat.mobile_grouping_contains(chat_id)) {
            psource_chat.mobile_grouping_minimize(true);
            return;
        }

        var chat_session = psource_chat.chat_session_get_session_by_id(chat_id);
        if (chat_session == undefined) return;

        var chat_box = jQuery('#psource-chat-box-' + chat_id);
        jQuery(chat_box).removeClass('psource-chat-box-max');
        jQuery(chat_box).addClass('psource-chat-box-min');

        var chat_box_height_old = jQuery(chat_box).outerHeight();
        var chat_box_height_new = 0;

        jQuery('.psource-chat-module', chat_box).each(function () {
            if (jQuery(this).hasClass('psource-chat-module-header')) {
                chat_box_height_new += jQuery(this).outerHeight(true);
            } else {
                if (jQuery(this).is(':visible')) {
                    jQuery(this).addClass('psource-chat-module-min-hidden');
                    jQuery(this).hide();
                }
            }
        });

        if (chat_box_height_new > 0) {
            jQuery(chat_box).height(chat_box_height_new);

            if (chat_session['box_position_v'] == "bottom") {
                var border_width = chat_session['box_border_width'] ? chat_session['box_border_width'] : 0;
                border_width = parseInt(border_width);
                border_width = border_width ? border_width : 0;
//				jQuery(chat_box).css('bottom', chat_box_height_new-(chat_box_height_old-border_width-border_width));
            }
        }

        // Swap our corner images - Minimiert: verstecke Minimize-Button, zeige Maximize-Button (grünes +)
        jQuery('.psource-chat-module-header span.psource-chat-min', chat_box).hide();
        jQuery('.psource-chat-module-header span.psource-chat-max', chat_box).show();
        jQuery('.psource-chat-module-header li.psource-chat-private-invite', chat_box).hide();
        jQuery('.psource-chat-module-header span.psource-chat-title-count', chat_box).show();

        if (jQuery(chat_box).data('ui-resizable')) {
            jQuery(chat_box).resizable('destroy');
        }

//		var last_row_id_viewed 		= '';
//		var last_row_index_viewed 	= '';
//		if (jQuery('div.psource-chat-module-messages-list div.psource-chat-row', chat_box).length) {
//			if (chat_session['box_input_position'] == "top") {
//				var last_row = jQuery('div.psource-chat-module-messages-list div.psource-chat-row', chat_box).first();
//			} else {
//				var last_row = jQuery('div.psource-chat-module-messages-list div.psource-chat-row', chat_box).last();
//			}
//			last_row_index_viewed = last_row.index();
//			last_row_id_viewed = jQuery(last_row).attr('id').replace('psource-chat-row-', '');
//		} 
//		jQuery('.psource-chat-module-header span.psource-chat-title-count', chat_box).attr('last_row_index_viewed', last_row_index_viewed);
//		jQuery('.psource-chat-module-header span.psource-chat-title-count', chat_box).attr('last_row_id_viewed', last_row_id_viewed);

        return false;
    },

    chat_session_user_login: function (user_info, chat_box_id) {

        //console.log('chat_session_user_login user_info %o', user_info);
        var session_id = chat_box_id.replace('psource-chat-box-', '');
        var chat_session = psource_chat.settings['sessions'][session_id];

        jQuery.ajax({
            type: "POST",
            url: psource_chat_localized['settings']["ajax_url"],
            dataType: "json",
            cache: false,
            data: {
                'function': 'chat_user_login',
                'action': 'chatProcess',
                'user_info': user_info,
                'chat_session': chat_session,
                'chat_id': session_id,
                //'psource-chat-settings': psource_chat_localized['settings']
                //'psource-chat-settings-abspath': psource_chat_localized['settings']['ABSPATH'],
                'psource-chat-settings-request-uri': psource_chat_localized['settings']['REQUEST_URI']
            },
            success: function (reply_data) {
                if (reply_data != undefined) {
                    if (reply_data['errorStatus'] != undefined) {
                        if (reply_data['errorStatus'] == false) {
                            if (reply_data['user_info'] != undefined) {
                                psource_chat.settings['auth'] = reply_data['user_info'];
                                if (psource_chat.settings['auth']['rest_tokens'] == undefined) {
                                    psource_chat.settings['auth']['rest_tokens'] = {};
                                }

                                psource_chat.persist_auth_cookie();
                                //var tmp_cookie_json = psource_chat.cookie('psource-chat-auth');
                                //var tmp_cookie_obj	= JSON.parse(tmp_cookie_json);

                                if (chat_box_id != '') {
                                    jQuery('#' + chat_box_id + ' .psource-chat-login-error').html('');
                                    jQuery('#' + chat_box_id + ' .psource-chat-login-error').hide();
                                }
                                psource_chat.chat_session_set_auth_view();
                                psource_chat.chat_session_prefetch_rest_tokens();

                                return false;
                            }

                        } else if (reply_data['errorStatus'] == true) {
                            if ((reply_data['errorText'] != undefined) && (reply_data['errorText'] != '')) {
                                //return reply_data['errorText'];
                                if (chat_box_id != '') {
                                    jQuery('#' + chat_box_id + ' .psource-chat-login-error').html(reply_data['errorText']);
                                    jQuery('#' + chat_box_id + ' .psource-chat-login-error').show();
                                }

                            }
                        }
                    }
                }
            }
        });
    },

    wp_admin_bar_setup: function () {

        if (jQuery('#wpadminbar #wp-toolbar li#wp-admin-bar-psource-chat-container').length) {

            // Hide the current status
            if (psource_chat.settings['auth']['chat_status'] != undefined) {
                jQuery('#wp-toolbar li#wp-admin-bar-psource-chat-container li#wp-admin-bar-psource-chat-user-status-change-' + psource_chat.settings['auth']['chat_status']).addClass('psource-chat-user-status-current');
            }

            if (psource_chat.bound != true) {
                psource_chat.bound = true;

                jQuery('#wp-toolbar li#wp-admin-bar-psource-chat-container li#wp-admin-bar-psource-chat-user-statuses ul#wp-admin-bar-psource-chat-user-statuses-default li a.ab-item').on( "click", function (event) {
                    event.preventDefault();
                    var user_new_status = jQuery(this).parents('li').attr('id').replace('wp-admin-bar-psource-chat-user-status-change-', '');
                    //var user_new_status = jQuery(this).attr('rel');

                    if (psource_chat.settings['auth']['chat_status'] != user_new_status) {
                        psource_chat.chat_process_user_status_change(user_new_status);
                    }
                    return false;
                });

                jQuery('#wp-toolbar li#wp-admin-bar-psource-chat-container li#wp-admin-bar-psource-chat-user-friends ul.ab-submenu li a.psource-chat-user-invite').on( "click", function (event) {
                    event.preventDefault();
                    var user_hash = jQuery(this).attr('rel');
                    user_hash = user_hash ? user_hash : '';
                    if (user_hash != '') {
                        psource_chat.chat_process_private_invite(user_hash);
                    }
                    return false;
                });
            } else {
                //console.log('already click events');
            }
        }
    },

    chat_privite_invite_click: function () {
        // Check for WPMU DEV Friends list page
        if (jQuery('div.friends-wrap').length) {
            jQuery('div.friends-wrap a.psource-chat-user-invite').on( "click", function (event) {
                event.preventDefault();
                var user_hash = jQuery(this).attr('rel');
                user_hash = user_hash ? user_hash : '';
                if (user_hash != '') {
                    psource_chat.chat_process_private_invite(user_hash);
                }
            });
        }

        // Check for WP User List
        if (jQuery('body.users-php table.wp-list-table td.column-psource-chat-status').length) {
            jQuery('body.users-php table.wp-list-table td.column-psource-chat-status a.psource-chat-user-invite').on( "click", function (event) {
                event.preventDefault();
                var user_hash = jQuery(this).attr('rel');
                user_hash = user_hash ? user_hash : '';
                if (user_hash != '') {
                    psource_chat.chat_process_private_invite(user_hash);
                }
            });
        }

        // Check for BP User List
        jQuery(document).on("click", "body.buddypress ul#members-list div.psource-chat-now-button a.psource-chat-user-invite", function (event) {
            event.preventDefault();
            var user_hash = jQuery(this).attr('rel');
            user_hash = user_hash ? user_hash : '';
            if (user_hash != '') {
                psource_chat.chat_process_private_invite(user_hash);
            }
        });

        jQuery(document).on("click", "body.buddypress.bp-user div.psource-chat-now-button a.psource-chat-user-invite", function (event) {
            event.preventDefault();
            var user_hash = jQuery(this).attr('rel');
            user_hash = user_hash ? user_hash : '';
            if (user_hash != '') {
                psource_chat.chat_process_private_invite(user_hash);
            }
        });

        if (jQuery('.psource-chat-friends-widget').length) {
            jQuery('.psource-chat-friends-widget a.psource-chat-user-invite').on( "click", function (event) {
                event.preventDefault();
                var user_hash = jQuery(this).attr('rel');
                user_hash = user_hash ? user_hash : '';
                if (user_hash != '') {
                    psource_chat.chat_process_private_invite(user_hash);
                }
            });
        }
        $single_member_page_invite = jQuery('.psource-chat-button.psource-chat-user-invite');

        //Single members page, If user clicks on private chat button
        if ($single_member_page_invite.length) {
            psource_chat.handle_private_chat_click($single_member_page_invite);
        }

        if (jQuery('select.psource-chat-status-widget').length) {
            jQuery('select.psource-chat-status-widget').on('change', function (event) {
                event.preventDefault();

                var user_new_status = jQuery(this).val();

                if (psource_chat.settings['auth']['chat_status'] != user_new_status) {

                    psource_chat.chat_process_user_status_change(user_new_status);
                }
            });
        }
    },
    microtime: function (get_as_float) {
        var unixtime_ms = new Date().getTime();
        var sec = parseInt(unixtime_ms / 1000);
        return get_as_float ? (unixtime_ms / 1000) : (unixtime_ms - (sec * 1000)) / 1000 + ' ' + sec;
    },
    cookie: function (name, value, options) {
        if (typeof value != 'undefined') { // name and value given, set cookie
            options = options || {};
            if (value === null) {
                value = '';
                options = $.extend({}, options); // clone object since it's unexpected behavior if the expired property were changed
                options.expires = -1;
            }
            var expires = '';
            if (options.expires && (typeof options.expires == 'number' || options.expires.toUTCString)) {
                var date;
                if (typeof options.expires == 'number') {
                    date = new Date();
                    date.setTime(date.getTime() + (options.expires * 24 * 60 * 60 * 1000));
                } else {
                    date = options.expires;
                }
                expires = '; expires=' + date.toUTCString(); // use expires attribute, max-age is not supported by IE
            }
            // NOTE Needed to parenthesize options.path and options.domain
            // in the following expressions, otherwise they evaluate to undefined
            // in the packed version for some reason...
            var path = options.path ? '; path=' + (options.path) : '';
            var domain = options.domain ? '; domain=' + (options.domain) : '';
            var secure = options.secure ? '; secure' : '';
            document.cookie = [name, '=', encodeURIComponent(value), expires, path, domain, secure].join('');
        } else { // only name given, get cookie
            var cookieValue = null;
            if (document.cookie && document.cookie != '') {
                var cookies = document.cookie.split(';');
                for (var i = 0; i < cookies.length; i++) {
                    var cookie = cookies[i].trim();
                    // Does this cookie string begin with the name we want?
                    if (cookie.substring(0, name.length + 1) == (name + '=')) {
                        cookieValue = decodeURIComponent(cookie.substring(name.length + 1));
                        if( cookieValue.length > 0 ) {
                                break;
                        }
                    }
                }
            }
            return cookieValue;
        }
    },
    moveCaretToEnd: function (el) {
        if (typeof el.selectionStart == "number") {
            el.selectionStart = el.selectionEnd = el.value.length;
        } else if (typeof el.createTextRange != "undefined") {
            el.focus();
            var range = el.createTextRange();
            range.collapse(false);
            range.trigger("select");
        }
    },
    handle_private_chat_click: function ($selector) {
        jQuery($selector).on( "click", function (event) {
            event.preventDefault();
            var user_hash = jQuery(this).attr('rel');
            user_hash = user_hash ? user_hash : '';
            if (user_hash != '') {
                psource_chat.chat_process_private_invite(user_hash);
            }
        });
    },
    
    /**
     * Initialize avatar fallback system
     * Handle broken avatar images by replacing them with placeholder
     */
    init_avatar_fallbacks: function() {
        var placeholder_url = 'data:image/svg+xml;base64,PHN2ZyB3aWR0aD0iNjQiIGhlaWdodD0iNjQiIHZpZXdCb3g9IjAgMCA2NCA2NCIgZmlsbD0ibm9uZSIgeG1sbnM9Imh0dHA6Ly93d3cudzMub3JnLzIwMDAvc3ZnIj4KPGNpcmNsZSBjeD0iMzIiIGN5PSIzMiIgcj0iMzIiIGZpbGw9IiNlMGUwZTAiLz4KPGNpcmNsZSBjeD0iMzIiIGN5PSIyNCIgcj0iMTAiIGZpbGw9IiM5OTk5OTkiLz4KPHBhdGggZD0iTTMyIDQwQzI0IDQwIDE4IDQ2IDE4IDU0VjYwSDQ2VjU0QzQ2IDQ2IDQwIDQwIDMyIDQwWiIgZmlsbD0iIzk5OTk5OSIvPgo8L3N2Zz4K';
        
        // Function to replace broken avatar with placeholder
        function replaceAvatarWithPlaceholder(img) {
            if (img.src !== placeholder_url) {
                console.log('Avatar 404 detected, replacing with placeholder:', img.src);
                img.src = placeholder_url;
                img.classList.add('avatar-placeholder');
                img.onerror = null; // Prevent infinite loop
            }
        }
        
        // Handle existing avatars on page
        jQuery('.avatar, img[class*="avatar"]').each(function() {
            var img = this;
            
            // If image is already loaded and broken
            if (img.complete && img.naturalWidth === 0) {
                replaceAvatarWithPlaceholder(img);
            } else {
                // Set error handler for future loads
                img.onerror = function() {
                    replaceAvatarWithPlaceholder(this);
                };
            }
        });
        
        // Handle dynamically added avatars (via chat updates)
        jQuery(document).on('load error', '.avatar, img[class*="avatar"]', function(e) {
            if (e.type === 'error') {
                replaceAvatarWithPlaceholder(this);
            }
        });
    },

    /**
     * Refresh avatar fallbacks after content updates
     * Call this after adding new chat messages with avatars
     */
    refresh_avatar_fallbacks: function() {
        psource_chat.init_avatar_fallbacks();
    }
});
jQuery(document).ready(function () {
    psource_chat.init();

    // Lightbox für Chat-Bilder
    jQuery(document).on('click', '.psource-chat-image-preview img', function(e) {
        e.preventDefault();
        var src = jQuery(this).attr('src');
        if (!src) return;
        // Lightbox-Overlay erzeugen
        var overlay = jQuery('<div class="psource-chat-lightbox-overlay"></div>');
        var img = jQuery('<img class="psource-chat-lightbox-img" src="'+src+'" alt="Bild" />');
        overlay.append(img);
        jQuery('body').append(overlay);
        overlay.on('click', function() { overlay.remove(); });
    });

    // Handle the Settings 'gear' children menu items clicks. Once a user click a child menu option we close the parent.
    jQuery('body').on('click', 'ul.psource-chat-actions-settings-menu li a', function (event) {
        jQuery(this).parents().eq(1).css({display: "none"});
    });

    //Handle Disable-Enable auto scroll
    jQuery('body').on('click', '.manage-auto-scroll a', function (e) {
        e.preventDefault();
        $manage_scroll = jQuery(this).parent();
        //Check Current status
        $auto_scroll = $manage_scroll.attr('data-auto_scroll');

        //Already Enabled, Disable it
        if ($auto_scroll == 'on') {
            $manage_scroll.attr('data-auto_scroll', 'off');
            jQuery(this).contents().filter(function() { return this.nodeType === 3; }).first().replaceWith(document.createTextNode(psource_chat_localized.auto_scroll.enable));
        } else {
            //Enable it
            $manage_scroll.attr('data-auto_scroll', 'on');
            jQuery(this).contents().filter(function() { return this.nodeType === 3; }).first().replaceWith(document.createTextNode(psource_chat_localized.auto_scroll.disable));
        }
    });

    // ============================================================================
    // MODERN EMOJI PICKER FUNCTIONALITY (Global Overlay)
    // ============================================================================
    
    // Emoji picker functionality with overlay support
    function initEmojiPicker() {
        // Toggle emoji picker as global overlay
        jQuery(document).off('click.emoji', '.psource-chat-emoticons-menu').on('click.emoji', '.psource-chat-emoticons-menu', function(e) {
            e.preventDefault();
            e.stopPropagation();

            var chatId = jQuery(this).attr('data-chat-id') || '';

            // Find the parent chat box container
            var chatBox = jQuery(this).closest('.psource-chat-box');
            var messageArea = jQuery(this).closest('.psource-chat-module-message-area');

            if (!chatId && chatBox.length) {
                var boxId = chatBox.attr('id') || '';
                if (boxId.indexOf('psource-chat-box-') === 0) {
                    chatId = boxId.replace('psource-chat-box-', '');
                }
            }

            var picker = jQuery();
            if (chatId) {
                picker = jQuery('.psource-chat-emoji-picker[data-chat-id="' + chatId + '"]').first();
            }
            if (!picker.length) {
                picker = chatBox.length ? chatBox.find('.psource-chat-emoji-picker') : messageArea.find('.psource-chat-emoji-picker');
            }
            
            // If not found in chat box, search globally
            if (!picker.length) {
                picker = jQuery('.psource-chat-emoji-picker').first();
            }

            if (picker.length) psourceChatPrepareEmojiPicker(picker[0], chatBox[0]);
            
            // Close all other emoji pickers
            jQuery('.psource-chat-emoji-picker').not(picker).removeClass('active');
            
            // Toggle current picker
            picker.toggleClass('active');
            
            // Position picker deterministically near the clicked trigger.
            if (picker.hasClass('active')) {
                psourceChatPositionEmojiPicker(picker[0], this);
            } else {
                picker.css({'position': '', 'top': '', 'left': '', 'right': '', 'bottom': '', 'width': '', 'max-height': '', 'height': '', 'display': '', 'transform': '', 'margin': ''});
            }
            
            // Focus search field if visible
            if (picker.hasClass('active')) {
                var searchInput = picker.find('.psource-chat-emoji-search');
                if (searchInput.length) {
                    searchInput.trigger('focus');
                }
            }
        });
        
        // Add close button logic (robust for click + touch)
        jQuery(document)
            .off('click.emoji-close touchend.emoji-close', '.psource-chat-emoji-close')
            .on('click.emoji-close touchend.emoji-close', '.psource-chat-emoji-close', function(e) {
                e.preventDefault();
                e.stopPropagation();
                if (typeof e.stopImmediatePropagation === 'function') {
                    e.stopImmediatePropagation();
                }

                jQuery(this)
                    .closest('.psource-chat-emoji-picker')
                    .removeClass('active')
                    .css({'position': '', 'top': '', 'left': '', 'right': '', 'bottom': '', 'width': '', 'max-height': '', 'height': '', 'display': '', 'transform': '', 'margin': ''});

                return false;
            });
        
        // Emoji search logic
        jQuery(document).off('input.emoji', '.psource-chat-emoji-search').on('input.emoji', '.psource-chat-emoji-search', function(e) {
            var query = jQuery(this).val().toLowerCase();
            var picker = jQuery(this).closest('.psource-chat-emoji-picker');
            picker.find('.psource-chat-emoji-item').each(function() {
                var label = jQuery(this).attr('data-label') || '';
                var emoji = jQuery(this).attr('data-emoji') || '';
                if (label.toLowerCase().indexOf(query) !== -1 || emoji.indexOf(query) !== -1) {
                    jQuery(this).show();
                } else {
                    jQuery(this).hide();
                }
            });
        });
        
        // Category tab switching
        jQuery(document).off('click.emoji', '.psource-chat-emoji-category-tab').on('click.emoji', '.psource-chat-emoji-category-tab', function(e) {
            e.preventDefault();
            e.stopPropagation();
            
            var category = jQuery(this).data('category');
            var picker = jQuery(this).closest('.psource-chat-emoji-picker');
            
            // Update active tab
            picker.find('.psource-chat-emoji-category-tab').removeClass('active');
            jQuery(this).addClass('active');
            
            // Update active grid
            picker.find('.psource-chat-emoji-grid').removeClass('active');
            picker.find('.psource-chat-emoji-grid[data-category="' + category + '"]').addClass('active');
        });
        
        // Emoji selection
        jQuery(document).off('click.emoji', '.psource-chat-emoji-item').on('click.emoji', '.psource-chat-emoji-item', function(e) {
            e.preventDefault();
            e.stopPropagation();
            
            var emoji = jQuery(this).data('emoji');
            var picker = jQuery(this).closest('.psource-chat-emoji-picker');
            var chatId = picker.attr('data-chat-id') || '';
            
            // Find the parent chat box container
            var textarea = jQuery();
            if (chatId) {
                textarea = jQuery('#psource-chat-box-' + chatId + ' textarea.psource-chat-send').first();
            }

            if (!textarea.length) {
                var chatBox = jQuery(this).closest('.psource-chat-box');
                var messageArea = jQuery(this).closest('.psource-chat-module-message-area');
                textarea = chatBox.length ? chatBox.find('textarea.psource-chat-send') : messageArea.find('textarea.psource-chat-send');
            }
            
            if (textarea.length) {
                // Insert emoji at cursor position
                var currentText = textarea.val();
                var cursorPos = textarea[0].selectionStart || currentText.length;
                var newText = currentText.slice(0, cursorPos) + emoji + currentText.slice(cursorPos);
                
                textarea.val(newText);
                
                // Set cursor position after emoji
                var newCursorPos = cursorPos + emoji.length;
                if (textarea[0].setSelectionRange) {
                    textarea[0].setSelectionRange(newCursorPos, newCursorPos);
                }
                
                // Trigger change event for any listeners
                textarea.trigger('change');
                
                // Focus textarea
                textarea.trigger('focus');
            } else {
                // Global fallback - find any visible chat textarea
                var fallbackTextarea = jQuery('textarea.psource-chat-send:visible').first();
                
                if (fallbackTextarea.length) {
                    var currentText = fallbackTextarea.val();
                    var cursorPos = fallbackTextarea[0].selectionStart || currentText.length;
                    var newText = currentText.slice(0, cursorPos) + emoji + currentText.slice(cursorPos);
                    
                    fallbackTextarea.val(newText);
                    
                    var newCursorPos = cursorPos + emoji.length;
                    if (fallbackTextarea[0].setSelectionRange) {
                        fallbackTextarea[0].setSelectionRange(newCursorPos, newCursorPos);
                    }
                    
                    fallbackTextarea.trigger('change');
                    fallbackTextarea.trigger('focus');
                }
            }
            
            // Close emoji picker
            jQuery(this).closest('.psource-chat-emoji-picker').removeClass('active').css('display', '');
        });
        
        // Close emoji picker when clicking outside
        jQuery(document).off('click.emoji-outside').on('click.emoji-outside', function(e) {
            if (!jQuery(e.target).closest('.psource-chat-emoji-picker, .psource-chat-emoticons-menu').length) {
                jQuery('.psource-chat-emoji-picker').removeClass('active').css('display', '');
            }
        });
        
        // Prevent emoji picker from closing when clicking inside
        jQuery(document).off('click.emoji', '.psource-chat-emoji-picker').on('click.emoji', '.psource-chat-emoji-picker', function(e) {
            e.stopPropagation();
        });
    }
    
    // Initialize emoji picker
    initEmojiPicker();
    
    // Re-initialize on content updates
    jQuery(document).on('psource_chat_content_updated', function() {
        initEmojiPicker();
    });
});

    // Fallback for admin/dashboard environments where delegated jQuery handlers
    // might be blocked by third-party scripts or adminbar event handling.
    (function() {
        'use strict';

        if (typeof document === 'undefined') {
            return;
        }

        // Run fallback in all contexts (frontend + admin), because third-party
        // scripts can swallow delegated jQuery click handlers.
        if (!document.body) {
            return;
        }

        function findPicker(trigger) {
            var chatId = trigger.getAttribute('data-chat-id');
            if (chatId) {
                var byData = document.querySelector('.psource-chat-emoji-picker[data-chat-id="' + chatId + '"]');
                if (byData) {
                    return byData;
                }
            }

            var messageArea = trigger.closest('.psource-chat-module-message-area');
            if (messageArea) {
                var scopedPicker = messageArea.querySelector('.psource-chat-emoji-picker');
                if (scopedPicker) {
                    return scopedPicker;
                }
            }

            var chatBox = trigger.closest('.psource-chat-box');
            if (chatBox) {
                var boxPicker = chatBox.querySelector('.psource-chat-emoji-picker');
                if (boxPicker) {
                    return boxPicker;
                }
            }

            return document.querySelector('.psource-chat-emoji-picker');
        }

        document.addEventListener('click', function(evt) {
            var trigger = evt.target.closest('.psource-chat-emoticons-menu');
            if (!trigger) {
                return;
            }

            var picker = findPicker(trigger);
            if (!picker) {
                return;
            }

            evt.preventDefault();
            evt.stopPropagation();

            var wasActive = picker.classList.contains('active');
            var allPickers = document.querySelectorAll('.psource-chat-emoji-picker');
            for (var i = 0; i < allPickers.length; i++) {
                allPickers[i].classList.remove('active');
                allPickers[i].style.display = '';
            }

            if (!wasActive) {
                psourceChatPrepareEmojiPicker(picker, trigger.closest('.psource-chat-box'));
                picker.classList.add('active');
                picker.style.display = 'block';
                psourceChatPositionEmojiPicker(picker, trigger);
                var search = picker.querySelector('.psource-chat-emoji-search');
                if (search) {
                    search.focus({ preventScroll: true });
                }
            }
        }, true);
    })();
function psourceChatPrepareEmojiPicker(picker, chatBox) {
    var chatStyle = chatBox ? window.getComputedStyle(chatBox) : null;
    if (picker.parentElement !== document.body) document.body.appendChild(picker);
    [
        'background', 'border', 'radius', 'categories-background',
        'active-background', 'search-background', 'search-color'
    ].forEach(function (name) {
        var property = '--psource-chat-emoji-' + name;
        var value = chatStyle ? chatStyle.getPropertyValue(property).trim() : '';
        if (value) picker.style.setProperty(property, value);
        else picker.style.removeProperty(property);
        if (name === 'search-background' || name === 'search-color') {
            picker.classList.toggle('psource-chat-emoji-has-' + name, !!value);
        }
    });
}
function psourceChatPositionEmojiPicker(picker, trigger) {
    if (!picker || !trigger) {
        return;
    }
    var rect = trigger.getBoundingClientRect();
    var viewportWidth = window.innerWidth || document.documentElement.clientWidth;
    var viewportHeight = window.innerHeight || document.documentElement.clientHeight;
    var box = trigger.closest('.psource-chat-box');
    var boxRect = box ? box.getBoundingClientRect() : null;
    var width = Math.max(0, Math.min(320, viewportWidth - 16, boxRect ? boxRect.width : 320));
    var above = Math.max(0, rect.top - 8);
    var below = Math.max(0, viewportHeight - rect.bottom - 8);
    var useAbove = above >= 160 || above >= below;
    var available = useAbove ? above : below;
    var height = Math.min(360, available);
    picker.style.position = 'fixed';
    picker.style.width = width + 'px';
    picker.style.minWidth = '0';
    picker.style.maxHeight = height + 'px';
    picker.style.height = 'auto';
    picker.style.left = Math.max(8, Math.min(rect.left, viewportWidth - width - 8)) + 'px';
    picker.style.right = 'auto';
    picker.style.top = '0';
    picker.style.bottom = 'auto';
    picker.style.margin = '0';
    picker.style.transform = 'none';
    picker.style.zIndex = '10000';
    var actualHeight = Math.min(height, picker.getBoundingClientRect().height);
    picker.style.top = Math.max(8, useAbove ? rect.top - actualHeight - 4 : rect.bottom + 4) + 'px';
    picker.psourceChatTrigger = trigger;
}

if (typeof window !== 'undefined') {
    var psourceChatRefreshEmojiPosition = function() {
        document.querySelectorAll('.psource-chat-emoji-picker.active').forEach(function(picker) {
            if (picker.psourceChatTrigger && picker.psourceChatTrigger.isConnected) {
                psourceChatPositionEmojiPicker(picker, picker.psourceChatTrigger);
            }
        });
    };
    window.addEventListener('resize', psourceChatRefreshEmojiPosition);
    window.addEventListener('scroll', psourceChatRefreshEmojiPosition, true);
}
