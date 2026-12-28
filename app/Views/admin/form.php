<?php $id = $item['id'] ?? null; $v = fn (string $k) => e($item[$k] ?? ''); ?>
<div class="head-row">
  <h1><?= e($title) ?></h1>
  <?php if ($id): ?><a class="button button--ghost" href="<?= e(url("/admin/$type/$id/pratinjau")) ?>">Pratinjau versi tersimpan</a><?php endif; ?>
</div>
<?php partial('errors', compact('errors')); ?>
<form class="form editor" method="post" enctype="multipart/form-data" action="<?= e(url("/admin/$type" . ($id ? "/$id" : ''))) ?>">
  <?= csrf_field() ?>
  <div class="editor__main">
    <label>Judul<input name="title" value="<?= $v('title') ?>" required maxlength="160"></label>
    <label>Ringkasan<textarea name="excerpt" rows="2" maxlength="400"><?= $v('excerpt') ?></textarea></label>
    <?php foreach ($config['fields'] as $field => $label): ?>
      <label><?= e($label) ?><textarea name="<?= $field ?>" rows="<?= $field === 'body' ? 10 : 4 ?>"><?= $v($field) ?></textarea></label>
    <?php endforeach; ?>
  </div>
  <div class="editor__side panel">
    <label>Status<select name="status">
      <?php foreach (ContentController::STATUSES as $k => $s): ?><option value="<?= $k ?>"<?= ($item['status'] ?? 'draft') === $k ? ' selected' : '' ?>><?= $s ?></option><?php endforeach; ?>
    </select></label>
    <label>Kategori<select name="category_id"><option value="">Tanpa kategori</option>
      <?php foreach ($categories as $c): ?><option value="<?= $c['id'] ?>"<?= ($item['category_id'] ?? null) == $c['id'] ? ' selected' : '' ?>><?= e($c['name']) ?></option><?php endforeach; ?>
    </select></label>
    <?php if ($type === 'rumah'): ?>
      <label>Provinsi<select name="province_id"><option value="">Pilih provinsi</option>
        <?php foreach ($provinces as $p): ?><option value="<?= $p['id'] ?>"<?= ($item['province_id'] ?? null) == $p['id'] ? ' selected' : '' ?>><?= e($p['name']) ?></option><?php endforeach; ?>
      </select></label>
      <label>Harga tiket (rupiah)<input type="number" name="ticket_price" min="0" max="100000000" value="<?= $v('ticket_price') ?>"><small>Kosongkan bila tidak menjual tiket.</small></label>
      <label class="check"><input type="checkbox" name="featured" value="1"<?= !empty($item['featured']) ? ' checked' : '' ?>> Tampilkan di beranda</label>
    <?php endif; ?>
    <?php if (!empty($item['cover_image'])): ?><img src="<?= e(image_url($item['cover_image'])) ?>" alt="Foto sampul saat ini"><?php endif; ?>
    <label>Foto sampul<input type="file" name="cover" accept="image/jpeg,image/png,image/webp"><small>JPG, PNG, atau WebP, maksimal 2 MB.</small></label>
    <button class="button">Simpan</button>
  </div>
</form>

<?php if ($id && $type === 'rumah'): ?>
<section>
  <h2>Galeri</h2>
  <?php if (!$gallery): ?><p class="empty">Belum ada foto tambahan.</p><?php endif; ?>
  <div class="gallery"><?php foreach ($gallery as $image): ?>
    <figure><img src="<?= e(image_url($image['path'])) ?>" alt="<?= e($image['caption']) ?>"><figcaption><?= e($image['caption']) ?></figcaption>
      <form method="post" action="<?= e(url("/admin/galeri/{$image['id']}/hapus")) ?>" data-confirm="Hapus foto ini dari galeri?"><?= csrf_field() ?><button class="linklike">Hapus foto</button></form>
    </figure>
  <?php endforeach; ?></div>
  <form class="filters" method="post" enctype="multipart/form-data" action="<?= e(url("/admin/rumah/$id/galeri")) ?>">
    <?= csrf_field() ?>
    <label>Foto<input type="file" name="image" accept="image/jpeg,image/png,image/webp" required></label>
    <label>Keterangan<input name="caption" maxlength="200"></label>
    <button class="button button--ghost">Tambah foto</button>
  </form>
</section>
<?php endif; ?>

<?php if ($id && ($item['status'] ?? '') === 'archived'): ?>
<form method="post" action="<?= e(url("/admin/$type/$id/hapus")) ?>" data-confirm="Hapus permanen &quot;<?= $v('title') ?>&quot;? Tindakan ini tidak bisa dibatalkan.">
  <?= csrf_field() ?><button class="button button--danger">Hapus permanen</button>
</form>
<?php endif; ?>
