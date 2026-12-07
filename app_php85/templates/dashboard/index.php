<?php

use App\Support\Format;
use App\Support\Http;
use App\Support\Str;
?>
<h1>Přehled</h1>

<div class="cards">
<?php foreach ($stats as $s) { ?>
  <div class="card">
    <div class="card_value"><?php echo number_format($s['value'], 0, ',', ' ') ?></div>
    <div class="card_title"><?php if ($s['url']) { ?><a href="<?php echo Str::h($s['url']) ?>"><?php echo Str::h($s['title']) ?></a><?php } else echo Str::h($s['title']) ?></div>
  </div>
<?php } ?>
</div>

<h2>Poslední poznámky</h2>

<?php if (count($notes) === 0) { ?>
  <p class="empty">Žádné poznámky.</p>
<?php } else { ?>
<table class="list">
  <thead>
    <tr><th style="width: 15%">Datum</th><th style="width: 25%">Vlastník</th><th>Poznámka</th><th style="width: 12%">Zapsal</th></tr>
  </thead>
  <tbody>
<?php foreach ($notes as $n) { ?>
    <tr>
      <td><?php echo Format::datetime($n['created_at'] ?? null) ?></td>
      <td><a href="<?php echo Str::h(Http::to('/owners/' . (int) $n['owner_id'])) ?>"><?php echo Str::h(Format::ownerName($n)) ?></a></td>
      <td><?php echo Str::trimText((string) $n['note'], 120) ?></td>
      <td><?php echo Str::h($n['created_by']) ?></td>
    </tr>
<?php } ?>
  </tbody>
</table>
<?php } ?>

<h2>Noční report</h2>

<?php if (count($runs)) { ?>
<p class="hint">
  Poslední běhy:
<?php foreach ($runs as $run) { ?>
  <?php echo Format::date($run['run_date'] ?? null) ?> (<?php echo Str::h($run['duration']) ?> s)<?php if ($run !== end($runs)) echo ',' ?>
<?php } ?>
</p>
<?php } ?>

<?php if ($lastReport) { ?>
  <pre class="report"><?php echo Str::h(file_get_contents($lastReport)) ?></pre>
<?php } else { ?>
  <p class="empty">Report zatím nebyl vygenerován. Spouští se v noci skriptem <code>cron/nightly_report.php</code>.</p>
<?php } ?>