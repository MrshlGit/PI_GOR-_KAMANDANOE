const formatRupiah = value => `Rp ${Math.round(value).toLocaleString('id-ID')}`;
const escapeText = value => String(value).replace(/[&<>"']/g, character => ({
  '&': '&amp;',
  '<': '&lt;',
  '>': '&gt;',
  '"': '&quot;',
  "'": '&#039;'
}[character]));

// Grafik garis: penjualan per lapangan, makanan, dan alat pada periode yang dipilih.
const chartElement = document.querySelector('#finance-chart');
if (chartElement) {
  const chart = JSON.parse(chartElement.dataset.chart);

  if (!chart.periods.length || !chart.series.length) {
    chartElement.innerHTML = '<p class="finance-chart-empty">Data penjualan belum tersedia.</p>';
  } else {
    const allValues = chart.periods.flatMap(period => period.values);
    const maximum = Math.max(0, ...allValues);
    const tickStep = Math.max(50000, Math.ceil(maximum / 3 / 50000) * 50000);
    const maximumValue = tickStep * 3;
    const chartWidth = Math.max(700, chartElement.clientWidth, chart.periods.length * 100 + 100);
    const chartHeight = 300;
    const plot = {
      left: 104,
      right: chartWidth - 20,
      top: 16,
      bottom: chartHeight - 42
    };
    const plotHeight = plot.bottom - plot.top;
    const xPosition = index => chart.periods.length === 1
      ? (plot.left + plot.right) / 2
      : plot.left + index / (chart.periods.length - 1) * (plot.right - plot.left);
    const yPosition = value => plot.bottom - (value / maximumValue) * plotHeight;

    const legend = chart.series.map(series => `
      <span class="finance-chart-legend-item">
        <i class="finance-chart-swatch" style="background:${escapeText(series.warna)}"></i>
        ${escapeText(series.nama)}
      </span>
    `).join('');

    const grid = Array.from({ length: 4 }, (_, index) => {
      const value = tickStep * (3 - index);
      const y = yPosition(value);
      return `
        <line class="finance-chart-grid-line" x1="${plot.left}" y1="${y}" x2="${plot.right}" y2="${y}"></line>
        <text class="finance-chart-y-label" x="${plot.left - 10}" y="${y + 4}" text-anchor="end">${formatRupiah(value)}</text>
      `;
    }).join('');
    const periodLabels = chart.periods.map((period, index) => `
      <text class="finance-chart-x-label" x="${xPosition(index)}" y="${chartHeight - 12}" text-anchor="middle">
        ${escapeText(period.label)}
      </text>
    `).join('');
    const lines = chart.series.map((series, seriesIndex) => {
      const points = chart.periods.map((period, periodIndex) => ({
        x: xPosition(periodIndex),
        y: yPosition(period.values[seriesIndex] || 0),
        value: period.values[seriesIndex] || 0,
        label: period.label
      }));
      const polyline = points.map(point => `${point.x},${point.y}`).join(' ');
      const circles = points.map(point => `
        <circle class="finance-chart-point" cx="${point.x}" cy="${point.y}" r="4" fill="${escapeText(series.warna)}">
          <title>${escapeText(series.nama)} · ${escapeText(point.label)}: ${formatRupiah(point.value)}</title>
        </circle>
      `).join('');

      return `
        <polyline class="finance-chart-line" points="${polyline}" stroke="${escapeText(series.warna)}"></polyline>
        ${circles}
      `;
    }).join('');

    chartElement.innerHTML = `
      <div class="finance-chart-legend">${legend}</div>
      <div class="finance-chart-scroll">
        <svg
          class="finance-line-chart"
          viewBox="0 0 ${chartWidth} ${chartHeight}"
          style="min-width:${chartWidth}px"
          role="img"
          aria-label="Grafik penjualan berdasarkan lapangan, makanan, dan alat"
        >
          ${grid}
          ${periodLabels}
          ${lines}
        </svg>
      </div>
    `;
  }
}

// Donut: komposisi pendapatan berdasarkan kategori penjualan.
const donutElement = document.querySelector('#finance-donut');
if (donutElement) {
  const categories = JSON.parse(donutElement.dataset.chart);
  const donut = donutElement.querySelector('.finance-donut');
  const legend = donutElement.querySelector('.finance-donut-legend');
  const total = categories.reduce((sum, category) => sum + Number(category.jumlah), 0);

  if (total > 0) {
    let start = 0;
    const slices = categories.map(category => {
      const end = start + Number(category.jumlah) / total * 100;
      const slice = `${category.warna} ${start}% ${end}%`;
      start = end;
      return slice;
    });
    donut.style.background = `conic-gradient(from -90deg, ${slices.join(', ')})`;
  } else {
    donut.setAttribute('aria-label', 'Belum ada data penjualan terbayar');
  }

  donut.style.setProperty('--finance-total', `"${total > 0 ? '100%' : '0%'}"`);
  legend.innerHTML = categories.map(category => {
    const amount = Number(category.jumlah);
    const percentage = total > 0 ? Math.round(amount / total * 100) : 0;
    return `
      <li>
        <i class="finance-chart-swatch" style="background:${category.warna}"></i>
        <span>${escapeText(category.label)}<small>${formatRupiah(amount)} · ${percentage}%</small></span>
      </li>
    `;
  }).join('');
}
