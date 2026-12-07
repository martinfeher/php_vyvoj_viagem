<?php

use App\Config\AppSettings;
use App\Support\Str;

/** @var AppSettings $settings */
/** @var array<string, string> $menuPaths */
$menuPaths = $menuPaths ?? [];
?>
<!DOCTYPE html>
<html lang="cs">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?php echo Str::h($pageTitle) ?> | <?php echo AppSettings::APP_NAME ?></title>
<link rel="stylesheet" href="/assets/css/style.css">
</head>
<body>

<div id="header">
  <a href="/" class="logo"><?php echo AppSettings::APP_NAME ?></a>
  <ul id="menu">
<?php foreach ($menu as $key => $title) {
    $href = $menuPaths[$key] ?? '/' . $key;
    ?>
    <li<?php if ($key === $url1) echo ' class="active"' ?>><a href="<?php echo Str::h($href) ?>"><?php echo Str::h($title) ?></a></li>
<?php } ?>
  </ul>
  <span class="user">Přihlášen: <b><?php echo Str::h($_SESSION['user'] ?? AppSettings::APP_USER) ?></b></span>
</div>

<div id="main_content">
<?php echo $content ?>
</div>

<div id="footer">
  <?php echo AppSettings::APP_NAME ?> <?php echo AppSettings::APP_VERSION ?>
  &middot; vygenerováno za <?php echo number_format(microtime(true) - $timeStart, 2, ',', ' ') ?> s
<?php if (!$settings->devConsoleEnabled()) { ?>
  &middot; SQL dotazů: <?php echo $db->queryCount ?>
<?php } ?>
</div>

<script src="/assets/js/app.js" defer></script>
<?php if ($settings->devConsoleEnabled()) {
    include __DIR__ . '/dev_console.php';
} ?>
</body>
</html>