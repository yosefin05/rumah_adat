<h1>Pesanan simulasi</h1>
<form class="filters" method="get" action="<?= e(url('/admin/pesanan')) ?>">
  <label>Cari nomor, pemesan, atau rumah<input type="search" name="q" value="<?= e($q) ?>"></label>
  <label>Status<select name="status"><option value="">Semua status</option><?php foreach (UserController::ORDER_STATUSES as $k => $s): ?><option value="<?= $k ?>"<?= $status === $k ? ' selected' : '' ?>><?= $s ?></option><?php endforeach; ?></select></label>
  <button class="button button--ghost">Terapkan</button>
</form>
<?php if (!$orders): ?><p class="empty">Belum ada pesanan yang cocok.</p><?php else: ?>
<table class="table">
  <thead><tr><th>Nomor</th><th>Pemesan</th><th>Rumah adat</th><th>Total</th><th>Status</th></tr></thead>
  <tbody><?php foreach ($orders as $o): ?>
    <tr>
      <td data-label="Nomor"><a href="<?= e(url('/pesanan/' . $o['code'])) ?>"><?= e($o['code']) ?></a></td>
      <td data-label="Pemesan"><?= e($o['username']) ?></td>
      <td data-label="Rumah adat"><?= e($o['title']) ?></td>
      <td data-label="Total"><?= rupiah($o['total_price']) ?></td>
      <td data-label="Status">
        <form class="inline" method="post" action="<?= e(url("/admin/pesanan/{$o['id']}")) ?>" data-confirm="Ubah status pesanan <?= e($o['code']) ?>?">
          <?= csrf_field() ?>
          <select name="status" aria-label="Status"><?php foreach (UserController::ORDER_STATUSES as $k => $s): ?><option value="<?= $k ?>"<?= $o['status'] === $k ? ' selected' : '' ?>><?= $s ?></option><?php endforeach; ?></select>
          <button class="linklike">Ubah</button>
        </form>
      </td>
    </tr>
  <?php endforeach; ?></tbody>
</table>
<?php endif; ?>
<?php partial('pagination', compact('page', 'pages')); ?>
