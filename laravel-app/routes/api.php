<?php

use App\Http\Controllers\ProgramApiController;
use Illuminate\Support\Facades\Route;

Route::apiResource('programs', ProgramApiController::class)
    ->names([
        'index' => 'api.programs.index',
        'store' => 'api.programs.store',
        'show' => 'api.programs.show',
        'update' => 'api.programs.update',
        'destroy' => 'api.programs.destroy',
    ]);
