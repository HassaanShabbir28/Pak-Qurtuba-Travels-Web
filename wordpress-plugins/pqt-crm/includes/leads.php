<?php
/**
 * Leads: the data layer for the sales pipeline.
 *
 * Tables (all with the WordPress prefix):
 *   pqt_crm_leads         one row per customer enquiry / opportunity
 *   pqt_crm_lead_events   full history of a lead: notes, stage changes, handovers, calls, messages
 *   pqt_crm_tasks         calls, follow-ups and tasks with a due time and an owner
 *   pqt_crm_conversations one thread per lead and channel (WhatsApp, Messenger, Instagram, email, chat)
 *   pqt_crm_messages      messages inside a conversation, with who sent them (customer, AI, staff, automation)
 *   pqt_crm_discoveries   outbound: public enquiries found by search/monitoring, before they are leads
 *   pqt_crm_suppression   opted-out phone numbers and emails (hashed): automation never contacts them
 *
 * Every write records who did it: a staff member, the AI assistant or the automation engine. Nothing
 * here invents customer data: fields stay empty until the customer or a team member provides them.
 *
 * @package PqtCrm
 */

defined('ABSPATH') || exit;

function pqt_crm_install_lead_tables() {
	global $wpdb;
	require_once ABSPATH . 'wp-admin/includes/upgrade.php';
	$c = $wpdb->get_charset_collate();
	dbDelta('CREATE TABLE ' . pqt_crm_table('crm_clicks') . " (
		day date NOT NULL,
		kind varchar(8) NOT NULL,
		path varchar(190) NOT NULL,
		place varchar(12) NOT NULL DEFAULT '',
		n int(10) unsigned NOT NULL DEFAULT 0,
		PRIMARY KEY  (day,kind,path,place)
	) $c;");

	dbDelta('CREATE TABLE ' . pqt_crm_table('crm_leads') . " (
		id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
		contact_id bigint(20) unsigned NOT NULL DEFAULT 0,
		name varchar(120) NOT NULL DEFAULT '',
		phone varchar(40) NOT NULL DEFAULT '',
		phone_norm varchar(20) NOT NULL DEFAULT '',
		email varchar(190) NOT NULL DEFAULT '',
		city varchar(80) NOT NULL DEFAULT '',
		country varchar(60) NOT NULL DEFAULT '',
		service varchar(30) NOT NULL DEFAULT '',
		package_ref varchar(190) NOT NULL DEFAULT '',
		travel_when varchar(80) NOT NULL DEFAULT '',
		departure_city varchar(80) NOT NULL DEFAULT '',
		pax_adults smallint(5) unsigned NOT NULL DEFAULT 0,
		pax_children smallint(5) unsigned NOT NULL DEFAULT 0,
		pax_infants smallint(5) unsigned NOT NULL DEFAULT 0,
		budget varchar(80) NOT NULL DEFAULT '',
		accommodation varchar(80) NOT NULL DEFAULT '',
		requirements text NULL,
		direction varchar(10) NOT NULL DEFAULT 'inbound',
		source varchar(30) NOT NULL DEFAULT 'manual',
		source_detail varchar(190) NOT NULL DEFAULT '',
		source_url varchar(500) NOT NULL DEFAULT '',
		campaign varchar(190) NOT NULL DEFAULT '',
		landing_page varchar(500) NOT NULL DEFAULT '',
		original_enquiry text NULL,
		stage varchar(30) NOT NULL DEFAULT 'captured',
		qualification varchar(30) NOT NULL DEFAULT 'new',
		priority varchar(10) NOT NULL DEFAULT 'normal',
		contact_pref varchar(20) NOT NULL DEFAULT '',
		consent_channels varchar(120) NOT NULL DEFAULT '',
		consent_at datetime NULL,
		consent_note varchar(255) NOT NULL DEFAULT '',
		opted_out tinyint(1) NOT NULL DEFAULT 0,
		opted_out_at datetime NULL,
		owner_id bigint(20) unsigned NOT NULL DEFAULT 0,
		assigned_at datetime NULL,
		ai_paused tinyint(1) NOT NULL DEFAULT 0,
		next_action_at datetime NULL,
		last_contact_at datetime NULL,
		closed_reason varchar(190) NOT NULL DEFAULT '',
		booking_value varchar(60) NOT NULL DEFAULT '',
		event_key varchar(120) NULL,
		discovery_id bigint(20) unsigned NOT NULL DEFAULT 0,
		created_by bigint(20) unsigned NOT NULL DEFAULT 0,
		created_kind varchar(12) NOT NULL DEFAULT 'human',
		created_at datetime NOT NULL,
		updated_at datetime NOT NULL,
		deleted_at datetime NULL,
		PRIMARY KEY  (id),
		UNIQUE KEY event_key (event_key),
		KEY contact_id (contact_id),
		KEY owner_id (owner_id),
		KEY stage (stage),
		KEY phone_norm (phone_norm),
		KEY email (email),
		KEY source (source),
		KEY created_at (created_at)
	) $c;");

	dbDelta('CREATE TABLE ' . pqt_crm_table('crm_lead_events') . " (
		id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
		lead_id bigint(20) unsigned NOT NULL,
		type varchar(30) NOT NULL,
		body text NULL,
		meta text NULL,
		actor_id bigint(20) unsigned NOT NULL DEFAULT 0,
		actor_kind varchar(12) NOT NULL DEFAULT 'human',
		actor_name varchar(100) NOT NULL DEFAULT '',
		created_at datetime NOT NULL,
		PRIMARY KEY  (id),
		KEY lead_id (lead_id)
	) $c;");

	dbDelta('CREATE TABLE ' . pqt_crm_table('crm_tasks') . " (
		id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
		lead_id bigint(20) unsigned NOT NULL DEFAULT 0,
		owner_id bigint(20) unsigned NOT NULL,
		kind varchar(20) NOT NULL DEFAULT 'follow_up',
		due_at datetime NOT NULL,
		note varchar(500) NOT NULL DEFAULT '',
		status varchar(12) NOT NULL DEFAULT 'open',
		created_by bigint(20) unsigned NOT NULL DEFAULT 0,
		created_kind varchar(12) NOT NULL DEFAULT 'human',
		created_at datetime NOT NULL,
		done_at datetime NULL,
		done_by bigint(20) unsigned NOT NULL DEFAULT 0,
		PRIMARY KEY  (id),
		KEY owner_status (owner_id,status),
		KEY lead_id (lead_id)
	) $c;");

	dbDelta('CREATE TABLE ' . pqt_crm_table('crm_conversations') . " (
		id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
		lead_id bigint(20) unsigned NOT NULL DEFAULT 0,
		channel varchar(20) NOT NULL,
		external_id varchar(190) NOT NULL DEFAULT '',
		wa_user varchar(190) NOT NULL DEFAULT '',
		status varchar(20) NOT NULL DEFAULT 'open',
		ai_paused tinyint(1) NOT NULL DEFAULT 0,
		window_until datetime NULL,
		last_message_at datetime NULL,
		last_body varchar(300) NOT NULL DEFAULT '',
		last_sender varchar(12) NOT NULL DEFAULT '',
		unread smallint(5) unsigned NOT NULL DEFAULT 0,
		created_at datetime NOT NULL,
		PRIMARY KEY  (id),
		KEY lead_id (lead_id),
		KEY channel_ext (channel,external_id),
		KEY channel_wa_user (channel,wa_user)
	) $c;");

	dbDelta('CREATE TABLE ' . pqt_crm_table('crm_wa_known') . " (
		who char(64) NOT NULL,
		source varchar(20) NOT NULL DEFAULT '',
		created_at datetime NOT NULL,
		PRIMARY KEY  (who)
	) $c;");

	dbDelta('CREATE TABLE ' . pqt_crm_table('crm_messages') . " (
		id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
		conversation_id bigint(20) unsigned NOT NULL,
		direction varchar(4) NOT NULL,
		sender_kind varchar(12) NOT NULL,
		sender_id bigint(20) unsigned NOT NULL DEFAULT 0,
		body text NULL,
		status varchar(20) NOT NULL DEFAULT 'logged',
		external_id varchar(190) NULL,
		error varchar(255) NOT NULL DEFAULT '',
		created_at datetime NOT NULL,
		PRIMARY KEY  (id),
		UNIQUE KEY external_id (external_id),
		KEY conversation_id (conversation_id)
	) $c;");

	dbDelta('CREATE TABLE ' . pqt_crm_table('crm_discoveries') . " (
		id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
		source varchar(40) NOT NULL DEFAULT 'manual',
		source_url varchar(500) NOT NULL DEFAULT '',
		url_hash char(64) NULL,
		author varchar(120) NOT NULL DEFAULT '',
		enquiry text NULL,
		published_at datetime NULL,
		keyword varchar(190) NOT NULL DEFAULT '',
		service varchar(30) NOT NULL DEFAULT '',
		travel_info varchar(255) NOT NULL DEFAULT '',
		relevance tinyint(3) unsigned NOT NULL DEFAULT 0,
		suggested_reply text NULL,
		channels varchar(190) NOT NULL DEFAULT '',
		eligibility varchar(30) NOT NULL DEFAULT 'review',
		status varchar(30) NOT NULL DEFAULT 'discovered',
		lead_id bigint(20) unsigned NOT NULL DEFAULT 0,
		found_by bigint(20) unsigned NOT NULL DEFAULT 0,
		found_kind varchar(12) NOT NULL DEFAULT 'human',
		reviewed_by bigint(20) unsigned NOT NULL DEFAULT 0,
		assigned_to bigint(20) unsigned NOT NULL DEFAULT 0,
		viewed_at datetime NULL,
		intent varchar(20) NOT NULL DEFAULT '',
		intent_reason varchar(255) NOT NULL DEFAULT '',
		signals varchar(500) NOT NULL DEFAULT '',
		note varchar(500) NOT NULL DEFAULT '',
		created_at datetime NOT NULL,
		updated_at datetime NOT NULL,
		PRIMARY KEY  (id),
		UNIQUE KEY url_hash (url_hash),
		KEY status (status),
		KEY assigned_to (assigned_to)
	) $c;");

	dbDelta('CREATE TABLE ' . pqt_crm_table('crm_contacts') . " (
		id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
		name varchar(120) NOT NULL DEFAULT '',
		phone varchar(40) NOT NULL DEFAULT '',
		phone_norm varchar(20) NOT NULL DEFAULT '',
		email varchar(190) NOT NULL DEFAULT '',
		city varchar(80) NOT NULL DEFAULT '',
		country varchar(60) NOT NULL DEFAULT '',
		created_at datetime NOT NULL,
		updated_at datetime NOT NULL,
		PRIMARY KEY  (id),
		KEY phone_norm (phone_norm),
		KEY email (email)
	) $c;");

	dbDelta('CREATE TABLE ' . pqt_crm_table('crm_suppression') . " (
		id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
		kind varchar(10) NOT NULL,
		value_hash char(64) NOT NULL,
		reason varchar(190) NOT NULL DEFAULT '',
		lead_id bigint(20) unsigned NOT NULL DEFAULT 0,
		created_at datetime NOT NULL,
		PRIMARY KEY  (id),
		UNIQUE KEY value_hash (value_hash)
	) $c;");
}

