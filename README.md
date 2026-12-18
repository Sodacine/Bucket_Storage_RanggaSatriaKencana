# Bucket Storage — Simulasi Cloud Computing (PHP Native)

Aplikasi web simulasi Cloud Computing Bucket Storage berbasis PHP 8+ native (tanpa framework & tanpa database MySQL) menggunakan directory-based storage di folder `storage/`.

## Fitur Utama
- **Manajemen Bucket**: Buat bucket, hapus bucket (dengan konfirmasi), daftar bucket dengan jumlah file, serta total kapasitas terpakai (`B/KB/MB/GB`).
- **Manajemen Folder**: Buat sub-folder, hapus folder, dan navigasi breadcrumb.
- **Upload & Manajemen File**: Multiple file upload via tombol atau Drag & Drop (`PDF`, `DOCX`, `XLSX`, `JPG`, `JPEG`, `PNG`), lihat/unduh file, dan hapus file.
- **Pencarian Real-Time**: Cari file di dalam bucket aktif beserta seluruh sub-foldernya dengan informasi lokasi folder asal.
- **Pre-Seed Otomatis**: Saat pertama kali dibuka, aplikasi otomatis membuat 5 bucket wajib (`bucket-akademik`, `bucket-dosen`, `bucket-materi`, `bucket-administrasi`, `bucket-arsip`) beserta contoh foldernya.

## Menjalankan di Lokal
### 1. Menggunakan PHP Built-in Server
Pastikan PHP 8+ sudah terpasang, lalu jalankan di folder project:
```bash
php -S localhost:8000
```
Buka browser ke `http://localhost:8000`.

### 2. Menggunakan Laragon
1. Salin folder project ke `C:\laragon\www\Bucket_Storage_RanggaSatriaKencana`.
2. Jalankan Laragon (**Start All**).
3. Buka `http://localhost/Bucket_Storage_RanggaSatriaKencana` atau `http://bucket_storage_ranggasatriakencana.test`.

## Deploy ke Railway / Cloud (Docker)
1. Push repository ini ke GitHub.
2. Buat project baru di [Railway](https://railway.app/) → **Deploy from GitHub repo**.
3. Railway akan otomatis mendeteksi `Dockerfile` (`php:8.2-apache`) dan menjalankan aplikasi pada port `80`.
