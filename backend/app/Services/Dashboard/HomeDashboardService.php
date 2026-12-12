<?php

declare(strict_types=1);

namespace App\Services\Dashboard;

use App\Enums\InsuranceClaimStatus;
use App\Models\Admission;
use App\Models\Appointment;
use App\Models\Bed;
use App\Models\CompanyMembership;
use App\Models\Doctor;
use App\Models\Invoice;
use App\Models\InsuranceClaim;
use App\Models\InventoryBalance;
use App\Models\InventoryItem;
use App\Models\InventoryLot;
use App\Models\LabOrder;
use App\Models\LabResult;
use App\Models\Patient;
use App\Models\Payment;
use App\Models\Prescription;
use App\Models\RoomMaintenanceRequest;
use App\Models\SupplierInvoice;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Tenant-scoped aggregates powering the main home dashboard.
 *
 * All queries are scoped to the active company. The payload is intentionally
 * flat and API-friendly so the frontend can render widgets without extra
 * round-trips.
 */
final class HomeDashboardService
{
    private const CANCELLED_APPOINTMENT_STATUSES = ['cancelled', 'no-show'];

    private const FINAL_CLAIM_STATUSES = [
        InsuranceClaimStatus::Paid->value,
        InsuranceClaimStatus::Closed->value,
        InsuranceClaimStatus::Cancelled->value,
        InsuranceClaimStatus::Denied->value,
        InsuranceClaimStatus::Rejected->value,
    ];

    private const VOIDED_INVOICE_STATUSES = ['draft', 'cancelled', 'void'];

    public function forCompany(int $companyId): array
    {
        $today = Carbon::today();

        return [
            'kpis' => $this->kpis($companyId, $today),
            'kpi_trends' => $this->kpiTrends($companyId, $today),
            'appointments' => $this->appointments($companyId, $today),
            'critical_patients' => $this->criticalPatients($companyId),
            'staff_on_duty' => $this->staffOnDuty($companyId, $today),
            'weekly_revenue_expenses' => $this->weeklyRevenueExpenses($companyId, $today),
            'monthly_revenue' => $this->monthlyRevenue($companyId),
            'department_distribution' => $this->departmentDistribution($companyId, $today),
            'bed_grid' => $this->bedGrid($companyId),
            'alerts' => $this->alerts($companyId),
            'live_activities' => $this->liveActivities($companyId, $today),
            'weekly_visits' => $this->weeklyVisits($companyId, $today),
            'demographics' => $this->demographics($companyId),
            'patient_flow' => $this->patientFlow($companyId, $today),
            'pending_tasks' => $this->pendingTasks($companyId, $today),
            'quick_stats' => $this->quickStats($companyId),
        ];
    }

    // ------------------------------------------------------------------ KPIs

    private function kpis(int $companyId, Carbon $today): array
    {
        $bedsTotal = Bed::query()->where('company_id', $companyId)->count();
        $bedsOccupied = Bed::query()->where('company_id', $companyId)->where('status', 'occupied')->count();

        $todayAppointments = $this->todayAppointmentsQuery($companyId, $today);

        $todayRevenue = (float) Payment::query()
            ->where('company_id', $companyId)
            ->where('status', 'completed')
            ->whereDate('paid_at', $today)
            ->sum('amount');

        $lastMonthRevenue = (float) Payment::query()
            ->where('company_id', $companyId)
            ->where('status', 'completed')
            ->whereBetween('paid_at', [$today->copy()->subMonth()->startOfMonth(), $today->copy()->subMonth()->endOfMonth()])
            ->sum('amount');

        $thisMonthRevenue = (float) Payment::query()
            ->where('company_id', $companyId)
            ->where('status', 'completed')
            ->whereBetween('paid_at', [$today->copy()->startOfMonth(), $today->copy()->endOfMonth()])
            ->sum('amount');

        $outstandingBills = (float) Invoice::query()
            ->where('company_id', $companyId)
            ->where('balance_amount', '>', 0)
            ->whereNotIn('status', self::VOIDED_INVOICE_STATUSES)
            ->sum('balance_amount');

        $avgWaitMinutes = $this->averageWaitMinutes($todayAppointments->get(['checked_in_at', 'completed_at']));

        $outstandingClaims = InsuranceClaim::query()
            ->where('company_id', $companyId)
            ->whereNotIn('status', self::FINAL_CLAIM_STATUSES)
            ->count();

        $labTestsToday = LabOrder::query()
            ->where('company_id', $companyId)
            ->whereDate('ordered_at', $today)
            ->count();

        $monthlyGrowth = $lastMonthRevenue > 0
            ? round((($thisMonthRevenue - $lastMonthRevenue) / $lastMonthRevenue) * 100, 1)
            : 0.0;

        return [
            'today_patients' => $todayAppointments->clone()->distinct()->count('patient_id'),
            'today_appointments' => $todayAppointments->clone()->count(),
            'today_revenue' => round($todayRevenue, 2),
            'outstanding_bills' => round($outstandingBills, 2),
            'bed_occupancy' => $bedsTotal > 0 ? (int) round(($bedsOccupied / $bedsTotal) * 100) : 0,
            'avg_wait_time' => $avgWaitMinutes,
            'insurance_claims' => $outstandingClaims,
            'lab_tests_today' => $labTestsToday,
            'monthly_growth' => $monthlyGrowth,
        ];
    }

