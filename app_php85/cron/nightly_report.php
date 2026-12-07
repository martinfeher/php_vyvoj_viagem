<?php

declare(strict_types=1);

// 15 2 * * * www-data php /var/www/html/cron/nightly_report.php > /dev/null 2>&1

if (PHP_SAPI !== 'cli') {
    header('HTTP/1.1 403 Forbidden');
    die('Skript lze spustit pouze z příkazové řádky.');
}

use App\Config\AppSettings;
use App\Core\Container;
use App\Core\View;
use App\Domain\OwnerType;
use App\Infrastructure\CurlHttpClient;
use App\Infrastructure\ReportUri;
use App\Support\AppLog;
use App\Support\Str;

/** @var AppSettings $settings */
$settings = require dirname(__DIR__) . '/src/bootstrap.php';

View::configure($settings);
AppLog::configure($settings);

function cron_log(string $msg): void
{
    $line = date('Y-m-d H:i:s') . ' [nightly] ' . $msg;
    echo $line . PHP_EOL;
    AppLog::write('cron.log', '[nightly] ' . $msg);
}

$container = new Container($settings);
$db = $container->db;
if (!$db->connect()) {
    echo "Nepodařilo se připojit k databázi.\n";
    exit(1);
}

$municipalities = $container->municipalities;
$http = new CurlHttpClient();

$timeStart = microtime(true);
$runDate = date('Y-m-d');
$hostname = trim((string) shell_exec('hostname'));

cron_log('Start, server ' . $hostname);

$stats = [];
$stats['owners_total'] = (int) $db->queryValue('SELECT COUNT(*) FROM owners');
$stats['owners_f'] = 0;
$stats['owners_p'] = 0;
$stats['owners_other'] = 0;

$res = $db->query('SELECT type, COUNT(*) AS cnt FROM owners GROUP BY type');
if ($res !== false) {
    while ($r = $res->fetchAssoc()) {
        switch ($r['type']) {
            case OwnerType::Person->value:
                $stats['owners_f'] = (int) $r['cnt'];
                break;
            case OwnerType::Company->value:
                $stats['owners_p'] = (int) $r['cnt'];
                break;
            default:
                $stats['owners_other'] += (int) $r['cnt'];
        }
    }
}

$stats['parcels_total'] = (int) $db->queryValue('SELECT COUNT(*) FROM parcels');
$stats['parcels_area'] = (int) $db->queryValue('SELECT SUM(area_m2) FROM parcels');
$stats['ownerships_total'] = (int) $db->queryValue('SELECT COUNT(*) FROM ownerships');
$stats['notes_total'] = (int) $db->queryValue('SELECT COUNT(*) FROM owner_notes');
$stats['notes_24h'] = (int) $db->queryValue('SELECT COUNT(*) FROM owner_notes WHERE created_at >= NOW() - INTERVAL 1 DAY');
$stats['do_not_contact'] = (int) $db->queryValue('SELECT COUNT(*) FROM owners WHERE do_not_contact = 1');
$stats['duedate_empty'] = (int) $db->queryValue("SELECT COUNT(*) FROM owners WHERE duedate = '0000-00-00'");
$stats['duedate_overdue'] = (int) $db->queryValue("SELECT COUNT(*) FROM owners WHERE duedate <> '0000-00-00' AND duedate < CURDATE()");

$top = $db->queryResult('SELECT municipality_id, COUNT(*) AS cnt FROM owners GROUP BY municipality_id ORDER BY cnt DESC, municipality_id LIMIT 10');
$landTypes = $db->queryResult('SELECT land_type, COUNT(*) AS cnt, SUM(area_m2) AS area FROM parcels GROUP BY land_type ORDER BY area DESC');

