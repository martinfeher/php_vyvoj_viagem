<?php

declare(strict_types=1);

namespace App\Tests;

use App\Http\Request;
use App\Http\Response;
use App\Http\Router;
use PHPUnit\Framework\TestCase;

final class RouterTest extends TestCase
{
    public function testMatchesStaticPath(): void
    {
        $router = new Router();
        $hit = false;
        $router->get('/owners', function () use (&$hit): Response {
            $hit = true;

            return new class implements Response {
                public function send(): void
                {
                }
            };
        });

        $result = $router->dispatch('GET', '/owners');
        $this->assertSame('found', $result->status);
        $router->invoke($result, $this->dummyRequest());
        $this->assertTrue($hit);
    }

    public function testNumericParameterIsInt(): void
    {
        $router = new Router();
        $captured = null;
        $router->get('/owners/{id:\d+}', function (Request $req, int $id) use (&$captured): Response {
            $captured = $id;

            return new class implements Response {
                public function send(): void
                {
                }
            };
        });

        $result = $router->dispatch('GET', '/owners/42');
        $this->assertSame('found', $result->status);
        $this->assertSame(42, $result->params['id']);
        $router->invoke($result, $this->dummyRequest());
        $this->assertSame(42, $captured);
    }

    public function testUnknownPathIs404(): void
    {
        $router = new Router();
        $router->get('/owners', fn () => $this->dummyResponse());

        $result = $router->dispatch('GET', '/missing');
        $this->assertSame('not_found', $result->status);
    }

    public function testWrongMethodReturns405WithAllowHeader(): void
    {
        $router = new Router();
        $router->get('/owners/{id:\d+}', fn () => $this->dummyResponse());

        $result = $router->dispatch('POST', '/owners/5');
        $this->assertSame('method_not_allowed', $result->status);
        $this->assertSame(['GET'], $result->allowedMethods);
    }

    public function testNormalizePathStripsIndexPhp(): void
    {
        $this->assertSame('/owners', Router::normalizePath('/index.php/owners'));
        $this->assertSame('/', Router::normalizePath('/index.php'));
    }

    private function dummyRequest(): Request
    {
        return new Request([], [], 'GET', '/owners', '127.0.0.1', '', '/owners');
    }

    private function dummyResponse(): Response
    {
        return new class implements Response {
            public function send(): void
            {
            }
        };
    }
}