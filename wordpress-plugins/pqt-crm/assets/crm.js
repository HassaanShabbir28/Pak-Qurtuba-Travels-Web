/**
 * Pak Qurtuba CRM: interface behaviour and the CRM assistant.
 *
 * The assistant answers from the built-in guide below, filtered by the user's permissions, so a
 * team member is never told about screens they cannot open. To connect a real AI later, replace
 * Assistant.answer() with a call to a server endpoint; the chat window stays the same.
 */
(function () {
  'use strict';
  var $ = function (s, r) { return (r || document).querySelector(s); };
  var $$ = function (s, r) { return Array.prototype.slice.call((r || document).querySelectorAll(s)); };
  var reduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

  /* ---------- sidebar (mobile) ---------- */
  var side = $('#side'), scrim = $('.side-scrim');
  function setSide(open) {
    if (!side) return;
    side.classList.toggle('is-open', open);
    if (scrim) scrim.hidden = !open;
    var btn = $('[data-side-open]'); if (btn) btn.setAttribute('aria-expanded', String(open));
    if (open) { var f = $('.nav__link', side); if (f) f.focus(); }
  }
  $$('[data-side-open]').forEach(function (b) { b.addEventListener('click', function () { setSide(true); }); });
  $$('[data-side-close]').forEach(function (b) { b.addEventListener('click', function () { setSide(false); }); });
  document.addEventListener('keydown', function (e) { if (e.key === 'Escape') { setSide(false); closeMenus(); } });

  /* ---------- account menu ---------- */
  function closeMenus() { $$('details.menu[open]').forEach(function (d) { d.open = false; }); }
  document.addEventListener('click', function (e) { if (!e.target.closest('details.menu')) closeMenus(); });

  /* ---------- password show / hide ---------- */
  $$('[data-toggle-password]').forEach(function (b) {
    b.addEventListener('click', function () {
      var i = b.parentNode.querySelector('input'); var show = i.type === 'password';
      i.type = show ? 'text' : 'password'; b.textContent = show ? 'Hide' : 'Show';
      b.setAttribute('aria-label', show ? 'Hide password' : 'Show password');
    });
  });

  /* ---------- forms: validation, loading state, confirm, auto-submit ---------- */
  $$('form').forEach(function (form) {
    form.addEventListener('submit', function (e) {
      if (form.hasAttribute('data-validate')) {
        var ok = true;
        $$('[required]', form).forEach(function (el) {
          var field = el.closest('.field'); var bad = !el.checkValidity();
          if (field) field.classList.toggle('is-invalid', bad);
          if (bad && ok) { ok = false; el.focus(); }
        });
        if (!ok) { e.preventDefault(); return; }
      }
      var msg = form.getAttribute('data-confirm');
      if (msg && !window.confirm(msg)) { e.preventDefault(); return; }
      var btn = $('[type="submit"][data-loading-text]', form);
      if (btn) { btn.disabled = true; btn.textContent = btn.getAttribute('data-loading-text'); }
    });
  });
  $$('[data-autosubmit-plain]').forEach(function (el) { el.addEventListener('change', function () { el.form.submit(); }); });
  $$('[data-autosubmit]').forEach(function (el) {
    el.addEventListener('change', function () {
      if (window.confirm('Change this role now?')) el.form.submit(); else el.form.reset();
    });
  });

  /* ---------- lead stage: ask for a reason when closing ---------- */
  $$('[data-stage-select]').forEach(function (sel) {
    var form = sel.form, reason = $('[data-stage-reason]', form), value = $('[data-stage-value]', form);
    function sync() {
      var v = sel.value;
      if (reason) { reason.hidden = !(v === 'lost' || v === 'closed' || v === 'opted_out'); $('input', reason).required = v === 'lost' || v === 'closed'; }
      if (value) value.hidden = v !== 'booked';
    }
    sel.addEventListener('change', sync); sync();
  });

  /* ---------- copy a suggested reply ---------- */
  $$('[data-copy]').forEach(function (b) {
    b.addEventListener('click', function () {
      var src = $('[data-copy-src]', b.closest('form')); if (!src) return;
      var done = function () { var t = b.textContent; b.textContent = 'Copied'; setTimeout(function () { b.textContent = t; }, 1500); };
      if (navigator.clipboard) navigator.clipboard.writeText(src.value).then(done); else { src.select(); document.execCommand('copy'); done(); }
    });
  });

  /* ---------- outbound discovery (all delegated, so posts refreshed after saving keep working) ---------- */
  var toast = function (msg, type) {
    var t = $('#crm-toast');
    if (!t) { t = document.createElement('div'); t.id = 'crm-toast'; t.setAttribute('role', 'status'); document.body.appendChild(t); }
    t.className = 'toast toast--' + (type || 'success') + ' is-on'; t.textContent = msg;
    clearTimeout(t._h); t._h = setTimeout(function () { t.classList.remove('is-on'); }, 3500);
  };
  var bump = function (k, n) { var c = $('[data-vtab="' + k + '"] .count'); if (c) c.textContent = Math.max(0, (parseInt(c.textContent, 10) || 0) + n); };

  document.addEventListener('click', function (e) {
    // Copy the reply and open the post, or open WhatsApp with the reply typed in.
    var b = e.target.closest('[data-copy-open],[data-wa]');
    if (b) {
      var src = $('[data-copy-src]', b.closest('.drawer') || document); if (!src) return;
      var url = b.getAttribute('data-copy-open') || ('https://wa.me/' + b.getAttribute('data-wa') + '?text=' + encodeURIComponent(src.value));
      if (navigator.clipboard) navigator.clipboard.writeText(src.value).catch(function () {});
      window.open(url, '_blank', 'noopener');
      var t = b.textContent; b.textContent = b.hasAttribute('data-wa') ? 'Opened: press Send' : 'Copied: paste with Ctrl+V'; setTimeout(function () { b.textContent = t; }, 4000);
      return;
    }
    var c = e.target.closest('[data-drawer-close]');
    if (c) { e.preventDefault(); var d = c.closest('details.sub'); if (d) d.open = false; }
  });
  document.addEventListener('keydown', function (e) { if (e.key === 'Escape') $$('details.sub[open]').forEach(function (o) { o.open = false; }); });

  // 'toggle' does not bubble, so listen in the capture phase.
  document.addEventListener('toggle', function (e) {
    var d = e.target; if (!d.matches || !d.matches('details.sub') || !$('.drawer', d)) return;
    var li = d.closest('.found__item');
    if (d.open) {
      $$('details.sub[open]').forEach(function (o) { if (o !== d && $('.drawer', o)) o.open = false; });
      document.body.classList.add('has-drawer');
      // Opening a post marks it seen: the "New" badge goes, it stays in To do until someone acts on it.
      var id = d.getAttribute('data-viewed'), f = $('#disc-viewed');
      if (id && f) {
        d.setAttribute('data-viewed', '');
        var fd = new FormData(f); fd.set('discovery_id', id);
        fetch(f.action, { method: 'POST', body: fd, credentials: 'same-origin' }).catch(function () {});
        if (li) { li.classList.remove('found__item--new'); var p = $('[data-new-pill]', li); if (p) p.remove(); }
        // In the New tab an opened post moves to Opened (when its panel is closed).
        var cur = $('nav.tabs .is-active');
        if (li && cur && cur.getAttribute('data-vtab') === 'new') { li.setAttribute('data-in-view', '0'); bump('new', -1); bump('todo', 1); }
      }
    } else {
      if (!$('details.sub[open]')) document.body.classList.remove('has-drawer');
      // A post that no longer belongs in this tab leaves the list only when its panel is closed.
      if (li && li.getAttribute('data-in-view') === '0') { li.classList.add('found__item--gone'); setTimeout(function () { li.remove(); }, 400); }
    }
  }, true);

  // Every form in the panel (and "put back") saves in the background; the panel stays open and the
  // post is read again from the server so its status, buttons and lead link are always current.
  document.addEventListener('submit', function (e) {
    var form = e.target, li = form.closest('.found__item');
    if (!li || !window.fetch || !window.DOMParser) return;
    var panel = form.closest('.drawer'), isRestore = !panel;
    var id = li.getAttribute('data-id');
    e.preventDefault();
    var fd = new FormData(form), btn = e.submitter;
    if (btn && btn.name) fd.append(btn.name, btn.value);
    if (btn) btn.disabled = true;
    var act = form.getAttribute('action') || location.href;
    fetch(act, { method: 'POST', body: fd, credentials: 'same-origin' })
      .then(function (r) { return r.text(); })
      .then(function (html) {
        var doc = new DOMParser().parseFromString(html, 'text/html');
        var n = doc.querySelector('.notice'), err = n && n.classList.contains('notice--error');
        toast(n ? n.textContent.trim() : 'Saved.', err ? 'error' : 'success');
        if (err) return null;
        var u = new URL(act, location.href); u.searchParams.set('only', id); u.searchParams.delete('pg');
        return fetch(u.toString(), { credentials: 'same-origin' }).then(function (r) { return r.text(); });
      })
      .then(function (html) {
        if (!html) return;
        var doc = new DOMParser().parseFromString(html, 'text/html');
        var tabs = doc.querySelector('nav.tabs'), cur = $('nav.tabs'); if (tabs && cur) cur.innerHTML = tabs.innerHTML;
        var fresh = doc.querySelector('.found__item[data-id="' + id + '"]');
        if (!fresh) { li.remove(); return; }
        if (isRestore) { li.classList.add('found__item--gone'); setTimeout(function () { li.remove(); }, 400); return; }
        var wasOpen = $('details.sub', li) && $('details.sub', li).open;
        var reply = $('[data-copy-src]', li), txt = reply ? reply.value : null;
        li.className = fresh.className; li.setAttribute('data-in-view', fresh.getAttribute('data-in-view') || '1');
        li.innerHTML = fresh.innerHTML;
        var nd = $('details.sub', li);
        if (nd) { nd.setAttribute('data-viewed', ''); if (wasOpen) nd.open = true; }
        var nr = $('[data-copy-src]', li); if (nr && txt !== null && fd.get('do') !== 'status') nr.value = txt;
        var np = $('[data-new-pill]', li); if (np) np.remove(); li.classList.remove('found__item--new');
      })
      .catch(function () { toast('Could not save. Check the connection and try again.', 'error'); })
      .then(function () { if (btn && document.contains(btn)) btn.disabled = false; });
  });

  /* ---------- table search ---------- */
  $$('[data-filter]').forEach(function (input) {
    var table = $(input.getAttribute('data-filter')); if (!table) return;
    var empty = table.parentNode.querySelector('[data-empty]');
    input.addEventListener('input', function () {
      var q = input.value.trim().toLowerCase(), shown = 0;
      $$('[data-row]', table).forEach(function (r, i) { var hit = r.textContent.toLowerCase().indexOf(q) !== -1 && (q !== '' || i < 10 || !table.id || table.id !== 'kw-table'); r.hidden = !hit; if (hit) shown++; });
      if (empty) empty.hidden = shown !== 0;
    });
  });

  /* ---------- count-up numbers ---------- */
  $$('[data-count]').forEach(function (el) {
    var end = parseInt(el.getAttribute('data-count'), 10) || 0;
    if (reduce || end === 0) return;
    var t0 = null; el.textContent = '0';
    function step(t) { if (!t0) t0 = t; var p = Math.min(1, (t - t0) / 700); el.textContent = String(Math.round(end * (1 - Math.pow(1 - p, 3)))); if (p < 1) requestAnimationFrame(step); }
    requestAnimationFrame(step);
  });

  /* ---------- CRM assistant ---------- */
  var ctx = window.PQCRM;
  var panel = $('#ai'); if (!ctx || !panel) return;
  var log = $('[data-ai-log]', panel), chips = $('[data-ai-chips]', panel), form = $('[data-ai-form]', panel), input = $('input', form);
  var fab = $('[data-ai-open]');
  var can = function (cap) { return ctx.caps.indexOf(cap) !== -1; };
  var pageUrl = function (slug) { for (var i = 0; i < ctx.pages.length; i++) if (ctx.pages[i].slug === slug) return ctx.pages[i].url; return ''; };
  var link = function (slug, text) { var u = pageUrl(slug); return u ? '<a href="' + u + '">' + text + '</a>' : text; };

  // The guide. Each topic: words that trigger it, who may see it, and the answer.
  var GUIDE = [
    { id: 'role', words: ['role', 'who am i', 'my access', 'permission', 'what can i', 'allowed'], chip: 'What can I do?',
      answer: function () {
        return 'You are signed in as ' + ctx.roleLabel + '.\n\nYou can open: ' + ctx.pages.map(function (p) { return p.label; }).join(', ') + '.\n\nThe full list of what your role allows is in "Your access" on the ' + link('overview', 'Overview') + ' page.';
      } },
    { id: 'roles', words: ['roles', 'difference', 'supervisor', 'crm admin', 'admin', 'manager', 'team member', 'operator', 'ceo'], chip: 'Explain the roles',
      answer: function () {
        return 'CRM Supervisor: the one CRM owner. Full control, creates Admins, and is the only one who can transfer ownership.\n\nAdmin - PQT CRM (for example the CEO): runs the CRM and manages Managers, Team Members and Operators. Cannot change the Supervisor or other Admins.\n\nManager: sees all leads, assigns work, follows team performance and can preview Team Members\' dashboards.\n\nTeam Member: works on their own leads, calls and follow-ups.\n\nAuto Leads Operator: reviews automatically found enquiries and research posts.';
      } },
    { id: 'leads', cap: 'pqt_own_leads', words: ['lead', 'leads', 'customer', 'enquiry', 'inquiry', 'add lead', 'new lead'], chip: 'Working with leads',
      answer: function () { return 'Open ' + link('leads', 'Leads') + '. "My leads" shows yours, "Unassigned" shows leads nobody has yet: open one and press "Take this lead". To add a phone call or office visit, use "Add lead" at the bottom of that page. If the same phone or email already has an open lead, the enquiry is added to it instead of making a duplicate.'; } },
    { id: 'handover', cap: 'pqt_own_leads', words: ['hand over', 'handover', 'assign', 'reassign', 'give lead', 'transfer lead', 'pass'], chip: 'Hand over a lead',
      answer: function () { return 'Open the lead and use "Hand over" on the right. Choose the person and write a short comment saying why and what they should do next. The comment is saved in the lead\'s history and the activity log.'; } },
    { id: 'stage', cap: 'pqt_own_leads', words: ['stage', 'pipeline', 'status', 'booked', 'lost', 'quotation', 'qualified'],
      answer: function () { return 'On a lead, "Move to stage" updates where it is in the pipeline: contacted, customer replied, requirements collected, qualified, quotation sent, following up, booking pending, booking confirmed. Closing as Lost or Closed asks for a reason. Only mark "Booking confirmed" once the booking is really confirmed.'; } },
    { id: 'tasks', cap: 'pqt_own_leads', words: ['task', 'follow up', 'follow-up', 'callback', 'call back', 'reminder', 'schedule'], chip: 'Schedule a follow-up',
      answer: function () { return 'On a lead, use "Calls and follow-ups" to schedule a call, callback or follow-up. Everything due appears in ' + link('tasks', 'My tasks') + ', overdue items first.'; } },
    { id: 'optout', cap: 'pqt_own_leads', words: ['opt out', 'optout', 'stop messages', 'do not contact', 'unsubscribe', 'permission', 'consent'],
      answer: function () { return 'On a lead, "Contact permission" shows which channels automation may use and why. Tick a channel only if the customer asked or agreed, and note how. If a customer asks not to be contacted, press "Customer opted out": automation will never message that phone or email again.'; } },
    { id: 'discovery', cap: 'pqt_auto_leads', words: ['outbound', 'discovery', 'found', 'facebook group', 'post', 'search'], chip: 'Outbound discovery',
      answer: function () { return 'In ' + link('discovery', 'Outbound discovery') + ' add public posts where someone asks for Umrah, Hajj or tickets. Review each one, copy the suggested reply and post it from the company account, then mark it. When they share contact details or reply, press "Convert to lead".'; } },
    { id: 'estop', cap: 'pqt_manage_settings', words: ['emergency', 'stop automation', 'pause all', 'test mode', 'automation settings', 'settings'],
      answer: function () { return 'Open ' + link('settings', 'Automation settings') + '.' + ' The red "Stop all automation" button stops every automatic message at once. Test mode keeps automatic messages inside the CRM instead of sending them. Connection keys can only be added by the CRM Supervisor and are never shown again.'; } },
    { id: 'add', cap: 'pqt_manage_team', words: ['add', 'new member', 'new employee', 'create account', 'create user', 'hire', 'invite', 'username'], chip: 'Add a team member',
      answer: function () {
        return 'Open ' + link('team', 'Team') + ' and scroll to "Add a team member". Enter their name, work email and a username, pick a role and, if you like, a photo. Leave the password empty and they get an emailed invitation to choose their own password (recommended). If you type a password instead, give it to them privately: it is never shown again.';
      } },
    { id: 'member', cap: 'pqt_manage_team', words: ['details', 'edit member', 'change role', 'promote', 'make manager', 'switch role', 'photo', 'picture'],
      answer: function () { return 'In ' + link('team', 'Team') + ', press Manage next to the person. There you can edit their name, email and photo, send a reset link or set a new password, change their role, and deactivate them. Every change is saved in the activity log.'; } },
    { id: 'setpw', cap: 'pqt_manage_team', words: ['see password', 'show password', 'view password', 'their password', 'reset their', 'password request'], chip: 'Reset a member password',
      answer: function () { return 'Nobody can see a saved password, not even the Supervisor. Open the person from ' + link('team', 'Team') + ' and press "Email them a reset link", or set a new password and give it to them privately. People who used Forgot password appear at the top of the Team page.'; } },
    { id: 'disable', cap: 'pqt_manage_team', words: ['remove', 'deactivate', 'disable', 'left the company', 'leaver', 'block', 'fire', 'delete', 'bin'], chip: 'Someone left the company',
      answer: function () { return 'Open the person from ' + link('team', 'Team') + ' (Manage) and press Deactivate. They are signed out everywhere and cannot sign in. To remove them, press Move to Bin. In the ' + link('bin', 'Bin') + ' you can Restore them or Delete permanently.'; } },
    { id: 'viewas', cap: 'pqt_preview_members', words: ['view as', 'their dashboard', 'see dashboard', 'login as', 'open dashboard'], chip: 'See someone\'s dashboard',
      answer: function () { return 'In ' + link('team', 'Team') + ' press Preview next to the person. It opens a read-only page about them; you stay signed in as yourself and every other page is still yours. Previews are logged.' + (ctx.role === 'pqt_super' ? '' : ' You can only preview people below your own role.'); } },
    { id: 'myaccount', words: ['my photo', 'profile picture', 'profile pic', 'my password', 'change my', 'dp'], chip: 'Change my photo or password',
      answer: function () { return 'Open ' + link('account', 'My account') + '. You can change your name, photo, email (we email a confirmation link) and password (you need your current password).' + (ctx.role === 'pqt_super' ? ' Transfer CRM ownership is at the bottom of that page.' : ''); } },
    { id: 'password', words: ['password', 'forgot', 'reset', 'change password', 'cannot sign in', 'locked', "can't login", 'login problem'], chip: 'Forgot password',
      answer: function () { return 'On the sign-in page press "Forgot password?" and enter your username or email. We email you a link that works once for 1 hour. If it does not arrive, ask your admin to send a new link.\n\nAfter 5 wrong attempts, sign-in pauses for 15 minutes for safety.'; } },
    { id: 'activity', cap: 'pqt_view_reports', words: ['activity', 'log', 'history', 'who did', 'audit', 'track'], chip: 'Who did what?',
      answer: function () { return 'The ' + link('activity', 'Activity log') + ' shows every sign-in, failed sign-in and team change, with who did it, when, and from which IP address. Use the search box to find a person or an action.'; } },
    { id: 'safety', words: ['safe', 'security', 'secure', 'hack', 'share account', 'private'], chip: 'Is my account safe?',
      answer: function () { return 'Your password is stored as a one-way hash: nobody, not even the Supervisor, can read it. Every sign-in is logged. Please do not share your account, and sign out on shared computers. If you think someone used your account, tell your admin: they can sign you out of every device at once.'; } },
    { id: 'wpadmin', words: ['website dashboard', 'wp-admin', 'wordpress', 'edit website', 'website pages'],
      answer: function () { return 'The CRM and the website dashboard have separate sign-ins. A CRM account gives no access to the website dashboard, and a website login does not open the CRM.'; } },
    { id: 'leads', words: ['lead', 'leads', 'enquiry', 'inquiry', 'customer', 'booking', 'follow up', 'follow-up', 'assign', 'report', 'call'], chip: 'Where are the leads?',
      answer: function () { return 'Leads, assignments, follow-ups and reports are the next steps being built. Until then, website enquiries still arrive by email and are saved under Leads in the website dashboard, so nothing is missed.'; } },
    { id: 'mobile', words: ['phone', 'mobile', 'tablet', 'menu'],
      answer: function () { return 'The CRM works on phones. Tap the menu button at the top left to see the pages, and the person icon at the top right to sign out.'; } },
    { id: 'hello', words: ['hi', 'hello', 'salam', 'assalam', 'hey', 'thanks', 'thank you', 'shukriya'],
      answer: function () { return 'Wa alaikum assalam, ' + ctx.name + '. Ask me how to do anything in the CRM, or pick one of the suggestions below.'; } },
  ].filter(function (t) { return !t.cap || can(t.cap); });

  var Assistant = {
    answer: function (q) {
      var text = q.toLowerCase(), best = null, score = 0;
      GUIDE.forEach(function (t) {
        var s = 0; t.words.forEach(function (w) { if (text.indexOf(w) !== -1) s += w.length; });
        if (s > score) { score = s; best = t; }
      });
      if (best) return best.answer();
      // Questions about a page by name.
      for (var i = 0; i < ctx.pages.length; i++) {
        if (text.indexOf(ctx.pages[i].label.toLowerCase()) !== -1) return ctx.pages[i].label + ': ' + ctx.pages[i].desc + '\n\n' + link(ctx.pages[i].slug, 'Open ' + ctx.pages[i].label);
      }
      return 'I am not sure about that yet. I can help with your role, adding or deactivating team members, passwords, the activity log and account safety. For anything else, please ask your CRM admin.';
    },
  };

  function add(html, who) {
    var m = document.createElement('div');
    m.className = 'msg msg--' + who;
    if (who === 'me') m.textContent = html; else m.innerHTML = html; // bot text comes only from the guide above
    log.appendChild(m); log.scrollTop = log.scrollHeight;
    return m;
  }
  function reply(q) {
    add(q, 'me');
    var typing = add('<span></span><span></span><span></span>', 'bot'); typing.classList.add('msg--typing');
    setTimeout(function () { typing.remove(); add(Assistant.answer(q), 'bot'); }, reduce ? 0 : 450);
  }
  function renderChips() {
    chips.innerHTML = '';
    GUIDE.filter(function (t) { return t.chip; }).slice(0, 5).forEach(function (t) {
      var b = document.createElement('button'); b.type = 'button'; b.className = 'chip'; b.textContent = t.chip;
      b.addEventListener('click', function () { reply(t.chip); });
      chips.appendChild(b);
    });
  }
  var started = false;
  function open() {
    panel.hidden = false; fab.hidden = true; fab.setAttribute('aria-expanded', 'true');
    if (!started) { started = true; add('Assalam o alaikum, ' + ctx.name + '. I am the CRM assistant. I know this system and what your role (' + ctx.roleLabel + ') can do. How can I help?', 'bot'); renderChips(); }
    input.focus();
  }
  function close() { panel.hidden = true; fab.hidden = false; fab.setAttribute('aria-expanded', 'false'); fab.focus(); }
  fab.addEventListener('click', open);
  $('[data-ai-close]', panel).addEventListener('click', close);
  panel.addEventListener('keydown', function (e) { if (e.key === 'Escape') close(); });
  form.addEventListener('submit', function (e) { e.preventDefault(); var q = input.value.trim(); if (!q) return; input.value = ''; reply(q); });
  /* generate password, photo preview */
  document.addEventListener('click', function (e) {
    var g = e.target.closest('[data-generate]');
    if (g) {
      var f = g.closest('label,.field,form').querySelector('[data-password]'); if (!f) return;
      var c = 'ABCDEFGHJKLMNPQRSTUVWXYZabcdefghijkmnpqrstuvwxyz23456789', v = '', r = new Uint32Array(14);
      crypto.getRandomValues(r); for (var i = 0; i < 14; i++) v += c[r[i] % c.length];
      if (!/\d/.test(v)) v = v.slice(0, 13) + '7'; f.value = v; f.focus(); return;
    }
    var k = e.target.closest('[data-copy-creds]');
    if (k) {
      var box = k.closest('.creds'), t = Array.prototype.map.call(box.querySelectorAll('dt'), function (d) { return d.textContent + ' ' + d.nextElementSibling.textContent; }).join('\n');
      (navigator.clipboard ? navigator.clipboard.writeText(t) : Promise.reject()).then(function () { k.textContent = 'Copied'; }, function () { k.textContent = 'Select and copy'; });
    }
  });
  document.addEventListener('change', function (e) {
    var p = e.target.closest('[data-photo]'); if (!p || !p.files[0]) return;
    var pv = p.closest('.photo-pick').querySelector('[data-photo-preview]'), u = URL.createObjectURL(p.files[0]);
    pv.innerHTML = ''; var im = new Image(64, 64); im.alt = ''; im.src = u; pv.appendChild(im);
  });
})();

