<?php

use App\Http\Controllers\AdminAbacSettingsController;
use App\Http\Controllers\AdminMetricsPollController;
use App\Http\Controllers\AdminReferenceDataController;
use App\Http\Controllers\AdminUserController;
use App\Http\Controllers\AdminWaitMonitorController;
use App\Http\Controllers\AnalyticsController;
use App\Http\Controllers\AuditLogController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DesignPreviewController;
use App\Http\Controllers\DoctorController;
use App\Http\Controllers\DutyStatusController;
use App\Http\Controllers\LaboratoryController;
use App\Http\Controllers\MedicationController;
use App\Http\Controllers\PatientController;
use App\Http\Controllers\PhilhealthController;
use App\Http\Controllers\RegistrationQueueMonitorController;
use App\Http\Controllers\StationQueueController;
use App\Http\Controllers\VisitWorkflowController;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::view('/', 'welcome')->name('home');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('dashboard', function (Request $request) {
        $user = $request->user();

        return $user instanceof User
            ? redirect()->route($user->dashboardRouteName())
            : redirect()->route('login');
    })->name('dashboard');

    Route::get('admin/dashboard', DashboardController::class)->middleware('abac:role:admin')->name('admin.dashboard');
    Route::get('registration/dashboard', DashboardController::class)->middleware('abac:role:registration')->name('registration.dashboard');
    Route::get('philhealth/dashboard', DashboardController::class)->middleware('abac:role:philhealth')->name('philhealth.dashboard');
    Route::get('nurse/dashboard', DashboardController::class)->middleware('abac:role:nurse')->name('nurse.dashboard');
    Route::get('doctor/dashboard', DashboardController::class)->middleware('abac:role:doctor')->name('doctor.dashboard');
    Route::get('laboratory/dashboard', DashboardController::class)->middleware('abac:role:laboratory')->name('laboratory.dashboard');
    Route::get('pharmacy/dashboard', DashboardController::class)->middleware('abac:role:pharmacy')->name('pharmacy.dashboard');
});

Route::middleware(['auth'])->group(function () {
    Route::patch('duty-status', DutyStatusController::class)->name('duty-status.toggle');

    // Station My Queue & Polling (protected by ABAC middleware + Policy)
    Route::get('station/queue', [StationQueueController::class, 'index'])
        ->middleware('abac:station_queue')
        ->name('station.queue');
    Route::get('poll/station-queue', [StationQueueController::class, 'poll'])->name('poll.station-queue');

    // Registration Live Queue Monitor (5-second AJAX polling)
    Route::get('registration/queue-monitor', [RegistrationQueueMonitorController::class, 'index'])
        ->middleware('abac:role:registration')
        ->name('registration.queue-monitor');
    Route::get('poll/registration-queue-monitor', [RegistrationQueueMonitorController::class, 'poll'])
        ->name('poll.registration-queue-monitor');

    // Patient Directory (Registration)
    Route::resource('patients', PatientController::class)->only(['index', 'create', 'store', 'show']);

    // Shared Visit Workflow (ABAC-enforced current station access)
    Route::post('visits', [VisitWorkflowController::class, 'store'])->name('visits.store');
    Route::get('visits/{visit}', [VisitWorkflowController::class, 'show'])->name('visits.show');
    Route::patch('visits/{visit}/start', [VisitWorkflowController::class, 'start'])->name('visits.start');
    Route::patch('visits/{visit}/eloped', [VisitWorkflowController::class, 'markEloped'])->name('visits.eloped');
    Route::patch('visits/{visit}/advance-registration', [VisitWorkflowController::class, 'advanceFromRegistration'])->name('visits.advance-registration');
    Route::patch('visits/{visit}/philhealth', [VisitWorkflowController::class, 'updatePhilhealth'])->name('visits.philhealth');
    Route::post('visits/{visit}/philhealth/transactions', [PhilhealthController::class, 'storeTransaction'])->name('visits.philhealth.transactions.store');
    Route::patch('visits/{visit}/philhealth/forward', [PhilhealthController::class, 'forwardToNurse'])->name('visits.philhealth.forward');
    Route::get('visits/{visit}/philhealth/photo', [PhilhealthController::class, 'photo'])->name('visits.philhealth.photo');
    Route::get('visits/{visit}/philhealth/registration-slip', [PhilhealthController::class, 'registrationSlip'])->name('visits.philhealth.registration-slip');
    Route::get('visits/{visit}/philhealth/authorization-slip', [PhilhealthController::class, 'authorizationSlip'])->name('visits.philhealth.authorization-slip');
    Route::patch('visits/{visit}/nurse', [VisitWorkflowController::class, 'updateNurse'])->name('visits.nurse');
    Route::patch('visits/{visit}/doctor', [VisitWorkflowController::class, 'updateDoctor'])->name('visits.doctor');
    Route::post('visits/{visit}/doctor/lab-requests', [DoctorController::class, 'storeLabRequest'])->name('visits.doctor.lab-requests.store');
    Route::post('visits/{visit}/doctor/prescriptions', [DoctorController::class, 'storePrescription'])->name('visits.doctor.prescriptions.store');
    Route::patch('visits/{visit}/doctor/route/{destination}', [DoctorController::class, 'routeAction'])->name('visits.doctor.route');
    Route::patch('visits/{visit}/laboratory', [VisitWorkflowController::class, 'updateLaboratory'])->name('visits.laboratory');
    Route::patch('visits/{visit}/pharmacy', [VisitWorkflowController::class, 'dispensePharmacy'])->name('visits.pharmacy');
    Route::get('visits/{visit}/slip', [VisitWorkflowController::class, 'slip'])->name('visits.slip');

    // Laboratory Requests Queue & Result Encoding
    Route::get('laboratory/requests', [LaboratoryController::class, 'index'])
        ->middleware('abac:role:laboratory')
        ->name('laboratory.requests.index');
    Route::patch('laboratory/requests/{labRequest}', [LaboratoryController::class, 'updateRequest'])
        ->name('laboratory.requests.update');

    // Descriptive Analytics Dashboard (Admin & On-Duty Doctor)
    Route::get('analytics', AnalyticsController::class)
        ->middleware('abac:analytics')
        ->name('analytics.index');

    // Pharmacy Inventory / Formulary / Stock-In
    Route::get('pharmacy/stock-in', [MedicationController::class, 'stockInForm'])->name('medications.stock-in');
    Route::post('pharmacy/stock-in', [MedicationController::class, 'storeStockIn'])->name('medications.stock-in.store');
    Route::resource('medications', MedicationController::class)->only(['index', 'store', 'update']);
});

