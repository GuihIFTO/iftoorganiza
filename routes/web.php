<?php

use App\Http\Controllers\AdminController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\TaskController;
use App\Http\Middleware\AuthenticateGoogle;
use App\Http\Middleware\EnsureAdmin;
use App\Http\Middleware\EnsureGoogleConfigured;
use Illuminate\Support\Facades\Route;

Route::middleware(EnsureGoogleConfigured::class)->group(function () {
    Route::view('/privacidade', 'privacidade');
    Route::view('/privacidade.html', 'privacidade');

    Route::controller(AuthController::class)->group(function () {
        Route::get('/entrar', 'showLogin');
        Route::get('/', 'dashboard');
        Route::get('/api/session', 'session');
        Route::post('/api/login', 'login');
        Route::post('/api/logout', 'logout');
    });

    Route::middleware(AuthenticateGoogle::class)->controller(TaskController::class)->group(function () {
        Route::get('/api/tasks', 'index');
        Route::post('/api/tasks', 'store');
        Route::post('/api/tasks/import', 'import');
        Route::delete('/api/tasks/completed', 'destroyCompleted');
        // Até 18 algarismos: um número maior não cabe no banco e causaria erro 500.
        Route::put('/api/tasks/{task}', 'update')->where('task', '[0-9]{1,18}');
        Route::delete('/api/tasks/{task}', 'destroy')->where('task', '[0-9]{1,18}');
    });

    Route::middleware([AuthenticateGoogle::class, EnsureAdmin::class])
        ->prefix('api/admin')->controller(AdminController::class)->group(function () {
            Route::get('/users', 'users');
            Route::get('/users/{user}/tasks', 'userTasks')->where('user', '[0-9]{1,18}');
            Route::delete('/users/{user}', 'destroyUser')->where('user', '[0-9]{1,18}');
            Route::post('/tasks', 'storeForAll');
        });
});
