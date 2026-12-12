import { z } from 'zod'

/**
 * Contracts for the home dashboard aggregate endpoint.
 * Mirrors the payload produced by App\Services\Dashboard\HomeDashboardService.
 */

export const dashboardKpisSchema = z.object({
  today_patients: z.number(),
  today_appointments: z.number(),
  today_revenue: z.number(),
  outstanding_bills: z.number(),
  bed_occupancy: z.number(),
  avg_wait_time: z.number(),
  insurance_claims: z.number(),
  lab_tests_today: z.number(),
  monthly_growth: z.number(),
})

export const dashboardTrendsSchema = z.object({
  today_patients: z.array(z.number()),
  today_appointments: z.array(z.number()),
  today_revenue: z.array(z.number()),
  outstanding_bills: z.array(z.number()),
  bed_occupancy: z.array(z.number()),
  lab_tests: z.array(z.number()),
  insurance_claims: z.array(z.number()),
  avg_wait_time: z.array(z.number()),
})

export const dashboardAppointmentSchema = z.object({
  uuid: z.string(),
  patient_uuid: z.string().nullable().optional(),
  patient_name: z.string(),
  patient_name_ar: z.string().nullable().optional(),
  doctor_name: z.string(),
  doctor_specialty: z.string(),
  start_at: z.string(),
  duration_minutes: z.number(),
  status: z.string(),
  type: z.string(),
})

export const dashboardCriticalPatientSchema = z.object({
  uuid: z.string().nullable(),
  name: z.string(),
  name_ar: z.string().nullable().optional(),
  room_label: z.string(),
})

export const dashboardStaffSchema = z.object({
  uuid: z.string(),
  name: z.string(),
  name_ar: z.string().nullable().optional(),
  specialty: z.string(),
  status: z.string(),
})

export const dashboardWeeklyPointSchema = z.object({
  day_key: z.string(),
  revenue: z.number(),
  expenses: z.number(),
})

export const dashboardMonthlyPointSchema = z.object({
  month: z.string(),
  revenue: z.number(),
  expenses: z.number(),
})

export const dashboardDepartmentSchema = z.object({
  department: z.string(),
  value: z.number(),
})

export const dashboardBedSchema = z.object({
  uuid: z.string(),
  room_label: z.string(),
  status: z.string(),
  patient_name: z.string().nullable().optional(),
})

export const dashboardAlertSchema = z.object({
  kind: z.string(),
  severity: z.string(),
  item: z.string().optional(),
  name: z.string().optional(),
  test: z.string().optional(),
  units: z.number().nullable().optional(),
  months: z.number().nullable().optional(),
  date: z.string().nullable().optional(),
  created_at: z.string(),
})

export const dashboardActivitySchema = z.object({
  kind: z.string(),
  name: z.string().optional(),
  test: z.string().nullable().optional(),
  amount: z.number().nullable().optional(),
  rx_id: z.string().nullable().optional(),
  room: z.string().nullable().optional(),
  department: z.string().nullable().optional(),
  reason: z.string().nullable().optional(),
  created_at: z.string(),
})

export const dashboardVisitsPointSchema = z.object({
  day_key: z.string(),
  patients: z.number(),
  emergency: z.number(),
})

export const dashboardDemographicsSchema = z.object({
  male: z.number(),
  female: z.number(),
  pediatric: z.number(),
  senior: z.number(),
  total: z.number(),
})

export const dashboardPatientFlowSchema = z.object({
  checkin: z.number(),
  triage: z.number(),
  consultation: z.number(),
  lab: z.number(),
  treatment: z.number(),
  discharge: z.number(),
})

export const dashboardPendingTasksSchema = z.object({
  review_results: z.number(),
  pending_prescriptions: z.number(),
  today_pending: z.number(),
  maintenance: z.number(),
})

export const dashboardQuickStatsSchema = z.object({
  active_users: z.number(),
  open_invoices: z.number(),
  pending_lab_orders: z.number(),
  maintenance_requests: z.number(),
})

export const homeDashboardSchema = z.object({
  kpis: dashboardKpisSchema,
  kpi_trends: dashboardTrendsSchema,
  appointments: z.array(dashboardAppointmentSchema),
  critical_patients: z.array(dashboardCriticalPatientSchema),
  staff_on_duty: z.object({
    list: z.array(dashboardStaffSchema),
    counts: z.object({
      available: z.number(),
      busy: z.number(),
      offline: z.number(),
    }),
  }),
  weekly_revenue_expenses: z.array(dashboardWeeklyPointSchema),
  monthly_revenue: z.array(dashboardMonthlyPointSchema),
  department_distribution: z.array(dashboardDepartmentSchema),
  bed_grid: z.array(dashboardBedSchema),
  alerts: z.array(dashboardAlertSchema),
  live_activities: z.array(dashboardActivitySchema),
  weekly_visits: z.array(dashboardVisitsPointSchema),
  demographics: dashboardDemographicsSchema,
  patient_flow: dashboardPatientFlowSchema,
  pending_tasks: dashboardPendingTasksSchema,
  quick_stats: dashboardQuickStatsSchema,
})

export type HomeDashboard = z.infer<typeof homeDashboardSchema>
export type DashboardKpis = z.infer<typeof dashboardKpisSchema>
export type DashboardAppointment = z.infer<typeof dashboardAppointmentSchema>
export type DashboardAlert = z.infer<typeof dashboardAlertSchema>
export type DashboardActivity = z.infer<typeof dashboardActivitySchema>
