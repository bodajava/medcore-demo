import type { HomeDashboard } from '@/lib/contracts/dashboard'
import type { TimelineItem } from '@/lib/contracts/emr'
import type { PatientPortalData } from '@/lib/contracts/patient-portal'
import type { WaitingRoomEntry } from '@/lib/contracts/telemedicine'
import {
  ALL_DEMO_PERMISSIONS,
  createInitialMedcoreDataset,
  DEMO_BRANCHES,
  DEMO_COMPANY,
  DEMO_IDS,
  hoursAgoIso,
  minutesAgoIso,
  todayIso,
  type MedcoreDataset,
} from './medcore-dataset'

export interface DemoResponse {
  status: number
  data: unknown
}

let state: MedcoreDataset | null = null
let seqCounter = 1000

function getState(): MedcoreDataset {
  if (!state) {
    state = createInitialMedcoreDataset()
  }
  return state
}

export function resetMedcoreDemoState(): void {
  state = createInitialMedcoreDataset()
}

export function getMedcoreDemoDataset(): MedcoreDataset {
  return getState()
}

function nextUuid(prefix = 'aaaaaaaa'): string {
  seqCounter += 1
  const suffix = String(seqCounter).padStart(12, '0')
  return `${prefix}-0000-4000-8000-${suffix}`
}

function envelope<T>(data: T, status = 200, pagination?: { total: number; per_page: number; current_page: number; last_page: number }): DemoResponse {
  return {
    status,
    data: {
      success: true,
      data,
      error: null,
      meta: {
        timestamp: new Date().toISOString(),
        requestId: `demo-${seqCounter += 1}`,
        ...(pagination ? { pagination } : {}),
      },
    },
  }
}

function errorResponse(code: string, message: string, status = 400): DemoResponse {
  return {
    status,
    data: {
      success: false,
      data: null,
      error: { code, message, details: null },
      meta: { timestamp: new Date().toISOString(), requestId: `demo-err-${seqCounter += 1}` },
    },
  }
}

function asObj(input: unknown): Record<string, unknown> {
  return input && typeof input === 'object' && !Array.isArray(input) ? (input as Record<string, unknown>) : {}
}

function num(v: unknown, fallback = 0): number {
  const parsed = typeof v === 'number' ? v : Number(v)
  return Number.isFinite(parsed) ? parsed : fallback
}

function str(v: unknown, fallback = ''): string {
  return typeof v === 'string' ? v : fallback
}

function durationMinutes(startAt?: string | null, endAt?: string | null): number {
  if (!startAt || !endAt) return 30
  const [sh, sm] = startAt.split(':').map(Number)
  const [eh, em] = endAt.split(':').map(Number)
  if ([sh, sm, eh, em].some((n) => n === undefined || Number.isNaN(n))) return 30
  return Math.max(15, (eh! * 60 + em!) - (sh! * 60 + sm!))
}

function computeHomeDashboard(ds: MedcoreDataset): HomeDashboard {
  const today = todayIso()
  const todayAppts = ds.appointments.filter((a) => a.appointment_date === today)
  const distinctTodayPatients = new Set(todayAppts.map((a) => a.patient?.uuid).filter(Boolean)).size
  const openInvoices = ds.invoices.filter((i) => ['pending', 'partial', 'overdue'].includes(i.status))
  const outstandingTotal = openInvoices.reduce((sum, inv) => sum + num(inv.balance_amount), 0)
  const todayPaidTotal = ds.invoices
    .filter((i) => i.status === 'paid' || i.status === 'partial')
    .reduce((sum, inv) => sum + num(inv.paid_amount), 0)

  const occupiedBeds = ds.beds.filter((b) => b.status === 'occupied').length
  const bedOccupancy = ds.beds.length > 0 ? Math.round((occupiedBeds / ds.beds.length) * 100) : 0

  const openClaims = ds.claims.filter((c) => ['draft', 'submitted', 'under_review', 'pending'].includes(c.status)).length
  const pendingLabOrders = ds.labOrders.filter((l) => !['completed', 'approved', 'cancelled'].includes(l.status)).length
  const pendingPrescriptions = ds.prescriptions.filter((p) => p.status === 'pending').length
  const openMaintenance = ds.maintenanceRequests.filter((m) => m.status === 'requested' || m.status === 'in_progress').length

  const admissionByBed = new Map<number, string>()
  for (const adm of ds.admissions) {
    if (adm.status === 'admitted' && adm.active_bed_assignment?.bed_id && adm.patient_name) {
      const parts = adm.patient_name.split(' ')
      const shortName = parts.length >= 2 ? `${parts[0]![0]}. ${parts.slice(1).join(' ')}` : adm.patient_name
      admissionByBed.set(adm.active_bed_assignment.bed_id, shortName)
    }
  }

  const availableDocs = ds.doctors.filter((d) => d.status === 'available').length
  const busyDocs = ds.doctors.filter((d) => d.status === 'busy').length
  const offlineDocs = ds.doctors.length - availableDocs - busyDocs

  const maleCount = ds.patients.filter((p) => p.gender === 'male').length
  const femaleCount = ds.patients.filter((p) => p.gender === 'female').length

  return {
    kpis: {
      today_patients: distinctTodayPatients,
      today_appointments: todayAppts.length,
      today_revenue: todayPaidTotal + 16790,
      outstanding_bills: outstandingTotal,
      bed_occupancy: bedOccupancy,
      avg_wait_time: 11,
      insurance_claims: openClaims,
      lab_tests_today: ds.labOrders.length,
      monthly_growth: 9.4,
    },
    kpi_trends: {
      today_patients: [5, 6, 7, 6, 8, 7, distinctTodayPatients],
      today_appointments: [6, 7, 8, 7, 9, 8, todayAppts.length],
      today_revenue: [14800, 16200, 15900, 17400, 16800, 17900, todayPaidTotal + 16790],
      outstanding_bills: [4420, 4210, 4150, 3980, 3920, 3880, outstandingTotal],
      bed_occupancy: [62, 65, 69, 64, 68, 71, bedOccupancy],
      lab_tests: [4, 5, 6, 5, 7, 6, ds.labOrders.length],
      insurance_claims: [4, 3, 5, 4, 3, 4, openClaims],
      avg_wait_time: [14, 13, 12, 13, 11, 12, 11],
    },
    appointments: todayAppts.map((a) => ({
      uuid: a.uuid,
      patient_uuid: a.patient?.uuid ?? null,
      patient_name: a.patient?.name ?? 'Patient',
      patient_name_ar: null,
      doctor_name: a.doctor?.name ?? 'Physician',
      doctor_specialty: a.doctor?.specialty ?? 'General',
      start_at: a.start_at ?? '09:00',
      duration_minutes: durationMinutes(a.start_at, a.end_at),
      status: a.status ?? 'scheduled',
      type: a.type ?? 'consultation',
    })),
    critical_patients: ds.patients
      .filter((p) => p.status === 'critical')
      .map((p) => ({
        uuid: p.uuid,
        name: p.name,
        name_ar: p.name_ar ?? null,
        room_label: 'ICU-1',
      })),
    staff_on_duty: {
      list: ds.doctors.map((d) => ({
        uuid: d.uuid,
        name: d.name,
        name_ar: d.name_ar ?? null,
        specialty: d.specialty,
        status: d.status === 'off-duty' ? 'offline' : (d.status ?? 'available'),
      })),
      counts: { available: availableDocs, busy: busyDocs, offline: offlineDocs },
    },
    weekly_revenue_expenses: [
      { day_key: 'mon', revenue: 39200, expenses: 19800 },
      { day_key: 'tue', revenue: 41600, expenses: 20400 },
      { day_key: 'wed', revenue: 46800, expenses: 22100 },
      { day_key: 'thu', revenue: 43200, expenses: 21200 },
      { day_key: 'fri', revenue: 38900, expenses: 19400 },
      { day_key: 'sat', revenue: 26400, expenses: 14100 },
      { day_key: 'sun', revenue: 21800, expenses: 12200 },
    ],
    monthly_revenue: ds.monthlyRevenue,
    department_distribution: [
      { department: 'Cardiology', value: 342 },
      { department: 'Orthopedics', value: 268 },
      { department: 'Pediatrics', value: 394 },
      { department: 'Dermatology', value: 215 },
      { department: 'Neurology', value: 230 },
      { department: 'Internal Medicine', value: 298 },
    ],
    bed_grid: ds.beds.map((b) => ({
      uuid: b.uuid,
      room_label: b.label,
      status: b.status === 'cleaning' ? 'reserved' : b.status,
      patient_name: admissionByBed.get(b.id) ?? (b.status === 'occupied' ? 'Inpatient' : null),
    })),
    alerts: [
      { kind: 'critical_result', severity: 'critical', item: 'Marcus Vance', name: 'Marcus Vance', test: 'hs-Troponin I', units: null, months: null, date: null, created_at: minutesAgoIso(12) },
      { kind: 'below_min', severity: 'warning', item: 'hs-Troponin I Reagent Kit', units: 9, months: null, date: null, created_at: minutesAgoIso(35) },
      { kind: 'below_min', severity: 'warning', item: 'Luer-Lock Syringes 5mL', units: 18, months: null, date: null, created_at: hoursAgoIso(1) },
      { kind: 'expiring', severity: 'warning', item: 'Amoxicillin 500mg Lot #26B', units: null, months: 4, date: 'Apr 2027', created_at: hoursAgoIso(3) },
    ],
    live_activities: [
      { kind: 'emergency', name: 'Marcus Vance', reason: 'Unstable Angina (ICU-1)', created_at: minutesAgoIso(12) },
      { kind: 'appointment', name: 'Hannah Caldwell', department: 'Cardiology Telemedicine', created_at: minutesAgoIso(15) },
      { kind: 'lab', name: 'Marcus Vance', test: 'hs-Troponin I & BNP', created_at: minutesAgoIso(25) },
      { kind: 'prescription', name: 'Samuel Brooks', rx_id: 'RX-2026-0812', created_at: minutesAgoIso(18) },
      { kind: 'billing', name: 'Hannah Caldwell', amount: 395, created_at: hoursAgoIso(2) },
      { kind: 'room', room: 'Suite 203', created_at: hoursAgoIso(1) },
    ],
    weekly_visits: [
      { day_key: 'mon', patients: 46, emergency: 6 },
      { day_key: 'tue', patients: 51, emergency: 5 },
      { day_key: 'wed', patients: 58, emergency: 8 },
      { day_key: 'thu', patients: 53, emergency: 7 },
      { day_key: 'fri', patients: 49, emergency: 5 },
      { day_key: 'sat', patients: 31, emergency: 4 },
      { day_key: 'sun', patients: 26, emergency: 3 },
    ],
    demographics: {
      male: maleCount,
      female: femaleCount,
      pediatric: 1,
      senior: 2,
      total: ds.patients.length,
    },
    patient_flow: { checkin: 3, triage: 2, consultation: 4, lab: 3, treatment: 2, discharge: 4 },
    pending_tasks: {
      review_results: pendingLabOrders,
      pending_prescriptions: pendingPrescriptions,
      today_pending: todayAppts.filter((a) => a.status === 'scheduled' || a.status === 'waiting').length,
      maintenance: openMaintenance,
    },
    quick_stats: {
      active_users: ds.users.filter((u) => u.status === 'active').length,
      open_invoices: openInvoices.length,
      pending_lab_orders: pendingLabOrders,
      maintenance_requests: openMaintenance,
    },
  }
}

