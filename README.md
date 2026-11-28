<p align="center">
  <img src="public/images/Logo.png" width="130" alt="SudiCan Logo">
</p>

<h1 align="center">SudiCan — Sistem Pengelolaan Sampah &amp; Kas Kelas</h1>

<p align="center">
  <strong>Platform bank sampah digital sekolah untuk mengonversi sampah daur ulang menjadi saldo kas kelas dan poin penghargaan lingkungan hidup.</strong>
</p>

<p align="center">
  <img src="https://img.shields.io/badge/Laravel-13.x-FF2D20?style=for-the-badge&logo=laravel&logoColor=white" alt="Laravel 13">
  <img src="https://img.shields.io/badge/PHP-8.3%2B-777BB4?style=for-the-badge&logo=php&logoColor=white" alt="PHP 8.3+">
  <img src="https://img.shields.io/badge/Tailwind_CSS-4.0-06B6D4?style=for-the-badge&logo=tailwindcss&logoColor=white" alt="Tailwind CSS v4">
  <img src="https://img.shields.io/badge/MySQL-Database-4479A1?style=for-the-badge&logo=mysql&logoColor=white" alt="MySQL">
  <img src="https://img.shields.io/badge/Pest-5.x-F28B50?style=for-the-badge" alt="Pest PHP">
  <img src="https://img.shields.io/badge/License-MIT-10B981?style=for-the-badge" alt="MIT License">
</p>

---

## Daftar Isi

