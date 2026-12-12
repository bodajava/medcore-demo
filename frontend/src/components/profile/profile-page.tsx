'use client'

import { useState, useEffect, useCallback } from 'react'
import { useAppStore } from '@/store/app-store'
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card'
import { Button } from '@/components/ui/button'
import { Input } from '@/components/ui/input'
import { Label } from '@/components/ui/label'
import { Badge } from '@/components/ui/badge'
import { Separator } from '@/components/ui/separator'
import { Tabs, TabsContent, TabsList, TabsTrigger } from '@/components/ui/tabs'
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select'
import { Switch } from '@/components/ui/switch'
import { Avatar, AvatarFallback } from '@/components/ui/avatar'
import {
  User, Mail, Phone, Shield, Calendar, Clock, Key,
  Eye, EyeOff, Save, Pencil, Check, Globe, Sun, Moon, MonitorDot,
  Bell, BellOff, Activity, LogIn, ChevronRight, Loader2
} from 'lucide-react'
import { motion } from 'framer-motion'
import { toast } from 'sonner'
import { auditResponseSchema, apiErrorSchema, AuditLogItem } from '@/lib/contracts/audit'

const t = (en: string, ar: string) => {
  const lang = useAppStore.getState().language
  return lang === 'ar' ? ar : en
}

