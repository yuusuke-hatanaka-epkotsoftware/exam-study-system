<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Admin\QuestionController as AdminQuestionController;
use App\Http\Controllers\QuizController;
use App\Http\Controllers\Admin\GenreController as AdminGenreController;
use App\Http\Controllers\Admin\QuestionImportController;

Route::get('/', [QuizController::class, 'index'])
    ->name('quiz.home');

Route::post('/quiz/start', [QuizController::class, 'start'])
    ->name('quiz.start');

Route::post('/quiz/retry-wrong', [QuizController::class, 'retryWrong'])
    ->name('quiz.retry-wrong');

Route::get('/quiz/result', [QuizController::class, 'result'])
    ->name('quiz.result');

Route::get('/quiz/{number}', [QuizController::class, 'show'])
    ->whereNumber('number')
    ->name('quiz.question');

Route::post('/quiz/{number}/answer', [QuizController::class, 'answer'])
    ->whereNumber('number')
    ->name('quiz.answer');

Route::prefix('admin')
    ->name('admin.')
    ->middleware('auth')
    ->group(function () {
        Route::get(
            'questions/import',
            [QuestionImportController::class, 'importForm']
        )->name('questions.import');
        Route::get(
            'questions/import/template',
            [QuestionImportController::class, 'downloadImportTemplate']
        )->name('questions.import.template');
        Route::post(
            'questions/import/preview',
            [QuestionImportController::class, 'previewImport']
        )->name('questions.import.preview');
        Route::post(
            'questions/import/store',
            [QuestionImportController::class, 'storeImport']
        )->name('questions.import.store');
        Route::resource('questions', AdminQuestionController::class);
        Route::resource('genres', AdminGenreController::class)->except(['show']);
    });
