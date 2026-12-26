<?php

use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\EnrolmentItemController;
use App\Http\Controllers\Admin\FeeScheduleController;
use App\Http\Controllers\Admin\FinanceReportController;
use App\Http\Controllers\Admin\InvoiceController;
use App\Http\Controllers\Admin\OutstandingBalanceController;
use App\Http\Controllers\Admin\PaymentController;
use App\Http\Controllers\Admin\SchoolListController;
use App\Http\Controllers\Admin\SettingController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Admission\ApplicationController;
use App\Http\Controllers\Admission\GuardianController;
use App\Http\Controllers\Admission\LearnerController;
use App\Http\Controllers\Admission\SchoolClassController;
use App\Http\Controllers\Auth\LoginController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::middleware('guest')->group(function (): void {
    Route::get('/admin/login', [LoginController::class, 'create'])->name('admin.login');
    Route::post('/admin/login', [LoginController::class, 'store'])->name('admin.login.store');
});

Route::middleware('auth')->prefix('admin')->name('admin.')->group(function (): void {
    Route::post('/logout', [LoginController::class, 'destroy'])->name('logout');
    Route::get('/', DashboardController::class)->name('dashboard');

    Route::resource('applications', ApplicationController::class);
    Route::get('/applications/{application}/documents/application-form', [ApplicationController::class, 'downloadApplicationForm'])
        ->name('applications.documents.application-form');
    Route::get('/applications/{application}/documents/financial-agreement', [ApplicationController::class, 'downloadFinancialAgreement'])
        ->name('applications.documents.financial-agreement');
    Route::resource('learners', LearnerController::class)->except(['create', 'store']);
    Route::get('/learners/{learner}/passport-photo', [LearnerController::class, 'passportPhoto'])
        ->name('learners.passport-photo');
    Route::resource('guardians', GuardianController::class)->except(['create', 'store']);
    Route::resource('school-classes', SchoolClassController::class);
    Route::get('/school-lists', [SchoolListController::class, 'index'])->name('school-lists.index');
    Route::get('/school-lists/{application}', [SchoolListController::class, 'show'])->name('school-lists.show');
    Route::patch('/learner-enrolment-items/{learner_enrolment_item}', [SchoolListController::class, 'update'])->name('learner-enrolment-items.update');
    Route::get('/enrolment-items', [EnrolmentItemController::class, 'index'])->name('enrolment-items.index');
    Route::get('/enrolment-items/{enrolment_item}/edit', [EnrolmentItemController::class, 'edit'])->name('enrolment-items.edit');
    Route::put('/enrolment-items/{enrolment_item}', [EnrolmentItemController::class, 'update'])->name('enrolment-items.update');
    Route::resource('users', UserController::class);
    Route::resource('fee-schedules', FeeScheduleController::class);
    Route::resource('invoices', InvoiceController::class)->only(['index', 'show']);
    Route::resource('payments', PaymentController::class)->only(['index', 'create', 'store', 'show']);
    Route::post('/payments/{payment}/reverse', [PaymentController::class, 'reverse'])->name('payments.reverse');
    Route::get('/finance-reports', [FinanceReportController::class, 'index'])->name('finance-reports.index');
    Route::get('/outstanding', [OutstandingBalanceController::class, 'index'])->name('outstanding.index');

    Route::get('/settings', [SettingController::class, 'edit'])->name('settings.edit');
    Route::put('/settings', [SettingController::class, 'update'])->name('settings.update');
});
