<?php

use App\Http\Controllers\Admin\AdminLogoutController;
use App\Livewire\Admin\Auth\AdminLogin;
use App\Livewire\Admin\History\AttemptHistory;
use App\Livewire\Admin\Overview\OverviewDashboard;
use App\Livewire\Admin\Prizes\ManagePrizes;
use App\Livewire\Admin\Questions\ManageQuestions;
use App\Livewire\Admin\Quizzes\ManageQuizzes;
use App\Livewire\Admin\Settings\ManageSettings;
use App\Livewire\Public\Home;
use App\Livewire\Public\Leaderboard;
use App\Livewire\Public\QuizPlay;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Public Routes
|--------------------------------------------------------------------------
*/

Route::middleware(['throttle:quiz-play', 'maintenance.check'])->group(function () {
    Route::get('/', Home::class)->name('home');
    Route::get('/play/{quiz}', QuizPlay::class)->name('quiz.play');
});

Route::middleware(['throttle:leaderboard'])->group(function () {
    Route::get('/leaderboard/{date?}', Leaderboard::class)
        ->name('leaderboard')
        ->where('date', '[0-9]{4}-[0-9]{2}-[0-9]{2}'); // YYYY-MM-DD فقط
});

/*
|--------------------------------------------------------------------------
| Admin Routes — Hidden Secret Prefix from .env
| NOTE: Route::prefix() bakes the actual value into the URL at registration
| time, so Laravel will never match a wrong prefix — no extra validation
| middleware is needed (a prior ValidateAdminPrefix middleware here was
| broken and blocked every admin request; it has been removed).
|--------------------------------------------------------------------------
*/

Route::prefix(config('quiz.admin_prefix'))->group(function () {

    Route::middleware(['throttle:admin-login'])->group(function () {
        Route::get('/login', AdminLogin::class)->name('admin.login');
    });

    Route::post('/logout', AdminLogoutController::class)->name('admin.logout');

    Route::middleware(['auth:admin', 'admin.active'])->group(function () {
        Route::get('/', OverviewDashboard::class)->name('admin.overview');
        Route::get('/quizzes', ManageQuizzes::class)->name('admin.quizzes');
        Route::get('/quizzes/{quiz}/questions', ManageQuestions::class)->name('admin.questions');
        Route::get('/quizzes/{quiz}/prizes', ManagePrizes::class)->name('admin.prizes');
        Route::get('/history', AttemptHistory::class)->name('admin.history');
        Route::get('/settings', ManageSettings::class)->name('admin.settings');
    });
});
