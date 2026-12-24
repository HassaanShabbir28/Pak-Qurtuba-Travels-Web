<?php
/**
 * Contact Form 7, printed with the exact static form markup.
 *
 * Each CF7 form holds the original form HTML (inputs, labels, errors, steps) and keeps the
 * original <form> attributes in the "_pq_form_attrs" meta. On output the CF7 wrapper, <p> tags
 * and response box are removed, so the design's CSS and JavaScript work unchanged.
 * Submissions are posted to CF7 by assets/wp/cf7-bridge.js after the design's own validation.
 *
 * @package PakQurtubaTravels
 */

defined('ABSPATH') || exit;

add_filter('wpcf7_autop_or_not', '__return_false');
add_filter('wpcf7_load_js', '__return_false');
add_filter('wpcf7_load_css', '__return_false');

add_filter('do_shortcode_tag', function ($output, $tag, $attr) {
	if ($tag !== 'contact-form-7' || empty($attr['id'])) return $output;
	$form = wpcf7_contact_form($attr['id']);
	if (!$form) return $output;

	// pieces CF7 rendered
	if (!preg_match('~<form\b([^>]*)>(.*)</form>~s', $output, $m)) return $output;
	$inner = $m[2];
	preg_match('~<fieldset class="hidden-fields-container">(.*?)</fieldset>~s', $inner, $hidden);
	$inner = preg_replace('~<fieldset class="hidden-fields-container">.*?</fieldset>~s', '', $inner, 1);
	$inner = preg_replace('~<div class="wpcf7-response-output"[^>]*>.*?</div>~s', '', $inner);
	preg_match('~\baction="([^"]*)"~', $m[1], $action);

	// the static form's own attributes
	$attrs = json_decode((string) get_post_meta($form->id(), '_pq_form_attrs', true), true) ?: [['class', 'form'], ['novalidate', null]];
	$open = '<form';
	foreach ($attrs as [$name, $value]) {
		$open .= $value === null ? ' ' . esc_attr($name) : ' ' . esc_attr($name) . '="' . esc_attr($value) . '"';
	}
	$open .= ' action="' . esc_attr($action[1] ?? '') . '" method="post" data-wpcf7-id="' . (int) $form->id() . '">';

	$html = $open . pq_fix_links(trim($inner)) . '<div class="wpcf7-hidden" hidden>' . ($hidden[1] ?? '') . '<input type="text" name="pq_website" value="" tabindex="-1" autocomplete="off" aria-hidden="true"></div></form>';

	// page specific parts of a shared form: {{p}} id prefix, {{heading}}, {{subject}}
	$vars = $GLOBALS['pq_form_vars'] ?? [];
	return preg_replace_callback('~\{\{(\w+)\}\}~', function ($m) use ($vars) {
		$v = (string) ($vars[$m[1]] ?? '');
		return $m[1] === 'heading' ? wp_kses_post($v) : esc_attr($v);
	}, $html);
}, 10, 3);

/** CF7 does not need its own spam honeypot markup here; keep its REST response small. */
add_filter('wpcf7_form_response_output', '__return_empty_string');


/**
 * Free bot protection, no third-party service: a hidden "website" field that people never fill,
 * a token that only the site's own script adds, and a minimum time on the page before sending.
 * A submission that fails any check is marked as spam: no email is sent and no lead is saved.
 */
add_filter('wpcf7_spam', function ($spam) {
	if ($spam) return $spam;
	$p = wp_unslash($_POST);
	if (!empty($p['pq_website'])) return true;
	if (($p['pq_human'] ?? '') !== 'pqt-' . gmdate('Y')
		&& ($p['pq_human'] ?? '') !== 'pqt-' . (gmdate('Y') - 1)) return true;
	return (int) ($p['pq_elapsed'] ?? 0) < 2000;
}, 20);
