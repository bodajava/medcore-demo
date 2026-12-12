import { useQuery } from '@tanstack/react-query'
import { LaravelEnvelopeSchema, ApiContractError } from '@/lib/contracts/shared'
import { homeDashboardSchema, type HomeDashboard } from '@/lib/contracts/dashboard'

export const homeDashboardKeys = {
  all: ['home', 'dashboard'] as const,
}

export function useHomeDashboard() {
  return useQuery<HomeDashboard>({
    queryKey: homeDashboardKeys.all,
    queryFn: async () => {
      const res = await fetch('/api/home/dashboard')
      if (!res.ok) throw new Error('Failed to fetch dashboard')
      const json = await res.json()
      const envelope = LaravelEnvelopeSchema(homeDashboardSchema)
      const parsed = envelope.safeParse(json)
      if (!parsed.success) {
        throw new ApiContractError('Invalid dashboard API response contract', parsed.error.issues, json?.meta?.requestId)
      }
      return parsed.data.data
    },
    staleTime: 30 * 1000,
    refetchInterval: 60 * 1000,
  })
}