- [Tentang SudiCan](#-tentang-sudican)
- [Teknologi](#-teknologi)
- [Arsitektur](#-arsitektur)
- [Instalasi](#-instalasi)
- [Penggunaan](#-penggunaan)
- [Kontribusi](#-kontribusi)
- [Lisensi](#-lisensi)

---

## 📌 Tentang SudiCan

**SudiCan** adalah aplikasi web manajemen bank sampah di lingkungan sekolah yang menghubungkan partisipasi aktif pengurus kelas dengan pengawasan guru maupun administrator sekolah.

Alur kerja utama sistem:
1. **Registrasi & Pemilihan Kelas:** Siswa mendaftar, masuk ke sistem, dan memilih kelas yang dikelolanya satu kali (kelas yang sudah memiliki pengurus otomatis terkunci).
2. **Penyetoran Sampah:** Pengurus kelas mengumpulkan sampah daur ulang dan menyetorkannya ke bank sampah sekolah.
3. **Validasi Guru/Admin:** Guru menimbang dan mencatat transaksi setoran sampah berdasarkan jenis dan harga satuan.
4. **Konversi Saldo & Poin:** Nilai sampah otomatis masuk sebagai **Saldo Kas Kelas** sekaligus menambah **Poin Kelas** untuk klasemen *Green Class* dan penukaran hadiah di *Green Rewards*.
5. **Pengajuan & Persetujuan Kas:** Pengurus kelas dapat mengajukan penarikan kas secara transparan, dan guru memvalidasi (*Approve* / *Reject*) pengajuan tersebut.

---

## 🛠️ Teknologi

| Lapisan | Teknologi | Keterangan |
|---|---|---|
| **Backend** | [Laravel 13](https://laravel.com/) (`^13.17`) | Framework PHP utama dengan pola MVC, Eloquent ORM, dan Middleware |
| **Bahasa** | PHP `^8.3` | Mendukung type hints ketat, enum/casting modern, dan PHP 8.5 |
| **Frontend & UI** | Blade, [Tailwind CSS v4](https://tailwindcss.com/), Alpine.js, Chart.js | Antarmuka responsif bertema *forest green*, interaksi dinamis, dan grafik tren |
| **Asset Bundler** | [Vite](https://vite.dev/) (`^8.0`) & `laravel-vite-plugin` | Kompilasi aset CSS/JS modern dan cepat |
| **Database** | MySQL / MariaDB (atau SQLite untuk pengujian) | Penyimpanan data relasional transaksi, kelas, siswa, dan pengguna |
| **Testing & QA** | [Pest PHP](https://pestphp.com/) (`^5.1`) & [Laravel Pint](https://laravel.com/docs/pint) | Pengujian otomatis fitur/alur pengguna serta pemformatan kode standar Laravel |

---

## 🏛️ Arsitektur

SudiCan dibangun menggunakan arsitektur **MVC (Model–View–Controller)** bawaan Laravel dengan pemisahan hak akses (*Role-Based Access Control*) antara **Siswa/Pengurus Kelas** dan **Guru/Admin**.

### Alur & Relasi Data

```mermaid
flowchart LR
    U[User] -->|role: student| S[Student]
    U -->|role: teacher / admin| T[Teacher]
    S -->|mengelola 1 kelas| C[Classroom]
    C -->|menerima| WD[WasteDeposit]
    WP[WastePrice] -->|acuan harga| WD
    C -->|mengajukan| CW[CashWithdrawal]
    U -->|validasi| WD
    U -->|approve / reject| CW
```

### Struktur Direktori Utama

```text
SudiCan/
├── app/
│   ├── Http/
│   │   ├── Controllers/
│   │   │   ├── AuthController.php        # Autentikasi login, register, logout
│   │   │   ├── StudentController.php     # Pemilihan kelas, dashboard, kas, rewards
│   │   │   └── TeacherController.php     # Monitoring, setoran, validasi kas, CRUD admin
│   │   └── Middleware/
│   │       └── EnsureTeacher.php         # Proteksi rute khusus role teacher/admin
│   └── Models/
│       ├── Classroom.php                 # Data kelas, poin, dan relasi transaksi
│       ├── Student.php                   # Profil pengurus kelas & NIS
│       ├── Teacher.php                   # Profil guru / administrator
│       ├── User.php                      # Akun autentikasi & status pemilihan kelas
│       ├── WasteDeposit.php              # Transaksi setoran sampah kelas
│       ├── WastePrice.php                # Master harga dan jenis sampah
│       └── CashWithdrawal.php            # Pengajuan dan status penarikan kas
├── database/
│   ├── migrations/                       # Skema tabel & relasi foreign key
│   └── seeders/                          # Data awal kelas, akun, dan harga sampah
├── resources/
│   └── views/
│       ├── auth/                         # Halaman login & register
│       ├── layouts/                      # Layout student & app-admin beserta sidebar
│       ├── student/                      # Tampilan panel siswa & pemilihan kelas
│       └── teachers/                     # Tampilan panel guru, CRUD, & manajemen akun
├── routes/
│   └── web.php                           # Definisi rute web student, teacher, dan auth
└── tests/
    └── Feature/                          # Pengujian fitur end-to-end menggunakan Pest
```

---

## 💻 Instalasi

### Persyaratan Sistem
- **PHP** >= 8.3 (ekstensi `bcmath`, `ctype`, `fileinfo`, `json`, `mbstring`, `openssl`, `pdo`, `tokenizer`, `xml`)
- **Composer**
- **Node.js** & **NPM** (untuk kompilasi aset Vite & Tailwind CSS)
- **MySQL / MariaDB** (misalnya melalui Laragon atau XAMPP)

### Langkah Pemasangan

1. **Clone repositori**
   ```bash
   git clone <url-repositori-anda> SudiCan
   cd SudiCan
   ```

2. **Instal dependensi PHP dan JavaScript**
   ```bash
   composer install
   npm install
   ```

3. **Konfigurasi file `.env`**
   Salin file contoh environment lalu sesuaikan koneksi database Anda:
   ```bash
   cp .env.example .env
   ```
   *(Di Windows PowerShell gunakan `copy .env.example .env`)*

   Ubah bagian database pada `.env`:
   ```env
   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=sudican
   DB_USERNAME=root
   DB_PASSWORD=
   ```

4. **Generate Application Key**
   ```bash
   php artisan key:generate
   ```

5. **Migrasi & Seeding Database**
   Pastikan database `sudican` sudah dibuat di MySQL, lalu jalankan:
   ```bash
   php artisan migrate --seed
   ```

6. **Build aset frontend & jalankan server**
   ```bash
   npm run build
   php artisan serve
   ```
   Atau gunakan perintah development serentak (server + queue + vite):
   ```bash
   composer run dev
   ```
   Aplikasi dapat diakses melalui `http://localhost:8000` (atau `http://sudican.test` jika memakai Laragon).

---

## 🚀 Penggunaan

### Kredensial Akun Bawaan (Seeder)

| Peran | Email / Username | Password |
|---|---|---|
| **Admin / Guru** | `admin@sudican.test` / `Admin SudiCan` | `password` |
| **Siswa** | `siswa@sudican.test` / `Pengurus Kelas` | `password` |

> **Catatan:** Pada form login, kolom username dapat diisi menggunakan **Email** ataupun **Nama**.

### 1. Alur Pengguna Siswa / Pengurus Kelas
- **Pemilihan Kelas (`/student/select-class`):** Setelah login pertama kali, siswa memilih kelas yang akan dikelola beserta Nama Lengkap dan NIS. Halaman ini hanya dapat diakses satu kali; kelas yang sudah dipilih pengurus lain akan terkunci dengan label **Terisi**.
- **Dashboard (`/student/dashboard`):** Menampilkan ringkasan total sampah, saldo kas kelas, peringkat *Green Class Leaderboard*, grafik tren 4 minggu terakhir, dan kalkulator estimasi nilai sampah.
- **Waste Deposit (`/student/waste-deposit`):** Riwayat setoran sampah kelas dengan filter periode bulan.
- **Cash Report (`/student/cash-report`) & Penarikan Kas (`/student/cash-withdrawal`):** Melihat arus kas kelas serta mengajukan permohonan pencairan dana kas.
- **Green Rewards (`/student/greenrewards`):** Melihat akumulasi poin kelas dan menukarkan hadiah *EcoPass*.

### 2. Alur Pengguna Guru / Admin
- **Dashboard Monitoring (`/teachers`):** Ringkasan total sampah sekolah, perputaran kas, jumlah kelas aktif, grafik bulanan, serta antrean pengajuan penarikan dana.
- **Input Setoran Sampah (`/teachers/waste-deposit`):** Memilih kelas penyetor (format Romawi X/XI/XII), jenis sampah, dan berat (kg) untuk langsung menambah saldo kas dan poin kelas yang bersangkutan.
- **Validasi Penarikan Kas (`/teachers/cash-report`):** Menyetujui (*Approve*) atau menolak (*Reject*) pengajuan penarikan kas kelas.
- **Manajemen Harga Sampah (`/teachers/waste-prices`):** CRUD jenis sampah, satuan unit, dan tarif per satuan.
- **Manajemen Kelas (`/teachers/create`, `/teachers/{id}/edit`):** CRUD data kelas dan wali kelas.
- **Manajemen Akun (`/teachers/accounts`):** Melihat data lengkap seluruh pengguna, filter berdasarkan peran/status, pencarian (nama, email, NIS, kelas), serta menghapus akun pengurus kelas jika diperlukan agar kelas tersebut dapat dipilih kembali oleh siswa lain.

### Menjalankan Pengujian Otomatis
```bash
php artisan test --compact
```

---

## 🤝 Kontribusi

Kontribusi sangat terbuka untuk pengembangan SudiCan lebih lanjut. Ikuti langkah berikut sebelum mengirimkan perubahan:

1. **Fork** repositori ini dan buat branch fitur baru dari branch utama:
   ```bash
   git checkout -b fitur/nama-fitur-anda
   ```
2. Pastikan setiap perubahan mengikuti konvensi kode Laravel dan lolos pemeriksaan **Laravel Pint**:
   ```bash
   vendor/bin/pint --dirty --format agent
   ```
3. Tambahkan atau perbarui pengujian fitur di direktori `tests/Feature/` dan pastikan seluruh test lulus:
   ```bash
   php artisan test --compact
   ```
4. Buat *commit* yang deskriptif lalu ajukan **Pull Request** dengan penjelasan ringkas mengenai perubahan yang dibuat.

---

## 📄 Lisensi

Proyek **SudiCan** dilisensikan di bawah lisensi terbuka [MIT License](https://opensource.org/licenses/MIT). Anda bebas menggunakan, memodifikasi, dan mendistribusikan ulang kode ini sesuai ketentuan lisensi MIT.
