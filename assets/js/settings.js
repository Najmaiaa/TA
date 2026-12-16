/* =========================================================
   LOVRA - PENGATURAN BATAS PARAMETER
   Mendukung pengaturan global & per parameter (tabel parameter_settings).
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

  function renderSensorSettingsTable(parameters) {
    const tbody = $('sensor-settings-body');
    if (!tbody) return;

    if (!Array.isArray(parameters) || !parameters.length) {
      tbody.innerHTML = '<tr><td colspan="6">Belum ada parameter terdaftar di tabel <code>parameter_settings</code>.</td></tr>';
      return;
    }

    tbody.innerHTML = parameters.map(p => {
      const key = String(p.parameter || '');
      return `
        <tr>
          <td><strong>${escapeHtml(p.label || key)}</strong><br><small style="color:#64748b;">${escapeHtml(key)}</small></td>
          <td>${escapeHtml(p.unit || '-')}</td>
          <td>
            <input type="number" step="0.01" id="param-min-${escapeHtml(key)}" class="form-input" style="padding:6px 10px;width:110px;" value="${p.min_value !== null ? p.min_value : ''}">
          </td>
          <td>
            <input type="number" step="0.01" id="param-max-${escapeHtml(key)}" class="form-input" style="padding:6px 10px;width:110px;" value="${p.max_value !== null ? p.max_value : ''}">
          </td>
          <td style="font-size:12px;color:#64748b;">${escapeHtml(p.updated_at || '-')}</td>
          <td>
            <button type="button" class="btn-primary" style="margin:0;padding:6px 14px;font-size:12px;" onclick="saveSensorSetting('${escapeHtml(key)}')">Simpan</button>
          </td>
        </tr>
      `;
    }).join('');
  }

  window.loadSettings = async function () {
    try {
      const result = await app.apiGet('setting.php');
      const settings = result.data || {};
      state.thresholds = Object.assign(state.thresholds, settings);
      state.settingsSensors = Array.isArray(result.parameters)
        ? result.parameters
        : (Array.isArray(result.sensors) ? result.sensors : []);

      if ($('set-suhu-min')) $('set-suhu-min').value = state.thresholds.suhuMin;
      if ($('set-suhu-max')) $('set-suhu-max').value = state.thresholds.suhuMax;
      if ($('set-ph-min')) $('set-ph-min').value = state.thresholds.phMin;
      if ($('set-ph-max')) $('set-ph-max').value = state.thresholds.phMax;
      if ($('set-tds-min')) $('set-tds-min').value = state.thresholds.tdsMin;
      if ($('set-tds-max')) $('set-tds-max').value = state.thresholds.tdsMax;

      renderSensorSettingsTable(state.settingsSensors);
    } catch (error) {
      console.error('loadSettings:', error);
    }
  };

  window.saveSettings = async function (event) {
    event.preventDefault();

    const values = {
      suhuMin: Number($('set-suhu-min').value),
      suhuMax: Number($('set-suhu-max').value),
      phMin: Number($('set-ph-min').value),
      phMax: Number($('set-ph-max').value),
      tdsMin: $('set-tds-min') ? Number($('set-tds-min').value) : state.thresholds.tdsMin,
      tdsMax: Number($('set-tds-max').value)
    };

    if (values.suhuMin >= values.suhuMax ||
        values.phMin >= values.phMax ||
        values.tdsMin >= values.tdsMax ||
        Object.values(values).some(value => !Number.isFinite(value))) {
      alert('Periksa kembali nilai batas minimum dan maksimum.');
      return;
    }

    try {
      const result = await app.apiPost('setting.php', values);
      state.thresholds = Object.assign(state.thresholds, result.data || values);
      const list = Array.isArray(result.parameters) ? result.parameters : result.sensors;
      if (Array.isArray(list)) {
        state.settingsSensors = list;
        renderSensorSettingsTable(state.settingsSensors);
      }
      window.renderMetrics();
      alert('Pengaturan seluruh parameter berhasil disimpan ke database.');
    } catch (error) {
      alert('Pengaturan gagal disimpan: ' + error.message);
    }
  };

  window.saveSensorSetting = async function (parameter) {
    const minEl = $('param-min-' + parameter);
    const maxEl = $('param-max-' + parameter);
    if (!minEl || !maxEl) return;

    const minVal = Number(minEl.value);
    const maxVal = Number(maxEl.value);
    if (!Number.isFinite(minVal) || !Number.isFinite(maxVal) || minVal >= maxVal) {
      alert('Nilai minimum parameter harus lebih kecil dari nilai maksimum.');
      return;
    }

    try {
      const result = await app.apiPost('setting.php', {
        parameter: parameter,
        min_value: minVal,
        max_value: maxVal
      });
      state.thresholds = Object.assign(state.thresholds, result.data || {});
      const list = Array.isArray(result.parameters) ? result.parameters : result.sensors;
      if (Array.isArray(list)) {
        state.settingsSensors = list;
        renderSensorSettingsTable(state.settingsSensors);
      }
      if ($('set-suhu-min')) $('set-suhu-min').value = state.thresholds.suhuMin;
      if ($('set-suhu-max')) $('set-suhu-max').value = state.thresholds.suhuMax;
      if ($('set-ph-min')) $('set-ph-min').value = state.thresholds.phMin;
      if ($('set-ph-max')) $('set-ph-max').value = state.thresholds.phMax;
      if ($('set-tds-min')) $('set-tds-min').value = state.thresholds.tdsMin;
      if ($('set-tds-max')) $('set-tds-max').value = state.thresholds.tdsMax;
      window.renderMetrics();
      alert('Pengaturan parameter berhasil diperbarui.');
    } catch (error) {
      alert('Gagal menyimpan pengaturan parameter: ' + error.message);
    }
  };
})();
