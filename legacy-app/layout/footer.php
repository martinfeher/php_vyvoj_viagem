
</div>

<div id="footer">
  <?php echo APP_NAME ?> <?php echo APP_VERSION ?>
  &middot; vygenerováno za <?php echo number_format(microtime(true) - $time_start, 2, ',', ' ') ?> s
<?php if (!dev_console_enabled()) { ?>
  &middot; SQL dotazů: <?php echo $db->query_count ?>
<?php } ?>
</div>

<script><?php echo Minify::file(ROOT . '/js/app.js') ?></script>
<?php if (dev_console_enabled()) require ROOT . '/layout/dev_console.php'; ?>
</body>
</html>
