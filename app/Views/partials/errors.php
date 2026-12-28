<?php if (!empty($errors)): ?>
  <div class="notice notice--error" role="alert">
    <ul><?php foreach ($errors as $error): ?><li><?= e($error) ?></li><?php endforeach; ?></ul>
  </div>
<?php endif; ?>
