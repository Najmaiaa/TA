/* =========================================================
   LOVRA - NAVIGASI HALAMAN
   ========================================================= */
(function () {
  const app = window.LOVRA;
  const state = app.state;

  window.switchTab = function (tabName) {
    if (tabName === 'riwayat' && typeof app.canControlValve === 'function' && !app.canControlValve()) {
      tabName = 'dashboard';
    }
    if (tabName === 'pengaturan' && typeof app.canEditSettings === 'function' && !app.canEditSettings()) {
      tabName = 'dashboard';
    }

    state.currentTab = tabName;

    document.querySelectorAll('.nav-item, .mobile-nav-item').forEach(item => {
      item.classList.toggle('active', item.dataset.tab === tabName);
    });

    document.querySelectorAll('.view-container').forEach(view => {
      view.classList.toggle('active-view', view.id === 'view-' + tabName);
    });

    const headings = {
      dashboard: 'MONITORING LOVRA',
      monitoring: 'MONITORING SENSOR & AKTUATOR',
      riwayat: 'RIWAYAT SENSOR',
      pengaturan: 'PENGATURAN AMBANG',
      akun: 'PROFIL PENGGUNA & PERANGKAT'
    };
    const heading = document.getElementById('page-heading');
    if (heading) heading.textContent = headings[tabName] || 'MONITORING LOVRA';

    if (tabName === 'dashboard') {
      window.fetchDashboardData();
      window.loadDashboardChart();
    } else if (tabName === 'monitoring') {
      window.loadMonitoringRackDetails();
    } else if (tabName === 'riwayat') {
      window.loadHistoryData();
    } else if (tabName === 'pengaturan') {
      window.loadSettings();
    } else if (tabName === 'akun') {
      if (typeof window.loadAccountData === 'function') {
        window.loadAccountData();
      }
    }
  };
})();