/* Owner picker in the lead list (Asana-style): one open at a time, search, panel kept on screen. */
(function () {
  var pickers = document.querySelectorAll('details.picker');
  if (!pickers.length) return;
  function place(d) {
    var btn = d.querySelector('summary'), panel = d.querySelector('.picker__panel');
    if (!panel || window.matchMedia('(max-width:700px)').matches) { if (panel) panel.style.cssText = ''; return; }
    panel.style.position = 'fixed'; panel.style.maxHeight = (innerHeight - 24) + 'px';
    var r = btn.getBoundingClientRect(), w = panel.offsetWidth || 300, h = Math.min(panel.scrollHeight, innerHeight - 24);
    var left = Math.max(12, Math.min(r.right - w, innerWidth - w - 12));
    var below = innerHeight - r.bottom - 12, above = r.top - 12;
    var top = h <= below ? r.bottom + 6 : (h <= above ? r.top - h - 6 : Math.max(12, innerHeight - h - 12));
    panel.style.position = 'fixed'; panel.style.left = left + 'px'; panel.style.top = top + 'px'; panel.style.right = 'auto';
  }
  pickers.forEach(function (d) {
    d.addEventListener('toggle', function () {
      if (!d.open) return;
      pickers.forEach(function (o) { if (o !== d) o.open = false; });
      place(d); requestAnimationFrame(function () { place(d); });
      var s = d.querySelector('[data-picker-search]'); if (s) setTimeout(function () { s.focus(); }, 30);
    });
    var s = d.querySelector('[data-picker-search]');
    if (s) s.addEventListener('input', function () {
      var q = s.value.trim().toLowerCase();
      d.querySelectorAll('.picker__list li').forEach(function (li) { li.hidden = q && li.textContent.toLowerCase().indexOf(q) < 0; });
    });
  });
  document.addEventListener('click', function (e) { pickers.forEach(function (d) { if (d.open && !d.contains(e.target)) d.open = false; }); });
  document.addEventListener('keydown', function (e) { if (e.key === 'Escape') pickers.forEach(function (d) { if (d.open) { d.open = false; d.querySelector('summary').focus(); } }); });
  addEventListener('scroll', function () { pickers.forEach(function (d) { if (d.open) place(d); }); }, { passive: true });
})();

