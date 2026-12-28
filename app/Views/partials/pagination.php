<?php if ($pages > 1): $path = substr((string) parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH), strlen(base_path())); $query = array_filter($_GET, 'is_string'); ?>
<nav class="pager" aria-label="Halaman">
  <?php if ($page > 1): ?><a href="<?= e(url($path, ['halaman' => $page - 1] + $query)) ?>">Sebelumnya</a><?php endif; ?>
  <span>Halaman <?= $page ?> dari <?= $pages ?></span>
  <?php if ($page < $pages): ?><a href="<?= e(url($path, ['halaman' => $page + 1] + $query)) ?>">Berikutnya</a><?php endif; ?>
</nav>
<?php endif; ?>
