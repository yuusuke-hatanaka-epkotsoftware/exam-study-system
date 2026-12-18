<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\QuestionController;
use App\Http\Controllers\Admin\QuestionController as AdminQuestionController;
use App\Http\Controllers\QuizController;

Route::get('/', function () {
    return view('welcome');
});

Route::get('/', [QuizController::class, 'index'])
    ->name('quiz.home');

Route::post('/quiz/start', [QuizController::class, 'start'])
    ->name('quiz.start');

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
        Route::resource('questions', AdminQuestionController::class);
    });