/**
 * MW Invoice Blog — Lightweight Vanilla JS (Zero jQuery)
 */
(function () {
  'use strict';

  var searchBtn = document.getElementById('mwib-search-toggle');
  var searchBar = document.getElementById('mwib-search-bar');
  var menuBtn = document.getElementById('mwib-menu-toggle');
  var drawer = document.getElementById('mwib-mobile-drawer');

  if (searchBtn && searchBar) {
    searchBtn.addEventListener('click', function () {
      var open = searchBar.hasAttribute('hidden');
      if (open) {
        searchBar.removeAttribute('hidden');
        searchBtn.setAttribute('aria-expanded', 'true');
        var input = searchBar.querySelector('input[type="search"]');
        if (input) input.focus();
      } else {
        searchBar.setAttribute('hidden', '');
        searchBtn.setAttribute('aria-expanded', 'false');
      }
    });
  }

  if (menuBtn && drawer) {
    menuBtn.addEventListener('click', function () {
      var open = drawer.hasAttribute('hidden');
      if (open) {
        drawer.removeAttribute('hidden');
        menuBtn.setAttribute('aria-expanded', 'true');
      } else {
        drawer.setAttribute('hidden', '');
        menuBtn.setAttribute('aria-expanded', 'false');
      }
    });
  }

  document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape') {
      if (searchBar && !searchBar.hasAttribute('hidden')) {
        searchBar.setAttribute('hidden', '');
        if (searchBtn) searchBtn.setAttribute('aria-expanded', 'false');
      }
      if (drawer && !drawer.hasAttribute('hidden')) {
        drawer.setAttribute('hidden', '');
        if (menuBtn) menuBtn.setAttribute('aria-expanded', 'false');
      }
    }
  });

  // Reading progress bar on single posts
  var progressBar = document.getElementById('mwib-progress-bar');
  if (progressBar) {
    var ticking = false;
    var updateProgress = function () {
      ticking = false;
      var docHeight = document.documentElement.scrollHeight - window.innerHeight;
      var pct = docHeight > 0 ? Math.min(100, Math.max(0, (window.scrollY / docHeight) * 100)) : 0;
      progressBar.style.width = pct.toFixed(1) + '%';
    };
    window.addEventListener('scroll', function () {
      if (!ticking) {
        ticking = true;
        window.requestAnimationFrame(updateProgress);
      }
    }, { passive: true });
    updateProgress();
  }

  // Copy link button
  document.querySelectorAll('[data-copy-url]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      var url = btn.getAttribute('data-copy-url') || window.location.href;
      var orig = btn.textContent;
      if (navigator.clipboard && navigator.clipboard.writeText) {
        navigator.clipboard.writeText(url).then(function () {
          btn.textContent = 'Tautan disalin!';
          setTimeout(function () { btn.textContent = orig; }, 1800);
        });
      }
    });
  });
})();
