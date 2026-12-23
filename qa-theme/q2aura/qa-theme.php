<?php
/*
	Q2Aura theme for Question2Answer

	Every page opens with one masthead that carries its title. Lists join each question to its best answer.
	Settings live in the companion plugin, q2aura-settings; without it the theme uses its defaults.

	Author: ProThoughts, https://github.com/prothoughts
	License: GPLv2 or later
*/

if (!defined('QA_VERSION')) { // don't allow this page to be requested directly from browser
	header('Location: ../../');
	exit;
}

require_once __DIR__ . '/q2aura-lib.php';

class qa_html_theme extends qa_html_theme_base
{
	protected $theme = 'q2aura';
	protected $ranking_block_layout = true;

	protected $q2_words;
	protected $q2_answers = array(); // question id => answer shown beneath it in lists
	protected $q2_person = false; // details for the masthead of user pages

	// Navigation shown in the header itself; everything else goes under "More"
	protected $q2_primary = array('$', 'qa', 'questions', 'unanswered', 'categories', 'user');


	// ---- Setup ----

	public function initialize()
	{
		parent::initialize();

		if (!is_array($this->content)) // refreshing part of a page
			return;

		list($brand, $shift) = q2aura_accent();

		$this->content['html_tags'] = (isset($this->content['html_tags']) ? $this->content['html_tags'] : '') .
			($this->isRTL ? ' dir="rtl"' : '') . ' data-mode="' . (q2aura_opt('mode') === 'dark' ? 'dark' : 'light') . '" data-view="answers"' .
			' style="--brand:' . $brand . ';--shift:' . $shift . '"';

		// the home page has no sort links of its own
		if ($this->template === 'qa' && empty($this->content['navigation']['sub'])) {
			require_once QA_INCLUDE_DIR . 'app/q-list.php';
			$slugs = array();
			$categories = q2aura_categories();
			foreach ($this->q2_category_ids() as $id) {
				if (isset($categories[$id]))
					$slugs = explode('/', $this->q2_category_path($id));
			}
			$this->content['navigation']['sub'] = qa_qs_sub_navigation('recent', $slugs);
		}
	}

	/**
	 * A phrase from the theme's language file, as HTML. ^ (or ^1, ^2) is replaced by the HTML given.
	 */
	protected function q2_t($key, $first = '', $second = '')
	{
		if (!isset($this->q2_words)) {
			$this->q2_words = require __DIR__ . '/lang/q2aura-lang-default.php';
			$code = preg_replace('/[^A-Za-z0-9-]/', '', (string)qa_opt('site_language'));
			$file = __DIR__ . '/lang/q2aura-lang-' . $code . '.php';
			if ($code !== '' && $code !== 'default' && is_file($file))
				$this->q2_words = array_merge($this->q2_words, (array)(require $file));
		}

		return strtr(qa_html($this->q2_words[$key]), array('^1' => $first, '^2' => $second, '^' => $first));
	}

	protected function q2_number($n)
	{
		return qa_html(qa_format_number((int)$n));
	}

	protected function q2_capture($method, ...$args)
	{
		ob_start();
		$this->$method(...$args);

		return trim(ob_get_clean());
	}

	protected function q2_category_ids()
	{
		return isset($this->content['categoryids']) ? array_filter((array)$this->content['categoryids']) : array();
	}

	protected function q2_category_path($id)
	{
		$row = qa_db_read_one_value(qa_db_query_sub('SELECT backpath FROM ^categories WHERE categoryid=#', $id), true);

		return implode('/', array_reverse(explode('/', (string)$row)));
	}

	/**
	 * The category a list page is about, or null.
	 */
	protected function q2_list_category()
	{
		if (!in_array($this->template, array('qa', 'questions', 'hot', 'unanswered', 'activity')))
			return null;

		$ids = $this->q2_category_ids();
		$categories = q2aura_categories();

		return count($ids) && isset($categories[end($ids)]) ? $categories[end($ids)] : null;
	}

	protected function q2_is_home()
	{
		return $this->template === 'qa' && !count($this->q2_category_ids());
	}

	protected function q2_can_ask()
	{
		return isset($this->content['navigation']['main']['ask']['url']) ? $this->content['navigation']['main']['ask'] : null;
	}


	// ---- Head ----

	public function head_metas()
	{
		list($brand) = q2aura_accent();
		$this->output(
			'<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover"/>',
			'<meta name="theme-color" content="' . $brand . '"/>'
		);
		parent::head_metas();

		// before the stylesheet, so a visitor's own choice of light or dark never flashes
		$this->output('<script>(function(r,d){try{var m=localStorage.getItem("q2aura-mode"),v=localStorage.getItem("q2aura-view")}catch(e){}' .
			'if(!m&&d=="auto"&&matchMedia("(prefers-color-scheme:dark)").matches)m="dark";' .
			'if(m=="dark"||m=="light")r.dataset.mode=m;if(v=="titles")r.dataset.view=v})(document.documentElement,' . qa_js(q2aura_opt('mode')) . ')</script>');
	}

	public function head_css()
	{
		$this->q2_font();
		parent::head_css();
	}

	public function css_name()
	{
		return 'qa-styles.css?' . Q2AURA_VERSION;
	}

	/**
	 * IBM Plex Sans from the theme's fonts folder if the files are there, otherwise from Google Fonts.
	 */
	protected function q2_font()
	{
		if (q2aura_opt('font') !== 'plex')
			return;

		$files = array();
		foreach (array(400, 600) as $weight) {
			foreach (glob(__DIR__ . '/fonts/ibm-plex-sans*-' . $weight . '.woff2') ?: array() as $file)
				$files[] = array($weight, $file);
		}

		if (count($files)) {
			$css = '';
			foreach ($files as $file) {
				$css .= '@font-face{font-family:"IBM Plex Sans";font-weight:' . $file[0] . ';font-display:swap;src:url(' .
					$this->rooturl . 'fonts/' . rawurlencode(basename($file[1])) . ') format("woff2")}';
			}
			$this->output('<style>' . $css . '</style>');
		} else {
			$this->output(
				'<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin/>',
				'<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=IBM+Plex+Sans:wght@400;600&amp;display=swap"/>'
			);
		}
	}

	public function head_script()
	{
		parent::head_script();
		$this->output('<script src="' . $this->rooturl . 'js/q2aura.js?' . Q2AURA_VERSION . '" defer></script>');
	}


	// ---- Page layout ----

	public function body_content()
	{
		$this->output('<a class="q2-skip" href="#q2-main">' . $this->q2_t('skip') . '</a>');
		$this->body_prefix();
		$this->notices();
		$this->widgets('full', 'top');
		$this->header();

		$extratags = isset($this->content['wrapper_tags']) ? $this->content['wrapper_tags'] : '';
		$this->output('<div class="qa-body-wrapper"' . $extratags . '>', '');

		$this->q2_mast();

		$narrow = in_array($this->template, array('login', 'register', 'forgot', 'reset', 'confirm', 'feedback', 'message', 'unsubscribe'));
		$rail = $narrow || $this->template === 'admin' ? '' : $this->q2_capture('sidepanel');

		$this->output('<div class="q2-wrap q2-page' . ($narrow ? ' q2-narrow' : '') . '" id="q2-main" tabindex="-1">');
		$this->widgets('full', 'high');
		$this->output('<div class="q2-cols' . ($rail === '' ? ' q2-single' : '') . '">');
		$this->main();
		if ($rail !== '')
			$this->output_raw($rail);
		$this->output('</div>');
		$this->widgets('full', 'low');
		if (!$narrow)
			$this->q2_stuck();
		$this->output('</div>');

		$this->output('</div> <!-- END body-wrapper -->');

		$this->footer();
		$this->q2_tabbar();
		$this->body_suffix();
	}