Route::middleware(['auth', 'abac:admin'])->group(function () {
    Route::get('design-preview', DesignPreviewController::class)->name('design-preview');
    Route::get('poll/admin-metrics', AdminMetricsPollController::class)->name('poll.admin-metrics');
    Route::get('admin/wait-monitor', [AdminWaitMonitorController::class, 'index'])->name('admin.wait-monitor.index');
    Route::get('poll/admin-wait-monitor', [AdminWaitMonitorController::class, 'poll'])->name('poll.admin-wait-monitor');

    Route::get('admin/users', [AdminUserController::class, 'index'])->name('admin.users.index');
    Route::post('admin/users', [AdminUserController::class, 'store'])->name('admin.users.store');
    Route::patch('admin/users/{user}', [AdminUserController::class, 'update'])->name('admin.users.update');
    Route::patch('admin/users/{user}/toggle-active', [AdminUserController::class, 'toggleActive'])->name('admin.users.toggle-active');

    Route::get('admin/audit-logs', [AuditLogController::class, 'index'])->name('admin.audit-logs.index');

    Route::get('admin/abac-settings', [AdminAbacSettingsController::class, 'edit'])->name('admin.abac-settings.edit');
    Route::patch('admin/abac-settings', [AdminAbacSettingsController::class, 'update'])->name('admin.abac-settings.update');

    // Admin Reference Data CRUD
    Route::get('admin/reference-data', [AdminReferenceDataController::class, 'index'])->name('admin.reference-data.index');
    Route::post('admin/reference-data/disease-categories', [AdminReferenceDataController::class, 'storeDiseaseCategory'])->name('admin.reference-data.disease-categories.store');
    Route::patch('admin/reference-data/disease-categories/{diseaseCategory}', [AdminReferenceDataController::class, 'updateDiseaseCategory'])->name('admin.reference-data.disease-categories.update');
    Route::delete('admin/reference-data/disease-categories/{diseaseCategory}', [AdminReferenceDataController::class, 'destroyDiseaseCategory'])->name('admin.reference-data.disease-categories.destroy');
    Route::post('admin/reference-data/lab-services', [AdminReferenceDataController::class, 'storeLabService'])->name('admin.reference-data.lab-services.store');
    Route::patch('admin/reference-data/lab-services/{labService}', [AdminReferenceDataController::class, 'updateLabService'])->name('admin.reference-data.lab-services.update');
    Route::delete('admin/reference-data/lab-services/{labService}', [AdminReferenceDataController::class, 'destroyLabService'])->name('admin.reference-data.lab-services.destroy');
    Route::post('admin/reference-data/medicines', [AdminReferenceDataController::class, 'storeMedicine'])->name('admin.reference-data.medicines.store');
    Route::patch('admin/reference-data/medicines/{medicine}', [AdminReferenceDataController::class, 'updateMedicine'])->name('admin.reference-data.medicines.update');
    Route::delete('admin/reference-data/medicines/{medicine}', [AdminReferenceDataController::class, 'destroyMedicine'])->name('admin.reference-data.medicines.destroy');
    Route::put('admin/reference-data/mappings', [AdminReferenceDataController::class, 'updateCategoryMapping'])->name('admin.reference-data.mappings.update');
});

require __DIR__.'/settings.php';
