<?php

use App\Http\Controllers\Admin\AcademicYearController;
use App\Http\Controllers\Admin\ArchiveController;
use App\Http\Controllers\Admin\ClassRegisterController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\EnrolmentItemController;
use App\Http\Controllers\Admin\FeeScheduleController;
use App\Http\Controllers\Admin\FinanceReportController;
use App\Http\Controllers\Admin\InvoiceController;
use App\Http\Controllers\Admin\OutstandingBalanceController;
use App\Http\Controllers\Admin\PaymentController;
use App\Http\Controllers\Admin\ReceivedPaymentMethodController;
use App\Http\Controllers\Admin\SchoolListController;
use App\Http\Controllers\Admin\SchoolListFeeController;
use App\Http\Controllers\Admin\SettingController;
use App\Http\Controllers\Admin\TeacherController;
use App\Http\Controllers\Admin\TermDateController;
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

    Route::get('/archives/applications', [ArchiveController::class, 'applications'])->name('archives.applications.index');
    Route::get('/archives/applications/{application}', [ArchiveController::class, 'showApplication'])->name('archives.applications.show');
    Route::get('/archives/invoices', [ArchiveController::class, 'invoices'])->name('archives.invoices.index');
    Route::get('/archives/invoices/{invoice}', [ArchiveController::class, 'showInvoice'])->name('archives.invoices.show');
    Route::get('/archives/payments', [ArchiveController::class, 'payments'])->name('archives.payments.index');
    Route::get('/archives/payments/{payment}', [ArchiveController::class, 'showPayment'])->name('archives.payments.show');
    Route::get('/archives/documents', [ArchiveController::class, 'documents'])->name('archives.documents.index');
    Route::get('/archives/school-lists', [ArchiveController::class, 'schoolLists'])->name('archives.school-lists.index');
    Route::get('/archives/school-lists/{application}', [ArchiveController::class, 'showSchoolList'])->name('archives.school-lists.show');

    Route::resource('applications', ApplicationController::class);
    Route::get('/applications/{application}/documents/application-form', [ApplicationController::class, 'downloadApplicationForm'])
        ->name('applications.documents.application-form');
    Route::get('/applications/{application}/documents/financial-agreement', [ApplicationController::class, 'downloadFinancialAgreement'])
        ->name('applications.documents.financial-agreement');
    Route::get('/applications/{application}/documents/parent-id', [ApplicationController::class, 'downloadParentIdDocument'])
        ->name('applications.documents.parent-id');
    Route::get('/applications/{application}/documents/birth-certificate', [ApplicationController::class, 'downloadBirthCertificate'])
        ->name('applications.documents.birth-certificate');
    Route::resource('learners', LearnerController::class)->except(['create', 'store']);
    Route::get('/learners/{learner}/passport-photo', [LearnerController::class, 'passportPhoto'])
        ->name('learners.passport-photo');
    Route::get('/learners/{learner}/arrears', [LearnerController::class, 'arrearsStatement'])
        ->name('learners.arrears');
    Route::resource('guardians', GuardianController::class)->except(['create', 'store']);
    Route::resource('school-classes', SchoolClassController::class);
    Route::post('/school-classes/{school_class}/teachers', [SchoolClassController::class, 'storeTeacher'])
        ->name('school-classes.teachers.store');
    Route::delete('/school-classes/{school_class}/teachers/{teacher}', [SchoolClassController::class, 'destroyTeacher'])
        ->name('school-classes.teachers.destroy');
    Route::get('/class-register', [ClassRegisterController::class, 'index'])->name('class-register.index');
    Route::get('/class-register/download', [ClassRegisterController::class, 'download'])->name('class-register.download');
    Route::get('/school-lists', [SchoolListController::class, 'index'])->name('school-lists.index');
    Route::get('/school-lists/{application}', [SchoolListController::class, 'show'])->name('school-lists.show');
    Route::patch('/learner-enrolment-items/{learner_enrolment_item}', [SchoolListController::class, 'update'])->name('learner-enrolment-items.update');
    Route::resource('enrolment-items', EnrolmentItemController::class);
    Route::get('/school-list-fees', [SchoolListFeeController::class, 'index'])->name('school-list-fees.index');
    Route::get('/school-list-fees/{school_list_fee}/edit', [SchoolListFeeController::class, 'edit'])->name('school-list-fees.edit');
    Route::put('/school-list-fees/{school_list_fee}', [SchoolListFeeController::class, 'update'])->name('school-list-fees.update');
    Route::resource('users', UserController::class);
    Route::resource('fee-schedules', FeeScheduleController::class);
    Route::resource('academic-years', AcademicYearController::class);
    Route::resource('term-dates', TermDateController::class);
    Route::resource('payment-methods', ReceivedPaymentMethodController::class);
    Route::resource('teachers', TeacherController::class);
    Route::get('/teachers/{teacher}/profile-photo', [TeacherController::class, 'profilePhoto'])
        ->name('teachers.profile-photo');
    Route::get('/teachers/{teacher}/documents/id', [TeacherController::class, 'downloadIdDocument'])
        ->name('teachers.documents.id');
    Route::get('/teachers/{teacher}/documents/qualification', [TeacherController::class, 'downloadQualificationDocument'])
        ->name('teachers.documents.qualification');
    Route::resource('invoices', InvoiceController::class)->only(['index', 'show']);
    Route::resource('payments', PaymentController::class)->only(['index', 'create', 'store', 'show']);
    Route::get('/payments/{payment}/receipt', [PaymentController::class, 'receipt'])->name('payments.receipt');
    Route::post('/payments/{payment}/reverse', [PaymentController::class, 'reverse'])->name('payments.reverse');
    Route::get('/finance-reports', [FinanceReportController::class, 'index'])->name('finance-reports.index');
    Route::get('/outstanding', [OutstandingBalanceController::class, 'index'])->name('outstanding.index');

    Route::get('/settings', [SettingController::class, 'edit'])->name('settings.edit');
    Route::put('/settings', [SettingController::class, 'update'])->name('settings.update');
});