	public function main()
	{
		$content = $this->content;
		$hidden = !empty($content['hidden']) ? ' qa-main-hidden' : '';

		$this->output('<div class="qa-main' . $hidden . '">');
		$this->widgets('main', 'top');
		$this->q2_main_head();
		$this->page_title_error();
		$this->widgets('main', 'high');
		$this->main_parts($content);
		$this->widgets('main', 'low');
		$this->page_links();
		$this->suggest_next();
		$this->widgets('main', 'bottom');
		$this->output('</div> <!-- END qa-main -->', '');
	}

	/**
	 * The title is in the masthead, so only messages are left here.
	 */
	public function page_title_error()
	{
		if (isset($this->content['success']))
			$this->success($this->content['success']);
		if (isset($this->content['error']))
			$this->error($this->content['error']);
	}

	/**
	 * Tabs for the page, and the switch between answers and titles on question lists.
	 */
	protected function q2_main_head()
	{
		$tabs = !empty($this->content['navigation']['sub']);
		$list = !empty($this->content['q_list']['qs']) && $this->template !== 'admin';

		if (!$tabs && !$list)
			return;

		$this->output('<div class="q2-head">');
		if ($tabs)
			$this->nav('sub');
		if ($list) {
			$this->output('<div class="q2-view" role="group" aria-label="' . $this->q2_t('feed_view') . '">');
			foreach (array('answers' => array('show_answers', 'ui-full'), 'titles' => array('titles_only', 'ui-lines')) as $view => $item) {
				$label = $this->q2_t($item[0]);
				$this->output('<button type="button" data-q2-view="' . $view . '" aria-label="' . $label . '" title="' . $label . '">' . q2aura_svg($item[1]) . '</button>');
			}
			$this->output('</div>');
		}
		$this->output('</div>');
	}

	/**
	 * Q2A puts the answer form above the answers; here it is the last step of the thread.
	 */
	public function main_parts($content)
	{
		if ($this->template === 'question' && isset($content['a_form'], $content['a_list'])) {
			$form = $content['a_form'];
			unset($content['a_form']);
			$parts = array();
			foreach ($content as $key => $part) {
				$parts[$key] = $part;
				if ($key === 'a_list')
					$parts['a_form'] = $form;
			}
			$content = $parts;
		}

		parent::main_parts($content);
	}

	public function main_part($key, $part)
	{
		if ($this->template === 'categories' && $key === 'nav_list' && count(q2aura_categories()))
			$this->q2_all_categories();
		else
			parent::main_part($key, $part);
	}


	// ---- Header ----

	public function header()
	{
		$this->output('<header class="qa-header">', '<div class="q2-wrap q2-bar">');

		$this->logo();
		$this->nav('main');
		$this->q2_tools();

		$this->output('</div>');

		if (!$this->q2_is_home()) {
			$this->output('<div class="q2-seek" id="q2-seek" hidden>', '<div class="q2-wrap">');
			$this->search();
			$this->output('</div>', '</div>');
		}

		$this->output('</header> <!-- END qa-header -->', '');
	}

	public function logo()
	{
		$logo = $this->content['logo'];

		if (!qa_opt('logo_show')) {
			$mark = '<svg class="q2-mark" viewBox="0 0 40 40" aria-hidden="true"><path d="M20 3a17 17 0 1 1-8.5 31.700L3 37l2.300-8.500A17 17 0 0 1 20 3z" fill="#fff"></path>' .
				'<path d="M12.500 20.500l5.200 5.200L28 15" fill="none" stroke="var(--brand)" stroke-width="4.500" stroke-linecap="round" stroke-linejoin="round"></path></svg>';
			$logo = preg_replace('/^(<a [^>]*>)(.*)(<\/a>)$/s', '$1' . $mark . '<span>$2</span>$3', $logo);
		}

		$this->output('<div class="qa-logo">', $logo, '</div>');
	}

	/**
	 * Main navigation: a few links in view, the categories in a panel, the rest under "More".
	 */
	public function nav($navtype, $level = null)
	{
		if ($navtype !== 'main') {
			parent::nav($navtype, $level);
			return;
		}

		$links = isset($this->content['navigation']['main']) ? $this->content['navigation']['main'] : array();
		unset($links['ask'], $links['admin']);
		$more = array_diff_key($links, array_flip($this->q2_primary));

		$this->output('<nav class="qa-nav-main" aria-label="' . $this->q2_t('main_menu') . '">', '<ul class="qa-nav-main-list">');
		$this->set_context('nav_type', 'main');

		foreach (array_intersect_key($links, array_flip($this->q2_primary)) as $key => $link) {
			if ($key === 'categories' && count(q2aura_categories()))
				$this->q2_mega($link);
			else
				$this->nav_item($key, $link, 'nav-main');
		}

		if (count($more)) {
			$open = count(array_filter(array_column($more, 'selected')));
			$this->output('<li class="qa-nav-main-item q2-has-pop">',
				'<button type="button" class="qa-nav-main-link' . ($open ? ' qa-nav-main-selected' : '') . '" data-q2-open="q2-more" aria-expanded="false" aria-controls="q2-more">' .
				$this->q2_t('more') . q2aura_svg('ui-down') . '</button>',
				'<div class="q2-pop" id="q2-more" hidden>');
			$this->nav_list($more, 'nav-more');
			$this->output('</div>', '</li>');
		}

		$this->clear_context('nav_type');
		$this->output('</ul>', '</nav>');
	}

	protected function q2_mega($link)
	{
		$this->output('<li class="qa-nav-main-item qa-nav-main-categories">',
			'<a href="' . $link['url'] . '" class="qa-nav-main-link' . (!empty($link['selected']) || $this->q2_list_category() ? ' qa-nav-main-selected' : '') .
			'" data-q2-open="q2-mega" role="button" aria-expanded="false" aria-controls="q2-mega">' . $link['label'] . q2aura_svg('ui-down') . '</a>',
			'<div class="q2-mega" id="q2-mega" hidden>', '<div class="q2-wrap">', '<ul>');

		$n = 0;
		foreach (q2aura_categories() as $category) {
			if (!$category['parent'] && $n++ < 24) {
				$this->output('<li><a href="' . $category['url'] . '">' . q2aura_category_icon($category) . '<span>' . qa_html($category['title']) . '</span><small>' .
					$this->q2_number($category['count']) . '</small></a></li>');
			}
		}

		$this->output('</ul>', '<a class="q2-link" href="' . $link['url'] . '">' . $this->q2_t('all_categories') . '</a>', '</div>', '</div>', '</li>');
	}

