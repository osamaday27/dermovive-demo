// Livewire 3 ships Alpine.js; this file only adds Chart.js (bundled locally, no CDN = works offline).
import {
    Chart, BarController, LineController, DoughnutController, BarElement, LineElement, PointElement, ArcElement,
    CategoryScale, LinearScale, Tooltip, Legend, Filler,
} from 'chart.js';

Chart.register(BarController, LineController, DoughnutController, BarElement, LineElement, PointElement, ArcElement,
    CategoryScale, LinearScale, Tooltip, Legend, Filler);

Chart.defaults.font.family = "'Inter', 'Readex Pro', sans-serif";
Chart.defaults.color = '#64748B';
Chart.defaults.borderColor = '#E2E8F0';
Chart.defaults.plugins.legend.labels.boxWidth = 10;

window.Chart = Chart;

const palette = ['#2563EB', '#163E3D', '#EE7782', '#0D9488', '#B45309', '#7C3AED', '#64748B', '#15803D', '#B91C1C', '#0EA5E9'];

/**
 * Alpine component used by dashboard / report charts:
 * <canvas x-data="chart(@js($config))"></canvas>
 * config = { type, labels, datasets: [{label, data}], horizontal?, links? }
 */
document.addEventListener('alpine:init', () => {
    window.Alpine.data('chart', (config) => ({
        instance: null,
        init() {
            const datasets = config.datasets.map((d, i) => {
                const color = d.color || palette[i % palette.length];
                const multi = config.type === 'doughnut' || (config.type === 'bar' && config.datasets.length === 1 && config.colorful);
                return {
                    borderWidth: config.type === 'line' ? 2 : 0,
                    tension: 0.3,
                    pointRadius: config.type === 'line' ? 2 : 0,
                    fill: config.type === 'line' && config.datasets.length === 1 ? { target: 'origin', above: color + '14' } : false,
                    ...d,
                    backgroundColor: multi ? palette : color,
                    borderColor: config.type === 'doughnut' ? '#fff' : color,
                    borderRadius: config.type === 'bar' ? 3 : 0,
                    maxBarThickness: 28,
                };
            });
            this.instance = new Chart(this.$el, {
                type: config.type,
                data: { labels: config.labels, datasets },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    indexAxis: config.horizontal ? 'y' : 'x',
                    plugins: {
                        legend: { display: config.datasets.length > 1 || config.type === 'doughnut', position: 'bottom' },
                        tooltip: {
                            callbacks: {
                                label: (ctx) => `${ctx.dataset.label || ctx.label}: ${Number(ctx.raw).toLocaleString('fr-FR')}`,
                            },
                        },
                    },
                    scales: config.type === 'doughnut' ? {} : {
                        x: { grid: { display: !!config.horizontal }, ticks: { maxRotation: 0, autoSkip: true } },
                        y: { grid: { display: !config.horizontal }, beginAtZero: true },
                    },
                    onClick: (evt, elements) => {
                        if (config.link && elements.length) {
                            window.location.href = config.link;
                        }
                    },
                },
            });
        },
        destroy() {
            this.instance?.destroy();
        },
    }));
});
