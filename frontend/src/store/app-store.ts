import { create } from 'zustand'
import { persist, createJSONStorage, type StateStorage } from 'zustand/middleware'
import { toast } from 'sonner'
import { IS_DEMO_MODE } from '@/lib/demo-mode'
import { ALL_DEMO_PERMISSIONS, DEMO_BRANCHES, DEMO_COMPANY, DEMO_IDS } from '@/lib/demo/medcore-dataset'

const noopStorage: StateStorage = {
  getItem: () => null,
  setItem: () => {},
  removeItem: () => {},
}

const safeBrowserStorage: StateStorage = {
  getItem: (name) => {
    if (typeof window === 'undefined') return null
    try {
      return window.localStorage.getItem(name)
    } catch {
      return null
    }
  },
  setItem: (name, value) => {
    if (typeof window === 'undefined') return
    try {
      window.localStorage.setItem(name, value)
    } catch {
      // ignore storage errors in restricted contexts
    }
  },
  removeItem: (name) => {
    if (typeof window === 'undefined') return
    try {
      window.localStorage.removeItem(name)
    } catch {
      // ignore storage errors in restricted contexts
    }
  },
}

export type PageKey =
  | 'dashboard'
  | 'patients'
  | 'patient-detail'
  | 'appointments'
  | 'doctors'
  | 'doctor-detail'
  | 'prescriptions'
  | 'laboratory'
  | 'pharmacy'
  | 'procurement'
  | 'billing'
  | 'insurance'
  | 'rooms'
  | 'nursing'
  | 'hr'
  | 'crm'
  | 'accounting'
  | 'reports'
  | 'ai-assistant'
  | 'telemedicine'
  | 'settings'
  | 'notifications'
  | 'profile'

export interface CurrentUser {
  id: string
  email: string
  name: string
  nameAr?: string
  phone?: string
  role: string
  avatar?: string
  permissions: string[]
}

export interface ActiveCompany {
  uuid: string
  code: string
  name: string
  name_ar: string | null
  status: string | null
}

export type SessionState = 'loading' | 'authenticated' | 'unauthenticated'

export interface AuthEnvelope {
  user: {
    uuid: string
    name: string
    name_ar: string | null
    email: string
    phone: string | null
    status: string | null
    locale: string | null
    timezone: string | null
    last_login_at: string | null
  }
  roles: string[]
  companies: Array<{ uuid: string; code: string; name: string; name_ar: string | null; status: string | null }>
  active_company: { uuid: string; code: string; name: string; name_ar: string | null; status: string | null } | null
  branches: Array<{ uuid: string; code: string; name: string; name_ar: string | null; is_main: boolean; status: string | null }>
  active_branch: { uuid: string; code: string; name: string; is_main: boolean } | null
  permissions: string[]
}

export function mapAuthUser(data: AuthEnvelope): CurrentUser {
  const roles = Array.isArray(data.roles) ? data.roles : []
  const permissions = Array.isArray(data.permissions) ? data.permissions : []

  const user: CurrentUser = {
    id: data.user.uuid,
    email: data.user.email,
    name: data.user.name,
    role: roles[0] ?? 'staff',
    permissions,
  }
  if (data.user.name_ar !== null && data.user.name_ar !== undefined) {
    user.nameAr = data.user.name_ar
  }
  if (data.user.phone !== null && data.user.phone !== undefined) {
    user.phone = data.user.phone
  }

  return user
}

export function getDemoUser(): CurrentUser {
  return {
    id: DEMO_IDS.users.admin,
    email: 'claire.bennett@riversidehealth.example',
    name: 'Dr. Claire Bennett',
    nameAr: 'د. كلير بينيت',
    phone: '+1 (312) 555-0201',
    role: 'admin',
    permissions: ALL_DEMO_PERMISSIONS,
  }
}

export function getDemoPatientUser(): CurrentUser {
  return {
    id: DEMO_IDS.users.patient,
    email: 'hannah.caldwell@example.com',
    name: 'Hannah Caldwell',
    nameAr: 'هانا كالدويل',
    phone: '+1 (312) 555-0141',
    role: 'patient',
    permissions: ['patient_portal.view'],
  }
}

export function shouldUseDemoMode(): boolean {
  return IS_DEMO_MODE
}

