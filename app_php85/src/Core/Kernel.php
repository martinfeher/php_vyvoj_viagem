<?php

declare(strict_types=1);

namespace App\Core;

use App\Config\AppSettings;
use App\Http\HtmlResponse;
use App\Http\Request;
use App\Http\Response;
use App\Infrastructure\PdoDatabase;
use App\Support\AppLog;
use App\Support\SecurityHeaders;

final class Kernel
{
    public function __construct(
        private readonly Container $container,
        private readonly AppSettings $settings,
    ) {
    }

    public function run(): void
    {
        $timeStart = microtime(true);
        $request = Request::fromGlobals();

        if (PHP_SAPI !== 'cli') {
            session_set_cookie_params([
                'lifetime' => 0,
                'path' => '/',
                'secure' => $this->settings->https,
                'httponly' => true,
                'samesite' => 'Lax',
            ]);
            session_start();
            if (!isset($_SESSION['user'])) {
                $request->setSessionUser($this->settings::APP_USER);
            }
        }

        $db = $this->container->db;
        if (!$db->connect()) {
            if (PHP_SAPI === 'cli') {
                echo "Nepodařilo se připojit k databázi.\n";
                exit(1);
            }
            header('HTTP/1.1 503 Service Unavailable');
            SecurityHeaders::send();
            echo '<h1>Databáze není dostupná</h1><p>Zkuste to prosím za chvíli znovu.</p>';
            exit;
        }

        if (PHP_SAPI === 'cli') {
            return;
        }

        AppLog::access($request->requestUri(), $request->sessionUser($this->settings::APP_USER), $request->remoteAddr(), $db);

        $url = trim((string) $request->query('url', ''), '/');
        $parts = $url !== '' ? explode('/', $url) : [];
        $module = $parts[0] ?? 'dashboard';
        $action = $parts[1] ?? '';

        // JSON endpoints (index.php?url=ajax/…); skip HTML layout.
        if ($module === 'ajax') {
            $response = $this->container->ajaxController()->handle($request, $action);
            SecurityHeaders::send();
            $response->send();
            return;
        }

        $menu = [
            'dashboard' => 'Přehled',
            'owners' => 'Vlastníci',
            'parcels' => 'Parcely',
            'municipalities' => 'Obce',
        ];

        if (!isset($menu[$module])) {
            $response = new HtmlResponse(
                'Stránka nenalezena',
                '<h1>Stránka nenalezena</h1><p><a href="index.php">Zpět na přehled</a></p>',
            );
            $this->sendPageResponse($response, $menu, $module, $timeStart, $db);
            return;
        }

        // First path segment → module controller; second segment → action inside that module.
        $response = match ($module) {
            'dashboard' => $this->container->dashboardController()->handle($request, $action),
            'owners' => $this->container->ownersController()->handle($request, $action),
            'parcels' => $this->container->parcelsController()->handle($request, $action),
            'municipalities' => $this->container->municipalitiesController()->handle($request, $action),
        };

        if ($response instanceof HtmlResponse && $response->wrapInLayout) {
            $this->sendPageResponse($response, $menu, $module, $timeStart, $db);
            return;
        }

        SecurityHeaders::send();
        $response->send();
    }

    /** @param array<string, string> $menu */
    private function sendPageResponse(
        HtmlResponse $response,
        array $menu,
        string $url1,
        float $timeStart,
        PdoDatabase $db,
    ): void {
        http_response_code($response->title === 'Stránka nenalezena' ? 404 : 200);
        SecurityHeaders::send();

        echo View::render('layout/page', [
            'pageTitle' => $response->title,
            'menu' => $menu,
            'url1' => $url1,
            'content' => $response->content,
            'timeStart' => $timeStart,
            'db' => $db,
            'settings' => $this->settings,
        ]);
    }
}