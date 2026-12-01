# Dokumentasi Sistem — PT INDOSAKTI SEJATI

**Nama sistem:** Event Operations Management System (Sistem Operasional Event)
**Perusahaan:** PT Indosakti Sejati
**Jenis:** Aplikasi internal berbasis web (multi-role)
**Tanggal pembaruan:** 28 November 2026

Dokumen ini menjelaskan seluruh modul, menu per peran (role), fungsi tiap menu, alur kerja, status, serta fitur lintas sistem yang tersedia di aplikasi.

---

## 1. Ringkasan Sistem

Sistem ini mengelola operasional event secara menyeluruh, mulai dari FJP reguler dan non-reguler, perizinan, pembagian tim, penugasan lapangan, laporan cepat (quick report), laporan dokumen dan aktivitas, laporan event, absensi, penggajian shift, hingga pengelolaan gudang (stok, permintaan barang, barang masuk/keluar, retur) dan operasional dapur (kitchen untuk event JUG). Fitur tambahan meliputi laporan gabungan tim per tanggal, jadwal tim dan kitchen, inventaris peralatan kitchen beserta riwayat perpindahan, serta ringkasan dashboard sesuai peran dan sumber data modul.

Alur operasional utama:

```
Permitter (FJP) → PIC (verifikasi, penugasan tim) → Tim Lapangan & Gudang
      → Kitchen (bila event JUG) → Admin Event (verifikasi laporan & tutup event)
```

Prinsip utama:

- **Berbasis peran (RBAC).** Setiap aksi sensitif diperiksa di server menggunakan slug izin (`permission`).
- **Multi-role.** Satu akun dapat memiliki beberapa peran. Saat login pengguna memilih peran aktif; navigasi dan ruang kerja mengikuti peran aktif tersebut.
- **Berbasis event.** Hampir seluruh data operasional (FJP, tim, laporan, absensi, gudang, kitchen) terhubung ke satu event.
- **Berbasis brand.** Data event, target kuartal, dan ringkasan dapat difilter/dikelompokkan per brand.
- **Audit trail.** Aksi penting dicatat pada audit log.

---

## 2. Teknologi

| Komponen | Teknologi |
|---|---|
| Backend | Laravel 13, PHP 8.4 |
| Frontend | React 19 + TypeScript, Inertia.js v3 |
| Styling | Tailwind CSS v4 |
| Build | Vite 8 |
| Database | Relasional (MySQL/PostgreSQL sesuai konfigurasi) |
| Penyimpanan berkas | Laravel Storage (dokumen, foto, lampiran; bersifat privat) |

---

## 3. Peran (Role) dan Hak Akses

### 3.1 Daftar Peran

| Slug | Nama | Fokus |
|---|---|---|
| `developer` | Developer | Akses teknis penuh seluruh modul dan administrasi |
| `system_admin` | System Administrator | Administrasi sistem: pengguna, master data, audit |
| `permitter` | Permitter | Membuat/mengelola FJP dan mengubah status FJP |
| `pic` | PIC | Koordinator FJP, penugasan tim, kesiapan operasional |
| `team` | Tim | Eksekutor lapangan: absensi dan laporan |
| `warehouse` | Gudang | Stok, MRV, barang masuk/keluar, retur |
| `kitchen` | Kitchen | Tugas dapur/JUG untuk event yang membutuhkan |
| `admin_event` | Admin Event | Verifikasi laporan dan penutupan event (bukan super admin) |

### 3.2 Konsep Peran Aktif

- Akun dapat memiliki lebih dari satu peran.
- Setelah kredensial valid, pengguna dengan beberapa peran memilih **peran aktif** (`/login/role`).
- Peran aktif menentukan **navigasi sidebar**, **ruang kerja**, dan sebagian **pembatasan data** (mis. PIC hanya melihat event yang menjadi tanggung jawabnya).
- Izin efektif pengguna adalah gabungan izin dari seluruh peran yang dimiliki, sehingga visibilitas menu juga difilter berdasarkan izin.

### 3.3 Matriks Izin per Peran

