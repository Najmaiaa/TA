/* =========================================================
   LOVRA - PEMULAI APLIKASI
   Tempat pengaturan awal, pengecekan login, dan sinkronisasi realtime database.
   ========================================================= */
(function () {
  const app = window.LOVRA;
  const state = app.state;

  async function startApp() {
    // Pastikan pengguna sudah login sebelum membuka dashboard.
    try {
      const user = await app.checkSession();
      if (!user) {
        window.location.replace('login.php');
        return;
      }

      const layout = document.getElementById('app-layout');
      if (layout) layout.style.visibility = 'visible';

      if (typeof app.applyRolePermissions === 'function') {
        app.applyRolePermissions();
      }

      const avatarBtn = document.getElementById('header-user-avatar');
      if (avatarBtn) {
        avatarBtn.title = user.name + ' (' + String(user.role || '').toUpperCase() + ')';
      }
      if (typeof window.renderAccountProfile === 'function') {
        window.renderAccountProfile(user);
      }
    } catch (error) {
      console.error('Pemeriksaan sesi gagal:', error);
      window.location.replace('login.php');
      return;
    }

    // Daftarkan service worker untuk mode PWA.
    if ('serviceWorker' in navigator) {
      navigator.serviceWorker.register('./sw.js').catch(error => {
        console.info('Service worker tidak diaktifkan:', error.message);
      });
    }

    window.renderConnectionStatus();
    window.renderMetrics();
    window.renderDashboardChart();
    window.renderCurrentAlert();

    // Ambil data awal.
    window.fetchDashboardData();
    window.loadDashboardChart();

    // Sinkronisasi realtime data masuk dari database setiap 2 detik.
    setInterval(window.fetchDashboardData, 2000);

    // Update grafik 24 jam berkala setiap 15 detik (juga otomatis terpicu saat ada data baru).
    setInterval(window.loadDashboardChart, 15000);

    // Update halaman Monitoring setiap 5 detik ketika sedang dibuka.
    setInterval(() => {
      if (state.currentTab === 'monitoring') {
        window.loadMonitoringRackDetails();
      }
    }, 5000);

    // Hitung ulang waktu relatif dari timestamp database asli setiap 1 detik.
    setInterval(window.renderConnectionStatus, 1000);

    // Langsung sinkronkan ulang ketika tab browser kembali aktif.
    document.addEventListener('visibilitychange', () => {
      if (!document.hidden) {
        window.fetchDashboardData();
      }
    });

    window.addEventListener('resize', () => {
      if (state.currentTab === 'dashboard') window.renderDashboardChart();
      if (state.currentTab === 'riwayat') window.renderHistoryChart();
    });
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', startApp);
  } else {
    startApp();
  }
})();