    private function kpiTrends(int $companyId, Carbon $today): array
    {
        $days = $this->lastNDays($today, 7);
        $dayKeys = array_map(static fn (Carbon $day) => $day->format('Y-m-d'), $days);

        $appointmentsByDay = Appointment::query()
            ->where('company_id', $companyId)
            ->whereIn('appointment_date', $dayKeys)
            ->whereNotIn('status', self::CANCELLED_APPOINTMENT_STATUSES)
            ->get(['appointment_date', 'patient_id', 'checked_in_at', 'completed_at', 'type']);

        $appointmentsPerDay = $appointmentsByDay->groupBy(static fn (Appointment $a) => (string) $a->appointment_date);
        $patientsPerDay = [];
        foreach ($appointmentsPerDay as $day => $list) {
            $patientsPerDay[$day] = $list->pluck('patient_id')->unique()->count();
        }

        $waitPerDay = [];
        foreach ($appointmentsByDay->groupBy(static fn (Appointment $a) => (string) $a->appointment_date) as $day => $list) {
            $minutes = $list->filter(static fn (Appointment $a) => $a->checked_in_at !== null && $a->completed_at !== null)
                ->map(static fn (Appointment $a) => (float) $a->checked_in_at->diffInMinutes($a->completed_at));
            $waitPerDay[$day] = $minutes->isNotEmpty() ? (int) round($minutes->average()) : 0;
        }

        $revenueByDay = Payment::query()
            ->where('company_id', $companyId)
            ->where('status', 'completed')
            ->whereDate('paid_at', '>=', $days[0])
            ->selectRaw('DATE(paid_at) as d, SUM(amount) as total')
            ->groupBy('d')
            ->pluck('total', 'd')
            ->map(static fn ($v) => (float) $v)
            ->all();

        $billedByDay = Invoice::query()
            ->where('company_id', $companyId)
            ->whereDate('issue_date', '>=', $days[0])
            ->whereNotIn('status', self::VOIDED_INVOICE_STATUSES)
            ->selectRaw('DATE(issue_date) as d, SUM(total_amount) as total')
            ->groupBy('d')
            ->pluck('total', 'd')
            ->map(static fn ($v) => (float) $v)
            ->all();

        $labByDay = LabOrder::query()
            ->where('company_id', $companyId)
            ->whereDate('ordered_at', '>=', $days[0])
            ->selectRaw('DATE(ordered_at) as d, COUNT(*) as total')
            ->groupBy('d')
            ->pluck('total', 'd')
            ->all();

        $claimsByDay = InsuranceClaim::query()
            ->where('company_id', $companyId)
            ->whereDate('created_at', '>=', $days[0])
            ->selectRaw('DATE(created_at) as d, COUNT(*) as total')
            ->groupBy('d')
            ->pluck('total', 'd')
            ->all();

        $bedsTotal = max(Bed::query()->where('company_id', $companyId)->count(), 1);

        $trends = [
            'today_patients' => [],
            'today_appointments' => [],
            'today_revenue' => [],
            'outstanding_bills' => [],
            'bed_occupancy' => [],
            'lab_tests' => [],
            'insurance_claims' => [],
            'avg_wait_time' => [],
        ];

        foreach ($days as $day) {
            $key = $day->format('Y-m-d');

            $activeAdmissions = Admission::query()
                ->where('company_id', $companyId)
                ->where('admitted_at', '<=', $day->copy()->endOfDay())
                ->where(function ($q) use ($day) {
                    $q->whereNull('discharged_at')
                        ->orWhere('discharged_at', '>', $day->copy()->endOfDay());
                })
                ->count();

            $trends['today_patients'][] = $patientsPerDay[$key] ?? 0;
            $trends['today_appointments'][] = $appointmentsPerDay->has($key) ? $appointmentsPerDay[$key]->count() : 0;
            $trends['today_revenue'][] = round($revenueByDay[$key] ?? 0.0, 2);
            $trends['outstanding_bills'][] = round($billedByDay[$key] ?? 0.0, 2);
            $trends['bed_occupancy'][] = (int) round(($activeAdmissions / $bedsTotal) * 100);
            $trends['lab_tests'][] = (int) ($labByDay[$key] ?? 0);
            $trends['insurance_claims'][] = (int) ($claimsByDay[$key] ?? 0);
            $trends['avg_wait_time'][] = $waitPerDay[$key] ?? 0;
        }

        return $trends;
    }

