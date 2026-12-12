import { describe, it, expect } from 'vitest'
import fs from 'fs'
import path from 'path'

describe('BFF Architecture Compliance', () => {
  it('should not contain NEXT_PUBLIC_LARAVEL_API_URL or NEXT_PUBLIC_API_URL in frontend/src', () => {
    // We do a simple recursive search
    const searchDir = (dir: string) => {
      const files = fs.readdirSync(dir)
      for (const file of files) {
        const fullPath = path.join(dir, file)
        const stat = fs.statSync(fullPath)
        if (stat.isDirectory()) {
          searchDir(fullPath)
        } else if (stat.isFile() && (fullPath.endsWith('.ts') || fullPath.endsWith('.tsx'))) {
          const content = fs.readFileSync(fullPath, 'utf8')
          // Exclude this test file itself
          if (!fullPath.includes('architecture-regression.test.ts')) {
            expect(content).not.toContain('NEXT_PUBLIC_LARAVEL_API_URL')
            expect(content).not.toContain('NEXT_PUBLIC_API_URL')
            // Also ensure no direct localhost backend references in client code (allow laravel-proxy.ts and route handlers which are server side)
            if (!fullPath.includes('laravel-proxy.ts') && !fullPath.includes('/api/')) {
              expect(content).not.toContain('localhost:8000')
              expect(content).not.toContain('localhost:8080')
            }
          }
        }
      }
    }

    searchDir(path.join(__dirname, '..'))
  })

  it('should not contain generic rewrites in next.config.ts', () => {
    const configPath = path.join(__dirname, '../../../next.config.ts')
    if (fs.existsSync(configPath)) {
      const configContent = fs.readFileSync(configPath, 'utf8')
      expect(configContent).not.toContain('/api/:path*')
      expect(configContent).not.toContain('/sanctum/:path*')
    }
  })

  it('should not contain /api/api/v1 paths in frontend source', () => {
    const searchDir = (dir: string) => {
      const files = fs.readdirSync(dir)
      for (const file of files) {
        const fullPath = path.join(dir, file)
        const stat = fs.statSync(fullPath)
        if (stat.isDirectory()) {
          searchDir(fullPath)
        } else if (stat.isFile() && (fullPath.endsWith('.ts') || fullPath.endsWith('.tsx'))) {
          const content = fs.readFileSync(fullPath, 'utf8')
          if (!fullPath.includes('architecture-regression.test.ts')) {
            expect(content).not.toContain('/api/api/v1')
          }
        }
      }
    }

    searchDir(path.join(__dirname, '..'))
  })
})