	/**
	 * Right side of the header: search, updates, ask, account.
	 */
	protected function q2_tools()
	{
		$user = $this->content['navigation']['user'];
		$logged = qa_is_logged_in();
		$ask = $this->q2_can_ask();
		$search = qa_lang_html('main/search_button');

		$this->output('<div class="q2-tools">');
		$this->output('<button type="button" class="q2-round" data-q2-search aria-label="' . $search . '" title="' . $search . '">' . q2aura_svg('ui-search') . '</button>');

		if (isset($user['updates']))
			$this->output('<a class="q2-round" href="' . $user['updates']['url'] . '" aria-label="' . $user['updates']['label'] . '" title="' . $user['updates']['label'] . '">' . q2aura_svg('ui-bell') . '</a>');

		if (isset($user['login']['url']))
			$this->output('<a class="q2-login" href="' . $user['login']['url'] . '">' . $user['login']['label'] . '</a>');

		if ($ask)
			$this->output('<a class="q2-btn q2-btn-light" href="' . $ask['url'] . '">' . $this->q2_t('ask_a_question') . '</a>');

		$label = $this->q2_t($logged ? 'your_account' : 'menu');
		$this->output('<div class="q2-has-pop">',
			'<button type="button" class="q2-round" data-q2-open="q2-menu" aria-expanded="false" aria-controls="q2-menu" aria-label="' . $label . '" title="' . $label . '">' .
			($logged ? $this->q2_face($this->q2_me(), 40, false) : q2aura_svg('ui-menu')) . '</button>',
			'<div class="q2-pop q2-menu" id="q2-menu" hidden>');

		// on small screens the main links live here too
		$links = isset($this->content['navigation']['main']) ? $this->content['navigation']['main'] : array();
		$admin = isset($links['admin']) ? array('admin' => $links['admin']) : array();
		unset($links['ask'], $links['admin']);
		$this->output('<div class="q2-small">');
		$this->nav_list($links, 'nav-more');
		$this->output('</div>');

		$this->nav_user_search_menu($admin);

		$this->output('<button type="button" data-q2-mode>' . q2aura_svg('ui-moon') . $this->q2_t('light_dark') . '</button>');
		$this->output('</div>', '</div>', '</div>');
	}

	/**
	 * Account links, with the profile first. Goes through nav('user') so plugins can still change it.
	 */
	protected function nav_user_search_menu($admin)
	{
		$first = array();
		if (qa_is_logged_in() && !QA_FINAL_EXTERNAL_USERS)
			$first['profile'] = array('url' => qa_path_html('user/' . qa_get_logged_in_handle()), 'label' => $this->q2_t('my_profile'));

		$this->content['navigation']['user'] = $first + $admin + $this->content['navigation']['user'];
		$this->nav('user');
	}

	public function logged_in()
	{
		if (!qa_is_logged_in())
			return;

		parent::logged_in();
		$points = (int)qa_get_logged_in_points();
		$this->output('<div class="q2-points">' . ($points == 1 ? qa_lang_html_sub('main/1_point', '1', '1') : qa_lang_html_sub('main/x_points', $this->q2_number($points))) . '</div>');
	}

	public function search()
	{
		$ask = $this->q2_can_ask();
		$this->output('<div class="qa-search"' . ($ask ? ' data-ask="' . $ask['url'] . '" data-ask-label="' . $this->q2_t('ask_this', '^') . '"' : '') . '>');
		$this->output('<form ' . $this->content['search']['form_tags'] . ' role="search">', isset($this->content['search']['form_extra']) ? $this->content['search']['form_extra'] : '');
		$this->search_field($this->content['search']);
		$this->search_button($this->content['search']);
		$this->output('</form>', '<div class="q2-hits" hidden></div>', '</div>');
	}

	public function search_field($search)
	{
		$hint = $this->q2_t('search_hint');
		$this->output('<input type="search" ' . $search['field_tags'] . ' value="' . (isset($search['value']) ? $search['value'] : '') .
			'" class="qa-search-field" placeholder="' . $hint . '" aria-label="' . $hint . '" autocomplete="off"/>');
	}

	public function search_button($search)
	{
		$this->output('<button type="submit" class="qa-search-button q2-btn" aria-label="' . $search['button_label'] . '">' . q2aura_svg('ui-search') . '<span>' . $search['button_label'] . '</span></button>');
	}


	// ---- Masthead: one per page, carries the title ----

	protected function q2_mast()
	{
		$category = $this->q2_list_category();

		$this->output('<div class="q2-mast">');

		if ($this->q2_is_home())
			$this->q2_mast_home();
		elseif ($category)
			$this->q2_mast_category($category);
		elseif ($this->template === 'question' && isset($this->content['q_view']))
			$this->q2_mast_question($this->content['q_view']);
		elseif (preg_match('/^user(-|$)/', $this->template) && $this->q2_load_person())
			$this->q2_mast_person();
		else
			$this->q2_mast_plain();

		$this->output('</div>', '');
	}

	protected function q2_mast_open($class = '')
	{
		$this->output('<div class="q2-wrap q2-cap' . ($class === '' ? '' : ' ' . $class) . '">');
	}

	protected function q2_heading($html = null)
	{
		$this->output('<div class="qa-main-heading">', '<h1 dir="auto">');
		if (isset($html))
			$this->output($html);
		else
			$this->title();
		$this->output('</h1>', '</div>');
	}

	/**
	 * The follow (favorite) button, in the form it needs.
	 */
	protected function q2_follow()
	{
		if (!isset($this->content['favorite']))
			return;

		$favorite = $this->content['favorite'];
		$this->output('<form ' . $favorite['form_tags'] . '>');
		$this->favorite();
		$this->form_hidden_elements(isset($favorite['form_hidden']) ? $favorite['form_hidden'] : null);
		$this->output('</form>');
	}

	protected function q2_mast_home()
	{
		$headline = trim(q2aura_opt('headline'));
		$solved = q2aura_opt('solved') ? q2aura_just_solved() : array();
		$count = (int)qa_opt('cache_qcount');

		$this->output('<div class="q2-wrap q2-hero">', '<div>', '<h1>' . ($headline === '' ? $this->q2_t('headline') : qa_html($headline)) . '</h1>');

		if (count($solved)) {
			$this->output('<div class="q2-just"' . (count($solved) > 1 ? ' data-q2-just' : '') . '>');
			foreach ($solved as $n => $item) {
				$this->output('<a class="q2-line" href="' . qa_q_path_html($item['q'], $item['title'], false, 'A', $item['a']) . '"' . ($n ? ' hidden' : '') . '>' . q2aura_svg('ui-check') .
					'<span>' . $this->q2_t('solved_line', '<b>' . qa_html($item['handle']) . '</b>', '<u>' . qa_html(qa_block_words_replace($item['title'], qa_get_block_words_preg())) . '</u>') . '</span></a>');
			}
			$this->output('</div>');
		} elseif ($count)
			$this->output('<p>' . ($count == 1 ? qa_lang_html_sub('main/1_question', '1', '1') : qa_lang_html_sub('main/x_questions', $this->q2_number($count))) . '</p>');

		$this->output('</div>', '<div>');
		$this->search();

		if (qa_using_tags()) {
			$tags = array_keys(qa_db_single_select(qa_db_popular_tags_selectspec(0, 3)));
			if (count($tags)) {
				$html = '';
				foreach ($tags as $tag)
					$html .= ' <a href="' . qa_path_html('search', array('q' => $tag)) . '">' . qa_html($tag) . '</a>';
				$this->output('<div class="q2-quick">' . $this->q2_t('try') . $html . '</div>');
			}
		}

		$this->output('</div>', '</div>');
		$this->q2_strip();
	}

	/**
	 * Top categories along the bottom of the home masthead.
	 */
	protected function q2_strip()
	{
		$top = array();
		foreach (q2aura_categories() as $category) {
			if (!$category['parent'])
				$top[] = $category;
		}

		$total = count($top);
		if (!$total)
			return;

		$shown = $total > 5 ? array_slice($top, 0, 4) : $top;
		$this->output('<nav class="q2-wrap q2-strip" aria-label="' . qa_lang_html('main/nav_categories') . '" style="--n:' . min(5, $total) . '">');
		foreach ($shown as $category)
			$this->q2_block($category);
		if ($total > 5) {
			$this->output('<a class="q2-block" href="' . qa_path_html('categories') . '">' . q2aura_svg('ui-grid') . '<b>' . $this->q2_t('all_categories') . '</b><span>' .
				$this->q2_t('x_to_explore', $total) . '</span></a>');
		}
		$this->output('</nav>');
	}

