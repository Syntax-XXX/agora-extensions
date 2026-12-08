/**
 * Moothold Reactions Extension - JS
 * Renders a compact reaction bar (chips for used reactions + one "add" picker) and toggles via fetch.
 */
(function () {
  'use strict';

  var EMOJIS = { like: '👍', love: '❤️', haha: '😄', wow: '😮', sad: '😢', thanks: '🙏' };
  var TYPES = Object.keys(EMOJIS);

  function parse(bar, attr, fallback) {
    try { return JSON.parse(bar.getAttribute(attr) || ''); } catch (e) { return fallback; }
  }

  function el(tag, cls, attrs) {
    var n = document.createElement(tag);
    if (cls) n.className = cls;
    for (var k in (attrs || {})) n.setAttribute(k, attrs[k]);
    return n;
  }

  function render(bar, state) {
    var csrf = bar.getAttribute('data-csrf') || '';
    var guest = csrf === '';
    bar.textContent = '';
    TYPES.forEach(function (t) {
      var n = state.counts[t] || 0;
      if (n <= 0) return;
      var chip = el('button', 'reaction-chip', { type: 'button', 'data-type': t, 'aria-pressed': state.mine.indexOf(t) >= 0 ? 'true' : 'false' });
      chip.appendChild(document.createTextNode(EMOJIS[t]));
      var c = el('span', 'reaction-n'); c.textContent = String(n); chip.appendChild(c);
      if (guest) chip.disabled = true; else chip.addEventListener('click', function () { toggle(bar, state, t); });
      bar.appendChild(chip);
    });
    if (guest) return;
    var add = el('button', 'reaction-add', { type: 'button', 'aria-label': 'Add reaction', 'aria-expanded': 'false' });
    add.textContent = '+';
    var picker = el('div', 'reaction-picker', { role: 'menu' });
    picker.hidden = true;
    TYPES.forEach(function (t) {
      var b = el('button', 'reaction-pick', { type: 'button', 'data-type': t, 'aria-label': t });
      b.textContent = EMOJIS[t];
      b.addEventListener('click', function () { toggle(bar, state, t); });
      picker.appendChild(b);
    });
    add.addEventListener('click', function (e) {
      e.stopPropagation();
      picker.hidden = !picker.hidden;
      add.setAttribute('aria-expanded', picker.hidden ? 'false' : 'true');
    });
    bar.appendChild(add);
    bar.appendChild(picker);
    if (state.error) {
      var er = el('span', 'reaction-error', { role: 'alert' }); er.textContent = state.error; bar.appendChild(er);
    }
  }

  function toggle(bar, state, type) {
    var fd = new FormData();
    fd.append('post_id', bar.getAttribute('data-post-id'));
    fd.append('type', type);
    fd.append('csrf_token', bar.getAttribute('data-csrf'));
    fetch('/reactions/toggle', { method: 'POST', body: fd, credentials: 'same-origin' })
      .then(function (r) { return r.json(); })
      .then(function (d) {
        if (d.error) { state.error = d.error; render(bar, state); return; }
        state.error = '';
        state.counts = d.counts || {};
        var i = state.mine.indexOf(type);
        if (d.action === 'added' && i < 0) state.mine.push(type);
        if (d.action === 'removed' && i >= 0) state.mine.splice(i, 1);
        render(bar, state);
      })
      .catch(function () { state.error = 'Network error'; render(bar, state); });
  }

  function init() {
    var bars = document.querySelectorAll('.reaction-bar');
    for (var i = 0; i < bars.length; i++) {
      render(bars[i], { counts: parse(bars[i], 'data-counts', {}), mine: parse(bars[i], 'data-mine', []), error: '' });
    }
  }

  function closeAll() {
    var ps = document.querySelectorAll('.reaction-picker');
    for (var i = 0; i < ps.length; i++) {
      ps[i].hidden = true;
      var a = ps[i].parentNode.querySelector('.reaction-add');
      if (a) a.setAttribute('aria-expanded', 'false');
    }
  }
  document.addEventListener('click', function (e) { if (!e.target.closest || !e.target.closest('.reaction-picker')) closeAll(); });
  document.addEventListener('keydown', function (e) { if (e.key === 'Escape') closeAll(); });
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', init); else init();
})();
