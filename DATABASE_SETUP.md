# Setup Database Kallolo Barbershop

Dokumen ini berisi panduan singkat untuk menyiapkan database MySQL untuk sistem booking Kallolo Barbershop. Pada tahap ini, front-end masih menggunakan `localStorage` untuk simulasi logika booking. Namun, struktur database ini telah disiapkan untuk proses integrasi ke backend di tahap selanjutnya.

## 1. Persiapan Database
- Nama Database: `kallolo_barbershop`
- Tabel Utama: `bookings` (menyimpan seluruh transaksi dan jadwal)

## 2. Cara Import melalui phpMyAdmin
1. Buka **phpMyAdmin** melalui aplikasi local server Anda (seperti XAMPP, WAMP, atau MAMP).
2. Anda **tidak perlu** membuat database secara manual. Skrip SQL yang disediakan sudah mencakup perintah `CREATE DATABASE IF NOT EXISTS`.
3. Klik tab/menu **Import** di bagian atas antar-muka phpMyAdmin.
4. Pada bagian *File to import*, klik tombol **Choose File** (Pilih File) dan pilih file `database.sql` yang berada di dalam folder utama project ini.
5. Scroll ke bawah halaman dan klik tombol **Go** atau **Import**.
6. Database `kallolo_barbershop` beserta tabel `bookings` dan 2 data contoh dummy akan terbuat otomatis.

## 3. Struktur Tabel `bookings`
Tabel ini berisi rekaman data form booking dari pelanggan:
- `id`: *Primary key*, nomor urut otomatis.
- `booking_code`: Kode unik referensi booking (contoh: KLL-1234).
- `customer_name`: Nama lengkap pelanggan.
- `whatsapp`: Nomor kontak WhatsApp pelanggan.
- `service_name`: Nama layanan (misalnya: Haircut Classic).
- `price`: Harga layanan.
- `duration_minutes`: Durasi layanan dalam menit, digunakan untuk menghitung jam selesai.
- `booking_date`: Tanggal yang dipilih oleh pelanggan (format YYYY-MM-DD).
- `start_time`: Jam mulai jadwal (format HH:MM:SS).
- `end_time`: Jam selesai jadwal (format HH:MM:SS) yang dihitung otomatis di sistem.
- `capster_name`: Nama capster yang dipilih.
- `payment_method`: Metode pembayaran (`cash` atau `transfer`).
- `payment_status`: Status pembayaran (`pending`, `verified`, `rejected`). Cash otomatis pending hingga dibayar di tempat.
- `booking_status`: Status booking (`pending`, `confirmed`, `completed`, `cancelled`).
- `created_at` & `updated_at`: Jejak waktu (*timestamp*) saat data dibuat atau diubah, ditangani otomatis oleh MySQL.

## 4. Indexing untuk Pencarian Jadwal
Untuk memastikan pengecekan bentrok jadwal berjalan sangat cepat pada saat ratusan pelanggan mengakses web bersamaan, telah ditambahkan Indexing pada kolom berikut:
- `booking_date`
- `capster_name`
- `start_time`
- `end_time`
- Gabungan: `booking_date` + `capster_name` (Sangat efisien karena pengecekan selalu filter tanggal dan capster terlebih dahulu).

## 5. Catatan Pengerjaan Tahap Ini
- **TIDAK ADA** perubahan sama sekali pada antarmuka website, file HTML, maupun desain visual form.
- File logika `booking.js` tidak disentuh, aplikasi saat ini tetap murni berjalan menggunakan `localStorage`.
- Tahap ini berfokus semata-mata pada penyusunan arsitektur/blueprint database.
