<?php

declare(strict_types=1);

namespace App\Http;

final class Router
{
    /** @var list<array{methods: list<string>, pattern: string, regex: string, paramNames: list<string>, paramInt: list<bool>, handler: callable(Request, mixed...): Response, options: array<string, mixed>}> */
    private array $routes = [];

    /**
     * @param callable $handler Request handler; route params are appended after Request.
     * @param array<string, mixed> $options
     */
    public function get(string $pattern, callable $handler, array $options = []): void
    {
        $this->add(['GET'], $pattern, $handler, $options);
    }

    /**
     * @param callable $handler Request handler; route params are appended after Request.
     * @param array<string, mixed> $options
     */
    public function post(string $pattern, callable $handler, array $options = []): void
    {
        $this->add(['POST'], $pattern, $handler, $options);
    }

    /**
     * @param list<string> $methods
     * @param array<string, mixed> $options
     */
    private function add(array $methods, string $pattern, callable $handler, array $options): void
    {
        [$regex, $paramNames, $paramInt] = self::compilePattern($pattern);
        $this->routes[] = [
            'methods' => $methods,
            'pattern' => $pattern,
            'regex' => $regex,
            'paramNames' => $paramNames,
            'paramInt' => $paramInt,
            'handler' => $handler,
            'options' => $options,
        ];
    }

    /**
     * @return array{0: string, 1: list<string>, 2: list<bool>}
     */
    private static function compilePattern(string $pattern): array
    {
        $paramNames = [];
        $paramInt = [];
        $regex = preg_replace_callback(
            '/\{([a-zA-Z_][a-zA-Z0-9_]*)(?::([^}]+))?\}/',
            static function (array $m) use (&$paramNames, &$paramInt): string {
                $paramNames[] = $m[1];
                $rawRegex = $m[2] ?? '[^/]+';
                $paramInt[] = $rawRegex === '\d+';

                return '(' . $rawRegex . ')';
            },
            $pattern,
        );

        if ($regex === null) {
            throw new \InvalidArgumentException('Invalid route pattern: ' . $pattern);
        }

        return ['#^' . $regex . '$#', $paramNames, $paramInt];
    }

    public function dispatch(string $method, string $path): MatchResult
    {
        $path = self::normalizePath($path);
        $method = strtoupper($method);

        $allowedForPath = [];

        foreach ($this->routes as $route) {
            if (!preg_match($route['regex'], $path, $matches)) {
                continue;
            }

            foreach ($route['methods'] as $m) {
                $allowedForPath[$m] = true;
            }

            if (!in_array($method, $route['methods'], true)) {
                continue;
            }

            $params = [];
            foreach ($route['paramNames'] as $i => $name) {
                $value = $matches[$i + 1] ?? '';
                $params[$name] = $route['paramInt'][$i] ? (int) $value : $value;
            }

            return MatchResult::found($route['handler'], $params, $route['options']);
        }

        if ($allowedForPath !== []) {
            $methods = array_keys($allowedForPath);
            sort($methods);

            return MatchResult::methodNotAllowed($methods);
        }

        return MatchResult::notFound();
    }

    public static function normalizePath(string $path): string
    {
        $path = parse_url($path, PHP_URL_PATH) ?? '/';
        if (str_starts_with($path, '/index.php')) {
            $path = substr($path, strlen('/index.php')) ?: '/';
        }
        $path = '/' . trim($path, '/');
        if ($path !== '/') {
            $path = rtrim($path, '/');
        }

        return $path === '' ? '/' : $path;
    }

    public function invoke(MatchResult $result, Request $request): Response
    {
        if ($result->status !== MatchResult::STATUS_FOUND || !is_callable($result->handler)) {
            throw new \LogicException('Cannot invoke a non-matched route.');
        }

        return ($result->handler)($request, ...array_values($result->params));
    }
}