	protected function q2_block($category)
	{
		$count = $category['count'] == 1 ? qa_lang_html_sub('main/1_question', '1', '1') : qa_lang_html_sub('main/x_questions', $this->q2_number($category['count']));
		$this->output('<a class="q2-block" href="' . $category['url'] . '">' . q2aura_category_icon($category) . '<b>' . qa_html($category['title']) . '</b><span>' . $count . '</span></a>');
	}

	protected function q2_mast_category($category)
	{
		$categories = q2aura_categories();
		$parent = $category['parent'] && isset($categories[$category['parent']]) ? $categories[$category['parent']] : null;

		$this->q2_mast_open();
		$this->output(q2aura_category_icon($category));
		$this->output('<div class="q2-crumbs">', '<a class="q2-crumb" href="' . ($parent ? $parent['url'] : qa_path_html('categories')) . '">' .
			($parent ? q2aura_category_icon($parent) . qa_html($parent['title']) : q2aura_svg('ui-grid') . $this->q2_t('all_categories')) . '</a>');
		$this->q2_follow();
		$this->output('</div>');
		$this->q2_heading(in_array($this->template, array('qa', 'questions')) ? qa_html($category['title']) : null);
		$this->output('<div class="q2-sum">');
		$this->output('<span>' . ($category['count'] == 1 ? qa_lang_html_sub('main/1_question', '1', '1') : qa_lang_html_sub('main/x_questions', $this->q2_number($category['count']))) . '</span>');
		if ($category['about'] !== '')
			$this->output('<span>' . qa_html($category['about']) . '</span>');
		$this->output('</div>', '</div>');
	}

	protected function q2_mast_question($q_view)
	{
		$raw = isset($q_view['raw']) ? $q_view['raw'] : array();
		$categories = q2aura_categories();
		$category = isset($raw['categoryid'], $categories[$raw['categoryid']]) ? $categories[$raw['categoryid']] : null;

		$this->q2_mast_open();
		if ($category)
			$this->output(q2aura_category_icon($category));
		$this->output('<div class="q2-crumbs">');
		if ($category)
			$this->output('<a class="q2-crumb" href="' . $category['url'] . '">' . q2aura_category_icon($category) . qa_html($category['title']) . '</a>');
		$this->q2_follow();
		$this->output('</div>');
		$this->q2_heading();

		$this->output('<div class="q2-sum">');
		if (isset($raw['selchildid']))
			$this->output('<span class="q2-solved">' . q2aura_svg('ui-check') . $this->q2_t('solved') . '</span>');
		if (!empty($q_view['closed']['state']))
			$this->output('<span class="q2-chip">' . $q_view['closed']['state'] . '</span>');
		if (isset($raw['acount']))
			$this->output('<span>' . ($raw['acount'] == 1 ? qa_lang_html_sub('main/1_answer', '1', '1') : qa_lang_html_sub('main/x_answers', $this->q2_number($raw['acount']))) . '</span>');
		if (isset($raw['views']) && qa_opt('do_count_q_views'))
			$this->output('<span>' . ($raw['views'] == 1 ? qa_lang_html_sub('main/1_view', '1', '1') : qa_lang_html_sub('main/x_views', $this->q2_number($raw['views']))) . '</span>');
		foreach ($this->q2_answers_on_page() as $a_item) {
			if (!empty($a_item['selected']))
				$this->output('<a class="q2-jump" href="#a' . (int)$a_item['raw']['postid'] . '">' . $this->q2_t('go_to_best') . q2aura_svg('ui-down') . '</a>');
		}
		$this->output('</div>', '</div>');
	}

	protected function q2_mast_plain()
	{
		$ask = $this->template === 'ask';

		$this->q2_mast_open('q2-cap-plain');
		if ($ask && (!isset($this->content['title']) || $this->content['title'] === qa_lang_html('question/ask_title'))) {
			$this->q2_heading($this->q2_t('ask_title'));
			$this->output('<div class="q2-sum"><span>' . $this->q2_t('ask_sub') . '</span></div>');
		} elseif (isset($this->content['title']))
			$this->q2_heading();
		else // error pages have no title
			$this->q2_heading($this->content['site_title']);

		if ($this->template === 'categories') {
			$this->output('<div class="q2-sum"><span>' . $this->q2_t('categories_summary', count(q2aura_categories()), $this->q2_number(qa_opt('cache_qcount'))) . '</span></div>');
		} elseif (isset($this->content['favorite'])) {
			$this->output('<div class="q2-sum">');
			$this->q2_follow();
			$this->output('</div>');
		}
		$this->output('</div>');
	}

	/**
	 * Account, points and rank of the person a user page is about.
	 */
	protected function q2_load_person()
	{
		if (QA_FINAL_EXTERNAL_USERS || !strlen((string)qa_request_part(1)))
			return false;

		$handle = qa_request_part(1);
		list($account, $points, $rank) = qa_db_select_with_pending(
			qa_db_user_account_selectspec($handle, false), qa_db_user_points_selectspec($handle), qa_db_user_rank_selectspec($handle)
		);

		if (!is_array($account) || !isset($account['userid']))
			return false;

		$this->q2_person = array('account' => $account, 'points' => is_array($points) ? $points : array(), 'rank' => (int)$rank);

		return true;
	}

	protected function q2_mast_person()
	{
		$account = $this->q2_person['account'];
		$points = $this->q2_person['points'];

		$this->q2_mast_open('q2-person');
		$this->output($this->q2_face($account, 104, false), '<div>');
		$this->q2_heading(qa_html($account['handle']));
		$this->output('<div class="q2-sum">', '<span>' . qa_html(qa_user_level_string($account['level'])) . '</span>',
			'<span>' . $this->q2_t('member_for', qa_html(qa_time_to_string(max(1, qa_opt('db_time') - $account['created'])))) . '</span>');
		$this->q2_follow();
		$this->output('</div>', '</div>');

		if (qa_opt('allow_private_messages') && qa_is_logged_in() && qa_get_logged_in_userid() != $account['userid'] && !($account['flags'] & QA_USER_FLAGS_NO_MESSAGES))
			$this->output('<a class="q2-btn q2-btn-light" href="' . qa_path_html('message/' . $account['handle']) . '">' . $this->q2_t('send_message') . '</a>');

		$this->output('</div>');

		$stats = array(
			array($this->q2_number(isset($points['points']) ? $points['points'] : 0), 'points'),
			array($this->q2_person['rank'] ? '#' . $this->q2_number($this->q2_person['rank']) : '–', 'ranked'),
			array($this->q2_number(isset($points['aposts']) ? $points['aposts'] : 0), 'answers'),
			array($this->q2_number(isset($points['aselecteds']) ? $points['aselecteds'] : 0), 'best_answers'),
		);
		$this->output('<div class="q2-wrap q2-four">');
		foreach ($stats as $stat)
			$this->output('<div><b>' . $stat[0] . '</b><span>' . $this->q2_t($stat[1]) . '</span></div>');
		$this->output('</div>');
	}

	/**
	 * "Closed" is shown as a label under the title, not inside it.
	 */
	public function title()
	{
		$q_view = isset($this->content['q_view']) ? $this->content['q_view'] : null;
		$url = isset($q_view['url']) ? $q_view['url'] : false;

		if (isset($this->content['title']))
			$this->output($url ? '<a href="' . $url . '">' : '', $this->content['title'], $url ? '</a>' : '');
	}

	public function favorite_button($tags, $class)
	{
		if (isset($tags))
			$this->output('<button type="submit" ' . $tags . ' value="1" class="' . $class . '-button">' . q2aura_svg('ui-star') . '<span>' . $this->q2_t($class === 'qa-favorite' ? 'favorite' : 'unfavorite') . '</span></button>');
	}


	// ---- People ----

