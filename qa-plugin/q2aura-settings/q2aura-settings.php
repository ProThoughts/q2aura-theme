<?php
/*
	Q2Aura settings plugin for Question2Answer: the form under Admin > Plugins > Q2Aura settings > options.

	Author: ProThoughts, https://github.com/prothoughts
	License: GPLv2 or later
*/

if (!defined('QA_VERSION')) { // don't allow this page to be requested directly from browser
	header('Location: ../../');
	exit;
}

class q2aura_settings
{
	public function admin_form(&$qa_content)
	{
		$lib = QA_THEME_DIR . 'q2aura/q2aura-lib.php';

		if (!is_file($lib))
			return array('fields' => array(array('type' => 'static', 'value' => 'The Q2Aura theme was not found. Copy the q2aura folder into qa-theme first.')));

		require_once $lib;
		require_once QA_INCLUDE_DIR . 'db/metas.php';

		$ok = null;
		$errors = array();

		if (qa_clicked('q2aura_use')) {
			$errors = $this->save(); // keep anything else changed on the form
			qa_opt('site_theme', 'q2aura');
			qa_opt('site_theme_mobile', 'q2aura');
			$ok = 'Q2Aura is now used on computers and phones.';
		}
		if (qa_clicked('q2aura_save')) {
			$errors = $this->save();
			$ok = count($errors) ? null : 'Settings saved.';
		}

		$modes = array('auto' => 'Follow each visitor\'s device', 'light' => 'Light', 'dark' => 'Dark');
		$fonts = array('plex' => 'IBM Plex Sans', 'system' => 'The visitor\'s system font');
		$local = count(glob(QA_THEME_DIR . 'q2aura/fonts/ibm-plex-sans*.woff2') ?: array()) > 0;

		$fields = array();

		if (qa_opt('site_theme') !== 'q2aura' || qa_opt('site_theme_mobile') !== 'q2aura') {
			$fields[] = array(
				'type' => 'custom',
				'label' => 'Q2Aura is not used on every device yet',
				'html' => '<input type="submit" name="q2aura_use" value="Use Q2Aura on computers and phones" class="qa-form-tall-button">',
				'note' => 'Question2Answer has one theme setting for computers and another for phones.',
			);
		}

		$fields['brand'] = array('label' => 'Main colour', 'type' => 'custom', 'html' => $this->colours(), 'error' => isset($errors['custom']) ? $errors['custom'] : null);
		$fields['mode'] = array(
			'label' => 'Light or dark:', 'type' => 'select', 'tags' => 'name="q2aura_mode"', 'options' => $modes, 'match_by' => 'key', 'value' => q2aura_opt('mode'),
			'note' => 'Visitors can always switch for themselves from the menu.',
		);
		$fields['font'] = array(
			'label' => 'Font:', 'type' => 'select', 'tags' => 'name="q2aura_font"', 'options' => $fonts, 'match_by' => 'key', 'value' => q2aura_opt('font'),
			'note' => $local ? 'IBM Plex Sans is loaded from your own site.'
				: 'IBM Plex Sans is loaded from Google Fonts. To load it from your own site, put ibm-plex-sans-400.woff2 and ibm-plex-sans-600.woff2 in qa-theme/q2aura/fonts.',
		);
		$fields['headline'] = array(
			'label' => 'Home page headline', 'tags' => 'name="q2aura_headline" maxlength="80"', 'value' => qa_html(q2aura_opt('headline')),
			'note' => 'Leave empty for "Someone here knows the answer".',
		);
		$fields['solved'] = array('label' => 'Show recently solved questions under the headline', 'type' => 'checkbox', 'tags' => 'name="q2aura_solved"', 'value' => q2aura_opt('solved'));
		$fields['solved_days'] = array(
			'label' => 'Only questions solved in the last', 'type' => 'number', 'tags' => 'name="q2aura_solved_days"', 'value' => (int)q2aura_opt('solved_days'), 'suffix' => 'days',
			'error' => isset($errors['days']) ? $errors['days'] : null,
		);
		$fields['side'] = array('label' => 'Show "Can you help?", top users and site numbers beside question lists', 'type' => 'checkbox', 'tags' => 'name="q2aura_side"', 'value' => q2aura_opt('side'));

		if (count(q2aura_categories()))
			$fields['icons'] = array('label' => 'Category icons', 'type' => 'custom', 'html' => $this->icons(), 'note' => 'Automatic picks an icon from the words in the category name, or shows its first letter. The first four categories appear on the home page.');

		return array(
			'ok' => $ok,
			'fields' => $fields,
			'buttons' => array(array('label' => 'Save Changes', 'tags' => 'name="q2aura_save"')),
		);
	}

