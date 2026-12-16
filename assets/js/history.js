/* =========================================================
   LOVRA - HALAMAN RIWAYAT
   Mengambil grafik, statistik dan tabel dari history.php.
   ========================================================= */
(function () {
  const app = window.LOVRA;
  const state = app.state;
  const $ = id => document.getElementById(id);

  function escapeHtml(value) {
    return String(value ?? '-').replace(/[&<>"']/g, char => ({
      '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'
    }[char]));
  }

  function populateHistorySensors(sensors) {
    const select = $('history-sensor-select');
    if (!select) return;

    const current = String(state.history.sensorId || 'all');
    select.innerHTML = '<option value="all">Semua Sensor</option>';
    (sensors || []).forEach(s => {
      const opt = document.createElement('option');
      opt.value = String(s.id);
      opt.textContent = `${s.sensor_name} (${s.sensor_code})`;
      if (String(s.id) === current) opt.selected = true;
      select.appendChild(opt);
    });
  }

  window.loadHistoryData = async function () {
    const tbody = $('history-table-body');
    if (tbody) tbody.innerHTML = '<tr><td colspan="6">Memuat data riwayat...</td></tr>';

    try {
      const result = await app.apiGet('history.php', {
        range: state.history.range,
        sensor_id: state.history.sensorId || 'all'
      });
      const data = result.data || {};

      state.history.labels = data.labels || [];
      state.history.series = data.series || { suhu: [], ph: [], tds: [] };
      state.history.stats = data.stats || {};
      state.history.logs = Array.isArray(data.logs) ? data.logs : [];
      state.history.sensors = Array.isArray(data.sensors) ? data.sensors : [];

      populateHistorySensors(state.history.sensors);
      window.renderHistoryChart();
      window.renderHistoryTable();

    } catch (error) {
      state.history.labels = [];
      state.history.series = { suhu: [], ph: [], tds: [] };
      state.history.stats = {};
      state.history.logs = [];
      window.renderHistoryChart();
      window.renderHistoryTable(error.message);
    }
  };

  window.setHistoryRange = function (range, button) {
    state.history.range = range;
    document.querySelectorAll('#history-range-tabs .chart-tab-btn').forEach(item => item.classList.remove('active'));
    if (button) button.classList.add('active');
    window.loadHistoryData();
  };

  window.setHistoryMetric = function (metric, button) {
    state.history.metric = metric;
    document.querySelectorAll('#history-metric-tabs .chart-tab-btn').forEach(item => item.classList.remove('active'));
    if (button) button.classList.add('active');
    window.renderHistoryChart();
  };

  window.setHistorySensor = function (sensorId) {
    state.history.sensorId = sensorId || 'all';
    window.loadHistoryData();
  };

  window.renderHistoryChart = function () {
    const history = state.history;
    const metric = history.metric;
    const stat = history.stats[metric] || {};
    const units = { suhu: '°C', ph: '', tds: 'ppm' };
    const config = {
      suhu: { min: 20, max: 35, decimals: 1 },
      ph: { min: 5, max: 10, decimals: 2 },
      tds: { min: 0, max: 500, decimals: 0 }
    };

    if ($('hist-kpi-avg')) $('hist-kpi-avg').textContent = stat.avg || '-';
    if ($('hist-kpi-range')) $('hist-kpi-range').textContent = stat.range || '-';
    if ($('hist-kpi-stability')) $('hist-kpi-stability').textContent = stat.count !== undefined ? stat.count + ' pembacaan' : '-';

    const subtitle = $('history-chart-subtitle');
    if (subtitle) {
      const periods = { '24h': '24 jam terakhir', '7d': '7 hari terakhir', '30d': '30 hari terakhir' };
      subtitle.textContent = 'Tren parameter ' + metric.toUpperCase() + ' · ' + (periods[history.range] || history.range);
    }

    app.drawLineChart(
      $('history-chart-container'),
      history.labels,
      history.series[metric] || [],
      Object.assign({}, config[metric] || config.suhu, {
        unit: units[metric],
        title: metric,
        height: 250,
        autoScale: true
      })
    );
  };

  window.renderHistoryTable = function (errorMessage = '') {
    const tbody = $('history-table-body');
    if (!tbody) return;

    if (errorMessage) {
      tbody.innerHTML = `<tr><td colspan="6">${escapeHtml(errorMessage)}</td></tr>`;
      return;
    }

    if (!state.history.logs.length) {
      tbody.innerHTML = '<tr><td colspan="6">Belum ada data sensor pada periode yang dipilih.</td></tr>';
      return;
    }

    tbody.innerHTML = state.history.logs.map(row => {
      const isNormal = row.status === 'Normal';
      return `
        <tr>
          <td style="font-family:var(--font-mono);font-size:13px;">${escapeHtml(row.time)}</td>
          <td style="font-size:13px;color:#64748b;">${escapeHtml(row.date)}</td>
          <td>${escapeHtml(row.suhu)}</td>
          <td>${escapeHtml(row.ph)}</td>
          <td>${escapeHtml(row.tds)}</td>
          <td><span class="history-status ${isNormal ? 'normal' : 'warning'}">${escapeHtml(row.status)}</span></td>
        </tr>`;
    }).join('');
  };

  window.exportLogData = function () {
    const rows = state.history.logs;
    if (!rows.length) {
      alert('Tidak ada data riwayat untuk diekspor.');
      return;
    }

    const columns = ['time', 'date', 'suhu', 'ph', 'tds', 'status'];
    const csv = [columns.join(','), ...rows.map(row =>
      columns.map(key => '"' + String(row[key] ?? '').replace(/"/g, '""') + '"').join(',')
    )].join('\r\n');

    const blob = new Blob(['\ufeff' + csv], { type: 'text/csv;charset=utf-8;' });
    const url = URL.createObjectURL(blob);
    const link = document.createElement('a');
    link.href = url;
    link.download = 'riwayat-lovra-' + state.history.range + '.csv';
    link.click();
    URL.revokeObjectURL(url);
  };
})();
