<article class="card">
  <a href="<?= e(url('/rumah/' . $house['slug'])) ?>">
    <img src="<?= e(image_url($house['cover_image'])) ?>" alt="<?= e($house['title']) ?>" loading="lazy" width="400" height="280">
    <h3><?= e($house['title']) ?></h3>
  </a>
  <p class="card__place"><?= e($house['province']) ?></p>
  <p><?= e($house['excerpt']) ?></p>
</article>
