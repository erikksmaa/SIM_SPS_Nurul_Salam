import Chart from 'chart.js/auto';
import './attendance';

window.Chart = Chart;

// Font & warna grafik mengikuti identitas sekolah
Chart.defaults.font.family = "'Plus Jakarta Sans Variable', sans-serif";
Chart.defaults.color = '#64748b';
Chart.defaults.plugins.legend.labels.usePointStyle = true;

/*
 | Komponen Alpine untuk grafik:
 | <div x-data="chart(@js($config))"><canvas x-ref="canvas"></canvas></div>
 | Alpine sudah dibawa oleh Livewire — tidak perlu di-install terpisah.
 */
document.addEventListener('alpine:init', () => {
    window.Alpine.data('chart', (config) => ({
        instance: null,
        init() {
            this.instance = new Chart(this.$refs.canvas, config);
        },
        destroy() {
            this.instance?.destroy();
        },
    }));
});
