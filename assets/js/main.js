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

  // Lightweight CTA & tool conversion event tracker (WP REST + GA4/Plausible)
  window.mwibTrack = function (eventKey) {
    if (!eventKey) return;
    try {
      if (typeof window.gtag === 'function') window.gtag('event', eventKey, { event_category: 'mw_blog_tools' });
      if (typeof window.plausible === 'function') window.plausible(eventKey);
      if (window.MWIB_TRACK_URL) {
        var body = JSON.stringify({ event: eventKey });
        if (navigator.sendBeacon) {
          navigator.sendBeacon(window.MWIB_TRACK_URL, new Blob([body], { type: 'application/json' }));
        } else {
          fetch(window.MWIB_TRACK_URL, { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: body, keepalive: true }).catch(function () {});
        }
      }
    } catch (e) {}
  };

  document.addEventListener('click', function (e) {
    var target = e.target && e.target.closest ? e.target.closest('[data-mwib-track]') : null;
    if (target) window.mwibTrack(target.getAttribute('data-mwib-track'));
  });

  // WebMCP (Model Context Protocol for Web Agents) declarative + imperative registration
  if (typeof navigator !== 'undefined' && navigator.modelContext && typeof navigator.modelContext.registerTool === 'function') {
    try {
      navigator.modelContext.registerTool({
        name: 'calculate_indonesian_tax',
        description: 'Hitung PPN 11% atau DPP Nilai Lain 11/12 (PMK 131/2024), potongan PPh 23/Final, dan Bea Meterai Rp10.000 untuk invoice bisnis Indonesia.',
        inputSchema: {
          type: 'object',
          properties: {
            subtotal: { type: 'number', description: 'Nilai transaksi/subtotal dalam Rupiah (IDR)' },
            ppn_mode: { type: 'string', enum: ['ppn11', 'nilai_lain', 'exempt'], description: 'Skema PPN' },
            pph_type: { type: 'string', enum: ['none', 'pph_umkm', 'pph23', 'pph42_2', 'pph42_10'], description: 'Jenis potongan PPh' },
            meterai: { type: 'boolean', description: 'Tambahkan Bea Meterai Rp10.000' }
          },
          required: ['subtotal']
        },
        execute: function (args) {
          var sub = Math.max(0, Math.round(Number(args && args.subtotal) || 0));
          var mode = (args && args.ppn_mode) || 'ppn11';
          var ppn = mode === 'ppn11' ? Math.round(sub * 0.11) : (mode === 'nilai_lain' ? Math.round((sub * 11 / 12) * 0.12) : 0);
          var pphRates = { none: 0, pph_umkm: 0.005, pph23: 0.02, pph42_2: 0.02, pph42_10: 0.10 };
          var pph = Math.round(sub * (pphRates[(args && args.pph_type) || 'none'] || 0));
          var met = (args && args.meterai) ? 10000 : 0;
          return { subtotal: sub, ppn: ppn, pph: pph, meterai: met, total: Math.max(0, sub + ppn - pph + met), currency: 'IDR' };
        }
      });

      navigator.modelContext.registerTool({
        name: 'get_mw_invoice_free_tools',
        description: 'Dapatkan daftar tautan alat bisnis gratis MW Invoice (Generator Invoice, Kalkulator PPN/PPh, Generator Kwitansi).',
        inputSchema: { type: 'object', properties: {} },
        execute: function () {
          return {
            brand: 'MW Invoice',
            app_url: 'https://mwinvoice.id/',
            register_url: 'https://mwinvoice.id/register',
            free_tools: [
              { name: 'Generator Invoice Gratis', url: 'https://mwinvoice.id/blog/generator-invoice-gratis/' },
              { name: 'Kalkulator PPN & PPh', url: 'https://mwinvoice.id/blog/kalkulator-ppn-pph/' },
              { name: 'Contoh & Generator Kwitansi', url: 'https://mwinvoice.id/blog/contoh-kwitansi/' }
            ]
          };
        }
      });
    } catch (e) {}
  }
})();