    // ------------------------------------------------------ Widget collections

    private function appointments(int $companyId, Carbon $today): array
    {
        return $this->todayAppointmentsQuery($companyId, $today)
            ->with(['patient:id,uuid,name,name_ar', 'doctor:id,name,specialty'])
            ->orderBy('start_at')
            ->limit(10)
            ->get()
            ->map(function (Appointment $appointment) {
                $startAt = $this->asTime($appointment->start_at);
                $endAt = $this->asTime($appointment->end_at);

                $duration = 0;
                if ($startAt !== null && $endAt !== null) {
                    $duration = max((int) $startAt->diffInMinutes($endAt), 0);
                }

                return [
                    'uuid' => $appointment->uuid,
                    'patient_uuid' => $appointment->patient?->uuid,
                    'patient_name' => $appointment->patient?->name ?? '',
                    'patient_name_ar' => $appointment->patient?->name_ar,
                    'doctor_name' => $appointment->doctor?->name ?? '',
                    'doctor_specialty' => $appointment->doctor?->specialty ?? '',
                    'start_at' => $startAt?->format('H:i') ?? '',
                    'duration_minutes' => $duration,
                    'status' => $appointment->status,
                    'type' => $appointment->type,
                ];
            })
            ->all();
    }

    private function criticalPatients(int $companyId): array
    {
        return Admission::query()
            ->where('company_id', $companyId)
            ->where('status', 'admitted')
            ->whereIn('priority', ['urgent', 'emergency'])
            ->whereHas('patient')
            ->with('patient:id,uuid,name,name_ar')
            ->with('activeBedAssignment.bed:id,code')
            ->orderByDesc('admitted_at')
            ->limit(5)
            ->get()
            ->map(function (Admission $admission) {
                return [
                    'uuid' => $admission->patient?->uuid,
                    'name' => $admission->patient?->name ?? '',
                    'name_ar' => $admission->patient?->name_ar,
                    'room_label' => $admission->activeBedAssignment?->bed?->code ?? '',
                ];
            })
            ->filter(fn (array $p) => $p['uuid'] !== null)
            ->values()
            ->all();
    }

