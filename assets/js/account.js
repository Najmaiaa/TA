/* =========================================================
   LOVRA - HALAMAN AKUN, STATUS VALVE & RIWAYAT ALERT
   Mengambil data pengguna login, valve, dan alerts dari api/account.php.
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

  window.renderAccountProfile = function (activeUser) {
    if ($('account-user-name')) $('account-user-name').textContent = activeUser ? activeUser.name : 'Pengguna LOVRA';
    if ($('account-user-meta')) {
      $('account-user-meta').textContent = activeUser
        ? `${activeUser.email} · ${String(activeUser.role || 'viewer').toUpperCase()}`
        : '-';
    }
    if ($('account-role-badge')) {
      const roleLabels = {
        admin: 'Administrator Penuh (Web & App)',
        operator: 'Operator Kolam & Sensor RAS',
        viewer: 'Pemantau Dashboard (Viewer)'
      };
      $('account-role-badge').textContent = activeUser
        ? (roleLabels[activeUser.role] || activeUser.role)
        : 'Akses LOVRA';
    }
  };

  function renderValves(valves) {
    const tbody = $('account-devices-body');
    if (!tbody) return;
    if (!Array.isArray(valves) || !valves.length) {
      tbody.innerHTML = '<tr><td colspan="4">Belum ada data status pada tabel <code>valve</code>.</td></tr>';
      return;
    }

    tbody.innerHTML = valves.map(v => {
      const isActive = v.status === 'OPEN' || v.status === 'ON';
      return `
        <tr>
          <td><strong>#${escapeHtml(v.id)}</strong></td>
          <td>${escapeHtml(v.name || ('Valve #' + v.id))}</td>
          <td><span class="history-status ${isActive ? 'normal' : 'warning'}">${escapeHtml(v.status)}</span></td>
          <td style="font-size:12px;color:#64748b;">${escapeHtml(v.timestamp || '-')}</td>
        </tr>`;
    }).join('');
  }

  function renderRecentAlerts(alerts) {
    const tbody = $('account-notif-body');
    if (!tbody) return;
    if (!Array.isArray(alerts) || !alerts.length) {
      tbody.innerHTML = '<tr><td colspan="4">Belum ada riwayat peringatan pada tabel <code>alerts</code>.</td></tr>';
      return;
    }

    tbody.innerHTML = alerts.map(a => `
      <tr>
        <td style="font-size:12px;color:#64748b;white-space:nowrap;">${escapeHtml(a.created_at || '-')}</td>
        <td><span style="text-transform:uppercase;font-size:11px;font-weight:700;">${escapeHtml(a.parameter)}</span></td>
        <td><span class="history-status warning">${escapeHtml(a.status)}</span></td>
        <td>${escapeHtml(a.message)} (<strong>${escapeHtml(a.value)}</strong>)</td>
      </tr>
    `).join('');
  }

  window.loadAccountData = async function () {
    try {
      const result = await app.apiGet('account.php');
      const data = result.data || {};

      state.account.activeUser = data.active_user || state.currentUser || null;
      state.account.valves = Array.isArray(data.valves) ? data.valves : [];
      state.account.recentAlerts = Array.isArray(data.recent_alerts) ? data.recent_alerts : [];

      window.renderAccountProfile(state.account.activeUser);
      renderValves(state.account.valves);
      renderRecentAlerts(state.account.recentAlerts);
    } catch (error) {
      console.error('loadAccountData:', error);
    }
  };
})();
