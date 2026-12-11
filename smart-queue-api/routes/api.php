<?php

    use App\Http\Controllers\QueueController;
    use Illuminate\Support\Facades\Route;

    Route::prefix('queue')->controller(QueueController::class)->group(function () {
        Route::post('/', 'store');
        Route::get('/', 'index');
        Route::post('/next', 'next');                       // /{id}-dən əvvəl olmalıdır
        Route::get('/{id}', 'show')->whereNumber('id');
        Route::delete('/{id}', 'destroy')->whereNumber('id');
    });
