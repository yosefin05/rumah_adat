<section class="wrap form-page section">
  <p class="sim">Simulasi: tidak ada pembayaran dan tiket ini tidak berlaku.</p>
  <h1>Pesan tiket <?= e($house['title']) ?></h1>
  <?php partial('errors', compact('errors')); ?>
  <form method="post" action="<?= e(url('/pesan/' . $house['slug'])) ?>" class="form" data-price="<?= (int) $house['ticket_price'] ?>">
    <?= csrf_field() ?>
    <label>Jumlah tiket<input type="number" name="quantity" min="1" max="<?= OrderController::MAX_QUANTITY ?>" value="<?= e(input('quantity', '1')) ?>" required></label>
    <label>Tanggal kunjungan<input type="date" name="visit_date" min="<?= date('Y-m-d') ?>" max="<?= date('Y-m-d', strtotime('+1 year')) ?>" value="<?= e(input('visit_date')) ?>" required></label>
    <p>Harga per tiket: <?= rupiah($house['ticket_price']) ?></p>
    <p>Perkiraan total: <output><?= rupiah($house['ticket_price']) ?></output></p>
    <button class="button">Buat pesanan simulasi</button>
  </form>
</section>
