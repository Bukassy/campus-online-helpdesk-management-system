/* Campus Online Help Desk
   Two small behaviours. Everything here is a convenience: each one is
   repeated on the server, so the system works with scripting switched off. */
(function () {
  'use strict';

  var cfg = window.CHD || { base: '', poll: 60 };

  /* ----------------------------------------------- knowledge base suggestions
     FR-03. As the subject is typed, published articles that match are offered
     before the ticket is submitted, so a question with a standing answer need
     not become a ticket. */
  var subject = document.getElementById('subject');
  var box     = document.getElementById('suggestions');

  if (subject && box) {
    var timer = null;

    subject.addEventListener('input', function () {
      window.clearTimeout(timer);
      var q = subject.value.trim();

      if (q.length < 4) { box.innerHTML = ''; return; }

      // Wait until typing pauses, so one query goes out instead of one per key.
      timer = window.setTimeout(function () {
        fetch(cfg.base + '/api/faq?q=' + encodeURIComponent(q), {
          headers: { 'Accept': 'application/json' }
        })
          .then(function (r) { return r.ok ? r.json() : { results: [] }; })
          .then(function (data) { draw(data.results || []); })
          .catch(function () { box.innerHTML = ''; });
      }, 350);
    });

    function draw(results) {
      if (!results.length) { box.innerHTML = ''; return; }

      var html = '<div class="suggest"><div class="s-title">'
        + 'Already answered, before you log this</div>';

      results.forEach(function (r) {
        html += '<a href="' + cfg.base + '/faq/' + encodeURIComponent(r.article_id)
          + '" target="_blank" rel="noopener">' + esc(r.title) + '</a>'
          + '<div class="s-prev">' + esc(r.preview) + '&hellip;</div>';
      });

      box.innerHTML = html + '</div>';
    }

    function esc(s) {
      var d = document.createElement('div');
      d.textContent = s == null ? '' : String(s);
      return d.innerHTML;
    }
  }

  /* ------------------------------------------------------------- dashboard poll
     FR-10. The counts refresh without a reload. Section 4.3.5 records why this
     is polling rather than a connection held open per user: the shared hosting
     this system is built for does not support one. */
  var counters = document.querySelectorAll('[data-count]');
  var freshEl  = document.querySelector('[data-fresh]');

  if ((counters.length || freshEl) && cfg.poll > 0) {
    window.setInterval(function () {
      fetch(cfg.base + '/api/updates', { headers: { 'Accept': 'application/json' } })
        .then(function (r) { return r.ok ? r.json() : null; })
        .then(function (data) {
          if (!data || !data.signed_in) { return; }
          counters.forEach(function (el) {
            var key = el.getAttribute('data-count');
            if (data.counts && data.counts[key] !== undefined) {
              el.textContent = data.counts[key];
            }
          });
          if (freshEl && data.fresh !== undefined) { freshEl.textContent = data.fresh; }
        })
        .catch(function () { /* offline: leave the page as it is */ });
    }, cfg.poll * 1000);
  }
})();

/* The unread count beside the bell, refreshed on the same interval as the
   dashboard. A page left open on a desk should not go on claiming there is
   nothing new. Nothing here is a security control: the count is a number
   and every page it links to checks again on arrival. */
(function () {
  var badge = document.querySelector('[data-unread]');
  if (!badge || !window.CHD) { return; }

  function refresh() {
    fetch(CHD.base + '/api/notifications/count', { credentials: 'same-origin' })
      .then(function (r) { return r.ok ? r.json() : null; })
      .then(function (d) {
        if (!d) { return; }
        var n = d.unread | 0;
        badge.textContent = n > 99 ? '99+' : String(n);
        badge.classList.toggle('d-none', n === 0);
      })
      .catch(function () { /* offline: leave the last known count */ });
  }

  setInterval(refresh, Math.max(30, CHD.poll || 60) * 1000);
})();

/* Choosing a category sets the priority it usually carries: a withheld
   result is not the same kind of urgency as a request for a transcript, and
   a student should not have to guess what the office expects. It is a
   starting point, not a decision, so the field stays editable and is left
   alone once the student has touched it themselves. */
(function () {
  var cat = document.getElementById('category'),
      pri = document.getElementById('priority'),
      hint = document.getElementById('priority-hint');
  if (!cat || !pri) { return; }

  var touched = false;
  pri.addEventListener('change', function () { touched = true; });

  cat.addEventListener('change', function () {
    if (touched) { return; }
    var opt = cat.options[cat.selectedIndex],
        want = opt && opt.getAttribute('data-priority');
    if (!want) { return; }
    pri.value = want;
    if (hint) { hint.hidden = false; }
  });
})();
