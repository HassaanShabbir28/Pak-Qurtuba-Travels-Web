<?php
/**
 * Plugin Name: Pak Qurtuba CRM
 * Description: Private lead and customer management for Pak Qurtuba Travels. Dashboards live at /crm/, separate from the public website and from wp-admin.
 * Version: 0.7.2
 * Author: Pak Qurtuba Travels
 * Requires PHP: 7.4
 * Text Domain: pqt-crm
 *
 * CRM accounts and sign-in are separate from WordPress users: a WordPress login gives no CRM access
 * and a CRM login gives no WordPress access (see includes/accounts.php).
 *
 * Loading: this file is the only CRM code on ordinary public pages. It registers the /crm/ URLs
 * and decides whether the rest of the CRM is needed. The CRM modules (includes/*) are loaded only
 * for /crm/ pages, the CRM's REST webhooks, cron, WP-CLI and the background worker. A mistake in a
 * CRM module therefore cannot take down the public website. Public code that hands data to the CRM
 * (website forms, chatbot) must go through pqt_crm_safely(), which loads the modules and catches
 * any error so the visitor's page still works.
 */

defined('ABSPATH') || exit;

define('PQT_CRM_VERSION', '0.7.2');
define('PQT_CRM_DIR', plugin_dir_path(__FILE__));
define('PQT_CRM_URL', plugin_dir_url(__FILE__));
define('PQT_CRM_SLUG', 'crm'); // dashboards are served at /crm/
define('PQT_CRM_REST_NS', 'pqt-crm/v1');

/** Load every CRM module (once). Returns false if a module failed to load. */
function pqt_crm_load() {
	static $loaded = null;
	if ($loaded !== null) return $loaded;
	$loaded = false;
	foreach (['helpers', 'accounts', 'roles', 'mfa', 'session', 'tokens', 'activity', 'team', 'self', 'settings', 'queue', 'channels', 'leads', 'lead-actions', 'intake', 'webhooks', 'whatsapp', 'form-message', 'ai-replies', 'automation', 'router', 'cli'] as $m) {
		require_once PQT_CRM_DIR . 'includes/' . $m . '.php';
	}
	return $loaded = true;
}

/** Run CRM code from a public page without ever breaking that page. */
function pqt_crm_safely(callable $fn, $fallback = null) {
	try {
		pqt_crm_load();
		return $fn();
	} catch (\Throwable $e) {
		error_log('[pqt-crm] ' . $e->getMessage() . ' in ' . $e->getFile() . ':' . $e->getLine()); // phpcs:ignore
		return $fallback;
	}
}

/** Does this request need the CRM? */
function pqt_crm_request_needs_crm() {
	if ((defined('WP_CLI') && WP_CLI) || (defined('DOING_CRON') && DOING_CRON) || defined('PQT_CRM_WORKER')) return true;
	$uri = (string) wp_unslash($_SERVER['REQUEST_URI'] ?? '');
	$path = (string) wp_parse_url(home_url('/'), PHP_URL_PATH);
	$rel = '/' . ltrim(substr((string) wp_parse_url($uri, PHP_URL_PATH), strlen(rtrim($path, '/'))), '/');
	if (strpos($rel, '/' . PQT_CRM_SLUG . '/') === 0 || $rel === '/' . PQT_CRM_SLUG) return true;
	if (strpos($rel, '/wp-json/' . PQT_CRM_REST_NS) === 0) return true;
	if (isset($_GET['rest_route']) && strpos((string) $_GET['rest_route'], '/' . PQT_CRM_REST_NS) === 0) return true; // phpcs:ignore
	return false;
}

/* The /crm/ URLs must exist on every request so WordPress can route to them. */
function pqt_crm_add_rewrites() {
	add_rewrite_rule('^' . PQT_CRM_SLUG . '/?$', 'index.php?pqt_crm=overview', 'top');
	add_rewrite_rule('^' . PQT_CRM_SLUG . '/([a-z0-9-]+)/?$', 'index.php?pqt_crm=$matches[1]', 'top');
}
add_action('init', 'pqt_crm_add_rewrites');
add_filter('query_vars', fn($v) => array_merge($v, ['pqt_crm']));
add_filter('redirect_canonical', fn($r) => get_query_var('pqt_crm') ? false : $r);

