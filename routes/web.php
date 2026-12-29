<?php

use App\Http\Controllers\BoardController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\SettingsController;
use App\Http\Controllers\StaffController;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

// Customers
Route::get('/', [CustomerController::class, 'showForm'])->name('home');
Route::post('/submit', [CustomerController::class, 'submit'])->middleware('throttle:10,1')->name('submit');
Route::get('/status/{entry}', [CustomerController::class, 'status'])->name('status');
Route::post('/status/{entry}/leave', [CustomerController::class, 'leave'])->name('status.leave');

// Waiting-room TV: ticket numbers only, no personal data
Route::get('/board', BoardController::class)->name('board');

// Login, logout and password reset. There is no public registration: admins
// add staff in the settings, and `php artisan officer:create` makes the first.
Auth::routes(['register' => false, 'verify' => false, 'confirm' => false]);

Route::redirect('/officer', '/staff'); // the old address

Route::middleware(['auth', 'active'])->group(function () {
    Route::controller(StaffController::class)->prefix('staff')->name('staff')->group(function () {
        Route::get('/', 'show');
        Route::post('/counter', 'chooseCounter')->name('.counter');
        Route::post('/call-next', 'callNext')->name('.call-next');
        Route::post('/walk-in', 'walkIn')->name('.walk-in');
        Route::post('/{entry}/recall', 'recall')->name('.recall');
        Route::post('/{entry}/complete', 'complete')->name('.complete');
        Route::post('/{entry}/no-show', 'noShow')->name('.no-show');
    });

    Route::controller(SettingsController::class)->middleware('can:admin')->prefix('settings')->name('settings')->group(function () {
        Route::get('/', 'show');
        Route::put('/', 'updateBusiness')->name('.business');
        Route::post('/services', 'saveService')->name('.services.store');
        Route::put('/services/{service}', 'saveService')->name('.services.update');
        Route::delete('/services/{service}', 'deleteService')->name('.services.delete');
        Route::post('/counters', 'saveCounter')->name('.counters.store');
        Route::put('/counters/{counter}', 'saveCounter')->name('.counters.update');
        Route::delete('/counters/{counter}', 'deleteCounter')->name('.counters.delete');
        Route::post('/staff', 'addStaff')->name('.staff.store');
        Route::put('/staff/{user}', 'updateStaff')->name('.staff.update');
    });
});