/* ---------- vocabularies ---------- */

/** Pipeline stages in order (spec: complete sales pipeline). key => [label, short help, group]. */
function pqt_crm_stages() {
	return [
		'captured'       => ['Lead captured', 'The enquiry is in the CRM.', 'new'],
		'eligibility'    => ['Contact checked', 'We know which channel we may use, or that none is allowed.', 'new'],
		'contacted'      => ['Contacted', 'A first message or call went out.', 'working'],
		'responded'      => ['Customer replied', 'The customer answered.', 'working'],
		'requirements'   => ['Requirements collected', 'Service, dates, passengers and budget are known.', 'working'],
		'qualified'      => ['Qualified', 'A genuine, interested customer.', 'working'],
		'assigned'       => ['With sales', 'A team member is handling it.', 'working'],
		'quoted'         => ['Quotation sent', 'A price was shared with the customer.', 'working'],
		'follow_up'      => ['Following up', 'Waiting for the customer\'s decision.', 'working'],
		'booking_pending'=> ['Booking pending', 'The customer agreed; booking is being confirmed.', 'working'],
		'booked'         => ['Booking confirmed', 'Confirmed by an authorized team member.', 'won'],
		'lost'           => ['Lost', 'The customer chose not to book.', 'closed'],
		'closed'         => ['Closed', 'Closed for another reason.', 'closed'],
		'opted_out'      => ['Opted out', 'The customer asked us not to contact them.', 'closed'],
	];
}

/** Qualification categories (spec section 19). */
function pqt_crm_qualifications() {
	return [
		'new'               => 'New enquiry',
		'interested'        => 'Interested prospect',
		'awaiting'          => 'Awaiting response',
		'partial'           => 'Requirements partly collected',
		'confirmed'         => 'Requirements confirmed',
		'ready_quote'       => 'Ready for quotation',
		'qualified'         => 'Qualified lead',
		'ready_consult'     => 'Ready for sales consultation',
		'ready_booking'     => 'Ready for booking',
		'not_interested'    => 'Not interested',
		'opted_out'         => 'Opted out',
	];
}

function pqt_crm_services() {
	return [
		'umrah'         => 'Umrah',
		'ramadan_umrah' => 'Ramadan Umrah',
		'hajj'          => 'Hajj',
		'flight_intl'   => 'International flight',
		'flight_dom'    => 'Domestic flight',
		'visa'          => 'Visa',
		'hotel'         => 'Hotel',
		'transport'     => 'Transport',
		'tour'          => 'Holiday / tour',
		'other'         => 'Other / not sure',
	];
}

/** Lead sources. key => [label, direction]. */
function pqt_crm_sources() {
	return [
		'website_form'   => ['Website form', 'inbound'],
		'chatbot'        => ['Website chatbot', 'inbound'],
		'whatsapp'       => ['WhatsApp', 'inbound'],
		'messenger'      => ['Facebook Messenger', 'inbound'],
		'instagram_dm'   => ['Instagram DM', 'inbound'],
		'social_comment' => ['Social media comment', 'inbound'],
		'google_ads'     => ['Google Ads', 'inbound'],
		'facebook_ads'   => ['Facebook Lead Ads', 'inbound'],
		'instagram_ads'  => ['Instagram Lead Ads', 'inbound'],
		'phone_call'     => ['Phone call', 'inbound'],
		'walk_in'        => ['Office visit', 'inbound'],
		'email'          => ['Email', 'inbound'],
		'referral'       => ['Referral', 'inbound'],
		'public_enquiry' => ['Public online enquiry', 'outbound'],
		'community'      => ['Community / partner', 'outbound'],
		'manual'         => ['Added by team', 'inbound'],
	];
}

function pqt_crm_channels() {
	return ['whatsapp' => 'WhatsApp', 'messenger' => 'Messenger', 'instagram' => 'Instagram', 'email' => 'Email', 'phone' => 'Phone call', 'chat' => 'Website chat', 'comment' => 'Public comment'];
}

/** Outbound discovery statuses (spec section 24). */
function pqt_crm_discovery_statuses() {
	return [
		'discovered' => 'Discovered',
		'relevant'   => 'Relevant',
		'irrelevant' => 'Irrelevant',
		'duplicate'  => 'Duplicate',
		'review'     => 'Awaiting review',
		'eligible'   => 'Eligible for outreach',
		'sent'       => 'Communication sent',
		'responded'  => 'Customer responded',
		'converted'  => 'Converted to lead',
		'closed'     => 'Closed',
		'rejected'   => 'Filtered out (advert or spam)',
	];
}

function pqt_crm_label($list, $key) {
	$v = $list[$key] ?? $key;
	return is_array($v) ? $v[0] : $v;
}

/* ---------- normalising and reading ---------- */

/** Phone in a comparable form: digits only, Pakistani 03xx and 923xx unified. */
function pqt_crm_norm_phone($p) {
	$d = preg_replace('/\D+/', '', (string) $p);
	if ($d === '') return '';
	if (strpos($d, '00') === 0) $d = substr($d, 2);
	if (strlen($d) === 11 && $d[0] === '0') $d = '92' . substr($d, 1);
	return substr($d, 0, 20);
}

function pqt_crm_lead($id) {
	global $wpdb;
	$id = (int) $id;
	return $id > 0 ? ($wpdb->get_row($wpdb->prepare('SELECT * FROM ' . pqt_crm_table('crm_leads') . ' WHERE id = %d AND deleted_at IS NULL', $id)) ?: null) : null;
}

/** Display reference, e.g. L-00042. */
function pqt_crm_lead_ref($lead) {
	return 'L-' . str_pad((string) (int) (is_object($lead) ? $lead->id : $lead), 5, '0', STR_PAD_LEFT);
}

function pqt_crm_lead_title($lead) {
	if ($lead->name !== '') return $lead->name;
	return pqt_crm_label(pqt_crm_services(), $lead->service ?: 'other') . ' enquiry';
}

/* ---------- permissions ---------- */

/** Full view (contact details, conversation): the owner, or anyone who sees all leads. */
function pqt_crm_can_view_lead($lead, $a = null) {
	$a = $a ?: pqt_crm_me();
	if (!$lead || !$a || !pqt_crm_can('pqt_access', $a)) return false;
	if (pqt_crm_can('pqt_view_all_leads', $a)) return true;
	if ((int) $lead->owner_id === (int) $a->id) return true;
	// Auto Leads Operators review unassigned outbound and automatic leads.
	return pqt_crm_can('pqt_auto_leads', $a) && !$lead->owner_id;
}

/** Change fields, stage, notes, tasks: same people as full view. */
function pqt_crm_can_edit_lead($lead, $a = null) {
	return pqt_crm_can_view_lead($lead, $a);
}

/**
 * Hand over / assign. The owner can pass their lead to anyone, with a comment. Managers and above
 * can assign any lead. Anyone who works leads can take an unassigned one.
 */
function pqt_crm_can_assign_lead($lead, $a = null) {
	$a = $a ?: pqt_crm_me();
	if (!$lead || !$a) return false;
	if (pqt_crm_can('pqt_assign_leads', $a)) return true;
	if (!pqt_crm_can('pqt_own_leads', $a)) return false;
	return (int) $lead->owner_id === (int) $a->id || !$lead->owner_id;
}

/** People a lead can be given to: every active account that works leads. */
function pqt_crm_lead_assignees() {
	return array_values(array_filter(pqt_crm_accounts(['active']), fn($x) => pqt_crm_can('pqt_own_leads', $x) && pqt_crm_has_password($x)));
}

/** Mask contact details for team members who only get the team overview. */
function pqt_crm_mask($value, $keep = 3) {
	$value = (string) $value;
	if ($value === '') return '';
	$len = mb_strlen($value);
	return $len <= $keep ? str_repeat('•', $len) : str_repeat('•', max(3, $len - $keep)) . mb_substr($value, -$keep);
}

/* ---------- events (history) ---------- */

/**
 * Add to a lead's history. $kind: human | ai | automation. For humans the actor is the signed-in
 * person unless given; AI and automation never borrow an employee's name.
 */
function pqt_crm_lead_event($lead_id, $type, $body = '', array $meta = [], $kind = 'human', $actor_id = null) {
	global $wpdb;
	$name = '';
	if ($kind === 'human') {
		if ($actor_id === null) {
			$me = pqt_crm_me();
			$actor_id = $me ? (int) $me->id : 0;
			$name = $me ? $me->display_name : '';
		} else {
			$x = pqt_crm_account($actor_id);
			$name = $x ? $x->display_name : '';
		}
	} else {
		$actor_id = 0;
		$name = $kind === 'ai' ? 'AI assistant' : 'Automation';
	}
	$wpdb->insert(pqt_crm_table('crm_lead_events'), [
		'lead_id'    => (int) $lead_id,
		'type'       => substr($type, 0, 30),
		'body'       => mb_substr(wp_strip_all_tags((string) $body), 0, 5000),
		'meta'       => $meta ? wp_json_encode($meta) : null,
		'actor_id'   => (int) $actor_id,
		'actor_kind' => $kind,
		'actor_name' => mb_substr($name, 0, 100),
		'created_at' => pqt_crm_now(),
	]);
}

function pqt_crm_lead_events($lead_id, $limit = 200) {
	global $wpdb;
	return $wpdb->get_results($wpdb->prepare('SELECT * FROM ' . pqt_crm_table('crm_lead_events') . ' WHERE lead_id = %d ORDER BY id DESC LIMIT %d', $lead_id, $limit));
}

function pqt_crm_touch_lead($id, array $fields = []) {
	global $wpdb;
	$fields['updated_at'] = pqt_crm_now();
	return false !== $wpdb->update(pqt_crm_table('crm_leads'), $fields, ['id' => (int) $id]);
}

/* ---------- suppression (opt-out) ---------- */

function pqt_crm_suppress_hash($kind, $value) {
	$value = $kind === 'phone' ? pqt_crm_norm_phone($value) : strtolower(trim((string) $value));
	return $value === '' ? '' : hash_hmac('sha256', $kind . '|' . $value, wp_salt('auth'));
}

