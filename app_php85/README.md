# Evidence vlastníků (PHP 8.5)

Moderní varianta aplikace (`Composer`, PSR-4, vrstvená architektura) s optimalizovaným načítáním tabulek.

Spuštění stejně jako legacy aplikace přes Docker v adresáři `legacy-app`:

```bash
cd legacy-app
docker compose up -d
```

| Služba | Adresa |
| --- | --- |
| PHP 7.4 (legacy) | http://localhost:8074 |
| PHP 8.5 (tento projekt) | http://localhost:8085 |

Lokální vývoj bez Dockeru (vyžaduje MariaDB/MySQL a `composer install`):

```bash
composer install
php -S localhost:8085 -t public
```

Noční report:

```bash
docker compose exec php85 php cron/nightly_report.php
```

## Indexy na existující databázi

Pokud už běží volume `dbdata` vytvořené před `03_indexes.sql`, spusťte jednorázově SQL z `legacy-app/docker/initdb/03_indexes.sql` proti databázi `legacy_crm`.