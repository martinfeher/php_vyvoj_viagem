<?php

declare(strict_types=1);

namespace App\Module\Owners;

use App\Config\AppSettings;
use App\Core\View;
use App\Domain\FlashLevel;
use App\Domain\Owner\OwnerDetailPage;
use App\Domain\Owner\OwnerEditForm;
use App\Domain\OwnerType;
use App\Http\HtmlResponse;
use App\Http\RedirectResponse;
use App\Http\Request;
use App\Http\Response;
use App\Http\StreamResponse;
use App\Infrastructure\PdoDatabase;
use App\Repository\OwnerRepository;
use App\Support\AppLog;
use App\Support\Csrf;
use App\Support\Flash;
use App\Support\Format;
use App\Support\Http;
use App\Support\Str;

final class OwnersController
{
    public function __construct(
        private readonly PdoDatabase $db,
        private readonly OwnerRepository $owners,
        private readonly AppSettings $settings,
    ) {
    }

    public function list(Request $request): HtmlResponse
    {
        $builder = new OwnersListBuilder($this->db, $this->owners, $request, $this->settings);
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
        $section->addCol('Založeno', 12, 'o.created_at', 'datetime', true, 'o.created_at');

        $content = '<h1>Vlastníci pozemků</h1>';
        $content .= Flash::show();
        $content .= $section->render();
        $content .= '<p class="hint">
  Do pole <b>Hledat</b> lze zadat i osmimístné IČO. Obec stačí zadat částí názvu, např. „Lhota“.
  Šedě jsou vlastníci bez evidovaných parcel.
</p>';

        return new HtmlResponse('Vlastníci', $content);
    }

    public function show(Request $request, int $id): Response
    {
        $owner = $this->owners->fetchOwnerDetail($id);
        if ($owner === null) {
            return new HtmlResponse(
                'Vlastník nenalezen',
                View::render('owners/not_found', ['id' => $id]),
            );
        }

        $parcels = $this->owners->fetchParcelsForOwner($id);
        $notes = $this->owners->fetchNotes($id);

        $totalArea = 0;
        $shareArea = 0.0;
        foreach ($parcels as $p) {
            $totalArea += $p->areaM2;
            $shareArea += $p->areaM2 * $p->shareNum / $p->shareDen;
        }

        $page = new OwnerDetailPage(
            id: $id,
            owner: $owner,
            ownerName: $owner->displayName(),
            parcels: $parcels,
            notes: $notes,
            totalArea: $totalArea,
            shareArea: $shareArea,
            flash: Flash::show(),
        );

        return new HtmlResponse(
            $owner->displayName(),
            View::render('owners/detail', ['page' => $page]),
        );
    }

    public function addNote(Request $request, int $id): Response
    {
        $csrfRedirect = $this->rejectUnlessValidCsrf($request, $id);
        if ($csrfRedirect !== null) {
            return $csrfRedirect;
        }

        $note = trim((string) $request->post('note', ''));
        if ($note === '') {
            Flash::set('Poznámka nesmí být prázdná.', FlashLevel::Error);
        } else {
            $ok = $this->owners->addNote([
                'owner_id' => $id,
                'note' => $note,
                'created_by' => $request->sessionUser($this->settings::APP_USER),
                'created_at' => date('Y-m-d H:i:s'),
            ]);
            Flash::set(
                $ok ? 'Poznámka byla uložena.' : 'Poznámku se nepodařilo uložit.',
                $ok ? FlashLevel::Ok : FlashLevel::Error,
            );
        }

        return new RedirectResponse(Http::to('/owners/' . $id, [], '#notes'));
    }

    public function deleteNote(Request $request, int $id, int $noteId): Response
    {
        $csrfRedirect = $this->rejectUnlessValidCsrf($request, $id);
        if ($csrfRedirect !== null) {
            return $csrfRedirect;
        }

        $deleted = $this->owners->deleteNoteForOwner($noteId, $id);
        Flash::set(
            $deleted ? 'Poznámka byla smazána.' : 'Poznámku se nepodařilo smazat.',
            $deleted ? FlashLevel::Ok : FlashLevel::Error,
        );

        return new RedirectResponse(Http::to('/owners/' . $id, [], '#notes'));
    }

    public function showEditForm(Request $request, int $id): Response
    {
        $ownerRow = $this->db->getById($id, 'owners');
        if ($ownerRow === null) {
            return new HtmlResponse(
                'Vlastník nenalezen',
                '<h1>Vlastník nenalezen</h1><p><a href="' . Str::h('/owners') . '">Zpět na výpis vlastníků</a></p>',
            );
        }

        $form = OwnerEditForm::fromRow($ownerRow, $id, []);

        return new HtmlResponse(
            'Úprava – ' . Format::ownerName([
                'type' => $form->type->value,
                'title' => $form->title,
                'first_name' => $form->firstName,
                'last_name' => $form->lastName,
            ]),
            View::render('owners/edit', ['form' => $form]),
        );
    }

