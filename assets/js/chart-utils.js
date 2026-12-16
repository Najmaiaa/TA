/* =========================================================
   LOVRA - PEMBANTU GRAFIK
   Fungsi gambar grafik dipakai Dashboard dan Riwayat.
   ========================================================= */
(function () {
  const app = window.LOVRA;

  app.drawLineChart = function (container, labels, values, options = {}) {
    if (!container) return;

    const validValues = (values || []).filter(value =>
      value !== null && value !== undefined && Number.isFinite(Number(value))
    ).map(Number);

    if (!validValues.length) {
      container.innerHTML = '<div class="chart-empty">Belum ada data sensor pada periode ini.</div>';
      return;
    }

    const width = 760;
    const height = options.height || 250;
    const pad = { left: 52, right: 22, top: 18, bottom: 38 };
    const chartWidth = width - pad.left - pad.right;
    const chartHeight = height - pad.top - pad.bottom;

    let min = options.min;
    let max = options.max;
    if (!Number.isFinite(min)) min = Math.min(...validValues);
    if (!Number.isFinite(max)) max = Math.max(...validValues);
    if (min === max) { min -= 1; max += 1; }
    if (options.autoScale) {
      const gap = (max - min) * 0.12 || 1;
      min -= gap;
      max += gap;
    }

    const count = values.length;
    const x = index => pad.left + (count <= 1 ? chartWidth / 2 : index / (count - 1) * chartWidth);
    const y = value => pad.top + (1 - (Number(value) - min) / (max - min)) * chartHeight;

    const ticks = 4;
    let grid = '';
    for (let i = 0; i <= ticks; i++) {
      const value = max - (max - min) * i / ticks;
      const yy = pad.top + chartHeight * i / ticks;
      grid += `<line x1="${pad.left}" y1="${yy}" x2="${width - pad.right}" y2="${yy}" stroke="#e9eef6" stroke-dasharray="4 4"/>`;
      grid += `<text x="${pad.left - 9}" y="${yy + 4}" text-anchor="end" fill="#94a3b8" font-size="11">${value.toFixed(options.decimals ?? 1)}</text>`;
    }

    let path = '';
    const dots = [];
    values.forEach((value, index) => {
      if (value === null || value === undefined || !Number.isFinite(Number(value))) return;
      const px = x(index);
      const py = y(value);
      path += (path ? ' L ' : 'M ') + px + ' ' + py;
      dots.push(`<circle cx="${px}" cy="${py}" r="3.8" fill="#2563eb" stroke="#fff" stroke-width="2"><title>${labels[index] ?? ''}: ${value} ${options.unit || ''}</title></circle>`);
    });

    if (!path) {
      container.innerHTML = '<div class="chart-empty">Belum ada titik data yang dapat digambar.</div>';
      return;
    }

    let xLabels = '';
    const step = Math.max(1, Math.ceil(labels.length / 8));
    labels.forEach((label, index) => {
      if (index % step !== 0 && index !== labels.length - 1) return;
      xLabels += `<text x="${x(index)}" y="${height - 9}" text-anchor="middle" fill="#94a3b8" font-size="10">${String(label)}</text>`;
    });

    container.innerHTML = `
      <svg class="chart-svg" viewBox="0 0 ${width} ${height}" role="img" aria-label="Grafik ${options.title || 'sensor'}">
        <defs>
          <linearGradient id="lovraChartFill" x1="0" y1="0" x2="0" y2="1">
            <stop offset="0%" stop-color="#2563eb" stop-opacity=".22"/>
            <stop offset="100%" stop-color="#2563eb" stop-opacity="0"/>
          </linearGradient>
        </defs>
        ${grid}
        <path d="${path} L ${x(values.length - 1)} ${pad.top + chartHeight} L ${x(0)} ${pad.top + chartHeight} Z" fill="url(#lovraChartFill)"/>
        <path d="${path}" fill="none" stroke="#2563eb" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"/>
        ${dots.join('')}
        ${xLabels}
      </svg>`;
  };
})();
