<?php

declare(strict_types=1);

use App\Core\Container;
use App\Http\Request;
use App\Http\Response;
use App\Http\Router;

/** @return Router */
function appRoutes(Container $container): Router
{
    $router = new Router();

    $router->get('/', static function (Request $req) use ($container): Response {
        return $container->dashboardController()->index($req);
    }, [
        'menuKey' => 'dashboard',
        'wrapLayout' => true,
    ]);

    $router->get('/owners/export', static function (Request $req) use ($container): Response {
        return $container->ownersController()->export($req);
    }, [
        'wrapLayout' => false,
    ]);

    $router->get('/owners/{id:\d+}/edit', static function (Request $req, int $id) use ($container): Response {
        return $container->ownersController()->showEditForm($req, $id);
    }, [
        'menuKey' => 'owners',
        'wrapLayout' => true,
    ]);

    $router->post('/owners/{id:\d+}/edit', static function (Request $req, int $id) use ($container): Response {
        return $container->ownersController()->update($req, $id);
    }, [
        'wrapLayout' => false,
    ]);

    $router->post('/owners/{id:\d+}/notes/{noteId:\d+}/delete', static function (Request $req, int $id, int $noteId) use ($container): Response {
        return $container->ownersController()->deleteNote($req, $id, $noteId);
    }, [
        'wrapLayout' => false,
    ]);

    $router->post('/owners/{id:\d+}/notes', static function (Request $req, int $id) use ($container): Response {
        return $container->ownersController()->addNote($req, $id);
    }, [
        'wrapLayout' => false,
    ]);

    $router->get('/owners/{id:\d+}', static function (Request $req, int $id) use ($container): Response {
        return $container->ownersController()->show($req, $id);
    }, [
        'menuKey' => 'owners',
        'wrapLayout' => true,
    ]);

    $router->get('/owners', static function (Request $req) use ($container): Response {
        return $container->ownersController()->list($req);
    }, [
        'menuKey' => 'owners',
        'wrapLayout' => true,
    ]);

    $router->get('/parcels', static function (Request $req) use ($container): Response {
        return $container->parcelsController()->list($req);
    }, [
        'menuKey' => 'parcels',
        'wrapLayout' => true,
    ]);

    $router->get('/municipalities', static function (Request $req) use ($container): Response {
        return $container->municipalitiesController()->list($req);
    }, [
        'menuKey' => 'municipalities',
        'wrapLayout' => true,
    ]);

    $router->get('/ajax/municipalities', static function (Request $req) use ($container): Response {
        return $container->ajaxController()->municipalities($req);
    }, [
        'wrapLayout' => false,
    ]);

    return $router;
}