export function ProfilePage() {
  const { currentUser, language, setLanguage } = useAppStore()
  const isAr = language === 'ar'

  const [editMode, setEditMode] = useState(false)
  const [saving, setSaving] = useState(false)
  const [changingPassword, setChangingPassword] = useState(false)
  const [showCurrentPassword, setShowCurrentPassword] = useState(false)
  const [showNewPassword, setShowNewPassword] = useState(false)
  const [showConfirmPassword, setShowConfirmPassword] = useState(false)

  // Profile form
  const [name, setName] = useState(currentUser?.name || '')
  const [nameAr, setNameAr] = useState(currentUser?.nameAr || '')
  const [email, setEmail] = useState(currentUser?.email || '')
  const [phone, setPhone] = useState(currentUser?.phone || '')

  // Password form
  const [currentPassword, setCurrentPassword] = useState('')
  const [newPassword, setNewPassword] = useState('')
  const [confirmPassword, setConfirmPassword] = useState('')

  // Preferences
  const [prefLanguage, setPrefLanguage] = useState<'en' | 'ar'>(language)
  const [prefTheme, setPrefTheme] = useState<string>('light')
  const [notifEmail, setNotifEmail] = useState(true)
  const [notifPush, setNotifPush] = useState(true)
  const [notifSms, setNotifSms] = useState(false)

  // Activity data using inferred DTO type
  const [auditLogs, setAuditLogs] = useState<AuditLogItem[]>([])
  const [actionsToday, setActionsToday] = useState(0)

  // Get user initials
  const getInitials = () => {
    const displayName = isAr && currentUser?.nameAr ? currentUser.nameAr : (currentUser?.name || 'U')
    const parts = displayName.split(' ')
    const firstInitial = parts[0]?.[0]
    const secondInitial = parts[1]?.[0]

    if (firstInitial && secondInitial) {
      return `${firstInitial}${secondInitial}`.toUpperCase()
    }
    return displayName[0]?.toUpperCase() || 'U'
  }

  // Get role display name
  const getRoleLabel = (role: string) => {
    switch (role) {
      case 'admin': return isAr ? 'مدير النظام' : 'Administrator'
      case 'doctor': return isAr ? 'طبيب' : 'Doctor'
      case 'nurse': return isAr ? 'ممرض' : 'Nurse'
      case 'receptionist': return isAr ? 'موظف استقبال' : 'Receptionist'
      case 'pharmacist': return isAr ? 'صيدلي' : 'Pharmacist'
      case 'lab_tech': return isAr ? 'فني مختبر' : 'Lab Technician'
      case 'accountant': return isAr ? 'محاسب' : 'Accountant'
      default: return isAr ? 'موظف' : 'Staff Member'
    }
  }

  // Role badge color
  const getRoleColor = (role: string) => {
    switch (role) {
      case 'admin': return 'bg-rose-500/10 text-rose-600 border-rose-500/20'
      case 'doctor': return 'bg-emerald-500/10 text-emerald-600 border-emerald-500/20'
      case 'nurse': return 'bg-sky-500/10 text-sky-600 border-sky-500/20'
      case 'pharmacist': return 'bg-amber-500/10 text-amber-600 border-amber-500/20'
      case 'receptionist': return 'bg-violet-500/10 text-violet-600 border-violet-500/20'
      default: return 'bg-muted text-muted-foreground'
    }
  }

  // Format date
  const formatDate = (dateStr: string) => {
    const date = new Date(dateStr)
    return isAr
      ? date.toLocaleDateString('ar-SA', { year: 'numeric', month: 'long', day: 'numeric' })
      : date.toLocaleDateString('en-US', { year: 'numeric', month: 'long', day: 'numeric' })
  }

  // Format date-time
  const formatDateTime = (dateStr: string) => {
    const date = new Date(dateStr)
    return isAr
      ? date.toLocaleDateString('ar-SA', { year: 'numeric', month: 'short', day: 'numeric', hour: '2-digit', minute: '2-digit' })
      : date.toLocaleDateString('en-US', { year: 'numeric', month: 'short', day: 'numeric', hour: '2-digit', minute: '2-digit' })
  }

  // Single apply implementation for React state updates and calculation logic
  const applyAuditLogs = useCallback((logs: AuditLogItem[]) => {
    setAuditLogs(logs)
    const today = new Date()
    today.setHours(0, 0, 0, 0)
    const todayLogs = logs.filter((log) => new Date(log.createdAt) >= today)
    setActionsToday(todayLogs.length)
  }, [])

  // Single request implementation for fetching and Zod parsing
  const requestAuditLogs = useCallback(async (signal?: AbortSignal): Promise<AuditLogItem[] | null> => {
    try {
      const reqInit: RequestInit = signal ? { signal } : {}
      const res = await fetch('/api/audit?limit=20', reqInit)
      if (!res.ok) {
        console.error('Audit API returned non-OK status:', res.status)
        return null
      }
      const json = await res.json()
      const parseResult = auditResponseSchema.safeParse(json)
      if (parseResult.success) {
        return parseResult.data.logs
      }
      console.error('Audit response Zod parsing error:', parseResult.error.issues)
      return null
    } catch (err) {
      if (err instanceof Error && err.name === 'AbortError') {
        throw err
      }
      console.error('Audit API request failed:', err)
      return null
    }
  }, [])

  // Combined refresh helper for user actions
  const refreshAuditLogs = useCallback(async (signal?: AbortSignal) => {
    try {
      const logs = await requestAuditLogs(signal)
      if (logs) {
        applyAuditLogs(logs)
      }
    } catch (err) {
      if (err instanceof Error && err.name === 'AbortError') {
        return
      }
      console.error('Audit log refresh failed:', err)
    }
  }, [requestAuditLogs, applyAuditLogs])

  useEffect(() => {
    const controller = new AbortController()

    async function initialLoad() {
      try {
        const logs = await requestAuditLogs(controller.signal)
        if (logs) {
          applyAuditLogs(logs)
        }
      } catch (err) {
        if (err instanceof Error && err.name === 'AbortError') {
          return
        }
        console.error('Initial audit log load failed:', err)
      }
    }

    void initialLoad()

    return () => {
      controller.abort()
    }
  }, [requestAuditLogs, applyAuditLogs])

  const resetFormState = useCallback(() => {
    setName(currentUser?.name || '')
    setNameAr(currentUser?.nameAr || '')
    setEmail(currentUser?.email || '')
    setPhone(currentUser?.phone || '')
  }, [currentUser])

  // Reset form when edit mode toggles off
  const handleToggleEditMode = useCallback((mode: boolean) => {
    setEditMode(mode)
    if (!mode) {
      resetFormState()
    }
  }, [resetFormState])

  // Save profile
  const handleSaveProfile = async () => {
    if (!currentUser) return
    setSaving(true)
    try {
      const res = await fetch('/api/auth/users', {
        method: 'PUT',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({
          id: currentUser.id,
          name,
          nameAr,
          email,
          phone,
        }),
      })
      if (res.ok) {
        toast.success(isAr ? 'تم تحديث الملف الشخصي بنجاح' : 'Profile updated successfully')
        handleToggleEditMode(false)
        void refreshAuditLogs()
      } else {
        const json = await res.json()
        const parseResult = apiErrorSchema.safeParse(json)
        const errorMessage = parseResult.success
          ? parseResult.data.error || parseResult.data.message
          : null
        toast.error(errorMessage || (isAr ? 'فشل تحديث الملف الشخصي' : 'Failed to update profile'))
      }
    } catch (err) {
      console.error('Save profile error:', err)
      toast.error(isAr ? 'حدث خطأ أثناء الحفظ' : 'An error occurred while saving')
    } finally {
      setSaving(false)
    }
  }

  // Change password
  const handleChangePassword = async () => {
    if (newPassword !== confirmPassword) {
      toast.error(isAr ? 'كلمات المرور غير متطابقة' : 'Passwords do not match')
      return
    }
    if (newPassword.length < 6) {
      toast.error(isAr ? 'يجب أن تكون كلمة المرور 6 أحرف على الأقل' : 'Password must be at least 6 characters')
      return
    }
    if (!currentUser) return
    setChangingPassword(true)
    try {
      const res = await fetch('/api/auth/users', {
        method: 'PUT',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({
          id: currentUser.id,
          currentPassword,
          password: newPassword,
        }),
      })
      if (res.ok) {
        toast.success(isAr ? 'تم تغيير كلمة المرور بنجاح' : 'Password changed successfully')
        setCurrentPassword('')
        setNewPassword('')
        setConfirmPassword('')
      } else {
        const data = await res.json()
        toast.error(data.error || (isAr ? 'فشل تغيير كلمة المرور' : 'Failed to change password'))
      }
    } catch {
      toast.error(isAr ? 'حدث خطأ أثناء تغيير كلمة المرور' : 'An error occurred while changing password')
    } finally {
      setChangingPassword(false)
    }
  }

  // Save preferences
  const handleSavePreferences = () => {
    setLanguage(prefLanguage)
    toast.success(isAr ? 'تم حفظ التفضيلات' : 'Preferences saved')
  }

  const fadeIn = {
    initial: { opacity: 0, y: 12 },
    animate: { opacity: 1, y: 0 },
    transition: { duration: 0.3 },
  }

  return (
    <div className="space-y-6">
      {/* Profile Header */}
      <motion.div {...fadeIn} className="relative overflow-hidden rounded-2xl bg-gradient-to-r from-[#038387] to-[#038387]/80 p-6 md:p-8">
        <div className="absolute inset-0 opacity-10">
          <div className="absolute top-0 end-0 w-64 h-64 rounded-full bg-white/20 -translate-y-1/2 translate-x-1/4" />
          <div className="absolute bottom-0 start-0 w-48 h-48 rounded-full bg-white/20 translate-y-1/3 -translate-x-1/4" />
        </div>
        <div className="relative flex flex-col sm:flex-row items-start sm:items-center gap-5">
          <Avatar className="w-20 h-20 md:w-24 md:h-24 border-4 border-white/30 shadow-lg">
            <AvatarFallback className="text-white text-2xl md:text-3xl font-bold" style={{ backgroundColor: '#038387' }}>
              {getInitials()}
            </AvatarFallback>
          </Avatar>
          <div className="flex-1 min-w-0">
            <h1 className="text-2xl md:text-3xl font-bold text-white truncate">
              {isAr && currentUser?.nameAr ? currentUser.nameAr : currentUser?.name}
            </h1>
            <div className="flex flex-wrap items-center gap-3 mt-2">
              <Badge className="bg-white/20 text-white border-white/30 hover:bg-white/25">
                <Shield className="w-3 h-3 me-1" />
                {getRoleLabel(currentUser?.role || 'staff')}
              </Badge>
              <span className="text-white/80 text-sm flex items-center gap-1.5">
                <Mail className="w-3.5 h-3.5" />
                {currentUser?.email}
              </span>
            </div>
          </div>
          <Button
            variant="secondary"
            onClick={() => handleToggleEditMode(!editMode)}
            className="bg-white/20 text-white border-white/30 hover:bg-white/30 backdrop-blur-sm"
          >
            {editMode ? (
              <>
                <Check className="w-4 h-4 me-1.5" />
                {isAr ? 'تم' : 'Done'}
              </>
            ) : (
              <>
                <Pencil className="w-4 h-4 me-1.5" />
                {isAr ? 'تعديل الملف الشخصي' : 'Edit Profile'}
              </>
            )}
          </Button>
        </div>
      </motion.div>

      {/* Tabs Content */}
      <Tabs defaultValue="info" className="space-y-4">
        <TabsList className="bg-muted/50 p-1 h-auto">
          <TabsTrigger value="info" className="text-xs gap-1.5 data-[state=active]:bg-[#038387] data-[state=active]:text-white">
            <User className="w-3.5 h-3.5" />
            {isAr ? 'المعلومات' : 'Information'}
          </TabsTrigger>
          <TabsTrigger value="security" className="text-xs gap-1.5 data-[state=active]:bg-[#038387] data-[state=active]:text-white">
            <Key className="w-3.5 h-3.5" />
            {isAr ? 'الأمان' : 'Security'}
          </TabsTrigger>
          <TabsTrigger value="preferences" className="text-xs gap-1.5 data-[state=active]:bg-[#038387] data-[state=active]:text-white">
            <Globe className="w-3.5 h-3.5" />
            {isAr ? 'التفضيلات' : 'Preferences'}
          </TabsTrigger>
          <TabsTrigger value="activity" className="text-xs gap-1.5 data-[state=active]:bg-[#038387] data-[state=active]:text-white">
            <Activity className="w-3.5 h-3.5" />
            {isAr ? 'النشاط' : 'Activity'}
          </TabsTrigger>
        </TabsList>

        {/* Information Tab */}
        <TabsContent value="info">
          <div className="grid grid-cols-1 lg:grid-cols-2 gap-4">
            <motion.div {...fadeIn}>
              <Card className="medical-card">
                <CardHeader className="pb-4">
                  <div className="flex items-center gap-2">
                    <div className="w-8 h-8 rounded-lg bg-[#038387]/10 flex items-center justify-center">
                      <User className="w-4 h-4 text-[#038387]" />
                    </div>
                    <div>
                      <CardTitle className="text-sm font-semibold">
                        {isAr ? 'المعلومات الشخصية' : 'Personal Information'}
                      </CardTitle>
                      <CardDescription className="text-[10px]">
                        {isAr ? 'الاسم والبريد الإلكتروني والهاتف' : 'Name, email, and phone details'}
                      </CardDescription>
                    </div>
                  </div>
                </CardHeader>
                <CardContent className="space-y-4">
                  {/* Full Name (EN) */}
                  <div className="space-y-1.5">
                    <Label className="text-xs font-medium flex items-center gap-1.5">
                      <User className="w-3 h-3 text-muted-foreground" />
                      {isAr ? 'الاسم الكامل (إنجليزي)' : 'Full Name (English)'}
                    </Label>
                    {editMode ? (
                      <Input
                        value={name}
                        onChange={(e) => setName(e.target.value)}
                        className="h-9 text-sm"
                        placeholder="John Doe"
                      />
                    ) : (
                      <div className="px-3 py-2 rounded-lg bg-muted/30 text-sm">
                        {currentUser?.name || '—'}
                      </div>
                    )}
                  </div>

                  {/* Full Name (AR) */}
                  <div className="space-y-1.5">
                    <Label className="text-xs font-medium flex items-center gap-1.5">
                      <User className="w-3 h-3 text-muted-foreground" />
                      {isAr ? 'الاسم الكامل (عربي)' : 'Full Name (Arabic)'}
                    </Label>
                    {editMode ? (
                      <Input
                        value={nameAr}
                        onChange={(e) => setNameAr(e.target.value)}
                        className="h-9 text-sm"
                        placeholder={isAr ? 'محمد أحمد' : 'محمد أحمد'}
                        dir="rtl"
                      />
                    ) : (
                      <div className="px-3 py-2 rounded-lg bg-muted/30 text-sm" dir="rtl">
                        {currentUser?.nameAr || '—'}
                      </div>
                    )}
                  </div>

                  <Separator />

                  {/* Email */}
                  <div className="space-y-1.5">
                    <Label className="text-xs font-medium flex items-center gap-1.5">
                      <Mail className="w-3 h-3 text-muted-foreground" />
                      {isAr ? 'البريد الإلكتروني' : 'Email'}
                    </Label>
                    {editMode ? (
                      <Input
                        type="email"
                        value={email}
                        onChange={(e) => setEmail(e.target.value)}
                        className="h-9 text-sm"
                        placeholder="user@example.com"
                      />
                    ) : (
                      <div className="px-3 py-2 rounded-lg bg-muted/30 text-sm">
                        {currentUser?.email || '—'}
                      </div>
                    )}
                  </div>

                  {/* Phone */}
                  <div className="space-y-1.5">
                    <Label className="text-xs font-medium flex items-center gap-1.5">
                      <Phone className="w-3 h-3 text-muted-foreground" />
                      {isAr ? 'رقم الهاتف' : 'Phone Number'}
                    </Label>
                    {editMode ? (
                      <Input
                        value={phone}
                        onChange={(e) => setPhone(e.target.value)}
                        className="h-9 text-sm"
                        placeholder="+966 5xx xxx xxxx"
                      />
                    ) : (
                      <div className="px-3 py-2 rounded-lg bg-muted/30 text-sm">
                        {currentUser?.phone || '—'}
                      </div>
                    )}
                  </div>

                  {editMode && (
                    <Button
                      className="w-full bg-[#038387] hover:bg-[#038387]/90 text-white"
                      size="sm"
                      onClick={handleSaveProfile}
                      disabled={saving}
                    >
                      {saving ? (
                        <Loader2 className="w-4 h-4 animate-spin me-1.5" />
                      ) : (
                        <Save className="w-4 h-4 me-1.5" />
                      )}
                      {isAr ? 'حفظ التغييرات' : 'Save Changes'}
                    </Button>
                  )}
                </CardContent>
              </Card>
            </motion.div>

            <motion.div {...fadeIn} transition={{ delay: 0.1 }}>
              <Card className="medical-card">
                <CardHeader className="pb-4">
                  <div className="flex items-center gap-2">
                    <div className="w-8 h-8 rounded-lg bg-[#038387]/10 flex items-center justify-center">
                      <Shield className="w-4 h-4 text-[#038387]" />
                    </div>
                    <div>
                      <CardTitle className="text-sm font-semibold">
                        {isAr ? 'معلومات الحساب' : 'Account Information'}
                      </CardTitle>
                      <CardDescription className="text-[10px]">
                        {isAr ? 'الدور والعضوية' : 'Role and membership details'}
                      </CardDescription>
                    </div>
                  </div>
                </CardHeader>
                <CardContent className="space-y-4">
                  {/* Role */}
                  <div className="space-y-1.5">
                    <Label className="text-xs font-medium flex items-center gap-1.5">
                      <Shield className="w-3 h-3 text-muted-foreground" />
                      {isAr ? 'الدور' : 'Role'}
                    </Label>
                    <div className="px-3 py-2 rounded-lg bg-muted/30 text-sm flex items-center gap-2">
                      <Badge variant="outline" className={getRoleColor(currentUser?.role || 'staff')}>
                        {getRoleLabel(currentUser?.role || 'staff')}
                      </Badge>
                    </div>
                  </div>

                  <Separator />

                  {/* Date Joined */}
                  <div className="space-y-1.5">
                    <Label className="text-xs font-medium flex items-center gap-1.5">
                      <Calendar className="w-3 h-3 text-muted-foreground" />
                      {isAr ? 'تاريخ الانضمام' : 'Date Joined'}
                    </Label>
                    <div className="px-3 py-2 rounded-lg bg-muted/30 text-sm flex items-center gap-2">
                      <Clock className="w-3.5 h-3.5 text-muted-foreground" />
                      {formatDate(currentUser?.id === 'admin-001' ? '2024-01-15T00:00:00.000Z' : new Date().toISOString())}
                    </div>
                  </div>

                  {/* Last Login */}
                  <div className="space-y-1.5">
                    <Label className="text-xs font-medium flex items-center gap-1.5">
                      <LogIn className="w-3 h-3 text-muted-foreground" />
                      {isAr ? 'آخر تسجيل دخول' : 'Last Login'}
                    </Label>
                    <div className="px-3 py-2 rounded-lg bg-muted/30 text-sm flex items-center gap-2">
                      <LogIn className="w-3.5 h-3.5 text-muted-foreground" />
                      {formatDateTime(new Date().toISOString())}
                    </div>
                  </div>

                  <Separator />

                  {/* Quick Stats */}
                  <div className="grid grid-cols-2 gap-3">
                    <div className="p-3 rounded-xl bg-[#038387]/5 border border-[#038387]/10">
                      <div className="text-2xl font-bold text-[#038387]">
                        {auditLogs.length}
                      </div>
                      <div className="text-[10px] text-muted-foreground mt-0.5">
                        {isAr ? 'إجمالي الإجراءات' : 'Total Actions'}
                      </div>
                    </div>
                    <div className="p-3 rounded-xl bg-emerald-500/5 border border-emerald-500/10">
                      <div className="text-2xl font-bold text-emerald-600">
                        {actionsToday}
                      </div>
                      <div className="text-[10px] text-muted-foreground mt-0.5">
                        {isAr ? 'إجراءات اليوم' : 'Today\'s Actions'}
                      </div>
                    </div>
                  </div>
                </CardContent>
              </Card>
            </motion.div>
          </div>
        </TabsContent>

        {/* Security Tab */}
        <TabsContent value="security">
          <motion.div {...fadeIn}>
            <Card className="medical-card max-w-lg">
              <CardHeader className="pb-4">
                <div className="flex items-center gap-2">
                  <div className="w-8 h-8 rounded-lg bg-[#038387]/10 flex items-center justify-center">
                    <Key className="w-4 h-4 text-[#038387]" />
                  </div>
                  <div>
                    <CardTitle className="text-sm font-semibold">
                      {isAr ? 'تغيير كلمة المرور' : 'Change Password'}
                    </CardTitle>
                    <CardDescription className="text-[10px]">
                      {isAr ? 'تحديث كلمة المرور الخاصة بحسابك' : 'Update your account password'}
                    </CardDescription>
                  </div>
                </div>
              </CardHeader>
              <CardContent className="space-y-4">
                {/* Current Password */}
                <div className="space-y-1.5">
                  <Label className="text-xs font-medium">
                    {isAr ? 'كلمة المرور الحالية' : 'Current Password'}
                  </Label>
                  <div className="relative">
                    <Input
                      type={showCurrentPassword ? 'text' : 'password'}
                      value={currentPassword}
                      onChange={(e) => setCurrentPassword(e.target.value)}
                      className="h-9 text-sm pe-10"
                      placeholder="••••••••"
                    />
                    <Button
                      type="button"
                      variant="ghost"
                      size="icon"
                      className="absolute end-0 top-0 h-9 w-9"
                      onClick={() => setShowCurrentPassword(!showCurrentPassword)}
                    >
                      {showCurrentPassword ? <EyeOff className="w-3.5 h-3.5" /> : <Eye className="w-3.5 h-3.5" />}
                    </Button>
                  </div>
                </div>

                {/* New Password */}
                <div className="space-y-1.5">
                  <Label className="text-xs font-medium">
                    {isAr ? 'كلمة المرور الجديدة' : 'New Password'}
                  </Label>
                  <div className="relative">
                    <Input
                      type={showNewPassword ? 'text' : 'password'}
                      value={newPassword}
                      onChange={(e) => setNewPassword(e.target.value)}
                      className="h-9 text-sm pe-10"
                      placeholder="••••••••"
                    />
                    <Button
                      type="button"
                      variant="ghost"
                      size="icon"
                      className="absolute end-0 top-0 h-9 w-9"
                      onClick={() => setShowNewPassword(!showNewPassword)}
                    >
                      {showNewPassword ? <EyeOff className="w-3.5 h-3.5" /> : <Eye className="w-3.5 h-3.5" />}
                    </Button>
                  </div>
                </div>

                {/* Confirm Password */}
                <div className="space-y-1.5">
                  <Label className="text-xs font-medium">
                    {isAr ? 'تأكيد كلمة المرور' : 'Confirm Password'}
                  </Label>
                  <div className="relative">
                    <Input
                      type={showConfirmPassword ? 'text' : 'password'}
                      value={confirmPassword}
                      onChange={(e) => setConfirmPassword(e.target.value)}
                      className={`h-9 text-sm pe-10 ${
                        confirmPassword && confirmPassword !== newPassword
                          ? 'border-rose-500 focus-visible:ring-rose-500'
                          : confirmPassword && confirmPassword === newPassword
                            ? 'border-emerald-500 focus-visible:ring-emerald-500'
                            : ''
                      }`}
                      placeholder="••••••••"
                    />
                    <Button
                      type="button"
                      variant="ghost"
                      size="icon"
                      className="absolute end-0 top-0 h-9 w-9"
                      onClick={() => setShowConfirmPassword(!showConfirmPassword)}
                    >
                      {showConfirmPassword ? <EyeOff className="w-3.5 h-3.5" /> : <Eye className="w-3.5 h-3.5" />}
                    </Button>
                  </div>
                  {confirmPassword && confirmPassword !== newPassword && (
                    <p className="text-[10px] text-rose-500">
                      {isAr ? 'كلمات المرور غير متطابقة' : 'Passwords do not match'}
                    </p>
                  )}
                </div>

                <Button
                  className="w-full bg-[#038387] hover:bg-[#038387]/90 text-white"
                  size="sm"
                  onClick={handleChangePassword}
                  disabled={changingPassword || !currentPassword || !newPassword || !confirmPassword}
                >
                  {changingPassword ? (
                    <Loader2 className="w-4 h-4 animate-spin me-1.5" />
                  ) : (
                    <Key className="w-4 h-4 me-1.5" />
                  )}
                  {isAr ? 'تحديث كلمة المرور' : 'Update Password'}
                </Button>
              </CardContent>
            </Card>
          </motion.div>
        </TabsContent>

        {/* Preferences Tab */}
        <TabsContent value="preferences">
          <div className="grid grid-cols-1 lg:grid-cols-2 gap-4">
            <motion.div {...fadeIn}>
              <Card className="medical-card">
                <CardHeader className="pb-4">
                  <div className="flex items-center gap-2">
                    <div className="w-8 h-8 rounded-lg bg-[#038387]/10 flex items-center justify-center">
                      <Globe className="w-4 h-4 text-[#038387]" />
                    </div>
                    <div>
                      <CardTitle className="text-sm font-semibold">
                        {isAr ? 'اللغة والسمة' : 'Language & Theme'}
                      </CardTitle>
                      <CardDescription className="text-[10px]">
                        {isAr ? 'إعدادات اللغة والمظهر' : 'Language and appearance settings'}
                      </CardDescription>
                    </div>
                  </div>
                </CardHeader>
                <CardContent className="space-y-4">
                  {/* Language */}
                  <div className="space-y-1.5">
                    <Label className="text-xs font-medium flex items-center gap-1.5">
                      <Globe className="w-3 h-3 text-muted-foreground" />
                      {isAr ? 'اللغة المفضلة' : 'Language Preference'}
                    </Label>
                    <Select value={prefLanguage} onValueChange={(v) => setPrefLanguage(v as 'en' | 'ar')}>
                      <SelectTrigger className="h-9 text-sm">
                        <SelectValue />
                      </SelectTrigger>
                      <SelectContent>
                        <SelectItem value="en" className="text-xs">
                          <div className="flex items-center gap-2">
                            <span>🇺🇸</span> English
                          </div>
                        </SelectItem>
                        <SelectItem value="ar" className="text-xs">
                          <div className="flex items-center gap-2">
                            <span>🇸🇦</span> العربية
                          </div>
                        </SelectItem>
                      </SelectContent>
                    </Select>
                  </div>

                  <Separator />

                  {/* Theme */}
                  <div className="space-y-2">
                    <Label className="text-xs font-medium flex items-center gap-1.5">
                      {prefTheme === 'light' ? <Sun className="w-3 h-3 text-muted-foreground" />
                        : prefTheme === 'dark' ? <Moon className="w-3 h-3 text-muted-foreground" />
                        : <MonitorDot className="w-3 h-3 text-muted-foreground" />}
                      {isAr ? 'السمة المفضلة' : 'Theme Preference'}
                    </Label>
                    <div className="grid grid-cols-3 gap-2">
                      {[
                        { id: 'light', icon: Sun, label: isAr ? 'فاتح' : 'Light' },
                        { id: 'dark', icon: Moon, label: isAr ? 'داكن' : 'Dark' },
                        { id: 'system', icon: MonitorDot, label: isAr ? 'النظام' : 'System' },
                      ].map((themeOption) => {
                        const TIcon = themeOption.icon
                        return (
                          <motion.button
                            key={themeOption.id}
                            whileHover={{ scale: 1.03 }}
                            whileTap={{ scale: 0.97 }}
                            onClick={() => setPrefTheme(themeOption.id)}
                            className={`flex flex-col items-center gap-1.5 p-3 rounded-xl border-2 transition-all ${
                              prefTheme === themeOption.id
                                ? 'border-[#038387] bg-[#038387]/5'
                                : 'border-transparent bg-muted/30 hover:bg-muted/50'
                            }`}
                          >
                            <div className={`w-9 h-9 rounded-xl flex items-center justify-center ${
                              prefTheme === themeOption.id ? 'bg-[#038387]/10' : 'bg-muted/50'
                            }`}>
                              <TIcon className={`w-4 h-4 ${prefTheme === themeOption.id ? 'text-[#038387]' : 'text-muted-foreground'}`} />
                            </div>
                            <span className={`text-[10px] font-medium ${prefTheme === themeOption.id ? 'text-[#038387]' : 'text-muted-foreground'}`}>
                              {themeOption.label}
                            </span>
                          </motion.button>
                        )
                      })}
                    </div>
                  </div>

                  <Button
                    className="w-full bg-[#038387] hover:bg-[#038387]/90 text-white"
                    size="sm"
                    onClick={handleSavePreferences}
                  >
                    <Save className="w-4 h-4 me-1.5" />
                    {isAr ? 'حفظ التفضيلات' : 'Save Preferences'}
                  </Button>
                </CardContent>
              </Card>
            </motion.div>

            <motion.div {...fadeIn} transition={{ delay: 0.1 }}>
              <Card className="medical-card">
                <CardHeader className="pb-4">
                  <div className="flex items-center gap-2">
                    <div className="w-8 h-8 rounded-lg bg-[#038387]/10 flex items-center justify-center">
                      <Bell className="w-4 h-4 text-[#038387]" />
                    </div>
                    <div>
                      <CardTitle className="text-sm font-semibold">
                        {isAr ? 'إعدادات الإشعارات' : 'Notification Settings'}
                      </CardTitle>
                      <CardDescription className="text-[10px]">
                        {isAr ? 'تحكم في كيفية تلقي الإشعارات' : 'Control how you receive notifications'}
                      </CardDescription>
                    </div>
                  </div>
                </CardHeader>
                <CardContent className="space-y-4">
                  {/* Email Notifications */}
                  <div className="flex items-center justify-between p-3 rounded-xl bg-muted/20 hover:bg-muted/30 transition-colors">
                    <div className="flex items-center gap-3">
                      <div className="w-8 h-8 rounded-lg bg-[#038387]/10 flex items-center justify-center">
                        <Mail className="w-4 h-4 text-[#038387]" />
                      </div>
                      <div>
                        <div className="text-sm font-medium">
                          {isAr ? 'إشعارات البريد الإلكتروني' : 'Email Notifications'}
                        </div>
                        <div className="text-[10px] text-muted-foreground">
                          {isAr ? 'تلقي التحديثات عبر البريد' : 'Receive updates via email'}
                        </div>
                      </div>
                    </div>
                    <Switch
                      checked={notifEmail}
                      onCheckedChange={setNotifEmail}
                      className="data-[state=checked]:bg-[#038387]"
                    />
                  </div>

                  {/* Push Notifications */}
                  <div className="flex items-center justify-between p-3 rounded-xl bg-muted/20 hover:bg-muted/30 transition-colors">
                    <div className="flex items-center gap-3">
                      <div className="w-8 h-8 rounded-lg bg-[#038387]/10 flex items-center justify-center">
                        <Bell className="w-4 h-4 text-[#038387]" />
                      </div>
                      <div>
                        <div className="text-sm font-medium">
                          {isAr ? 'الإشعارات الفورية' : 'Push Notifications'}
                        </div>
                        <div className="text-[10px] text-muted-foreground">
                          {isAr ? 'إشعارات في الوقت الفعلي' : 'Real-time notifications'}
                        </div>
                      </div>
                    </div>
                    <Switch
                      checked={notifPush}
                      onCheckedChange={setNotifPush}
                      className="data-[state=checked]:bg-[#038387]"
                    />
                  </div>

                  {/* SMS Notifications */}
                  <div className="flex items-center justify-between p-3 rounded-xl bg-muted/20 hover:bg-muted/30 transition-colors">
                    <div className="flex items-center gap-3">
                      <div className="w-8 h-8 rounded-lg bg-muted/50 flex items-center justify-center">
                        <Phone className="w-4 h-4 text-muted-foreground" />
                      </div>
                      <div>
                        <div className="text-sm font-medium">
                          {isAr ? 'إشعارات الرسائل القصيرة' : 'SMS Notifications'}
                        </div>
                        <div className="text-[10px] text-muted-foreground">
                          {isAr ? 'تلقي تنبيهات عبر الرسائل' : 'Receive alerts via SMS'}
                        </div>
                      </div>
                    </div>
                    <Switch
                      checked={notifSms}
                      onCheckedChange={setNotifSms}
                      className="data-[state=checked]:bg-[#038387]"
                    />
                  </div>
                </CardContent>
              </Card>
            </motion.div>
          </div>
        </TabsContent>

        {/* Activity Tab */}
        <TabsContent value="activity">
          <div className="grid grid-cols-1 lg:grid-cols-3 gap-4">
            {/* Activity Summary */}
            <motion.div {...fadeIn}>
              <Card className="medical-card">
                <CardHeader className="pb-4">
                  <div className="flex items-center gap-2">
                    <div className="w-8 h-8 rounded-lg bg-[#038387]/10 flex items-center justify-center">
                      <Activity className="w-4 h-4 text-[#038387]" />
                    </div>
                    <div>
                      <CardTitle className="text-sm font-semibold">
                        {isAr ? 'ملخص النشاط' : 'Activity Summary'}
                      </CardTitle>
                      <CardDescription className="text-[10px]">
                        {isAr ? 'إحصائيات استخدامك' : 'Your usage statistics'}
                      </CardDescription>
                    </div>
                  </div>
                </CardHeader>
                <CardContent className="space-y-4">
                  <div className="p-4 rounded-xl bg-[#038387]/5 border border-[#038387]/10 text-center">
                    <div className="text-3xl font-bold text-[#038387]">{actionsToday}</div>
                    <div className="text-xs text-muted-foreground mt-1">
                      {isAr ? 'إجراء اليوم' : 'Actions Today'}
                    </div>
                  </div>
                  <div className="grid grid-cols-2 gap-3">
                    <div className="p-3 rounded-xl bg-muted/20 text-center">
                      <div className="text-lg font-bold">{auditLogs.length}</div>
                      <div className="text-[10px] text-muted-foreground">
                        {isAr ? 'إجمالي السجلات' : 'Total Logs'}
                      </div>
                    </div>
                    <div className="p-3 rounded-xl bg-muted/20 text-center">
                      <div className="text-lg font-bold">
                        {(() => {
                          const uniqueEntities = new Set(auditLogs.map(l => l.entity))
                          return uniqueEntities.size
                        })()}
                      </div>
                      <div className="text-[10px] text-muted-foreground">
                        {isAr ? 'كيانات نشطة' : 'Active Entities'}
                      </div>
                    </div>
                  </div>
                </CardContent>
              </Card>
            </motion.div>

            {/* Recent Activity & Last Logins */}
            <motion.div {...fadeIn} transition={{ delay: 0.1 }} className="lg:col-span-2 space-y-4">
              <Card className="medical-card">
                <CardHeader className="pb-4">
                  <div className="flex items-center gap-2">
                    <div className="w-8 h-8 rounded-lg bg-[#038387]/10 flex items-center justify-center">
                      <LogIn className="w-4 h-4 text-[#038387]" />
                    </div>
                    <div>
                      <CardTitle className="text-sm font-semibold">
                        {isAr ? 'آخر عمليات تسجيل الدخول' : 'Recent Login Times'}
                      </CardTitle>
                      <CardDescription className="text-[10px]">
                        {isAr ? 'آخر 5 مرات تسجيل دخول' : 'Last 5 login sessions'}
                      </CardDescription>
                    </div>
                  </div>
                </CardHeader>
                <CardContent>
                  <div className="space-y-2">
                    {[
                      { time: new Date().toISOString(), ip: '192.168.1.10', device: 'Chrome / Windows' },
                      { time: new Date(Date.now() - 86400000).toISOString(), ip: '192.168.1.10', device: 'Chrome / macOS' },
                      { time: new Date(Date.now() - 172800000).toISOString(), ip: '10.0.0.5', device: 'Safari / iOS' },
                      { time: new Date(Date.now() - 259200000).toISOString(), ip: '192.168.1.10', device: 'Chrome / Windows' },
                      { time: new Date(Date.now() - 345600000).toISOString(), ip: '172.16.0.8', device: 'Firefox / Linux' },
                    ].map((login, i) => (
                      <div
                        key={i}
                        className="flex items-center gap-3 p-2.5 rounded-lg border hover:bg-muted/20 transition-colors"
                      >
                        <div className="w-8 h-8 rounded-full bg-[#038387]/10 flex items-center justify-center shrink-0">
                          <LogIn className="w-3.5 h-3.5 text-[#038387]" />
                        </div>
                        <div className="flex-1 min-w-0">
                          <div className="text-xs font-medium truncate">{login.device}</div>
                          <div className="text-[10px] text-muted-foreground font-mono">{login.ip}</div>
                        </div>
                        <span className="text-[10px] text-muted-foreground whitespace-nowrap">
                          {formatDateTime(login.time)}
                        </span>
                      </div>
                    ))}
                  </div>
                </CardContent>
              </Card>

              <Card className="medical-card">
                <CardHeader className="pb-4">
                  <div className="flex items-center gap-2">
                    <div className="w-8 h-8 rounded-lg bg-[#038387]/10 flex items-center justify-center">
                      <Activity className="w-4 h-4 text-[#038387]" />
                    </div>
                    <div>
                      <CardTitle className="text-sm font-semibold">
                        {isAr ? 'آخر الإجراءات' : 'Recent Actions'}
                      </CardTitle>
                      <CardDescription className="text-[10px]">
                        {isAr ? 'آخر الأنشطة المسجلة' : 'Latest recorded activities'}
                      </CardDescription>
                    </div>
                  </div>
                </CardHeader>
                <CardContent>
                  <div className="space-y-2 max-h-72 overflow-y-auto">
                    {auditLogs.length === 0 ? (
                      <div className="text-center py-8 text-muted-foreground">
                        <Activity className="w-8 h-8 mx-auto mb-2 opacity-30" />
                        <p className="text-sm">{isAr ? 'لا توجد سجلات نشاط حتى الآن' : 'No activity logs yet'}</p>
                      </div>
                    ) : (
                      auditLogs.slice(0, 10).map((log) => (
                        <div
                          key={log.id}
                          className="flex items-center gap-3 p-2.5 rounded-lg border hover:bg-muted/20 transition-colors"
                        >
                          <div className="w-8 h-8 rounded-full bg-[#038387]/10 flex items-center justify-center shrink-0">
                            <Activity className="w-3.5 h-3.5 text-[#038387]" />
                          </div>
                          <div className="flex-1 min-w-0">
                            <div className="text-xs font-medium truncate">
                              {log.action} — {log.entity}
                            </div>
                            <div className="text-[10px] text-muted-foreground truncate">
                              {log.details || (isAr ? 'لا توجد تفاصيل' : 'No details')}
                            </div>
                          </div>
                          <span className="text-[10px] text-muted-foreground whitespace-nowrap">
                            {formatDateTime(log.createdAt)}
                          </span>
                        </div>
                      ))
                    )}
                  </div>
                </CardContent>
              </Card>
            </motion.div>
          </div>
        </TabsContent>
      </Tabs>
    </div>
  )
}
