<?php

declare(strict_types=1);

namespace App\Config;

use Dotenv\Dotenv;

final readonly class AppSettings
{
    public const APP_NAME = 'Evidence vlastníků';
    public const APP_VERSION = '3.1.0-php85';
    public const APP_USER = 'operator.a';
    public const LIST_LIMIT = 50;
    public const EXPORT_LIMIT = 20000;

    public function __construct(
        private string $projectRoot,
        public string $dbHost,
        public string $dbName,
        public string $dbUser,
        public string $dbPassword,
        public bool $debug,
        public bool $https,
        public string $reportPingUrl,
        public string $reportUploadUrl,
    ) {
    }

    public static function load(string $projectRoot): self
    {
        if (is_file($projectRoot . '/.env')) {
            Dotenv::createImmutable($projectRoot)->safeLoad();
        }

        return new self(
            projectRoot: $projectRoot,
            dbHost: self::envString('DB_HOST', 'db'),
            dbName: self::envString('DB_NAME', 'legacy_crm'),
            dbUser: self::envString('DB_USER', 'crm'),
            dbPassword: self::envString('DB_PASSWORD', 'crm'),
            debug: self::envBool('APP_DEBUG', false),
            https: self::envBool('APP_HTTPS', false),
            reportPingUrl: self::envString('REPORT_PING_URL', 'http://reporting.invalid/api/ping'),
            reportUploadUrl: self::envString('REPORT_UPLOAD_URL', 'http://reporting.invalid/api/upload'),
        );
    }

    public function root(): string
    {
        return $this->projectRoot;
    }

    public function logDir(): string
    {
        return $this->projectRoot . '/var/logs';
    }

    public function reportDir(): string
    {
        return $this->projectRoot . '/var/reports';
    }

    public function devConsoleEnabled(): bool
    {
        return $this->debug;
    }

    private static function envString(string $key, string $default): string
    {
        $value = getenv($key);
        if ($value === false || $value === '') {
            return $default;
        }

        return $value;
    }

    private static function envBool(string $key, bool $default): bool
    {
        $value = getenv($key);
        if ($value === false) {
            return $default;
        }

        return filter_var($value, FILTER_VALIDATE_BOOLEAN);
    }
}