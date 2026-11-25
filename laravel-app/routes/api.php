<?php

use App\Http\Controllers\Api\LoginController;
use App\Http\Controllers\ProgramApiController;
use App\Http\Middleware\AuthenticateJwt;
use Illuminate\Support\Facades\Route;

Route::post('login', LoginController::class)
    ->middleware('throttle:10,1')
    ->name('api.login');

Route::middleware(AuthenticateJwt::class)->group(function () {
    Route::apiResource('programs', ProgramApiController::class)
        ->names([
            'index' => 'api.programs.index',
            'store' => 'api.programs.store',
            'show' => 'api.programs.show',
            'update' => 'api.programs.update',
            'destroy' => 'api.programs.destroy',
        ]);
});
