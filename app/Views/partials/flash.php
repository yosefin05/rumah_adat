<?php foreach ($_SESSION['flash'] ?? [] as [$type, $message]): ?>
  <p class="notice notice--<?= e($type) ?>" role="status"><?= e($message) ?></p>
<?php endforeach; unset($_SESSION['flash']); ?>
