<section class="wrap form-page section">
  <p class="sim">Invoice simulasi: bukan bukti pembayaran.</p>
  <h1><?= e($order['code']) ?></h1>
  <dl class="facts facts--invoice">
    <dt>Pemesan</dt><dd><?= e($order['username']) ?></dd>
    <dt>Rumah adat</dt><dd><?= e($order['title']) ?></dd>
    <dt>Tanggal kunjungan</dt><dd><?= e(tanggal($order['visit_date'])) ?></dd>
    <dt>Dipesan pada</dt><dd><?= e(tanggal($order['created_at'])) ?></dd>
    <dt>Jumlah</dt><dd><?= (int) $order['quantity'] ?> tiket</dd>
    <dt>Harga per tiket</dt><dd><?= rupiah($order['unit_price']) ?></dd>
    <dt>Total</dt><dd class="price"><?= rupiah($order['total_price']) ?></dd>
    <dt>Status</dt><dd><span class="badge badge--<?= e($order['status']) ?>"><?= e(UserController::ORDER_STATUSES[$order['status']]) ?></span></dd>
  </dl>
  <p class="actions"><a href="<?= e(url('/pesanan')) ?>">Lihat semua pesanan</a></p>
  <?php if ($order['status'] === 'dipesan'): ?>
  <form method="post" action="<?= e(url('/pesanan/' . $order['code'] . '/batal')) ?>" data-confirm="Batalkan pesanan <?= e($order['code']) ?>?">
    <?= csrf_field() ?><button class="button button--ghost">Batalkan pesanan</button>
  </form>
  <?php endif; ?>
</section>
