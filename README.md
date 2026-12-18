# Preasence — PT Edrea Global Group

Sistem presensi WFO terpadu untuk memantau kehadiran peserta **PKL**, **Magang Hub**, dan **Freelancer** di **PT Edrea Global Group**. Dilengkapi dengan verifikasi foto kamera langsung, validasi radius GPS kantor, logbook harian, pengajuan izin/sakit/lembur, rekapitulasi bulanan, serta REST API untuk aplikasi mobile.

## Fitur Utama

### Panel Admin & Supervisor
- **Dashboard Eksekutif**: Ringkasan kehadiran harian, grafik kedisiplinan harian (7/14 hari), antrean persetujuan check-in, dan daftar peserta yang belum absen.
- **Manajemen Presensi & Approval**: Verifikasi foto check-in/check-out, koordinat GPS, persetujuan izin/sakit, koreksi absen, dan pengajuan lembur (lengkap dengan nama atasan).
- **Manajemen Peserta**: Kelola data peserta aktif (`PKL`, `Magang Hub`, `Freelancer`), kuota toleransi, dan status akun.
- **Rekapitulasi & Laporan**: Ringkasan bulanan, tingkat kehadiran, kedisiplinan masuk, serta cetak/ekspor laporan PDF.
- **Kalender & Pengaturan**: Pengelolaan hari libur, kebijakan jam kerja, lokasi & radius GPS kantor, serta tema musiman hari besar.
- **Notifikasi Push (FCM)**: Pengiriman notifikasi pengingat dan pengumuman kustom ke aplikasi mobile peserta.

### Portal Peserta (Web Mobile-Responsive & API)
- **Check-in & Check-out WFO**: Pengambilan foto kamera langsung dengan kompresi gambar otomatis (`ImageCompressionService`) dan validasi radius GPS kantor.
- **Pengajuan & Riwayat**: Pengajuan izin/sakit, koreksi presensi, pengajuan lembur, dan riwayat kehadiran harian.
- **REST API (Laravel Sanctum)**: Endpoint autentikasi dan operasional presensi untuk aplikasi mobile.

### Pemeliharaan Storage Otomatis
- Kompresi otomatis foto presensi saat upload.
- Command Artisan `PruneOldAttendancePhotos` untuk membersihkan foto presensi lama (> 1 tahun) agar storage tetap efisien.

## Teknologi yang Digunakan

- **Backend**: PHP ^8.3, Laravel Framework ^13.17, Laravel Sanctum ^4.0
- **PDF Export**: `barryvdh/laravel-dompdf` ^3.1
- **Frontend**: Blade, Tailwind CSS ^4.0, Vite ^8.0, Chart.js ^4.6, Leaflet ^1.9
- **Testing**: PHPUnit ^12.5

## Instalasi Lokal

1. **Clone repository**
   ```bash
   git clone https://github.com/zaqieessss/preasence.git
   cd preasence
   ```

2. **Install dependensi PHP & Node.js**
   ```bash
   composer install
   npm install
   ```

3. **Konfigurasi environment**
   ```bash
   cp .env.example .env
   php artisan key:generate
   ```
   Sesuaikan konfigurasi database (`DB_*`), mail (`MAIL_*`), serta kredensial Firebase (jika menggunakan FCM) di file `.env`.

4. **Migrasi database & storage link**
   ```bash
   php artisan migrate --seed
   php artisan storage:link
   ```

5. **Build aset frontend & jalankan server**
   ```bash
   npm run build
   php artisan serve
   ```
   Atau gunakan mode pengembangan:
   ```bash
   npm run dev
   ```

## Menjalankan Pengujian

```bash
php artisan test
```

## Lisensi

Proyek ini menggunakan lisensi [MIT](https://opensource.org/licenses/MIT).
