<section class="hero wrap">
  <div class="hero__text">
    <h1>Bentuk atap, tinggi tiang, dan cara orang Indonesia tinggal</h1>
    <p>Jelajahi <?= $total ?> rumah adat dari Aceh sampai Papua: asalnya, bentuknya, dan kebiasaan yang hidup di dalamnya.</p>
    <p class="actions">
      <a class="button" href="<?= e(url('/jelajah')) ?>">Jelajahi koleksi</a>
      <a href="<?= e(url('/tentang')) ?>">Tentang proyek ini</a>
    </p>
  </div>
  <figure class="roofed">
    <img src="<?= e(url('/assets/img/rumah/sumatera-barat.jpg')) ?>" alt="Rumah Gadang di tengah sawah dengan tebing di belakangnya" width="736" height="920">
    <figcaption>Rumah Gadang, Sumatera Barat</figcaption>
  </figure>
</section>

<section class="wrap section">
  <h2>Mulai dari sini</h2>
  <?php if (!$featured): ?><p class="empty">Belum ada rumah adat yang diterbitkan.</p><?php endif; ?>
  <div class="grid"><?php foreach ($featured as $house) partial('card', ['house' => $house]); ?></div>
</section>

<section class="band section">
  <div class="wrap split">
    <div>
      <h2>Jelajah menurut wilayah</h2>
      <p>Iklim, bahan yang tersedia, dan adat setempat membuat rumah di tiap wilayah tumbuh berbeda.</p>
    </div>
    <ul class="index">
      <?php foreach ($regions as $region): ?>
        <li>
          <a href="<?= e(url('/jelajah', ['wilayah' => $region['slug']])) ?>">
            <span class="index__name"><?= e($region['name']) ?></span>
            <span class="index__count"><?= (int) $region['total'] ?> rumah</span>
            <span class="index__list"><?= e($region['total'] ? $region['names'] : 'Belum didokumentasikan') ?></span>
          </a>
        </li>
      <?php endforeach; ?>
    </ul>
  </div>
</section>

<?php if ($articles): ?>
<section class="wrap section">
  <h2>Bacaan terbaru</h2>
  <div class="grid grid--wide"><?php foreach ($articles as $article) partial('article', ['article' => $article]); ?></div>
</section>
<?php endif; ?>
