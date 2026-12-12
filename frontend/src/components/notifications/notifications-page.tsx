'use client'

import { useAppStore } from '@/store/app-store'
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card'
import { Badge } from '@/components/ui/badge'
import { Button } from '@/components/ui/button'
import { Input } from '@/components/ui/input'
import { ScrollArea } from '@/components/ui/scroll-area'
import { Separator } from '@/components/ui/separator'
import { Tabs, TabsContent, TabsList, TabsTrigger } from '@/components/ui/tabs'
import {
  Bell, BellOff, BellRing, CalendarDays, TestTubes, CreditCard,
  AlertTriangle, CheckCircle2, Clock, Info, AlertCircle,
  ChevronRight, Eye, Pill, BedDouble, Settings, Trash2,
  Volume2, VolumeX, Search, SlidersHorizontal, ListFilter,
  Zap, Shield, MessageSquare, Monitor, Inbox, CircleDot
} from 'lucide-react'
import { motion, AnimatePresence } from 'framer-motion'
import { useState, useMemo } from 'react'
import { toast } from 'sonner'
import { IS_DEMO_MODE } from '@/lib/demo-mode'
import { getMedcoreDemoDataset } from '@/lib/demo/medcore-mock-router'
import { notifyDemoNotificationSubscribers } from '@/hooks/use-notifications'

/* ─── Types ─── */

interface Notification {
  id: number
  type: 'critical' | 'warning' | 'info' | 'success'
  category: 'alert' | 'message' | 'system'
  title: string
  titleAr: string
  message: string
  messageAr: string
  time: string
  date: string
  group: 'today' | 'yesterday' | 'earlier'
  read: boolean
  action?: string
  actionAr?: string
  sender?: string
}

/* ─── Mock Notification Data ─── */

const mockNotifications: Notification[] = getMedcoreDemoDataset().notifications.map((n) => ({
  id: n.id,
  type: n.type,
  category: n.category,
  title: n.title,
  titleAr: n.titleAr,
  message: n.message,
  messageAr: n.messageAr,
  time: n.time,
  date: n.date,
  group: n.group,
  read: n.read,
  action: n.action,
  actionAr: n.actionAr,
  sender: n.sender,
}))

/* ─── Type Config ─── */

function getTypeConfig(type: string) {
  const map: Record<string, {
    icon: typeof Bell
    color: string
    bg: string
    border: string
    label: string
    labelAr: string
  }> = {
    critical: {
      icon: AlertTriangle,
      color: 'text-rose-600',
      bg: 'bg-rose-500/10',
      border: 'border-l-rose-500',
      label: 'Critical',
      labelAr: 'حرج',
    },
    warning: {
      icon: AlertCircle,
      color: 'text-amber-600',
      bg: 'bg-amber-500/10',
      border: 'border-l-amber-500',
      label: 'Warning',
      labelAr: 'تحذير',
    },
    info: {
      icon: Info,
      color: 'text-cyan-600',
      bg: 'bg-cyan-500/10',
      border: 'border-l-cyan-500',
      label: 'Info',
      labelAr: 'معلومات',
    },
    success: {
      icon: CheckCircle2,
      color: 'text-emerald-600',
      bg: 'bg-emerald-500/10',
      border: 'border-l-emerald-500',
      label: 'Success',
      labelAr: 'نجاح',
    },
  }
  return (
    map[type] || {
      icon: Bell,
      color: 'text-gray-600',
      bg: 'bg-gray-500/10',
      border: 'border-l-gray-400',
      label: 'Unknown',
      labelAr: 'غير معروف',
    }
  )
}

/* ─── Main Component ─── */

