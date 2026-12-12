import { useSyncExternalStore } from 'react'

const emptySubscribe = () => () => {}

/**
 * Hydration-safe hook that returns `false` on the server and during the
 * first client render (matching the server snapshot), then `true` once
 * React has hydrated.  Uses `useSyncExternalStore` so it never causes a
 * hydration mismatch and does not trigger `react-hooks/set-state-in-effect`.
 */
export function useHydrated(): boolean {
  return useSyncExternalStore(
    emptySubscribe,
    () => true,   // client snapshot
    () => false,  // server snapshot
  )
}
