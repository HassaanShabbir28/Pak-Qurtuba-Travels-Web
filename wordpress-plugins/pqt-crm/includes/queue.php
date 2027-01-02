<?php
/**
 * Background work: a job queue in the database, run by a worker that the server's cron starts every
 * minute (bin/worker.php). Nothing here depends on website visitors or on anyone being signed in.
 *
 *   pqt_crm_jobs             queued work: type, payload, unique dedupe key, attempts, lease, last error
 *   pqt_crm_webhook_events   raw incoming webhook events, stored once per provider event id
 *   pqt_crm_integration_log  every call to or from an outside service: channel, result, error (no secrets)
 *
 * Reliability rules:
 *   - A job is claimed with a lease (locked_until). If the worker dies, the lease expires and another
 *     run picks the job up again.
 *   - Failures retry with growing delays (1 min, 5 min, 30 min, 2 h, 12 h), then the job is marked
 *     "dead" and shown in Settings › Security with a Retry button.
 *   - A dedupe key makes the same piece of work (e.g. "reply to WhatsApp message X") impossible to queue twice.
 *
 * @package PqtCrm
 */

defined('ABSPATH') || exit;

function pqt_crm_install_queue_tables() {
	global $wpdb;
	require_once ABSPATH . 'wp-admin/includes/upgrade.php';
	$c = $wpdb->get_charset_collate();

	dbDelta('CREATE TABLE ' . pqt_crm_table('crm_jobs') . " (
		id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
		type varchar(40) NOT NULL,
		payload longtext NULL,
		dedupe_key varchar(190) NULL,
		priority tinyint(3) unsigned NOT NULL DEFAULT 5,
		status varchar(12) NOT NULL DEFAULT 'queued',
		attempts smallint(5) unsigned NOT NULL DEFAULT 0,
		max_attempts smallint(5) unsigned NOT NULL DEFAULT 6,
		run_after datetime NOT NULL,
		locked_until datetime NULL,
		lock_token char(32) NULL,
		last_error varchar(500) NOT NULL DEFAULT '',
		created_at datetime NOT NULL,
		finished_at datetime NULL,
		PRIMARY KEY  (id),
		UNIQUE KEY dedupe_key (dedupe_key),
		KEY due (status,run_after,priority),
		KEY lock_token (lock_token)
	) $c;");

	dbDelta('CREATE TABLE ' . pqt_crm_table('crm_webhook_events') . " (
		id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
		provider varchar(20) NOT NULL,
		event_id varchar(190) NOT NULL,
		payload longtext NULL,
		status varchar(20) NOT NULL DEFAULT 'received',
		note varchar(255) NOT NULL DEFAULT '',
		received_at datetime NOT NULL,
		processed_at datetime NULL,
		PRIMARY KEY  (id),
		UNIQUE KEY provider_event (provider,event_id),
		KEY received_at (received_at)
	) $c;");

	dbDelta('CREATE TABLE ' . pqt_crm_table('crm_integration_log') . " (
		id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
		channel varchar(20) NOT NULL,
		action varchar(40) NOT NULL,
		ok tinyint(1) NOT NULL DEFAULT 1,
		http_code smallint(5) unsigned NOT NULL DEFAULT 0,
		error varchar(500) NOT NULL DEFAULT '',
		ref varchar(190) NOT NULL DEFAULT '',
		created_at datetime NOT NULL,
		PRIMARY KEY  (id),
		KEY channel_ok (channel,ok,created_at),
		KEY created_at (created_at)
	) $c;");
}

/* ---------- migrations: numbered, each runs once, recorded in pqt_crm_db_version ---------- */

/**
 * Data migrations that dbDelta cannot express (renames, backfills). Add new steps at the end with
 * the next number; never edit or reorder old ones.
 */