| Modul | slug izin | developer | system_admin | permitter | pic | team | warehouse | kitchen | admin_event |
|---|---|:--:|:--:|:--:|:--:|:--:|:--:|:--:|:--:|
| Dashboard | `dashboard.view` | v | v | v | v | v | v | v | v |
| Event | `events.view` | v | v | v | v | v | v | v | v |
| Event | `events.create` | v | v |  | v |  |  |  |  |
| Event | `events.update` | v | v |  | v |  |  |  |  |
| Event | `events.delete` | v | v |  | v |  |  |  |  |
| Event | `events.assign_team` | v | v |  | v |  |  |  |  |
| Event | `events.close` | v | v |  |  |  |  |  | v |
| FJP | `fjp.view` | v | v | v | v |  |  |  | v |
| FJP | `fjp.create` | v | v | v | v |  |  |  |  |
| FJP | `fjp.update` | v | v | v | v |  |  |  |  |
| FJP | `fjp.status.update` | v | v | v | v |  |  |  |  |
| FJP | `fjp.delete` | v | v | v |  |  |  |  |  |
| FJP | `fjp.assign_team_members` | v | v |  | v |  |  |  |  |
| Jadwal Tim | `team_schedules.view` | v | v | v | v |  |  |  | v |
| Jadwal Tim | `team_schedules.manage` | v | v | v |  |  |  |  |  |
| Jadwal Tim | `team_schedules.assign_members` | v | v |  | v |  |  |  |  |
| Lokasi | `venues.view` | v | v | v | v |  |  |  |  |
| Lokasi | `venues.approve` | v | v |  | v |  |  |  |  |
| Perizinan | `permits.view` | v | v |  |  |  |  |  |  |
| Perizinan | `permits.create` | v | v |  |  |  |  |  |  |
| Perizinan | `permits.update` | v | v |  |  |  |  |  |  |
| Perizinan | `permits.approve` | v | v |  |  |  |  |  |  |
| Perizinan | `permits.reject` | v | v |  |  |  |  |  |  |
| Target | `targets.manage` | v | v | v |  |  |  |  |  |
| Gudang | `warehouse.view` | v | v |  | v |  | v |  |  |
| Gudang | `warehouse.manage` | v | v |  |  |  | v |  |  |
| Gudang | `warehouse.request` | v | v | v | v |  | v |  |  |
| Gudang | `warehouse.approve` | v | v |  |  |  | v |  |  |
| Gudang | `warehouse.issue` | v | v |  |  |  | v |  |  |
| Gudang | `warehouse.return` | v | v |  |  |  | v |  |  |
| Kitchen | `kitchen.view` | v | v |  | v | v |  | v |  |
| Kitchen | `kitchen.manage` | v | v |  |  |  |  | v |  |
| Laporan | `reports.view` | v | v |  | v | v |  |  | v |
| Laporan | `reports.create` | v | v |  | v | v |  |  |  |
| Laporan | `reports.verify` | v | v |  |  |  |  |  | v |
| Laporan | `reports.revision` | v | v |  |  |  |  |  | v |
| Quick Report | `quick_reports.view` | v | v |  | v | v |  |  | v |
| Quick Report | `quick_reports.create` | v | v |  |  | v |  |  |  |
| Laporan Dokumen | `document_reports.view` | v | v |  |  | v |  |  | v |
| Laporan Dokumen | `document_reports.create` | v | v |  |  | v |  |  |  |
| Laporan Dokumen | `document_reports.review` | v | v |  |  |  |  |  | v |
| Laporan Activity | `activity_reports.view` | v | v |  |  | v |  |  | v |
| Laporan Activity | `activity_reports.create` | v | v |  |  | v |  |  |  |
| Laporan Activity | `activity_reports.review` | v | v |  |  |  |  |  | v |
| Laporan Tim | `team_reports.view` | v | v |  | v |  |  |  | v |
| Laporan Kitchen | `kitchen_reports.view` | v | v |  | v |  |  |  | v |
| Catatan PIC | `pic_team_notes.manage` | v | v |  | v |  |  |  |  |
| Absensi | `attendance.view` | v | v |  | v | v |  |  | v |
| Absensi | `attendance.create` | v | v |  | v | v |  |  |  |
| Absensi | `attendance.manage` | v | v |  | v |  |  |  |  |
| Absensi | `attendance.payroll` | v | v |  | v |  |  |  | v |
| Admin | `admin.users.manage` | v | v |  |  |  |  |  |  |
| Admin | `admin.personnel.manage` | v | v |  |  |  |  |  |  |
| Admin | `admin.roles.manage` | v | v |  |  |  |  |  |  |
| Admin | `admin.settings.manage` | v | v |  |  |  |  |  |  |
| Admin | `admin.audit.view` | v | v |  |  |  |  |  |  |
| Admin | `admin.system.view` | v | v |  |  |  |  |  |  |
| Admin | `admin.logs.view` | v | v |  |  |  |  |  |  |

> `developer` dan `system_admin` memiliki wildcard `*` (semua izin).

---

## 4. Menu dan Fungsi per Peran

Nama menu di bawah mengikuti implementasi sidebar (`resources/js/lib/nav.tsx`).

### 4.1 Developer

| Grup | Menu | Fungsi |
|---|---|---|
| — | Dashboard | KPI operasional, tren, target, dengan cakupan sesuai izin dan filter |
| Operasional | Event (submenu per brand) | Daftar, kalender, kelola event dan detail |
| Operasional | FJP | FJP reguler/non-reguler, status, Dapodik, lampiran dan jadwal tim |
| Operasional | Verifikasi & Perizinan | Verifikasi venue/perizinan serta pengelolaan izin |
| Operasional | Tim & Lapangan | Pembagian tim, Quick Report dan absensi |
| Operasional | Laporan | Laporan event, rekap harian dan ekspor |
| Operasional | Gudang | Produk dan alur stok; beberapa ringkasan tersedia melalui halaman terkait |
| Data & Sistem | Master & Administrasi | Lokasi, data master, target, pengguna, personel, role, pengaturan, audit, kesehatan dan log |

### 4.2 System Administrator

Navigasi dan hak akses sistem sama dengan Developer melalui izin wildcard. Penekanan peran berada pada administrasi: pengguna, personel, role & izin, master data, pengaturan, audit log, kesehatan sistem, dan log aplikasi.

### 4.3 Permitter

| Grup | Menu | Fungsi |
|---|---|---|
| — | Dashboard | Ringkasan sesuai role dan filter |
| Permitter | FJP | Data FJP reguler dan FJP non-reguler |
| Permitter | Target Quartal | Mengelola target kuartal |
| Permitter | Permintaan Sampling | Membuat permintaan stok (MRV) |

