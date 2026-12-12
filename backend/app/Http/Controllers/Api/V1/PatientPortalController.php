<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Responses\ApiResponse;
use App\Models\Patient;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class PatientPortalController extends Controller
{
    public function dashboard(Request $request): JsonResponse
    {
        $patient = Patient::query()
            ->where('user_id', $request->user()->id)
            ->with([
                'appointments' => fn ($query) => $query->with('doctor:id,uuid,name,name_ar,specialty')
                    ->orderByDesc('appointment_date')->limit(20),
                'prescriptions' => fn ($query) => $query->with(['doctor:id,uuid,name,name_ar', 'items.medication:id,uuid,generic_name,brand_name'])
                    ->latest('prescribed_at')->limit(20),
                'labOrders' => fn ($query) => $query->with('items.labTest:id,uuid,name,name_ar')
                    ->latest('ordered_at')->limit(20),
                'invoices' => fn ($query) => $query->latest('created_at')->limit(20),
            ])
            ->first();

        if (! $patient instanceof Patient) {
            return ApiResponse::error(
                'PATIENT_PROFILE_NOT_FOUND',
                'No patient profile is linked to this account.',
                Response::HTTP_NOT_FOUND,
            );
        }

        return ApiResponse::success([
            'patient' => [
                'uuid' => $patient->uuid,
                'medical_record_number' => $patient->medical_record_number,
                'name' => $patient->name,
                'name_ar' => $patient->name_ar,
                'date_of_birth' => $patient->date_of_birth?->toDateString(),
                'gender' => $patient->gender->value,
                'phone' => $patient->phone,
                'email' => $patient->email,
                'blood_type' => $patient->blood_type,
            ],
            'appointments' => $patient->appointments->map(fn ($appointment): array => [
                'uuid' => $appointment->uuid,
                'number' => $appointment->appointment_number,
                'date' => $appointment->appointment_date->toDateString(),
                'start_at' => $appointment->start_at,
                'status' => $appointment->status->value,
                'type' => $appointment->type->value,
                'doctor' => $appointment->doctor?->name,
                'specialty' => $appointment->doctor?->specialty,
            ])->values(),
            'prescriptions' => $patient->prescriptions->map(fn ($prescription): array => [
                'uuid' => $prescription->uuid,
                'number' => $prescription->prescription_number,
                'status' => $prescription->status->value,
                'prescribed_at' => $prescription->prescribed_at?->toIso8601String(),
                'doctor' => $prescription->doctor?->name,
                'medications' => $prescription->items->map(fn ($item): array => [
                    'name' => $item->medication?->generic_name ?? $item->medication?->brand_name,
                    'quantity' => $item->quantity,
                ])->values(),
            ])->values(),
            'lab_orders' => $patient->labOrders->map(fn ($order): array => [
                'uuid' => $order->uuid,
                'number' => $order->order_number,
                'status' => $order->status->value,
                'ordered_at' => $order->ordered_at?->toIso8601String(),
                'tests' => $order->items->map(fn ($item): ?string => $item->labTest?->name)->filter()->values(),
            ])->values(),
            'invoices' => $patient->invoices->map(fn ($invoice): array => [
                'uuid' => $invoice->uuid,
                'number' => $invoice->invoice_number,
                'status' => $invoice->status->value,
                'total_amount' => $invoice->total_amount,
                'paid_amount' => $invoice->paid_amount,
                'balance_amount' => $invoice->balance_amount,
                'currency' => $invoice->currency,
                'due_date' => $invoice->due_date?->toDateString(),
            ])->values(),
        ]);
    }
}