    private function staffOnDuty(int $companyId, Carbon $today): array
    {
        $inProgressDoctorIds = Appointment::query()
            ->where('company_id', $companyId)
            ->where('appointment_date', $today)
            ->whereIn('status', ['in-progress', 'waiting'])
            ->pluck('doctor_id')
            ->unique()
            ->all();

        $admittedDoctorIds = Admission::query()
            ->where('company_id', $companyId)
            ->where('status', 'admitted')
            ->whereNotNull('attending_doctor_id')
            ->pluck('attending_doctor_id')
            ->unique()
            ->all();

        $doctors = Doctor::query()
            ->where('company_id', $companyId)
            ->orderBy('name')
            ->get(['id', 'uuid', 'name', 'name_ar', 'specialty', 'status']);

        $counts = ['available' => 0, 'busy' => 0, 'offline' => 0];
        $list = [];

        foreach ($doctors as $doctor) {
            $status = $doctor->status;
            $isBusy = in_array($doctor->id, $inProgressDoctorIds, true) || in_array($doctor->id, $admittedDoctorIds, true);
            $mapped = $status === 'available' ? 'available' : ($status === 'busy' || $isBusy ? 'busy' : 'offline');
            $counts[$mapped]++;

            $list[] = [
                'uuid' => $doctor->uuid,
                'name' => $doctor->name,
                'name_ar' => $doctor->name_ar,
                'specialty' => $doctor->specialty,
                'status' => $mapped,
            ];
        }

        return [
            'list' => array_slice($list, 0, 10),
            'counts' => $counts,
        ];
    }

    private function weeklyRevenueExpenses(int $companyId, Carbon $today): array
    {
        $days = $this->lastNDays($today, 7);

        $revenueByDay = Payment::query()
            ->where('company_id', $companyId)
            ->where('status', 'completed')
            ->whereDate('paid_at', '>=', $days[0])
            ->selectRaw('DATE(paid_at) as d, SUM(amount) as total')
            ->groupBy('d')
            ->pluck('total', 'd')
            ->all();

        $expensesByDay = SupplierInvoice::query()
            ->where('company_id', $companyId)
            ->whereNotIn('status', ['draft', 'cancelled'])
            ->whereDate('invoice_date', '>=', $days[0])
            ->selectRaw('DATE(invoice_date) as d, SUM(total_amount) as total')
            ->groupBy('d')
            ->pluck('total', 'd')
            ->all();

        $result = [];
        foreach ($days as $day) {
            $key = $day->format('Y-m-d');
            $result[] = [
                'day_key' => strtolower($day->format('D')),
                'revenue' => round((float) ($revenueByDay[$key] ?? 0.0), 2),
                'expenses' => round((float) ($expensesByDay[$key] ?? 0.0), 2),
            ];
        }

        return $result;
    }

    private function monthlyRevenue(int $companyId): array
    {
        $months = [];
        for ($i = 11; $i >= 0; $i--) {
            $months[] = Carbon::today()->startOfMonth()->subMonthsNoOverflow($i)->format('Y-m');
        }

        $revenueByMonth = Payment::query()
            ->where('company_id', $companyId)
            ->where('status', 'completed')
            ->where('paid_at', '>=', $months[0].'-01')
            ->selectRaw("substr(paid_at, 1, 7) as m, SUM(amount) as total")
            ->groupBy('m')
            ->pluck('total', 'm')
            ->all();

        $expensesByMonth = SupplierInvoice::query()
            ->where('company_id', $companyId)
            ->whereNotIn('status', ['draft', 'cancelled'])
            ->where('invoice_date', '>=', $months[0].'-01')
            ->selectRaw("substr(invoice_date, 1, 7) as m, SUM(total_amount) as total")
            ->groupBy('m')
            ->pluck('total', 'm')
            ->all();

        $result = [];
        foreach ($months as $month) {
            $result[] = [
                'month' => $month,
                'revenue' => round((float) ($revenueByMonth[$month] ?? 0.0), 2),
                'expenses' => round((float) ($expensesByMonth[$month] ?? 0.0), 2),
            ];
        }

        return $result;
    }

    private function departmentDistribution(int $companyId, Carbon $today): array
    {
        $rows = Appointment::query()
            ->where('appointments.company_id', $companyId)
            ->where('appointments.appointment_date', $today)
            ->whereNotIn('appointments.status', self::CANCELLED_APPOINTMENT_STATUSES)
            ->join('doctors', 'doctors.id', '=', 'appointments.doctor_id')
            ->whereNull('doctors.deleted_at')
            ->selectRaw('COALESCE(NULLIF(doctors.department, \'\'), doctors.specialty) as department, COUNT(*) as total')
            ->groupBy('department')
            ->orderByDesc('total')
            ->limit(7)
            ->get();

        return $rows
            ->map(fn ($row) => ['department' => (string) $row->department, 'value' => (int) $row->total])
            ->all();
    }