function pqt_crm_is_suppressed($phone = '', $email = '') {
	global $wpdb;
	$hashes = array_filter([pqt_crm_suppress_hash('phone', $phone), pqt_crm_suppress_hash('email', $email)]);
	if (!$hashes) return false;
	$in = implode(',', array_fill(0, count($hashes), '%s'));
	return (bool) $wpdb->get_var($wpdb->prepare('SELECT id FROM ' . pqt_crm_table('crm_suppression') . " WHERE value_hash IN ($in) LIMIT 1", array_values($hashes)));
}

function pqt_crm_suppress($lead, $reason) {
	global $wpdb;
	foreach (['phone' => $lead->phone, 'email' => $lead->email] as $k => $v) {
		$h = pqt_crm_suppress_hash($k, $v);
		if ($h) $wpdb->query($wpdb->prepare('INSERT IGNORE INTO ' . pqt_crm_table('crm_suppression') . ' (kind, value_hash, reason, lead_id, created_at) VALUES (%s, %s, %s, %d, %s)', $k, $h, mb_substr($reason, 0, 190), $lead->id, pqt_crm_now()));
	}
}

/* ---------- contacts: one record per person, shared by all their leads ---------- */

/**
 * Find the person by phone or email, or create them. Fills empty fields, never overwrites.
 * Returns the contact id (0 when there is nothing to identify the person by).
 */
function pqt_crm_contact_for($name, $phone, $email, $city = '', $country = '') {
	global $wpdb;
	$t = pqt_crm_table('crm_contacts');
	$pn = pqt_crm_norm_phone($phone);
	$em = strtolower(trim((string) $email));
	if ($pn === '' && $em === '') return 0;
	$c = null;
	if ($pn !== '') $c = $wpdb->get_row($wpdb->prepare("SELECT * FROM $t WHERE phone_norm = %s ORDER BY id LIMIT 1", $pn));
	if (!$c && $em !== '') $c = $wpdb->get_row($wpdb->prepare("SELECT * FROM $t WHERE email = %s ORDER BY id LIMIT 1", $em));
	$now = pqt_crm_now();
	if ($c) {
		$fill = [];
		foreach (['name' => $name, 'phone' => $phone, 'email' => $em, 'city' => $city, 'country' => $country] as $k => $v) if ($c->$k === '' && (string) $v !== '') $fill[$k] = mb_substr((string) $v, 0, 190);
		if (isset($fill['phone'])) $fill['phone_norm'] = $pn;
		if ($fill) { $fill['updated_at'] = $now; $wpdb->update($t, $fill, ['id' => $c->id]); }
		return (int) $c->id;
	}
	$wpdb->insert($t, ['name' => mb_substr((string) $name, 0, 120), 'phone' => mb_substr((string) $phone, 0, 40), 'phone_norm' => $pn, 'email' => $em, 'city' => mb_substr((string) $city, 0, 80), 'country' => mb_substr((string) $country, 0, 60), 'created_at' => $now, 'updated_at' => $now]);
	return (int) $wpdb->insert_id;
}

/** Every lead of the same person (for the lead page). */
function pqt_crm_contact_leads($contact_id, $except = 0) {
	global $wpdb;
	if (!$contact_id) return [];
	return $wpdb->get_results($wpdb->prepare('SELECT * FROM ' . pqt_crm_table('crm_leads') . ' WHERE contact_id = %d AND id <> %d AND deleted_at IS NULL ORDER BY id DESC LIMIT 20', $contact_id, $except));
}

/* ---------- capture: the single entry point for every source ---------- */

/** Open (not closed) lead with the same phone or email, created in the last 120 days. */
function pqt_crm_find_duplicate($phone, $email, $except = 0) {
	global $wpdb;
	$pn = pqt_crm_norm_phone($phone);
	$em = strtolower(trim((string) $email));
	if ($pn === '' && $em === '') return null;
	$t = pqt_crm_table('crm_leads');
	$since = gmdate('Y-m-d H:i:s', time() - 120 * DAY_IN_SECONDS);
	$where = [];
	$args = [];
	if ($pn !== '') { $where[] = 'phone_norm = %s'; $args[] = $pn; }
	if ($em !== '') { $where[] = 'email = %s'; $args[] = $em; }
	$args[] = $since;
	$args[] = (int) $except;
	return $wpdb->get_row($wpdb->prepare("SELECT * FROM $t WHERE (" . implode(' OR ', $where) . ") AND created_at > %s AND id <> %d AND deleted_at IS NULL AND stage NOT IN ('lost','closed','opted_out','booked') ORDER BY id DESC LIMIT 1", $args)) ?: null;
}

/**
 * Create a lead, or add to an existing open lead for the same person.
 *
 * Used by the manual form now, and later by website forms, the chatbot, ad webhooks and messaging.
 * $d keys: name, phone, email, city, country, service, package_ref, travel_when, departure_city,
 * pax_adults, pax_children, pax_infants, budget, accommodation, requirements, source, source_detail,
 * source_url, campaign, landing_page, original_enquiry, contact_pref, consent_channels, consent_note,
 * priority, owner_id, event_key (idempotency: the same webhook event never makes two leads), discovery_id.
 *
 * @param string $kind human | automation | ai
 * @return array [lead_id, 'created'|'merged'|'exists'] or [0, error message]
 */
function pqt_crm_capture_lead(array $d, $kind = 'human') {
	global $wpdb;
	$t = pqt_crm_table('crm_leads');
	$s = fn($k, $max = 190) => mb_substr(sanitize_text_field((string) ($d[$k] ?? '')), 0, $max);

	$key = $s('event_key', 120);
	if ($key !== '') {
		$seen = (int) $wpdb->get_var($wpdb->prepare("SELECT id FROM $t WHERE event_key = %s", $key));
		if ($seen) return [$seen, 'exists'];
	}

	$sources = pqt_crm_sources();
	$source = isset($sources[$d['source'] ?? '']) ? $d['source'] : 'manual';
	$service = isset(pqt_crm_services()[$d['service'] ?? '']) ? $d['service'] : '';
	$phone = $s('phone', 40);
	$email = strtolower(sanitize_email((string) ($d['email'] ?? '')));
	$enquiry = mb_substr(sanitize_textarea_field((string) ($d['original_enquiry'] ?? '')), 0, 5000);
	$req = mb_substr(sanitize_textarea_field((string) ($d['requirements'] ?? '')), 0, 5000);
	$name = $s('name', 120);
	if ($name === '' && $phone === '' && $email === '' && $enquiry === '' && $req === '') return [0, 'Please add at least a name, phone, email or the enquiry text.'];

	// Two events for the same new person can arrive at the same moment (e.g. a form and a WhatsApp
	// message). A short lock on the person's phone/email makes find-or-create happen one at a time.
	$lock = 'pqt_lead_' . md5(pqt_crm_norm_phone($phone) . '|' . $email);
	$locked = ($phone !== '' || $email !== '') ? (bool) $wpdb->get_var($wpdb->prepare('SELECT GET_LOCK(%s, 10)', $lock)) : false;
	try {
		return pqt_crm_capture_locked($d, $kind, compact('key', 'source', 'service', 'phone', 'email', 'enquiry', 'req', 'name', 's'));
	} finally {
		if ($locked) $wpdb->query($wpdb->prepare('SELECT RELEASE_LOCK(%s)', $lock));
	}
}

/** The find-or-create part of pqt_crm_capture_lead(), run under the person's lock. */
function pqt_crm_capture_locked(array $d, $kind, array $v) {
	global $wpdb;
	extract($v); // phpcs:ignore -- key, source, service, phone, email, enquiry, req, name, s
	$t = pqt_crm_table('crm_leads');
	$sources = pqt_crm_sources();
	$me = $kind === 'human' ? pqt_crm_me() : null;
	$dup = pqt_crm_find_duplicate($phone, $email);
	if ($dup) {
		$text = 'Same customer enquired again via ' . pqt_crm_label($sources, $source) . ($s('source_detail') !== '' ? ' (' . $s('source_detail') . ')' : '') . '.';
		if ($enquiry !== '') $text .= "\n\n" . $enquiry;
		pqt_crm_lead_event($dup->id, 'repeat', $text, array_filter(['source' => $source, 'detail' => $s('source_detail'), 'campaign' => $s('campaign')]), $kind);
		$fill = [];
		foreach (['name', 'city', 'travel_when', 'budget', 'departure_city'] as $f) if ($dup->$f === '' && $s($f) !== '') $fill[$f] = $s($f);
		if (!$dup->service && $service) $fill['service'] = $service;
		// Make sure someone notices: the owner gets a call-back task (which also lifts the lead to the
		// top of the list); an unassigned lead is lifted to the top of Unassigned.
		$owner_acc = $dup->owner_id ? pqt_crm_account($dup->owner_id) : null;
		if ($owner_acc && $owner_acc->status === 'active') {
			$open_cb = (int) $wpdb->get_var($wpdb->prepare('SELECT COUNT(*) FROM ' . pqt_crm_table('crm_tasks') . " WHERE lead_id = %d AND owner_id = %d AND status = 'open' AND kind = 'callback'", $dup->id, $dup->owner_id));
			if (!$open_cb) pqt_crm_add_task($dup->id, $dup->owner_id, 'callback', pqt_crm_now(), 'Customer asked again via ' . pqt_crm_label($sources, $source) . ($s('source_detail') !== '' ? ' (' . $s('source_detail') . ')' : '') . ': call back.', $kind === 'human' ? 'human' : 'automation');
		} else {
			$fill['next_action_at'] = pqt_crm_now();
		}
		pqt_crm_touch_lead($dup->id, $fill);
		if ($key !== '' && !$dup->event_key) pqt_crm_touch_lead($dup->id, ['event_key' => $key]);
		return [(int) $dup->id, 'merged'];
	}

	$now = pqt_crm_now();
	$owner = (int) ($d['owner_id'] ?? 0);
	$suppressed = pqt_crm_is_suppressed($phone, $email);
	$row = [
		'contact_id'       => pqt_crm_contact_for($name, $phone, $email, $s('city', 80), $s('country', 60)),
		'name'             => $name,
		'phone'            => $phone,
		'phone_norm'       => pqt_crm_norm_phone($phone),
		'email'            => $email,
		'city'             => $s('city', 80),
		'country'          => $s('country', 60),
		'service'          => $service,
		'package_ref'      => $s('package_ref'),
		'travel_when'      => $s('travel_when', 80),
		'departure_city'   => $s('departure_city', 80),
		'pax_adults'       => min(500, absint($d['pax_adults'] ?? 0)),
		'pax_children'     => min(500, absint($d['pax_children'] ?? 0)),
		'pax_infants'      => min(500, absint($d['pax_infants'] ?? 0)),
		'budget'           => $s('budget', 80),
		'accommodation'    => $s('accommodation', 80),
		'requirements'     => $req,
		'direction'        => $sources[$source][1],
		'source'           => $source,
		'source_detail'    => $s('source_detail'),
		'source_url'       => esc_url_raw((string) ($d['source_url'] ?? '')),
		'campaign'         => $s('campaign'),
		'landing_page'     => esc_url_raw((string) ($d['landing_page'] ?? '')),
		'original_enquiry' => $enquiry,
		'stage'            => $suppressed ? 'opted_out' : 'captured',
		'qualification'    => $suppressed ? 'opted_out' : 'new',
		'priority'         => in_array($d['priority'] ?? '', ['low', 'normal', 'high'], true) ? $d['priority'] : 'normal',
		'contact_pref'     => isset(pqt_crm_channels()[$d['contact_pref'] ?? '']) ? $d['contact_pref'] : '',
		'consent_channels' => implode(',', array_intersect(array_map('sanitize_key', (array) ($d['consent_channels'] ?? [])), array_keys(pqt_crm_channels()))),
		'consent_note'     => $s('consent_note', 255),
		'opted_out'        => $suppressed ? 1 : 0,
		'owner_id'         => $owner,
		'assigned_at'      => $owner ? $now : null,
		'event_key'        => $key !== '' ? $key : null,
		'discovery_id'     => absint($d['discovery_id'] ?? 0),
		'created_by'       => $me ? (int) $me->id : 0,
		'created_kind'     => $kind,
		'created_at'       => $now,
		'updated_at'       => $now,
	];
	if ($row['consent_channels'] !== '') $row['consent_at'] = $now;
	if (!$wpdb->insert($t, $row)) return [0, 'The lead could not be saved. Please try again.'];
	$id = (int) $wpdb->insert_id;

	pqt_crm_lead_event($id, 'created', 'Lead created from ' . pqt_crm_label($sources, $source) . ($row['source_detail'] ? ' (' . $row['source_detail'] . ')' : '') . '.', [], $kind);
	if ($suppressed) pqt_crm_lead_event($id, 'system', 'This phone or email opted out before. Automatic messages are blocked for this lead.', [], 'automation');
	if ($owner) {
		$o = pqt_crm_account($owner);
		pqt_crm_lead_event($id, 'assign', 'Assigned to ' . ($o ? $o->display_name : 'a team member') . '.', ['to' => $owner], $kind);
	} elseif ($kind !== 'human') {
		pqt_crm_auto_assign($id);
	}
	if ($kind === 'human') pqt_crm_log('lead_add', pqt_crm_lead_ref($id) . ' ' . ($name ?: 'new lead'));
	do_action('pqt_crm_lead_captured', $id, $kind);
	return [$id, 'created'];
}

