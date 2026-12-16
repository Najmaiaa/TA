/* =========================================================
   LOVRA - ALERT / NOTIFIKASI
   ========================================================= */
(function () {
  const app = window.LOVRA;
  const state = app.state;
  const $ = id => document.getElementById(id);

  function escapeHtml(value) {
    return String(value ?? '').replace(/[&<>"']/g, char => ({
      '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'
    }[char]));
  }

  function renderPagination() {
    const container = document.querySelector('.pagination-container');
    if (!container) return;

    const total = Math.max(1, state.alerts.length);
    const current = Math.max(1, Math.min(state.alertPage, total));
    const maxButtons = 5;
    let start = Math.max(1, current - Math.floor(maxButtons / 2));
    let end = Math.min(total, start + maxButtons - 1);
    if (end - start + 1 < maxButtons) {
      start = Math.max(1, end - maxButtons + 1);
    }

    let html = `<button class="page-link-btn" id="btn-prev" onclick="prevAlertPage()" ${current <= 1 ? 'disabled' : ''}>&lt; Previous</button>`;
    for (let p = start; p <= end; p++) {
      html += `<button class="page-number-btn ${p === current ? 'active' : ''}" data-page="${p}" onclick="goToAlertPage(${p})">${p}</button>`;
    }
    html += `<button class="page-link-btn" id="btn-next" onclick="nextAlertPage()" ${current >= total || !state.alerts.length ? 'disabled' : ''}>Next &gt;</button>`;
    container.innerHTML = html;
  }

  window.updateAlertBadge = function () {
    const dot = document.querySelector('.icon-btn .badge-dot');
    if (dot) {
      dot.style.display = state.alerts.length > 0 ? 'block' : 'none';
    }
  };

  window.renderCurrentAlert = function () {
    const title = $('alert-main-text');
    const detail = $('alert-time-text');
    window.updateAlertBadge();

    if (!state.alerts.length) {
      if (title) title.textContent = 'Tidak ada peringatan aktif.';
      if (detail) detail.textContent = 'Semua parameter sensor berada dalam batas aman.';
      state.alertPage = 1;
      renderPagination();
      return;
    }
    window.goToAlertPage(Math.min(state.alertPage, state.alerts.length));
  };

  window.goToAlertPage = function (pageNumber) {
    if (!state.alerts.length) return window.renderCurrentAlert();
    state.alertPage = Math.max(1, Math.min(pageNumber, state.alerts.length));
    const alertItem = state.alerts[state.alertPage - 1];

    if ($('alert-main-text')) $('alert-main-text').textContent = alertItem.title || alertItem.message || 'Peringatan';
    if ($('alert-time-text')) $('alert-time-text').textContent = alertItem.subtitle || alertItem.message || '';

    renderPagination();
  };

  window.prevAlertPage = function () {
    if (state.alertPage > 1) window.goToAlertPage(state.alertPage - 1);
  };

  window.nextAlertPage = function () {
    if (state.alertPage < state.alerts.length) window.goToAlertPage(state.alertPage + 1);
  };

  window.resolveAlert = async function (alertId) {
    if (!alertId) return;
    try {
      await app.apiPost('alerts.php', { action: 'resolve', alert_id: alertId });
      await window.fetchDashboardData();
      window.showAlertModal();
    } catch (error) {
      alert('Gagal menyelesaikan alert: ' + error.message);
    }
  };

  window.showAlertModal = function () {
    const list = $('modal-alert-list');
    if (!list) return;
    const canManage = typeof app.canManageAlerts === 'function' ? app.canManageAlerts() : false;
    if (!state.alerts.length) {
      list.innerHTML = '<p style="color:#64748b;font-size:13px;">Tidak ada peringatan aktif.</p>';
    } else {
      list.innerHTML = state.alerts.map(item => `
        <div style="padding:12px;background:#f8fafc;border-radius:10px;border-left:4px solid ${(item.alert_type || item.status) === 'high' ? '#ef4444' : '#f59e0b'};display:flex;justify-content:space-between;align-items:flex-start;gap:10px;">
          <div>
            <div style="font-weight:700;color:#1e293b;font-size:14px;">${escapeHtml(item.title || item.message || 'Alert')}</div>
            <div style="font-size:12px;color:#64748b;margin-top:2px;">${escapeHtml(item.subtitle || item.message || '')}</div>
          </div>
          ${canManage && item.id ? `<button onclick="resolveAlert(${Number(item.id)})" style="border:1px solid #cbd5e1;background:#fff;color:#15803d;font-size:11px;font-weight:700;padding:5px 10px;border-radius:8px;cursor:pointer;white-space:nowrap;">Hapus</button>` : ''}
        </div>`).join('');
    }
    if ($('alert-modal')) $('alert-modal').style.display = 'flex';
  };

  window.closeAlertModal = function (event) {
    if (event && event.target && event.target.id === 'alert-modal') {
      window.closeAlertModalDirect();
    }
  };

  window.closeAlertModalDirect = function () {
    if ($('alert-modal')) $('alert-modal').style.display = 'none';
  };
})();
