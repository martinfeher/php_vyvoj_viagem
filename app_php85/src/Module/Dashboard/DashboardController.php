<?php

declare(strict_types=1);

namespace App\Module\Dashboard;

use App\Config\AppSettings;
use App\Core\View;
use App\Http\HtmlResponse;
use App\Http\Request;
use App\Http\Response;
use App\Infrastructure\PdoDatabase;

final class DashboardController
{
    public function __construct(
        private readonly PdoDatabase $db,
        private readonly AppSettings $settings,
    ) {
    }

    public function handle(Request $request, string $action): Response
    {
        if ($action !== '') {
            return new HtmlResponse('Přehled', '<h1>Stránka nenalezena</h1>');
        }

        $row = $this->db->queryOneResult(
            'SELECT
                (SELECT COUNT(*) FROM owners) AS owners_cnt,
                (SELECT COUNT(*) FROM parcels) AS parcels_cnt,
                (SELECT COUNT(*) FROM ownerships) AS ownerships_cnt,
                (SELECT COUNT(*) FROM municipalities) AS municipalities_cnt'
        );

        $stats = [
            ['title' => 'Vlastníci', 'value' => (int) ($row['owners_cnt'] ?? 0), 'url' => 'index.php?url=owners'],
            ['title' => 'Parcely', 'value' => (int) ($row['parcels_cnt'] ?? 0), 'url' => ''],
            ['title' => 'Vlastnické vztahy', 'value' => (int) ($row['ownerships_cnt'] ?? 0), 'url' => ''],
            ['title' => 'Obce', 'value' => (int) ($row['municipalities_cnt'] ?? 0), 'url' => 'index.php?url=municipalities'],
        ];

        $notes = $this->db->queryResult(
            'SELECT n.*, o.type, o.title, o.first_name, o.last_name
            FROM owner_notes n
            LEFT JOIN owners o ON o.id = n.owner_id
            ORDER BY n.id DESC
            LIMIT 10'
        );

        $reports = glob($this->settings->reportDir() . '/nightly_*.txt') ?: [];
        rsort($reports);
        $lastReport = $reports !== [] ? $reports[0] : '';

        $runs = $this->db->queryResult('SELECT * FROM report_runs ORDER BY run_date DESC LIMIT 5');

        return new HtmlResponse(
            'Přehled',
            View::render('dashboard/index', [
                'stats' => $stats,
                'notes' => $notes,
                'runs' => $runs,
                'lastReport' => $lastReport,
            ]),
        );
    }
}