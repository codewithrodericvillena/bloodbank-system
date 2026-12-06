<?php

use App\Http\Controllers\Admin\ActivityLogController;
use App\Http\Controllers\Admin\AppointmentController as AdminAppointmentController;
use App\Http\Controllers\Admin\BloodDriveController;
use App\Http\Controllers\Admin\BloodRequestController;
use App\Http\Controllers\Admin\ContactMessageController;
use App\Http\Controllers\Admin\DonationController as AdminDonationController;
use App\Http\Controllers\Admin\DonorController;
use App\Http\Controllers\Admin\InventoryController;
use App\Http\Controllers\Admin\ReportController;
use App\Http\Controllers\Admin\SettingsController;
use App\Http\Controllers\AppointmentController;
use App\Http\Controllers\AssistantController;
use App\Http\Controllers\ContactController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DonationCertificateController;
use App\Http\Controllers\DonationHistoryController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\ProfileController;
use App\Http\Middleware\LogAdminActivity;
use Illuminate\Support\Facades\Route;

Route::get('/', HomeController::class)->name('home');

Route::get('/assistant', [AssistantController::class, 'show'])->name('assistant.show');
Route::post('/assistant', [AssistantController::class, 'ask'])->middleware('throttle:30,1')->name('assistant.ask');
Route::post('/assistant/clear', [AssistantController::class, 'clear'])->name('assistant.clear');

Route::view('/about', 'about')->name('about');
Route::view('/donate', 'donate')->name('donate');

Route::get('/contact', [ContactController::class, 'create'])->name('contact.create');
Route::post('/contact', [ContactController::class, 'store'])->middleware('throttle:5,10')->name('contact.store');

Route::get('/dashboard', DashboardController::class)->middleware(['auth', 'verified'])->name('dashboard');

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::patch('/profile/donor-details', [ProfileController::class, 'updateDonorDetails'])->name('profile.donor-details.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    Route::get('/history', DonationHistoryController::class)->name('history');
    Route::get('/history/{donation}/certificate', DonationCertificateController::class)->whereNumber('donation')->name('certificate');

    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::patch('/notifications/read-all', [NotificationController::class, 'markAllRead'])->name('notifications.read-all');
    Route::patch('/notifications/{id}/read', [NotificationController::class, 'markRead'])->name('notifications.read');

    Route::get('/appointments', [AppointmentController::class, 'index'])->name('appointments.index');
    Route::post('/appointments', [AppointmentController::class, 'store'])->name('appointments.store');
    Route::get('/appointments/{appointment}/calendar', [AppointmentController::class, 'calendar'])->name('appointments.calendar');
    Route::patch('/appointments/{appointment}/cancel', [AppointmentController::class, 'cancel'])->name('appointments.cancel');
    Route::patch('/appointments/{appointment}/reschedule', [AppointmentController::class, 'reschedule'])->name('appointments.reschedule');
});

Route::middleware(['auth', 'admin', LogAdminActivity::class])->prefix('admin')->name('admin.')->group(function () {
    Route::view('/', 'admin.dashboard')->name('dashboard');
    Route::get('/settings', [SettingsController::class, 'edit'])->name('settings.edit');
    Route::put('/settings', [SettingsController::class, 'update'])->name('settings.update');
    Route::get('/reports', [ReportController::class, 'index'])->name('reports.index');
    Route::post('/reports/{report}', [ReportController::class, 'export'])->whereIn('report', ['donors', 'inventory', 'donations'])->name('reports.export');
    Route::get('/activity-log', ActivityLogController::class)->name('activity-log');
    Route::get('/donors', [DonorController::class, 'index'])->name('donors.index');
    Route::get('/donors/{donor}', [DonorController::class, 'show'])->name('donors.show');
    Route::patch('/donors/{donor}/status', [DonorController::class, 'updateStatus'])->name('donors.status');

    Route::get('/inventory', [InventoryController::class, 'index'])->name('inventory.index');
    Route::post('/inventory', [InventoryController::class, 'store'])->name('inventory.store');
    Route::patch('/inventory/{unit}/status', [InventoryController::class, 'updateStatus'])->name('inventory.status');

    Route::get('/requests', [BloodRequestController::class, 'index'])->name('requests.index');
    Route::post('/requests', [BloodRequestController::class, 'store'])->name('requests.store');
    Route::get('/requests/{bloodRequest}/donors', [BloodRequestController::class, 'donors'])->name('requests.donors');
    Route::post('/requests/{bloodRequest}/notify', [BloodRequestController::class, 'notify'])->name('requests.notify');
    Route::patch('/requests/{bloodRequest}/status', [BloodRequestController::class, 'updateStatus'])->name('requests.status');

    Route::get('/donations/create', [AdminDonationController::class, 'create'])->name('donations.create');
    Route::post('/donations', [AdminDonationController::class, 'store'])->name('donations.store');

    Route::get('/appointments', [AdminAppointmentController::class, 'index'])->name('appointments.index');
    Route::patch('/appointments/{appointment}/status', [AdminAppointmentController::class, 'updateStatus'])->name('appointments.status');

    Route::get('/messages', [ContactMessageController::class, 'index'])->name('messages.index');
    Route::get('/messages/{message}', [ContactMessageController::class, 'show'])->name('messages.show');
    Route::patch('/messages/{message}/unread', [ContactMessageController::class, 'markUnread'])->name('messages.unread');
    Route::delete('/messages/{message}', [ContactMessageController::class, 'destroy'])->name('messages.destroy');

    Route::resource('drives', BloodDriveController::class)->except(['show', 'destroy']);
    Route::patch('/drives/{drive}/status', [BloodDriveController::class, 'updateStatus'])->name('drives.status');
});

require __DIR__.'/auth.php';
