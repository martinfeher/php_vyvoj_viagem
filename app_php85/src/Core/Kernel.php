<?php

declare(strict_types=1);

namespace App\Core;

use App\Config\AppSettings;
use App\Config\NavMenu;
use App\Http\HtmlResponse;
use App\Http\MatchResult;
use App\Http\MethodNotAllowedResponse;
use App\Http\Request;
use App\Http\Response;
use App\Http\Router;
use App\Infrastructure\PdoDatabase;
use App\Support\AppLog;
use App\Support\LegacyUrl;
use App\Support\SecurityHeaders;
use App\Http\RedirectResponse;

final class Kernel
{
    private readonly Router $router;

    public function __construct(
        private readonly Container $container,
        private readonly AppSettings $settings,
    ) {
        require_once dirname(__DIR__) . '/routes.php';
        $this->router = appRoutes($this->container);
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

        $legacyTarget = LegacyUrl::toPath($request);
        if ($legacyTarget !== null) {
            SecurityHeaders::send();
            (new RedirectResponse($legacyTarget))->send();

            return;
        }

        $match = $this->router->dispatch($request->method(), $request->path());

        if ($match->status === MatchResult::STATUS_NOT_FOUND) {
            $response = new HtmlResponse(
                'Stránka nenalezena',
                '<h1>Stránka nenalezena</h1><p><a href="/">Zpět na přehled</a></p>',
            );
            $this->sendPageResponse($response, '', $timeStart, $db, is404: true);

            return;
        }

        if ($match->status === MatchResult::STATUS_METHOD_NOT_ALLOWED) {
            SecurityHeaders::send();
            (new MethodNotAllowedResponse($match->allowedMethods))->send();

            return;
        }

        $response = $this->router->invoke($match, $request);

        $wrapLayout = (bool) ($match->options['wrapLayout'] ?? true);
        $menuKey = (string) ($match->options['menuKey'] ?? '');

        if ($response instanceof HtmlResponse && $response->wrapInLayout && $wrapLayout) {
            $this->sendPageResponse($response, $menuKey, $timeStart, $db);

            return;
        }

        SecurityHeaders::send();
        $response->send();
    }

    private function sendPageResponse(
        HtmlResponse $response,
        string $menuKey,
        float $timeStart,
        PdoDatabase $db,
        bool $is404 = false,
    ): void {
        http_response_code($is404 || $response->title === 'Stránka nenalezena' ? 404 : 200);
        SecurityHeaders::send();

        echo View::render('layout/page', [
            'pageTitle' => $response->title,
            'menu' => NavMenu::labels(),
            'menuPaths' => NavMenu::paths(),
            'url1' => $menuKey,
            'content' => $response->content,
            'timeStart' => $timeStart,
            'db' => $db,
            'settings' => $this->settings,
        ]);
    }
}