Fitur utama permitter pada FJP:
- Membuat dan mengubah FJP reguler maupun non-reguler serta mengubah statusnya sesuai izin.
- Mengelola data sekolah/lokasi, tanggal, target, jumlah siswa, catatan, koordinat, dan lampiran.
- Status FJP: Plan, Confirm, Cancel, Reschedule, Done.
- Mengunggah lampiran FJP.
- Sinkronisasi data sekolah dari Dapodik (cari nama sekolah / NPSN).
- Mengelola jadwal/pembagian tim melalui fasilitas yang diberikan izin `team_schedules.manage`.

### 4.4 PIC

| Grup | Menu | Fungsi |
|---|---|---|
| — | Dashboard | Ringkasan FJP, status penugasan tim, laporan dan tren |
| Ruang Kerja PIC | Laporan Tim | Quick Report, laporan dokumen/activity dan lampirannya per tanggal |
| Ruang Kerja PIC | Laporan Kitchen | Laporan kitchen serta foto berdasarkan jenis/tanggal |
| Ruang Kerja PIC | FJP | FJP reguler dan FJP non-reguler |
| Ruang Kerja PIC | Catatan PIC | Catatan jadwal/penugasan |
| Ruang Kerja PIC | Form Permintaan | Membuat permintaan stok (MRV) |

PIC dapat melihat Quick Report tim melalui detail terkait maupun menu **Laporan Tim**. Hak akses menu dan data tetap mengikuti izin.

### 4.5 Tim (Team)

| Grup | Menu | Fungsi |
|---|---|---|
| Laporan | Quick Report | Membuat dan melihat laporan cepat |
| Laporan | Laporan Dokumen | Membuat dokumentasi venue dan mengelola foto |
| Laporan | Laporan Activity | Mengirim laporan aktivitas dan mengelola foto |
| Operasional | Dashboard / jadwal | Ringkasan FJP yang ditugaskan kepada akun tim |
| Operasional | Absensi | Check-in/check-out dan bukti absensi sesuai izin |

Fitur tim:
- Melihat detail jadwal dan event yang ditugaskan.
- Membuat quick report: tanggal/jam aktivitas, target & realisasi sampling/penjualan, paket booth/toko, catatan pembelajaran, unggah foto/video.
- Membuat laporan dokumen dan aktivitas, mengunggah serta mengganti/menghapus foto laporan sendiri sesuai izin.
- Absensi: unggah bukti foto pra-keberangkatan, check-in, check-out.
- Akun Tim 1–Tim 10 hanya melihat kelompok FJP yang cocok dengan identitas timnya pada dashboard; kelompok tim lain tidak ditampilkan.

### 4.6 Warehouse (Gudang)

| Grup | Menu | Fungsi |
|---|---|---|
| — | Dashboard | Ringkasan SKU, stok menipis/habis, dan permintaan MRV |
| Gudang / Warehouse | Produk | CRUD produk, SKU, kategori, satuan, stok minimum, konversi JUG |
| Gudang / Warehouse | Venue Akan Berjalan | Persiapan venue untuk FJP yang akan dilaksanakan |
| Gudang / Warehouse | Permintaan Masuk / MRV | Daftar & pembuatan permintaan stok, approval, issue |
| Gudang / Warehouse | Barang Masuk / MRS | Penerimaan barang (slip), nomor, foto |
| Gudang / Warehouse | Barang Keluar / OMF | Pengeluaran barang, nomor, detail |
| Gudang / Warehouse | MIOS | Monitoring stok/inventori |

Halaman tambahan yang dapat diakses (di luar sidebar): Rekap Stok, Mutasi Stok, Kartu Stok per produk, Retur/Pengembalian, dan penyesuaian stok. Ringkasan stok pada dashboard menggunakan perhitungan status yang sama dengan halaman Rekap Stok.

### 4.7 Kitchen

| Grup | Menu | Fungsi |
|---|---|---|
| — | Dashboard | Status tugas kitchen dan pesan penyemangat harian |
| Dapur | Jadwal | Jadwal kitchen per tanggal dan akses cepat jadwal esok |
| Dapur | Dokumentasi | Laporan Cuci Peralatan dan Laporan Masak |
| Dapur | Peralatan | Stok, kondisi, lokasi, dan riwayat mutasi peralatan |

Fitur kitchen:
- Membuat tugas kitchen untuk event yang membutuhkan JUG.
- Mengubah status tugas: pending, confirmed, preparing, ready, dispatched, cancelled.
- Menambahkan dokumentasi cuci peralatan dan laporan masak, termasuk mengganti atau menghapus foto yang salah unggah.
- Melihat laporan masak dan cuci secara terpisah; foto dapat diunduh satu per satu atau sebagai arsip per tanggal/kategori.
- Mencatat jumlah, kondisi, dan lokasi peralatan serta melihat stok awal/akhir dan riwayat perpindahan/perubahan.

### 4.8 Admin Event

