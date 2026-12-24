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
  $$('[data-autosubmit]').forEach(function (el) {
    el.addEventListener('change', function () {
      if (window.confirm('Change this role now?')) el.form.submit(); else el.form.reset();
    });
  });

  /* ---------- table search ---------- */
  $$('[data-filter]').forEach(function (input) {
    var table = $(input.getAttribute('data-filter')); if (!table) return;
    var empty = table.parentNode.querySelector('[data-empty]');
    input.addEventListener('input', function () {
      var q = input.value.trim().toLowerCase(), shown = 0;
      $$('[data-row]', table).forEach(function (r) { var hit = r.textContent.toLowerCase().indexOf(q) !== -1; r.hidden = !hit; if (hit) shown++; });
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
    { id: 'roles', words: ['roles', 'difference', 'supervisor', 'crm admin', 'manager', 'team member', 'operator', 'ceo'], chip: 'Explain the roles',
      answer: function () {
        return 'Supervisor: the website administrator. Full control of the website and the CRM. Only the Supervisor can create CRM Admins.\n\nCRM Admin (for example the CEO): full control of the CRM and can add staff, but cannot open the website dashboard.\n\nManager: sees all leads, assigns work and follows team performance.\n\nTeam Member: works on their own leads, calls and follow-ups.\n\nAuto Leads Operator: reviews automatically found enquiries and research posts.';
      } },
    { id: 'add', cap: 'pqt_manage_team', words: ['add', 'new member', 'new employee', 'create account', 'create user', 'hire', 'invite'], chip: 'Add a team member',
      answer: function () {
        return 'Open ' + link('team', 'Team') + ', fill in "Add a team member" (name, work email, role) and press Add team member.\n\nThey get an email with a link to set their own password. You never see or type their password.' + (ctx.role === 'pqt_super' ? '' : '\n\nNote: only the Supervisor can add a CRM Admin.');
      } },
    { id: 'changerole', cap: 'pqt_manage_team', words: ['change role', 'promote', 'make manager', 'switch role'],
      answer: function () { return 'In ' + link('team', 'Team') + ', pick the new role in the person\'s Role menu. You are asked to confirm, then it changes at once. The change is saved in the activity log.'; } },
    { id: 'disable', cap: 'pqt_manage_team', words: ['remove', 'deactivate', 'disable', 'left the company', 'leaver', 'block', 'fire', 'delete user'], chip: 'Someone left the company',
      answer: function () { return 'In ' + link('team', 'Team') + ', press Deactivate next to their name. They are signed out of every device immediately and cannot sign in again. Their records stay, so nothing is lost. You can Reactivate them later.'; } },
    { id: 'password', words: ['password', 'forgot', 'reset', 'change password', 'cannot sign in', 'locked', "can't login", 'login problem'], chip: 'Change my password',
      answer: function () { return 'Sign out, then press "Forgot password?" on the sign-in page. A link is emailed to you to choose a new password.\n\nAfter 5 wrong attempts, sign-in pauses for 15 minutes for safety. If you are still stuck, ask your CRM admin.'; } },
    { id: 'activity', cap: 'pqt_view_reports', words: ['activity', 'log', 'history', 'who did', 'audit', 'track'], chip: 'Who did what?',
      answer: function () { return 'The ' + link('activity', 'Activity log') + ' shows every sign-in, failed sign-in and team change, with who did it, when, and from which IP address. Use the search box to find a person or an action.'; } },
    { id: 'safety', words: ['safe', 'security', 'secure', 'hack', 'share account', 'private'], chip: 'Is my account safe?',
      answer: function () { return 'Your password is stored encrypted and nobody can read it. Every sign-in is logged. Please do not share your account, and sign out on shared computers. If you think someone used your account, tell your admin: they can sign you out of every device at once.'; } },
    { id: 'wpadmin', words: ['website dashboard', 'wp-admin', 'wordpress', 'edit website', 'website pages'],
      answer: function () { return ctx.role === 'pqt_super' ? 'As Supervisor you can use the website dashboard as before. Team accounts cannot: they are sent back to the CRM if they try.' : 'CRM accounts cannot open the website dashboard. This keeps the website safe. If something on the website needs changing, ask the Supervisor.'; } },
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
})();