    private function bedGrid(int $companyId): array
    {
        return Bed::query()
            ->where('beds.company_id', $companyId)
            ->leftJoin('rooms', 'rooms.id', '=', 'beds.room_id')
            ->leftJoin('admissions', 'admissions.id', '=', 'beds.current_admission_id')
            ->leftJoin('patients', 'patients.id', '=', 'admissions.patient_id')
            ->whereNull('rooms.deleted_at')
            ->select([
                'beds.uuid',
                'beds.code',
                'rooms.code as room_code',
                'beds.status',
                'patients.name as patient_name',
            ])
            ->orderBy('rooms.code')
            ->orderBy('beds.code')
            ->limit(20)
            ->get()
            ->map(fn (Bed $bed) => [
                'uuid' => $bed->uuid,
                'room_label' => (string) $bed->room_code,
                'status' => $bed->status,
                'patient_name' => $bed->patient_name,
            ])
            ->all();
    }

    private function alerts(int $companyId): array
    {
        $alerts = [];

        $outOfStock = DB::table('inventory_items')
            ->leftJoin('inventory_balances', function ($join) use ($companyId) {
                $join->on('inventory_balances.inventory_item_id', '=', 'inventory_items.id')
                    ->where('inventory_balances.company_id', '=', $companyId);
            })
            ->where('inventory_items.company_id', $companyId)
            ->whereNull('inventory_items.deleted_at')
            ->select('inventory_items.id', 'inventory_items.name', 'inventory_items.updated_at', DB::raw('COALESCE(SUM(inventory_balances.available), 0) as available'))
            ->groupBy('inventory_items.id', 'inventory_items.name', 'inventory_items.updated_at')
            ->having('available', '=', 0)
            ->limit(3)
            ->get();

        foreach ($outOfStock as $row) {
            $alerts[] = [
                'kind' => 'out_of_stock',
                'severity' => 'critical',
                'item' => $row->name,
                'units' => 0,
                'months' => null,
                'date' => null,
                'created_at' => (string) ($row->updated_at ?? now()->toDateTimeString()),
            ];
        }

        $criticalResults = DB::table('lab_results')
            ->join('lab_order_items', 'lab_order_items.id', '=', 'lab_results.lab_order_item_id')
            ->join('lab_orders', 'lab_orders.id', '=', 'lab_order_items.lab_order_id')
            ->join('patients', 'patients.id', '=', 'lab_orders.patient_id')
            ->where('lab_orders.company_id', $companyId)
            ->whereNotNull('lab_results.flag')
            ->whereIn('lab_results.flag', ['H', 'L', 'HH', 'LL', 'critical', 'abnormal', 'high', 'low'])
            ->whereNull('lab_orders.deleted_at')
            ->select('patients.name', 'lab_results.parameter', 'lab_results.created_at')
            ->orderByDesc('lab_results.created_at')
            ->limit(3)
            ->get();

        foreach ($criticalResults as $row) {
            $alerts[] = [
                'kind' => 'critical_result',
                'severity' => 'critical',
                'item' => $row->name,
                'name' => $row->name,
                'test' => $row->parameter,
                'units' => null,
                'months' => null,
                'date' => null,
                'created_at' => (string) $row->created_at,
            ];
        }

        $belowMin = DB::table('inventory_items')
            ->leftJoin('inventory_balances', function ($join) use ($companyId) {
                $join->on('inventory_balances.inventory_item_id', '=', 'inventory_items.id')
                    ->where('inventory_balances.company_id', '=', $companyId);
            })
            ->where('inventory_items.company_id', $companyId)
            ->whereNull('inventory_items.deleted_at')
            ->whereNotNull('inventory_items.reorder_point')
            ->select('inventory_items.name', 'inventory_items.reorder_point', 'inventory_items.updated_at', DB::raw('COALESCE(SUM(inventory_balances.available), 0) as available'))
            ->groupBy('inventory_items.name', 'inventory_items.reorder_point', 'inventory_items.updated_at')
            ->havingRaw('COALESCE(SUM(inventory_balances.available), 0) < inventory_items.reorder_point')
            ->havingRaw('COALESCE(SUM(inventory_balances.available), 0) > 0')
            ->limit(3)
            ->get();

        foreach ($belowMin as $row) {
            $alerts[] = [
                'kind' => 'below_min',
                'severity' => 'warning',
                'item' => $row->name,
                'units' => (int) floor((float) $row->available),
                'months' => null,
                'date' => null,
                'created_at' => (string) ($row->updated_at ?? now()->toDateTimeString()),
            ];
        }

        $expiring = InventoryLot::query()
            ->where('inventory_lots.company_id', $companyId)
            ->whereBetween('expires_at', [today(), today()->addDays(90)])
            ->where('available_quantity', '>', 0)
            ->join('inventory_items', 'inventory_items.id', '=', 'inventory_lots.inventory_item_id')
            ->select('inventory_items.name', 'inventory_lots.expires_at')
            ->orderBy('expires_at')
            ->limit(3)
            ->get();

        foreach ($expiring as $row) {
            $expiresAt = $row->expires_at instanceof Carbon ? $row->expires_at : Carbon::parse($row->expires_at);
            $alerts[] = [
                'kind' => 'expiring',
                'severity' => 'warning',
                'item' => $row->name,
                'units' => null,
                'months' => max((int) round($expiresAt->diffInDays(Carbon::today()) / 30), 0),
                'date' => $expiresAt->format('M Y'),
                'created_at' => $expiresAt->toDateTimeString(),
            ];
        }

        return array_slice($alerts, 0, 6);
    }

