<section class="wrap section">
  <h1>Artikel</h1>
  <nav class="chips" aria-label="Kategori artikel">
    <a href="<?= e(url('/artikel')) ?>"<?= $category === '' ? ' aria-current="page"' : '' ?>>Semua</a>
    <?php foreach ($categories as $c): ?>
      <a href="<?= e(url('/artikel', ['kategori' => $c['slug']])) ?>"<?= $category === $c['slug'] ? ' aria-current="page"' : '' ?>><?= e($c['name']) ?></a>
    <?php endforeach; ?>
  </nav>
  <?php if (!$articles): ?><p class="empty">Belum ada artikel di sini.</p><?php endif; ?>
  <div class="grid grid--wide"><?php foreach ($articles as $article) partial('article', ['article' => $article]); ?></div>
  <?php partial('pagination', compact('page', 'pages')); ?>
</section>
