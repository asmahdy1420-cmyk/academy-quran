/* Rattil landing: "Try it yourself", inline in #try. Asks the API for a sandbox academy of the visitor's own
 * (POST /api/v1/public/sandbox) and keeps it in this browser (localStorage) until it expires: one card per role with
 * a button that signs in as that role in a new tab (a fresh link each time: POST /api/v1/public/sandbox/enter).
 * The API: <meta name="rattil-api">, else http://localhost:8100 when the page is served locally, else the office host. */
(function () {
  'use strict';

  var box = document.getElementById('sandbox');
  if (!box) return;

  var KEY = 'rattil-sandbox';
  var PRODUCTION_API = 'https://office.rattil.progma.tech';
  var LOCAL = /^(localhost|127\.0\.0\.1|\[::1\]|.+\.localhost)$/.test(location.hostname) || location.protocol === 'file:';

  function apiBase() {
    var meta = document.querySelector('meta[name="rattil-api"]');
    var set = meta && meta.getAttribute('content');
    return (set || (LOCAL ? 'http://localhost:8100' : PRODUCTION_API)).replace(/\/+$/, '');
  }

  function t(key) { return window.rattilText ? window.rattilText(key) : key; }
  function lang() { return document.documentElement.lang === 'en' ? 'en' : 'ar'; }

  function load() {
    try {
      var saved = JSON.parse(localStorage.getItem(KEY) || 'null');
      if (saved && saved.token && Date.parse(saved.expires_at) > Date.now()) return saved;
      localStorage.removeItem(KEY);
    } catch (e) { /* private mode or a bad value */ }
    return null;
  }
  function save(sandbox) { try { localStorage.setItem(KEY, JSON.stringify(sandbox)); } catch (e) { /* kept for this visit only */ } }
  function forget() { try { localStorage.removeItem(KEY); } catch (e) { /* nothing kept */ } }

  var current = load();

  function step(name) {
    box.querySelectorAll('.sandbox-step').forEach(function (el) { el.hidden = el.getAttribute('data-step') !== name; });
  }

  function notice(field, message) {
    var el = box.querySelector('[data-field="' + field + '"]');
    el.textContent = message || '';
    el.hidden = !message;
  }

  function show(sandbox) {
    (sandbox.accounts || []).forEach(function (account) {
      var card = box.querySelector('.account[data-role="' + account.role + '"]');
      if (!card) return;
      card.querySelector('[data-field="email"]').textContent = account.email;
      card.querySelector('[data-field="password"]').textContent = account.password;
    });
    notice('enter-error', '');
    step('done');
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

  function create(form) {
    step('loading');
    request('/api/v1/public/sandbox', {
      name: form.elements.name.value.trim() || null,
      email: form.elements.email.value.trim() || null,
      website: form.elements.website.value,
      lang: lang()
    }).then(function (r) {
      if (!r.ok || !r.json.data) {
        box.querySelector('[data-field="error"]').textContent = r.json.detail || r.json.message || t('sb.err.network');
        step('error');
        return;
      }
      var d = r.json.data;
      current = {
        slug: d.academy.slug, token: d.token, expires_at: d.expires_at, base: d.urls.base,
        accounts: d.accounts.map(function (a) { return { role: a.role, email: a.email, password: a.password }; })
      };
      save(current);
      show(current);
    }).catch(function () {
      box.querySelector('[data-field="error"]').textContent = t('sb.err.network');
      step('error');
    });
  }

  // A tab opened on the click itself (so no popup blocker stops it), sent to a fresh link once the API answers.
  function enter(role, button) {
    if (!current) return;
    var tab = window.open('about:blank', '_blank');
    button.disabled = true;
    request('/api/v1/public/sandbox/enter', { token: current.token, role: role }).then(function (r) {
      button.disabled = false;
      if (r.ok && r.json.data) {
        current.expires_at = r.json.data.expires_at;
        save(current);
        if (tab) { tab.opener = null; tab.location.href = r.json.data.enter_url; } else { location.href = r.json.data.enter_url; }
        return;
      }
      if (tab) tab.close();
      if (r.status === 404 || r.status === 410) {
        forget();
        current = null;
        notice('notice', t('sb.err.gone'));
        step('form');
        return;
      }
      notice('enter-error', r.json.detail || t('sb.err.network'));
    }).catch(function () {
      button.disabled = false;
      if (tab) tab.close();
      notice('enter-error', t('sb.err.network'));
    });
  }

  box.querySelector('.sandbox-form').addEventListener('submit', function (e) {
    e.preventDefault();
    notice('notice', '');
    create(e.target);
  });
  box.querySelector('[data-sandbox-retry]').addEventListener('click', function () { step('form'); });
  box.querySelector('[data-sandbox-reset]').addEventListener('click', function () {
    forget();
    current = null;
    notice('notice', '');
    step('form');
  });
  box.querySelectorAll('[data-enter]').forEach(function (button) {
    button.addEventListener('click', function () { enter(button.getAttribute('data-enter'), button); });
  });

  box.querySelectorAll('[data-copy]').forEach(function (button) {
    button.addEventListener('click', function () {
      var code = button.parentNode.querySelector('code');
      var done = function () {
        button.textContent = t('sb.copied');
        setTimeout(function () { button.textContent = t('sb.copy'); }, 1500);
      };
      if (navigator.clipboard && navigator.clipboard.writeText) {
        navigator.clipboard.writeText(code.textContent).then(done, function () { /* the value stays on screen */ });
      } else {
        var range = document.createRange();
        range.selectNodeContents(code);
        var sel = window.getSelection(); sel.removeAllRanges(); sel.addRange(range);
        try { document.execCommand('copy'); done(); } catch (err) { /* selected for the visitor to copy */ }
      }
    });
  });

  if (current) show(current); else step('form');
})();
