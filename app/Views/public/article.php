<article class="wrap narrow section">
  <?php if ($preview): ?><p class="notice">Pratinjau. <a href="<?= e(url('/admin/artikel/' . $article['id'])) ?>">Kembali mengubah</a></p><?php endif; ?>
  <h1><?= e($article['title']) ?></h1>
  <p class="lead"><?= e($article['excerpt']) ?></p>
  <p class="card__place"><?= e($article['category']) ?><?= $article['published_at'] ? ', ' . e(tanggal($article['published_at'])) : '' ?></p>
  <?php if ($article['cover_image']): ?><img class="article-cover" src="<?= e(image_url($article['cover_image'])) ?>" alt=""><?php endif; ?>
  <div class="prose"><?php foreach (preg_split('/\R{2,}/', (string) $article['body']) as $p): ?><p><?= nl2br(e($p)) ?></p><?php endforeach; ?></div>
</article>
<?php if ($related): ?>
<section class="wrap section">
  <h2>Bacaan lain</h2>
  <div class="grid grid--wide"><?php foreach ($related as $item) partial('article', ['article' => $item]); ?></div>
</section>
<?php endif; ?>
