<?php
/**
 * Form actions for leads, tasks and outbound discoveries. Every action checks, on the server, that
 * the signed-in person may do it to this record: changing an id in the URL or form gives nothing.
 *
 * @package PqtCrm
 */

defined('ABSPATH') || exit;

/** Fields the lead forms may set. */
function pqt_crm_lead_form_fields() {
	return ['name', 'phone', 'email', 'city', 'country', 'service', 'package_ref', 'travel_when', 'departure_city', 'pax_adults', 'pax_children', 'pax_infants', 'budget', 'accommodation', 'requirements', 'source', 'source_detail', 'source_url', 'campaign', 'original_enquiry', 'contact_pref', 'consent_channels', 'consent_note', 'priority'];
}

/** Local date-time from a form (site timezone) to UTC MySQL. */
function pqt_crm_local_to_gmt($value) {
	$value = trim((string) $value);
	if ($value === '') return '';
	try {
		$dt = new DateTime(str_replace('T', ' ', $value), wp_timezone());
	} catch (Exception $e) {
		return '';
	}
	$dt->setTimezone(new DateTimeZone('UTC'));
	return $dt->format('Y-m-d H:i:s');
}

function pqt_crm_handle_leads_action() {
	// Quick assign from the owner picker in the lead list: same rules and checks as on the lead page.
	if (($_POST['do'] ?? '') === 'assign' && !empty($_POST['lead_id'])) {
		$r = pqt_crm_handle_lead_action();
		return [$r[0], $r[1]];
	}
	if (!pqt_crm_csrf_ok('leads')) return ['error', 'Your session expired. Please try again.'];
	if (!pqt_crm_can('pqt_own_leads')) return ['error', 'You do not have permission to add leads.'];
	$do = sanitize_key($_POST['do'] ?? '');
	if ($do !== 'add') return ['error', 'Unknown action.'];
	$p = wp_unslash($_POST);
	$d = array_intersect_key($p, array_flip(pqt_crm_lead_form_fields()));
	$me = pqt_crm_me();
	$owner = (int) ($p['owner_id'] ?? $me->id);
	if ($owner && $owner !== (int) $me->id && !pqt_crm_can('pqt_assign_leads')) $owner = (int) $me->id;
	$d['owner_id'] = $owner;
	[$id, $how] = pqt_crm_capture_lead($d, 'human');
	if (!$id) return ['error', $how];
	if ($how === 'merged') {
		$lead = pqt_crm_lead($id);
		$who = $lead && $lead->owner_id ? pqt_crm_account($lead->owner_id) : null;
		return ['success', 'This customer already has an open lead (' . pqt_crm_lead_ref($id) . ($who ? ', with ' . $who->display_name : ', unassigned') . '). The new enquiry was added to its history instead of making a duplicate.', $id];
	}
	return ['success', 'Lead ' . pqt_crm_lead_ref($id) . ' added.', $id];
}

