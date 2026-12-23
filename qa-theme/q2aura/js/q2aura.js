/* Q2Aura theme for Question2Answer. Everything here is an extra: pages work without it. */
(function () {
	'use strict';

	var root = document.documentElement;
	var $1 = function (s, el) { return (el || document).querySelector(s); };
	var $$ = function (s, el) { return Array.prototype.slice.call((el || document).querySelectorAll(s)); };
	var calm = window.matchMedia && matchMedia('(prefers-reduced-motion:reduce)').matches;

	function save(key, value) {
		try { localStorage.setItem('q2aura-' + key, value); } catch (e) { /* private browsing */ }
	}

	/* Panels: account menu, categories, more, search */
	function panel(button, open) {
		var box = document.getElementById(button.getAttribute('data-q2-open'));
		if (box) {
			box.hidden = !open;
			button.setAttribute('aria-expanded', open ? 'true' : 'false');
		}
	}

	function closeAll(except) {
		$$('[data-q2-open]').forEach(function (b) { if (b !== except) panel(b, false); });
	}

	function seek(open) {
		var box = $1('#q2-seek');
		if (box) box.hidden = !open;
		if (open) {
			if (!box) window.scrollTo(0, 0);
			var field = $1('.qa-search-field', box || document);
			if (field) field.focus();
		}
	}

	/* List style */
	function view(v) {
		root.dataset.view = v;
		$$('[data-q2-view]').forEach(function (b) { b.setAttribute('aria-pressed', String(b.dataset.q2View === v)); });
	}
	view(root.dataset.view || 'answers');

	/* Open the answer form: Q2A keeps it closed until its own Answer button is used */
	function answer() {
		var form = $1('#anew'), button = document.getElementById('q_doanswer');
		if (!form) {
			if (button) button.click();
			return;
		}
		if (form.offsetParent === null && button && !form.qa_disabled) button.click();
		form.scrollIntoView({ behavior: calm ? 'auto' : 'smooth', block: 'center' });
		var field = $1('textarea', form);
		if (field && field.offsetParent) field.focus({ preventScroll: true });
	}

	document.addEventListener('click', function (e) {
		var on = function (s) { return e.target.closest(s); };

		var opener = on('[data-q2-open]');
		if (opener) {
			e.preventDefault();
			closeAll(opener);
			seek(false);
			panel(opener, opener.getAttribute('aria-expanded') !== 'true');
			return;
		}
		if (on('[data-q2-mode]')) {
			root.dataset.mode = root.dataset.mode === 'dark' ? 'light' : 'dark';
			save('mode', root.dataset.mode);
			return;
		}
		if (on('[data-q2-search]')) {
			var box = $1('#q2-seek');
			closeAll();
			seek(!box || box.hidden);
			return;
		}
		if (!on('.q2-pop') && !on('.q2-mega')) closeAll();
		if (!on('#q2-seek')) seek(false);
		if (!on('.qa-search')) $$('.q2-hits').forEach(function (h) { h.hidden = true; });

		var v = on('[data-q2-view]');
		if (v) {
			view(v.dataset.q2View);
			save('view', v.dataset.q2View);
			return;
		}
		if (on('[data-q2-answer]')) {
			e.preventDefault();
			answer();
		}
	});

	document.addEventListener('keydown', function (e) {
		if (e.key !== 'Escape') return;
		var open = $1('[data-q2-open][aria-expanded=true]');
		closeAll();
		if (open) open.focus();
		else if ($1('#q2-seek:not([hidden])')) {
			seek(false);
			$1('[data-q2-search]').focus();
		}
		$$('.q2-hits').forEach(function (h) { h.hidden = true; });
	});

	if (location.hash === '#answer') window.addEventListener('load', answer);

	/* Suggestions while typing, from the same place as "similar questions" on the ask page */
	$$('.qa-search').forEach(function (box) {
		var field = $1('.qa-search-field', box), hits = $1('.q2-hits', box), timer, last = '';
		if (!field || !hits) return;

		function show(html, text) {
			hits.innerHTML = html;
			$$('.qa-ask-similar-title', hits).forEach(function (t) { t.remove(); });
			$$('a', hits).forEach(function (a) { a.removeAttribute('target'); });
			if (box.dataset.ask) {
				var form = document.createElement('form'), title = document.createElement('input'), again = title.cloneNode(), button = document.createElement('button');
				form.method = 'post';
				form.action = box.dataset.ask;
				form.style.all = 'unset';
				title.type = again.type = 'hidden';
				title.name = 'title';
				title.value = text;
				again.name = 'doask1';
				again.value = '1';
				button.textContent = box.dataset.askLabel.replace('^', function () { return text; });
				form.append(title, again, button);
				hits.append(form);
			}
			hits.hidden = !hits.childNodes.length;
		}

		field.addEventListener('input', function () {
			clearTimeout(timer);
			var text = field.value.trim();
			if (text.length < 3) {
				last = '';
				hits.hidden = true;
				return;
			}
			timer = setTimeout(function () {
				last = text;
				qa_ajax_post('asktitle', { title: text }, function (lines) {
					if (last === text && lines[0] === '1') show(lines.slice(2).join('\n'), text);
				});
			}, 260);
		});
		field.addEventListener('focus', function () { if (last && hits.childNodes.length) hits.hidden = false; });
	});

	/* "Just solved": show each line once, then rest. Waits while someone is reading it. */
	$$('[data-q2-just]').forEach(function (box) {
		var lines = $$('.q2-line', box), i = 0;
		if (calm) return;
		var timer = setInterval(function () {
			if (document.hidden || box.matches(':hover') || box.contains(document.activeElement)) return;
			lines[i].hidden = true;
			lines[++i].hidden = false;
			if (i === lines.length - 1) clearInterval(timer);
		}, 4000);
	});

	/* Keep the chosen tab in view on narrow screens */
	$$('.qa-nav-sub').forEach(function (nav) {
		var on = $1('.qa-nav-sub-selected', nav);
		if (on && nav.scrollWidth > nav.clientWidth) nav.scrollLeft += on.getBoundingClientRect().left - nav.getBoundingClientRect().left - 40;
	});

	/* Choosing a best answer also changes the heading, the side list and the other answers, so reload once it is saved */
	var answers = $1('#a_list');
	if (answers && window.MutationObserver) {
		var best = function () {
			return $$('.q2-best', answers).map(function (a) { return a.id; }).join();
		};
		var before = best();
		new MutationObserver(function () {
			var now = best();
			if (now !== before) {
				before = now;
				location.reload();
			}
		}).observe(answers, { childList: true });
	}

	/* Ask page: show the question as it will appear */
	var preview = $1('.q2-preview'), form = document.forms.ask;
	if (preview && form && form.elements.title) {
		var draw = function () {
			var sample = $1('.q2-sample', preview), pill = $1('.q2-pill', preview), tags = form.elements.tags, name = '';
			$1('.qa-q-item-title', preview).textContent = form.elements.title.value.trim() || sample.dataset.empty;
			$$('select[id^=category]', form).forEach(function (s) {
				if (s.value && s.selectedIndex >= 0) name = s.options[s.selectedIndex].text;
			});
			pill.textContent = name;
			pill.hidden = !name;
			$1('.q2-sample-tags', preview).textContent = tags ? tags.value.split(/[\s,]+/).filter(Boolean).map(function (t) { return '#' + t; }).join('  ') : '';
		};
		preview.hidden = false;
		['input', 'change', 'click'].forEach(function (type) { form.addEventListener(type, function () { setTimeout(draw, 0); }); });
		window.addEventListener('load', draw);
		$$('select[id^=category]', form).slice(0, 1).forEach(function (s) { // subcategories arrive a moment after the choice
			new MutationObserver(draw).observe(s.closest('td') || s.parentNode, { childList: true, subtree: true });
		});
		draw();
	}

	/* The editor writes in its own small page, so give that page the dark colours too, and keep pictures in shape */
	function inkEditors() {
		var c = window.CKEDITOR, now = getComputedStyle(root), dark = root.dataset.mode === 'dark';
		if (!c) return;
		Object.keys(c.instances).forEach(function (key) {
			var doc = c.instances[key].document && c.instances[key].document.$, style;
			if (!doc || !doc.head) return;
			style = doc.getElementById('q2-ink');
			if (!style) {
				style = doc.createElement('style');
				style.id = 'q2-ink';
				doc.head.appendChild(style);
			}
			style.textContent = 'img{max-width:100%;object-fit:contain}img[style*=width],img[width]{height:auto!important}' + (dark ? 'html{color-scheme:dark}html,body{background:' + now.getPropertyValue('--card') + '!important;color:' + now.getPropertyValue('--ink') +
				'!important}a{color:' + now.getPropertyValue('--link') + '}' : '');
		});
	}
	function watchEditors() {
		var c = window.CKEDITOR, add = function (editor) { editor.on('contentDom', inkEditors); };
		if (!c) return;
		Object.keys(c.instances).forEach(function (key) { add(c.instances[key]); });
		c.on('instanceCreated', function (e) { add(e.editor); });
		c.on('instanceReady', inkEditors);
		inkEditors();
		new MutationObserver(inkEditors).observe(root, { attributes: true, attributeFilter: ['data-mode'] });
	}
	if (document.readyState === 'complete') watchEditors();
	else window.addEventListener('load', watchEditors);
})();
