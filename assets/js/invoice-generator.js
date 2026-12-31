/**
 * MW Invoice Blog — Free Invoice Generator Client
 * Calls MW Invoice API (/api.php?action=public/invoice-preview) with instant local fallback.
 */
(function () {
  'use strict';

  var app = document.getElementById('mwib-gen-app');
  if (!app) return;

  var apiUrl = app.getAttribute('data-api-url') || 'https://mwinvoice.id/api.php?action=public/invoice-preview';
  var sampleLogo = app.getAttribute('data-sample-logo') || '';
  var sampleSign = app.getAttribute('data-sample-sign') || '';
  var sampleStamp = app.getAttribute('data-sample-stamp') || '';
  var customLogo = '';
  var customSign = '';
  var customStamp = '';
  var itemsWrap = document.getElementById('mwib-items-wrap');
  var statusText = document.getElementById('mwib-api-status-text');
  var statusBadge = document.getElementById('mwib-api-status');
  var debounceTimer = null;
  var requestSeq = 0;
  var apiEnabled = true;

  var state = {
    items: [
      { name: 'Jasa Pembuatan Website & Optimasi SEO', qty: 1, unit: 'paket', price: 7500000 },
      { name: 'Maintenance Server & Backup Bulanan', qty: 1, unit: 'bulan', price: 750000 }
    ]
  };

  function el(id) { return document.getElementById(id); }

  function money(n) {
    var v = Math.round(Number(n) || 0);
    return 'Rp' + v.toLocaleString('id-ID');
  }
  function parseRupiah(str) {
    var digits = String(str == null ? '' : str).replace(/[^0-9]/g, '');
    return digits ? parseInt(digits, 10) : 0;
  }
  function fmtRupiahInput(n) {
    var v = Math.max(0, Math.round(Number(n) || 0));
    return v === 0 ? '0' : v.toLocaleString('id-ID');
  }
  function attachRupiahMask(inputEl, onValue) {
    if (!inputEl) return;
    inputEl.addEventListener('input', function () {
      var rawDigits = inputEl.value.replace(/[^0-9]/g, '');
      var num = rawDigits ? parseInt(rawDigits, 10) : 0;
      var formatted = rawDigits ? num.toLocaleString('id-ID') : '';
      inputEl.value = formatted;
      if (onValue) onValue(num);
    });
    inputEl.addEventListener('blur', function () {
      var num = parseRupiah(inputEl.value);
      inputEl.value = fmtRupiahInput(num);
      if (onValue) onValue(num);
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

  function renderItemsEditor() {
    itemsWrap.innerHTML = '';
    state.items.forEach(function (item, idx) {
      var row = document.createElement('div');
      row.className = 'mwib-item-row';
      row.innerHTML =
        '<input type="text" class="mwg-i-name" placeholder="Nama produk / jasa" value="">' +
        '<input type="number" class="mwg-i-qty mwib-mono-input" min="0" step="1" placeholder="Qty">' +
        '<input type="text" class="mwg-i-unit" placeholder="Satuan">' +
        '<input type="text" class="mwg-i-price mwib-mono-input" inputmode="numeric" placeholder="0" autocomplete="off">' +
        '<button type="button" class="mwib-item-del" aria-label="Hapus baris">&times;</button>';

      row.querySelector('.mwg-i-name').value = item.name;
      row.querySelector('.mwg-i-qty').value = item.qty;
      row.querySelector('.mwg-i-unit').value = item.unit;
      var priceInp = row.querySelector('.mwg-i-price');
      priceInp.value = fmtRupiahInput(item.price);

      row.querySelector('.mwg-i-name').addEventListener('input', function (e) { item.name = e.target.value; scheduleSync(); });
      row.querySelector('.mwg-i-qty').addEventListener('input', function (e) { item.qty = parseFloat(e.target.value) || 0; scheduleSync(); });
      row.querySelector('.mwg-i-unit').addEventListener('input', function (e) { item.unit = e.target.value; scheduleSync(); });
      attachRupiahMask(priceInp, function (num) { item.price = num; scheduleSync(); });
      row.querySelector('.mwib-item-del').addEventListener('click', function () {
        if (state.items.length > 1) {
          state.items.splice(idx, 1);
          renderItemsEditor();
          scheduleSync();
        }
      });

      itemsWrap.appendChild(row);
    });
  }

  function collectPayload() {
    return {
      company: el('mwg-company').value.trim(),
      company_address: el('mwg-company-addr').value.trim(),
      company_phone: el('mwg-company-phone').value.trim(),
      client: el('mwg-client').value.trim(),
      client_address: el('mwg-client-addr').value.trim(),
      number: el('mwg-number').value.trim(),
      issue_date: el('mwg-date').value,
      due_date: el('mwg-due').value,
      items: state.items,
      discount_type: el('mwg-disc-type').value,
      discount_value: el('mwg-disc-type').value === 'fixed' ? parseRupiah(el('mwg-disc-val').value) : (parseFloat(String(el('mwg-disc-val').value).replace(/[^0-9.]/g, '')) || 0),
      ppn_mode: el('mwg-ppn').value,
      pph_type: el('mwg-pph').value,
      meterai: el('mwg-meterai').checked,
      bank_name: el('mwg-bank').value.trim(),
      bank_account: el('mwg-rek').value.trim(),
      bank_holder: el('mwg-holder').value.trim(),
      notes: el('mwg-notes').value.trim()
    };
  }

  function localCalculate(p) {
    var items = [];
    var subtotal = 0;
    p.items.forEach(function (r) {
      var qty = Math.max(0, Number(r.qty) || 0);
      var price = Math.max(0, Math.round(Number(r.price) || 0));
      var lt = Math.round(qty * price);
      subtotal += lt;
      items.push({ name: r.name || 'Item Layanan', qty: qty, unit: r.unit || 'unit', price: price, line_total: lt });
    });

    var discount = 0;
    if (p.discount_type === 'percent') discount = Math.round(subtotal * Math.min(100, Math.max(0, p.discount_value)) / 100);
    else if (p.discount_type === 'fixed') discount = Math.min(subtotal, Math.round(Math.max(0, p.discount_value)));

    var after = Math.max(0, subtotal - discount);
    var dpp = after, ppn = 0, ppnLabel = 'PPN 0% (Non-PKP)';
    if (p.ppn_mode === 'ppn11') { ppn = Math.round(after * 0.11); ppnLabel = 'PPN 11%'; }
    else if (p.ppn_mode === 'nilai_lain') { ppn = Math.round((after * 11 / 12) * 0.12); ppnLabel = 'PPN 12% (DPP Nilai Lain 11/12)'; }
    else if (p.ppn_mode === 'include11') { dpp = Math.round(after / 1.11); ppn = after - dpp; ppnLabel = 'PPN 11% (Inklusif)'; }

    var pphMap = {
      none: [0, 'Tanpa PPh'],
      pph_umkm: [0.005, 'Potongan PPh Final UMKM 0,5% (PP 55/2022)'],
      pph23: [0.02, 'Potongan PPh 23 (2%)'],
      pph42_2: [0.02, 'Potongan PPh Final 4(2) Konstruksi (2%)'],
      pph42_10: [0.10, 'Potongan PPh Final 4(2) Sewa (10%)'],
      pph21: [0.025, 'Potongan PPh 21 Tenaga Ahli (2,5%)']
    };
    var pphPair = pphMap[p.pph_type] || [0, 'Tanpa PPh'];
    var pph = Math.round(dpp * pphPair[0]);
    var meterai = p.meterai ? 10000 : 0;
    var total = Math.max(0, dpp + ppn - pph + meterai);
    var terb = terbilang(total);

    var waLines = [
      'Halo ' + (p.client || 'Bapak/Ibu') + ',',
      '',
      'Berikut rincian tagihan *Invoice ' + p.number + '* dari *' + (p.company || 'MW Invoice') + '*:',
      '- Tanggal: ' + p.issue_date + ' | Jatuh Tempo: ' + p.due_date,
      '- Subtotal: ' + money(subtotal)
    ];
    if (discount > 0) waLines.push('- Diskon: -' + money(discount));
    if (ppn > 0) waLines.push('- ' + ppnLabel + ': ' + money(ppn));
    if (pph > 0) waLines.push('- ' + pphPair[1] + ': -' + money(pph));
    if (meterai > 0) waLines.push('- Bea Meterai: ' + money(meterai));
    waLines.push('*Total Tagihan: ' + money(total) + '*');
    waLines.push('Terbilang: _' + terb + '_');
    if (p.bank_account) waLines.push('', 'Pembayaran ke: ' + [p.bank_name, p.bank_account, p.bank_holder ? 'a.n. ' + p.bank_holder : ''].filter(Boolean).join(' '));
    waLines.push('', 'Dibuat cepat dengan mwinvoice.id');
    var waText = waLines.join('\n');

    return {
      document: p,
      items: items,
      summary: { subtotal: subtotal, discount: discount, dpp: dpp, ppn_label: ppnLabel, ppn: ppn, pph_label: pphPair[1], pph: pph, meterai: meterai, total: total, terbilang: terb },
      whatsapp: { text: waText, url: 'https://wa.me/?text=' + encodeURIComponent(waText) }
    };
  }

  function renderPreview(data) {
    var doc = data.document;
    var sum = data.summary;

    el('p-company').textContent = doc.company || 'Nama Usaha Anda';
    var sName = el('mwg-signer-name') ? el('mwg-signer-name').value.trim() : '';
    var sRole = el('mwg-signer-role') ? el('mwg-signer-role').value.trim() : '';
    if (el('p-sign-name')) el('p-sign-name').textContent = sName || doc.company || 'Nama Usaha Anda';
    if (el('p-sign-role')) el('p-sign-role').textContent = [sRole, doc.company].filter(Boolean).join(' · ');
    el('p-company-addr').textContent = doc.company_address || '';
    el('p-company-phone').textContent = doc.company_phone || '';
    el('p-number').textContent = doc.number || 'INV/0001';
    el('p-client').textContent = doc.client || 'Nama Klien';
    el('p-client-addr').textContent = doc.client_address || '';
    el('p-date').textContent = doc.issue_date || '-';
    el('p-due').textContent = doc.due_date || '-';

    var tbody = el('p-items');
    tbody.innerHTML = '';
    data.items.forEach(function (it) {
      var tr = document.createElement('tr');
      var td1 = document.createElement('td'); td1.textContent = it.name;
      var td2 = document.createElement('td'); td2.className = 'num'; td2.textContent = it.qty + ' ' + it.unit;
      var td3 = document.createElement('td'); td3.className = 'num'; td3.textContent = money(it.price);
      var td4 = document.createElement('td'); td4.className = 'num'; td4.textContent = money(it.line_total);
      tr.append(td1, td2, td3, td4);
      tbody.appendChild(tr);
    });

    var totals = el('p-totals');
    totals.innerHTML = '';
    function addRow(label, val, cls) {
      var div = document.createElement('div');
      div.className = 'mwib-tot-row' + (cls ? ' ' + cls : '');
      var s1 = document.createElement('span'); s1.textContent = label;
      var s2 = document.createElement('b'); s2.textContent = val;
      div.append(s1, s2);
      totals.appendChild(div);
    }
    addRow('Subtotal', money(sum.subtotal));
    if (sum.discount > 0) addRow('Diskon', '− ' + money(sum.discount));
    if (sum.ppn > 0) addRow(sum.ppn_label, '+ ' + money(sum.ppn));
    if (sum.pph > 0) addRow(sum.pph_label, '− ' + money(sum.pph), 'is-neg');
    if (sum.meterai > 0) addRow('Bea Meterai', '+ ' + money(sum.meterai));
    addRow('Total Tagihan', money(sum.total), 'is-grand');

    el('p-terbilang').textContent = sum.terbilang;

    var bankBox = el('p-bank-box');
    if (doc.bank_account) {
      bankBox.innerHTML = '';
      var bTitle = document.createElement('b'); bTitle.textContent = 'Rekening Pembayaran';
      var bInfo = document.createElement('div'); bInfo.textContent = [doc.bank_name, doc.bank_account].filter(Boolean).join(' · ') + (doc.bank_holder ? ' a.n. ' + doc.bank_holder : '');
      bankBox.append(bTitle, bInfo);
      bankBox.hidden = false;
    } else {
      bankBox.hidden = true;
    }
    el('p-notes').textContent = doc.notes || '';
    el('mwib-btn-wa').href = data.whatsapp.url;
  }

  function syncWithApi() {
    var payload = collectPayload();
    // Instant preview first so typing feels zero-latency
    renderPreview(localCalculate(payload));

    if (!apiEnabled) {
      statusText.textContent = 'Kalkulasi Instan MW Invoice Aktif';
      statusBadge.classList.remove('is-live');
      return;
    }

    var seq = ++requestSeq;
    var ctrl = typeof AbortController !== 'undefined' ? new AbortController() : null;
    var timer = ctrl ? setTimeout(function () { ctrl.abort(); }, 1800) : null;

    fetch(apiUrl, {
      method: 'POST',
      headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
      body: JSON.stringify(payload),
      signal: ctrl ? ctrl.signal : undefined
    })
      .then(function (r) {
        if (timer) clearTimeout(timer);
        if (!r.ok) {
          if (r.status === 404 || r.status === 405) apiEnabled = false;
          throw new Error('HTTP ' + r.status);
        }
        return r.json();
      })
      .then(function (json) {
        if (seq !== requestSeq) return;
        if (json && json.ok && json.data) {
          renderPreview(json.data);
          statusText.textContent = 'Terhubung ke API MW Invoice (Live)';
          statusBadge.classList.add('is-live');
        }
      })
      .catch(function () {
        if (timer) clearTimeout(timer);
        apiEnabled = false;
        if (seq !== requestSeq) return;
        statusText.textContent = 'Kalkulasi Instan MW Invoice Aktif';
        statusBadge.classList.remove('is-live');
      });
  }

  function scheduleSync() {
    clearTimeout(debounceTimer);
    renderPreview(localCalculate(collectPayload()));
    debounceTimer = setTimeout(syncWithApi, 320);
  }

  function refreshMediaOverlays() {
    var logoImg = el('p-logo');
    var signImg = el('p-sign');
    var stampImg = el('p-stamp');
    var useLogo = el('mwg-use-sample-logo') && el('mwg-use-sample-logo').checked;
    var useSign = el('mwg-use-sample-sign') && el('mwg-use-sample-sign').checked;
    var useStamp = el('mwg-use-sample-stamp') && el('mwg-use-sample-stamp').checked;

    var logoSrc = customLogo || (useLogo ? sampleLogo : '');
    if (logoImg) { logoImg.src = logoSrc; logoImg.hidden = !logoSrc; }

    var signSrc = customSign || (useSign ? sampleSign : '');
    if (signImg) { signImg.src = signSrc; signImg.hidden = !signSrc; }

    var stampSrc = customStamp || (useStamp ? sampleStamp : '');
    if (stampImg) { stampImg.src = stampSrc; stampImg.hidden = !stampSrc; }
  }

  function showUploadAlert(msg) {
    var box = el('mwib-upload-alert');
    if (!box) return;
    if (!msg) { box.hidden = true; box.textContent = ''; return; }
    box.textContent = msg;
    box.hidden = false;
  }

  // 6-Layer Client-Side Image Sanitizer (blocks SVG/PHP/HTML/polyglot, verifies magic bytes, re-encodes via Canvas)
  function validateAndSanitizeImage(file, maxDim) {
    return new Promise(function (resolve, reject) {
      var MAX_BYTES = 2 * 1024 * 1024; // 2 MB
      var name = String(file && file.name ? file.name : '');
      if (!file || !file.size) return reject('Berkas kosong atau tidak valid.');
      if (file.size > MAX_BYTES) return reject('Ukuran berkas melebihi batas 2 MB.');

      // Layer 1: Block null-byte, double dangerous extensions, and non-raster extensions (including SVG)
      if (name.indexOf('\0') !== -1 || /\.(?:php[0-9]?|phtml|phar|exe|dll|bat|cmd|sh|js|mjs|html?|shtml|svg|xml|htaccess)\./i.test(name)) {
        return reject('Ditolak: nama berkas mengandung ekstensi ganda berbahaya.');
      }
      var extMatch = name.toLowerCase().match(/\.([a-z0-9]+)$/);
      var ext = extMatch ? extMatch[1] : '';
      if (['png', 'jpg', 'jpeg', 'webp'].indexOf(ext) === -1) {
        return reject('Ditolak: hanya format gambar PNG, JPG, atau WEBP yang diizinkan (SVG/skrip diblokir).');
      }
      if (file.type && ['image/png', 'image/jpeg', 'image/webp'].indexOf(file.type.toLowerCase()) === -1) {
        return reject('Ditolak: tipe MIME berkas tidak sesuai gambar raster yang aman.');
      }

      // Layer 2 & 3: Read binary header (magic bytes) & scan for embedded script/PHP polyglot signatures
      file.arrayBuffer().then(function (buf) {
        var bytes = new Uint8Array(buf);
        if (bytes.length < 12) return reject('Ditolak: berkas gambar rusak atau terlalu kecil.');

        var isPng = bytes[0] === 0x89 && bytes[1] === 0x50 && bytes[2] === 0x4E && bytes[3] === 0x47 &&
                    bytes[4] === 0x0D && bytes[5] === 0x0A && bytes[6] === 0x1A && bytes[7] === 0x0A;
        var isJpg = bytes[0] === 0xFF && bytes[1] === 0xD8 && bytes[2] === 0xFF;
        var isWebp = bytes[0] === 0x52 && bytes[1] === 0x49 && bytes[2] === 0x46 && bytes[3] === 0x46 &&
                     bytes[8] === 0x57 && bytes[9] === 0x45 && bytes[10] === 0x42 && bytes[11] === 0x50;

        if ((ext === 'png' && !isPng) || ((ext === 'jpg' || ext === 'jpeg') && !isJpg) || (ext === 'webp' && !isWebp)) {
          return reject('Ditolak: isi biner (magic bytes) berkas tidak cocok dengan ekstensi .' + ext + '.');
        }

        // Layer 4: Polyglot payload scan on head & tail chunks
        var dec = new TextDecoder('latin1');
        var headStr = dec.decode(bytes.subarray(0, Math.min(bytes.length, 8192)));
        var tailStr = bytes.length > 8192 ? dec.decode(bytes.subarray(Math.max(0, bytes.length - 8192))) : '';
        var sampleStr = headStr + '\n' + tailStr;
        if (/<\?(?:php|=)|\<\s*script\b|\<\s*svg\b|\<\s*iframe\b|javascript\s*:|on(?:load|error|click)\s*=/i.test(sampleStr)) {
          return reject('Ditolak: terdeteksi sisipan skrip atau kode berbahaya di dalam berkas.');
        }

        // Layer 5: Decode safely, guard against pixel decompression bombs, and re-encode via Canvas (strips EXIF & metadata)
        var blobUrl = URL.createObjectURL(new Blob([buf], { type: isPng ? 'image/png' : (isJpg ? 'image/jpeg' : 'image/webp') }));
        var img = new Image();
        img.onload = function () {
          URL.revokeObjectURL(blobUrl);
          if (!img.naturalWidth || !img.naturalHeight || img.naturalWidth > 4096 || img.naturalHeight > 4096) {
            return reject('Ditolak: dimensi gambar terlalu besar (maksimal 4096×4096 px).');
          }
          var limit = maxDim || 600;
          var scale = Math.min(1, limit / Math.max(img.naturalWidth, img.naturalHeight));
          var w = Math.max(1, Math.round(img.naturalWidth * scale));
          var h = Math.max(1, Math.round(img.naturalHeight * scale));
          var canvas = document.createElement('canvas');
          canvas.width = w;
          canvas.height = h;
          var ctx = canvas.getContext('2d');
          ctx.clearRect(0, 0, w, h);
          ctx.drawImage(img, 0, 0, w, h);
          try {
            var cleanPng = canvas.toDataURL('image/png');
            if (cleanPng.indexOf('data:image/png;base64,') !== 0) {
              return reject('Gagal mensterilkan gambar.');
            }
            resolve(cleanPng);
          } catch (err) {
            reject('Gagal memproses ulang gambar secara aman.');
          }
        };
        img.onerror = function () {
          URL.revokeObjectURL(blobUrl);
          reject('Ditolak: berkas tidak dapat didekode sebagai gambar yang valid.');
        };
        img.src = blobUrl;
      }).catch(function () {
        reject('Gagal membaca berkas unggahan.');
      });
    });
  }

  function bindUpload(inputId, setter, maxDim) {
    var inp = el(inputId);
    if (!inp) return;
    var dz = inp.closest('.mwib-dropzone');
    var lbl = document.querySelector('[data-dz-label="' + inputId + '"]');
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
      showUploadAlert('');
      var f = e.target.files && e.target.files[0];
      if (!f) {
        setter('');
        if (dz) dz.classList.remove('has-file');
        if (lbl) lbl.textContent = defaultLbl;
        refreshMediaOverlays();
        return;
      }
      validateAndSanitizeImage(f, maxDim).then(function (cleanDataUrl) {
        setter(cleanDataUrl);
        if (dz) dz.classList.add('has-file');
        if (lbl) lbl.textContent = f.name;
        refreshMediaOverlays();
      }).catch(function (errMsg) {
        inp.value = '';
        setter('');
        if (dz) dz.classList.remove('has-file');
        if (lbl) lbl.textContent = defaultLbl;
        refreshMediaOverlays();
        showUploadAlert(String(errMsg || 'Berkas ditolak demi keamanan.'));
      });
    });
  }
  bindUpload('mwg-logo', function (v) { customLogo = v; }, 400);
  bindUpload('mwg-sign-file', function (v) { customSign = v; }, 600);
  bindUpload('mwg-stamp-file', function (v) { customStamp = v; }, 480);

  ['mwg-use-sample-logo', 'mwg-use-sample-sign', 'mwg-use-sample-stamp'].forEach(function (id) {
    var cb = el(id);
    if (cb) cb.addEventListener('change', refreshMediaOverlays);
  });

  // Format discount input cleanly when in fixed Rupiah mode
  var discValEl = el('mwg-disc-val');
  var discTypeEl = el('mwg-disc-type');
  if (discValEl && discTypeEl) {
    discValEl.addEventListener('input', function () {
      if (discTypeEl.value === 'fixed') {
        var digits = discValEl.value.replace(/[^0-9]/g, '');
        discValEl.value = digits ? parseInt(digits, 10).toLocaleString('id-ID') : '';
      }
    });
    discTypeEl.addEventListener('change', function () {
      if (discTypeEl.value === 'fixed') {
        discValEl.value = fmtRupiahInput(parseRupiah(discValEl.value));
      } else if (discTypeEl.value === 'none') {
        discValEl.value = '0';
      }
    });
  }

  // Bind all form inputs
  ['mwg-company', 'mwg-company-addr', 'mwg-company-phone', 'mwg-client', 'mwg-client-addr',
    'mwg-number', 'mwg-date', 'mwg-due', 'mwg-ppn', 'mwg-pph', 'mwg-disc-type', 'mwg-disc-val',
    'mwg-meterai', 'mwg-bank', 'mwg-rek', 'mwg-holder', 'mwg-notes',
    'mwg-signer-name', 'mwg-signer-role'].forEach(function (id) {
    var node = el(id);
    if (!node) return;
    node.addEventListener('input', scheduleSync);
    node.addEventListener('change', scheduleSync);
  });

  refreshMediaOverlays();

  el('mwib-add-item').addEventListener('click', function () {
    state.items.push({ name: '', qty: 1, unit: 'unit', price: 0 });
    renderItemsEditor();
    scheduleSync();
  });

  // Template PDF switcher
  var currentTemplate = 'classic';
  var paperEl = el('mwib-invoice-paper');
  document.querySelectorAll('#mwib-tpl-pills [data-tpl]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      currentTemplate = btn.getAttribute('data-tpl') || 'classic';
      document.querySelectorAll('#mwib-tpl-pills [data-tpl]').forEach(function (b) { b.classList.remove('is-active'); });
      btn.classList.add('is-active');
      if (paperEl) {
        paperEl.classList.remove('mwib-tpl-classic', 'mwib-tpl-modern', 'mwib-tpl-corporate', 'mwib-tpl-creative');
        paperEl.classList.add('mwib-tpl-' + currentTemplate);
      }
    });
  });

  function escHtml(s) {
    return String(s || '').replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
  }

  // Isolated crisp A4 PDF print engine (avoids variable .woff2 font bugs in Chrome PDF export)
  function doPrint() {
    if (!paperEl) { window.print(); return; }
    var docTitle = (el('mwg-number') && el('mwg-number').value.trim()) || 'Invoice-MW-Invoice';
    var tplStyles = {
      classic: '.top{background:#0D47A1;color:#FFFFFF}.top .sub{color:#DBEAFE}.top .num{color:#E0F2FE}',
      modern: '.top{background:#FFFFFF;color:#0B1F3A;border-bottom:2px solid #0D47A1}.top .brand-name,.top .kind{color:#0D47A1}.top .sub{color:#4A6482}',
      corporate: '.top{background:#0B1F3A;color:#FFFFFF;border-bottom:4px solid #42A5F5}.top .sub{color:#CBD5E1}.top .kind{color:#90CAF9}',
      creative: '.top{background:#E8F4FD;color:#0D47A1;border-bottom:2px solid #90CAF9}.top .sub{color:#334E68}'
    };
    var printCss =
      '@page{size:A4 portrait;margin:12mm}' +
      '*{box-sizing:border-box}' +
      'body{margin:0;padding:0;background:#FFFFFF;color:#0B1F3A;font-family:-apple-system,BlinkMacSystemFont,"Segoe UI",Roboto,Helvetica,Arial,sans-serif;font-size:12.5px;line-height:1.5;-webkit-print-color-adjust:exact;print-color-adjust:exact;font-variant-numeric:tabular-nums}' +
      '.sheet{width:100%;max-width:794px;margin:0 auto;background:#FFFFFF}' +
      '.top{display:flex;justify-content:space-between;align-items:flex-start;gap:20px;padding:22px 26px;border-radius:10px}' +
      (tplStyles[currentTemplate] || tplStyles.classic) +
      '.brand{display:flex;align-items:flex-start;gap:14px}' +
      '.brand img{width:46px;height:46px;object-fit:contain;border-radius:8px;background:#FFFFFF;padding:3px;flex:none}' +
      '.brand img[hidden]{display:none}' +
      '.brand-name{display:block;font-size:17px;font-weight:700;line-height:1.25;margin-bottom:3px}' +
      '.sub{font-size:11.5px;line-height:1.5}' +
      '.tag{text-align:right;flex:none}' +
      '.kind{display:block;font-size:20px;font-weight:700;letter-spacing:.06em;line-height:1.1}' +
      '.num{display:block;margin-top:4px;font-size:12.5px;font-weight:600;letter-spacing:.02em}' +
      '.body{padding:22px 4px 10px}' +
      '.meta{display:flex;justify-content:space-between;gap:20px;padding-bottom:16px;border-bottom:1px solid #DCE6F2}' +
      '.meta small{display:block;font-size:10px;font-weight:700;text-transform:uppercase;letter-spacing:.07em;color:#1976D2;margin-bottom:3px}' +
      '.meta b{display:block;font-size:14px;color:#0B1F3A;margin-bottom:2px}' +
      '.meta-addr{font-size:12px;color:#4A6482}' +
      '.dates{text-align:right;font-size:12px;color:#4A6482;line-height:1.8}' +
      '.dates b{display:inline;font-size:12px;font-weight:700;color:#0B1F3A;margin-left:8px}' +
      'table{width:100%;border-collapse:collapse;margin-top:18px;font-size:12.5px}' +
      'th{text-align:left;padding:10px 8px;background:#F1F6FB;color:#0D47A1;font-size:11px;font-weight:700;border-bottom:1.5px solid #90CAF9}' +
      'td{padding:11px 8px;border-bottom:1px solid #E6EEF7;color:#1A3354}' +
      '.num-col{text-align:right;white-space:nowrap}' +
      '.summary{display:flex;justify-content:space-between;gap:28px;margin-top:20px;align-items:flex-start}' +
      '.notes-col{flex:1.1;min-width:0}' +
      '.bank{padding:12px 14px;border-radius:8px;background:#F7FAFD;border:1px solid #DCE6F2;font-size:12px;margin-bottom:10px;line-height:1.5}' +
      '.bank b{display:block;color:#0D47A1;font-size:11.5px;margin-bottom:2px}' +
      '.notes-col p{margin:0;font-size:11.5px;color:#4A6482;line-height:1.55}' +
      '.totals-col{flex:.9;min-width:240px}' +
      '.t-row{display:flex;justify-content:space-between;gap:12px;padding:5px 0;font-size:12.5px;color:#4A6482}' +
      '.t-row b{color:#0B1F3A;font-weight:600;white-space:nowrap}' +
      '.t-row.neg b{color:#B91C1C}' +
      '.t-row.grand{margin-top:8px;padding-top:10px;border-top:2px solid #0D47A1;font-size:14.5px;font-weight:700;color:#0D47A1}' +
      '.t-row.grand b{font-size:17px;font-weight:700;color:#0D47A1}' +
      '.terbilang{margin-top:18px;padding:11px 14px;border-radius:8px;background:#EDF6FE;border:1px solid #B6D8F8;font-size:12px;color:#0D47A1}' +
      '.terbilang span{font-weight:700;margin-right:4px}' +
      '.sign-wrap{display:flex;justify-content:flex-end;margin-top:28px}' +
      '.sign-box{width:230px;text-align:center;font-size:11.5px;color:#4A6482}' +
      '.sign-media{position:relative;height:82px;display:flex;align-items:center;justify-content:center;margin:4px 0}' +
      '.sign-stamp{position:absolute;left:6px;top:50%;transform:translateY(-50%);width:74px;height:74px;object-fit:contain;opacity:.76}' +
      '.sign-img{position:relative;z-index:2;max-height:54px;max-width:148px;margin-left:28px;object-fit:contain}' +
      '.sign-stamp[hidden],.sign-img[hidden]{display:none}' +
      '.sign-box b{display:block;color:#0B1F3A;border-top:1px solid #CBD5E1;padding-top:6px;font-size:12.5px;font-weight:700}' +
      '.sign-box small{display:block;font-size:10.5px;color:#4A6482;margin-top:2px}' +
      '.foot-note{margin-top:28px;padding-top:10px;border-top:1px solid #E6EEF7;display:flex;justify-content:space-between;font-size:10px;color:#64748B}';

    var cloneRows = '';
    el('p-items').querySelectorAll('tr').forEach(function (tr) {
      var tds = tr.querySelectorAll('td');
      if (tds.length === 4) {
        cloneRows += '<tr><td>' + escHtml(tds[0].textContent) + '</td><td class="num-col">' + escHtml(tds[1].textContent) + '</td><td class="num-col">' + escHtml(tds[2].textContent) + '</td><td class="num-col"><b>' + escHtml(tds[3].textContent) + '</b></td></tr>';
      }
    });
    var cloneTotals = '';
    el('p-totals').querySelectorAll('.mwib-tot-row').forEach(function (row) {
      var cls = 't-row' + (row.classList.contains('is-grand') ? ' grand' : '') + (row.classList.contains('is-neg') ? ' neg' : '');
      var spans = row.children;
      if (spans.length >= 2) {
        cloneTotals += '<div class="' + cls + '"><span>' + escHtml(spans[0].textContent) + '</span><b>' + escHtml(spans[1].textContent) + '</b></div>';
      }
    });

    var logoEl = el('p-logo'), stampEl = el('p-stamp'), signEl = el('p-sign'), bankEl = el('p-bank-box');
    function isSafeImgSrc(u) {
      if (!u) return false;
      return u.indexOf('data:image/png;base64,') === 0 || u.indexOf(window.location.origin + '/') === 0;
    }
    var logoSrc = (logoEl && !logoEl.hidden && isSafeImgSrc(logoEl.src)) ? logoEl.src : '';
    var stampSrc = (stampEl && !stampEl.hidden && isSafeImgSrc(stampEl.src)) ? stampEl.src : '';
    var signSrc = (signEl && !signEl.hidden && isSafeImgSrc(signEl.src)) ? signEl.src : '';

    var html =
      '<!DOCTYPE html><html lang="id"><head><meta charset="utf-8">' +
      '<meta http-equiv="Content-Security-Policy" content="default-src \'none\'; img-src data: https:; style-src \'unsafe-inline\';">' +
      '<title>' + escHtml(docTitle) + '</title><style>' + printCss + '</style></head><body>' +
      '<div class="sheet">' +
        '<div class="top">' +
          '<div class="brand">' +
            '<img src="' + escHtml(logoSrc) + '"' + (logoSrc ? '' : ' hidden') + ' alt="">' +
            '<div><span class="brand-name">' + escHtml(el('p-company').textContent) + '</span>' +
            '<div class="sub">' + escHtml(el('p-company-addr').textContent) + '</div>' +
            '<div class="sub">' + escHtml(el('p-company-phone').textContent) + '</div></div>' +
          '</div>' +
          '<div class="tag"><span class="kind">INVOICE</span><span class="num">' + escHtml(el('p-number').textContent) + '</span></div>' +
        '</div>' +
        '<div class="body">' +
          '<div class="meta">' +
            '<div><small>Ditagihkan Kepada</small><b>' + escHtml(el('p-client').textContent) + '</b><div class="meta-addr">' + escHtml(el('p-client-addr').textContent) + '</div></div>' +
            '<div class="dates"><div>Tanggal Terbit<b>' + escHtml(el('p-date').textContent) + '</b></div><div>Jatuh Tempo<b>' + escHtml(el('p-due').textContent) + '</b></div></div>' +
          '</div>' +
          '<table><thead><tr><th>Produk / Jasa</th><th class="num-col">Qty</th><th class="num-col">Harga</th><th class="num-col">Jumlah</th></tr></thead><tbody>' + cloneRows + '</tbody></table>' +
          '<div class="summary">' +
            '<div class="notes-col">' +
              (bankEl && !bankEl.hidden ? '<div class="bank">' + bankEl.innerHTML + '</div>' : '') +
              '<p>' + escHtml(el('p-notes').textContent) + '</p>' +
            '</div>' +
            '<div class="totals-col">' + cloneTotals + '</div>' +
          '</div>' +
          '<div class="terbilang"><span>Terbilang:</span> <em>' + escHtml(el('p-terbilang').textContent) + '</em></div>' +
          '<div class="sign-wrap"><div class="sign-box"><span>Hormat kami,</span><div class="sign-media">' +
            '<img class="sign-stamp" src="' + escHtml(stampSrc) + '"' + (stampSrc ? '' : ' hidden') + ' alt="">' +
            '<img class="sign-img" src="' + escHtml(signSrc) + '"' + (signSrc ? '' : ' hidden') + ' alt="">' +
          '</div><b>' + escHtml(el('p-sign-name').textContent) + '</b><small>' + escHtml(el('p-sign-role').textContent) + '</small></div></div>' +
          '<div class="foot-note"><span>' + escHtml(el('p-company').textContent) + '</span><span>Dibuat dengan MW Invoice · mwinvoice.id</span></div>' +
        '</div>' +
      '</div></body></html>';

    var iframe = document.createElement('iframe');
    iframe.style.position = 'fixed';
    iframe.style.right = '0';
    iframe.style.bottom = '0';
    iframe.style.width = '0';
    iframe.style.height = '0';
    iframe.style.border = '0';
    document.body.appendChild(iframe);

    var idoc = iframe.contentWindow.document;
    idoc.open();
    idoc.write(html);
    idoc.close();

    setTimeout(function () {
      try {
        iframe.contentWindow.focus();
        iframe.contentWindow.print();
      } finally {
        setTimeout(function () {
          if (iframe.parentNode) iframe.parentNode.removeChild(iframe);
        }, 1200);
      }
    }, 260);
  }
  el('mwib-btn-print').addEventListener('click', doPrint);
  el('mwib-btn-print-2').addEventListener('click', doPrint);
  el('mwib-btn-reset').addEventListener('click', function () { window.location.reload(); });

  renderItemsEditor();
  syncWithApi();
})();
