# Laporan perubahan — branch `refactor`

28 Desember 2026. Dasar: `main` commit dc8aba1.

## Yang berubah

- **Arsitektur:** `public/` sebagai pintu masuk tunggal, router, controller, view bersama, konfigurasi `.env`, PDO dengan prepared statement.
- **Database:** skema baru dengan migrasi; 7 wilayah, 38 provinsi; harga berupa angka; status draft, terbit, arsip; impor data lama yang tidak mengubah tabel lama.
- **Keamanan:** password di-hash, pembatasan percobaan login, CSRF di semua POST, pengecekan role di server, escaping output, CSP, unggahan gambar divalidasi dan ditulis ulang, tanpa hapus lewat GET.
- **Tiket simulasi:** pemesan dari session, total dari harga di database, nomor pesanan, invoice dari database, riwayat, pembatalan, pengelolaan admin.
- **Tampilan:** desain Modern Indonesian Heritage; beranda, jelajah dengan filter, detail, artikel, tentang; dashboard redaksi.
- **Dihapus dari branch ini:** semua file PHP lama, dump lama (diganti versi anonim), `photo.jpg`, `bg.jpg`, halaman profil pribadi, dan logo ROEMAHKU (diganti ikon atap sederhana). Semuanya masih ada di `main`.

## Pengujian yang dijalankan

- `tests/run.php`: 85 lulus, 0 gagal (PHP 8.3, MariaDB 10.11, database baru dari dump lama).
- Chromium pada lebar 1280, 768, dan 375 px: halaman utama dan dashboard dibuka, tidak ada luapan horizontal atau error konsol; alur pesan dan batal dicoba.
- Apache dalam subfolder: halaman terbuka, login berhasil, `.env` dan kode di luar `public/` ditolak (403).

Belum diuji: XAMPP di Windows, PHP 8.1 dan 8.2, Safari, Firefox, perangkat fisik, pembaca layar, dan beban tinggi.

## Masalah yang tersisa

**Perlu tindakan Anda**
1. Riwayat Git di `main` masih memuat email asli, nomor WhatsApp, dan foto pribadi. Pertimbangkan membersihkan riwayat atau menjadikan repo lama privat. Anggap password lama sudah bocor.
2. Sumber dan lisensi foto rumah adat belum tercatat.
3. Sebagian besar foto hanya selebar sekitar 200 px, sehingga tampak buram di layar besar.

**Isi**
4. Sejarah, arsitektur, material, dan filosofi masih kosong. Kolomnya sudah ada; isinya perlu sumber rujukan.
5. Deskripsi lama belum diverifikasi. Kategori (Hunian, Balai dan upacara, Istana) adalah penetapan awal yang perlu dicek.
6. Belum ada rumah adat untuk Bali, NTB, NTT, Maluku, Maluku Utara, dan Bangka Belitung. Foto Bangka Belitung sudah ada.
7. Dua artikel adalah contoh.

**Fitur**
8. Bagian 5 brief belum diterima lengkap, jadi fitur di dalamnya belum dikerjakan.
9. Belum ada ganti password mandiri, reset lewat email, peta Indonesia, atau editor teks berformat.
10. Harga tiket diwarisi dari data lama.

**Sebelum dipasang di server publik**
11. Perlu HTTPS, pembatasan pendaftaran, pemutusan sesi lain saat password diubah, pesan daftar yang tidak membocorkan akun yang ada, dan jadwal backup.