function pqt_crm_handle_lead_action() {
	if (!pqt_crm_csrf_ok('lead')) return ['error', 'Your session expired. Please try again.'];
	$lead = pqt_crm_lead(absint($_POST['lead_id'] ?? 0));
	if (!$lead) return ['error', 'This lead no longer exists.'];
	$do = sanitize_key($_POST['do'] ?? '');
	$p = wp_unslash($_POST);
	$me = pqt_crm_me();
	$ref = pqt_crm_lead_ref($lead);

	// Assigning has its own rule: owners pass on their own leads, anyone may take an unassigned one.
	if ($do === 'assign' || $do === 'take') {
		if (!pqt_crm_can_assign_lead($lead)) return ['error', 'You cannot hand over this lead.'];
		$to = $do === 'take' ? (int) $me->id : (int) ($p['to'] ?? 0);
		$comment = mb_substr(sanitize_textarea_field((string) ($p['comment'] ?? '')), 0, 1000);
		if ($do === 'assign' && $comment === '') return ['error', 'Please write a short comment so the next person knows why they are getting this lead.'];
		if ($do === 'take' && $lead->owner_id) return ['error', 'Someone already has this lead.'];
		if (!$to && !pqt_crm_can('pqt_assign_leads')) return ['error', 'Only managers can move a lead back to unassigned.'];
		$err = pqt_crm_assign_lead($lead, $to, $do === 'take' ? 'Took this unassigned lead.' : $comment);
		if ($err) return ['error', $err];
		return ['success', $do === 'take' ? 'The lead is yours now.' : 'Lead handed over. The comment is saved in its history.'];
	}

	if (!pqt_crm_can_edit_lead($lead)) return ['error', 'You can only change leads assigned to you.'];

	switch ($do) {
		case 'details':
			$fields = [];
			$s = fn($k, $max = 190) => mb_substr(sanitize_text_field((string) ($p[$k] ?? '')), 0, $max);
			foreach (['name' => 120, 'phone' => 40, 'city' => 80, 'country' => 60, 'package_ref' => 190, 'travel_when' => 80, 'departure_city' => 80, 'budget' => 80, 'accommodation' => 80] as $k => $max) $fields[$k] = $s($k, $max);
			$fields['email'] = strtolower(sanitize_email((string) ($p['email'] ?? '')));
			$fields['phone_norm'] = pqt_crm_norm_phone($fields['phone']);
			foreach (['pax_adults', 'pax_children', 'pax_infants'] as $k) $fields[$k] = min(500, absint($p[$k] ?? 0));
			$fields['service'] = isset(pqt_crm_services()[$p['service'] ?? '']) ? $p['service'] : '';
			$fields['priority'] = in_array($p['priority'] ?? '', ['low', 'normal', 'high'], true) ? $p['priority'] : 'normal';
			$fields['contact_pref'] = isset(pqt_crm_channels()[$p['contact_pref'] ?? '']) ? $p['contact_pref'] : '';
			$fields['requirements'] = mb_substr(sanitize_textarea_field((string) ($p['requirements'] ?? '')), 0, 5000);
			$changed = [];
			foreach ($fields as $k => $v) if ((string) $lead->$k !== (string) $v && $k !== 'phone_norm') $changed[] = str_replace('_', ' ', $k);
			if (!$changed) return ['success', 'Nothing changed.'];
			if ($fields['phone'] !== '' || $fields['email'] !== '') {
				$dup = pqt_crm_find_duplicate($fields['phone'], $fields['email'], $lead->id);
				if ($dup && pqt_crm_can_view_lead($dup)) pqt_crm_lead_event($lead->id, 'system', 'Possible duplicate: ' . pqt_crm_lead_ref($dup) . ' has the same phone or email.', ['dup' => (int) $dup->id], 'automation');
			}
			$fields['contact_id'] = pqt_crm_contact_for($fields['name'], $fields['phone'], $fields['email'], $fields['city'], $fields['country']) ?: (int) $lead->contact_id;
			pqt_crm_touch_lead($lead->id, $fields);
			pqt_crm_lead_event($lead->id, 'edit', 'Updated: ' . implode(', ', $changed) . '.');
			return ['success', 'Lead details saved.'];

		case 'consent':
			$ch = array_intersect(array_map('sanitize_key', (array) ($p['consent_channels'] ?? [])), array_keys(pqt_crm_channels()));
			$note = mb_substr(sanitize_text_field((string) ($p['consent_note'] ?? '')), 0, 255);
			if ($ch && $note === '') return ['error', 'Please note how the customer gave permission, for example "Asked on the phone to be sent details on WhatsApp".'];
			pqt_crm_touch_lead($lead->id, ['consent_channels' => implode(',', $ch), 'consent_note' => $note, 'consent_at' => $ch ? pqt_crm_now() : null]);
			pqt_crm_lead_event($lead->id, 'consent', $ch ? 'Contact permission recorded for: ' . implode(', ', array_map(fn($c) => pqt_crm_channels()[$c], $ch)) . '. ' . $note : 'Contact permission removed.');
			return ['success', 'Contact permission saved.'];

		case 'stage':
			$stage = sanitize_key($p['stage'] ?? '');
			$stages = pqt_crm_stages();
			if (!isset($stages[$stage])) return ['error', 'Unknown stage.'];
			if ($stage === $lead->stage) return ['success', 'The lead is already at that stage.'];
			$reason = mb_substr(sanitize_text_field((string) ($p['reason'] ?? '')), 0, 190);
			if (in_array($stage, ['lost', 'closed'], true) && $reason === '') return ['error', 'Please give a short reason for closing the lead.'];
			if ($stage === 'booked' && !pqt_crm_can('pqt_own_leads')) return ['error', 'Only the sales team can confirm bookings.'];
			$fields = ['stage' => $stage];
			if (in_array($stage, ['lost', 'closed'], true)) $fields['closed_reason'] = $reason;
			if ($stage === 'booked') { $fields['booking_value'] = mb_substr(sanitize_text_field((string) ($p['booking_value'] ?? '')), 0, 60); $fields['qualification'] = 'ready_booking'; }
			if ($stage === 'opted_out') return pqt_crm_lead_opt_out($lead, $reason ?: 'Marked by staff');
			pqt_crm_touch_lead($lead->id, $fields);
			pqt_crm_lead_event($lead->id, 'stage', $stages[$lead->stage][0] . ' → ' . $stages[$stage][0] . ($reason !== '' ? ': ' . $reason : '') . ($stage === 'booked' && $fields['booking_value'] !== '' ? ' (' . $fields['booking_value'] . ')' : ''), ['from' => $lead->stage, 'to' => $stage]);
			pqt_crm_log('lead_stage', $ref . ': ' . $stages[$stage][0]);
			if (in_array($stage, ['booked', 'lost', 'closed'], true)) pqt_crm_close_tasks($lead->id);
			return ['success', 'Stage updated to ' . $stages[$stage][0] . '.'];

		case 'qualification':
			$q = sanitize_key($p['qualification'] ?? '');
			$list = pqt_crm_qualifications();
			if (!isset($list[$q])) return ['error', 'Unknown qualification.'];
			if ($q === 'opted_out') return pqt_crm_lead_opt_out($lead, 'Marked by staff');
			pqt_crm_touch_lead($lead->id, ['qualification' => $q]);
			pqt_crm_lead_event($lead->id, 'qualification', 'Qualification: ' . $list[$q] . '.');
			return ['success', 'Qualification saved.'];

		case 'note':
			$body = mb_substr(sanitize_textarea_field((string) ($p['body'] ?? '')), 0, 5000);
			if ($body === '') return ['error', 'Please write the note first.'];
			$type = in_array($p['type'] ?? '', ['note', 'call', 'meeting'], true) ? $p['type'] : 'note';
			$extra = [];
			if ($type === 'call') { $extra['outcome'] = sanitize_key($p['outcome'] ?? ''); pqt_crm_touch_lead($lead->id, ['last_contact_at' => pqt_crm_now()]); }
			pqt_crm_lead_event($lead->id, $type, $body, $extra);
			if ($type === 'call' && in_array($lead->stage, ['captured', 'eligibility'], true)) pqt_crm_touch_lead($lead->id, ['stage' => 'contacted']);
			return ['success', $type === 'call' ? 'Call saved.' : 'Note saved.'];

		case 'reply':
			// Sent to the customer for real (or simulated in test mode), from the company account.
			$ch = sanitize_key($p['channel'] ?? '');
			if (!in_array($ch, ['whatsapp', 'messenger', 'instagram'], true) || !pqt_crm_has_thread($lead->id, $ch)) return ['error', 'The customer has not written to us on this channel yet.'];
			$body = mb_substr(sanitize_textarea_field((string) ($p['body'] ?? '')), 0, 4000);
			if ($body === '') return ['error', 'Please type the message.'];
			[$mid, $why] = pqt_crm_send($lead->id, $ch, $body, 'human');
			if (!$mid) return ['error', 'Not sent. ' . $why];
			pqt_crm_human_took_over($lead, $me->display_name . ' replied from the CRM.');
			if (in_array($lead->stage, ['captured', 'eligibility'], true)) pqt_crm_touch_lead($lead->id, ['stage' => 'contacted']);
			return ['success', !empty(pqt_crm_settings('general')['test_mode']) ? 'Saved. Test mode is on, so nothing was sent to the customer.' : 'Your reply is being sent. The AI will not answer this customer until you resume it.'];

		case 'message':
			// Staff write down a message sent or received outside the CRM (e.g. from the office phone),
			// so the conversation history is complete. Nothing is sent from here.
			$ch = sanitize_key($p['channel'] ?? '');
			if (!isset(pqt_crm_channels()[$ch]) || $ch === 'comment') return ['error', 'Please choose the channel.'];
			$body = mb_substr(sanitize_textarea_field((string) ($p['body'] ?? '')), 0, 5000);
			if ($body === '') return ['error', 'Please paste or type the message.'];
			$dir = ($p['direction'] ?? '') === 'in' ? 'in' : 'out';
			$conv = pqt_crm_conversation_for($lead->id, $ch);
			pqt_crm_add_message($conv, $dir, $dir === 'in' ? 'customer' : 'human', $body, 'logged', null, $dir === 'out' ? (int) $me->id : 0);
			if ($dir === 'in' && in_array($lead->stage, ['captured', 'eligibility', 'contacted'], true)) pqt_crm_touch_lead($lead->id, ['stage' => 'responded']);
			if ($dir === 'out' && in_array($lead->stage, ['captured', 'eligibility'], true)) pqt_crm_touch_lead($lead->id, ['stage' => 'contacted']);
			return ['success', 'Message added to the conversation.'];

		case 'task':
			$due = pqt_crm_local_to_gmt($p['due'] ?? '');
			if ($due === '') return ['error', 'Please choose a date and time.'];
			$owner = (int) ($p['owner_id'] ?? 0) ?: ((int) $lead->owner_id ?: (int) $me->id);
			$oa = pqt_crm_account($owner);
			if (!$oa || $oa->status !== 'active') return ['error', 'Please choose an active team member.'];
			$kind = sanitize_key($p['kind'] ?? 'follow_up');
			$note = mb_substr(sanitize_text_field((string) ($p['note'] ?? '')), 0, 500);
			pqt_crm_add_task($lead->id, $owner, $kind, $due, $note);
			pqt_crm_lead_event($lead->id, 'task', pqt_crm_label(pqt_crm_task_kinds(), $kind) . ' scheduled for ' . wp_date('j M Y, g:i a', strtotime($due . ' UTC')) . ' (' . $oa->display_name . ')' . ($note !== '' ? ': ' . $note : '') . '.');
			return ['success', 'Scheduled.'];

		case 'task_done':
		case 'task_cancel':
			return pqt_crm_finish_task(absint($p['task_id'] ?? 0), $do === 'task_done' ? 'done' : 'cancelled', $lead);

		case 'opt_out':
			return pqt_crm_lead_opt_out($lead, mb_substr(sanitize_text_field((string) ($p['reason'] ?? '')), 0, 190) ?: 'Customer asked not to be contacted');

		case 'ai_pause':
		case 'ai_resume':
			$pause = $do === 'ai_pause' ? 1 : 0;
			pqt_crm_touch_lead($lead->id, ['ai_paused' => $pause]);
			pqt_crm_lead_event($lead->id, 'takeover', $pause ? 'A team member took over: automatic replies are paused for this customer.' : 'Automatic replies resumed for this customer.');
			return ['success', $pause ? 'You have taken over. The AI assistant will not reply to this customer until you resume it.' : 'Automatic replies resumed.'];

		case 'delete':
			if (!pqt_crm_can('pqt_manage_settings')) return ['error', 'Only the Supervisor and Admins can delete leads.'];
			pqt_crm_touch_lead($lead->id, ['deleted_at' => pqt_crm_now()]);
			pqt_crm_close_tasks($lead->id);
			pqt_crm_log('lead_delete', $ref . ' deleted');
			return ['success', 'Lead ' . $ref . ' deleted.', 'deleted'];
	}
	return ['error', 'Unknown action.'];
}

