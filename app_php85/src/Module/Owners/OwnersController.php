<?php

declare(strict_types=1);

namespace App\Module\Owners;

use App\Config;
use App\Core\View;
use App\Infrastructure\PdoDatabase;
use App\Listing\DataTable;
use App\Repository\MunicipalityRepository;
use App\Repository\OwnerRepository;
use App\Support\AppLog;
use App\Support\Flash;
use App\Support\Format;
use App\Support\Http;
final class OwnersController
{
    public function __construct(
        private readonly PdoDatabase $db,
        private readonly OwnerRepository $owners,
        private readonly MunicipalityRepository $municipalities,
    ) {
    }

    public function handle(string $action): array
    {
        return match ($action) {
            'detail' => $this->detail(),
            'edit' => $this->edit(),
            'export' => $this->export(),
            default => $this->list(),
        };
    }

    private function list(): array
    {
        $builder = new OwnersListBuilder($this->db, $this->owners);
        $section = $builder->build();

        $section->addCol('Vlastník', 26, 'owner_html', 'html', false);
        $section->addCol('Typ', 10, 'type_label', 'string', false);
        $section->addCol('Narození / IČO', 10, 'birth_ico', 'string', false);
        $section->addCol('Obec', 16, 'municipality_html', 'html', false);
        $section->addCol('Parcel', 6, 'parcel_count', 'int', false);
        if ($section->hasFilter('municipality')) {
            $section->addCol('V obci', 10, 'in_municipality', 'html', false);
        }
        $section->addCol('Termín oslovení', 10, 'duedate_html', 'html', false);
        $section->addCol('Založeno', 12, 'o.created_at', 'datetime');

        ob_start();
        echo '<h1>Vlastníci pozemků</h1>';
        echo Flash::show();
        $section->show();
        echo '<p class="hint">
  Do pole <b>Hledat</b> lze zadat i osmimístné IČO. Obec stačí zadat částí názvu, např. „Lhota“.
  Šedě jsou vlastníci bez evidovaných parcel.
</p>';

        return ['title' => 'Vlastníci', 'content' => (string) ob_get_clean()];
    }

    private function detail(): array
    {
        $id = (int) Http::getParam('id', 0);

        if (isset($_GET['delete_note'])) {
            $this->owners->deleteNote((int) $_GET['delete_note']);
            Flash::set('Poznámka byla smazána.');
            Http::redirect('index.php?url=owners/detail&id=' . $id . '#notes');
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST' && Http::postParam('action') === 'add_note') {
            $note = trim((string) Http::postParam('note', ''));
            if ($note === '') {
                Flash::set('Poznámka nesmí být prázdná.', 'error');
            } else {
                $ok = $this->owners->addNote([
                    'owner_id' => $id,
                    'note' => $note,
                    'created_by' => $_SESSION['user'] ?? Config::APP_USER,
                    'created_at' => date('Y-m-d H:i:s'),
                ]);
                Flash::set($ok ? 'Poznámka byla uložena.' : 'Poznámku se nepodařilo uložit.', $ok ? 'ok' : 'error');
            }
            Http::redirect('index.php?url=owners/detail&id=' . $id . '#notes');
        }

        $owner = $this->owners->fetchOwnerDetail($id);
        if ($owner === null || $owner === []) {
            return [
                'title' => 'Vlastník nenalezen',
                'content' => View::render('owners/not_found', ['id' => $id]),
            ];
        }

        $ownerName = $owner['type'] === 'P'
            ? $owner['last_name']
            : ($owner['first_name'] ? Format::ownerName($owner) : $owner['last_name']);

        $parcels = $this->owners->fetchParcelsForOwner($id);
        $notes = $this->owners->fetchNotes($id);

        $totalArea = 0;
        $shareArea = 0.0;
        foreach ($parcels as $p) {
            $totalArea += (int) $p['area_m2'];
            $shareArea += $p['area_m2'] * $p['share_num'] / $p['share_den'];
        }

        return [
            'title' => (string) $ownerName,
            'content' => View::render('owners/detail', [
                'id' => $id,
                'owner' => $owner,
                'ownerName' => $ownerName,
                'parcels' => $parcels,
                'notes' => $notes,
                'totalArea' => $totalArea,
                'shareArea' => $shareArea,
                'flash' => Flash::show(),
            ]),
        ];
    }

