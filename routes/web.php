<?php

use App\Jobs\ProcessJob;

/** @var \Laravel\Lumen\Routing\Router $router */

/*
|--------------------------------------------------------------------------
| Application Routes
|--------------------------------------------------------------------------
|
| Here is where you can register all of the routes for an application.
| It is a breeze. Simply tell Lumen the URIs it should respond to
| and give it the Closure to call when that URI is requested.
|
*/

$router->get('/', function () use ($router) {
    return ['message' => 'API jalan 🚀'];
});

// cache test
$router->get('/cache', function () {
    return Cache::remember('test', 60, function () {
        return ['data' => 'cached'];
    });
});

// queue test
$router->get('/queue', function () {
    dispatch(new ProcessJob([
        'time' => date('Y-m-d H:i:s')
    ]));

    return ['message' => 'Job dikirim'];
});

$router->get('/test-queue', function () {
    app('queue')->push(new \App\Jobs\LogAccessJob([
        'path' => 'test'
    ]));

    return 'ok';
});



$router->group(['prefix' => 'api'], function () use ($router) {
    $router->group(['prefix' => 'product'], function () use ($router) {
        $router->get('/', [
            'middleware' => 'auth.akses:mstprod,lihat',    
            'uses' => 'ProductController@index'
        ]);
        $router->post('/', ['uses' => 'ProductController@store']);
    });

    $router->group(['prefix' => 'user'], function () use ($router) {
        $router->post('/login', ['uses' => 'UserController@login']);
    });
});