function pqt_crm_lead_opt_out($lead, $reason, $kind = 'human') {
	// A customer who already booked keeps the booking (reports count it); they only stop getting messages.
	$keep = in_array($lead->stage, ['booked'], true);
	pqt_crm_touch_lead($lead->id, ['opted_out' => 1, 'opted_out_at' => pqt_crm_now(), 'stage' => $keep ? $lead->stage : 'opted_out', 'qualification' => $keep ? $lead->qualification : 'opted_out', 'consent_channels' => '']);
	pqt_crm_suppress($lead, $reason);
	pqt_crm_close_tasks($lead->id);
	pqt_crm_lead_event($lead->id, 'opt_out', 'Opted out: ' . $reason . '. No automatic message will be sent to this phone or email again.', [], $kind);
	if ($kind === 'human') pqt_crm_log('lead_opt_out', pqt_crm_lead_ref($lead));
	else pqt_crm_log('lead_opt_out', pqt_crm_lead_ref($lead), 0, 0, 'Automation');
	return ['success', 'Opt-out saved. Automation will never contact this phone or email again.'];
}

function pqt_crm_close_tasks($lead_id) {
	global $wpdb;
	$wpdb->query($wpdb->prepare('UPDATE ' . pqt_crm_table('crm_tasks') . " SET status = 'cancelled', done_at = %s WHERE lead_id = %d AND status = 'open'", pqt_crm_now(), $lead_id));
	pqt_crm_refresh_next_action($lead_id);
}

