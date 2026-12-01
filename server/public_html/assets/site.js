// The site's one script. Loaded in <head> so the saved theme applies before the page paints.
//  1. Light/dark toggle: follows the visitor's system setting until they click; the choice is saved.
//  2. Local times: <time datetime="...Z" data-local> elements are rewritten in the visitor's own
//     time zone and language (the server's text, in Central time, stays if JavaScript is off).
(function () {
  'use strict';
  var KEY = 'theme';
  var root = document.documentElement;
  var media = window.matchMedia ? window.matchMedia('(prefers-color-scheme: dark)') : null;
  var chosen = null;   // fallback when storage is blocked (some private-browsing modes)

  function saved() {
    try { var t = localStorage.getItem(KEY); if (t === 'dark' || t === 'light') { return t; } }
    catch (e) { /* storage blocked */ }
    return chosen;
  }
  function current() { return saved() || (media && media.matches ? 'dark' : 'light'); }

  function apply(theme) {
    root.setAttribute('data-theme', theme);
    var button = document.getElementById('theme-toggle');
    if (button) {
      var label = theme === 'dark' ? 'Switch to light mode' : 'Switch to dark mode';
      button.setAttribute('aria-label', label);
      button.title = label;
    }
  }

  apply(current());

  // Follow system changes until the visitor picks a theme themselves.
  if (media && media.addEventListener) {
    media.addEventListener('change', function () { if (!saved()) { apply(current()); } });
  }

  function localizeTimes() {
    if (!window.Intl || !Intl.DateTimeFormat) { return; }
    var fmt;
    try {
      fmt = new Intl.DateTimeFormat(undefined, {
        weekday: 'short', month: 'short', day: 'numeric',
        hour: 'numeric', minute: '2-digit', timeZoneName: 'short'
      });
    } catch (e) { return; }
    var els = document.querySelectorAll('time[data-local][datetime]');
    for (var i = 0; i < els.length; i++) {
      var d = new Date(els[i].getAttribute('datetime'));
      if (!isNaN(d.getTime())) {
        els[i].title = els[i].textContent;          // the original (site time zone) on hover
        els[i].textContent = fmt.format(d);
      }
    }
  }

  document.addEventListener('DOMContentLoaded', function () {
    var button = document.getElementById('theme-toggle');
    if (!button) { localizeTimes(); return; }
    button.hidden = false;
    apply(current());
    localizeTimes();
    button.addEventListener('click', function () {
      var next = current() === 'dark' ? 'light' : 'dark';
      chosen = next;
      try { localStorage.setItem(KEY, next); } catch (e) { /* storage blocked: remembered for this page only */ }
      apply(next);
    });
  });
})();