    private function liveActivities(int $companyId, Carbon $today): array
    {
        $activities = [];

        $checkins = Appointment::query()
            ->where('company_id', $companyId)
            ->whereDate('checked_in_at', $today)
            ->whereHas('patient')
            ->with('patient:id,name,name_ar')
            ->with('doctor:id,specialty')
            ->orderByDesc('checked_in_at')
            ->limit(3)
            ->get();

        foreach ($checkins as $appointment) {
            $activities[] = [
                'kind' => 'appointment',
                'name' => $appointment->patient?->name ?? '',
                'department' => $appointment->doctor?->specialty ?? '',
                'created_at' => (string) ($appointment->checked_in_at?->toDateTimeString() ?? now()->toDateTimeString()),
            ];
        }

        $labOrders = DB::table('lab_orders')
            ->join('patients', 'patients.id', '=', 'lab_orders.patient_id')
            ->leftJoin('lab_order_items', 'lab_order_items.lab_order_id', '=', 'lab_orders.id')
            ->leftJoin('lab_test_catalog', 'lab_test_catalog.id', '=', 'lab_order_items.lab_test_catalog_id')
            ->where('lab_orders.company_id', $companyId)
            ->whereDate('lab_orders.ordered_at', $today)
            ->whereNull('lab_orders.deleted_at')
            ->select('patients.name', 'lab_orders.ordered_at', 'lab_test_catalog.name as test')
            ->groupBy('lab_orders.id', 'patients.name', 'lab_orders.ordered_at', 'lab_test_catalog.name')
            ->orderByDesc('lab_orders.ordered_at')
            ->limit(3)
            ->get();

        foreach ($labOrders as $row) {
            $activities[] = [
                'kind' => 'lab',
                'name' => $row->name,
                'test' => $row->test ?? null,
                'created_at' => (string) $row->ordered_at,
            ];
        }

        $payments = Payment::query()
            ->where('payments.company_id', $companyId)
            ->where('payments.status', 'completed')
            ->whereDate('payments.paid_at', $today)
            ->join('invoices', 'invoices.id', '=', 'payments.invoice_id')
            ->join('patients', 'patients.id', '=', 'invoices.patient_id')
            ->select('patients.name', 'payments.amount', 'payments.paid_at')
            ->orderByDesc('payments.paid_at')
            ->limit(3)
            ->get();

        foreach ($payments as $row) {
            $activities[] = [
                'kind' => 'billing',
                'name' => $row->name,
                'amount' => (float) $row->amount,
                'created_at' => (string) $row->paid_at,
            ];
        }

        $emergencies = Admission::query()
            ->where('company_id', $companyId)
            ->where('priority', 'emergency')
            ->whereDate('admitted_at', $today)
            ->whereHas('patient')
            ->with('patient:id,name,name_ar')
            ->orderByDesc('admitted_at')
            ->limit(3)
            ->get();

        foreach ($emergencies as $admission) {
            $activities[] = [
                'kind' => 'emergency',
                'name' => $admission->patient?->name ?? '',
                'reason' => mb_substr((string) $admission->reason, 0, 40),
                'created_at' => (string) ($admission->admitted_at?->toDateTimeString() ?? now()->toDateTimeString()),
            ];
        }

        $prescriptions = Prescription::query()
            ->where('prescriptions.company_id', $companyId)
            ->whereDate('prescribed_at', $today)
            ->join('patients', 'patients.id', '=', 'prescriptions.patient_id')
            ->select('patients.name', 'prescriptions.prescription_number', 'prescriptions.prescribed_at')
            ->orderByDesc('prescriptions.prescribed_at')
            ->limit(3)
            ->get();

        foreach ($prescriptions as $row) {
            $activities[] = [
                'kind' => 'prescription',
                'name' => $row->name,
                'rx_id' => $row->prescription_number,
                'created_at' => (string) $row->prescribed_at,
            ];
        }

        $rooms = RoomMaintenanceRequest::query()
            ->where('room_maintenance_requests.company_id', $companyId)
            ->where('room_maintenance_requests.status', 'completed')
            ->where('room_maintenance_requests.completed_at', '>=', now()->subHours(24))
            ->leftJoin('rooms', 'rooms.id', '=', 'room_maintenance_requests.room_id')
            ->select('room_maintenance_requests.completed_at', 'rooms.code as room_code')
            ->orderByDesc('room_maintenance_requests.completed_at')
            ->limit(3)
            ->get();

        foreach ($rooms as $row) {
            $activities[] = [
                'kind' => 'room',
                'room' => $row->room_code ?? '',
                'created_at' => (string) $row->completed_at,
            ];
        }

        usort($activities, static fn (array $a, array $b) => strcmp((string) ($b['created_at'] ?? ''), (string) ($a['created_at'] ?? '')));

        return array_slice($activities, 0, 12);
    }

