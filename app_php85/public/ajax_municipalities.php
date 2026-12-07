<?php

declare(strict_types=1);

use App\Core\Container;
use App\Repository\MunicipalityRepository;

require dirname(__DIR__) . '/vendor/autoload.php';

date_default_timezone_set('Europe/Prague');

$container = new Container();
if (!$container->db->connect()) {
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode([]);
    exit;
}

header('Content-Type: application/json; charset=utf-8');

$q = trim((string) ($_GET['q'] ?? ''));
$repo = new MunicipalityRepository($container->db);
$rows = $repo->autocomplete($q);

$out = [];
foreach ($rows as $r) {
    $out[] = [
        'id' => $r['id'],
        'code' => $r['code'],
        'value' => $r['name'],
        'label' => $r['name'] . ' (okres ' . $r['district'] . ')',
    ];
}

echo json_encode($out);