function pqt_crm_finish_task($task_id, $status, $lead = null) {
	global $wpdb;
	$t = $wpdb->get_row($wpdb->prepare('SELECT * FROM ' . pqt_crm_table('crm_tasks') . ' WHERE id = %d', $task_id));
	if (!$t || $t->status !== 'open') return ['error', 'This item is already closed.'];
	// From a lead page, only that lead's own tasks: the permission check below is made against $lead.
	if ($lead && (int) $t->lead_id !== (int) $lead->id) return ['error', 'This task belongs to another lead.'];
	$me = pqt_crm_me();
	$l = $lead ?: ($t->lead_id ? pqt_crm_lead($t->lead_id) : null);
	$mine = (int) $t->owner_id === (int) $me->id;
	if (!$mine && !($l && pqt_crm_can_edit_lead($l)) && !pqt_crm_can('pqt_assign_leads')) return ['error', 'You can only close your own tasks.'];
	$wpdb->update(pqt_crm_table('crm_tasks'), ['status' => $status, 'done_at' => pqt_crm_now(), 'done_by' => (int) $me->id], ['id' => $task_id]);
	if ($t->lead_id) {
		pqt_crm_refresh_next_action($t->lead_id);
		pqt_crm_lead_event($t->lead_id, 'task', pqt_crm_label(pqt_crm_task_kinds(), $t->kind) . ($status === 'done' ? ' done' : ' cancelled') . ($t->note !== '' ? ': ' . $t->note : '') . '.');
	}
	return ['success', $status === 'done' ? 'Marked as done.' : 'Cancelled.'];
}

