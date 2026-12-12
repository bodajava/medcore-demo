'use client'

import { useState, useEffect, useCallback } from 'react'
import { useAppStore } from '@/store/app-store'
import { useT, type TranslationKey } from '@/lib/i18n'
import { motion, AnimatePresence } from 'framer-motion'
import { toast } from 'sonner'
import { Button } from '@/components/ui/button'
import { Input } from '@/components/ui/input'
import { Label } from '@/components/ui/label'
import { Checkbox } from '@/components/ui/checkbox'
import {
  Mail,
  Lock,
  Eye,
  EyeOff,
  User,
  Building2,
  Shield,
  Activity,
  Heart,
  Globe,
  ChevronRight,
  ArrowRight,
  ArrowLeft,
  Loader2,
  Stethoscope,
} from 'lucide-react'

// Floating Icon Animation Data
const floatingIcons = [
  { Icon: Activity, x: '10%', y: '15%', delay: 0, size: 28, opacity: 0.12 },
  { Icon: Heart, x: '80%', y: '20%', delay: 0.5, size: 24, opacity: 0.10 },
  { Icon: Shield, x: '25%', y: '70%', delay: 1, size: 22, opacity: 0.08 },
  { Icon: Stethoscope, x: '70%', y: '65%', delay: 1.5, size: 26, opacity: 0.10 },
  { Icon: Activity, x: '50%', y: '40%', delay: 0.8, size: 20, opacity: 0.06 },
  { Icon: Heart, x: '15%', y: '50%', delay: 1.2, size: 18, opacity: 0.07 },
  { Icon: Shield, x: '85%', y: '45%', delay: 0.3, size: 20, opacity: 0.09 },
]

// Features List
const featureKeys = [
  'login.feature.patientManagement',
  'login.feature.scheduling',
  'login.feature.pharmacy',
  'login.feature.lab',
  'login.feature.billing',
  'login.feature.ai',
] as const

const featureIcons = [User, Activity, Heart, Shield, Building2, Activity]

// Validation
function validateEmail(email: string): boolean {
  return /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)
}

