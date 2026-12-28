<h1>Wilayah dan kategori</h1>
<?php
$groups = [
    'wilayah' => ['Wilayah', $regions, 'provinsi'],
    'provinsi' => ['Provinsi', $provinces, 'rumah adat'],
    'kategori' => ['Kategori', $categories, 'konten'],
];
foreach ($groups as $kind => [$label, $rows, $unit]): ?>
<details class="group"<?= $kind !== 'provinsi' ? ' open' : '' ?>>
  <summary><?= $label ?> (<?= count($rows) ?>)</summary>
  <ul class="list">
    <?php foreach ($rows as $row): ?>
      <li>
        <form class="inline" method="post" action="<?= e(url("/admin/taksonomi/$kind")) ?>">
          <?= csrf_field() ?><input type="hidden" name="id" value="<?= $row['id'] ?>">
          <input name="name" value="<?= e($row['name']) ?>" aria-label="Nama <?= strtolower($label) ?>" required maxlength="80">
          <button class="linklike">Simpan</button>
        </form>
        <span><?= isset($row['type']) ? ($row['type'] === 'house' ? 'rumah adat, ' : 'artikel, ') : '' ?><?= (int) $row['used'] ?> <?= $unit ?></span>
        <?php if (!$row['used']): ?>
          <form method="post" action="<?= e(url("/admin/taksonomi/$kind/{$row['id']}/hapus")) ?>" data-confirm="Hapus <?= e($row['name']) ?>?"><?= csrf_field() ?><button class="linklike">Hapus</button></form>
        <?php endif; ?>
      </li>
    <?php endforeach; ?>
  </ul>
  <form class="filters" method="post" action="<?= e(url("/admin/taksonomi/$kind")) ?>">
    <?= csrf_field() ?>
    <label><?= $label ?> baru<input name="name" required maxlength="80"></label>
    <?php if ($kind === 'provinsi'): ?><label>Wilayah<select name="region_id"><?php foreach ($regions as $r): ?><option value="<?= $r['id'] ?>"><?= e($r['name']) ?></option><?php endforeach; ?></select></label><?php endif; ?>
    <?php if ($kind === 'kategori'): ?><label>Untuk<select name="type"><option value="house">Rumah adat</option><option value="article">Artikel</option></select></label><?php endif; ?>
    <button class="button button--ghost">Tambah</button>
  </form>
</details>
<?php endforeach; ?>
