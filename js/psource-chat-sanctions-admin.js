(function () {
	'use strict';

	var root = document.querySelector('.psource-sanctions-admin');
	if (!root) return;

	var rows = Array.prototype.slice.call(root.querySelectorAll('[data-sanction-row]'));
	var filters = root.querySelector('.psource-sanctions-filters');
	var searchBox = root.querySelector('.psource-sanctions-search');
	var search = root.querySelector('#psource-sanctions-search');
	var noResults = root.querySelector('.psource-sanctions-no-results');
	var filter = 'all';

	function updateList() {
		var query = search.value.trim().toLocaleLowerCase();
		var visible = 0;
		rows.forEach(function (row) {
			var status = row.dataset.status;
			var matchesFilter = filter === 'all' || filter === status ||
				((filter === 'mute' || filter === 'ban') && status === 'active' && row.dataset.kind === filter);
			var matchesSearch = row.textContent.toLocaleLowerCase().indexOf(query) !== -1;
			row.hidden = !(matchesFilter && matchesSearch);
			if (!row.hidden) visible++;
		});
		noResults.hidden = !rows.length || visible > 0;
		root.querySelectorAll('.psource-sanctions-filters [data-sanction-filter]').forEach(function (button) {
			button.setAttribute('aria-pressed', String(button.dataset.sanctionFilter === filter));
		});
		root.querySelectorAll('.psource-sanctions-stat').forEach(function (link) {
			if (link.dataset.sanctionFilter === filter) link.setAttribute('aria-current', 'true');
			else link.removeAttribute('aria-current');
		});
	}

	filters.hidden = false;
	searchBox.hidden = false;
	if (location.hash !== '#psource-sanction-new') {
		document.getElementById('psource-sanction-new').open = false;
	}
	search.addEventListener('input', updateList);
	root.querySelectorAll('[data-sanction-filter]').forEach(function (control) {
		control.addEventListener('click', function () {
			filter = control.dataset.sanctionFilter;
			updateList();
		});
	});
	root.querySelectorAll('[data-open-details]').forEach(function (link) {
		link.addEventListener('click', function () {
			var panel = document.getElementById(link.getAttribute('href').slice(1));
			if (panel) panel.open = true;
		});
	});

	var editDialog = document.getElementById('psource-sanction-edit-dialog');
	var removeDialog = document.getElementById('psource-sanction-remove-dialog');
	var editForm = editDialog.querySelector('form');
	var kind = editForm.elements.namedItem('kind');
	var mode = editForm.elements.namedItem('duration_mode');
	var minutes = editForm.elements.namedItem('minutes');
	var durationField = editForm.querySelector('[data-duration-field]');
	var readField = editForm.querySelector('[data-read-field]');
	var readDenied = editForm.elements.namedItem('read_denied');
	var originalExpiry = '';
	var opener = null;
	var removeForm = null;

	function openDialog(dialog, trigger) {
		opener = trigger;
		if (typeof dialog.showModal === 'function') {
			dialog.showModal();
		} else {
			dialog.setAttribute('open', '');
			dialog.setAttribute('role', 'dialog');
			dialog.setAttribute('aria-modal', 'true');
			dialog.classList.add('is-fallback');
		}
		var first = dialog.querySelector('select, input:not([type="hidden"]):not([disabled]), button');
		if (first) first.focus();
	}

	function closeDialog(dialog) {
		if (typeof dialog.close === 'function' && dialog.open) dialog.close();
		else {
			dialog.removeAttribute('open');
			dialog.classList.remove('is-fallback');
			if (opener) opener.focus();
		}
	}

	[editDialog, removeDialog].forEach(function (dialog) {
		dialog.addEventListener('close', function () {
			if (opener) opener.focus();
		});
		dialog.addEventListener('keydown', function (event) {
			if (event.key === 'Escape') {
				event.preventDefault();
				event.stopPropagation();
				closeDialog(dialog);
			} else if (event.key === 'Tab' && dialog.classList.contains('is-fallback')) {
				var focusable = Array.prototype.slice.call(dialog.querySelectorAll('button:not([disabled]), select:not([disabled]), input:not([type="hidden"]):not([disabled]), textarea:not([disabled])')).filter(function (element) {
					return element.getClientRects().length > 0;
				});
				if (!focusable.length) return;
				if (event.shiftKey && document.activeElement === focusable[0]) {
					event.preventDefault();
					focusable[focusable.length - 1].focus();
				} else if (!event.shiftKey && document.activeElement === focusable[focusable.length - 1]) {
					event.preventDefault();
					focusable[0].focus();
				}
			}
		});
		dialog.querySelector('[data-dialog-close]').addEventListener('click', function () {
			closeDialog(dialog);
		});
	});

	function updateEditFields() {
		var mute = kind.value === 'mute';
		var keep = mode.querySelector('option[value="keep"]');
		var permanent = mode.querySelector('option[value="permanent"]');
		keep.disabled = mute && originalExpiry === '0';
		permanent.disabled = mute;
		if ((mode.value === 'keep' && keep.disabled) || (mode.value === 'permanent' && permanent.disabled) || !mode.value) {
			mode.value = 'custom';
		}
		var custom = mode.value === 'custom';
		durationField.hidden = !custom;
		minutes.disabled = !custom;
		minutes.required = custom;
		readField.hidden = mute;
		readDenied.disabled = mute;
	}
	kind.addEventListener('change', updateEditFields);
	mode.addEventListener('change', updateEditFields);

	root.querySelectorAll('[data-sanction-edit]').forEach(function (button) {
		button.hidden = false;
		button.addEventListener('click', function () {
			var data = button.dataset;
			editForm.elements.namedItem('target').value = data.target;
			editForm.elements.namedItem('user_id').value = data.userId;
			editForm.elements.namedItem('ip_address').value = data.ip;
			editForm.elements.namedItem('reason').value = data.reason;
			kind.value = data.kind;
			originalExpiry = data.expiry;
			mode.value = 'keep';
			minutes.value = '60';
			readDenied.checked = data.readDenied === '1';
			editDialog.querySelector('.psource-sanctions-dialog-target').textContent = data.name;
			updateEditFields();
			openDialog(editDialog, button);
		});
	});

	root.querySelectorAll('[data-sanction-remove]').forEach(function (form) {
		form.addEventListener('submit', function (event) {
			event.preventDefault();
			removeForm = form;
			removeDialog.querySelector('.psource-sanctions-dialog-target').textContent = form.dataset.name;
			openDialog(removeDialog, event.submitter || form.querySelector('button[type="submit"]'));
		});
	});
	removeDialog.querySelector('[data-confirm-remove]').addEventListener('click', function () {
		if (removeForm) removeForm.submit();
	});
}());