	protected function q2_me()
	{
		$user = qa_get_logged_in_user_cache();
		if (QA_FINAL_EXTERNAL_USERS || !is_array($user))
			return array('handle' => qa_get_logged_in_handle());

		return $user;
	}

	/**
	 * Avatar at a given size: the person's picture, or a circle with their initial. $prefix 'o' reads the
	 * other person in activity lists.
	 */
	protected function q2_face($raw, $size, $link = true, $prefix = '', $name = null)
	{
		$get = function ($key) use ($raw, $prefix) {
			return isset($raw[$prefix . $key]) ? $raw[$prefix . $key] : null;
		};
		$handle = $get('handle');
		$html = null;

		if (QA_FINAL_EXTERNAL_USERS) {
			if ($get('userid') !== null)
				$html = qa_get_external_avatar_html($get('userid'), $size * 2, false);
		} elseif (strlen((string)$handle))
			$html = qa_get_user_avatar_html($get('flags'), $get('email'), $handle, $get('avatarblobid'), $get('avatarwidth'), $get('avatarheight'), $size * 2);

		$inner = '';
		if (strlen((string)$html) && preg_match('/<img[^>]*>/', $html, $match))
			$inner = str_replace('<img', '<img loading="lazy"', $match[0]);

		return $this->q2_circle($inner, strlen((string)$handle) ? $handle : $name, $size, $link && strlen((string)$handle) && !QA_FINAL_EXTERNAL_USERS ? qa_path_html('user/' . $handle) : null);
	}

	protected function q2_circle($image, $name, $size, $url = null)
	{
		$name = trim((string)$name);
		if ($image === '')
			$image = $name === '' ? q2aura_svg('ui-user') : qa_html(q2aura_initial($name));

		$tag = $url === null ? 'span' : 'a';

		return '<' . $tag . ' class="q2-av" style="--s:' . $size . 'px;--h:' . (crc32($name) % 360) . '"' . ($url === null ? '' : ' href="' . $url . '" tabindex="-1"') . ' aria-hidden="true">' . $image . '</' . $tag . '>';
	}

	public function avatar($item, $class, $prefix = null)
	{
		if (isset($item['raw']) || isset($item['avatar'])) {
			$raw = isset($item['raw']) && is_array($item['raw']) ? $item['raw'] : array();
			if (isset($raw['fromhandle'])) {
				foreach (array('handle', 'flags', 'email', 'avatarblobid', 'avatarwidth', 'avatarheight') as $key)
					$raw[$key] = isset($raw['from' . $key]) ? $raw['from' . $key] : null;
			}
			$name = isset($item['who']['data']) ? strip_tags($item['who']['data']) : (isset($item['label']) ? strip_tags($item['label']) : '');
			if (isset($raw['handle']) || !isset($item['avatar']))
				$html = $this->q2_face($raw, 40, true, '', $name);
			else
				$html = $this->q2_circle($item['avatar'], $name, 40);
			$this->output('<span class="' . $class . '-avatar">', $html, '</span>');
		}
	}

	/**
	 * On question pages put the person first: "elena, asked 2 hours ago".
	 */
	public function post_meta($post, $class, $prefix = null, $separator = '<br/>')
	{
		if (in_array($class, array('qa-q-view', 'qa-a-item', 'qa-c-item', 'qa-message'))) {
			$post['meta_order'] = '^who^what^when';
			foreach (array('who', 'who_2') as $key) {
				if (isset($post[$key]['prefix']))
					$post[$key]['prefix'] = '';
			}
		}

		parent::post_meta($post, $class, $prefix, $separator);
	}


	// ---- Question lists: asker and answerer joined by a thread ----

	public function q_list($q_list)
	{
		if (!empty($q_list['qs']) && $this->template !== 'admin') {
			$selected = array();
			foreach ($q_list['qs'] as $q_item) {
				$raw = isset($q_item['raw']) ? $q_item['raw'] : array();
				if (isset($raw['postid']) && !empty($raw['acount']))
					$selected[$raw['postid']] = isset($raw['selchildid']) ? $raw['selchildid'] : null;
			}
			$this->q2_answers = q2aura_answers_for($selected);
		}

		parent::q_list($q_list);
	}

	public function q_list_item($q_item)
	{
		$raw = isset($q_item['raw']) ? $q_item['raw'] : array();
		$plain = $this->template === 'admin' || !empty($q_item['form']) || !isset($raw['acount']);

		if ($plain) {
			$this->q2_plain_item($q_item, $raw);
			return;
		}

		$answer = isset($this->q2_answers[$raw['postid']]) ? $this->q2_answers[$raw['postid']] : null;
		$state = !$answer ? 'q2-empty' : ($answer['best'] ? 'q2-is-solved' : 'q2-open');
		$closed = !empty($q_item['closed']);

		$this->output('<div class="qa-q-list-item ' . $state . rtrim(' ' . (isset($q_item['classes']) ? $q_item['classes'] : '')) . '" ' . (isset($q_item['tags']) ? $q_item['tags'] : '') . '>');

		$name = isset($q_item['who']['data']) && !isset($raw['opostid']) ? strip_tags($q_item['who']['data']) : null;
		$this->output('<div class="q2-who1">' . $this->q2_face($raw, 42, true, '', $name) . '</div>');

		$this->output('<div class="q2-asked">');
		$this->q2_item_meta($q_item, $raw);
		$this->q_item_title($q_item);
		$this->q_item_content($q_item);
		$this->output('</div>');

		if ($answer) {
			$who = strlen((string)$answer['handle']) ? $answer['handle'] : (strlen((string)$answer['name']) ? $answer['name'] : qa_lang('main/anonymous'));
			$this->output('<div class="q2-who2">' . $this->q2_face($answer, 42, true, '', $who) . ($answer['best'] ? '<span class="q2-tick">' . q2aura_svg('ui-check') . '</span>' : '') . '</div>');
		} else
			$this->output('<div class="q2-who2"><span class="q2-gap" aria-hidden="true">?</span></div>');

		$this->output('<div class="q2-replied">');
		if ($answer) {
			$this->output('<a class="q2-peek" href="' . qa_q_path_html($raw['postid'], $raw['title'], false, 'A', $answer['postid']) . '">',
				'<strong>' . qa_html($who) . ' <span class="q2-lab">' . $this->q2_t($answer['best'] ? 'best_answer' : 'top_answer') . '</span></strong>',
				'<span class="q2-text" dir="auto">' . ($answer['text'] === '' && stripos($answer['content'], '<img') !== false ? $this->q2_t('picture') : qa_html($answer['text'])) . '</span>', '</a>');
		} elseif ($closed)
			$this->output('<div class="q2-peek"><span class="q2-text">' . $q_item['closed']['state'] . '</span></div>');
		else {
			$this->output('<a class="q2-peek" href="' . $q_item['url'] . '#answer">', '<span class="q2-text">' . $this->q2_t('no_answer_yet') . '</span>',
				'<span class="q2-btn">' . $this->q2_t('answer_this') . '</span>', '</a>');
		}
		$this->q2_item_foot($q_item, $raw);
		$this->output('</div>');

		$this->output('</div> <!-- END qa-q-list-item -->', '');
	}

