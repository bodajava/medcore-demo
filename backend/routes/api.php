<?php

declare(strict_types=1);

use App\Http\Controllers\Api\V1\Accounting\AccountController;
use App\Http\Controllers\Api\V1\Accounting\AccountingPeriodController;
use App\Http\Controllers\Api\V1\Accounting\JournalEntryController;
use App\Http\Controllers\Api\V1\Admissions\AdmissionController;
use App\Http\Controllers\Api\V1\AppointmentController;
use App\Http\Controllers\Api\V1\AuditController;
use App\Http\Controllers\Api\V1\Auth\AuthController;
use App\Http\Controllers\Api\V1\Billing\InsuranceClaimController;
use App\Http\Controllers\Api\V1\Billing\InvoiceController;
use App\Http\Controllers\Api\V1\Billing\PaymentController;
use App\Http\Controllers\Api\V1\DoctorController;
use App\Http\Controllers\Api\V1\EMR\EncounterController;
use App\Http\Controllers\Api\V1\EMR\PatientAllergyController;
use App\Http\Controllers\Api\V1\EMR\PatientChronicConditionController;
use App\Http\Controllers\Api\V1\EMR\PatientTimelineController;
use App\Http\Controllers\Api\V1\HealthController;
use App\Http\Controllers\Api\V1\HomeDashboardController;
use App\Http\Controllers\Api\V1\Insurance\ClaimController;
use App\Http\Controllers\Api\V1\Insurance\DashboardController;
use App\Http\Controllers\Api\V1\Insurance\PatientPolicyController;
use App\Http\Controllers\Api\V1\Insurance\PayerController;
use App\Http\Controllers\Api\V1\Insurance\PlanController;
use App\Http\Controllers\Api\V1\Insurance\PreAuthorizationController;
use App\Http\Controllers\Api\V1\Insurance\RemittanceController;
use App\Http\Controllers\Api\V1\Inventory\GoodsReceiptController;
use App\Http\Controllers\Api\V1\Inventory\InventoryDashboardController;
use App\Http\Controllers\Api\V1\Inventory\InventoryItemController;
use App\Http\Controllers\Api\V1\Inventory\ReorderController;
use App\Http\Controllers\Api\V1\Inventory\StockCountController;
use App\Http\Controllers\Api\V1\Inventory\StockTransferController;
use App\Http\Controllers\Api\V1\Inventory\WarehouseController;
use App\Http\Controllers\Api\V1\Laboratory\LabOrderController;
use App\Http\Controllers\Api\V1\Laboratory\LabTestCatalogController;
use App\Http\Controllers\Api\V1\Maintenance\MaintenanceController;
use App\Http\Controllers\Api\V1\Nursing\NursingController;
use App\Http\Controllers\Api\V1\PatientController;
use App\Http\Controllers\Api\V1\PatientPortalController;
use App\Http\Controllers\Api\V1\PatientPortalTelemedicineController;
use App\Http\Controllers\Api\V1\Pharmacy\MedicationCatalogController;
use App\Http\Controllers\Api\V1\Pharmacy\MedicationController;
use App\Http\Controllers\Api\V1\Pharmacy\MedicationImportController;
use App\Http\Controllers\Api\V1\Pharmacy\PrescriptionController;
use App\Http\Controllers\Api\V1\Pharmacy\StockController;
use App\Http\Controllers\Api\V1\Procurement\ProcurementDashboardController;
use App\Http\Controllers\Api\V1\Procurement\PurchaseOrderController;
use App\Http\Controllers\Api\V1\Procurement\PurchaseRequisitionController;
use App\Http\Controllers\Api\V1\Procurement\SupplierController;
use App\Http\Controllers\Api\V1\Procurement\SupplierInvoiceController;
use App\Http\Controllers\Api\V1\Procurement\SupplierReturnController;
use App\Http\Controllers\Api\V1\Rooms\BedController;
use App\Http\Controllers\Api\V1\Rooms\RoomController;
use App\Http\Controllers\Api\V1\Rooms\WardController;
use App\Http\Controllers\Api\V1\TelemedicineController;
use App\Http\Controllers\Api\V1\UserManagementController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