export function NotificationsPage() {
  const { language } = useAppStore()
  const isAr = language === 'ar'
  const [notifications, setNotifications] = useState<Notification[]>(mockNotifications)
  const [categoryFilter, setCategoryFilter] = useState<'all' | 'alert' | 'message' | 'system'>('all')
  const [compact, setCompact] = useState(false)
  const [soundEnabled, setSoundEnabled] = useState(true)
  const [searchQuery, setSearchQuery] = useState('')

  // Actions
  const markAsRead = (id: number) => {
    setNotifications((prev) =>
      prev.map((n) => (n.id === id ? { ...n, read: true } : n))
    )
    if (IS_DEMO_MODE) {
      const target = getMedcoreDemoDataset().notifications.find((n) => n.id === id)
      if (target) {
        target.read = true
        notifyDemoNotificationSubscribers()
      }
    }
  }

  const markAllRead = () => {
    setNotifications((prev) => prev.map((n) => ({ ...n, read: true })))
    if (IS_DEMO_MODE) {
      getMedcoreDemoDataset().notifications.forEach((n) => {
        n.read = true
      })
      notifyDemoNotificationSubscribers()
    }
    toast.success(
      isAr ? 'تم تحديد الكل كمقروء' : 'All notifications marked as read'
    )
  }

  const deleteNotification = (id: number) => {
    setNotifications((prev) => prev.filter((n) => n.id !== id))
    if (IS_DEMO_MODE) {
      const ds = getMedcoreDemoDataset()
      ds.notifications = ds.notifications.filter((n) => n.id !== id)
      notifyDemoNotificationSubscribers()
    }
  }

  const unreadCount = notifications.filter((n) => !n.read).length

  // Filtered notifications
  const filteredNotifications = useMemo(() => {
    return notifications.filter((n) => {
      const matchesCategory =
        categoryFilter === 'all' || n.category === categoryFilter
      const matchesSearch =
        searchQuery === '' ||
        n.title.toLowerCase().includes(searchQuery.toLowerCase()) ||
        n.titleAr.includes(searchQuery) ||
        n.message.toLowerCase().includes(searchQuery.toLowerCase()) ||
        n.messageAr.includes(searchQuery)
      return matchesCategory && matchesSearch
    })
  }, [notifications, categoryFilter, searchQuery])

  const todayNotifs = filteredNotifications.filter((n) => n.group === 'today')
  const yesterdayNotifs = filteredNotifications.filter(
    (n) => n.group === 'yesterday'
  )
  const earlierNotifs = filteredNotifications.filter((n) => n.group === 'earlier')

  // Category stats for header cards
  const stats = useMemo(() => {
    const unread = notifications.filter((n) => !n.read)
    return {
      critical: unread.filter((n) => n.type === 'critical').length,
      warning: unread.filter((n) => n.type === 'warning').length,
      info: unread.filter((n) => n.type === 'info').length,
      success: unread.filter((n) => n.type === 'success').length,
    }
  }, [notifications])

  const categoryTabs = [
    {
      id: 'all' as const,
      label: isAr ? 'الكل' : 'All',
      icon: Inbox,
      count: notifications.length,
    },
    {
      id: 'alert' as const,
      label: isAr ? 'التنبيهات' : 'Alerts',
      icon: Zap,
      count: notifications.filter((n) => n.category === 'alert' && !n.read).length,
    },
    {
      id: 'message' as const,
      label: isAr ? 'الرسائل' : 'Messages',
      icon: MessageSquare,
      count: notifications.filter((n) => n.category === 'message' && !n.read).length,
    },
    {
      id: 'system' as const,
      label: isAr ? 'النظام' : 'System',
      icon: Monitor,
      count: notifications.filter((n) => n.category === 'system' && !n.read).length,
    },
  ]

  // ─── Render single notification ───
  const renderNotification = (notif: Notification, index: number) => {
    const typeInfo = getTypeConfig(notif.type)
    const Icon = typeInfo.icon

    if (compact) {
      return (
        <motion.div
          key={notif.id}
          layout
          initial={{ opacity: 0, x: -10 }}
          animate={{ opacity: 1, x: 0 }}
          exit={{ opacity: 0, x: 10, height: 0 }}
          transition={{ delay: index * 0.03 }}
          className={`flex items-center gap-2.5 px-3 py-2 hover:bg-muted/30 transition-colors border-l-3 ${typeInfo.border} ${!notif.read ? 'bg-[#038387]/[0.03]' : ''}`}
        >
          <div
            className={`w-7 h-7 rounded-lg ${typeInfo.bg} flex items-center justify-center shrink-0`}
          >
            <Icon className={`w-3.5 h-3.5 ${typeInfo.color}`} />
          </div>
          <div className="flex-1 min-w-0">
            <div className="flex items-center gap-1.5">
              <p
                className={`text-xs truncate ${
                  !notif.read ? 'font-semibold' : 'font-medium'
                }`}
              >
                {isAr ? notif.titleAr : notif.title}
              </p>
              {!notif.read && (
                <span className="w-1.5 h-1.5 rounded-full bg-[#038387] shrink-0" />
              )}
            </div>
          </div>
          <span className="text-[10px] text-muted-foreground shrink-0">
            {notif.time}
          </span>
          <div className="flex items-center gap-0.5 shrink-0">
            {!notif.read && (
              <Button
                variant="ghost"
                size="icon"
                className="h-6 w-6"
                onClick={() => markAsRead(notif.id)}
              >
                <Eye className="w-3 h-3" />
              </Button>
            )}
            <Button
              variant="ghost"
              size="icon"
              className="h-6 w-6"
              onClick={() => deleteNotification(notif.id)}
            >
              <Trash2 className="w-3 h-3 text-muted-foreground" />
            </Button>
          </div>
        </motion.div>
      )
    }

    return (
      <motion.div
        key={notif.id}
        layout
        initial={{ opacity: 0, y: 12 }}
        animate={{ opacity: 1, y: 0 }}
        exit={{ opacity: 0, x: isAr ? -20 : 20, height: 0 }}
        transition={{ delay: index * 0.04, type: 'spring', stiffness: 350, damping: 30 }}
        className={`flex items-start gap-3 px-4 py-3.5 hover:bg-muted/30 transition-colors border-l-4 ${typeInfo.border} ${
          !notif.read ? 'bg-[#038387]/[0.03]' : ''
        } ${notif.type === 'critical' ? 'animate-subtle-pulse' : ''}`}
      >
        <div
          className={`w-10 h-10 rounded-xl ${typeInfo.bg} flex items-center justify-center shrink-0 mt-0.5`}
        >
          <Icon className={`w-4 h-4 ${typeInfo.color}`} />
        </div>
        <div className="flex-1 min-w-0">
          <div className="flex items-center gap-2 mb-0.5">
            <p
              className={`text-sm ${!notif.read ? 'font-semibold' : 'font-medium'}`}
            >
              {isAr ? notif.titleAr : notif.title}
            </p>
            {!notif.read && (
              <span className="w-2 h-2 rounded-full bg-[#038387] shrink-0 animate-pulse" />
            )}
            <Badge
              variant="outline"
              className={`text-[9px] px-1.5 py-0 ${typeInfo.bg} ${typeInfo.color} border-0`}
            >
              {isAr ? typeInfo.labelAr : typeInfo.label}
            </Badge>
          </div>
          <p className="text-xs text-muted-foreground leading-relaxed">
            {isAr ? notif.messageAr : notif.message}
          </p>
          <div className="flex items-center gap-3 mt-1.5">
            <span className="text-[10px] text-muted-foreground flex items-center gap-1">
              <Clock className="w-2.5 h-2.5" />
              {notif.time}
            </span>
            {notif.sender && (
              <span className="text-[10px] text-muted-foreground/60">
                {notif.sender}
              </span>
            )}
            {notif.action && (
              <Button
                variant="ghost"
                size="sm"
                className="h-5 text-[10px] px-2 text-[#038387] hover:text-[#038387]/80 hover:bg-[#038387]/10"
              >
                {isAr ? notif.actionAr : notif.action}
                <ChevronRight className="w-3 h-3 ms-0.5" />
              </Button>
            )}
          </div>
        </div>
        <div className="flex items-center gap-0.5 shrink-0">
          {!notif.read && (
            <Button
              variant="ghost"
              size="icon"
              className="h-7 w-7 hover:bg-[#038387]/10"
              onClick={() => markAsRead(notif.id)}
            >
              <Eye className="w-3.5 h-3.5" />
            </Button>
          )}
          <Button
            variant="ghost"
            size="icon"
            className="h-7 w-7"
            onClick={() => deleteNotification(notif.id)}
          >
            <Trash2 className="w-3.5 h-3.5 text-muted-foreground" />
          </Button>
        </div>
      </motion.div>
    )
  }

  // ─── Render group ───
  const renderGroup = (title: string, items: Notification[]) => {
    if (items.length === 0) return null
    return (
      <div>
        <div
          className={`flex items-center justify-between ${
            compact ? 'px-3' : 'px-4'
          } py-2`}
        >
          <h3 className="text-[10px] font-semibold text-muted-foreground uppercase tracking-wider">
            {title}
          </h3>
          <Badge variant="secondary" className="text-[10px]">
            {items.length}
          </Badge>
        </div>
        <div className="divide-y">
          <AnimatePresence mode="popLayout">
            {items.map((n, i) => renderNotification(n, i))}
          </AnimatePresence>
        </div>
      </div>
    )
  }

  return (
    <div className="space-y-6">
      {/* Page Header */}
      <div className="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div className="flex items-center gap-3">
          <div className="relative">
            <div className="w-12 h-12 rounded-2xl bg-[#038387]/10 flex items-center justify-center shadow-sm">
              <Bell className="w-6 h-6 text-[#038387]" />
            </div>
            {unreadCount > 0 && (
              <motion.div
                initial={{ scale: 0 }}
                animate={{ scale: 1 }}
                className="absolute -top-1 -end-1 w-5 h-5 rounded-full bg-rose-500 text-white text-[10px] font-bold flex items-center justify-center ring-2 ring-background"
              >
                {unreadCount}
              </motion.div>
            )}
          </div>
          <div>
            <h1 className="text-3xl font-extrabold tracking-tight">
              {isAr ? 'مركز الإشعارات' : 'Notification Center'}
            </h1>
            <p className="text-muted-foreground text-sm mt-0.5">
              {isAr
                ? `${unreadCount} إشعار غير مقروء`
                : `${unreadCount} unread notification${unreadCount !== 1 ? 's' : ''}`}
            </p>
          </div>
        </div>
        <div className="flex flex-wrap gap-2 w-full sm:w-auto">
          <Button
            variant="outline"
            size="sm"
            onClick={() => setCompact(!compact)}
            className={compact ? 'bg-[#038387]/10 border-[#038387]/20' : ''}
          >
            <SlidersHorizontal className="w-4 h-4 me-1.5" />
            {compact
              ? isAr
                ? 'مفصل'
                : 'Detailed'
              : isAr
                ? 'مضغوط'
                : 'Compact'}
          </Button>
          <Button
            variant="outline"
            size="sm"
            onClick={() => setSoundEnabled(!soundEnabled)}
            className={soundEnabled ? '' : 'text-muted-foreground'}
          >
            {soundEnabled ? (
              <Volume2 className="w-4 h-4" />
            ) : (
              <VolumeX className="w-4 h-4" />
            )}
          </Button>
          {unreadCount > 0 && (
            <Button variant="outline" size="sm" onClick={markAllRead}>
              <CheckCircle2 className="w-4 h-4 me-2" />
              {isAr ? 'تحديد الكل كمقروء' : 'Mark All Read'}
            </Button>
          )}
        </div>
      </div>

      {/* Notification Type Stats */}
      <div className="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-4 gap-3 sm:gap-4">
        {[
          {
            label: isAr ? 'حرج' : 'Critical',
            value: stats.critical,
            icon: AlertTriangle,
            color: 'text-rose-600',
            bg: 'bg-rose-500/10',
          },
          {
            label: isAr ? 'تحذير' : 'Warning',
            value: stats.warning,
            icon: AlertCircle,
            color: 'text-amber-600',
            bg: 'bg-amber-500/10',
          },
          {
            label: isAr ? 'معلومات' : 'Info',
            value: stats.info,
            icon: Info,
            color: 'text-cyan-600',
            bg: 'bg-cyan-500/10',
          },
          {
            label: isAr ? 'نجاح' : 'Success',
            value: stats.success,
            icon: CheckCircle2,
            color: 'text-emerald-600',
            bg: 'bg-emerald-500/10',
          },
        ].map((stat, index) => {
          const Icon = stat.icon
          return (
            <motion.div
              key={stat.label}
              initial={{ opacity: 0, y: 15 }}
              animate={{ opacity: 1, y: 0 }}
              transition={{ delay: index * 0.06 }}
            >
              <Card className="medical-card cursor-pointer hover:border-primary/20">
                <CardContent className="p-3">
                  <div className="flex items-center gap-3">
                    <div
                      className={`w-10 h-10 rounded-xl ${stat.bg} flex items-center justify-center shrink-0`}
                    >
                      <Icon className={`w-4 h-4 ${stat.color}`} />
                    </div>
                    <div>
                      <p className="text-2xl font-extrabold tabular-nums">
                        {stat.value}
                      </p>
                      <p className="text-[10px] text-muted-foreground">
                        {stat.label}
                      </p>
                    </div>
                  </div>
                </CardContent>
              </Card>
            </motion.div>
          )
        })}
      </div>

      {/* Category Tabs & Filters */}
      <Card className="medical-card">
        <CardContent className="p-4">
          <div className="flex flex-col sm:flex-row gap-3 items-start sm:items-center justify-between">
            <Tabs
              value={categoryFilter}
              onValueChange={(v) =>
                setCategoryFilter(v as 'all' | 'alert' | 'message' | 'system')
              }
            >
              <TabsList className="h-auto gap-1 bg-muted/50 p-1 flex-wrap">
                {categoryTabs.map((ct) => {
                  const Icon = ct.icon
                  return (
                    <TabsTrigger
                      key={ct.id}
                      value={ct.id}
                      className="text-xs gap-1.5 px-3 py-1.5 data-[state=active]:bg-[#038387] data-[state=active]:text-white"
                    >
                      <Icon className="w-3 h-3" />
                      {ct.label}
                      {ct.count > 0 && (
                        <Badge
                          variant="secondary"
                          className={`text-[9px] px-1 py-0 ms-0.5 ${
                            categoryFilter === ct.id
                              ? 'bg-white/20 text-white'
                              : ''
                          }`}
                        >
                          {ct.count}
                        </Badge>
                      )}
                    </TabsTrigger>
                  )
                })}
              </TabsList>
            </Tabs>
            <div className="relative">
              <Search className="absolute left-3 top-1/2 -translate-y-1/2 w-3.5 h-3.5 text-muted-foreground" />
              <Input
                placeholder={isAr ? 'بحث...' : 'Search...'}
                value={searchQuery}
                onChange={(e) => setSearchQuery(e.target.value)}
                className="h-8 text-xs pl-8 w-48"
              />
            </div>
          </div>
        </CardContent>
      </Card>

      {/* Notification List */}
      <Card className="medical-card">
        <CardContent className="p-0">
          <ScrollArea className="h-[600px]">
            {renderGroup(isAr ? 'اليوم' : 'Today', todayNotifs)}
            {yesterdayNotifs.length > 0 && (
              <>
                <Separator />
                {renderGroup(isAr ? 'أمس' : 'Yesterday', yesterdayNotifs)}
              </>
            )}
            {earlierNotifs.length > 0 && (
              <>
                <Separator />
                {renderGroup(isAr ? 'أسبق' : 'Earlier', earlierNotifs)}
              </>
            )}
            {filteredNotifications.length === 0 && (
              <motion.div
                initial={{ opacity: 0, y: 20 }}
                animate={{ opacity: 1, y: 0 }}
                className="flex flex-col items-center justify-center py-20 text-center"
              >
                <div className="w-20 h-20 rounded-3xl bg-muted/30 flex items-center justify-center mb-5">
                  {searchQuery ? (
                    <Search className="w-10 h-10 text-muted-foreground/20" />
                  ) : (
                    <BellOff className="w-10 h-10 text-muted-foreground/20" />
                  )}
                </div>
                <h3 className="text-base font-semibold text-muted-foreground mb-1">
                  {searchQuery
                    ? isAr
                      ? 'لا توجد نتائج'
                      : 'No results found'
                    : isAr
                      ? 'لا توجد إشعارات'
                      : 'No notifications'}
                </h3>
                <p className="text-sm text-muted-foreground/60 max-w-xs">
                  {searchQuery
                    ? isAr
                      ? 'حاول البحث بكلمات مختلفة'
                      : 'Try different search terms'
                    : isAr
                      ? 'جميع الإشعارات تمت قراءتها أو لا توجد إشعارات'
                      : 'All notifications have been read or there are no notifications'}
                </p>
                {!searchQuery && (
                  <Button
                    variant="outline"
                    size="sm"
                    className="mt-4"
                    onClick={() => setCategoryFilter('all')}
                  >
                    <CircleDot className="w-4 h-4 me-2" />
                    {isAr ? 'عرض الكل' : 'View All'}
                  </Button>
                )}
              </motion.div>
            )}
          </ScrollArea>
        </CardContent>
      </Card>
    </div>
  )
}
