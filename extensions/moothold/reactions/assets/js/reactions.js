/**
 * Moothold Reactions Extension — JS
 * Renders reaction buttons on posts, handles toggle via AJAX.
 */
(function () {
  'use strict';

  var EMOJIS = {
    like: '\uD83D\uDC4D',
    love: '\u2764\uFE0F',
    haha: '\uD83D\uDE04',
    wow: '\uD83D\uDE2E',
    sad: '\uD83D\uDE22',
    thanks: '\uD83D\uDE4F',
  };

  var types = Object.keys(EMOJIS);

  function initReactionButtons() {
    // Find reaction containers on each post
    var containers = document.querySelectorAll('[data-reaction-count]');
    for (var i = 0; i < containers.length; i++) {
      var container = containers[i];
      var postId = container.getAttribute('data-reaction-id');

      // Create reaction button row if not present
      if (container.querySelector('.reaction-btns')) continue;

      var btnRow = document.createElement('div');
      btnRow.className = 'reaction-btns';

      for (var t = 0; t < types.length; t++) {
        var btn = document.createElement('button');
        btn.className = 'reaction-btn';
        btn.setAttribute('data-type', types[t]);
        btn.setAttribute('data-post-id', postId);
        btn.setAttribute('title', types[t]);
        btn.type = 'button';
        btn.textContent = EMOJIS[types[t]];
        btn.addEventListener('click', toggleReaction);
        btnRow.appendChild(btn);
      }

      container.appendChild(btnRow);
    }
  }

  function toggleReaction(e) {
    var btn = e.target.closest('.reaction-btn');
    if (!btn) return;

    var postId = btn.getAttribute('data-post-id');
    var type = btn.getAttribute('data-type');

    var csrfEl = document.querySelector('meta[name="csrf_token"], input[name="csrf_token"]');
    var csrf = csrfEl ? (csrfEl.value || csrfEl.getAttribute('content')) : '';

    var fd = new FormData();
    fd.append('post_id', postId);
    fd.append('type', type);
    fd.append('csrf_token', csrf);

    fetch('/reactions/toggle', {
      method: 'POST',
      body: fd,
      credentials: 'same-origin',
    })
      .then(function (res) { return res.json(); })
      .then(function (data) {
        if (data.error) {
          alert(data.error);
          return;
        }
        // Update count display
        var container = btn.closest('[data-reaction-count]');
        if (container) {
          var countEl = container.querySelector('[data-reaction-count]');
          if (countEl) countEl.textContent = data.count;
        }
        // Visual feedback
        if (data.action === 'added') {
          btn.classList.add('active');
        } else {
          btn.classList.remove('active');
        }
      })
      .catch(function () {});
  }

  // Initialize on DOMContentLoaded and after AJAX content loads
  document.addEventListener('DOMContentLoaded', initReactionButtons);

  // Hook into the forum's AJAX post system (if it uses a custom event)
  if (typeof window.addEventListener === 'function') {
    window.addEventListener('DOMNodeInserted', function (e) {
      if (e.target && e.target.querySelectorAll) {
        var els = e.target.querySelectorAll('[data-reaction-count]');
        if (els.length > 0) initReactionButtons();
      }
    });
  }
})();
