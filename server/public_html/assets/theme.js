// Light/dark toggle. Loaded in <head> so the saved theme applies before the page paints.
// Default: follow the visitor's system setting. A click saves the choice on this device.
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

  document.addEventListener('DOMContentLoaded', function () {
    var button = document.getElementById('theme-toggle');
    if (!button) { return; }
    button.hidden = false;
    apply(current());
    button.addEventListener('click', function () {
      var next = current() === 'dark' ? 'light' : 'dark';
      chosen = next;
      try { localStorage.setItem(KEY, next); } catch (e) { /* storage blocked: remembered for this page only */ }
      apply(next);
    });
  });
})();