export interface AppState {
  currentPage: PageKey
  selectedPatientId: string | null
  selectedDoctorId: string | null
  sidebarOpen: boolean
  language: 'en' | 'ar'
  dir: 'ltr' | 'rtl'
  // Auth
  sessionState: SessionState
  currentUser: CurrentUser | null
  loginPage: boolean
  activeCompany: ActiveCompany | null
  activeBranchUuid: string | null
  branches: Array<{ uuid: string; name: string }>
  // Dialogs
  patientDialogOpen: boolean
  appointmentDialogOpen: boolean
  labOrderDialogOpen: boolean
  prescriptionDialogOpen: boolean
  // Command Palette
  commandPaletteOpen: boolean
  invoiceDialogOpen: boolean
  reorderDialogOpen: boolean
  // Actions
  setCurrentPage: (page: PageKey) => void
  setSelectedPatientId: (id: string | null) => void
  setSelectedDoctorId: (id: string | null) => void
  setSidebarOpen: (open: boolean) => void
  toggleSidebar: () => void
  setLanguage: (lang: 'en' | 'ar') => void
  // Auth actions
  resolveSession: () => Promise<void>
  login: (user: CurrentUser) => void
  logout: () => Promise<void>
  setLoginPage: (v: boolean) => void
  switchDemoPortal: (role: 'admin' | 'patient') => void
  // Dialog actions
  openPatientDialog: () => void
  closePatientDialog: () => void
  openAppointmentDialog: () => void
  closeAppointmentDialog: () => void
  openLabOrderDialog: () => void
  closeLabOrderDialog: () => void
  openPrescriptionDialog: () => void
  closePrescriptionDialog: () => void
  openInvoiceDialog: () => void
  closeInvoiceDialog: () => void
  openReorderDialog: () => void
  closeReorderDialog: () => void
  openCommandPalette: () => void
  closeCommandPalette: () => void
}

