<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Test Output Directory
    |--------------------------------------------------------------------------
    |
    | The directory where generated Pest test files will be placed.
    | Default: tests/Feature/Http (follows Laravel convention)
    |
    */
    'output_path' => 'tests/Feature/Http',

    /*
    |--------------------------------------------------------------------------
    | Controller Namespace
    |--------------------------------------------------------------------------
    |
    | The base namespace used when scanning for controllers.
    |
    */
    'controller_namespace' => 'App\\Http\\Controllers',

    /*
    |--------------------------------------------------------------------------
    | Controller Directory
    |--------------------------------------------------------------------------
    |
    | The directory that will be scanned for controller classes.
    |
    */
    'controller_path' => 'app/Http/Controllers',

    /*
    |--------------------------------------------------------------------------
    | Coverage Target
    |--------------------------------------------------------------------------
    |
    | Target code coverage percentage. Defaults to 80% (industry standard).
    |
    */
    'coverage_target' => 80,

    /*
    |--------------------------------------------------------------------------
    | Methods to Skip
    |--------------------------------------------------------------------------
    |
    | Methods inherited from the base Controller class or magic methods
    | that should not have tests generated for them.
    |
    */
    'skip_methods' => [
        '__construct',
        '__destruct',
        '__call',
        '__callStatic',
        '__get',
        '__set',
        '__isset',
        '__unset',
        '__toString',
        '__invoke',
        '__clone',
        'middleware',
        'callAction',
        'getMiddleware',
        'dispatch',
        'dispatchNow',
    ],

    /*
    |--------------------------------------------------------------------------
    | HTTP Method Mapping
    |--------------------------------------------------------------------------
    |
    | Maps RESTful controller method names to their HTTP verbs.
    |
    */
    'http_method_map' => [
        'index'   => 'get',
        'create'  => 'get',
        'store'   => 'post',
        'show'    => 'get',
        'edit'    => 'get',
        'update'  => 'put',
        'destroy' => 'delete',
    ],

    /*
    |--------------------------------------------------------------------------
    | Authentication
    |--------------------------------------------------------------------------
    |
    | Configuration used when generating authenticated test scenarios.
    |
    */
    'auth' => [
        'guard'        => 'web',
        'user_factory' => 'User',
        'user_model'   => 'App\\Models\\User',
    ],

    /*
    |--------------------------------------------------------------------------
    | Test Scenarios
    |--------------------------------------------------------------------------
    |
    | Toggle which test scenarios are generated for each controller method.
    |
    */
    'scenarios' => [
        'authenticated'   => true,   // Authenticated user, happy path
        'unauthenticated' => true,   // Guest user gets 401/redirect
        'validation'      => true,   // Invalid input triggers validation errors
        'not_found'       => true,   // Missing resource returns 404
    ],

    /*
    |--------------------------------------------------------------------------
    | Overwrite Existing Tests
    |--------------------------------------------------------------------------
    |
    | If true, existing test files will be overwritten on generation.
    | If false, the generator skips files that already exist.
    |
    */
    'overwrite' => false,

];
