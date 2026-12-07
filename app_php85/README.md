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
php -S localhost:8085 -t public
```

Požadavky: PHP 8.5+, MariaDB/MySQL (databáze `legacy_crm`).

## Konfigurace

Proměnné v `.env` (viz `.env.example`):

- `DB_*` — připojení k databázi
- `APP_DEBUG` — zapne dev konzoli s logem SQL
- `REPORT_PING_URL`, `REPORT_UPLOAD_URL` — noční report (cron)

## AJAX

Autocomplete obcí: `index.php?url=ajax/municipalities&q=…`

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