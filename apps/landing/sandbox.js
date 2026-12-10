/* Rattil landing: "Try it yourself". Asks the API for a sandbox academy of the visitor's own
 * (POST /api/v1/public/sandbox) and shows its four accounts, the 24-hour rule and a one-click way in.
 * The API: <meta name="rattil-api">, else http://localhost:8100 when the page is served locally, else the office host. */
(function () {
  'use strict';

  var dialog = document.getElementById('sandbox');
  if (!dialog) return;

  var PRODUCTION_API = 'https://office.rattil.progma.tech';
  var LOCAL = /^(localhost|127\.0\.0\.1|\[::1\]|.+\.localhost)$/.test(location.hostname) || location.protocol === 'file:';

  function apiBase() {
    var meta = document.querySelector('meta[name="rattil-api"]');
    var set = meta && meta.getAttribute('content');
    return (set || (LOCAL ? 'http://localhost:8100' : PRODUCTION_API)).replace(/\/+$/, '');
  }

  function t(key) { return window.rattilText ? window.rattilText(key) : key; }

  function step(name) {
    dialog.querySelectorAll('.sandbox-step').forEach(function (el) { el.hidden = el.getAttribute('data-step') !== name; });
  }

  function open() {
    step('form');
    if (typeof dialog.showModal === 'function') dialog.showModal(); else dialog.setAttribute('open', '');
    var first = dialog.querySelector('input[name="name"]');
    if (first) first.focus();
  }

  function close() {
    if (typeof dialog.close === 'function') dialog.close(); else dialog.removeAttribute('open');
  }

  function fail(message) {
    dialog.querySelector('[data-field="error"]').textContent = message || t('sb.err.network');
    step('error');
  }

  function show(data) {
    (data.accounts || []).forEach(function (account) {
      var card = dialog.querySelector('.account[data-role="' + account.role + '"]');
      if (!card) return;
      card.querySelector('[data-field="email"]').textContent = account.email;
      card.querySelector('[data-field="password"]').textContent = account.password;
      card.querySelector('[data-field="login"]').href = account.login_url;
    });
    dialog.querySelector('[data-field="enter"]').href = data.enter_url;
    step('done');
  }

  function create(form) {
    step('loading');
    var body = {
      name: form.elements.name.value.trim() || null,
      email: form.elements.email.value.trim() || null,
      website: form.elements.website.value,
      lang: document.documentElement.lang === 'en' ? 'en' : 'ar'
    };
    fetch(apiBase() + '/api/v1/public/sandbox', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'Accept-Language': body.lang },
      body: JSON.stringify(body)
    }).then(function (res) {
      return res.json().catch(function () { return {}; }).then(function (json) { return { ok: res.ok, json: json }; });
    }).then(function (r) {
      if (r.ok && r.json.data) show(r.json.data);
      else fail(r.json.detail || r.json.message);
    }).catch(function () { fail(); });
  }

  document.querySelectorAll('[data-sandbox-open]').forEach(function (b) { b.addEventListener('click', open); });
  dialog.querySelector('[data-sandbox-close]').addEventListener('click', close);
  dialog.querySelector('[data-sandbox-retry]').addEventListener('click', function () { step('form'); });
  dialog.addEventListener('click', function (e) { if (e.target === dialog) close(); });

  dialog.querySelector('form[data-step="form"]').addEventListener('submit', function (e) {
    e.preventDefault();
    create(e.target);
  });

  dialog.querySelectorAll('[data-copy]').forEach(function (button) {
    button.addEventListener('click', function () {
      var value = button.parentNode.querySelector('[data-field="' + button.getAttribute('data-copy') + '"]').textContent;
      var done = function () {
        button.textContent = t('sb.copied');
        setTimeout(function () { button.textContent = t('sb.copy'); }, 1500);
      };
      if (navigator.clipboard && navigator.clipboard.writeText) {
        navigator.clipboard.writeText(value).then(done, function () { /* the value stays on screen to copy by hand */ });
      } else {
        var range = document.createRange();
        range.selectNodeContents(button.parentNode.querySelector('code'));
        var sel = window.getSelection(); sel.removeAllRanges(); sel.addRange(range);
        try { document.execCommand('copy'); done(); } catch (err) { /* selected for the visitor to copy */ }
      }
    });
  });
})();
