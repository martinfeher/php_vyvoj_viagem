<?php

declare(strict_types=1);

namespace App\Core;

use App\Config;
use App\Support\AppLog;

final class Kernel
{
    public function __construct(
        private readonly Container $container,
    ) {
    }

    public function run(): void
    {
        $timeStart = microtime(true);

        if (PHP_SAPI !== 'cli') {
            session_start();
            if (!isset($_SESSION['user'])) {
                $_SESSION['user'] = Config::APP_USER;
            }
        }

        $db = $this->container->db;
        if (!$db->connect()) {
            if (PHP_SAPI === 'cli') {
                echo "Nepodařilo se připojit k databázi.\n";
                exit(1);
            }
            header('HTTP/1.1 503 Service Unavailable');
            echo '<h1>Databáze není dostupná</h1><p>Zkuste to prosím za chvíli znovu.</p>';
            exit;
        }

        if (PHP_SAPI === 'cli') {
            return;
        }

        $requestPage = $_SERVER['REQUEST_URI'] ?? '/';
        $user = $_SESSION['user'] ?? Config::APP_USER;
        $ip = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
        AppLog::access($requestPage, $user, $ip, $db);

        $url = trim((string) ($_GET['url'] ?? ''), '/');
        $parts = $url !== '' ? explode('/', $url) : [];
        $module = $parts[0] ?? 'dashboard';
        $action = $parts[1] ?? '';

        $menu = [
            'dashboard' => 'Přehled',
            'owners' => 'Vlastníci',
            'parcels' => 'Parcely',
            'municipalities' => 'Obce',
        ];

        if (!isset($menu[$module])) {
            header('HTTP/1.1 404 Not Found');
            $this->renderPage('Stránka nenalezena', $menu, $module, '<h1>Stránka nenalezena</h1><p><a href="index.php">Zpět na přehled</a></p>', $timeStart, $db);
            return;
        }

        $result = match ($module) {
            'dashboard' => $this->container->dashboardController()->handle($action),
            'owners' => $this->container->ownersController()->handle($action),
            'parcels' => $this->container->parcelsController()->handle($action),
            'municipalities' => $this->container->municipalitiesController()->handle($action),
            default => ['title' => 'Chyba', 'content' => ''],
        };

        $this->renderPage(
            $result['title'],
            $menu,
            $module,
            $result['content'],
            $timeStart,
            $db
        );
    }

    /** @param array<string, string> $menu */
    private function renderPage(
        string $pageTitle,
        array $menu,
        string $url1,
        string $content,
        float $timeStart,
        \App\Infrastructure\PdoDatabase $db,
    ): void {
        echo View::render('layout/page', [
            'pageTitle' => $pageTitle,
            'menu' => $menu,
            'url1' => $url1,
            'content' => $content,
            'timeStart' => $timeStart,
            'db' => $db,
        ]);
    }
}