/**
 * MW Invoice Blog — Kalkulator PPN/PPh & Generator Kwitansi Resmi
 * Includes 6-Layer Client-Side Image Sanitizer & Isolated Crisp PDF Print Engine.
 */
(function () {
  'use strict';

  function el(id) { return document.getElementById(id); }
  function escHtml(s) {
    return String(s || '').replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
  }
  function money(n) {
    return 'Rp' + Math.round(Number(n) || 0).toLocaleString('id-ID');
  }
  function parseRupiah(str) {
    var digits = String(str == null ? '' : str).replace(/[^0-9]/g, '');
    return digits ? parseInt(digits, 10) : 0;
  }
  function bindRupiahMask(inputEl, onChange) {
    if (!inputEl) return;
    inputEl.value = parseRupiah(inputEl.value).toLocaleString('id-ID');
    inputEl.addEventListener('input', function () {
      var digits = inputEl.value.replace(/[^0-9]/g, '');
      inputEl.value = digits ? parseInt(digits, 10).toLocaleString('id-ID') : '';
      if (onChange) onChange();
    });
    inputEl.addEventListener('blur', function () {
      inputEl.value = parseRupiah(inputEl.value).toLocaleString('id-ID');
      if (onChange) onChange();
    });
  }
  function terbilang(n) {
    var num = Math.floor(Math.abs(Number(n) || 0));
    if (num === 0) return 'Nol Rupiah';
    var s = ['', 'satu', 'dua', 'tiga', 'empat', 'lima', 'enam', 'tujuh', 'delapan', 'sembilan', 'sepuluh', 'sebelas'];
    function r(x) {
      if (x < 12) return s[x];
      if (x < 20) return r(x - 10) + ' belas';
      if (x < 100) return r(Math.floor(x / 10)) + ' puluh' + (x % 10 ? ' ' + r(x % 10) : '');
      if (x < 200) return 'seratus' + (x - 100 ? ' ' + r(x - 100) : '');
      if (x < 1000) return r(Math.floor(x / 100)) + ' ratus' + (x % 100 ? ' ' + r(x % 100) : '');
      if (x < 2000) return 'seribu' + (x - 1000 ? ' ' + r(x - 1000) : '');
      if (x < 1000000) return r(Math.floor(x / 1000)) + ' ribu' + (x % 1000 ? ' ' + r(x % 1000) : '');
      if (x < 1000000000) return r(Math.floor(x / 1000000)) + ' juta' + (x % 1000000 ? ' ' + r(x % 1000000) : '');
      if (x < 1000000000000) return r(Math.floor(x / 1000000000)) + ' miliar' + (x % 1000000000 ? ' ' + r(x % 1000000000) : '');
      return r(Math.floor(x / 1000000000000)) + ' triliun' + (x % 1000000000000 ? ' ' + r(x % 1000000000000) : '');
    }
    var out = r(num).replace(/\s+/g, ' ').trim();
    return out.charAt(0).toUpperCase() + out.slice(1) + ' Rupiah';
  }

  /* ========================================================================
     1. KALKULATOR PPN & PPH
     ======================================================================== */
  var taxApp = el('mwib-tax-app');
  if (taxApp) {
    var lastTaxSummary = '';
    function calcTax() {
      var base = parseRupiah(el('mwt-dpp').value);
      var ppnMode = el('mwt-ppn').value;
      var pphType = el('mwt-pph').value;
      var useMeterai = el('mwt-meterai').checked;

      var dpp = base, ppn = 0, ppnLabel = 'PPN 0% (Non-PKP)';
      if (ppnMode === 'ppn11') { ppn = Math.round(base * 0.11); ppnLabel = 'PPN 11%'; }
      else if (ppnMode === 'nilai_lain') { ppn = Math.round((base * 11 / 12) * 0.12); ppnLabel = 'PPN 12% (DPP Nilai Lain 11/12)'; }
      else if (ppnMode === 'include11') { dpp = Math.round(base / 1.11); ppn = base - dpp; ppnLabel = 'PPN 11% (Inklusif)'; }

      var pphMap = {
        none: [0, 'Tanpa PPh'],
        pph_umkm: [0.005, 'Potongan PPh Final UMKM 0,5% (PP 55/2022)'],
        pph23: [0.02, 'Potongan PPh 23 (2%)'],
        pph42_2: [0.02, 'Potongan PPh Final Konstruksi (2%)'],
        pph42_10: [0.10, 'Potongan PPh Final Sewa (10%)'],
        pph21: [0.025, 'Potongan PPh 21 Tenaga Ahli (2,5%)']
      };
      var pphPair = pphMap[pphType] || [0, 'Tanpa PPh'];
      var pph = Math.round(dpp * pphPair[0]);
      var meterai = useMeterai ? 10000 : 0;
      var total = Math.max(0, dpp + ppn - pph + meterai);
      var terb = terbilang(total);

      var box = el('mwt-summary');
      box.innerHTML = '';
      function addRow(label, val, cls) {
        var row = document.createElement('div');
        row.className = 'mwib-tot-row' + (cls ? ' ' + cls : '');
        var s = document.createElement('span'); s.textContent = label;
        var b = document.createElement('b'); b.textContent = val;
        row.append(s, b);
        box.appendChild(row);
      }
      addRow('Dasar Pengenaan Pajak (DPP)', money(dpp));
      addRow(ppnLabel, '+ ' + money(ppn));
      if (pph > 0) addRow(pphPair[1], '− ' + money(pph), 'is-neg');
      if (meterai > 0) addRow('Bea Meterai Elektronik', '+ ' + money(meterai));
      addRow('Total Dibayar Klien', money(total), 'is-grand');

      el('mwt-terbilang').textContent = terb;

      var lines = [
        'Rincian Pajak & Tagihan (MW Invoice)',
        '- DPP: ' + money(dpp),
        '- ' + ppnLabel + ': ' + money(ppn),
        pph > 0 ? ('- ' + pphPair[1] + ': -' + money(pph)) : null,
        meterai > 0 ? ('- Bea Meterai: ' + money(meterai)) : null,
        '*Total Dibayar: ' + money(total) + '*',
        'Terbilang: _' + terb + '_',
        '',
        'Dihitung dengan mwinvoice.id'
      ].filter(Boolean);
      lastTaxSummary = lines.join('\n');
      el('mwt-btn-wa').href = 'https://wa.me/?text=' + encodeURIComponent(lastTaxSummary);
    }

    bindRupiahMask(el('mwt-dpp'), calcTax);
    ['mwt-ppn', 'mwt-pph', 'mwt-meterai'].forEach(function (id) {
      var n = el(id);
      if (n) { n.addEventListener('input', calcTax); n.addEventListener('change', calcTax); }
    });

    var copyBtn = el('mwt-btn-copy');
    if (copyBtn) {
      copyBtn.addEventListener('click', function () {
        if (navigator.clipboard && navigator.clipboard.writeText) {
          var orig = copyBtn.textContent;
          navigator.clipboard.writeText(lastTaxSummary).then(function () {
            copyBtn.textContent = 'Disalin!';
            setTimeout(function () { copyBtn.textContent = orig; }, 1600);
          });
        }
      });
    }
    calcTax();
  }

  /* ========================================================================
     2. GENERATOR KWITANSI RESMI + 6-LAYER UPLOAD GUARD + ISOLATED PDF PRINT
     ======================================================================== */
  var recApp = el('mwib-receipt-app');
  if (recApp) {
    var sampleLogo = recApp.getAttribute('data-sample-logo') || '';
    var sampleSign = recApp.getAttribute('data-sample-sign') || '';
    var sampleStamp = recApp.getAttribute('data-sample-stamp') || '';
    var customLogo = '', customSign = '', customStamp = '';

    function showRecAlert(msg) {
      var b = el('mwr-upload-alert');
      if (!b) return;
      b.textContent = msg || '';
      b.hidden = !msg;
    }

    function sanitizeImage(file, maxDim) {
      return new Promise(function (resolve, reject) {
        var name = String(file && file.name ? file.name : '');
        if (!file || !file.size) return reject('Berkas kosong atau tidak valid.');
        if (file.size > 2 * 1024 * 1024) return reject('Ukuran berkas maksimal 2 MB.');
        if (name.indexOf('\0') !== -1 || /\.(?:php[0-9]?|phtml|phar|exe|dll|bat|cmd|sh|js|mjs|html?|shtml|svg|xml|htaccess)\./i.test(name)) {
          return reject('Ditolak: nama berkas mengandung ekstensi ganda berbahaya.');
        }
        var ext = (name.toLowerCase().match(/\.([a-z0-9]+)$/) || [])[1] || '';
        if (['png', 'jpg', 'jpeg', 'webp'].indexOf(ext) === -1) {
          return reject('Ditolak: hanya PNG, JPG, atau WEBP yang diizinkan (SVG/skrip diblokir).');
        }
        file.arrayBuffer().then(function (buf) {
          var bytes = new Uint8Array(buf);
          if (bytes.length < 12) return reject('Ditolak: berkas rusak.');
          var isPng = bytes[0] === 0x89 && bytes[1] === 0x50 && bytes[2] === 0x4E && bytes[3] === 0x47;
          var isJpg = bytes[0] === 0xFF && bytes[1] === 0xD8 && bytes[2] === 0xFF;
          var isWebp = bytes[0] === 0x52 && bytes[1] === 0x49 && bytes[2] === 0x46 && bytes[3] === 0x46 && bytes[8] === 0x57 && bytes[9] === 0x45;
          if ((ext === 'png' && !isPng) || ((ext === 'jpg' || ext === 'jpeg') && !isJpg) || (ext === 'webp' && !isWebp)) {
            return reject('Ditolak: isi biner (magic bytes) tidak cocok dengan ekstensi .' + ext + '.');
          }
          var dec = new TextDecoder('latin1');
          var probe = dec.decode(bytes.subarray(0, Math.min(bytes.length, 8192)));
          if (/<\?(?:php|=)|<\s*script\b|<\s*svg\b|<\s*iframe\b|javascript\s*:|on(?:load|error|click)\s*=/i.test(probe)) {
            return reject('Ditolak: terdeteksi sisipan skrip berbahaya di dalam berkas.');
          }
          var u = URL.createObjectURL(new Blob([buf], { type: isPng ? 'image/png' : (isJpg ? 'image/jpeg' : 'image/webp') }));
          var im = new Image();
          im.onload = function () {
            URL.revokeObjectURL(u);
            if (!im.naturalWidth || im.naturalWidth > 4096 || im.naturalHeight > 4096) return reject('Dimensi gambar maks 4096×4096 px.');
            var sc = Math.min(1, (maxDim || 500) / Math.max(im.naturalWidth, im.naturalHeight));
            var c = document.createElement('canvas');
            c.width = Math.max(1, Math.round(im.naturalWidth * sc));
            c.height = Math.max(1, Math.round(im.naturalHeight * sc));
            c.getContext('2d').drawImage(im, 0, 0, c.width, c.height);
            resolve(c.toDataURL('image/png'));
          };
          im.onerror = function () { URL.revokeObjectURL(u); reject('Berkas tidak dapat didekode sebagai gambar.'); };
          im.src = u;
        }).catch(function () { reject('Gagal membaca berkas.'); });
      });
    }

    function refreshRecMedia() {
      var lSrc = customLogo || (el('mwr-sample-logo').checked ? sampleLogo : '');
      var sSrc = customSign || (el('mwr-sample-sign').checked ? sampleSign : '');
      var stSrc = customStamp || (el('mwr-sample-stamp').checked ? sampleStamp : '');
      el('pr-logo').src = lSrc; el('pr-logo').hidden = !lSrc;
      el('pr-sign').src = sSrc; el('pr-sign').hidden = !sSrc;
      el('pr-stamp').src = stSrc; el('pr-stamp').hidden = !stSrc;
    }

    function bindRecUpload(id, setter, maxDim) {
      var inp = el(id);
      if (!inp) return;
      var dz = inp.closest('.mwib-dropzone');
      var lbl = document.querySelector('[data-dz-label="' + id + '"]');
      var defaultLbl = lbl ? lbl.textContent : '';

      if (dz) {
        ['dragenter', 'dragover'].forEach(function (ev) {
          dz.addEventListener(ev, function () { dz.classList.add('is-dragover'); });
        });
        ['dragleave', 'drop'].forEach(function (ev) {
          dz.addEventListener(ev, function () { dz.classList.remove('is-dragover'); });
        });
      }

      inp.addEventListener('change', function (e) {
        showRecAlert('');
        var f = e.target.files && e.target.files[0];
        if (!f) {
          setter('');
          if (dz) dz.classList.remove('has-file');
          if (lbl) lbl.textContent = defaultLbl;
          refreshRecMedia();
          return;
        }
        sanitizeImage(f, maxDim).then(function (url) {
          setter(url);
          if (dz) dz.classList.add('has-file');
          if (lbl) lbl.textContent = f.name;
          refreshRecMedia();
        }).catch(function (msg) {
          inp.value = '';
          setter('');
          if (dz) dz.classList.remove('has-file');
          if (lbl) lbl.textContent = defaultLbl;
          refreshRecMedia();
          showRecAlert(String(msg));
        });
      });
    }
    bindRecUpload('mwr-logo-file', function (v) { customLogo = v; }, 400);
    bindRecUpload('mwr-sign-file', function (v) { customSign = v; }, 600);
    bindRecUpload('mwr-stamp-file', function (v) { customStamp = v; }, 480);
    ['mwr-sample-logo', 'mwr-sample-sign', 'mwr-sample-stamp'].forEach(function (id) {
      el(id).addEventListener('change', refreshRecMedia);
    });

    function renderReceipt() {
      var num = el('mwr-number').value.trim() || 'KWT/0001';
      var city = el('mwr-city').value.trim() || 'Jakarta';
      var dt = el('mwr-date').value || '';
      var payer = el('mwr-payer').value.trim() || '-';
      var amt = parseRupiah(el('mwr-amount').value);
      var method = el('mwr-method').value;
      var purpose = el('mwr-purpose').value.trim() || '-';
      var receiver = el('mwr-receiver').value.trim() || 'Nama Usaha';
      var signer = el('mwr-signer').value.trim() || receiver;
      var terb = terbilang(amt);

      el('pr-number').textContent = num;
      el('pr-receiver').textContent = receiver;
      el('pr-receiver-foot').textContent = receiver;
      el('pr-payer').textContent = payer;
      el('pr-terbilang').textContent = terb;
      el('pr-purpose').textContent = purpose;
      el('pr-method').textContent = method;
      el('pr-amount').textContent = money(amt);
      el('pr-city-date').textContent = city + ', ' + dt;
      el('pr-signer').textContent = signer;

      var waText = [
        '*KWITANSI PEMBAYARAN (LUNAS)*',
        'No: ' + num,
        'Telah terima dari: ' + payer,
        'Sejumlah: *' + money(amt) + '*',
        'Terbilang: _' + terb + '_',
        'Untuk pembayaran: ' + purpose,
        'Metode: ' + method,
        'Penerima: ' + receiver + ' (' + city + ', ' + dt + ')',
        '',
        'Dibuat dengan mwinvoice.id'
      ].join('\n');
      el('mwr-btn-wa').href = 'https://wa.me/?text=' + encodeURIComponent(waText);
    }

    bindRupiahMask(el('mwr-amount'), renderReceipt);
    ['mwr-number', 'mwr-city', 'mwr-date', 'mwr-payer', 'mwr-method', 'mwr-purpose', 'mwr-receiver', 'mwr-signer'].forEach(function (id) {
      var n = el(id);
      if (n) { n.addEventListener('input', renderReceipt); n.addEventListener('change', renderReceipt); }
    });

    function printReceipt() {
      function isSafe(u) { return !!u && (u.indexOf('data:image/png;base64,') === 0 || u.indexOf(window.location.origin + '/') === 0); }
      var logoSrc = (!el('pr-logo').hidden && isSafe(el('pr-logo').src)) ? el('pr-logo').src : '';
      var stampSrc = (!el('pr-stamp').hidden && isSafe(el('pr-stamp').src)) ? el('pr-stamp').src : '';
      var signSrc = (!el('pr-sign').hidden && isSafe(el('pr-sign').src)) ? el('pr-sign').src : '';

      var css =
        '@page{size:A4 portrait;margin:14mm}*{box-sizing:border-box}' +
        'body{margin:0;font-family:-apple-system,BlinkMacSystemFont,"Segoe UI",Roboto,Helvetica,Arial,sans-serif;color:#0B1F3A;font-size:13px;line-height:1.55;-webkit-print-color-adjust:exact;print-color-adjust:exact}' +
        '.box{max-width:760px;margin:0 auto;border:1.5px solid #0D47A1;border-radius:12px;overflow:hidden}' +
        '.head{background:#0D47A1;color:#fff;padding:20px 24px;display:flex;justify-content:space-between;align-items:center;gap:16px}' +
        '.brand{display:flex;align-items:center;gap:12px}.brand img{width:44px;height:44px;object-fit:contain;border-radius:8px;background:#fff;padding:3px}.brand img[hidden]{display:none}' +
        '.brand b{display:block;font-size:16px}.brand span{font-size:11px;color:#DBEAFE;letter-spacing:.06em}' +
        '.rtag{text-align:right}.lunas{display:inline-block;padding:4px 12px;border-radius:999px;background:#ECFDF5;color:#047857;font-size:11.5px;font-weight:700;letter-spacing:.06em}' +
        '.rno{display:block;margin-top:5px;font-size:12.5px;font-weight:600;color:#E0F2FE}' +
        '.body{padding:24px}.row{display:grid;grid-template-columns:165px 1fr;gap:12px;padding:10px 0;border-bottom:1px solid #E6EEF7}' +
        '.row span{color:#4A6482;font-size:12px}.words{background:#EDF6FE;border:1px solid #B6D8F8;border-radius:6px;padding:7px 11px;color:#0D47A1;font-style:italic;font-weight:600}' +
        '.foot{display:flex;justify-content:space-between;align-items:flex-end;gap:20px;margin-top:24px}' +
        '.amt{padding:14px 20px;border-radius:10px;background:#ECFDF5;border:1.5px solid #A7F3D0;color:#047857}.amt small{display:block;font-size:11px;font-weight:600}.amt strong{font-size:22px;font-weight:700}' +
        '.sign{width:225px;text-align:center;font-size:11.5px;color:#4A6482}.smedia{position:relative;height:80px;display:flex;align-items:center;justify-content:center;margin:4px 0}' +
        '.sstamp{position:absolute;left:6px;top:50%;transform:translateY(-50%);width:72px;height:72px;object-fit:contain;opacity:.76}.simg{position:relative;z-index:2;max-height:52px;max-width:145px;margin-left:26px;object-fit:contain}' +
        '.sstamp[hidden],.simg[hidden]{display:none}.sign b{display:block;color:#0B1F3A;border-top:1px solid #CBD5E1;padding-top:5px;font-size:12.5px}.sign small{display:block;font-size:10.5px;margin-top:2px}';

      var html = '<!DOCTYPE html><html lang="id"><head><meta charset="utf-8">' +
        '<meta http-equiv="Content-Security-Policy" content="default-src \'none\'; img-src data: https:; style-src \'unsafe-inline\';">' +
        '<title>' + escHtml(el('pr-number').textContent) + '</title><style>' + css + '</style></head><body>' +
        '<div class="box"><div class="head"><div class="brand"><img src="' + escHtml(logoSrc) + '"' + (logoSrc ? '' : ' hidden') + '><div><b>' + escHtml(el('pr-receiver').textContent) + '</b><span>KWITANSI PEMBAYARAN RESMI</span></div></div>' +
        '<div class="rtag"><span class="lunas">LUNAS</span><span class="rno">' + escHtml(el('pr-number').textContent) + '</span></div></div>' +
        '<div class="body">' +
          '<div class="row"><span>Telah terima dari</span><b>' + escHtml(el('pr-payer').textContent) + '</b></div>' +
          '<div class="row"><span>Uang sejumlah</span><div class="words">' + escHtml(el('pr-terbilang').textContent) + '</div></div>' +
          '<div class="row"><span>Untuk pembayaran</span><div>' + escHtml(el('pr-purpose').textContent) + '</div></div>' +
          '<div class="row"><span>Metode pembayaran</span><div>' + escHtml(el('pr-method').textContent) + '</div></div>' +
          '<div class="foot"><div class="amt"><small>Total Diterima</small><strong>' + escHtml(el('pr-amount').textContent) + '</strong></div>' +
          '<div class="sign"><span>' + escHtml(el('pr-city-date').textContent) + '</span><div class="smedia">' +
            '<img class="sstamp" src="' + escHtml(stampSrc) + '"' + (stampSrc ? '' : ' hidden') + '>' +
            '<img class="simg" src="' + escHtml(signSrc) + '"' + (signSrc ? '' : ' hidden') + '>' +
          '</div><b>' + escHtml(el('pr-signer').textContent) + '</b><small>' + escHtml(el('pr-receiver-foot').textContent) + '</small></div></div>' +
        '</div></div></body></html>';

      var iframe = document.createElement('iframe');
      iframe.style.cssText = 'position:fixed;right:0;bottom:0;width:0;height:0;border:0';
      document.body.appendChild(iframe);
      var idoc = iframe.contentWindow.document;
      idoc.open(); idoc.write(html); idoc.close();
      setTimeout(function () {
        try { iframe.contentWindow.focus(); iframe.contentWindow.print(); }
        finally { setTimeout(function () { if (iframe.parentNode) iframe.parentNode.removeChild(iframe); }, 1200); }
      }, 240);
    }

    el('mwr-btn-print').addEventListener('click', printReceipt);
    el('mwr-btn-print-2').addEventListener('click', printReceipt);
    refreshRecMedia();
    renderReceipt();
  }
})();
