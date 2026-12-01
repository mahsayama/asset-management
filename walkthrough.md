# 📦 IT Asset Management System (CodeIgniter 4 + HTMX)

Dokumentasi lengkap panduan penggunaan (*How to Use*), arsitektur sistem, *tech stack*, skema basis data, serta panduan instalasi di server **AlmaLinux 10.2+**.

---

## 🛠️ Tech Stack & Architecture

### **Backend Framework & Core:**
- **PHP**: ^8.5 (ekstensi: `intl`, `mbstring`, `pgsql`, `gd`, `zip`, `xml`, dan `sqlite3` bila memakai SQLite)
- **Framework**: CodeIgniter 4.7 (`app/` MVC pattern, web root di `public/`)
- **Database Support**: PostgreSQL (Production) / SQLite3 `db.sqlite3` (Local)
- **Zona waktu**: Asia/Jakarta (`app/Config/App.php`)

### **Frontend & UI/UX:**
- **HTML5 & Vanilla CSS3**: Custom responsive design system dengan Inter typography & smooth micro-animations.
- **Bootstrap 5.3**: Layout Grid, Utility classes, Modals, Toasts, & Form styling.
- **Bootstrap Icons 1.11.3**: Modern UI icons.
- **HTMX 1.9.10**: Zero-reload SPA-like interactivity (AJAX filtering, pagination, sorting, & dynamic partial swaps).
- **TomSelect 2.3.1**: Searchable dropdowns untuk Kategori & Lokasi Aset.
- **Chart.js**: Doughnut & Bar charts untuk statistik sebaran kategori & lokasi di halaman Reports & Dashboard.
- **SweetAlert2 11**: Pop-up modal konfirmasi hapus single/bulk aset yang interaktif.

### **Libraries & Tools:**
- **PhpOffice / PhpSpreadsheet 5.12**: Import spreadsheet data aset masal (`.xlsx` / `.csv`) & export template Excel.
- **Composer**: PHP dependency manager.

---

## 🚀 How to Use / Cara Penggunaan Aplikasi

### **1. Halaman Login (Authentication)**
- Akses URL: `http://127.0.0.1:8000/login` atau `http://<SERVER_IP>/login`
- **Default Credential Admin:**
  - **Username / Email:** `admin` atau `admin@mahsa.com`
  - **Password:** `admin123` (dari `init_db.sql`, segera ganti lewat menu Settings)
- **Fitur:**
  - Desain 2-kolom split-screen modern dengan background gradient.
  - **Show/Hide Password:** Klik ikon mata 👁️ untuk melihat atau menyembunyikan kata sandi.

### **2. Menu Dashboard (`/dashboard`)**
- **5 Status Counters:**
  1. **Total Unit Aset:** Seluruh perangkat yang terdaftar di sistem.
  2. **Sedang Dipakai:** Aset aktif yang dipegang pengguna/karyawan.
  3. **Status Tersedia:** Aset dalam kondisi baik yang siap ditugaskan (Storage).
  4. **Kondisi Rusak:** Perangkat yang memerlukan perbaikan/maintenance.
  5. **Tidak Layak Pakai:** Aset yang sudah *decommissioned* / tidak layak guna.
- **Ringkasan Tabel:** Menampilkan 5 aset terbaru yang didaftarkan ke dalam sistem.

### **3. Menu Inventory (`/inventory`)**
- **Navigasi & Pencarian Instan (HTMX):**
  - **Filter Bar:** Filter data berdasarkan Kategori, Lokasi, dan Status Kondisi.
  - **Pencarian Real-Time:** Ketik nama aset, Serial Number, Barcode, atau nama User PIC pada kotak pencarian.
  - **Header Sorting:** Klik nama kolom tabel (*Nama Aset*, *Status*, *Aksi*) untuk mengurutkan data dari A s/d Z atau sebaliknya.
- **Tambah Aset Baru (`/tambah`):**
  - Mengisi Informasi Utama (Nama Aset, Serial Number, Barcode ID).
  - Mengisi Lokasi Penempatan & Kategori menggunakan **Searchable Dropdown (TomSelect)**.
  - Mengisi harga beli (format mata uang otomatis `Rp X.XXX.XXX`), tanggal pembelian, dan penugasan User PIC (Nama & Departemen).
- **Edit Aset (`/edit/{id}`):**
  - Mengubah rincian aset.
  - **Automatic Handover Shift:** Jika User PIC saat ini diubah ke nama baru, sistem otomatis memindahkan User PIC lama ke kolom *User Sebelumnya* dan mencatat riwayat serah terima aset (*Handover Audit Log*).
- **Detail & Riwayat Aset (`/asset/{id}/detail`):**
  - Menampilkan informasi lengkap teknis & finansial aset.
  - **Timeline Log History:** Menampilkan jejak audit aktivitas aset.
