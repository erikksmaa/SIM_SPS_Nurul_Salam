# Panduan Membangun Sistem Informasi SPS Nurul Salam

**Laravel 13 · Livewire 4 · Tailwind CSS 4 · MySQL**

Panduan ini membawa Anda dari folder kosong sampai aplikasi berjalan, lalu sampai online di hosting. Ikuti urutannya. Setiap perintah diketik di **terminal** (Windows: Terminal bawaan Laragon / PowerShell; Mac/Linux: Terminal).

---

## Daftar isi

1. Persiapan perangkat
2. Membuat proyek Laravel
3. Memasang Livewire & paket frontend
4. Menyalin kode aplikasi
5. Mengatur database & file `.env`
6. Migrasi, data awal, dan menjalankan aplikasi
7. Akun demo & skenario uji coba
8. Memahami struktur proyek
9. Alur integrasi antarmodul
10. Cara menambah fitur baru (contoh langkah demi langkah)
11. Deploy ke hosting
12. Cakupan modul: Fase 1, Fase 2 & roadmap
13. Mengatasi masalah umum
14. Cadangan & pemulihan data
15. Presensi pegawai dengan QR

---

## 1. Persiapan perangkat

| Perangkat | Versi minimal | Cek dengan |
|---|---|---|
| PHP | 8.3 (ekstensi: pdo_mysql, mbstring, intl, gd, zip, fileinfo) | `php -v` |
| Composer | 2.x | `composer -V` |
| Node.js | 20 LTS atau lebih baru | `node -v` |
| MySQL / MariaDB | MySQL 8 / MariaDB 10.6 | — |
| Editor | VS Code (disarankan) | — |

