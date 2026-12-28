<?php

// Versioned inventory and POS synchronization APIs are implemented in later milestones.

use App\Http\Controllers\ClickController;
use App\Http\Controllers\PaymeController;
use Illuminate\Support\Facades\Route;

Route::post('/payments/payme', PaymeController::class);
Route::post('/payments/click/{phase}', ClickController::class)->whereIn('phase', ['prepare', 'complete']);