| Grup | Menu | Fungsi |
|---|---|---|
| — | Dashboard | KPI dan tren dari FJP, laporan dan event sesuai akses |
| Admin Event | Laporan Tim | Memantau dan mengunduh Quick Report, laporan dokumen dan activity |
| Admin Event | Laporan Kitchen | Melihat dan mengunduh laporan/foto kitchen |
| Admin Event | FJP | Melihat data FJP reguler dan non-reguler |
| Admin Event | Laporan Dokumen / Activity | Meninjau laporan dan lampiran dari Tim |
| Admin Event | Event (submenu per brand) | Melihat event dan menutup event |
| Admin Event | Rekap Harian / Laporan per Event / Riwayat Laporan | Memeriksa laporan event berdasarkan tanggal, event, atau riwayat |
| Admin Event | Tim / Absensi | Melihat pembagian tim dan absensi |

Tugas utama: meninjau kelengkapan laporan, memberikan verifikasi/revisi untuk laporan yang mendukung alur tersebut, mengunduh laporan terkait, dan menutup event (`events.close`).

---

## 5. Detail Modul dan Fitur

### 5.1 Autentikasi & Akun

- Login dua tahap: email + password, lalu pemilihan peran aktif (jika multi-role).
- Registrasi mandiri dinonaktifkan; akun dibuat oleh administrator.
- Lupa password & reset password melalui email.
- Verifikasi email, konfirmasi password, dan ganti password.
- Profil: ubah nama, email, nomor telepon, dan password; hapus akun.
- Logout.

### 5.2 Dashboard

- Filter brand dan rentang tanggal.
- Kartu statistik mengikuti sumber data dan izin peran:
  - Pengguna dengan izin `fjp.view` memperoleh total, Confirm, mendatang, selesai, dan Plan dari FJP reguler maupun non-reguler; indikator tim reguler belum lengkap hanya menghitung FJP reguler.
  - Peran tanpa izin FJP memperoleh ringkasan event sesuai cakupan aksesnya.
  - Laporan menunggu/revisi hanya ditampilkan untuk peran dengan izin `reports.view`.
  - Gudang memperoleh total SKU, stok menipis/habis, dan MRV menunggu. Perhitungan stok mengikuti status di Rekap Stok.
  - Kitchen memperoleh jumlah tugas per status, termasuk pending, confirmed, preparing, ready, dan dispatched.
  - Perizinan hanya ditampilkan untuk peran dengan izin `permits.view`.
- Tren bulanan menampilkan FJP atau event sesuai izin dan cakupan filter, serta mengecualikan data yang dibatalkan.
- Ringkasan target kuartal per brand (cups & shift) beserta persentase capaian ditampilkan pada dashboard operasional.
- Dashboard Kitchen menampilkan pesan penyemangat harian yang berubah otomatis setiap hari.
- Akun tim menampilkan grup FJP reguler Confirm yang ditugaskan kepada identitas tim tersebut; data tim lain tidak ditampilkan.
- Tidak ada lagi daftar Event Mendatang yang terpisah di dashboard; pemantauan memakai KPI dan menu masing-masing modul.

### 5.3 Brand & Brand Hub

- Konteks brand aktif dapat diubah (disimpan pada sesi).
- Halaman Brand Hub menampilkan statistik dan ringkasan event per brand.
- Submenu Event per brand pada sidebar.

### 5.4 Event

- Daftar event dengan pencarian (nama/kode), filter status, venue, tipe event, brand.
- Tampilan kalender bulanan.
- Pengelompokan event per brand.
- Buat/ubah/hapus event (sesuai izin).
- Status event: draft, planning, permission, team_assignment, warehouse_preparation, kitchen_preparation, ready, ongoing, completed, cancelled, dengan transisi status yang dibatasi.
- Detail event memiliki tab kontekstual:
  - Ringkasan
  - FJP & Perizinan
  - Tim & Absensi
  - MRV & Barang
  - Kitchen (bila event JUG/butuh dapur)
  - Laporan PIC
  - Foto & Dokumen
  - Quick Report
  - Riwayat Aktivitas (audit)
- Penutupan event oleh Admin Event/berwenang.
- Penugasan tim: tambah, ubah, hapus anggota tim pada event (ketua tim tidak boleh sama dengan SPG).

### 5.5 FJP (Formulir Jasa Pelaksanaan)

- FJP terdiri dari dua jenis yang tersedia di menu terpisah: **FJP Reguler** dan **FJP Non Reguler**.
- Daftar FJP dengan pencarian, filter periode, brand, dan status.
- Form reguler mencakup data sekolah/venue; FJP non-reguler mencakup nama venue kegiatan, alamat, wilayah, lokasi peta, tanggal, dan kebutuhan operasional.
- Data FJP juga mencakup brand, tanggal & waktu, target sampling, jumlah siswa, alamat/maps, catatan, dan lampiran sesuai jenisnya.
- Status FJP: **Plan, Confirm, Cancel, Reschedule, Done**.
- Quick Report school-sampling yang dikirim akan menandai event terkait dan FJP-nya sebagai `Done`.
- FJP **Confirm** digunakan sebagai dasar penjadwalan tim dan persiapan operasional.
- Edit inline untuk catatan, alamat, dan tautan peta.
- Sinkronisasi Dapodik: pencarian sekolah berdasarkan nama/NPSN dan penarikan jumlah siswa.
- Perbandingan jumlah siswa (input vs Dapodik).
- Unggah lampiran FJP.
- Generator jadwal tim (tersedia bagi PIC/admin dengan izin penugasan):
  - Pratinjau jadwal dari FJP reguler berstatus Confirm.
  - Simpan pembagian tim dan anggota tim per tanggal.
  - Buat gambar jadwal (PNG) dan bagikan/unduh.
