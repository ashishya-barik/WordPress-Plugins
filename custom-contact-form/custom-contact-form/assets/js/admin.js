/* Custom Contact Form - admin scripts (vanilla JS, no dependencies) */
(function () {
	'use strict';

	var C = window.CCF || {};
	var $ = function (s, c) { return (c || document).querySelector(s); };
	var $$ = function (s, c) { return Array.prototype.slice.call((c || document).querySelectorAll(s)); };

	function esc(str) {
		return String(str == null ? '' : str).replace(/[&<>"']/g, function (m) {
			return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[m];
		});
	}

	function copyText(text) {
		if (navigator.clipboard && window.isSecureContext) {
			return navigator.clipboard.writeText(text);
		}
		return new Promise(function (resolve) {
			var ta = document.createElement('textarea');
			ta.value = text;
			ta.style.position = 'fixed';
			ta.style.opacity = '0';
			document.body.appendChild(ta);
			ta.select();
			try { document.execCommand('copy'); } catch (e) { /* ignore */ }
			document.body.removeChild(ta);
			resolve();
		});
	}

	function flash(el, label) {
		if (!el) { return; }
		var old = el.getAttribute('data-old') || el.innerHTML;
		el.setAttribute('data-old', old);
		el.innerHTML = label;
		clearTimeout(el._t);
		el._t = setTimeout(function () { el.innerHTML = old; }, 1200);
	}

	/* ---------- Generic: confirm + copy ---------- */
	document.addEventListener('click', function (e) {
		var c = e.target.closest('[data-confirm]');
		if (c) {
			var need = c.getAttribute('data-confirm-select');
			var apply = true;
			if (need) {
				var sel = c.form && c.form.querySelector('[name="bulk_action"]');
				apply = sel && sel.value === need;
			}
			if (apply && !window.confirm(c.getAttribute('data-confirm'))) {
				e.preventDefault();
			}
		}

		var cp = e.target.closest('[data-copy]');
		if (cp) {
			e.preventDefault();
			copyText(cp.getAttribute('data-copy')).then(function () {
				flash(cp, cp.classList.contains('ccf-icon-btn') ? '<span class="dashicons dashicons-yes"></span>' : 'Copied!');
			});
		}
	});

	/* ---------- Select all on submissions ---------- */
	var checkAll = $('#ccf-check-all');
	if (checkAll) {
		checkAll.addEventListener('change', function () {
			$$('input[name="ids[]"]').forEach(function (i) { i.checked = checkAll.checked; });
		});
	}

	/* ---------- Tabs (form editor) ---------- */
	$$('[data-ccf-tab]').forEach(function (btn) {
		btn.addEventListener('click', function () {
			var key = btn.getAttribute('data-ccf-tab');
			$$('[data-ccf-tab]').forEach(function (b) { b.classList.toggle('is-active', b === btn); });
			$$('[data-ccf-panel]').forEach(function (p) { p.hidden = p.getAttribute('data-ccf-panel') !== key; });
		});
	});

	/* ======================================================================
	 * FORM BUILDER
	 * ==================================================================== */
	var builder = $('#ccf-builder');
	if (builder) {
		initBuilder();
	}

	function initBuilder() {
		var hidden = $('#ccf-fields-json');
		var list = $('#ccf-field-list');
		var addbar = $('#ccf-addbar');
		var types = C.fieldTypes || {};
		var fields = [];
		try { fields = JSON.parse(builder.getAttribute('data-fields') || '[]'); } catch (e) { fields = []; }

		var OPTION_TYPES = ['select', 'radio', 'checkbox'];
		var NO_PLACEHOLDER = ['select', 'radio', 'checkbox', 'acceptance', 'date'];

		function slug(s) {
			return (s || '').toLowerCase().replace(/[^a-z0-9]+/g, '_').replace(/^_+|_+$/g, '').slice(0, 40) || 'field';
		}

		function uniqueName(base, self) {
			var name = base, n = 2;
			function taken(nm) { return fields.some(function (f) { return f !== self && f.name === nm; }); }
			while (taken(name)) { name = base + '_' + n++; }
			return name;
		}

		function serialise() {
			hidden.value = JSON.stringify(fields.map(function (f) {
				var o = {};
				Object.keys(f).forEach(function (k) { if (k.charAt(0) !== '_') { o[k] = f[k]; } });
				return o;
			}));
			document.dispatchEvent(new CustomEvent('ccf:fields'));
		}

		/* Toolbar */
		addbar.innerHTML = Object.keys(types).map(function (t) {
			return '<button type="button" class="ccf-btn ccf-btn-secondary ccf-btn-sm" data-add="' + esc(t) + '">+ ' + esc(types[t]) + '</button>';
		}).join('');
		addbar.addEventListener('click', function (e) {
			var b = e.target.closest('[data-add]');
			if (!b) { return; }
			var t = b.getAttribute('data-add');
			var f = {
				type: t,
				label: types[t],
				name: '',
				placeholder: '',
				required: 0,
				options: OPTION_TYPES.indexOf(t) > -1 ? 'Option 1\nOption 2\nOption 3' : '',
				width: 'full',
				_open: true,
				_auto: true
			};
			f.name = uniqueName(slug(t === 'text' ? 'field' : t), f);
			fields.push(f);
			render();
			var rows = $$('.ccf-field', list);
			if (rows.length) { rows[rows.length - 1].scrollIntoView({ behavior: 'smooth', block: 'center' }); }
		});

		function rowHtml(f, i) {
			var hasOpts = OPTION_TYPES.indexOf(f.type) > -1;
			var hasPh = NO_PLACEHOLDER.indexOf(f.type) === -1;
			var body = '' +
				'<div class="ccf-field-body"' + (f._open ? '' : ' hidden') + '>' +
					'<div class="ccf-row">' +
						'<div class="ccf-col"><label class="ccf-label">Label</label><input class="ccf-input" data-k="label" value="' + esc(f.label) + '"></div>' +
						'<div class="ccf-col"><label class="ccf-label">Name (merge tag)</label><input class="ccf-input" data-k="name" value="' + esc(f.name) + '"><p class="ccf-help">Use <code>{' + esc(f.name) + '}</code> in email templates.</p></div>' +
					'</div>' +
					'<div class="ccf-row">' +
						(hasPh ? '<div class="ccf-col"><label class="ccf-label">Placeholder</label><input class="ccf-input" data-k="placeholder" value="' + esc(f.placeholder) + '"></div>' : '') +
						'<div class="ccf-col"><label class="ccf-label">Width</label><select class="ccf-input" data-k="width"><option value="full"' + (f.width !== 'half' ? ' selected' : '') + '>Full width</option><option value="half"' + (f.width === 'half' ? ' selected' : '') + '>Half width</option></select></div>' +
					'</div>' +
					(hasOpts ? '<label class="ccf-label">Options (one per line)</label><textarea class="ccf-input" rows="4" data-k="options">' + esc(f.options) + '</textarea>' : '') +
					'<label class="ccf-check"><input type="checkbox" data-k="required"' + (f.required ? ' checked' : '') + '> <span>Required field</span></label>' +
				'</div>';

			return '<div class="ccf-field' + (f._open ? ' is-open' : '') + '" data-i="' + i + '">' +
				'<div class="ccf-field-head" data-act="toggle">' +
					'<span class="ccf-field-type">' + esc(types[f.type] || f.type) + '</span>' +
					'<span class="ccf-field-title"><span data-title>' + esc(f.label) + '</span>' + (f.required ? ' <span class="ccf-req">*</span>' : '') + ' <span class="ccf-muted">{' + esc(f.name) + '}</span></span>' +
					'<span class="ccf-field-tools">' +
						'<button type="button" data-act="up" title="Move up"><span class="dashicons dashicons-arrow-up-alt2"></span></button>' +
						'<button type="button" data-act="down" title="Move down"><span class="dashicons dashicons-arrow-down-alt2"></span></button>' +
						'<button type="button" data-act="del" class="is-del" title="Remove"><span class="dashicons dashicons-trash"></span></button>' +
					'</span>' +
				'</div>' + body +
			'</div>';
		}

		function render() {
			if (!fields.length) {
				list.innerHTML = '<div class="ccf-empty" style="padding:28px"><p style="margin:0">No fields yet. Use the buttons above to add your first field.</p></div>';
			} else {
				list.innerHTML = fields.map(rowHtml).join('');
			}
			serialise();
		}

		function refreshHead(row, f) {
			var t = $('.ccf-field-title', row);
			t.innerHTML = '<span data-title>' + esc(f.label) + '</span>' + (f.required ? ' <span class="ccf-req">*</span>' : '') + ' <span class="ccf-muted">{' + esc(f.name) + '}</span>';
			var help = $('.ccf-help code', row);
			if (help) { help.textContent = '{' + f.name + '}'; }
		}

		list.addEventListener('click', function (e) {
			var btn = e.target.closest('[data-act]');
			if (!btn) { return; }
			var row = btn.closest('.ccf-field');
			var i = parseInt(row.getAttribute('data-i'), 10);
			var act = btn.getAttribute('data-act');

			if (act === 'toggle') {
				if (e.target.closest('.ccf-field-tools')) { return; }
				fields[i]._open = !fields[i]._open;
				row.classList.toggle('is-open', fields[i]._open);
				$('.ccf-field-body', row).hidden = !fields[i]._open;
				return;
			}
			e.stopPropagation();
			if (act === 'del') {
				if (!window.confirm('Remove this field?')) { return; }
				fields.splice(i, 1);
			} else if (act === 'up' && i > 0) {
				var a = fields[i]; fields[i] = fields[i - 1]; fields[i - 1] = a;
			} else if (act === 'down' && i < fields.length - 1) {
				var b = fields[i]; fields[i] = fields[i + 1]; fields[i + 1] = b;
			}
			render();
		});

		function onEdit(e) {
			var el = e.target.closest('[data-k]');
			if (!el) { return; }
			var row = el.closest('.ccf-field');
			var f = fields[parseInt(row.getAttribute('data-i'), 10)];
			var k = el.getAttribute('data-k');

			if (k === 'required') {
				f.required = el.checked ? 1 : 0;
			} else {
				f[k] = el.value;
			}

			if (k === 'label' && f._auto) {
				f.name = uniqueName(slug(f.label), f);
				$('[data-k="name"]', row).value = f.name;
			}
			if (k === 'name') {
				f._auto = false;
				if (e.type === 'change') {
					f.name = uniqueName(slug(el.value), f);
					el.value = f.name;
				}
			}
			refreshHead(row, f);
			serialise();
		}
		list.addEventListener('input', onEdit);
		list.addEventListener('change', onEdit);

		/* The form editor must always serialise right before submitting. */
		$('#ccf-form-editor').addEventListener('submit', function () { serialise(); });

		render();
	}

	/* Selects that list the form's email fields (Reply-To / Auto-reply) + merge-tag chips */
	function refreshFieldDependents() {
		var raw = $('#ccf-fields-json');
		if (!raw) { return; }
		var fields = [];
		try { fields = JSON.parse(raw.value || '[]'); } catch (e) { fields = []; }

		$$('[data-field-select]').forEach(function (sel) {
			var want = sel.getAttribute('data-field-select');
			var cur = sel.getAttribute('data-selected') || sel.value;
			var opts = '<option value="">- None -</option>';
			fields.forEach(function (f) {
				if (f.type === want) {
					opts += '<option value="' + esc(f.name) + '"' + (f.name === cur ? ' selected' : '') + '>' + esc(f.label) + ' ({' + esc(f.name) + '})</option>';
				}
			});
			sel.innerHTML = opts;
			if (!sel._bound) {
				sel._bound = true;
				sel.addEventListener('change', function () { sel.setAttribute('data-selected', sel.value); });
			}
		});

		var tags = $('#ccf-tags');
		if (tags) {
			var sys = ['all_fields', 'form_title', 'site_name', 'site_url', 'date', 'time', 'ip', 'page_url'];
			var html = '';
			fields.forEach(function (f) { html += '<button type="button" class="ccf-chip" data-copy="{' + esc(f.name) + '}"><code>{' + esc(f.name) + '}</code></button>'; });
			html += '<div style="flex-basis:100%;height:1px;background:#e5e7eb;margin:4px 0"></div>';
			sys.forEach(function (t) { html += '<button type="button" class="ccf-chip" data-copy="{' + t + '}"><code>{' + t + '}</code></button>'; });
			tags.innerHTML = html;
		}
	}
	document.addEventListener('ccf:fields', refreshFieldDependents);

	/* ======================================================================
	 * TEMPLATE DESIGNER
	 * ==================================================================== */
	var tplBody = $('#ccf-tpl-body');
	if (tplBody) {
		var tplSubject = $('#ccf-tpl-subject');
		var frame = $('#ccf-preview');
		var subjOut = $('#ccf-preview-subject');
		var lastFocus = tplBody;

		var sample = {
			your_name: 'Jane Cooper',
			your_email: 'jane@example.com',
			your_phone: '+91 98765 43210',
			your_subject: 'Project enquiry',
			your_message: 'Hello! I would love to know more about your services.\nPlease get in touch.',
			form_title: 'Contact Us',
			site_name: C.siteName || 'My Website',
			site_url: C.siteUrl || 'https://example.com',
			date: new Date().toLocaleDateString(),
			time: new Date().toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' }),
			ip: '203.0.113.42',
			page_url: (C.siteUrl || 'https://example.com') + '/contact/',
			user_agent: 'Mozilla/5.0'
		};
		var sampleTable = (function () {
			var rows = [['Your Name', sample.your_name], ['Your Email', sample.your_email], ['Phone', sample.your_phone], ['Subject', sample.your_subject], ['Your Message', sample.your_message]];
			var td = 'padding:10px 12px;border-bottom:1px solid #e5e7eb;vertical-align:top;';
			return '<table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="border:1px solid #e5e7eb;border-collapse:collapse;font-size:14px;">' +
				rows.map(function (r) {
					return '<tr><td style="' + td + 'background-color:#f9fafb;width:32%;font-weight:600;color:#374151;">' + esc(r[0]) + '</td><td style="' + td + 'color:#111827;">' + esc(r[1]).replace(/\n/g, '<br>') + '</td></tr>';
				}).join('') + '</table>';
		})();

		function fill(str, html) {
			return String(str).replace(/\{([a-zA-Z0-9_\-]+)\}/g, function (m, key) {
				if (key === 'all_fields') {
					return html ? sampleTable : 'Your Name: ' + sample.your_name + ' ...';
				}
				if (!Object.prototype.hasOwnProperty.call(sample, key)) { return ''; }
				return html ? esc(sample[key]).replace(/\n/g, '<br>') : sample[key];
			});
		}

		function preview() {
			subjOut.textContent = fill(tplSubject.value, false);
			frame.srcdoc = '<!doctype html><html><head><meta charset="utf-8"><meta name="viewport" content="width=device-width"></head><body style="margin:0">' + fill(tplBody.value, true) + '</body></html>';
		}
		var t;
		function schedule() { clearTimeout(t); t = setTimeout(preview, 250); }
		tplBody.addEventListener('input', schedule);
		tplSubject.addEventListener('input', schedule);
		tplBody.addEventListener('focus', function () { lastFocus = tplBody; });
		tplSubject.addEventListener('focus', function () { lastFocus = tplSubject; });

		/* Merge-tag chips (insert at the cursor of whichever box was last used) */
		var tags = ['all_fields', 'your_name', 'your_email', 'your_phone', 'your_subject', 'your_message', 'form_title', 'site_name', 'site_url', 'date', 'time', 'ip', 'page_url'];
		$('#ccf-tpl-tags').innerHTML = tags.map(function (tg) {
			return '<button type="button" class="ccf-chip" data-ins="{' + tg + '}"><code>{' + tg + '}</code></button>';
		}).join('');
		$('#ccf-tpl-tags').addEventListener('click', function (e) {
			var b = e.target.closest('[data-ins]');
			if (!b) { return; }
			var el = lastFocus, v = b.getAttribute('data-ins');
			var s = el.selectionStart || 0, en = el.selectionEnd || 0;
			el.value = el.value.slice(0, s) + v + el.value.slice(en);
			el.focus();
			el.setSelectionRange(s + v.length, s + v.length);
			schedule();
		});

		/* Presets */
		var presetSel = $('#ccf-preset');
		(C.presets || []).forEach(function (p, i) {
			var o = document.createElement('option');
			o.value = i;
			o.textContent = p.name;
			presetSel.appendChild(o);
		});
		$('#ccf-preset-btn').addEventListener('click', function () {
			if (presetSel.value === '') { return; }
			var p = C.presets[parseInt(presetSel.value, 10)];
			if (tplBody.value.trim() && !window.confirm('Replace the current subject and body with this preset?')) { return; }
			tplSubject.value = p.subject;
			tplBody.value = p.body;
			var nm = $('#ccf-tpl-name');
			if (!nm.value.trim()) { nm.value = p.name; }
			preview();
		});

		preview();
	}

	/* ======================================================================
	 * SMTP PAGE
	 * ==================================================================== */
	var smtpForm = $('#ccf-smtp-form');
	if (smtpForm) {
		var port = $('#smtp_port');
		var defaultPorts = { none: '25', ssl: '465', tls: '587' };

		$$('input[name="encryption"]', smtpForm).forEach(function (r) {
			r.addEventListener('change', function () {
				var known = ['25', '465', '587', '2525', ''];
				if (known.indexOf(String(port.value)) > -1) { port.value = defaultPorts[r.value]; }
			});
		});

		var auth = $('#smtp_auth');
		var authFields = $('#ccf-auth-fields');
		function syncAuth() { authFields.style.display = auth.checked ? '' : 'none'; }
		auth.addEventListener('change', syncAuth);
		syncAuth();

		$('#ccf-toggle-pass').addEventListener('click', function () {
			var p = $('#smtp_pass');
			var show = p.type === 'password';
			p.type = show ? 'text' : 'password';
			this.textContent = show ? 'Hide' : 'Show';
		});

		$('#ccf-providers').addEventListener('click', function (e) {
			var b = e.target.closest('.ccf-chip');
			if (!b) { return; }
			$('#smtp_host').value = b.getAttribute('data-host');
			port.value = b.getAttribute('data-port');
			var enc = $('input[name="encryption"][value="' + b.getAttribute('data-enc') + '"]', smtpForm);
			if (enc) { enc.checked = true; }
			if (b.getAttribute('data-user')) { $('#smtp_user').value = b.getAttribute('data-user'); }
			auth.checked = true;
			syncAuth();
		});

		var diagBtn = $('#ccf-diag-btn');
		var diagOut = $('#ccf-diag-out');
		diagBtn.addEventListener('click', function () {
			diagBtn.disabled = true;
			diagBtn.textContent = 'Testing... (can take up to 30s)';
			diagOut.hidden = false;
			diagOut.textContent = 'Running...';
			var fd = new FormData();
			fd.append('action', 'ccf_diagnose');
			fd.append('nonce', C.nonce);
			fd.append('host', $('#smtp_host').value.trim());
			fetch(C.ajaxUrl, { method: 'POST', body: fd, credentials: 'same-origin' })
				.then(function (r) { return r.json(); })
				.then(function (res) {
					var d = res.data || {};
					diagOut.textContent = d.report || d.message || 'No response.';
				})
				.catch(function () { diagOut.textContent = 'Request failed or timed out.'; })
				.then(function () {
					diagBtn.disabled = false;
					diagBtn.textContent = 'Run connection diagnostics';
				});
		});

		var testBtn = $('#ccf-test-btn');
		var result = $('#ccf-test-result');
		var logWrap = $('#ccf-test-log-wrap');
		var logEl = $('#ccf-test-log');
		testBtn.addEventListener('click', function () {
			var to = $('#ccf-test-to').value.trim();
			testBtn.disabled = true;
			testBtn.textContent = 'Sending...';
			result.hidden = true;
			logWrap.hidden = true;

			var fd = new FormData();
			fd.append('action', 'ccf_test_email');
			fd.append('nonce', C.nonce);
			fd.append('to', to);

			fetch(C.ajaxUrl, { method: 'POST', body: fd, credentials: 'same-origin' })
				.then(function (r) { return r.json(); })
				.then(function (res) {
					var d = res.data || {};
					result.hidden = false;
					result.className = 'ccf-test-result ' + (res.success ? 'is-ok' : 'is-fail');
					result.textContent = d.message || (res.success ? 'Sent.' : 'Failed.');
					if (d.log) { logEl.textContent = d.log; logWrap.hidden = false; }
				})
				.catch(function () {
					result.hidden = false;
					result.className = 'ccf-test-result is-fail';
					result.textContent = 'Request failed. Check your connection and try again.';
				})
				.then(function () {
					testBtn.disabled = false;
					testBtn.textContent = 'Send test email';
				});
		});
	}
})();