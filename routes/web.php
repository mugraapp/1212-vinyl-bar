<?php

use App\Http\Controllers\Admin;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\EventController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\SchoolController;
use Illuminate\Support\Facades\Route;

Route::get('/', HomeController::class)->name('home');
Route::get('/nastani', [EventController::class, 'index'])->name('events.index');
Route::get('/nastani/{event}', [EventController::class, 'show'])->name('events.show');
Route::get('/dj-skola', [SchoolController::class, 'index'])->name('school');
Route::inertia('/klub-1212', 'Klub')->name('klub');
Route::post('/dj-skola/prijava', [SchoolController::class, 'enroll'])->middleware('throttle:5,1')->name('school.enroll');

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'create'])->name('login');
    Route::post('/login', [AuthController::class, 'store'])->middleware('throttle:10,1');
});
Route::post('/logout', [AuthController::class, 'destroy'])->middleware('auth')->name('logout');

Route::middleware('auth')->prefix('admin')->name('admin.')->group(function () {
    // Everyone with a login, staff included.
    Route::get('my-shifts', Admin\MyShiftsController::class)->name('my-shifts');
    Route::get('notifications', [Admin\NotificationController::class, 'index'])->name('notifications.index');
    Route::put('notifications', [Admin\NotificationController::class, 'update'])->name('notifications.update');
    Route::post('notifications/test', [Admin\NotificationController::class, 'test'])->middleware('throttle:6,1')->name('notifications.test');
    Route::post('push-subscriptions', [Admin\NotificationController::class, 'subscribe'])->name('push.subscribe');
    Route::delete('push-subscriptions', [Admin\NotificationController::class, 'unsubscribe'])->name('push.unsubscribe');

    Route::middleware('role:admin,manager')->group(function () {
        Route::get('/', Admin\DashboardController::class)->name('dashboard');
        Route::get('calendar', Admin\CalendarController::class)->name('calendar');
        Route::post('djs/residents', [Admin\DjController::class, 'setResidents'])->name('djs.residents');
        Route::resource('djs', Admin\DjController::class)->except('show');
        Route::resource('events', Admin\EventController::class)->except('show');
        Route::post('purchases/mark-paid', [Admin\PurchaseController::class, 'markPaid'])->name('purchases.markPaid');
        Route::get('purchases/{purchase}/attachment', [Admin\PurchaseController::class, 'attachment'])->name('purchases.attachment');
        Route::resource('purchases', Admin\PurchaseController::class)->except('show');
        Route::resource('suppliers', Admin\SupplierController::class)->except('show');
        Route::post('fiscal/deposit', [Admin\FiscalReportController::class, 'deposit'])->name('fiscal.deposit');
        Route::resource('fiscal', Admin\FiscalReportController::class)->except('show')->parameters(['fiscal' => 'fiscal']);
        Route::resource('employees', Admin\EmployeeController::class)->except('show');
        Route::get('schedule', [Admin\ScheduleController::class, 'index'])->name('schedule.index');
        Route::post('schedule/copy-week', [Admin\ScheduleController::class, 'copyWeek'])->name('schedule.copyWeek');
        Route::post('shifts', [Admin\ScheduleController::class, 'store'])->name('shifts.store');
        Route::put('shifts/{shift}', [Admin\ScheduleController::class, 'update'])->name('shifts.update');
        Route::delete('shifts/{shift}', [Admin\ScheduleController::class, 'destroy'])->name('shifts.destroy');
        Route::get('invoices/{invoice}/print', [Admin\InvoiceController::class, 'print'])->name('invoices.print');
        Route::post('invoices/{invoice}/payments', [Admin\InvoiceController::class, 'storePayment'])->name('invoices.payments.store');
        Route::delete('invoices/{invoice}/payments/{payment}', [Admin\InvoiceController::class, 'destroyPayment'])->name('invoices.payments.destroy');
        Route::resource('invoices', Admin\InvoiceController::class);
        Route::resource('clients', Admin\ClientController::class)->except('show');
        Route::resource('courses', Admin\CourseController::class)->except('show');
        Route::get('enrollments', [Admin\EnrollmentController::class, 'index'])->name('enrollments.index');
        Route::patch('enrollments/{enrollment}', [Admin\EnrollmentController::class, 'update'])->name('enrollments.update');
    });

    Route::middleware('role:admin')->group(function () {
        Route::get('payroll', [Admin\PayrollController::class, 'index'])->name('payroll.index');
        Route::post('payroll', [Admin\PayrollController::class, 'store'])->name('payroll.store');
        Route::post('payroll/charge-month', [Admin\PayrollController::class, 'chargeMonth'])->name('payroll.chargeMonth');
        Route::put('payroll/{payroll}', [Admin\PayrollController::class, 'update'])->name('payroll.update');
        Route::delete('payroll/{payroll}', [Admin\PayrollController::class, 'destroy'])->name('payroll.destroy');
    });
});