/* ---------- assignment ---------- */

/**
 * Give a lead to someone, with a comment. Records who handed it over, or that automation did.
 */
function pqt_crm_assign_lead($lead, $to, $comment = '', $kind = 'human') {
	$to_acc = $to ? pqt_crm_account($to) : null;
	if ($to && (!$to_acc || $to_acc->status !== 'active' || !pqt_crm_can('pqt_own_leads', $to_acc))) return 'That person cannot receive leads.';
	if ((int) $lead->owner_id === (int) $to) return 'The lead is already with that person.';
	$from = $lead->owner_id ? pqt_crm_account($lead->owner_id) : null;
	$fields = ['owner_id' => (int) $to, 'assigned_at' => $to ? pqt_crm_now() : null];
	if ($to && in_array($lead->stage, ['captured', 'eligibility', 'qualified'], true)) $fields['stage'] = 'assigned';
	pqt_crm_touch_lead($lead->id, $fields);
	$text = $to ? ($from ? 'Handed over from ' . $from->display_name . ' to ' . $to_acc->display_name . '.' : 'Assigned to ' . $to_acc->display_name . '.') : 'Moved back to unassigned.';
	if ($comment !== '') $text .= "\n\n" . $comment;
	pqt_crm_lead_event($lead->id, 'assign', $text, ['from' => (int) $lead->owner_id, 'to' => (int) $to], $kind);
	if ($kind === 'human') pqt_crm_log('lead_assign', pqt_crm_lead_ref($lead) . ': ' . ($to_acc ? 'to ' . $to_acc->display_name : 'unassigned') . ($comment !== '' ? ' (' . mb_substr($comment, 0, 120) . ')' : ''), (int) $to);
	do_action('pqt_crm_lead_assigned', (int) $lead->id, (int) $to, $kind);
	return '';
}

/**
 * When someone leaves (deactivated or moved to the Bin), their open leads go to an active Admin,
 * so no lead is left with a person who cannot work on it. With no Admin, they become unassigned.
 * Returns how many leads were moved.
 */
function pqt_crm_hand_back_leads($account_id) {
	global $wpdb;
	$account_id = (int) $account_id;
	if (!$account_id) return 0;
	$acc = pqt_crm_table('crm_accounts');
	$admin = (int) $wpdb->get_var($wpdb->prepare("SELECT id FROM $acc WHERE role = 'pqt_admin' AND status = 'active' AND id <> %d ORDER BY id LIMIT 1", $account_id));
	$t = pqt_crm_table('crm_leads');
	$ids = $wpdb->get_col($wpdb->prepare("SELECT id FROM $t WHERE owner_id = %d AND deleted_at IS NULL AND stage NOT IN ('booked','lost','closed','opted_out')", $account_id));
	$gone = pqt_crm_account($account_id);
	$who = $gone ? $gone->display_name : 'A former member';
	$n = 0;
	foreach ($ids as $id) {
		$lead = pqt_crm_lead((int) $id);
		if (!$lead) continue;
		$note = $who . ' no longer works in the CRM, so this lead was moved automatically.';
		if ($admin) $err = pqt_crm_assign_lead($lead, $admin, $note, 'automation');
		else $err = pqt_crm_assign_lead($lead, 0, $note, 'automation');
		if ($err === '') $n++;
	}
	return $n;
}

/** Automatic assignment for leads that arrive without an owner, following Settings > Assignment. */
function pqt_crm_auto_assign($lead_id) {
	$lead = pqt_crm_lead($lead_id);
	if (!$lead || $lead->owner_id || $lead->opted_out) return;
	$set = pqt_crm_settings('assignment');
	$strategy = $set['strategy'] ?? 'manual';
	if ($strategy === 'manual') return;

	// The same customer's earlier lead keeps its owner (existing customer ownership).
	global $wpdb;
	$t = pqt_crm_table('crm_leads');
	if ($lead->phone_norm !== '' || $lead->email !== '') {
		$prev = (int) $wpdb->get_var($wpdb->prepare("SELECT owner_id FROM $t WHERE id <> %d AND owner_id > 0 AND deleted_at IS NULL AND ((phone_norm <> '' AND phone_norm = %s) OR (email <> '' AND email = %s)) ORDER BY id DESC LIMIT 1", $lead->id, $lead->phone_norm, $lead->email));
		$pa = $prev ? pqt_crm_account($prev) : null;
		if ($pa && $pa->status === 'active') {
			pqt_crm_assign_lead($lead, $prev, 'Returning customer: given to the person who handled them before.', 'automation');
			return;
		}
	}

	$pool = array_map('intval', (array) ($set['pool'] ?? []));
	if ($strategy === 'admins') $people = array_values(array_filter(pqt_crm_lead_assignees(), fn($a) => $a->role === 'pqt_admin' && $a->status === 'active' && empty(($set['away'] ?? [])[$a->id])));
	else $people = array_values(array_filter(pqt_crm_lead_assignees(), fn($a) => in_array((int) $a->id, $pool, true) && empty(($set['away'] ?? [])[$a->id])));
	if ($strategy === 'service' && $lead->service) {
		$spec = array_map('intval', (array) (($set['specialists'] ?? [])[$lead->service] ?? []));
		$match = array_values(array_filter($people, fn($a) => in_array((int) $a->id, $spec, true)));
		if ($match) $people = $match;
	}
	if (!$people) {
		$def = (int) ($set['default_owner'] ?? 0);
		if ($def) pqt_crm_assign_lead($lead, $def, 'Nobody in the assignment list is available: given to the default person.', 'automation');
		return;
	}
	// Round robin: the person who received an automatic lead longest ago.
	$last = get_option('pqt_crm_rr_last', []);
	usort($people, fn($a, $b) => ($last[$a->id] ?? 0) <=> ($last[$b->id] ?? 0));
	$pick = $people[0];
	$last[$pick->id] = time();
	update_option('pqt_crm_rr_last', $last, false);
	pqt_crm_assign_lead($lead, $pick->id, $strategy === 'service' ? 'Automatic assignment by service.' : ($strategy === 'admins' ? 'Automatic assignment: Admins in turn.' : 'Automatic assignment (round robin).'), 'automation');
}

/* ---------- lists and counts ---------- */

/**
 * Leads for the list screen. $f: view (all|mine|unassigned|inbound|outbound|qualified|closed),
 * q, source, stage, service, owner, from, to. Team overview rows are returned for everyone; the
 * template masks contact details the viewer may not see.
 */
function pqt_crm_lead_list(array $f, $limit = 50, $page = 1, &$total = null) {
	global $wpdb;
	$me = pqt_crm_me();
	$t = pqt_crm_table('crm_leads');
	$w = ['deleted_at IS NULL'];
	$a = [];
	$view = $f['view'] ?? 'all';
	if ($view === 'mine') { $w[] = 'owner_id = %d'; $a[] = $me->id; }
	if ($view === 'unassigned') $w[] = 'owner_id = 0';
	if ($view === 'inbound') $w[] = "direction = 'inbound'";
	if ($view === 'outbound') $w[] = "direction = 'outbound'";
	if ($view === 'qualified') $w[] = "qualification IN ('qualified','ready_quote','ready_consult','ready_booking')";
	if ($view === 'booked') $w[] = "stage = 'booked'";
	elseif ($view === 'closed') $w[] = "stage IN ('lost','closed','opted_out')";
	elseif ($view !== 'all') $w[] = "stage NOT IN ('booked','lost','closed','opted_out')";
	foreach (['source', 'stage', 'service'] as $k) {
		if (!empty($f[$k])) { $w[] = "$k = %s"; $a[] = $f[$k]; }
	}
	if (!empty($f['owner'])) { $w[] = 'owner_id = %d'; $a[] = (int) $f['owner']; }
	if (!empty($f['from'])) { $w[] = 'created_at >= %s'; $a[] = $f['from'] . ' 00:00:00'; }
	if (!empty($f['to'])) { $w[] = 'created_at <= %s'; $a[] = $f['to'] . ' 23:59:59'; }
	if (!empty($f['q'])) {
		$q = '%' . $wpdb->esc_like($f['q']) . '%';
		$full = pqt_crm_can('pqt_view_all_leads');
		// People without full access can search by name and enquiry, not by other people's contact details.
		if ($full) { $w[] = '(name LIKE %s OR phone LIKE %s OR email LIKE %s OR original_enquiry LIKE %s OR city LIKE %s)'; array_push($a, $q, $q, $q, $q, $q); }
		else { $w[] = '(name LIKE %s OR original_enquiry LIKE %s OR ((phone LIKE %s OR email LIKE %s) AND owner_id = %d))'; array_push($a, $q, $q, $q, $q, $me->id); }
	}
	$where = implode(' AND ', $w);
	$total = (int) $wpdb->get_var($a ? $wpdb->prepare("SELECT COUNT(*) FROM $t WHERE $where", $a) : "SELECT COUNT(*) FROM $t WHERE $where");
	$a[] = (int) $limit;
	$a[] = max(0, ((int) $page - 1) * (int) $limit);
	return $wpdb->get_results($wpdb->prepare("SELECT * FROM $t WHERE $where ORDER BY (next_action_at IS NULL), next_action_at, id DESC LIMIT %d OFFSET %d", $a));
}

