import type { QueryClient } from '@tanstack/react-query'

export const patientKeys = {
  all: ['patients'] as const,
  detail: (uuid: string) => [...patientKeys.all, uuid] as const,
}
export const doctorKeys = {
  all: ['doctors'] as const,
  detail: (uuid: string) => [...doctorKeys.all, uuid] as const,
}
export const appointmentKeys = {
  all: ['appointments'] as const,
  detail: (uuid: string) => [...appointmentKeys.all, uuid] as const,
}
export const billingKeys = {
  invoices: ['billing', 'invoices'] as const,
}
export const insuranceKeys = {
  dashboard: ['insurance', 'dashboard'] as const,
  payers: ['insurance', 'payers'] as const,
  payerDetail: (uuid: string) => [...insuranceKeys.payers, uuid] as const,
  plans: ['insurance', 'plans'] as const,
  planDetail: (uuid: string) => [...insuranceKeys.plans, uuid] as const,
  policies: ['insurance', 'policies'] as const,
  policyDetail: (uuid: string) => [...insuranceKeys.policies, uuid] as const,
  preAuthorizations: ['insurance', 'pre-authorizations'] as const,
  preAuthorizationDetail: (uuid: string) => [...insuranceKeys.preAuthorizations, uuid] as const,
  claims: ['insurance', 'claims'] as const,
  claimDetail: (uuid: string) => [...insuranceKeys.claims, uuid] as const,
  remittances: ['insurance', 'remittances'] as const,
  remittanceDetail: (uuid: string) => [...insuranceKeys.remittances, uuid] as const,
}
export const laboratoryKeys = {
  labOrders: ['laboratory', 'lab-orders'] as const,
  labTests: ['laboratory', 'lab-tests'] as const,
}
export const pharmacyKeys = {
  prescriptions: ['pharmacy', 'prescriptions'] as const,
  medications: ['pharmacy', 'medications'] as const,
}
export const medicationCatalogKeys = {
  all: ['pharmacy', 'catalog'] as const,
  sectors: ['pharmacy', 'catalog', 'sectors'] as const,
  imports: ['pharmacy', 'imports'] as const,
  importDetail: (uuid: string) => [...medicationCatalogKeys.imports, uuid] as const,
  importProgress: (uuid: string) => ['pharmacy', 'imports', uuid, 'progress'] as const,
  importErrors: (uuid: string) => ['pharmacy', 'imports', uuid, 'errors'] as const,
}

export function invalidateCatalog(qc: QueryClient): void {
  invalidateQuery(qc, medicationCatalogKeys.all)
  invalidateQuery(qc, medicationCatalogKeys.sectors)
}

export function invalidateImportJob(qc: QueryClient, uuid: string): void {
  invalidateQuery(qc, medicationCatalogKeys.imports)
  invalidateQuery(qc, medicationCatalogKeys.importDetail(uuid))
  invalidateQuery(qc, medicationCatalogKeys.importProgress(uuid))
  invalidateQuery(qc, medicationCatalogKeys.importErrors(uuid))
}

export function invalidateQuery(qc: QueryClient, queryKey: readonly unknown[]): void {
  void qc.invalidateQueries({ queryKey })
}

export function invalidateFinancialClinical(qc: QueryClient): void {
  invalidateQuery(qc, billingKeys.invoices)
  invalidateQuery(qc, laboratoryKeys.labOrders)
  invalidateQuery(qc, pharmacyKeys.prescriptions)
  invalidateQuery(qc, laboratoryKeys.labTests)
}

export function invalidateInsurance(qc: QueryClient): void {
  invalidateQuery(qc, insuranceKeys.dashboard)
  invalidateQuery(qc, insuranceKeys.payers)
  invalidateQuery(qc, insuranceKeys.plans)
  invalidateQuery(qc, insuranceKeys.policies)
  invalidateQuery(qc, insuranceKeys.preAuthorizations)
  invalidateQuery(qc, insuranceKeys.claims)
  invalidateQuery(qc, insuranceKeys.remittances)
}

export function invalidateInsuranceClaim(qc: QueryClient, uuid: string): void {
  invalidateQuery(qc, insuranceKeys.claims)
  invalidateQuery(qc, insuranceKeys.claimDetail(uuid))
  invalidateQuery(qc, insuranceKeys.dashboard)
}

export function invalidateInsuranceRemittance(qc: QueryClient, uuid: string): void {
  invalidateQuery(qc, insuranceKeys.remittances)
  invalidateQuery(qc, insuranceKeys.remittanceDetail(uuid))
  invalidateQuery(qc, insuranceKeys.claims)
  invalidateQuery(qc, insuranceKeys.dashboard)
}

export function invalidateClinical(qc: QueryClient): void {
  invalidateQuery(qc, appointmentKeys.all)
  invalidateQuery(qc, patientKeys.all)
  invalidateQuery(qc, doctorKeys.all)
}

export const roomsNursingKeys = {
  wards: ['wards'] as const,
  rooms: ['rooms'] as const,
  beds: ['beds'] as const,
  admissions: ['admissions'] as const,
  vitals: (admissionUuid: string) => ['vitals', admissionUuid] as const,
  nursingNotes: (admissionUuid: string) => ['nursing-notes', admissionUuid] as const,
  carePlans: (admissionUuid?: string) => (admissionUuid ? (['care-plans', admissionUuid] as const) : (['care-plans'] as const)),
  maintenanceRequests: ['maintenance-requests'] as const,
}

export function invalidateAdmissionWorkflow(qc: QueryClient): void {
  invalidateQuery(qc, roomsNursingKeys.admissions)
  invalidateQuery(qc, roomsNursingKeys.rooms)
  invalidateQuery(qc, roomsNursingKeys.beds)
}

export function invalidateVitals(qc: QueryClient, admissionUuid: string): void {
  invalidateQuery(qc, roomsNursingKeys.vitals(admissionUuid))
  invalidateQuery(qc, roomsNursingKeys.admissions)
}

export function invalidateNursingNotes(qc: QueryClient, admissionUuid: string): void {
  invalidateQuery(qc, roomsNursingKeys.nursingNotes(admissionUuid))
}

export function invalidateCarePlans(qc: QueryClient, admissionUuid?: string): void {
  invalidateQuery(qc, roomsNursingKeys.carePlans(admissionUuid))
}

export function invalidateMaintenance(qc: QueryClient): void {
  invalidateQuery(qc, roomsNursingKeys.maintenanceRequests)
  invalidateQuery(qc, roomsNursingKeys.rooms)
  invalidateQuery(qc, roomsNursingKeys.beds)
}