**Paling mudah di Windows:** pasang **[Laragon](https://laragon.org)** — sudah berisi PHP, Composer, MySQL, dan Node. Pastikan versi PHP di Laragon minimal 8.3 (menu *PHP → Version*).

Ekstensi VS Code yang membantu: *Laravel Extension Pack*, *Laravel Blade Snippets*, *Tailwind CSS IntelliSense*, *PHP Intelephense*.

> **Kenapa MySQL, bukan SQLite?** Laravel 13 memakai SQLite secara default, tetapi aplikasi ini banyak menyimpan dan mencari data berdasarkan tanggal (presensi, buku penghubung). MySQL menyimpan kolom `DATE` dengan benar sehingga pencarian per tanggal akurat. Hosting di Indonesia juga hampir selalu menyediakan MySQL.

---

## 2. Membuat proyek Laravel

Buka terminal di folder kerja (Laragon: `C:\laragon\www`), lalu:

```bash
composer create-project laravel/laravel sps-nurul-salam
cd sps-nurul-salam
```

Perintah ini mengunduh Laravel versi terbaru (13.x) beserta Vite dan Tailwind CSS 4 yang sudah terkonfigurasi.

> Alternatif: jika sudah memasang Laravel installer, `laravel new sps-nurul-salam` lalu pilih **None** untuk starter kit, **MySQL** untuk database. Kita tidak memakai starter kit karena aplikasi ini memiliki autentikasi & tampilan sendiri.

---

## 3. Memasang Livewire & paket frontend

```bash
composer require livewire/livewire:^4.0
npm install
npm install chart.js @fontsource-variable/plus-jakarta-sans @fontsource-variable/fredoka qrcode qr-scanner
```

| Paket | Fungsi |
|---|---|
| `livewire/livewire` | Komponen interaktif tanpa menulis JavaScript (Alpine.js sudah termasuk) |
| `chart.js` | Grafik pertumbuhan anak, tren kehadiran, arus kas |
| `@fontsource-variable/plus-jakarta-sans` | Huruf isi & antarmuka (karya desainer Indonesia) |
| `@fontsource-variable/fredoka` | Huruf judul yang bulat dan ramah anak |
| `qrcode` | Membuat gambar QR di layar kios presensi & kartu QR pegawai (di browser) |
| `qr-scanner` | Pemindai QR lewat kamera (halaman pindai pegawai & mode “Pindai kartu” di kios) |

Tidak ada paket berbayar. Font dipasang lokal (tidak bergantung CDN), jadi website tetap rapi meski koneksi internet sekolah lambat.

---

## 4. Menyalin kode aplikasi

Ekstrak `sps-nurul-salam-kode.zip` lalu **salin seluruh isinya ke folder proyek**, timpa jika ditanya (*Replace all*). Isi paket mengikuti struktur Laravel, jadi setiap file langsung jatuh ke tempatnya:

```
app/                 → Model, Livewire, Controller, Service, Middleware, helper
bootstrap/app.php    → Mendaftarkan middleware permission, role, staff & active (MENIMPA bawaan)
database/migrations  → 6 file migrasi baru: 5 Fase 1 + 1 Fase 2 (file bawaan Laravel tetap dipakai)
database/seeders     → Data inti + data demo (MENIMPA DatabaseSeeder)
lang/id              → Pesan validasi Bahasa Indonesia
public/favicon.svg   → Ikon tab browser
resources/css, js    → Tema Tailwind & Chart.js (MENIMPA bawaan)
resources/svg/icons  → Ikon Lucide (lisensi ISC)
resources/views      → Semua tampilan
routes/web.php       → Seluruh rute (MENIMPA bawaan)
routes/console.php   → Jadwal tugas otomatis (MENIMPA bawaan)
```

Setelah disalin, **hapus** file yang tidak dipakai lagi (opsional): `resources/views/welcome.blade.php`.

> Jangan menjalankan `php artisan make:notifications-table` — tabel notifikasi sudah ada di migrasi `2026_11_29_000200_create_core_tables.php`.

---

## 5. Mengatur database & file `.env`

1. Buat database kosong bernama `sps_nurul_salam`
   - Laragon: klik **Database** → buat database baru, atau lewat terminal:
   ```bash
   mysql -u root -e "CREATE DATABASE sps_nurul_salam CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
   ```
2. Buka file `.env` di root proyek, ubah bagian berikut:

```dotenv
APP_NAME="SPS Nurul Salam"
APP_URL=http://localhost:8000
APP_LOCALE=id
APP_FALLBACK_LOCALE=en
APP_FAKER_LOCALE=id_ID
APP_TIMEZONE=Asia/Jakarta

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=sps_nurul_salam
DB_USERNAME=root
DB_PASSWORD=

# Saat pengembangan, email (reset kata sandi, pengingat) ditulis ke storage/logs/laravel.log
MAIL_MAILER=log
MAIL_FROM_ADDRESS="noreply@spsnurulsalam.sch.id"
MAIL_FROM_NAME="${APP_NAME}"
```

3. Buka `config/app.php`, pastikan baris timezone membaca `.env`:

```php
'timezone' => env('APP_TIMEZONE', 'UTC'),
```

(Jika baris ini sudah `'timezone' => 'UTC'`, ganti seperti di atas. Zona waktu penting untuk jam presensi.)

---

## 6. Migrasi, data awal, dan menjalankan aplikasi

```bash
php artisan migrate --seed      # membuat tabel + data inti + data demo
php artisan storage:link        # agar foto unggahan bisa tampil
```

Jalankan aplikasi (dua proses sekaligus):

```bash
composer run dev
```

Perintah ini menjalankan `php artisan serve`, Vite (`npm run dev`), dan log sekaligus. Buka **http://localhost:8000**.

> Jika `composer run dev` tidak tersedia, buka dua terminal: `php artisan serve` dan `npm run dev`.

**Sudah memasang Fase 1 dan ingin menambah Fase 2?** Salin kode terbaru, lalu jalankan migrasi saja (data lama tetap aman, hanya 10 tabel baru yang ditambahkan):

```bash
php artisan migrate
php artisan optimize:clear
```

**Menambah fitur Presensi Pegawai QR ke instalasi yang sudah berjalan?** Data lama tetap aman (3 tabel baru + kolom tambahan di `staff_attendances` dan `users`):

```bash
npm install                 # memasang paket qrcode & qr-scanner
npm run build
php artisan migrate         # jadwal kerja default (Sen–Sab, 07.15, pulang 11.30) dibuat otomatis
php artisan optimize:clear
php artisan db:seed --class=StaffAttendanceDemoSeeder   # opsional, HANYA di komputer uji: kios, kartu & presensi contoh
```

Ingin mengulang dari awal (hapus semua data)?

```bash
php artisan migrate:fresh --seed
```

### Menjalankan tes otomatis

Tes memakai database MySQL terpisah `sps_nurul_salam_test` (diatur di `phpunit.xml`) agar data pengembangan tidak terhapus. Buat sekali saja, lalu jalankan tes:

```bash
mysql -u root -e "CREATE DATABASE sps_nurul_salam_test CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
php artisan test
```

---

## 7. Akun demo & skenario uji coba

Kata sandi semua akun demo: **`password`** (tombol akun demo juga muncul di halaman login saat `APP_ENV=local`).

| Peran | Email | Yang bisa dicoba |
|---|---|---|
| Administrator | admin@sps.test | Pengguna (bisa lebih dari satu peran), **Peran & Hak Akses** (matriks izin), pengaturan sekolah, audit, cadangan data |
| Kepala Sekolah | kepsek@sps.test | Pusat persetujuan, keputusan PPDB, pengesahan laporan, surat, RPPM/RPPH, RAPBS |
| Guru | guru@sps.test (Kelompok A), guru3@sps.test (Kelompok Bermain) | Presensi, kegiatan, observasi, buku penghubung, laporan, RPPM/RPPH, pesan wali. guru3 juga berperan **Koordinator Kurikulum** (contoh peran custom & peran ganda): bisa meninjau RPPM/RPPH guru lain |
| Tata Usaha | tu@sps.test | PPDB, data anak, kelompok, pegawai, website, surat, arsip, jadwal harian |
| Bendahara | bendahara@sps.test | Tagihan, verifikasi pembayaran, kas, RAPBS |
| Orang Tua | wali@sps.test | Portal wali — akun ini terhubung ke **dua anak** (Kelompok A & Kelompok Bermain) |

### Skenario uji alur lengkap (±20 menit)

**A. PPDB dari pendaftaran sampai anak aktif**
1. Buka `/ppdb/daftar` (tanpa login), isi formulir 4 langkah, unggah foto akta/KK/pas foto. Catat nomor pendaftaran & kode akses.
2. Login **tu@sps.test** → PPDB → buka pendaftar → *Verifikasi & teruskan* (boleh isi jadwal observasi).
3. Login **kepsek@sps.test** → Pusat Persetujuan → *Terima*. Tagihan daftar ulang terbit otomatis.
4. Login **bendahara@sps.test** → Tagihan → *Catat bayar* pada tagihan daftar ulang → kuitansi terbit. Status PPDB otomatis menjadi *Daftar Ulang Lunas*.
5. Login **tu@sps.test** → buka pendaftar → pilih kelompok → *Aktifkan peserta didik*. Data anak, ayah/ibu, dan **akun wali** dibuat otomatis (kata sandi awal tampil sekali).
6. Buka `/ppdb/status` sebagai calon wali → status sudah *Menjadi Peserta Didik*.

**B. Pembelajaran sampai laporan terbit ke wali**
1. **guru@sps.test** → Presensi Anak → *Tandai semua hadir* → ubah satu anak jadi Alpa → Simpan (wali menerima notifikasi).
2. Kegiatan & Jurnal → catat kegiatan dengan foto → terbit ke portal wali.
3. Observasi → catat capaian beberapa anak sekaligus.
4. Laporan Perkembangan → *Siapkan semua draf* → buka satu laporan → sunting narasi → *Ajukan pengesahan*.
5. **kepsek@sps.test** → *Sahkan* (laporan terkunci) → *Terbitkan ke wali*.
6. **wali@sps.test** → Perkembangan Anak → *Lihat & unduh* laporan (cetak/simpan PDF).

**C. Pembayaran dari portal wali**
1. **wali@sps.test** → Tagihan → *Kirim bukti* pada SPP bulan ini (unggah gambar apa saja).
2. **bendahara@sps.test** → Verifikasi Pembayaran → *Verifikasi*. Kuitansi terbit, buku kas bertambah otomatis, wali mendapat notifikasi.

**D. Izin anak & izin pegawai**
1. **wali@sps.test** → Kehadiran → *Ajukan izin/sakit*.
2. **guru@sps.test** → Izin dari Wali → *Konfirmasi* → presensi tanggal itu terisi otomatis.
3. **guru@sps.test** → Izin & Cuti → ajukan cuti → **kepsek** menyetujui & memilih guru pengganti → TU mendapat notifikasi.

### Skenario uji Fase 2 (±20 menit)

**E. Surat dari pengajuan wali sampai terbit**
1. **wali@sps.test** → Pengajuan Surat → *Ajukan surat* → pilih *Surat Keterangan Aktif*, isi keperluan.
2. **tu@sps.test** → Surat & Dokumen → tab *Pengajuan wali* → *Buat surat*. Isi surat terisi otomatis dari templat (nama, NIS, TTL, kelompok, wali). Periksa, lalu *Simpan & ajukan*.
3. **kepsek@sps.test** → Pusat Persetujuan → *Tinjau* surat → *Sahkan*. Nomor surat terbit (mis. `001/SKA/SPS-NS/XI/2026`), isi surat terkunci, dan surat otomatis masuk **Arsip Digital**. Coba juga *Revisi* dengan catatan pada surat lain.
4. **wali@sps.test** → Pengajuan Surat → surat tampil di *Surat yang sudah terbit* → *Unduh* (cetak/simpan PDF).

**F. Surat masuk & disposisi**
1. **tu@sps.test** → Surat & Dokumen → *Catat surat masuk* → isi pengirim, perihal, unggah pindaian. Nomor agenda `SM/2026/0001` terbit dan surat langsung terarsip.
2. **kepsek@sps.test** → tab *Surat masuk* → *Disposisi* ke seorang guru beserta instruksi.
3. Guru tersebut → Surat & Dokumen → tab *Disposisi untuk saya* → buka pindaian → *Selesai*.

**G. Arsip digital**
1. **tu@sps.test** → Arsip Digital → *Unggah dokumen* (mis. SK izin operasional), pilih kategori *Legalitas* dan akses *Pimpinan & TU*.
2. Cari dengan kata kunci, filter kategori & tahun.
3. Login **guru@sps.test** → Arsip Digital: dokumen berakses *Pimpinan & TU* tidak tampil.

**H. Jadwal harian & deteksi bentrok**
1. **tu@sps.test** → Jadwal Harian → pilih *Per kelompok* → Kelompok Bermain → tombol **+** di kolom Senin. Ruang & guru terisi otomatis dari kelompok. Simpan *07.30–08.00 Penyambutan & doa pagi*.
2. Tambah lagi jadwal Senin *07.30–08.00* di ruang yang sama → kotak merah *Jadwal ini bentrok dengan…* muncul dan penyimpanan ditolak.
3. *Salin hari* → dari Senin ke Selasa–Sabtu (jadwal yang bentrok otomatis dilewati).
4. **wali@sps.test** → Beranda: kartu *Jadwal hari ini* tampil untuk kelompok anak.

**I. RPPM/RPPH**
1. **guru3@sps.test** → Perencanaan (RPPM/RPPH) → *RPPM* → isi tema, subtema, centang beberapa indikator, isi kegiatan pembuka/inti/penutup → *Simpan & ajukan*. Centang *Jadikan templat* bila ingin dipakai guru lain.
2. Klik nama tema → *Buat RPPH* untuk menurunkan rencana harian dari RPPM tersebut.
3. **kepsek@sps.test** → Pusat Persetujuan → *Tinjau* → *Minta revisi* (catatan wajib) atau *Setujui*. Ikon printer menampilkan versi cetak dengan tanda tangan.

**J. RAPBS & realisasi**
1. **bendahara@sps.test** → Anggaran (RAPBS) → *Anggaran baru* (periode default 1 Juli – 30 Juni).
2. Tambah *Pos pendapatan* (mis. BOP PAUD, Pembayaran Siswa) dan *Pos belanja* (mis. Honor Pendidik, ATK). Kategori sama dengan kategori buku kas.
3. Realisasi langsung dihitung dari Kas & Transaksi. Garis tipis pada batang menandai persentase waktu anggaran yang sudah berjalan; transaksi di kategori yang tidak dianggarkan diberi tanda merah.
4. *Ajukan pengesahan* → **kepsek@sps.test** → *Sahkan* atau *Kembalikan*. Anggaran yang diajukan/disahkan tidak dapat diubah. Tahun berikutnya, pilih *Salin pos dari* anggaran lama.

**K. Pesan guru–wali**
1. **guru3@sps.test** → Pesan Wali → pilih anak → tulis pesan (boleh lampirkan foto/PDF) → *Kirim*. Wali mendapat notifikasi.
2. **wali@sps.test** → pilih anak yang sesuai di pemilih anak → Pesan ke Guru → balas. Daftar di sisi guru menampilkan jumlah pesan belum dibaca; percakapan diperbarui otomatis tiap 15 detik.
3. Login **guru@sps.test** (kelompok lain): anak tersebut tidak ada di daftar — percakapan hanya untuk guru kelompok dan wali anak itu.

**L. Cadangan data**
1. **admin@sps.test** → Cadangan Data → *Buat cadangan sekarang* → *Unduh* ZIP. Isinya `database.sql` dan folder `berkas/`.
2. Lewat terminal: `php artisan sps:backup` (tambah `--tanpa-berkas` untuk database saja).

### Skenario uji Presensi Pegawai QR (±15 menit)

Butuh **HTTPS** agar kamera & lokasi di HP berfungsi — lihat bagian 15 untuk cara uji dari HP lewat tunnel. Tanpa HP, langkah 1–3 dan 6–8 tetap bisa dicoba di laptop.

**M. Kios & presensi dari HP**
1. **tu@sps.test** → Kepegawaian → **Kios Presensi** → *Kios baru* (mis. *Kios Ruang Guru*) → *Link aktivasi*.
2. Buka link itu **di tablet/HP kios** (atau pindai QR link-nya) → *Aktifkan perangkat ini*. Layar penuh menampilkan jam, QR, dan hitung mundur; QR berganti tiap 30 detik.
3. **tu@sps.test** → **Jam Kerja**: periksa jadwal default (Sen–Sab, masuk 07.15, toleransi 10 menit, pulang 11.30), buat jadwal khusus bila perlu lalu tetapkan ke pegawai.
4. Di HP **guru@sps.test**: pindai QR kios dengan kamera bawaan → (login bila diminta, tanpa perlu memindai ulang) → *Presensi datang tercatat 07.12 — Tepat waktu* / *Terlambat 14 menit*. Layar kios menampilkan konfirmasi ±3 detik dan daftar 5 presensi terakhir.
5. Pindai lagi sebelum jam pulang → muncul *Pulang lebih awal?* + alasan wajib. Pindai ketiga kalinya → *Presensi hari ini sudah lengkap*. Screenshot QR yang sudah lewat 1 menit → *QR sudah kedaluwarsa*.
6. Pegawai tanpa smartphone: **tu@sps.test** → **Kartu QR Pegawai** → *Terbitkan* → *Cetak* (10 kartu per A4). Di kios tekan *Pindai kartu (tanpa HP)* lalu tunjukkan kartu ke kamera tablet. *Cabut* kartu → kartu itu ditolak.
7. **kepsek@sps.test** → Dashboard: kartu *Pegawai hadir hari ini x/y*, daftar yang belum presensi & yang terlambat. → **Presensi Pegawai**: rekap bulanan dengan kolom terlambat (kali/menit), pulang cepat, tanpa pulang; klik sel → detail jam, metode, lokasi (peta), lalu *Koreksi / input manual* (alasan wajib, tercatat di Audit Aktivitas dan bertanda **M**). *Ekspor CSV* untuk arsip.
8. **guru@sps.test** → **Presensi Saya**: status hari ini, riwayat & total bulan ini, unduh kartu QR pribadi.
9. **admin@sps.test** → Pengaturan Sekolah → tab **Presensi pegawai**: wajib QR, durasi QR, geofence (*Nonaktif / Catat lokasi saja / Tolak jika di luar radius*) + koordinat sekolah (*Pakai lokasi saya sekarang*) + radius, rekap pagi ke kepsek.
10. Tutup hari secara manual (biasanya otomatis pukul 23.00): `php artisan sps:tutup-presensi-pegawai --tanggal=2026-12-07` → pegawai tanpa presensi di hari kerja menjadi **A**.

---

## 8. Memahami struktur proyek

```
app/
├── Console/Commands/          Tugas otomatis: tagihan SPP bulanan, pengingat jatuh tempo, cadangan data
├── Http/
│   ├── Controllers/           Halaman non-interaktif: website publik, cetak, ekspor, berkas privat
│   └── Middleware/            EnsureStaff (khusus pegawai), EnsureUserIsActive
├── Livewire/                  Semua halaman interaktif, dikelompokkan per modul
│   ├── Concerns/              Trait bersama: Toasts, ScopesTeacherGroups, InteractsWithChild, HandlesMessages,
│   │                          WithDataTable (cari, filter, urut, jumlah baris, ekspor CSV di halaman daftar)
│   ├── Admin/ Master/ Cms/    Sistem (termasuk Backups), data master, konten website (Cms/SchoolProfile,
│   │                          Facilities, Achievements, Partners = isi halaman Profil,
│   │                          StaffProfiles = profil publik Guru & staf, SchoolPrograms = katalog kegiatan,
│   │                          Documents = dokumen sekolah yang boleh diunduh umum,
│   │                          FeedbackTickets = saran & pengaduan dari website)
│   ├── Ppdb/ Students/ Groups/ Staff/
│   ├── Attendance/ Learning/ Reports/   Learning/LessonPlans = RPPM/RPPH, Learning/Materials = materi per kelas
│   ├── Finance/ Communication/          Finance/Budgets = RAPBS, Communication/Messages = pesan wali
│   ├── Letters/ Archives/ Schedules/    Surat & dokumen, arsip digital, jadwal harian
│   ├── Portal/                Portal orang tua
│   └── Site/                  Komponen interaktif website publik
├── Models/                    Satu model per tabel + Concerns/LogsActivity (audit otomatis)
├── Notifications/             SystemNotification (database + email)
├── Services/                  Logika bisnis lintas modul: PpdbService, BillingService, ReportService,
│                              LetterService (alur & arsip surat), BackupService (cadangan ZIP),
│                              RoleManager (ubah peran & izin + aturan terkunci), AccessSyncService,
│                              MediaService (gambar → WebP + thumbnail, EXIF dibuang)
├── Support/                   Menu sidebar, Numbering (penomoran), Notifier, Icon,
│                              Table/Filter (definisi filter tabel), Exports/* (kolom CSV tiap laporan)
└── helpers.php                rupiah(), tanggal(), umur(), setting(), initials()

resources/views/
├── components/                Komponen UI: x-button, x-input, x-card, x-modal, x-stat, …
│   ├── table/                 x-table.toolbar, filters, active-filters, th-sort, per-page, footer, empty
│   └── layouts/               app (back office & portal), public (website), guest (login)
├── livewire/                  Tampilan tiap komponen Livewire
├── public/                    Halaman website publik
└── print/                     Laporan perkembangan, kuitansi, surat, RPPM/RPPH siap cetak/PDF
```

### Prinsip desain kode

- **Satu sumber data.** Anak, keluarga, pegawai, kelompok, dan tahun ajaran dipakai bersama oleh semua modul — tidak ada input ganda.
- **Logika bisnis di Service**, bukan di tampilan. Contoh: `BillingService::verify()` memperbarui tagihan, kuitansi, kas, status PPDB, dan notifikasi dalam satu transaksi database.
- **Hak akses: matriks peran × izin** (`spatie/laravel-permission`). Setiap izin berformat `<modul>.<aksi>` — aksi: `lihat`, `kelola` (tambah/ubah), `hapus`, `setujui`, `ekspor` — dan didefinisikan di `config/hak_akses.php` beserta peran bawaan yang mendapatkannya. Admin mengatur izin tiap peran di **Sistem → Peran & Hak Akses** (tambah/salin peran, centang per modul). Di kode dipakai lewat middleware `permission:modul.aksi` di rute, `@can('modul.aksi')` / `Gate::authorize('modul.aksi')` di komponen; menu sidebar tampil otomatis berdasarkan izin `.lihat`. Satu pengguna boleh punya beberapa peran (menu & izin digabung), tetapi **dashboard memakai satu peran utama** menurut `urutan_peran_utama` di config.
- **Aturan yang dikunci di kode** (tidak bisa diubah dari matriks): guru hanya melihat kelompok yang diampu (`User::isLimitedToTaughtGroups()`), wali hanya anaknya sendiri dan hanya lewat portal (`role:wali`; peran wali tidak bisa digabung dengan peran pegawai), data kesehatan anak, pengaju tidak menyetujui pengajuannya sendiri, dan admin tidak bisa mencabut izin `pengguna.*` / `hak_akses.*` dari dirinya sendiri (`RoleManager`).
- **Perilaku hak akses dijaga tes.** `tests/Fixtures/akses-sebelum-migrasi.json` merekam akses setiap peran bawaan sebelum matriks dipasang; `AccessEquivalenceTest` memastikan peta izin bawaan tetap identik.
- **Pengaju tidak menyetujui pengajuannya sendiri** (cuti pegawai, laporan perkembangan, surat keluar, RPPM/RPPH, RAPBS).
- **Halaman daftar memakai satu pola tabel data** (`WithDataTable`). Komponen cukup mendefinisikan `baseQuery()` — tempat pembatasan data yang dikunci (mis. guru hanya kelompoknya) diterapkan *sebelum* filter —, `filters()` (`Filter::search/select/relation/dateRange/numberRange/boolean/age`), dan `sortable()`. Semua state tersimpan di URL dengan nama pendek (`?cari=…&status=…&urut=name&arah=asc&baris=50`) sehingga tautan bisa dibagikan; nilai URL yang tidak dikenal diabaikan, dan kolom urut hanya diterima bila terdaftar di `sortable()`. Urutan bawaan: terbaru di atas, kecuali daftar yang lebih wajar urut nama (peserta didik, pegawai, pengguna, anggota kelompok, laporan perkembangan, rekap presensi) atau urut tanggal naik (buku kas). Tombol **Ekspor CSV** di halaman daftar mengunduh tepat baris yang sedang terfilter & terurut.
- **Berkas pribadi di disk privat.** Akta, KK, bukti transfer, surat dokter, pindaian surat, arsip, lampiran pesan, dan berkas cadangan disimpan di `storage/app/private` dan hanya bisa dibuka lewat rute `/app/berkas/...` yang memeriksa hak akses. Foto kegiatan/galeri di disk publik.
- **Semua gambar unggahan diolah `MediaService`.** Gambar diputar sesuai orientasi kamera, diperkecil (foto 1920 px, foto profil 800 px, logo 512 px, dokumen 2400 px), lalu disimpan ulang sebagai **WebP** beserta thumbnail `nama-thumb.webp` (480 px; profil 160 px). Karena disimpan ulang, **metadata EXIF — termasuk lokasi GPS dari kamera HP — selalu terbuang**. PDF dan GIF disimpan apa adanya; arsip & lampiran surat sengaja tidak diolah (dokumen resmi). Gambar rusak atau di atas 30 megapiksel ditolak dengan pesan yang jelas. Di kode: `app(MediaService::class)->store($berkas, 'folder', 'public', 'photo', 'nama_field')`, validasi tambahan `MediaService::rule()`, hapus dengan `->delete($path)` (thumbnail ikut terhapus), dan tampilkan versi kecil lewat accessor `*_thumb_url` (mis. `$post->cover_thumb_url`).
- **Nama method Livewire jangan memakai nama bawaan `$wire`** (`upload`, `set`, `get`, `call`, `commit`, `dispatch`, …): di browser nama itu menjalankan fungsi Livewire, bukan method komponen. Tes `SmallFixesTest` menjaga aturan ini.
- **Audit otomatis.** Model yang memakai trait `LogsActivity` mencatat siapa mengubah apa, nilai lama dan baru.
- **Bahasa Indonesia penuh**, termasuk pesan validasi (`lang/id`).

### Tampilan

- Warna (Design System v2.0): **coklat kakao & espresso** sebagai warna utama (`brand-50` `#fbf6f1` s.d. `brand-950` `#1f1006`; tombol utama `brand-700` `#5c391e`), aksen kuning mentari `#f5b52e`, jambu, dan langit, teks `tinta` `#2a1e18`. Semua didefinisikan sebagai token `@theme` di `resources/css/app.css` (`bg-brand-700`, `bg-mentari`, dst.); website publik memakai token tambahan gaya "buku tulis ceria" (`kertas`, `garis`, `margin`, `krem`).
- Huruf: Plus Jakarta Sans (isi back office), Fredoka (judul, `font-display`), Nunito (isi website publik, kelas `site`).
- Ikon: **Lucide** lewat komponen `<x-icon name="…" />` (berkas SVG di `resources/svg/icons`). Antarmuka bebas emoji — termasuk judul notifikasi.
- Logo resmi di `public/images/logo-sps-nurul-salam.(webp|jpg)`, atau logo yang diunggah di Pengaturan.
- Ornamen: sidebar back office bergradien dengan hiasan daun (botanical), topbar mengambang; motif **kawung** hanya sebagai aksen tipis (`bg-kawung-light`) di hero/CTA website, portal orang tua, dan layar kios. Halaman login berupa kartu sederhana di tengah tanpa motif.
- Komponen UI dipakai ulang di semua halaman, jadi mengubah gaya tombol cukup di satu tempat (`.btn-primary` di `app.css`); daftar data memakai komponen `x-table.*`.
- Website publik memakai komponen `x-site.*` (hero buku tulis, judul seksi bercoret, kartu, tab pil, chip filter, blok tanggal, baris dokumen, linimasa, bagan organisasi, polaroid berselotip, sticky-note, avatar inisial pastel, dan ilustrasi cadangan untuk konten tanpa gambar). Saat pengembangan lokal, semua komponen bisa dilihat sekaligus di **`/_komponen`** (rute ini tidak terdaftar di produksi).

---

## 9. Alur integrasi antarmodul

| Aktivitas | Dampak otomatis | Kode |
|---|---|---|
| Periode PPDB aktif | Banner & halaman PPDB tampil di website | `PpdbPeriod::open()` |
| Pendaftar mengirim formulir | Nomor daftar + kode akses, tagihan pendaftaran, notifikasi TU | `Ppdb\Register` |
| Kepsek menerima | Tagihan daftar ulang terbit, notifikasi bendahara | `PpdbService::decide()` |
| Daftar ulang lunas | Status PPDB berubah, notifikasi TU | `BillingService::verify()` |
| TU mengaktifkan | Data anak, ayah/ibu, akun wali, riwayat kelompok | `PpdbService::convert()` |
| Penempatan kelompok | Anak muncul di presensi & buku penghubung guru | `Groups\Show` |
| Wali mengajukan izin | Masuk ke guru; setelah dikonfirmasi presensi terisi | `Attendance\LeaveRequests` |
| Guru mencatat kegiatan | Tampil di portal wali + notifikasi | `Learning\Activities` |
| Guru mencatat observasi | Bahan draf laporan & portofolio | `ReportService::generateDraft()` |
| Laporan disahkan | Terkunci; setelah diterbitkan tampil di portal wali | `Reports\Edit` |
| Pembayaran diverifikasi | Tagihan, kuitansi, kas, laporan keuangan | `BillingService::verify()` |
| Cuti pegawai disetujui | Presensi pegawai terisi, TU diminta siapkan pengganti | `Staff\Leaves` |
| Agenda diterbitkan | Kalender website (`/agenda`, warna sesuai kategori agenda) & portal wali | `Cms\Events` (tombol **Kategori** mengatur nama & warna) |
| Katalog kegiatan diubah | Halaman Kegiatan anak (`/akademik/kegiatan`), tab harian/mingguan/bulanan/tahunan | `Cms\SchoolPrograms` |
| Materi pembelajaran diunggah | Visibilitas **publik** → tampil di `/akademik/pembelajaran/{kelas}`; **wali** → hanya wali murid kelas itu yang boleh membuka berkas; **internal** → hanya pegawai. Berkas disimpan privat | `Learning\Materials` |
| Konten website diubah (berita, agenda, galeri, prestasi, mitra, kelas, pengaturan, dll.) | Cache beranda & `sitemap.xml` dibersihkan otomatis (versi cache naik) | `App\Support\PublicCache` + trait `FlushesPublicCache` |
| Saran / pengaduan dikirim dari website | Kode tiket untuk pengirim; notifikasi ke pemegang izin `pengaduan.lihat` (bawaan kepala sekolah & admin). Tanggapan & status terlihat di `/saran-pengaduan/cek` (kode + 4 digit akhir HP). Pengirim anonim: nama & HP lengkap tidak disimpan | `Cms\FeedbackTickets` |
| Dokumen sekolah diunggah | Halaman Dokumen (`/dokumen`), jumlah unduhan dihitung. Terpisah dari Arsip Digital (arsip internal tidak pernah tampil) | `Cms\Documents` |
| Profil sekolah, fasilitas, prestasi, mitra diubah | Halaman Profil website (`/profil/...`); struktur organisasi diambil dari data pegawai aktif (hanya nama, jabatan, foto publik) | `Cms\SchoolProfile` dkk. |
| Profil publik pegawai diisi / wali kelas diganti | Halaman Guru & staf (`/guru-dan-staf`): jabatan "Wali Kelas …" otomatis dari kelompok belajar; hanya foto publik, bio, riwayat pendidikan & sertifikasi yang tampil | `Cms\StaffProfiles` |
| Anak lulus / mutasi | Status, riwayat kelompok ditutup, keluar dari presensi & SPP | `Students\Show`, `Groups\Show` |
| Tanggal 1 setiap bulan | Tagihan SPP seluruh anak aktif | `sps:tagihan-bulanan` |
| H-3 jatuh tempo | Pengingat ke wali (aplikasi + email) | `sps:pengingat-tagihan` |
| Wali mengajukan surat | Masuk antrean TU; surat dibuat dari templat dengan data anak terisi | `Portal\Letters`, `Letter::fillTemplate()` |
| Surat keluar disahkan | Nomor surat terbit, isi terkunci, masuk arsip, pengajuan wali selesai + notifikasi | `LetterService::issue()` |
| Surat masuk dicatat | Nomor agenda, arsip otomatis, notifikasi kepsek untuk disposisi | `Letters\Index` |
| Jadwal disimpan | Dicek bentrok ruang/kelompok/guru; tampil di beranda portal wali | `Schedule::conflictsFor()` |
| RPPM/RPPH diajukan | Antrean tinjauan kepsek; hasil tinjauan dikirim ke guru | `Learning\LessonPlans` |
| Transaksi kas dicatat | Realisasi RAPBS per kategori ikut berubah | `Budget::realization()` |
| Pesan guru/wali dikirim | Notifikasi ke peserta percakapan, penanda belum dibaca | `HandlesMessages` |
| Setiap hari 01.00 | Cadangan database + berkas, cadangan lama dihapus | `sps:backup` |
| Pegawai memindai QR kios / kartu | Presensi datang/pulang, hitung terlambat & pulang cepat dari jam kerja, tampil di kios & dashboard | `StaffAttendanceService::record()` |
| Cuti/izin pegawai disetujui | Presensi I/S/C terisi pada hari kerja (jam kerja + agenda libur); scan QR di tanggal itu ditolak dengan sopan | `Staff\Leaves`, `WorkCalendar` |
| Agenda bertanda libur | Tidak dihitung hari kerja di rekap, scan ditolak, tidak ditandai alpa | `WorkCalendar::holidayOn()` |
| Setiap hari 09.00 | Rekap kehadiran pegawai ke kepala sekolah (bisa dimatikan) | `sps:rekap-presensi-pagi` |
| Setiap hari 23.00 | Pegawai tanpa presensi di hari kerja → A; hanya presensi datang → tanpa presensi pulang | `sps:tutup-presensi-pegawai` |

---

## 10. Cara menambah fitur baru (contoh: Inventaris Sekolah)

Pola yang sama dipakai di seluruh aplikasi. Ikuti langkah ini untuk modul pengembangan lanjutan.

**1. Migrasi & model**

```bash
php artisan make:model InventoryItem -m
```

Isi migrasi (`database/migrations/xxxx_create_inventory_items_table.php`):

```php
Schema::create('inventory_items', function (Blueprint $table) {
    $table->id();
    $table->string('name');
    $table->string('category', 40);          // APE, alat belajar, mebel
    $table->unsignedInteger('quantity')->default(1);
    $table->string('condition', 20)->default('baik'); // baik, rusak ringan, rusak berat
    $table->string('location')->nullable();
    $table->timestamps();
});
```

Model `app/Models/InventoryItem.php`:

```php
class InventoryItem extends Model
{
    use \App\Models\Concerns\LogsActivity;   // audit otomatis
    protected $guarded = ['id'];
}
```

```bash
php artisan migrate
```

**2. Komponen Livewire**

```bash
php artisan make:livewire Inventory/Index --class
```

Contek pola dari `app/Livewire/Master/FeeTypes.php` (daftar + modal tambah/ubah). Tambahkan atribut `#[Layout('components.layouts.app')]` dan `#[Title('Inventaris')]` di atas kelas.

Untuk daftar dengan cari, filter, urut, dan jumlah baris, pakai trait `WithDataTable`:

```php
use App\Livewire\Concerns\WithDataTable;
use App\Support\Table\Filter;

class Index extends Component
{
    use WithDataTable;

    protected function baseQuery(): Builder
    {
        return InventoryItem::query();          // pembatasan data yang dikunci diletakkan di sini
    }

    protected function filters(): array
    {
        return [
            Filter::search('cari', ['name', 'location']),
            Filter::select('kategori', 'Kategori', ['APE' => 'APE', 'Mebel' => 'Mebel'], 'category'),
            Filter::select('kondisi', 'Kondisi', ['baik' => 'Baik', 'rusak' => 'Rusak'], 'condition'),
            Filter::numberRange('jumlah', 'Jumlah', 'quantity', prefix: null),
        ];
    }

    protected function sortable(): array
    {
        return ['created_at' => 'Terbaru', 'name' => 'Nama', 'quantity' => 'Jumlah'];
    }

    public function render()
    {
        return view('livewire.inventory.index', ['items' => $this->rows()]);
    }
}
```

Di tampilan: `<x-table.toolbar :table="$table" />` di atas tabel, `<x-table.th-sort :table="$table" column="name">Nama</x-table.th-sort>` untuk judul kolom yang bisa diurutkan, `<x-table.empty :table="$table" colspan="4" />` di `@empty`, dan `<x-table.footer :rows="$items" />` di bawah tabel. Untuk ekspor CSV, isi `csvExport()` (lihat `Students/Index`) lalu pasang tombol `wire:click="export"` di slot toolbar.

**3. Izin** di `config/hak_akses.php`, tambahkan modul beserta peran bawaannya, lalu pasang izinnya:

```php
'inventaris' => ['label' => 'Inventaris', 'grup' => 'administrasi', 'aksi' => [
    'lihat' => ['tu', 'kepsek'], 'kelola' => ['tu'], 'hapus' => ['tu'],
]],
```

```bash
php artisan hak-akses:sinkron   # izin baru dibuat & diberikan ke peran bawaan; izin lama tidak diubah
```

Di komponen, lindungi aksi tulis dengan `Gate::authorize('inventaris.kelola')`.

**4. Rute** di `routes/web.php`, di dalam grup `/app`:

```php
Route::get('/inventaris', Livewire\Inventory\Index::class)->middleware('permission:inventaris.lihat')->name('inventory.index');
```

**5. Menu sidebar** di `app/Support/Menu.php`, tambahkan baris pada bagian yang sesuai (kolom ke-4 = izin yang dibutuhkan):

```php
['Inventaris', 'inventory.index', 'package', 'inventaris.lihat', 'inventory.*'],
```

**6. Ikon**: jika ikon belum ada di `resources/svg/icons`, unduh SVG dari [lucide.dev](https://lucide.dev) dan simpan dengan nama yang sama (`package.svg`).

Selesai — menu langsung muncul untuk TU & kepala sekolah, dan admin bisa memberikannya ke peran lain dari halaman **Peran & Hak Akses**.

---

## 11. Deploy ke hosting

### Pilihan A — VPS (disarankan; mis. IDCloudHost, Biznet Gio, DigitalOcean)

Ringkasnya (Ubuntu 24.04 + Nginx + PHP 8.3-FPM + MySQL):

```bash
git clone <repo-anda> /var/www/sps && cd /var/www/sps
composer install --no-dev --optimize-autoloader
npm ci && npm run build
cp .env.example .env && php artisan key:generate   # lalu isi .env produksi
php artisan migrate --force
php artisan db:seed --class=CoreSeeder --force      # HANYA data inti, tanpa data demo
php artisan storage:link
php artisan media:optimalkan --privat   # sekali saja bila memindahkan data lama: gambar lama → WebP + thumbnail, EXIF dibuang
php artisan optimize
chown -R www-data:www-data storage bootstrap/cache
```

Arahkan *document root* Nginx ke folder `public/`. Pasang HTTPS gratis dengan Certbot.

**Aktifkan tugas otomatis** (tagihan SPP, pengingat, cadangan harian) dengan cron:

```bash
crontab -e
* * * * * cd /var/www/sps && php artisan schedule:run >> /dev/null 2>&1
```

### Pilihan B — Shared hosting cPanel

1. Jalankan `npm run build` di komputer Anda (menghasilkan `public/build`).
2. Unggah seluruh proyek ke folder **di luar** `public_html` (mis. `/home/user/sps`).
3. Salin isi folder `public/` ke `public_html`, lalu buka `public_html/index.php` dan ganti **semua** `__DIR__.'/../` menjadi `__DIR__.'/../sps/` (baris maintenance, `vendor/autoload.php`, dan `bootstrap/app.php`).
4. Jalankan migrasi via menu *Terminal* cPanel (jika tersedia) atau minta penyedia hosting.
5. Tambahkan Cron Job di cPanel: `php /home/user/sps/artisan schedule:run` setiap menit.

### `.env` produksi — wajib diubah

```dotenv
APP_ENV=production
APP_DEBUG=false
APP_URL=https://spsnurulsalam.sch.id
MAIL_MAILER=smtp        # isi kredensial SMTP (email hosting / Gmail App Password)
SESSION_SECURE_COOKIE=true
# TRUSTED_PROXIES=*    # hanya bila aplikasi berada di balik proxy/load balancer/Cloudflare yang meneruskan HTTPS
```

### Daftar periksa keamanan sebelum online

- [ ] `APP_DEBUG=false` dan **tidak** menjalankan `DemoSeeder`
- [ ] Ganti semua akun demo; buat admin baru lewat `php artisan tinker`
- [ ] HTTPS aktif
- [ ] Cron `schedule:run` aktif sehingga cadangan harian berjalan (cek di menu **Cadangan Data**), dan salinan cadangan rutin disimpan di luar server
- [ ] Isi data sekolah di **Pengaturan Sekolah** (logo, rekening, kontak) dan **Website › Profil sekolah** (visi-misi, sejarah, legalitas, akreditasi, struktur), lalu fasilitas, prestasi, dan mitra

---

## 12. Cakupan modul: Fase 1, Fase 2 & roadmap

**✓ = sudah ada di paket ini · ◐ = sebagian · ○ = fase berikutnya** · Baris bertanda **(F2)** dilengkapi di Fase 2.

| # | Modul | Status | Catatan |
|---|---|---|---|
| 01 | Autentikasi & RBAC | ✓ | Login, lupa/reset sandi, 6 role, aktif/nonaktif akun, pembatasan data. ○ verifikasi email, penugasan sementara |
| 02 | Website publik | ✓ | Beranda, **profil 6 tab** (sejarah & identitas, visi-misi-tujuan-nilai-budaya, struktur organisasi, sarana & fasilitas, prestasi, mitra & CSR — dikelola di menu Website), **guru & staf** (profil publik terpisah dari data kepegawaian), **akademik** (katalog kegiatan anak harian/mingguan/bulanan/tahunan, pembelajaran per kelas berisi ATP/modul/video yang bertanda publik, kalender agenda berkategori warna, dokumen sekolah untuk diunduh), berita, galeri foto/video, **beranda** (hero + slide, sambutan kepala sekolah, kelas per usia, program unggulan, berita/pengumuman/agenda, prestasi, cerita dari kelas, testimoni, mitra, ajakan PPDB), **kontak & layanan** (hubungi kami, lokasi + petunjuk arah, saran & pengaduan dengan kode tiket, FAQ per topik), **pencarian** `/cari` + Ctrl K, halaman error 404/419/429/500/503, **SEO** (meta & Open Graph per halaman, schema.org Preschool/NewsArticle/Event, `sitemap.xml`, `robots.txt`). `/program` dialihkan permanen ke `/akademik/kegiatan` |
| 03 | PPDB | ✓ | Periode/kuota/biaya/batas usia, formulir bertahap + draf, unggah dokumen, verifikasi, observasi, keputusan, daftar tunggu, cek status, daftar ulang, konversi otomatis |
| 04 | Peserta didik & keluarga | ✓ | NIS otomatis, ayah/ibu/wali, satu akun banyak anak, status, riwayat, buku induk CSV. ○ impor Excel, pengajuan ubah biodata oleh wali |
| 05 | Kesehatan & tumbuh kembang | ✓ | Riwayat, alergi, imunisasi, grafik BB/TB, insiden + notifikasi wali, akses terbatas |
| 06 | Kelompok & kapasitas | ✓ | Kapasitas, guru utama/pendamping, rasio, penempatan, pindah/naik, kelulusan massal |
| 07 | Guru & kepegawaian | ✓ | Biodata, presensi QR (kios QR dinamis, kartu QR, geofence opsional, jam kerja, koreksi manual beralasan, rekap terlambat/pulang cepat), izin/sakit/cuti + persetujuan, guru pengganti. ○ analisis beban kerja, swafoto presensi |
| 08 | Jadwal & kalender | ✓ (F2) | Tahun ajaran/semester, kalender agenda, jadwal harian per kelompok/ruang/guru, deteksi bentrok, salin hari, jadwal hari ini di portal wali |
| 09 | Presensi anak | ✓ | H/S/I/A, jam datang/pulang, terlambat, tandai semua hadir, izin wali, koreksi beralasan, notifikasi alpa, rekap bulanan |
| 10 | Kurikulum & perencanaan | ✓ (F2) | Aspek & indikator, RPPM mingguan & RPPH harian, tema/subtema, templat & duplikat, tinjauan kepsek, cetak |
| 11 | Kegiatan & jurnal | ✓ | Kategori kegiatan, foto, refleksi, kendala, tindak lanjut, saran di rumah, publikasi ke wali |
| 12 | Penilaian perkembangan | ✓ | 6 aspek, BB/MB/BSH/BSB, anekdot/checklist/hasil karya, tanpa peringkat |
| 13 | Portofolio digital | ◐ | Observasi berfoto bisa masuk portofolio & tampil di portal wali. ○ linimasa & unduh per semester |
| 14 | Laporan perkembangan | ✓ | Draf otomatis, narasi, ajukan → revisi → sahkan (terkunci) → terbit, cetak PDF |
| 15 | Buku penghubung | ✓ | Suasana hati, makan, minum, istirahat, kesehatan, perlengkapan, tanggapan wali |
| 16 | Tagihan & pembayaran | ✓ | Massal/per kelompok/per anak, SPP otomatis, potongan, cicilan, bukti transfer, verifikasi, kuitansi. ○ pengembalian dana |
| 17 | Keuangan & anggaran | ✓ (F2) | Buku kas, kategori, saldo berjalan, grafik, tutup buku, RAPBS dengan pengesahan kepsek, realisasi otomatis dari buku kas |
| 18 | Komunikasi | ✓ (F2) | Pengumuman per sasaran, darurat, terjadwal, konfirmasi baca, formulir pertanyaan, pesan pribadi guru–wali per anak dengan lampiran |
| 19 | Notifikasi & persetujuan | ✓ | Lonceng notifikasi, email, pusat persetujuan kepsek. ○ preferensi notifikasi per pengguna |
| 20 | Surat & dokumen | ✓ (F2) | 7 jenis surat keluar bertemplat, pengesahan kepsek + nomor otomatis, surat masuk + disposisi, pengajuan surat oleh wali, cetak dengan kop |
| 21 | Arsip digital | ✓ (F2) | Arsip terpusat, 8 kategori, tingkat akses, pencarian, arsip otomatis dari surat |
| 22 | Portal orang tua | ✓ | Beranda (+ jadwal hari ini), pilih anak, kehadiran, izin, kegiatan, buku penghubung, perkembangan, portofolio, tagihan, kuitansi, pengumuman, pesan ke guru, pengajuan surat |
| 23 | Dashboard & analitik | ✓ | Dashboard berbeda untuk 6 role, grafik kehadiran, kapasitas, keuangan, antrean |
| 24 | Pelaporan & ekspor | ✓ | CSV: buku induk, PPDB, presensi, pegawai, tagihan, kas; PDF via cetak |
| 25 | Pengaturan & data master | ✓ | Identitas, logo, judul beranda & program, kontak, rekening, penomoran, tahun ajaran, jenis biaya, indikator |
| 26 | Keamanan & audit | ✓ (F2) | Audit perubahan, berkas privat, rate limit login, penguncian laporan & periode kas, cadangan otomatis harian + unduh/hapus oleh admin |

**Fase 2 selesai** (modul 08, 10, 17, 18, 20, 21, 26), tanpa paket PHP tambahan untuk aplikasi; cadangan memakai ekstensi `zip` PHP bawaan. Paket `laravel/boost` dipasang hanya sebagai alat bantu pengembangan (`--dev`), tidak ikut ke server produksi saat `composer install --no-dev`.

**Belum dikerjakan:** sisa catatan ○ pada tabel (portofolio per semester, verifikasi email, impor Excel, dll.) dan modul opsional sesuai kesiapan sekolah: tabungan, inventaris (lihat contoh di bagian 10), honorarium, WhatsApp/QRIS.

---

## 13. Mengatasi masalah umum

| Gejala | Penyebab & solusi |
|---|---|
| `Vite manifest not found` | `npm run dev` belum berjalan, atau di produksi belum `npm run build` |
| Tampilan polos tanpa gaya | Sama seperti di atas; pastikan `@vite` termuat dan Vite berjalan |
| Foto tidak muncul | Jalankan `php artisan storage:link` |
| Unggah foto ditolak "Gambar tidak dapat diproses" | Berkas rusak, format tidak didukung, atau di atas 30 megapiksel. Simpan ulang sebagai JPG/PNG atau perkecil dulu. Pastikan ekstensi PHP **GD** (dengan dukungan WebP) aktif |
| Gambar lama masih JPG/PNG besar | Jalankan `php artisan media:optimalkan --uji` untuk melihat daftar, lalu `php artisan media:optimalkan --privat` |
| `SQLSTATE[HY000] [1049] Unknown database` | Database belum dibuat atau nama di `.env` salah |
| Teks validasi berbahasa Inggris | Pastikan `APP_LOCALE=id` lalu `php artisan config:clear` |
| Pengaturan sekolah tidak berubah | `php artisan cache:clear` |
| `419 Page Expired` | Sesi kedaluwarsa — muat ulang halaman; di produksi cek `APP_URL` & HTTPS |
| Unggah berkas gagal | Naikkan `upload_max_filesize` & `post_max_size` di `php.ini` (minimal 8M) |
| Email reset sandi tidak terkirim | Saat lokal email ditulis ke `storage/logs/laravel.log`; di produksi isi pengaturan SMTP |
| Error `Class "App\Livewire\..." not found` | `composer dump-autoload` |
| Setelah ubah `.env` tidak berpengaruh | `php artisan optimize:clear` |
| Menu Fase 2 tidak muncul / `Table ... doesn't exist` | Migrasi Fase 2 belum dijalankan: `php artisan migrate` |
| Cadangan gagal: *Ekstensi PHP zip belum aktif* | Aktifkan `extension=zip` di `php.ini` (Laragon: *PHP → Extensions → zip*), lalu restart |
| *Cadangan otomatis belum berjalan dalam 2 hari* | Cron `schedule:run` belum aktif — lihat bagian 11 |
| Surat tidak bisa diubah | Surat yang sudah diajukan/disahkan terkunci; minta kepsek memberi *Revisi* agar bisa diubah lagi |
| Jadwal tidak bisa disimpan | Ada bentrok ruang, kelompok, atau guru di jam yang sama — detailnya tampil di formulir |
| Kamera / lokasi tidak mau terbuka di HP | Situs harus dibuka lewat **HTTPS** (bagian 15). Izinkan Kamera/Lokasi di pengaturan situs browser |
| Kios menampilkan *Perangkat belum diaktifkan* | Cookie browser kios terhapus atau perangkat dicabut. Buat link aktivasi baru di **Kios Presensi** |
| Semua scan *QR sudah kedaluwarsa* | Jam server tidak tepat. Pastikan `APP_TIMEZONE=Asia/Jakarta` dan jam server tersinkron (NTP) |
| *Di luar area sekolah* padahal di sekolah | Periksa koordinat sekolah & radius di Pengaturan → Presensi pegawai; GPS dalam ruangan bisa meleset, naikkan radius atau pakai mode *Catat lokasi saja* |
| Tombol *Presensi datang* di dashboard hilang | Normal bila *Wajib presensi lewat QR* aktif — gunakan *Pindai QR* |

Jika muncul error lain, salin **pesan error lengkap** (halaman merah Laravel atau isi `storage/logs/laravel.log`) beserta langkah yang Anda lakukan — dengan itu masalah biasanya bisa ditemukan dengan cepat.

---

## 14. Cadangan & pemulihan data

Sistem membuat cadangan otomatis **setiap hari pukul 01.00** (perintah `sps:backup`, membutuhkan cron `schedule:run`). Setiap cadangan adalah satu berkas ZIP di `storage/app/private/backups` berisi:

- `database.sql` — seluruh tabel aplikasi (struktur + data)
- `berkas/private` — dokumen PPDB, bukti bayar, surat, arsip, lampiran pesan
- `berkas/public` — foto kegiatan, galeri, logo

Jumlah cadangan yang disimpan diatur di **Pengaturan Sekolah → Penomoran → Jumlah cadangan otomatis yang disimpan** (default 14); yang lebih lama dihapus otomatis. Admin dapat membuat, mengunduh, dan menghapus cadangan di menu **Cadangan Data**. Jika cadangan otomatis gagal, admin mendapat notifikasi.

> Cadangan yang hanya tersimpan di server ikut hilang bila server rusak. **Unduh cadangan minimal sepekan sekali** dan simpan di flashdisk atau Google Drive sekolah.

**Memulihkan data**

1. Ekstrak berkas ZIP cadangan.
2. Buat database kosong, lalu impor `database.sql` (phpMyAdmin → *Import*, atau `mysql -u root sps_nurul_salam < database.sql`).
3. Salin isi `berkas/private` ke `storage/app/private` dan `berkas/public` ke `storage/app/public`.
4. Jalankan `php artisan storage:link` (bila belum) dan `php artisan optimize:clear`.
