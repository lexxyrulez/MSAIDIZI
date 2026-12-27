<?php

use App\Http\Controllers\Admin\HelperAdminController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\FileController;
use App\Http\Controllers\HelperController;
use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;

require __DIR__.'/account.php';

Route::get('/', [HelperController::class, 'index'])->name('home');
Route::get('/msaidizi/{helper}', [HelperController::class, 'show'])->name('helpers.show');
Route::get('/picha/{helper}/{slot?}', [FileController::class, 'photo'])->name('helpers.photo')->whereIn('slot', ['face', 'body', 'other']);

Route::middleware('auth')->group(function () {
    Route::get('/dashboard', DashboardController::class)->name('dashboard');
    Route::post('/msaidizi/{helper}/namba', [HelperController::class, 'contact'])->name('helpers.contact')->middleware('throttle:30,60');
    Route::post('/ripoti/{user}', [HelperController::class, 'report'])->name('users.report')->middleware('throttle:10,60');

    Route::controller(ProfileController::class)->group(function () {
        Route::get('/wasifu', 'edit')->name('profile.edit');
        Route::put('/wasifu', 'update')->name('profile.update');
        Route::patch('/wasifu/kazi', 'available')->name('profile.available');
    });
    Route::get('/barua/{helper}', [FileController::class, 'letter'])->name('helpers.letter');

    Route::middleware('admin')->prefix('admin')->name('admin.')->controller(HelperAdminController::class)->group(function () {
        Route::get('/helpers', 'index')->name('helpers.index');
        Route::patch('/helpers/{helper}/approve', 'approve')->name('helpers.approve');
        Route::patch('/helpers/{helper}/reject', 'reject')->name('helpers.reject');
        Route::get('/reports', 'reports')->name('reports.index');
        Route::delete('/reports/{report}', 'dismiss')->name('reports.dismiss');
    });
});
