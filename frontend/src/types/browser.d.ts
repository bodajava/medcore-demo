interface BeforeInstallPromptEvent extends Event {
  readonly platforms: string[]
  readonly userChoice: Promise<{
    outcome: 'accepted' | 'dismissed'
    platform: string
  }>
  prompt(): Promise<void>
}

interface ScreenWakeLockSentinel {
  readonly released: boolean
  readonly type: 'screen'
  release(): Promise<void>
}

interface ScreenWakeLockManager {
  request(type: 'screen'): Promise<ScreenWakeLockSentinel>
}

interface Navigator {
  readonly standalone?: boolean
  readonly wakeLock?: ScreenWakeLockManager
}

interface Window {
  __pwaInstallPrompt?: BeforeInstallPromptEvent | undefined
}

interface WindowEventMap {
  beforeinstallprompt: BeforeInstallPromptEvent
}
