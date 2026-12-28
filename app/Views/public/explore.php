<section class="wrap section">
  <h1>Jelajah rumah adat</h1>
  <form class="filters" method="get" action="<?= e(url('/jelajah')) ?>">
    <label>Cari<input type="search" name="q" value="<?= e($filters['q']) ?>" placeholder="Nama, provinsi, atau kata kunci" maxlength="80"></label>
    <label>Wilayah<select name="wilayah"><option value="">Semua wilayah</option>
      <?php foreach ($regions as $r): ?><option value="<?= e($r['slug']) ?>"<?= $filters['wilayah'] === $r['slug'] ? ' selected' : '' ?>><?= e($r['name']) ?></option><?php endforeach; ?>
    </select></label>
    <label>Provinsi<select name="provinsi"><option value="">Semua provinsi</option>
      <?php foreach ($provinces as $p): ?><option value="<?= $p['id'] ?>"<?= $filters['provinsi'] === (string) $p['id'] ? ' selected' : '' ?>><?= e($p['name']) ?></option><?php endforeach; ?>
    </select></label>
    <label>Kategori<select name="kategori"><option value="">Semua kategori</option>
      <?php foreach ($categories as $c): ?><option value="<?= e($c['slug']) ?>"<?= $filters['kategori'] === $c['slug'] ? ' selected' : '' ?>><?= e($c['name']) ?></option><?php endforeach; ?>
    </select></label>
    <button class="button">Terapkan</button>
  </form>
  <p><?= $total ?> rumah adat ditemukan.<?php if (array_filter($filters, 'strlen')): ?> <a href="<?= e(url('/jelajah')) ?>">Hapus filter</a><?php endif; ?></p>
  <?php if (!$houses): ?>
    <p class="empty">Tidak ada yang cocok. Coba kata kunci lain atau pilih semua wilayah.</p>
  <?php endif; ?>
  <div class="grid"><?php foreach ($houses as $house) partial('card', ['house' => $house]); ?></div>
  <?php partial('pagination', compact('page', 'pages')); ?>
</section>