	/**
	 * Store the form. Returns an array of errors; valid fields are saved even if another one has an error.
	 */
	private function save()
	{
		$errors = array();
		$brand = (string)qa_post_text('q2aura_brand');
		$custom = strtolower(trim((string)qa_post_text('q2aura_custom')));
		$mode = (string)qa_post_text('q2aura_mode');
		$days = (string)qa_post_text('q2aura_solved_days');

		if (preg_match('/^#[0-9a-f]{6}$/', $custom))
			qa_opt('q2aura_custom', $custom);
		elseif ($brand === 'custom')
			$errors['custom'] = 'Please enter the colour as # and six letters or numbers, such as #2b5fa8.';

		if (!isset($errors['custom']) && ($brand === 'custom' || array_key_exists($brand, q2aura_presets())))
			qa_opt('q2aura_brand', $brand);

		if (ctype_digit($days) && $days >= 1 && $days <= 365)
			qa_opt('q2aura_solved_days', (string)(int)$days);
		else
			$errors['days'] = 'Please enter a number from 1 to 365.';

		qa_opt('q2aura_mode', in_array($mode, array('auto', 'light', 'dark')) ? $mode : 'auto');
		qa_opt('q2aura_font', qa_post_text('q2aura_font') === 'system' ? 'system' : 'plex');
		qa_opt('q2aura_headline', qa_substr(trim((string)qa_post_text('q2aura_headline')), 0, 80));
		qa_opt('q2aura_solved', qa_post_text('q2aura_solved') ? '1' : '0');
		qa_opt('q2aura_side', qa_post_text('q2aura_side') ? '1' : '0');

		$icons = $this->icon_names();
		$posted = qa_post_array('q2aura_icon');
		$saved = qa_db_read_all_assoc(qa_db_query_sub('SELECT categoryid, content FROM ^categorymetas WHERE title=$', 'q2aura_icon'), 'categoryid', 'content');
		$known = qa_db_read_all_values(qa_db_query_sub('SELECT categoryid FROM ^categories'));

		foreach ($known as $id) {
			$icon = isset($posted[$id]) ? (string)$posted[$id] : null;
			if ($icon === null || $icon === (isset($saved[$id]) ? $saved[$id] : ''))
				continue;
			if ($icon === '')
				qa_db_categorymeta_clear($id, 'q2aura_icon');
			elseif ($icon === 'letter' || in_array($icon, $icons, true))
				qa_db_categorymeta_set($id, 'q2aura_icon', $icon);
		}

		return $errors;
	}

	private function icon_names()
	{
		return array_values(array_filter(array_keys(q2aura_icon_paths()), function ($name) {
			return strpos($name, 'ui-') !== 0;
		}));
	}

	private function colours()
	{
		$now = q2aura_opt('brand');
		$html = '<div class="q2s-colours">';
		foreach (q2aura_presets() as $key => $preset) {
			$html .= '<label><input type="radio" name="q2aura_brand" value="' . $key . '"' . ($now === $key ? ' checked' : '') . '><i style="background:' . $preset[1] . '"></i>' . $preset[0] . '</label>';
		}
		$html .= '<label><input type="radio" name="q2aura_brand" value="custom"' . ($now === 'custom' ? ' checked' : '') . '><i style="background:' . qa_html(q2aura_opt('custom')) . '"></i>My own</label></div>' .
			'<div class="q2s-own"><label>My own colour: <input type="text" name="q2aura_custom" value="' . qa_html(q2aura_opt('custom')) . '" size="9" maxlength="7" class="qa-form-tall-number" style="width:auto;min-width:100px"></label> ' .
			'<input type="color" value="' . qa_html(q2aura_opt('custom')) . '" aria-label="Pick a colour"> <small>Light colours are darkened a little so white text stays easy to read.</small></div>';

		return $html . $this->style();
	}

	/**
	 * One row per category, and one shared grid of icons that opens next to the row being changed.
	 */
	private function icons()
	{
		$names = $this->icon_names();
		$html = '<div class="q2s-icons">';

		foreach ($this->ordered() as $item) {
			list($category, $depth) = $item;
			$chosen = $category['chosen'] === 'letter' || in_array($category['chosen'], $names, true) ? $category['chosen'] : '';
			$auto = $category;
			$auto['icon'] = q2aura_match_icon($category['title']);

			$html .= '<div class="q2s-row" style="margin-inline-start:' . ($depth * 24) . 'px"><button type="button" aria-expanded="false"><span class="q2s-now">' . q2aura_category_icon($category) . '</span>' .
				'<b>' . qa_html($category['title']) . '</b><small>' . ($chosen === '' ? 'Automatic' : 'Chosen') . '</small></button>' .
				'<input type="hidden" name="q2aura_icon[' . (int)$category['id'] . ']" value="' . qa_html($chosen) . '">' .
				'<template>' . q2aura_category_icon($auto) . '</template><template>' . q2aura_category_icon(array('icon' => 'letter') + $category) . '</template></div>';
		}

		$html .= '<div class="q2s-grid" hidden><button type="button" data-icon="">Automatic</button><button type="button" data-icon="letter">First letter</button>';
		foreach ($names as $name)
			$html .= '<button type="button" data-icon="' . $name . '" title="' . $name . '" aria-label="' . $name . '">' . q2aura_svg($name) . '</button>';

		return $html . '</div></div>' . $this->script();
	}

