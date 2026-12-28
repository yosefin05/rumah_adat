<h1>Ringkasan redaksi</h1>
<table class="table table--stats">
  <thead><tr><th>Konten</th><th>Terbit</th><th>Draft</th><th>Arsip</th></tr></thead>
  <tbody>
  <?php foreach (['houses' => ['rumah', 'Rumah adat'], 'articles' => ['artikel', 'Artikel']] as $key => [$type, $label]): ?>
    <tr><td data-label="Konten"><?= $label ?></td>
      <?php foreach (['published' => 'Terbit', 'draft' => 'Draft', 'archived' => 'Arsip'] as $status => $name): ?>
        <td data-label="<?= $name ?>"><a class="big" href="<?= e(url("/admin/$type", ['status' => $status])) ?>"><?= $counts[$key][$status] ?></a></td>
      <?php endforeach; ?>
    </tr>
  <?php endforeach; ?>
  </tbody>
</table>
<div class="split">
  <section>
    <h2>Terakhir diubah</h2>
    <?php if (!$recent): ?><p class="empty">Belum ada konten.</p><?php endif; ?>
    <ul class="list">
      <?php foreach ($recent as $item): ?>
        <li><a href="<?= e(url("/admin/{$item['type']}/{$item['id']}")) ?>"><?= e($item['title']) ?></a>
          <span class="badge badge--<?= e($item['status']) ?>"><?= e(ContentController::STATUSES[$item['status']]) ?></span></li>
      <?php endforeach; ?>
    </ul>
  </section>
  <section class="panel">
    <h2>Yang masih kurang</h2>
    <p><?= $incomplete ?> rumah adat terbit belum lengkap sejarah, arsitektur, material, atau filosofinya.</p>
    <p><?= count($empty) ?> provinsi belum punya rumah adat terbit<?= $empty ? ': ' . e(implode(', ', array_column($empty, 'name'))) : '' ?>.</p>
  </section>
</div>