	/**
	 * Who asked and when, then any later activity, with the category at the end.
	 */
	protected function q2_item_meta($q_item, $raw)
	{
		$class = 'qa-q-item';
		$this->output('<div class="q2-meta">');

		if (isset($raw['opostid'])) { // the item is about an answer, comment or edit, so name the asker too
			if (strlen((string)(isset($raw['handle']) ? $raw['handle'] : '')))
				$this->output('<b><a href="' . qa_path_html('user/' . $raw['handle']) . '">' . qa_html($raw['handle']) . '</a></b>');
			$this->output('<span class="q2-act">');
			$this->post_meta_what($q_item, $class);
			$this->post_meta_when($q_item, $class);
			$this->post_meta_who($q_item, $class);
			$this->output('</span>');
		} else {
			if (isset($q_item['who'])) {
				$q_item['who']['prefix'] = '';
				$this->post_meta_who($q_item, $class);
			}
			$this->post_meta_when($q_item, $class);
		}
		$this->post_meta_flags($q_item, $class);

		if (!empty($q_item['closed']['state']))
			$this->output('<span class="q2-chip">' . $q_item['closed']['state'] . '</span>');

		$categories = q2aura_categories();
		if (isset($raw['categoryid'], $categories[$raw['categoryid']])) {
			$category = $categories[$raw['categoryid']];
			$this->output('<a class="q2-pill" href="' . $category['url'] . '">' . q2aura_category_icon($category) . qa_html($category['title']) . '</a>');
		}

		$this->output('</div>');
	}

	protected function q2_item_foot($q_item, $raw)
	{
		$this->output('<div class="q2-foot">');
		$this->voting($q_item);
		$this->output('<a class="q2-count" href="' . $q_item['url'] . '">');
		$this->a_count($q_item);
		$this->output('</a>');
		$this->view_count($q_item);
		$this->post_tags($q_item, 'qa-q-item');
		$this->output('</div>');
	}

	/**
	 * Lists for moderators: the post itself with its buttons.
	 */
	protected function q2_plain_item($q_item, $raw)
	{
		$other = isset($raw['opostid']) && isset($raw['ohandle']);
		$this->output('<div class="qa-q-list-item q2-plain' . rtrim(' ' . (isset($q_item['classes']) ? $q_item['classes'] : '')) . '" ' . (isset($q_item['tags']) ? $q_item['tags'] : '') . '>');
		$this->output('<div class="q2-who1">' . $this->q2_face($raw, 42, true, $other ? 'o' : '', isset($q_item['who']['data']) ? strip_tags($q_item['who']['data']) : null) . '</div>');
		$this->output('<div class="qa-q-item-main">');
		$this->post_meta($q_item, 'qa-q-item');
		$this->q_item_title($q_item);
		$this->q_item_content($q_item);
		$this->q2_item_foot($q_item, $raw);
		$this->q_item_buttons($q_item);
		$this->output('</div>', '</div> <!-- END qa-q-list-item -->', '');
	}

	public function q_item_title($q_item)
	{
		$this->output('<h2 class="qa-q-item-title" dir="auto"><a href="' . $q_item['url'] . '">' . $q_item['title'] . '</a></h2>');
	}


	// ---- Voting: buttons instead of inputs, so they can hold icons. Also used when a vote is refreshed. ----

	public function post_hover_button($post, $element, $value, $class)
	{
		if (isset($post[$element]))
			$this->output('<button type="submit" ' . $post[$element] . ' value="1" class="' . $class . '-button">' . $this->q2_button_face($element) . '</button>');
	}

	public function post_disabled_button($post, $element, $value, $class)
	{
		if (isset($post[$element]))
			$this->output('<button type="submit" ' . $post[$element] . ' value="1" class="' . $class . '-disabled" disabled="disabled">' . $this->q2_button_face($element) . '</button>');
	}

	protected function q2_button_face($element)
	{
		switch ($element) {
			case 'vote_up_tags':
				return q2aura_svg('ui-up');
			case 'vote_down_tags':
				return q2aura_svg('ui-down');
			case 'select_tags':
				return q2aura_svg('ui-check') . '<span>' . $this->q2_t('choose_best') . '</span>';
			case 'unselect_tags':
				return '<span>' . $this->q2_t('remove_best') . '</span>';
		}

		return '';
	}


	// ---- Question page: a thread of steps ----

	protected function q2_answers_on_page()
	{
		return isset($this->content['a_list']['as']) ? $this->content['a_list']['as'] : array();
	}

	public function q_view($q_view)
	{
		if (empty($q_view))
			return;

		$best = isset($q_view['raw']['selchildid']) ? ' q2-to-best' : '';
		$this->output('<div class="qa-q-view q2-step' . $best . (!empty($q_view['hidden']) ? ' qa-q-view-hidden' : '') .
			rtrim(' ' . (isset($q_view['classes']) ? $q_view['classes'] : '')) . '"' . rtrim(' ' . (isset($q_view['tags']) ? $q_view['tags'] : '')) . '>');

		$this->q2_node($q_view);
		$this->output('<div class="qa-q-view-main">');
		$this->q2_by($q_view, 'qa-q-view');

		$this->output('<div class="q2-bubble">');
		$this->q_view_content($q_view);
		$this->q_view_extra($q_view);
		$this->q_view_follows($q_view);
		$this->q_view_closed($q_view);
		$this->post_tags($q_view, 'qa-q-view');
		$this->q2_actions($q_view, 'q_view_buttons');
		$this->output('</div>');

		$this->c_list(isset($q_view['c_list']) ? $q_view['c_list'] : null, 'qa-q-view');
		$this->c_form(isset($q_view['c_form']) ? $q_view['c_form'] : null);

		$this->output('</div>', '</div> <!-- END qa-q-view -->', '');
	}

	public function a_list_item($a_item)
	{
		$class = !empty($a_item['hidden']) ? ' qa-a-list-item-hidden' : (!empty($a_item['selected']) ? ' qa-a-list-item-selected q2-best' : '');

		$this->output('<div class="qa-a-list-item q2-step' . $class . rtrim(' ' . (isset($a_item['classes']) ? $a_item['classes'] : '')) . '" ' . (isset($a_item['tags']) ? $a_item['tags'] : '') . '>');

		$this->q2_node($a_item, !empty($a_item['selected']));
		$this->output('<div class="qa-a-item-main">');
		$this->q2_by($a_item, 'qa-a-item');

		$this->output('<div class="q2-bubble">');
		if (!empty($a_item['selected']))
			$this->output('<div class="q2-lab">' . q2aura_svg('ui-check') . $this->q2_t('best_answer') . '</div>');
		$this->error(isset($a_item['error']) ? $a_item['error'] : '');
		$this->a_item_content($a_item);
		$this->q2_actions($a_item, 'a_item_buttons');
		$this->output('</div>');

		$this->c_list(isset($a_item['c_list']) ? $a_item['c_list'] : null, 'qa-a-item');
		$this->c_form(isset($a_item['c_form']) ? $a_item['c_form'] : null);

		$this->output('</div>', '</div> <!-- END qa-a-list-item -->', '');
	}

	protected function q2_node($post, $best = false)
	{
		$name = isset($post['who']['data']) ? strip_tags($post['who']['data']) : null;
		$this->output('<div class="q2-node">' . $this->q2_face(isset($post['raw']) ? $post['raw'] : array(), 52, true, '', $name) .
			($best ? '<span class="q2-tick">' . q2aura_svg('ui-check') . '</span>' : '') . '</div>');
	}

	protected function q2_by($post, $class)
	{
		$this->output('<div class="q2-by">');
		$this->post_meta($post, $class);
		$this->output('</div>');
	}

	/**
	 * Votes, then the buttons for a post. Each needs its own form.
	 */
	protected function q2_actions($post, $buttons)
	{
		$this->output('<div class="q2-acts">');

		if (isset($post['main_form_tags'])) {
			$this->output('<form ' . $post['main_form_tags'] . '>');
			$this->voting($post);
			$this->form_hidden_elements(isset($post['voting_form_hidden']) ? $post['voting_form_hidden'] : null);
			$this->output('</form>', '<form ' . $post['main_form_tags'] . '>');
		} else
			$this->voting($post);

		if ($buttons === 'a_item_buttons')
			$this->a_selection($post);
		$this->$buttons($post);

		if (isset($post['main_form_tags'])) {
			$this->form_hidden_elements(isset($post['buttons_form_hidden']) ? $post['buttons_form_hidden'] : null);
			$this->output('</form>');
		}

		$this->output('</div>');
	}

