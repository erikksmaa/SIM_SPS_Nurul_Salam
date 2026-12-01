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

    /*
     | Penampil foto website publik (<x-site.lightbox />).
     | Dibuka lewat event: $dispatch('lightbox', { items: [{ src, title, caption }], index })
     */
    window.Alpine.data('siteLightbox', () => ({
        open: false,
        items: [],
        index: 0,
        startX: null,
        get current() {
            return this.items[this.index] ?? {};
        },
        show({ items = [], index = 0 } = {}) {
            if (! items.length) return;
            this.items = items;
            this.index = Math.min(Math.max(index, 0), items.length - 1);
            this.open = true;
            this.$nextTick(() => this.$refs.close?.focus());
        },
        close() {
            this.open = false;
        },
        next() {
            this.index = (this.index + 1) % this.items.length;
        },
        prev() {
            this.index = (this.index - 1 + this.items.length) % this.items.length;
        },
        touchStart(event) {
            this.startX = event.changedTouches[0].clientX;
        },
        touchEnd(event) {
            if (this.startX === null) return;
            const distance = event.changedTouches[0].clientX - this.startX;
            if (Math.abs(distance) > 40) {
                distance < 0 ? this.next() : this.prev();
            }
            this.startX = null;
        },
    }));
});
