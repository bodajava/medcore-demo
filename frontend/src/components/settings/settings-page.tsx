'use client'

import { useAppStore } from '@/store/app-store'
import {
  type UserListItem,
  type RoleListItem,
  usersListSuccessSchema,
  rolesListSuccessSchema,
  userMutationSuccessSchema,
  roleMutationSuccessSchema,
  deleteSuccessSchema,
  authApiErrorSchema,
  createUserRequestSchema,
  updateUserRequestSchema,
  createRoleRequestSchema,
  updateRoleRequestSchema,
  permissionActionSchema,
  parsePermissionMap,
  type PermissionAction,
  type PermissionMap,
  type CreateUserRequest,
  type UpdateUserRequest,
  type CreateRoleRequest,
  type UpdateRoleRequest,
} from '@/lib/contracts/auth'
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card'
import { Badge } from '@/components/ui/badge'
import { Button } from '@/components/ui/button'
import { Input } from '@/components/ui/input'
import { Label } from '@/components/ui/label'
import { Switch } from '@/components/ui/switch'
import { Separator } from '@/components/ui/separator'
import { Tabs, TabsContent, TabsList, TabsTrigger } from '@/components/ui/tabs'
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select'
import {
  Settings, Building2, Palette, Bell, Shield, Plug, Info,
  Globe, Mail, Phone, Clock, Save, Check, AlertCircle,
  Key, Lock, Monitor, Server, HardDrive, RefreshCw, ExternalLink,
  Sun, Moon, MonitorDot, Volume2, VolumeX, Eye, EyeOff,
  ShieldCheck, Timer, KeyRound, Copy, Webhook, Activity,
  Heart, Cpu, Database, Wifi, WifiOff, ChevronRight, SlidersHorizontal,
  LayoutDashboard, PaletteIcon, Users, Pencil, Trash2, Plus, UserPlus,
  Smartphone, Download, MapPin, Upload, BookOpen, LifeBuoy, FileText,
  ScrollText, Code, Github, Vibrate, Navigation, Menu, RotateCw,
  Send, AppWindow, Sparkles, CalendarDays, DollarSign, Languages,
  Image as ImageIcon, Star, Award, Library, Trash, Cloud, CloudDownload,
  BatteryCharging, BellRing, BellOff, PanelBottom, PanelLeft, Move
} from 'lucide-react'
import { motion } from 'framer-motion'
import { useState, useCallback, useEffect } from 'react'
import { toast } from 'sonner'
import {
  Table, TableBody, TableCell, TableHead, TableHeader, TableRow,
} from '@/components/ui/table'
import {
  Dialog, DialogContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle,
} from '@/components/ui/dialog'
import { Checkbox } from '@/components/ui/checkbox'
import { Textarea } from '@/components/ui/textarea'
import { ScrollArea } from '@/components/ui/scroll-area'

/* ─── Reusable Sub-Components ─── */

function ToggleRow({ label, description, checked, onCheckedChange, icon: Icon }: {
  label: string
  description: string
  checked: boolean
  onCheckedChange: (v: boolean) => void
  icon?: React.ComponentType<{ className?: string }>
}) {
  return (
    <div className="flex items-center justify-between py-3.5 group hover:bg-muted/20 -mx-2 px-2 rounded-lg transition-colors">
      <div className="flex items-start gap-3">
        {Icon && (
          <div className="w-8 h-8 rounded-lg bg-muted/50 flex items-center justify-center shrink-0 mt-0.5">
            <Icon className="w-4 h-4 text-muted-foreground" />
          </div>
        )}
        <div>
          <p className="text-sm font-medium">{label}</p>
          <p className="text-xs text-muted-foreground mt-0.5">{description}</p>
        </div>
      </div>
      <Switch checked={checked} onCheckedChange={onCheckedChange} />
    </div>
  )
}

function SectionCard({ title, description, icon: Icon, children }: {
  title: string
  description: string
  icon: typeof Settings
  children: React.ReactNode
}) {
  return (
    <Card className="medical-card">
      <CardHeader className="pb-3">
        <div className="flex items-center gap-2">
          <div className="w-8 h-8 rounded-lg bg-[#038387]/10 flex items-center justify-center">
            <Icon className="w-4 h-4 text-[#038387]" />
          </div>
          <div>
            <CardTitle className="text-sm font-semibold">{title}</CardTitle>
            {description && <CardDescription className="text-[10px] mt-0.5">{description}</CardDescription>}
          </div>
        </div>
      </CardHeader>
      <CardContent className="space-y-0 divide-y divide-border/50">
        {children}
      </CardContent>
    </Card>
  )
}

function SelectRow({ label, icon: Icon, value, onValueChange, options }: {
  label: string
  icon?: React.ComponentType<{ className?: string }>
  value: string
  onValueChange: (v: string) => void
  options: { value: string; label: string }[]
}) {
  return (
    <div className="flex items-center justify-between py-3.5 group hover:bg-muted/20 -mx-2 px-2 rounded-lg transition-colors">
      <div className="flex items-center gap-3">
        {Icon && (
          <div className="w-8 h-8 rounded-lg bg-muted/50 flex items-center justify-center shrink-0">
            <Icon className="w-4 h-4 text-muted-foreground" />
          </div>
        )}
        <Label className="text-sm font-medium">{label}</Label>
      </div>
      <Select value={value} onValueChange={onValueChange}>
        <SelectTrigger className="w-48 h-8 text-xs">
          <SelectValue />
        </SelectTrigger>
        <SelectContent>
          {options.map((opt) => (
            <SelectItem key={opt.value} value={opt.value} className="text-xs">
              {opt.label}
            </SelectItem>
          ))}
        </SelectContent>
      </Select>
    </div>
  )
}

/* ─── Main Settings Page ─── */

const parseApiError = async (res: Response, fallbackMessage: string): Promise<string> => {
  try {
    const json = await res.json()
    const parsed = authApiErrorSchema.safeParse(json)
    if (parsed.success) {
      return parsed.data.error
    }
  } catch {
    // ignore JSON parse error
  }
  return fallbackMessage
}

