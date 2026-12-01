# PT INDOSAKTI SEJATI

### Sistem Operasional Event Sampling

\<p align="center">
&#x20; \<img src="public/images/logo/indosakti-logo.webp" alt="Indosakti Logo" width="280">
\</p>

\<p align="center">
&#x20; \<strong>Integrated Event & Operational Management System\</strong>
&#x20; \<br>
&#x20; Digital Platform for Event Planning, Team Coordination, Warehouse & Operational Management.
\</p>

\<p align="center">
&#x20; \<img src="[https://img.shields.io/badge/Laravel-Backend-FF2D20?logo=laravel&logoColor=white](https://img.shields.io/badge/Laravel-Backend-FF2D20?logo=laravel\&logoColor=white)" alt="Laravel">
&#x20; \<img src="[https://img.shields.io/badge/React-Frontend-61DAFB?logo=react&logoColor=black](https://img.shields.io/badge/React-Frontend-61DAFB?logo=react\&logoColor=black)" alt="React">
&#x20; \<img src="[https://img.shields.io/badge/Inertia.js-Integration-9553E9](https://img.shields.io/badge/Inertia.js-Integration-9553E9)" alt="Inertia">
&#x20; \<img src="[https://img.shields.io/badge/MySQL-Database-4479A1?logo=mysql&logoColor=white](https://img.shields.io/badge/MySQL-Database-4479A1?logo=mysql\&logoColor=white)" alt="MySQL">
&#x20; \<img src="[https://img.shields.io/badge/PHP-Backend-777BB4?logo=php&logoColor=white](https://img.shields.io/badge/PHP-Backend-777BB4?logo=php\&logoColor=white)" alt="PHP">
\</p>

---

## Overview

**Sistem Operasional Event Sampling PT Indosakti Sejati** adalah aplikasi berbasis web yang dikembangkan untuk mengintegrasikan seluruh aktivitas operasional perusahaan dalam satu platform.

Aplikasi ini membantu pengelolaan event, perizinan, penjadwalan tim, distribusi barang, manajemen gudang, aktivitas kitchen, dokumentasi, hingga laporan operasional secara terpusat.

## Fungsi Aplikasi

- **Centralized Management** — Mengintegrasikan seluruh proses operasional perusahaan.
- **Operational Monitoring** — Memantau aktivitas dan perkembangan event.
- **Team Coordination** — Mengelola penjadwalan dan pembagian personel.
- **Inventory Control** — Mengontrol persediaan dan distribusi barang.
- **Digital Documentation** — Menyimpan dokumentasi dan laporan kegiatan.
- **Automated Reporting** — Mempermudah rekapitulasi data dan payroll.

## Fitur Utama

| Modul                | Fitur                                                          |
| -------------------- | -------------------------------------------------------------- |
| Dashboard            | Ringkasan aktivitas, target, event, dan monitoring operasional |
| Permitter            | FJP, perizinan, data lokasi, target, dan integrasi Dapodik     |
| PIC                  | Pengelolaan event, penjadwalan, pembagian tim, dan MRV         |
| Team                 | Jadwal kegiatan, dokumentasi foto, dan quick report            |
| Warehouse            | MRV, OMF, MRS, OMV, SC, stok, dan lot code                     |
| Kitchen              | Pencucian jug, pengolahan susu, SOP, dan dokumentasi           |
| Attendance & Payroll | Rekapitulasi shift dan perhitungan upah                        |
| Admin Event          | Administrasi, dokumentasi, dan laporan event                   |
| System Admin         | Pengelolaan pengguna, role, dan hak akses                      |

## Teknologi yang Digunakan

| Technology         | Description                             |
| ------------------ | --------------------------------------- |
| Laravel            | Backend Framework                       |
| PHP                | Backend Programming Language            |
| React.js           | Frontend Library                        |
| Inertia.js         | Backend & Frontend Integration          |
| MySQL              | Relational Database                     |
| Tailwind CSS / CSS | User Interface Styling                  |
| Vite               | Frontend Build Tool                     |
| Composer           | PHP Dependency Management               |
| Node.js & npm      | JavaScript Runtime & Package Management |
| Git & GitHub       | Version Control & Collaboration         |
| XAMPP              | Local Development Environment           |

## Instalasi

### 1. Clone Repository

```bash
git clone https://github.com/ibrhm487/pt-indosakti-sejati-system.git
```

### 2. Masuk ke Direktori Project

```bash
cd pt-indosakti-sejati-system
```

### 3. Install Dependencies

```bash
composer install
npm install
```

### 4. Konfigurasi Environment

```bash
cp .env.example .env
```

Untuk Windows CMD:

```cmd
copy .env.example .env
```

### 5. Generate Application Key

```bash
php artisan key:generate
```

### 6. Konfigurasi Database

Buat database MySQL melalui phpMyAdmin, kemudian sesuaikan konfigurasi `.env`:

```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=pt_indosakti_sejati
DB_USERNAME=root
DB_PASSWORD=
```

Sesuaikan nama database dan kredensial dengan konfigurasi lokal.

### 7. Jalankan Database Migration

```bash
php artisan migrate
```

Jika project menyediakan seeder:

```bash
php artisan db:seed
```

## Cara Menjalankan Aplikasi

Jalankan Apache dan MySQL melalui XAMPP.

**Terminal 1 — Laravel Backend**

```bash
php artisan serve
```

**Terminal 2 — React + Vite Frontend**

```bash
npm run dev
```

Buka aplikasi melalui browser:

```text
http://127.0.0.1:8000
```

### Production Build

Untuk membuat frontend production build:

```bash
npm run build
```

## Project Structure

```text
Pt.indosaktisejati/
│
├── app/
│   ├── Http/
│   │   ├── Controllers/
│   │   └── Middleware/
│   ├── Models/
│   └── Services/
│
├── database/
│   ├── migrations/
│   ├── seeders/
│   └── factories/
│
├── public/
│   └── images/
│
├── resources/
│   ├── css/
│   ├── js/
│   │   ├── Components/
│   │   ├── Layouts/
│   │   └── Pages/
│   └── views/
│
├── routes/
├── storage/
├── tests/
├── .env.example
├── composer.json
├── package.json
└── README.md
```

## Developer Workflow

```bash
# Get latest updates
git pull origin main

# Add changes
git add .

# Commit changes
git commit -m "Update system features"

# Push to GitHub
git push origin main
```

## Repository

\<p align="center">   \<a href="[https://github.com/ibrhm487/pt-indosakti-sejati-system](https://github.com/ibrhm487/pt-indosakti-sejati-system)">     \<strong>GitHub — PT Indosakti Sejati\</strong>   \</a> \</p>

---

\<p align="center">   \<strong>PT INDOSAKTI SEJATI\</strong>   \<br>   \<sub>Integrated Event & Operational Management System\</sub>   \<br>\<br>   \<sub>Developed to support digital transformation and operational efficiency.\</sub> \</p>
