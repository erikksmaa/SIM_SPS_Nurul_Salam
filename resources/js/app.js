import Chart from 'chart.js/auto';
import './attendance';

window.Chart = Chart;

// Font & warna grafik mengikuti identitas sekolah
Chart.defaults.font.family = "'Plus Jakarta Sans Variable', sans-serif";
Chart.defaults.color = '#64748b';
Chart.defaults.plugins.legend.labels.usePointStyle = true;
Chart.defaults.locale = 'id-ID';

// Angka sumbu ringkas ala Indonesia (3,6 jt · 500 rb) agar label nominal besar tidak terpotong
const compactNumber = new Intl.NumberFormat('id-ID', { notation: 'compact', maximumFractionDigits: 1 });
Chart.defaults.scales.linear.ticks.callback = (value) => compactNumber.format(value);

/*
 | Komponen Alpine untuk grafik:
 | <div x-data="chart(@js($config))"><canvas x-ref="canvas"></canvas></div>
 | Alpine sudah dibawa oleh Livewire — tidak perlu di-install terpisah.
 |
 | Objek Chart sengaja disimpan di luar state reaktif Alpine: bila dibungkus Proxy Alpine,
 | destroy() tidak menghentikan animasi Chart.js sehingga grafik tetap digambar setelah
 | dihancurkan (error "Cannot read properties of null (reading 'save')" saat pindah halaman).
 */
document.addEventListener('alpine:init', () => {
    window.Alpine.data('chart', (config) => {
        let instance = null;

        return {
            init() {
                Chart.getChart(this.$refs.canvas)?.destroy();
                instance = new Chart(this.$refs.canvas, config);
                // Ukur ulang label setelah font web selesai dimuat
                document.fonts?.ready.then(() => instance?.update('none'));
            },
            destroy() {
                instance?.destroy();
                instance = null;
            },
        };
    });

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
