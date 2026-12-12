'use client'

import { IS_DEMO_MODE } from '@/lib/demo-mode'
import { installMedcoreDemoFetch } from '@/lib/demo/install-demo-fetch'

// Install synchronously on client module evaluation so even initial mount fetches
// (e.g. `resolveSession` and React Query hooks) hit the in-memory demo router.
if (IS_DEMO_MODE && typeof window !== 'undefined') {
  installMedcoreDemoFetch()
}

export function DemoBootstrap() {
  return null
}
