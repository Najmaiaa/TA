/* =========================================================
   LOVRA - KONFIGURASI DAN STATE APLIKASI
   Ubah API_BASE jika lokasi folder API berubah.
   ========================================================= */
(function () {
  window.LOVRA = window.LOVRA || {};

  window.LOVRA.API_BASE = 'api/';

  window.LOVRA.state = {
    currentTab: 'dashboard',
    activeMetric: 'tds',
    lastUpdatedSeconds: 0,

    metrics: {
      suhu: null,
      ph: null,
      tds: null
    },

    thresholds: {
      suhuMin: 24,
      suhuMax: 30,
      phMin: 6.5,
      phMax: 8.0,
      tdsMin: 0,
      tdsMax: 1000
    },

    settingsSensors: [],
    metricStatus: {},
    alerts: [],
    alertPage: 1,

    dashboardChart: {
      labels: [],
      series: { suhu: [], ph: [], tds: [] }
    },

    history: {
      range: '7d',
      metric: 'suhu',
      sensorId: 'all',
      labels: [],
      series: { suhu: [], ph: [], tds: [] },
      stats: {},
      logs: [],
      sensors: []
    },

    currentUser: null,

    connection: {
      online: null,
      dbConnected: false,
      latestReadingAt: null,
      latestReadingEpoch: null,
      serverOffsetMs: 0,
      lastFetchError: null
    },

    account: {
      activeUser: null,
      valves: [],
      recentAlerts: []
    }
  };
})();