function pqt_crm_migrations() {
	return [
		1 => function () { // v0.6: give every existing lead a contact record
			global $wpdb;
			$rows = $wpdb->get_results('SELECT * FROM ' . pqt_crm_table('crm_leads') . ' WHERE contact_id = 0 ORDER BY id');
			foreach ($rows as $l) {
				$cid = pqt_crm_contact_for($l->name, $l->phone, $l->email, $l->city, $l->country);
				if ($cid) $wpdb->update(pqt_crm_table('crm_leads'), ['contact_id' => $cid], ['id' => $l->id]);
			}
		},
		2 => function () { // v0.6: remember the last message on each conversation (faster inbox)
			global $wpdb;
			$m = pqt_crm_table('crm_messages');
			foreach ($wpdb->get_col('SELECT id FROM ' . pqt_crm_table('crm_conversations')) as $cid) {
				$last = $wpdb->get_row($wpdb->prepare("SELECT body, sender_kind FROM $m WHERE conversation_id = %d ORDER BY id DESC LIMIT 1", $cid));
				if ($last) $wpdb->update(pqt_crm_table('crm_conversations'), ['last_body' => mb_substr((string) $last->body, 0, 300), 'last_sender' => $last->sender_kind], ['id' => $cid]);
			}
		},
	];
}

function pqt_crm_run_migrations() {
	$done = (int) get_option('pqt_crm_db_version', 0);
	foreach (pqt_crm_migrations() as $n => $fn) {
		if ($n <= $done) continue;
		$fn();
		update_option('pqt_crm_db_version', $n, false);
		$done = $n;
	}
}

/* ---------- queue ---------- */

/**
 * Queue a job. Returns the job id, or the existing id when the dedupe key was already used.
 *
 * @param string      $type      handled by the filter "pqt_crm_job_{$type}"
 * @param array       $payload   JSON-safe data; never put secrets here
 * @param string|null $dedupe    unique key for this piece of work
 * @param int         $delay     seconds before it may run
 */
function pqt_crm_queue($type, array $payload = [], $dedupe = null, $delay = 0, $priority = 5) {
	global $wpdb;
	$t = pqt_crm_table('crm_jobs');
	$now = time();
	$wpdb->query($wpdb->prepare(
		"INSERT IGNORE INTO $t (type, payload, dedupe_key, priority, status, run_after, created_at) VALUES (%s, %s, " . ($dedupe === null ? 'NULL' : '%s') . ", %d, 'queued', %s, %s)",
		array_values(array_filter([substr($type, 0, 40), wp_json_encode($payload), $dedupe === null ? null : substr($dedupe, 0, 190), (int) $priority, gmdate('Y-m-d H:i:s', $now + max(0, (int) $delay)), gmdate('Y-m-d H:i:s', $now)], fn($v) => $v !== null))
	));
	if ($wpdb->insert_id) return (int) $wpdb->insert_id;
	return $dedupe !== null ? (int) $wpdb->get_var($wpdb->prepare("SELECT id FROM $t WHERE dedupe_key = %s", $dedupe)) : 0;
}

/** Claim up to $n due jobs for this run. */
function pqt_crm_claim_jobs($n, $lease = 120) {
	global $wpdb;
	$t = pqt_crm_table('crm_jobs');
	$token = bin2hex(random_bytes(16));
	$now = gmdate('Y-m-d H:i:s');
	$wpdb->query($wpdb->prepare(
		"UPDATE $t SET status = 'running', lock_token = %s, locked_until = %s, attempts = attempts + 1
		 WHERE (status = 'queued' AND run_after <= %s) OR (status = 'running' AND locked_until < %s)
		 ORDER BY priority, id LIMIT %d",
		$token, gmdate('Y-m-d H:i:s', time() + $lease), $now, $now, (int) $n
	));
	return $wpdb->get_results($wpdb->prepare("SELECT * FROM $t WHERE lock_token = %s ORDER BY priority, id", $token));
}

/** Delay before retry number $attempt. */
function pqt_crm_backoff($attempt) {
	return [60, 300, 1800, 7200, 43200][min(4, max(0, $attempt - 1))];
}

/**
 * Run one claimed job. Handlers return true (done), or throw / return a string error (retry).
 * A handler may return ['retry_in' => seconds] for rate limits (does not count as a failure).
 */
