/**
 * PPB FIP UNM — Chart.js v4 Orchestrator & Export Engine (LAMDIK IAPSK 3.0)
 * Mendukung: Bar, Stacked Bar, Horizontal Bar (+ Target Line), Line/Area,
 *            Doughnut, Radar, Semi-Circle Gauge, Unduh PNG (latar putih),
 *            Unduh CSV (UTF-8 BOM + netralisasi formula), dan Cetak/PDF.
 */
(function () {
  'use strict';

  var PALETTE = {
    forest: '#0D3B22',
    emerald: '#059669',
    gold: '#F5B82E',
    amber: '#D97706',
    blue: '#2563EB',
    indigo: '#4F46E5',
    violet: '#7C3AED',
    slate: '#64748B',
    red: '#DC2626',
    teal: '#0D9488'
  };

  var CHART_INSTANCES = {};

  function csvSafe(val) {
    var s = String(val === null || val === undefined ? '' : val).replace(/\r?\n/g, ' ').trim();
    if (/^[=+\-@\t\r]/.test(s) && isNaN(Number(s))) {
      s = "'" + s;
    }
    return '"' + s.replace(/"/g, '""') + '"';
  }

  function exportTableCsv(tableEl, filename) {
    if (!tableEl) return;
    var lines = [];
    var rows = tableEl.querySelectorAll('tr');
    rows.forEach(function (tr) {
      if (tr.style.display === 'none') return;
      var cells = tr.querySelectorAll('th, td');
      var vals = [];
      cells.forEach(function (td) {
        vals.push(csvSafe(td.textContent || ''));
      });
      if (vals.length) lines.push(vals.join(','));
    });
    var blob = new Blob(['\uFEFF' + lines.join('\r\n')], { type: 'text/csv;charset=utf-8;' });
    var url = URL.createObjectURL(blob);
    var a = document.createElement('a');
    a.href = url;
    a.download = filename || 'data-akreditasi-lamdik.csv';
    document.body.appendChild(a);
    a.click();
    document.body.removeChild(a);
    setTimeout(function () { URL.revokeObjectURL(url); }, 1000);
  }

  function exportCanvasPng(canvas, filename) {
    if (!canvas) return;
    var tmp = document.createElement('canvas');
    tmp.width = canvas.width;
    tmp.height = canvas.height;
    var ctx = tmp.getContext('2d');
    ctx.fillStyle = '#FFFFFF';
    ctx.fillRect(0, 0, tmp.width, tmp.height);
    ctx.drawImage(canvas, 0, 0);
    var a = document.createElement('a');
    a.href = tmp.toDataURL('image/png', 1.0);
    a.download = filename || 'grafik-lamdik.png';
    document.body.appendChild(a);
    a.click();
    document.body.removeChild(a);
  }

  /* Plugin ringan: Teks Tengah & Target di Semi-Circle Gauge */
  var gaugeTextPlugin = {
    id: 'ppbGaugeText',
    afterDraw: function (chart, args, opts) {
      if (!opts || !opts.enabled) return;
      var ctx = chart.ctx;
      var area = chart.chartArea;
      if (!area) return;
      var cx = (area.left + area.right) / 2;
      var cy = area.bottom - 18;
      ctx.save();
      ctx.textAlign = 'center';
      ctx.fillStyle = opts.color || PALETTE.forest;
      ctx.font = "700 24px 'Fraunces', Georgia, serif";
      ctx.fillText(opts.valueText || '', cx, cy - 12);
      ctx.fillStyle = PALETTE.slate;
      ctx.font = "600 11px 'Plus Jakarta Sans', system-ui, sans-serif";
      ctx.fillText(opts.subText || '', cx, cy + 8);
      ctx.restore();
    }
  };

  /* Plugin ringan: Garis Target Horizontal */
  var targetLinePlugin = {
    id: 'ppbTargetLine',
    afterDatasetsDraw: function (chart, args, opts) {
      if (!opts || opts.value === undefined || opts.value === null) return;
      var yScale = chart.scales.y;
      var xScale = chart.scales.x;
      if (!yScale || !xScale) return;
      var isHoriz = (chart.options && chart.options.indexAxis === 'y');
      var ctx = chart.ctx;
      ctx.save();
      ctx.strokeStyle = opts.color || PALETTE.red;
      ctx.lineWidth = 2;
      ctx.setLineDash([6, 4]);
      ctx.beginPath();
      if (isHoriz) {
        var px = xScale.getPixelForValue(opts.value);
        ctx.moveTo(px, yScale.top);
        ctx.lineTo(px, yScale.bottom);
        ctx.stroke();
        if (opts.label) {
          ctx.fillStyle = opts.color || PALETTE.red;
          ctx.font = "700 10.5px 'Plus Jakarta Sans', sans-serif";
          ctx.textAlign = 'right';
          ctx.fillText(opts.label, px - 4, yScale.top + 12);
        }
      } else {
        var py = yScale.getPixelForValue(opts.value);
        ctx.moveTo(xScale.left, py);
        ctx.lineTo(xScale.right, py);
        ctx.stroke();
        if (opts.label) {
          ctx.fillStyle = opts.color || PALETTE.red;
          ctx.font = "700 10.5px 'Plus Jakarta Sans', sans-serif";
          ctx.textAlign = 'right';
          ctx.fillText(opts.label, xScale.right - 4, py - 5);
        }
      }
      ctx.restore();
    }
  };

  function renderChartFromCanvas(canvas, cfg) {
    if (!window.Chart || !canvas || !cfg) return;
    var cid = canvas.id || ('la_c_' + Math.random().toString(36).slice(2));
    canvas.id = cid;
    if (CHART_INSTANCES[cid]) {
      CHART_INSTANCES[cid].destroy();
    }

    var kind = cfg.kind || 'bar';
    var baseOptions = {
      responsive: true,
      maintainAspectRatio: false,
      plugins: {
        legend: {
          position: 'bottom',
          labels: {
            boxWidth: 12,
            usePointStyle: true,
            font: { family: "'Plus Jakarta Sans', sans-serif", size: 11.5, weight: '600' }
          }
        },
        tooltip: {
          backgroundColor: '#0D3B22',
          titleFont: { family: "'Plus Jakarta Sans', sans-serif", size: 12, weight: '700' },
          bodyFont: { family: "'IBM Plex Mono', monospace", size: 11.5 },
          padding: 10,
          cornerRadius: 8
        }
      }
    };

    var chartConfig;
    if (kind === 'gauge') {
      var val = Number(cfg.value || 0);
      var max = Number(cfg.max || 100);
      var target = Number(cfg.target || (max * 0.75));
      var invert = Boolean(cfg.invert);
      var ok = invert ? (val <= target && val > 0) : (val >= target);
      var warn = invert ? (val <= target * 1.25) : (val >= target * 0.8);
      var arcColor = ok ? PALETTE.emerald : (warn ? PALETTE.gold : PALETTE.red);
      var clamped = Math.max(0, Math.min(max, val));

      chartConfig = {
        type: 'doughnut',
        data: {
          labels: ['Capaian', 'Sisa'],
          datasets: [{
            data: [clamped, Math.max(0, max - clamped)],
            backgroundColor: [arcColor, '#E2E8F0'],
            borderWidth: 0
          }]
        },
        options: {
          responsive: true,
          maintainAspectRatio: false,
          rotation: -90,
          circumference: 180,
          cutout: '72%',
          plugins: {
            legend: { display: false },
            tooltip: { enabled: false },
            ppbGaugeText: {
              enabled: true,
              valueText: cfg.valueText || (val.toFixed(1) + (cfg.suffix || '')),
              subText: cfg.subText || ('Target: ' + target + (cfg.suffix || '')),
              color: ok ? PALETTE.forest : (warn ? PALETTE.amber : PALETTE.red)
            }
          }
        },
        plugins: [gaugeTextPlugin]
      };
    } else if (kind === 'radar') {
      chartConfig = {
        type: 'radar',
        data: { labels: cfg.labels || [], datasets: cfg.datasets || [] },
        options: Object.assign({}, baseOptions, {
          scales: {
            r: {
              min: cfg.min !== undefined ? cfg.min : 0,
              max: cfg.max !== undefined ? cfg.max : 4,
              ticks: { backdropColor: 'transparent', font: { size: 10 } },
              pointLabels: { font: { family: "'Plus Jakarta Sans', sans-serif", size: 11, weight: '600' } }
            }
          }
        })
      };
    } else if (kind === 'doughnut') {
      chartConfig = {
        type: 'doughnut',
        data: { labels: cfg.labels || [], datasets: cfg.datasets || [] },
        options: Object.assign({}, baseOptions, { cutout: '58%' })
      };
    } else if (kind === 'line') {
      chartConfig = {
        type: 'line',
        data: { labels: cfg.labels || [], datasets: cfg.datasets || [] },
        options: Object.assign({}, baseOptions, {
          scales: {
            y: { beginAtZero: cfg.beginAtZero !== false, suggestedMax: cfg.suggestedMax || undefined, grid: { color: '#F1F5F9' } },
            x: { grid: { display: false } }
          }
        }),
        plugins: [targetLinePlugin]
      };
      if (cfg.targetLine) chartConfig.options.plugins.ppbTargetLine = cfg.targetLine;
    } else {
      var stacked = Boolean(cfg.stacked);
      var horiz = Boolean(cfg.horizontal);
      chartConfig = {
        type: 'bar',
        data: { labels: cfg.labels || [], datasets: cfg.datasets || [] },
        options: Object.assign({}, baseOptions, {
          indexAxis: horiz ? 'y' : 'x',
          scales: {
            x: { stacked: stacked, grid: { display: horiz, color: '#F1F5F9' }, beginAtZero: horiz },
            y: { stacked: stacked, beginAtZero: true, suggestedMax: cfg.suggestedMax || undefined, grid: { display: !horiz, color: '#F1F5F9' } }
          }
        }),
        plugins: [targetLinePlugin]
      };
      if (cfg.targetLine) chartConfig.options.plugins.ppbTargetLine = cfg.targetLine;
    }

    CHART_INSTANCES[cid] = new window.Chart(canvas.getContext('2d'), chartConfig);
  }

  function initAllCharts(scope) {
    var root = scope || document;
    root.querySelectorAll('canvas[data-la-chart]').forEach(function (canvas) {
      try {
        var cfg = JSON.parse(canvas.getAttribute('data-la-chart') || '{}');
        renderChartFromCanvas(canvas, cfg);
      } catch (err) {
        // Lewati config yang tidak valid
      }
    });
  }

  function wireActions() {
    document.addEventListener('click', function (e) {
      var pngBtn = e.target.closest ? e.target.closest('[data-la-download-png]') : null;
      if (pngBtn) {
        e.preventDefault();
        var tid = pngBtn.getAttribute('data-la-download-png');
        var canvas = tid ? document.getElementById(tid) : null;
        if (canvas) exportCanvasPng(canvas, (pngBtn.getAttribute('data-la-filename') || tid) + '.png');
        return;
      }

      var csvBtn = e.target.closest ? e.target.closest('[data-la-download-csv]') : null;
      if (csvBtn) {
        e.preventDefault();
        var tblId = csvBtn.getAttribute('data-la-download-csv');
        var tbl = tblId ? document.getElementById(tblId) : null;
        if (tbl) exportTableCsv(tbl, (csvBtn.getAttribute('data-la-filename') || tblId) + '.csv');
        return;
      }

      var printBtn = e.target.closest ? e.target.closest('[data-la-print]') : null;
      if (printBtn) {
        e.preventDefault();
        window.print();
      }
    });

    // Filter baris tabel berdasarkan jenjang & periode (client-side cepat)
    document.querySelectorAll('[data-la-filter-table]').forEach(function (sel) {
      sel.addEventListener('change', function () {
        var wrapId = sel.getAttribute('data-la-filter-table');
        var tbl = document.getElementById(wrapId);
        if (!tbl) return;
        var pSel = document.querySelector('[data-la-periode-table="' + wrapId + '"]');
        var pVal = pSel ? pSel.value.toUpperCase() : 'ALL';
        var uVal = sel.value.toLowerCase();
        tbl.querySelectorAll('tbody tr[data-unit]').forEach(function (tr) {
          var ru = (tr.getAttribute('data-unit') || 'all').toLowerCase();
          var rp = (tr.getAttribute('data-periode') || 'TS').toUpperCase();
          var matchU = (uVal === 'all' || ru === 'all' || ru === uVal);
          var matchP = (pVal === 'ALL' || rp === pVal);
          tr.style.display = (matchU && matchP) ? '' : 'none';
        });
      });
    });

    // Reload URL saat filter jenjang global diubah
    document.querySelectorAll('[data-la-unit-nav]').forEach(function (sel) {
      sel.addEventListener('change', function () {
        var url = new URL(window.location.href);
        if (sel.value && sel.value !== 'all') {
          url.searchParams.set('jenjang', sel.value);
        } else {
          url.searchParams.delete('jenjang');
        }
        window.location.href = url.toString();
      });
    });
  }

  function boot() {
    initAllCharts(document);
    wireActions();
  }

  window.ppbLamdikInitCharts = initAllCharts;

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', boot);
  } else {
    boot();
  }
})();