/* "Add lead" buttons open the collapsed add-lead form. */
(function () {
  ['add-lead', 'add-found', 'add-member'].forEach(function (id) {
    var add = document.getElementById(id);
    if (!add || add.tagName !== 'DETAILS') return;
    function openIt() { add.open = true; }
    if (location.hash === '#' + id) openIt();
    if (add.querySelector('[aria-invalid="true"], .field--error, .notice--error, .alert--error')) openIt();
    document.querySelectorAll('a[href="#' + id + '"]').forEach(function (a) { a.addEventListener('click', openIt); });
  });
})();

/* A submit button can ask before it acts (e.g. "Booked" in the progress bar). */
document.addEventListener('submit', function (e) {
  var b = e.submitter;
  var msg = b && b.getAttribute('data-confirm');
  if (msg && !window.confirm(msg)) e.preventDefault();
}, true);

/* Lead history: automatic entries stay folded until asked for. */
(function () {
  var t = document.querySelector('[data-history-toggle]');
  if (!t) return;
  var label = t.textContent;
  t.addEventListener('click', function () {
    var open = t.getAttribute('aria-expanded') !== 'true';
    document.querySelectorAll('[data-history] [data-auto]').forEach(function (li) { li.hidden = !open; });
    t.setAttribute('aria-expanded', open ? 'true' : 'false');
    t.textContent = open ? 'Hide automatic history' : label;
  });
})();
