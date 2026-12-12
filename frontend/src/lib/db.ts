import { PrismaClient } from '@prisma/client'

export const db =
  globalThis.medcorePrisma ??
  new PrismaClient({
    log: ['query'],
  })

if (process.env.NODE_ENV !== 'production') globalThis.medcorePrisma = db
