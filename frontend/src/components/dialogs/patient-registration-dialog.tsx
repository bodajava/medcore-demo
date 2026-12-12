'use client'
import { useT } from '@/lib/i18n';

import { useState, useCallback, useMemo } from 'react'
import { motion, AnimatePresence } from 'framer-motion'
import { useAppStore } from '@/store/app-store'
import {
  Dialog,
  DialogContent,
  DialogHeader,
  DialogTitle,
  DialogDescription,
} from '@/components/ui/dialog'
import { Button } from '@/components/ui/button'
import { Input } from '@/components/ui/input'
import { Label } from '@/components/ui/label'
import { Badge } from '@/components/ui/badge'
import { Checkbox } from '@/components/ui/checkbox'
import {
  Select,
  SelectContent,
  SelectItem,
  SelectTrigger,
  SelectValue,
} from '@/components/ui/select'
import { Separator } from '@/components/ui/separator'
import {
  UserPlus,
  ChevronLeft,
  ChevronRight,
  Check,
  Loader2,
  Pencil,
  Heart,
  PhoneCall,
  ClipboardCheck,
  X,
  Plus,
} from 'lucide-react'
import { toast } from 'sonner'

// ---------- Types ----------

interface PatientFormData {
  // Step 1: Personal
  name: string
  nationalId: string
  dob: string
  gender: string
  phone: string
  email: string
  // Step 2: Medical
  bloodType: string
  allergies: string[]
  conditions: string[]
  insuranceProvider: string
  insuranceNumber: string
  hasInsurance: string
  // Step 3: Emergency
  emergencyName: string
  emergencyRelationship: string
  emergencyPhone: string
}

interface FormErrors {
  [key: string]: string
}

const TOTAL_STEPS = 4

const initialFormData: PatientFormData = {
  name: '',
  nationalId: '',
  dob: '',
  gender: '',
  phone: '',
  email: '',
  bloodType: '',
  allergies: [],
  conditions: [],
  insuranceProvider: '',
  insuranceNumber: '',
  hasInsurance: 'no',
  emergencyName: '',
  emergencyRelationship: '',
  emergencyPhone: '',
}

// ---------- Component ----------

