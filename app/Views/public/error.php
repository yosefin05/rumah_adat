<section class="wrap narrow section">
  <h1><?= $status === 404 ? 'Halaman tidak ditemukan' : ($status === 403 ? 'Akses ditolak' : 'Permintaan tidak bisa diproses') ?></h1>
  <p><?= e($message) ?></p>
  <p><a class="button" href="<?= e(url('/jelajah')) ?>">Buka koleksi rumah adat</a></p>
</section>
