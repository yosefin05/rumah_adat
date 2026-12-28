<?php require __DIR__ . '/head.php';
$here = substr((string) parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH), strlen(base_path()));
$link = fn (string $path, string $label) => '<a href="' . e(url($path)) . '"' . (str_starts_with($here, $path) ? ' aria-current="page"' : '') . '>' . $label . '</a>';
?>
<body>
<a class="skip" href="#isi">Langsung ke isi</a>
<header class="site-header">
  <div class="wrap site-header__row">
    <a class="brand" href="<?= e(url('/')) ?>"><img src="<?= e(url('/assets/img/logo.svg')) ?>" alt="" width="34" height="34">Rumah Adat</a>
    <nav class="nav" aria-label="Utama">
      <?= $link('/jelajah', 'Jelajah') ?>
      <?= $link('/artikel', 'Artikel') ?>
      <?= $link('/tentang', 'Tentang') ?>
      <?php if (Auth::user()): ?>
        <?= $link('/pesanan', 'Pesanan saya') ?>
        <?php if (Auth::can('editor')): ?><?= $link('/admin', 'Dashboard') ?><?php endif; ?>
        <form method="post" action="<?= e(url('/keluar')) ?>"><?= csrf_field() ?><button class="linklike">Keluar</button></form>
      <?php else: ?>
        <?= $link('/masuk', 'Masuk') ?>
        <?= $link('/daftar', 'Daftar') ?>
      <?php endif; ?>
    </nav>
  </div>
</header>
<main id="isi">
  <div class="wrap"><?php require __DIR__ . '/flash.php'; ?></div>
  <?= $content ?>
</main>
<footer class="site-footer">
  <div class="wrap">
    <p>Rumah Adat, dokumentasi arsitektur tradisional Indonesia.</p>
    <p>Pemesanan tiket di situs ini hanya simulasi.</p>
  </div>
</footer>
</body>
</html>
