/* =========================================================
   LOVRA - HALAMAN MONITORING DETAIL SENSOR & AKTUATOR
   Mengambil pembacaan terbaru setiap sensor & status aktuator dari monitoring.php.
   ========================================================= */
(function () {
  const app = window.LOVRA;
  const $ = id => document.getElementById(id);

  function escapeHtml(value) {
    return String(value ?? '-').replace(/[&<>"']/g, char => ({
      '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'
    }[char]));
  }

  function formatValue(value, unit, decimals) {
    if (value === null || value === undefined || value === '') return '-';
    const number = Number(value);
    if (!Number.isFinite(number)) return '-';
    return number.toFixed(decimals) + (unit ? ' ' + unit : '');
  }

  function decimalsForType(type) {
    if (type === 'ph') return 2;
    if (type === 'tds') return 0;
    return 1;
  }

  window.toggleActuatorStatus = async function (actuatorId, nextStatus) {
    try {
      await app.apiPost('control.php', { id: actuatorId, status: nextStatus });
      window.loadMonitoringRackDetails();
    } catch (error) {
      alert('Gagal mengubah status aktuator: ' + error.message);
    }
  };

  function renderActuators(actuators) {
    const grid = $('monitoring-actuator-grid');
    if (!grid) return;

    if (!Array.isArray(actuators) || !actuators.length) {
      grid.innerHTML = '<div class="monitoring-empty">Belum ada aktuator terdaftar pada tabel <code>actuators</code>.</div>';
      return;
    }

    const canControl = typeof app.canControlValve === 'function' ? app.canControlValve() : false;

    grid.innerHTML = actuators.map(act => {
      const isOpenOrOn = act.status === 'OPEN' || act.status === 'ON';
      const isError = act.status === 'ERROR';
      const badgeColor = isError ? '#b91c1c' : (isOpenOrOn ? '#15803d' : '#475569');
      const badgeBg = isError ? '#fee2e2' : (isOpenOrOn ? '#dcfce7' : '#f1f5f9');
      const nextStatus = act.actuator_type === 'valve'
        ? (act.status === 'OPEN' ? 'CLOSED' : 'OPEN')
        : (act.status === 'ON' ? 'OFF' : 'ON');
      const btnLabel = act.actuator_type === 'valve'
        ? (act.status === 'OPEN' ? 'Tutup Valve' : 'Buka Valve')
        : (act.status === 'ON' ? 'Matikan' : 'Nyalakan');

      return `
        <div class="monitoring-rack-card">
          <div class="monitoring-rack-head">
            <div>
              <h4>${escapeHtml(act.actuator_name)}</h4>
              <div style="font-size:11px;color:#64748b;font-weight:600;margin-top:2px;">
                ${escapeHtml(act.actuator_code)} · ${escapeHtml(act.actuator_type)} (${escapeHtml(act.control_mode)})
              </div>
            </div>
            <span style="background:${badgeBg};color:${badgeColor};">${escapeHtml(act.status)}</span>
          </div>
          <div style="display:flex;justify-content:space-between;align-items:center;gap:10px;margin-top:10px;">
            <small style="color:#94a3b8;font-size:11px;">Update: ${escapeHtml(act.updated_at || '-')}</small>
            ${canControl
              ? `<button type="button" class="btn-primary" style="margin:0;padding:6px 12px;font-size:12px;" onclick="toggleActuatorStatus(${Number(act.id)}, '${escapeHtml(nextStatus)}')">${escapeHtml(btnLabel)}</button>`
              : `<span style="font-size:11px;font-weight:600;color:#64748b;background:#f1f5f9;padding:4px 10px;border-radius:8px;">Lihat Saja</span>`
            }
          </div>
        </div>`;
    }).join('');
  }

  window.loadMonitoringRackDetails = async function () {
    const container = $('monitoring-rack-grid');
    const statusText = $('monitoring-api-status');
    const statusDot = $('monitoring-api-dot');
    const updateText = $('monitoring-last-update');
    if (!container) return;

    if (statusText) statusText.textContent = 'Mengambil data dari database...';
    if (statusDot) statusDot.style.background = '#f59e0b';

    try {
      const result = await app.apiGet('monitoring.php');
      const data = result.data || {};
      const sensors = Array.isArray(data.sensors) ? data.sensors : [];
      const actuators = Array.isArray(data.actuators) ? data.actuators : [];

      if (data.db_connected !== true) throw new Error('Database belum terhubung.');

      renderActuators(actuators);

      if (!sensors.length) {
        container.innerHTML = '<div class="monitoring-empty">Belum ada sensor terdaftar pada tabel <code>sensors</code>.</div>';
        if (statusText) statusText.textContent = 'Database terhubung · belum ada data sensor';
        if (statusDot) statusDot.style.background = '#f59e0b';
        if (updateText) updateText.textContent = 'Belum ada sensor untuk ditampilkan.';
        return;
      }

      container.innerHTML = sensors.map(item => {
        const status = item.status || 'Belum ada data';
        const isWarning = status === 'Peringatan';
        const isError = status === 'Error';
        const isNormal = status === 'Normal';
        const statusColor = isError ? '#b91c1c' : (isWarning ? '#b45309' : (isNormal ? '#15803d' : '#64748b'));
        const statusBg = isError ? '#fee2e2' : (isWarning ? '#fef3c7' : (isNormal ? '#dcfce7' : '#f1f5f9'));

        const decimals = decimalsForType(item.sensor_type);
        const valueText = formatValue(item.value, item.unit, decimals);
        const thresholdText = (item.min_value !== null && item.max_value !== null)
          ? `${item.min_value} – ${item.max_value} ${item.unit || ''}`
          : 'Belum diatur';

        const devOnline = item.device_status === 'online';
        const devLabel = item.device_code
          ? `${item.device_code} (${devOnline ? 'Online' : 'Offline'})`
          : '-';

        const lastUpdate = item.recorded_at
          ? new Date(String(item.recorded_at).replace(' ', 'T')).toLocaleString('id-ID')
          : 'Belum ada pembacaan';

        return `
          <div class="monitoring-rack-card">
            <div class="monitoring-rack-head">
              <div>
                <h4>${escapeHtml(item.sensor_name)}</h4>
                <div style="font-size:11px;color:#64748b;font-weight:600;margin-top:2px;">
                  ${escapeHtml(item.sensor_code)} · ${escapeHtml(String(item.sensor_type).toUpperCase())} (${escapeHtml(item.sensor_status)})
                </div>
              </div>
              <span style="background:${statusBg};color:${statusColor};">${escapeHtml(status)}</span>
            </div>
            <div style="background:#fff;padding:14px;border-radius:10px;border:1px solid #edf2f7;display:flex;justify-content:space-between;align-items:baseline;">
              <small style="color:#94a3b8;font-size:12px;">Nilai Terbaru</small>
              <strong style="color:#2563eb;font-size:20px;">${escapeHtml(valueText)}</strong>
            </div>
            <div class="monitoring-humidity">Ambang Aman: ${escapeHtml(thresholdText)} · Perangkat: ${escapeHtml(devLabel)}</div>
            <div class="monitoring-last-seen">Pembacaan terakhir: ${escapeHtml(lastUpdate)}</div>
          </div>`;
      }).join('');

      if (statusText) statusText.textContent = 'Database terhubung · ' + sensors.length + ' sensor ditemukan';
      if (statusDot) statusDot.style.background = '#16a34a';
      if (updateText) updateText.textContent = 'Terakhir diperbarui: ' + new Date().toLocaleString('id-ID');

    } catch (error) {
      container.innerHTML = `<div class="monitoring-error"><strong>Data monitoring belum dapat ditampilkan.</strong><br>${escapeHtml(error.message)}<br>Periksa api/monitoring.php dan koneksi database.</div>`;
      if (statusText) statusText.textContent = 'Gagal mengambil data';
      if (statusDot) statusDot.style.background = '#ef4444';
      if (updateText) updateText.textContent = 'Periksa koneksi API LOVRA.';
      console.error('loadMonitoringRackDetails:', error);
    }
  };
})();
