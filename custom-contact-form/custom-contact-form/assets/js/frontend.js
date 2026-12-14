/* Custom Contact Form - front-end AJAX submit */
(function () {
	'use strict';

	var cfg = window.CCF_Public || { ajaxUrl: '', sending: 'Sending...', generic: 'Something went wrong. Please try again.' };

	function show(box, text, ok) {
		box.innerHTML = '';
		var d = document.createElement('div');
		d.className = 'ccf-msg ' + (ok ? 'ccf-msg-ok' : 'ccf-msg-err');
		d.textContent = text;
		box.appendChild(d);
	}

	function clearErrors(form) {
		form.querySelectorAll('.ccf-error').forEach(function (el) { el.textContent = ''; });
		form.querySelectorAll('.ccf-field.has-error').forEach(function (el) { el.classList.remove('has-error'); });
	}

	document.addEventListener('submit', function (e) {
		var form = e.target;
		if (!form.classList || !form.classList.contains('ccf-form')) { return; }
		e.preventDefault();

		var btn = form.querySelector('.ccf-submit');
		var box = form.querySelector('.ccf-response');
		var label = btn.textContent;

		clearErrors(form);
		box.innerHTML = '';
		btn.disabled = true;
		btn.textContent = cfg.sending;

		fetch(cfg.ajaxUrl, { method: 'POST', body: new FormData(form), credentials: 'same-origin' })
			.then(function (r) { return r.json(); })
			.then(function (res) {
				var d = res.data || {};
				if (res.success) {
					show(box, d.message, true);
					form.reset();
					if (d.redirect) {
						setTimeout(function () { window.location.href = d.redirect; }, 900);
					}
					return;
				}
				show(box, d.message || cfg.generic, false);
				if (d.errors) {
					Object.keys(d.errors).forEach(function (name) {
						var holder = form.querySelector('.ccf-error[data-for="' + name + '"]');
						if (holder) {
							holder.textContent = d.errors[name];
							holder.closest('.ccf-field').classList.add('has-error');
						}
					});
				}
			})
			.catch(function () { show(box, cfg.generic, false); })
			.then(function () {
				btn.disabled = false;
				btn.textContent = label;
			});
	});
})();
