/*
 | Presensi pegawai dengan QR.
 | Paket `qrcode` & `qr-scanner` dimuat dinamis (code-splitting Vite) sehingga hanya diunduh
 | di halaman yang memakainya: layar kios, halaman pindai, cetak kartu.
 */

let loadQrCode = () => import('qrcode').then((m) => m.default ?? m)
let loadScanner = () => import('qr-scanner').then((m) => m.default)

/** Render QR ke <img> / <canvas>: <img data-qr="teks" data-qr-size="240"> */
export async function renderQr(el) {
    let text = el.dataset.qr
    if (!text) return
    let QRCode = await loadQrCode()
    let size = parseInt(el.dataset.qrSize || '240', 10)
    let options = { width: size, margin: 1, errorCorrectionLevel: 'M', color: { dark: '#3b2210', light: '#ffffff' } }

    if (el instanceof HTMLCanvasElement) {
        await QRCode.toCanvas(el, text, options)
    } else {
        el.src = await QRCode.toDataURL(text, options)
    }
}

window.renderQr = renderQr

// Halaman cetak (tanpa Alpine): render semua elemen ber-atribut data-qr
document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('[data-qr][data-qr-auto]').forEach((el) => renderQr(el))
})

function cameraError(e) {
    let text = String(e?.name || e)
    if (!window.isSecureContext) return 'Kamera hanya bisa dipakai lewat alamat HTTPS.'
    if (text.includes('NotAllowed') || text.includes('Permission')) return 'Izin kamera ditolak. Buka pengaturan situs di browser, izinkan Kamera, lalu coba lagi.'
    if (text.includes('NotFound') || text.includes('Camera not found')) return 'Kamera tidak ditemukan di perangkat ini.'
    return 'Kamera tidak dapat dibuka. Tutup aplikasi lain yang memakai kamera, lalu coba lagi.'
}

