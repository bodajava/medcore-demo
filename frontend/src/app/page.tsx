'use client'

import { useEffect } from 'react'
import { useHydrated } from '@/hooks/use-hydrated'
import { QueryClient, QueryClientProvider } from '@tanstack/react-query'
import { useAppStore } from '@/store/app-store'
import { useT } from '@/lib/i18n'
import { AppSidebar } from '@/components/layout/sidebar'
import { AppHeader } from '@/components/layout/header'
import { DashboardPage } from '@/components/dashboard/dashboard-page'
import { PatientsPage } from '@/components/patients/patients-page'
import { PatientDetailPage } from '@/components/patients/patient-detail-page'
import { AppointmentsPage } from '@/components/appointments/appointments-page'
import { DoctorsPage } from '@/components/doctors/doctors-page'
import { DoctorDetailPage } from '@/components/doctors/doctor-detail-page'
import { PrescriptionsPage } from '@/components/prescriptions/prescriptions-page'
import { LaboratoryPage } from '@/components/laboratory/laboratory-page'
import { PharmacyPage } from '@/components/pharmacy/pharmacy-page'
import { ProcurementPage } from '@/components/procurement/procurement-page'
import { BillingPage } from '@/components/billing/billing-page'
import { InsurancePage } from '@/components/insurance/insurance-page'
import { RoomsPage } from '@/components/rooms/rooms-page'
import { NursingPage } from '@/components/nursing/nursing-page'
import { HRPage } from '@/components/hr/hr-page'
import { CRMPage } from '@/components/crm/crm-page'
import { AccountingPage } from '@/components/accounting/accounting-page'
import { ReportsPage } from '@/components/reports/reports-page'
import { AIAssistantPage } from '@/components/ai-assistant/ai-assistant-page'
import { SettingsPage } from '@/components/settings/settings-page'
import { NotificationsPage } from '@/components/notifications/notifications-page'
import { ProfilePage } from '@/components/profile/profile-page'
import { TelemedicinePage } from '@/components/telemedicine/telemedicine-page'
import { PatientRegistrationDialog } from '@/components/dialogs/patient-registration-dialog'
import { NewAppointmentDialog } from '@/components/dialogs/new-appointment-dialog'
import { LabOrderDialog } from '@/components/dialogs/lab-order-dialog'
import { NewPrescriptionDialog } from '@/components/dialogs/new-prescription-dialog'
import { NewInvoiceDialog } from '@/components/dialogs/new-invoice-dialog'
import { PharmacyReorderDialog } from '@/components/dialogs/pharmacy-reorder-dialog'
import { CommandPalette } from '@/components/layout/command-palette'
import { PageBreadcrumb } from '@/components/layout/page-breadcrumb'
import { LoginPage } from '@/components/auth/login-page'
import { PatientPortalPage } from '@/components/patient-portal/patient-portal-page'
import { motion } from 'framer-motion'
import { Toaster } from '@/components/ui/sonner'
import { IS_DEMO_MODE, DEMO_BANNER_TEXT, DEMO_BANNER_TEXT_AR } from '@/lib/demo-mode'
import { UserRound } from 'lucide-react'



const pageComponents: Record<string, React.ComponentType> = {
  'dashboard': DashboardPage,
  'patients': PatientsPage,
  'patient-detail': PatientDetailPage,
  'appointments': AppointmentsPage,
  'doctors': DoctorsPage,
  'doctor-detail': DoctorDetailPage,
  'prescriptions': PrescriptionsPage,
  'laboratory': LaboratoryPage,
  'pharmacy': PharmacyPage,
  'procurement': ProcurementPage,
  'billing': BillingPage,
  'insurance': InsurancePage,
  'rooms': RoomsPage,
  'nursing': NursingPage,
  'hr': HRPage,
  'crm': CRMPage,
  'accounting': AccountingPage,
  'reports': ReportsPage,
  'ai-assistant': AIAssistantPage,
  'settings': SettingsPage,
  'notifications': NotificationsPage,
  'profile': ProfilePage,
  'telemedicine': TelemedicinePage,
}

const queryClient = new QueryClient({
  defaultOptions: {
    queries: {
      staleTime: 30 * 1000,
      retry: 1,
    },
  },
})

