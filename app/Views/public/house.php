<?php
$sections = ['body' => 'Deskripsi', 'history' => 'Sejarah', 'architecture' => 'Karakteristik arsitektur',
    'materials' => 'Material dan struktur', 'philosophy' => 'Makna filosofis', 'extra' => 'Informasi tambahan'];
?>
<article class="wrap section">
  <?php if ($preview): ?><p class="notice">Pratinjau. Status saat ini: <?= e(ContentController::STATUSES[$house['status']]) ?>.
    <a href="<?= e(url('/admin/rumah/' . $house['id'])) ?>">Kembali mengubah</a></p><?php endif; ?>
  <header class="detail">
    <div>
      <h1><?= e($house['title']) ?></h1>
      <p class="lead"><?= e($house['excerpt']) ?></p>
      <dl class="facts">
        <dt>Provinsi</dt><dd><?= e($house['province'] ?? 'Belum dipilih') ?></dd>
        <dt>Wilayah</dt><dd><?= e($house['region'] ?? 'Belum dipilih') ?></dd>
        <dt>Kategori</dt><dd><?= e($house['category'] ?? 'Tanpa kategori') ?></dd>
      </dl>
    </div>
    <figure class="roofed"><img src="<?= e(image_url($house['cover_image'])) ?>" alt="<?= e($house['title']) ?>" width="560" height="420"></figure>
  </header>

  <div class="split">
    <div class="prose">
      <?php foreach ($sections as $key => $label): if (empty($house[$key])) continue; ?>
        <h2><?= e($label) ?></h2>
        <?php foreach (preg_split('/\R{2,}/', $house[$key]) as $paragraph): ?><p><?= nl2br(e($paragraph)) ?></p><?php endforeach; ?>
      <?php endforeach; ?>
      <?php if ($gallery): ?>
        <h2>Galeri</h2>
        <div class="gallery"><?php foreach ($gallery as $image): ?>
          <figure><img src="<?= e(image_url($image['path'])) ?>" alt="<?= e($image['caption'] ?: $house['title']) ?>" loading="lazy">
            <figcaption><?= e($image['caption']) ?></figcaption></figure>
        <?php endforeach; ?></div>
      <?php endif; ?>
    </div>
    <?php if ($house['ticket_price'] !== null && !$preview): ?>
    <aside class="panel">
      <h2>Tiket kunjungan</h2>
      <p class="price"><?= rupiah($house['ticket_price']) ?> <small>per tiket</small></p>
      <p>Simulasi pemesanan. Tidak ada pembayaran.</p>
      <a class="button" href="<?= e(url('/pesan/' . $house['slug'])) ?>">Pesan tiket</a>
    </aside>
    <?php endif; ?>
  </div>
</article>
<?php if ($related): ?>
<section class="wrap section">
  <h2>Dari wilayah yang sama</h2>
  <div class="grid"><?php foreach ($related as $item) partial('card', ['house' => $item]); ?></div>
</section>
<?php endif; ?>
