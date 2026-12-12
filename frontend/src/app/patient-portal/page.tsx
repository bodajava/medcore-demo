'use client'

import { useEffect } from 'react'
import { QueryClient, QueryClientProvider } from '@tanstack/react-query'
import { useAppStore } from '@/store/app-store'
import { IS_DEMO_MODE } from '@/lib/demo-mode'
import { PatientPortalPage } from '@/components/patient-portal/patient-portal-page'
import { LoginPage } from '@/components/auth/login-page'

const portalQueryClient = new QueryClient({
  defaultOptions: {
    queries: {
      staleTime: 30 * 1000,
      retry: 1,
    },
  },
})

export default function PatientPortalRoute() {
  const { sessionState, currentUser, resolveSession, switchDemoPortal } = useAppStore()

  useEffect(() => {
    if (IS_DEMO_MODE) {
      switchDemoPortal('patient')
    } else {
      void resolveSession()
    }
  }, [resolveSession, switchDemoPortal])

  if (!IS_DEMO_MODE && sessionState === 'unauthenticated') {
    return (
      <QueryClientProvider client={portalQueryClient}>
        <LoginPage />
      </QueryClientProvider>
    )
  }

  if (!IS_DEMO_MODE && !currentUser) {
    return (
      <div className="min-h-screen flex items-center justify-center bg-background text-sm text-muted-foreground">
        Loading patient portal...
      </div>
    )
  }

  return (
    <QueryClientProvider client={portalQueryClient}>
      <PatientPortalPage />
    </QueryClientProvider>
  )
}
