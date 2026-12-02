<?php

use App\Http\Controllers\CompanyController;
use App\Http\Controllers\SessionController;
use App\Http\Controllers\StaffController;
use App\Http\Controllers\WorkspaceController;
use App\Http\Middleware\EnsureCompanyAccess;
use Illuminate\Support\Facades\Route;

Route::get('/', [SessionController::class, 'create'])->name('login');
Route::post('/', [SessionController::class, 'store'])->middleware('throttle:sign-in')->name('login.store');

Route::prefix('platform')->name('platform.')->middleware(['auth', 'can:manage-companies', 'cache.headers:no_store'])->group(function () {
    Route::post('logout', [SessionController::class, 'destroy'])->name('logout');
    Route::get('companies', [CompanyController::class, 'index'])->name('companies.index');
    Route::post('companies', [CompanyController::class, 'store'])->name('companies.store');
    Route::get('companies/{company}', [CompanyController::class, 'show'])->name('companies.show');
    Route::patch('companies/{company}', [CompanyController::class, 'update'])->name('companies.update');
});

Route::prefix('c/{company}')->name('company.')->group(function () {
    Route::get('login', [SessionController::class, 'create'])->name('login');
    Route::post('login', [SessionController::class, 'store'])->middleware('throttle:sign-in')->name('login.store');

    Route::middleware([EnsureCompanyAccess::class, 'cache.headers:no_store'])->group(function () {
        Route::get('/', [WorkspaceController::class, 'show'])->name('dashboard');
        Route::post('logout', [SessionController::class, 'destroy'])->name('logout');

        Route::prefix('staff')->name('staff.')->middleware('can:manage-staff')->group(function () {
            Route::get('/', [StaffController::class, 'index'])->name('index');
            Route::post('/', [StaffController::class, 'store'])->name('store');
            Route::get('{staff}/edit', [StaffController::class, 'edit'])->whereNumber('staff')->name('edit');
            Route::patch('{staff}', [StaffController::class, 'update'])->whereNumber('staff')->name('update');
        });
    });
});
