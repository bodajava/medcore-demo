<?php

declare(strict_types=1);

namespace App\Providers;

use App\Contracts\Insurance\InsuranceGatewayContract;
use App\Events\Accounting\AccountingPeriodClosed;
use App\Events\Accounting\AccountingPeriodLocked;
use App\Events\Accounting\JournalPosted;
use App\Events\Accounting\JournalReversed;
use App\Events\Billing\InvoiceCancelled;
use App\Events\Billing\InvoiceIssued;
use App\Events\Billing\PaymentCompleted;
use App\Events\Billing\PaymentRefunded;
use App\Events\EMR\EncounterAmended;
use App\Events\EMR\EncounterCancelled;
use App\Events\EMR\EncounterCreated;
use App\Events\EMR\EncounterSigned;
use App\Events\EMR\PatientAllergyChanged;
use App\Events\EMR\PatientConditionChanged;
use App\Events\Laboratory\LabResultAmended;
use App\Events\Laboratory\LabResultVerified;
use App\Events\Pharmacy\MedicationDispensed;
use App\Events\Pharmacy\StockAdjusted;
use App\Events\UserLoggedIn;
use App\Listeners\Accounting\AccountingAuditListener;
use App\Listeners\Accounting\PostInvoiceIssuedJournalEntryListener;
use App\Listeners\Accounting\PostPaymentJournalEntryListener;
use App\Listeners\Billing\BillingAuditListener;
use App\Listeners\EMR\EmrAuditListener;
use App\Listeners\Laboratory\LaboratoryAuditListener;
use App\Listeners\Pharmacy\PharmacyAuditListener;
use App\Listeners\UpdateLastLoginListener;
use App\Services\Insurance\ManualInsuranceGateway;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(
            InsuranceGatewayContract::class,
            ManualInsuranceGateway::class,
        );
    }

    public function boot(): void
    {
        Event::listen(
            UserLoggedIn::class,
            UpdateLastLoginListener::class,
        );

        Event::listen(
            InvoiceIssued::class,
            PostInvoiceIssuedJournalEntryListener::class,
        );

        Event::listen(
            PaymentCompleted::class,
            PostPaymentJournalEntryListener::class,
        );

        Event::listen(
            InvoiceIssued::class,
            BillingAuditListener::class.'@onInvoiceIssued',
        );

        Event::listen(
            InvoiceCancelled::class,
            BillingAuditListener::class.'@onInvoiceCancelled',
        );

        Event::listen(
            PaymentCompleted::class,
            BillingAuditListener::class.'@onPaymentCompleted',
        );

        Event::listen(
            PaymentRefunded::class,
            BillingAuditListener::class.'@onPaymentRefunded',
        );

        Event::listen(
            JournalPosted::class,
            AccountingAuditListener::class.'@onJournalPosted',
        );

        Event::listen(
            JournalReversed::class,
            AccountingAuditListener::class.'@onJournalReversed',
        );

        Event::listen(
            AccountingPeriodClosed::class,
            AccountingAuditListener::class.'@onPeriodClosed',
        );

        Event::listen(
            AccountingPeriodLocked::class,
            AccountingAuditListener::class.'@onPeriodLocked',
        );

        Event::listen(
            LabResultVerified::class,
            LaboratoryAuditListener::class.'@onResultVerified',
        );

        Event::listen(
            LabResultAmended::class,
            LaboratoryAuditListener::class.'@onResultAmended',
        );

        Event::listen(
            MedicationDispensed::class,
            PharmacyAuditListener::class.'@onMedicationDispensed',
        );

        Event::listen(
            StockAdjusted::class,
            PharmacyAuditListener::class.'@onStockAdjusted',
        );

        Event::listen(
            EncounterCreated::class,
            EmrAuditListener::class.'@onEncounterCreated',
        );

        Event::listen(
            EncounterSigned::class,
            EmrAuditListener::class.'@onEncounterSigned',
        );

        Event::listen(
            EncounterAmended::class,
            EmrAuditListener::class.'@onEncounterAmended',
        );

        Event::listen(
            EncounterCancelled::class,
            EmrAuditListener::class.'@onEncounterCancelled',
        );

        Event::listen(
            PatientAllergyChanged::class,
            EmrAuditListener::class.'@onAllergyChanged',
        );

        Event::listen(
            PatientConditionChanged::class,
            EmrAuditListener::class.'@onConditionChanged',
        );
    }
}
