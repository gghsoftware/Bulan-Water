<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\AccountController;
use App\Http\Controllers\ServiceWorkerController;
use App\Http\Controllers\AnnouncementController;
use App\Http\Controllers\ServiceRequestController;

/*
|--------------------------------------------------------------------------
| Auth
|--------------------------------------------------------------------------
*/
Route::get('/adminlogin', [AuthController::class, 'show'])->name('login');
Route::post('/adminlogin', [AuthController::class, 'login'])->name('login.perform');
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

/*
|--------------------------------------------------------------------------
| Admin area
|--------------------------------------------------------------------------
*/
Route::prefix('admin')->name('admin.')->group(function () {
    // Optional admin pages
    Route::get('/dashboard', fn () => view('admin.dashboard'))->name('dashboard');
    Route::get('/notifications', fn () => view('admin.notifications'))->name('notifications');
    Route::get('/edit-profile', fn () => view('admin.edit_profile'))->name('edit_profile');
    Route::get('/dashboardV2', fn () => view('admin.dashboardV2'))->name('dashboard_v2');

    // Service workers
    Route::get('/service-workers', [ServiceWorkerController::class, 'index'])->name('workers.index');

    // Accounts
    Route::get('/accounts',                  [AccountController::class, 'index'])->name('accounts.index');
    Route::get('/accounts/create',           [AccountController::class, 'create'])->name('accounts.create');
    Route::post('/accounts',                 [AccountController::class, 'store'])->name('accounts.store');
    Route::get('/accounts/{user}/edit',      [AccountController::class, 'edit'])->name('accounts.edit');
    Route::put('/accounts/{user}',           [AccountController::class, 'update'])->name('accounts.update');
    Route::patch('/accounts/{user}/status',  [AccountController::class, 'toggleStatus'])->name('accounts.status');

    // Archive instead of delete
    Route::delete('/accounts/{user}',        [AccountController::class, 'destroy'])->name('accounts.destroy');

    // Archive controls (ADMIN namespaced — this is what your Blade should call)
    Route::post('/accounts/{user}/restore',  [AccountController::class, 'restore'])->name('accounts.restore');
    Route::delete('/accounts/{user}/force',  [AccountController::class, 'forceDelete'])->name('accounts.force');
});

/*
|--------------------------------------------------------------------------
| Announcements (consistent param usage = {id})
|--------------------------------------------------------------------------
| Using {id} and manual lookup in controller avoids model-binding issues
| when an item is archived/hidden by scopes.
*/
Route::get('/announcements',                        [AnnouncementController::class, 'index'])->name('announcements.index');
Route::get('/announcements/create',                 [AnnouncementController::class, 'create'])->name('announcements.create');
Route::post('/announcements',                       [AnnouncementController::class, 'store'])->name('announcements.store');
Route::get('/announcements/{announcement}',         [AnnouncementController::class, 'show'])->name('announcements.show');
Route::get('/announcements/{announcement}/edit',    [AnnouncementController::class, 'edit'])->name('announcements.edit');
Route::put('/announcements/{announcement}',         [AnnouncementController::class, 'update'])->name('announcements.update');
Route::delete('/announcements/{announcement}',      [AnnouncementController::class, 'destroy'])->name('announcements.destroy');


// routes/web.php (these lines already in your file—verify they match)
Route::post('/announcements/{id}/restore', [AnnouncementController::class, 'restore'])
    ->name('announcements.restore');

Route::delete('/announcements/{id}/force', [AnnouncementController::class, 'forceDelete'])
    ->name('announcements.force');

/*
|--------------------------------------------------------------------------
| Service requests
|--------------------------------------------------------------------------
*/
Route::get('/service-requests',                          [ServiceRequestController::class, 'index'])->name('service_requests.index');
Route::get('/service-requests/create',                   [ServiceRequestController::class, 'create'])->name('service_requests.create');
Route::post('/service-requests',                         [ServiceRequestController::class, 'store'])->name('service_requests.store');
Route::get('/service-requests/{serviceRequest}',         [ServiceRequestController::class, 'show'])->name('service_requests.show');
Route::get('/service-requests/{serviceRequest}/edit',    [ServiceRequestController::class, 'edit'])->name('service_requests.edit');
Route::put('/service-requests/{serviceRequest}',         [ServiceRequestController::class, 'update'])->name('service_requests.update');
Route::delete('/service-requests/{serviceRequest}',      [ServiceRequestController::class, 'destroy'])->name('service_requests.destroy');

/*
|--------------------------------------------------------------------------
| Fallback
|--------------------------------------------------------------------------
*/
Route::fallback(fn () => redirect()->route('login'));


// routes/web.php
Route::delete('/service-requests/{serviceRequest}', [ServiceRequestController::class, 'destroy'])
    ->name('service_requests.destroy'); // Archive

Route::post('/service-requests/{id}/restore', [ServiceRequestController::class, 'restore'])
    ->name('service_requests.restore');

Route::delete('/service-requests/{id}/force', [ServiceRequestController::class, 'forceDelete'])
    ->name('service_requests.force');