export const useAppStore = create<AppState>()(
  persist(
    (set) => ({
      currentPage: 'dashboard',
      selectedPatientId: null,
      selectedDoctorId: null,
      sidebarOpen: true,
      language: 'en',
      dir: 'ltr',
      // Auth - resolved from the real Laravel Sanctum session on startup (or instant demo session when NEXT_PUBLIC_DEMO_MODE=true)
      sessionState: 'loading',
      currentUser: null,
      loginPage: false,
      activeCompany: null,
      activeBranchUuid: null,
      branches: [],
      // Dialogs
      patientDialogOpen: false,
      appointmentDialogOpen: false,
      labOrderDialogOpen: false,
      prescriptionDialogOpen: false,
      invoiceDialogOpen: false,
      reorderDialogOpen: false,
      // Actions
      setCurrentPage: (page) => set({ currentPage: page }),
      setSelectedPatientId: (id) => set({ selectedPatientId: id }),
      setSelectedDoctorId: (id) => set({ selectedDoctorId: id }),
      setSidebarOpen: (open) => set({ sidebarOpen: open }),
      toggleSidebar: () => set((state) => ({ sidebarOpen: !state.sidebarOpen })),
      setLanguage: (lang) => set({ language: lang, dir: lang === 'ar' ? 'rtl' : 'ltr' }),
      // Auth actions
      resolveSession: async () => {
        const applyDemoSession = (role: 'admin' | 'patient' = 'admin') => {
          set({
            sessionState: 'authenticated',
            currentUser: role === 'patient' ? getDemoPatientUser() : getDemoUser(),
            loginPage: false,
            activeCompany: {
              uuid: DEMO_COMPANY.uuid,
              code: DEMO_COMPANY.code,
              name: DEMO_COMPANY.name,
              name_ar: DEMO_COMPANY.name_ar,
              status: DEMO_COMPANY.status,
            },
            activeBranchUuid: DEMO_BRANCHES[0]!.uuid,
            branches: DEMO_BRANCHES.map((b) => ({ uuid: b.uuid, name: b.name })),
          })
        }

        if (shouldUseDemoMode()) {
          const isPatientPortalParam =
            typeof window !== 'undefined' &&
            (window.location.pathname.startsWith('/patient-portal') ||
              new URLSearchParams(window.location.search).get('portal') === 'patient')
          applyDemoSession(isPatientPortalParam ? 'patient' : 'admin')
          return
        }

        try {
          const res = await fetch('/api/auth/me', { credentials: 'include' })
          if (!res.ok) {
            set({ sessionState: 'unauthenticated', currentUser: null, loginPage: true, activeCompany: null })
            return
          }
          const json = (await res.json()) as { success?: boolean; data?: AuthEnvelope }
          if (!json?.success || json.data === undefined) {
            set({ sessionState: 'unauthenticated', currentUser: null, loginPage: true, activeCompany: null })
            return
          }

          let envelope = json.data
          if ((envelope.active_company === null || envelope.active_branch === null) && envelope.companies.length > 0) {
            const companyUuid = envelope.active_company?.uuid ?? envelope.companies[0]?.uuid
            const branchUuid = envelope.active_branch?.uuid ?? envelope.branches[0]?.uuid
            if (companyUuid === undefined) {
              throw new Error('Authenticated user has no resolvable company context')
            }
            const contextPayload = {
              company_uuid: companyUuid,
              ...(branchUuid ? { branch_uuid: branchUuid } : {}),
            }
            await fetch('/api/auth/context', {
              method: 'PUT',
              headers: { 'Content-Type': 'application/json' },
              body: JSON.stringify(contextPayload),
              credentials: 'include',
            })
            const refreshed = await fetch('/api/auth/me', { credentials: 'include' })
            const refreshedJson = (await refreshed.json().catch(() => null)) as {
              success?: boolean
              data?: AuthEnvelope
            } | null
            if (refreshed.ok && refreshedJson?.success && refreshedJson.data !== undefined) {
              envelope = refreshedJson.data
            }
          }

          set({
            sessionState: 'authenticated',
            currentUser: mapAuthUser(envelope),
            loginPage: false,
            activeCompany: envelope.active_company ?? envelope.companies?.[0] ?? null,
            activeBranchUuid: envelope.active_branch?.uuid ?? null,
            branches: (envelope.branches ?? []).map((b) => ({ uuid: b.uuid, name: b.name })),
          })
        } catch {
          set({ sessionState: 'unauthenticated', currentUser: null, loginPage: true, activeCompany: null })
        }
      },
      login: (user) => set({ sessionState: 'authenticated', currentUser: user, loginPage: false }),
      logout: async () => {
        if (IS_DEMO_MODE) {
          toast.info('This is a live demo — sign out is disabled.')
          return
        }
        try {
          await fetch('/api/auth/logout', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            credentials: 'include',
          })
        } catch {
          // local state is cleared regardless of network errors
        } finally {
          set({ sessionState: 'unauthenticated', currentUser: null, loginPage: true, activeCompany: null })
        }
      },
      setLoginPage: (v) => {
        if (IS_DEMO_MODE && v) return
        set({ loginPage: v })
      },
      switchDemoPortal: (role) => {
        if (!IS_DEMO_MODE) return
        set({
          sessionState: 'authenticated',
          currentUser: role === 'patient' ? getDemoPatientUser() : getDemoUser(),
          loginPage: false,
          currentPage: 'dashboard',
        })
      },
      // Dialog actions
      openPatientDialog: () => set({ patientDialogOpen: true }),
      closePatientDialog: () => set({ patientDialogOpen: false }),
      openAppointmentDialog: () => set({ appointmentDialogOpen: true }),
      closeAppointmentDialog: () => set({ appointmentDialogOpen: false }),
      openLabOrderDialog: () => set({ labOrderDialogOpen: true }),
      closeLabOrderDialog: () => set({ labOrderDialogOpen: false }),
      openPrescriptionDialog: () => set({ prescriptionDialogOpen: true }),
      closePrescriptionDialog: () => set({ prescriptionDialogOpen: false }),
      openInvoiceDialog: () => set({ invoiceDialogOpen: true }),
      closeInvoiceDialog: () => set({ invoiceDialogOpen: false }),
      openReorderDialog: () => set({ reorderDialogOpen: true }),
      closeReorderDialog: () => set({ reorderDialogOpen: false }),
      commandPaletteOpen: false,
      openCommandPalette: () => set({ commandPaletteOpen: true }),
      closeCommandPalette: () => set({ commandPaletteOpen: false }),
    }),
    {
      name: 'medcore-ui',
      partialize: (state) => ({ language: state.language, dir: state.dir }),
      storage: createJSONStorage(() => (typeof window === 'undefined' ? noopStorage : safeBrowserStorage)),
    },
  ),
)
