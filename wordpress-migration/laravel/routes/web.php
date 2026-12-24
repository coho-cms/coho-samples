<?php

use App\Http\Controllers\SiteController;
use Illuminate\Support\Facades\Route;

// The one list that no entry stands for.
Route::get('/projects', [SiteController::class, 'projects']);

// Every other address is an entry's own `path`, so an editor can add one without this file.
Route::get('/{path?}', [SiteController::class, 'show'])->where('path', '.*');