    public function update(Request $request, int $id): Response
    {
        $ownerRow = $this->db->getById($id, 'owners');
        if ($ownerRow === null) {
            return new HtmlResponse(
                'Vlastník nenalezen',
                '<h1>Vlastník nenalezen</h1><p><a href="' . Str::h('/owners') . '">Zpět na výpis vlastníků</a></p>',
            );
        }

        $csrfRedirect = $this->rejectUnlessValidCsrf($request, $id);
        if ($csrfRedirect !== null) {
            return $csrfRedirect;
        }

        $errors = [];

        $merged = [
            'type' => $ownerRow['type'],
            'title' => trim((string) $request->post('title', '')),
            'first_name' => trim((string) $request->post('first_name', '')),
            'last_name' => trim((string) $request->post('last_name', '')),
            'street' => trim((string) $request->post('street', '')),
            'zip' => str_replace(' ', '', (string) $request->post('zip', '')),
            'city' => trim((string) $request->post('city', '')),
            'phone' => trim((string) $request->post('phone', '')),
            'email' => trim((string) $request->post('email', '')),
            'duedate' => $request->post('duedate', ''),
            'do_not_contact' => $request->post('do_not_contact') ? '1' : '0',
            'note' => $request->post('note', ''),
            'ico' => $ownerRow['ico'] ?? '',
        ];

        if ($merged['last_name'] === '') {
            $errors[] = $ownerRow['type'] === OwnerType::Company->value ? 'Vyplňte název firmy.' : 'Vyplňte příjmení.';
        }
        if ($merged['email'] !== '' && !filter_var($merged['email'], FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'E-mail nemá platný formát.';
        }
        if ($merged['zip'] !== '' && !preg_match('/^\d{5}$/', $merged['zip'])) {
            $errors[] = 'PSČ musí mít 5 číslic.';
        }
        if ($merged['duedate'] !== '' && !strtotime((string) $merged['duedate'])) {
            $errors[] = 'Termín oslovení není platné datum.';
        }

        if ($errors === []) {
            $in = array_merge($merged, ['id' => $id]);
            if ($this->db->update($in, 'owners', 'id')) {
                Flash::set('Údaje vlastníka byly uloženy.');
                AppLog::write('owners.log', $request->sessionUser($this->settings::APP_USER) . ' upravil vlastníka ' . $id);
            } else {
                Flash::set('Uložení se nezdařilo.', FlashLevel::Error);
            }

            return new RedirectResponse(Http::to('/owners/' . $id));
        }

        $ownerRow = array_merge($ownerRow, $merged);
        $form = OwnerEditForm::fromRow($ownerRow, $id, $errors);

        return new HtmlResponse(
            'Úprava – ' . Format::ownerName([
                'type' => $form->type->value,
                'title' => $form->title,
                'first_name' => $form->firstName,
                'last_name' => $form->lastName,
            ]),
            View::render('owners/edit', ['form' => $form]),
        );
    }

    public function export(Request $request): StreamResponse
    {
        $builder = new OwnersListBuilder($this->db, $this->owners, $request, $this->settings);
        $section = $builder->build(null, true);
        $section->setLimit(AppSettings::EXPORT_LIMIT);

        $filename = 'vlastnici_' . date('Ymd_Hi') . '.csv';
        $user = $request->sessionUser($this->settings::APP_USER);
        $queryString = $request->queryString();
        $includeAll = (bool) $request->query('all');

        return new StreamResponse(
            [
                'Content-Type' => 'text/csv; charset=utf-8',
                'Content-Disposition' => 'attachment; filename="' . $filename . '"',
                'Cache-Control' => 'no-cache',
            ],
            function () use ($section, $user, $queryString, $includeAll): void {
                $out = fopen('php://output', 'w');
                if ($out === false) {
                    return;
                }

                fwrite($out, "\xEF\xBB\xBF");
                $writeCsvRow = static function ($handle, array $fields): void {
                    fputcsv($handle, $fields, ';', '"', '\\');
                };

                $writeCsvRow($out, ['Export vlastníků', date('d.m.Y H:i'), $user]);

                $head = ['ID', 'Typ', 'Titul', 'Jméno', 'Příjmení / název', 'Datum narození', 'IČO', 'Ulice', 'PSČ', 'Město',
                    'Obec (KN)', 'Telefon', 'E-mail', 'Termín oslovení', 'Založeno'];
                $writeCsvRow($out, $head);

                $rows = $section->getRows(false);
                if ($rows === false) {
                    $rows = [];
                }

                $skipped = 0;
                $exported = 0;

                foreach ($rows as $r) {
                    if (($r['do_not_contact'] ?? '') === '1' && !$includeAll) {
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

                    $writeCsvRow($out, $line);
                    $exported++;
                }

                if ($skipped) {
                    $writeCsvRow($out, []);
                    $writeCsvRow($out, ['Vynecháno ' . $skipped . ' vlastníků se zákazem oslovení.']);
                }

                fclose($out);

                AppLog::write(
                    'export.log',
                    $user . ' exportoval ' . $exported . ' vlastníků (' . $queryString . ')'
                );
            },
        );
    }

    private function rejectUnlessValidCsrf(Request $request, int $ownerId): ?RedirectResponse
    {
        if (Csrf::validate($request->post('_csrf'))) {
            return null;
        }

        Flash::set('Neplatný bezpečnostní token. Zkuste to prosím znovu.', FlashLevel::Error);

        return new RedirectResponse(Http::to('/owners/' . $ownerId));
    }
}