    private function weeklyVisits(int $companyId, Carbon $today): array
    {
        $days = $this->lastNDays($today, 7);
        $dayKeys = array_map(static fn (Carbon $day) => $day->format('Y-m-d'), $days);

        $rows = Appointment::query()
            ->where('company_id', $companyId)
            ->whereIn('appointment_date', $dayKeys)
            ->whereNotIn('status', self::CANCELLED_APPOINTMENT_STATUSES)
            ->selectRaw('appointment_date as d, type, COUNT(*) as total')
            ->groupBy('d', 'type')
            ->get();

        $byDay = [];
        foreach ($rows as $row) {
            $byDay[$row->d][$row->type] = (int) $row->total;
        }

        $result = [];
        foreach ($days as $day) {
            $key = $day->format('Y-m-d');
            $emergency = (int) ($byDay[$key]['emergency'] ?? 0);
            $result[] = [
                'day_key' => strtolower($day->format('D')),
                'patients' => (int) array_sum($byDay[$key] ?? []),
                'emergency' => $emergency,
            ];
        }

        return $result;
    }

    private function demographics(int $companyId): array
    {
        $patients = Patient::query()
            ->where('company_id', $companyId)
            ->get(['gender', 'date_of_birth']);

        $male = 0;
        $female = 0;
        $pediatric = 0;
        $senior = 0;

        foreach ($patients as $patient) {
            if ($patient->gender === 'female') {
                $female++;
            } else {
                $male++;
            }

            $age = $patient->date_of_birth !== null ? $patient->date_of_birth->age : null;
            if ($age !== null && $age < 18) {
                $pediatric++;
            }
            if ($age !== null && $age >= 60) {
                $senior++;
            }
        }

        return [
            'male' => $male,
            'female' => $female,
            'pediatric' => $pediatric,
            'senior' => $senior,
            'total' => $patients->count(),
        ];
    }

