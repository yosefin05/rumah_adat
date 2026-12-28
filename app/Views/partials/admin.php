<?php require __DIR__ . '/head.php';
$here = substr((string) parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH), strlen(base_path()));
$menu = ['/admin' => 'Ringkasan', '/admin/rumah' => 'Rumah adat', '/admin/artikel' => 'Artikel', '/admin/taksonomi' => 'Wilayah dan kategori'];
if (Auth::can('admin')) {
    $menu += ['/admin/pesanan' => 'Pesanan', '/admin/pengguna' => 'Pengguna'];
}
?>
<body class="admin">
<a class="skip" href="#isi">Langsung ke isi</a>
<aside class="side">
  <a class="brand" href="<?= e(url('/')) ?>"><img src="<?= e(url('/assets/img/logo.svg')) ?>" alt="" width="30" height="30">Redaksi</a>
  <nav aria-label="Dashboard">
    <?php foreach ($menu as $path => $label): ?>
      <a href="<?= e(url($path)) ?>"<?= ($path === '/admin' ? $here === $path : str_starts_with($here, $path)) ? ' aria-current="page"' : '' ?>><?= e($label) ?></a>
    <?php endforeach; ?>
  </nav>
  <form method="post" action="<?= e(url('/keluar')) ?>"><?= csrf_field() ?><button class="linklike">Keluar (<?= e(Auth::user()['username']) ?>)</button></form>
</aside>
<main id="isi" class="admin__main">
  <?php require __DIR__ . '/flash.php'; ?>
  <?= $content ?>
</main>
</body>
</html>
