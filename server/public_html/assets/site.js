// The site's one script. Loaded in <head> so the saved display settings apply before the page paints.
//  1. Display settings, saved on this device (browser storage):
//       look     clean (default) | console
//       theme    light (default) | dark | auto (follow the device's setting)
//       palette  standard | cvd (color-blind friendly) | contrast (default: high contrast if the
//                system asks for more contrast, otherwise standard)
//     The sun/moon button flips light/dark; the sliders button opens all three settings.
//  2. Local times: <time datetime="...Z" data-local> elements are rewritten in the visitor's own
//     time zone and language (the server's text stays if JavaScript is off).
(function () {
  'use strict';
  var root = document.documentElement;
  var CHOICES = {
    look:    ['clean', 'console'],
    theme:   ['light', 'dark', 'auto'],
    palette: ['standard', 'cvd', 'contrast']
  };
  var memory = {};   // used when storage is blocked (some private-browsing modes): this page only
  var darkQuery = window.matchMedia ? window.matchMedia('(prefers-color-scheme: dark)') : null;
  var contrastQuery = window.matchMedia ? window.matchMedia('(prefers-contrast: more)') : null;

  function saved(key) {
    var v = null;
    try { v = localStorage.getItem(key); } catch (e) { v = null; }
    if (v === null && key in memory) { v = memory[key]; }
    return CHOICES[key].indexOf(v) >= 0 ? v : null;
  }
  function save(key, value) {          // value null = forget (back to the default)
    memory[key] = value;
    try {
      if (value === null) { localStorage.removeItem(key); } else { localStorage.setItem(key, value); }
    } catch (e) { /* storage blocked: remembered for this page only */ }
  }

  function settings() {
    var choice = saved('theme') || 'light';
    return {
      look: saved('look') || 'clean',
      theme: choice === 'auto' ? (darkQuery && darkQuery.matches ? 'dark' : 'light') : choice,
      themeChoice: choice,
      palette: saved('palette') || (contrastQuery && contrastQuery.matches ? 'contrast' : 'standard')
    };
  }

  function apply() {
    var s = settings();
    root.setAttribute('data-look', s.look);
    root.setAttribute('data-theme', s.theme);
    root.setAttribute('data-palette', s.palette);
    var button = document.getElementById('theme-toggle');
    if (button) {
      var label = s.theme === 'dark' ? 'Switch to light mode' : 'Switch to dark mode';
      button.setAttribute('aria-label', label);
      button.title = label;
    }
    var panel = document.getElementById('display-panel');
    if (panel) {
      var current = { look: s.look, theme: s.themeChoice, palette: s.palette };
      var inputs = panel.querySelectorAll('input[type="radio"]');
      for (var i = 0; i < inputs.length; i++) {
        inputs[i].checked = current[inputs[i].name] === inputs[i].value;
      }
    }
  }

  apply();

  // Follow device changes where the visitor chose "Match device" (and for the contrast default).
  function onSystemChange() { apply(); }
  [darkQuery, contrastQuery].forEach(function (q) {
    if (q && q.addEventListener) { q.addEventListener('change', onSystemChange); }
  });

  function localizeTimes() {
    if (!window.Intl || !Intl.DateTimeFormat) { return; }
    var formats = {};
    try {
      formats.full = new Intl.DateTimeFormat(undefined, {
        weekday: 'short', month: 'short', day: 'numeric', hour: 'numeric', minute: '2-digit', timeZoneName: 'short'
      });
      formats.short = new Intl.DateTimeFormat(undefined, { month: 'short', day: 'numeric', hour: 'numeric', minute: '2-digit' });
      formats.year = new Intl.DateTimeFormat(undefined, { year: 'numeric', month: 'short', day: 'numeric', hour: 'numeric', minute: '2-digit' });
    } catch (e) { return; }
    var thisYear = new Date().getFullYear();
    var els = document.querySelectorAll('time[data-local][datetime]');
    for (var i = 0; i < els.length; i++) {
      var d = new Date(els[i].getAttribute('datetime'));
      if (isNaN(d.getTime())) { continue; }
      var style = els[i].getAttribute('data-local');
      var fmt = style === 'short' ? (d.getFullYear() === thisYear ? formats.short : formats.year) : formats.full;
      els[i].title = els[i].textContent;          // the server's original on hover
      els[i].textContent = fmt.format(d);
    }
  }

  document.addEventListener('DOMContentLoaded', function () {
    localizeTimes();
    var themeButton = document.getElementById('theme-toggle');
    var panelButton = document.getElementById('display-toggle');
    var panel = document.getElementById('display-panel');
    apply();

    if (themeButton) {
      themeButton.hidden = false;
      themeButton.addEventListener('click', function () {
        save('theme', settings().theme === 'dark' ? 'light' : 'dark');
        apply();
      });
    }
    if (panelButton && panel) {
      panelButton.hidden = false;
      // "New look" banner: shown until dismissed or until the settings are opened once.
      var hint = document.getElementById('display-hint');
      var hintSeen = function () {
        try { return localStorage.getItem('display-hint') === 'seen'; } catch (e) { return false; }
      };
      var hideHint = function () {
        try { localStorage.setItem('display-hint', 'seen'); } catch (e) { /* storage blocked */ }
        if (hint) { hint.hidden = true; }
        panelButton.classList.remove('has-hint');
      };
      if (hint && !hintSeen()) {
        hint.hidden = false;
        panelButton.classList.add('has-hint');
        document.getElementById('display-hint-close').addEventListener('click', hideHint);
        document.getElementById('display-hint-show').addEventListener('click', function () {
          hideHint();
          setOpen(true);
          var first = panel.querySelector('input:checked') || panel.querySelector('input');
          if (first) { first.focus(); }
          panel.scrollIntoView({ block: 'nearest' });
        });
      }
      var setOpen = function (open) {
        panel.hidden = !open;
        panelButton.setAttribute('aria-expanded', open ? 'true' : 'false');
        if (open && hint && !hint.hidden) { hideHint(); }
      };
      panelButton.addEventListener('click', function () { setOpen(panel.hidden); });
      panel.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') { setOpen(false); panelButton.focus(); }
      });
      panel.addEventListener('change', function (e) {
        var t = e.target;
        if (!t || !t.name || !(t.name in CHOICES)) { return; }
        save(t.name, t.value);
        apply();
      });
    }
  });
})();
