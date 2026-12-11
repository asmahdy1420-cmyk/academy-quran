/* Rattil landing: "Try it yourself", inline in #try.
 *
 * The visitor gives a name and an email (and passes Cloudflare Turnstile); the API answers only "sent" and emails the
 * sandbox (POST /api/v1/public/sandbox). This page then shows "check your inbox" (kept in localStorage), never a password.
 * The email's links come back here with the access token in the fragment (#try&t=TOKEN, or &role=ROLE for one click
 * straight in): the token is kept in this browser until the sandbox's fixed end, taken out of the address bar, and the
 * box shows one button per role (a fresh sign-in link each time: POST /api/v1/public/sandbox/enter).
 *
 * The API: <meta name="rattil-api">, else http://localhost:8100 when the page is served locally, else the office host.
 * Turnstile's site key: <meta name="rattil-turnstile">, else Cloudflare's always-passing test key locally, else none. */
(function () {
  'use strict';

  var box = document.getElementById('sandbox');
  if (!box) return;

  var KEY = 'rattil-sandbox';
  var SENT_KEY = 'rattil-sandbox-sent';
  var PRODUCTION_API = 'https://office.rattil.progma.tech';
  var TEST_SITE_KEY = '1x00000000000000000000AA';
  var LOCAL = /^(localhost|127\.0\.0\.1|\[::1\]|.+\.localhost)$/.test(location.hostname) || location.protocol === 'file:';

  function meta(name) {
    var el = document.querySelector('meta[name="' + name + '"]');
    return (el && el.getAttribute('content')) || '';
  }
  function apiBase() { return (meta('rattil-api') || (LOCAL ? 'http://localhost:8100' : PRODUCTION_API)).replace(/\/+$/, ''); }
  function siteKey() { return meta('rattil-turnstile') || (LOCAL ? TEST_SITE_KEY : ''); }

  function t(key) { return window.rattilText ? window.rattilText(key) : key; }
  function lang() { return document.documentElement.lang === 'en' ? 'en' : 'ar'; }

  function read(key) { try { return JSON.parse(localStorage.getItem(key) || 'null'); } catch (e) { return null; } }
  function write(key, value) { try { localStorage.setItem(key, JSON.stringify(value)); } catch (e) { /* kept for this visit only */ } }
  function drop(key) { try { localStorage.removeItem(key); } catch (e) { /* nothing kept */ } }

  // The sandbox from the email link, until its fixed end. Older versions kept passwords here: never again.
  function load() {
    var saved = read(KEY);
    if (saved && saved.token && Date.parse(saved.expires_at) > Date.now()) {
      if (saved.accounts) { delete saved.accounts; write(KEY, saved); }
      return saved;
    }
    drop(KEY);
    return null;
  }
  // "Check your inbox", for a day.
  function sentState() {
    var s = read(SENT_KEY);
    if (s && s.email && Date.now() - (s.at || 0) < 24 * 3600 * 1000) return s;
    drop(SENT_KEY);
    return null;
  }

  var current = load();

  function step(name) {
    box.querySelectorAll('.sandbox-step').forEach(function (el) { el.hidden = el.getAttribute('data-step') !== name; });
  }

  function notice(field, message) {
    var el = box.querySelector('[data-field="' + field + '"]');
    if (!el) return;
    el.textContent = message || '';
    el.hidden = !message;
  }

  function when(iso) {
    try {
      return new Date(iso).toLocaleString(lang() === 'en' ? 'en-GB' : 'ar-EG', { weekday: 'long', day: 'numeric', month: 'long', hour: 'numeric', minute: '2-digit' });
    } catch (e) { return iso; }
  }

  function show(sandbox) {
    box.querySelector('[data-field="academy"]').textContent = sandbox.academy || '';
    box.querySelector('[data-field="until"]').textContent = when(sandbox.expires_at);
    box.querySelector('[data-field="until"]').setAttribute('datetime', sandbox.expires_at);
    notice('enter-error', '');
    step('done');
  }

  function showSent(sent) {
    box.querySelector('[data-field="sent-email"]').textContent = sent.email;
    step('sent');
  }

  function request(path, body) {
    return fetch(apiBase() + path, {
      method: 'POST',
      headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'Accept-Language': lang() },
      body: JSON.stringify(body)
    }).then(function (res) {
      return res.json().catch(function () { return {}; }).then(function (json) { return { ok: res.ok, status: res.status, json: json }; });
    });
  }

  /* ---------- Turnstile ---------- */
  var widget = null;
  var holder = box.querySelector('[data-turnstile]');

  function renderTurnstile() {
    if (!holder || !siteKey() || !window.turnstile) return;
    if (widget !== null) { try { window.turnstile.remove(widget); } catch (e) { /* gone already */ } }
    holder.innerHTML = '';
    widget = window.turnstile.render(holder, {
      sitekey: siteKey(), theme: 'dark', language: lang(), size: 'flexible', action: 'sandbox',
      'refresh-expired': 'auto'
    });
  }
  function resetTurnstile() {
    if (widget !== null && window.turnstile) { try { window.turnstile.reset(widget); } catch (e) { renderTurnstile(); } }
  }
  function turnstileToken() {
    return widget !== null && window.turnstile ? (window.turnstile.getResponse(widget) || '') : '';
  }
  if (holder && siteKey()) {
    window.rattilTurnstileReady = renderTurnstile;
    var s = document.createElement('script');
    s.src = 'https://challenges.cloudflare.com/turnstile/v0/api.js?render=explicit&onload=rattilTurnstileReady';
    s.async = true; s.defer = true;
    document.head.appendChild(s);
    // The widget speaks the page's language: drawn again when it changes.
    var toggle = document.getElementById('lang-toggle');
    if (toggle) toggle.addEventListener('click', function () { setTimeout(renderTurnstile, 0); });
  } else if (holder) {
    holder.hidden = true;
  }

  /* ---------- asking ---------- */
  function fail(message, opts) {
    resetTurnstile();
    box.querySelector('[data-field="error"]').textContent = message || t('sb.err.network');
    box.querySelector('[data-error-demo]').hidden = !(opts && opts.demo);
    box.querySelector('[data-sandbox-retry]').hidden = !!(opts && opts.final);
    step('error');
  }

  function create(form) {
    var email = form.elements.email.value.trim();
    notice('notice', '');
    if (!email) { notice('notice', t('sb.err.email')); form.elements.email.focus(); return; }
    var token = turnstileToken();
    if (siteKey() && window.turnstile && !token) { notice('notice', t('sb.err.captcha')); return; }

    step('loading');
    request('/api/v1/public/sandbox', {
      name: form.elements.name.value.trim() || null,
      email: email,
      website: form.elements.website.value,
      cf_turnstile_response: token || null,
      tz: (window.Intl && Intl.DateTimeFormat().resolvedOptions().timeZone) || null,
      lang: lang()
    }).then(function (r) {
      var detail = r.json.detail || r.json.message;
      if (r.status === 202 && r.json.data) {
        var sent = { email: r.json.data.email, at: Date.now() };
        write(SENT_KEY, sent);
        showSent(sent);
        return;
      }
      if (r.status === 409) { fail(detail || t('sb.err.used'), { demo: true, final: true }); return; }
      if (r.status === 422) {
        // A field to fix stays on the form, with the message above it.
        resetTurnstile();
        step('form');
        notice('notice', detail || t('sb.err.network'));
        return;
      }
      if (r.status === 429) { fail(detail || t('sb.err.busy')); return; }
      if (r.status === 503) { fail(detail || t('sb.err.full'), { demo: true }); return; }
      fail(detail);
    }).catch(function () { fail(t('sb.err.network')); });
  }

  /* ---------- the email's links ---------- */
  function goneBack() {
    drop(KEY);
    current = null;
    notice('notice', t('sb.err.gone'));
    step('form');
  }

  function loadFromToken(token, role) {
    step('loading');
    request('/api/v1/public/sandbox/status', { token: token }).then(function (r) {
      if (!r.ok || !r.json.data) {
        if (r.status === 404 || r.status === 410) { goneBack(); return; }
        fail(r.json.detail || t('sb.err.network'));
        return;
      }
      current = { token: token, expires_at: r.json.data.expires_at, academy: r.json.data.academy.name };
      write(KEY, current);
      drop(SENT_KEY);
      if (role) { enter(role, null, true); return; }
      show(current);
    }).catch(function () { fail(t('sb.err.network')); });
  }

  // Straight in: in this tab from the email's role link, else in a new tab (opened on the click, so no popup blocker).
  function enter(role, button, here) {
    if (!current) return;
    var tab = here ? null : window.open('about:blank', '_blank');
    if (button) button.disabled = true;
    request('/api/v1/public/sandbox/enter', { token: current.token, role: role }).then(function (r) {
      if (button) button.disabled = false;
      if (r.ok && r.json.data) {
        if (tab) { tab.opener = null; tab.location.href = r.json.data.enter_url; } else { location.assign(r.json.data.enter_url); }
        return;
      }
      if (tab) tab.close();
      if (r.status === 404 || r.status === 410) { goneBack(); return; }
      show(current);
      notice('enter-error', r.json.detail || t('sb.err.network'));
    }).catch(function () {
      if (button) button.disabled = false;
      if (tab) tab.close();
      show(current);
      notice('enter-error', t('sb.err.network'));
    });
  }

  // #try&t=TOKEN[&role=ROLE]: read once, then taken out of the address bar (and of the history entry).
  function fromFragment() {
    var hash = location.hash || '';
    if (hash.indexOf('#try') !== 0) return null;
    var params = {};
    hash.slice(4).split('&').forEach(function (pair) {
      var i = pair.indexOf('=');
      if (i > 0) params[decodeURIComponent(pair.slice(0, i))] = decodeURIComponent(pair.slice(i + 1));
    });
    if (!params.t) return null;
    try { history.replaceState(null, '', location.pathname + location.search + '#try'); } catch (e) { /* old browser */ }
    return { token: params.t, role: /^(owner|teacher|guardian|student)$/.test(params.role || '') ? params.role : null };
  }

  // The end date follows the page's language.
  var langToggle = document.getElementById('lang-toggle');
  if (langToggle) langToggle.addEventListener('click', function () {
    setTimeout(function () { if (current && !box.querySelector('[data-step="done"]').hidden) show(current); }, 0);
  });

  box.querySelector('.sandbox-form').addEventListener('submit', function (e) {
    e.preventDefault();
    create(e.target);
  });
  box.querySelector('[data-sandbox-retry]').addEventListener('click', function () { notice('notice', ''); step('form'); });
  box.querySelectorAll('[data-enter]').forEach(function (button) {
    button.addEventListener('click', function () { enter(button.getAttribute('data-enter'), button, false); });
  });

  // An email link opened in a tab already showing this page changes only the fragment.
  window.addEventListener('hashchange', function () {
    var again = fromFragment();
    if (again) loadFromToken(again.token, again.role);
  });

  var link = fromFragment();
  if (link) {
    loadFromToken(link.token, link.role);
    var section = document.getElementById('try');
    if (section && section.scrollIntoView) section.scrollIntoView();
  } else if (current) {
    show(current);
  } else if (sentState()) {
    showSent(sentState());
  } else {
    step('form');
  }
})();
