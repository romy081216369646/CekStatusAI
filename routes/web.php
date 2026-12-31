<?php

use App\Http\Controllers\StatusAiController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/status-ai');

Route::get('/status-ai', [StatusAiController::class, 'index'])->name('status-ai');
