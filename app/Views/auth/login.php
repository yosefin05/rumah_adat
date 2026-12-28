<section class="wrap form-page section">
  <h1>Masuk</h1>
  <?php partial('errors', compact('errors')); ?>
  <form method="post" action="<?= e(url('/masuk')) ?>" class="form">
    <?= csrf_field() ?>
    <label>Username<input name="username" value="<?= e(input('username')) ?>" autocomplete="username" required></label>
    <label>Password<input type="password" name="password" autocomplete="current-password" required></label>
    <button class="button">Masuk</button>
  </form>
  <p>Belum punya akun? <a href="<?= e(url('/daftar')) ?>">Daftar</a>. Lupa password? Minta admin mengatur ulang.</p>
</section>
