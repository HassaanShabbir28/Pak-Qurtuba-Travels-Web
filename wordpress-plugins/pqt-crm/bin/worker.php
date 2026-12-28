<?php
/**
 * CRM background worker. Started by the server's cron every minute, never by a web request:
 *
 *   * * * * * /usr/bin/php /path/to/wp-content/plugins/pqt-crm/bin/worker.php >/dev/null 2>&1
 *
 * One run lasts at most ~50 seconds and only one run can be active at a time (database lock), so
 * cron runs never overlap. Everything it does is in includes/queue.php.
 */

if (PHP_SAPI !== 'cli') { // never reachable from a browser
	http_response_code(404);
	exit;
}

define('PQT_CRM_WORKER', true);
define('DOING_CRON', true);
$_SERVER['HTTP_HOST'] = $_SERVER['HTTP_HOST'] ?? 'localhost';
$_SERVER['REQUEST_URI'] = '/';

$dir = __DIR__;
while ($dir !== dirname($dir) && !file_exists($dir . '/wp-load.php')) $dir = dirname($dir);
if (!file_exists($dir . '/wp-load.php')) {
	fwrite(STDERR, "wp-load.php not found\n");
	exit(1);
}
require $dir . '/wp-load.php';

if (!function_exists('pqt_crm_worker_run')) {
	fwrite(STDERR, "CRM plugin is not active\n");
	exit(1);
}
$r = pqt_crm_worker_run(50);
echo wp_json_encode($r), "\n";