	private function ordered($parent = null, $depth = 0)
	{
		$rows = array();
		foreach (q2aura_categories() as $category) {
			if ($category['parent'] == $parent) {
				$rows[] = array($category, $depth);
				if ($depth < 6)
					$rows = array_merge($rows, $this->ordered($category['id'], $depth + 1));
			}
		}

		return $rows;
	}

	private function style()
	{
		return '<style>
.q2s-colours{display:flex;flex-wrap:wrap;gap:8px}
.q2s-colours label{display:inline-flex;align-items:center;gap:8px;min-height:44px;padding:0 14px 0 10px;border:1px solid #8886;border-radius:6px;cursor:pointer}
.q2s-colours input{margin:0!important}.q2s-colours i{width:22px;height:22px;border-radius:50%}
.q2s-own{display:flex;flex-wrap:wrap;align-items:center;gap:8px;margin-top:12px}.q2s-own input[type=color]{width:50px;height:44px;padding:2px;border:1px solid #8886;border-radius:6px;background:none}
.q2s-icons{display:grid;gap:6px;max-width:560px}
.q2s-row button{display:flex;align-items:center;gap:13px;width:100%;min-height:48px;padding:6px 14px;border:1px solid #8886;border-radius:6px;background:none;color:inherit;font:inherit;text-align:start;cursor:pointer}
.q2s-row small{margin-inline-start:auto;opacity:.75}.q2s-now{display:grid}
.q2s-icons svg,.q2s-icons .q2-letter{width:22px;height:22px;fill:none;stroke:currentColor;stroke-width:2;stroke-linecap:round;stroke-linejoin:round}
.q2s-icons .q2-letter{display:grid;place-content:center;border:2px solid;border-radius:5px;font-size:12px;font-weight:700;line-height:1}
.q2s-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(46px,1fr));gap:4px;padding:10px;border:1px solid #8886;border-radius:6px}
.q2s-grid button{display:grid;place-content:center;min-height:46px;border:0;border-radius:6px;background:none;color:inherit;font:inherit;cursor:pointer}
.q2s-grid button:not([title]){grid-column:span 3;border:1px solid #8886}
.q2s-grid button:hover,.q2s-grid button[aria-pressed=true]{background:#8883}
</style>';
	}

	private function script()
	{
		return '<script>
(function () {
	var box = document.querySelector(".q2s-icons"), grid = box.querySelector(".q2s-grid"), row = null;
	function close() { if (row) row.querySelector("button").setAttribute("aria-expanded", "false"); grid.hidden = true; row = null; }
	box.addEventListener("click", function (e) {
		var button = e.target.closest("button");
		if (!button) return;
		if (button.parentNode === grid) {
			var icon = button.getAttribute("data-icon"), t = row.querySelectorAll("template"), now = row.querySelector(".q2s-now"), opener = row.querySelector("button");
			row.querySelector("input").value = icon;
			now.innerHTML = icon === "" ? t[0].innerHTML : icon === "letter" ? t[1].innerHTML : button.innerHTML;
			row.querySelector("small").textContent = icon === "" ? "Automatic" : "Chosen";
			close();
			opener.focus();
			return;
		}
		var next = button.parentNode, same = next === row;
		close();
		if (same) return;
		row = next;
		button.setAttribute("aria-expanded", "true");
		row.after(grid);
		grid.hidden = false;
		var value = row.querySelector("input").value;
		grid.querySelectorAll("button").forEach(function (b) { b.setAttribute("aria-pressed", String(b.getAttribute("data-icon") === value)); });
	});
	var text = document.querySelector("[name=q2aura_custom]"), pick = document.querySelector(".q2s-own [type=color]"), own = document.querySelector("[name=q2aura_brand][value=custom]");
	function set(v) { own.checked = true; if (/^#[0-9a-f]{6}$/i.test(v)) own.nextElementSibling.style.background = v; }
	pick.addEventListener("input", function () { text.value = pick.value; set(pick.value); });
	text.addEventListener("input", function () { set(text.value); if (/^#[0-9a-f]{6}$/i.test(text.value)) pick.value = text.value; });
})();
</script>';
	}
}
