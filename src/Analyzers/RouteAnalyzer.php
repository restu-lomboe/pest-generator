<?php

namespace DeveloperAwam\PestGenerator\Analyzers;

use Illuminate\Routing\Router;
use Illuminate\Support\Str;

class RouteAnalyzer
{
    public function __construct(protected Router $router)
    {
    }

    /**
     * Return route info for a specific controller method.
     * Falls back to a generated URI when no route is registered.
     */
    public function getRouteForMethod(string $controllerClass, string $methodName): array
    {
        $registered = $this->findRegisteredRoute($controllerClass, $methodName);

        return $registered ?? $this->generateFallbackRoute($controllerClass, $methodName);
    }

    /**
     * Search the registered route list for a matching controller@method.
     */
    protected function findRegisteredRoute(string $controllerClass, string $methodName): ?array
    {
        foreach ($this->router->getRoutes() as $route) {
            $action = $route->getAction();

            if (! isset($action['controller'])) {
                continue;
            }

            [$controller, $method] = array_pad(explode('@', $action['controller']), 2, null);

            if (
                ($controller === $controllerClass
                    || class_basename($controller) === class_basename($controllerClass))
                && $method === $methodName
            ) {
                return [
                    'uri'        => '/' . ltrim($route->uri(), '/'),
                    'name'       => $route->getName() ?? '',
                    'verb'       => strtolower($route->methods()[0] ?? 'get'),
                    'middleware' => $route->middleware(),
                    'has_auth'   => $this->hasAuthMiddleware($route->middleware()),
                    'parameters' => $route->parameterNames(),
                    'found'      => true,
                ];
            }
        }

        return null;
    }

    /**
     * Build a sensible fallback URI from the controller name + method name.
     *
     * Example: App\Http\Controllers\PostController@index => /posts
     */
    protected function generateFallbackRoute(string $controllerClass, string $methodName): array
    {
        $shortName    = class_basename($controllerClass);
        $resourceName = Str::plural(Str::kebab(Str::replaceLast('Controller', '', $shortName)));

        $httpMethodMap = config('pest-generator.http_method_map', []);
        $verb          = $httpMethodMap[$methodName] ?? 'get';

        $uri = match ($methodName) {
            'index'   => "/{$resourceName}",
            'create'  => "/{$resourceName}/create",
            'store'   => "/{$resourceName}",
            'show'    => "/{$resourceName}/{id}",
            'edit'    => "/{$resourceName}/{id}/edit",
            'update'  => "/{$resourceName}/{id}",
            'destroy' => "/{$resourceName}/{id}",
            default   => "/{$resourceName}/" . Str::kebab($methodName),
        };

        return [
            'uri'        => $uri,
            'name'       => '',
            'verb'       => $verb,
            'middleware' => [],
            'has_auth'   => false,
            'parameters' => $this->extractUriParameters($uri),
            'found'      => false,
        ];
    }

    /**
     * Check whether the middleware stack includes an auth guard.
     */
    protected function hasAuthMiddleware(array $middlewares): bool
    {
        foreach ($middlewares as $middleware) {
            if (str_starts_with($middleware, 'auth')) {
                return true;
            }
        }

        return false;
    }

    /**
     * Extract route parameter names from a URI string.
     * Example: /posts/{id} => ['id']
     */
    protected function extractUriParameters(string $uri): array
    {
        preg_match_all('/\{(\w+)\??\}/', $uri, $matches);

        return $matches[1] ?? [];
    }

    /**
     * Replace URI parameter placeholders with concrete values.
     * Example: /posts/{id} with value 1 => /posts/1
     */
    public function resolveUri(string $uri, array $paramValues = []): string
    {
        foreach ($this->extractUriParameters($uri) as $param) {
            $value = $paramValues[$param] ?? 1;
            $uri   = str_replace('{' . $param . '}', $value, $uri);
            $uri   = str_replace('{' . $param . '?}', $value, $uri);
        }

        return $uri;
    }
}