function pqt_crm_handle_tasks_action() {
	if (!pqt_crm_csrf_ok('tasks')) return ['error', 'Your session expired. Please try again.'];
	$do = sanitize_key($_POST['do'] ?? '');
	if (in_array($do, ['done', 'cancel'], true)) return pqt_crm_finish_task(absint($_POST['task_id'] ?? 0), $do === 'done' ? 'done' : 'cancelled');
	if ($do === 'add') {
		$due = pqt_crm_local_to_gmt(wp_unslash($_POST['due'] ?? ''));
		$note = mb_substr(sanitize_text_field(wp_unslash($_POST['note'] ?? '')), 0, 500);
		if ($due === '' || $note === '') return ['error', 'Please add what to do and when.'];
		pqt_crm_add_task(0, pqt_crm_me()->id, 'task', $due, $note);
		return ['success', 'Task added.'];
	}
	return ['error', 'Unknown action.'];
}

function pqt_crm_handle_discovery_action() {
	if (!pqt_crm_can('pqt_auto_leads')) return ['error', 'You do not have access to outbound discovery.'];
	if (!pqt_crm_csrf_ok('discovery')) return ['error', 'Your session expired. Please try again.'];
	$do = sanitize_key($_POST['do'] ?? '');
	$p = wp_unslash($_POST);

	if ($do === 'add') {
		[$id, $how] = pqt_crm_add_discovery($p, 'human');
		if (!$id) return ['error', $how];
		return $how === 'duplicate' ? ['error', 'This post was already added (#' . $id . '). Nothing new was saved.'] : ['success', 'Enquiry saved for review. The service, relevance and a reply were filled in for you: check them before replying.'];
	}

	$d = pqt_crm_discovery(absint($p['discovery_id'] ?? 0));
	if (!$d) return ['error', 'This enquiry no longer exists.'];
	$me = pqt_crm_me();

	if ($do === 'viewed') {
		if (!$d->viewed_at) $GLOBALS['wpdb']->update(pqt_crm_table('crm_discoveries'), ['viewed_at' => pqt_crm_now()], ['id' => $d->id]);
		return ['success', ''];
	}

	if ($do === 'assign') {
		$to = absint($p['assigned_to'] ?? 0);
		$ok = $to === 0 || in_array($to, array_map(fn($a) => (int) $a->id, pqt_crm_lead_assignees()), true);
		if (!$ok) return ['error', 'That person cannot receive enquiries.'];
		$GLOBALS['wpdb']->update(pqt_crm_table('crm_discoveries'), ['assigned_to' => $to, 'viewed_at' => $d->viewed_at ?: pqt_crm_now(), 'updated_at' => pqt_crm_now()], ['id' => $d->id]);
		$acc = $to ? pqt_crm_account($to) : null;
		pqt_crm_log('discovery_assign', 'Enquiry #' . $d->id . ($acc ? ' given to ' . $acc->display_name : ' unassigned'));
		return ['success', $acc ? 'Given to ' . $acc->display_name . '. It shows in their "Given to me" tab.' : 'Nobody is handling this post now.'];
	}

	if ($do === 'status') {
		$st = sanitize_key($p['status'] ?? '');
		if (!isset(pqt_crm_discovery_statuses()[$st]) || in_array($st, ['converted', 'rejected'], true)) return ['error', 'Unknown status.'];
		$fields = ['status' => $st, 'reviewed_by' => (int) $me->id, 'viewed_at' => $d->viewed_at ?: pqt_crm_now(), 'updated_at' => pqt_crm_now()];
		if (isset($p['suggested_reply'])) $fields['suggested_reply'] = mb_substr(sanitize_textarea_field((string) $p['suggested_reply']), 0, 3000);
		$GLOBALS['wpdb']->update(pqt_crm_table('crm_discoveries'), $fields, ['id' => $d->id]);
		pqt_crm_log('discovery_status', 'Enquiry #' . $d->id . ': ' . pqt_crm_discovery_statuses()[$st]);
		return ['success', 'Marked as ' . pqt_crm_discovery_statuses()[$st] . '.'];
	}

	// One click: "They replied" or "Make lead" turns the post into a lead at once. The lead goes to the
	// person this post was given to, otherwise to the normal assignment rules (Admins in turn).
	if ($do === 'restore') {
		if ($d->status !== 'rejected') return ['error', 'This post was not filtered out.'];
		$GLOBALS['wpdb']->update(pqt_crm_table('crm_discoveries'), ['status' => 'discovered', 'intent_reason' => mb_substr('Put back by a team member. ' . $d->intent_reason, 0, 255), 'reviewed_by' => (int) $me->id, 'updated_at' => pqt_crm_now()], ['id' => $d->id]);
		pqt_crm_log('discovery_status', 'Enquiry #' . $d->id . ' put back in New (not an advert)');
		return ['success', 'Put back in the New tab.'];
	}

	if ($do === 'quicklead') {
		if ($d->lead_id) return ['error', 'Already a lead: ' . pqt_crm_lead_ref($d->lead_id) . '.'];
		[$id, $how] = pqt_crm_capture_lead([
			'name' => $d->author, 'service' => $d->service,
			'source' => $d->source === 'community' ? 'community' : 'public_enquiry', 'source_detail' => $d->source,
			'source_url' => $d->source_url, 'original_enquiry' => $d->enquiry, 'travel_when' => $d->travel_info,
			'discovery_id' => $d->id, 'owner_id' => (int) $d->assigned_to,
		], 'human');
		if (!$id) return ['error', $how];
		$GLOBALS['wpdb']->update(pqt_crm_table('crm_discoveries'), ['status' => 'converted', 'lead_id' => $id, 'reviewed_by' => (int) $me->id, 'viewed_at' => $d->viewed_at ?: pqt_crm_now(), 'updated_at' => pqt_crm_now()], ['id' => $d->id]);
		$lead = pqt_crm_lead($id);
		// Never leave it with nobody: if the rules gave it to no one (manual mode), the person who made it keeps it.
		if ($lead && !$lead->owner_id && $me && $me->id > 0) { pqt_crm_assign_lead($lead, (int) $me->id, 'Made from outbound post #' . $d->id, 'assign'); $lead = pqt_crm_lead($id); }
		$o = $lead && $lead->owner_id ? pqt_crm_account($lead->owner_id) : null;
		pqt_crm_log('discovery_convert', 'Enquiry #' . $d->id . ' became lead ' . pqt_crm_lead_ref($id));
		return ['success', 'Lead ' . pqt_crm_lead_ref($id) . ' made' . ($o ? ' and given to ' . $o->display_name : ' (no one to assign yet)') . '. Add their phone on the lead page when they share it.'];
	}

	if ($do === 'convert') {
		if ($d->lead_id) return ['error', 'Already a lead: ' . pqt_crm_lead_ref($d->lead_id) . '.'];
		[$id, $how] = pqt_crm_capture_lead([
			'name'             => sanitize_text_field((string) ($p['name'] ?? $d->author)),
			'phone'            => sanitize_text_field((string) ($p['phone'] ?? '')),
			'email'            => sanitize_email((string) ($p['email'] ?? '')),
			'service'          => $d->service,
			'source'           => $d->source === 'community' ? 'community' : 'public_enquiry',
			'source_detail'    => $d->source,
			'source_url'       => $d->source_url,
			'original_enquiry' => $d->enquiry,
			'travel_when'      => $d->travel_info,
			'discovery_id'     => $d->id,
			'consent_channels' => array_map('sanitize_key', (array) ($p['consent_channels'] ?? [])),
			'consent_note'     => sanitize_text_field((string) ($p['consent_note'] ?? '')),
			'owner_id'         => (int) ($d->assigned_to ?: $me->id),
		], 'human');
		if (!$id) return ['error', $how];
		$GLOBALS['wpdb']->update(pqt_crm_table('crm_discoveries'), ['status' => 'converted', 'lead_id' => $id, 'reviewed_by' => (int) $me->id, 'updated_at' => pqt_crm_now()], ['id' => $d->id]);
		return ['success', 'Converted to lead ' . pqt_crm_lead_ref($id) . '. It is assigned to ' . ($d->assigned_to && (int) $d->assigned_to !== (int) $me->id ? 'the person this post was given to' : 'you') . '; hand it over with a comment if someone else should handle it.', $id];
	}
	return ['error', 'Unknown action.'];
}
