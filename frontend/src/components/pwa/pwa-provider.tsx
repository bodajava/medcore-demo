'use client'

import { useEffect, useState, useCallback } from 'react'
import { motion, AnimatePresence } from 'framer-motion'
import { Button } from '@/components/ui/button'
import { Download, X, Smartphone, RefreshCw } from 'lucide-react'
import { toast } from 'sonner'
import { IS_DEMO_MODE } from '@/lib/demo-mode'

const PWA_UPDATE_KEY = 'medcore-pwa-update-dismissed'

export function PWAProvider({ children }: { children: React.ReactNode }) {
  const [deferredPrompt, setDeferredPrompt] = useState<BeforeInstallPromptEvent | null>(null)
  const [showInstallPrompt, setShowInstallPrompt] = useState(false)
  const [showUpdatePrompt, setShowUpdatePrompt] = useState(false)
  const [isStandalone, setIsStandalone] = useState(false)
  const [swRegistration, setSwRegistration] = useState<ServiceWorkerRegistration | null>(null)

  // Detect if app is running in standalone mode (installed PWA)
  useEffect(() => {
    const checkStandalone = () => {
      const standalone = window.matchMedia('(display-mode: standalone)').matches ||
        window.navigator.standalone === true
      setIsStandalone(standalone)
    }
    checkStandalone()
    window.addEventListener('appinstalled', checkStandalone)
    return () => window.removeEventListener('appinstalled', checkStandalone)
  }, [])

  // Register service worker (skipped in public demo mode)
  useEffect(() => {
    if (IS_DEMO_MODE) return
    if ('serviceWorker' in navigator) {
      window.addEventListener('load', () => {
        navigator.serviceWorker.register('/sw.js', { scope: '/' })
          .then((registration) => {
            setSwRegistration(registration)
            // Check for updates
            registration.addEventListener('updatefound', () => {
              const newWorker = registration.installing
              if (newWorker) {
                newWorker.addEventListener('statechange', () => {
                  if (newWorker.state === 'installed' && navigator.serviceWorker.controller) {
                    // New version available
                    const dismissed = sessionStorage.getItem(PWA_UPDATE_KEY)
                    if (!dismissed) {
                      setShowUpdatePrompt(true)
                    }
                  }
                })
              }
            })
          })
          .catch((err) => {
            console.warn('SW registration failed:', err)
          })
      })
    }
  }, [])

  // Listen for beforeinstallprompt event
  useEffect(() => {
    if (IS_DEMO_MODE) return
    const handler = (e: BeforeInstallPromptEvent) => {
      e.preventDefault()
      setDeferredPrompt(e)
      if (!isStandalone) {
        // Show install prompt after a delay if not previously dismissed
        const dismissed = localStorage.getItem('medcore-pwa-install-dismissed')
        const lastShown = localStorage.getItem('medcore-pwa-install-shown')
        const oneDay = 24 * 60 * 60 * 1000
        if (!dismissed && (!lastShown || Date.now() - parseInt(lastShown) > oneDay)) {
          setTimeout(() => setShowInstallPrompt(true), 3000)
        }
      }
    }
    window.addEventListener('beforeinstallprompt', handler)
    return () => window.removeEventListener('beforeinstallprompt', handler)
  }, [isStandalone])

  const handleInstallClick = useCallback(async () => {
    if (!deferredPrompt) return
    await deferredPrompt.prompt()
    const choice = await deferredPrompt.userChoice
    if (choice.outcome === 'accepted') {
      toast.success('MedCore ERP installed!', {
        description: 'You can now launch it from your home screen.',
      })
      setShowInstallPrompt(false)
    } else {
      localStorage.setItem('medcore-pwa-install-dismissed', '1')
    }
    setDeferredPrompt(null)
  }, [deferredPrompt])

  const handleDismissInstall = useCallback(() => {
    setShowInstallPrompt(false)
    localStorage.setItem('medcore-pwa-install-dismissed', '1')
    localStorage.setItem('medcore-pwa-install-shown', Date.now().toString())
  }, [])

  const handleUpdate = useCallback(() => {
    if (swRegistration?.waiting) {
      swRegistration.waiting.postMessage({ type: 'SKIP_WAITING' })
      window.location.reload()
    }
  }, [swRegistration])

  const handleDismissUpdate = useCallback(() => {
    setShowUpdatePrompt(false)
    sessionStorage.setItem(PWA_UPDATE_KEY, '1')
  }, [])

  return (
    <>
      {children}

      {/* PWA Install Prompt */}
      <AnimatePresence>
        {showInstallPrompt && !isStandalone && (
          <motion.div
            initial={{ opacity: 0, y: 50, x: '-50%' }}
            animate={{ opacity: 1, y: 0, x: '-50%' }}
            exit={{ opacity: 0, y: 50, x: '-50%' }}
            transition={{ type: 'spring', stiffness: 300, damping: 30 }}
            className="fixed bottom-4 left-1/2 z-50 w-[calc(100%-2rem)] max-w-md"
          >
            <div className="bg-card border border-border shadow-2xl rounded-xl p-4 backdrop-blur-md bg-opacity-95">
              <div className="flex items-start gap-3">
                <div className="w-10 h-10 rounded-lg bg-[#038387] flex items-center justify-center shrink-0 shadow-md shadow-[#038387]/30">
                  <Smartphone className="w-5 h-5 text-white" />
                </div>
                <div className="flex-1 min-w-0">
                  <h4 className="font-semibold text-sm">Install MedCore ERP</h4>
                  <p className="text-xs text-muted-foreground mt-0.5">
                    Add to your home screen for a faster, app-like experience with offline support.
                  </p>
                  <div className="flex gap-2 mt-3">
                    <Button size="sm" onClick={handleInstallClick} className="h-8 bg-[#038387] hover:bg-[#026a6e] text-white">
                      <Download className="w-3.5 h-3.5 mr-1.5" />
                      Install
                    </Button>
                    <Button size="sm" variant="ghost" onClick={handleDismissInstall} className="h-8">
                      Not now
                    </Button>
                  </div>
                </div>
                <Button size="icon" variant="ghost" onClick={handleDismissInstall} className="h-7 w-7 shrink-0 -mt-1 -mr-1">
                  <X className="w-3.5 h-3.5" />
                </Button>
              </div>
            </div>
          </motion.div>
        )}
      </AnimatePresence>

      {/* PWA Update Prompt */}
      <AnimatePresence>
        {showUpdatePrompt && (
          <motion.div
            initial={{ opacity: 0, y: 20 }}
            animate={{ opacity: 1, y: 0 }}
            exit={{ opacity: 0, y: 20 }}
            className="fixed top-20 right-4 z-50 w-[calc(100%-2rem)] max-w-sm"
          >
            <div className="bg-card border border-[#038387]/30 shadow-xl rounded-xl p-3 backdrop-blur-md">
              <div className="flex items-center gap-3">
                <div className="w-8 h-8 rounded-full bg-[#038387]/10 flex items-center justify-center shrink-0">
                  <RefreshCw className="w-4 h-4 text-[#038387]" />
                </div>
                <div className="flex-1 min-w-0">
                  <p className="text-sm font-medium">Update available</p>
                  <p className="text-xs text-muted-foreground">A new version of MedCore ERP is ready.</p>
                </div>
              </div>
              <div className="flex gap-2 mt-3">
                <Button size="sm" onClick={handleUpdate} className="h-8 bg-[#038387] hover:bg-[#026a6e] text-white">
                  <RefreshCw className="w-3.5 h-3.5 mr-1.5" />
                  Reload
                </Button>
                <Button size="sm" variant="ghost" onClick={handleDismissUpdate} className="h-8">
                  Later
                </Button>
              </div>
            </div>
          </motion.div>
        )}
      </AnimatePresence>
    </>
  )
}
