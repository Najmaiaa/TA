/* =========================================================
   LOVRA - DASHBOARD UTAMA
   Mengatur kartu suhu, pH, TDS, status realtime database, dan grafik 24 jam.
   ========================================================= */
(function () {
  const app = window.LOVRA;
  const state = app.state;
  const $ = id => document.getElementById(id);

  function showNumber(value, decimals, unit = '') {
    if (value === null || value === undefined || value === '' || !Number.isFinite(Number(value))) return '-';
    return Number(value).toFixed(decimals) + (unit ? ' ' + unit : '');
  }

  function setStatus(id, status) {
    const element = $(id);
    if (!element) return;
    element.textContent = status || 'Belum ada data';
    element.className = 'metric-status-pill';
    if (status === 'Peringatan' || status === 'Tinggi' || status === 'Rendah') element.classList.add('danger');
    if (status === 'Waspada') element.classList.add('warning');
  }

  function formatElapsedFromEpoch(epochSec, serverOffsetMs, fallbackTimestamp) {
    if (epochSec === null || epochSec === undefined || !Number.isFinite(Number(epochSec))) {
      return null;
    }
    const nowServerSec = Math.floor((Date.now() + (serverOffsetMs || 0)) / 1000);
    const diff = Math.max(0, nowServerSec - Number(epochSec));

    if (diff < 60) {
      return diff + ' detik lalu';
    }
    if (diff < 3600) {
      const mins = Math.floor(diff / 60);
      const secs = diff % 60;
      return mins < 10 ? `${mins} menit ${secs} detik lalu` : `${mins} menit lalu`;
    }
    if (diff < 86400) {
      const hours = Math.floor(diff / 3600);
      const mins = Math.floor((diff % 3600) / 60);
      return mins > 0 ? `${hours} jam ${mins} menit lalu` : `${hours} jam lalu`;
    }
    return fallbackTimestamp || new Date(Number(epochSec) * 1000).toLocaleString('id-ID');
  }

  window.renderConnectionStatus = function () {
    const badge = $('online-badge');
    const timer = $('update-timer-text');
    const conn = state.connection;
    if (!badge || !timer || !conn) return;

    if (conn.lastFetchError) {
      timer.textContent = 'Offline · API / Database tidak terhubung';
      badge.style.background = '#fee2e2';
      badge.style.color = '#b91c1c';
      badge.title = conn.lastFetchError;
      return;
    }

    if (!conn.dbConnected) {
      timer.textContent = 'Menghubungkan ke database lovra...';
      badge.style.background = '#f1f5f9';
      badge.style.color = '#475569';
      badge.title = '';
      return;
    }

    const isOnline = conn.online === true;
    const statusLabel = isOnline ? 'Online' : 'Offline';
    const elapsedText = formatElapsedFromEpoch(
      conn.latestReadingEpoch,
      conn.serverOffsetMs,
      conn.latestReadingAt
    );

    if (elapsedText !== null) {
      timer.textContent = `${statusLabel} · Data masuk: ${elapsedText}`;
      badge.title = conn.latestReadingAt
        ? `Data sensor terakhir di database: ${conn.latestReadingAt}`
        : '';
    } else {
      timer.textContent = `${statusLabel} · Belum ada data sensor`;
      badge.title = 'Belum ada baris data di tabel sensor_readings';
    }

    badge.style.background = isOnline ? '#dcfce7' : '#fef3c7';
    badge.style.color = isOnline ? '#15803d' : '#b45309';
  };

  window.renderMetrics = function () {
    if ($('val-suhu')) $('val-suhu').textContent = showNumber(state.metrics.suhu, 1, '°C');
    if ($('val-ph')) $('val-ph').textContent = showNumber(state.metrics.ph, 2);
    if ($('val-tds')) $('val-tds').textContent = showNumber(state.metrics.tds, 0, 'ppm');

    const status = state.metricStatus || {};
    const t = state.thresholds;

    const suhuStatus = status.suhu || (state.metrics.suhu == null ? 'Belum ada data' :
      (state.metrics.suhu < t.suhuMin || state.metrics.suhu > t.suhuMax ? 'Peringatan' : 'Normal'));
    const phStatus = status.ph || (state.metrics.ph == null ? 'Belum ada data' :
      (state.metrics.ph < t.phMin || state.metrics.ph > t.phMax ? 'Peringatan' : 'Normal'));
    const tdsStatus = status.tds || (state.metrics.tds == null ? 'Belum ada data' :
      (state.metrics.tds > t.tdsMax ? 'Tinggi' : (state.metrics.tds < t.tdsMin ? 'Rendah' : 'Normal')));

    setStatus('status-suhu', suhuStatus);
    setStatus('status-ph', phStatus);
    setStatus('status-tds', tdsStatus);
  };

  window.renderDashboardChart = function () {
    const container = $('chart-container');
    const values = state.dashboardChart.series[state.activeMetric] || [];
    const units = { suhu: '°C', ph: '', tds: 'ppm' };
    const ranges = {
      suhu: { min: 20, max: 35, decimals: 1 },
      ph: { min: 5, max: 10, decimals: 2 },
      tds: { min: 0, max: 500, decimals: 0 }
    };
    app.drawLineChart(container, state.dashboardChart.labels, values, {
      ...(ranges[state.activeMetric] || ranges.tds),
      autoScale: true,
      unit: units[state.activeMetric],
      title: state.activeMetric
    });
  };

  window.setChartMetric = function (metric, button) {
    state.activeMetric = metric;
    document.querySelectorAll('.chart-param-tabs .chart-tab-btn').forEach(item => {
      if (item.closest('#history-metric-tabs') || item.closest('#history-range-tabs')) return;
      item.classList.remove('active');
    });
    if (button) button.classList.add('active');
    window.renderDashboardChart();
  };

  let isFetchingDashboard = false;
  window.fetchDashboardData = async function () {
    if (isFetchingDashboard) return;
    isFetchingDashboard = true;

    try {
      const result = await app.apiGet('lastest.php');
      if (result.db_connected !== true) {
        throw new Error('Database belum terhubung. Periksa api/config.php dan database lovra.');
      }
      const data = result.data || {};

      const prevReadingAt = state.connection.latestReadingAt;
      const newReadingAt = data.recorded_at || null;
      const hasNewDatabaseRow = Boolean(prevReadingAt && newReadingAt && newReadingAt !== prevReadingAt);

      state.metrics.suhu = data.suhu !== null && data.suhu !== undefined ? Number(data.suhu) : null;
      state.metrics.ph = data.ph !== null && data.ph !== undefined ? Number(data.ph) : null;
      state.metrics.tds = data.tds !== null && data.tds !== undefined ? Number(data.tds) : null;
      state.metricStatus = result.metric_status || {};
      state.thresholds = Object.assign(state.thresholds, result.thresholds || {});
      state.alerts = Array.isArray(result.alerts) ? result.alerts : [];
      state.lastUpdatedSeconds = 0;

      state.connection.online = result.online === true;
      state.connection.dbConnected = true;
      state.connection.latestReadingAt = newReadingAt;
      state.connection.latestReadingEpoch = (result.data_epoch !== null && result.data_epoch !== undefined)
        ? Number(result.data_epoch)
        : null;
      state.connection.serverOffsetMs = Number.isFinite(Number(result.server_epoch))
        ? (Number(result.server_epoch) * 1000) - Date.now()
        : 0;
      state.connection.lastFetchError = null;

      window.renderConnectionStatus();
      window.renderMetrics();
      if (typeof window.updateAlertBadge === 'function') {
        window.updateAlertBadge();
      }
      if (state.alerts.length) window.goToAlertPage(Math.min(state.alertPage, state.alerts.length));
      else window.renderCurrentAlert();

      if (hasNewDatabaseRow) {
        const badge = $('online-badge');
        if (badge) {
          badge.classList.remove('pulse-update');
          void badge.offsetWidth;
          badge.classList.add('pulse-update');
        }
        window.loadDashboardChart();
      }

    } catch (error) {
      state.connection.lastFetchError = error.message || 'Gagal menghubungi API.';
      window.renderConnectionStatus();
      console.error('fetchDashboardData:', error);
    } finally {
      isFetchingDashboard = false;
    }
  };

  window.loadDashboardChart = async function () {
    try {
      const result = await app.apiGet('history.php', {
        range: '24h',
        sensor_id: 'all'
      });
      const data = result.data || {};
      state.dashboardChart.labels = data.labels || [];
      state.dashboardChart.series = data.series || { suhu: [], ph: [], tds: [] };
      window.renderDashboardChart();
    } catch (error) {
      console.error('loadDashboardChart:', error);
      const container = $('chart-container');
      if (container) container.innerHTML = '<div class="chart-empty">Grafik belum tersedia. Periksa API riwayat.</div>';
    }
  };
})();