- Target kuartal pada konteks FJP.

### 5.6 Dapodik

- Pencarian sekolah berdasarkan nama atau NPSN.
- Pengambilan detail sekolah (jumlah siswa, sumber data).
- Digunakan pada form FJP untuk mengisi jumlah siswa secara otomatis.

### 5.7 Venue / Lokasi & Verifikasi

- Master venue/sekolah: nama, NPSN, status sekolah, alamat, kota, provinsi, kontak.
- Pengajuan venue baru.
- Approval/rejection venue oleh PIC/berwenang.
- Halaman Verifikasi sebagai antrian gabungan verifikasi venue dan perizinan.

### 5.8 Perizinan

- Daftar perizinan dengan filter status.
- Pembuatan perizinan: event, venue, tenggat, penanggung jawab, catatan; nomor izin dibuat otomatis.
- Status perizinan: draft, submitted, pending, approved, rejected, cancelled dengan transisi yang dibatasi.
- Unggah dan unduh dokumen perizinan (privat).
- Alasan penolakan/revisi.

### 5.9 Target Kuartal

- Target per brand: jumlah cups dan jumlah shift per kuartal.
- Dua jalur akses: halaman target kuartal operasional dan halaman admin.
- Ringkasan capaian (aktual vs target) ditampilkan di dashboard.

### 5.10 Tim & Pembagian Tim

- **Jadwal Tim** adalah daftar jadwal mandiri yang tidak terhubung langsung ke FJP; jadwal memuat event/venue, tanggal, jam, ketua/anggota, peran, dan catatan.
- Secara terpisah, PIC dapat mengelompokkan FJP reguler berstatus Confirm untuk tanggal dan brand tertentu serta menetapkan tim/anggota.
- Hak pengelolaan anggota dan catatan mengikuti izin jadwal masing-masing; Admin Event dapat melihat jadwal.
- Dashboard akun Tim 1–Tim 10 membatasi daftar grup FJP Confirm pada identitas tim yang sesuai.
- Detail event menampilkan tab Tim & Absensi, Quick Report, Laporan PIC, dan data operasional terkait.
- Aturan: ketua tim tidak boleh sama dengan SPG.

### 5.11 Quick Report

- Dibuat oleh tim di lapangan.
- Data: tanggal & jam aktivitas, target dan realisasi sampling, target dan realisasi penjualan, paket booth/toko, pembelajaran/catatan, foto dan video.
- Daftar tugas/laporan, riwayat pribadi, dan halaman detail.
- Media dapat diunduh.
- Quick Report school-sampling yang dikirim akan menandai event terkait dan FJP-nya sebagai **Done**.
- **Catatan implementasi:** menu Quick Report di sidebar hanya untuk peran Tim. PIC melihat quick report melalui detail event (Pembagian Tim → Lihat Detail → tab Quick Report).

### 5.12 Laporan Event (Report)

- Pembuatan laporan event: target sampling, realisasi, kendala, catatan, unggah dokumen.
- Alur status: **draft → submitted → verified**, dengan **revision** bila perlu perbaikan.
- Aksi: simpan draft, submit, verifikasi, minta revisi (sesuai izin).
- Daftar laporan, laporan per event, dan rekap harian.
- Ekspor rekap harian ke CSV.
- Tab "Laporan PIC" pada detail event.

### 5.13 Absensi & Penggajian

- Absensi per event/personel dengan status: **planned, in_progress, completed, invalid**.
- Alur: buat absensi (planned), unggah bukti foto pra-keberangkatan, check-in (in_progress), check-out (completed).
- Durasi kerja dihitung dari check-in ke check-out.
- Koreksi absensi (ubah jam) dan invalidasi (status invalid) oleh pengelola.
- Kelayakan bayar: harus lengkap (check-in & check-out) dan tidak invalid.
- **Shift & Gaji**: rekap penggajian berdasarkan tarif shift; dapat difilter per event/personel.
- Pengaturan tarif shift oleh admin.

### 5.14 Gudang (Warehouse)

Submodul:

1. **Produk**
   - CRUD produk: nama, deskripsi, SKU, package SKU, tipe produk, brand, kategori, satuan, stok minimum, konversi JUG (sachet per jug), status aktif.
   - Stok awal melalui lot code & kuantitas.

2. **MRV (Permintaan Stok)**
   - Daftar permintaan, pembuatan satuan maupun massal (bulk).
   - Status: pending, approved, rejected, issued, returned, cancelled.
   - Aksi: approve, reject, issue (keluarkan stok).
   - Foto pendukung dan unduhan foto.
   - Nomor MRV dapat diperbarui.
   - Pembuatan MRV oleh PIC, Permitter, dan Warehouse.

3. **MRS (Barang Masuk / Penerimaan)**
   - Slip penerimaan barang, nomor penerimaan, detail item, foto.
   - Daftar dan detail penerimaan.

4. **OMF (Barang Keluar)**
   - Pencatatan pengeluaran barang, nomor OMF, detail item.
   - Daftar dan detail.

5. **Retur / Pengembalian**
   - Pencatatan pengembalian stok dari lapangan, foto bukti.

