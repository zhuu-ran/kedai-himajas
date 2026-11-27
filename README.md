# Kedai Himajas - Pemesanan Makanan

Website pemesanan makanan online berbasis **PHP native** dan **MySQL**. Pelanggan dapat melihat menu, memasukkan pesanan ke keranjang, dan checkout. Admin dapat mengelola menu dan pesanan.

## Fitur

**Pelanggan**
- Melihat daftar menu berdasarkan kategori
- Keranjang belanja dan checkout
- Register, login, dan logout lewat modal

**Admin**
- Dashboard
- Kelola menu (tambah, ubah, hapus, upload gambar)
- Kelola pesanan

## Teknologi

PHP (mysqli) · MySQL / MariaDB · HTML · CSS · JavaScript · jQuery · Bootstrap · Font Awesome · Swiper · AOS

## Struktur Folder

```
project/
├── admin/                  # Dashboard, menu, pesanan
├── auth/                   # Proses login/register, logout
├── config/database.php     # Koneksi database
├── includes/functions.php  # Fungsi bantu
├── assets/                 # CSS, JS, gambar, font
├── index.php               # Beranda
├── checkout.php  proses_order.php
└── pemesanan_makanan.sql   # Skema dan data awal database
```

## Cara Menjalankan (Lokal)

1. Install [XAMPP](https://www.apachefriends.org/) (atau Laragon), lalu jalankan **Apache** dan **MySQL**.
2. Salin folder proyek ke `htdocs/`.
3. Buka `http://localhost/phpmyadmin`, buat database bernama `pemesanan_makanan`, lalu **Import** file `pemesanan_makanan.sql`.
4. Pastikan pengaturan di `config/database.php` sesuai (default: host `localhost`, user `root`, tanpa password).
5. Buka `http://localhost/project/` di browser.

Akun admin bawaan dari data awal: `admin@himajas.com`.

## Catatan

Proyek ini dibuat sebagai tugas kuliah dan portofolio. Konfigurasi database memakai pengaturan default XAMPP untuk lingkungan lokal.

## Pembuat

**Reza Aditya Rahadian** — D3 Teknik Informatika, ULBI