export default function Home() {
  const { currentPage, sidebarOpen, language, dir, sessionState, currentUser, loginPage, resolveSession, switchDemoPortal, patientDialogOpen, appointmentDialogOpen, labOrderDialogOpen, prescriptionDialogOpen, invoiceDialogOpen, reorderDialogOpen, commandPaletteOpen, closePatientDialog, closeAppointmentDialog, closeLabOrderDialog, closePrescriptionDialog, closeInvoiceDialog, closeReorderDialog, openCommandPalette, closeCommandPalette } = useAppStore()
  // Expose store on window for E2E testing
  useEffect(() => {
    if (typeof window !== 'undefined') {
      (window as unknown as { useAppStore: typeof useAppStore }).useAppStore = useAppStore
    }
  }, [])

  const t = useT()

  // Gate rendering until hydration: the persisted language is only known on the client
  const mounted = useHydrated()

  // Sync document dir/lang whenever locale changes (separate from mount detection)
  useEffect(() => {
    document.documentElement.dir = dir
    document.documentElement.lang = language
  }, [dir, language])

  // Resolve the real Laravel Sanctum session once on startup
  useEffect(() => {
    void resolveSession()
  }, [resolveSession])

  // Keyboard shortcut: Ctrl+K / Cmd+K opens command palette
  useEffect(() => {
    const handleKeyDown = (e: KeyboardEvent) => {
      if ((e.ctrlKey || e.metaKey) && e.key === 'k') {
        e.preventDefault()
        openCommandPalette()
      }
    }
    window.addEventListener('keydown', handleKeyDown)
    return () => window.removeEventListener('keydown', handleKeyDown)
  }, [openCommandPalette])

  const PageComponent = pageComponents[currentPage] || DashboardPage

  if (sessionState === 'loading') {
    return (
      <QueryClientProvider client={queryClient}>
        <div className="min-h-screen flex items-center justify-center bg-background">
          <div className="flex flex-col items-center gap-3">
            <div className="w-10 h-10 rounded-xl gradient-brand flex items-center justify-center shadow-sm">
              <span className="text-white font-bold">M</span>
            </div>
            <p className="text-sm text-muted-foreground">{mounted ? t('session.checking') : null}</p>
          </div>
        </div>
      </QueryClientProvider>
    )
  }

  // Show login page if the real session is not authenticated (never in demo mode)
  if (!IS_DEMO_MODE && (loginPage || sessionState === 'unauthenticated')) {
    return (
      <QueryClientProvider client={queryClient}>
        <LoginPage />
      </QueryClientProvider>
    )
  }

  if (currentUser?.role === 'patient') {
    return (
      <QueryClientProvider client={queryClient}>
        <PatientPortalPage />
      </QueryClientProvider>
    )
  }

  return (
    <QueryClientProvider client={queryClient}>
      <div className="min-h-screen bg-background">
        <AppSidebar />
        <motion.main
          initial={false}
          className={`min-h-screen min-w-0 flex flex-col overflow-x-hidden transition-[margin] duration-300 ease-in-out ${
            sidebarOpen ? 'lg:ms-[272px]' : 'lg:ms-[72px]'
          }`}
        >
          <AppHeader />
          {IS_DEMO_MODE && (
            <div className="border-b border-[#038387]/20 bg-[#038387]/8 px-4 py-1.5 text-xs text-foreground flex flex-wrap items-center justify-between gap-2">
              <div className="flex items-center gap-2">
                <span className="inline-block h-2 w-2 rounded-full bg-[#038387]" />
                <span className="font-medium">
                  {language === 'ar' ? DEMO_BANNER_TEXT_AR : DEMO_BANNER_TEXT}
                </span>
              </div>
              <button
                type="button"
                onClick={() => switchDemoPortal('patient')}
                className="inline-flex items-center gap-1.5 rounded-md border border-[#038387]/30 bg-background/80 px-2.5 py-0.5 text-[11px] font-medium text-[#038387] hover:bg-[#038387]/10 transition-colors cursor-pointer"
              >
                <UserRound className="w-3 h-3" />
                {language === 'ar' ? 'معاينة بوابة المريض' : 'Open Patient Portal'}
              </button>
            </div>
          )}
          <motion.div
            key={currentPage}
            initial={{ opacity: 0, y: 8 }}
            animate={{ opacity: 1, y: 0 }}
            transition={{ duration: 0.2 }}
            className="flex-1 p-4 md:p-6 min-w-0 w-full flex flex-col"
          >
            <PageBreadcrumb />
            <PageComponent />
          </motion.div>

          {/* Footer */}
          <footer className="border-t border-border/50 bg-card/30 backdrop-blur-sm px-6 py-3">
            <div className="flex items-center justify-between text-xs text-muted-foreground">
              <div className="flex items-center gap-2">
                <div className="w-5 h-5 rounded-md gradient-brand flex items-center justify-center shadow-sm">
                  <span className="text-white text-[8px] font-bold">M</span>
                </div>
                <span>MedCore ERP v1.0 — {t('app.tagline')}</span>
              </div>
              <div className="flex items-center gap-3">
                <span>{t('footer.builtBy')} <span className="font-semibold text-gradient-brand">idiibi</span></span>
                <span className="hidden sm:inline">·</span>
                <span className="hidden sm:inline">© {new Date().getFullYear()}</span>
              </div>
            </div>
          </footer>
        </motion.main>

        {/* Global Dialogs */}
        <PatientRegistrationDialog open={patientDialogOpen} onOpenChange={(v) => { if (!v) closePatientDialog(); else useAppStore.getState().openPatientDialog() }} />
        <NewAppointmentDialog open={appointmentDialogOpen} onOpenChange={(v) => { if (!v) closeAppointmentDialog(); else useAppStore.getState().openAppointmentDialog() }} />
        <LabOrderDialog open={labOrderDialogOpen} onOpenChange={(v) => { if (!v) closeLabOrderDialog(); else useAppStore.getState().openLabOrderDialog() }} />
        <NewPrescriptionDialog open={prescriptionDialogOpen} onOpenChange={(v) => { if (!v) closePrescriptionDialog(); else useAppStore.getState().openPrescriptionDialog() }} />
        <NewInvoiceDialog open={invoiceDialogOpen} onOpenChange={(v) => { if (!v) closeInvoiceDialog(); else useAppStore.getState().openInvoiceDialog() }} />
        <PharmacyReorderDialog open={reorderDialogOpen} onOpenChange={(v) => { if (!v) closeReorderDialog(); else useAppStore.getState().openReorderDialog() }} />

        {/* Command Palette */}
        <CommandPalette open={commandPaletteOpen} onOpenChange={(v) => { if (v) openCommandPalette(); else closeCommandPalette() }} />
      </div>
    </QueryClientProvider>
  )
}