	public function a_selection($post)
	{
		$this->post_hover_button($post, 'select_tags', '', 'qa-a-select');
		$this->post_hover_button($post, 'unselect_tags', '', 'qa-a-unselect');
	}

	/**
	 * Answering comes first, housekeeping after it.
	 */
	public function q_view_buttons($q_view)
	{
		if (!empty($q_view['form']['buttons'])) {
			$buttons = $q_view['form']['buttons'];
			$first = array_intersect_key($buttons, array('answer' => 1, 'comment' => 1));
			$q_view['form']['buttons'] = $first + $buttons;
		}

		parent::q_view_buttons($q_view);
	}

	/**
	 * Q2A's small button labels are in lower case; start them with a capital.
	 */
	public function form_button_data($button, $key, $style)
	{
		if ($style === 'light' && isset($button['label']) && preg_match('/^\p{Ll}/u', $button['label']))
			$button['label'] = q2aura_initial($button['label']) . qa_substr($button['label'], 1);

		parent::form_button_data($button, $key, $style);
	}

	public function a_form($a_form)
	{
		if (empty($a_form))
			return;

		$this->output('<div class="qa-a-form q2-step"' . (isset($a_form['id']) ? (' id="' . $a_form['id'] . '"') : '') . (!empty($a_form['collapse']) ? ' style="display:none;"' : '') . '>');
		$this->output('<div class="q2-node">' . $this->q2_face(qa_is_logged_in() ? $this->q2_me() : array(), 52, false) . '</div>', '<div class="q2-composer">');
		$this->form($a_form);
		$this->c_list(isset($a_form['c_list']) ? $a_form['c_list'] : null, 'qa-a-item');
		$this->output('</div>', '</div> <!-- END qa-a-form -->', '');
	}


	// ---- Similar questions, on the ask page and under the search box ----

	public function q_ask_similar($q_list, $pretext = '')
	{
		if (!count($q_list))
			return;

		$this->output('<div class="qa-ask-similar">');
		if (strlen($pretext))
			$this->output('<p class="qa-ask-similar-title">' . $pretext . '</p>');
		$this->output('<ul class="qa-q-title-list">');
		foreach ($q_list as $q) {
			$this->output('<li class="qa-q-title-item"><a href="' . qa_q_path_html($q['postid'], $q['title']) . '" target="_blank">' .
				q2aura_svg(isset($q['selchildid']) ? 'ui-check' : 'ui-help') . '<span>' . qa_html(qa_block_words_replace($q['title'], qa_get_block_words_preg())) . '</span></a></li>');
		}
		$this->output('</ul>', '</div>');
	}


	// ---- Lists of users and tags ----

	public function ranking_item($item, $class, $spacer = false)
	{
		if ($class === 'qa-top-users') {
			$this->avatar(array('raw' => array()) + $item, $class);
			$this->ranking_label($item, $class);
			if (isset($item['score']))
				$this->ranking_score($item, $class);
			return;
		}

		$this->ranking_label($item, $class);
		if (isset($item['count']))
			$this->ranking_cell($item['count'], $class . '-count');
		if (isset($item['score']))
			$this->ranking_score($item, $class);
	}

	/**
	 * Every category as a card, with its sub-categories below it.
	 */
	protected function q2_all_categories()
	{
		$children = array();
		foreach (q2aura_categories() as $category)
			$children[$category['parent'] ? $category['parent'] : 0][] = $category;

		$this->output('<div class="q2-every">');
		foreach (isset($children[0]) ? $children[0] : array() as $category) {
			$this->output('<div class="q2-card">');
			$this->q2_block($category);
			if ($category['about'] !== '')
				$this->output('<p>' . qa_html($category['about']) . '</p>');
			$this->q2_subcategories($children, $category['id']);
			$this->output('</div>');
		}
		$this->output('</div>');
	}

	protected function q2_subcategories($children, $id)
	{
		if (empty($children[$id]))
			return;

		$this->output('<ul>');
		foreach ($children[$id] as $category) {
			$this->output('<li><a href="' . $category['url'] . '">' . qa_html($category['title']) . ' <small>' . $this->q2_number($category['count']) . '</small></a>');
			$this->q2_subcategories($children, $category['id']);
			$this->output('</li>');
		}
		$this->output('</ul>');
	}


	// ---- Side column ----

	/**
	 * Is a standard widget already placed somewhere? Then the theme does not add its own version.
	 */
	protected function q2_has_widget($classname)
	{
		if (!empty($this->content['widgets'])) {
			foreach ($this->content['widgets'] as $region) {
				foreach ($region as $place) {
					foreach ($place as $module) {
						if ($module instanceof $classname)
							return true;
					}
				}
			}
		}

		return false;
	}

	public function sidepanel()
	{
		$html = $this->q2_capture('q2_side');
		if ($html !== '') {
			$this->output('<aside class="qa-sidepanel">');
			$this->output_raw($html);
			$this->output('</aside>', '');
		}
	}

	protected function q2_side()
	{
		$extras = q2aura_opt('side') === '1';
		$lists = in_array($this->template, array('qa', 'questions', 'hot', 'unanswered', 'activity', 'tag', 'search'));

		if ($this->template === 'question' && isset($this->content['q_view']))
			$this->q2_side_answers();
		if ($this->template === 'ask' && isset($this->content['form']))
			$this->q2_side_preview();
		if ($extras && $lists && $this->template !== 'unanswered')
			$this->q2_side_help();

		$this->widgets('side', 'top');
		if ($this->template !== 'question')
			$this->sidebar();
		$this->widgets('side', 'high');

		if ($extras && $this->template === 'question' && isset($this->content['q_view']) && !$this->q2_has_widget('qa_related_qs')) {
			$related = qa_load_module('widget', 'Related Questions');
			if ($related) {
				$this->output('<div class="qa-widget-side">');
				$related->output_widget('side', 'high', $this, $this->template, $this->request, $this->content);
				$this->output('</div>');
			}
		}
		if ($extras && $lists) {
			$this->q2_side_users();
			if ($this->q2_is_home() && !$this->q2_has_widget('qa_activity_count'))
				$this->q2_side_numbers();
		}

		if ($this->template === 'question')
			$this->sidebar();
		$this->widgets('side', 'low');
		if (isset($this->content['sidepanel']))
			$this->output_raw($this->content['sidepanel']);
		$this->feed();
		$this->widgets('side', 'bottom');
	}

	protected function q2_side_answers()
	{
		$answers = $this->q2_answers_on_page();
		$button = isset($this->content['a_form']) && empty($this->content['form_q_edit']);
		if (!count($answers) && !$button)
			return;

		$this->output('<section class="q2-jumps">');
		if (count($answers)) {
			$title = isset($this->content['a_list']['title']) ? $this->content['a_list']['title'] : '';
			$this->output('<h2>' . $title . '</h2>', '<ul>');
			foreach (array_slice($answers, 0, 8) as $a_item) {
				$raw = $a_item['raw'];
				$name = isset($a_item['who']['data']) ? strip_tags($a_item['who']['data']) : '';
				$votes = (int)$raw['netvotes'];
				$this->output('<li><a href="#a' . (int)$raw['postid'] . '">' . $this->q2_face($raw, 34, false, '', $name) . '<span>' . $name . '</span><em>' .
					(!empty($a_item['selected']) ? q2aura_svg('ui-check') : '') . ($votes == 1 ? qa_lang_html_sub('main/1_vote', '1', '1') : qa_lang_html_sub('main/x_votes', $this->q2_number($votes))) . '</em></a></li>');
			}
			$this->output('</ul>');
		}
		if ($button)
			$this->output('<a class="q2-btn" href="#anew" data-q2-answer>' . $this->q2_t('write_answer') . '</a>');
		$this->output('</section>');
	}

