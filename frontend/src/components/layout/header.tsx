'use client'

import * as React from 'react'
import { useCallback } from 'react'
import { useAppStore } from '@/store/app-store'
import { useTheme } from 'next-themes'
import { useT, fmtClock, locales } from '@/lib/i18n'
import { cn } from '@/lib/utils'
import { Button } from '@/components/ui/button'
import { Input } from '@/components/ui/input'
import { Avatar, AvatarFallback } from '@/components/ui/avatar'
import {
  DropdownMenu, DropdownMenuContent, DropdownMenuItem,
  DropdownMenuLabel, DropdownMenuSeparator, DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu'
import {
  Tooltip, TooltipContent, TooltipProvider, TooltipTrigger,
} from '@/components/ui/tooltip'
import { Bell, Search, Sun, Moon, Languages, User, LogOut, Settings, HelpCircle, Activity, Command, Menu } from 'lucide-react'
import { useNotifications } from '@/hooks/use-notifications'
import { IS_DEMO_MODE } from '@/lib/demo-mode'

function subscribeClock(callback: () => void) {
  const timer = setInterval(callback, 1000)
  return () => clearInterval(timer)
}

function getClockSnapshot() {
  return Math.floor(Date.now() / 1000)
}

function getServerClockSnapshot() {
  return 0
}

function LiveClock({ language }: { language: string }) {
  const tick = React.useSyncExternalStore(subscribeClock, getClockSnapshot, getServerClockSnapshot)
  const isHydrated = tick !== 0
  const time = isHydrated ? new Date(tick * 1000) : new Date(0)
  const colonVisible = tick % 2 === 0
  const locale = locales[language === 'ar' ? 'ar' : 'en']

  const timeStr = isHydrated
    ? time.toLocaleTimeString(locale, {
        hour: '2-digit',
        minute: '2-digit',
        second: '2-digit',
        hour12: false,
      })
    : '--:--:--'

  const dateStr = isHydrated
    ? fmtClock(time, language === 'ar' ? 'ar' : 'en', {
        weekday: 'short',
        month: 'short',
        day: 'numeric',
      })
    : ''

  const parts = timeStr.match(/^(\d{2})(:)(\d{2})(:)(\d{2})$/)

  return (
    <div className="hidden md:flex flex-col items-center justify-center px-3 py-1 rounded-lg bg-muted/40 backdrop-blur-sm border border-border/30 select-none min-w-[90px]">
      <div className="flex items-center gap-0 font-mono text-sm font-semibold tabular-nums text-foreground/90">
        {parts ? (
          <>
            <span>{parts[1]}</span>
            <span
              className="transition-opacity duration-300 ease-in-out"
              style={{ opacity: colonVisible ? 1 : 0.3 }}
            >
              {parts[2]}
            </span>
            <span>{parts[3]}</span>
            <span
              className="transition-opacity duration-300 ease-in-out"
              style={{ opacity: colonVisible ? 1 : 0.3 }}
            >
              {parts[4]}
            </span>
            <span>{parts[5]}</span>
          </>
        ) : (
          <span>{timeStr}</span>
        )}
      </div>
      <span className="text-[10px] text-muted-foreground leading-none mt-0.5">
        {dateStr}
      </span>
    </div>
  )
}

export function AppHeader() {
  const { language, setLanguage, setCurrentPage, openCommandPalette, toggleSidebar, currentUser, logout } = useAppStore()
  const { theme, setTheme } = useTheme()
  const t = useT()

  const userName = currentUser?.name || t('header.anonymousUser')
  const userRole = currentUser?.role || 'staff'
  const userEmail = currentUser?.email || ''

  const handleToggleLanguage = useCallback(() => {
    setLanguage(language === 'ar' ? 'en' : 'ar')
  }, [language, setLanguage])

  const handleLogout = useCallback(() => {
    logout()
  }, [logout])

  const { unreadCount, connected } = useNotifications()

  const headerBtnClass = "h-11 w-11 lg:h-9 lg:w-9 transition-all duration-200 ease-out hover:scale-110 hover:text-[#038387] dark:hover:text-[#038387] active:scale-95"

  return (
    <header className="sticky top-0 z-30 h-16 border-b border-border/50 header-glass shadow-[0_1px_3px_-1px_oklch(0_0_0/0.06)] dark:shadow-[0_1px_3px_-1px_oklch(0_0_0/0.2)]">
      <div className="flex items-center justify-between h-full px-4 md:px-6 gap-3">
        {/* Left side - Search */}
        <div className="flex items-center gap-3 flex-1 min-w-0">
          {/* Mobile hamburger toggle */}
          <Button variant="ghost" size="icon" className={`${headerBtnClass} lg:hidden shrink-0`} onClick={toggleSidebar} title="Toggle menu">
            <Menu className="w-5 h-5" />
          </Button>
          {/* Brand hint (desktop) */}
          <div className="hidden md:flex items-center gap-2 text-muted-foreground shrink-0">
            <Activity className="w-4 h-4 text-[#038387]" />
            <span className="text-xs font-medium">MedCore</span>
          </div>
          <TooltipProvider delayDuration={400}>
            <Tooltip>
              <TooltipTrigger asChild>
                <div className="relative w-full max-w-md lg:max-w-sm min-w-0">
                  <Search className="absolute top-1/2 -translate-y-1/2 w-4 h-4 text-muted-foreground pointer-events-none start-3 shrink-0" />
                  <Input
                    readOnly
                    onClick={openCommandPalette}
                    placeholder={t('header.searchPlaceholder')}
                    className="h-11 lg:h-9 bg-muted/50 border-0 focus-visible:ring-1 focus-visible:ring-[#038387]/40 focus-visible:border-[#038387]/30 text-sm lg:text-sm text-base cursor-pointer hover:bg-muted/70 transition-all duration-200 input-glow search-focus-glow ps-10 pe-3 lg:pe-16 min-w-0 w-full overflow-hidden text-ellipsis whitespace-nowrap"
                  />
                  <kbd className="pointer-events-none absolute end-3 top-1/2 -translate-y-1/2 hidden h-5 select-none items-center gap-1 rounded border bg-muted px-1.5 font-mono text-[10px] font-medium opacity-100 lg:flex text-muted-foreground shrink-0">
                    <Command className="w-3 h-3" />K
                  </kbd>
                </div>
              </TooltipTrigger>
              <TooltipContent side="bottom" className="text-xs">
                <kbd className="px-1.5 py-0.5 rounded border bg-muted/80 font-mono text-[10px]">Ctrl+K</kbd>
                {' '}{t('header.openCommand')}
              </TooltipContent>
            </Tooltip>
          </TooltipProvider>
        </div>

        {/* Center - Live Clock */}
        <LiveClock language={language} />

        {/* Right side - Actions */}
        <div className="flex items-center gap-1 md:gap-2 shrink-0">
          {/* Language Toggle */}
          <Button variant="ghost" size="icon" className={headerBtnClass} onClick={handleToggleLanguage} title={t('header.language')}>
            <Languages className="w-4 h-4" />
          </Button>

          {/* Theme Toggle */}
          <Button
            variant="ghost"
            size="icon"
            className={headerBtnClass}
            onClick={() => setTheme(theme === 'dark' ? 'light' : 'dark')}
          >
            <Sun className="w-4 h-4 rotate-0 scale-100 transition-all duration-300 dark:-rotate-90 dark:scale-0" />
            <Moon className="absolute w-4 h-4 rotate-90 scale-0 transition-all duration-300 dark:rotate-0 dark:scale-100" />
            <span className="sr-only">{t('header.toggleTheme')}</span>
          </Button>

          {/* Notifications */}
          <Button
            variant="ghost"
            size="icon"
            className={`${headerBtnClass} ${unreadCount > 0 ? 'notification-bell-glow relative' : 'relative'}`}
            onClick={() => setCurrentPage('notifications')}
          >
            <Bell className="w-4 h-4" />
            {unreadCount > 0 && (
              <span className="absolute -top-0.5 -end-0.5 min-w-[16px] h-4 px-1 rounded-full bg-rose-500 text-white text-[9px] font-bold flex items-center justify-center animate-badge-pop">
                {unreadCount > 99 ? '99+' : unreadCount}
              </span>
            )}
          </Button>

          {/* Connection Status */}
          <TooltipProvider delayDuration={400}>
            <Tooltip>
              <TooltipTrigger asChild>
                <div className="hidden sm:flex items-center gap-1.5 text-[10px] text-muted-foreground cursor-default select-none">
                  <span className="relative flex h-2 w-2">
                    {connected && (
                      <span className="absolute inline-flex h-full w-full rounded-full bg-emerald-400 opacity-75 animate-ping" />
                    )}
                    <span className={`relative inline-flex h-2 w-2 rounded-full transition-colors duration-500 ${connected ? 'bg-emerald-500' : 'bg-muted-foreground/30'}`} />
                  </span>
                  <span className="transition-opacity duration-300">
                    {connected ? t('header.connected') : t('header.offline')}
                  </span>
                </div>
              </TooltipTrigger>
              <TooltipContent side="bottom" className="text-xs">
                {connected ? t('header.connectionLive') : t('header.connectionLost')}
              </TooltipContent>
            </Tooltip>
          </TooltipProvider>

          {/* Help */}
          <Button variant="ghost" size="icon" className={`${headerBtnClass} hidden sm:flex`} title={t('header.help')}>
            <HelpCircle className="w-4 h-4" />
          </Button>

          <div className="w-px h-6 bg-border mx-0.5" />

          {/* User Menu */}
          <DropdownMenu>
            <DropdownMenuTrigger asChild>
              <Button variant="ghost" className="h-11 lg:h-9 px-2 gap-2 transition-all duration-200 hover:bg-muted/60">
                <Avatar className="h-7 w-7">
                  <AvatarFallback className="bg-[#038387] text-white text-xs font-bold">
                    {userName.split(' ').map(n => n[0]).join('').slice(0, 2)}
                  </AvatarFallback>
                </Avatar>
                <div className="hidden sm:flex flex-col items-start">
                  <span className="text-xs font-medium leading-none">{userName}</span>
                  <span className="text-[10px] text-muted-foreground capitalize">{userRole}</span>
                </div>
              </Button>
            </DropdownMenuTrigger>
            <DropdownMenuContent align="end" className="w-56">
              <DropdownMenuLabel>
                <div className="flex flex-col">
                  <span className="text-sm font-medium">{userName}</span>
                  <span className="text-xs text-muted-foreground">{userEmail}</span>
                </div>
              </DropdownMenuLabel>
              <DropdownMenuSeparator />
              <DropdownMenuItem onClick={() => setCurrentPage('profile')}>
                <User className="w-4 h-4 me-2" />
                {t('header.profile')}
              </DropdownMenuItem>
              <DropdownMenuItem onClick={() => setCurrentPage('settings')}>
                <Settings className="w-4 h-4 me-2" />
                {t('header.settings')}
              </DropdownMenuItem>
              {!IS_DEMO_MODE && (
                <>
                  <DropdownMenuSeparator />
                  <DropdownMenuItem className="text-destructive" onClick={handleLogout}>
                    <LogOut className="w-4 h-4 me-2" />
                    {t('header.signOut')}
                  </DropdownMenuItem>
                </>
              )}
            </DropdownMenuContent>
          </DropdownMenu>
        </div>
      </div>

      {/* Scoped animations */}
      <style jsx>{`
        .notification-bell-glow {
          animation: bell-breathe 2.5s ease-in-out infinite;
        }
        @keyframes bell-breathe {
          0%, 100% {
            filter: drop-shadow(0 0 0px oklch(0.577 0.245 27.325 / 0));
          }
          50% {
            filter: drop-shadow(0 0 6px oklch(0.577 0.245 27.325 / 0.6));
          }
        }
        .search-focus-glow:focus {
          box-shadow: 0 0 0 3px oklch(0.495 0.09 195 / 0.12), 0 0 12px oklch(0.495 0.09 195 / 0.08);
          border-color: oklch(0.495 0.09 195 / 0.4);
        }
      `}</style>
    </header>
  )
}