/** Simple counts for tabs and the overview. */
function pqt_crm_lead_counts($owner = 0) {
	global $wpdb;
	$t = pqt_crm_table('crm_leads');
	$open = "deleted_at IS NULL AND stage NOT IN ('booked','lost','closed','opted_out')";
	$o = $owner ? $wpdb->prepare(' AND owner_id = %d', $owner) : '';
	return [
		'open'       => (int) $wpdb->get_var("SELECT COUNT(*) FROM $t WHERE $open$o"),
		'unassigned' => (int) $wpdb->get_var("SELECT COUNT(*) FROM $t WHERE $open AND owner_id = 0"),
		'inbound'    => (int) $wpdb->get_var("SELECT COUNT(*) FROM $t WHERE $open AND direction = 'inbound'$o"),
		'outbound'   => (int) $wpdb->get_var("SELECT COUNT(*) FROM $t WHERE $open AND direction = 'outbound'$o"),
		'qualified'  => (int) $wpdb->get_var("SELECT COUNT(*) FROM $t WHERE $open AND qualification IN ('qualified','ready_quote','ready_consult','ready_booking')$o"),
		'booked'     => (int) $wpdb->get_var("SELECT COUNT(*) FROM $t WHERE deleted_at IS NULL AND stage = 'booked'$o"),
		'today'      => (int) $wpdb->get_var($wpdb->prepare("SELECT COUNT(*) FROM $t WHERE deleted_at IS NULL AND created_at >= %s$o", gmdate('Y-m-d 00:00:00'))),
	];
}

/* ---------- tasks ---------- */

function pqt_crm_add_task($lead_id, $owner_id, $kind, $due_gmt, $note, $by_kind = 'human') {
	global $wpdb;
	$me = pqt_crm_me();
	$wpdb->insert(pqt_crm_table('crm_tasks'), [
		'lead_id'      => (int) $lead_id,
		'owner_id'     => (int) $owner_id,
		'kind'         => in_array($kind, ['call', 'follow_up', 'task', 'callback'], true) ? $kind : 'task',
		'due_at'       => $due_gmt,
		'note'         => mb_substr((string) $note, 0, 500),
		'created_by'   => $me ? (int) $me->id : 0,
		'created_kind' => $by_kind,
		'created_at'   => pqt_crm_now(),
	]);
	if ($lead_id) pqt_crm_refresh_next_action($lead_id);
	return (int) $wpdb->insert_id;
}

function pqt_crm_refresh_next_action($lead_id) {
	global $wpdb;
	$next = $wpdb->get_var($wpdb->prepare('SELECT MIN(due_at) FROM ' . pqt_crm_table('crm_tasks') . " WHERE lead_id = %d AND status = 'open'", $lead_id));
	pqt_crm_touch_lead($lead_id, ['next_action_at' => $next ?: null]);
}

function pqt_crm_task_kinds() {
	return ['call' => 'Call', 'callback' => 'Customer-requested callback', 'follow_up' => 'Follow-up', 'task' => 'Task'];
}

/** Open tasks for one person, or (owner 0 and $all) for everyone. */
function pqt_crm_tasks_for($owner_id, $status = 'open', $limit = 200) {
	global $wpdb;
	$t = pqt_crm_table('crm_tasks');
	if ($owner_id) return $wpdb->get_results($wpdb->prepare("SELECT * FROM $t WHERE owner_id = %d AND status = %s ORDER BY due_at LIMIT %d", $owner_id, $status, $limit));
	return $wpdb->get_results($wpdb->prepare("SELECT * FROM $t WHERE status = %s ORDER BY due_at LIMIT %d", $status, $limit));
}

function pqt_crm_lead_tasks($lead_id) {
	global $wpdb;
	return $wpdb->get_results($wpdb->prepare('SELECT * FROM ' . pqt_crm_table('crm_tasks') . " WHERE lead_id = %d ORDER BY status = 'open' DESC, due_at", $lead_id));
}

/* ---------- conversations ---------- */

function pqt_crm_conversation_for($lead_id, $channel) {
	global $wpdb;
	$t = pqt_crm_table('crm_conversations');
	$c = $wpdb->get_row($wpdb->prepare("SELECT * FROM $t WHERE lead_id = %d AND channel = %s ORDER BY id DESC LIMIT 1", $lead_id, $channel));
	if ($c) return $c;
	$wpdb->insert($t, ['lead_id' => (int) $lead_id, 'channel' => $channel, 'created_at' => pqt_crm_now()]);
	return $wpdb->get_row($wpdb->prepare("SELECT * FROM $t WHERE id = %d", $wpdb->insert_id));
}

/**
 * Store a message. $sender: customer | human | ai | automation. $status: logged (written down by
 * staff, e.g. a phone call or a WhatsApp sent from the phone), simulated (test mode), queued, sent,
 * delivered, read, failed, received. $external_id makes webhook deliveries idempotent.
 */
function pqt_crm_add_message($conv, $direction, $sender, $body, $status = 'logged', $external_id = null, $sender_id = 0) {
	global $wpdb;
	$t = pqt_crm_table('crm_messages');
	// INSERT IGNORE + the UNIQUE external_id: a webhook delivered twice, even at the same moment, is stored once.
	$wpdb->query($wpdb->prepare(
		"INSERT IGNORE INTO $t (conversation_id, direction, sender_kind, sender_id, body, status, external_id, created_at) VALUES (%d, %s, %s, %d, %s, %s, " . ($external_id === null ? 'NULL' : '%s') . ', %s)',
		array_values(array_filter([(int) $conv->id, $direction === 'in' ? 'in' : 'out', $sender, (int) $sender_id, mb_substr((string) $body, 0, 5000), $status, $external_id, pqt_crm_now()], fn($x) => $x !== null))
	));
	$id = (int) $wpdb->insert_id;
	if (!$id) return $external_id !== null ? (int) $wpdb->get_var($wpdb->prepare("SELECT id FROM $t WHERE external_id = %s", $external_id)) : 0;
	$upd = ['last_message_at' => pqt_crm_now(), 'last_body' => mb_substr((string) $body, 0, 300), 'last_sender' => $sender];
	if ($direction === 'in') {
		$upd['unread'] = (int) $conv->unread + 1;
		if (in_array($conv->channel, ['whatsapp', 'messenger', 'instagram'], true)) $upd['window_until'] = gmdate('Y-m-d H:i:s', time() + DAY_IN_SECONDS);
	}
	$wpdb->update(pqt_crm_table('crm_conversations'), $upd, ['id' => (int) $conv->id]);
	if ($conv->lead_id) pqt_crm_touch_lead($conv->lead_id, ['last_contact_at' => pqt_crm_now()]);
	return $id;
}

function pqt_crm_lead_messages($lead_id) {
	global $wpdb;
	return $wpdb->get_results($wpdb->prepare('SELECT m.*, c.channel FROM ' . pqt_crm_table('crm_messages') . ' m JOIN ' . pqt_crm_table('crm_conversations') . ' c ON c.id = m.conversation_id WHERE c.lead_id = %d ORDER BY m.id', $lead_id));
}

