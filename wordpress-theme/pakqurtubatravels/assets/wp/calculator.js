/*
 * Package Calculator (page template "Package Calculator").
 * Prices come from Theme Options > Package Calculator, printed into #pqc-data by the page.
 * The estimate is worked out in the browser. If the visitor leaves a number, it is sent to the CRM
 * as a lead when they press WhatsApp or booking (only when the CRM is installed).
 */
(function () {
  'use strict';
  var form = document.getElementById('pqc');
  var dataEl = document.getElementById('pqc-data');
  if (!form || !dataEl) return;
  var D = JSON.parse(dataEl.textContent);
  var $ = function (s, r) { return (r || document).querySelector(s); };
  var $$ = function (s, r) { return Array.prototype.slice.call((r || document).querySelectorAll(s)); };
  var CATS = [
    { key: 'adult', label: 'Adults', one: 'adult', help: '' },
    { key: 'child_bed', label: 'Children with bed', one: 'child with bed', help: D.ages.child },
    { key: 'child_nobed', label: 'Children without bed', one: 'child without bed', help: (D.ages.child ? D.ages.child + ', ' : '') + 'shares a bed' },
    { key: 'infant', label: 'Infants', one: 'infant', help: D.ages.infant }
  ];
  var ROOMS = ['sharing', 'quad', 'triple', 'double'];

  var state = { pkg: '', mode: 'same', groups: [], extras: {} };

  function money(n) { return D.currency + ' ' + Math.round(n).toLocaleString('en-US'); }
  function esc(s) { return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); }
  function pkg() { return D.packages[state.pkg] || null; }
  function roomLabel(r) { return (D.rooms[r] && D.rooms[r].label) || r; }
  function catOn(p, key) {
    if (key === 'adult') return true;
    if (!D.cats[key]) return false;
    return !(p && p.kids[key] && p.kids[key].mode === 'disabled');
  }
  function clampInt(v, max) { v = parseInt(v, 10); if (!isFinite(v) || v < 0) v = 0; return Math.min(v, max); }
  function firstRoom(p) {
    for (var i = 0; i < ROOMS.length; i++) { var x = p.rooms[ROOMS[i]]; if (x && x.available) return ROOMS[i]; }
    return '';
  }
  function newGroup(p, adults) { return { room: p ? firstRoom(p) : '', adult: adults == null ? 1 : adults, child_bed: 0, child_nobed: 0, infant: 0 }; }
  function paxOf(g) { return g.adult + g.child_bed + g.child_nobed + g.infant; }
  function totalPax() { return state.groups.reduce(function (s, g) { return s + paxOf(g); }, 0); }

  /* Per person rate for one passenger type in a room, or null when not confirmed. */
  function rate(p, room, key) {
    var r = p.rooms[room];
    if (!r || !r.available) return null;
    if (key === 'adult') return r.price;
    var k = p.kids[key] || { mode: 'unconfirmed' };
    if (k.mode === 'adult') return r.price;
    if (k.mode === 'fixed') return k.price == null ? null : k.price;
    return null;
  }

  /* ---------- the estimate ---------- */
  function estimate() {
    var p = pkg();
    if (!p) return null;
    var e = { pkg: p, groups: [], charges: [], total: 0, priced: 0, pending: [], notes: [], counts: { adult: 0, child_bed: 0, child_nobed: 0, infant: 0 } };
    state.groups.forEach(function (g, gi) {
      var out = { n: gi + 1, room: g.room, lines: [], subtotal: 0 };
      CATS.forEach(function (c) {
        var n = g[c.key];
        if (!n || !catOn(p, c.key)) return;
        e.counts[c.key] += n;
        var r = g.room ? rate(p, g.room, c.key) : null;
        var line = { label: c.label, one: c.one, n: n, rate: r, sub: r == null ? null : r * n };
        if (r == null) e.pending.push(n + ' ' + (n === 1 ? c.one : c.label.toLowerCase()) + (state.groups.length > 1 ? ' (group ' + out.n + ')' : ''));
        else { out.subtotal += line.sub; e.priced += n; }
        out.lines.push(line);
      });
      var beds = g.adult + g.child_bed, cap = g.room && D.rooms[g.room] ? D.rooms[g.room].beds : 0;
      if (cap > 0 && beds > 0) {
        out.rooms = Math.ceil(beds / cap);
        if (beds % cap && D.roomRule === 'note') e.notes.push(beds + ' ' + (beds === 1 ? 'person' : 'people') + ' in ' + roomLabel(g.room) + ': each room is for ' + cap + '. Our team will confirm the room sharing.');
      }
      if (!g.adult && paxOf(g)) e.notes.push('Group ' + out.n + ' has no adult. Children and infants travel with an adult.');
      e.total += out.subtotal;
      e.groups.push(out);
    });
    var kids = e.counts.child_bed + e.counts.child_nobed;
    var all = e.counts.adult + kids + e.counts.infant;
    p.charges.forEach(function (c, i) {
      if (c.type !== 'mandatory' && !state.extras[i]) return;
      var who = c.applies === 'adult' ? e.counts.adult : c.applies === 'child' ? kids : c.applies === 'infant' ? e.counts.infant : all;
      if (!who) return;
      var amt = c.basis === 'fixed' ? c.amount : c.amount * who;
      e.charges.push({ name: c.name, amount: amt, detail: c.basis === 'fixed' ? 'once' : who + ' × ' + money(c.amount) });
      e.total += amt;
    });
    e.pax = all;
    return e;
  }

  /* ---------- rendering ---------- */
  function renderInfo() {
    var p = pkg(), box = $('[data-info]');
    if (!p) { box.hidden = true; return; }
    var prices = ROOMS.filter(function (r) { return p.rooms[r]; }).map(function (r) {
      var x = p.rooms[r];
      return '<li><span>' + esc(roomLabel(r)) + '</span><strong>' + (x.available ? esc(money(x.price)) : 'Not available') + '</strong></li>';
    }).join('');
    var place = function (h) { return [h.distance, h.shuttle ? 'shuttle service' : ''].filter(Boolean).join(' · '); };
    box.innerHTML =
      (p.poster ? '<img class="pqc-info__img" src="' + esc(p.poster) + '" alt="" width="160" height="200" loading="lazy">' : '') +
      '<div class="pqc-info__text"><p class="pqc-info__title">' + esc(p.title) + '</p>' +
      '<ul class="pqc-info__prices" role="list">' + prices + '</ul><p class="pqc-muted small">Per person</p>' +
      '<p><strong>Makkah:</strong> ' + esc(p.makkah.hotel) + (place(p.makkah) ? ' (' + esc(place(p.makkah)) + ')' : '') + '<br><strong>Madinah:</strong> ' + esc(p.madinah.hotel) + (place(p.madinah) ? ' (' + esc(place(p.madinah)) + ')' : '') + '</p>' +
      (p.airline ? '<p><strong>' + esc(p.airline) + ':</strong> ' + esc(p.out.route + ' ' + p.out.date) + '. ' + esc(p.ret.route + ' ' + p.ret.date) + '.</p>' : '') +
      (p.inclusions.length ? '<p><strong>Included:</strong> ' + esc(p.inclusions.join(', ')) + '</p>' : '') +
      (p.url ? '<a class="arrow-link" href="' + esc(p.url) + '">Full package details <svg class="icon" aria-hidden="true"><use href="#i-arrow-right"/></svg></a>' : '') + '</div>';
    box.hidden = false;
  }

  function counter(gi, c, val) {
    var id = 'pqc-' + gi + '-' + c.key;
    return '<div class="pqc-count"><label for="' + id + '"><span>' + esc(c.label) + '</span>' + (c.help ? '<small>' + esc(c.help) + '</small>' : '') + '</label>' +
      '<div class="pqc-count__ctl"><button type="button" data-step="-1" data-g="' + gi + '" data-k="' + c.key + '" aria-label="Remove one ' + esc(c.one) + '"' + (val <= 0 ? ' disabled' : '') + '>−</button>' +
      '<input id="' + id + '" type="number" inputmode="numeric" min="0" max="' + D.maxPax + '" step="1" value="' + val + '" data-g="' + gi + '" data-k="' + c.key + '">' +
      '<button type="button" data-step="1" data-g="' + gi + '" data-k="' + c.key + '" aria-label="Add one ' + esc(c.one) + '"' + (totalPax() >= D.maxPax ? ' disabled' : '') + '>+</button></div></div>';
  }

  function renderGroups() {
    var p = pkg(), wrap = $('[data-groups]');
    if (!p) { wrap.innerHTML = ''; return; }
    var many = state.mode === 'mixed';
    wrap.innerHTML = state.groups.map(function (g, gi) {
      var rooms = ROOMS.filter(function (r) { return p.rooms[r]; }).map(function (r) {
        var x = p.rooms[r], d = D.rooms[r] || {};
        return '<label class="pqc-room' + (x.available ? '' : ' is-off') + '"><input type="radio" name="room-' + gi + '" value="' + r + '" data-g="' + gi + '"' + (g.room === r ? ' checked' : '') + (x.available ? '' : ' disabled') + '>' +
          '<span><strong>' + esc(roomLabel(r)) + '</strong><em>' + (x.available ? esc(money(x.price)) : 'Not available') + '</em>' + (d.explain ? '<small>' + esc(d.explain) + '</small>' : '') + '</span></label>';
      }).join('');
      return '<div class="pqc-group">' +
        (many ? '<div class="pqc-group__head"><p class="pqc-group__title">Room group ' + (gi + 1) + '</p>' + (state.groups.length > 1 ? '<button class="pqc-group__remove" type="button" data-remove="' + gi + '">Remove</button>' : '') + '</div>' : '') +
        '<div class="pqc-rooms" role="radiogroup" aria-label="Room type' + (many ? ' for group ' + (gi + 1) : '') + '">' + rooms + '</div>' +
        '<div class="pqc-counts">' + CATS.filter(function (c) { return catOn(p, c.key); }).map(function (c) { return counter(gi, c, g[c.key]); }).join('') + '</div></div>';
    }).join('');
    var add = $('[data-add-group]');
    add.hidden = !many || state.groups.length >= D.maxGroups;
    var n = totalPax();
    $('[data-pax]').textContent = n ? 'Total travellers: ' + n + (n >= D.maxPax ? '. For bigger groups, please message us.' : '') : 'Add at least one traveller.';
  }

  function renderExtras() {
    var box = $('[data-extras]'), p = pkg();
    if (!box) return;
    var step = $('#pqc-step-3');
    var list = p ? p.charges : [];
    if (step) step.hidden = !list.length;
    box.innerHTML = list.map(function (c, i) {
      var per = c.basis === 'fixed' ? 'once per booking' : 'per person';
      if (c.type === 'mandatory') return '<p class="pqc-extra"><strong>' + esc(c.name) + '</strong> ' + esc(money(c.amount)) + ' ' + per + ' (always added)' + (c.description ? '<small>' + esc(c.description) + '</small>' : '') + '</p>';
      return '<label class="pqc-extra"><input type="checkbox" data-extra="' + i + '"' + (state.extras[i] ? ' checked' : '') + '> <span><strong>' + esc(c.name) + '</strong> ' + esc(money(c.amount)) + ' ' + per + (c.description ? '<small>' + esc(c.description) + '</small>' : '') + '</span></label>';
    }).join('');
  }

  function renderSummary() {
    var box = $('[data-summary]'), e = estimate(), acts = $('[data-actions]'), bar = $('[data-bar]');
    if (!e) { box.innerHTML = '<p class="pqc-muted">' + esc(D.text.empty) + '</p>'; acts.hidden = true; bar.hidden = true; return; }
    if (!e.pax) { box.innerHTML = '<p class="pqc-muted">Add at least one traveller.</p>'; acts.hidden = true; bar.hidden = true; return; }
    var p = e.pkg, h = '';
    h += '<p class="pqc-sum__pkg">' + esc(p.title) + '</p>';
    if (p.out.date) h += '<p class="pqc-muted small">' + esc(p.out.date + ' to ' + p.ret.date) + (p.airline ? ' · ' + esc(p.airline) : '') + '</p>';
    h += '<p class="pqc-sum__pax">' + paxText(e) + '</p>';
    e.groups.forEach(function (g) {
      if (!g.lines.length) return;
      h += '<div class="pqc-sum__group"><p class="pqc-sum__gtitle">' + (e.groups.length > 1 ? 'Group ' + g.n + ': ' : '') + esc(g.room ? roomLabel(g.room) : 'No room chosen') + (g.rooms ? ' <small>(' + g.rooms + ' room' + (g.rooms > 1 ? 's' : '') + ')</small>' : '') + '</p><ul role="list">';
      g.lines.forEach(function (l) {
        h += '<li><span>' + l.n + ' ' + esc(who(l)) + (l.rate != null ? ' at ' + esc(money(l.rate)) : '') + '</span><strong>' + (l.rate != null ? esc(money(l.sub)) : '<em class="pqc-warn">' + esc(D.text.missing) + '</em>') + '</strong></li>';
      });
      h += '</ul>' + (e.groups.length > 1 ? '<p class="pqc-sum__sub"><span>Group subtotal</span><strong>' + esc(money(g.subtotal)) + '</strong></p>' : '') + '</div>';
    });
    e.charges.forEach(function (c) { h += '<p class="pqc-sum__sub"><span>' + esc(c.name) + ' <small>' + esc(c.detail) + '</small></span><strong>' + esc(money(c.amount)) + '</strong></p>'; });
    var partial = e.pending.length > 0;
    h += '<div class="pqc-sum__total' + (partial ? ' is-partial' : '') + '"><span>' + (partial ? 'Partial estimate' : 'Estimated total') + '</span><strong>' + esc(money(e.total)) + '</strong></div>';
    if (!partial && e.pax > 1 && e.priced === e.pax) h += '<p class="pqc-muted small pqc-sum__avg">About ' + esc(money(e.total / e.pax)) + ' per person on average</p>';
    if (partial) h += '<div class="pqc-alert"><strong>Not included in this total:</strong> ' + esc(e.pending.join(', ')) + '. ' + esc(D.text.missing) + '. Our team will confirm these prices.</div>';
    e.notes.forEach(function (n) { h += '<p class="pqc-note">' + esc(n) + '</p>'; });
    box.innerHTML = h;
    acts.hidden = false;
    bar.hidden = false;
    $('[data-bar-total]').textContent = money(e.total) + (partial ? ' +' : '');
  }

  function who(l) { return l.n === 1 ? l.one : l.label.toLowerCase(); }
  function paxText(e) {
    var c = e.counts, bits = [];
    if (c.adult) bits.push(c.adult + (c.adult === 1 ? ' adult' : ' adults'));
    if (c.child_bed) bits.push(c.child_bed + (c.child_bed === 1 ? ' child with bed' : ' children with bed'));
    if (c.child_nobed) bits.push(c.child_nobed + (c.child_nobed === 1 ? ' child without bed' : ' children without bed'));
    if (c.infant) bits.push(c.infant + (c.infant === 1 ? ' infant' : ' infants'));
    return e.pax + (e.pax === 1 ? ' traveller' : ' travellers') + ': ' + bits.join(', ');
  }

  function render() {
    $$('[data-needs-package]').forEach(function (el) { el.disabled = !pkg(); el.classList.toggle('is-waiting', !pkg()); });
    var modes = $('[data-modes]');
    if (modes) modes.hidden = !(D.modes.same && D.modes.mixed);
    renderInfo(); renderGroups(); renderExtras(); renderSummary();
  }

  /* ---------- plain text (copy, WhatsApp) and print ---------- */
  function summaryText(e) {
    var rooms = e.groups.filter(function (g) { return g.lines.length; }).map(function (g) {
      return '- ' + (g.room ? roomLabel(g.room) : '?') + ': ' + g.lines.map(function (l) { return l.n + ' ' + who(l) + (l.rate != null ? ' × ' + money(l.rate) + ' = ' + money(l.sub) : ' (' + D.text.missing + ')'); }).join('; ');
    }).join('\n');
    var extra = e.charges.map(function (c) { return '- ' + c.name + ': ' + money(c.amount); }).join('\n');
    return { rooms: rooms + (extra ? '\n' + extra : ''), pending: e.pending.length ? '*Prices to confirm:* ' + e.pending.join(', ') + '\n' : '', total: money(e.total) + (e.pending.length ? ' (partial estimate)' : ''), dates: e.pkg.out.date ? e.pkg.out.date + ' to ' + e.pkg.ret.date : '' };
  }
  function fill(tpl, e) {
    var s = summaryText(e);
    return String(tpl || '').replace(/\{package\}/g, e.pkg.title).replace(/\{dates\}/g, s.dates).replace(/\{passengers\}/g, paxText(e)).replace(/\{rooms\}/g, s.rooms).replace(/\{total\}/g, s.total).replace(/\{pending\}/g, s.pending);
  }
  // For the CRM: one "Label: value" per line, the CRM shows it as a table.
  function crmText(e) {
    var s = summaryText(e), out = ['Package: ' + e.pkg.title];
    if (s.dates) out.push('Dates: ' + s.dates);
    out.push('Travellers: ' + paxText(e).replace(/^[^:]*: /, ''));
    e.groups.forEach(function (g) {
      g.lines.forEach(function (l) {
        out.push((g.room ? roomLabel(g.room) : 'Room') + ', ' + l.n + ' ' + who(l) + ': ' + (l.rate == null ? D.text.missing : (l.n > 1 ? l.n + ' × ' + money(l.rate) + ' = ' : '') + money(l.sub)));
      });
    });
    e.charges.forEach(function (c) { out.push(c.name + ': ' + money(c.amount)); });
    if (e.pending.length) out.push('Prices to confirm: ' + e.pending.join(', '));
    out.push('Estimated total: ' + s.total);
    return out.join('\n');
  }
  function copyText(e) {
    var s = summaryText(e);
    return [D.text.pdfTitle + ': ' + e.pkg.title, s.dates, paxText(e), s.rooms, 'Estimated total: ' + s.total, s.pending.replace(/\*/g, ''), D.text.disclaimer, D.site].filter(Boolean).join('\n');
  }
  function printDoc(e) {
    var s = summaryText(e), p = e.pkg, today = new Date().toLocaleDateString('en-GB', { day: 'numeric', month: 'long', year: 'numeric' });
    var rows = '';
    e.groups.forEach(function (g) {
      g.lines.forEach(function (l) {
        rows += '<tr><td>' + esc(g.room ? roomLabel(g.room) : '') + '</td><td>' + esc(l.label) + '</td><td>' + l.n + '</td><td>' + (l.rate != null ? esc(money(l.rate)) : esc(D.text.missing)) + '</td><td>' + (l.rate != null ? esc(money(l.sub)) : '') + '</td></tr>';
      });
    });
    e.charges.forEach(function (c) { rows += '<tr><td colspan="4">' + esc(c.name + ' (' + c.detail + ')') + '</td><td>' + esc(money(c.amount)) + '</td></tr>'; });
    var el = $('#pqc-print');
    el.innerHTML = '<header class="pqc-print__head"><img src="' + esc(D.logo) + '" alt="Pak Qurtuba Travels" width="160" height="130"><div><p class="pqc-print__title">' + esc(D.text.pdfTitle) + '</p><p>Date: ' + esc(today) + '</p></div></header>' +
      '<h2>' + esc(p.title) + '</h2><p>' + esc(s.dates) + (p.airline ? ' · ' + esc(p.airline + ': ' + p.out.route + ', ' + p.ret.route) : '') + '</p>' +
      '<p><strong>Hotels:</strong> Makkah ' + esc(p.makkah.hotel) + (p.makkah.distance ? ' (' + esc(p.makkah.distance) + ')' : '') + ', Madinah ' + esc(p.madinah.hotel) + (p.madinah.distance ? ' (' + esc(p.madinah.distance) + ')' : '') + '</p>' +
      '<p><strong>Travellers:</strong> ' + esc(paxText(e)) + '</p>' +
      '<table><thead><tr><th>Room</th><th>Traveller</th><th>Number</th><th>Per person</th><th>Subtotal</th></tr></thead><tbody>' + rows + '</tbody>' +
      '<tfoot><tr><th colspan="4">' + (e.pending.length ? 'Partial estimate' : 'Estimated total') + '</th><th>' + esc(money(e.total)) + '</th></tr></tfoot></table>' +
      (e.pending.length ? '<p><strong>Prices to confirm:</strong> ' + esc(e.pending.join(', ')) + '</p>' : '') +
      e.notes.map(function (n) { return '<p>' + esc(n) + '</p>'; }).join('') +
      (p.inclusions.length ? '<p><strong>Included:</strong> ' + esc(p.inclusions.join(', ')) + '</p>' : '') +
      '<p class="pqc-print__small">' + esc(D.text.disclaimer) + ' ' + esc(D.text.pricing) + (D.text.validity ? ' ' + esc(D.text.validity) : '') + '</p>' +
      (p.terms.length ? '<p class="pqc-print__small"><strong>Package terms:</strong> ' + esc(p.terms.join(' ')) + '</p>' : '') +
      '<footer class="pqc-print__foot"><p>' + esc(D.text.pdfContact).replace(/\n/g, '<br>') + '</p><p>' + esc(D.site) + '</p><p>' + esc(D.text.pdfFooter) + '</p></footer>';
    if (el.parentNode !== document.body) document.body.appendChild(el);
    var img = el.querySelector('img'), done = false;
    var go = function () { if (done) return; done = true; window.print(); };
    if (img && !img.complete) { img.onload = img.onerror = go; setTimeout(go, 1500); } else go();
  }
  function status(msg) { var s = $('[data-status]'); s.textContent = msg; setTimeout(function () { s.textContent = ''; }, 4000); }
  // Optional number before WhatsApp or booking: a dialog asks once; Skip goes straight on.
  var leadDlg = document.getElementById('pqc-lead'), asked = false, sent = false;
  function sendLead(e, ph, book) {
    var f = leadDlg.querySelector('form'), p = pkg();
    var sum = function (k) { return state.groups.reduce(function (s, g) { return s + (g[k] || 0); }, 0); };
    var fd = new FormData();
    fd.set('name', f.lead_name.value.trim()); fd.set('phone', ph);
    fd.set('consent', f.lead_consent.checked ? '1' : ''); fd.set('website', f.lead_website.value);
    fd.set('package', p ? (p.title || state.pkg) : ''); fd.set('estimate', crmText(e));
    fd.set('adults', sum('adult')); fd.set('children', sum('child_bed') + sum('child_nobed')); fd.set('infants', sum('infant'));
    fd.set('page', location.href); fd.set('booking', book ? '1' : '');
    var failed = function () { // the popup must not say we have details that did not arrive
      sent = false;
      var x = document.querySelector('#wa-pop .wa-pop__text'); if (x) x.textContent = 'Press the button to send it to our team on WhatsApp.';
    };
    sent = true;
    fetch(leadDlg.dataset.url, { method: 'POST', body: fd, credentials: 'same-origin' }).then(function (r) {
      if (!r.ok) failed(); else status(book ? 'Thank you. Your request is with our team. A consultant will call you to confirm.' : 'Thank you. Our team has your estimate and will contact you.');
    }).catch(failed);
  }
  // book = true: a booking request, the number is needed and there is no Skip.
  function withLead(e, go, book) {
    if (!leadDlg || !window.fetch || !leadDlg.showModal || (asked && !book)) { go(); return; }
    var f = leadDlg.querySelector('form'), err = leadDlg.querySelector('.pqc-lead__err');
    var t = leadDlg.querySelector('.wa-pop__title'), x = leadDlg.querySelector('.wa-pop__text'), skip = leadDlg.querySelector('.wa-pop__actions [value="skip"]'), send = leadDlg.querySelector('[value="send"]');
    t.textContent = book ? 'Request booking confirmation' : 'Want our team to check this estimate?';
    x.textContent = book ? 'Leave your name and number. A consultant will call you to confirm availability and the final price. Nothing is booked or paid yet.' : 'Leave your number and a consultant will confirm the final price with you. This is optional.';
    skip.hidden = !!book; send.textContent = book ? 'Send request' : 'Continue';
    err.textContent = '';
    leadDlg.onclick = function (ev) {
      var b = ev.target.closest('button'); if (!b) return;
      if (b.value === 'send') {
        var ph = f.lead_phone.value.trim();
        if (ph.replace(/\D/g, '').length < 7) { err.textContent = book ? 'Please enter your phone number.' : 'Please enter your phone number, or press Skip.'; f.lead_phone.focus(); return; }
        asked = true; leadDlg.close(); sendLead(e, ph, book); go();
      } else { if (!book) asked = true; leadDlg.close(); }
      if (b.value === 'skip' && !book) go();
    };
    leadDlg.showModal(); f.lead_name.focus();
  }
  function waUrl(e) { return 'https://wa.me/' + D.whatsapp + '?text=' + encodeURIComponent(fill(D.text.waTemplate, e)); }

  /* ---------- events ---------- */
  function setPackage(code, keepGroups) {
    if (!D.packages[code]) code = '';
    state.pkg = code;
    state.extras = {};
    var p = pkg();
    if (!p) { state.groups = []; render(); return; }
    if (!keepGroups || !state.groups.length) state.groups = [newGroup(p, 1)];
    state.groups.forEach(function (g) { var x = p.rooms[g.room]; if (!x || !x.available) g.room = firstRoom(p); CATS.forEach(function (c) { if (!catOn(p, c.key)) g[c.key] = 0; }); });
    render();
    try { var u = new URL(location.href); u.searchParams.set('pkg', code); history.replaceState(null, '', u); } catch (err) {}
  }
  function change(gi, key, val) {
    var g = state.groups[gi]; if (!g) return;
    var others = totalPax() - g[key];
    g[key] = clampInt(val, Math.max(0, D.maxPax - others));
    renderGroups(); renderSummary();
    var el = document.getElementById('pqc-' + gi + '-' + key); if (el && document.activeElement && document.activeElement.tagName !== 'INPUT') { /* keep focus on the clicked button */ }
  }

  form.addEventListener('submit', function (ev) { ev.preventDefault(); });
  form.addEventListener('change', function (ev) {
    var t = ev.target;
    if (t.name === 'package') setPackage(t.value, true);
    else if (t.name === 'mode') {
      state.mode = t.value;
      var p = pkg();
      if (state.mode === 'same') {
        var first = state.groups[0] || newGroup(p, 1);
        state.groups.slice(1).forEach(function (g) { CATS.forEach(function (c) { first[c.key] += g[c.key]; }); });
        state.groups = [first];
      } else if (state.groups.length < 2 && p) state.groups.push(newGroup(p, 0));
      renderGroups(); renderSummary();
    } else if (/^room-/.test(t.name)) { state.groups[+t.dataset.g].room = t.value; renderSummary(); }
    else if (t.dataset.extra != null) { state.extras[t.dataset.extra] = t.checked; renderSummary(); }
    // Typed counts: re-render after the browser finishes moving focus (re-rendering during blur throws).
    else if (t.dataset.k) { var g = +t.dataset.g, k = t.dataset.k, v = t.value; setTimeout(function () { change(g, k, v); }, 0); }
  });
  form.addEventListener('click', function (ev) {
    var b = ev.target.closest('button'); if (!b) return;
    if (b.dataset.step) {
      var gi = +b.dataset.g, k = b.dataset.k, g = state.groups[gi];
      change(gi, k, g[k] + (+b.dataset.step));
      var again = form.querySelector('button[data-step="' + b.dataset.step + '"][data-g="' + gi + '"][data-k="' + k + '"]');
      if (again && !again.disabled) again.focus(); else { var inp = document.getElementById('pqc-' + gi + '-' + k); if (inp) inp.focus(); }
      return;
    }
    if (b.hasAttribute('data-add-group')) { if (state.groups.length < D.maxGroups) { state.groups.push(newGroup(pkg(), 0)); renderGroups(); renderSummary(); } return; }
    if (b.dataset.remove != null) { state.groups.splice(+b.dataset.remove, 1); renderGroups(); renderSummary(); return; }
    var e = estimate();
    if (!e && b.dataset.act !== 'reset') return;
    switch (b.dataset.act) {
      case 'print': withLead(e, function () { printDoc(e); }); break;
      case 'copy':
        var txt = copyText(e);
        // copy first: the clipboard needs the click itself
        if (navigator.clipboard && navigator.clipboard.writeText) navigator.clipboard.writeText(txt).then(function () { status('Estimate copied.'); }, function () { status('Could not copy. Please select the text and copy it.'); });
        else status('Copy is not supported in this browser.');
        withLead(e, function () {});
        break;
      case 'whatsapp': withLead(e, function () { (window.PQ && PQ.waPopup ? PQ.waPopup(waUrl(e), '', sent) : window.open(waUrl(e), '_blank', 'noopener')); }); break;
      case 'book':
        // With the CRM: the request goes to the team. Without it: the booking page, else WhatsApp.
        if (leadDlg && leadDlg.showModal && window.fetch) withLead(e, function () {}, true);
        else if (D.bookingUrl) location.href = D.bookingUrl; else if (D.whatsapp) (window.PQ && PQ.waPopup ? PQ.waPopup(waUrl(e), '', sent) : window.open(waUrl(e), '_blank', 'noopener'));
        break;
      case 'reset':
        state.mode = 'same';
        var m = form.querySelector('input[name="mode"][value="same"]'); if (m) m.checked = true;
        $$('input[name="package"]').forEach(function (r) { r.checked = false; });
        setPackage('', false);
        status('The calculator has been reset.');
        break;
    }
  });

  // Start: the package from the link (validated against the published packages), else the default.
  if (!D.modes.same && D.modes.mixed) { state.mode = 'mixed'; var mm = form.querySelector('input[name="mode"][value="mixed"]'); if (mm) mm.checked = true; }
  var start = D.selected;
  try { var q = new URL(location.href).searchParams.get('pkg'); if (q && D.packages[q]) start = q; } catch (err) {}
  var radio = start && form.querySelector('input[name="package"][value="' + start + '"]');
  if (radio) radio.checked = true;
  setPackage(start || '', false);
  if (state.mode === 'mixed' && pkg() && state.groups.length < 2) { state.groups.push(newGroup(pkg(), 0)); render(); }
})();