- **Hapus & Hapus Masal (Bulk Delete):**
  - **Hapus Single:** Klik ikon tempat sampah 🗑️ di baris aset untuk konfirmasi SweetAlert2.
  - **Hapus Masal (Bulk Delete):** Centang *Select All* di header tabel pojok kiri atau centang beberapa baris aset ➔ Klik tombol merah **`Hapus X Aset`** ➔ Konfirmasi hapus sekaligus.
- **Import Data Excel (`.xlsx`):**
  - Klik tombol **`Import`** di bagian atas tabel ➔ Unggah file Excel.

### **4. Menu Reports (`/reports`)**
- **Visualisasi Grafik (Chart.js):** Doughnut Chart Kategori & Bar Chart Lokasi.
- **Ekspor Data Rekap CSV:** Download rekapitulasi seluruh data aset.

### **5. Menu Settings (`/settings`)**
- **Manajemen Administrator:** Tambah Admin baru & Hapus Admin.
- **Keamanan Akun:** Formulir Ubah Kata Sandi (*Change Password*).
- **Master Data Gedung & Kategori:** Tambah/Hapus Gedung & Kategori via Zero-Reload AJAX.

---

## 💻 Instalasi di Server AlmaLinux 10.2+

Skrip **[setup.sh](setup.sh)** memasang PHP 8.5 (repo Remi), nginx stable (repo nginx.org), dan PostgreSQL 16 langsung di server, tanpa Docker. Aman dijalankan ulang.

### **Pindah dari server Docker lama**

Ambil dump database **sebelum** container lama dihapus, lalu salin `dump.sql` ke server baru:

```bash
sudo docker exec asset_management_db pg_dump -U postgres --no-owner --no-privileges asset_db > dump.sql
```

Sesuaikan nama container, user, dan database bila berbeda. Jangan memakai `backup_asset.sql`, isinya skema Django lama.

### **Langkah Instalasi:**

1. **Clone project ke bawah `/var/www`** (wajib, karena SELinux):
   ```bash
   sudo dnf -y install git-core
   sudo git clone <REPOSITORY_URL> /var/www/asset-manajemen
   cd /var/www/asset-manajemen
   ```

2. **Jalankan `setup.sh`:**
   ```bash
   sudo bash setup.sh                  # database baru
   sudo bash setup.sh /path/dump.sql   # database dari server lama
   ```

3. **UAT di server** (membuat data uji lalu menghapusnya lagi):
   ```bash
   php tests/uat.php http://127.0.0.1 admin 'PASSWORD_ADMIN'
   ```

### **Yang dilakukan `setup.sh`**
- Memasang paket dan memastikan PHP yang aktif adalah 8.5.
- `composer install` sesuai `composer.lock`.
- Membuat `.env` production dengan password database acak (bila `.env` belum ada).
- Menyiapkan user dan database PostgreSQL, hanya diisi bila masih kosong.
- Mengatur SELinux untuk `writable/` dan koneksi database, server block nginx, dan firewall port 80.

### **Update versi berikutnya**
```bash
sudo git pull
sudo COMPOSER_ALLOW_SUPERUSER=1 composer install --no-dev --optimize-autoloader
sudo systemctl reload php-fpm
```

Patch keamanan OS, nginx, dan PHP: `sudo dnf upgrade --refresh` secara rutin.

Log aplikasi: `writable/logs/`. Log web server: `/var/log/nginx/error.log`.

### **Menjalankan di lokal**
```bash
cp .env.example .env      # lalu isi koneksi database
composer install
php spark serve --port 8000
```

### **CI/CD**
Pipeline GitLab dimatikan lewat `workflow: when: never` di `.gitlab-ci.yml`. Isinya masih alur Docker lama dan perlu ditulis ulang sebelum dihidupkan.

---

## 📂 Struktur Direktori Proyek

```
asset-manajemen/
├── app/                    # Aplikasi CodeIgniter 4
│   ├── Config/             # Routes, Database, App, Filters, dll.
│   ├── Controllers/        # Auth, Dashboard, Inventory, Reports, Settings
│   ├── Filters/            # AuthFilter (wajib login)
│   ├── Helpers/            # text_helper
│   ├── Models/             # AssetModel, HistoryModel, KategoriModel, LokasiModel, UserModel
│   └── Views/              # Halaman Auth, Dashboard, Inventory, Reports, Settings, templates
├── public/                 # Web root (index.php, .htaccess)
├── writable/               # Log, session, cache
├── tests/uat.php           # UAT lewat HTTP
├── composer.json           # Dependency PHP (versi terkunci di composer.lock)
├── setup.sh                # Instalasi AlmaLinux 10
├── init_db.sql             # Skema awal PostgreSQL
├── fix_admin.sql           # Reset password admin ke admin123
├── backup_asset.sql        # Arsip dump Django lama (tidak dipakai aplikasi)
└── db.sqlite3              # SQLite lokal (tidak masuk git)
```
