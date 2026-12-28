# HPP MEJAKU (Harga Pokok Produksi Meja)

Aplikasi web berbasis **PHP 7.4+ & MySQL** untuk membantu menghitung biaya produksi (HPP) dan keuntungan usaha mebel meja kayu dengan tema warna **cokelat tua, cokelat muda, dan cream**.

## Fitur Lengkap
- **Autentikasi Lengkap**: Halaman login (kiri foto meja kayu, kanan form login), registrasi akun baru (`register.php`), logout, dan **Manajemen Pengguna**.
- **11 Menu Aplikasi**:
  1. Dashboard (ringkasan biaya, HPP, pendapatan, laba/rugi, grafik perbandingan & proporsi biaya)
  2. Data Produk
  3. Data Bahan Baku (Kayu, Tekot, Papan, Pelat Kayu — total biaya otomatis)
  4. Data Bahan Pendukung (Paku, Cat, dll — total biaya otomatis)
  5. Data Tenaga Kerja (**BTKL** berbayar & **Non-BTKL** dikerjakan sendiri pemilik otomatis Rp 0)
  6. Biaya Overhead Pabrik / BOP (Listrik, mesin potong, mesin ketam, peralatan lain, penyusutan — total otomatis)
  7. Perhitungan HPP Otomatis + Rincian Komponen per Produk + Cetak & Unduh PDF
  8. Data Penjualan (Total pendapatan & estimasi laba/rugi otomatis)
  9. Laporan Keuntungan (hijau = keuntungan, merah = kerugian) + Filter + Cetak & Unduh PDF
  10. Manajemen Pengguna (CRUD pengguna, enkripsi password `bcrypt`)
  11. Logout
- **Cetak & Unduh PDF Langsung**: Laporan HPP dan Laporan Keuntungan dapat dicetak rapi ukuran A4 maupun diunduh langsung sebagai file `.pdf` asli (100% offline tanpa library eksternal).

## Cara Menjalankan (Laragon / XAMPP)
1. Nyalakan **Apache** dan **MySQL** di Laragon / XAMPP.
2. Letakkan folder ini di `www` / `htdocs` (atau jalankan lewat PHP built-in server: `php -S localhost:8000` di dalam folder `D:\Aplikasi HPP MEJAKU`).
3. Buka browser ke:
   - `http://localhost:8000` (jika memakai `php -S`), atau
   - URL virtual host / subfolder Laragon Anda.
4. Database `hpp_mejaku`, seluruh tabel, akun demo, dan contoh data usaha mebel meja kayu akan **dibuat otomatis** pada akses pertama (atau impor manual file `database/schema.sql` lewat phpMyAdmin/HeidiSQL).

## Akun Demo Bawaan
- **Admin**: `admin` / `admin123`
- **Staff**: `staff` / `staff123`

Anda juga dapat mendaftarkan akun baru dari tombol **Daftar Akun Baru** di halaman login atau menambahkan pengguna lewat menu **Manajemen Pengguna**.

## Konfigurasi Database Opsional
Default koneksi di `config/config.php` menggunakan:
- Host: `127.0.0.1` | Port: `3306` | Database: `hpp_mejaku` | User: `root` | Password: *(kosong)*

Dapat diubah langsung di `config/config.php` atau melalui environment variable (`DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, `DB_PASS`).
