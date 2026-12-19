# Habit Tracker

### Aplikasi Manajemen Kebiasaan dan Tugas Harian Berbasis Web

Habit Tracker merupakan aplikasi berbasis web yang dirancang untuk membantu pengguna mengelola proyek, mengatur tugas harian, dan memantau progres penyelesaian aktivitas secara terstruktur.

## 🌐 Live Demo

https://habitstraker.unaux.com/

## Fitur Utama

### User
- Registrasi dan login pengguna.
- Dashboard statistik aktivitas.
- Manajemen proyek.
- Pengelolaan tugas harian (To-Do List).
- Pemantauan progres proyek.
- Riwayat penyelesaian tugas.
- Pengaturan profil pengguna.

### Administrator
- Admin Dashboard.
- Statistik jumlah pengguna.
- Statistik proyek dan tugas.
- Manajemen pengguna.
- Pengaturan profil administrator.

## Teknologi yang Digunakan

- PHP Native
- MySQL
- HTML5
- CSS3
- JavaScript
- Bootstrap
- AdminLTE

## Struktur Repository

```text
habit-tracker/
│
├── admin/
│   ├── index.php
│   ├── users.php
│   └── profile_admin.php
│
├── assets/
│   ├── css/
│   ├── img/
│   └── js/
│
├── uploads/
│
├── user/
│   ├── dashboard.php
│   ├── projects.php
│   ├── todos.php
│   ├── history.php
│   └── profile.php
│
├── config.php
├── index.php
├── logout.php
└── register.php
```

## Instalasi

1. Clone atau download repository ini.
2. Buat database MySQL dengan nama `habit_tracker`.
3. Import file `database.sql` melalui phpMyAdmin.
4. Salin `config.php.contoh` menjadi `config.php`.
5. Sesuaikan konfigurasi koneksi database pada `config.php`.
6. Jalankan aplikasi melalui localhost atau hosting yang mendukung PHP dan MySQL.

## Keamanan

- Password pengguna disimpan menggunakan password hashing.
- Menggunakan prepared statements untuk interaksi database.
- Terdapat pemisahan hak akses administrator dan pengguna.
- Validasi akses halaman berdasarkan sesi login.

##  Pengembang

**Brata Setia Praja**

Proyek ini dikembangkan sebagai bagian dari implementasi aplikasi manajemen kebiasaan dan tugas harian berbasis web.
