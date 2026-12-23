<?php
/**
 * Theme setup, assets and front end clean up.
 *
 * @package PakQurtubaTravels
 */

defined('ABSPATH') || exit;

add_action('after_setup_theme', function () {
	load_theme_textdomain('pakqurtubatravels', PQ_DIR . '/languages');
	add_theme_support('title-tag');
	add_theme_support('post-thumbnails');
	add_theme_support('html5', ['search-form', 'gallery', 'caption', 'style', 'script', 'navigation-widgets']);
	add_theme_support('responsive-embeds');

	register_nav_menus([
		'primary'          => __('Header menu (desktop)', 'pakqurtubatravels'),
		'drawer'           => __('Mobile menu', 'pakqurtubatravels'),
		'footer_packages'  => __('Footer: Packages column', 'pakqurtubatravels'),
		'footer_services'  => __('Footer: Services column', 'pakqurtubatravels'),
		'footer_company'   => __('Footer: Company column', 'pakqurtubatravels'),
		'footer_legal'     => __('Footer: Legal links', 'pakqurtubatravels'),
		'error_links'      => __('404 page: Popular pages', 'pakqurtubatravels'),
	]);

	// Same widths as the static responsive images.
	add_image_size('pq-480', 480, 0);
	add_image_size('pq-800', 800, 0);
	add_image_size('pq-1200', 1200, 0);
	add_image_size('pq-1800', 1800, 0);
});

/** WebP for generated sizes as well. */
add_filter('image_editor_output_format', function ($formats) {
	$formats['image/jpeg'] = 'image/webp';
	$formats['image/png']  = 'image/webp';
	return $formats;
});

/** Compressed WebP sizes. */
add_filter('wp_editor_set_quality', fn() => 58);
/** Sizes the theme never uses are not generated. */
add_filter('intermediate_image_sizes_advanced', function ($sizes) { unset($sizes['1536x1536'], $sizes['2048x2048'], $sizes['medium_large']); return $sizes; });

/** Larger images are kept (the static design uses up to 1800px). */
add_filter('big_image_size_threshold', fn() => 2400);

/** Styles and scripts: the minified bundles from the static build. */
add_action('wp_enqueue_scripts', function () {
	// Loads the .min file made by tools/minify.mjs when it exists.
	$asset = function ($rel) {
		$min = preg_replace('/\.(css|js)$/', '.min.$1', $rel);
		$use = file_exists(PQ_DIR . '/' . $min) ? $min : $rel;
		return [PQ_URI . '/' . $use, (string) filemtime(PQ_DIR . '/' . $use)];
	};
	[$u, $v] = $asset('assets/build/site.css');
	wp_enqueue_style('pq-site', $u, [], $v);
	// The theme's small WordPress-only rules are inlined to save a request.
	$wpcss = PQ_DIR . '/assets/wp/' . (file_exists(PQ_DIR . '/assets/wp/wp.min.css') ? 'wp.min.css' : 'wp.css');
	wp_add_inline_style('pq-site', file_get_contents($wpcss));
	[$u, $v] = $asset('assets/build/site.js');
	wp_enqueue_script('pq-site', $u, [], $v, ['strategy' => 'defer', 'in_footer' => false]);
	[$u, $v] = $asset('assets/wp/cf7-bridge.js');
	wp_enqueue_script('pq-cf7-bridge', $u, ['pq-site'], $v, ['strategy' => 'defer', 'in_footer' => false]);
	wp_localize_script('pq-cf7-bridge', 'pqCf7', ['rest' => esc_url_raw(rest_url('contact-form-7/v1/contact-forms/'))]);

	// WordPress block styles are not used by this theme.
	wp_dequeue_style('global-styles');
	wp_dequeue_style('classic-theme-styles');
	wp_dequeue_style('wp-block-library');
	wp_dequeue_style('wp-block-library-theme');
}, 20);

/** No block theme.json styles or SVG filters on the front end. */
add_action('init', function () {
	remove_action('wp_enqueue_scripts', 'wp_enqueue_global_styles');
	remove_action('wp_footer', 'wp_enqueue_global_styles', 1);
	remove_action('wp_head', 'wp_enqueue_global_styles', 1);
	remove_action('wp_body_open', 'wp_global_styles_render_svg_filters');
	add_filter('should_load_separate_core_block_assets', '__return_true');
});

