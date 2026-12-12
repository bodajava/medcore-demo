'use client'

import { useAppStore, type PageKey } from '@/store/app-store'
import { useT } from '@/lib/i18n'
import { ChevronRight, Home } from 'lucide-react'
import { Button } from '@/components/ui/button'

const pageParents: Partial<Record<PageKey, PageKey>> = {
  'patients': 'dashboard',
  'patient-detail': 'patients',
  'appointments': 'dashboard',
  'doctors': 'dashboard',
  'doctor-detail': 'doctors',
  'prescriptions': 'dashboard',
  'laboratory': 'dashboard',
  'pharmacy': 'dashboard',
  'billing': 'dashboard',
  'insurance': 'dashboard',
  'rooms': 'dashboard',
  'nursing': 'dashboard',
  'hr': 'dashboard',
  'crm': 'dashboard',
  'accounting': 'dashboard',
  'reports': 'dashboard',
  'ai-assistant': 'dashboard',
  'settings': 'dashboard',
  'notifications': 'dashboard',
  'telemedicine': 'dashboard',
  'profile': 'dashboard',
}

export function PageBreadcrumb() {
  const { currentPage, setCurrentPage } = useAppStore()
  const t = useT()

  if (currentPage === 'dashboard') return null

  const breadcrumbs: { label: string; page?: PageKey }[] = [
    { label: t('crumb.home'), page: 'dashboard' }
  ]

  const parent = pageParents[currentPage]
  if (parent) {
    breadcrumbs.push({ label: t(`nav.${parent}`), page: parent })
  }

  breadcrumbs.push({ label: t(`nav.${currentPage}`) })

  return (
    <nav className="flex items-center gap-1 text-sm text-muted-foreground mb-4">
      {breadcrumbs.map((crumb, i) => (
        <div key={i} className="flex items-center gap-1">
          {i === 0 && <Home className="w-3.5 h-3.5" />}
          {i > 0 && (
            <ChevronRight className="w-3 h-3 rtl:rotate-180" />
          )}
          {crumb.page ? (
            <Button
              variant="link"
              className="h-auto p-0 text-xs font-normal text-muted-foreground hover:text-foreground"
              onClick={() => {
                if (crumb.page) {
                  setCurrentPage(crumb.page)
                }
              }}
            >
              {crumb.label}
            </Button>
          ) : (
            <span className="text-xs font-medium text-foreground">{crumb.label}</span>
          )}
        </div>
      ))}
    </nav>
  )
}