function pqt_crm_run_job($job) {
	global $wpdb;
	$t = pqt_crm_table('crm_jobs');
	$payload = json_decode((string) $job->payload, true) ?: [];
	try {
		$res = apply_filters('pqt_crm_job_' . $job->type, null, $payload, $job);
		if ($res === null) $res = 'No handler for job type "' . $job->type . '".';
	} catch (\Throwable $e) {
		$res = $e->getMessage();
	}
	if ($res === true) {
		$wpdb->update($t, ['status' => 'done', 'finished_at' => pqt_crm_now(), 'lock_token' => null, 'locked_until' => null, 'last_error' => ''], ['id' => $job->id]);
		return true;
	}
	if (is_array($res) && isset($res['retry_in'])) {
		$wpdb->update($t, ['status' => 'queued', 'attempts' => max(0, (int) $job->attempts - 1), 'run_after' => gmdate('Y-m-d H:i:s', time() + (int) $res['retry_in']), 'lock_token' => null, 'locked_until' => null, 'last_error' => mb_substr((string) ($res['reason'] ?? 'Waiting (rate limit)'), 0, 500)], ['id' => $job->id]);
		return false;
	}
	$err = mb_substr(is_string($res) ? $res : 'Job failed.', 0, 500);
	$dead = (int) $job->attempts >= (int) $job->max_attempts;
	$wpdb->update($t, [
		'status'       => $dead ? 'dead' : 'queued',
		'run_after'    => gmdate('Y-m-d H:i:s', time() + pqt_crm_backoff((int) $job->attempts)),
		'lock_token'   => null,
		'locked_until' => null,
		'last_error'   => $err,
		'finished_at'  => $dead ? pqt_crm_now() : null,
	], ['id' => $job->id]);
	pqt_crm_ilog('worker', 'job_' . $job->type, false, 0, $err, 'job#' . $job->id);
	if ($dead) do_action('pqt_crm_job_dead', $job);
	return false;
}

/**
 * One worker run: called by bin/worker.php (system cron) and `wp pqt-crm worker`.
 * Only one run at a time (database lock). Stops before $seconds so runs never overlap.
 */
function pqt_crm_worker_run($seconds = 50, $batch = 10) {
	global $wpdb;
	if (!$wpdb->get_var("SELECT GET_LOCK('pqt_crm_worker', 0)")) return ['skipped' => 'another run is active'];
	$start = microtime(true);
	$done = 0;
	$failed = 0;
	try {
		pqt_crm_schedule_periodic();
		while (microtime(true) - $start < $seconds) {
			$jobs = pqt_crm_claim_jobs($batch);
			if (!$jobs) break;
			foreach ($jobs as $j) {
				pqt_crm_run_job($j) ? $done++ : $failed++;
				if (microtime(true) - $start >= $seconds) break;
			}
		}
	} finally {
		update_option('pqt_crm_worker_last', ['at' => time(), 'done' => $done, 'failed' => $failed, 'secs' => round(microtime(true) - $start, 2)], false);
		$wpdb->query("SELECT RELEASE_LOCK('pqt_crm_worker')");
	}
	return ['done' => $done, 'failed' => $failed];
}

/** Periodic jobs, queued at most once per period thanks to their dedupe keys. */
function pqt_crm_schedule_periodic() {
	pqt_crm_queue('purge', [], 'purge-' . gmdate('Y-m-d'), 0, 9);
	pqt_crm_queue('health', [], 'health-' . gmdate('Y-m-d-H'), 0, 9);
	pqt_crm_queue('remind', [], 'remind-' . gmdate('Y-m-d-H') . '-' . intdiv((int) gmdate('i'), 15), 0, 6);
	pqt_crm_queue('followup', [], 'followup-' . gmdate('Y-m-d-H'), 0, 6);
	do_action('pqt_crm_schedule_periodic');
}

/* ---------- follow-ups ---------- */

/**
 * Every hour: a lead that is being worked on, with no open task and no contact for a while, gets a
 * follow-up task for its owner (Settings › Follow-ups). First after "first_after_h" hours, then every
 * "then_every_h" hours, at most "max" times. Never for opted-out, lost, closed or booked leads.
 * Creates tasks for staff. If "customer_enabled" is on it also queues a follow-up message to the
 * customer through pqt_crm_send(), which checks opt-out, consent, the 24 h window and test mode.
 */