export function PatientRegistrationDialog({
  open,
  onOpenChange,
}: {
  open: boolean
  onOpenChange: (open: boolean) => void
}) {
  const { language } = useAppStore()
  const t = useT()
  const isAr = language === 'ar'
  const dir = t('patient-registration.ltr')

  const [currentStep, setCurrentStep] = useState(1)
  const [errors, setErrors] = useState<FormErrors>({})
  const [isSubmitting, setIsSubmitting] = useState(false)
  const [termsAccepted, setTermsAccepted] = useState(false)
  const [allergyInput, setAllergyInput] = useState('')
  const [conditionInput, setConditionInput] = useState('')
  const [direction, setDirection] = useState(0)

  const [formData, setFormData] = useState<PatientFormData>(initialFormData)

  // Reset on close
  const handleClose = useCallback(() => {
    onOpenChange(false)
    setTimeout(() => {
      setCurrentStep(1)
      setErrors({})
      setTermsAccepted(false)
      setAllergyInput('')
      setConditionInput('')
      setDirection(0)
      setFormData(initialFormData)
    }, 300)
  }, [onOpenChange])

  // ---------- Helpers ----------

  const updateField = useCallback((field: keyof PatientFormData, value: string) => {
    setFormData((prev) => ({ ...prev, [field]: value }))
    setErrors((prev) => {
      const next = { ...prev }
      delete next[field]
      return next
    })
  }, [])

  const addItem = useCallback(
    (field: 'allergies' | 'conditions', input: string, setInput: (v: string) => void) => {
      const trimmed = input.trim()
      if (trimmed && !formData[field].includes(trimmed)) {
        setFormData((prev) => ({
          ...prev,
          [field]: [...prev[field], trimmed],
        }))
        setInput('')
      }
    },
    [formData.allergies, formData.conditions],
  )

  const removeItem = useCallback((field: 'allergies' | 'conditions', index: number) => {
    setFormData((prev) => ({
      ...prev,
      [field]: prev[field].filter((_, i) => i !== index),
    }))
  }, [])

  // ---------- Validation ----------

  const validateStep = useCallback(
    (step: number): boolean => {
      const newErrors: FormErrors = {}

      if (step === 1) {
        if (!formData.name.trim()) newErrors.name = t('patient-registration.NameIsRequired')
        if (!formData.nationalId.trim()) newErrors.nationalId = t('patient-registration.NationalIDIsRequired')
        if (!formData.dob) newErrors.dob = t('patient-registration.DateOfBirthIsRequire')
        if (!formData.gender) newErrors.gender = t('patient-registration.GenderIsRequired')
        if (!formData.phone.trim()) newErrors.phone = t('patient-registration.PhoneIsRequired')
        if (formData.email && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(formData.email)) {
          newErrors.email = t('patient-registration.InvalidEmailAddress')
        }
      }

      if (step === 2) {
        if (formData.hasInsurance === 'yes' && !formData.insuranceProvider.trim()) {
          newErrors.insuranceProvider = t('patient-registration.InsuranceProviderIsR')
        }
        if (formData.hasInsurance === 'yes' && !formData.insuranceNumber.trim()) {
          newErrors.insuranceNumber = t('patient-registration.InsuranceNumberIsReq')
        }
      }

      if (step === 3) {
        if (!formData.emergencyName.trim()) newErrors.emergencyName = t('patient-registration.ContactNameIsRequire')
        if (!formData.emergencyRelationship.trim()) newErrors.emergencyRelationship = t('patient-registration.RelationshipIsRequir')
        if (!formData.emergencyPhone.trim()) newErrors.emergencyPhone = t('patient-registration.PhoneIsRequired')
      }

      setErrors(newErrors)
      return Object.keys(newErrors).length === 0
    },
    [formData, isAr],
  )

  // ---------- Step Completion Status ----------

  const stepComplete = useMemo(() => {
    return {
      1: !!(
        formData.name.trim() &&
        formData.nationalId.trim() &&
        formData.dob &&
        formData.gender &&
        formData.phone.trim()
      ),
      2: !(
        formData.hasInsurance === 'yes' &&
        (!formData.insuranceProvider.trim() || !formData.insuranceNumber.trim())
      ),
      3: !!(
        formData.emergencyName.trim() &&
        formData.emergencyRelationship.trim() &&
        formData.emergencyPhone.trim()
      ),
      4: false,
    }
  }, [formData])

  // ---------- Navigation ----------

  const goNext = useCallback(() => {
    if (validateStep(currentStep)) {
      setDirection(1)
      setCurrentStep((s) => Math.min(s + 1, TOTAL_STEPS))
    }
  }, [currentStep, validateStep])

  const goPrev = useCallback(() => {
    setDirection(-1)
    setErrors({})
    setCurrentStep((s) => Math.max(s - 1, 1))
  }, [])

  const goToStep = useCallback(
    (step: number) => {
      if (step < currentStep) {
        setDirection(-1)
        setErrors({})
        setCurrentStep(step)
      } else if (step > currentStep) {
        let canJump = true
        for (let i = currentStep; i < step; i++) {
          if (!stepComplete[i as 1 | 2 | 3]) {
            canJump = false
            break
          }
        }
        if (canJump && validateStep(currentStep)) {
          setDirection(1)
          setCurrentStep(step)
        }
      }
    },
    [currentStep, stepComplete, validateStep],
  )

  // ---------- Submit ----------

  const handleSubmit = useCallback(async () => {
    if (!termsAccepted) {
      toast.error(t('patient-registration.YouMustAcceptTheTerm'))
      return
    }

    setIsSubmitting(true)
    try {
      const response = await fetch('/api/patients', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({
          name: formData.name,
          nationalId: formData.nationalId,
          phone: formData.phone,
          email: formData.email,
          gender: formData.gender,
          dob: formData.dob,
          bloodType: formData.bloodType,
          insurance: formData.hasInsurance === 'yes' ? 'yes' : 'no',
          insuranceProvider: formData.insuranceProvider,
          insuranceNumber: formData.insuranceNumber,
          emergencyContact: formData.emergencyName,
          emergencyPhone: formData.emergencyPhone,
          emergencyRelationship: formData.emergencyRelationship,
          allergies: formData.allergies,
          chronicDiseases: formData.conditions,
        }),
      })

      if (response.ok) {
        toast.success(t('patient-registration.PatientRegisteredSuc'), {
          description: formData.name,
        })
        handleClose()
      } else {
        toast.error(t('patient-registration.FailedToRegisterPati'))
      }
    } catch {
      toast.error(t('patient-registration.ServerConnectionErro'))
    } finally {
      setIsSubmitting(false)
    }
  }, [formData, termsAccepted, isAr, handleClose])

  // ---------- Step metadata ----------

  const steps = useMemo(
    () => [
      { number: 1, label: t('patient-registration.PersonalInfo'), icon: UserPlus },
      { number: 2, label: t('patient-registration.MedicalInfo'), icon: Heart },
      { number: 3, label: t('patient-registration.Emergency'), icon: PhoneCall },
      { number: 4, label: t('patient-registration.Review'), icon: ClipboardCheck },
    ],
    [isAr],
  )

  // ---------- Animation variants ----------

  const slideVariants = {
    enter: (d: number) => ({ x: d > 0 ? 40 : -40, opacity: 0 }),
    center: { x: 0, opacity: 1 },
    exit: (d: number) => ({ x: d > 0 ? -40 : 40, opacity: 0 }),
  }

  // ---------- Options ----------

  const bloodTypes = ['A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-']
  const genderOptions = [
    { value: 'male', label: t('patient-registration.Male') },
    { value: 'female', label: t('patient-registration.Female') },
  ]
  const relationshipOptions = [
    { value: 'spouse', label: t('patient-registration.Spouse') },
    { value: 'parent', label: t('patient-registration.Parent') },
    { value: 'sibling', label: t('patient-registration.Sibling') },
    { value: 'child', label: t('patient-registration.Child') },
    { value: 'friend', label: t('patient-registration.Friend') },
    { value: 'other', label: t('patient-registration.Other') },
  ]

  const genderLabel = (val: string) =>
    genderOptions.find((g) => g.value === val)?.label || val

  const relationshipLabel = (val: string) =>
    relationshipOptions.find((r) => r.value === val)?.label || val

  // ---------- Field error helper ----------

  const fieldError = (field: string) =>
    errors[field] ? 'border-rose-500 focus-visible:ring-rose-500' : ''

  const fieldErrorMsg = (field: string) =>
    errors[field] ? <p className="text-[11px] text-rose-500 mt-1">{errors[field]}</p> : null

  // ---------- Render ----------

  return (
    <Dialog open={open} onOpenChange={handleClose}>
      <DialogContent className="max-w-2xl max-h-[92vh] flex flex-col p-0 gap-0 overflow-hidden sm:rounded-2xl">
        {/* ========== Header ========== */}
        <div className="bg-gradient-to-r from-[#038387] to-[#026a6d] px-6 py-5 shrink-0">
          <DialogHeader>
            <DialogTitle className="text-white text-lg flex items-center gap-2.5">
              <div className="w-8 h-8 rounded-lg bg-white/20 flex items-center justify-center">
                <UserPlus className="w-4 h-4" />
              </div>
              {t('patient-registration.RegisterNewPatient')}
            </DialogTitle>
            <DialogDescription className="text-white/70 text-sm mt-1">
              {t('patient-registration.EnterPatientInformat')}
            </DialogDescription>
          </DialogHeader>
        </div>

        {/* ========== Step Progress Indicator ========== */}
        <div className="px-6 pt-5 pb-2 shrink-0" dir={dir}>
          <div className="flex items-center gap-0">
            {steps.map((s, idx) => {
              const isActive = currentStep === s.number
              const isCompleted = currentStep > s.number
              const StepIcon = s.icon

              return (
                <div key={s.number} className="flex items-center flex-1 last:flex-none">
                  <button
                    type="button"
                    onClick={() => goToStep(s.number)}
                    className="flex flex-col items-center gap-1.5 group cursor-pointer"
                  >
                    <motion.div
                      className={`w-9 h-9 rounded-full flex items-center justify-center text-sm font-bold shadow-sm ${
                        isActive
                          ? 'bg-[#038387] text-white shadow-[#038387]/30 shadow-md'
                          : isCompleted
                            ? 'bg-emerald-500 text-white'
                            : 'bg-muted text-muted-foreground'
                      }`}
                      whileHover={{ scale: 1.08 }}
                      whileTap={{ scale: 0.95 }}
                    >
                      {isCompleted ? <Check className="w-4 h-4" /> : <StepIcon className="w-4 h-4" />}
                    </motion.div>
                    <span
                      className={`text-[11px] font-medium text-center leading-tight whitespace-nowrap ${
                        isActive
                          ? 'text-[#038387]'
                          : isCompleted
                            ? 'text-emerald-600'
                            : 'text-muted-foreground'
                      }`}
                    >
                      {s.label}
                    </span>
                  </button>
                  {idx < steps.length - 1 && (
                    <div className="flex-1 mx-2 mt-[-18px]">
                      <motion.div
                        className="h-0.5 rounded-full bg-gray-200"
                        animate={{
                          scaleX: isCompleted ? 1 : 0,
                          backgroundColor: isCompleted ? '#10b981' : '#e5e7eb',
                        }}
                        transition={{ duration: 0.4, ease: 'easeInOut' }}
                        style={{ transformOrigin: t('patient-registration.leftCenter') }}
                      />
                    </div>
                  )}
                </div>
              )
            })}
          </div>
        </div>

        <Separator className="mt-1" />

        {/* ========== Step Content (scrollable) ========== */}
        <div className="flex-1 overflow-y-auto px-6 py-5">
          <AnimatePresence mode="wait" custom={direction}>
            {/* ===== STEP 1: Personal Information ===== */}
            {currentStep === 1 && (
              <motion.div
                key="step1"
                custom={direction}
                variants={slideVariants}
                initial="enter"
                animate="center"
                exit="exit"
                transition={{ duration: 0.25, ease: 'easeInOut' }}
                className="space-y-5"
              >
                <div className="bg-muted/30 rounded-xl p-4 space-y-4">
                  <h3 className="text-sm font-semibold flex items-center gap-2">
                    <UserPlus className="w-4 h-4 text-[#038387]" />
                    {t('patient-registration.PersonalInformation')}
                  </h3>

                  <div className="grid grid-cols-1 md:grid-cols-2 gap-4">
                    {/* Full Name */}
                    <div className="space-y-1.5">
                      <Label className="text-xs font-medium">
                        {t('patient-registration.FullName')}
                        <span className="text-rose-500 ms-1">*</span>
                      </Label>
                      <Input
                        placeholder={t('patient-registration.EnterPatientName')}
                        value={formData.name}
                        onChange={(e) => updateField('name', e.target.value)}
                        className={fieldError('name')}
                      />
                      {fieldErrorMsg('name')}
                    </div>

                    {/* National ID */}
                    <div className="space-y-1.5">
                      <Label className="text-xs font-medium">
                        {t('patient-registration.NationalID')}
                        <span className="text-rose-500 ms-1">*</span>
                      </Label>
                      <Input
                        placeholder={t('patient-registration.EnterIDNumber')}
                        value={formData.nationalId}
                        onChange={(e) => updateField('nationalId', e.target.value)}
                        className={fieldError('nationalId')}
                      />
                      {fieldErrorMsg('nationalId')}
                    </div>

                    {/* Date of Birth */}
                    <div className="space-y-1.5">
                      <Label className="text-xs font-medium">
                        {t('patient-registration.DateOfBirth')}
                        <span className="text-rose-500 ms-1">*</span>
                      </Label>
                      <Input
                        type="date"
                        value={formData.dob}
                        onChange={(e) => updateField('dob', e.target.value)}
                        className={fieldError('dob')}
                      />
                      {fieldErrorMsg('dob')}
                    </div>

                    {/* Gender */}
                    <div className="space-y-1.5">
                      <Label className="text-xs font-medium">
                        {t('patient-registration.Gender')}
                        <span className="text-rose-500 ms-1">*</span>
                      </Label>
                      <Select value={formData.gender} onValueChange={(v) => updateField('gender', v)}>
                        <SelectTrigger className={errors.gender ? 'border-rose-500' : ''}>
                          <SelectValue placeholder={t('patient-registration.SelectGender')} />
                        </SelectTrigger>
                        <SelectContent>
                          {genderOptions.map((g) => (
                            <SelectItem key={g.value} value={g.value}>
                              {g.label}
                            </SelectItem>
                          ))}
                        </SelectContent>
                      </Select>
                      {fieldErrorMsg('gender')}
                    </div>

                    {/* Phone */}
                    <div className="space-y-1.5">
                      <Label className="text-xs font-medium">
                        {t('patient-registration.PhoneNumber')}
                        <span className="text-rose-500 ms-1">*</span>
                      </Label>
                      <Input
                        placeholder={t('patient-registration.15550000000')}
                        value={formData.phone}
                        onChange={(e) => updateField('phone', e.target.value)}
                        className={fieldError('phone')}
                      />
                      {fieldErrorMsg('phone')}
                    </div>

                    {/* Email */}
                    <div className="space-y-1.5">
                      <Label className="text-xs font-medium">
                        {t('patient-registration.Email')}
                      </Label>
                      <Input
                        placeholder={t('patient-registration.patientExampleCom')}
                        type="email"
                        value={formData.email}
                        onChange={(e) => updateField('email', e.target.value)}
                        className={fieldError('email')}
                      />
                      {fieldErrorMsg('email')}
                    </div>
                  </div>
                </div>
              </motion.div>
            )}

            {/* ===== STEP 2: Medical Information ===== */}
            {currentStep === 2 && (
              <motion.div
                key="step2"
                custom={direction}
                variants={slideVariants}
                initial="enter"
                animate="center"
                exit="exit"
                transition={{ duration: 0.25, ease: 'easeInOut' }}
                className="space-y-4"
              >
                {/* Blood Type & Insurance */}
                <div className="bg-muted/30 rounded-xl p-4 space-y-4">
                  <h3 className="text-sm font-semibold flex items-center gap-2">
                    <Heart className="w-4 h-4 text-[#038387]" />
                    {t('patient-registration.MedicalInformation')}
                  </h3>

                  <div className="grid grid-cols-1 md:grid-cols-2 gap-4">
                    {/* Blood Type */}
                    <div className="space-y-1.5">
                      <Label className="text-xs font-medium">
                        {t('patient-registration.BloodType')}
                      </Label>
                      <Select value={formData.bloodType} onValueChange={(v) => updateField('bloodType', v)}>
                        <SelectTrigger>
                          <SelectValue placeholder={t('patient-registration.SelectBloodType')} />
                        </SelectTrigger>
                        <SelectContent>
                          {bloodTypes.map((bt) => (
                            <SelectItem key={bt} value={bt}>
                              {bt}
                            </SelectItem>
                          ))}
                          <SelectItem value="unknown">{t('patient-registration.Unknown')}</SelectItem>
                        </SelectContent>
                      </Select>
                    </div>

                    {/* Has Insurance */}
                    <div className="space-y-1.5">
                      <Label className="text-xs font-medium">
                        {t('patient-registration.HasInsurance')}
                      </Label>
                      <Select
                        value={formData.hasInsurance}
                        onValueChange={(v) => updateField('hasInsurance', v)}
                      >
                        <SelectTrigger>
                          <SelectValue />
                        </SelectTrigger>
                        <SelectContent>
                          <SelectItem value="yes">{t('patient-registration.Yes')}</SelectItem>
                          <SelectItem value="no">{t('patient-registration.No')}</SelectItem>
                        </SelectContent>
                      </Select>
                    </div>

                    {formData.hasInsurance === 'yes' && (
                      <>
                        <div className="space-y-1.5">
                          <Label className="text-xs font-medium">
                            {t('patient-registration.InsuranceProvider')}
                            <span className="text-rose-500 ms-1">*</span>
                          </Label>
                          <Input
                            placeholder={t('patient-registration.ProviderName')}
                            value={formData.insuranceProvider}
                            onChange={(e) => updateField('insuranceProvider', e.target.value)}
                            className={fieldError('insuranceProvider')}
                          />
                          {fieldErrorMsg('insuranceProvider')}
                        </div>
                        <div className="space-y-1.5">
                          <Label className="text-xs font-medium">
                            {t('patient-registration.InsuranceNumber')}
                            <span className="text-rose-500 ms-1">*</span>
                          </Label>
                          <Input
                            placeholder={t('patient-registration.EnterInsuranceNumber')}
                            value={formData.insuranceNumber}
                            onChange={(e) => updateField('insuranceNumber', e.target.value)}
                            className={fieldError('insuranceNumber')}
                          />
                          {fieldErrorMsg('insuranceNumber')}
                        </div>
                      </>
                    )}
                  </div>
                </div>

                {/* Allergies */}
                <div className="bg-muted/30 rounded-xl p-4 space-y-3">
                  <div className="flex items-center justify-between">
                    <Label className="text-sm font-semibold">{t('patient-registration.Allergies')}</Label>
                    <Badge variant="outline" className="text-[10px]">
                      {formData.allergies.length} {t('patient-registration.items')}
                    </Badge>
                  </div>
                  <div className="flex gap-2">
                    <Input
                      placeholder={t('patient-registration.TypeAllergyAndPressE')}
                      value={allergyInput}
                      onChange={(e) => setAllergyInput(e.target.value)}
                      onKeyDown={(e) => {
                        if (e.key === 'Enter') {
                          e.preventDefault()
                          addItem('allergies', allergyInput, setAllergyInput)
                        }
                      }}
                      className="flex-1"
                    />
                    <Button
                      type="button"
                      variant="outline"
                      size="sm"
                      onClick={() => addItem('allergies', allergyInput, setAllergyInput)}
                      className="px-3 shrink-0"
                    >
                      <Plus className="w-4 h-4" />
                    </Button>
                  </div>
                  {formData.allergies.length > 0 && (
                    <div className="flex flex-wrap gap-1.5">
                      {formData.allergies.map((a, i) => (
                        <Badge
                          key={i}
                          variant="secondary"
                          className="gap-1.5 px-2.5 py-1 bg-rose-500/10 text-rose-600 text-xs"
                        >
                          {a}
                          <button
                            type="button"
                            onClick={() => removeItem('allergies', i)}
                            className="hover:bg-rose-500/20 rounded-full p-0.5 transition-colors"
                          >
                            <X className="w-3 h-3" />
                          </button>
                        </Badge>
                      ))}
                    </div>
                  )}
                </div>

                {/* Chronic Conditions */}
                <div className="bg-muted/30 rounded-xl p-4 space-y-3">
                  <div className="flex items-center justify-between">
                    <Label className="text-sm font-semibold">
                      {t('patient-registration.ChronicConditions')}
                    </Label>
                    <Badge variant="outline" className="text-[10px]">
                      {formData.conditions.length} {t('patient-registration.items')}
                    </Badge>
                  </div>
                  <div className="flex gap-2">
                    <Input
                      placeholder={t('patient-registration.TypeConditionAndPres')}
                      value={conditionInput}
                      onChange={(e) => setConditionInput(e.target.value)}
                      onKeyDown={(e) => {
                        if (e.key === 'Enter') {
                          e.preventDefault()
                          addItem('conditions', conditionInput, setConditionInput)
                        }
                      }}
                      className="flex-1"
                    />
                    <Button
                      type="button"
                      variant="outline"
                      size="sm"
                      onClick={() => addItem('conditions', conditionInput, setConditionInput)}
                      className="px-3 shrink-0"
                    >
                      <Plus className="w-4 h-4" />
                    </Button>
                  </div>
                  {formData.conditions.length > 0 && (
                    <div className="flex flex-wrap gap-1.5">
                      {formData.conditions.map((c, i) => (
                        <Badge
                          key={i}
                          variant="secondary"
                          className="gap-1.5 px-2.5 py-1 bg-amber-500/10 text-amber-600 text-xs"
                        >
                          {c}
                          <button
                            type="button"
                            onClick={() => removeItem('conditions', i)}
                            className="hover:bg-amber-500/20 rounded-full p-0.5 transition-colors"
                          >
                            <X className="w-3 h-3" />
                          </button>
                        </Badge>
                      ))}
                    </div>
                  )}
                </div>
              </motion.div>
            )}

            {/* ===== STEP 3: Emergency Contact ===== */}
            {currentStep === 3 && (
              <motion.div
                key="step3"
                custom={direction}
                variants={slideVariants}
                initial="enter"
                animate="center"
                exit="exit"
                transition={{ duration: 0.25, ease: 'easeInOut' }}
                className="space-y-5"
              >
                <div className="bg-muted/30 rounded-xl p-4 space-y-4">
                  <h3 className="text-sm font-semibold flex items-center gap-2">
                    <PhoneCall className="w-4 h-4 text-[#038387]" />
                    {t('patient-registration.EmergencyContact')}
                  </h3>
                  <p className="text-xs text-muted-foreground">
                    {t('patient-registration.PersonToContactInCas')}
                  </p>

                  <div className="grid grid-cols-1 md:grid-cols-2 gap-4">
                    {/* Contact Name */}
                    <div className="space-y-1.5">
                      <Label className="text-xs font-medium">
                        {t('patient-registration.ContactName')}
                        <span className="text-rose-500 ms-1">*</span>
                      </Label>
                      <Input
                        placeholder={t('patient-registration.FullName')}
                        value={formData.emergencyName}
                        onChange={(e) => updateField('emergencyName', e.target.value)}
                        className={fieldError('emergencyName')}
                      />
                      {fieldErrorMsg('emergencyName')}
                    </div>

                    {/* Relationship */}
                    <div className="space-y-1.5">
                      <Label className="text-xs font-medium">
                        {t('patient-registration.Relationship')}
                        <span className="text-rose-500 ms-1">*</span>
                      </Label>
                      <Select
                        value={formData.emergencyRelationship}
                        onValueChange={(v) => updateField('emergencyRelationship', v)}
                      >
                        <SelectTrigger className={errors.emergencyRelationship ? 'border-rose-500' : ''}>
                          <SelectValue placeholder={t('patient-registration.SelectRelationship')} />
                        </SelectTrigger>
                        <SelectContent>
                          {relationshipOptions.map((r) => (
                            <SelectItem key={r.value} value={r.value}>
                              {r.label}
                            </SelectItem>
                          ))}
                        </SelectContent>
                      </Select>
                      {fieldErrorMsg('emergencyRelationship')}
                    </div>

                    {/* Phone */}
                    <div className="space-y-1.5 md:col-span-2">
                      <Label className="text-xs font-medium">
                        {t('patient-registration.PhoneNumber')}
                        <span className="text-rose-500 ms-1">*</span>
                      </Label>
                      <Input
                        placeholder={t('patient-registration.15550000000')}
                        value={formData.emergencyPhone}
                        onChange={(e) => updateField('emergencyPhone', e.target.value)}
                        className={fieldError('emergencyPhone')}
                      />
                      {fieldErrorMsg('emergencyPhone')}
                    </div>
                  </div>
                </div>
              </motion.div>
            )}

            {/* ===== STEP 4: Review & Submit ===== */}
            {currentStep === 4 && (
              <motion.div
                key="step4"
                custom={direction}
                variants={slideVariants}
                initial="enter"
                animate="center"
                exit="exit"
                transition={{ duration: 0.25, ease: 'easeInOut' }}
                className="space-y-4"
                dir={dir}
              >
                <div className="flex items-center gap-2 mb-1">
                  <ClipboardCheck className="w-5 h-5 text-[#038387]" />
                  <h3 className="text-sm font-semibold">{t('patient-registration.ReviewInformation')}</h3>
                </div>

                {/* Personal Info Review */}
                <div className="bg-muted/30 rounded-xl p-4 space-y-2">
                  <div className="flex items-center justify-between">
                    <h4 className="text-xs font-semibold text-[#038387] flex items-center gap-1.5">
                      <UserPlus className="w-3.5 h-3.5" />
                      {t('patient-registration.PersonalInformation')}
                    </h4>
                    <button
                      type="button"
                      onClick={() => { setDirection(-1); setCurrentStep(1) }}
                      className="text-xs text-[#038387] hover:underline flex items-center gap-1"
                    >
                      <Pencil className="w-3 h-3" />
                      {t('patient-registration.Edit')}
                    </button>
                  </div>
                  <div className="grid grid-cols-2 gap-x-4 gap-y-1.5 text-xs">
                    <span className="text-muted-foreground">{t('patient-registration.Name')}</span>
                    <span className="font-medium text-end">{formData.name || '—'}</span>
                    <span className="text-muted-foreground">{t('patient-registration.NationalID')}</span>
                    <span className="font-medium text-end">{formData.nationalId || '—'}</span>
                    <span className="text-muted-foreground">{t('patient-registration.DateOfBirth')}</span>
                    <span className="font-medium text-end">{formData.dob || '—'}</span>
                    <span className="text-muted-foreground">{t('patient-registration.Gender')}</span>
                    <span className="font-medium text-end">{genderLabel(formData.gender) || '—'}</span>
                    <span className="text-muted-foreground">{t('patient-registration.Phone')}</span>
                    <span className="font-medium text-end">{formData.phone || '—'}</span>
                    <span className="text-muted-foreground">{t('patient-registration.Email')}</span>
                    <span className="font-medium text-end">{formData.email || '—'}</span>
                  </div>
                </div>

                {/* Medical Info Review */}
                <div className="bg-muted/30 rounded-xl p-4 space-y-2">
                  <div className="flex items-center justify-between">
                    <h4 className="text-xs font-semibold text-[#038387] flex items-center gap-1.5">
                      <Heart className="w-3.5 h-3.5" />
                      {t('patient-registration.MedicalInformation')}
                    </h4>
                    <button
                      type="button"
                      onClick={() => { setDirection(-1); setCurrentStep(2) }}
                      className="text-xs text-[#038387] hover:underline flex items-center gap-1"
                    >
                      <Pencil className="w-3 h-3" />
                      {t('patient-registration.Edit')}
                    </button>
                  </div>
                  <div className="grid grid-cols-2 gap-x-4 gap-y-1.5 text-xs">
                    <span className="text-muted-foreground">{t('patient-registration.BloodType')}</span>
                    <span className="font-medium text-end">
                      {formData.bloodType
                        ? formData.bloodType
                        : t('patient-registration.Unknown')}
                    </span>
                    <span className="text-muted-foreground">{t('patient-registration.Allergies')}</span>
                    <span className="font-medium text-end">
                      {formData.allergies.length > 0
                        ? formData.allergies.join(', ')
                        : t('patient-registration.None')}
                    </span>
                    <span className="text-muted-foreground">{t('patient-registration.Conditions')}</span>
                    <span className="font-medium text-end">
                      {formData.conditions.length > 0
                        ? formData.conditions.join(', ')
                        : t('patient-registration.None')}
                    </span>
                    <span className="text-muted-foreground">{t('patient-registration.Insurance')}</span>
                    <span className="font-medium text-end">
                      {formData.hasInsurance === 'yes'
                        ? `${formData.insuranceProvider} (${formData.insuranceNumber})`
                        : t('patient-registration.None')}
                    </span>
                  </div>
                </div>

                {/* Emergency Contact Review */}
                <div className="bg-muted/30 rounded-xl p-4 space-y-2">
                  <div className="flex items-center justify-between">
                    <h4 className="text-xs font-semibold text-[#038387] flex items-center gap-1.5">
                      <PhoneCall className="w-3.5 h-3.5" />
                      {t('patient-registration.EmergencyContact')}
                    </h4>
                    <button
                      type="button"
                      onClick={() => { setDirection(-1); setCurrentStep(3) }}
                      className="text-xs text-[#038387] hover:underline flex items-center gap-1"
                    >
                      <Pencil className="w-3 h-3" />
                      {t('patient-registration.Edit')}
                    </button>
                  </div>
                  <div className="grid grid-cols-2 gap-x-4 gap-y-1.5 text-xs">
                    <span className="text-muted-foreground">{t('patient-registration.Name')}</span>
                    <span className="font-medium text-end">{formData.emergencyName || '—'}</span>
                    <span className="text-muted-foreground">{t('patient-registration.Relationship')}</span>
                    <span className="font-medium text-end">
                      {relationshipLabel(formData.emergencyRelationship) || '—'}
                    </span>
                    <span className="text-muted-foreground">{t('patient-registration.Phone')}</span>
                    <span className="font-medium text-end">{formData.emergencyPhone || '—'}</span>
                  </div>
                </div>

                {/* Terms & Conditions */}
                <div className="bg-muted/30 rounded-xl p-4">
                  <div className="flex items-start gap-3">
                    <Checkbox
                      id="terms"
                      checked={termsAccepted}
                      onCheckedChange={(checked) => setTermsAccepted(checked === true)}
                      className="mt-0.5 data-[state=checked]:bg-[#038387] data-[state=checked]:border-[#038387]"
                    />
                    <Label
                      htmlFor="terms"
                      className="text-xs text-muted-foreground leading-relaxed cursor-pointer"
                    >
                      {t('patient-registration.IAgreeToTheTermsAndC')}
                    </Label>
                  </div>
                </div>
              </motion.div>
            )}
          </AnimatePresence>
        </div>

        {/* ========== Footer Navigation ========== */}
        <div className="shrink-0 border-t px-6 py-4 bg-background">
          <div className="flex items-center justify-between">
            <Button
              variant="outline"
              size="sm"
              onClick={handleClose}
              className="text-xs"
            >
              {t('patient-registration.Cancel')}
            </Button>

            <div className="flex items-center gap-2">
              {currentStep > 1 && (
                <Button
                  variant="outline"
                  size="sm"
                  onClick={goPrev}
                  className="text-xs gap-1"
                >
                  {isAr ? (
                    <ChevronRight className="w-3.5 h-3.5" />
                  ) : (
                    <ChevronLeft className="w-3.5 h-3.5" />
                  )}
                  {t('patient-registration.Previous')}
                </Button>
              )}

              {currentStep < TOTAL_STEPS ? (
                <Button
                  size="sm"
                  onClick={goNext}
                  className="text-xs gap-1 bg-[#038387] hover:bg-[#038387]/90 text-white"
                >
                  {t('patient-registration.Next')}
                  {isAr ? (
                    <ChevronLeft className="w-3.5 h-3.5" />
                  ) : (
                    <ChevronRight className="w-3.5 h-3.5" />
                  )}
                </Button>
              ) : (
                <Button
                  size="sm"
                  onClick={handleSubmit}
                  disabled={isSubmitting || !termsAccepted}
                  className="text-xs gap-1.5 bg-[#038387] hover:bg-[#038387]/90 text-white disabled:opacity-50"
                >
                  {isSubmitting ? (
                    <Loader2 className="w-3.5 h-3.5 animate-spin" />
                  ) : (
                    <UserPlus className="w-3.5 h-3.5" />
                  )}
                  {isSubmitting
                    ? t('patient-registration.Registering')
                    : t('patient-registration.RegisterPatient')}
                </Button>
              )}
            </div>
          </div>
        </div>
      </DialogContent>
    </Dialog>
  )
}