/** Conversations the viewer may open, newest first. */
function pqt_crm_inbox($channel = '', $limit = 100) {
	global $wpdb;
	$me = pqt_crm_me();
	$c = pqt_crm_table('crm_conversations');
	$l = pqt_crm_table('crm_leads');
	$w = ['l.deleted_at IS NULL'];
	$a = [];
	if (!pqt_crm_can('pqt_view_all_leads')) { $w[] = 'l.owner_id = %d'; $a[] = $me->id; }
	if ($channel !== '') { $w[] = 'c.channel = %s'; $a[] = $channel; }
	$a[] = (int) $limit;
	return $wpdb->get_results($wpdb->prepare("SELECT c.*, l.name, l.service, l.owner_id, l.ai_paused AS lead_ai_paused, l.opted_out
		FROM $c c JOIN $l l ON l.id = c.lead_id WHERE " . implode(' AND ', $w) . ' AND c.last_message_at IS NOT NULL ORDER BY c.last_message_at DESC LIMIT %d', $a));
}

/* ---------- contact eligibility ---------- */

/**
 * Which channels automation may use for this lead, and why not for the others. Staff can still
 * call or reply by hand; this decides only automatic messages.
 *
 * @return array channel => [bool allowed, reason]
 */
function pqt_crm_eligibility($lead) {
	$out = [];
	$consent = array_filter(explode(',', (string) $lead->consent_channels));
	$set = pqt_crm_settings('general');
	$chan = pqt_crm_settings('channels');
	foreach (['whatsapp' => 'phone', 'email' => 'email', 'messenger' => '', 'instagram' => ''] as $ch => $needs) {
		if ($lead->opted_out) { $out[$ch] = [false, 'Customer opted out']; continue; }
		if (!empty($set['emergency_stop'])) { $out[$ch] = [false, 'Emergency stop is on']; continue; }
		if (empty($chan[$ch . '_enabled'])) { $out[$ch] = [false, 'Channel switched off in Settings']; continue; }
		if ($needs === 'phone' && $lead->phone_norm === '') { $out[$ch] = [false, 'No phone number']; continue; }
		if ($needs === 'email' && $lead->email === '') { $out[$ch] = [false, 'No email']; continue; }
		if ($needs === '' && !pqt_crm_has_thread($lead->id, $ch)) { $out[$ch] = [false, 'Customer has not messaged us here']; continue; }
		if ($needs !== '' && !in_array($ch, $consent, true)) { $out[$ch] = [false, 'No permission recorded for this channel']; continue; }
		$out[$ch] = [true, !empty($set['test_mode']) ? 'Allowed (test mode: messages are simulated)' : 'Allowed'];
	}
	return $out;
}

function pqt_crm_has_thread($lead_id, $channel) {
	global $wpdb;
	return (bool) $wpdb->get_var($wpdb->prepare('SELECT c.id FROM ' . pqt_crm_table('crm_conversations') . ' c JOIN ' . pqt_crm_table('crm_messages') . " m ON m.conversation_id = c.id WHERE c.lead_id = %d AND c.channel = %s AND m.direction = 'in' LIMIT 1", $lead_id, $channel));
}

/* ---------- outbound discoveries ---------- */

function pqt_crm_discovery($id) {
	global $wpdb;
	return $wpdb->get_row($wpdb->prepare('SELECT * FROM ' . pqt_crm_table('crm_discoveries') . ' WHERE id = %d', $id)) ?: null;
}

/** Record a found public enquiry. The same link is never stored twice. Returns [id, created|duplicate] or [0, error]. */
function pqt_crm_add_discovery(array $d, $kind = 'human') {
	global $wpdb;
	$t = pqt_crm_table('crm_discoveries');
	$url = esc_url_raw((string) ($d['source_url'] ?? ''));
	$text = mb_substr(sanitize_textarea_field((string) ($d['enquiry'] ?? '')), 0, 5000);
	if ($text === '') return [0, 'Please paste the enquiry text.'];
	$hash = $url !== '' ? hash('sha256', strtolower(preg_replace('/[?#].*$/', '', $url))) : hash('sha256', 'text:' . strtolower(preg_replace('/\s+/', ' ', trim($text))));
	$a = pqt_crm_discovery_analyse($text, (string) ($d['published_at'] ?? ''));
	foreach (['service', 'travel_info', 'keyword', 'suggested_reply'] as $f) if (empty($d[$f]) && $a[$f] !== '') $d[$f] = $a[$f];
	if (empty($d['relevance'])) $d['relevance'] = $a['relevance'];
	if (empty($d['note']) && $a['flags']) $d['note'] = implode(' ', $a['flags']);
	$ci = pqt_crm_intent_classify($text, $a['service'] !== '', $url);
	if ($hash) {
		$seen = (int) $wpdb->get_var($wpdb->prepare("SELECT id FROM $t WHERE url_hash = %s", $hash));
		if ($seen) return [$seen, 'duplicate'];
	}
	$me = $kind === 'human' ? pqt_crm_me() : null;
	$now = pqt_crm_now();
	$pub = !empty($d['published_at']) ? gmdate('Y-m-d H:i:s', strtotime($d['published_at'])) : null;
	$wpdb->insert($t, [
		'source'          => mb_substr(sanitize_text_field((string) ($d['source'] ?? 'manual')), 0, 40),
		'source_url'      => $url,
		'url_hash'        => $hash,
		'author'          => mb_substr(sanitize_text_field((string) ($d['author'] ?? '')), 0, 120),
		'enquiry'         => $text,
		'published_at'    => $pub,
		'keyword'         => mb_substr(sanitize_text_field((string) ($d['keyword'] ?? '')), 0, 190),
		'service'         => isset(pqt_crm_services()[$d['service'] ?? '']) ? $d['service'] : '',
		'travel_info'     => mb_substr(sanitize_text_field((string) ($d['travel_info'] ?? '')), 0, 255),
		'relevance'       => min(100, absint($d['relevance'] ?? 0)),
		'suggested_reply' => mb_substr(sanitize_textarea_field((string) ($d['suggested_reply'] ?? '')), 0, 3000),
		'channels'        => mb_substr(sanitize_text_field((string) ($d['channels'] ?? '')), 0, 190),
		'eligibility'     => 'review',
		'status'          => $kind !== 'human' && (in_array($ci['intent'], ['agency_ad', 'competitor', 'spam'], true) || $a['excluded']) ? 'rejected' : ($a['excluded'] ? 'review' : ($kind === 'human' ? 'relevant' : 'discovered')),
		'intent'          => $ci['intent'],
		'intent_reason'   => mb_substr($ci['reason'] . ($a['excluded'] && !in_array($ci['intent'], ['agency_ad', 'competitor', 'spam'], true) ? ' Low match or excluded word.' : ''), 0, 255),
		'signals'         => mb_substr($ci['signals'], 0, 500),
		'found_by'        => $me ? (int) $me->id : 0,
		'found_kind'      => $kind,
		'note'            => mb_substr(sanitize_text_field((string) ($d['note'] ?? '')), 0, 500),
		'created_at'      => $now,
		'updated_at'      => $now,
	]);
	$id = (int) $wpdb->insert_id;
	if ($kind === 'human') pqt_crm_log('discovery_add', 'Found enquiry #' . $id . ($url ? ' ' . $url : ''));
	return [$id, 'created'];
}

/**
 * Reads a public post and suggests: the service, a relevance score (0-100), dates and passengers it
 * mentions, the keyword it matched and a reply. Works on English, Urdu and Roman Urdu with simple
 * word lists, so it is free and needs no AI service. Staff always review the result.
 */
function pqt_crm_discovery_analyse($text, $published = '') {
	$t = ' ' . mb_strtolower(preg_replace('/\s+/u', ' ', (string) $text)) . ' ';
	$set = pqt_crm_settings('outbound');
	$has = function (array $words) use ($t) { foreach ($words as $w) if (mb_strpos($t, $w) !== false) return $w; return ''; };
	$svc_words = [
		'ramadan_umrah' => ['ramadan umrah', 'ramzan umrah', 'ramzan mein umrah', 'ramadan mein umrah', 'رمضان', 'عمرة في رمضان', 'عمرہ رمضان'],
		'hajj'          => ['hajj', ' haj ', 'حج'],
		'umrah'         => ['umrah', 'umra ', 'عمرہ', 'عمره', 'عمرة', 'العمرة'],
		'visa'          => [' visa', 'visit visa', 'ویزا', 'ویزہ', 'تأشيرة', 'فيزا'],
		'flight_intl'   => ['air ticket', 'airline ticket', 'flight to', 'ticket to', 'return ticket', 'one way ticket', 'flight from', 'ticket chahiye', 'flight ticket', 'flight booking', 'ticketing agent', 'ٹکٹ', 'تذكرة', 'تذاكر', 'طيران'],
		'hotel'         => ['hotel in makkah', 'hotel in madinah', 'hotel booking', 'hotel chahiye', 'فندق', 'ہوٹل'],
		'tour'          => ['tour package', 'honeymoon', 'holiday package', 'trip to baku', 'trip to turkey', 'dubai trip'],
	];
	$service = ''; $hit = '';
	foreach ($svc_words as $k => $ws) if (($w = $has($ws)) !== '') { $service = $k; $hit = trim($w); break; }
	$ask = $has(['looking for', 'need ', 'chahiye', 'chaiye', 'chahye', 'recommend', 'suggest', 'koi bata', 'bata sakta', 'bata dain', 'bata den', 'any good', 'best agency', 'best travel', 'reasonable', 'affordable', 'cheap', 'price', 'rates', 'kitne ka', 'kitna kharcha', 'how much', 'jana hai', 'jaana hai', 'plan kar', 'planning', '?', 'چاہیے', 'بتائیں', 'جانا ہے', 'کتنا', 'أبحث', 'ابحث', 'أحتاج', 'احتاج', 'أريد', 'اريد', 'كم تكلفة', 'كم سعر', 'هل يوجد']);
	$kw = '';
	foreach (preg_split('/\r\n|\r|\n/', (string) ($set['keywords'] ?? '')) as $k) { $k = trim($k); if ($k !== '' && mb_strpos($t, mb_strtolower($k)) !== false) { $kw = $k; break; } }
	$score = ($service ? 45 : 0) + ($ask ? 30 : 0) + ($kw ? 15 : 0);
	$info = [];
	$t = preg_replace_callback('/\b(one|two|three|four|five|six|seven|eight|nine|ten|do|teen|char|chaar|panch|paanch|chay|che)\b(?=\s*(adults?|persons?|people|pax|log|afrad|members|bande|passengers))/u', fn($m) => (string) ['one'=>1,'two'=>2,'three'=>3,'four'=>4,'five'=>5,'six'=>6,'seven'=>7,'eight'=>8,'nine'=>9,'ten'=>10,'do'=>2,'teen'=>3,'char'=>4,'chaar'=>4,'panch'=>5,'paanch'=>5,'chay'=>6,'che'=>6][$m[1]], $t);
	if (preg_match('/(\d{1,2})\s*(adults?|persons?|people|pax|log|afrad|members|bande|passengers)/u', $t, $m)) { $info[] = $m[1] . ' ' . $m[2]; $score += 5; }
	if (preg_match('/(family|ammi|abbu|parents|wife|husband|bachon|bachay|kids|children)/u', $t, $m)) $info[] = 'with ' . $m[1];
	if (preg_match('/\b(jan(?:uary)?|feb(?:ruary)?|march|april|may|june|july|aug(?:ust)?|sep(?:tember)?|oct(?:ober)?|nov(?:ember)?|dec(?:ember)?|ramadan|ramzan|eid|december|next month|agle mahine)\b/u', $t, $m)) { $info[] = $m[1]; $score += 5; }
	if (preg_match('/\b(from|se|sy)\s+(lahore|karachi|islamabad|multan|faisalabad|peshawar|sialkot|quetta|london|manchester|birmingham|dubai)\b|\b(lahore|karachi|islamabad|multan|faisalabad|peshawar|sialkot|quetta)\s+(se|sy|from)\b/u', $t, $m)) $info[] = 'from ' . ucfirst($m[2] ?: $m[3]);
	if (preg_match('/(budget|under|within|tak)\s*(rs\.?|pkr)?\s*([\d,.]+\s*(lakh|lac|k|thousand)?)/u', $t, $m)) $info[] = 'budget ' . trim($m[3]);
	// Customers anywhere are welcome; Pakistan comes first (most of our customers), then the main markets.
	if (preg_match('/pakistan|lahore|karachi|islamabad|rawalpindi|multan|faisalabad|peshawar|sialkot|quetta|gujranwala|hyderabad|پاکستان|لاہور|کراچی|اسلام آباد/u', $t)) $score += 10;
	elseif (preg_match('/\b(uk|united kingdom|england|london|manchester|birmingham|bradford|usa|united states|america|new york|uae|dubai|sharjah|abu dhabi|turkey|istanbul)\b/u', $t)) $score += 5;
	if (preg_match('/\bfrom\s+(uk|usa|canada|australia|europe|uae|qatar|kuwait|oman|bahrain|saudi|germany|france|norway|italy|spain)\b/u', $t, $m)) $info[] = 'from ' . strtoupper(strlen($m[1]) <= 3 ? $m[1] : ucfirst($m[1]));
	$flags = [];
	$excl = '';
	foreach (preg_split('/\r\n|\r|\n/', (string) ($set['exclude'] ?? '')) as $x) { $x = trim(mb_strtolower($x)); if ($x !== '' && mb_strpos($t, $x) !== false) { $excl = $x; break; } }
	$ci = pqt_crm_intent_classify($text, $service !== '');
	if (in_array($ci['intent'], ['agency_ad', 'competitor', 'spam'], true)) { $flags[] = $ci['reason']; $score = min($score, 10); }
	elseif ($ci['intent'] === 'discussion') { $flags[] = $ci['reason']; $score -= 25; }
	elseif ($ci['intent'] === 'ambiguous') { $flags[] = $ci['reason']; $score -= 10; }
	else $score += 10;
	if ($excl !== '') { $flags[] = 'Has an excluded word: "' . $excl . '".'; $score -= 50; }
	$old = false;
	if ($published && ($ts = strtotime($published)) && $ts < time() - max(1, (int) ($set['freshness_days'] ?? 14)) * DAY_IN_SECONDS) { $flags[] = 'Older than ' . (int) $set['freshness_days'] . ' days.'; $score -= 40; $old = true; }
	// No date from Google: a post that only names past years ("Hajj 2024", "Ramadan 2025") is an old post.
	$yr = (int) gmdate('Y');
	if (!$old && preg_match_all('/\b(20[12]\d)\b/', $t, $ym)) {
		$ys = array_map('intval', $ym[1]);
		if (max($ys) < $yr) { $flags[] = 'Talks about ' . max($ys) . ', so it is an old post.'; $score -= 40; $old = true; }
	}
	if (!$published && !$old) $flags[] = 'Post date unknown: check it on the post.';
	$score = max(0, min(100, $score));
	$names = pqt_crm_services();
	$what = $service ? $names[$service] : 'Umrah and Hajj';
	$about = $service === 'visa' ? 'visa processing' : ($service === 'hotel' ? 'hotel bookings in Makkah and Madinah' : (in_array($service, ['flight_intl'], true) ? 'air tickets' : $what . ' packages'));
	$reply = 'Assalamualaikum! Pak Qurtuba Travels has arranged ' . $about . ' since 2002'
		. ($info ? ' and can plan this for you (' . implode(', ', array_slice($info, 0, 3)) . ')' : '')
		. '. You are welcome to message us on WhatsApp at +92 311 1276454 or see the details at pakqurtubatravels.com.';
	return ['service' => $service, 'relevance' => $score, 'travel_info' => implode(', ', $info), 'keyword' => $kw ?: $hit,
		'suggested_reply' => $reply, 'flags' => $flags, 'excluded' => $excl !== '' || $score < (int) ($set['min_relevance'] ?? 60) / 2,
		'intent' => $ci['intent'], 'intent_reason' => $ci['reason'], 'signals' => $ci['signals']];
}

function pqt_crm_intents() {
	return [
		'customer'       => 'Genuine potential customer',
		'recommendation' => 'Customer asking for recommendations',
		'quote'          => 'Customer asking for a price',
		'discussion'     => 'General travel discussion',
		'agency_ad'      => 'Travel agency advert',
		'competitor'     => 'Competitor promotion',
		'spam'           => 'Spam',
		'ambiguous'      => 'Not sure, needs a look',
	];
}

/**
 * Buyer or seller? Reads the whole text for who is speaking and what they want, instead of single
 * words: customers also write "agent", "package", "price" or "WhatsApp". An advert that opens with
 * a question ("Looking for an Umrah package?") still counts as an advert when it then sells.
 * Free and rule-based (English, Urdu, Roman Urdu with common spellings). Returns intent, reason, signals.
 */
function pqt_crm_intent_classify($text, $has_service = true, $url = '') {
	$raw = (string) $text;
	$t = ' ' . mb_strtolower(preg_replace('/\s+/u', ' ', $raw)) . ' ';
	// Roman Urdu spellings to one form.
	$t = strtr($t, ['chaiye' => 'chahiye', 'chahye' => 'chahiye', 'chaheye' => 'chahiye', 'chahie' => 'chahiye', 'bta ' => 'bata ', 'btao' => 'batao', 'bta dain' => 'bata dain', 'krna' => 'karna', 'jna ' => 'jana ', 'umra ' => 'umrah ', 'ramzan' => 'ramadan', 'ramdan' => 'ramadan', 'pakage' => 'package', 'packege' => 'package', 'pkg' => 'package', 'reccomend' => 'recommend', 'recomend' => 'recommend']);
	$count = function (array $ws) use ($t) { $n = 0; $hit = []; foreach ($ws as $w) if (mb_strpos($t, $w) !== false) { $n++; $hit[] = trim($w); } return [$n, $hit]; };
	$set = pqt_crm_settings('outbound');

	// Known competitor pages or sites (Settings > Outbound).
	$comp = '';
	foreach (preg_split('/\r\n|\r|\n/', (string) ($set['competitors'] ?? '')) as $c) { $c = trim(mb_strtolower($c)); if ($c !== '' && ($url !== '' && mb_strpos(mb_strtolower($url), $c) !== false)) { $comp = $c; break; } }

	[$sp, $sp_hit] = $count(['crypto', 'bitcoin', 'forex', 'earn money', 'work from home', 'loan offer', 'casino', 'betting', 'onlyfans', 'free followers', 'giveaway winner']);
	if ($sp) return ['intent' => 'spam', 'reason' => 'Spam words: ' . implode(', ', $sp_hit) . '.', 'signals' => 'spam: ' . implode(', ', $sp_hit)];

	[$b, $b_hit] = $count([' i need', ' needed ', ' needed for', ' i want ', 'want to know', ' need help', ' i am looking', " i'm looking", ' im looking', ' we need', ' we are looking', " we're looking", ' looking for a ', ' looking for an ', ' looking for good', ' looking for reliable', ' looking for trusted',
		' mujhe ', ' mujhay ', ' humein ', ' hamein ', ' hum ne ', ' humne ', ' mera ', ' meri ', ' mere ', ' my family', ' my parents', ' my mother', ' my father', ' my wife', ' my husband', ' for my ', ' ammi ', ' abbu ', ' walida', ' walid ',
		' jana hai', ' jaana hai', ' jana chahte', ' karna hai', ' plan kar rah', ' planning to', ' planning for', ' want to go', ' want to perform', ' going for umrah', ' first time',
		'recommend', 'suggest', 'anyone know', 'anyone has', 'anyone recommend', 'has anyone', 'any reliable', 'any trusted', 'any good', 'koi bata', 'koi achi', 'koi acha', 'kisi ko pata', 'kisi ne', 'koi agent', 'bata sakta', 'bata sakti', 'bata dain', 'bata den', 'batayen', 'guide kar', 'help me', 'please help', 'please suggest', 'advice', 'experience with',
		'how much', 'kitne ka', 'kitna kharcha', 'kitna cost', 'price kya', 'rate kya', 'kya rate', 'kya price', 'quote', 'quotation', 'budget is', 'budget hai', 'within budget', 'mera budget', 'our budget',
		'چاہیے', 'بتائیں', 'جانا ہے', 'مجھے', 'ہمیں', 'کرنا ہے', 'کروانا ہے', 'کتنا', 'کوئی اچھا', 'أبحث', 'ابحث', 'أحتاج', 'احتاج', 'أريد', 'اريد', 'كم تكلفة', 'كم سعر', 'هل يوجد', 'من يعرف', 'أنصحوني', 'انصحوني']);
	[$s, $s_hit] = $count(['we offer', 'we provide', 'we are offering', 'we arrange', 'our package', 'our packages', 'our services', 'our agency', 'hamara package', 'hamare package', 'hamari agency', 'hum offer', 'hum provide',
		'book now', 'book your', 'booking open', 'bookings open', 'contact us', 'contact now', 'call now', 'call/whatsapp', 'call / whatsapp', 'whatsapp us', 'whatsapp now', 'dm us', 'dm for', 'inbox for', 'inbox us', 'message us for', 'for booking', 'for details contact', 'for more details', 'for more info', 'visit our', 'link in bio', 'register now',
		'limited seats', 'seats available', 'seats left', 'hurry', 'special offer', 'jumbo offer', 'mega offer', 'best offer', 'discount offer', 'early bird', 'starting from', 'starting at', 'only pkr', 'only rs', 'per person', 'per head', 'quad sharing', 'triple sharing', 'double sharing', 'quad:', 'triple:', 'double:', 'sharing:',
		'package includes', 'package include', 'inclusions', 'includes:', 'all inclusive', 'visa + ticket', 'visa+ticket', 'ticket + hotel', 'hotel + transport', 'ziyarat included', 'govt approved', 'government approved', 'licensed', 'iata', 'webinar', 'join us', 'we are hiring', 'pvt ltd', '(pvt)', 'travel & tours', 'travels & tours', 'tours and travels',
		'booking jari', 'booking open hai', 'booking karwain', 'seat confirm karwain', 'seats baqi', 'hamare packages', 'hamari services', 'rabta karein', 'inbox karein', 'whatsapp karein', 'agent hazraat', 'b2b', 'wholesale', 'agent rates', 'commission for agents', 'our valued customers', 'our respected pilgrims', 'secure your seat', 'reserve your seat', 'limited time offer', 'exclusive offer', 'follow our page', 'visit our office',
		' deal ', ' deals', 'chance of winning', 'win a free', 'winning a free', 'giveaway', "don't sleep on", 'dont sleep on', 'fast approaching', 'your way', 'personalised', 'personalized package', 'customised umrah packages', 'customized umrah packages', 'includes:', 'tour operator', 'we are doing something', 'travel agents, looking', 'competitive rates', 'competitive umrah rates', 'rates for agents', 'trip!', 'journey begins', 'the gift of umrah', 'best offer', 'starting from',
		'بکنگ جاری', 'بکنگ کروائیں', 'محدود نشستیں', 'ہمارے عمرہ', 'ہمارے حج', 'خصوصی آفر', 'رابطہ کریں', 'تشریف لائیں', 'احجز الآن', 'احجز الان', 'تواصل معنا', 'اتصل بنا', 'عروض', 'مقاعد محدودة', 'نقدم لكم', 'باقاتنا']);
	$prices = preg_match_all('/(pkr|rs\.?|\$|£|aed)\s*[\d,.]{3,}|\b\d{2,3},\d{3}\s*\/-|\b\d{3}k\b/u', $t);
	$phone = preg_match('/(\+?92|0)\s?3\d{2}[\s-]?\d{7}|\+44\s?7\d{3}|\+971\s?5\d/u', $t);
	$emoji = preg_match_all('/[\x{2705}\x{2708}\x{1F54B}\x{1F4DE}\x{1F4F1}\x{2B50}\x{1F525}\x{2714}\x{1F449}\x{25AA}\x{25B6}]/u', $raw);
	$tags = preg_match_all('/#\w+/u', $raw);
	if ($prices >= 2) { $s += 2; $s_hit[] = $prices . ' prices'; }
	if ($phone && $b === 0) { $s += 1; $s_hit[] = 'phone number, no question'; }
	if ($emoji >= 3) { $s += 1; $s_hit[] = 'many sales emojis'; }
	if ($tags >= 3) { $s += 1; $s_hit[] = 'many hashtags'; }
	$letters = preg_replace('/[^a-zA-Z]/', '', $raw);
	if (strlen($letters) > 25 && preg_match_all('/[A-Z]/', $letters) / strlen($letters) > 0.5) { $s += 1; $s_hit[] = 'shouting capitals'; }
	if (preg_match('/\b\d+(\.\d+)?\s?(m|million|lakh|lac)\b/u', $t) && $b === 0) { $s += 1; $s_hit[] = 'price headline'; }
	$question = mb_strpos($t, '?') !== false;
	// "Looking for an Umrah package? We offer..." is an advert that opens with a question.
	if ($question && $s >= 2 && preg_match('/^\s*(looking for|planning|want to|need)[^?]{0,80}\?/u', $t)) { $s += 1; $s_hit[] = 'question used as an advert opener'; }
	$sig = trim(($b ? 'customer: ' . implode(', ', array_slice($b_hit, 0, 6)) : '') . ($s ? ($b ? ' | ' : '') . 'seller: ' . implode(', ', array_slice($s_hit, 0, 6)) : ''));
	$short = mb_strlen(trim($raw)) < 50;

	if ($s >= 3 && $s >= $b + 2) {
		$i = $comp ? 'competitor' : 'agency_ad';
		return ['intent' => $i, 'reason' => ($comp ? 'Known competitor (' . $comp . ') selling: ' : 'Sells a service, not asking for one: ') . implode(', ', array_slice($s_hit, 0, 4)) . '.', 'signals' => $sig];
	}
	if ($b >= 1 && $s <= max(1, $b - 1)) {
		$quote = preg_match('/how much|kitne ka|kitna|price kya|rate kya|kya rate|kya price|quote|quotation|budget/u', $t);
		$rec = preg_match('/recommend|suggest|anyone|kisi ko|koi achi|koi acha|koi agent|any reliable|any trusted|any good|advice|experience/u', $t);
		$i = $quote ? 'quote' : ($rec ? 'recommendation' : 'customer');
		$why = ['quote' => 'Asks for a price', 'recommendation' => 'Asks others to recommend an agent or package', 'customer' => 'Says they need this service'][$i];
		if (!$has_service) return ['intent' => 'ambiguous', 'reason' => 'Sounds like a customer but the service is not clear.', 'signals' => $sig];
		return ['intent' => $i, 'reason' => $why . ': ' . implode(', ', array_slice($b_hit, 0, 3)) . ($comp ? ' (on a competitor page, kept because it is a customer)' : '') . '.', 'signals' => $sig];
	}
	if ($b === 0 && $s === 0) return $short ? ['intent' => 'ambiguous', 'reason' => 'Too little text to tell. Open the post to check.', 'signals' => ''] : ['intent' => 'discussion', 'reason' => 'Talks about travel but nobody is asking for a service.', 'signals' => ''];
	return ['intent' => 'ambiguous', 'reason' => 'Mixed signals (both asking and selling). Open the post to check.', 'signals' => $sig];
}

/** Ready-made searches for the team: each keyword on Google (past week), Facebook posts and Reddit. */
function pqt_crm_discovery_searches() {
	$set = pqt_crm_settings('outbound');
	$out = [];
	foreach (preg_split('/\r\n|\r|\n/', (string) ($set['keywords'] ?? '')) as $k) {
		$k = trim($k);
		if ($k === '') continue;
		$q = rawurlencode($k);
		$out[] = ['keyword' => $k, 'links' => [
			'Google, past week' => 'https://www.google.com/search?q=' . $q . '&tbs=qdr:w',
			'Facebook groups'   => 'https://www.google.com/search?q=' . rawurlencode('site:facebook.com/groups ' . $k) . '&tbs=qdr:w',
			// Facebook's own search: works only when logged in to Facebook in this browser.
			'Facebook search'   => 'https://www.facebook.com/search/top/?q=' . $q,
			// Reddit through Google: Reddit's own search often shows nothing for a long phrase.
			'Reddit'            => 'https://www.google.com/search?q=' . rawurlencode('site:reddit.com ' . $k) . '&tbs=qdr:m',
		]];
	}
	return $out;
}

function pqt_crm_discoveries($status = '', $limit = 200) {
	global $wpdb;
	$t = pqt_crm_table('crm_discoveries');
	if ($status !== '') return $wpdb->get_results($wpdb->prepare("SELECT * FROM $t WHERE status = %s ORDER BY id DESC LIMIT %d", $status, $limit));
	return $wpdb->get_results($wpdb->prepare("SELECT * FROM $t WHERE status NOT IN ('irrelevant','duplicate','closed') ORDER BY id DESC LIMIT %d", $limit));
}

/** Simple views for the Outbound page: label => SQL condition. */
function pqt_crm_discovery_views() {
	$open = "status IN ('discovered','relevant','review','eligible')";
	return [
		'new'      => ['New', "$open AND viewed_at IS NULL", 'Just found and not opened by anyone yet. Newest first. Opening a post moves it to Opened.'],
		'todo'     => ['Opened', "$open AND viewed_at IS NOT NULL", 'Someone opened these but nobody has commented, made a lead or closed them yet.'],
		'mine'     => ['Given to me', "assigned_to = %ME% AND status IN ('discovered','relevant','review','eligible','sent','responded')", 'Posts a team member gave to you.'],
		'sent'     => ['Commented', "status IN ('sent','responded')", 'We commented or messaged. Make it a lead when they answer.'],
		'leads'    => ['Leads', "status = 'converted'", 'Posts that became leads.'],
		'closed'   => ['Not relevant', "status IN ('irrelevant','duplicate','closed')", 'Marked not relevant by the team.'],
		'rejected' => ['Filtered out', "status = 'rejected'", 'Agency adverts and spam the filter removed. Check now and then: if a real customer is here, tap "Not an ad".'],
	];
}

/** Where a found post is from, by its link. */
function pqt_crm_discovery_sources() {
	return ['facebook_group' => 'Facebook group', 'facebook_page' => 'Facebook page / post', 'instagram' => 'Instagram', 'x' => 'X (Twitter)', 'threads' => 'Threads', 'tiktok' => 'TikTok', 'linkedin' => 'LinkedIn', 'reddit' => 'Reddit', 'quora' => 'Quora', 'forum' => 'Forum / other site', 'google' => 'Google search result', 'community' => 'Community / partner', 'other' => 'Other public page', 'manual' => 'Added by hand'];
}

/** One page of found posts. Returns [rows, total]. */
function pqt_crm_discovery_query($view, $source = '', $service = '', $page = 1, $per = 10, $only = 0) {
	global $wpdb;
	$t = pqt_crm_table('crm_discoveries');
	if ($only) { $r = $wpdb->get_results($wpdb->prepare("SELECT * FROM $t WHERE id = %d", $only)); return [$r, count($r)]; }
	$views = pqt_crm_discovery_views();
	$me = pqt_crm_me();
	$w = [str_replace('%ME%', (string) ($me ? (int) $me->id : -1), $views[$view][1] ?? $views['new'][1])];
	$args = [];
	if ($source !== '') { $w[] = 'source = %s'; $args[] = $source; }
	if ($service !== '') { $w[] = 'service = %s'; $args[] = $service; }
	$where = implode(' AND ', $w);
	$total = (int) $wpdb->get_var($args ? $wpdb->prepare("SELECT COUNT(*) FROM $t WHERE $where", $args) : "SELECT COUNT(*) FROM $t WHERE $where");
	$q = "SELECT * FROM $t WHERE $where ORDER BY " . ($view === 'new' ? 'id DESC' : 'relevance DESC, id DESC') . " LIMIT %d OFFSET %d";
	$rows = $wpdb->get_results($wpdb->prepare($q, array_merge($args, [$per, max(0, ($page - 1) * $per)])));
	return [$rows, $total];
}

/** Does post $id still belong in tab $view? (The side panel uses it to drop a post when it closes.) */
function pqt_crm_discovery_in_view($id, $view) {
	global $wpdb;
	$v = pqt_crm_discovery_views(); if (!isset($v[$view])) return false;
	$me = pqt_crm_me();
	return (bool) $wpdb->get_var($wpdb->prepare('SELECT COUNT(*) FROM ' . pqt_crm_table('crm_discoveries') . ' WHERE id = %d AND ' . str_replace('%ME%', (string) ($me ? (int) $me->id : -1), $v[$view][1]), $id));
}

function pqt_crm_discovery_view_counts() {
	global $wpdb;
	$t = pqt_crm_table('crm_discoveries');
	$me = pqt_crm_me();
	$out = [];
	foreach (pqt_crm_discovery_views() as $k => [$l, $cond, $help]) $out[$k] = (int) $wpdb->get_var("SELECT COUNT(*) FROM $t WHERE " . str_replace('%ME%', (string) ($me ? (int) $me->id : -1), $cond));
	return $out;
}

function pqt_crm_discovery_counts() {
	global $wpdb;
	$rows = $wpdb->get_results('SELECT status, COUNT(*) n FROM ' . pqt_crm_table('crm_discoveries') . ' GROUP BY status');
	$out = array_fill_keys(array_keys(pqt_crm_discovery_statuses()), 0);
	foreach ($rows as $r) $out[$r->status] = (int) $r->n;
	return $out;
}

/**
 * The original enquiry as HTML. An estimate from the package calculator ("Label: value" lines under
 * a heading) is shown as a small table; anything else as the customer's words.
 */
function pqt_crm_enquiry_html($text) {
	$text = (string) $text;
	$lines = preg_split('/\r\n|\r|\n/', trim($text));
	if (!preg_match('/^(Estimate|Booking request) from the package calculator$/', $lines[0] ?? '')) return '<blockquote class="quote">' . nl2br(esc_html($text)) . '</blockquote>';
	$h = '<div class="est"><p class="est__title">' . esc_html(array_shift($lines)) . '</p><table class="est__table"><tbody>';
	foreach ($lines as $l) {
		$at = strpos($l, ': ');
		if ($at === false) { $h .= '<tr><td colspan="2">' . esc_html($l) . '</td></tr>'; continue; }
		$k = substr($l, 0, $at); $v = substr($l, $at + 2);
		$h .= '<tr' . ($k === 'Estimated total' ? ' class="est__total"' : '') . '><th scope="row">' . esc_html($k) . '</th><td>' . esc_html($v) . '</td></tr>';
	}
	return $h . '</tbody></table><p class="est__note">Estimate only, worked out by the customer on the website. Confirm the final price before quoting.</p></div>';
}
