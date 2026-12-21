import { Chart, BarController, LineController, BarElement, LineElement, PointElement, CategoryScale, LinearScale, Tooltip, Legend, Filler } from 'chart.js';

Chart.register(BarController, LineController, BarElement, LineElement, PointElement, CategoryScale, LinearScale, Tooltip, Legend, Filler);
Chart.defaults.font.family = "'Plus Jakarta Sans', system-ui, sans-serif";
Chart.defaults.color = '#6b7083';

const PALETTE = ['#2c3450', '#cfa83f', '#1f8f4e', '#b91c1c', '#6b7596'];

/** <canvas data-chart="bar|line" data-labels='[..]' data-series='[{"label":"..","data":[..],"color":".."}]' data-max="5" data-axis="y" data-stacked="1" data-unit=" h"> */
export function draw(canvas) {
  const type = canvas.dataset.chart;
  const labels = JSON.parse(canvas.dataset.labels || '[]');
  const series = JSON.parse(canvas.dataset.series || '[]');
  const max = canvas.dataset.max ? Number(canvas.dataset.max) : undefined;
  const horizontal = canvas.dataset.axis === 'y';
  const stacked = canvas.dataset.stacked === '1';
  const unit = canvas.dataset.unit || '';
  const value = { beginAtZero: true, max, stacked, grid: { color: '#ece5d3' }, ticks: unit ? { precision: 0, callback: (v) => v + unit } : {} };
  const category = { stacked, grid: { display: false } };
  new Chart(canvas, {
    type,
    data: {
      labels,
      datasets: series.map((s, i) => ({
        label: s.label, data: s.data, borderColor: s.color || PALETTE[i % PALETTE.length], backgroundColor: (s.color || PALETTE[i % PALETTE.length]) + (type === 'bar' ? 'dd' : '22'),
        borderWidth: 2, borderRadius: type === 'bar' ? 6 : 0, maxBarThickness: 28, tension: 0.3, pointRadius: 3, spanGaps: true, fill: type === 'line' && series.length === 1,
      })),
    },
    options: {
      responsive: true, maintainAspectRatio: false, animation: false, indexAxis: horizontal ? 'y' : 'x',
      plugins: {
        legend: { display: series.length > 1, position: 'bottom', labels: { boxWidth: 10 } },
        tooltip: unit ? { callbacks: { label: (c) => `${c.dataset.label}: ${c.formattedValue}${unit}` } } : {},
      },
      scales: horizontal ? { x: value, y: category } : { x: category, y: value },
    },
  });
}
