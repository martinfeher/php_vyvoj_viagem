<?php

$db_time_ms = 0;
foreach ($db->query_log as $q)
{
  $db_time_ms += $q['time_ms'];
}
$page_time = microtime(true) - $time_start;
?>
<details id="dev-console">
  <summary id="dev-console-summary">
    SQL: <?php echo (int) $db->query_count ?>
    &middot; DB: <?php echo h(number_format($db_time_ms, 2, ',', ' ')) ?> ms
    &middot; Stránka: <?php echo h(number_format($page_time, 2, ',', ' ')) ?> s
  </summary>
  <div id="dev-console-panel">
<?php if (empty($db->query_log)) { ?>
    <p class="dev-console-empty">Žádné zaznamenané dotazy.</p>
<?php } else { ?>
    <ol class="dev-console-queries">
<?php
$i = 0;
foreach ($db->query_log as $q)
{
  $i++;
  $slow_class = $q['time_ms'] > 100 ? ' dev-console-query--slow' : '';
  $params = isset($q['params']) ? $q['params'] : array();
?>
      <li class="dev-console-query<?php echo $slow_class ?>">
        <div class="dev-console-query-meta">
          <span class="dev-console-query-num">#<?php echo $i ?></span>
          <span class="dev-console-query-time"><?php echo h(number_format($q['time_ms'], 2, ',', ' ')) ?> ms</span>
        </div>
        <pre class="dev-console-sql"><?php echo h($q['sql']) ?></pre>
<?php if (!empty($params)) { ?>
        <code class="dev-console-params"><?php echo h(json_encode($params, JSON_UNESCAPED_UNICODE)) ?></code>
<?php } ?>
      </li>
<?php } ?>
    </ol>
<?php } ?>
  </div>
</details>