Route::name('api.v1.')->prefix('v1')->group(function () {
    // Health
    Route::get('/health', HealthController::class)->name('health');
    Route::get('/health/dependencies', [HealthController::class, 'dependencies'])->name('health.dependencies');
    Route::post('/health/validate', function (Request $request) {
        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255',
        ]);

        if ($validator->fails()) {
            throw new ValidationException($validator);
        }

        return response()->json(['success' => true, 'message' => 'Validation passed']);
    })->name('health.validate');

    // Auth
    Route::prefix('auth')->name('auth.')->group(function () {
        Route::post('/login', [AuthController::class, 'login'])->name('login');
        Route::post('/register', [AuthController::class, 'register'])
            ->middleware('throttle:5,1')
            ->name('register');
        Route::middleware('auth:sanctum')->group(function () {
            Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
            Route::get('/me', [AuthController::class, 'me'])->name('me');
            Route::put('/context', [AuthController::class, 'context'])->name('context');
            Route::get('/permissions', [AuthController::class, 'permissions'])->name('permissions');
        });
    });

    Route::get('/patient-portal/dashboard', [PatientPortalController::class, 'dashboard'])
        ->middleware('auth:sanctum')
        ->name('patient-portal.dashboard');

    Route::middleware('auth:sanctum')->prefix('patient-portal/telemedicine/consultations')->name('patient-portal.telemedicine.')->group(function () {
        Route::get('by-appointment/{appointmentUuid}', [PatientPortalTelemedicineController::class, 'show'])->name('show')
            ->whereUuid('appointmentUuid');
        Route::get('{uuid}/messages', [PatientPortalTelemedicineController::class, 'indexMessages'])->name('messages.index')
            ->whereUuid('uuid');
        Route::post('{uuid}/messages', [PatientPortalTelemedicineController::class, 'storeMessage'])->name('messages.store')
            ->whereUuid('uuid');
        Route::get('{uuid}/signals', [PatientPortalTelemedicineController::class, 'indexSignals'])->name('signals.index')
            ->whereUuid('uuid');
        Route::post('{uuid}/signals', [PatientPortalTelemedicineController::class, 'storeSignal'])->name('signals.store')
            ->whereUuid('uuid');
    });

    Route::middleware(['auth:sanctum', 'tenant.context'])->prefix('users')->name('users.')->group(function () {
        Route::get('/', [UserManagementController::class, 'index'])->middleware('permission:users.view')->name('index');
        Route::post('/', [UserManagementController::class, 'store'])->middleware('permission:users.create')->name('store');
        Route::put('{uuid}', [UserManagementController::class, 'update'])->whereUuid('uuid')->middleware('permission:users.update')->name('update');
        Route::delete('{uuid}', [UserManagementController::class, 'destroy'])->whereUuid('uuid')->middleware('permission:users.delete')->name('destroy');
    });

    // Home dashboard aggregates
    Route::middleware(['auth:sanctum', 'tenant.context'])->prefix('home')->name('home.')->group(function () {
        Route::get('dashboard', [HomeDashboardController::class, 'show'])->name('dashboard');
    });

    // Clinical - Patients, Doctors, Appointments
    Route::middleware(['auth:sanctum', 'tenant.context'])->group(function () {
        Route::prefix('patients')->name('patients.')->group(function () {
            Route::get('/', [PatientController::class, 'index'])->name('index')
                ->middleware('permission:patients.view');
            Route::post('/', [PatientController::class, 'store'])->name('store')
                ->middleware('permission:patients.create');
            Route::get('{uuid}', [PatientController::class, 'show'])->name('show')
                ->whereUuid('uuid')
                ->middleware('permission:patients.view');
            Route::put('{uuid}', [PatientController::class, 'update'])->name('update')
                ->whereUuid('uuid')
                ->middleware('permission:patients.update');
            Route::delete('{uuid}', [PatientController::class, 'destroy'])->name('destroy')
                ->whereUuid('uuid')
                ->middleware('permission:patients.delete');
        });

        // Clinical - Doctors
        Route::prefix('doctors')->name('doctors.')->group(function () {
            Route::get('/', [DoctorController::class, 'index'])->name('index')
                ->middleware('permission:doctors.view');
            Route::post('/', [DoctorController::class, 'store'])->name('store')
                ->middleware('permission:doctors.create');
            Route::get('{uuid}', [DoctorController::class, 'show'])->name('show')
                ->whereUuid('uuid')
                ->middleware('permission:doctors.view');
            Route::put('{uuid}', [DoctorController::class, 'update'])->name('update')
                ->whereUuid('uuid')
                ->middleware('permission:doctors.update');
            Route::delete('{uuid}', [DoctorController::class, 'destroy'])->name('destroy')
                ->whereUuid('uuid')
                ->middleware('permission:doctors.delete');
        });

        // Clinical - Appointments
        Route::prefix('appointments')->name('appointments.')->group(function () {
            Route::get('/', [AppointmentController::class, 'index'])->name('index')
                ->middleware('permission:appointments.view');
            Route::post('/', [AppointmentController::class, 'store'])->name('store')
                ->middleware('permission:appointments.create');
            Route::get('{uuid}', [AppointmentController::class, 'show'])->name('show')
                ->whereUuid('uuid')
                ->middleware('permission:appointments.view');
            Route::put('{uuid}', [AppointmentController::class, 'update'])->name('update')
                ->whereUuid('uuid')
                ->middleware('permission:appointments.update');
            Route::put('{uuid}/cancel', [AppointmentController::class, 'cancel'])->name('cancel')
                ->whereUuid('uuid')
                ->middleware('permission:appointments.cancel');
            Route::put('{uuid}/check-in', [AppointmentController::class, 'checkIn'])->name('check-in')
                ->whereUuid('uuid')
                ->middleware('permission:appointments.check_in');
            Route::put('{uuid}/complete', [AppointmentController::class, 'complete'])->name('complete')
                ->whereUuid('uuid')
                ->middleware('permission:appointments.complete');
        });

        // Billing - Invoices & Payments
        Route::prefix('billing')->name('billing.')->group(function () {
            Route::prefix('invoices')->name('invoices.')->group(function () {
                Route::get('/', [InvoiceController::class, 'index'])->name('index')
                    ->middleware('permission:billing.view');
                Route::post('/', [InvoiceController::class, 'store'])->name('store')
                    ->middleware('permission:billing.create');
                Route::get('{uuid}', [InvoiceController::class, 'show'])->name('show')
                    ->whereUuid('uuid')
                    ->middleware('permission:billing.view');
                Route::put('{uuid}/issue', [InvoiceController::class, 'issue'])->name('issue')
                    ->whereUuid('uuid')
                    ->middleware('permission:billing.update');
                Route::put('{uuid}/cancel', [InvoiceController::class, 'cancel'])->name('cancel')
                    ->whereUuid('uuid')
                    ->middleware('permission:billing.cancel');
                Route::post('{uuid}/payments', [InvoiceController::class, 'recordPayment'])->name('record-payment')
                    ->whereUuid('uuid')
                    ->middleware('permission:payments.create');
                Route::put('{invoiceUuid}/payments/{paymentUuid}/refund', [InvoiceController::class, 'refundPayment'])->name('refund-payment')
                    ->whereUuid('invoiceUuid')
                    ->whereUuid('paymentUuid')
                    ->middleware('permission:payments.refund');
                Route::post('{uuid}/insurance-claims', [InsuranceClaimController::class, 'store'])->name('insurance-claims.store')
                    ->whereUuid('uuid')
                    ->middleware('permission:insurance.manage');
            });

            Route::prefix('payments')->name('payments.')->group(function () {
                Route::get('/', [PaymentController::class, 'index'])->name('index')
                    ->middleware('permission:billing.view');
            });

            Route::prefix('insurance-claims')->name('insurance-claims.')->group(function () {
                Route::get('/', [InsuranceClaimController::class, 'index'])->name('index')
                    ->middleware('permission:insurance.view');
                Route::put('{uuid}/submit', [InsuranceClaimController::class, 'submit'])->name('submit')
                    ->whereUuid('uuid')
                    ->middleware('permission:insurance.manage');
                Route::put('{uuid}/process', [InsuranceClaimController::class, 'process'])->name('process')
                    ->whereUuid('uuid')
                    ->middleware('permission:insurance.manage');
            });
        });

        // Insurance & Revenue Cycle
        Route::prefix('insurance')->name('insurance.')->group(function () {
            Route::prefix('payers')->name('payers.')->group(function () {
                Route::get('/', [PayerController::class, 'index'])->name('index')
                    ->middleware('permission:insurance-payers.view');
                Route::post('/', [PayerController::class, 'store'])->name('store')
                    ->middleware('permission:insurance-payers.manage');
                Route::get('{uuid}', [PayerController::class, 'show'])->name('show')
                    ->whereUuid('uuid')
                    ->middleware('permission:insurance-payers.view');
                Route::put('{uuid}', [PayerController::class, 'update'])->name('update')
                    ->whereUuid('uuid')
                    ->middleware('permission:insurance-payers.manage');
            });

            Route::prefix('plans')->name('plans.')->group(function () {
                Route::get('/', [PlanController::class, 'index'])->name('index')
                    ->middleware('permission:insurance-plans.view');
                Route::post('/', [PlanController::class, 'store'])->name('store')
                    ->middleware('permission:insurance-plans.manage');
                Route::get('{uuid}', [PlanController::class, 'show'])->name('show')
                    ->whereUuid('uuid')
                    ->middleware('permission:insurance-plans.view');
                Route::put('{uuid}', [PlanController::class, 'update'])->name('update')
                    ->whereUuid('uuid')
                    ->middleware('permission:insurance-plans.manage');
            });

            Route::prefix('policies')->name('policies.')->group(function () {
                Route::get('{uuid}', [PatientPolicyController::class, 'show'])->name('show')
                    ->whereUuid('uuid')
                    ->middleware('permission:patient-policies.view');
                Route::put('{uuid}', [PatientPolicyController::class, 'update'])->name('update')
                    ->whereUuid('uuid')
                    ->middleware('permission:patient-policies.manage');
                Route::post('{uuid}/verify', [PatientPolicyController::class, 'verify'])->name('verify')
                    ->whereUuid('uuid')
                    ->middleware('permission:patient-policies.manage');
                Route::post('{uuid}/deactivate', [PatientPolicyController::class, 'deactivate'])->name('deactivate')
                    ->whereUuid('uuid')
                    ->middleware('permission:patient-policies.manage');
                Route::get('{uuid}/eligibility-checks', [PatientPolicyController::class, 'eligibilityHistory'])->name('eligibility-checks.index')
                    ->whereUuid('uuid')
                    ->middleware('permission:patient-policies.view');
                Route::post('{uuid}/eligibility-checks', [PatientPolicyController::class, 'runEligibilityCheck'])->name('eligibility-checks.store')
                    ->whereUuid('uuid')
                    ->middleware('permission:eligibility-checks.create');
            });

            Route::prefix('patients/{patientUuid}/insurance-policies')->name('patient-policies.')->group(function () {
                Route::get('/', [PatientPolicyController::class, 'index'])->name('index')
                    ->whereUuid('patientUuid')
                    ->middleware('permission:patient-policies.view');
                Route::post('/', [PatientPolicyController::class, 'store'])->name('store')
                    ->whereUuid('patientUuid')
                    ->middleware('permission:patient-policies.manage');
            });

            Route::prefix('pre-authorizations')->name('pre-authorizations.')->group(function () {
                Route::get('/', [PreAuthorizationController::class, 'index'])->name('index')
                    ->middleware('permission:pre-authorizations.view');
                Route::post('/', [PreAuthorizationController::class, 'store'])->name('store')
                    ->middleware('permission:pre-authorizations.create');
                Route::get('{uuid}', [PreAuthorizationController::class, 'show'])->name('show')
                    ->whereUuid('uuid')
                    ->middleware('permission:pre-authorizations.view');
                Route::put('{uuid}', [PreAuthorizationController::class, 'update'])->name('update')
                    ->whereUuid('uuid')
                    ->middleware('permission:pre-authorizations.create');
                Route::post('{uuid}/submit', [PreAuthorizationController::class, 'submit'])->name('submit')
                    ->whereUuid('uuid')
                    ->middleware('permission:pre-authorizations.create');
                Route::post('{uuid}/decision', [PreAuthorizationController::class, 'decision'])->name('decision')
                    ->whereUuid('uuid')
                    ->middleware('permission:pre-authorizations.decide');
                Route::post('{uuid}/cancel', [PreAuthorizationController::class, 'cancel'])->name('cancel')
                    ->whereUuid('uuid')
                    ->middleware('permission:pre-authorizations.create');
            });

            Route::prefix('claims')->name('claims.')->group(function () {
                Route::get('/', [ClaimController::class, 'index'])->name('index')
                    ->middleware('permission:insurance-claims.view');
                Route::post('from-invoice/{invoiceUuid}', [ClaimController::class, 'createFromInvoice'])->name('from-invoice')
                    ->whereUuid('invoiceUuid')
                    ->middleware('permission:insurance-claims.create');
                Route::get('{uuid}', [ClaimController::class, 'show'])->name('show')
                    ->whereUuid('uuid')
                    ->middleware('permission:insurance-claims.view');
                Route::post('{uuid}/validate', [ClaimController::class, 'validateClaim'])->name('validate')
                    ->whereUuid('uuid')
                    ->middleware('permission:insurance-claims.submit');
                Route::post('{uuid}/submit', [ClaimController::class, 'submit'])->name('submit')
                    ->whereUuid('uuid')
                    ->middleware('permission:insurance-claims.submit');
                Route::post('{uuid}/acknowledge', [ClaimController::class, 'acknowledge'])->name('acknowledge')
                    ->whereUuid('uuid')
                    ->middleware('permission:insurance-claims.submit');
                Route::post('{uuid}/adjudicate', [ClaimController::class, 'adjudicate'])->name('adjudicate')
                    ->whereUuid('uuid')
                    ->middleware('permission:insurance-claims.adjudicate');
                Route::post('{uuid}/resubmit', [ClaimController::class, 'resubmit'])->name('resubmit')
                    ->whereUuid('uuid')
                    ->middleware('permission:insurance-claims.resubmit');
                Route::post('{uuid}/close', [ClaimController::class, 'close'])->name('close')
                    ->whereUuid('uuid')
                    ->middleware('permission:insurance-claims.adjudicate');
                Route::post('{uuid}/cancel', [ClaimController::class, 'cancel'])->name('cancel')
                    ->whereUuid('uuid')
                    ->middleware('permission:insurance-claims.create');
            });

            Route::prefix('remittances')->name('remittances.')->group(function () {
                Route::get('/', [RemittanceController::class, 'index'])->name('index')
                    ->middleware('permission:insurance-remittances.view');
                Route::post('/', [RemittanceController::class, 'store'])->name('store')
                    ->middleware('permission:insurance-remittances.manage');
                Route::get('{uuid}', [RemittanceController::class, 'show'])->name('show')
                    ->whereUuid('uuid')
                    ->middleware('permission:insurance-remittances.view');
                Route::post('{uuid}/apply', [RemittanceController::class, 'apply'])->name('apply')
                    ->whereUuid('uuid')
                    ->middleware('permission:insurance-remittances.manage');
                Route::post('{uuid}/reverse', [RemittanceController::class, 'reverse'])->name('reverse')
                    ->whereUuid('uuid')
                    ->middleware('permission:insurance-remittances.manage');
            });

            Route::get('dashboard', [DashboardController::class, 'show'])->name('dashboard')
                ->middleware('permission:insurance-claims.view');
        });

        // Accounting
        Route::prefix('accounting')->name('accounting.')->group(function () {
            Route::prefix('accounts')->name('accounts.')->group(function () {
                Route::get('/', [AccountController::class, 'index'])->name('index')
                    ->middleware('permission:accounting.view');
                Route::post('/', [AccountController::class, 'store'])->name('store')
                    ->middleware('permission:accounting.manage');
                Route::get('{uuid}', [AccountController::class, 'show'])->name('show')
                    ->whereUuid('uuid')
                    ->middleware('permission:accounting.view');
            });

            Route::prefix('journal-entries')->name('journal-entries.')->group(function () {
                Route::get('/', [JournalEntryController::class, 'index'])->name('index')
                    ->middleware('permission:accounting.view');
                Route::post('/', [JournalEntryController::class, 'store'])->name('store')
                    ->middleware('permission:accounting.manage');
                Route::get('{uuid}', [JournalEntryController::class, 'show'])->name('show')
                    ->whereUuid('uuid')
                    ->middleware('permission:accounting.view');
                Route::put('{uuid}/post', [JournalEntryController::class, 'post'])->name('post')
                    ->whereUuid('uuid')
                    ->middleware('permission:accounting.post');
                Route::put('{uuid}/reverse', [JournalEntryController::class, 'reverse'])->name('reverse')
                    ->whereUuid('uuid')
                    ->middleware('permission:accounting.reverse');
            });

            Route::prefix('periods')->name('periods.')->group(function () {
                Route::get('/', [AccountingPeriodController::class, 'index'])->name('index')
                    ->middleware('permission:accounting.view');
                Route::post('/', [AccountingPeriodController::class, 'store'])->name('store')
                    ->middleware('permission:accounting.manage');
                Route::put('{uuid}/close', [AccountingPeriodController::class, 'close'])->name('close')
                    ->whereUuid('uuid')
                    ->middleware('permission:accounting.period.close');
                Route::put('{uuid}/lock', [AccountingPeriodController::class, 'lock'])->name('lock')
                    ->whereUuid('uuid')
                    ->middleware('permission:accounting.period.close');
            });
        });

        // Laboratory
        Route::prefix('laboratory')->name('laboratory.')->group(function () {
            Route::prefix('lab-tests')->name('lab-tests.')->group(function () {
                Route::get('/', [LabTestCatalogController::class, 'index'])->name('index')
                    ->middleware('permission:laboratory.view');
                Route::post('/', [LabTestCatalogController::class, 'store'])->name('store')
                    ->middleware('permission:laboratory.order');
            });

            Route::prefix('lab-orders')->name('lab-orders.')->group(function () {
                Route::get('/', [LabOrderController::class, 'index'])->name('index')
                    ->middleware('permission:laboratory.view');
                Route::post('/', [LabOrderController::class, 'store'])->name('store')
                    ->middleware('permission:laboratory.order');
                Route::get('{uuid}', [LabOrderController::class, 'show'])->name('show')
                    ->whereUuid('uuid')
                    ->middleware('permission:laboratory.view');
                Route::put('{uuid}/cancel', [LabOrderController::class, 'cancel'])->name('cancel')
                    ->whereUuid('uuid')
                    ->middleware('permission:laboratory.order');
                Route::put('{uuid}/collect', [LabOrderController::class, 'collect'])->name('collect')
                    ->whereUuid('uuid')
                    ->middleware('permission:laboratory.collect');
                Route::post('{uuid}/results', [LabOrderController::class, 'submitResults'])->name('results')
                    ->whereUuid('uuid')
                    ->middleware('permission:laboratory.result');
                Route::post('{uuid}/verify', [LabOrderController::class, 'verifyResults'])->name('verify')
                    ->whereUuid('uuid')
                    ->middleware('permission:laboratory.verify');
                Route::post('{uuid}/results/{resultId}/amend', [LabOrderController::class, 'amendResult'])->name('results.amend')
                    ->whereUuid('uuid')
                    ->whereNumber('resultId')
                    ->middleware('permission:laboratory.amend');
            });
        });

        // Pharmacy
        Route::prefix('pharmacy')->name('pharmacy.')->group(function () {
            Route::prefix('medications')->name('medications.')->group(function () {
                Route::get('/', [MedicationController::class, 'index'])->name('index')
                    ->middleware('permission:pharmacy.view');
                Route::post('/', [MedicationController::class, 'store'])->name('store')
                    ->middleware('permission:pharmacy.medications.manage');
                Route::get('{uuid}', [MedicationController::class, 'show'])->name('show')
                    ->whereUuid('uuid')
                    ->middleware('permission:pharmacy.view');
                Route::get('{uuid}/batches', [MedicationController::class, 'batches'])->name('batches')
                    ->whereUuid('uuid')
                    ->middleware('permission:pharmacy.view');
                Route::post('{uuid}/batches', [MedicationController::class, 'receive'])->name('batches.store')
                    ->whereUuid('uuid')
                    ->middleware('permission:pharmacy.inventory.manage');
            });

            Route::prefix('stock')->name('stock.')->group(function () {
                Route::get('batches', [StockController::class, 'index'])->name('batches')
                    ->middleware('permission:pharmacy.view');
                Route::get('movements', [StockController::class, 'movements'])->name('movements')
                    ->middleware('permission:pharmacy.view');
                Route::put('batches/{id}/adjust', [StockController::class, 'adjust'])->name('batches.adjust')
                    ->whereNumber('id')
                    ->middleware('permission:pharmacy.inventory.manage');
                Route::post('batches/{id}/transfer', [StockController::class, 'transfer'])->name('batches.transfer')
                    ->whereNumber('id')
                    ->middleware('permission:pharmacy.inventory.manage');
            });

            Route::prefix('prescriptions')->name('prescriptions.')->group(function () {
                Route::get('/', [PrescriptionController::class, 'index'])->name('index')
                    ->middleware('permission:pharmacy.view');
                Route::post('/', [PrescriptionController::class, 'store'])->name('store')
                    ->middleware('permission:pharmacy.prescriptions.create');
                Route::get('{uuid}', [PrescriptionController::class, 'show'])->name('show')
                    ->whereUuid('uuid')
                    ->middleware('permission:pharmacy.view');
                Route::post('{uuid}/dispense', [PrescriptionController::class, 'dispense'])->name('dispense')
                    ->whereUuid('uuid')
                    ->middleware('permission:pharmacy.dispense');
            });

            // Medication master catalog (global)
            Route::prefix('catalog')->name('catalog.')->group(function () {
                Route::get('/', [MedicationCatalogController::class, 'index'])->name('index')
                    ->middleware('permission:medication-catalog.view');
                Route::get('sectors', [MedicationCatalogController::class, 'sectors'])->name('sectors')
                    ->middleware('permission:medication-catalog.view');
                Route::get('{id}', [MedicationCatalogController::class, 'show'])->name('show')
                    ->whereNumber('id')
                    ->middleware('permission:medication-catalog.view');
                Route::put('{id}/sectors', [MedicationCatalogController::class, 'updateSectors'])->name('sectors.update')
                    ->whereNumber('id')
                    ->middleware('permission:medication-sectors.manage');
                Route::post('activate', [MedicationCatalogController::class, 'activate'])->name('activate')
                    ->middleware('permission:company-medications.manage');
            });

            // Medication import jobs (company-scoped)
            Route::prefix('medication-imports')->name('medication-imports.')->group(function () {
                Route::get('/', [MedicationImportController::class, 'index'])->name('index')
                    ->middleware('permission:medication-imports.view');
                Route::post('/', [MedicationImportController::class, 'store'])->name('store')
                    ->middleware('permission:medication-imports.create');
                Route::get('{uuid}', [MedicationImportController::class, 'show'])->name('show')
                    ->whereUuid('uuid')
                    ->middleware('permission:medication-imports.view');
                Route::get('{uuid}/progress', [MedicationImportController::class, 'progress'])->name('progress')
                    ->whereUuid('uuid')
                    ->middleware('permission:medication-imports.view');
                Route::get('{uuid}/errors', [MedicationImportController::class, 'errors'])->name('errors')
                    ->whereUuid('uuid')
                    ->middleware('permission:medication-imports.view');
                Route::get('{uuid}/errors/download', [MedicationImportController::class, 'downloadErrors'])->name('errors.download')
                    ->whereUuid('uuid')
                    ->middleware('permission:medication-imports.download-errors');
                Route::put('{uuid}/mapping', [MedicationImportController::class, 'updateMapping'])->name('mapping')
                    ->whereUuid('uuid')
                    ->middleware('permission:medication-imports.create');
                Route::post('{uuid}/dry-run', [MedicationImportController::class, 'dryRun'])->name('dry-run')
                    ->whereUuid('uuid')
                    ->middleware('permission:medication-imports.create');
                Route::post('{uuid}/confirm', [MedicationImportController::class, 'confirm'])->name('confirm')
                    ->whereUuid('uuid')
                    ->middleware('permission:medication-imports.execute');
                Route::post('{uuid}/pause', [MedicationImportController::class, 'pause'])->name('pause')
                    ->whereUuid('uuid')
                    ->middleware('permission:medication-imports.cancel');
                Route::post('{uuid}/resume', [MedicationImportController::class, 'resume'])->name('resume')
                    ->whereUuid('uuid')
                    ->middleware('permission:medication-imports.execute');
                Route::post('{uuid}/cancel', [MedicationImportController::class, 'cancel'])->name('cancel')
                    ->whereUuid('uuid')
                    ->middleware('permission:medication-imports.cancel');
            });
        });

        // Audit trail
        Route::prefix('audit-logs')->name('audit-logs.')->group(function () {
            Route::get('/', [AuditController::class, 'index'])->name('index')
                ->middleware('permission:audit.view');
        });

        // Wards, Rooms & Beds
        Route::prefix('wards')->name('wards.')->group(function () {
            Route::get('/', [WardController::class, 'index'])->name('index')
                ->middleware('permission:rooms.view');
            Route::post('/', [WardController::class, 'store'])->name('store')
                ->middleware('permission:rooms.manage');
        });

        Route::prefix('rooms')->name('rooms.')->group(function () {
            Route::get('/', [RoomController::class, 'index'])->name('index')
                ->middleware('permission:rooms.view');
            Route::post('/', [RoomController::class, 'store'])->name('store')
                ->middleware('permission:rooms.manage');
        });

        Route::prefix('beds')->name('beds.')->group(function () {
            Route::get('/', [BedController::class, 'index'])->name('index')
                ->middleware('permission:rooms.view');
        });

        // Admissions & Bed Assignments
        Route::prefix('admissions')->name('admissions.')->group(function () {
            Route::get('/', [AdmissionController::class, 'index'])->name('index')
                ->middleware('permission:admissions.view');
            Route::post('/', [AdmissionController::class, 'store'])->name('store')
                ->middleware('permission:admissions.create');
            Route::get('{uuid}', [AdmissionController::class, 'show'])->name('show')
                ->whereUuid('uuid')
                ->middleware('permission:admissions.view');
            Route::post('{uuid}/assign-bed', [AdmissionController::class, 'assignBed'])->name('assign-bed')
                ->whereUuid('uuid')
                ->middleware('permission:beds.assign');
            Route::post('{uuid}/transfer', [AdmissionController::class, 'transfer'])->name('transfer')
                ->whereUuid('uuid')
                ->middleware('permission:admissions.transfer');
            Route::post('{uuid}/discharge', [AdmissionController::class, 'discharge'])->name('discharge')
                ->whereUuid('uuid')
                ->middleware('permission:admissions.discharge');

            // Nursing within Admissions
            Route::get('{uuid}/vitals', [NursingController::class, 'indexVitals'])->name('vitals.index')
                ->whereUuid('uuid')
                ->middleware('permission:nursing.vitals.view');
            Route::post('{uuid}/vitals', [NursingController::class, 'storeVitals'])->name('vitals.store')
                ->whereUuid('uuid')
                ->middleware('permission:nursing.vitals.create');
            Route::get('{uuid}/nursing-notes', [NursingController::class, 'indexNotes'])->name('notes.index')
                ->whereUuid('uuid')
                ->middleware('permission:nursing.notes.view');
            Route::post('{uuid}/nursing-notes', [NursingController::class, 'storeNote'])->name('notes.store')
                ->whereUuid('uuid')
                ->middleware('permission:nursing.notes.create');
            Route::get('{uuid}/care-plans', [NursingController::class, 'indexCarePlans'])->name('care-plans.index')
                ->whereUuid('uuid')
                ->middleware('permission:nursing.care-plans.view');
            Route::post('{uuid}/care-plans', [NursingController::class, 'storeCarePlan'])->name('care-plans.store')
                ->whereUuid('uuid')
                ->middleware('permission:nursing.care-plans.manage');
        });

        Route::post('care-plans/{uuid}/complete', [NursingController::class, 'completeCarePlan'])->name('care-plans.complete')
            ->whereUuid('uuid')
            ->middleware('permission:nursing.care-plans.manage');

        // Room & Bed Maintenance
        Route::prefix('maintenance-requests')->name('maintenance-requests.')->group(function () {
            Route::get('/', [MaintenanceController::class, 'index'])->name('index')
                ->middleware('permission:maintenance.view');
            Route::post('/', [MaintenanceController::class, 'store'])->name('store')
                ->middleware('permission:maintenance.manage');
            Route::post('{uuid}/start', [MaintenanceController::class, 'start'])->name('start')
                ->whereUuid('uuid')
                ->middleware('permission:maintenance.manage');
            Route::post('{uuid}/complete', [MaintenanceController::class, 'complete'])->name('complete')
                ->whereUuid('uuid')
                ->middleware('permission:maintenance.manage');
        });

        // EMR: Clinical Encounters
        Route::prefix('encounters')->name('encounters.')->group(function () {
            Route::get('/', [EncounterController::class, 'index'])->name('index')
                ->middleware('permission:encounters.view');
            Route::post('/', [EncounterController::class, 'store'])->name('store')
                ->middleware('permission:encounters.create');
            Route::get('{uuid}', [EncounterController::class, 'show'])->name('show')
                ->whereUuid('uuid')
                ->middleware('permission:encounters.view');
            Route::put('{uuid}', [EncounterController::class, 'update'])->name('update')
                ->whereUuid('uuid')
                ->middleware('permission:encounters.update');
            Route::post('{uuid}/sign', [EncounterController::class, 'sign'])->name('sign')
                ->whereUuid('uuid')
                ->middleware('permission:encounters.sign');
            Route::post('{uuid}/amend', [EncounterController::class, 'amend'])->name('amend')
                ->whereUuid('uuid')
                ->middleware('permission:encounters.amend');
            Route::post('{uuid}/cancel', [EncounterController::class, 'cancel'])->name('cancel')
                ->whereUuid('uuid')
                ->middleware('permission:encounters.cancel');
            Route::post('{uuid}/vitals', [EncounterController::class, 'recordVitals'])->name('vitals.store')
                ->whereUuid('uuid')
                ->middleware('permission:encounter-vitals.create');
            Route::post('{uuid}/diagnoses', [EncounterController::class, 'recordDiagnoses'])->name('diagnoses.store')
                ->whereUuid('uuid')
                ->middleware('permission:encounter-diagnoses.create');
            Route::post('{uuid}/procedures', [EncounterController::class, 'recordProcedures'])->name('procedures.store')
                ->whereUuid('uuid')
                ->middleware('permission:encounter-procedures.create');
        });

        // EMR: Patient Allergies
        Route::prefix('patients/{patientUuid}/allergies')->name('patients.allergies.')->group(function () {
            Route::get('/', [PatientAllergyController::class, 'index'])->name('index')
                ->whereUuid('patientUuid')
                ->middleware('permission:patient-allergies.manage');
            Route::post('/', [PatientAllergyController::class, 'store'])->name('store')
                ->whereUuid('patientUuid')
                ->middleware('permission:patient-allergies.manage');
            Route::put('{allergyId}', [PatientAllergyController::class, 'update'])->name('update')
                ->whereUuid('patientUuid')
                ->whereNumber('allergyId')
                ->middleware('permission:patient-allergies.manage');
        });

        // EMR: Patient Chronic Conditions
        Route::prefix('patients/{patientUuid}/conditions')->name('patients.conditions.')->group(function () {
            Route::get('/', [PatientChronicConditionController::class, 'index'])->name('index')
                ->whereUuid('patientUuid')
                ->middleware('permission:patient-conditions.manage');
            Route::post('/', [PatientChronicConditionController::class, 'store'])->name('store')
                ->whereUuid('patientUuid')
                ->middleware('permission:patient-conditions.manage');
            Route::put('{conditionId}', [PatientChronicConditionController::class, 'update'])->name('update')
                ->whereUuid('patientUuid')
                ->whereNumber('conditionId')
                ->middleware('permission:patient-conditions.manage');
        });

        // EMR: Patient Medical Timeline
        Route::prefix('patients/{patientUuid}/timeline')->name('patients.timeline.')->group(function () {
            Route::get('/', [PatientTimelineController::class, 'show'])->name('show')
                ->whereUuid('patientUuid')
                ->middleware('permission:encounters.view');
        });

        // ─── Procurement & Enterprise Inventory ─────────────────────────────────

        // Suppliers
        Route::prefix('procurement/suppliers')->name('procurement.suppliers.')->group(function () {
            Route::get('/', [SupplierController::class, 'index'])->name('index')
                ->middleware('permission:suppliers.view');
            Route::post('/', [SupplierController::class, 'store'])->name('store')
                ->middleware('permission:suppliers.manage');
            Route::get('{uuid}', [SupplierController::class, 'show'])->name('show')
                ->whereUuid('uuid')
                ->middleware('permission:suppliers.view');
            Route::put('{uuid}', [SupplierController::class, 'update'])->name('update')
                ->whereUuid('uuid')
                ->middleware('permission:suppliers.manage');
        });

        // Warehouses
        Route::prefix('inventory/warehouses')->name('inventory.warehouses.')->group(function () {
            Route::get('/', [WarehouseController::class, 'index'])->name('index')
                ->middleware('permission:warehouses.view');
            Route::post('/', [WarehouseController::class, 'store'])->name('store')
                ->middleware('permission:warehouses.manage');
            Route::get('{uuid}', [WarehouseController::class, 'show'])->name('show')
                ->whereUuid('uuid')
                ->middleware('permission:warehouses.view');
            Route::put('{uuid}', [WarehouseController::class, 'update'])->name('update')
                ->whereUuid('uuid')
                ->middleware('permission:warehouses.manage');
            Route::get('{uuid}/locations', [WarehouseController::class, 'locations'])->name('locations.index')
                ->whereUuid('uuid')
                ->middleware('permission:warehouses.view');
            Route::post('{uuid}/locations', [WarehouseController::class, 'storeLocation'])->name('locations.store')
                ->whereUuid('uuid')
                ->middleware('permission:warehouses.manage');
        });

        // Inventory Items
        Route::prefix('inventory/items')->name('inventory.items.')->group(function () {
            Route::get('/', [InventoryItemController::class, 'index'])->name('index')
                ->middleware('permission:inventory-items.view');
            Route::post('/', [InventoryItemController::class, 'store'])->name('store')
                ->middleware('permission:inventory-items.manage');
            Route::get('{uuid}', [InventoryItemController::class, 'show'])->name('show')
                ->whereUuid('uuid')
                ->middleware('permission:inventory-items.view');
            Route::put('{uuid}', [InventoryItemController::class, 'update'])->name('update')
                ->whereUuid('uuid')
                ->middleware('permission:inventory-items.manage');
            Route::get('{uuid}/availability', [InventoryItemController::class, 'availability'])->name('availability')
                ->whereUuid('uuid')
                ->middleware('permission:inventory-stock.view');
            Route::get('{uuid}/movements', [InventoryItemController::class, 'movements'])->name('movements')
                ->whereUuid('uuid')
                ->middleware('permission:inventory-stock.view');
            Route::get('{uuid}/lots', [InventoryItemController::class, 'lots'])->name('lots')
                ->whereUuid('uuid')
                ->middleware('permission:inventory-stock.view');
        });

        // Purchase Requisitions
        Route::prefix('procurement/requisitions')->name('procurement.requisitions.')->group(function () {
            Route::get('/', [PurchaseRequisitionController::class, 'index'])->name('index')
                ->middleware('permission:purchase-requisitions.view');
            Route::post('/', [PurchaseRequisitionController::class, 'store'])->name('store')
                ->middleware('permission:purchase-requisitions.create');
            Route::get('{uuid}', [PurchaseRequisitionController::class, 'show'])->name('show')
                ->whereUuid('uuid')
                ->middleware('permission:purchase-requisitions.view');
            Route::put('{uuid}', [PurchaseRequisitionController::class, 'update'])->name('update')
                ->whereUuid('uuid')
                ->middleware('permission:purchase-requisitions.create');
            Route::post('{uuid}/submit', [PurchaseRequisitionController::class, 'submit'])->name('submit')
                ->whereUuid('uuid')
                ->middleware('permission:purchase-requisitions.create');
            Route::post('{uuid}/approve', [PurchaseRequisitionController::class, 'approve'])->name('approve')
                ->whereUuid('uuid')
                ->middleware('permission:purchase-requisitions.approve');
            Route::post('{uuid}/reject', [PurchaseRequisitionController::class, 'reject'])->name('reject')
                ->whereUuid('uuid')
                ->middleware('permission:purchase-requisitions.approve');
            Route::post('{uuid}/convert-to-purchase-order', [PurchaseRequisitionController::class, 'convertToPurchaseOrder'])->name('convert-to-po')
                ->whereUuid('uuid')
                ->middleware('permission:purchase-orders.create');
            Route::post('{uuid}/cancel', [PurchaseRequisitionController::class, 'cancel'])->name('cancel')
                ->whereUuid('uuid')
                ->middleware('permission:purchase-requisitions.create');
        });

        // Purchase Orders
        Route::prefix('procurement/purchase-orders')->name('procurement.purchase-orders.')->group(function () {
            Route::get('/', [PurchaseOrderController::class, 'index'])->name('index')
                ->middleware('permission:purchase-orders.view');
            Route::post('/', [PurchaseOrderController::class, 'store'])->name('store')
                ->middleware('permission:purchase-orders.create');
            Route::get('{uuid}', [PurchaseOrderController::class, 'show'])->name('show')
                ->whereUuid('uuid')
                ->middleware('permission:purchase-orders.view');
            Route::put('{uuid}', [PurchaseOrderController::class, 'update'])->name('update')
                ->whereUuid('uuid')
                ->middleware('permission:purchase-orders.create');
            Route::post('{uuid}/approve', [PurchaseOrderController::class, 'approve'])->name('approve')
                ->whereUuid('uuid')
                ->middleware('permission:purchase-orders.approve');
            Route::post('{uuid}/send', [PurchaseOrderController::class, 'send'])->name('send')
                ->whereUuid('uuid')
                ->middleware('permission:purchase-orders.send');
            Route::post('{uuid}/acknowledge', [PurchaseOrderController::class, 'acknowledge'])->name('acknowledge')
                ->whereUuid('uuid')
                ->middleware('permission:purchase-orders.send');
            Route::post('{uuid}/cancel', [PurchaseOrderController::class, 'cancel'])->name('cancel')
                ->whereUuid('uuid')
                ->middleware('permission:purchase-orders.create');
        });

        // Goods Receipts
        Route::prefix('inventory/goods-receipts')->name('inventory.goods-receipts.')->group(function () {
            Route::get('/', [GoodsReceiptController::class, 'index'])->name('index')
                ->middleware('permission:goods-receipts.view');
            Route::post('/', [GoodsReceiptController::class, 'store'])->name('store')
                ->middleware('permission:goods-receipts.create');
            Route::get('{uuid}', [GoodsReceiptController::class, 'show'])->name('show')
                ->whereUuid('uuid')
                ->middleware('permission:goods-receipts.view');
            Route::post('{uuid}/inspect', [GoodsReceiptController::class, 'inspect'])->name('inspect')
                ->whereUuid('uuid')
                ->middleware('permission:goods-receipts.inspect');
            Route::post('{uuid}/post', [GoodsReceiptController::class, 'post'])->name('post')
                ->whereUuid('uuid')
                ->middleware('permission:goods-receipts.post');
        });

        // Stock Transfers
        Route::prefix('inventory/transfers')->name('inventory.transfers.')->group(function () {
            Route::get('/', [StockTransferController::class, 'index'])->name('index')
                ->middleware('permission:stock-transfers.view');
            Route::post('/', [StockTransferController::class, 'store'])->name('store')
                ->middleware('permission:stock-transfers.create');
            Route::get('{uuid}', [StockTransferController::class, 'show'])->name('show')
                ->whereUuid('uuid')
                ->middleware('permission:stock-transfers.view');
            Route::post('{uuid}/approve', [StockTransferController::class, 'approve'])->name('approve')
                ->whereUuid('uuid')
                ->middleware('permission:stock-transfers.approve');
            Route::post('{uuid}/ship', [StockTransferController::class, 'ship'])->name('ship')
                ->whereUuid('uuid')
                ->middleware('permission:stock-transfers.ship');
            Route::post('{uuid}/receive', [StockTransferController::class, 'receive'])->name('receive')
                ->whereUuid('uuid')
                ->middleware('permission:stock-transfers.receive');
            Route::post('{uuid}/cancel', [StockTransferController::class, 'cancel'])->name('cancel')
                ->whereUuid('uuid')
                ->middleware('permission:stock-transfers.create');
        });

        // Supplier Returns
        Route::prefix('procurement/supplier-returns')->name('procurement.supplier-returns.')->group(function () {
            Route::get('/', [SupplierReturnController::class, 'index'])->name('index')
                ->middleware('permission:supplier-returns.view');
            Route::post('/', [SupplierReturnController::class, 'store'])->name('store')
                ->middleware('permission:supplier-returns.manage');
            Route::get('{uuid}', [SupplierReturnController::class, 'show'])->name('show')
                ->whereUuid('uuid')
                ->middleware('permission:supplier-returns.view');
            Route::post('{uuid}/approve', [SupplierReturnController::class, 'approve'])->name('approve')
                ->whereUuid('uuid')
                ->middleware('permission:supplier-returns.manage');
            Route::post('{uuid}/ship', [SupplierReturnController::class, 'ship'])->name('ship')
                ->whereUuid('uuid')
                ->middleware('permission:supplier-returns.manage');
            Route::post('{uuid}/credit', [SupplierReturnController::class, 'credit'])->name('credit')
                ->whereUuid('uuid')
                ->middleware('permission:supplier-returns.manage');
            Route::post('{uuid}/close', [SupplierReturnController::class, 'close'])->name('close')
                ->whereUuid('uuid')
                ->middleware('permission:supplier-returns.manage');
        });

        // Stock Counts
        Route::prefix('inventory/stock-counts')->name('inventory.stock-counts.')->group(function () {
            Route::get('/', [StockCountController::class, 'index'])->name('index')
                ->middleware('permission:stock-counts.view');
            Route::post('/', [StockCountController::class, 'store'])->name('store')
                ->middleware('permission:stock-counts.create');
            Route::get('{uuid}', [StockCountController::class, 'show'])->name('show')
                ->whereUuid('uuid')
                ->middleware('permission:stock-counts.view');
            Route::post('{uuid}/submit', [StockCountController::class, 'submit'])->name('submit')
                ->whereUuid('uuid')
                ->middleware('permission:stock-counts.create');
            Route::post('{uuid}/approve', [StockCountController::class, 'approve'])->name('approve')
                ->whereUuid('uuid')
                ->middleware('permission:stock-counts.approve');
            Route::post('{uuid}/post', [StockCountController::class, 'post'])->name('post')
                ->whereUuid('uuid')
                ->middleware('permission:stock-counts.post');
        });

        // Reorder Rules & Suggestions
        Route::prefix('inventory/reorder-rules')->name('inventory.reorder-rules.')->group(function () {
            Route::get('/', [ReorderController::class, 'indexRules'])->name('index')
                ->middleware('permission:reorder-rules.view');
            Route::post('/', [ReorderController::class, 'storeRule'])->name('store')
                ->middleware('permission:reorder-rules.manage');
        });
        Route::get('inventory/reorder-suggestions', [ReorderController::class, 'suggestions'])->name('inventory.reorder-suggestions')
            ->middleware('permission:reorder-rules.view');

        // Supplier Invoices
        Route::prefix('procurement/supplier-invoices')->name('procurement.supplier-invoices.')->group(function () {
            Route::get('/', [SupplierInvoiceController::class, 'index'])->name('index')
                ->middleware('permission:supplier-invoices.view');
            Route::post('/', [SupplierInvoiceController::class, 'store'])->name('store')
                ->middleware('permission:supplier-invoices.create');
            Route::get('{uuid}', [SupplierInvoiceController::class, 'show'])->name('show')
                ->whereUuid('uuid')
                ->middleware('permission:supplier-invoices.view');
            Route::post('{uuid}/match', [SupplierInvoiceController::class, 'match'])->name('match')
                ->whereUuid('uuid')
                ->middleware('permission:supplier-invoices.approve');
            Route::post('{uuid}/approve', [SupplierInvoiceController::class, 'approve'])->name('approve')
                ->whereUuid('uuid')
                ->middleware('permission:supplier-invoices.approve');
        });

        // Dashboards
        Route::get('procurement/dashboard', [ProcurementDashboardController::class, 'show'])->name('procurement.dashboard')
            ->middleware('permission:purchase-orders.view');
        Route::get('inventory/dashboard', [InventoryDashboardController::class, 'show'])->name('inventory.dashboard')
            ->middleware('permission:inventory-stock.view');

        // ─── Telemedicine ────────────────────────────────────────────────────────
        Route::prefix('telemedicine/consultations')->name('telemedicine.consultations.')->group(function () {
            Route::get('/', [TelemedicineController::class, 'waitingRoom'])->name('index')
                ->middleware('permission:telemedicine.view');
            Route::post('by-appointment/{appointmentUuid}/start', [TelemedicineController::class, 'start'])->name('start')
                ->whereUuid('appointmentUuid')
                ->middleware('permission:telemedicine.manage');
            Route::post('{uuid}/end', [TelemedicineController::class, 'end'])->name('end')
                ->whereUuid('uuid')
                ->middleware('permission:telemedicine.manage');
            Route::get('{uuid}/messages', [TelemedicineController::class, 'indexMessages'])->name('messages.index')
                ->whereUuid('uuid')
                ->middleware('permission:telemedicine.view');
            Route::post('{uuid}/messages', [TelemedicineController::class, 'storeMessage'])->name('messages.store')
                ->whereUuid('uuid')
                ->middleware('permission:telemedicine.manage');
            Route::get('{uuid}/signals', [TelemedicineController::class, 'indexSignals'])->name('signals.index')
                ->whereUuid('uuid')
                ->middleware('permission:telemedicine.view');
            Route::post('{uuid}/signals', [TelemedicineController::class, 'storeSignal'])->name('signals.store')
                ->whereUuid('uuid')
                ->middleware('permission:telemedicine.manage');
            Route::get('{uuid}/notes', [TelemedicineController::class, 'showNotes'])->name('notes.show')
                ->whereUuid('uuid')
                ->middleware('permission:telemedicine.view');
            Route::put('{uuid}/notes', [TelemedicineController::class, 'storeNotes'])->name('notes.update')
                ->whereUuid('uuid')
                ->middleware('permission:telemedicine.manage');
        });
    });
});
