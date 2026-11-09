(function ($) {
	'use strict';

	$.fn.resizable = $.fn.resizable || function (option) {
		if (option === 'destroy') {
			return this.each(function () {
				$(this).removeData('ui-resizable').css('resize', '');
			});
		}

		return this.each(function () {
			var options = option || {};
			$(this).data('ui-resizable', { options: options }).css({
				resize: options.handles === 'n' ? 'vertical' : 'both',
				overflow: 'auto'
			});
		});
	};
}(jQuery));
