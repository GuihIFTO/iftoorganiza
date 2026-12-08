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
        Route::post('/api/login', 'login')->middleware('throttle:login');
        Route::post('/api/logout', 'logout');
    });

    // O limite vem depois do login, para ser contado por conta.
    Route::middleware([AuthenticateGoogle::class, 'throttle:conta'])->controller(TaskController::class)->group(function () {
        Route::get('/api/tasks', 'index');
        // Até 18 algarismos: um número maior não cabe no banco e causaria erro 500.
        // Quem não é administrador usa esta rota só para concluir ou reabrir.
        Route::put('/api/tasks/{task}', 'update')->where('task', '[0-9]{1,18}');

        Route::middleware(EnsureAdmin::class)->group(function () {
            Route::post('/api/tasks', 'store');
            Route::post('/api/tasks/import', 'import');
            Route::delete('/api/tasks/completed', 'destroyCompleted');
            Route::delete('/api/tasks/{task}', 'destroy')->where('task', '[0-9]{1,18}');
        });
    });

    Route::middleware([AuthenticateGoogle::class, 'throttle:conta', EnsureAdmin::class])
        ->prefix('api/admin')->controller(AdminController::class)->group(function () {
            Route::get('/users', 'users');
            Route::get('/users/{user}/tasks', 'userTasks')->where('user', '[0-9]{1,18}');
            Route::delete('/users/{user}', 'destroyUser')->where('user', '[0-9]{1,18}');
            Route::get('/tasks', 'sharedTasks');
            Route::post('/tasks', 'storeForAll');
            Route::delete('/tasks/{task}', 'destroyShared')->where('task', '[0-9]{1,18}');
        });
});