$report = [];
$report[] = 'NOČNÍ REPORT – ' . AppSettings::APP_NAME;
$report[] = 'Datum: ' . date('d.m.Y H:i') . ', server: ' . $hostname;
$report[] = str_repeat('=', 60);
$report[] = sprintf('%-40s %15s', 'Vlastníci celkem', number_format($stats['owners_total'], 0, ',', ' '));
$report[] = sprintf('%-40s %15s', '  z toho fyzické osoby', number_format($stats['owners_f'], 0, ',', ' '));
$report[] = sprintf('%-40s %15s', '  z toho právnické osoby', number_format($stats['owners_p'], 0, ',', ' '));
$report[] = sprintf('%-40s %15s', 'Parcely', number_format($stats['parcels_total'], 0, ',', ' '));
$report[] = sprintf('%-40s %15s', 'Výměra parcel celkem (ha)', number_format($stats['parcels_area'] / 10000, 2, ',', ' '));
$report[] = sprintf('%-40s %15s', 'Vlastnické vztahy', number_format($stats['ownerships_total'], 0, ',', ' '));
$report[] = sprintf('%-40s %15s', 'Poznámky celkem / za 24 h', $stats['notes_total'] . ' / ' . $stats['notes_24h']);
$report[] = sprintf('%-40s %15s', 'Zákaz oslovení', number_format($stats['do_not_contact'], 0, ',', ' '));
$report[] = sprintf('%-40s %15s', 'Bez termínu oslovení', number_format($stats['duedate_empty'], 0, ',', ' '));
$report[] = sprintf('%-40s %15s', 'Termín oslovení po splatnosti', number_format($stats['duedate_overdue'], 0, ',', ' '));
$report[] = '';
$report[] = 'Obce s nejvíce vlastníky:';
foreach ($top as $i => $t) {
    $name = $municipalities->getName((int) $t['municipality_id']) ?? '';
    $report[] = sprintf('%3d. %-45s %8d', $i + 1, $name, (int) $t['cnt']);
}
$report[] = '';
$report[] = 'Druhy pozemků:';
foreach ($landTypes as $lt) {
    $report[] = sprintf(
        '  %-35s %9d parcel %14s ha',
        Str::mbUcFirst((string) $lt['land_type']),
        (int) $lt['cnt'],
        number_format((int) $lt['area'] / 10000, 2, ',', ' ')
    );
}

$duration = round(microtime(true) - $timeStart, 2);
$report[] = '';
$report[] = 'Doba výpočtu: ' . $duration . ' s';

$reportDir = $settings->reportDir();
if (!is_dir($reportDir)) {
    mkdir($reportDir, 0775, true);
}

$reportFile = $reportDir . '/nightly_' . $runDate . '.txt';
if (!file_put_contents($reportFile, implode(PHP_EOL, $report) . PHP_EOL)) {
    cron_log('CHYBA: report nelze zapsat do ' . $reportFile);
    exit(1);
}
cron_log('Report uložen: ' . $reportFile);

$in = [
    'run_date' => $runDate,
    'hostname' => $hostname,
    'duration' => $duration,
    'owners_total' => $stats['owners_total'],
    'report_file' => basename($reportFile),
    'created_at' => date('Y-m-d H:i:s'),
];

if (!$db->insert($in, 'report_runs')) {
    cron_log('Běh za ' . $runDate . ' už je v historii zapsaný, záznam přeskočen.');
}

$pingUrl = ReportUri::withQuery($settings->reportPingUrl, ['date' => $runDate, 'host' => $hostname]);
$ping = $http->ping($pingUrl);
if ($ping['ok']) {
    cron_log('Reportovací služba: OK (' . $ping['msg'] . ')');
} else {
    cron_log('Reportovací služba nedostupná: ' . $ping['msg']);
}

$uploaded = $http->uploadReport($settings->reportUploadUrl, $reportFile);
if ($uploaded) {
    cron_log('Report odeslán.');
} else {
    cron_log('Report se nepodařilo odeslat, zůstává jen lokálně.');
}

cron_log('Hotovo za ' . round(microtime(true) - $timeStart, 2) . ' s, SQL dotazů: ' . $db->queryCount);