<h1>Pengguna</h1>
<form class="filters" method="get" action="<?= e(url('/admin/pengguna')) ?>">
  <label>Cari username atau email<input type="search" name="q" value="<?= e($q) ?>"></label><button class="button button--ghost">Cari</button>
</form>
<?php if (!$users): ?><p class="empty">Tidak ada pengguna yang cocok.</p><?php endif; ?>
<ul class="list">
<?php foreach ($users as $u): ?>
  <li>
    <div><strong><?= e($u['username']) ?></strong><br><?= e($u['email']) ?></div>
    <form class="inline" method="post" action="<?= e(url("/admin/pengguna/{$u['id']}")) ?>" data-confirm="Simpan perubahan akun <?= e($u['username']) ?>?">
      <?= csrf_field() ?>
      <select name="role" aria-label="Role"><?php foreach (UserController::ROLES as $k => $r): ?><option value="<?= $k ?>"<?= $u['role'] === $k ? ' selected' : '' ?>><?= $r ?></option><?php endforeach; ?></select>
      <select name="is_active" aria-label="Status akun"><option value="1">Aktif</option><option value="0"<?= $u['is_active'] ? '' : ' selected' ?>>Nonaktif</option></select>
      <input type="password" name="password" placeholder="Password baru (opsional)" aria-label="Password baru" autocomplete="new-password" minlength="8" maxlength="72">
      <button class="button button--ghost">Simpan</button>
    </form>
  </li>
<?php endforeach; ?>
</ul>
<?php partial('pagination', compact('page', 'pages')); ?>