// Main Component
export function LoginPage() {
  const { language, dir, resolveSession, setLoginPage } = useAppStore()
  const t = useT()
  const isAr = language === 'ar'

  // Login state
  const [mode, setMode] = useState<'login' | 'register'>('login')
  const [name, setName] = useState('')
  const [phone, setPhone] = useState('')
  const [dateOfBirth, setDateOfBirth] = useState('')
  const [gender, setGender] = useState<'male' | 'female'>('male')
  const [email, setEmail] = useState('')
  const [password, setPassword] = useState('')
  const [passwordConfirmation, setPasswordConfirmation] = useState('')
  const [showPassword, setShowPassword] = useState(false)
  const [rememberMe, setRememberMe] = useState(false)
  const [loginLoading, setLoginLoading] = useState(false)
  const [emailError, setEmailError] = useState<TranslationKey | null>(null)
  const [passwordError, setPasswordError] = useState<TranslationKey | null>(null)

  const ArrowIcon = isAr ? ArrowLeft : ArrowRight

  // Login Submit
  const handleLogin = useCallback(async () => {
    let valid = true
    setEmailError(null)
    setPasswordError(null)

    if (!email.trim()) {
      setEmailError('login.emailRequired')
      valid = false
    } else if (!validateEmail(email)) {
      setEmailError('login.emailInvalid')
      valid = false
    }

    if (!password) {
      setPasswordError('login.passwordRequired')
      valid = false
    } else if (password.length < 6) {
      setPasswordError('login.passwordShort')
      valid = false
    }

    if (!valid) return

    setLoginLoading(true)
    try {
      const res = await fetch('/api/auth/login', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ email, password }),
        credentials: 'include',
      })
      const data = await res.json()
      if (res.ok && data?.success && data.data?.user) {
        await resolveSession()
        setLoginPage(false)
        toast.success(t('login.success'))
      } else {
        const message =
          data?.error?.message ||
          data?.error ||
          t('login.failed')
        toast.error(message)
      }
    } catch {
      toast.error(t('login.serverError'))
    } finally {
      setLoginLoading(false)
    }
  }, [email, password, t, resolveSession, setLoginPage])

  const handleRegister = useCallback(async () => {
    setEmailError(null)
    setPasswordError(null)

    if (!name.trim() || !phone.trim()) {
      toast.error(t('common.required'))
      return
    }
    if (!validateEmail(email)) {
      setEmailError(email.trim() ? 'login.emailInvalid' : 'login.emailRequired')
      return
    }
    if (password.length < 10) {
      setPasswordError('login.passwordShort')
      return
    }
    if (password !== passwordConfirmation) {
      setPasswordError('login.passwordMismatch')
      return
    }

    setLoginLoading(true)
    try {
      const response = await fetch('/api/auth/register', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        credentials: 'include',
        body: JSON.stringify({
          name: name.trim(),
          email: email.trim(),
          phone: phone.trim(),
          password,
          password_confirmation: passwordConfirmation,
          gender,
          locale: language,
          ...(dateOfBirth ? { date_of_birth: dateOfBirth } : {}),
        }),
      })
      const json: unknown = await response.json().catch(() => null)
      if (!response.ok) {
        const message = typeof json === 'object' && json !== null && 'error' in json
          ? JSON.stringify(json)
          : t('login.failed')
        toast.error(message)
        return
      }

      await resolveSession()
      setLoginPage(false)
      toast.success(t('login.registrationSuccess'))
    } catch {
      toast.error(t('login.serverError'))
    } finally {
      setLoginLoading(false)
    }
  }, [dateOfBirth, email, gender, language, name, password, passwordConfirmation, phone, resolveSession, setLoginPage, t])

  // Keyboard submit
  useEffect(() => {
    const handler = (e: KeyboardEvent) => {
      if (e.key === 'Enter') {
        if (mode === 'register') void handleRegister()
        else void handleLogin()
      }
    }
    window.addEventListener('keydown', handler)
    return () => window.removeEventListener('keydown', handler)
  }, [handleLogin, handleRegister, mode])

  return (
    <div dir={dir} className="fixed inset-0 z-50 flex overflow-hidden">
      {/* Branded Panel - hidden on mobile */}
      <motion.div
        initial={{ opacity: 0, x: isAr ? 60 : -60 }}
        animate={{ opacity: 1, x: 0 }}
        transition={{ duration: 0.6, ease: 'easeOut' }}
        className="relative hidden w-[55%] lg:flex flex-col justify-between overflow-hidden"
        style={{
          background: 'linear-gradient(160deg, #025c5f 0%, #038387 35%, #04a3a8 65%, #025c5f 100%)',
        }}
      >
        {/* Floating Icons */}
        {floatingIcons.map(({ Icon, x, y, delay, size, opacity }, i) => (
          <motion.div
            key={i}
            className="absolute text-white pointer-events-none"
            style={{ left: x, top: y, opacity }}
            animate={{
              y: [0, -18, 0],
              rotate: [0, 8, -8, 0],
            }}
            transition={{
              duration: 5 + i * 0.4,
              repeat: Infinity,
              ease: 'easeInOut',
              delay,
            }}
          >
            <Icon size={size} />
          </motion.div>
        ))}

        {/* Decorative circles */}
        <div className="absolute -top-32 -left-32 w-80 h-80 rounded-full bg-white/5" />
        <div className="absolute -bottom-40 -right-40 w-[28rem] h-[28rem] rounded-full bg-white/5" />
        <div className="absolute top-1/2 left-1/3 w-48 h-48 rounded-full bg-white/[0.03]" />

        {/* Content */}
        <div className="relative z-10 flex flex-col justify-between flex-1 p-10 xl:p-14">
          {/* Logo */}
          <motion.div
            initial={{ opacity: 0, y: -20 }}
            animate={{ opacity: 1, y: 0 }}
            transition={{ delay: 0.3, duration: 0.5 }}
            className="flex items-center gap-3"
          >
            <div className="flex items-center justify-center w-12 h-12 rounded-xl bg-white/20 backdrop-blur-sm">
              <Stethoscope className="text-white" size={26} />
            </div>
            <div>
              <h1 className="text-2xl font-bold text-white tracking-tight">
                MedCore{' '}
                <span className="font-medium opacity-80">ERP</span>
              </h1>
              <p className="text-xs text-white/60 mt-0.5">
                {t('login.hospitalSystem')}
              </p>
            </div>
          </motion.div>

          {/* Features List */}
          <div className="space-y-5 max-w-md">
            {featureKeys.map((featKey, i) => {
              const FeatIcon = featureIcons[i]!
              return (
                <motion.div
                  key={featKey}
                  initial={{ opacity: 0, x: isAr ? 30 : -30 }}
                  animate={{ opacity: 1, x: 0 }}
                  transition={{ delay: 0.5 + i * 0.1, duration: 0.4 }}
                  className="flex items-center gap-4 group"
                >
                  <div className="flex items-center justify-center w-10 h-10 rounded-lg bg-white/10 backdrop-blur-sm group-hover:bg-white/20 transition-colors duration-200">
                    <FeatIcon className="text-white" size={20} />
                  </div>
                  <span className="text-white/90 text-sm font-medium">
                    {t(featKey)}
                  </span>
                  <ChevronRight
                    className={`text-white/40 group-hover:text-white/70 transition-colors ${
                      isAr ? 'rotate-180' : ''
                    }`}
                    size={16}
                  />
                </motion.div>
              )
            })}
          </div>

          {/* Footer */}
          <motion.div
            initial={{ opacity: 0 }}
            animate={{ opacity: 1 }}
            transition={{ delay: 1, duration: 0.6 }}
          >
            <p className="text-white/50 text-xs">
              &copy; {new Date().getFullYear()} MedCore ERP.{' '}
              {t('login.rights')}
            </p>
          </motion.div>
        </div>
      </motion.div>

      {/* Login Form Side */}
      <motion.div
        initial={{ opacity: 0, x: isAr ? -40 : 40 }}
        animate={{ opacity: 1, x: 0 }}
        transition={{ duration: 0.5, ease: 'easeOut' }}
        className="relative flex flex-1 w-full flex-col items-center justify-start overflow-y-auto bg-white px-6 py-8 sm:px-10 lg:w-[45%] lg:justify-center"
      >
        {/* Background gradient accent for mobile */}
        <div
          className="absolute inset-0 lg:hidden opacity-[0.03]"
          style={{ background: 'linear-gradient(160deg, #038387 0%, #04a3a8 100%)' }}
        />

        <div className="relative z-10 w-full max-w-md space-y-8">
          {/* Language Toggle */}
          <div className="flex justify-end">
            <motion.div whileTap={{ scale: 0.95 }}>
              <Button
                variant="ghost"
                size="sm"
                onClick={() => useAppStore.getState().setLanguage(isAr ? 'en' : 'ar')}
                className="text-muted-foreground hover:text-[#038387] hover:bg-[#038387]/5 gap-1.5 font-medium text-sm"
              >
                <Globe size={16} />
                {t('header.language')}
              </Button>
            </motion.div>
          </div>

          {/* Mobile Logo */}
          <motion.div
            initial={{ opacity: 0, y: -10 }}
            animate={{ opacity: 1, y: 0 }}
            transition={{ delay: 0.2 }}
            className="flex items-center gap-2.5 lg:hidden"
          >
            <div
              className="flex items-center justify-center w-10 h-10 rounded-xl"
              style={{ background: 'linear-gradient(135deg, #038387, #04a3a8)' }}
            >
              <Stethoscope className="text-white" size={22} />
            </div>
            <h1 className="text-xl font-bold text-gray-900">
              MedCore <span className="font-medium text-gray-500">ERP</span>
            </h1>
          </motion.div>

          {/* Heading */}
          <motion.div
            initial={{ opacity: 0, y: 15 }}
            animate={{ opacity: 1, y: 0 }}
            transition={{ delay: 0.25, duration: 0.4 }}
            className="space-y-2 text-center lg:text-start"
          >
            <h2 className="text-2xl sm:text-3xl font-bold tracking-tight text-gray-900">
              {t(mode === 'register' ? 'login.registerTitle' : 'login.welcomeBack')}
            </h2>
            <p className="text-sm text-muted-foreground">
              {t(mode === 'register' ? 'login.registerPrompt' : 'login.signInPrompt')}
            </p>
          </motion.div>

          {/* Form */}
          <motion.div
            initial={{ opacity: 0, y: 20 }}
            animate={{ opacity: 1, y: 0 }}
            transition={{ delay: 0.35, duration: 0.4 }}
            className="space-y-5"
          >
            {mode === 'register' && (
              <div className="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div className="space-y-1.5 sm:col-span-2">
                  <Label htmlFor="register-name" className="text-sm font-medium">{t('login.fullName')}</Label>
                  <Input id="register-name" value={name} onChange={(event) => setName(event.target.value)} className="h-11 text-base" autoComplete="name" />
                </div>
                <div className="space-y-1.5">
                  <Label htmlFor="register-phone" className="text-sm font-medium">{t('login.phone')}</Label>
                  <Input id="register-phone" value={phone} onChange={(event) => setPhone(event.target.value)} className="h-11 text-base" dir="ltr" autoComplete="tel" />
                </div>
                <div className="space-y-1.5">
                  <Label htmlFor="register-dob" className="text-sm font-medium">{t('login.dateOfBirth')}</Label>
                  <Input id="register-dob" type="date" value={dateOfBirth} onChange={(event) => setDateOfBirth(event.target.value)} className="h-11 text-base" />
                </div>
                <div className="space-y-1.5 sm:col-span-2">
                  <Label htmlFor="register-gender" className="text-sm font-medium">{t('login.gender')}</Label>
                  <select
                    id="register-gender"
                    value={gender}
                    onChange={(event) => setGender(event.target.value === 'female' ? 'female' : 'male')}
                    className="h-11 w-full rounded-md border border-input bg-background px-3 text-base"
                  >
                    <option value="male">{t('login.genderMale')}</option>
                    <option value="female">{t('login.genderFemale')}</option>
                  </select>
                </div>
              </div>
            )}

            {/* Email */}
            <div className="space-y-1.5">
              <Label htmlFor="login-email" className="text-sm font-medium">
                {t('login.email')}
              </Label>
              <div className="relative">
                <Mail className="absolute top-1/2 -translate-y-1/2 start-3 text-muted-foreground" size={16} />
                <Input
                  id="login-email"
                  type="email"
                  placeholder="admin@example.com"
                  value={email}
                  onChange={(e) => {
                    setEmail(e.target.value)
                    if (emailError) setEmailError(null)
                  }}
                  className={`ps-10 h-11 transition-all duration-200 focus:ring-2 focus:ring-[#038387]/20 focus:border-[#038387] ${
                    emailError ? 'border-destructive focus:ring-destructive/20 focus:border-destructive' : ''
                  }`}
                  dir="ltr"
                />
              </div>
              <AnimatePresence>
                {emailError && (
                  <motion.p
                    initial={{ opacity: 0, height: 0, y: -4 }}
                    animate={{ opacity: 1, height: 'auto', y: 0 }}
                    exit={{ opacity: 0, height: 0, y: -4 }}
                    className="text-xs text-destructive"
                  >
                    {emailError && t(emailError)}
                  </motion.p>
                )}
              </AnimatePresence>
            </div>

            {/* Password */}
            <div className="space-y-1.5">
              <Label htmlFor="login-password" className="text-sm font-medium">
                {t('login.password')}
              </Label>
              <div className="relative">
                <Lock className="absolute top-1/2 -translate-y-1/2 start-3 text-muted-foreground" size={16} />
                <Input
                  id="login-password"
                  type={showPassword ? 'text' : 'password'}
                  placeholder="••••••••"
                  value={password}
                  onChange={(e) => {
                    setPassword(e.target.value)
                    if (passwordError) setPasswordError(null)
                  }}
                  className={`ps-10 pe-10 h-11 transition-all duration-200 focus:ring-2 focus:ring-[#038387]/20 focus:border-[#038387] ${
                    passwordError ? 'border-destructive focus:ring-destructive/20 focus:border-destructive' : ''
                  }`}
                  dir="ltr"
                />
                <button
                  type="button"
                  onClick={() => setShowPassword(!showPassword)}
                  className="absolute top-1/2 -translate-y-1/2 end-3 text-muted-foreground hover:text-gray-700 transition-colors"
                  tabIndex={-1}
                  aria-label={showPassword ? t('login.hidePassword') : t('login.showPassword')}
                >
                  {showPassword ? <EyeOff size={16} /> : <Eye size={16} />}
                </button>
              </div>
              <AnimatePresence>
                {passwordError && (
                  <motion.p
                    initial={{ opacity: 0, height: 0, y: -4 }}
                    animate={{ opacity: 1, height: 'auto', y: 0 }}
                    exit={{ opacity: 0, height: 0, y: -4 }}
                    className="text-xs text-destructive"
                  >
                    {passwordError && t(passwordError)}
                  </motion.p>
                )}
              </AnimatePresence>
            </div>

            {mode === 'register' && (
              <div className="space-y-1.5">
                <Label htmlFor="register-password-confirmation" className="text-sm font-medium">
                  {t('login.confirmPassword')}
                </Label>
                <div className="relative">
                  <Lock className="absolute top-1/2 -translate-y-1/2 start-3 text-muted-foreground" size={16} />
                  <Input
                    id="register-password-confirmation"
                    type={showPassword ? 'text' : 'password'}
                    value={passwordConfirmation}
                    onChange={(event) => setPasswordConfirmation(event.target.value)}
                    className="ps-10 h-11 text-base"
                    dir="ltr"
                    autoComplete="new-password"
                  />
                </div>
              </div>
            )}

            {/* Remember / Forgot */}
            {mode === 'login' && <div className="flex items-center justify-between">
              <div className="flex items-center gap-2">
                <Checkbox
                  id="remember"
                  checked={rememberMe}
                  onCheckedChange={(v) => setRememberMe(!!v)}
                  className="data-[state=checked]:bg-[#038387] data-[state=checked]:border-[#038387]"
                />
                <Label htmlFor="remember" className="text-sm text-muted-foreground cursor-pointer select-none">
                  {t('login.rememberMe')}
                </Label>
              </div>
              <button
                type="button"
                onClick={() =>
                  toast.info(t('login.resetSent'))
                }
                className="text-sm font-medium text-[#038387] hover:text-[#025c5f] transition-colors"
              >
                {t('login.forgotPassword')}
              </button>
            </div>}

            {/* Login Button */}
            <motion.div whileTap={{ scale: 0.98 }}>
              <Button
                onClick={() => { if (mode === 'register') void handleRegister(); else void handleLogin() }}
                disabled={loginLoading}
                className="w-full h-11 text-sm font-semibold text-white transition-all duration-200 hover:shadow-lg hover:shadow-[#038387]/25"
                style={{
                  background: 'linear-gradient(135deg, #038387 0%, #04a3a8 100%)',
                }}
              >
                {loginLoading ? (
                  <span className="flex items-center gap-2">
                    <Loader2 className="animate-spin" size={16} />
                    {t(mode === 'register' ? 'login.registering' : 'login.signingIn')}
                  </span>
                ) : (
                  <span className="flex items-center gap-2">
                    {t(mode === 'register' ? 'login.createAccount' : 'login.signIn')}
                    <ArrowIcon size={16} />
                  </span>
                )}
              </Button>
            </motion.div>

            <div className="flex items-center justify-center gap-2 text-sm">
              <span className="text-muted-foreground">
                {t(mode === 'register' ? 'login.haveAccount' : 'login.noAccount')}
              </span>
              <button
                type="button"
                className="font-semibold text-[#038387] hover:underline"
                onClick={() => {
                  setMode(mode === 'register' ? 'login' : 'register')
                  setEmailError(null)
                  setPasswordError(null)
                }}
              >
                {t(mode === 'register' ? 'login.backToSignIn' : 'login.createAccount')}
              </button>
            </div>
          </motion.div>

        </div>
      </motion.div>
    </div>
  )
}
