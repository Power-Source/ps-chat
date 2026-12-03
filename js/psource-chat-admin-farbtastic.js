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
			var initialColor = parseColor(initial);
			var id = source.attr('id');
			var picker = $('<input>', { type: 'text', id: id + '-picker', value: initialColor ? initialColor.color : initial, class: 'psource-chat-color-picker-input' });
			var opacity = $('<input>', { type: 'range', id: id + '-opacity', min: 0, max: 255, step: 1, value: initialColor ? initialColor.alpha : 255 });
			var output = $('<output>', { for: id + '-opacity' });
			var opacityLabel = $('<label>', { for: id + '-opacity', text: psourceChatColorPicker.opacity });
			var opacityControl = $('<span>', { class: 'psource-chat-color-opacity' }).append(opacityLabel, opacity, output);
			$('label').filter(function () { return $(this).attr('for') === id; }).attr('for', id + '-picker');
			source.hide().after(picker);

			function updateOpacity() {
				var percentage = Math.round(Number(opacity.val()) * 100 / 255) + '%';
				output.text(percentage);
				opacity.attr('aria-valuetext', percentage);
				if (wrapper) wrapper.find('.wp-color-result').css('background-color', source.val());
			}
			function saveColor(color) {
				source.val(formatColor(color, Number(opacity.val()))).trigger('change');
				opacity.prop('disabled', false);
				updateOpacity();
			}
			picker.wpColorPicker({
				defaultColor: optional || !initialColor ? false : initialColor.color,
				change: function (event, ui) { saveColor(ui.color.toString()); },
				clear: function () {
					source.val(optional ? '' : initial).trigger('change');
					opacity.val(optional ? 255 : (initialColor ? initialColor.alpha : 255)).prop('disabled', optional);
					updateOpacity();
				}
			});
			var wrapper = picker.closest('.wp-picker-container');
			wrapper.append(opacityControl);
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
				var parsed = parseColor(value);
				opacity.val(parsed ? parsed.alpha : 255).prop('disabled', value === '');
				if (parsed) picker.wpColorPicker('color', parsed.color);
				else picker.val(value).trigger('change');
				source.val(value);
				updateOpacity();
			});
			opacity.prop('disabled', initial === '');
			updateOpacity();
		});
	}

	$(document).ready(function () {
		initializeColorPickers(document);
		document.addEventListener('toggle', function (event) {
			if (event.target.tagName === 'DETAILS' && event.target.open) initializeColorPickers(event.target);
		}, true);
		$(document).on('widget-added widget-updated', function (event, widget) {
			initializeColorPickers(widget);
		});
	});
})(jQuery);