/** Preload the two main fonts (self hosted, font-display: swap in the CSS). */
add_action('wp_head', function () {
	foreach (['jakarta-latin', 'fraunces-latin'] as $font) {
		printf('<link rel="preload" href="%s" as="font" type="font/woff2" crossorigin>' . "\n", esc_url(PQ_URI . '/assets/fonts/' . $font . '.woff2'));
	}
	printf('<meta name="theme-color" content="#061a3f">' . "\n" . '<meta name="color-scheme" content="light">' . "\n");
	printf('<link rel="icon" type="image/png" sizes="32x32" href="%s">' . "\n", esc_url(PQ_URI . '/assets/img/brand/favicon-32.png'));
	printf('<link rel="apple-touch-icon" href="%s">' . "\n", esc_url(PQ_URI . '/assets/img/brand/apple-touch-icon.png'));
	echo "<script>document.documentElement.classList.add('js');</script>\n";
	// Internal links built in JavaScript (chat assistant) point to WordPress URLs. Runs after the
	// deferred site.js has set PQ.url, before the page is used.
	printf(
		'<script>document.addEventListener("DOMContentLoaded",function(){if(!window.PQ)return;PQ.root=%1$s;PQ.url=function(p){var s=String(p).split("#"),g=s[0]||"index",u=PQ.root+(g==="index"?"":g.replace(/\\.html$/,"")+"/");return s.length>1?u+"#"+s[1]:u};});</script>' . "\n",
		wp_json_encode(trailingslashit(home_url('/')))
	);
}, 1);

/** Hero image preload with high priority (LCP). */
add_action('wp_head', function () {
	$id = pq_hero_image_id();
	if (!$id) return;
	$srcset = wp_get_attachment_image_srcset($id, 'full');
	printf('<link rel="preload" as="image" imagesrcset="%s" imagesizes="100vw" fetchpriority="high">' . "\n", esc_attr($srcset));
}, 2);

/** Remove things the theme does not use. */
add_action('init', function () {
	remove_action('wp_head', 'print_emoji_detection_script', 7);
	remove_action('wp_print_styles', 'print_emoji_styles');
	remove_action('wp_head', 'wp_generator');
	remove_action('wp_head', 'wlwmanifest_link');
	remove_action('wp_head', 'rsd_link');
	remove_action('wp_head', 'wp_shortlink_wp_head');
	remove_action('wp_head', 'rest_output_link_wp_head');
	remove_action('wp_head', 'wp_oembed_add_discovery_links');
	add_filter('emoji_svg_url', '__return_false');
});

/** Body classes from the static pages (e.g. has-overlay-header page-umrah-packages). */
add_filter('body_class', function ($classes) {
	$extra = '';
	if (is_singular()) $extra = (string) get_post_meta(get_queried_object_id(), '_pq_body_class', true);
	if (is_singular('package') && !$extra) $extra = 'has-overlay-header page-package';
	if (is_singular('post') && !$extra) $extra = 'has-overlay-header page-post';
	if (is_404()) $extra = 'page-error';
	// keep WordPress classes out of the design's way: only the static ones plus a few state classes
	$keep = array_filter($classes, fn($c) => in_array($c, ['logged-in', 'admin-bar'], true));
	return array_merge(array_filter(explode(' ', $extra)), $keep);
});

/** Old static URLs (/umrah-packages.html) go to the WordPress page with one 301. */
add_action('template_redirect', function () {
	if (!is_404()) return;
	$path = trim((string) wp_parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH), '/');
	$home = trim((string) wp_parse_url(home_url('/'), PHP_URL_PATH), '/');
	if ($home && str_starts_with($path, $home)) $path = trim(substr($path, strlen($home)), '/');
	if (!preg_match('~^(?:(packages|blog)/)?([a-z0-9-]+)\.html$~', $path, $m)) return;
	$slug = $m[2];
	if ($slug === 'index') {
		wp_safe_redirect(home_url('/'), 301);
		exit;
	}
	$type = $m[1] === 'packages' ? 'package' : ($m[1] === 'blog' ? 'post' : 'page');
	$post = get_page_by_path($slug, OBJECT, $type);
	if ($post) {
		wp_safe_redirect(get_permalink($post), 301);
		exit;
	}
});

/** Classic editor for everything (content is managed through ACF). */
add_filter('use_block_editor_for_post', '__return_false');

/** Posts whose content is already HTML are shown exactly as written (no automatic <p>). */
add_filter('the_content', function ($content) {
	if (is_singular('post') && str_starts_with(ltrim(get_post_field('post_content', get_the_ID())), '<')) {
		remove_filter('the_content', 'wpautop');
	}
	return $content;
}, 1);
