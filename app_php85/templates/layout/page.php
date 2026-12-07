<?php

use App\Config;
use App\Support\Str;
use MatthiasMullie\Minify\CSS;

$minifier = new CSS(Config::root() . '/assets/css/style.css');
$css = $minifier->minify();
?>
<!DOCTYPE html>
<html lang="cs">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?php echo Str::h($pageTitle) ?> | <?php echo Config::APP_NAME ?></title>
<style><?php echo $css ?></style>
</head>
<body>

<div id="header">
  <a href="index.php" class="logo"><?php echo Config::APP_NAME ?></a>
  <ul id="menu">
<?php foreach ($menu as $key => $title) { ?>
    <li<?php if ($key === $url1) echo ' class="active"' ?>><a href="index.php?url=<?php echo Str::h($key) ?>"><?php echo Str::h($title) ?></a></li>
<?php } ?>
  </ul>
  <span class="user">Přihlášen: <b><?php echo Str::h($_SESSION['user'] ?? Config::APP_USER) ?></b></span>
</div>

<div id="main_content">
<?php echo $content ?>
</div>

<div id="footer">
  <?php echo Config::APP_NAME ?> <?php echo Config::APP_VERSION ?>
  &middot; vygenerováno za <?php echo number_format(microtime(true) - $timeStart, 2, ',', ' ') ?> s
<?php if (!Config::devConsoleEnabled()) { ?>
  &middot; SQL dotazů: <?php echo $db->queryCount ?>
<?php } ?>
</div>

<script><?php
$jsMin = new \MatthiasMullie\Minify\JS(Config::root() . '/assets/js/app.js');
echo $jsMin->minify();
?></script>
<?php if (Config::devConsoleEnabled()) {
    include __DIR__ . '/dev_console.php';
} ?>
</body>
</html>