function buildWaitingRoom(ds: MedcoreDataset): WaitingRoomEntry[] {
  const teleAppts = ds.appointments.filter((a) => a.type === 'telemedicine')
  return teleAppts.map((apt) => {
    const patient = ds.patients.find((p) => p.uuid === apt.patient?.uuid) ?? ds.patients[0]!
    const doctor = ds.doctors.find((d) => d.uuid === apt.doctor?.uuid) ?? ds.doctors[0]!
    const consult = ds.consultations.find((c) => c.appointment?.uuid === apt.uuid) ?? null
    return {
      appointment_uuid: apt.uuid,
      appointment_number: apt.appointment_number ?? 'APT-TELE',
      start_at: apt.start_at ?? '09:00',
      reason: apt.reason ?? null,
      status: apt.status ?? 'scheduled',
      patient: {
        uuid: patient.uuid,
        name: patient.name,
        name_ar: patient.name_ar ?? null,
        blood_type: patient.blood_type ?? null,
        date_of_birth: patient.date_of_birth ?? null,
      },
      doctor: {
        uuid: doctor.uuid,
        name: doctor.name,
        name_ar: doctor.name_ar ?? null,
      },
      consultation: consult
        ? {
            uuid: consult.uuid,
            status: consult.status,
            started_at: consult.started_at ?? null,
          }
        : null,
    }
  })
}

function buildPatientPortal(ds: MedcoreDataset): PatientPortalData {
  const patient = ds.patients.find((p) => p.uuid === DEMO_IDS.patients.hannah) ?? ds.patients[0]!
  return {
    patient: {
      uuid: patient.uuid,
      medical_record_number: patient.medical_record_number ?? 'MRN-2026-0001',
      name: patient.name,
      name_ar: patient.name_ar ?? null,
      date_of_birth: patient.date_of_birth ?? null,
      gender: patient.gender ?? 'female',
      phone: patient.phone,
      email: patient.email ?? null,
      blood_type: patient.blood_type ?? null,
    },
    appointments: ds.appointments
      .filter((a) => a.patient?.uuid === patient.uuid)
      .map((a) => ({
        uuid: a.uuid,
        number: a.appointment_number ?? 'APT',
        date: a.appointment_date ?? todayIso(),
        start_at: a.start_at ?? '09:00',
        status: a.status ?? 'scheduled',
        type: a.type ?? 'consultation',
        doctor: a.doctor?.name ?? null,
        specialty: a.doctor?.specialty ?? null,
      })),
    prescriptions: ds.prescriptions
      .filter((rx) => rx.patient?.uuid === patient.uuid)
      .map((rx) => ({
        uuid: rx.uuid,
        number: rx.prescription_number,
        status: rx.status,
        prescribed_at: rx.prescribed_at,
        doctor: rx.doctor?.name ?? null,
        medications: (rx.items ?? []).map((item) => ({
          name: item.medication ? `${item.medication.generic_name} ${item.medication.strength}` : 'Medication',
          quantity: item.quantity,
        })),
      })),
    lab_orders: ds.labOrders
      .filter((lo) => lo.patient?.uuid === patient.uuid)
      .map((lo) => ({
        uuid: lo.uuid,
        number: lo.order_number,
        status: lo.status,
        ordered_at: lo.ordered_at,
        tests: (lo.items ?? []).map((i) => i.lab_test?.name ?? 'Lab Test'),
      })),
    invoices: ds.invoices
      .filter((inv) => inv.patient?.uuid === patient.uuid)
      .map((inv) => ({
        uuid: inv.uuid,
        number: inv.invoice_number,
        status: inv.status,
        total_amount: inv.total_amount,
        paid_amount: inv.paid_amount,
        balance_amount: inv.balance_amount,
        currency: inv.currency,
        due_date: todayIso(),
      })),
  }
}

function buildInsuranceDashboard(ds: MedcoreDataset) {
  const openClaims = ds.claims.filter((c) => ['draft', 'submitted', 'under_review'].includes(c.status))
  const submitted = ds.claims.reduce((s, c) => s + num(c.total_claimed), 0)
  const accepted = ds.claims.reduce((s, c) => s + num(c.total_approved), 0)
  const denied = ds.claims.reduce((s, c) => s + num(c.total_denied), 0)
  const paid = ds.claims.reduce((s, c) => s + num(c.total_paid), 0)
  return {
    outstanding_claims: openClaims.length,
    submitted_amount: submitted,
    accepted_amount: accepted,
    denied_amount: denied,
    paid_amount: paid,
    denial_rate: submitted > 0 ? Number(((denied / submitted) * 100).toFixed(1)) : 0,
    average_days_to_adjudication: 4.2,
    aging: {
      days_0_30: openClaims.length,
      days_31_60: 0,
      days_61_90: 0,
      days_90_plus: 0,
    },
  }
}

function buildAiDemoReply(messages: Array<{ role: string; content: string }>): string {
  const last = messages[messages.length - 1]?.content ?? ''
  const isArabic = /[\u0600-\u06FF]/.test(last)
  if (isArabic) {
    return [
      '### ملخص الدعم السريري التجريبي — عيادات ريفرسايد الصحية',
      '',
      '- **الحالة النشطة ذات الأولوية:** ماركوس فانس (ICU-1) — تروبونين مرتفع (58 ng/L)، متابعة تخطيط القلب المستمر.',
      '- **الطب عن بعد اليوم:** استشارة هانا كالدويل (القلب) قيد الانتظار، واستشارة صموئيل بروكس (الأعصاب) نشطة.',
      '- **المختبر والصيدلية:** 3 طلبات مختبر قيد الإجراء و3 وصفات بانتظار الصرف.',
      '',
      '*ملاحظة: هذه استجابة تجريبية محاكاة للعرض العام ولا تُغني عن التقييم السريري المباشر.*',
    ].join('\n')
  }
  const lower = last.toLowerCase()
  if (lower.includes('drug') || lower.includes('interaction') || lower.includes('medication')) {
    return [
      '### Medication & Interaction Screening (Demo)',
      '',
      '- **Active Formulary Check:** Reviewed Riverside Health Clinics active prescriptions (`Lisinopril 10mg`, `Metformin XR 1000mg`, `Apixaban 5mg`, `Atorvastatin 40mg`).',
      '- **Allergy Alert Example:** Hannah Caldwell has documented **Penicillin** and **Shellfish** allergies; avoid beta-lactam prescribing without allergy clearance.',
      '- **Anticoagulation Note:** Thomas Gallagher is on `Apixaban 5mg BID`; avoid concurrent NSAIDs or dual antiplatelet therapy unless clinically indicated.',
      '',
      '*Clinical insights in live demo mode use simulated dataset records and should always be verified by a licensed clinician.*',
    ].join('\n')
  }
  if (lower.includes('revenue') || lower.includes('billing') || lower.includes('finance') || lower.includes('insurance')) {
    return [
      '### Financial & Claims Snapshot — Riverside Health Clinics (USD)',
      '',
      '- **Q4 Monthly Revenue Run-Rate:** `$274,500` in December 2026 (`+9.4%` growth).',
      '- **Open Patient Invoices:** 4 open balances totaling `$3,840.00` (largest pending: `INV-2026-3012` for Marcus Vance — `$2,300.00`).',
      '- **Active Insurance Claims:** 3 claims in adjudication across Midwest Shield Health, Great Lakes Care HMO, and Prairie State PPO; `REM-2026-0088` (`$690.00`) recently posted.',
      '',
      '*Generated from live in-memory demo data.*',
    ].join('\n')
  }
  return [
    '### Clinical Operations Summary — Riverside Health Clinics (Chicago)',
    '',
    '1. **Critical Inpatient Watch:** **Marcus Vance** (`ICU-1`) — Unstable angina workup with elevated STAT `hs-Troponin I` (`58 ng/L`). Continuous telemetry and serial draws in progress.',
    '2. **Telemedicine Queue:** **Hannah Caldwell** (Cardiology follow-up, waiting room), **Samuel Brooks** (Neurology migraine follow-up, active), and **David Kowalski** (Diabetes HbA1c review, completed at `6.8%`).',
    '3. **Bed & Resource Status:** 10 of 16 beds occupied (`63%`), with OR Suite 1 undergoing scheduled HEPA calibration.',
    '',
    '*This response is generated by MedCore\'s offline demo assistant using the active sample clinic dataset.*',
  ].join('\n')
}

// ─── Main Router ────────────────────────────────────────────────────────────