6. **Inventori**
   - **Rekap Stok**: ringkasan stok per produk.
   - **Mutasi Stok**: riwayat pergerakan stok.
   - **Kartu Stok**: riwayat per produk (masuk/keluar/saldo).
   - **Penyesuaian Stok**: koreksi stok manual (dengan izin kelola).
   - **MIOS**: monitoring inventori operasional.
   - Dashboard menampilkan total SKU, stok menipis, stok habis, dan MRV menunggu. Stok tersedia dihitung dari stok di tangan dikurangi stok yang direservasi.

### 5.15 Kitchen (Dapur & Higienitas)

- Tugas kitchen untuk event yang membutuhkan JUG.
- Status: **not_required, pending, confirmed, preparing, ready, dispatched, cancelled**.
- Dashboard Kitchen menampilkan jumlah tugas Menunggu, Dikonfirmasi, Disiapkan, Siap, dan Dikirim serta pesan penyemangat harian.
- **Jadwal** menampilkan FJP Confirm untuk tanggal yang dipilih; tanggal awalnya besok dan tersedia tombol menuju jadwal esok.
- Laporan bertahap:
  - **Washing** (pencucian) + foto.
  - **Cooking** (pemasakan) + foto.
  - **Ready** (siap) + foto.
- Dokumentasi **Laporan Cuci Peralatan** dan **Laporan Masak** dikelola terpisah dari laporan tahap JUG; foto dapat diganti atau dihapus.
- Menu Laporan Kitchen bagi PIC/Admin Event memisahkan foto cuci peralatan dan masak, menyediakan filter tanggal, unduhan satu foto atau ZIP per tanggal/kategori.
- **Peralatan** mencatat jumlah, kondisi dan lokasi; perubahan stok/kondisi/lokasi dicatat dalam riwayat mutasi dengan stok awal dan akhir.
- Tugas JUG dan laporan tahapannya juga dapat dilihat dari detail event sesuai izin.

### 5.16 Administrasi Sistem

| Modul | Fungsi |
|---|---|
| Pengguna | Daftar, buat, ubah, hapus akun; penetapan peran; status akun |
| Personel | Data personel: nama, kontak, dsb. (dipakai pada penugasan/absensi) |
| Role & Izin | CRUD peran dan pemetaan izin (khusus peran kustom) |
| Data Master | Brand, tipe event, venue, kategori produk |
| Pengaturan | Info perusahaan, tenggat laporan, ambang stok menipis |
| Tarif Shift | CRUD tarif shift untuk penggajian |
| Target Kuartal | Target cups & shift per brand |
| Audit Log | Riwayat aksi penting (aktor, aksi, entitas, perubahan) |
| Kesehatan Sistem | Status/konfigurasi aplikasi |
| Log Aplikasi | Penampil log dan unduh berkas log |

### 5.17 Dokumen & Lampiran

- Unggah dokumen ke penyimpanan privat.
- Pratinjau (preview) dan unduh dokumen.
- Hapus dokumen (sesuai izin).
- Unduh lampiran FJP, dokumen perizinan, foto absensi, foto MRV/MRS/retur, media kitchen, dan media quick report.
- Tersedia tab "Foto & Dokumen" pada detail event.

### 5.18 Laporan Tim, Dokumen, dan Activity

- Menu **Laporan Tim** ditujukan untuk PIC dan Admin Event; ringkasan menggabungkan Quick Report, Laporan Dokumen, dan Laporan Activity berdasarkan tanggal.
- Detail laporan mencantumkan tanggal/jam unggah, jenis laporan, venue/kegiatan, anggota tim, nama akun dan email akun pengunggah, rincian, serta nama berkas.
- Data dapat difilter per tanggal, diunduh sebagai CSV, dan lampiran dapat diunduh satu per satu atau sebagai ZIP berdasarkan tanggal.
- **Laporan Dokumen** dan **Laporan Activity** dibuat oleh akun Tim, memuat venue, anggota dan peran anggota, foto, serta video opsional.
- Tim mengelola laporan sendiri. PIC dan Admin Event yang memiliki izin review dapat melihat laporan sesuai cakupan izinnya.
- Berkas laporan disimpan privat; pratinjau, penggantian, penghapusan, dan pengunduhan dilindungi izin.

---

## 6. Status & Alur Kerja

### 6.1 Status Event

| Status | Arti |
|---|---|
| `draft` | Event baru/belum diproses |
| `planning` | Dalam perencanaan |
| `permission` | Proses perizinan |
| `team_assignment` | Penugasan tim |
| `warehouse_preparation` | Persiapan gudang |
| `kitchen_preparation` | Persiapan dapur |
| `ready` | Siap berjalan |
| `ongoing` | Sedang berjalan |
| `completed` | Selesai |
| `cancelled` | Dibatalkan |

Transisi dibatasi sesuai definisi `EventStatus::allowedTransitions`.

### 6.2 Status FJP

| Status | Arti |
|---|---|
| `plan` | Direncanakan |
| `confirm` | Dikonfirmasi (event masuk tahap penugasan tim) |
| `cancel` | Dibatalkan |
| `reschedule` | Dijadwalkan ulang |
| `done` | Selesai (untuk school-sampling, otomatis setelah Quick Report dikirim) |

