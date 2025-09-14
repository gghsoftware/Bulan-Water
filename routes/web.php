<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AnnouncementController;
use App\Http\Controllers\ClientRequestController;
use App\Http\Controllers\RegisterController;
use App\Http\Controllers\LoginController;
use App\Http\Controllers\ClientDashboardController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\NotificationController;

Route::get('/register', [RegisterController::class, 'index'])->name('register');
Route::post('/register', [RegisterController::class, 'store'])->name('users.store');

Route::get('/login', [LoginController::class, 'showLoginForm'])->name('login');
Route::post('/login', [LoginController::class, 'login'])->name('login.attempt');
Route::post('/logout', [LoginController::class, 'logout'])->name('logout');

Route::get('/client/announcements',            [AnnouncementController::class, 'clientIndex'])->name('announcements.client');

Route::middleware('auth')->group(function () {
    Route::get('/profile',       [ProfileController::class, 'show'])->name('profile.show');
    Route::get('/profile/edit',  [ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/profile',       [ProfileController::class, 'update'])->name('profile.update');
});


Route::middleware('auth')->group(function () {
    Route::get('/client/dashboard', [ClientDashboardController::class, 'index'])->name('client.dashboard');
});


// Show all client requests



// ⛔ Remove any Route::middleware('auth')->group(...) wrappers around these.
Route::get('/client-requests', [ClientRequestController::class, 'index'])
    ->name('client_requests.index');

Route::get('/client-requests/create', [ClientRequestController::class, 'create'])
    ->name('client_requests.create');

Route::post('/client-requests', [ClientRequestController::class, 'store'])
    ->name('client_requests.store');

    Route::get('/client-requests/{id}/edit', [ClientRequestController::class, 'edit'])
    ->name('client_requests.edit');

// Update request
Route::put('/client-requests/{id}', [ClientRequestController::class, 'update'])
    ->name('client_requests.update');

// Delete request
Route::delete('/client-requests/{id}', [ClientRequestController::class, 'destroy'])
    ->name('client_requests.destroy');

    Route::get('/client-requests/{id}', [ClientRequestController::class, 'show'])
    ->name('client_requests.show');

// Extra actions
Route::post('/client-requests/{id}/cancel', [ClientRequestController::class, 'cancel'])
    ->name('client_requests.cancel');

Route::post('/client-requests/{id}/rate', [ClientRequestController::class, 'rate'])
    ->name('client_requests.rate');

    use App\Http\Controllers\ClientRequestRatingController;

    Route::middleware(['auth:web'])->group(function () {
        Route::get('/client-requests/{id}/rate', [ClientRequestRatingController::class, 'create'])
            ->name('client_requests.rate');
    
        Route::post('/client-requests/{id}/rate', [ClientRequestRatingController::class, 'store'])
            ->name('client_requests.rate.store');
    });
Route::get('/client-requests/{request}/track', [ClientRequestController::class, 'track'])
->name('client_requests.track');


Route::get('/notifications', [NotificationController::class, 'index'])
->name('notifications.index');

Route::get('/notifications/{id}', [NotificationController::class, 'show'])
->name('notifications.show');

Route::post('/notifications/mark-all-read', [NotificationController::class, 'markAllRead'])
->name('notifications.markAllRead');

require __DIR__ . '/admin.php';
