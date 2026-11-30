# Sistem Informasi Manajemen SPS Nurul Salam

Website sekolah, PPDB online, back office, dan portal orang tua untuk SPS Nurul Salam Sidodadi (NPSN 69878787).

**Teknologi:** Laravel 13 · Livewire 4 · Tailwind CSS 4 · Chart.js · MySQL

## Mulai cepat

```bash
composer create-project laravel/laravel sps-nurul-salam && cd sps-nurul-salam
composer require livewire/livewire:^4.0
npm install && npm install chart.js @fontsource-variable/plus-jakarta-sans @fontsource-variable/fredoka
# salin isi paket ini ke folder proyek (timpa), atur .env ke MySQL & APP_LOCALE=id
php artisan migrate --seed && php artisan storage:link
composer run dev
```

Buka http://localhost:8000 — akun demo: `admin|kepsek|guru|tu|bendahara|wali@sps.test`, kata sandi `password`.

Panduan lengkap (instalasi, struktur, alur, menambah fitur, deploy, roadmap): **[PANDUAN.md](PANDUAN.md)**.
