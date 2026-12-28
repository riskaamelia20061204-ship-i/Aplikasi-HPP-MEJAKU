/**
 * HPP MEJAKU — Interaktivitas, Kalkulasi Otomatis Real-Time & Grafik Offline
 */

(function () {
  'use strict';

  function formatRupiah(num) {
    var val = isFinite(num) ? num : 0;
    var neg = val < 0;
    var abs = Math.abs(val);
    var hasFrac = Math.abs(abs - Math.round(abs)) >= 0.005;
    var formatted = abs.toLocaleString('id-ID', {
      minimumFractionDigits: hasFrac ? 2 : 0,
      maximumFractionDigits: hasFrac ? 2 : 0
    });
    return (neg ? '-' : '') + 'Rp ' + formatted;
  }

  function parseVal(el) {
    if (!el) return 0;
    var v = parseFloat(String(el.value).replace(',', '.'));
    return isFinite(v) && v >= 0 ? v : 0;
  }

  // Sidebar Mobile Toggle
  window.toggleSidebar = function () {
    var sidebar = document.getElementById('appSidebar');
    var backdrop = document.getElementById('sidebarBackdrop');
    if (sidebar && backdrop) {
      sidebar.classList.toggle('open');
      backdrop.classList.toggle('open');
    }
  };

  // Konfirmasi Hapus
  document.addEventListener('click', function (e) {
    var btn = e.target.closest('[data-confirm]');
    if (btn) {
      var msg = btn.getAttribute('data-confirm') || 'Yakin ingin menghapus data ini?';
      if (!window.confirm(msg)) {
        e.preventDefault();
      }
    }
  });

  // Auto-hide flash success setelah 5 detik
  setTimeout(function () {
    document.querySelectorAll('.alert-success').forEach(function (el) {
      el.style.transition = 'opacity 0.4s ease';
      el.style.opacity = '0';
      setTimeout(function () { el.remove(); }, 420);
    });
  }, 5000);

  // Pencarian Tabel Cepat
  document.querySelectorAll('[data-table-search]').forEach(function (input) {
    var targetId = input.getAttribute('data-table-search');
    var table = document.getElementById(targetId);
    if (!table) return;
    input.addEventListener('input', function () {
      var q = input.value.trim().toLowerCase();
      var rows = table.querySelectorAll('tbody tr');
      rows.forEach(function (row) {
        if (row.getAttribute('data-empty') === '1') return;
        var text = row.textContent.toLowerCase();
        row.style.display = text.indexOf(q) !== -1 ? '' : 'none';
      });
    });
  });

  // Kalkulasi Otomatis: Bahan Baku & Bahan Pendukung (Harga Beli × Jumlah)
  var bbHarga = document.querySelector('[data-calc="harga"]');
  var bbJumlah = document.querySelector('[data-calc="jumlah"]');
  var bbTotalOut = document.querySelector('[data-calc-output="total_bahan"]');
  if (bbHarga && bbJumlah && bbTotalOut) {
    var updateBahanTotal = function () {
      var total = parseVal(bbHarga) * parseVal(bbJumlah);
      bbTotalOut.textContent = formatRupiah(total);
    };
    bbHarga.addEventListener('input', updateBahanTotal);
    bbJumlah.addEventListener('input', updateBahanTotal);
    updateBahanTotal();
  }

  // Kalkulasi Otomatis: Tenaga Kerja (BTKL vs Non-BTKL)
  var tkRadios = document.querySelectorAll('input[name="jenis_tenaga_kerja"]');
  var tkPekerja = document.getElementById('jumlah_pekerja');
  var tkUpah = document.getElementById('upah');
  var tkTotalOut = document.getElementById('total_tk_preview');
  var tkFieldsWrap = document.getElementById('btklFieldsWrap');
  var tkNonNote = document.getElementById('nonBtklNote');
  if (tkRadios.length > 0 && tkPekerja && tkUpah && tkTotalOut) {
    var updateTK = function () {
      var selected = 'BTKL';
      tkRadios.forEach(function (r) {
        var card = r.closest('.radio-card');
        if (r.checked) {
          selected = r.value;
          if (card) card.classList.add('selected');
        } else {
          if (card) card.classList.remove('selected');
        }
      });

      if (selected === 'Non-BTKL') {
        tkPekerja.value = 0;
        tkUpah.value = 0;
        tkPekerja.disabled = true;
        tkUpah.disabled = true;
        if (tkFieldsWrap) tkFieldsWrap.style.opacity = '0.55';
        if (tkNonNote) tkNonNote.style.display = 'block';
        tkTotalOut.textContent = 'Rp 0';
      } else {
        tkPekerja.disabled = false;
        tkUpah.disabled = false;
        if (tkFieldsWrap) tkFieldsWrap.style.opacity = '1';
        if (tkNonNote) tkNonNote.style.display = 'none';
        var total = parseVal(tkPekerja) * parseVal(tkUpah);
        tkTotalOut.textContent = formatRupiah(total);
      }
    };
    tkRadios.forEach(function (r) { r.addEventListener('change', updateTK); });
    tkPekerja.addEventListener('input', updateTK);
    tkUpah.addEventListener('input', updateTK);
    updateTK();
  }

  // Kalkulasi Otomatis: BOP (Jumlah 5 Komponen)
  var bopInputs = document.querySelectorAll('[data-calc-bop]');
  var bopTotalOut = document.getElementById('total_bop_preview');
  if (bopInputs.length > 0 && bopTotalOut) {
    var updateBop = function () {
      var total = 0;
      bopInputs.forEach(function (el) { total += parseVal(el); });
      bopTotalOut.textContent = formatRupiah(total);
    };
    bopInputs.forEach(function (el) { el.addEventListener('input', updateBop); });
    updateBop();
  }

  // Kalkulasi Otomatis: Penjualan (Jumlah Terjual × Harga Jual + Estimasi Laba/Rugi)
  var jualProduk = document.getElementById('jual_produk_id');
  var jualQty = document.getElementById('jumlah_terjual');
  var jualHarga = document.getElementById('harga_jual');
  var jualTotalOut = document.getElementById('total_pendapatan_preview');
  var jualInfo = document.getElementById('jual_produk_info');
  var jualProfitPreview = document.getElementById('jual_estimasi_laba');
  if (jualQty && jualHarga && jualTotalOut) {
    var updateJual = function () {
      var qty = parseVal(jualQty);
      var harga = parseVal(jualHarga);
      var pendapatan = qty * harga;
      jualTotalOut.textContent = formatRupiah(pendapatan);

      if (jualProduk && jualProduk.selectedOptions.length > 0) {
        var opt = jualProduk.selectedOptions[0];
        var hpp = parseFloat(opt.getAttribute('data-hpp') || '0');
        var stok = parseInt(opt.getAttribute('data-stok') || '0', 10);
        var prod = parseInt(opt.getAttribute('data-produksi') || '0', 10);

        if (jualInfo) {
          if (opt.value) {
            jualInfo.textContent = 'HPP/Meja: ' + formatRupiah(hpp) + ' • Produksi: ' + prod + ' unit • Sisa stok: ' + stok + ' unit';
          } else {
            jualInfo.textContent = 'Pilih produk untuk melihat HPP per meja & sisa stok produksi.';
          }
        }
        if (jualProfitPreview) {
          if (opt.value && qty > 0 && harga > 0) {
            var est = pendapatan - (qty * hpp);
            jualProfitPreview.style.display = 'block';
            jualProfitPreview.className = 'alert ' + (est >= 0 ? 'alert-success' : 'alert-error');
            jualProfitPreview.innerHTML = 'Estimasi ' + (est >= 0 ? 'Keuntungan' : 'Kerugian') + ': <strong>' + formatRupiah(est) + '</strong> (Total HPP Terjual: ' + formatRupiah(qty * hpp) + ')';
          } else {
            jualProfitPreview.style.display = 'none';
          }
        }
      }
    };
    if (jualProduk) jualProduk.addEventListener('change', updateJual);
    jualQty.addEventListener('input', updateJual);
    jualHarga.addEventListener('input', updateJual);
    updateJual();
  }

  // Grafik Batang Dashboard (Canvas Murni, 100% Offline, Tajam di HiDPI)
  window.renderBarChart = function (canvasId, labels, seriesA, seriesB, labelA, labelB) {
    var canvas = document.getElementById(canvasId);
    if (!canvas) return;

    var draw = function () {
      var rect = canvas.parentElement.getBoundingClientRect();
      var dpr = window.devicePixelRatio || 1;
      var w = Math.max(300, rect.width);
      var h = Math.max(220, rect.height);
      canvas.width = w * dpr;
      canvas.height = h * dpr;
      canvas.style.width = w + 'px';
      canvas.style.height = h + 'px';

      var ctx = canvas.getContext('2d');
      ctx.scale(dpr, dpr);
      ctx.clearRect(0, 0, w, h);

      if (!labels.length) {
        ctx.fillStyle = '#755B4B';
        ctx.font = '13px system-ui, sans-serif';
        ctx.textAlign = 'center';
        ctx.fillText('Belum ada data produksi untuk ditampilkan.', w / 2, h / 2);
        return;
      }

      var padL = 72, padR = 16, padT = 32, padB = 46;
      var plotW = w - padL - padR;
      var plotH = h - padT - padB;
      var maxVal = 1;
      seriesA.concat(seriesB).forEach(function (v) { if (v > maxVal) maxVal = v; });
      maxVal = maxVal * 1.15;

      // Legenda atas
      ctx.font = '600 11.5px system-ui, sans-serif';
      ctx.fillStyle = '#4E342E';
      ctx.fillRect(padL, 8, 12, 12);
      ctx.fillStyle = '#34221C';
      ctx.textAlign = 'left';
      ctx.fillText(labelA, padL + 18, 18);

      ctx.fillStyle = '#B8845A';
      ctx.fillRect(padL + 165, 8, 12, 12);
      ctx.fillStyle = '#34221C';
      ctx.fillText(labelB, padL + 183, 18);

      // Grid horizontal + label sumbu Y
      ctx.strokeStyle = '#E5D5C3';
      ctx.lineWidth = 1;
      ctx.font = '11px system-ui, sans-serif';
      ctx.fillStyle = '#755B4B';
      ctx.textAlign = 'right';
      for (var i = 0; i <= 4; i++) {
        var gy = padT + (plotH / 4) * i;
        ctx.beginPath();
        ctx.moveTo(padL, gy);
        ctx.lineTo(w - padR, gy);
        ctx.stroke();

        var tickVal = maxVal * (1 - i / 4);
        var shortTick = tickVal >= 1000000
          ? 'Rp ' + (tickVal / 1000000).toFixed(1).replace('.', ',') + ' jt'
          : (tickVal >= 1000 ? 'Rp ' + Math.round(tickVal / 1000) + ' rb' : 'Rp ' + Math.round(tickVal));
        ctx.fillText(shortTick, padL - 8, gy + 4);
      }

      // Batang
      var groupW = plotW / labels.length;
      var barW = Math.min(34, Math.max(12, groupW * 0.28));
      var gap = 6;

      labels.forEach(function (lbl, idx) {
        var cx = padL + groupW * idx + groupW / 2;
        var valA = seriesA[idx] || 0;
        var valB = seriesB[idx] || 0;
        var hA = (valA / maxVal) * plotH;
        var hB = (valB / maxVal) * plotH;

        ctx.fillStyle = '#4E342E';
        ctx.beginPath();
        ctx.roundRect ? ctx.roundRect(cx - barW - gap / 2, padT + plotH - hA, barW, hA, [5, 5, 0, 0]) : ctx.rect(cx - barW - gap / 2, padT + plotH - hA, barW, hA);
        ctx.fill();

        ctx.fillStyle = '#B8845A';
        ctx.beginPath();
        ctx.roundRect ? ctx.roundRect(cx + gap / 2, padT + plotH - hB, barW, hB, [5, 5, 0, 0]) : ctx.rect(cx + gap / 2, padT + plotH - hB, barW, hB);
        ctx.fill();

        // Label produk
        var shortLbl = lbl.length > 16 ? lbl.slice(0, 15) + '…' : lbl;
        ctx.fillStyle = '#4E342E';
        ctx.font = '600 11px system-ui, sans-serif';
        ctx.textAlign = 'center';
        ctx.fillText(shortLbl, cx, padT + plotH + 18);
      });
    };

    draw();
    window.addEventListener('resize', draw);
  };
})();