if (pqt_crm_request_needs_crm()) pqt_crm_load();

/* ---------- public website hand-off (only these few lines run on public pages) ---------- */

// Website forms: every Contact Form 7 submission also becomes a CRM lead (includes/intake.php).
add_action('wpcf7_before_send_mail', function ($form) {
	if (!class_exists('WPCF7_Submission')) return;
	$sub = WPCF7_Submission::get_instance();
	if (!$sub) return;
	$data = (array) $sub->get_posted_data();
	$meta = [
		'id' => $form->id(), 'title' => $form->title(), 'url' => (string) $sub->get_meta('url'),
		'labels' => function_exists('pq_form_labels') ? pq_form_labels($form) : [],
	];
	pqt_crm_safely(fn() => pqt_crm_intake_form($data, $meta, pqt_crm_attr_from_cookie()));
}, 20);

// First-visit attribution (landing page, referrer, UTM and ad click ids), kept 30 days in a cookie
// and read when the visitor sends a form or chat. Nothing is stored for visitors who never enquire.
add_action('wp_footer', function () {
	if (is_admin() || get_query_var('pqt_crm')) return;
	?>
<script>(function(){try{if(document.cookie.indexOf('pqt_attr=')>-1)return;var u=new URL(location.href),q=u.searchParams,r=document.referrer,a={lp:location.origin+location.pathname};if(r&&r.indexOf(location.host)<0)a.ref=r.split('?')[0];[['us','utm_source'],['um','utm_medium'],['uc','utm_campaign'],['ut','utm_term'],['gclid','gclid'],['fbclid','fbclid']].forEach(function(p){var v=q.get(p[1]);if(v)a[p[0]]=v.slice(0,120)});document.cookie='pqt_attr='+encodeURIComponent(JSON.stringify(a))+';path=/;max-age=2592000;SameSite=Lax'+(location.protocol==='https:'?';Secure':'')}catch(e){}})();</script>
	<?php
}, 50);

// WhatsApp and call button clicks are counted (page and kind only, no personal data) so management
// can see which pages bring customers. One small beacon per click; nothing else is sent.
add_action('wp_footer', function () {
	if (is_admin() || get_query_var('pqt_crm')) return;
	$url = esc_url_raw(rest_url('pqt-crm/v1/click'));
	?>
<script>(function(){var u=<?php echo wp_json_encode($url); ?>,last=0;document.addEventListener('click',function(e){var a=e.target.closest&&e.target.closest('a[href]');if(!a||!navigator.sendBeacon)return;var h=a.getAttribute('href')||'',k=/wa\.me|api\.whatsapp\.com|whatsapp:\/\//i.test(h)?'wa':(/^tel:/i.test(h)?'call':'');if(!k||Date.now()-last<1500)return;last=Date.now();var f=new FormData();f.append('k',k);f.append('p',location.pathname.slice(0,190));f.append('w',a.closest('.wa-pop')?'popup':(a.closest('header,.site-header')?'header':(a.closest('footer,.site-footer')?'footer':(a.closest('.chat')?'chat':'page'))));navigator.sendBeacon(u,f);},true);})();</script>
	<?php
}, 51);

register_activation_hook(__FILE__, function () {
	pqt_crm_load();
	pqt_crm_upgrade();
	flush_rewrite_rules();
});

register_deactivation_hook(__FILE__, function () {
	flush_rewrite_rules(); // data is kept, so switching it back on loses nothing
});

// Upgrades: when the plugin version changes (copying a new folder is enough), load the CRM once,
// create or extend its tables and run pending migrations. This check is a single cached option read.
add_action('init', function () {
	if (get_option('pqt_crm_version') !== PQT_CRM_VERSION) {
		pqt_crm_safely(function () {
			pqt_crm_upgrade();
			flush_rewrite_rules();
		});
	}
}, 20);

/** Tables (additive, via dbDelta) and then numbered data migrations. */
function pqt_crm_upgrade() {
	pqt_crm_install_tables();
	pqt_crm_install_mfa_columns();
	pqt_crm_install_lead_tables();
	pqt_crm_install_queue_tables();
	pqt_crm_run_migrations();
	update_option('pqt_crm_version', PQT_CRM_VERSION);
}
