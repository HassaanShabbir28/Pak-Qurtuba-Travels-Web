<?php
/**
 * Pak Qurtuba Travels theme.
 *
 * The front end markup, CSS and JavaScript are the approved static design (copied
 * unchanged into /assets). WordPress supplies the content through ACF fields,
 * menus, Theme Options and Contact Form 7.
 *
 * @package PakQurtubaTravels
 */

defined('ABSPATH') || exit;

define('PQ_VERSION', '1.0.0');
define('PQ_DIR', get_template_directory());
define('PQ_URI', get_template_directory_uri());

require PQ_DIR . '/inc/setup.php';
require PQ_DIR . '/inc/helpers.php';
require PQ_DIR . '/inc/post-types.php';
require PQ_DIR . '/inc/acf.php';
require PQ_DIR . '/inc/navigation.php';
require PQ_DIR . '/inc/forms.php';
require PQ_DIR . '/inc/leads.php';
require PQ_DIR . '/inc/seo.php';
require PQ_DIR . '/inc/calculator.php';
require PQ_DIR . '/inc/chat-packages.php';