	protected function q2_side_preview()
	{
		$this->output('<section class="q2-preview" hidden>', '<h2>' . $this->q2_t('how_it_looks') . '</h2>',
			'<div class="q2-sample" data-empty="' . $this->q2_t('your_question') . '">', '<div class="q2-meta"><span class="q2-pill" hidden></span></div>',
			'<div class="qa-q-item-title" dir="auto"></div>', '<div class="q2-sample-tags"></div>', '</div>', '</section>');
	}

	protected function q2_side_help()
	{
		$questions = qa_db_single_select(qa_db_unanswered_qs_selectspec(null, 'acount', 0, null, false, false, 3));
		if (!count($questions))
			return;

		$block = qa_get_block_words_preg();
		$this->output('<section class="q2-help">', '<h2>' . $this->q2_t('can_you_help') . '</h2>', '<ul>');
		foreach ($questions as $question) {
			$when = qa_when_to_html($question['created'], qa_opt('show_full_date_days'));
			$this->output('<li><a href="' . qa_q_path_html($question['postid'], $question['title']) . '" dir="auto">' . qa_html(qa_block_words_replace($question['title'], $block)) . '</a><small>' .
				(isset($when['prefix']) ? $when['prefix'] : '') . $when['data'] . (isset($when['suffix']) ? $when['suffix'] : '') . '</small></li>');
		}
		$this->output('</ul>', '<a class="q2-btn q2-btn-line" href="' . qa_path_html('unanswered') . '">' . $this->q2_t('see_unanswered') . '</a>', '</section>');
	}

	protected function q2_side_users()
	{
		if (QA_FINAL_EXTERNAL_USERS)
			return;

		$users = qa_db_single_select(qa_db_top_users_selectspec(0, 3));
		if (!count($users))
			return;

		$n = 0;
		$this->output('<section class="q2-top">', '<h2>' . $this->q2_t('top_users') . '</h2>', '<ol>');
		foreach ($users as $user) {
			$points = (int)$user['points'];
			$this->output('<li>' . $this->q2_face($user, 42) . '<span><a href="' . qa_path_html('user/' . $user['handle']) . '">' . qa_html($user['handle']) . '</a><small>' .
				($points == 1 ? qa_lang_html_sub('main/1_point', '1', '1') : qa_lang_html_sub('main/x_points', $this->q2_number($points))) . '</small></span><em>' . (++$n) . '</em></li>');
		}
		$this->output('</ol>', '</section>');
	}

	protected function q2_side_numbers()
	{
		$this->output('<section class="q2-nums">');
		foreach (array('cache_qcount' => 'questions', 'cache_acount' => 'answers', 'cache_ccount' => 'comments', 'cache_userpointscount' => 'users') as $option => $word)
			$this->output('<div><b>' . $this->q2_number(qa_opt($option)) . '</b><span>' . $this->q2_t($word) . '</span></div>');
		$this->output('</section>');
	}


	// ---- Below the page ----

	protected function q2_stuck()
	{
		$ask = $this->q2_can_ask();
		if (!$ask || in_array($this->template, array('ask', 'admin', 'account')))
			return;

		$this->output('<section class="q2-stuck">', '<span class="q2-gap" aria-hidden="true">?</span>',
			'<div><h2>' . $this->q2_t('stuck_title') . '</h2><p>' . $this->q2_t('stuck_text') . '</p></div>',
			'<a class="q2-btn" href="' . $ask['url'] . '">' . $this->q2_t('ask_a_question') . '</a>', '</section>');
	}

	public function footer()
	{
		$this->output('<footer class="qa-footer">', '<div class="q2-wrap">');
		$this->widgets('full', 'bottom');
		$this->output('<div class="q2-foot-cols">', '<div>');
		$this->logo();
		$about = trim((string)qa_opt('home_description'));
		if ($about !== '')
			$this->output('<p>' . qa_html($about) . '</p>');
		$this->output('</div>');

		$links = isset($this->content['navigation']['main']) ? $this->content['navigation']['main'] : array();
		unset($links['admin']);
		$html = array();
		foreach ($links as $link) {
			if (isset($link['url']) && count($html) < 7)
				$html[] = '<li><a href="' . $link['url'] . '">' . $link['label'] . '</a></li>';
		}
		$this->q2_foot_column($this->q2_t('explore'), $html);

		$html = array();
		foreach (q2aura_categories() as $category) {
			if (!$category['parent'] && count($html) < 5)
				$html[] = '<li><a href="' . $category['url'] . '">' . qa_html($category['title']) . '</a></li>';
		}
		$this->q2_foot_column(qa_lang_html('main/nav_categories'), $html);

		if (!empty($this->content['navigation']['footer'])) {
			$this->output('<div>', '<h2>' . $this->q2_t('this_site') . '</h2>');
			$this->nav('footer');
			$this->output('</div>');
		}

		$this->output('</div>');
		$this->attribution();
		$this->output('</div>', '</footer> <!-- END qa-footer -->', '');
	}

	public function attribution()
	{
		$this->output(
			'<div class="qa-attribution">',
			'<span>Powered by <a href="http://www.question2answer.org/">Question2Answer</a></span>',
			'<span>' . $this->q2_t('theme_by', '<a href="https://github.com/prothoughts">ProThoughts</a>') . '</span>',
			'</div>'
		);
	}

	protected function q2_foot_column($title, $items)
	{
		if (count($items))
			$this->output('<div>', '<h2>' . $title . '</h2>', '<ul>' . implode('', $items) . '</ul>', '</div>');
	}

	/**
	 * Phone and tablet navigation at the bottom of the screen.
	 */
	protected function q2_tabbar()
	{
		$main = isset($this->content['navigation']['main']) ? $this->content['navigation']['main'] : array();
		$user = $this->content['navigation']['user'];
		$tabs = array(array($this->q2_t('home'), qa_path_html(''), 'ui-home', $this->q2_is_home() || $this->template === 'questions'));

		if (isset($main['unanswered']['url']))
			$tabs[] = array($main['unanswered']['label'], $main['unanswered']['url'], 'ui-help', $this->template === 'unanswered');
		if (isset($main['ask']['url']))
			$tabs[] = array($this->q2_t('ask'), $main['ask']['url'], 'ui-plus', $this->template === 'ask');
		if (isset($main['categories']['url']))
			$tabs[] = array($main['categories']['label'], $main['categories']['url'], 'ui-grid', $this->template === 'categories');
		elseif (isset($main['tag']['url']))
			$tabs[] = array($main['tag']['label'], $main['tag']['url'], 'ui-grid', $this->template === 'tags');
		if (isset($user['profile']['url']))
			$tabs[] = array($this->q2_t('you'), $user['profile']['url'], 'ui-user', $this->request === 'user/' . qa_get_logged_in_handle());
		elseif (isset($user['login']['url']))
			$tabs[] = array($user['login']['label'], $user['login']['url'], 'ui-user', $this->template === 'login');

		$this->output('<nav class="q2-tabbar" aria-label="' . $this->q2_t('main_menu') . '">');
		foreach ($tabs as $tab)
			$this->output('<a href="' . $tab[1] . '"' . ($tab[2] === 'ui-plus' ? ' class="q2-plus"' : '') . ($tab[3] ? ' aria-current="page"' : '') . '>' . q2aura_svg($tab[2]) . '<span>' . $tab[0] . '</span></a>');
		$this->output('</nav>');
	}
}
