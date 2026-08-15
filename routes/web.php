<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\CvController;
use App\Services\OllamaService;

Route::get('/', [CvController::class, 'index'])
    ->name('cv.index');

Route::post('/cv/upload', [CvController::class, 'upload'])
    ->name('cv.upload');

Route::get('/cv/review-ai', [CvController::class, 'reviewWithAi'])
    ->name('cv.review-ai');

Route::post('/cv/screen', [CvController::class, 'screen'])
    ->name('cv.screen');

Route::get('/cv/test-pdf', [CvController::class, 'testPdf'])
    ->name('cv.test-pdf');

Route::get('/test-ollama', function (OllamaService $ollama) {
    $response = $ollama->chat(
        'Jawab singkat dalam bahasa Indonesia: apa itu CV atau Curriculum Vitae?'
    );

    return nl2br(e($response));
});

Route::get('/debug-php', function () {
    return [
        'php_version' => PHP_VERSION,
        'sapi' => PHP_SAPI,
        'max_execution_time' => ini_get('max_execution_time'),
        'memory_limit' => ini_get('memory_limit'),
    ];
});