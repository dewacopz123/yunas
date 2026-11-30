<?php

use App\Http\Controllers\AdmsController;
use Illuminate\Support\Facades\Route;

Route::post('/adms/sync', [AdmsController::class, 'sync'])->name('api.adms.sync');
