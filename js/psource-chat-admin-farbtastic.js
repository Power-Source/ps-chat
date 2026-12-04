// WordPress color picker with an independent opacity control.
(function ($) {
	function parseColor(value) {
		var match = /^#([0-9a-f]{3}|[0-9a-f]{6}|[0-9a-f]{8})$/i.exec(value.trim());
		if (!match) return null;
		var hex = match[1];
		if (hex.length === 3) {
			hex = hex.split('').map(function (digit) { return digit + digit; }).join('');
		}
		return { color: '#' + hex.substring(0, 6), alpha: hex.length === 8 ? parseInt(hex.substring(6), 16) : 255 };
	}

	function formatColor(color, alpha) {
		return color + (alpha === 255 ? '' : ('0' + alpha.toString(16)).slice(-2));
	}

	function computedColor(value) {
		var match = /^rgba?\(\s*(\d+)[,\s]+(\d+)[,\s]+(\d+)(?:\s*[,/]\s*([\d.]+))?\s*\)$/.exec(value);
		if (!match) return null;
		var color = '#' + [match[1], match[2], match[3]].map(function (part) { return ('0' + Number(part).toString(16)).slice(-2); }).join('');
		return formatColor(color, match[4] === undefined ? 255 : Math.round(Number(match[4]) * 255));
	}

	function initializeColorPickers(container) {
		$(container).find('input.pickcolor_input').each(function () {
			var source = $(this);
			if (source.data('psourceChatColorInitialized') || source.parents('details').filter(function () { return !this.open; }).length) return;
			source.data('psourceChatColorInitialized', true);
			var optional = source.hasClass('psource-chat-optional-color');
			var initial = source.val();
			if (!optional && initial === '') {
				initial = '#FFFFFF';
				source.val(initial);
			}
			var inherited = source.attr('data-inherited-color') || '';
			var initialColor = parseColor(initial || inherited);
			var initializing = true;
			var id = source.attr('id');
			var picker = $('<input>', { type: 'text', id: id + '-picker', value: initialColor ? initialColor.color : initial, class: 'psource-chat-color-picker-input' });
			var opacity = $('<input>', { type: 'range', id: id + '-opacity', min: 0, max: 255, step: 1, value: initialColor ? initialColor.alpha : 255 });
			var output = $('<output>', { for: id + '-opacity' });
			var opacityLabel = $('<label>', { for: id + '-opacity', text: psourceChatColorPicker.opacity });
			var opacityControl = $('<span>', { class: 'psource-chat-color-opacity' }).append(opacityLabel, opacity, output);
			var inheritedLabel = $('<span>', { class: 'description' });
			$('label').filter(function () { return $(this).attr('for') === id; }).attr('for', id + '-picker');
			source.hide().after(picker);

			function updateOpacity() {
				var percentage = Math.round(Number(opacity.val()) * 100 / 255) + '%';
				output.text(percentage);
				opacity.attr('aria-valuetext', percentage);
				var inheritedText = source.attr('data-preview-default') ? psourceChatColorPicker.standard : psourceChatColorPicker.inherited;
				inheritedLabel.text(source.val() === '' && inherited ? inheritedText + ' ' + inherited : '');
				if (wrapper) wrapper.find('.wp-color-result').css('background-color', source.val() || inherited);
			}
			function saveColor(color) {
				source.val(formatColor(color, Number(opacity.val()))).trigger('change');
				opacity.prop('disabled', false);
				updateOpacity();
			}
			picker.wpColorPicker({
				defaultColor: optional || !initialColor ? false : initialColor.color,
				change: function (event, ui) { if (!initializing) saveColor(ui.color.toString()); },
				clear: function () {
					source.val(optional ? '' : initial).trigger('change');
					var fallback = optional ? parseColor(inherited) : initialColor;
					opacity.val(fallback ? fallback.alpha : 255).prop('disabled', !fallback);
					if (optional && fallback) {
						initializing = true;
						picker.wpColorPicker('color', fallback.color);
						initializing = false;
					}
					updateOpacity();
				}
			});
			var wrapper = picker.closest('.wp-picker-container');
			initializing = false;
			wrapper.append(opacityControl, inheritedLabel);
			wrapper.find('.wp-picker-default').on('click', function () {
				if (initialColor) {
					opacity.val(initialColor.alpha);
					source.val(initial).trigger('change');
					updateOpacity();
				}
			});
			picker.on('change', function () {
				var value = picker.val();
				var parsed = parseColor(value);
				if (parsed) {
					if (value.trim().length === 9) opacity.val(parsed.alpha);
					picker.wpColorPicker('color', parsed.color);
					saveColor(parsed.color);
				} else if (value !== '') {
					source.val(value).trigger('change');
				}
			});
			opacity.on('input change', function () {
				var parsed = parseColor(picker.val());
				if (parsed) saveColor(parsed.color);
			});
			source.on('psource-chat-color-set', function () {
				var value = source.val();
				var parsed = parseColor(value || inherited);
				opacity.val(parsed ? parsed.alpha : 255).prop('disabled', !parsed);
				initializing = true;
				if (parsed) picker.wpColorPicker('color', parsed.color);
				else picker.val(value).trigger('change');
				initializing = false;
				source.val(value);
				updateOpacity();
			});
			source.on('psource-chat-inherited-color-set', function () {
				inherited = source.attr('data-inherited-color') || '';
				source.trigger('psource-chat-color-set');
			});
			opacity.prop('disabled', !initialColor);
			updateOpacity();
		});
	}

	var previewStylesheets = {};

	function initializeColorPreviews(container) {
		var special = {
			ui_header_icon_color: ['.psource-chat-module-header .psource-chat-actions-menu > li > a', 'color'],
			ui_menu_background: ['.psource-chat-actions-settings-menu', 'background-color'],
			ui_menu_color: ['.psource-chat-actions-settings-menu li a', 'color'],
			ui_menu_icon_color: ['.psource-chat-actions-settings-menu li a span', 'color'],
			ui_menu_hover_background: ['.psource-chat-actions-settings-menu li a:hover', 'background-color'],
			ui_menu_hover_color: ['.psource-chat-actions-settings-menu li a:hover', 'color'],
			ui_toolbar_color: ['.psource-chat-send-meta li a', 'color'],
			ui_toolbar_background: ['.psource-chat-send-meta li a', 'background-color'],
			ui_toolbar_hover_color: ['.psource-chat-send-meta li a:hover', 'color'],
			ui_toolbar_hover_background: ['.psource-chat-send-meta li a:hover', 'background-color'],
			ui_emoji_background: ['.psource-chat-emoji-picker', 'background-color'],
			ui_emoji_border: ['.psource-chat-emoji-picker', 'border-color'],
			ui_emoji_categories_background: ['.psource-chat-emoji-categories', 'background-color'],
			ui_emoji_active_background: ['.psource-chat-emoji-category-tab.active', 'background-color'],
			ui_emoji_search_background: ['.psource-chat-emoji-search', 'background-color'],
			ui_emoji_search_color: ['.psource-chat-emoji-search', 'color']
		};
		var markup = '<div id="psource-chat-color-preview" class="psource-chat-box">' +
			'<div class="psource-chat-module-header"><div class="psource-chat-module-header-title"><a><span class="psource-chat-title-text"></span></a></div>' +
			'<ul class="psource-chat-actions-menu"><li class="psource-chat-actions-settings"><a><span class="psource-chat-icon-settings"></span></a>' +
			'<ul class="psource-chat-actions-settings-menu"><li><a><span class="psource-chat-icon-settings"></span></a></li></ul></li></ul></div>' +
			'<div class="psource-chat-module-messages-list"><div class="psource-chat-row"><div class="psource-chat-row-content"><p class="psource-chat-message"></p></div>' +
			'<ul class="psource-chat-row-footer"><li><a></a><button type="button"></button><div class="psource-chat-ban-options"><button type="button"></button></div></li></ul></div>' +
			'<div class="psource-chat-row psource-chat-row-moderator"><div class="psource-chat-row-content"><p class="psource-chat-message"></p></div></div></div>' +
			'<div class="psource-chat-module-message-area"><div class="psource-chat-input-wrapper"><textarea class="psource-chat-send"></textarea><button class="psource-chat-send-button"></button></div>' +
			'<ul class="psource-chat-send-meta"><li><a></a></li></ul></div>' +
			'<div class="psource-chat-module-users-list"><p class="psource-chat-users-list-header"></p><ul class="psource-chat-users"><li class="psource-chat-user"><a><img></a></li></ul>' +
			'<ul class="psource-chat-moderators"><li class="psource-chat-user"><a><img></a></li></ul></div>' +
			'<div class="psource-chat-participant-options"><button type="button"></button></div><div class="psource-chat-private-invite-panel"></div>' +
			'<div class="psource-chat-file-attachment"><span class="psource-chat-file-name"></span><span class="psource-chat-file-size"></span><span class="psource-chat-file-info"></span></div>' +
			'<div class="psource-chat-link-preview"><span class="psource-chat-link-title"></span><span class="psource-chat-link-description"></span><span class="psource-chat-link-site"></span></div>' +
			'<div class="psource-chat-module-login"><label class="psource-chat-login-label"></label><input class="psource-chat-login-name"><input class="psource-chat-login-email" type="email"></div>' +
			'<div class="psource-chat-emoji-picker"><div><div class="psource-chat-emoji-header"><input class="psource-chat-emoji-search"></div><div class="psource-chat-emoji-categories"><button class="psource-chat-emoji-category-tab active"></button></div></div></div></div>';

		$(container).find('fieldset[data-color-preview]').addBack('fieldset[data-color-preview]').each(function () {
			var settings = $(this);
			if (settings.data('psourceChatPreviewInitialized')) return;
			settings.data('psourceChatPreviewInitialized', true);
			var preview;
			try {
				preview = JSON.parse(settings.attr('data-color-preview'));
			} catch (error) {
				showPreviewError(settings, error);
				return;
			}
			Promise.all(preview.stylesheets.map(function (url) {
				if (!previewStylesheets[url]) {
					previewStylesheets[url] = fetch(url, { credentials: 'same-origin' }).then(function (response) {
						if (!response.ok) throw new Error('HTTP ' + response.status + ': ' + url);
						return response.text();
					}).catch(function (error) {
						delete previewStylesheets[url];
						throw error;
					});
				}
				return previewStylesheets[url];
			})).then(function (stylesheets) {
				var frame = document.createElement('iframe');
				frame.setAttribute('aria-hidden', 'true');
				frame.tabIndex = -1;
				frame.style.cssText = 'position:absolute;left:-10000px;top:0;width:1200px;height:800px;visibility:hidden;border:0';
				document.body.appendChild(frame);
				try {
					var doc = frame.contentDocument;
					doc.body.innerHTML = markup;
					var root = doc.getElementById('psource-chat-color-preview');
					root.classList.add('psource-chat-box-' + preview.type);
					var colors = preview.colors;
					var send = preview.send_button;
					var legacy = '#psource-chat-color-preview{color:' + (colors.box_text_color || 'inherit') + ';background-color:' + (colors.box_background_color || 'transparent') + ';}' +
						'#psource-chat-color-preview div.psource-chat-module-header{background-color:' + (colors.box_border_color || 'transparent') + ';background-image:none;}' +
						'#psource-chat-color-preview div.psource-chat-module-messages-list div.psource-chat-row p.psource-chat-message{color:' + (colors.row_text_color || 'inherit') + ';}' +
						'#psource-chat-color-preview div.psource-chat-module-message-area textarea.psource-chat-send{color:' + (colors.row_message_input_text_color || 'inherit') + ';background-color:' + (colors.row_message_input_background_color || 'transparent') + ';}' +
						'#psource-chat-color-preview div.psource-chat-input-wrapper button.psource-chat-send-button{background-color:' + send.background + ';border:1px solid ' + send.border + ';}' +
						'#psource-chat-color-preview div.psource-chat-input-wrapper button.psource-chat-send-button:hover{background-color:' + send.hover_background + ';border-color:' + send.hover_border + ';}';
					var css = stylesheets.join('\n') + '\n' + preview.emoji + '\n' + legacy + '\n' + preview.styles;
					var style = doc.createElement('style');
					style.textContent = css + '\n' + css.replace(/:hover\b|:focus-visible\b/g, '.psource-chat-preview-hover') + '\n*,*::before,*::after{transition:none !important;animation:none !important;}';
					doc.head.appendChild(style);
					settings.find('input[data-preview-key]').each(function () {
						var source = $(this);
						if (source.attr('data-inherited-color')) return;
						var key = source.attr('data-preview-key');
						var spec = special[key] || [source.attr('data-preview-selector'), source.attr('data-preview-property')];
						if (!spec[0] || !spec[1]) throw new Error('Missing color preview selector: ' + key);
						var hover = /:hover|:focus-visible/.test(spec[0]);
						var selector = spec[0].replace(/:hover\b|:focus-visible\b/g, '');
						var target = root.querySelector(selector);
						if (!target) throw new Error('Missing color preview element: ' + key);
						if (hover) {
							for (var node = target; node && node !== doc.body; node = node.parentElement) node.classList.add('psource-chat-preview-hover');
						}
						var value = frame.contentWindow.getComputedStyle(target).getPropertyValue(spec[1] === 'border-color' ? 'border-top-color' : spec[1]);
						if (hover) {
							root.querySelectorAll('.psource-chat-preview-hover').forEach(function (node) { node.classList.remove('psource-chat-preview-hover'); });
							root.classList.remove('psource-chat-preview-hover');
						}
						var color = computedColor(value);
						if (!color) throw new Error('Unsupported preview color for ' + key + ': ' + value);
						source.attr('data-inherited-color', color).attr('data-preview-default', '1').trigger('psource-chat-inherited-color-set');
					});
				} finally {
					frame.remove();
				}
			}).catch(function (error) {
				showPreviewError(settings, error);
			});
		});
	}

	function showPreviewError(settings, error) {
		console.error('PS Chat color preview:', error);
		$('<p>', { class: 'notice notice-error', role: 'alert', text: psourceChatColorPicker.previewError }).insertAfter(settings.children('legend'));
	}

	$(document).ready(function () {
		initializeColorPickers(document);
		initializeColorPreviews(document);
		document.addEventListener('toggle', function (event) {
			if (event.target.tagName === 'DETAILS' && event.target.open) initializeColorPickers(event.target);
		}, true);
		$(document).on('widget-added widget-updated', function (event, widget) {
			initializeColorPickers(widget);
			initializeColorPreviews(widget);
		});
	});
})(jQuery);
