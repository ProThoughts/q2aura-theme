<?php
/*
	Q2Aura settings plugin for Question2Answer: settings page for the Q2Aura theme.

	Author: ProThoughts, https://github.com/prothoughts
	License: GPLv2 or later
*/

if (!defined('QA_VERSION')) { // don't allow this page to be requested directly from browser
	header('Location: ../../');
	exit;
}

qa_register_plugin_module('process', 'q2aura-settings.php', 'q2aura_settings', 'q2aura settings');
