<?php

use App\Support\Str;

$queries = $db->queryLog();
$dbTimeMs = 0.0;
foreach ($queries as $q) {
    $dbTimeMs += $q['time_ms'];
}
$pageTime = microtime(true) - $timeStart;
?>
<details id="dev-console">
  <summary id="dev-console-summary">
    SQL: <?php echo (int) $db->queryCount ?>
    &middot; DB: <?php echo Str::h(number_format($dbTimeMs, 2, ',', ' ')) ?> ms
    &middot; Stránka: <?php echo Str::h(number_format($pageTime, 2, ',', ' ')) ?> s
  </summary>
  <div id="dev-console-panel">
<?php if ($queries === []) { ?>
    <p class="dev-console-empty">Žádné zaznamenané dotazy.</p>
<?php } else { ?>
    <ol class="dev-console-queries">
<?php foreach ($queries as $i => $q) {
    $slowClass = $q['time_ms'] > 100 ? ' dev-console-query--slow' : '';
    $params = $q['params'];
    ?>
      <li class="dev-console-query<?php echo $slowClass ?>">
        <div class="dev-console-query-meta">
          <span class="dev-console-query-num">#<?php echo $i + 1 ?></span>
          <span class="dev-console-query-time"><?php echo Str::h(number_format($q['time_ms'], 2, ',', ' ')) ?> ms</span>
        </div>
        <pre class="dev-console-sql"><?php echo Str::h($q['sql']) ?></pre>
<?php if ($params !== []) { ?>
        <code class="dev-console-params"><?php echo Str::h((string) json_encode($params, JSON_UNESCAPED_UNICODE)) ?></code>
<?php } ?>
      </li>
<?php } ?>
    </ol>
<?php } ?>
  </div>
</details>