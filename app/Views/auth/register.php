<section class="wrap form-page section">
  <h1>Daftar</h1>
  <?php partial('errors', compact('errors')); ?>
  <form method="post" action="<?= e(url('/daftar')) ?>" class="form">
    <?= csrf_field() ?>
    <label>Username<input name="username" value="<?= e(input('username')) ?>" autocomplete="username" required minlength="3" maxlength="30" pattern="[A-Za-z0-9_.]+"></label>
    <label>Email<input type="email" name="email" value="<?= e(input('email')) ?>" autocomplete="email" required maxlength="190"></label>
    <label>Password<input type="password" name="password" autocomplete="new-password" required minlength="8" maxlength="72"><small>Minimal 8 karakter.</small></label>
    <button class="button">Buat akun</button>
  </form>
  <p>Sudah punya akun? <a href="<?= e(url('/masuk')) ?>">Masuk</a>.</p>
</section>
