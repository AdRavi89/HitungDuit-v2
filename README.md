# 🪙 Money Counter

Aplikasi **Money Counter** berbasis **PHP Native + MySQL** yang ringan dan responsif, dirancang khusus untuk menghitung pecahan uang kertas dan koin rupiah sebelum disetorkan. Aplikasi ini secara otomatis menyimpan riwayat transaksi ke database, mencetak struk belanja thermal melalui printer Bluetooth (ESC/POS), dan mengunduh berkas cadangan `.txt` secara otomatis.

> [!NOTE]
> Aplikasi ini dirancang sederhana sebagai alat bantu hitung uang (*money counter*), **bukan** sebagai POS/aplikasi kasir, aplikasi akuntansi, maupun manajemen inventaris (*inventory*).

---

## 🚀 Fitur Utama

- **Kalkulator Uang Responsif**: Melakukan kalkulasi subtotal nominal secara otomatis ketika kuantitas diinput atau tombol `+` / `-` diklik.
- **Pembedaan Nominal 1.000 Rupiah**: Mendukung nominal pecahan Rp1.000 kertas dan Rp1.000 koin secara terpisah tanpa saling tumpang tindih.
- **Konfirmasi Operator**: Modal konfirmasi operator sebelum pencetakan dan penyimpanan data untuk memastikan nama pencatat terekam dengan benar.
- **Web Bluetooth Printer Driver**: Driver langsung untuk mencetak struk ke printer thermal Bluetooth (standard ESC/POS 58mm) tanpa perantara aplikasi lokal. Fitur *chunked transmission* (pengiriman data 20-byte terputus) memastikan printer tidak membeku saat memproses data.
- **Unduh Cadangan TXT**: Unduhan otomatis berkas backup berekstensi `.txt` di browser klien sekaligus salinan tersimpan di server lokal direktori `backup/`.
- **Riwayat Lengkap**: Menyimpan semua log riwayat transaksi di database, lengkap dengan fitur pencarian real-time (by nama operator atau nomor transaksi), modal rincian nominal pecahan, cetak ulang struk (*reprint*), serta penghapusan data.

---

## 🛠️ Tech Stack

- **Backend**: PHP Native
- **Database**: MySQL (PDO Connection)
- **Frontend**: HTML5, Vanilla JavaScript (Modular ES6), Bootstrap v5.3 (Responsive Grid)
- **Printer Protocol**: ESC/POS via Web Bluetooth API (GATT Profile)

---

## 📂 Struktur Folder

```text
money-counter/
├── config.php          # Konfigurasi koneksi database PDO (Aman dari kebocoran kredensial)
├── database.sql        # Skema database MySQL (Tabel transaksi_uang)
├── index.php           # Halaman Utama (Mesin hitung, printer pairing, & input)
├── history.php         # Halaman Riwayat (Pencarian, rincian detail modal, & reprint)
├── save.php            # API Endpoint untuk menyimpan data & backup TXT di server
├── delete.php          # API Endpoint untuk menghapus transaksi & file cadangan terkait
├── assets/
│   ├── css/
│   │   └── app.css     # Desain visual pendukung, spacing, & animasi mikro
│   └── js/
│       ├── api.js       # Wrapper Fetch API untuk koneksi Ajax ke backend
│       ├── app.js       # Engine kalkulator & pipa alur transaksi (simpan, unduh, reset)
│       ├── bluetooth.js # Driver printer Web Bluetooth GATT & format ESC/POS 58mm
│       └── popup.js     # Logika modal konfirmasi & Notifikasi Toast dinamis
└── backup/             # Direktori penyimpanan cadangan berkas TXT di server (Dibuat otomatis)
```

---

## 🔧 Panduan Instalasi & Pengaturan

### 1. Prasyarat
- Web Server lokal seperti **XAMPP**, **Laragon**, atau **MAMP** (mendukung PHP >= 7.4).
- Database Server **MySQL**.
- Browser modern yang mendukung **Web Bluetooth API** (seperti Google Chrome atau Microsoft Edge).

### 2. Impor Skema Database
1. Buka phpMyAdmin atau database manajer pilihan Anda.
2. Buat database baru bernama `money_counter`.
3. Impor berkas [database.sql](database.sql) ke database tersebut.

### 3. Konfigurasi Koneksi Database
Buka berkas [config.php](config.php) dan sesuaikan detail koneksi database Anda:
```php
define('DB_HOST', 'localhost');
define('DB_NAME', 'money_counter'); // Nama database Anda
define('DB_USER', 'root');          // Username database Anda
define('DB_PASS', '');              // Password database Anda
```

### 4. Menjalankan Aplikasi
Pindahkan folder aplikasi ini ke direktori web server Anda (misal `htdocs` pada XAMPP), lalu buka browser dan akses alamat:
`http://localhost/money-counter`

---

## ⚠️ Keamanan & Batasan Web Bluetooth

> [!IMPORTANT]
> **Persyaratan Secure Context (HTTPS / Localhost)**
> Demi alasan keamanan browser, API **Web Bluetooth** hanya akan aktif dan dapat diakses jika aplikasi dijalankan di lingkungan berikut:
> 1. Alamat IP lokal **localhost** (`http://localhost` atau `http://127.0.0.1`).
> 2. Koneksi web yang aman menggunakan sertifikat SSL (**HTTPS**) jika dideploy di server hosting / cloud. Web Bluetooth **tidak akan berfungsi** jika diakses melalui IP HTTP publik biasa atau domain tanpa SSL.

---

## 📄 View Aplikasi
<img width="1349" height="835" alt="Cuplikan layar 2026-07-22 225039" src="https://github.com/user-attachments/assets/efc5a20e-b28e-4e33-b86c-322ee956ecb2" />

<img width="272" height="467" alt="Cuplikan layar 2026-07-22 225115" src="https://github.com/user-attachments/assets/74d90e0d-5a0b-4a6b-a36f-a01976f165df" />




---

## 📄 Lisensi

Silakan gunakan dan sesuaikan untuk kebutuhan Anda secara bebas.
#