    private function edit(): array
    {
        $id = (int) Http::getParam('id', 0);
        $owner = $this->db->getById($id, 'owners');
        if ($owner === null) {
            return [
                'title' => 'Vlastník nenalezen',
                'content' => '<h1>Vlastník nenalezen</h1><p><a href="index.php?url=owners">Zpět na výpis vlastníků</a></p>',
            ];
        }

        $errors = [];

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $in = [
                'id' => $id,
                'title' => trim((string) Http::postParam('title', '')),
                'first_name' => trim((string) Http::postParam('first_name', '')),
                'last_name' => trim((string) Http::postParam('last_name', '')),
                'street' => trim((string) Http::postParam('street', '')),
                'zip' => str_replace(' ', '', (string) Http::postParam('zip', '')),
                'city' => trim((string) Http::postParam('city', '')),
                'phone' => trim((string) Http::postParam('phone', '')),
                'email' => trim((string) Http::postParam('email', '')),
                'duedate' => Http::postParam('duedate', ''),
                'do_not_contact' => Http::postParam('do_not_contact') ? '1' : '0',
                'note' => Http::postParam('note', ''),
            ];

            if ($in['last_name'] === '') {
                $errors[] = $owner['type'] === 'P' ? 'Vyplňte název firmy.' : 'Vyplňte příjmení.';
            }
            if ($in['email'] !== '' && !filter_var($in['email'], FILTER_VALIDATE_EMAIL)) {
                $errors[] = 'E-mail nemá platný formát.';
            }
            if ($in['zip'] !== '' && !preg_match('/^\d{5}$/', $in['zip'])) {
                $errors[] = 'PSČ musí mít 5 číslic.';
            }
            if ($in['duedate'] !== '' && !strtotime((string) $in['duedate'])) {
                $errors[] = 'Termín oslovení není platné datum.';
            }

            if ($errors === []) {
                if ($this->db->update($in, 'owners', 'id')) {
                    Flash::set('Údaje vlastníka byly uloženy.');
                    AppLog::write('owners.log', ($_SESSION['user'] ?? '') . ' upravil vlastníka ' . $id);
                } else {
                    Flash::set('Uložení se nezdařilo.', 'error');
                }
                Http::redirect('index.php?url=owners/detail&id=' . $id);
            }

            $owner = array_merge($owner, $in);
        }

        return [
            'title' => 'Úprava – ' . Format::ownerName($owner),
            'content' => View::render('owners/edit', ['id' => $id, 'owner' => $owner, 'errors' => $errors]),
        ];
    }

    private function export(): array
    {
        $builder = new OwnersListBuilder($this->db, $this->owners);
        $section = $builder->build(null, true);
        $section->setLimit(Config::EXPORT_LIMIT);

        $rows = $section->getRows(false);
        if ($rows === false) {
            $rows = [];
        }

        $filename = 'vlastnici_' . date('Ymd_Hi') . '.csv';

        while (ob_get_level()) {
            ob_end_clean();
        }

        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Cache-Control: no-cache');

        $out = fopen('php://output', 'w');
        fwrite($out, "\xEF\xBB\xBF");
        fputcsv($out, ['Export vlastníků', date('d.m.Y H:i'), $_SESSION['user'] ?? Config::APP_USER], ';');

        $head = ['ID', 'Typ', 'Titul', 'Jméno', 'Příjmení / název', 'Datum narození', 'IČO', 'Ulice', 'PSČ', 'Město',
            'Obec (KN)', 'Telefon', 'E-mail', 'Termín oslovení', 'Založeno'];
        fputcsv($out, $head, ';');

        $skipped = 0;
        $exported = 0;

        foreach ($rows as $r) {
            if (($r['do_not_contact'] ?? '') === '1' && !Http::getParam('all')) {
                $skipped++;
                continue;
            }

            $duedate = '';
            $dd = $r['duedate'] ?? '';
            if ($dd !== '' && $dd !== '0000-00-00' && $dd !== 0) {
                $duedate = date('d.m.Y', strtotime((string) $dd));
            }

            $line = [
                $r['id'],
                Format::ownerTypeLabel((string) $r['type']),
                $r['title'],
                $r['first_name'],
                $r['last_name'],
                $r['birth_date'] ? date('d.m.Y', strtotime((string) $r['birth_date'])) : '',
                $r['ico'],
                $r['street'],
                $r['zip'],
                $r['city'],
                $r['municipality_name'] ?? '',
                $r['phone'],
                $r['email'],
                $duedate,
                date('d.m.Y H:i', strtotime((string) $r['created_at'])),
            ];

            fputcsv($out, $line, ';');
            $exported++;
        }

        if ($skipped) {
            fputcsv($out, [], ';');
            fputcsv($out, ['Vynecháno ' . $skipped . ' vlastníků se zákazem oslovení.'], ';');
        }

        fclose($out);

        AppLog::write(
            'export.log',
            ($_SESSION['user'] ?? '') . ' exportoval ' . $exported . ' vlastníků (' . ($_SERVER['QUERY_STRING'] ?? '') . ')'
        );

        exit;
    }
}