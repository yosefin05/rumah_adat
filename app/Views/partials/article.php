<article class="story">
  <a href="<?= e(url('/artikel/' . $article['slug'])) ?>">
    <img src="<?= e(image_url($article['cover_image'])) ?>" alt="" loading="lazy" width="320" height="220">
    <h3><?= e($article['title']) ?></h3>
  </a>
  <p><?= e($article['excerpt']) ?></p>
</article>