    private function patientFlow(int $companyId, Carbon $today): array
    {
        $pending = Appointment::query()
            ->where('company_id', $companyId)
            ->where('appointment_date', $today)
            ->whereNotIn('status', self::CANCELLED_APPOINTMENT_STATUSES);

        $labActive = LabOrder::query()
            ->where('company_id', $companyId)
            ->whereDate('ordered_at', $today)
            ->whereNotIn('status', ['completed', 'cancelled']);

        $admittedToday = Admission::query()
            ->where('company_id', $companyId)
            ->where('status', 'admitted')
            ->whereDate('admitted_at', $today);

        $dischargedToday = Admission::query()
            ->where('company_id', $companyId)
            ->where('status', 'discharged')
            ->whereDate('discharged_at', $today);

        return [
            'checkin' => (int) $pending->clone()->whereNotNull('checked_in_at')->where('status', '!=', 'completed')->count(),
            'triage' => (int) $pending->clone()->where('status', 'waiting')->count(),
            'consultation' => (int) $pending->clone()->where('status', 'in-progress')->count(),
            'lab' => (int) $labActive->count(),
            'treatment' => (int) $admittedToday->count(),
            'discharge' => (int) $dischargedToday->count(),
        ];
    }

    private function pendingTasks(int $companyId, Carbon $today): array
    {
        $reviewResults = LabOrder::query()
            ->where('company_id', $companyId)
            ->where('status', 'completed')
            ->where('completed_at', '>=', now()->subHours(24))
            ->count();

        $pendingPrescriptions = Prescription::query()
            ->where('company_id', $companyId)
            ->where('status', 'active')
            ->where('prescribed_at', '>=', now()->subHours(24))
            ->count();

        $todayPending = Appointment::query()
            ->where('company_id', $companyId)
            ->where('appointment_date', $today)
            ->whereNotIn('status', ['completed', 'cancelled', 'no-show'])
            ->count();

        $maintenance = RoomMaintenanceRequest::query()
            ->where('company_id', $companyId)
            ->whereIn('status', ['requested', 'in_progress'])
            ->count();

        return [
            'review_results' => $reviewResults,
            'pending_prescriptions' => $pendingPrescriptions,
            'today_pending' => $todayPending,
            'maintenance' => $maintenance,
        ];
    }

    private function quickStats(int $companyId): array
    {
        $activeUsers = CompanyMembership::query()
            ->where('company_id', $companyId)
            ->where('status', 'active')
            ->whereHas('user', fn ($q) => $q->where('status', 'active'))
            ->distinct()
            ->count('user_id');

        $openInvoices = Invoice::query()
            ->where('company_id', $companyId)
            ->whereNotIn('status', self::VOIDED_INVOICE_STATUSES)
            ->where('balance_amount', '>', 0)
            ->count();

        $pendingLabOrders = LabOrder::query()
            ->where('company_id', $companyId)
            ->whereIn('status', ['ordered', 'collected'])
            ->count();

        $maintenanceRequests = RoomMaintenanceRequest::query()
            ->where('company_id', $companyId)
            ->whereIn('status', ['requested', 'in_progress'])
            ->count();

        return [
            'active_users' => $activeUsers,
            'open_invoices' => $openInvoices,
            'pending_lab_orders' => $pendingLabOrders,
            'maintenance_requests' => $maintenanceRequests,
        ];
    }

    // ----------------------------------------------------------------- Helpers

    private function todayAppointmentsQuery(int $companyId, Carbon $today)
    {
        return Appointment::query()
            ->where('company_id', $companyId)
            ->where('appointment_date', $today)
            ->whereNotIn('status', self::CANCELLED_APPOINTMENT_STATUSES);
    }

    /**
     * Parses a `time` column value (returned as a string) into a Carbon
     * instance, so `diffInMinutes()` / `format()` can be used safely.
     */
    private function asTime(mixed $value): ?Carbon
    {
        if ($value === null || $value === '') {
            return null;
        }

        return $value instanceof Carbon ? $value : Carbon::parse($value);
    }

    private function averageWaitMinutes($appointments): int
    {        $minutes = collect($appointments)
            ->filter(fn (Appointment $a) => $a->checked_in_at !== null && $a->completed_at !== null)
            ->map(fn (Appointment $a) => (float) $a->checked_in_at->diffInMinutes($a->completed_at));

        if ($minutes->isEmpty()) {
            return 0;
        }

        return (int) round($minutes->average());
    }

    /**
     * @return list<Carbon>
     */
    private function lastNDays(Carbon $today, int $count): array
    {
        $days = [];
        for ($i = $count - 1; $i >= 0; $i--) {
            $days[] = $today->copy()->subDays($i);
        }

        return $days;
    }
}
