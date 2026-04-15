<?php

namespace DeveloperAwam\PestGenerator\Analyzers;

use ReflectionClass;
use ReflectionMethod;
use ReflectionParameter;
use Illuminate\Routing\Router;

class ControllerAnalyzer
{
    protected array $skipMethods;

    public function __construct(protected Router $router)
    {
        $this->skipMethods = config('pest-generator.skip_methods', []);
    }

    /**
     * Analyze a controller class and return full metadata.
     */
    public function analyze(string $controllerClass): array
    {
        if (! class_exists($controllerClass)) {
            throw new \InvalidArgumentException("Controller [{$controllerClass}] not found.");
        }

        $reflection = new ReflectionClass($controllerClass);

        return [
            'class'       => $controllerClass,
            'short_name'  => $reflection->getShortName(),
            'namespace'   => $reflection->getNamespaceName(),
            'is_resource' => $this->isResourceController($reflection),
            'is_api'      => $this->isApiController($controllerClass),
            'methods'     => $this->extractMethods($reflection),
            'routes'      => $this->extractRoutes($controllerClass),
        ];
    }

    /**
     * Extract all relevant public methods from the controller.
     */
    protected function extractMethods(ReflectionClass $reflection): array
    {
        $methods = [];

        foreach ($reflection->getMethods(ReflectionMethod::IS_PUBLIC) as $method) {
            // Only methods defined in this controller, not in parent
            if ($method->class !== $reflection->getName()) {
                continue;
            }

            if (in_array($method->getName(), $this->skipMethods)) {
                continue;
            }

            if (str_starts_with($method->getName(), '_')) {
                continue;
            }

            $methods[] = $this->extractMethodInfo($method);
        }

        return $methods;
    }

    /**
     * Extract detailed info for a single method.
     */
    protected function extractMethodInfo(ReflectionMethod $method): array
    {
        $httpMethodMap = config('pest-generator.http_method_map', []);
        $methodName    = $method->getName();

        return [
            'name'          => $methodName,
            'http_verb'     => $httpMethodMap[$methodName] ?? $this->guessHttpVerb($methodName),
            'parameters'    => $this->extractParameters($method),
            'has_request'   => $this->hasFormRequest($method),
            'request_class' => $this->getFormRequestClass($method),
            'return_type'   => $this->getReturnType($method),
            'is_resource'   => array_key_exists($methodName, $httpMethodMap),
            'route'         => null,
        ];
    }

    /**
     * Extract non-Request parameters from a method.
     */
    protected function extractParameters(ReflectionMethod $method): array
    {
        $params = [];

        foreach ($method->getParameters() as $parameter) {
            if ($this->isFormRequestParameter($parameter)) {
                continue;
            }

            $params[] = [
                'name'     => $parameter->getName(),
                'type'     => $this->getParameterType($parameter),
                'optional' => $parameter->isOptional(),
                'default'  => $parameter->isDefaultValueAvailable() ? $parameter->getDefaultValue() : null,
            ];
        }

        return $params;
    }

    /**
     * Check whether the method type-hints a Form Request.
     */
    protected function hasFormRequest(ReflectionMethod $method): bool
    {
        foreach ($method->getParameters() as $parameter) {
            if ($this->isFormRequestParameter($parameter)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Return the Form Request class name if present, otherwise null.
     */
    protected function getFormRequestClass(ReflectionMethod $method): ?string
    {
        foreach ($method->getParameters() as $parameter) {
            $type = $parameter->getType();

            if ($type && ! $type->isBuiltin()) {
                $typeName = $type->getName();

                if (
                    is_subclass_of($typeName, \Illuminate\Foundation\Http\FormRequest::class)
                    || is_subclass_of($typeName, \Illuminate\Http\Request::class)
                ) {
                    return $typeName;
                }
            }
        }

        return null;
    }

    /**
     * Determine whether a parameter is a Request / FormRequest type-hint.
     */
    protected function isFormRequestParameter(ReflectionParameter $parameter): bool
    {
        $type = $parameter->getType();

        if (! $type || $type->isBuiltin()) {
            return false;
        }

        return is_a($type->getName(), \Illuminate\Http\Request::class, true);
    }

    /**
     * Return the string representation of a parameter's type.
     */
    protected function getParameterType(ReflectionParameter $parameter): string
    {
        $type = $parameter->getType();

        return $type ? $type->getName() : 'mixed';
    }

    /**
     * Return the string representation of a method's return type.
     */
    protected function getReturnType(ReflectionMethod $method): string
    {
        $returnType = $method->getReturnType();

        return $returnType ? $returnType->getName() : 'mixed';
    }

    /**
     * Infer the HTTP verb from a method name when not in the map.
     */
    protected function guessHttpVerb(string $methodName): string
    {
        $lower = strtolower($methodName);

        return match (true) {
            str_starts_with($lower, 'store')   => 'post',
            str_starts_with($lower, 'create')  => 'post',
            str_starts_with($lower, 'update')  => 'put',
            str_starts_with($lower, 'edit')    => 'put',
            str_starts_with($lower, 'patch')   => 'patch',
            str_starts_with($lower, 'destroy') => 'delete',
            str_starts_with($lower, 'delete')  => 'delete',
            str_starts_with($lower, 'remove')  => 'delete',
            default                            => 'get',
        };
    }

    /**
     * Extract registered routes that point to this controller.
     */
    protected function extractRoutes(string $controllerClass): array
    {
        $routes = [];

        foreach ($this->router->getRoutes() as $route) {
            $action = $route->getAction();

            if (! isset($action['controller'])) {
                continue;
            }

            [$controller, $method] = array_pad(explode('@', $action['controller']), 2, null);

            if (
                $controller === $controllerClass
                || class_basename($controller) === class_basename($controllerClass)
            ) {
                $routes[$method] = [
                    'uri'        => $route->uri(),
                    'name'       => $route->getName(),
                    'method'     => strtolower($route->methods()[0] ?? 'get'),
                    'middleware' => $route->middleware(),
                ];
            }
        }

        return $routes;
    }

    /**
     * Determine whether the controller looks like a resource controller
     * (at least 3 of the 7 standard RESTful methods are present).
     */
    protected function isResourceController(ReflectionClass $reflection): bool
    {
        $resourceMethods = ['index', 'create', 'store', 'show', 'edit', 'update', 'destroy'];
        $methods         = array_map(
            fn ($m) => $m->getName(),
            $reflection->getMethods(ReflectionMethod::IS_PUBLIC)
        );

        return count(array_intersect($resourceMethods, $methods)) >= 3;
    }

    /**
     * Determine whether the controller lives under an Api namespace.
     */
    protected function isApiController(string $controllerClass): bool
    {
        return str_contains($controllerClass, '\\Api\\')
            || str_ends_with($controllerClass, 'ApiController');
    }
}
