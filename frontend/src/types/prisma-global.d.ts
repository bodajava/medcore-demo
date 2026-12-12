import type { PrismaClient } from '@prisma/client'

declare global {
  var medcorePrisma: PrismaClient | undefined
}

export {}
