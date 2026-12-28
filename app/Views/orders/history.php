<section class="wrap section">
  <h1>Riwayat pesanan</h1>
  <p class="sim">Semua pesanan di sini adalah simulasi.</p>
  <?php if (!$orders): ?>
    <p class="empty">Belum ada pesanan. <a href="<?= e(url('/jelajah')) ?>">Pilih rumah adat</a>.</p>
  <?php else: ?>
  <table class="table">
    <thead><tr><th>Nomor</th><th>Rumah adat</th><th>Kunjungan</th><th>Jumlah</th><th>Total</th><th>Status</th></tr></thead>
    <tbody><?php foreach ($orders as $o): ?>
      <tr>
        <td data-label="Nomor"><a href="<?= e(url('/pesanan/' . $o['code'])) ?>"><?= e($o['code']) ?></a></td>
        <td data-label="Rumah adat"><?= e($o['title']) ?></td>
        <td data-label="Kunjungan"><?= e(tanggal($o['visit_date'])) ?></td>
        <td data-label="Jumlah"><?= (int) $o['quantity'] ?></td>
        <td data-label="Total"><?= rupiah($o['total_price']) ?></td>
        <td data-label="Status"><span class="badge badge--<?= e($o['status']) ?>"><?= e(UserController::ORDER_STATUSES[$o['status']]) ?></span></td>
      </tr>
    <?php endforeach; ?></tbody>
  </table>
  <?php endif; ?>
  <?php partial('pagination', compact('page', 'pages')); ?>
</section>