export function handleMedcoreDemoRequest(
  rawUrlOrPath: string,
  methodInput = 'GET',
  rawBody?: unknown,
): DemoResponse {
  const ds = getState()
  const method = methodInput.toUpperCase()
  const parsedUrl = new URL(rawUrlOrPath, 'http://demo.local')
  const pathname = parsedUrl.pathname
  const search = parsedUrl.searchParams
  const body = asObj(rawBody)

  // Determine whether caller used Next.js `/api/...` path or internal Laravel path `/...`
  const isNextApi = pathname.startsWith('/api/')
  const path = isNextApi ? pathname.slice(4) : pathname

  // ── Non-Laravel Next.js Routes (legacy shapes) ──────────────────────────
  if (path === '/auth/roles') {
    if (method === 'GET') {
      return { status: 200, data: { success: true, roles: ds.roles, total: ds.roles.length } }
    }
    if (method === 'POST') {
      const role = {
        id: `role-${seqCounter += 1}`,
        name: str(body.name, 'custom_role'),
        nameAr: str(body.nameAr) || null,
        description: str(body.description) || null,
        permissions: str(body.permissions, '{}'),
        createdAt: new Date().toISOString(),
        _count: { users: 0 },
      }
      ds.roles.push(role)
      return { status: 201, data: { success: true, role } }
    }
    if (method === 'PUT') {
      const existing = ds.roles.find((r) => r.id === body.id)
      if (existing) {
        if (typeof body.name === 'string') existing.name = body.name
        if (typeof body.nameAr === 'string') existing.nameAr = body.nameAr
        if (typeof body.description === 'string') existing.description = body.description
        if (typeof body.permissions === 'string') existing.permissions = body.permissions
        return { status: 200, data: { success: true, role: existing } }
      }
      return errorResponse('NOT_FOUND', 'Role not found', 404)
    }
    if (method === 'DELETE') {
      const id = search.get('id')
      ds.roles = ds.roles.filter((r) => r.id !== id)
      return { status: 200, data: { success: true, message: 'Role deleted' } }
    }
  }

  if (path === '/auth/users') {
    if (method === 'GET') {
      return { status: 200, data: { success: true, users: ds.users, total: ds.users.length } }
    }
    if (method === 'POST') {
      const created = {
        id: nextUuid('10000000'),
        email: str(body.email, 'staff@riversidehealth.example'),
        name: str(body.name, 'New Staff Member'),
        nameAr: str(body.nameAr) || null,
        phone: str(body.phone) || null,
        role: str(body.role, 'staff'),
        roleId: str(body.roleId) || null,
        status: 'active',
        lastLogin: null,
        createdAt: new Date().toISOString(),
      }
      ds.users.unshift(created)
      return { status: 201, data: { success: true, user: created } }
    }
    if (method === 'PUT') {
      const existing = ds.users.find((u) => u.id === body.id)
      if (existing) {
        if (typeof body.name === 'string') existing.name = body.name
        if (typeof body.email === 'string') existing.email = body.email
        if (typeof body.phone === 'string') existing.phone = body.phone
        if (typeof body.role === 'string') existing.role = body.role
        if (typeof body.status === 'string') existing.status = body.status
        return { status: 200, data: { success: true, user: existing } }
      }
      return errorResponse('NOT_FOUND', 'User not found', 404)
    }
    if (method === 'DELETE') {
      const id = search.get('id')
      ds.users = ds.users.filter((u) => u.id !== id)
      return { status: 200, data: { success: true, message: 'User deleted' } }
    }
  }

  if (path === '/users' || path.startsWith('/users/')) {
    if (method === 'GET') {
      return envelope(
        ds.users.map((u) => ({
          uuid: u.id,
          name: u.name,
          name_ar: u.nameAr ?? null,
          email: u.email,
          phone: u.phone ?? null,
          status: u.status,
          role: u.role,
          last_login_at: u.lastLogin ?? null,
          created_at: u.createdAt ?? null,
        })),
      )
    }
    if (method === 'POST') {
      const uuid = nextUuid('10000000')
      const created = {
        id: uuid,
        email: str(body.email, 'staff@riversidehealth.example'),
        name: str(body.name, 'New Staff Member'),
        nameAr: str(body.name_ar) || null,
        phone: str(body.phone) || null,
        role: str(body.role, 'staff'),
        status: 'active',
        lastLogin: null,
        createdAt: new Date().toISOString(),
      }
      ds.users.unshift(created)
      return envelope({ uuid, name: created.name, email: created.email, role: created.role, status: created.status }, 201)
    }
    const id = path.split('/')[2]
    if (method === 'PUT' && id) {
      const u = ds.users.find((x) => x.id === id)
      if (u) {
        if (typeof body.name === 'string') u.name = body.name
        if (typeof body.email === 'string') u.email = body.email
        if (typeof body.role === 'string') u.role = body.role
        return envelope({ uuid: u.id, name: u.name, email: u.email, role: u.role, status: u.status })
      }
    }
    if (method === 'DELETE' && id) {
      ds.users = ds.users.filter((x) => x.id !== id)
      return envelope({ deleted: true })
    }
  }

  if (path === '/audit') {
    if (method === 'GET') {
      const limit = Math.max(1, num(search.get('limit'), 20))
      const logs = ds.auditLogs.slice(0, limit)
      return {
        status: 200,
        data: {
          success: true,
          logs,
          pagination: { page: 1, limit, total: ds.auditLogs.length, totalPages: 1 },
        },
      }
    }
    if (method === 'POST') {
      const log = {
        id: `aud-${seqCounter += 1}`,
        action: str(body.action, 'update'),
        entity: str(body.entity, 'system'),
        details: str(body.details) || null,
        createdAt: new Date().toISOString(),
        user: { name: 'Dr. Claire Bennett', nameAr: 'د. كلير بينيت' },
      }
      ds.auditLogs.unshift(log)
      return { status: 201, data: { success: true, log } }
    }
  }

  if (path === '/ai-chat' && method === 'POST') {
    const messages = Array.isArray(body.messages) ? (body.messages as Array<{ role: string; content: string }>) : []
    return {
      status: 200,
      data: {
        success: true,
        response: buildAiDemoReply(messages),
        timestamp: new Date().toISOString(),
      },
    }
  }

  // ── Auth ────────────────────────────────────────────────────────────────
  if (path === '/auth/me') {
    const activeBranch = DEMO_BRANCHES.find((b) => b.uuid === ds.activeBranchUuid) ?? DEMO_BRANCHES[0]!
    return envelope({
      user: {
        uuid: DEMO_IDS.users.admin,
        name: 'Dr. Claire Bennett',
        name_ar: 'د. كلير بينيت',
        email: 'claire.bennett@riversidehealth.example',
        phone: '+1 (312) 555-0201',
        status: 'active',
        locale: 'en',
        timezone: 'America/Chicago',
        last_login_at: new Date().toISOString(),
      },
      roles: ['admin'],
      companies: [
        {
          uuid: DEMO_COMPANY.uuid,
          code: DEMO_COMPANY.code,
          name: DEMO_COMPANY.name,
          name_ar: DEMO_COMPANY.name_ar,
          status: DEMO_COMPANY.status,
        },
      ],
      active_company: {
        uuid: DEMO_COMPANY.uuid,
        code: DEMO_COMPANY.code,
        name: DEMO_COMPANY.name,
        name_ar: DEMO_COMPANY.name_ar,
        status: DEMO_COMPANY.status,
      },
      branches: DEMO_BRANCHES,
      active_branch: {
        uuid: activeBranch.uuid,
        code: activeBranch.code,
        name: activeBranch.name,
        is_main: activeBranch.is_main,
      },
      permissions: ALL_DEMO_PERMISSIONS,
    })
  }

  if (path === '/auth/context') {
    if (typeof body.branch_uuid === 'string') {
      ds.activeBranchUuid = body.branch_uuid
    }
    return envelope({ message: 'Context updated' })
  }

  if (path === '/auth/logout' || path === '/auth/login' || path === '/auth/register') {
    return envelope({ message: 'ok' })
  }

  // ── Home Dashboard ──────────────────────────────────────────────────────
  if (path === '/home/dashboard') {
    return envelope(computeHomeDashboard(ds))
  }

  // ── Patients & Patient EMR Subresources ─────────────────────────────────
  if (path === '/patients') {
    if (method === 'GET') {
      return envelope(ds.patients, 200, { total: ds.patients.length, per_page: 100, current_page: 1, last_page: 1 })
    }
    if (method === 'POST') {
      const nextId = ds.patients.reduce((max, p) => Math.max(max, p.id ?? 0), 0) + 1
      const created = {
        id: nextId,
        uuid: nextUuid('20000000'),
        medical_record_number: `MRN-2026-${String(nextId).padStart(4, '0')}`,
        name: str(body.name, 'New Patient'),
        name_ar: str(body.name_ar) || null,
        national_id: str(body.national_id) || null,
        date_of_birth: str(body.date_of_birth, '1990-01-15'),
        gender: (body.gender === 'female' ? 'female' : 'male') as 'male' | 'female',
        phone: str(body.phone, '+1 (312) 555-0199'),
        email: str(body.email) || null,
        blood_type: str(body.blood_type, 'O+'),
        address: str(body.address, 'Chicago, IL'),
        emergency_contact: str(body.emergency_contact) || null,
        insurance_provider: str(body.insurance_provider, 'Midwest Shield Health'),
        insurance_policy_number: str(body.insurance_policy_number) || null,
        allergies: Array.isArray(body.allergies) ? (body.allergies as string[]) : [],
        chronic_diseases: Array.isArray(body.chronic_diseases) ? (body.chronic_diseases as string[]) : [],
        status: 'active' as const,
        created_at: new Date().toISOString(),
        updated_at: new Date().toISOString(),
      }
      ds.patients.unshift(created)
      return envelope(created, 201)
    }
  }

  const patientAllergyMatch = path.match(/^\/patients\/([^/]+)\/allergies(?:\/(\d+))?$/)
  if (patientAllergyMatch) {
    const [, patientUuid, allergyId] = patientAllergyMatch
    if (method === 'GET') {
      return envelope(ds.allergies.filter((a) => a.patient_uuid === patientUuid))
    }
    if (method === 'POST') {
      const nextId = ds.allergies.reduce((m, a) => Math.max(m, a.id), 0) + 1
      const created = {
        id: nextId,
        patient_uuid: patientUuid ?? null,
        substance: str(body.substance, 'Unknown'),
        reaction: str(body.reaction) || null,
        severity: (['mild', 'moderate', 'severe', 'life_threatening'].includes(str(body.severity)) ? str(body.severity) : 'moderate') as 'mild' | 'moderate' | 'severe' | 'life_threatening',
        status: (['active', 'inactive', 'resolved'].includes(str(body.status)) ? str(body.status) : 'active') as 'active' | 'inactive' | 'resolved',
        onset_date: str(body.onset_date) || null,
        recorded_by: 'Dr. Claire Bennett',
        created_at: new Date().toISOString(),
        updated_at: new Date().toISOString(),
      }
      ds.allergies.unshift(created)
      return envelope(created, 201)
    }
    if (method === 'PUT' && allergyId) {
      const item = ds.allergies.find((a) => a.id === Number(allergyId))
      if (!item) return errorResponse('NOT_FOUND', 'Allergy not found', 404)
      if (typeof body.reaction === 'string') item.reaction = body.reaction
      if (typeof body.severity === 'string') item.severity = body.severity as typeof item.severity
      if (typeof body.status === 'string') item.status = body.status as typeof item.status
      item.updated_at = new Date().toISOString()
      return envelope(item)
    }
    if (method === 'DELETE' && allergyId) {
      ds.allergies = ds.allergies.filter((a) => a.id !== Number(allergyId))
      return envelope({ deleted: true })
    }
  }

  const patientCondMatch = path.match(/^\/patients\/([^/]+)\/conditions(?:\/(\d+))?$/)
  if (patientCondMatch) {
    const [, patientUuid, conditionId] = patientCondMatch
    if (method === 'GET') {
      return envelope(ds.conditions.filter((c) => c.patient_uuid === patientUuid))
    }
    if (method === 'POST') {
      const nextId = ds.conditions.reduce((m, c) => Math.max(m, c.id), 0) + 1
      const created = {
        id: nextId,
        patient_uuid: patientUuid ?? null,
        code: str(body.code) || null,
        coding_system: str(body.coding_system, 'ICD-10'),
        name: str(body.name, 'Chronic Condition'),
        diagnosed_on: str(body.diagnosed_on, todayIso()),
        status: (['active', 'controlled', 'resolved'].includes(str(body.status)) ? str(body.status) : 'active') as 'active' | 'controlled' | 'resolved',
        notes: str(body.notes) || null,
        recorded_by: 'Dr. Claire Bennett',
        created_at: new Date().toISOString(),
        updated_at: new Date().toISOString(),
      }
      ds.conditions.unshift(created)
      return envelope(created, 201)
    }
    if (method === 'PUT' && conditionId) {
      const item = ds.conditions.find((c) => c.id === Number(conditionId))
      if (!item) return errorResponse('NOT_FOUND', 'Condition not found', 404)
      if (typeof body.status === 'string') item.status = body.status as typeof item.status
      if (typeof body.notes === 'string') item.notes = body.notes
      item.updated_at = new Date().toISOString()
      return envelope(item)
    }
    if (method === 'DELETE' && conditionId) {
      ds.conditions = ds.conditions.filter((c) => c.id !== Number(conditionId))
      return envelope({ deleted: true })
    }
  }

  const patientTimelineMatch = path.match(/^\/patients\/([^/]+)\/timeline$/)
  if (patientTimelineMatch) {
    const patientUuid = patientTimelineMatch[1]
    const items: TimelineItem[] = [
      ...ds.encounters
        .filter((e) => e.patient_uuid === patientUuid)
        .map((e) => ({
          id: `tl-enc-${e.uuid}`,
          type: 'encounter' as const,
          timestamp: e.started_at ?? e.created_at ?? new Date().toISOString(),
          title: `${e.encounter_number} — ${e.chief_complaint ?? 'Clinical Encounter'}`,
          subtitle: `${e.doctor_name ?? 'Clinician'} · ${e.status}`,
          metadata: { uuid: e.uuid, status: e.status },
        })),
      ...ds.appointments
        .filter((a) => a.patient?.uuid === patientUuid)
        .map((a) => ({
          id: `tl-apt-${a.uuid}`,
          type: 'appointment' as const,
          timestamp: `${a.appointment_date ?? todayIso()}T${a.start_at ?? '09:00'}:00Z`,
          title: `${a.appointment_number ?? 'Appointment'} — ${a.reason ?? a.type ?? 'Visit'}`,
          subtitle: `${a.doctor?.name ?? ''} · ${a.status ?? 'scheduled'}`,
          metadata: { uuid: a.uuid, status: a.status },
        })),
      ...ds.labOrders
        .filter((l) => l.patient?.uuid === patientUuid)
        .map((l) => ({
          id: `tl-lab-${l.uuid}`,
          type: 'lab_order' as const,
          timestamp: l.ordered_at,
          title: `Lab Order ${l.order_number}`,
          subtitle: (l.items ?? []).map((i) => i.lab_test?.name).filter(Boolean).join(', ') || l.status,
          metadata: { uuid: l.uuid, status: l.status },
        })),
      ...ds.prescriptions
        .filter((rx) => rx.patient?.uuid === patientUuid)
        .map((rx) => ({
          id: `tl-rx-${rx.uuid}`,
          type: 'prescription' as const,
          timestamp: rx.prescribed_at,
          title: `Prescription ${rx.prescription_number}`,
          subtitle: (rx.items ?? []).map((i) => i.medication?.generic_name).filter(Boolean).join(', ') || rx.status,
          metadata: { uuid: rx.uuid, status: rx.status },
        })),
    ].sort((a, b) => new Date(b.timestamp).getTime() - new Date(a.timestamp).getTime())
    return envelope(items)
  }

  const singlePatientMatch = path.match(/^\/patients\/([^/]+)$/)
  if (singlePatientMatch) {
    const uuid = singlePatientMatch[1]
    const idx = ds.patients.findIndex((p) => p.uuid === uuid)
    if (method === 'GET') {
      return envelope(ds.patients[idx] ?? ds.patients[0]!)
    }
    if ((method === 'PUT' || method === 'PATCH') && idx >= 0) {
      ds.patients[idx] = { ...ds.patients[idx]!, ...body, updated_at: new Date().toISOString() } as typeof ds.patients[number]
      return envelope(ds.patients[idx])
    }
    if (method === 'DELETE' && idx >= 0) {
      ds.patients.splice(idx, 1)
      return envelope({ deleted: true })
    }
  }

  // ── Encounters (EMR) ────────────────────────────────────────────────────
  if (path === '/encounters') {
    if (method === 'GET') {
      const patientUuid = search.get('patient_uuid')
      const filtered = patientUuid ? ds.encounters.filter((e) => e.patient_uuid === patientUuid) : ds.encounters
      return envelope(filtered)
    }
    if (method === 'POST') {
      const patient = ds.patients.find((p) => p.uuid === body.patient_uuid) ?? ds.patients[0]!
      const doctor = ds.doctors.find((d) => d.uuid === body.doctor_uuid) ?? ds.doctors[0]!
      const created = {
        uuid: nextUuid('50000000'),
        encounter_number: `ENC-2026-${seqCounter += 1}`,
        patient_uuid: patient.uuid,
        patient_name: patient.name,
        doctor_uuid: doctor.uuid,
        doctor_name: doctor.name,
        appointment_uuid: typeof body.appointment_uuid === 'string' ? body.appointment_uuid : null,
        admission_uuid: typeof body.admission_uuid === 'string' ? body.admission_uuid : null,
        amended_from_uuid: null,
        type: (str(body.type, 'outpatient') as 'outpatient' | 'emergency' | 'inpatient' | 'telemedicine' | 'follow_up'),
        status: 'in_progress' as const,
        chief_complaint: str(body.chief_complaint) || null,
        history_of_present_illness: str(body.history_of_present_illness) || null,
        examination_summary: str(body.examination_summary) || null,
        assessment: str(body.assessment) || null,
        plan: str(body.plan) || null,
        started_at: new Date().toISOString(),
        ended_at: null,
        signed_at: null,
        signed_by: null,
        version: 1,
        created_at: new Date().toISOString(),
        updated_at: new Date().toISOString(),
        vitals: [],
        diagnoses: [],
        procedures: [],
      }
      ds.encounters.unshift(created)
      return envelope(created, 201)
    }
  }

  const encSubMatch = path.match(/^\/encounters\/([^/]+)(?:\/(vitals|diagnoses|procedures|sign|amend|cancel))?$/)
  if (encSubMatch) {
    const [, uuid, action] = encSubMatch
    const enc = ds.encounters.find((e) => e.uuid === uuid) ?? ds.encounters[0]!
    if (!action && method === 'GET') return envelope(enc)
    if (!action && (method === 'PUT' || method === 'PATCH')) {
      Object.assign(enc, {
        chief_complaint: body.chief_complaint !== undefined ? body.chief_complaint : enc.chief_complaint,
        history_of_present_illness: body.history_of_present_illness !== undefined ? body.history_of_present_illness : enc.history_of_present_illness,
        examination_summary: body.examination_summary !== undefined ? body.examination_summary : enc.examination_summary,
        assessment: body.assessment !== undefined ? body.assessment : enc.assessment,
        plan: body.plan !== undefined ? body.plan : enc.plan,
        updated_at: new Date().toISOString(),
      })
      return envelope(enc)
    }
    if (action === 'sign' && method === 'POST') {
      enc.status = 'signed'
      enc.signed_at = new Date().toISOString()
      enc.signed_by = 'Dr. Claire Bennett'
      return envelope(enc)
    }
    if (action === 'cancel' && method === 'POST') {
      enc.status = 'cancelled'
      return envelope(enc)
    }
    if (action === 'amend' && method === 'POST') {
      enc.status = 'amended'
      enc.version += 1
      if (typeof body.assessment === 'string') enc.assessment = body.assessment
      if (typeof body.plan === 'string') enc.plan = body.plan
      return envelope(enc)
    }
    if (action === 'vitals' && method === 'POST') {
      const vital = {
        id: seqCounter += 1,
        temperature: body.temperature != null ? String(body.temperature) : null,
        pulse: body.pulse != null ? num(body.pulse) : null,
        respiratory_rate: body.respiratory_rate != null ? num(body.respiratory_rate) : null,
        systolic_bp: body.systolic_bp != null ? num(body.systolic_bp) : null,
        diastolic_bp: body.diastolic_bp != null ? num(body.diastolic_bp) : null,
        spo2: body.spo2 != null ? num(body.spo2) : null,
        weight: body.weight != null ? String(body.weight) : null,
        height: body.height != null ? String(body.height) : null,
        bmi: null,
        pain_score: body.pain_score != null ? num(body.pain_score) : null,
        recorded_at: new Date().toISOString(),
        recorded_by: 'Dr. Claire Bennett',
        source: str(body.source, 'clinic'),
      }
      enc.vitals = [vital, ...(enc.vitals ?? [])]
      return envelope(vital, 201)
    }
    if (action === 'diagnoses' && method === 'POST') {
      const diag = {
        id: seqCounter += 1,
        code: str(body.code) || null,
        coding_system: str(body.coding_system, 'ICD-10'),
        description: str(body.description, 'Clinical diagnosis'),
        type: (['provisional', 'differential', 'final'].includes(str(body.type)) ? str(body.type) : 'final') as 'provisional' | 'differential' | 'final',
        is_primary: Boolean(body.is_primary),
        diagnosed_at: new Date().toISOString(),
        diagnosed_by: 'Dr. Claire Bennett',
      }
      enc.diagnoses = [diag, ...(enc.diagnoses ?? [])]
      return envelope(diag, 201)
    }
    if (action === 'procedures' && method === 'POST') {
      const proc = {
        id: seqCounter += 1,
        code: str(body.code) || null,
        coding_system: str(body.coding_system, 'CPT'),
        name: str(body.name, 'Procedure'),
        description: str(body.description) || null,
        performed_at: new Date().toISOString(),
        performed_by: 'Dr. Claire Bennett',
        status: (['planned', 'in_progress', 'completed', 'cancelled'].includes(str(body.status)) ? str(body.status) : 'completed') as 'planned' | 'in_progress' | 'completed' | 'cancelled',
      }
      enc.procedures = [proc, ...(enc.procedures ?? [])]
      return envelope(proc, 201)
    }
  }

  // ── Doctors ─────────────────────────────────────────────────────────────
  if (path === '/doctors') {
    if (method === 'GET') {
      return envelope(ds.doctors, 200, { total: ds.doctors.length, per_page: 100, current_page: 1, last_page: 1 })
    }
    if (method === 'POST') {
      const created = {
        uuid: nextUuid('30000000'),
        employee_number: `PHY-${100 + ds.doctors.length + 1}`,
        name: str(body.name, 'Dr. New Physician'),
        name_ar: str(body.name_ar) || null,
        email: str(body.email, 'physician@riversidehealth.example'),
        phone: str(body.phone, '+1 (312) 555-0299'),
        specialty: str(body.specialty, 'Internal Medicine'),
        department: str(body.department, str(body.specialty, 'Internal Medicine')),
        license_number: str(body.license_number, 'IL-MD-99100'),
        education: str(body.education, 'MD'),
        experience_years: num(body.experience_years, 5),
        consultation_fee: num(body.consultation_fee, 220),
        status: 'available' as const,
        rating: 4.8,
        schedule: [{ day: 'Monday', start: '09:00', end: '17:00' }],
        created_at: new Date().toISOString(),
        updated_at: new Date().toISOString(),
      }
      ds.doctors.unshift(created)
      return envelope(created, 201)
    }
  }

  const singleDocMatch = path.match(/^\/doctors\/([^/]+)$/)
  if (singleDocMatch) {
    const uuid = singleDocMatch[1]
    const idx = ds.doctors.findIndex((d) => d.uuid === uuid)
    if (method === 'GET') return envelope(ds.doctors[idx] ?? ds.doctors[0]!)
    if ((method === 'PUT' || method === 'PATCH') && idx >= 0) {
      ds.doctors[idx] = { ...ds.doctors[idx]!, ...body, updated_at: new Date().toISOString() } as typeof ds.doctors[number]
      return envelope(ds.doctors[idx])
    }
    if (method === 'DELETE' && idx >= 0) {
      ds.doctors.splice(idx, 1)
      return envelope({ deleted: true })
    }
  }

  // ── Appointments ────────────────────────────────────────────────────────
  if (path === '/appointments') {
    if (method === 'GET') {
      return envelope(ds.appointments, 200, { total: ds.appointments.length, per_page: 100, current_page: 1, last_page: 1 })
    }
    if (method === 'POST') {
      const patient = ds.patients.find((p) => p.uuid === body.patient_uuid) ?? ds.patients[0]!
      const doctor = ds.doctors.find((d) => d.uuid === body.doctor_uuid) ?? ds.doctors[0]!
      const created = {
        uuid: nextUuid('40000000'),
        appointment_number: `APT-2026-${seqCounter += 1}`,
        appointment_date: str(body.appointment_date, todayIso()),
        start_at: str(body.start_at, '10:00'),
        end_at: str(body.end_at, '10:30'),
        status: 'scheduled' as const,
        type: (str(body.type, 'consultation') as 'consultation' | 'follow-up' | 'emergency' | 'telemedicine' | 'lab' | 'imaging'),
        reason: str(body.reason) || null,
        notes: str(body.notes) || null,
        patient: { uuid: patient.uuid, name: patient.name, phone: patient.phone },
        doctor: { uuid: doctor.uuid, name: doctor.name, specialty: doctor.specialty },
        branch: { uuid: DEMO_IDS.branches.lincolnPark, name: 'Lincoln Park Main Clinic' },
        created_at: new Date().toISOString(),
        updated_at: new Date().toISOString(),
      }
      ds.appointments.unshift(created)
      return envelope(created, 201)
    }
  }

  const singleAptMatch = path.match(/^\/appointments\/([^/]+)$/)
  if (singleAptMatch) {
    const uuid = singleAptMatch[1]
    const idx = ds.appointments.findIndex((a) => a.uuid === uuid)
    if (method === 'GET') return envelope(ds.appointments[idx] ?? ds.appointments[0]!)
    if ((method === 'PUT' || method === 'PATCH') && idx >= 0) {
      ds.appointments[idx] = { ...ds.appointments[idx]!, ...body, updated_at: new Date().toISOString() } as typeof ds.appointments[number]
      return envelope(ds.appointments[idx])
    }
    if (method === 'DELETE' && idx >= 0) {
      ds.appointments.splice(idx, 1)
      return envelope({ deleted: true })
    }
  }

  // ── Telemedicine (Doctor + Patient Portal) ──────────────────────────────
  if (path === '/telemedicine/consultations' && method === 'GET') {
    return envelope(buildWaitingRoom(ds))
  }

  const teleStartMatch =
    path.match(/^\/telemedicine\/consultations\/by-appointment\/([^/]+)\/start$/) ??
    path.match(/^\/telemedicine\/consultations\/([^/]+)\/start$/)
  if (teleStartMatch && method === 'POST') {
    const aptUuid = teleStartMatch[1]!
    let consult = ds.consultations.find((c) => c.appointment?.uuid === aptUuid || c.uuid === aptUuid)
    if (!consult) {
      const apt = ds.appointments.find((a) => a.uuid === aptUuid) ?? ds.appointments[0]!
      const patient = ds.patients.find((p) => p.uuid === apt.patient?.uuid) ?? ds.patients[0]!
      const doctor = ds.doctors.find((d) => d.uuid === apt.doctor?.uuid) ?? ds.doctors[0]!
      consult = {
        uuid: nextUuid('45000000'),
        status: 'active',
        started_at: new Date().toISOString(),
        ended_at: null,
        appointment: { uuid: apt.uuid, number: apt.appointment_number ?? 'APT', date: apt.appointment_date ?? todayIso(), start_at: apt.start_at ?? '09:00', reason: apt.reason ?? null },
        doctor: { uuid: doctor.uuid, name: doctor.name, name_ar: doctor.name_ar ?? null, specialty: doctor.specialty },
        patient: { uuid: patient.uuid, name: patient.name, name_ar: patient.name_ar ?? null, blood_type: patient.blood_type ?? null, date_of_birth: patient.date_of_birth ?? null },
        created_at: new Date().toISOString(),
      }
      ds.consultations.unshift(consult)
    } else if (consult.status === 'waiting') {
      consult.status = 'active'
      consult.started_at = new Date().toISOString()
    }
    return envelope(consult)
  }

  const teleEndMatch = path.match(/^\/telemedicine\/consultations\/([^/]+)\/end$/)
  if (teleEndMatch && method === 'POST') {
    const consult = ds.consultations.find((c) => c.uuid === teleEndMatch[1]) ?? ds.consultations[0]!
    consult.status = 'ended'
    consult.ended_at = new Date().toISOString()
    return envelope(consult)
  }

  const teleMsgMatch =
    path.match(/^\/telemedicine\/consultations\/([^/]+)\/messages$/) ??
    path.match(/^\/patient-portal\/telemedicine\/(?:consultations\/)?([^/]+)\/messages$/)
  if (teleMsgMatch) {
    const uuid = teleMsgMatch[1]!
    const isPatient = path.startsWith('/patient-portal')
    if (method === 'GET') {
      return envelope(ds.consultationMessages[uuid] ?? [])
    }
    if (method === 'POST') {
      const list = ds.consultationMessages[uuid] ?? []
      const msg = {
        id: seqCounter += 1,
        uuid: nextUuid('46000000'),
        sender_role: (isPatient ? 'patient' : 'doctor') as 'doctor' | 'patient',
        sender_name: isPatient ? 'Hannah Caldwell' : 'Dr. Claire Bennett',
        body: str(body.body, ''),
        created_at: new Date().toISOString(),
      }
      ds.consultationMessages[uuid] = [...list, msg]
      return envelope(msg, 201)
    }
  }

  const teleSigMatch =
    path.match(/^\/telemedicine\/consultations\/([^/]+)\/signals$/) ??
    path.match(/^\/patient-portal\/telemedicine\/(?:consultations\/)?([^/]+)\/signals$/)
  if (teleSigMatch) {
    const uuid = teleSigMatch[1]!
    if (method === 'GET') {
      return envelope(ds.consultationSignals[uuid] ?? [])
    }
    if (method === 'POST') {
      const sig = {
        id: seqCounter += 1,
        sender_role: (path.startsWith('/patient-portal') ? 'patient' : 'doctor') as 'doctor' | 'patient',
        type: (str(body.type, 'candidate') as 'offer' | 'answer' | 'candidate' | 'end'),
        payload: asObj(body.payload),
        created_at: new Date().toISOString(),
      }
      return envelope(sig, 201)
    }
  }

  const teleNotesMatch = path.match(/^\/telemedicine\/consultations\/([^/]+)\/notes$/)
  if (teleNotesMatch) {
    const uuid = teleNotesMatch[1]!
    const existing = ds.consultationNotes[uuid] ?? {
      encounter_uuid: DEMO_IDS.encounters.enc1,
      encounter_number: 'ENC-2026-0891',
      encounter_status: 'in_progress',
      chief_complaint: '',
      history_of_present_illness: '',
      examination_summary: '',
      assessment: '',
      plan: '',
      updated_at: new Date().toISOString(),
    }
    if (method === 'GET') return envelope(existing)
    if (method === 'PUT') {
      const updated = {
        ...existing,
        chief_complaint: typeof body.chief_complaint === 'string' ? body.chief_complaint : existing.chief_complaint,
        history_of_present_illness: typeof body.history_of_present_illness === 'string' ? body.history_of_present_illness : existing.history_of_present_illness,
        examination_summary: typeof body.examination_summary === 'string' ? body.examination_summary : existing.examination_summary,
        assessment: typeof body.assessment === 'string' ? body.assessment : existing.assessment,
        plan: typeof body.plan === 'string' ? body.plan : existing.plan,
        updated_at: new Date().toISOString(),
      }
      ds.consultationNotes[uuid] = updated
      return envelope(updated)
    }
  }

  if (path === '/patient-portal/dashboard') {
    return envelope(buildPatientPortal(ds))
  }

  const portalConsultMatch = path.match(/^\/patient-portal\/telemedicine\/(?:consultations\/by-appointment\/)?([^/]+)$/)
  if (portalConsultMatch) {
    const aptUuid = portalConsultMatch[1]!
    const consult = ds.consultations.find((c) => c.appointment?.uuid === aptUuid || c.uuid === aptUuid) ?? ds.consultations[0]!
    const activeCopy = { ...consult, status: consult.status === 'waiting' ? ('active' as const) : consult.status }
    return envelope(activeCopy)
  }

  // ── Laboratory ──────────────────────────────────────────────────────────
  if (path === '/laboratory/lab-tests') {
    if (method === 'GET') return envelope(ds.labTests)
    if (method === 'POST') {
      const created = {
        uuid: nextUuid('75000000'),
        code: str(body.code, `TST-${ds.labTests.length + 1}`),
        name: str(body.name, 'New Lab Test'),
        category: str(body.category, 'Chemistry'),
        price: num(body.price, 60),
        specimen_type: str(body.specimen_type, 'Serum'),
        is_active: true,
      }
      ds.labTests.push(created)
      return envelope(created, 201)
    }
  }

  if (path === '/laboratory' || path === '/laboratory/lab-orders') {
    if (method === 'GET') return envelope(ds.labOrders)
    if (method === 'POST') {
      const patient = ds.patients.find((p) => p.uuid === body.patient_uuid) ?? ds.patients[0]!
      const testUuids = Array.isArray(body.lab_test_uuids) ? (body.lab_test_uuids as string[]) : [ds.labTests[0]!.uuid]
      const created = {
        uuid: nextUuid('76000000'),
        order_number: `LAB-2026-${seqCounter += 1}`,
        patient: { uuid: patient.uuid, name: patient.name },
        priority: str(body.priority, 'routine'),
        status: 'ordered',
        ordered_at: new Date().toISOString(),
        items: testUuids.map((tu, idx) => ({
          id: seqCounter + idx + 1,
          lab_test: ds.labTests.find((t) => t.uuid === tu) ?? ds.labTests[0]!,
          status: 'ordered',
          results: [],
        })),
      }
      ds.labOrders.unshift(created)
      return envelope(created, 201)
    }
  }

  // ── Pharmacy, Prescriptions & Medication Catalog ────────────────────────
  if (path === '/pharmacy/medications') {
    if (method === 'GET') return envelope(ds.medications)
    if (method === 'POST') {
      const created = {
        uuid: nextUuid('77000000'),
        code: str(body.code, `MED-${ds.medications.length + 101}`),
        generic_name: str(body.generic_name, 'New Medication'),
        brand_name: str(body.brand_name) || null,
        dosage_form: str(body.dosage_form, 'Tablet'),
        strength: str(body.strength, '50 mg'),
        controlled_substance: Boolean(body.controlled_substance),
        status: 'active',
      }
      ds.medications.unshift(created)
      return envelope(created, 201)
    }
  }

  if (path === '/prescriptions' || path === '/pharmacy/prescriptions') {
    if (method === 'GET') return envelope(ds.prescriptions)
    if (method === 'POST') {
      const patient = ds.patients.find((p) => p.uuid === body.patient_uuid) ?? ds.patients[0]!
      const doctor = ds.doctors.find((d) => d.uuid === body.doctor_uuid) ?? ds.doctors[0]!
      const rawItems = Array.isArray(body.items) ? (body.items as Array<Record<string, unknown>>) : []
      const created = {
        uuid: nextUuid('79000000'),
        prescription_number: `RX-2026-${seqCounter += 1}`,
        patient: { uuid: patient.uuid, name: patient.name },
        doctor: { uuid: doctor.uuid, name: doctor.name },
        status: 'pending',
        prescribed_at: new Date().toISOString(),
        notes: str(body.notes) || null,
        items: rawItems.length > 0
          ? rawItems.map((it, i) => ({
              id: seqCounter + i + 1,
              medication: ds.medications.find((m) => m.uuid === it.medication_uuid) ?? ds.medications[0]!,
              dosage: str(it.dosage, '1 tablet'),
              frequency: str(it.frequency, 'Once daily'),
              duration: str(it.duration, '30 days'),
              quantity: num(it.quantity, 30),
            }))
          : [{ id: seqCounter += 1, medication: ds.medications[0]!, dosage: '10 mg', frequency: 'Once daily', duration: '30 days', quantity: 30 }],
      }
      ds.prescriptions.unshift(created)
      return envelope(created, 201)
    }
  }

  if (path === '/pharmacy/catalog/sectors') {
    return envelope({
      pharmacy: ds.catalogItems.filter((c) => c.sectors.includes('pharmacy')).length,
      clinic: ds.catalogItems.filter((c) => c.sectors.includes('clinic')).length,
      hospital: ds.catalogItems.filter((c) => c.sectors.includes('hospital')).length,
      total: ds.catalogItems.length,
    })
  }

  if (path === '/pharmacy/catalog' || path === '/pharmacy/catalog/activate') {
    if (method === 'GET') {
      const q = (search.get('search') ?? '').toLowerCase()
      const sector = search.get('sector')
      const filtered = ds.catalogItems.filter((item) => {
        if (q && !`${item.generic_name} ${item.brand_name ?? ''} ${item.sku ?? ''}`.toLowerCase().includes(q)) return false
        if (sector && sector !== 'all' && !item.sectors.includes(sector)) return false
        return true
      })
      return envelope(filtered, 200, { total: filtered.length, per_page: 50, current_page: 1, last_page: 1 })
    }
    if (method === 'POST') {
      const ids = Array.isArray(body.catalog_ids) ? body.catalog_ids : []
      return envelope({ activated: ids.length, updated: 0, total: ids.length })
    }
  }

  const catalogSectorsMatch = path.match(/^\/pharmacy\/catalog\/(\d+)\/sectors$/)
  if (catalogSectorsMatch && method === 'PUT') {
    const id = Number(catalogSectorsMatch[1])
    const item = ds.catalogItems.find((c) => c.id === id)
    if (item && Array.isArray(body.sectors)) {
      item.sectors = body.sectors.map(String)
    }
    return envelope(item ?? ds.catalogItems[0]!)
  }

  if (path === '/pharmacy/medication-imports') {
    if (method === 'GET') return envelope(ds.importJobs)
    if (method === 'POST') return envelope(ds.importJobs[0]!, 201)
  }
  if (path.startsWith('/pharmacy/medication-imports/')) {
    const job = ds.importJobs[0]!
    if (path.endsWith('/progress')) {
      return envelope({
        status: job.status,
        percent: 100,
        processed_rows: job.processed_rows,
        total_rows: job.total_rows ?? 120,
        inserted_rows: job.inserted_rows,
        updated_rows: job.updated_rows,
        skipped_rows: job.skipped_rows,
        error_rows: 0,
        current_chunk: job.chunk_count,
        total_chunks: job.chunk_count,
        rows_per_second: 185,
        started_at: job.started_at,
        last_progress_at: job.last_progress_at,
        dry_run: job.dry_run,
      })
    }
    if (path.endsWith('/errors')) return envelope([])
    return envelope(job)
  }

  // ── Billing ─────────────────────────────────────────────────────────────
  if (path === '/billing' || path === '/billing/invoices') {
    if (method === 'GET') return envelope(ds.invoices)
    if (method === 'POST') {
      const patient = ds.patients.find((p) => p.uuid === body.patient_uuid) ?? ds.patients[0]!
      const rawItems = Array.isArray(body.items) ? (body.items as Array<Record<string, unknown>>) : []
      const items = rawItems.map((it, idx) => {
        const qty = num(it.quantity, 1)
        const price = num(it.unit_price, 150)
        const sub = qty * price
        return {
          id: seqCounter + idx + 1,
          item_type: str(it.item_type, 'consultation'),
          description: str(it.description, 'Clinical service'),
          quantity: qty,
          unit_price: price,
          subtotal: sub,
          discount_amount: 0,
          tax_amount: 0,
          total_amount: sub,
        }
      })
      const total = items.reduce((s, it) => s + it.total_amount, 0) || 250
      const created = {
        uuid: nextUuid('90000000'),
        invoice_number: `INV-2026-${seqCounter += 1}`,
        patient: { uuid: patient.uuid, name: patient.name },
        status: 'pending',
        currency: 'USD',
        subtotal: total,
        discount_amount: 0,
        tax_amount: 0,
        total_amount: total,
        paid_amount: 0,
        balance_amount: total,
        items,
        payments: [],
        created_at: new Date().toISOString(),
      }
      ds.invoices.unshift(created)
      return envelope(created, 201)
    }
  }

  const invoiceActionMatch = path.match(/^\/billing\/invoices\/([^/]+)(?:\/([^/]+))?$/)
  if (invoiceActionMatch) {
    const [, uuid, action] = invoiceActionMatch
    const inv = ds.invoices.find((i) => i.uuid === uuid) ?? ds.invoices[0]!
    if (!action && method === 'GET') return envelope(inv)
    if (action === 'payments' || action === 'pay') {
      const amt = num(body.amount, num(inv.balance_amount))
      const newPaid = num(inv.paid_amount) + amt
      const newBal = Math.max(0, num(inv.total_amount) - newPaid)
      inv.paid_amount = newPaid
      inv.balance_amount = newBal
      inv.status = newBal === 0 ? 'paid' : 'partial'
      inv.payments = [
        ...(inv.payments ?? []),
        { uuid: nextUuid('91000000'), payment_number: `PAY-2026-${seqCounter += 1}`, payment_method: str(body.payment_method, 'card'), amount: amt, status: 'completed', paid_at: new Date().toISOString() },
      ]
      return envelope(inv)
    }
    if (action === 'void' || action === 'cancel') {
      inv.status = 'cancelled'
      inv.balance_amount = 0
      return envelope(inv)
    }
    return envelope(inv)
  }

  // ── Accounting ──────────────────────────────────────────────────────────
  if (path === '/accounting/accounts') {
    if (method === 'GET') return envelope(ds.accounts)
    if (method === 'POST') {
      const created = {
        uuid: nextUuid('92000000'),
        code: str(body.code, '5090'),
        name: str(body.name, 'New Account'),
        type: str(body.type, 'expense'),
        balance: num(body.balance, 0),
        is_active: true,
      }
      ds.accounts.push(created)
      return envelope(created, 201)
    }
  }
  if (path === '/accounting/journal-entries') {
    if (method === 'GET') return envelope(ds.journalEntries)
    if (method === 'POST') {
      const created = {
        uuid: nextUuid('93000000'),
        entry_number: `JE-2026-${seqCounter += 1}`,
        date: str(body.date, todayIso()),
        description: str(body.description, 'Manual journal entry'),
        status: 'posted',
        lines: [],
      }
      ds.journalEntries.unshift(created)
      return envelope(created, 201)
    }
  }
  if (path === '/accounting/periods') {
    return envelope(ds.accountingPeriods)
  }

  // ── Insurance ───────────────────────────────────────────────────────────
  if (path === '/insurance/dashboard') return envelope(buildInsuranceDashboard(ds))
  if (path === '/insurance/payers') {
    if (method === 'GET') return envelope(ds.payers)
    if (method === 'POST') {
      const created = {
        uuid: nextUuid('80000000'),
        code: str(body.code, `PAY-${ds.payers.length + 1}`),
        name: str(body.name, 'New Payer'),
        payer_type: str(body.payer_type, 'commercial'),
        contact_email: str(body.contact_email) || null,
        contact_phone: str(body.contact_phone) || null,
        status: 'active',
        payment_terms_days: num(body.payment_terms_days, 30),
        created_at: new Date().toISOString(),
      }
      ds.payers.unshift(created)
      return envelope(created, 201)
    }
  }
  if (path === '/insurance/plans') {
    if (method === 'GET') return envelope(ds.plans)
    if (method === 'POST') {
      const payer = ds.payers.find((p) => p.uuid === body.payer_uuid) ?? ds.payers[0]!
      const created = {
        uuid: nextUuid('81000000'),
        code: str(body.code, `PLN-${ds.plans.length + 1}`),
        name: str(body.name, 'New Insurance Plan'),
        payer_uuid: payer.uuid,
        payer_name: payer.name,
        plan_type: str(body.plan_type, 'ppo'),
        coverage_percentage: num(body.coverage_percentage, 85),
        deductible_amount: num(body.deductible_amount, 500),
        copay_amount: num(body.copay_amount, 25),
        status: 'active',
        created_at: new Date().toISOString(),
      }
      ds.plans.unshift(created)
      return envelope(created, 201)
    }
  }
  const patPolMatch = path.match(/^\/insurance\/patients\/([^/]+)\/insurance-policies$/)
  if (patPolMatch) {
    const pUuid = patPolMatch[1]
    if (method === 'GET') return envelope(ds.policies.filter((p) => p.patient_uuid === pUuid))
    if (method === 'POST') {
      const patient = ds.patients.find((p) => p.uuid === pUuid) ?? ds.patients[0]!
      const plan = ds.plans.find((p) => p.uuid === body.plan_uuid) ?? ds.plans[0]!
      const created = {
        uuid: nextUuid('82000000'),
        patient_uuid: patient.uuid,
        patient_name: patient.name,
        plan_uuid: plan.uuid,
        plan_name: plan.name,
        payer_uuid: plan.payer_uuid ?? null,
        payer_name: plan.payer_name ?? null,
        masked_member_number: '****9999',
        masked_policy_number: 'POL-****999',
        is_primary: true,
        status: 'active',
        verified_at: new Date().toISOString(),
      }
      ds.policies.unshift(created)
      return envelope(created, 201)
    }
  }
  if (path === '/insurance/pre-authorizations') {
    if (method === 'GET') return envelope(ds.preAuthorizations)
    if (method === 'POST') {
      const patient = ds.patients.find((p) => p.uuid === body.patient_uuid) ?? ds.patients[0]!
      const created = {
        uuid: nextUuid('83000000'),
        pre_authorization_number: `PA-2026-${seqCounter += 1}`,
        patient_uuid: patient.uuid,
        patient_name: patient.name,
        service_type: str(body.service_type, 'Outpatient Procedure'),
        requested_amount: num(body.requested_amount, 1200),
        approved_amount: null,
        requested_at: new Date().toISOString(),
        status: 'requested',
        created_at: new Date().toISOString(),
      }
      ds.preAuthorizations.unshift(created)
      return envelope(created, 201)
    }
  }
  const preAuthActionMatch = path.match(/^\/insurance\/pre-authorizations\/([^/]+)\/([^/]+)$/)
  if (preAuthActionMatch) {
    const [, uuid, action] = preAuthActionMatch
    const pa = ds.preAuthorizations.find((p) => p.uuid === uuid) ?? ds.preAuthorizations[0]!
    if (action === 'approve') {
      pa.status = 'approved'
      pa.approved_amount = pa.requested_amount
      pa.responded_at = new Date().toISOString()
    } else if (action === 'deny') {
      pa.status = 'denied'
      pa.responded_at = new Date().toISOString()
    }
    return envelope(pa)
  }
  if (path === '/insurance/claims') {
    if (method === 'GET') return envelope(ds.claims)
    if (method === 'POST') {
      const patient = ds.patients.find((p) => p.uuid === body.patient_uuid) ?? ds.patients[0]!
      const payer = ds.payers.find((p) => p.uuid === body.payer_uuid) ?? ds.payers[0]!
      const created = {
        uuid: nextUuid('84000000'),
        claim_number: `CLM-2026-${seqCounter += 1}`,
        patient_uuid: patient.uuid,
        patient_name: patient.name,
        payer_uuid: payer.uuid,
        payer_name: payer.name,
        status: 'submitted',
        total_claimed: num(body.total_claimed, 450),
        total_approved: 0,
        total_denied: 0,
        total_paid: 0,
        patient_responsibility: 45,
        submitted_at: new Date().toISOString(),
        created_at: new Date().toISOString(),
        lines: [],
        submissions: [],
      }
      ds.claims.unshift(created)
      return envelope(created, 201)
    }
  }
  const claimMatch = path.match(/^\/insurance\/claims\/([^/]+)(?:\/([^/]+))?$/)
  if (claimMatch) {
    const [, uuid, action] = claimMatch
    const claim = ds.claims.find((c) => c.uuid === uuid) ?? ds.claims[0]!
    if (action === 'submit') claim.status = 'submitted'
    if (action === 'adjudicate' || action === 'approve') {
      claim.status = 'approved'
      claim.total_approved = claim.total_claimed
      claim.adjudicated_at = new Date().toISOString()
    }
    if (action === 'close') claim.status = 'closed'
    return envelope(claim)
  }
  if (path === '/insurance/remittances') {
    if (method === 'GET') return envelope(ds.remittances)
    if (method === 'POST') {
      const payer = ds.payers.find((p) => p.uuid === body.payer_uuid) ?? ds.payers[0]!
      const amt = num(body.total_amount, 500)
      const created = {
        uuid: nextUuid('87000000'),
        remittance_number: `REM-2026-${seqCounter += 1}`,
        payer_uuid: payer.uuid,
        payer_name: payer.name,
        received_at: new Date().toISOString(),
        total_amount: amt,
        unapplied_amount: amt,
        status: 'received',
        reference: str(body.reference, 'ACH-DEMO'),
        created_at: new Date().toISOString(),
        lines: [],
      }
      ds.remittances.unshift(created)
      return envelope(created, 201)
    }
  }
  if (path.startsWith('/insurance/remittances/')) {
    const uuid = path.split('/')[3]
    const rem = ds.remittances.find((r) => r.uuid === uuid) ?? ds.remittances[0]!
    if (path.endsWith('/post') || path.endsWith('/apply')) {
      rem.status = 'posted'
      rem.unapplied_amount = 0
    }
    return envelope(rem)
  }
  if (path.startsWith('/insurance/policies/')) {
    return envelope({ eligible: true, checked_at: new Date().toISOString(), status: 'active' })
  }

  // ── Wards, Rooms, Beds, Admissions, Nursing, Maintenance ───────────────
  if (path === '/wards') return envelope(ds.wards)
  if (path === '/rooms') return envelope(ds.rooms)
  if (path === '/beds') return envelope(ds.beds)
  if (path === '/admissions') {
    if (method === 'GET') {
      const statusFilter = search.get('status')
      const list = statusFilter ? ds.admissions.filter((a) => a.status === statusFilter) : ds.admissions
      return envelope(list)
    }
    if (method === 'POST') {
      const patient = ds.patients.find((p) => p.id === num(body.patient_id)) ?? ds.patients[0]!
      const bed = ds.beds.find((b) => b.id === num(body.bed_id)) ?? ds.beds.find((b) => b.status === 'available')
      if (bed) bed.status = 'occupied'
      const nextId = ds.admissions.reduce((m, a) => Math.max(m, a.id), 0) + 1
      const created = {
        id: nextId,
        uuid: nextUuid('63000000'),
        admission_number: `ADM-2026-${seqCounter += 1}`,
        patient_id: patient.id ?? 1,
        patient_name: patient.name,
        patient_name_ar: patient.name_ar ?? null,
        patient_mrn: patient.medical_record_number ?? 'MRN-2026',
        attending_doctor_id: num(body.attending_doctor_id, 1),
        doctor_name: 'Dr. Claire Bennett',
        source: str(body.source, 'direct'),
        admission_type: str(body.admission_type, 'inpatient'),
        priority: str(body.priority, 'routine'),
        status: 'admitted' as const,
        admitted_at: new Date().toISOString(),
        expected_discharge_at: null,
        discharged_at: null,
        reason: str(body.reason, 'Inpatient observation'),
        diagnosis: str(body.diagnosis) || null,
        notes: str(body.notes) || null,
        active_bed_assignment: bed
          ? {
              id: seqCounter += 1,
              uuid: nextUuid('64000000'),
              admission_id: nextId,
              bed_id: bed.id,
              bed,
              assigned_at: new Date().toISOString(),
              released_at: null,
              assignment_type: 'initial',
              reason: 'Initial admission',
            }
          : null,
      }
      ds.admissions.unshift(created)
      return envelope(created, 201)
    }
  }

  const admSubMatch = path.match(/^\/admissions\/([^/]+)(?:\/(vitals|nursing-notes|care-plans|assign-bed|transfer|discharge))?$/)
  if (admSubMatch) {
    const [, uuid, sub] = admSubMatch
    const adm = ds.admissions.find((a) => a.uuid === uuid) ?? ds.admissions[0]!
    if (!sub) return envelope(adm)
    if (sub === 'vitals') {
      if (method === 'GET') return envelope(ds.nursingVitals.filter((v) => v.admission_id === adm.id))
      const created = {
        id: seqCounter += 1,
        uuid: nextUuid('65000000'),
        admission_id: adm.id,
        patient_id: adm.patient_id,
        recorded_by: 4,
        recorder_name: 'Nurse Rachel Kim',
        recorded_at: new Date().toISOString(),
        temperature: body.temperature != null ? num(body.temperature) : null,
        pulse: body.pulse != null ? num(body.pulse) : null,
        respiratory_rate: body.respiratory_rate != null ? num(body.respiratory_rate) : null,
        systolic_bp: body.systolic_bp != null ? num(body.systolic_bp) : null,
        diastolic_bp: body.diastolic_bp != null ? num(body.diastolic_bp) : null,
        oxygen_saturation: body.oxygen_saturation != null ? num(body.oxygen_saturation) : null,
        blood_glucose: body.blood_glucose != null ? num(body.blood_glucose) : null,
        pain_score: body.pain_score != null ? num(body.pain_score) : null,
        notes: str(body.notes) || null,
      }
      ds.nursingVitals.unshift(created)
      return envelope(created, 201)
    }
    if (sub === 'nursing-notes') {
      if (method === 'GET') return envelope(ds.nursingNotes.filter((n) => n.admission_id === adm.id))
      const created = {
        id: seqCounter += 1,
        uuid: nextUuid('66000000'),
        admission_id: adm.id,
        patient_id: adm.patient_id,
        author_id: 4,
        author_name: 'Nurse Rachel Kim',
        note_type: str(body.note_type, 'progress'),
        content: str(body.content, ''),
        recorded_at: new Date().toISOString(),
      }
      ds.nursingNotes.unshift(created)
      return envelope(created, 201)
    }
    if (sub === 'care-plans') {
      if (method === 'GET') return envelope(ds.carePlans.filter((c) => c.admission_id === adm.id))
      const created = {
        id: seqCounter += 1,
        uuid: nextUuid('67000000'),
        admission_id: adm.id,
        patient_id: adm.patient_id,
        title: str(body.title, 'Care Plan'),
        diagnosis_or_problem: str(body.diagnosis_or_problem, 'Clinical care'),
        goal: str(body.goal, 'Recovery'),
        interventions: str(body.interventions, 'Standard monitoring'),
        status: 'active' as const,
        started_at: new Date().toISOString(),
        completed_at: null,
        creator_name: 'Nurse Rachel Kim',
      }
      ds.carePlans.unshift(created)
      return envelope(created, 201)
    }
    if (sub === 'assign-bed' || sub === 'transfer') {
      const targetBed = ds.beds.find((b) => b.id === num(body.bed_id))
      if (targetBed) {
        if (adm.active_bed_assignment?.bed) adm.active_bed_assignment.bed.status = 'available'
        targetBed.status = 'occupied'
        adm.active_bed_assignment = {
          id: seqCounter += 1,
          uuid: nextUuid('64000000'),
          admission_id: adm.id,
          bed_id: targetBed.id,
          bed: targetBed,
          assigned_at: new Date().toISOString(),
          released_at: null,
          assignment_type: sub === 'transfer' ? 'transfer' : 'initial',
          reason: str(body.reason) || null,
        }
      }
      return envelope(adm)
    }
    if (sub === 'discharge') {
      adm.status = 'discharged'
      adm.discharged_at = new Date().toISOString()
      if (adm.active_bed_assignment?.bed_id) {
        const oldBed = ds.beds.find((b) => b.id === adm.active_bed_assignment?.bed_id)
        if (oldBed) oldBed.status = 'cleaning'
      }
      adm.active_bed_assignment = null
      return envelope(adm)
    }
  }

  const carePlanComplete = path.match(/^\/care-plans\/([^/]+)\/complete$/)
  if (carePlanComplete) {
    const cp = ds.carePlans.find((c) => c.uuid === carePlanComplete[1]) ?? ds.carePlans[0]!
    cp.status = 'completed'
    cp.completed_at = new Date().toISOString()
    return envelope(cp)
  }

  if (path === '/maintenance-requests') {
    if (method === 'GET') return envelope(ds.maintenanceRequests)
    if (method === 'POST') {
      const room = ds.rooms.find((r) => r.id === num(body.room_id))
      const created = {
        id: seqCounter += 1,
        uuid: nextUuid('68000000'),
        room_id: room?.id ?? null,
        room_name: room?.name ?? null,
        bed_id: body.bed_id ? num(body.bed_id) : null,
        bed_code: null,
        description: str(body.description, 'Room inspection requested'),
        priority: (['low', 'medium', 'high', 'urgent'].includes(str(body.priority)) ? str(body.priority) : 'medium') as 'low' | 'medium' | 'high' | 'urgent',
        status: 'requested' as const,
        requested_by: 4,
        requester_name: 'Nurse Rachel Kim',
        assigned_to: null,
        assignee_name: null,
        requested_at: new Date().toISOString(),
        scheduled_at: todayIso(),
        completed_at: null,
        completion_notes: null,
      }
      ds.maintenanceRequests.unshift(created)
      return envelope(created, 201)
    }
  }
  const maintAction = path.match(/^\/maintenance-requests\/([^/]+)\/(start|complete)$/)
  if (maintAction) {
    const [, uuid, action] = maintAction
    const req = ds.maintenanceRequests.find((m) => m.uuid === uuid) ?? ds.maintenanceRequests[0]!
    req.status = action === 'complete' ? 'completed' : 'in_progress'
    if (action === 'complete') req.completed_at = new Date().toISOString()
    return envelope(req)
  }

  // ── Procurement & Inventory ─────────────────────────────────────────────
  if (path === '/procurement/dashboard') {
    return envelope({
      active_suppliers: ds.suppliers.filter((s) => s.status === 'active').length,
      open_requisitions: ds.requisitions.filter((r) => r.status !== 'closed' && r.status !== 'cancelled').length,
      open_purchase_orders: ds.purchaseOrders.filter((p) => p.status !== 'received' && p.status !== 'cancelled').length,
      unpaid_supplier_invoices: 2,
    })
  }
  if (path === '/inventory/dashboard') {
    const lowStock = ds.inventoryItems.filter((it) => num(it.balance?.available) <= num(it.reorder_point)).length
    return envelope({
      warehouses: ds.warehouses.length,
      active_items: ds.inventoryItems.length,
      low_stock_items: lowStock,
      expiring_lots: 1,
      in_transit_transfers: 2,
    })
  }
  if (path === '/inventory/warehouses') return envelope(ds.warehouses)
  if (path === '/inventory/items') return envelope(ds.inventoryItems)
  if (path === '/procurement/suppliers') return envelope(ds.suppliers)
  if (path === '/procurement/purchase-orders') return envelope(ds.purchaseOrders)
  if (path === '/procurement/requisitions') {
    if (method === 'GET') return envelope(ds.requisitions)
    if (method === 'POST') {
      const wh = ds.warehouses.find((w) => w.uuid === body.warehouse_uuid) ?? ds.warehouses[0]!
      const rawLines = Array.isArray(body.lines) ? (body.lines as Array<Record<string, unknown>>) : []
      const created = {
        uuid: nextUuid('73000000'),
        requisition_number: `REQ-2026-${seqCounter += 1}`,
        department: str(body.department, 'Operations'),
        needed_by: str(body.needed_by, todayIso()),
        priority: str(body.priority, 'normal'),
        status: 'pending_approval',
        warehouse: { uuid: wh.uuid, name: wh.name, code: wh.code },
        lines: rawLines.map((ln) => {
          const item = ds.inventoryItems.find((i) => i.uuid === ln.item_uuid) ?? ds.inventoryItems[0]!
          return {
            uuid: nextUuid('73100000'),
            item: { uuid: item.uuid, name: item.name, sku: item.sku },
            requested_quantity: num(ln.quantity, 10),
            approved_quantity: null,
            unit: item.base_unit,
            estimated_unit_price: num(ln.estimated_unit_price, 25),
            justification: str(ln.justification) || null,
            status: 'pending',
          }
        }),
        created_at: new Date().toISOString(),
      }
      ds.requisitions.unshift(created)
      return envelope(created, 201)
    }
  }

  return envelope([])
}