document.addEventListener('alpine:init', () => {
    /**
     * Pemindai QR kamera. Hasil dikirim sebagai event `qr-detected` (detail = isi QR).
     * <div x-data="qrScanner({ camera: 'environment' })" x-on:qr-detected="..."><video x-ref="video"></video></div>
     */
    window.Alpine.data('qrScanner', (options = {}) => ({
        active: false,
        error: null,
        scanner: null,

        async start() {
            this.error = null
            if (!window.isSecureContext) {
                this.error = cameraError()
                return
            }
            try {
                let QrScanner = await loadScanner()
                this.active = true
                await this.$nextTick()
                this.scanner ??= new QrScanner(this.$refs.video, (result) => this.$dispatch('qr-detected', result.data), {
                    preferredCamera: options.camera ?? 'environment',
                    highlightScanRegion: true,
                    highlightCodeOutline: true,
                    returnDetailedScanResult: true,
                    maxScansPerSecond: 5,
                })
                await this.scanner.start()
            } catch (e) {
                this.active = false
                this.error = cameraError(e)
            }
        },

        stop() {
            this.scanner?.stop()
            this.active = false
        },

        destroy() {
            this.scanner?.destroy()
            this.scanner = null
        },
    }))

    /** Layar kios: QR dinamis, jam server, konfirmasi presensi, dan mode pindai kartu. */
    window.Alpine.data('kioskScreen', () => ({
        mode: 'qr',
        online: true,
        loading: false,
        now: new Date(),
        offset: 0,
        expiresAt: 0,
        remaining: 0,
        ttl: 30,
        flash: null,
        flashTimer: null,
        card: null,
        reason: '',
        lastCard: { payload: null, at: 0 },

        init() {
            this.timer = setInterval(() => this.tick(), 1000)
            document.addEventListener('visibilitychange', () => {
                if (!document.hidden) this.refresh()
            })
            window.addEventListener('online', () => this.refresh())
            window.addEventListener('offline', () => (this.online = false))
            window.addEventListener('kiosk-offline', () => (this.online = false))
            this.refresh()
        },

        destroy() {
            clearInterval(this.timer)
        },

        tick() {
            this.now = new Date(Date.now() + this.offset)
            this.remaining = Math.max(0, Math.ceil((this.expiresAt - Date.now()) / 1000))
            if (Date.now() >= this.expiresAt && !this.loading) this.refresh()
        },

        async refresh() {
            if (this.loading) return
            this.loading = true
            try {
                let data = await this.$wire.token()
                if (!data?.url) throw new Error('Token kosong')
                this.offset = data.server_time - Date.now()
                this.ttl = data.ttl
                this.expiresAt = Date.now() + data.expires_in * 1000
                let QRCode = await loadQrCode()
                await QRCode.toCanvas(this.$refs.qr, data.url, { width: 640, margin: 1, errorCorrectionLevel: 'M', color: { dark: '#3b2210', light: '#ffffff' } })
                this.online = true
            } catch (e) {
                this.online = false
                this.expiresAt = Date.now() + 5000 // coba lagi 5 detik lagi
            } finally {
                this.loading = false
            }
        },

        showFlash(detail) {
            clearTimeout(this.flashTimer)
            this.flash = detail
            this.flashTimer = setTimeout(() => (this.flash = null), 3500)
        },

        async handleCard(payload) {
            let duplicate = payload === this.lastCard.payload && Date.now() - this.lastCard.at < 10000
            if (this.card || duplicate) return
            this.lastCard = { payload, at: Date.now() }
            this.card = { payload, result: null }
            this.reason = ''
            await this.submitCard(false)
        },

        async submitCard(confirm) {
            if (!this.card) return
            let result = await this.$wire.scanCard(this.card.payload, confirm, this.reason || null)
            if (!result) {
                this.card = null
                this.online = false
                return
            }
            this.card.result = result
            if (result.tone !== 'confirm' && result.code !== 'reason_required') {
                setTimeout(() => (this.card = null), 4000)
            }
        },

        clock() {
            return this.now.toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit', second: '2-digit', timeZone: 'Asia/Jakarta' }).replaceAll(':', '.')
        },

        date() {
            return this.now.toLocaleDateString('id-ID', { weekday: 'long', day: 'numeric', month: 'long', year: 'numeric', timeZone: 'Asia/Jakarta' })
        },
    }))

    /** Halaman pindai di HP pegawai: minta lokasi (bila geofence aktif) lalu kirim presensi. */
    window.Alpine.data('staffScan', (geofence) => ({
        locating: false,
        locationError: null,
        coords: { lat: null, lng: null, accuracy: null },

        init() {
            if (this.$wire.state === 'ready' && !this.$wire.result) this.send()
        },

        locate() {
            return new Promise((resolve) => {
                if (!navigator.geolocation) {
                    this.locationError = 'Browser ini tidak mendukung lokasi.'
                    return resolve(false)
                }
                this.locating = true
                navigator.geolocation.getCurrentPosition(
                    (pos) => {
                        this.locating = false
                        this.locationError = null
                        this.coords = { lat: pos.coords.latitude, lng: pos.coords.longitude, accuracy: pos.coords.accuracy }
                        resolve(true)
                    },
                    (err) => {
                        this.locating = false
                        this.locationError = err.code === 1 ? 'denied' : 'Lokasi belum didapat. Pastikan GPS aktif lalu coba lagi.'
                        resolve(false)
                    },
                    { enableHighAccuracy: true, timeout: 15000, maximumAge: 0 },
                )
            })
        },

        async send(confirmEarly = false) {
            if (geofence !== 'off' && this.coords.lat === null) {
                let ok = await this.locate()
                // Mode "catat saja": tetap kirim walau lokasi tidak didapat
                if (!ok && geofence === 'reject') return
            }
            await this.$wire.submit(this.coords.lat, this.coords.lng, this.coords.accuracy, confirmEarly)
        },

        onDetected(data) {
            try {
                let url = new URL(data)
                if (url.origin === window.location.origin && url.pathname.endsWith('/presensi/scan')) {
                    window.location.href = url.href
                    return true
                }
            } catch (e) {}
            this.locationError = null
            window.dispatchEvent(new CustomEvent('toast', { detail: { message: 'QR ini bukan QR presensi sekolah.', type: 'error' } }))
            return false
        },
    }))
})