Status lama `draft`, `submitted`, dan `pending` dibaca sebagai `plan`; `approved` dibaca sebagai `confirm`. Status FJP berlaku untuk data reguler maupun non-reguler.

### 6.3 Status Perizinan

`draft → submitted → pending → approved / rejected / cancelled` (dengan aturan transisi).

### 6.4 Status Laporan

`draft → submitted → verified`, dengan `revision` sebagai jalur perbaikan.

### 6.5 Status MRV

`pending → approved → issued`, serta `rejected`, `returned`, `cancelled`.

### 6.6 Status Kitchen

`not_required`, `pending`, `confirmed`, `preparing`, `ready`, `dispatched`, `cancelled`.

### 6.7 Status Absensi

| Status | Arti |
|---|---|
| `planned` | Absensi dibuat, belum check-in |
| `in_progress` | Sudah check-in |
| `completed` | Sudah check-out |
| `invalid` | Dibatalkan/diinvalidasi |

---

## 7. Fitur Lintas Sistem

- **RBAC di server.** Setiap route dilindungi middleware `permission:<slug>`; UI hanya menyembunyikan menu, keputusan akhir tetap di server.
- **Multi-role & peran aktif.** Navigasi per peran; data dibatasi sesuai peran aktif (mis. PIC hanya event miliknya).
- **Konteks brand.** Filter brand global tersimpan pada sesi; dashboard, event, dan target mengikuti brand aktif.
- **Dashboard terintegrasi.** KPI dan grafik menggunakan data sumber yang sesuai dengan izin (FJP atau Event); ringkasan stok mengacu pada aturan status inventaris.
- **Cakupan tim.** Dashboard akun Tim N hanya menampilkan penugasan FJP reguler yang cocok dengan label timnya.
- **Laporan lintas tipe.** PIC/Admin Event dapat menggabungkan Quick Report, laporan dokumen dan activity per tanggal, sedangkan laporan Kitchen memiliki kategori cuci dan masak terpisah.
- **Audit trail.** Pencatatan aksi create/update/delete/status penting (aktor, modul, entitas, nilai lama/baru).
- **Penyimpanan privat.** Semua berkas sensitif diakses melalui route ber-otorisasi (preview/download), bukan URL publik.
- **Validasi server-side.** Semua input divalidasi; aturan bisnis (mis. ketua tim ≠ SPG, transisi status) ditegakkan di backend.
- **Notifikasi & toast.** Umpan balik aksi (sukses/gagal) melalui toast di antarmuka.
- **Ekspor.** Rekap harian dapat diekspor CSV; gambar jadwal tim diekspor PNG; log dapat diunduh.
- **Responsif.** Antarmuka Tailwind responsif untuk desktop dan perangkat lapangan.
- **Pencarian & filter.** Tersedia pada event, FJP, perizinan, laporan, gudang, dan absensi.
- **Paginasi.** Daftar besar menggunakan paginasi dengan query string.
- **Integrasi Dapodik.** Pengambilan data sekolah via nama/NPSN untuk FJP.

---

## 8. Alur Bisnis End-to-End

1. **Permitter** atau peran berizin membuat FJP reguler/non-reguler (data venue, brand, tanggal, target, jumlah siswa, lampiran) dan memperbarui statusnya.
2. Setelah FJP **Confirm**, **PIC**:
   - Memverifikasi venue/perizinan,
   - Menyusun **pembagian tim** (anggota, peran, jadwal dan catatan),
   - Membuat **permintaan stok (MRV)**, jika diperlukan.
3. **Gudang** memproses MRV (approve → issue), mencatat barang masuk (MRS), barang keluar (OMF), retur, dan memperbarui stok.
4. **Kitchen** menangani event JUG: status tugas dan laporan washing/cooking/ready.
5. **Tim** di lapangan:
   - Melakukan absensi (bukti pra-keberangkatan, check-in, check-out),
   - Mengisi **Quick Report**,
   - Mengirim **Laporan Dokumen** dan **Laporan Activity** bila diperlukan.
6. **PIC** memantau laporan melalui detail event dan menu **Laporan Tim**, serta membuat **laporan event**.
7. **Admin Event** meninjau/memverifikasi laporan (atau meminta revisi sesuai alurnya) dan **menutup event** setelah lengkap.
8. Pada kegiatan school-sampling, Quick Report yang dikirim menandai event dan FJP terkait sebagai **Done**. **Shift & Gaji** dapat direkap untuk penggajian.

---

## 9. Ringkasan Route (Referensi Teknis)

