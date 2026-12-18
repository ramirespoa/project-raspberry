<?php

declare(strict_types=1);

use App\Http\Controllers\ProducerAwardController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function (): void {
    Route::get(
        'awards/golden-raspberry/worst-picture/producers/intervals',
        [ProducerAwardController::class, 'intervals'],
    );
});