export function SettingsPage() {
  const { language, activeCompany } = useAppStore()
  const isAr = language === 'ar'
  const [hasChanges, setHasChanges] = useState(false)
  const [saving, setSaving] = useState(false)

  // General
  const [orgName, setOrgName] = useState(activeCompany?.name || 'Riverside Health Clinics')
  const [orgNameAr, setOrgNameAr] = useState(activeCompany?.name_ar || 'عيادات ريفرسايد الصحية')
  const [orgEmail, setOrgEmail] = useState('admin@riversidehealth.example')
  const [orgPhone, setOrgPhone] = useState('+1 (312) 555-0190')
  const [orgWebsite, setOrgWebsite] = useState('https://riversidehealth.example')
  const [orgAddress, setOrgAddress] = useState('420 W Wrightwood Ave, Chicago, IL 60614, USA')
  const [orgLogo, setOrgLogo] = useState<string | null>(null)
  const [languagePref, setLanguagePref] = useState('en')
  const [timezone, setTimezone] = useState('UTC-6')
  const [dateFormat, setDateFormat] = useState('YYYY-MM-DD')
  const [timeFormat, setTimeFormat] = useState<'12h' | '24h'>('12h')
  const [currency, setCurrency] = useState('USD')
  // Fiscal year
  const [fiscalStartMonth, setFiscalStartMonth] = useState('1')
  const [fiscalEndMonth, setFiscalEndMonth] = useState('12')

  // PWA & Mobile
  const [isStandalone, setIsStandalone] = useState(false)
  const [isOnline, setIsOnline] = useState(true)
  const [installPromptAvailable, setInstallPromptAvailable] = useState(false)
  const [installDate, setInstallDate] = useState<string | null>(null)
  const [cacheUsage, setCacheUsage] = useState<{ usage: number; quota: number } | null>(null)
  const [lastSynced, setLastSynced] = useState<string | null>('Dec 12, 2026 08:30')
  const [pwaPushEnabled, setPwaPushEnabled] = useState(false)
  const [pushPermission, setPushPermission] = useState<NotificationPermission | 'unsupported'>('default')
  const [keepScreenAwake, setKeepScreenAwake] = useState(false)
  const [autoRotate, setAutoRotate] = useState(true)
  const [themeColorPreview, setThemeColorPreview] = useState('#038387')
  const [showInAppSwitcher, setShowInAppSwitcher] = useState(true)
  const [mobileCompactMode, setMobileCompactMode] = useState(false)
  const [reduceMotion, setReduceMotion] = useState(false)
  const [hapticFeedback, setHapticFeedback] = useState(true)
  const [defaultNavigation, setDefaultNavigation] = useState<'bottom' | 'side' | 'auto'>('auto')
  // About - update check
  const [checkingUpdate, setCheckingUpdate] = useState(false)
  const [lastUpdateCheck, setLastUpdateCheck] = useState<string>('Dec 12, 2026')

  // Appearance
  const [theme, setTheme] = useState<'light' | 'dark' | 'system'>('light')
  const [accentColor, setAccentColor] = useState('#038387')
  const [sidebarPosition, setSidebarPosition] = useState<'left' | 'right'>('left')
  const [compactMode, setCompactMode] = useState(false)
  const [animationsEnabled, setAnimationsEnabled] = useState(true)

  // Notifications
  const [emailNotifications, setEmailNotifications] = useState(true)
  const [smsAlerts, setSmsAlerts] = useState(false)
  const [pushNotifications, setPushNotifications] = useState(true)
  const [notificationSounds, setNotificationSounds] = useState(true)
  const [appointmentReminders, setAppointmentReminders] = useState(true)
  const [labResultAlerts, setLabResultAlerts] = useState(true)
  const [billingAlerts, setBillingAlerts] = useState(true)
  const [systemAlerts, setSystemAlerts] = useState(true)

  // Security
  const [twoFactorAuth, setTwoFactorAuth] = useState(false)
  const [sessionTimeout, setSessionTimeout] = useState('30')
  const [passwordMinLength, setPasswordMinLength] = useState('8')
  const [requireSpecialChars, setRequireSpecialChars] = useState(true)
  const [requireNumbers, setRequireNumbers] = useState(true)
  const [autoBackup, setAutoBackup] = useState(true)
  const [auditLog, setAuditLog] = useState(true)

  // Audit log entries for Security tab
  const [securityAuditLogs, setSecurityAuditLogs] = useState<Array<{
    id: string
    action: string
    entity: string
    details: string | null
    createdAt: string
    user: { name: string; nameAr: string | null } | null
  }>>([])

  // Integration
  const [apiKeyEnabled, setApiKeyEnabled] = useState(true)
  const [apiKeyValue] = useState('mcr_live_sk_a1b2c3d4e5f6g7h8')
  const [webhookUrl, setWebhookUrl] = useState('https://hooks.medcore.com/v1/events')
  const [hl7Enabled, setHl7Enabled] = useState(false)
  const [fhirEnabled, setFhirEnabled] = useState(true)
  const [fhirServer, setFhirServer] = useState('https://fhir.medcore.com/r4')
  const [labSystemConnected, setLabSystemConnected] = useState(true)
  const [insuranceConnected, setInsuranceConnected] = useState(true)
  const [pharmacyConnected, setPharmacyConnected] = useState(true)

  const markChanged = useCallback(() => setHasChanges(true), [])

  // Fetch last 5 audit logs for Security tab
  const fetchSecurityAuditLogs = async () => {
    try {
      const res = await fetch('/api/audit?limit=5')
      if (res.ok) {
        const data = await res.json()
        setSecurityAuditLogs(data.logs || [])
      }
    } catch {
      // ignore
    }
  }

  useEffect(() => {
    // eslint-disable-next-line react-hooks/set-state-in-effect
    void fetchSecurityAuditLogs()
  }, [])

  // PWA & Mobile effects
  useEffect(() => {
    if (typeof window === 'undefined') return

    // Sync PWA state with browser APIs
    const syncPwaState = () => {
      setIsStandalone(window.matchMedia('(display-mode: standalone)').matches)
      setIsOnline(navigator.onLine)

      const stored = localStorage.getItem('pwa_install_date')
      if (stored) {
        setInstallDate(stored)
      }

      if ('Notification' in window) {
        setPushPermission(Notification.permission)
      } else {
        setPushPermission('unsupported')
      }

      if (navigator.storage?.estimate) {
        void navigator.storage.estimate().then((est) => {
          setCacheUsage({ usage: est.usage || 0, quota: est.quota || 0 })
        })
      }
    }
    syncPwaState()

    // Listen for install prompt
    const handleBeforeInstall = (e: BeforeInstallPromptEvent) => {
      e.preventDefault()
      setInstallPromptAvailable(true)
      // Store event for later use
      window.__pwaInstallPrompt = e
    }
    window.addEventListener('beforeinstallprompt', handleBeforeInstall)

    // Listen for online/offline
    const handleOnline = () => setIsOnline(true)
    const handleOffline = () => setIsOnline(false)
    window.addEventListener('online', handleOnline)
    window.addEventListener('offline', handleOffline)

    // Listen for app installed
    const handleAppInstalled = () => {
      const now = new Date().toISOString()
      localStorage.setItem('pwa_install_date', now)
      setInstallDate(now)
      setInstallPromptAvailable(false)
      toast.success(isAr ? 'تم تثبيت التطبيق بنجاح!' : 'App installed successfully!')
    }
    window.addEventListener('appinstalled', handleAppInstalled)

    return () => {
      window.removeEventListener('beforeinstallprompt', handleBeforeInstall)
      window.removeEventListener('online', handleOnline)
      window.removeEventListener('offline', handleOffline)
      window.removeEventListener('appinstalled', handleAppInstalled)
    }
  }, [isAr])

  // Wake Lock effect
  useEffect(() => {
    let isCancelled = false
    let currentWakeLock: ScreenWakeLockSentinel | null = null

    if (typeof window !== 'undefined' && keepScreenAwake && navigator.wakeLock) {
      void navigator.wakeLock.request('screen')
        .then((lock) => {
          if (isCancelled) {
            void lock.release()
          } else {
            currentWakeLock = lock
          }
        })
        .catch(() => {
          // silently fail
        })
    }

    return () => {
      isCancelled = true
      if (currentWakeLock) {
        void currentWakeLock.release()
      }
    }
  }, [keepScreenAwake])

  const handleSave = useCallback(() => {
    setSaving(true)
    setTimeout(() => {
      setSaving(false)
      setHasChanges(false)
      toast.success(
        isAr ? 'تم حفظ الإعدادات بنجاح' : 'Settings saved successfully',
        {
          description: isAr ? 'تم تحديث جميع التغييرات' : 'All changes have been updated',
        }
      )
    }, 800)
  }, [isAr])

  const handleCopyKey = useCallback(() => {
    navigator.clipboard.writeText(apiKeyValue)
    toast.success(isAr ? 'تم نسخ مفتاح API' : 'API key copied to clipboard')
  }, [isAr, apiKeyValue])

  /* ─── PWA Handlers ─── */
  const handleInstallPwa = useCallback(() => {
    if (typeof window === 'undefined') return
    const prompt = window.__pwaInstallPrompt
    if (prompt) {
      void prompt.prompt()
      void prompt.userChoice.then((result) => {
        if (result.outcome === 'accepted') {
          toast.success(isAr ? 'جارٍ تثبيت التطبيق...' : 'Installing app...')
        }
        delete window.__pwaInstallPrompt
        setInstallPromptAvailable(false)
      })
    } else {
      toast.info(isAr ? 'التطبيق متاح كتطبيق ويب تقدمي — أضفه إلى الشاشة الرئيسية من المتصفح' : 'App is a PWA — add it to home screen from browser menu')
    }
  }, [isAr])

  const handleClearCache = useCallback(async () => {
    if (typeof window === 'undefined' || !('caches' in window)) {
      toast.error(isAr ? 'واجهة التخزين المؤقت غير مدعومة' : 'Cache API not supported')
      return
    }
    try {
      const keys = await caches.keys()
      for (const key of keys) {
        await caches.delete(key)
      }
      setCacheUsage({ usage: 0, quota: cacheUsage?.quota || 0 })
      toast.success(isAr ? 'تم مسح التخزين المؤقت بنجاح' : 'Cache cleared successfully')
    } catch {
      toast.error(isAr ? 'فشل مسح التخزين المؤقت' : 'Failed to clear cache')
    }
  }, [isAr, cacheUsage])

  const handleTestNotification = useCallback(() => {
    if (typeof window === 'undefined') return
    if (!('Notification' in window)) {
      toast.error(isAr ? 'الإشعارات غير مدعومة في هذا المتصفح' : 'Notifications not supported in this browser')
      return
    }
    void Notification.requestPermission().then((permission) => {
      setPushPermission(permission)
      if (permission === 'granted') {
        new Notification('MedCore ERP', {
          body: isAr ? '🔔 هذا إشعار اختبار من نظام ميدكور' : '🔔 This is a test notification from MedCore ERP',
          icon: '/favicon.ico',
          badge: '/favicon.ico',
        })
        toast.success(isAr ? 'تم إرسال إشعار الاختبار' : 'Test notification sent')
      } else {
        toast.warning(isAr ? 'تم رفض إذن الإشعارات' : 'Notification permission denied')
      }
    })
  }, [isAr])

  const handleCheckForUpdates = useCallback(() => {
    setCheckingUpdate(true)
    setTimeout(() => {
      setCheckingUpdate(false)
      setLastUpdateCheck(new Date().toLocaleDateString(isAr ? 'ar' : 'en', { month: 'short', day: 'numeric', year: 'numeric' }))
      toast.success(
        isAr ? 'أنت تستخدم أحدث إصدار (v2.4.1)' : 'You are on the latest version (v2.4.1)',
        { description: isAr ? 'لا توجد تحديثات متاحة' : 'No updates available' }
      )
    }, 2000)
  }, [isAr])

  const handleHapticTest = useCallback(() => {
    if (typeof navigator !== 'undefined' && 'vibrate' in navigator) {
      navigator.vibrate(50)
    }
  }, [])

  // Helper: format bytes
  const formatBytes = useCallback((bytes: number) => {
    if (bytes === 0) return '0 B'
    const k = 1024
    const sizes = ['B', 'KB', 'MB', 'GB']
    const i = Math.floor(Math.log(bytes) / Math.log(k))
    return parseFloat((bytes / Math.pow(k, i)).toFixed(1)) + ' ' + sizes[i]
  }, [])

  /* ─── Users & Roles State ─── */
  const [usersList, setUsersList] = useState<UserListItem[]>([])
  const [rolesList, setRolesList] = useState<RoleListItem[]>([])
  const [usersLoading, setUsersLoading] = useState(false)
  const [rolesLoading, setRolesLoading] = useState(false)

  // User dialog
  const [userDialogOpen, setUserDialogOpen] = useState(false)
  const [userEditingId, setUserEditingId] = useState<string | null>(null)
  const [userForm, setUserForm] = useState({ name: '', nameAr: '', email: '', phone: '', password: '', role: 'staff', specialty: '', licenseNumber: '' })

  // Role dialog
  const [roleDialogOpen, setRoleDialogOpen] = useState(false)
  const [roleEditingId, setRoleEditingId] = useState<string | null>(null)
  const [roleForm, setRoleForm] = useState({ name: '', nameAr: '', description: '', permissions: '{}' })

  // Permissions modules
  const permissionModules = [
    'dashboard', 'patients', 'appointments', 'doctors', 'prescriptions',
    'laboratory', 'pharmacy', 'billing', 'rooms', 'nursing', 'hr', 'crm',
    'accounting', 'reports', 'ai-assistant', 'settings', 'notifications', 'telemedicine'
  ]
  const permissionActions = ['read', 'write', 'delete', 'manage']

  // Fetch users
  const fetchUsers = useCallback(async () => {
    setUsersLoading(true)
    try {
      const res = await fetch('/api/auth/users')
      if (res.ok) {
        const data = await res.json()
        const parsed = usersListSuccessSchema.safeParse(data)
        if (parsed.success) {
          setUsersList(parsed.data.users)
        } else {
          toast.error(isAr ? 'فشل التنسيق لاستجابة المستخدمين' : 'Invalid users response format')
        }
      } else {
        toast.error(isAr ? 'فشل جلب المستخدمين' : 'Failed to fetch users')
      }
    } catch (err) {
      console.error('Fetch users error:', err)
      toast.error(isAr ? 'خطأ في الاتصال أثناء جلب المستخدمين' : 'Connection error while fetching users')
    }
    setUsersLoading(false)
  }, [isAr])

  // Fetch roles
  const fetchRoles = useCallback(async () => {
    setRolesLoading(true)
    try {
      const res = await fetch('/api/auth/roles')
      if (res.ok) {
        const data = await res.json()
        const parsed = rolesListSuccessSchema.safeParse(data)
        if (parsed.success) {
          setRolesList(parsed.data.roles)
        } else {
          toast.error(isAr ? 'فشل التنسيق لاستجابة الأدوار' : 'Invalid roles response format')
        }
      } else {
        toast.error(isAr ? 'فشل جلب الأدوار' : 'Failed to fetch roles')
      }
    } catch (err) {
      console.error('Fetch roles error:', err)
      toast.error(isAr ? 'خطأ في الاتصال أثناء جلب الأدوار' : 'Connection error while fetching roles')
    }
    setRolesLoading(false)
  }, [isAr])

  useEffect(() => {
    // eslint-disable-next-line react-hooks/set-state-in-effect
    void fetchUsers()
    void fetchRoles()
  }, [fetchUsers, fetchRoles])

  // User CRUD handlers
  const openAddUserDialog = useCallback(() => {
    setUserEditingId(null)
    setUserForm({ name: '', nameAr: '', email: '', phone: '', password: '', role: 'staff', specialty: '', licenseNumber: '' })
    setUserDialogOpen(true)
  }, [])

  const openEditUserDialog = useCallback((user: UserListItem) => {
    setUserEditingId(user.id)
    setUserForm({
      name: user.name || '',
      nameAr: user.nameAr || '',
      email: user.email || '',
      phone: user.phone || '',
      password: '',
      role: user.role || 'staff',
      specialty: '',
      licenseNumber: '',
    })
    setUserDialogOpen(true)
  }, [])

  const handleSaveUser = useCallback(async () => {
    if (!userForm.name || !userForm.email) {
      toast.error(isAr ? 'الاسم والبريد الإلكتروني مطلوبان' : 'Name and email are required')
      return
    }
    if (userForm.role === 'doctor' && (!userForm.specialty || !userForm.licenseNumber)) {
      toast.error(isAr ? 'التخصص ورقم الترخيص مطلوبان للطبيب' : 'Specialty and license number are required for doctors')
      return
    }
    try {
      let res: Response
      let isUpdate = false
      if (userEditingId) {
        isUpdate = true
        const rawPayload: Record<string, string> = {
          id: userEditingId,
          name: userForm.name,
          email: userForm.email,
          role: userForm.role,
        }
        if (userForm.nameAr) rawPayload.nameAr = userForm.nameAr
        if (userForm.phone) rawPayload.phone = userForm.phone
        if (userForm.password) rawPayload.password = userForm.password
        if (userForm.specialty) rawPayload.specialty = userForm.specialty
        if (userForm.licenseNumber) rawPayload.licenseNumber = userForm.licenseNumber

        const parsed = updateUserRequestSchema.safeParse(rawPayload)
        if (!parsed.success) {
          toast.error(isAr ? 'بيانات التحديث غير صالحة' : 'Invalid update data')
          return
        }
        res = await fetch('/api/auth/users', {
          method: 'PUT',
          headers: { 'Content-Type': 'application/json' },
          body: JSON.stringify(parsed.data),
        })
      } else {
        if (!userForm.password) {
          toast.error(isAr ? 'كلمة المرور مطلوبة للمستخدم الجديد' : 'Password is required for new user')
          return
        }
        const rawPayload: Record<string, string> = {
          name: userForm.name,
          email: userForm.email,
          password: userForm.password,
          role: userForm.role,
        }
        if (userForm.nameAr) rawPayload.nameAr = userForm.nameAr
        if (userForm.phone) rawPayload.phone = userForm.phone
        if (userForm.specialty) rawPayload.specialty = userForm.specialty
        if (userForm.licenseNumber) rawPayload.licenseNumber = userForm.licenseNumber

        const parsed = createUserRequestSchema.safeParse(rawPayload)
        if (!parsed.success) {
          toast.error(isAr ? 'بيانات المستخدم غير صالحة' : 'Invalid user data')
          return
        }
        res = await fetch('/api/auth/users', {
          method: 'POST',
          headers: { 'Content-Type': 'application/json' },
          body: JSON.stringify(parsed.data),
        })
      }

      if (res.ok) {
        const json = await res.json()
        const parsedSuccess = userMutationSuccessSchema.safeParse(json)
        if (parsedSuccess.success) {
          toast.success(isUpdate ? (isAr ? 'تم تحديث المستخدم' : 'User updated') : (isAr ? 'تم إنشاء المستخدم' : 'User created'))
          setUserDialogOpen(false)
          fetchUsers()
        } else {
          toast.error(isAr ? 'فشل التنسيق لاستجابة حفظ المستخدم' : 'Invalid response format for user save')
        }
      } else {
        const errorMessage = await parseApiError(res, isAr ? 'فشل العملية' : 'Operation failed')
        toast.error(errorMessage)
      }
    } catch (err) {
      toast.error(isAr ? 'حدث خطأ' : 'An error occurred')
    }
  }, [userForm, userEditingId, isAr, fetchUsers])

  const handleDeleteUser = useCallback(async (userId: string) => {
    try {
      const res = await fetch(`/api/auth/users?id=${userId}`, { method: 'DELETE' })
      if (res.ok) {
        const json = await res.json()
        const parsedSuccess = deleteSuccessSchema.safeParse(json)
        if (parsedSuccess.success) {
          toast.success(isAr ? 'تم حذف المستخدم' : 'User deleted')
          fetchUsers()
        } else {
          toast.error(isAr ? 'فشل التنسيق لاستجابة حذف المستخدم' : 'Invalid response format for user delete')
        }
      } else {
        const errorMessage = await parseApiError(res, isAr ? 'فشل الحذف' : 'Delete failed')
        toast.error(errorMessage)
      }
    } catch (err) {
      toast.error(isAr ? 'حدث خطأ' : 'An error occurred')
    }
  }, [isAr, fetchUsers])

  // Role CRUD handlers
  const openAddRoleDialog = useCallback(() => {
    setRoleEditingId(null)
    setRoleForm({ name: '', nameAr: '', description: '', permissions: '{}' })
    setRoleDialogOpen(true)
  }, [])

  const openEditRoleDialog = useCallback((role: RoleListItem) => {
    setRoleEditingId(role.id)
    setRoleForm({
      name: role.name || '',
      nameAr: role.nameAr || '',
      description: role.description || '',
      permissions: role.permissions || '{}',
    })
    setRoleDialogOpen(true)
  }, [])

  const handleTogglePermission = useCallback((module: string, action: string) => {
    const actionParsed = permissionActionSchema.safeParse(action)
    if (!actionParsed.success) return

    const validAction: PermissionAction = actionParsed.data

    setRoleForm(prev => {
      const perms: PermissionMap = parsePermissionMap(prev.permissions || '{}')
      const currentList = perms[module] || []
      let updatedList: PermissionAction[]
      if (currentList.includes(validAction)) {
        updatedList = currentList.filter(a => a !== validAction)
      } else {
        updatedList = [...currentList, validAction]
      }

      const newPerms: PermissionMap = { ...perms }
      if (updatedList.length > 0) {
        newPerms[module] = updatedList
      } else {
        delete newPerms[module]
      }

      return { ...prev, permissions: JSON.stringify(newPerms) }
    })
  }, [])

  const handleSaveRole = useCallback(async () => {
    if (!roleForm.name) {
      toast.error(isAr ? 'اسم الدور مطلوب' : 'Role name is required')
      return
    }
    try {
      let res: Response
      let isUpdate = false
      if (roleEditingId) {
        isUpdate = true
        const rawPayload: Record<string, string> = {
          id: roleEditingId,
          name: roleForm.name,
          permissions: roleForm.permissions,
        }
        if (roleForm.nameAr) rawPayload.nameAr = roleForm.nameAr
        if (roleForm.description) rawPayload.description = roleForm.description

        const parsed = updateRoleRequestSchema.safeParse(rawPayload)
        if (!parsed.success) {
          toast.error(isAr ? 'بيانات الدور غير صالحة' : 'Invalid role data')
          return
        }
        res = await fetch('/api/auth/roles', {
          method: 'PUT',
          headers: { 'Content-Type': 'application/json' },
          body: JSON.stringify(parsed.data),
        })
      } else {
        const rawPayload: Record<string, string> = {
          name: roleForm.name,
          permissions: roleForm.permissions,
        }
        if (roleForm.nameAr) rawPayload.nameAr = roleForm.nameAr
        if (roleForm.description) rawPayload.description = roleForm.description

        const parsed = createRoleRequestSchema.safeParse(rawPayload)
        if (!parsed.success) {
          toast.error(isAr ? 'بيانات الدور غير صالحة' : 'Invalid role data')
          return
        }
        res = await fetch('/api/auth/roles', {
          method: 'POST',
          headers: { 'Content-Type': 'application/json' },
          body: JSON.stringify(parsed.data),
        })
      }

      if (res.ok) {
        const json = await res.json()
        const parsedSuccess = roleMutationSuccessSchema.safeParse(json)
        if (parsedSuccess.success) {
          toast.success(isUpdate ? (isAr ? 'تم تحديث الدور' : 'Role updated') : (isAr ? 'تم إنشاء الدور' : 'Role created'))
          setRoleDialogOpen(false)
          fetchRoles()
        } else {
          toast.error(isAr ? 'فشل التنسيق لاستجابة حفظ الدور' : 'Invalid response format for role save')
        }
      } else {
        const errorMessage = await parseApiError(res, isAr ? 'فشل العملية' : 'Operation failed')
        toast.error(errorMessage)
      }
    } catch (err) {
      toast.error(isAr ? 'حدث خطأ' : 'An error occurred')
    }
  }, [roleForm, roleEditingId, isAr, fetchRoles])

  const handleDeleteRole = useCallback(async (roleId: string) => {
    try {
      const res = await fetch(`/api/auth/roles?id=${roleId}`, { method: 'DELETE' })
      if (res.ok) {
        const json = await res.json()
        const parsedSuccess = deleteSuccessSchema.safeParse(json)
        if (parsedSuccess.success) {
          toast.success(isAr ? 'تم حذف الدور' : 'Role deleted')
          fetchRoles()
          fetchUsers()
        } else {
          toast.error(isAr ? 'فشل التنسيق لاستجابة حذف الدور' : 'Invalid response format for role delete')
        }
      } else {
        const errorMessage = await parseApiError(res, isAr ? 'فشل الحذف' : 'Delete failed')
        toast.error(errorMessage)
      }
    } catch (err) {
      toast.error(isAr ? 'حدث خطأ' : 'An error occurred')
    }
  }, [isAr, fetchRoles, fetchUsers])

  // Count total permissions for a role
  const countPermissions = useCallback((permissionsStr: string) => {
    const perms: PermissionMap = parsePermissionMap(permissionsStr || '{}')
    let count = 0
    for (const modActions of Object.values(perms)) {
      if (Array.isArray(modActions)) {
        count += modActions.length
      }
    }
    return count
  }, [])

  const tabs = [
    { id: 'general', label: isAr ? 'عام' : 'General', icon: Building2 },
    { id: 'users-roles', label: isAr ? 'المستخدمين والأدوار' : 'Users & Roles', icon: Users },
    { id: 'appearance', label: isAr ? 'المظهر' : 'Appearance', icon: Palette },
    { id: 'notifications', label: isAr ? 'الإشعارات' : 'Notifications', icon: Bell },
    { id: 'security', label: isAr ? 'الأمان' : 'Security', icon: Shield },
    { id: 'integration', label: isAr ? 'التكامل' : 'Integration', icon: Plug },
    { id: 'pwa-mobile', label: isAr ? 'تطبيق الجوال' : 'PWA & Mobile', icon: Smartphone },
    { id: 'about', label: isAr ? 'حول' : 'About', icon: Info },
  ]

  const themeOptions = [
    { value: 'light', label: isAr ? 'فاتح' : 'Light' },
    { value: 'dark', label: isAr ? 'داكن' : 'Dark' },
    { value: 'system', label: isAr ? 'النظام' : 'System' },
  ]

  const accentColors = [
    { color: '#038387', name: 'Teal' },
    { color: '#0d9488', name: 'Teal Light' },
    { color: '#059669', name: 'Emerald' },
    { color: '#0e7490', name: 'Cyan' },
    { color: '#0891b2', name: 'Cyan Dark' },
    { color: '#d97706', name: 'Amber' },
    { color: '#dc2626', name: 'Rose' },
    { color: '#7c3aed', name: 'Violet' },
  ]

  const ThemeIcon = theme === 'light' ? Sun : theme === 'dark' ? Moon : MonitorDot

  return (
    <div className="space-y-6">
      {/* Page Header */}
      <div className="flex items-center justify-between flex-wrap gap-3">
        <div className="flex items-center gap-3">
          <div className="w-12 h-12 rounded-2xl bg-[#038387]/10 flex items-center justify-center shadow-sm">
            <Settings className="w-6 h-6 text-[#038387]" />
          </div>
          <div>
            <h1 className="text-3xl font-extrabold tracking-tight">
              {isAr ? 'إعدادات النظام' : 'System Settings'}
            </h1>
            <p className="text-muted-foreground text-sm mt-0.5">
              {isAr ? 'تكوين وإدارة إعدادات النظام' : 'Configure and manage system settings'}
            </p>
          </div>
        </div>
        <div className="flex items-center gap-2">
          {hasChanges && (
            <motion.div
              initial={{ opacity: 0, scale: 0.9 }}
              animate={{ opacity: 1, scale: 1 }}
              className="flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-amber-500/10 text-amber-600 text-xs"
            >
              <div className="w-1.5 h-1.5 rounded-full bg-amber-500 animate-pulse" />
              {isAr ? 'تغييرات غير محفوظة' : 'Unsaved changes'}
            </motion.div>
          )}
          <Button
            size="sm"
            className="bg-[#038387] hover:bg-[#038387]/90 text-white min-w-[120px]"
            onClick={handleSave}
            disabled={saving}
          >
            {saving ? (
              <RefreshCw className="w-4 h-4 animate-spin" />
            ) : (
              <Save className="w-4 h-4 me-2" />
            )}
            {saving
              ? isAr ? 'جارٍ الحفظ...' : 'Saving...'
              : isAr ? 'حفظ التغييرات' : 'Save Changes'}
          </Button>
        </div>
      </div>

      {/* Settings Tabs */}
      <Tabs defaultValue="general" className="space-y-6">
        <TabsList className="flex flex-wrap h-auto gap-1 bg-muted/50 p-1">
          {tabs.map((tab) => {
            const Icon = tab.icon
            return (
              <TabsTrigger
                key={tab.id}
                value={tab.id}
                className="text-xs gap-1.5 px-3 py-2 data-[state=active]:bg-[#038387] data-[state=active]:text-white"
              >
                <Icon className="w-3.5 h-3.5" />
                {tab.label}
              </TabsTrigger>
            )
          })}
        </TabsList>

        {/* ═══════ General Tab ═══════ */}
        <TabsContent value="general" className="space-y-4">
          {/* ── Organization Profile ── */}
          <SectionCard
            title={isAr ? 'ملف المنظمة' : 'Organization Profile'}
            description={isAr ? 'المعلومات الأساسية والعلامة التجارية للمستشفى' : 'Hospital branding and basic information'}
            icon={Building2}
          >
            <div className="pt-2 space-y-4">
              <div className="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div className="space-y-1.5">
                  <Label className="text-xs font-medium flex items-center gap-1.5">
                    <Building2 className="w-3 h-3 text-muted-foreground" />
                    {isAr ? 'اسم المستشفى (إنجليزي)' : 'Hospital Name (English)'}
                  </Label>
                  <Input
                    value={orgName}
                    onChange={(e) => { setOrgName(e.target.value); markChanged() }}
                    className="h-9 text-sm"
                  />
                </div>
                <div className="space-y-1.5">
                  <Label className="text-xs font-medium flex items-center gap-1.5">
                    <Building2 className="w-3 h-3 text-muted-foreground" />
                    {isAr ? 'اسم المستشفى (عربي)' : 'Hospital Name (Arabic)'}
                  </Label>
                  <Input
                    value={orgNameAr}
                    onChange={(e) => { setOrgNameAr(e.target.value); markChanged() }}
                    className="h-9 text-sm"
                    dir="rtl"
                  />
                </div>
              </div>

              {/* Logo Upload (visual) */}
              <div className="flex items-start gap-4">
                <div className="w-20 h-20 rounded-xl border-2 border-dashed border-border flex items-center justify-center bg-muted/20 shrink-0 overflow-hidden">
                  {orgLogo ? (
                    <img src={orgLogo} alt="Logo" className="w-full h-full object-cover" />
                  ) : (
                    <div className="text-center">
                      <ImageIcon className="w-6 h-6 text-muted-foreground/40 mx-auto" />
                      <span className="text-[9px] text-muted-foreground/50 mt-0.5 block">{isAr ? 'الشعار' : 'Logo'}</span>
                    </div>
                  )}
                </div>
                <div className="flex-1 space-y-2">
                  <Button
                    variant="outline"
                    size="sm"
                    className="text-xs"
                    onClick={() => toast.info(isAr ? 'ميزة رفع الشعار متاحة في الإنتاج' : 'Logo upload available in production')}
                  >
                    <Upload className="w-3.5 h-3.5 me-1.5" />
                    {isAr ? 'رفع الشعار' : 'Upload Logo'}
                  </Button>
                  <p className="text-[10px] text-muted-foreground">
                    {isAr ? 'PNG أو JPG، حد أقصى 2 ميغابايت' : 'PNG or JPG, max 2 MB'}
                  </p>
                </div>
              </div>

              <div className="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div className="space-y-1.5">
                  <Label className="text-xs font-medium flex items-center gap-1.5">
                    <MapPin className="w-3 h-3 text-muted-foreground" />
                    {isAr ? 'العنوان' : 'Address'}
                  </Label>
                  <Input
                    value={orgAddress}
                    onChange={(e) => { setOrgAddress(e.target.value); markChanged() }}
                    className="h-9 text-sm"
                  />
                </div>
                <div className="space-y-1.5">
                  <Label className="text-xs font-medium flex items-center gap-1.5">
                    <Phone className="w-3 h-3 text-muted-foreground" />
                    {isAr ? 'الهاتف' : 'Phone'}
                  </Label>
                  <Input
                    value={orgPhone}
                    onChange={(e) => { setOrgPhone(e.target.value); markChanged() }}
                    className="h-9 text-sm"
                  />
                </div>
              </div>

              <div className="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div className="space-y-1.5">
                  <Label className="text-xs font-medium flex items-center gap-1.5">
                    <Mail className="w-3 h-3 text-muted-foreground" />
                    {isAr ? 'البريد الإلكتروني' : 'Email'}
                  </Label>
                  <Input
                    type="email"
                    value={orgEmail}
                    onChange={(e) => { setOrgEmail(e.target.value); markChanged() }}
                    className="h-9 text-sm"
                  />
                </div>
                <div className="space-y-1.5">
                  <Label className="text-xs font-medium flex items-center gap-1.5">
                    <Globe className="w-3 h-3 text-muted-foreground" />
                    {isAr ? 'الموقع الإلكتروني' : 'Website'}
                  </Label>
                  <Input
                    value={orgWebsite}
                    onChange={(e) => { setOrgWebsite(e.target.value); markChanged() }}
                    className="h-9 text-sm"
                  />
                </div>
              </div>
            </div>
          </SectionCard>

          <div className="grid grid-cols-1 lg:grid-cols-2 gap-4">
            <SectionCard
              title={isAr ? 'المنطقة والتنسيق' : 'Locale & Format'}
              description={isAr ? 'إعدادات المنطقة الزمنية والتنسيق' : 'Timezone and format configuration'}
              icon={Globe}
            >
              <div className="pt-1">
                <SelectRow
                  label={isAr ? 'اللغة' : 'Language'}
                  icon={Globe}
                  value={languagePref}
                  onValueChange={(v) => { setLanguagePref(v); markChanged() }}
                  options={[
                    { value: 'en', label: 'English' },
                    { value: 'ar', label: 'العربية (Arabic)' },
                    { value: 'fr', label: 'Français (French)' },
                  ]}
                />
                <SelectRow
                  label={isAr ? 'المنطقة الزمنية' : 'Timezone'}
                  icon={Clock}
                  value={timezone}
                  onValueChange={(v) => { setTimezone(v); markChanged() }}
                  options={[
                    { value: 'UTC+0', label: 'UTC+0 (London)' },
                    { value: 'UTC+1', label: 'UTC+1 (Paris/Berlin)' },
                    { value: 'UTC-6', label: 'UTC-6 (Chicago / Central Time)' },
                    { value: 'UTC-5', label: 'UTC-5 (New York / Eastern Time)' },
                    { value: 'UTC+0', label: 'UTC+0 (London / GMT)' },
                    { value: 'UTC+4', label: 'UTC+4 (Dubai)' },
                    { value: 'UTC+5.5', label: 'UTC+5:30 (Mumbai)' },
                    { value: 'UTC+8', label: 'UTC+8 (Singapore)' },
                    { value: 'UTC-5', label: 'UTC-5 (New York)' },
                    { value: 'UTC-8', label: 'UTC-8 (Los Angeles)' },
                  ]}
                />
                <SelectRow
                  label={isAr ? 'تنسيق التاريخ' : 'Date Format'}
                  icon={CalendarIcon}
                  value={dateFormat}
                  onValueChange={(v) => { setDateFormat(v); markChanged() }}
                  options={[
                    { value: 'YYYY-MM-DD', label: 'YYYY-MM-DD (2026-12-12)' },
                    { value: 'DD/MM/YYYY', label: 'DD/MM/YYYY (15/01/2025)' },
                    { value: 'MM/DD/YYYY', label: 'MM/DD/YYYY (01/15/2025)' },
                    { value: 'DD-MMM-YYYY', label: 'DD-MMM-YYYY (15-Jan-2025)' },
                  ]}
                />
                <SelectRow
                  label={isAr ? 'تنسيق الوقت' : 'Time Format'}
                  icon={Clock}
                  value={timeFormat}
                  onValueChange={(v) => { setTimeFormat(v as '12h' | '24h'); markChanged() }}
                  options={[
                    { value: '24h', label: isAr ? '24 ساعة (14:30)' : '24-hour (14:30)' },
                    { value: '12h', label: isAr ? '12 ساعة (2:30 PM)' : '12-hour (2:30 PM)' },
                  ]}
                />
                <SelectRow
                  label={isAr ? 'العملة' : 'Currency'}
                  icon={DollarSign}
                  value={currency}
                  onValueChange={(v) => { setCurrency(v); markChanged() }}
                  options={[
                    { value: 'USD', label: 'USD ($) - US Dollar' },
                    { value: 'EUR', label: 'EUR (€) - Euro' },
                    { value: 'GBP', label: 'GBP (£) - British Pound' },
                    { value: 'SAR', label: 'SAR (﷼) - Saudi Riyal' },
                    { value: 'AED', label: 'AED (د.إ) - UAE Dirham' },
                  ]}
                />
              </div>
            </SectionCard>

            {/* ── Fiscal Year Settings ── */}
            <SectionCard
              title={isAr ? 'إعدادات السنة المالية' : 'Fiscal Year Settings'}
              description={isAr ? 'تحديد فترة السنة المالية للمؤسسة' : 'Define the organization fiscal year period'}
              icon={CalendarDays}
            >
              <div className="pt-1">
                <SelectRow
                  label={isAr ? 'بداية السنة المالية' : 'Fiscal Year Start'}
                  icon={CalendarDays}
                  value={fiscalStartMonth}
                  onValueChange={(v) => { setFiscalStartMonth(v); markChanged() }}
                  options={[
                    { value: '1', label: isAr ? 'يناير (1)' : 'January (1)' },
                    { value: '4', label: isAr ? 'أبريل (4)' : 'April (4)' },
                    { value: '7', label: isAr ? 'يوليو (7)' : 'July (7)' },
                    { value: '10', label: isAr ? 'أكتوبر (10)' : 'October (10)' },
                  ]}
                />
                <SelectRow
                  label={isAr ? 'نهاية السنة المالية' : 'Fiscal Year End'}
                  icon={CalendarDays}
                  value={fiscalEndMonth}
                  onValueChange={(v) => { setFiscalEndMonth(v); markChanged() }}
                  options={[
                    { value: '3', label: isAr ? 'مارس (3)' : 'March (3)' },
                    { value: '6', label: isAr ? 'يونيو (6)' : 'June (6)' },
                    { value: '9', label: isAr ? 'سبتمبر (9)' : 'September (9)' },
                    { value: '12', label: isAr ? 'ديسمبر (12)' : 'December (12)' },
                  ]}
                />
                <div className="py-3.5">
                  <div className="flex items-center justify-between">
                    <div className="flex items-center gap-3">
                      <div className="w-8 h-8 rounded-lg bg-muted/50 flex items-center justify-center">
                        <Sparkles className="w-4 h-4 text-muted-foreground" />
                      </div>
                      <div>
                        <p className="text-sm font-medium">{isAr ? 'السنة المالية الحالية' : 'Current Fiscal Year'}</p>
                        <p className="text-[10px] text-muted-foreground">
                          {fiscalStartMonth === '1' && fiscalEndMonth === '12'
                            ? `FY 2025 (${isAr ? 'يناير' : 'Jan'} 2025 – ${isAr ? 'ديسمبر' : 'Dec'} 2025)`
                            : `FY 2025 (${isAr ? 'شهر' : 'Month'} ${fiscalStartMonth} – ${fiscalEndMonth})`}
                        </p>
                      </div>
                    </div>
                    <Badge variant="secondary" className="text-xs bg-[#038387]/10 text-[#038387]">
                      {isAr ? 'نشط' : 'Active'}
                    </Badge>
                  </div>
                </div>
              </div>
            </SectionCard>
          </div>
        </TabsContent>

        {/* ═══════ Users & Roles Tab ═══════ */}
        <TabsContent value="users-roles" className="space-y-6">
          {/* ── Users Management ── */}
          <SectionCard
            title={isAr ? 'إدارة المستخدمين' : 'Users Management'}
            description={isAr ? 'إدارة حسابات المستخدمين والأدوار' : 'Manage user accounts and roles'}
            icon={UserPlus}
          >
            <div className="pt-2">
              <div className="flex items-center justify-between mb-4">
                <div className="flex items-center gap-2">
                  <Badge variant="secondary" className="text-xs bg-[#038387]/10 text-[#038387]">
                    {usersList.length} {isAr ? 'مستخدم' : 'users'}
                  </Badge>
                </div>
                <Button
                  size="sm"
                  className="bg-[#038387] hover:bg-[#038387]/90 text-white text-xs gap-1.5"
                  onClick={openAddUserDialog}
                >
                  <Plus className="w-3.5 h-3.5" />
                  {isAr ? 'إضافة مستخدم' : 'Add User'}
                </Button>
              </div>

              {usersLoading ? (
                <div className="flex items-center justify-center py-8">
                  <RefreshCw className="w-5 h-5 animate-spin text-muted-foreground" />
                </div>
              ) : (
                <div className="border rounded-lg overflow-hidden">
                  <div className="max-h-[400px] overflow-y-auto">
                    <Table>
                      <TableHeader>
                        <TableRow className="bg-muted/30 hover:bg-muted/30">
                          <TableHead className="text-xs font-semibold">{isAr ? 'الاسم' : 'Name'}</TableHead>
                          <TableHead className="text-xs font-semibold">{isAr ? 'البريد الإلكتروني' : 'Email'}</TableHead>
                          <TableHead className="text-xs font-semibold">{isAr ? 'الدور' : 'Role'}</TableHead>
                          <TableHead className="text-xs font-semibold">{isAr ? 'الحالة' : 'Status'}</TableHead>
                          <TableHead className="text-xs font-semibold">{isAr ? 'آخر دخول' : 'Last Login'}</TableHead>
                          <TableHead className="text-xs font-semibold text-end">{isAr ? 'إجراءات' : 'Actions'}</TableHead>
                        </TableRow>
                      </TableHeader>
                      <TableBody>
                        {usersList.length === 0 ? (
                          <TableRow>
                            <TableCell colSpan={6} className="text-center py-8 text-muted-foreground text-xs">
                              {isAr ? 'لا يوجد مستخدمين بعد' : 'No users yet'}
                            </TableCell>
                          </TableRow>
                        ) : (
                          usersList.map((user) => (
                            <TableRow key={user.id} className="group">
                              <TableCell className="text-xs font-medium">
                                <div className="flex items-center gap-2">
                                  <div className="w-7 h-7 rounded-full bg-[#038387]/10 flex items-center justify-center shrink-0">
                                    <span className="text-[10px] font-bold text-[#038387]">
                                      {user.name?.charAt(0)?.toUpperCase() || '?'}
                                    </span>
                                  </div>
                                  <div>
                                    <div className="font-medium">{user.name}</div>
                                    {user.nameAr && (
                                      <div className="text-[10px] text-muted-foreground">{user.nameAr}</div>
                                    )}
                                  </div>
                                </div>
                              </TableCell>
                              <TableCell className="text-xs">{user.email}</TableCell>
                              <TableCell className="text-xs">
                                <Badge
                                  variant="secondary"
                                  className={`text-[10px] font-medium ${
                                    user.role === 'admin'
                                      ? 'bg-amber-500/10 text-amber-600'
                                      : user.role === 'doctor'
                                        ? 'bg-emerald-500/10 text-emerald-600'
                                        : user.role === 'nurse'
                                          ? 'bg-sky-500/10 text-sky-600'
                                          : 'bg-[#038387]/10 text-[#038387]'
                                  }`}
                                >
                                  {user.roleObj?.nameAr || user.role}
                                </Badge>
                              </TableCell>
                              <TableCell className="text-xs">
                                <Badge
                                  variant="secondary"
                                  className={`text-[10px] ${
                                    user.status === 'active'
                                      ? 'bg-emerald-500/10 text-emerald-600'
                                      : 'bg-rose-500/10 text-rose-600'
                                  }`}
                                >
                                  <div className={`w-1.5 h-1.5 rounded-full me-1 ${user.status === 'active' ? 'bg-emerald-500' : 'bg-rose-500'}`} />
                                  {user.status === 'active'
                                    ? (isAr ? 'نشط' : 'Active')
                                    : (isAr ? 'غير نشط' : 'Inactive')}
                                </Badge>
                              </TableCell>
                              <TableCell className="text-xs text-muted-foreground">
                                {user.lastLogin
                                  ? new Date(user.lastLogin).toLocaleDateString(isAr ? 'ar' : 'en', { month: 'short', day: 'numeric', hour: '2-digit', minute: '2-digit' })
                                  : '—'}
                              </TableCell>
                              <TableCell className="text-end">
                                <div className="flex items-center justify-end gap-1">
                                  <Button
                                    variant="ghost"
                                    size="icon"
                                    className="w-7 h-7 opacity-0 group-hover:opacity-100 transition-opacity"
                                    onClick={() => openEditUserDialog(user)}
                                  >
                                    <Pencil className="w-3.5 h-3.5" />
                                  </Button>
                                  <Button
                                    variant="ghost"
                                    size="icon"
                                    className="w-7 h-7 opacity-0 group-hover:opacity-100 transition-opacity text-rose-500 hover:text-rose-600 hover:bg-rose-500/10"
                                    onClick={() => handleDeleteUser(user.id)}
                                  >
                                    <Trash2 className="w-3.5 h-3.5" />
                                  </Button>
                                </div>
                              </TableCell>
                            </TableRow>
                          ))
                        )}
                      </TableBody>
                    </Table>
                  </div>
                </div>
              )}
            </div>
          </SectionCard>

          {/* ── Roles Management ── */}
          <SectionCard
            title={isAr ? 'إدارة الأدوار' : 'Roles Management'}
            description={isAr ? 'إنشاء وتكوين أدوار وصلاحيات المستخدمين' : 'Create and configure user roles and permissions'}
            icon={ShieldCheck}
          >
            <div className="pt-2">
              <div className="flex items-center justify-between mb-4">
                <div className="flex items-center gap-2">
                  <Badge variant="secondary" className="text-xs bg-[#038387]/10 text-[#038387]">
                    {rolesList.length} {isAr ? 'دور' : 'roles'}
                  </Badge>
                </div>
                <Button
                  size="sm"
                  className="bg-[#038387] hover:bg-[#038387]/90 text-white text-xs gap-1.5"
                  onClick={openAddRoleDialog}
                >
                  <Plus className="w-3.5 h-3.5" />
                  {isAr ? 'إضافة دور' : 'Add Role'}
                </Button>
              </div>

              {rolesLoading ? (
                <div className="flex items-center justify-center py-8">
                  <RefreshCw className="w-5 h-5 animate-spin text-muted-foreground" />
                </div>
              ) : (
                <div className="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-3">
                  {rolesList.length === 0 ? (
                    <div className="col-span-full text-center py-8 text-muted-foreground text-xs">
                      {isAr ? 'لا توجد أدوار بعد' : 'No roles yet'}
                    </div>
                  ) : (
                    rolesList.map((role) => (
                      <motion.div
                        key={role.id}
                        initial={{ opacity: 0, y: 8 }}
                        animate={{ opacity: 1, y: 0 }}
                        transition={{ duration: 0.2 }}
                        className="border rounded-xl p-4 hover:border-[#038387]/30 hover:shadow-sm transition-all group"
                      >
                        <div className="flex items-start justify-between mb-3">
                          <div className="flex items-center gap-2.5">
                            <div className="w-9 h-9 rounded-lg bg-[#038387]/10 flex items-center justify-center shrink-0">
                              <ShieldCheck className="w-4 h-4 text-[#038387]" />
                            </div>
                            <div>
                              <h4 className="text-sm font-semibold">{role.name}</h4>
                              {role.nameAr && (
                                <p className="text-[10px] text-muted-foreground">{role.nameAr}</p>
                              )}
                            </div>
                          </div>
                          <div className="flex items-center gap-1 opacity-0 group-hover:opacity-100 transition-opacity">
                            <Button
                              variant="ghost"
                              size="icon"
                              className="w-7 h-7"
                              onClick={() => openEditRoleDialog(role)}
                            >
                              <Pencil className="w-3.5 h-3.5" />
                            </Button>
                            <Button
                              variant="ghost"
                              size="icon"
                              className="w-7 h-7 text-rose-500 hover:text-rose-600 hover:bg-rose-500/10"
                              onClick={() => handleDeleteRole(role.id)}
                            >
                              <Trash2 className="w-3.5 h-3.5" />
                            </Button>
                          </div>
                        </div>
                        {role.description && (
                          <p className="text-xs text-muted-foreground mb-3 line-clamp-2">{role.description}</p>
                        )}
                        <div className="flex items-center gap-3">
                          <div className="flex items-center gap-1.5 text-[10px] text-muted-foreground">
                            <Users className="w-3 h-3" />
                            <span>{role._count?.users || 0} {isAr ? 'مستخدم' : 'users'}</span>
                          </div>
                          <div className="w-px h-3 bg-border" />
                          <div className="flex items-center gap-1.5 text-[10px] text-muted-foreground">
                            <Key className="w-3 h-3" />
                            <span>{countPermissions(role.permissions)} {isAr ? 'صلاحية' : 'permissions'}</span>
                          </div>
                        </div>
                      </motion.div>
                    ))
                  )}
                </div>
              )}
            </div>
          </SectionCard>

          {/* ── User Add/Edit Dialog ── */}
          <Dialog open={userDialogOpen} onOpenChange={setUserDialogOpen}>
            <DialogContent className="sm:max-w-[480px]">
              <DialogHeader>
                <DialogTitle className="text-sm font-semibold flex items-center gap-2">
                  <UserPlus className="w-4 h-4 text-[#038387]" />
                  {userEditingId
                    ? (isAr ? 'تعديل المستخدم' : 'Edit User')
                    : (isAr ? 'إضافة مستخدم جديد' : 'Add New User')}
                </DialogTitle>
                <DialogDescription className="text-xs">
                  {userEditingId
                    ? (isAr ? 'تحديث بيانات المستخدم' : 'Update user information')
                    : (isAr ? 'إنشاء حساب مستخدم جديد' : 'Create a new user account')}
                </DialogDescription>
              </DialogHeader>
              <div className="grid gap-3 py-2">
                <div className="grid grid-cols-2 gap-3">
                  <div className="space-y-1.5">
                    <Label className="text-xs font-medium">{isAr ? 'الاسم (إنجليزي)' : 'Name (English)'}</Label>
                    <Input
                      value={userForm.name}
                      onChange={(e) => setUserForm(p => ({ ...p, name: e.target.value }))}
                      className="h-9 text-sm"
                      placeholder={isAr ? 'John Doe' : 'John Doe'}
                    />
                  </div>
                  <div className="space-y-1.5">
                    <Label className="text-xs font-medium">{isAr ? 'الاسم (عربي)' : 'Name (Arabic)'}</Label>
                    <Input
                      value={userForm.nameAr}
                      onChange={(e) => setUserForm(p => ({ ...p, nameAr: e.target.value }))}
                      className="h-9 text-sm"
                      placeholder={isAr ? 'محمد أحمد' : 'محمد أحمد'}
                      dir="rtl"
                    />
                  </div>
                </div>
                <div className="space-y-1.5">
                  <Label className="text-xs font-medium">{isAr ? 'البريد الإلكتروني' : 'Email'}</Label>
                  <Input
                    type="email"
                    value={userForm.email}
                    onChange={(e) => setUserForm(p => ({ ...p, email: e.target.value }))}
                    className="h-9 text-sm"
                    placeholder="user@example.com"
                  />
                </div>
                <div className="space-y-1.5">
                  <Label className="text-xs font-medium">{isAr ? 'الهاتف' : 'Phone'}</Label>
                  <Input
                    value={userForm.phone}
                    onChange={(e) => setUserForm(p => ({ ...p, phone: e.target.value }))}
                    className="h-9 text-sm"
                    placeholder="+966 5xx xxx xxxx"
                  />
                </div>
                <div className="space-y-1.5">
                  <Label className="text-xs font-medium">
                    {isAr ? 'كلمة المرور' : 'Password'}
                    {!userEditingId && <span className="text-rose-500 ms-1">*</span>}
                  </Label>
                  <Input
                    type="password"
                    value={userForm.password}
                    onChange={(e) => setUserForm(p => ({ ...p, password: e.target.value }))}
                    className="h-9 text-sm"
                    placeholder={userEditingId ? (isAr ? 'اتركها فارغة للإبقاء' : 'Leave empty to keep') : '••••••••'}
                  />
                </div>
                <div className="space-y-1.5">
                  <Label className="text-xs font-medium">{isAr ? 'الدور' : 'Role'}</Label>
                  <Select value={userForm.role} onValueChange={(v) => setUserForm(p => ({ ...p, role: v }))}>
                    <SelectTrigger className="h-9 text-sm">
                      <SelectValue />
                    </SelectTrigger>
                    <SelectContent>
                      {rolesList.filter((r) => ['doctor', 'staff', 'nurse', 'receptionist'].includes(r.name.toLowerCase())).map((r) => (
                        <SelectItem key={r.id} value={r.name.toLowerCase()} className="text-xs">
                          {isAr && r.nameAr ? r.nameAr : r.name}
                        </SelectItem>
                      ))}
                    </SelectContent>
                  </Select>
                </div>
                {userForm.role === 'doctor' && (
                  <div className="grid grid-cols-1 gap-3 sm:grid-cols-2">
                    <div className="space-y-1.5"><Label className="text-xs font-medium">{isAr ? 'التخصص' : 'Specialty'}</Label><Input value={userForm.specialty} onChange={(event) => setUserForm((previous) => ({ ...previous, specialty: event.target.value }))} className="h-9 text-sm" /></div>
                    <div className="space-y-1.5"><Label className="text-xs font-medium">{isAr ? 'رقم الترخيص' : 'License number'}</Label><Input value={userForm.licenseNumber} onChange={(event) => setUserForm((previous) => ({ ...previous, licenseNumber: event.target.value }))} className="h-9 text-sm" /></div>
                  </div>
                )}
              </div>
              <DialogFooter className="gap-2">
                <Button variant="outline" size="sm" onClick={() => setUserDialogOpen(false)}>
                  {isAr ? 'إلغاء' : 'Cancel'}
                </Button>
                <Button
                  size="sm"
                  className="bg-[#038387] hover:bg-[#038387]/90 text-white"
                  onClick={handleSaveUser}
                >
                  <Check className="w-3.5 h-3.5 me-1.5" />
                  {userEditingId ? (isAr ? 'تحديث' : 'Update') : (isAr ? 'إنشاء' : 'Create')}
                </Button>
              </DialogFooter>
            </DialogContent>
          </Dialog>

          {/* ── Role Add/Edit Dialog ── */}
          <Dialog open={roleDialogOpen} onOpenChange={setRoleDialogOpen}>
            <DialogContent className="sm:max-w-[580px] max-h-[90vh]">
              <DialogHeader>
                <DialogTitle className="text-sm font-semibold flex items-center gap-2">
                  <ShieldCheck className="w-4 h-4 text-[#038387]" />
                  {roleEditingId
                    ? (isAr ? 'تعديل الدور' : 'Edit Role')
                    : (isAr ? 'إضافة دور جديد' : 'Add New Role')}
                </DialogTitle>
                <DialogDescription className="text-xs">
                  {isAr ? 'تحديد اسم الدور والصلاحيات' : 'Define the role name and permissions'}
                </DialogDescription>
              </DialogHeader>
              <div className="grid gap-3 py-2">
                <div className="grid grid-cols-2 gap-3">
                  <div className="space-y-1.5">
                    <Label className="text-xs font-medium">{isAr ? 'اسم الدور (إنجليزي)' : 'Role Name (English)'}</Label>
                    <Input
                      value={roleForm.name}
                      onChange={(e) => setRoleForm(p => ({ ...p, name: e.target.value }))}
                      className="h-9 text-sm"
                      placeholder="manager"
                    />
                  </div>
                  <div className="space-y-1.5">
                    <Label className="text-xs font-medium">{isAr ? 'اسم الدور (عربي)' : 'Role Name (Arabic)'}</Label>
                    <Input
                      value={roleForm.nameAr}
                      onChange={(e) => setRoleForm(p => ({ ...p, nameAr: e.target.value }))}
                      className="h-9 text-sm"
                      placeholder={isAr ? 'مدير' : 'مدير'}
                      dir="rtl"
                    />
                  </div>
                </div>
                <div className="space-y-1.5">
                  <Label className="text-xs font-medium">{isAr ? 'الوصف' : 'Description'}</Label>
                  <Textarea
                    value={roleForm.description}
                    onChange={(e) => setRoleForm(p => ({ ...p, description: e.target.value }))}
                    className="text-sm min-h-[60px]"
                    placeholder={isAr ? 'وصف مختصر للدور' : 'Brief role description'}
                    rows={2}
                  />
                </div>

                {/* Permissions */}
                <div className="space-y-1.5">
                  <Label className="text-xs font-medium flex items-center gap-1.5">
                    <Key className="w-3 h-3 text-muted-foreground" />
                    {isAr ? 'الصلاحيات' : 'Permissions'}
                  </Label>
                  <ScrollArea className="h-[260px] rounded-lg border p-3">
                    <div className="space-y-3">
                      {permissionModules.map((mod) => {
                        const perms: PermissionMap = parsePermissionMap(roleForm.permissions || '{}')
                        const modPerms = perms[mod] || []
                        return (
                          <div key={mod} className="space-y-1.5">
                            <div className="flex items-center gap-2">
                              <div className="w-1.5 h-1.5 rounded-full bg-[#038387]/50" />
                              <span className="text-[11px] font-semibold text-muted-foreground uppercase tracking-wider">{mod}</span>
                            </div>
                            <div className="flex items-center gap-4 ps-3.5">
                              {permissionActions.map((action) => {
                                const actionParsed = permissionActionSchema.safeParse(action)
                                const isChecked = actionParsed.success ? modPerms.includes(actionParsed.data) : false
                                return (
                                  <label
                                    key={`${mod}-${action}`}
                                    className="flex items-center gap-1.5 cursor-pointer group/perm"
                                  >
                                    <Checkbox
                                      checked={isChecked}
                                      onCheckedChange={() => handleTogglePermission(mod, action)}
                                      className="w-3.5 h-3.5 data-[state=checked]:bg-[#038387] data-[state=checked]:border-[#038387]"
                                    />
                                    <span className="text-[10px] text-muted-foreground group-hover/perm:text-foreground transition-colors">
                                      {action}
                                    </span>
                                  </label>
                                )
                              })}
                            </div>
                          </div>
                        )
                      })}
                    </div>
                  </ScrollArea>
                </div>
              </div>
              <DialogFooter className="gap-2">
                <Button variant="outline" size="sm" onClick={() => setRoleDialogOpen(false)}>
                  {isAr ? 'إلغاء' : 'Cancel'}
                </Button>
                <Button
                  size="sm"
                  className="bg-[#038387] hover:bg-[#038387]/90 text-white"
                  onClick={handleSaveRole}
                >
                  <Check className="w-3.5 h-3.5 me-1.5" />
                  {roleEditingId ? (isAr ? 'تحديث' : 'Update') : (isAr ? 'إنشاء' : 'Create')}
                </Button>
              </DialogFooter>
            </DialogContent>
          </Dialog>
        </TabsContent>

        {/* ═══════ Appearance Tab ═══════ */}
        <TabsContent value="appearance" className="space-y-4">
          <div className="grid grid-cols-1 lg:grid-cols-2 gap-4">
            <SectionCard
              title={isAr ? 'المظهر والسمة' : 'Theme & Display'}
              description={isAr ? 'تخصيص مظهر النظام' : 'Customize system appearance'}
              icon={Monitor}
            >
              <div className="pt-1">
                <SelectRow
                  label={isAr ? 'السمة' : 'Theme'}
                  icon={ThemeIcon}
                  value={theme}
                  onValueChange={(v) => { setTheme(v as 'light' | 'dark' | 'system'); markChanged() }}
                  options={themeOptions}
                />
                <div className="py-3.5">
                  <div className="flex items-center gap-3 mb-3">
                    <div className="w-8 h-8 rounded-lg bg-muted/50 flex items-center justify-center">
                      <PaletteIcon className="w-4 h-4 text-muted-foreground" />
                    </div>
                    <Label className="text-sm font-medium">
                      {isAr ? 'اللون المميز' : 'Accent Color'}
                    </Label>
                  </div>
                  <div className="flex items-center gap-3">
                    <div className="flex gap-2 flex-wrap">
                      {accentColors.map((ac) => (
                        <motion.button
                          key={ac.color}
                          whileHover={{ scale: 1.15 }}
                          whileTap={{ scale: 0.95 }}
                          onClick={() => { setAccentColor(ac.color); markChanged() }}
                          className={`w-8 h-8 rounded-xl border-2 transition-all ${
                            accentColor === ac.color
                              ? 'border-foreground ring-2 ring-foreground/20 scale-110'
                              : 'border-transparent hover:border-border'
                          }`}
                          style={{ backgroundColor: ac.color }}
                          title={ac.name}
                        />
                      ))}
                    </div>
                    <div className="flex-1">
                      <Input
                        value={accentColor}
                        onChange={(e) => { setAccentColor(e.target.value); markChanged() }}
                        className="h-8 text-xs font-mono w-28"
                      />
                    </div>
                  </div>
                </div>
                <ToggleRow
                  label={isAr ? 'الوضع المضغوط' : 'Compact Mode'}
                  description={isAr ? 'تقليل المسافات في الواجهة' : 'Reduce spacing in UI for denser layout'}
                  checked={compactMode}
                  onCheckedChange={(v) => { setCompactMode(v); markChanged() }}
                  icon={SlidersHorizontal}
                />
                <ToggleRow
                  label={isAr ? 'الرسوم المتحركة' : 'Animations'}
                  description={isAr ? 'تفعيل الرسوم المتحركة في الواجهة' : 'Enable UI animations and transitions'}
                  checked={animationsEnabled}
                  onCheckedChange={(v) => { setAnimationsEnabled(v); markChanged() }}
                  icon={RefreshCw}
                />
              </div>
            </SectionCard>

            <SectionCard
              title={isAr ? 'التخطيط' : 'Layout'}
              description={isAr ? 'إعدادات تخطيط الواجهة' : 'Interface layout configuration'}
              icon={LayoutDashboard}
            >
              <div className="pt-1">
                <SelectRow
                  label={isAr ? 'موضع الشريط الجانبي' : 'Sidebar Position'}
                  icon={LayoutDashboard}
                  value={sidebarPosition}
                  onValueChange={(v) => { setSidebarPosition(v as 'left' | 'right'); markChanged() }}
                  options={[
                    { value: 'left', label: isAr ? 'يسار' : 'Left' },
                    { value: 'right', label: isAr ? 'يمين' : 'Right' },
                  ]}
                />
              </div>

              <Separator className="my-3" />

              <div className="pt-1">
                <h4 className="text-xs font-semibold text-muted-foreground mb-3">
                  {isAr ? 'معاينة السمة' : 'Theme Preview'}
                </h4>
                <div className="grid grid-cols-3 gap-2">
                  {[
                    { id: 'light', icon: Sun, label: isAr ? 'فاتح' : 'Light' },
                    { id: 'dark', icon: Moon, label: isAr ? 'داكن' : 'Dark' },
                    { id: 'system', icon: MonitorDot, label: isAr ? 'النظام' : 'System' },
                  ].map((t) => {
                    const TIcon = t.icon
                    return (
                      <motion.button
                        key={t.id}
                        whileHover={{ scale: 1.03 }}
                        whileTap={{ scale: 0.97 }}
                        onClick={() => { setTheme(t.id as 'light' | 'dark' | 'system'); markChanged() }}
                        className={`flex flex-col items-center gap-2 p-3 rounded-xl border-2 transition-all ${
                          theme === t.id
                            ? 'border-[#038387] bg-[#038387]/5'
                            : 'border-transparent bg-muted/30 hover:bg-muted/50'
                        }`}
                      >
                        <div className={`w-10 h-10 rounded-xl flex items-center justify-center ${
                          theme === t.id ? 'bg-[#038387]/10' : 'bg-muted/50'
                        }`}>
                          <TIcon className={`w-5 h-5 ${theme === t.id ? 'text-[#038387]' : 'text-muted-foreground'}`} />
                        </div>
                        <span className={`text-[10px] font-medium ${theme === t.id ? 'text-[#038387]' : 'text-muted-foreground'}`}>
                          {t.label}
                        </span>
                      </motion.button>
                    )
                  })}
                </div>
              </div>
            </SectionCard>
          </div>
        </TabsContent>

        {/* ═══════ Notifications Tab ═══════ */}
        <TabsContent value="notifications" className="space-y-4">
          <div className="grid grid-cols-1 lg:grid-cols-2 gap-4">
            <SectionCard
              title={isAr ? 'قنوات الإشعارات' : 'Notification Channels'}
              description={isAr ? 'اختر كيفية تلقي الإشعارات' : 'Choose how to receive notifications'}
              icon={Bell}
            >
              <div className="pt-1">
                <ToggleRow
                  label={isAr ? 'إشعارات البريد الإلكتروني' : 'Email Notifications'}
                  description={isAr ? 'استلام الإشعارات عبر البريد الإلكتروني' : 'Receive notifications via email'}
                  checked={emailNotifications}
                  onCheckedChange={(v) => { setEmailNotifications(v); markChanged() }}
                  icon={Mail}
                />
                <ToggleRow
                  label={isAr ? 'تنبيهات الرسائل القصيرة' : 'SMS Alerts'}
                  description={isAr ? 'استلام التنبيهات المهمة عبر الرسائل القصيرة' : 'Receive critical alerts via SMS'}
                  checked={smsAlerts}
                  onCheckedChange={(v) => { setSmsAlerts(v); markChanged() }}
                  icon={Phone}
                />
                <ToggleRow
                  label={isAr ? 'الإشعارات الفورية' : 'Push Notifications'}
                  description={isAr ? 'استلام الإشعارات الفورية في المتصفح' : 'Receive push notifications in browser'}
                  checked={pushNotifications}
                  onCheckedChange={(v) => { setPushNotifications(v); markChanged() }}
                  icon={Bell}
                />
                <ToggleRow
                  label={isAr ? 'أصوات الإشعارات' : 'Notification Sounds'}
                  description={isAr ? 'تشغيل صوت عند وصول إشعار جديد' : 'Play a sound when a new notification arrives'}
                  checked={notificationSounds}
                  onCheckedChange={(v) => { setNotificationSounds(v); markChanged() }}
                  icon={notificationSounds ? Volume2 : VolumeX}
                />
              </div>
            </SectionCard>

            <SectionCard
              title={isAr ? 'أنواع الإشعارات' : 'Notification Types'}
              description={isAr ? 'تكوين التنبيهات حسب النوع' : 'Configure alerts by category'}
              icon={Settings}
            >
              <div className="pt-1">
                <ToggleRow
                  label={isAr ? 'تذكير المواعيد' : 'Appointment Reminders'}
                  description={isAr ? 'تذكير المرضى بالمواعيد القادمة' : 'Remind patients of upcoming appointments'}
                  checked={appointmentReminders}
                  onCheckedChange={(v) => { setAppointmentReminders(v); markChanged() }}
                  icon={Clock}
                />
                <ToggleRow
                  label={isAr ? 'تنبيهات المختبر' : 'Lab Result Alerts'}
                  description={isAr ? 'تنبيهات النتائج الحرجة وغير الطبيعية' : 'Critical and abnormal result alerts'}
                  checked={labResultAlerts}
                  onCheckedChange={(v) => { setLabResultAlerts(v); markChanged() }}
                  icon={AlertCircle}
                />
                <ToggleRow
                  label={isAr ? 'تنبيهات الفواتير' : 'Billing Alerts'}
                  description={isAr ? 'تنبيهات الفواتير المتأخرة والمدفوعات' : 'Overdue invoice and payment alerts'}
                  checked={billingAlerts}
                  onCheckedChange={(v) => { setBillingAlerts(v); markChanged() }}
                  icon={Mail}
                />
                <ToggleRow
                  label={isAr ? 'تنبيهات النظام' : 'System Alerts'}
                  description={isAr ? 'تنبيهات الصيانة والتحديثات' : 'Maintenance and update notifications'}
                  checked={systemAlerts}
                  onCheckedChange={(v) => { setSystemAlerts(v); markChanged() }}
                  icon={Server}
                />
              </div>
            </SectionCard>
          </div>
        </TabsContent>

        {/* ═══════ Security Tab ═══════ */}
        <TabsContent value="security" className="space-y-4">
          <div className="grid grid-cols-1 lg:grid-cols-2 gap-4">
            <SectionCard
              title={isAr ? 'المصادقة والأمان' : 'Authentication & Security'}
              description={isAr ? 'إعدادات أمان الحسابات' : 'Account security settings'}
              icon={Shield}
            >
              <div className="pt-1">
                <ToggleRow
                  label={isAr ? 'المصادقة الثنائية (2FA)' : 'Two-Factor Authentication (2FA)'}
                  description={isAr ? 'فرض المصادقة الثنائية لجميع المستخدمين' : 'Enforce 2FA for all user accounts'}
                  checked={twoFactorAuth}
                  onCheckedChange={(v) => { setTwoFactorAuth(v); markChanged() }}
                  icon={ShieldCheck}
                />
                <SelectRow
                  label={isAr ? 'مهلة الجلسة' : 'Session Timeout'}
                  icon={Timer}
                  value={sessionTimeout}
                  onValueChange={(v) => { setSessionTimeout(v); markChanged() }}
                  options={[
                    { value: '15', label: isAr ? '15 دقيقة' : '15 minutes' },
                    { value: '30', label: isAr ? '30 دقيقة' : '30 minutes' },
                    { value: '60', label: isAr ? 'ساعة واحدة' : '1 hour' },
                    { value: '120', label: isAr ? 'ساعتان' : '2 hours' },
                    { value: '480', label: isAr ? '8 ساعات' : '8 hours' },
                  ]}
                />
              </div>
            </SectionCard>

            <SectionCard
              title={isAr ? 'سياسة كلمة المرور' : 'Password Policy'}
              description={isAr ? 'متطلبات قوة كلمة المرور' : 'Password strength requirements'}
              icon={KeyRound}
            >
              <div className="pt-1">
                <SelectRow
                  label={isAr ? 'الحد الأدنى للطول' : 'Minimum Length'}
                  icon={Key}
                  value={passwordMinLength}
                  onValueChange={(v) => { setPasswordMinLength(v); markChanged() }}
                  options={[
                    { value: '6', label: '6' },
                    { value: '8', label: '8' },
                    { value: '10', label: '10' },
                    { value: '12', label: '12' },
                    { value: '16', label: '16' },
                  ]}
                />
                <ToggleRow
                  label={isAr ? 'يتطلب أحرفاً خاصة' : 'Require Special Characters'}
                  description={isAr ? 'يجب أن تحتوي على أحرف خاصة (!@#$%...)' : 'Must include special characters (!@#$%...)'}
                  checked={requireSpecialChars}
                  onCheckedChange={(v) => { setRequireSpecialChars(v); markChanged() }}
                  icon={Key}
                />
                <ToggleRow
                  label={isAr ? 'يتطلب أرقاماً' : 'Require Numbers'}
                  description={isAr ? 'يجب أن تحتوي على أرقام على الأقل' : 'Must include at least one number'}
                  checked={requireNumbers}
                  onCheckedChange={(v) => { setRequireNumbers(v); markChanged() }}
                  icon={Key}
                />
              </div>
            </SectionCard>

            <SectionCard
              title={isAr ? 'حماية البيانات' : 'Data Protection'}
              description={isAr ? 'إعدادات النسخ الاحتياطي والتدقيق' : 'Backup and audit settings'}
              icon={HardDrive}
            >
              <div className="pt-1">
                <ToggleRow
                  label={isAr ? 'النسخ الاحتياطي التلقائي' : 'Automatic Backup'}
                  description={isAr ? 'نسخ احتياطي تلقائي يومي للبيانات' : 'Daily automatic data backup'}
                  checked={autoBackup}
                  onCheckedChange={(v) => { setAutoBackup(v); markChanged() }}
                  icon={HardDrive}
                />
                <ToggleRow
                  label={isAr ? 'سجل التدقيق' : 'Audit Log'}
                  description={isAr ? 'تسجيل جميع أنشطة المستخدمين' : 'Log all user activities for compliance'}
                  checked={auditLog}
                  onCheckedChange={(v) => { setAuditLog(v); markChanged() }}
                  icon={Eye}
                />
              </div>
            </SectionCard>

            {/* ── Audit Log Section ── */}
            <Card className="medical-card lg:col-span-2">
              <CardHeader className="pb-3">
                <div className="flex items-center justify-between">
                  <div className="flex items-center gap-2">
                    <div className="w-8 h-8 rounded-lg bg-[#038387]/10 flex items-center justify-center">
                      <Eye className="w-4 h-4 text-[#038387]" />
                    </div>
                    <div>
                      <CardTitle className="text-sm font-semibold">
                        {isAr ? 'سجل التدقيق' : 'Audit Log'}
                      </CardTitle>
                      <CardDescription className="text-[10px]">
                        {isAr ? 'آخر 5 سجلات تدقيق' : 'Last 5 audit log entries'}
                      </CardDescription>
                    </div>
                  </div>
                  <Button
                    variant="outline"
                    size="sm"
                    className="text-xs"
                    onClick={() => useAppStore.getState().setCurrentPage('notifications')}
                  >
                    {isAr ? 'عرض سجل التدقيق الكامل' : 'View Full Audit Log'}
                    <ChevronRight className="w-3 h-3 ms-1 rtl:rotate-180" />
                  </Button>
                </div>
              </CardHeader>
              <CardContent>
                {securityAuditLogs.length === 0 ? (
                  <div className="text-center py-8 text-muted-foreground">
                    <Eye className="w-8 h-8 mx-auto mb-2 opacity-30" />
                    <p className="text-sm">{isAr ? 'لا توجد سجلات تدقيق حتى الآن' : 'No audit log entries yet'}</p>
                  </div>
                ) : (
                  <div className="space-y-2">
                    {securityAuditLogs.map((log) => (
                      <div
                        key={log.id}
                        className="flex items-center gap-3 p-2.5 rounded-lg border hover:bg-muted/20 transition-colors"
                      >
                        <div className="w-8 h-8 rounded-full bg-[#038387]/10 flex items-center justify-center shrink-0">
                          <Activity className="w-3.5 h-3.5 text-[#038387]" />
                        </div>
                        <div className="flex-1 min-w-0">
                          <div className="text-xs font-medium truncate">
                            {isAr && log.user?.nameAr ? log.user.nameAr : log.user?.name || '—'}
                            {' · '}
                            <span className="text-muted-foreground">{log.action}</span>
                            {' → '}
                            <Badge variant="outline" className="text-[10px] font-normal">{log.entity}</Badge>
                          </div>
                          {log.details && (
                            <div className="text-[10px] text-muted-foreground truncate">{log.details}</div>
                          )}
                        </div>
                        <span className="text-[10px] text-muted-foreground whitespace-nowrap">
                          {new Date(log.createdAt).toLocaleString(isAr ? 'ar-SA' : 'en-US', {
                            month: 'short', day: 'numeric', hour: '2-digit', minute: '2-digit'
                          })}
                        </span>
                      </div>
                    ))}
                  </div>
                )}
              </CardContent>
            </Card>
          </div>
        </TabsContent>

        {/* ═══════ Integration Tab ═══════ */}
        <TabsContent value="integration" className="space-y-4">
          <div className="grid grid-cols-1 lg:grid-cols-2 gap-4">
            <SectionCard
              title={isAr ? 'مفاتيح API' : 'API Keys'}
              description={isAr ? 'إدارة مفاتيح واجهة البرمجة' : 'Manage API access keys'}
              icon={Key}
            >
              <div className="pt-2 space-y-4">
                <ToggleRow
                  label={isAr ? 'تفعيل API' : 'API Enabled'}
                  description={isAr ? 'تفعيل الوصول لواجهة البرمجة' : 'Enable external API access'}
                  checked={apiKeyEnabled}
                  onCheckedChange={(v) => { setApiKeyEnabled(v); markChanged() }}
                  icon={Globe}
                />
                <div className="space-y-1.5">
                  <Label className="text-xs font-medium">
                    {isAr ? 'مفتاح API المباشر' : 'Live API Key'}
                  </Label>
                  <div className="flex items-center gap-2">
                    <Input
                      type="password"
                      value={apiKeyValue}
                      readOnly
                      className="h-9 text-xs font-mono"
                    />
                    <Button
                      variant="outline"
                      size="icon"
                      className="shrink-0"
                      onClick={handleCopyKey}
                    >
                      <Copy className="w-4 h-4" />
                    </Button>
                  </div>
                </div>
              </div>
            </SectionCard>

            <SectionCard
              title={isAr ? 'إعدادات الويب هوك' : 'Webhook Settings'}
              description={isAr ? 'تكوين عناوين الويب هوك للإشعارات' : 'Configure webhook URLs for event notifications'}
              icon={Webhook}
            >
              <div className="pt-2 space-y-4">
                <div className="space-y-1.5">
                  <Label className="text-xs font-medium">
                    {isAr ? 'عنوان الويب هوك' : 'Webhook URL'}
                  </Label>
                  <Input
                    value={webhookUrl}
                    onChange={(e) => { setWebhookUrl(e.target.value); markChanged() }}
                    className="h-9 text-xs font-mono"
                    placeholder="https://..."
                  />
                </div>
                <div className="flex items-center gap-2">
                  <Badge variant="outline" className="text-[10px] bg-emerald-500/10 text-emerald-600 border-emerald-500/20">
                    <div className="w-1.5 h-1.5 rounded-full bg-emerald-500 me-1" />
                    {isAr ? 'نشط' : 'Active'}
                  </Badge>
                  <span className="text-[10px] text-muted-foreground">
                    {isAr ? 'آخر عملية ناجحة: 5 دقائق مضت' : 'Last successful delivery: 5 min ago'}
                  </span>
                </div>
              </div>
            </SectionCard>

            <SectionCard
              title={isAr ? 'HL7 / FHIR' : 'HL7 / FHIR'}
              description={isAr ? 'تكوين معايير التشغيل البيني الصحي' : 'Healthcare interoperability standards'}
              icon={Heart}
            >
              <div className="pt-1">
                <ToggleRow
                  label={isAr ? 'HL7 v2' : 'HL7 v2 Messaging'}
                  description={isAr ? 'تفعيل رسائل HL7 v2' : 'Enable HL7 v2 message support'}
                  checked={hl7Enabled}
                  onCheckedChange={(v) => { setHl7Enabled(v); markChanged() }}
                  icon={Activity}
                />
                <ToggleRow
                  label={isAr ? 'FHIR R4' : 'FHIR R4 API'}
                  description={isAr ? 'تفعيل واجهة FHIR R4' : 'Enable FHIR R4 REST API'}
                  checked={fhirEnabled}
                  onCheckedChange={(v) => { setFhirEnabled(v); markChanged() }}
                  icon={Heart}
                />
                {fhirEnabled && (
                  <div className="py-3.5">
                    <Label className="text-xs font-medium">
                      {isAr ? 'خادم FHIR' : 'FHIR Server'}
                    </Label>
                    <Input
                      value={fhirServer}
                      onChange={(e) => { setFhirServer(e.target.value); markChanged() }}
                      className="h-9 text-xs font-mono mt-1.5"
                      placeholder="https://..."
                    />
                  </div>
                )}
              </div>
            </SectionCard>

            <Card className="medical-card">
              <CardHeader className="pb-3">
                <div className="flex items-center gap-2">
                  <div className="w-8 h-8 rounded-lg bg-[#038387]/10 flex items-center justify-center">
                    <Wifi className="w-4 h-4 text-[#038387]" />
                  </div>
                  <div>
                    <CardTitle className="text-sm font-semibold">
                      {isAr ? 'حالة الاتصال' : 'Connection Status'}
                    </CardTitle>
                    <CardDescription className="text-[10px]">
                      {isAr ? 'الاتصال بالأنظمة الخارجية' : 'External system connections'}
                    </CardDescription>
                  </div>
                </div>
              </CardHeader>
              <CardContent>
                <div className="space-y-2">
                  {[
                    { name: isAr ? 'نظام المختبر' : 'Lab System', status: labSystemConnected, latency: '12ms' },
                    { name: isAr ? 'شركة التأمين' : 'Insurance API', status: insuranceConnected, latency: '45ms' },
                    { name: isAr ? 'نظام الصيدلية' : 'Pharmacy DB', status: pharmacyConnected, latency: '8ms' },
                    { name: 'HL7 / FHIR', status: hl7Enabled, latency: hl7Enabled ? '23ms' : '—' },
                  ].map((conn) => (
                    <div
                      key={conn.name}
                      className="flex items-center gap-3 p-2.5 rounded-lg border hover:bg-muted/20 transition-colors"
                    >
                      <div className={`w-2 h-2 rounded-full ${conn.status ? 'bg-emerald-500' : 'bg-rose-500'}`} />
                      <span className="text-sm flex-1">{conn.name}</span>
                      <Badge
                        variant="secondary"
                        className={`text-[10px] ${
                          conn.status
                            ? 'bg-emerald-500/10 text-emerald-600'
                            : 'bg-rose-500/10 text-rose-600'
                        }`}
                      >
                        {conn.status
                          ? isAr ? 'متصل' : 'Connected'
                          : isAr ? 'غير متصل' : 'Disconnected'}
                      </Badge>
                      <span className="text-[10px] text-muted-foreground font-mono w-12 text-end">
                        {conn.latency}
                      </span>
                    </div>
                  ))}
                </div>
              </CardContent>
            </Card>
          </div>
        </TabsContent>

        {/* ═══════ PWA & Mobile Tab ═══════ */}
        <TabsContent value="pwa-mobile" className="space-y-4">
          <div className="grid grid-cols-1 lg:grid-cols-2 gap-4">

            {/* ── App Installation Status ── */}
            <SectionCard
              title={isAr ? 'حالة تثبيت التطبيق' : 'App Installation Status'}
              description={isAr ? 'تثبيت التطبيق على جهازك' : 'Install the app on your device'}
              icon={Smartphone}
            >
              <div className="pt-2 space-y-3">
                <div className="flex items-center gap-3 p-3 rounded-lg bg-muted/30">
                  <div className={`w-10 h-10 rounded-xl flex items-center justify-center ${
                    isStandalone
                      ? 'bg-emerald-500/10'
                      : installPromptAvailable
                        ? 'bg-[#038387]/10'
                        : 'bg-muted/50'
                  }`}>
                    {isStandalone ? (
                      <Check className="w-5 h-5 text-emerald-500" />
                    ) : (
                      <Smartphone className={`w-5 h-5 ${installPromptAvailable ? 'text-[#038387]' : 'text-muted-foreground'}`} />
                    )}
                  </div>
                  <div className="flex-1">
                    <p className="text-sm font-medium">
                      {isStandalone
                        ? (isAr ? 'التطبيق مثبت' : 'App Installed')
                        : installPromptAvailable
                          ? (isAr ? 'التطبيق متاح للتثبيت' : 'App is Installable')
                          : (isAr ? 'يعمل في وضع المتصفح' : 'Running in Browser Mode')}
                    </p>
                    <p className="text-[10px] text-muted-foreground">
                      {isStandalone
                        ? (isAr ? 'يعمل كتطبيق مستقل' : 'Running in standalone mode')
                        : installPromptAvailable
                          ? (isAr ? 'انقر أدناه لتثبيت التطبيق' : 'Click below to install the app')
                          : (isAr ? 'افتح من متصفح Chrome لل تثبيت' : 'Open in Chrome/Edge to install')}
                    </p>
                  </div>
                  <Badge
                    variant="secondary"
                    className={`text-[10px] ${
                      isStandalone
                        ? 'bg-emerald-500/10 text-emerald-600'
                        : installPromptAvailable
                          ? 'bg-[#038387]/10 text-[#038387]'
                          : 'bg-muted/50 text-muted-foreground'
                    }`}
                  >
                    {isStandalone
                      ? (isAr ? 'مثبت' : 'Installed')
                      : (isAr ? 'متصفح' : 'Browser')}
                  </Badge>
                </div>

                {installDate && (
                  <div className="flex items-center gap-2 text-xs text-muted-foreground">
                    <CalendarDays className="w-3 h-3" />
                    <span>{isAr ? 'تاريخ التثبيت' : 'Installation Date'}: {new Date(installDate).toLocaleDateString(isAr ? 'ar' : 'en', { year: 'numeric', month: 'long', day: 'numeric' })}</span>
                  </div>
                )}

                {!isStandalone && (
                  <Button
                    className="bg-[#038387] hover:bg-[#038387]/90 text-white text-xs w-full"
                    onClick={handleInstallPwa}
                  >
                    <Download className="w-4 h-4 me-2" />
                    {isAr ? 'تثبيت التطبيق' : 'Install App'}
                  </Button>
                )}
              </div>
            </SectionCard>

            {/* ── Offline Status ── */}
            <SectionCard
              title={isAr ? 'حالة الاتصال' : 'Offline Status'}
              description={isAr ? 'التحقق من الاتصال والتخزين المؤقت' : 'Connection status and cache management'}
              icon={isOnline ? Wifi : WifiOff}
            >
              <div className="pt-2 space-y-3">
                <div className="flex items-center gap-3 p-3 rounded-lg bg-muted/30">
                  <div className={`w-10 h-10 rounded-xl flex items-center justify-center ${
                    isOnline ? 'bg-emerald-500/10' : 'bg-rose-500/10'
                  }`}>
                    {isOnline ? (
                      <Wifi className="w-5 h-5 text-emerald-500" />
                    ) : (
                      <WifiOff className="w-5 h-5 text-rose-500" />
                    )}
                  </div>
                  <div className="flex-1">
                    <p className="text-sm font-medium">
                      {isOnline ? (isAr ? 'متصل' : 'Online') : (isAr ? 'غير متصل' : 'Offline')}
                    </p>
                    <p className="text-[10px] text-muted-foreground">
                      {isOnline
                        ? (isAr ? 'جميع الميزات متاحة' : 'All features available')
                        : (isAr ? 'بعض الميزات قد تكون محدودة' : 'Some features may be limited')}
                    </p>
                  </div>
                  <div className={`w-2.5 h-2.5 rounded-full ${isOnline ? 'bg-emerald-500 animate-pulse' : 'bg-rose-500'}`} />
                </div>

                {/* Cache Size */}
                {cacheUsage && (
                  <div className="flex items-center justify-between text-xs">
                    <div className="flex items-center gap-2 text-muted-foreground">
                      <HardDrive className="w-3.5 h-3.5" />
                      <span>{isAr ? 'حجم التخزين المؤقت' : 'Cache Size'}</span>
                    </div>
                    <span className="font-mono">{formatBytes(cacheUsage.usage)} / {formatBytes(cacheUsage.quota)}</span>
                  </div>
                )}

                {/* Last Synced */}
                {lastSynced && (
                  <div className="flex items-center justify-between text-xs">
                    <div className="flex items-center gap-2 text-muted-foreground">
                      <RotateCw className="w-3.5 h-3.5" />
                      <span>{isAr ? 'آخر مزامنة' : 'Last Synced'}</span>
                    </div>
                    <span className="font-mono">{lastSynced}</span>
                  </div>
                )}

                <Button
                  variant="outline"
                  size="sm"
                  className="text-xs w-full"
                  onClick={handleClearCache}
                >
                  <Trash className="w-4 h-4 me-2" />
                  {isAr ? 'مسح التخزين المؤقت' : 'Clear Cache'}
                </Button>
              </div>
            </SectionCard>

            {/* ── Push Notifications ── */}
            <SectionCard
              title={isAr ? 'الإشعارات الفورية' : 'Push Notifications'}
              description={isAr ? 'إعدادات الإشعارات الفورية' : 'Push notification settings'}
              icon={BellRing}
            >
              <div className="pt-1">
                <ToggleRow
                  label={isAr ? 'الإشعارات الفورية' : 'Push Notifications'}
                  description={isAr ? 'تلقي إشعارات فورية من النظام' : 'Receive instant push notifications from the system'}
                  checked={pwaPushEnabled}
                  onCheckedChange={(v) => { setPwaPushEnabled(v); markChanged() }}
                  icon={BellRing}
                />
                <div className="py-3.5">
                  <div className="flex items-center gap-3">
                    <div className="w-8 h-8 rounded-lg bg-muted/50 flex items-center justify-center">
                      {pushPermission === 'granted' ? (
                        <Bell className="w-4 h-4 text-emerald-500" />
                      ) : pushPermission === 'denied' ? (
                        <BellOff className="w-4 h-4 text-rose-500" />
                      ) : (
                        <Bell className="w-4 h-4 text-amber-500" />
                      )}
                    </div>
                    <div>
                      <p className="text-sm font-medium">
                        {isAr ? 'حالة الإذن' : 'Permission Status'}
                      </p>
                      <p className="text-[10px] text-muted-foreground">
                        {pushPermission === 'granted'
                          ? (isAr ? 'مسموح' : 'Granted')
                          : pushPermission === 'denied'
                            ? (isAr ? 'مرفوض' : 'Denied')
                            : pushPermission === 'unsupported'
                              ? (isAr ? 'غير مدعوم' : 'Not Supported')
                              : (isAr ? 'لم يُطلب بعد' : 'Not Requested')}
                      </p>
                    </div>
                    <Badge
                      variant="secondary"
                      className={`text-[10px] ms-auto ${
                        pushPermission === 'granted'
                          ? 'bg-emerald-500/10 text-emerald-600'
                          : pushPermission === 'denied'
                            ? 'bg-rose-500/10 text-rose-600'
                            : 'bg-amber-500/10 text-amber-600'
                      }`}
                    >
                      {pushPermission}
                    </Badge>
                  </div>
                </div>
                <div className="pt-1">
                  <Button
                    variant="outline"
                    size="sm"
                    className="text-xs w-full"
                    onClick={handleTestNotification}
                  >
                    <Send className="w-4 h-4 me-2" />
                    {isAr ? 'اختبار الإشعار' : 'Test Notification'}
                  </Button>
                </div>
              </div>
            </SectionCard>

            {/* ── Display Settings ── */}
            <SectionCard
              title={isAr ? 'إعدادات العرض' : 'Display Settings'}
              description={isAr ? 'خيارات عرض الأجهزة المحمولة' : 'Mobile display options'}
              icon={Monitor}
            >
              <div className="pt-1">
                <ToggleRow
                  label={isAr ? 'إبقاء الشاشة مُضاءة' : 'Keep Screen Awake'}
                  description={isAr ? 'منع إطفاء الشاشة أثناء الاستخدام' : 'Prevent screen from turning off during use'}
                  checked={keepScreenAwake}
                  onCheckedChange={(v) => { setKeepScreenAwake(v); markChanged() }}
                  icon={MonitorDot}
                />
                <ToggleRow
                  label={isAr ? 'التدوير التلقائي' : 'Auto-rotate'}
                  description={isAr ? 'السماح بتدوير الشاشة تلقائياً' : 'Allow screen to rotate automatically'}
                  checked={autoRotate}
                  onCheckedChange={(v) => { setAutoRotate(v); markChanged() }}
                  icon={RotateCw}
                />
                <ToggleRow
                  label={isAr ? 'إظهار في مبدل التطبيقات' : 'Show in App Switcher'}
                  description={isAr ? 'عرض التطبيق في مبدل التطبيقات' : 'Show app in the task switcher'}
                  checked={showInAppSwitcher}
                  onCheckedChange={(v) => { setShowInAppSwitcher(v); markChanged() }}
                  icon={AppWindow}
                />
                {/* Theme color preview */}
                <div className="py-3.5">
                  <div className="flex items-center gap-3 mb-2">
                    <div className="w-8 h-8 rounded-lg bg-muted/50 flex items-center justify-center">
                      <Palette className="w-4 h-4 text-muted-foreground" />
                    </div>
                    <Label className="text-sm font-medium">{isAr ? 'لون السمة' : 'Theme Color'}</Label>
                  </div>
                  <div className="flex items-center gap-3">
                    <div className="flex gap-2 flex-wrap">
                      {[
                        { color: '#038387', name: 'Teal' },
                        { color: '#0d9488', name: 'Emerald' },
                        { color: '#0e7490', name: 'Cyan' },
                        { color: '#2563eb', name: 'Blue' },
                        { color: '#7c3aed', name: 'Violet' },
                        { color: '#dc2626', name: 'Red' },
                      ].map((tc) => (
                        <motion.button
                          key={tc.color}
                          whileHover={{ scale: 1.15 }}
                          whileTap={{ scale: 0.95 }}
                          onClick={() => { setThemeColorPreview(tc.color); markChanged() }}
                          className={`w-7 h-7 rounded-lg border-2 transition-all ${
                            themeColorPreview === tc.color
                              ? 'border-foreground ring-2 ring-foreground/20'
                              : 'border-transparent hover:border-border'
                          }`}
                          style={{ backgroundColor: tc.color }}
                          title={tc.name}
                        />
                      ))}
                    </div>
                    <div className="flex items-center gap-2 text-xs text-muted-foreground">
                      <div className="w-5 h-5 rounded-md" style={{ backgroundColor: themeColorPreview }} />
                      <span className="font-mono">{themeColorPreview}</span>
                    </div>
                  </div>
                </div>
              </div>
            </SectionCard>

            {/* ── Mobile-specific ── */}
            <SectionCard
              title={isAr ? 'خيارات الجوال' : 'Mobile Options'}
              description={isAr ? 'إعدادات مخصصة للأجهزة المحمولة' : 'Mobile-specific configuration'}
              icon={Move}
            >
              <div className="pt-1">
                <ToggleRow
                  label={isAr ? 'الوضع المضغوط' : 'Compact Mode'}
                  description={isAr ? 'واجهة أكثر كثافة على الشاشات الصغيرة' : 'Denser UI on small screens'}
                  checked={mobileCompactMode}
                  onCheckedChange={(v) => { setMobileCompactMode(v); markChanged() }}
                  icon={SlidersHorizontal}
                />
                <ToggleRow
                  label={isAr ? 'تقليل الحركة' : 'Reduce Motion'}
                  description={isAr ? 'تقليل الرسوم المتحركة للإمكانية' : 'Reduce animations for accessibility'}
                  checked={reduceMotion}
                  onCheckedChange={(v) => { setReduceMotion(v); markChanged() }}
                  icon={Eye}
                />
                <ToggleRow
                  label={isAr ? 'الاهتزاز' : 'Haptic Feedback'}
                  description={isAr ? 'اهتزاز عند الإجراءات على الجهاز' : 'Vibrate on touch actions'}
                  checked={hapticFeedback}
                  onCheckedChange={(v) => { setHapticFeedback(v); markChanged() }}
                  icon={Vibrate}
                />
                <div className="pt-1">
                  <Button
                    variant="ghost"
                    size="sm"
                    className="text-xs"
                    onClick={handleHapticTest}
                  >
                    {isAr ? 'اختبار الاهتزاز' : 'Test Haptic'}
                  </Button>
                </div>
                <SelectRow
                  label={isAr ? 'التنقل الافتراضي' : 'Default Navigation'}
                  icon={Navigation}
                  value={defaultNavigation}
                  onValueChange={(v) => { setDefaultNavigation(v as 'bottom' | 'side' | 'auto'); markChanged() }}
                  options={[
                    { value: 'auto', label: isAr ? 'تلقائي' : 'Auto' },
                    { value: 'bottom', label: isAr ? 'شريط سفلي' : 'Bottom Bar' },
                    { value: 'side', label: isAr ? 'شريط جانبي' : 'Side Bar' },
                  ]}
                />
              </div>
            </SectionCard>

          </div>
        </TabsContent>

        {/* ═══════ About Tab ═══════ */}
        <TabsContent value="about" className="space-y-4">
          <div className="grid grid-cols-1 lg:grid-cols-2 gap-4">
            <SectionCard
              title={isAr ? 'معلومات النظام' : 'System Information'}
              description={isAr ? 'تفاصيل إصدار وترخيص النظام' : 'Version and license details'}
              icon={Info}
            >
              <div className="pt-3 space-y-3">
                {[
                  { label: isAr ? 'اسم المنتج' : 'Product', value: 'MedCore ERP' },
                  { label: isAr ? 'إصدار النظام' : 'Version', value: 'v2.4.1' },
                  { label: isAr ? 'رقم البناء' : 'Build', value: '2025.01.15.1' },
                  { label: isAr ? 'آخر تحديث' : 'Last Updated', value: 'Jan 15, 2025' },
                  { label: isAr ? 'آخر فحص للتحديثات' : 'Last Update Check', value: lastUpdateCheck },
                  { label: isAr ? 'الترخيص' : 'License', value: 'Enterprise' },
                  { label: isAr ? 'انتهاء الترخيص' : 'License Expiry', value: 'Dec 31, 2025' },
                ].map((item) => (
                  <div key={item.label} className="flex items-center justify-between text-sm">
                    <span className="text-muted-foreground">{item.label}</span>
                    <Badge variant="secondary" className="font-mono text-xs">
                      {item.value}
                    </Badge>
                  </div>
                ))}
                <div className="pt-1">
                  <Button
                    variant="outline"
                    size="sm"
                    className="text-xs w-full"
                    onClick={handleCheckForUpdates}
                    disabled={checkingUpdate}
                  >
                    {checkingUpdate ? (
                      <RefreshCw className="w-4 h-4 animate-spin" />
                    ) : (
                      <CloudDownload className="w-4 h-4 me-2" />
                    )}
                    {checkingUpdate
                      ? (isAr ? 'جارٍ الفحص...' : 'Checking...')
                      : (isAr ? 'التحقق من التحديثات' : 'Check for Updates')}
                  </Button>
                </div>
              </div>
            </SectionCard>

            <SectionCard
              title={isAr ? 'صحة النظام' : 'System Health'}
              description={isAr ? 'حالة تشغيل النظام' : 'System operational status'}
              icon={Activity}
            >
              <div className="pt-3 space-y-3">
                {[
                  {
                    label: isAr ? 'الخادم' : 'Server',
                    value: 'Next.js 16 · Port 3000',
                    status: 'healthy' as const,
                  },
                  {
                    label: isAr ? 'قاعدة البيانات' : 'Database',
                    value: 'SQLite · 24.5 MB',
                    status: 'healthy' as const,
                  },
                  {
                    label: isAr ? 'الذاكرة' : 'Memory',
                    value: '2.4 GB / 8 GB',
                    status: 'warning' as const,
                  },
                  {
                    label: isAr ? 'التخزين' : 'Storage',
                    value: '156 GB / 500 GB',
                    status: 'healthy' as const,
                  },
                  {
                    label: isAr ? 'آخر نسخ احتياطي' : 'Last Backup',
                    value: 'Jan 15, 03:00 AM',
                    status: 'healthy' as const,
                  },
                ].map((item) => (
                  <div key={item.label} className="flex items-center justify-between text-sm">
                    <div className="flex items-center gap-2">
                      <div
                        className={`w-2 h-2 rounded-full ${
                          item.status === 'healthy'
                            ? 'bg-emerald-500'
                            : item.status === 'warning'
                              ? 'bg-amber-500'
                              : 'bg-rose-500'
                        }`}
                      />
                      <span className="text-muted-foreground">{item.label}</span>
                    </div>
                    <Badge
                      variant="secondary"
                      className={`font-mono text-xs ${
                        item.status === 'healthy'
                          ? 'bg-emerald-500/10 text-emerald-600'
                          : item.status === 'warning'
                            ? 'bg-amber-500/10 text-amber-600'
                            : 'bg-rose-500/10 text-rose-600'
                      }`}
                    >
                      {item.value}
                    </Badge>
                  </div>
                ))}
              </div>
            </SectionCard>

            {/* ── Tech Stack Badges ── */}
            <Card className="medical-card">
              <CardHeader className="pb-3">
                <div className="flex items-center gap-2">
                  <div className="w-8 h-8 rounded-lg bg-[#038387]/10 flex items-center justify-center">
                    <Code className="w-4 h-4 text-[#038387]" />
                  </div>
                  <div>
                    <CardTitle className="text-sm font-semibold">
                      {isAr ? 'المكدس التقني' : 'Tech Stack'}
                    </CardTitle>
                    <CardDescription className="text-[10px]">
                      {isAr ? 'التقنيات المستخدمة في المشروع' : 'Technologies used in the project'}
                    </CardDescription>
                  </div>
                </div>
              </CardHeader>
              <CardContent>
                <div className="flex flex-wrap gap-2">
                  {[
                    { label: 'Next.js 16', color: 'bg-gray-900 text-white dark:bg-gray-100 dark:text-gray-900' },
                    { label: 'TypeScript', color: 'bg-blue-600 text-white' },
                    { label: 'Tailwind CSS 4', color: 'bg-sky-500 text-white' },
                    { label: 'Prisma', color: 'bg-violet-600 text-white' },
                    { label: 'shadcn/ui', color: 'bg-zinc-800 text-white dark:bg-zinc-200 dark:text-zinc-900' },
                    { label: 'Zustand', color: 'bg-amber-600 text-white' },
                    { label: 'Framer Motion', color: 'bg-pink-600 text-white' },
                    { label: 'Lucide Icons', color: 'bg-orange-500 text-white' },
                    { label: 'Bun Runtime', color: 'bg-[#fbf0df] text-[#fbf0df] dark:bg-[#fbf0df] dark:text-orange-700' },
                    { label: 'Sonner', color: 'bg-indigo-500 text-white' },
                    { label: 'Recharts', color: 'bg-emerald-600 text-white' },
                    { label: 'SQLite', color: 'bg-[#044a64] text-white' },
                  ].map((tech) => (
                    <Badge
                      key={tech.label}
                      className={`text-[10px] font-medium px-2 py-0.5 rounded-md ${tech.color}`}
                    >
                      {tech.label}
                    </Badge>
                  ))}
                </div>
              </CardContent>
            </Card>

            {/* ── Credits ── */}
            <Card className="medical-card">
              <CardHeader className="pb-3">
                <div className="flex items-center gap-2">
                  <div className="w-8 h-8 rounded-lg bg-[#038387]/10 flex items-center justify-center">
                    <Award className="w-4 h-4 text-[#038387]" />
                  </div>
                  <div>
                    <CardTitle className="text-sm font-semibold">
                      {isAr ? 'الاعتمادات والفريق' : 'Credits & Team'}
                    </CardTitle>
                  </div>
                </div>
              </CardHeader>
              <CardContent className="space-y-3">
                <p className="text-xs text-muted-foreground">
                  {isAr
                    ? 'تم تطوير MedCore ERP بواسطة فريق MedCore الهندسي. نظام إدارة موارد المستشفيات المتكامل.'
                    : 'MedCore ERP is developed by the MedCore Engineering Team. A comprehensive Hospital Information System.'}
                </p>
                <div className="flex items-center gap-2">
                  <Star className="w-4 h-4 text-amber-500" />
                  <span className="text-xs">
                    {isAr ? 'صُمم وبُنيد بحب لقطاع الرعاية الصحية' : 'Designed and built with ❤️ for healthcare'}
                  </span>
                </div>
                <div className="pt-1">
                  <div className="flex items-center gap-2 text-xs text-muted-foreground">
                    <Github className="w-3.5 h-3.5" />
                    <span>github.com/medcore/erp</span>
                  </div>
                </div>
              </CardContent>
            </Card>

            {/* ── Links ── */}
            <Card className="medical-card lg:col-span-2">
              <CardHeader className="pb-3">
                <div className="flex items-center gap-2">
                  <div className="w-8 h-8 rounded-lg bg-[#038387]/10 flex items-center justify-center">
                    <BookOpen className="w-4 h-4 text-[#038387]" />
                  </div>
                  <div>
                    <CardTitle className="text-sm font-semibold">
                      {isAr ? 'الموارد والروابط' : 'Resources & Links'}
                    </CardTitle>
                  </div>
                </div>
              </CardHeader>
              <CardContent>
                <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
                  {[
                    { label: isAr ? 'التوثيق' : 'Documentation', icon: FileText, desc: isAr ? 'دليل المستخدم والمطور' : 'User & developer guide' },
                    { label: isAr ? 'الدعم' : 'Support', icon: LifeBuoy, desc: isAr ? 'مركز المساعدة والاتصال' : 'Help center & contact' },
                    { label: isAr ? 'سياسة الخصوصية' : 'Privacy Policy', icon: ScrollText, desc: isAr ? 'كيف نحمي بياناتك' : 'How we protect your data' },
                    { label: isAr ? 'شروط الاستخدام' : 'Terms of Service', icon: Shield, desc: isAr ? 'شروط وأحكام الاستخدام' : 'Terms and conditions' },
                  ].map((link) => {
                    const LIcon = link.icon
                    return (
                      <motion.button
                        key={link.label}
                        whileHover={{ scale: 1.02 }}
                        whileTap={{ scale: 0.98 }}
                        className="flex items-start gap-3 p-3 rounded-xl border hover:border-[#038387]/30 hover:shadow-sm transition-all text-start"
                        onClick={() => toast.info(isAr ? `سيتم فتح "${link.label}" قريباً` : `"${link.label}" coming soon`)}
                      >
                        <div className="w-8 h-8 rounded-lg bg-[#038387]/10 flex items-center justify-center shrink-0">
                          <LIcon className="w-4 h-4 text-[#038387]" />
                        </div>
                        <div>
                          <p className="text-xs font-medium">{link.label}</p>
                          <p className="text-[10px] text-muted-foreground mt-0.5">{link.desc}</p>
                        </div>
                      </motion.button>
                    )
                  })}
                </div>
              </CardContent>
            </Card>

            {/* ── Runtime Environment (kept from before) ── */}
            <Card className="medical-card">
              <CardHeader className="pb-3">
                <div className="flex items-center gap-2">
                  <div className="w-8 h-8 rounded-lg bg-[#038387]/10 flex items-center justify-center">
                    <Cpu className="w-4 h-4 text-[#038387]" />
                  </div>
                  <div>
                    <CardTitle className="text-sm font-semibold">
                      {isAr ? 'بيئة التشغيل' : 'Runtime Environment'}
                    </CardTitle>
                  </div>
                </div>
              </CardHeader>
              <CardContent>
                <div className="space-y-3">
                  {[
                    { label: 'Runtime', value: 'Bun 1.2.x' },
                    { label: 'Framework', value: 'Next.js 16 (App Router)' },
                    { label: 'Language', value: 'TypeScript 5' },
                    { label: 'Styling', value: 'Tailwind CSS 4' },
                    { label: 'UI Library', value: 'shadcn/ui (New York)' },
                    { label: 'ORM', value: 'Prisma (SQLite)' },
                  ].map((item) => (
                    <div key={item.label} className="flex items-center justify-between text-sm">
                      <span className="text-muted-foreground">{item.label}</span>
                      <span className="text-xs font-mono">{item.value}</span>
                    </div>
                  ))}
                </div>
              </CardContent>
            </Card>

            {/* ── Active Modules (kept from before) ── */}
            <Card className="medical-card">
              <CardHeader className="pb-3">
                <div className="flex items-center gap-2">
                  <div className="w-8 h-8 rounded-lg bg-[#038387]/10 flex items-center justify-center">
                    <Database className="w-4 h-4 text-[#038387]" />
                  </div>
                  <div>
                    <CardTitle className="text-sm font-semibold">
                      {isAr ? 'المكونات النشطة' : 'Active Modules'}
                    </CardTitle>
                  </div>
                </div>
              </CardHeader>
              <CardContent>
                <div className="grid grid-cols-2 gap-2">
                  {[
                    { name: isAr ? 'المرضى' : 'Patients', active: true },
                    { name: isAr ? 'المواعيد' : 'Appointments', active: true },
                    { name: isAr ? 'المختبر' : 'Laboratory', active: true },
                    { name: isAr ? 'الصيدلية' : 'Pharmacy', active: true },
                    { name: isAr ? 'الفواتير' : 'Billing', active: true },
                    { name: isAr ? 'الغرف' : 'Rooms', active: true },
                    { name: isAr ? 'التمريض' : 'Nursing', active: true },
                    { name: isAr ? 'الموارد البشرية' : 'HR', active: true },
                    { name: isAr ? 'الطب عن بعد' : 'Telemedicine', active: true },
                    { name: isAr ? 'المساعد الذكي' : 'AI Assistant', active: true },
                  ].map((mod) => (
                    <div
                      key={mod.name}
                      className="flex items-center gap-2 px-3 py-2 rounded-lg bg-muted/20 text-xs"
                    >
                      <div className={`w-1.5 h-1.5 rounded-full ${mod.active ? 'bg-emerald-500' : 'bg-muted-foreground/30'}`} />
                      <span className={mod.active ? '' : 'text-muted-foreground'}>{mod.name}</span>
                    </div>
                  ))}
                </div>
              </CardContent>
            </Card>
          </div>
        </TabsContent>
      </Tabs>
    </div>
  )
}

/* ─── Helper icon for date format (avoids import issues) ─── */
function CalendarIcon(props: React.SVGProps<SVGSVGElement>) {
  return (
    <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2" strokeLinecap="round" strokeLinejoin="round" {...props}>
      <path d="M8 2v4" />
      <path d="M16 2v4" />
      <rect width="18" height="18" x="3" y="4" rx="2" />
      <path d="M3 10h18" />
    </svg>
  )
}