| Area | Prefix | Keterangan |
|---|---|---|
| Dashboard | `/dashboard` | Ringkasan per peran |
| Brand | `/brand-context`, `/brands/{brand}` | Konteks & hub brand |
| Workspace | `/permitter`, `/tim`, `/gudang`, `/dapur`, `/pic`, `/admin`, `/admin-event` | Titik masuk ruang kerja per peran |
| Target | `/quarterly-targets`, `/admin/quarterly-targets`, `/fjp/target-quartal` | Target kuartal |
| Venue | `/venues`, `/verifications` | Lokasi & verifikasi |
| Event | `/events` | CRUD, status, tim, tutup event |
| FJP | `/fjp`, `/fjp-non-reguler` | FJP reguler/non-reguler, status, Dapodik, lampiran |
| Jadwal Tim | `/team-schedules`, `/fjp/team-schedule` | Jadwal mandiri serta pembagian anggota pada FJP Confirm |
| Catatan PIC | `/pic-team-notes` | Catatan tim PIC |
| Dapodik | `/dapodik/search`, `/dapodik/{npsn}` | Pencarian sekolah |
| Perizinan | `/permits` | CRUD, transisi, dokumen |
| Gudang | `/warehouse/*` | Produk, MRV, MRS, OMF, retur, inventori, MIOS, kartu stok |
| Kitchen | `/kitchen`, `/kitchen/schedule`, `/kitchen/documentation/*`, `/kitchen/equipment`, `/kitchen-reports/*` | Tugas, jadwal, dokumentasi, peralatan, laporan |
| Laporan Event | `/reports` | CRUD, submit, verify, revisi, rekap harian, ekspor |
| Quick Report | `/quick-reports` | Index, riwayat, create, detail, media |
| Laporan Dokumen / Activity | `/document-reports`, `/activity-reports` | Laporan anggota Tim dan media |
| Laporan Tim | `/team-reports` | Rekap per tanggal, CSV dan unduhan lampiran |
| Absensi | `/attendance` | Absensi, bukti, check-in/out, koreksi, payroll |
| Tim | `/team` | Jadwal/pembagian tim |
| Dokumen | `/documents/*` | Unggah, preview, unduh, hapus |
| Admin | `/admin/*` | Pengguna, personel, role, master, pengaturan, audit, sistem, log |
| Profil | `/profile` | Ubah profil & password |

---

## 10. Catatan Implementasi Penting

- **Quick Report untuk PIC dihapus dari navigasi.** Laporan tim diakses PIC melalui **Pembagian Tim → Lihat Detail** (tab Quick Report pada detail event).
- Menu dashboard per role tidak selalu sama: pengguna dengan `fjp.view` memperoleh KPI/tren FJP; dashboard Kitchen menampilkan status tugas dan pesan harian; dashboard tim membatasi jadwal sesuai akun Tim N.
- Menu **Laporan Tim** menyatukan Quick Report, Laporan Dokumen dan Laporan Activity serta menampilkan nama anggota dan akun pengunggah.
- Jadwal FJP, jadwal Kitchen, dokumentasi Kitchen, inventaris peralatan, dan Laporan Kitchen adalah fungsi berbeda; jadwal Kitchen memfilter tanggal pada FJP berstatus Confirm.
- Beberapa halaman gudang (rekap stok, mutasi, kartu stok, retur, penyesuaian) tidak selalu tampil di sidebar peran gudang, tetapi tetap dapat diakses melalui alur/detail terkait dan dilindungi izin.
- Untuk kegiatan school-sampling, pengiriman Quick Report otomatis menandai event dan FJP terkait sebagai Done.
- Registrasi mandiri tidak tersedia; seluruh akun dibuat administrator dan login melalui pemilihan peran aktif.

---

## 11. Berkas Kode Referensi

| Kebutuhan | Lokasi |
|---|---|
| Pemetaan menu per peran | `resources/js/lib/nav.tsx` |
| Render sidebar | `resources/js/Components/SidebarNav.tsx` |
| Layout & injeksi nav | `resources/js/Layouts/AppLayout.tsx` |
| Daftar peran | `app/Enums/RoleSlug.php` |
| Katalog izin | `app/Support/Permissions.php` |
| Pemetaan izin per peran | `app/Support/RoleDefinitions.php` |
| Route web & auth | `routes/web.php`, `routes/auth.php` |
| Controller fitur | `app/Http/Controllers/*`, `app/Http/Controllers/Admin/*`, `app/Http/Controllers/Warehouse/*` |
| Dashboard backend | `app/Http/Controllers/DashboardController.php` |
| FJP reguler/non-reguler | `app/Http/Controllers/FjpController.php`, `app/Http/Controllers/NonRegularFjpController.php` |
| Laporan Tim, Dokumen, Activity | `app/Http/Controllers/TeamReportsController.php`, `app/Http/Controllers/DocumentReportController.php`, `app/Http/Controllers/ActivityReportController.php` |
| Jadwal Tim | `app/Http/Controllers/TeamScheduleController.php`, `app/Http/Controllers/PicTeamNoteController.php` |
| Jadwal, dokumentasi & inventaris Kitchen | `app/Http/Controllers/KitchenScheduleController.php`, `app/Http/Controllers/KitchenDocumentationController.php`, `app/Http/Controllers/KitchenEquipmentController.php`, `app/Http/Controllers/KitchenReportsController.php` |
| Status & enum | `app/Enums/*` |
| Model | `app/Models/*` |
| Dashboard | `resources/js/Pages/Dashboard.tsx` |
| Halaman laporan Tim | `resources/js/Pages/TeamReports/Index.tsx`, `resources/js/Pages/DocumentReports/Index.tsx`, `resources/js/Pages/ActivityReports/Index.tsx` |
| Halaman Kitchen | `resources/js/Pages/Kitchen/Schedule.tsx`, `resources/js/Pages/Kitchen/Documentation.tsx`, `resources/js/Pages/Kitchen/Equipment.tsx`, `resources/js/Pages/Kitchen/Reports.tsx` |
| Detail event (tab) | `resources/js/Pages/Events/Show.tsx` |
| Pembagian tim | `resources/js/Pages/Team/Index.tsx` |
