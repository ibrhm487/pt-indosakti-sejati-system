# PT INDOSAKTI SEJATI
## Sistem Operasional Event Sampling
### Integrated Event & Operational Management System

![Laravel](https://img.shields.io/badge/Laravel-Framework-FF2D20?logo=laravel&logoColor=white)
![React](https://img.shields.io/badge/React-Frontend-61DAFB?logo=react&logoColor=black)
![Inertia](https://img.shields.io/badge/Inertia.js-Integration-9553E9)
![MySQL](https://img.shields.io/badge/MySQL-Database-4479A1?logo=mysql&logoColor=white)
![PHP](https://img.shields.io/badge/PHP-Backend-777BB4?logo=php&logoColor=white)
![Status](https://img.shields.io/badge/Status-Development-orange)

**Sistem Operasional Event Sampling PT Indosakti Sejati** merupakan aplikasi berbasis web yang dirancang untuk mengintegrasikan dan mengelola seluruh aktivitas operasional event sampling perusahaan dalam satu platform terpusat.

Sistem ini membantu perusahaan mengelola perencanaan event, perizinan lokasi, penjadwalan tim, distribusi barang, operasional gudang, aktivitas kitchen, dokumentasi lapangan, hingga pelaporan dan rekapitulasi operasional.

Aplikasi dikembangkan menggunakan Laravel sebagai backend, React sebagai frontend, Inertia.js sebagai penghubung backend dan frontend, serta MySQL sebagai database utama.

---

# 1. Daftar Isi

1. [Tentang Project](#2-tentang-project)
2. [Latar Belakang](#3-latar-belakang)
3. [Tujuan Pengembangan](#4-tujuan-pengembangan)
4. [Ruang Lingkup Sistem](#5-ruang-lingkup-sistem)
5. [Role dan Hak Akses](#6-role-dan-hak-akses)
6. [Modul dan Fitur Sistem](#7-modul-dan-fitur-sistem)
7. [Alur Operasional Sistem](#8-alur-operasional-sistem)
8. [Teknologi yang Digunakan](#9-teknologi-yang-digunakan)
9. [Arsitektur Sistem](#10-arsitektur-sistem)
10. [Struktur Project](#11-struktur-project)
11. [Persyaratan Sistem](#12-persyaratan-sistem)
12. [Instalasi dan Konfigurasi](#13-instalasi-dan-konfigurasi)
13. [Konfigurasi Database](#14-konfigurasi-database)
14. [Menjalankan Aplikasi](#15-menjalankan-aplikasi)
15. [Pengelolaan Database](#16-pengelolaan-database)
16. [Git dan Kolaborasi Tim](#17-git-dan-kolaborasi-tim)
17. [Keamanan Sistem](#18-keamanan-sistem)
18. [Deployment dan Infrastruktur](#19-deployment-dan-infrastruktur)
19. [Pemeliharaan Sistem](#20-pemeliharaan-sistem)
20. [Pengembangan Selanjutnya](#21-pengembangan-selanjutnya)
21. [Kontribusi](#22-kontribusi)
22. [Lisensi](#23-lisensi)

---

# 2. Tentang Project

| Informasi | Keterangan |
|---|---|
| Nama Project | Sistem Operasional Event Sampling |
| Perusahaan | PT Indosakti Sejati |
| Jenis Aplikasi | Web-Based Information System |
| Backend | Laravel |
| Frontend | React.js |
| Integration Layer | Inertia.js |
| Database | MySQL |
| Local Development | XAMPP |
| Database Management | phpMyAdmin |
| Version Control | Git & GitHub |
| Project Status | Development |

Project ini dikembangkan untuk mendukung digitalisasi proses operasional event sampling PT Indosakti Sejati melalui sistem informasi yang terintegrasi.

Sistem dirancang dengan pendekatan berbasis role agar setiap bagian perusahaan dapat mengakses fitur sesuai tanggung jawab dan kewenangannya.

# 3. Latar Belakang

Aktivitas operasional event sampling melibatkan beberapa bagian yang memiliki tanggung jawab berbeda, mulai dari perencanaan dan perizinan event, penugasan personel, persiapan kebutuhan barang, pengelolaan stok gudang, pengolahan kebutuhan kitchen, hingga pelaporan hasil kegiatan.

Proses yang tidak terintegrasi dapat menimbulkan beberapa permasalahan, seperti:

- Informasi jadwal event yang tersebar.
- Kesulitan memantau status perizinan.
- Ketidaksesuaian data kebutuhan dan ketersediaan barang.
- Kesulitan melakukan monitoring aktivitas tim.
- Rekapitulasi laporan yang membutuhkan waktu.
- Dokumentasi operasional yang tidak terpusat.
- Kesulitan melakukan penelusuran aktivitas dan perubahan data.

Oleh karena itu, sistem ini dikembangkan sebagai platform terintegrasi untuk membantu meningkatkan efektivitas, akurasi, transparansi, dan keterlacakan proses operasional perusahaan.

# 4. Tujuan Pengembangan

1. Mengintegrasikan seluruh proses operasional event sampling.
2. Mempermudah pengelolaan data perizinan dan jadwal event.
3. Meningkatkan koordinasi antara PIC, tim lapangan, gudang, dan kitchen.
4. Meminimalkan kesalahan pencatatan data operasional.
5. Mengotomatisasi perhitungan stok dan rekapitulasi payroll.
6. Menyediakan dokumentasi digital untuk aktivitas operasional.
7. Menyediakan laporan yang dapat digunakan untuk monitoring dan evaluasi perusahaan.

# 5. Ruang Lingkup Sistem

Sistem mencakup beberapa proses utama:

| No. | Ruang Lingkup | Deskripsi |
|---|---|---|
| 1 | Event Management | Pengelolaan perencanaan dan aktivitas event |
| 2 | Permit Management | Pengelolaan perizinan lokasi event |
| 3 | Team Management | Pengelolaan penjadwalan dan penugasan personel |
| 4 | Warehouse Management | Pengelolaan persediaan dan distribusi barang |
| 5 | Kitchen Management | Pengelolaan persiapan dan pencucian peralatan |
| 6 | Attendance & Payroll | Rekapitulasi kehadiran dan perhitungan upah |
| 7 | Documentation | Pengelolaan dokumentasi kegiatan |
| 8 | Reporting | Penyajian laporan operasional |

# 6. Role dan Hak Akses

Sistem menerapkan Role-Based Access Control (RBAC) untuk membatasi akses berdasarkan tanggung jawab pengguna.

| Role | Tanggung Jawab |
|---|---|
| System Admin | Mengelola konfigurasi sistem, pengguna, role, dan hak akses |
| Permitter | Mengelola perizinan lokasi dan pembuatan FJP |
| PIC | Mengelola jadwal event, pembagian tim, dan laporan operasional |
| Team | Melaksanakan kegiatan lapangan dan mengirim dokumentasi |
| Warehouse | Mengelola stok, penerimaan, pengeluaran, dan distribusi barang |
| Kitchen | Mengelola aktivitas pencucian, pengolahan, dan kesiapan peralatan |
| Admin Event | Mengelola administrasi, dokumentasi, dan laporan event |

## 6.1 System Admin

- Pengelolaan akun pengguna.
- Pengelolaan role dan hak akses.
- Pengaturan akses modul.
- Pengelolaan data master.
- Monitoring aktivitas sistem.
- Pengelolaan data referensi.

## 6.2 Permitter

- Membuat dan mengelola FJP (Formulir Jadwal Perencanaan).
- Mengelola data lokasi dan perizinan event.
- Memantau status persetujuan lokasi.
- Mengelola target event berdasarkan brand.
- Mencatat alasan pembatalan atau penolakan FJP.
- Memasukkan jumlah siswa versi sekolah.
- Mengintegrasikan atau memasukkan jumlah siswa versi Dapodik.
- Melihat selisih data jumlah siswa.

## 6.3 PIC

- Melihat jadwal FJP yang telah diproses Permitter.
- Mengelola pembagian dan penugasan anggota tim.
- Menentukan Team Leader dan SPG.
- Mengelola jadwal aktivitas tim.
- Membuat laporan kegiatan harian.
- Mengajukan MRV kepada gudang.
- Mengelola dokumentasi event.
- Melihat rekapitulasi target dan aktivitas event.

## 6.4 Team

- Melihat jadwal event yang diberikan PIC.
- Melihat informasi lokasi dan penugasan.
- Mengirim foto dokumentasi aktivitas.
- Membuat laporan kegiatan lapangan.
- Mengirim quick report.

## 6.5 Warehouse

- Menerima pengajuan kebutuhan barang dari PIC.
- Memproses dan menyetujui MRV.
- Mengelola barang masuk dan keluar.
- Mengelola stok berdasarkan lot code.
- Mengunggah dokumentasi transaksi barang.
- Melihat laporan persediaan.
- Memantau stok akhir.

## 6.6 Kitchen

- Mengelola aktivitas pencucian jug.
- Mencatat nomor atau identitas jug.
- Mengunggah foto dokumentasi pencucian.
- Mencatat aktivitas memasak susu berdasarkan SOP.
- Mencatat waktu pelaksanaan kegiatan.
- Melaporkan kesiapan 24 jug untuk kebutuhan operasional.

## 6.7 Admin Event

- Mengelola administrasi event.
- Mengakses dokumentasi kegiatan.
- Mengelola dokumen perizinan.
- Memantau quick report.
- Melihat laporan operasional.
- Mengakses catatan aktivitas sesuai kewenangan.

# 7. Modul dan Fitur Sistem

## 7.1 Dashboard

Dashboard menjadi pusat monitoring aktivitas operasional.

Informasi yang disajikan meliputi:

- Ringkasan aktivitas event.
- Status FJP.
- Informasi jadwal event.
- Rekap target.
- Informasi kegiatan operasional.
- Ringkasan stok gudang.
- Rekapitulasi laporan.
- Informasi aktivitas berdasarkan role.

## 7.2 FJP (Formulir Jadwal Perencanaan)

FJP merupakan modul untuk mengelola perencanaan event dan jadwal pelaksanaan.

Fitur:

- Pembuatan FJP.
- Pengelolaan data event.
- Penentuan brand dan target kuartal.
- Penentuan pembagian tim.
- Pengelolaan data lokasi.
- Status persetujuan.
- Catatan pembatalan atau penolakan.
- Perbandingan jumlah siswa sekolah dan Dapodik.

## 7.3 Team Scheduling

Modul untuk mengelola penugasan personel berdasarkan jadwal event.

Fitur:

- Pembagian Team 1, Team 2, dan seterusnya.
- Penentuan Team Leader.
- Penugasan anggota SPG.
- Penjadwalan berdasarkan FJP.
- Monitoring jadwal tim.

## 7.4 Warehouse Management

Modul pengelolaan persediaan dan distribusi barang.

Formulir operasional:

- MRV
- OMF
- MRS
- OMV
- SC

Fitur:

- Barang masuk.
- Barang keluar.
- Persetujuan pengeluaran barang.
- Pengurangan stok otomatis setelah transaksi disetujui.
- Pelacakan lot code.
- Dokumentasi transaksi.
- Rekapitulasi stok akhir.

## 7.5 Kitchen Management

Modul pengelolaan kebutuhan operasional kitchen.

Fitur:

- Pencatatan pencucian 24 jug.
- Identifikasi nomor jug.
- Dokumentasi foto kegiatan.
- Pencatatan proses memasak susu.
- Pencatatan waktu kegiatan.
- Pemeriksaan kesiapan peralatan.
- Laporan akhir kegiatan kitchen.

## 7.6 Attendance & Payroll

Modul rekapitulasi kehadiran dan perhitungan upah tim.

Fitur:

- Pencatatan kehadiran berdasarkan shift.
- Rekapitulasi jumlah shift.
- Perhitungan payroll otomatis.
- Pengaturan tarif upah.
- Rekapitulasi upah berdasarkan anggota tim.

Tarif default yang digunakan dalam konfigurasi awal adalah Rp125.000 per shift dan dapat disesuaikan berdasarkan kebijakan perusahaan.

Rumus perhitungan:

**Total Payroll = Jumlah Shift × Tarif per Shift**

## 7.7 Reporting & Documentation

Modul untuk mengelola hasil aktivitas operasional.

Fitur:

- Laporan kegiatan event.
- Dokumentasi foto.
- Quick report.
- Laporan gudang.
- Laporan kitchen.
- Rekapitulasi payroll.
- Riwayat aktivitas.

# 8. Alur Operasional Sistem

Alur utama operasional sistem melibatkan beberapa bagian yang saling terhubung.

```mermaid
flowchart TD
    A[Permitter] --> B[Pembuatan FJP]
    B --> C[Pengelolaan Perizinan]
    C --> D{Status FJP}
    D -->|Disetujui| E[PIC]
    D -->|Ditolak / Dibatalkan| F[Catatan Alasan]
    E --> G[Penjadwalan dan Pembagian Tim]
    G --> H[Tim Lapangan]
    E --> I[Pengajuan MRV]
    I --> J[Warehouse]
    J --> K[Persetujuan dan Distribusi Barang]
    K --> L[Pelaksanaan Event]
    L --> M[Dokumentasi dan Quick Report]
    L --> N[Kitchen]
    M --> O[Admin Event]
    N --> O
    O --> P[Laporan Operasional]
```

### Penjelasan Alur

1. Permitter membuat FJP dan mengelola perizinan lokasi.
2. FJP yang disetujui diteruskan ke PIC.
3. PIC mengatur jadwal dan pembagian anggota tim.
4. PIC mengajukan kebutuhan barang melalui MRV.
5. Warehouse memproses pengajuan dan melakukan pengeluaran barang setelah persetujuan.
6. Tim melaksanakan kegiatan event dan mengirim dokumentasi.
7. Kitchen mengelola persiapan dan kebutuhan peralatan.
8. Admin Event mengelola dokumentasi dan laporan.
9. Sistem menyediakan data rekapitulasi untuk monitoring operasional.

# 9. Teknologi yang Digunakan

| Teknologi | Fungsi |
|---|---|
| Laravel | Backend framework |
| PHP | Bahasa pemrograman backend |
| React.js | Pengembangan antarmuka pengguna |
| Inertia.js | Integrasi backend dan frontend |
| MySQL | Database relasional |
| phpMyAdmin | Pengelolaan database |
| HTML5 | Struktur halaman |
| CSS3 | Styling antarmuka |
| JavaScript | Interaksi frontend |
| Vite | Build tool frontend |
| Git | Version control |
| GitHub | Repository dan kolaborasi |
| XAMPP | Local development environment |
| VS Code | Code editor |

# 10. Arsitektur Sistem

Sistem menggunakan pendekatan Laravel + Inertia.js + React dengan database MySQL.

```mermaid
flowchart TB
    U[Pengguna / Browser]
    F[React.js Frontend]
    I[Inertia.js]
    L[Laravel Backend]
    M[Middleware & RBAC]
    C[Controller]
    S[Service / Business Logic]
    R[Model / Eloquent ORM]
    D[(MySQL Database)]
    ST[Storage / Dokumentasi]

    U --> F
    F <--> I
    I <--> L
    L --> M
    M --> C
    C --> S
    S --> R
    R <--> D
    L <--> ST
```

### Komponen Arsitektur

**Frontend Layer**
- React.js.
- Komponen antarmuka.
- Dashboard dan formulir.
- Interaksi pengguna.

**Integration Layer**
- Inertia.js.
- Pengiriman data antara Laravel dan React.
- Navigasi halaman tanpa memerlukan API terpisah untuk setiap halaman.

**Backend Layer**
- Laravel.
- Routing.
- Controller.
- Middleware.
- Validasi.
- Business logic.
- Authentication dan authorization.

**Data Layer**
- MySQL.
- Laravel Eloquent ORM.
- Database migration.
- Database seeder.

**Storage Layer**
- Penyimpanan foto dokumentasi.
- Penyimpanan dokumen operasional.
- File pendukung kegiatan.

# 11. Struktur Project

Struktur direktori utama aplikasi Laravel:

```text
Pt.indosaktisejati/
│
├── app/
│   ├── Http/
│   │   ├── Controllers/
│   │   └── Middleware/
│   ├── Models/
│   ├── Providers/
│   └── Services/
│
├── bootstrap/
│
├── config/
│
├── database/
│   ├── migrations/
│   ├── seeders/
│   └── factories/
│
├── public/
│
├── resources/
│   ├── css/
│   ├── js/
│   │   ├── Components/
│   │   ├── Layouts/
│   │   ├── Pages/
│   │   └── app.jsx
│   └── views/
│
├── routes/
│   ├── web.php
│   └── console.php
│
├── storage/
│
├── tests/
│
├── .env.example
├── .gitignore
├── artisan
├── composer.json
├── package.json
├── vite.config.js
└── README.md
```

Catatan: Struktur tersebut merupakan gambaran direktori utama. Susunan folder aktual dapat berbeda mengikuti implementasi project.

# 12. Persyaratan Sistem

Sebelum melakukan instalasi, pastikan perangkat sudah memiliki:

| Software | Kegunaan |
|---|---|
| PHP | Menjalankan Laravel |
| Composer | Mengelola dependency PHP |
| Node.js dan npm | Dependency dan build frontend |
| MySQL | Database |
| XAMPP | Web server lokal dan MySQL |
| Git | Version control |
| Visual Studio Code | Pengembangan aplikasi |
| Browser | Mengakses aplikasi |

Versi PHP, Node.js, dan dependency lainnya harus disesuaikan dengan kebutuhan yang tercantum dalam `composer.json`, `package.json`, dan konfigurasi project.

# 13. Instalasi dan Konfigurasi

## 13.1 Clone Repository

Buka terminal dan jalankan:

```bash
git clone https://github.com/ibrhm487/pt-indosakti-sejati-system.git
```

Masuk ke folder project:

```bash
cd pt-indosakti-sejati-system
```

## 13.2 Install Dependency Laravel

```bash
composer install
```

## 13.3 Install Dependency Frontend

```bash
npm install
```

## 13.4 Konfigurasi Environment

Salin file environment:

Windows CMD:

```cmd
copy .env.example .env
```

Linux / macOS:

```bash
cp .env.example .env
```

## 13.5 Generate Application Key

```bash
php artisan key:generate
```

## 13.6 Konfigurasi Database

Buat database baru melalui phpMyAdmin.

Nama database:

```text
pt_indosakti_sejati
```

Sesuaikan konfigurasi `.env`:

```env
APP_NAME="PT Indosakti Sejati"
APP_ENV=local
APP_KEY=
APP_DEBUG=true
APP_URL=http://127.0.0.1:8000

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=pt_indosakti_sejati
DB_USERNAME=root
DB_PASSWORD=
```

Sesuaikan username dan password dengan konfigurasi MySQL lokal.

## 13.7 Menjalankan Migration

```bash
php artisan migrate
```

Jika project memiliki seeder yang diperlukan:

```bash
php artisan db:seed
```

Jangan menjalankan `migrate:fresh` pada database yang berisi data penting karena perintah tersebut menghapus tabel sebelum membuat ulang skema.

# 14. Konfigurasi Database

Database menggunakan MySQL sebagai sistem manajemen basis data relasional.

Pengelolaan database dilakukan melalui Laravel Migration dan Eloquent ORM.

Database mencakup kebutuhan data seperti:

- Pengguna dan hak akses.
- Data event.
- FJP.
- Perizinan.
- Data lokasi.
- Data brand dan target.
- Penjadwalan tim.
- Data kehadiran.
- Transaksi gudang.
- Data stok dan lot code.
- Aktivitas kitchen.
- Dokumentasi.
- Laporan operasional.

Untuk melihat struktur database:

1. Jalankan Apache dan MySQL melalui XAMPP.
2. Buka `http://localhost/phpmyadmin`.
3. Pilih database `pt_indosakti_sejati`.
4. Periksa tabel dan relasi yang telah dibuat.

Nama database pada contoh instalasi dapat disesuaikan dengan konfigurasi project.

# 15. Menjalankan Aplikasi

Jalankan backend Laravel:

```bash
php artisan serve
```

Jalankan frontend Vite pada terminal baru:

```bash
npm run dev
```

Akses aplikasi melalui:

```text
http://127.0.0.1:8000
```

Pastikan Apache dan MySQL XAMPP aktif apabila menggunakan konfigurasi database lokal XAMPP.

Untuk membuat build frontend:

```bash
npm run build
```

# 16. Pengelolaan Database

Beberapa perintah Laravel yang digunakan dalam pengelolaan database:

| Perintah | Fungsi |
|---|---|
| `php artisan migrate` | Menjalankan migration |
| `php artisan migrate:status` | Melihat status migration |
| `php artisan db:seed` | Menjalankan seeder |
| `php artisan make:model NamaModel -m` | Membuat model dan migration |
| `php artisan make:controller NamaController` | Membuat controller |
| `php artisan optimize:clear` | Membersihkan cache optimasi |
| `php artisan storage:link` | Membuat symbolic link storage |

# 17. Git dan Kolaborasi Tim

Project menggunakan Git dan GitHub sebagai sistem version control untuk mendukung kolaborasi antar developer.

Repository:

https://github.com/ibrhm487/pt-indosakti-sejati-system

## 17.1 Mengambil Perubahan Terbaru

```bash
git pull origin main
```

## 17.2 Melihat Status Project

```bash
git status
```

## 17.3 Menambahkan Perubahan

```bash
git add .
```

## 17.4 Membuat Commit

```bash
git commit -m "Update fitur sistem"
```

## 17.5 Mengirim Perubahan ke GitHub

```bash
git push origin main
```

## 17.6 Alur Kolaborasi

```mermaid
flowchart TD
    A[GitHub Repository] --> B[Developer Clone / Pull]
    B --> C[Pengembangan Fitur]
    C --> D[Git Add]
    D --> E[Git Commit]
    E --> F[Git Push]
    F --> G[Repository Terbaru]
    G --> B
```

Rekomendasi kolaborasi:

- Lakukan pull sebelum memulai pekerjaan.
- Gunakan branch terpisah untuk fitur baru.
- Gunakan commit message yang deskriptif.
- Hindari mengedit file yang sama secara bersamaan tanpa koordinasi.
- Lakukan review sebelum perubahan digabungkan ke branch utama.
- Jangan mengunggah file `.env`, password, atau credential.

# 18. Keamanan Sistem

Keamanan merupakan bagian penting dalam pengembangan aplikasi operasional perusahaan.

Aspek keamanan yang perlu diterapkan:

1. **Authentication:** Memastikan pengguna telah login sebelum mengakses sistem.
2. **Authorization:** Membatasi akses berdasarkan role pengguna.
3. **Middleware:** Melindungi halaman dan proses berdasarkan hak akses.
4. **Validation:** Melakukan validasi seluruh input pengguna.
5. **CSRF Protection:** Melindungi formulir dari serangan Cross-Site Request Forgery.
6. **Password Security:** Menyimpan password menggunakan hashing.
7. **Environment Security:** Menyimpan konfigurasi sensitif dalam `.env`.
8. **File Upload Security:** Membatasi tipe, ukuran, dan validasi file.
9. **Database Backup:** Melakukan pencadangan database secara berkala.
10. **Audit Trail:** Menyimpan riwayat aktivitas penting pengguna.

# 19. Deployment dan Infrastruktur

Pada tahap pengembangan, aplikasi dijalankan menggunakan local server XAMPP dan database MySQL.

Untuk implementasi di lingkungan perusahaan, sistem direncanakan menggunakan server internal dengan akses melalui internet secara aman.

Gambaran infrastruktur yang direncanakan:

```mermaid
flowchart TD
    A[Pengguna Perusahaan]
    B[Internet]
    C[HTTPS / SSL]
    D[Server Application]
    E[Laravel + React]
    F[(MySQL Database)]
    G[File Storage]
    H[Backup Server]

    A --> B
    B --> C
    C --> D
    D --> E
    E <--> F
    E <--> G
    F --> H
    G --> H
```

Komponen infrastruktur yang perlu dipersiapkan:

- Server aplikasi.
- Server atau layanan database.
- Domain perusahaan.
- HTTPS dan SSL.
- Firewall.
- Pengaturan akses pengguna.
- Penyimpanan dokumentasi.
- Backup database dan file.
- Monitoring server.
- Mekanisme deployment dan rollback.

**Catatan:** Deployment ke server perusahaan masih merupakan tahap implementasi lanjutan dan perlu disesuaikan dengan infrastruktur serta kebijakan keamanan PT Indosakti Sejati.

# 20. Pemeliharaan Sistem

Pemeliharaan dilakukan untuk menjaga stabilitas, keamanan, dan ketersediaan aplikasi.

Aktivitas pemeliharaan meliputi:

| Aktivitas | Tujuan |
|---|---|
| Database Backup | Melindungi data operasional |
| Monitoring Server | Memantau performa aplikasi |
| Log Monitoring | Mengidentifikasi kesalahan |
| Security Update | Memperbarui keamanan sistem |
| Dependency Update | Menjaga kompatibilitas library |
| Database Optimization | Menjaga performa query |
| Testing | Memastikan fitur berjalan sesuai kebutuhan |
| Documentation Update | Menjaga dokumentasi tetap relevan |

# 21. Pengembangan Selanjutnya

Pengembangan sistem dapat dilakukan secara bertahap berdasarkan kebutuhan operasional perusahaan.

Rencana pengembangan:

- Integrasi Dapodik yang lebih komprehensif.
- Pengembangan dashboard analitik.
- Pengembangan laporan operasional yang lebih lengkap.
- Pengembangan notifikasi aktivitas.
- Pengembangan monitoring event secara real-time.
- Penyempurnaan sistem dokumentasi digital.
- Pengembangan fitur ekspor laporan PDF dan Excel.
- Implementasi deployment server perusahaan.
- Penguatan audit trail dan monitoring keamanan.
- Optimalisasi performa database.

# 22. Kontribusi

Project ini dikembangkan untuk mendukung digitalisasi proses operasional PT Indosakti Sejati.

Kontributor dapat melakukan pengembangan melalui repository GitHub dengan memperhatikan standar pengembangan dan koordinasi tim.

Repository:

https://github.com/ibrhm487/pt-indosakti-sejati-system

Alur kontribusi:

1. Clone repository.
2. Buat branch pengembangan.
3. Implementasikan perubahan.
4. Lakukan pengujian.
5. Commit perubahan.
6. Push branch ke GitHub.
7. Ajukan Pull Request untuk proses review.

# 23. Lisensi

Project ini merupakan sistem informasi internal yang dikembangkan untuk kebutuhan operasional PT Indosakti Sejati.

Penggunaan, distribusi, modifikasi, dan publikasi source code perlu mengikuti persetujuan serta kebijakan perusahaan.

---

**PT INDOSAKTI SEJATI**  
*Integrated Event & Operational Management System*

Digitalisasi proses operasional untuk meningkatkan efektivitas, akurasi, transparansi, dan integrasi pengelolaan event sampling perusahaan.

Repository: https://github.com/ibrhm487/pt-indosakti-sejati-system
