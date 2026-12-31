<p align="center">
  <img src="assets/img/readme-cover.jpg" alt="Native PHP Starter Kit Cover" width="100%">
</p>

# Native PHP Starter Kit with RBAC & CRUD Generator

![Version](https://img.shields.io/badge/version-1.0.0-blue)
![PHP](https://img.shields.io/badge/PHP-7.4%2B-777bb4)
![License](https://img.shields.io/badge/license-MIT-green)

Native PHP Starter Kit adalah sebuah sistem dasar (boilerplate) yang dirancang untuk mempercepat pengembangan aplikasi web menggunakan PHP Native. Sistem ini sudah dilengkapi dengan fitur-fitur modern seperti **Role Based Access Control (RBAC)**, **CRUD Generator**, dan **System Monitoring Dashboard**.

---

## 🚀 Fitur Utama

### 1. **Role Based Access Control (RBAC)**
Kelola hak akses pengguna dengan sangat detail:
- **Role Management**: Membuat dan mengelola level pengguna (SuperAdmin, Admin, User, dll).
- **Permission Management**: Mengatur izin akses setiap modul secara spesifik.
- **Menu Access**: Sembunyikan atau tampilkan menu berdasarkan level akses pengguna.

### 2. **Auto CRUD Generator**
Buat fitur CRUD (Create, Read, Update, Delete) dalam hitungan detik tanpa menulis kode dari nol:
- **Field Configuration**: Mendukung berbagai tipe input (Text, Number, Date, File Upload, Image).
- **Auto Source Code Generation**: Sistem akan secara otomatis membuat file Controller dan View yang siap pakai.
- **Support Upload**: Dilengkapi fitur upload file/gambar dengan preview.

### 3. **Database & Table Generator**
- **Table Creator**: Membuat tabel database langsung dari dashboard GUI.
- **Structure Manager**: Ubah struktur tabel (tambah/hapus kolom) tanpa melalui phpMyAdmin.
- **History Migration**: Melacak perubahan yang dilakukan pada tabel.

### 4. **Modern Dashboard & Database Optimizer**
- **KPI Summary Cards**: Ringkasan total user (aktif/nonaktif), role & permission, menu/submenu, dan tabel/modul CRUD.
- **User Distribution Chart**: Grafik Doughnut lokal berbasis Chart.js.
- **Quick Actions & Recent CRUD**: Pintasan manajemen cepat dan daftar modul hasil CRUD Generator terbaru.
- **Database Storage & Optimizer**: Pantau ukuran & overhead setiap tabel, jalankan **Optimize All / per tabel**, **Analyze All**, dan **Check Integrity** langsung dari dashboard (tanpa polling & tanpa `shell_exec`).
- **Security Health Checklist**: Ringkasan status CSRF dinamis, RBAC Default-Deny, proteksi `.htaccess`, versi PHP/MySQL, dan sisa disk.

### 5. **User Management, Security & Profile**
- Pengaturan profil pengguna dengan upload foto tervalidasi (ekstensi, MIME type, dan `getimagesize()`).
- **Dynamic CSRF Protection**: dapat di-set **ON** atau **OFF** langsung saat instalasi (Step 1 & Step 3), dan dapat diubah kapan saja oleh SuperAdmin melalui tombol toggle di Dashboard.
- **RBAC Default-Deny**: class `Permission` otomatis aktif untuk seluruh modul dan aksi (`view`, `create`, `update`, `delete`).
- Keamanan session terintegrasi (`HttpOnly`, `SameSite=Lax`, `session_regenerate_id`).
- Proteksi direktori sensitif (`connection/`, `database/`, `uploads/`, `core/logo_aplikasi/`, `core/foto_profile/`) menggunakan `.htaccess`.
- Berjalan penuh secara **Online maupun Offline (Local)** — seluruh aset frontend (Bootstrap, FontAwesome, DataTables, SweetAlert2 v11, Toastr, Select2, Chart.js) disimpan **100% lokal (bebas CDN)** dengan layout partial terpusat (`template/head.php`, `template/scripts.php`).

---

## 🛠️ Teknologi yang Digunakan

| Komponen | Teknologi |
| --- | --- |
| **Backend** | PHP Native |
| **Database** | MySQL / MariaDB |
| **Frontend Framework** | Bootstrap 4 (Inspinia Theme) |
| **Interactive UI** | jQuery, DataTables, SweetAlert2, Toastr |
| **Charts** | Chart.js, C3.js |

---

## 📦 Instalasi

Ikuti langkah-langkah berikut untuk menjalankan project di lokal:

1. **Clone Repository**
   ```bash
   git clone https://github.com/username/native_staterkit.git
   ```

2. **Pindahkan ke Server Lokal**
   Pindahkan folder ke directory `www` (Laragon) atau `htdocs` (XAMPP).

3. **Konfigurasi Database Terotomatisasi**
   - Buka browser dan akses `http://localhost/native_staterkit/index.php`.
   - Sistem akan mendeteksi jika database belum ada.
   - Masukkan nama database yang diinginkan pada form yang disediakan.
   - Sistem akan otomatis membuat database dan table-table yang diperlukan.

4. **Login Default**
   - **Email / Username**: `superadmin@app.com`
   - **Password**: `superadmin` *(Segera ubah password setelah login pertama)*

---

## 📂 Struktur Folder

```text
native_staterkit/
├── assets/             # CSS, JS, Images, dan Plugins
├── connection/         # File konfigurasi koneksi database
├── core/               # Inti sistem (Logic, Generators, API)
├── helper/             # Fungsi bantuan (Utility)
├── template/           # Header, Footer, Sidebar, dll
├── uploads/            # Direktori penyimpanan file upload
└── *.php               # File modul-modul utama (Dashboard, CRUD, dll)
```

---

## 📸 Tampilan UI

*Sistem ini menggunakan tema premium **Inspinia** yang sangat responsif dan memiliki fitur dark mode serta dashboard neon yang elegan.*

---

## 📄 Lisensi

Project ini dilisensikan di bawah [MIT License](LICENSE).

---

**Dibuat dengan ❤️ untuk memudahkan Developer PHP.**
