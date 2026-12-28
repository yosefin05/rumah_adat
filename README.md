# Rumah Adat

Dokumentasi rumah adat Indonesia: jelajah dan cari, artikel, pemesanan tiket **simulasi** (tanpa pembayaran), dan dashboard redaksi. Dibangun dengan PHP native dan MariaDB, tanpa framework dan tanpa dependensi Composer.

## Kebutuhan

- PHP 8.1 atau lebih baru dengan ekstensi `pdo_mysql`, `mbstring`, `gd`, `fileinfo` (tes juga memerlukan `curl`)
- MariaDB 10.4+
- XAMPP: aktifkan `extension=gd` di `php.ini` bila belum aktif

## Instalasi baru

1. Buat database: `CREATE DATABASE rumah_adat CHARACTER SET utf8mb4;`
2. Salin `.env.example` menjadi `.env`, lalu isi `DB_USER` dan `DB_PASS`. Berkas `.env` tidak ikut Git.
3. Jalankan:

```bash
php database/migrate.php
php database/seed.php
php bin/create-admin.php <username> <email>
php -S 127.0.0.1:8000 -t public public/index.php
```

Buka http://127.0.0.1:8000. Di XAMPP, letakkan folder di `htdocs` lalu buka `http://localhost/rumah_adat/public/`.

## Migrasi dari versi lama

Gunakan database lama yang berisi tabel `pulau`, `rumah`, `user`, `tiket`.

```bash
mysqldump -u <user> -p rumah_adat > backup-sebelum-migrasi.sql   # simpan di luar folder project
php database/migrate.php
php database/import-legacy.php --dry-run
php database/import-legacy.php
php database/seed.php
php bin/create-admin.php <username> <email>
```

- Tabel lama hanya dibaca, tidak diubah atau dihapus.
- Akun lama masuk sebagai pengguna biasa dalam keadaan **nonaktif**, dengan password acak. Password lama pernah tersimpan polos, jadi tidak disalin. Admin mengaktifkan dan mengatur password baru di menu Pengguna.

## Tes

Tes menghapus dan membuat ulang databasenya, jadi hanya mau berjalan pada nama berakhiran `_test`. User database perlu izin membuat database tersebut.

```bash
DB_NAME=rumah_adat_test php tests/run.php
```

## Struktur

```
app/         kode aplikasi (routes, controller, view, auth, upload)
bin/         perintah terminal
database/    migrasi, seed, impor data lama
public/      satu-satunya folder yang dibuka ke web
storage/     unggahan dan log
tests/       tes integrasi
```

## Peran

| Peran | Akses |
| --- | --- |
| Pengguna | Memesan tiket simulasi, melihat dan membatalkan pesanannya |
| Editor | Rumah adat, artikel, galeri, wilayah, provinsi, kategori |
| Admin | Semua akses editor, ditambah pengguna dan pesanan |

## Catatan

Proyek ini belum disiapkan untuk server publik. Lihat `docs/LAPORAN.md` untuk masalah yang masih tersisa. Font Inter dan Playfair Display disertakan berikut lisensinya di `public/assets/fonts/`.