function pqt_crm_followups_due($limit = 100) {
	$set = pqt_crm_settings('followups');
	if (empty($set['enabled']) || (int) $set['max'] < 1) return [];
	global $wpdb;
	$lt = pqt_crm_table('crm_leads');
	$tt = pqt_crm_table('crm_tasks');
	$rows = $wpdb->get_results($wpdb->prepare(
		"SELECT l.id, l.owner_id, l.name,
			GREATEST(COALESCE(l.last_contact_at, l.assigned_at, l.created_at), COALESCE(l.assigned_at, l.created_at),
				COALESCE((SELECT MAX(COALESCE(t.done_at, t.created_at)) FROM $tt t WHERE t.lead_id = l.id), l.created_at)) AS ref_at,
			(SELECT COUNT(*) FROM $tt t WHERE t.lead_id = l.id AND t.kind = 'follow_up' AND t.created_kind = 'automation') AS auto_n
		 FROM $lt l
		 WHERE l.deleted_at IS NULL AND l.owner_id > 0 AND l.opted_out = 0
		   AND l.stage IN ('contacted','responded','requirements','qualified','assigned','quoted','follow_up','booking_pending')
		   AND l.qualification NOT IN ('not_interested','opted_out')
		   AND NOT EXISTS (SELECT 1 FROM $tt t WHERE t.lead_id = l.id AND t.status = 'open')
		 ORDER BY l.id LIMIT %d", $limit * 3));
	$out = [];
	foreach ($rows as $r) {
		$n = (int) $r->auto_n;
		if ($n >= (int) $set['max']) continue;
		$wait = ($n === 0 ? (int) $set['first_after_h'] : (int) $set['then_every_h']) * HOUR_IN_SECONDS;
		if (time() - strtotime($r->ref_at . ' UTC') < $wait) continue;
		$r->auto_n = $n;
		$out[] = $r;
		if (count($out) >= $limit) break;
	}
	return $out;
}

add_filter('pqt_crm_job_followup', function () {
	$set = pqt_crm_settings('followups');
	if (empty($set['enabled'])) return true;
	if (!empty($set['quiet_hours']) && !pqt_crm_office_open()) return true;
	foreach (pqt_crm_followups_due() as $r) {
		$acc = pqt_crm_account($r->owner_id);
		if (!$acc || $acc->status !== 'active') continue;
		$k = $r->auto_n + 1;
		$since = wp_date('j M', strtotime($r->ref_at . ' UTC'), new DateTimeZone('Asia/Karachi'));
		pqt_crm_add_task($r->id, $r->owner_id, 'follow_up', pqt_crm_now(),
			"Follow-up $k of " . (int) $set['max'] . ": no contact since $since. Call or message the customer. If they are not interested, mark the lead Lost.", 'automation');
		pqt_crm_lead_event($r->id, 'system', "Follow-up $k of " . (int) $set['max'] . ' added for ' . $acc->display_name . ' (no contact since ' . $since . ').', [], 'automation');
		if (!empty($set['customer_enabled']) && function_exists('pqt_crm_followup_message')) pqt_crm_followup_message($r->id, $k);
	}
	return true;
}, 10, 3);

/* ---------- staff reminders for late calls ---------- */

/** Office hours for staff emails: Monday to Saturday, 10:00 to 21:00 Pakistan time. */
function pqt_crm_office_open($ts = null) {
	$d = new DateTime('@' . ($ts ?? time()));
	$d->setTimezone(new DateTimeZone('Asia/Karachi'));
	$h = (int) $d->format('G');
	return (int) $d->format('N') <= 6 && $h >= 10 && $h < 21;
}

/**
 * Every 15 minutes: open calls and follow-ups that are late. Level 1 emails the task's owner once;
 * level 2 (much later) emails the Supervisor and active Admins once. One email per person per run,
 * listing all their late tasks. Staff only: customers are never contacted.
 */
add_filter('pqt_crm_job_remind', function () {
	$set = pqt_crm_settings('assignment');
	if (empty($set['remind']) || !pqt_crm_office_open()) return true;
	global $wpdb;
	$t1 = max(1, (int) ($set['remind_after_h'] ?? 2));
	$t2 = max($t1 + 1, (int) ($set['escalate_after_h'] ?? 24));
	$tt = pqt_crm_table('crm_tasks');
	$lt = pqt_crm_table('crm_leads');
	$rows = $wpdb->get_results($wpdb->prepare(
		"SELECT t.id, t.owner_id, t.kind, t.due_at, t.note, l.id AS lead_id, l.name FROM $tt t JOIN $lt l ON l.id = t.lead_id
		 WHERE t.status = 'open' AND t.due_at < %s AND l.deleted_at IS NULL AND l.stage NOT IN ('booked','lost','closed','opted_out') ORDER BY t.due_at LIMIT 300",
		gmdate('Y-m-d H:i:s', time() - $t1 * HOUR_IN_SECONDS)));
	$sent = get_option('pqt_crm_reminded', []);
	$open_ids = array_map(fn($r) => (int) $r->id, $rows);
	$sent = array_intersect_key($sent, array_flip($open_ids)); // forget tasks that are done or gone
	$mine = []; $boss = [];
	foreach ($rows as $r) {
		$late = (time() - strtotime($r->due_at . ' UTC')) / HOUR_IN_SECONDS;
		$lvl = (int) ($sent[$r->id] ?? 0);
		if ($lvl < 1) { $mine[(int) $r->owner_id][] = $r; $sent[$r->id] = 1; }
		if ($late >= $t2 && $lvl < 2) { $boss[] = $r; $sent[$r->id] = 2; }
	}
	$line = function ($r) {
		$lead = pqt_crm_lead($r->lead_id);
		$when = wp_date('j M, g:i a', strtotime($r->due_at . ' UTC'), new DateTimeZone('Asia/Karachi'));
		return '- ' . ($lead ? pqt_crm_lead_ref($lead) . ' ' : '') . ($r->name ?: '(no name)') . ': ' . pqt_crm_label(pqt_crm_task_kinds(), $r->kind) . ", due $when\n  " . add_query_arg('id', (int) $r->lead_id, pqt_crm_url('lead'));
	};
	foreach ($mine as $oid => $list) {
		$acc = pqt_crm_account($oid);
		if (!$acc || $acc->status !== 'active') continue;
		$n = count($list);
		pqt_crm_mail($acc->email, $n === 1 ? 'A call is late' : "$n calls are late", "These customers are waiting for a call from you:\n\n" . implode("\n", array_map($line, $list)) . "\n\nOpen the lead, call the customer, then mark the task done.\nAll your tasks: " . pqt_crm_url('tasks'));
	}
	if ($boss) {
		$people = array_filter(pqt_crm_accounts(['active']), fn($a) => in_array($a->role, ['pqt_super', 'pqt_admin'], true));
		foreach ($people as $p) {
			$list = array_values(array_filter($boss, fn($r) => (int) $r->owner_id !== (int) $p->id || count($people) === 1));
			if (!$list) continue;
			$by = function ($r) use ($line) { $o = pqt_crm_account($r->owner_id); return $line($r) . "\n  Owner: " . ($o ? $o->display_name : 'nobody'); };
			pqt_crm_mail($p->email, count($list) . ' customer call(s) late by more than ' . $t2 . ' hours', "These calls are still not done:\n\n" . implode("\n", array_map($by, $list)) . "\n\nYou can call the customer yourself, or hand the lead to someone else.");
		}
	}
	update_option('pqt_crm_reminded', $sent, false);
	return true;
}, 10, 3);

/** Run a specific job right after the current response has been sent (near real-time webhooks). */
function pqt_crm_run_after_response($job_id) {
	static $ids = [];
	$ids[] = (int) $job_id;
	if (count($ids) > 1) return;
	add_action('shutdown', function () use (&$ids) {
		if (function_exists('litespeed_finish_request')) litespeed_finish_request();
		elseif (function_exists('fastcgi_finish_request')) fastcgi_finish_request();
		global $wpdb;
		$t = pqt_crm_table('crm_jobs');
		for ($i = 0; $i < count($ids) && $i < 20; $i++) { // a job may add the next one: message → AI answer → send
			$id = $ids[$i];
			$token = bin2hex(random_bytes(16));
			$wpdb->query($wpdb->prepare("UPDATE $t SET status = 'running', lock_token = %s, locked_until = %s, attempts = attempts + 1 WHERE id = %d AND status = 'queued' AND run_after <= %s", $token, gmdate('Y-m-d H:i:s', time() + 120), $id, gmdate('Y-m-d H:i:s')));
			$job = $wpdb->get_row($wpdb->prepare("SELECT * FROM $t WHERE lock_token = %s", $token));
			if ($job) pqt_crm_run_job($job); // if this request is cut off, the lease expires and the cron worker retries
		}
	}, 9999);
}

/* ---------- built-in jobs ---------- */

/** Daily clean-up, following Settings › Security. */
add_filter('pqt_crm_job_purge', function () {
	global $wpdb;
	$days = max(30, (int) (pqt_crm_settings('security')['log_retention_days'] ?? 365));
	$cut = fn($d) => gmdate('Y-m-d H:i:s', time() - $d * DAY_IN_SECONDS);
	$wpdb->query($wpdb->prepare('DELETE FROM ' . pqt_crm_table('activity') . ' WHERE created_at < %s', $cut($days)));
	$wpdb->query($wpdb->prepare('DELETE FROM ' . pqt_crm_table('crm_integration_log') . ' WHERE created_at < %s', $cut(90)));
	$wpdb->query($wpdb->prepare('UPDATE ' . pqt_crm_table('crm_webhook_events') . " SET payload = NULL WHERE received_at < %s AND payload IS NOT NULL", $cut(30))); // raw payloads hold personal data
	$wpdb->query($wpdb->prepare('DELETE FROM ' . pqt_crm_table('crm_webhook_events') . ' WHERE received_at < %s', $cut(180)));
	$wpdb->query($wpdb->prepare('DELETE FROM ' . pqt_crm_table('crm_jobs') . " WHERE status = 'done' AND finished_at < %s", $cut(14)));
	$wpdb->query($wpdb->prepare('DELETE FROM ' . pqt_crm_table('crm_sessions') . ' WHERE expires_at < %s OR revoked_at < %s', $cut(30), $cut(30)));
	$wpdb->query($wpdb->prepare('DELETE FROM ' . pqt_crm_table('crm_tokens') . ' WHERE expires_at < %s', $cut(30)));
	return true;
}, 10, 3);

/** Hourly health check: records problems so Settings › Security can show them. */
add_filter('pqt_crm_job_health', function () {
	global $wpdb;
	$dead = (int) $wpdb->get_var('SELECT COUNT(*) FROM ' . pqt_crm_table('crm_jobs') . " WHERE status = 'dead'");
	$fails = (int) $wpdb->get_var($wpdb->prepare('SELECT COUNT(*) FROM ' . pqt_crm_table('crm_integration_log') . ' WHERE ok = 0 AND created_at > %s', gmdate('Y-m-d H:i:s', time() - HOUR_IN_SECONDS)));
	update_option('pqt_crm_health', ['at' => time(), 'dead' => $dead, 'fails_1h' => $fails], false);
	if ($fails >= 10 || $dead >= 5) {
		$key = 'pqt_crm_health_mail_' . gmdate('Y-m-d');
		if (!get_transient($key) && ($o = pqt_crm_owner())) {
			set_transient($key, 1, DAY_IN_SECONDS);
			pqt_crm_mail($o->email, 'CRM automation needs attention', "Hello,\n\nIn the last hour the CRM recorded $fails failed calls to outside services, and $dead background jobs have stopped retrying.\n\nOpen CRM › Automation settings › Security & health to see what failed.\n\nPak Qurtuba CRM");
		}
	}
	return true;
}, 10, 3);

/* ---------- integration log ---------- */

/** Record a call to or from an outside service. Never pass tokens, keys or message bodies here. */
function pqt_crm_ilog($channel, $action, $ok, $http = 0, $error = '', $ref = '') {
	global $wpdb;
	$wpdb->insert(pqt_crm_table('crm_integration_log'), [
		'channel'    => substr($channel, 0, 20),
		'action'     => substr($action, 0, 40),
		'ok'         => $ok ? 1 : 0,
		'http_code'  => (int) $http,
		'error'      => mb_substr(preg_replace('/(access_token|token|key|secret)=[^&\s]+/i', '$1=***', (string) $error), 0, 500),
		'ref'        => mb_substr((string) $ref, 0, 190),
		'created_at' => pqt_crm_now(),
	]);
}

/** Queue numbers for the Security tab. */
function pqt_crm_queue_stats() {
	global $wpdb;
	$out = ['queued' => 0, 'running' => 0, 'dead' => 0, 'done' => 0];
	foreach ($wpdb->get_results('SELECT status, COUNT(*) n FROM ' . pqt_crm_table('crm_jobs') . ' GROUP BY status') as $r) $out[$r->status] = (int) $r->n;
	return $out;
}

/** Retry a dead job (Supervisor/Admin from Settings › Security). */
function pqt_crm_retry_job($id) {
	global $wpdb;
	return (bool) $wpdb->update(pqt_crm_table('crm_jobs'), ['status' => 'queued', 'attempts' => 0, 'run_after' => pqt_crm_now(), 'last_error' => '', 'finished_at' => null], ['id' => (int) $id, 'status' => 'dead']);
}
