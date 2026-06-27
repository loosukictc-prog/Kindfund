<?php
namespace App\Core;

class Router {
    private array $routes = [];
    private array $middlewares = [];
    private string $prefix = '';

    public function get(string $path, callable|array $handler, array $middlewares = []): self {
        return $this->addRoute('GET', $path, $handler, $middlewares);
    }

    public function post(string $path, callable|array $handler, array $middlewares = []): self {
        return $this->addRoute('POST', $path, $handler, $middlewares);
    }

    public function put(string $path, callable|array $handler, array $middlewares = []): self {
        return $this->addRoute('PUT', $path, $handler, $middlewares);
    }

    public function patch(string $path, callable|array $handler, array $middlewares = []): self {
        return $this->addRoute('PATCH', $path, $handler, $middlewares);
    }

    public function delete(string $path, callable|array $handler, array $middlewares = []): self {
        return $this->addRoute('DELETE', $path, $handler, $middlewares);
    }

    public function group(string $prefix, callable $callback, array $middlewares = []): void {
        $previousPrefix = $this->prefix;
        $this->prefix = $previousPrefix . $prefix;
        $previousMiddlewares = $this->middlewares;
        $this->middlewares = array_merge($this->middlewares, $middlewares);
        $callback($this);
        $this->prefix = $previousPrefix;
        $this->middlewares = $previousMiddlewares;
    }

    private function addRoute(string $method, string $path, $handler, array $middlewares): self {
        $fullPath = $this->prefix . $path;
        $pattern  = preg_replace('/\{([a-zA-Z_]+)\}/', '(?P<$1>[^/]+)', $fullPath);
        $pattern  = "@^{$pattern}$@D";
        $this->routes[] = [
            'method'      => $method,
            'path'        => $fullPath,
            'pattern'     => $pattern,
            'handler'     => $handler,
            'middlewares' => array_merge($this->middlewares, $middlewares),
        ];
        return $this;
    }

    public function dispatch(Request $request, Response $response): void {
        $method = $request->method();
        $uri    = $request->uri();

        // Remove base path prefix for XAMPP
        $basePath = rtrim(dirname($_SERVER['SCRIPT_NAME']), '/');
        if ($basePath && str_starts_with($uri, $basePath)) {
            $uri = substr($uri, strlen($basePath));
        }
        $uri = '/' . ltrim(parse_url($uri, PHP_URL_PATH) ?: '/', '/');

        foreach ($this->routes as $route) {
            if ($route['method'] !== $method && !($method === 'HEAD' && $route['method'] === 'GET')) {
                continue;
            }
            if (preg_match($route['pattern'], $uri, $matches)) {
                $params = array_filter($matches, 'is_string', ARRAY_FILTER_USE_KEY);
                $request->setParams($params);

                // Run middlewares
                $handler = $this->buildMiddlewareChain(
                    $route['middlewares'],
                    fn($req, $res) => $this->callHandler($route['handler'], $req, $res)
                );
                $handler($request, $response);
                return;
            }
        }

        // 404
        $response->status(404)->json(['success' => false, 'message' => 'Route not found']);
    }

    /**
     * Return a simple representation of registered routes (for debugging)
     */
    public function listRoutes(): array {
        return array_map(fn($r) => ['method' => $r['method'], 'path' => $r['path'], 'pattern' => $r['pattern']], $this->routes);
    }

    private function buildMiddlewareChain(array $middlewares, callable $final): callable {
        $chain = $final;
        foreach (array_reverse($middlewares) as $middleware) {
            $next  = $chain;
            $chain = function($request, $response) use ($middleware, $next) {
                $mw = new $middleware();
                $mw->handle($request, $response, $next);
            };
        }
        return $chain;
    }

    private function callHandler($handler, Request $request, Response $response): void {
        if (is_callable($handler)) {
            $handler($request, $response);
        } elseif (is_array($handler) && count($handler) === 2) {
            [$class, $method] = $handler;
            $controller = new $class();
            $controller->$method($request, $response);
        }
    }
}
