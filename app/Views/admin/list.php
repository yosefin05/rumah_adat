<div class="head-row">
  <h1><?= e($config['label']) ?></h1>
  <a class="button" href="<?= e(url("/admin/$type/baru")) ?>">Tambah <?= e(strtolower($config['label'])) ?></a>
</div>
<form class="filters" method="get" action="<?= e(url("/admin/$type")) ?>">
  <label>Cari judul<input type="search" name="q" value="<?= e($q) ?>" maxlength="80"></label>
  <label>Status<select name="status"><option value="">Semua status</option>
    <?php foreach (ContentController::STATUSES as $k => $v): ?><option value="<?= $k ?>"<?= $status === $k ? ' selected' : '' ?>><?= $v ?></option><?php endforeach; ?>
  </select></label>
  <button class="button button--ghost">Terapkan</button>
</form>
<?php if (!$items): ?><p class="empty">Tidak ada konten yang cocok.</p><?php else: ?>
<table class="table">
  <thead><tr><th>Sampul</th><th>Judul</th><th>Kategori</th><th>Status</th><th>Diubah</th></tr></thead>
  <tbody><?php foreach ($items as $item): ?>
    <tr>
      <td data-label="Sampul"><img class="thumb" src="<?= e(image_url($item['cover_image'])) ?>" alt=""></td>
      <td data-label="Judul"><a href="<?= e(url("/admin/$type/{$item['id']}")) ?>"><?= e($item['title']) ?></a></td>
      <td data-label="Kategori"><?= e($item['category'] ?? 'Tanpa kategori') ?></td>
      <td data-label="Status"><span class="badge badge--<?= e($item['status']) ?>"><?= e(ContentController::STATUSES[$item['status']]) ?></span></td>
      <td data-label="Diubah"><?= e(tanggal($item['updated_at'])) ?></td>
    </tr>
  <?php endforeach; ?></tbody>
</table>
<?php endif; ?>
<p><?= $total ?> entri.</p>
<?php partial('pagination', compact('page', 'pages')); ?>
