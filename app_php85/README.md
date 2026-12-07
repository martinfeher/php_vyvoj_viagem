# Evidence vlastníků (PHP 8.5)

Moderní varianta aplikace (`Composer`, PSR-4, vrstvená architektura) s vázanými SQL dotazy a sjednoceným front controllerem.

## Spuštění (Docker)

Spuštění stejně jako legacy aplikace přes Docker v adresáři `legacy-app`:

```bash
cd legacy-app
docker compose up -d
```

| Služba | Adresa |
| --- | --- |
| PHP 7.4 (legacy) | http://localhost:8074 |
| PHP 8.5 (tento projekt) | http://localhost:8085 |

## Lokální vývoj

```bash
cp .env.example .env   # volitelné; Docker předává proměnné prostředí přímo
composer install
php -S localhost:8085 -t public public/router.php
```

Požadavky: PHP 8.5+, MariaDB/MySQL (databáze `legacy_crm`).

## Routování

Všechny routy jsou v [`src/routes.php`](src/routes.php). Aplikace používá čisté URL z `REQUEST_URI` (Apache: [`public/.htaccess`](public/.htaccess)).

Příklady:

- `/` — přehled
- `/owners` — výpis vlastníků (filtry v query: `?search=…`)
- `/owners/42` — detail vlastníka
- `/owners/42/edit` — úprava (POST ukládá formulář)
- `/ajax/municipalities?q=Lh` — autocomplete obcí (JSON)

Staré odkazy `index.php?url=owners/detail&id=42` se přesměrují (302) na nové cesty.

## Konfigurace

Proměnné v `.env` (viz `.env.example`):

- `DB_*` — připojení k databázi
- `APP_DEBUG` — zapne dev konzoli s logem SQL
- `APP_HTTPS` — `true` za HTTPS reverzní proxy (Secure session cookie)
- `REPORT_PING_URL`, `REPORT_UPLOAD_URL` — noční report (cron)

## Bezpečnost

- **SQL** — uživatelské vstupy ve filtrech a vyhledávání jdou přes vázané parametry (`WhereBuilder`, `PdoDatabase`). Řazení tabulek používá whitelist `orderBy` výrazů v `DataTable`.
- **CSRF** — token v session; povinný u POST úprav vlastníka, přidání a smazání poznámky (`App\Support\Csrf`).
- **XSS** — výstup v šablonách přes `Str::h()`; statické CSS/JS z `public/assets/`; `Content-Security-Policy: default-src 'self'`.
- Po změnách ve zdrojových `assets/` zkopírujte soubory do `public/assets/` (nebo je synchronizujte stejným způsobem jako při deployi).

Ověření: `composer test` a `composer phpstan`.

## Testy a statická analýza

```bash
composer test
composer phpstan
```

## Noční report

```bash
docker compose exec php85 php cron/nightly_report.php
```

## Indexy na existující databázi

Pokud už běží volume `dbdata` vytvořené před `03_indexes.sql`, spusťte jednorázově SQL z `legacy-app/docker/initdb/03_indexes.sql` proti databázi `legacy_crm`.