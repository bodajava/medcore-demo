'use client'

import { useEffect, useState } from 'react'
import { toast } from 'sonner'
import { useAppStore } from '@/store/app-store'
import { Card, CardContent } from '@/components/ui/card'
import { Badge } from '@/components/ui/badge'
import { Button } from '@/components/ui/button'
import { Tabs, TabsContent, TabsList, TabsTrigger } from '@/components/ui/tabs'
import { Avatar, AvatarFallback } from '@/components/ui/avatar'
import { ScrollArea } from '@/components/ui/scroll-area'
import { Separator } from '@/components/ui/separator'
import { Textarea } from '@/components/ui/textarea'
import {
  Video, VideoOff, Mic, MicOff, Monitor, PhoneOff, Send,
  MessageSquare, FileText, Heart, Users, Clock, WifiOff, Signal, Loader2,
} from 'lucide-react'
import { motion } from 'framer-motion'
import {
  useWaitingRoom, useStartConsultation, useEndConsultation,
  useConsultationMessages, useSendConsultationMessage,
  useConsultationSignals, useSendConsultationSignal,
  useConsultationNotes, useSaveConsultationNotes,
} from '@/hooks/use-telemedicine-api'
import { useConsultationCall } from '@/hooks/use-consultation-call'
import { Label } from '@/components/ui/label'
import { IS_DEMO_MODE } from '@/lib/demo-mode'
import type { ConsultationNotes, WaitingRoomEntry } from '@/lib/contracts/telemedicine'

const quickMessages = [
  { label: 'Send prescription', labelAr: 'إرسال وصفة' },
  { label: 'Share lab results', labelAr: 'مشاركة نتائج المختبر' },
  { label: 'Schedule follow-up', labelAr: 'تحديد موعد متابعة' },
  { label: 'Upload document', labelAr: 'رفع مستند' },
]

const connectionLabels: Record<RTCPeerConnectionState, { en: string; ar: string }> = {
  new: { en: 'Connecting', ar: 'جاري الاتصال' },
  connecting: { en: 'Connecting', ar: 'جاري الاتصال' },
  connected: { en: 'Connected', ar: 'متصل' },
  disconnected: { en: 'Disconnected', ar: 'انقطع الاتصال' },
  failed: { en: 'Connection failed', ar: 'فشل الاتصال' },
  closed: { en: 'Call ended', ar: 'انتهت المكالمة' },
}

function calculateAge(dateOfBirth: string | null | undefined): number | null {
  if (!dateOfBirth) return null
  const dob = new Date(dateOfBirth)
  if (Number.isNaN(dob.getTime())) return null
  return Math.floor((Date.now() - dob.getTime()) / (365.25 * 24 * 60 * 60 * 1000))
}

function formatDuration(seconds: number): string {
  const mins = Math.floor(seconds / 60)
  const secs = seconds % 60
  return `${String(mins).padStart(2, '0')}:${String(secs).padStart(2, '0')}`
}

function initials(name: string): string {
  return name.split(' ').map((part) => part[0]).filter(Boolean).slice(0, 2).join('').toUpperCase()
}

export function TelemedicinePage() {
  const { language, currentUser } = useAppStore()
  const isAr = language === 'ar'

  const [activeEntry, setActiveEntry] = useState<WaitingRoomEntry | null>(null)
  const [activeConsultationUuid, setActiveConsultationUuid] = useState<string | null>(null)
  const [chatInput, setChatInput] = useState('')
  const [callDuration, setCallDuration] = useState(0)
  const [notesDraft, setNotesDraft] = useState<Partial<ConsultationNotes>>({})

  const waitingRoomQuery = useWaitingRoom()
  const startConsultation = useStartConsultation()
  const endConsultation = useEndConsultation()

  const isCallActive = activeConsultationUuid !== null

  const messagesQuery = useConsultationMessages(activeConsultationUuid, isCallActive)
  const sendMessage = useSendConsultationMessage(activeConsultationUuid)
  const signalsQuery = useConsultationSignals(activeConsultationUuid, isCallActive)
  const sendSignal = useSendConsultationSignal(activeConsultationUuid)
  const notesQuery = useConsultationNotes(activeConsultationUuid, isCallActive)
  const saveNotes = useSaveConsultationNotes(activeConsultationUuid)

  const {
    localVideoRef, remoteVideoRef, connectionState, isMuted, isCameraOff, isScreenSharing,
    mediaError, toggleMute, toggleCamera, toggleScreenShare, hangUp,
  } = useConsultationCall({
    role: 'doctor',
    active: isCallActive,
    signals: signalsQuery.data ?? [],
    sendSignal: (input) => sendSignal.mutateAsync(input),
  })

  useEffect(() => {
    if (mediaError) {
      toast.error(isAr ? 'تعذر الوصول إلى الكاميرا أو الميكروفون' : 'Camera or microphone access was denied')
    }
  }, [mediaError, isAr])

  useEffect(() => {
    if (!isCallActive) return
    const interval = setInterval(() => setCallDuration((prev) => prev + 1), 1000)
    return () => clearInterval(interval)
  }, [isCallActive])

  const joinConsultation = async (entry: WaitingRoomEntry) => {
    if (entry.consultation?.status === 'ended') {
      setActiveEntry(entry)
      setCallDuration(0)
      setNotesDraft({})
      setActiveConsultationUuid(entry.consultation.uuid)
      return
    }
    try {
      const consultation = await startConsultation.mutateAsync(entry.appointment_uuid)
      setActiveEntry(entry)
      setCallDuration(0)
      setNotesDraft({})
      setActiveConsultationUuid(consultation.uuid)
    } catch {
      toast.error(isAr ? 'تعذر بدء الاستشارة' : 'Could not start the consultation')
    }
  }

  const endCall = async () => {
    hangUp()
    const uuid = activeConsultationUuid
    setActiveConsultationUuid(null)
    setActiveEntry(null)
    setCallDuration(0)
    setNotesDraft({})
    if (uuid) {
      try {
        await endConsultation.mutateAsync(uuid)
      } catch {
        // consultation may already be ended server-side; nothing more to do
      }
    }
    void waitingRoomQuery.refetch()
  }

  const sendChatMessage = (text: string = chatInput) => {
    const body = text.trim()
    if (!body || !activeConsultationUuid) return
    sendMessage.mutate(body)
    setChatInput('')
  }

  const serverNotes = notesQuery.data
  const encounterSigned = serverNotes?.encounter_status === 'signed' || serverNotes?.encounter_status === 'amended'
  const noteValue = (key: keyof ConsultationNotes): string => notesDraft[key] ?? serverNotes?.[key] ?? ''
  const setNoteValue = (key: keyof ConsultationNotes, value: string) => setNotesDraft((prev) => ({ ...prev, [key]: value }))

  const persistNotes = async () => {
    if (!activeConsultationUuid || encounterSigned || saveNotes.isPending) return
    try {
      await saveNotes.mutateAsync(notesDraft)
      toast.success(isAr ? 'تم حفظ الملاحظة في سجل EMR' : 'Note saved to the EMR record')
    } catch (err) {
      const msg = err instanceof Error ? err.message : ''
      if (msg.includes('409') || /immutable/i.test(msg)) {
        toast.error(isAr ? 'سجل EMR موقّع ولا يمكن تعديله بعد الآن' : 'The EMR record is signed and can no longer be edited')
      } else {
        toast.error(isAr ? 'تعذر حفظ الملاحظة' : 'Could not save the note')
      }
    }
  }

  const entries = waitingRoomQuery.data ?? []
  const statCards = [
    { label: isAr ? 'قائمة الانتظار' : 'Waiting Room', value: entries.filter((e) => e.consultation === null || e.consultation.status === 'waiting').length, icon: Users, color: 'text-amber-500', bg: 'bg-amber-500/10' },
    { label: isAr ? 'جلسات نشطة' : 'Active Sessions', value: entries.filter((e) => e.consultation?.status === 'active').length, icon: Video, color: 'text-emerald-500', bg: 'bg-emerald-500/10' },
    { label: isAr ? 'إجمالي اليوم' : 'Scheduled Today', value: entries.length, icon: Clock, color: 'text-[#038387]', bg: 'bg-[#038387]/10' },
  ]

  const patientName = activeEntry ? (isAr && activeEntry.patient.name_ar ? activeEntry.patient.name_ar : activeEntry.patient.name) : ''
  const patientAge = activeEntry ? calculateAge(activeEntry.patient.date_of_birth) : null
  const connectionLabel = isAr ? connectionLabels[connectionState].ar : connectionLabels[connectionState].en

  return (
    <div className="space-y-6">
      {/* Page Header */}
      <div>
        <h1 className="text-2xl font-bold tracking-tight">{isAr ? 'الطب عن بعد' : 'Telemedicine'}</h1>
        <p className="text-sm text-muted-foreground">{isAr ? 'استشارات فيديو ورعاية عن بعد' : 'Video consultation & remote care'}</p>
      </div>

      {/* Stats Row */}
      <div className="grid grid-cols-2 lg:grid-cols-3 gap-4">
        {statCards.map((stat, i) => {
          const Icon = stat.icon
          return (
            <motion.div key={stat.label} initial={{ opacity: 0, y: 12 }} animate={{ opacity: 1, y: 0 }} transition={{ delay: i * 0.05 }}>
              <Card className="medical-card">
                <CardContent className="p-4">
                  <div className="flex items-center gap-3">
                    <div className={`w-10 h-10 rounded-xl ${stat.bg} flex items-center justify-center`}>
                      <Icon className={`w-5 h-5 ${stat.color}`} />
                    </div>
                    <div>
                      <p className="text-3xl font-extrabold">{stat.value}</p>
                      <p className="text-xs text-muted-foreground">{stat.label}</p>
                    </div>
                  </div>
                </CardContent>
              </Card>
            </motion.div>
          )
        })}
      </div>

      {/* Main Content: Video + Panel */}
      <div className="grid grid-cols-1 xl:grid-cols-3 gap-6">
        {/* Video Area */}
        <div className="xl:col-span-2">
          <Card className="overflow-hidden">
            <CardContent className="p-0">
              <div className="relative bg-gray-900 rounded-t-xl aspect-video flex items-center justify-center">
                {!isCallActive ? (
                  <div className="text-center space-y-4">
                    <div className="w-20 h-20 rounded-full bg-[#038387]/20 flex items-center justify-center mx-auto pulse-ring">
                      <Video className="w-10 h-10 text-[#038387]" />
                    </div>
                    <div>
                      <p className="text-white/80 text-lg font-medium">{isAr ? 'جاهز لبدء الاستشارة' : 'Ready to Start'}</p>
                      <p className="text-white/40 text-sm mt-1">{isAr ? 'اختر مريضاً من قائمة الانتظار' : 'Select a patient from the waiting room'}</p>
                    </div>
                  </div>
                ) : (
                  <>
                    {IS_DEMO_MODE ? (
                      <div className="absolute inset-0 flex flex-col items-center justify-center bg-gradient-to-br from-slate-900 via-slate-900 to-[#022729] px-6 text-center">
                        <div className="w-16 h-16 rounded-2xl bg-[#038387]/20 border border-[#038387]/40 flex items-center justify-center mb-3">
                          <VideoOff className="w-8 h-8 text-[#14b8a6]" />
                        </div>
                        <p className="text-white text-base font-semibold">
                          {activeEntry?.consultation?.status === 'ended'
                            ? (isAr ? 'استشارة فيديو مكتملة — ملخص الزيارة' : 'Completed Video Visit — Visit Summary')
                            : (isAr ? 'الوضع التجريبي: مكالمة الفيديو المباشرة معطّلة' : 'Demo mode: live video call disabled')}
                        </p>
                        <p className="text-white/60 text-xs mt-1.5 max-w-md">
                          {isAr
                            ? 'تم تعطيل بث الكاميرا والميكروفون (WebRTC) في العرض العام. يمكنك تجربة الدردشة والملاحظات السريرية (SOAP) بشكل تفاعلي.'
                            : 'Live WebRTC camera & microphone streaming is disabled in the public demo. Clinical chat and EMR SOAP notes remain interactive.'}
                        </p>
                      </div>
                    ) : (
                      <>
                        <video ref={remoteVideoRef} autoPlay playsInline className="absolute inset-0 h-full w-full object-cover bg-gray-900" />
                        {connectionState !== 'connected' && (
                          <div className="absolute inset-0 flex items-center justify-center bg-gray-900/70">
                            <div className="flex flex-col items-center gap-2 text-white/70">
                              <Loader2 className="w-8 h-8 animate-spin" />
                              <span className="text-sm">{connectionLabel}</span>
                            </div>
                          </div>
                        )}
                      </>
                    )}

                    <div className="absolute top-4 left-4 bg-black/60 backdrop-blur-md rounded-xl px-4 py-3">
                      <div className="flex items-center gap-3">
                        <Avatar className="h-10 w-10 border-2 border-[#038387]/50">
                          <AvatarFallback className="bg-[#038387] text-white text-sm font-bold">{initials(patientName)}</AvatarFallback>
                        </Avatar>
                        <div>
                          <p className="text-white text-sm font-medium">{patientName}</p>
                          <div className="flex items-center gap-2 text-xs text-white/60">
                            {patientAge !== null && (
                              <span>{patientAge} {isAr ? 'سنة' : 'yrs'}{activeEntry?.patient.blood_type ? `, ${activeEntry.patient.blood_type}` : ''}</span>
                            )}
                          </div>
                        </div>
                      </div>
                    </div>

                    <div className="absolute top-4 right-4 bg-black/60 backdrop-blur-md rounded-lg px-3 py-2">
                      <div className="flex items-center gap-2">
                        <div className="w-2 h-2 rounded-full bg-emerald-500 animate-pulse" />
                        <span className="text-white/80 text-sm font-mono">{formatDuration(callDuration)}</span>
                      </div>
                    </div>

                    <div className="absolute bottom-20 left-4 bg-black/60 backdrop-blur-md rounded-lg px-2.5 py-1.5 flex items-center gap-1.5">
                      <Signal className="w-3.5 h-3.5 text-emerald-400" />
                      <span className="text-white/70 text-[10px] font-medium">{connectionLabel}</span>
                    </div>

                    <div className="absolute bottom-0 left-0 right-0 bg-gradient-to-t from-black/80 to-transparent p-6">
                      <div className="flex items-center justify-center gap-3">
                        <Button
                          variant="ghost"
                          size="icon"
                          className="h-12 w-12 rounded-full bg-white/10 hover:bg-white/20 text-white backdrop-blur-sm"
                          onClick={toggleMute}
                          aria-label={isMuted ? (isAr ? 'تشغيل الميكروفون' : 'Unmute microphone') : (isAr ? 'كتم الميكروفون' : 'Mute microphone')}
                        >
                          {isMuted ? <MicOff className="w-5 h-5" /> : <Mic className="w-5 h-5" />}
                        </Button>
                        <Button
                          variant="ghost"
                          size="icon"
                          className="h-12 w-12 rounded-full bg-white/10 hover:bg-white/20 text-white backdrop-blur-sm"
                          onClick={toggleCamera}
                          aria-label={isCameraOff ? (isAr ? 'تشغيل الكاميرا' : 'Turn camera on') : (isAr ? 'إيقاف الكاميرا' : 'Turn camera off')}
                        >
                          {isCameraOff ? <VideoOff className="w-5 h-5" /> : <Video className="w-5 h-5" />}
                        </Button>
                        <Button
                          variant="ghost"
                          size="icon"
                          className="h-12 w-12 rounded-full bg-white/10 hover:bg-white/20 text-white backdrop-blur-sm"
                          onClick={() => void toggleScreenShare()}
                          aria-label={isScreenSharing ? (isAr ? 'إيقاف مشاركة الشاشة' : 'Stop sharing screen') : (isAr ? 'مشاركة الشاشة' : 'Share screen')}
                        >
                          {isScreenSharing ? <WifiOff className="w-5 h-5" /> : <Monitor className="w-5 h-5" />}
                        </Button>
                        <Button
                          variant="ghost"
                          size="icon"
                          className="h-12 w-12 rounded-full bg-red-600 hover:bg-red-700 text-white shadow-lg shadow-red-600/30"
                          onClick={() => void endCall()}
                          aria-label={isAr ? 'إنهاء المكالمة' : 'End call'}
                        >
                          <PhoneOff className="w-5 h-5" />
                        </Button>
                      </div>
                    </div>

                    {!IS_DEMO_MODE && (
                      <div className="absolute bottom-20 right-4 w-36 h-24 rounded-xl bg-gray-800 border-2 border-white/20 overflow-hidden">
                        <video ref={localVideoRef} autoPlay muted playsInline className="h-full w-full object-cover" />
                        {isCameraOff && !isScreenSharing && <div className="absolute inset-0 bg-gray-900 flex items-center justify-center"><VideoOff className="h-5 w-5 text-white/60" /></div>}
                        <span className="absolute bottom-1 start-1 rounded bg-black/60 px-1.5 py-0.5 text-[9px] text-white">{isScreenSharing ? (isAr ? 'شاشتك' : 'Your screen') : (isAr ? 'كاميرتك' : 'Your camera')}</span>
                      </div>
                    )}
                  </>
                )}
              </div>

              <div className="p-4 border-t border-border/50">
                <div className="flex flex-wrap items-center gap-4 text-sm">
                  <div className="flex items-center gap-2">
                    <span className="text-muted-foreground">{isAr ? 'المريض:' : 'Patient:'}</span>
                    <span className="font-medium">{activeEntry ? patientName : '—'}</span>
                  </div>
                  <Separator orientation="vertical" className="h-4" />
                  <div className="flex items-center gap-2">
                    <span className="text-muted-foreground">{isAr ? 'الشكوى:' : 'Chief Complaint:'}</span>
                    <span className="font-medium">{activeEntry?.reason ?? '—'}</span>
                  </div>
                </div>
              </div>
            </CardContent>
          </Card>
        </div>

        {/* Right Panel */}
        <div className="xl:col-span-1">
          <Card className="medical-card h-full">
            <Tabs defaultValue="chat" className="h-full flex flex-col">
              <TabsList className="w-full rounded-none border-b bg-transparent h-11 p-0">
                <TabsTrigger value="chat" className="flex-1 rounded-none gap-1.5 data-[state=active]:border-b-2 data-[state=active]:border-[#038387] data-[state=active]:shadow-none">
                  <MessageSquare className="w-3.5 h-3.5" />
                  <span className="text-xs">{isAr ? 'الدردشة' : 'Chat'}</span>
                </TabsTrigger>
                <TabsTrigger value="notes" className="flex-1 rounded-none gap-1.5 data-[state=active]:border-b-2 data-[state=active]:border-[#038387] data-[state=active]:shadow-none">
                  <FileText className="w-3.5 h-3.5" />
                  <span className="text-xs">{isAr ? 'ملاحظات' : 'Notes'}</span>
                </TabsTrigger>
                <TabsTrigger value="vitals" className="flex-1 rounded-none gap-1.5 data-[state=active]:border-b-2 data-[state=active]:border-[#038387] data-[state=active]:shadow-none">
                  <Heart className="w-3.5 h-3.5" />
                  <span className="text-xs">{isAr ? 'الحيويات' : 'Vitals'}</span>
                </TabsTrigger>
              </TabsList>

              {/* Chat Tab */}
              <TabsContent value="chat" className="flex-1 flex flex-col m-0 p-0 min-h-[400px]">
                {!isCallActive ? (
                  <div className="flex-1 flex items-center justify-center p-6 text-center text-sm text-muted-foreground">
                    {isAr ? 'ابدأ استشارة لعرض المحادثة' : 'Start a consultation to see the chat'}
                  </div>
                ) : (
                  <>
                    <ScrollArea className="flex-1 p-4">
                      <div className="space-y-3">
                        {(messagesQuery.data ?? []).map((msg) => (
                          <div key={msg.id} className={`flex ${msg.sender_role === 'doctor' ? 'justify-end' : 'justify-start'} gap-2`}>
                            {msg.sender_role === 'patient' && (
                              <div className="w-6 h-6 rounded-full bg-muted flex items-center justify-center shrink-0 mt-1">
                                <span className="text-[9px] font-bold text-muted-foreground">{initials(patientName || (isAr ? 'مريض' : 'P'))}</span>
                              </div>
                            )}
                            <div className={`max-w-[80%] rounded-2xl px-3 py-2 text-sm ${
                              msg.sender_role === 'doctor'
                                ? 'bg-[#038387] text-white rounded-br-md'
                                : 'bg-muted text-foreground rounded-bl-md'
                            }`}>
                              <p>{msg.body}</p>
                              <p className={`text-[10px] mt-1 ${msg.sender_role === 'doctor' ? 'text-white/60' : 'text-muted-foreground'}`}>
                                {msg.created_at ? new Date(msg.created_at).toLocaleTimeString(isAr ? 'ar-EG' : 'en-US', { hour: '2-digit', minute: '2-digit' }) : ''}
                              </p>
                            </div>
                            {msg.sender_role === 'doctor' && (
                              <div className="w-6 h-6 rounded-full bg-[#038387] flex items-center justify-center shrink-0 mt-1">
                                <span className="text-[9px] font-bold text-white">{initials(currentUser?.name ?? (isAr ? 'طبيب' : 'Dr'))}</span>
                              </div>
                            )}
                          </div>
                        ))}
                        {(messagesQuery.data ?? []).length === 0 && (
                          <p className="text-center text-xs text-muted-foreground py-6">{isAr ? 'لا توجد رسائل بعد' : 'No messages yet'}</p>
                        )}
                      </div>
                    </ScrollArea>

                    {/* Quick Messages */}
                    <div className="px-3 py-2 border-t border-border/50">
                      <div className="flex flex-wrap gap-1.5 mb-2">
                        {quickMessages.map((msg) => (
                          <Badge key={msg.label} variant="outline" role="button" tabIndex={0} onClick={() => sendChatMessage(isAr ? msg.labelAr : msg.label)} onKeyDown={(event) => { if (event.key === 'Enter' || event.key === ' ') sendChatMessage(isAr ? msg.labelAr : msg.label) }} className="text-[10px] cursor-pointer hover:bg-[#038387] hover:text-white hover:border-[#038387] transition-all duration-200 py-1.5 px-3 rounded-full">
                            {isAr ? msg.labelAr : msg.label}
                          </Badge>
                        ))}
                      </div>
                      <div className="flex items-center gap-2">
                        <input
                          value={chatInput}
                          onChange={(e) => setChatInput(e.target.value)}
                          onKeyDown={(event) => { if (event.key === 'Enter') sendChatMessage() }}
                          placeholder={isAr ? 'اكتب رسالة...' : 'Type a message...'}
                          className="flex-1 h-9 px-3 rounded-lg bg-muted/50 border border-border/50 text-sm focus:outline-none focus:ring-1 focus:ring-[#038387]/30 input-glow"
                        />
                        <Button size="icon" className="h-9 w-9 btn-brand text-white shrink-0" onClick={() => sendChatMessage()} disabled={!chatInput.trim()}>
                          <Send className="w-4 h-4" />
                        </Button>
                      </div>
                    </div>
                  </>
                )}
              </TabsContent>

              {/* Notes Tab */}
              <TabsContent value="notes" className="flex-1 flex flex-col m-0 p-0 min-h-[400px]">
                {!isCallActive ? (
                  <div className="flex-1 flex items-center justify-center p-6 text-center text-sm text-muted-foreground">
                    {isAr ? 'ابدأ استشارة لتحرير الملاحظات السريرية' : 'Start a consultation to write clinical notes'}
                  </div>
                ) : notesQuery.isLoading ? (
                  <div className="flex-1 flex items-center justify-center gap-2 p-6 text-sm text-muted-foreground">
                    <Loader2 className="w-4 h-4 animate-spin" />
                    {isAr ? 'جاري تحميل الملاحظات...' : 'Loading notes...'}
                  </div>
                ) : notesQuery.isError ? (
                  <div className="flex-1 flex items-center justify-center p-6 text-center text-sm text-destructive">
                    {isAr ? 'تعذر تحميل الملاحظات' : 'Could not load the notes'}
                  </div>
                ) : (
                  <>
                    <ScrollArea className="flex-1">
                      <div className="p-4 space-y-4">
                        {encounterSigned && (
                          <Badge variant="secondary" className="text-xs">
                            {isAr ? 'سجل EMR موقّع — للقراءة فقط' : 'Signed EMR record — read only'}
                          </Badge>
                        )}
                        <div className="space-y-1.5">
                          <Label className="text-xs font-medium text-muted-foreground">{isAr ? 'الشكوى الرئيسية (S)' : 'Chief Complaint (S)'}</Label>
                          <Textarea
                            value={noteValue('chief_complaint')}
                            onChange={(e) => setNoteValue('chief_complaint', e.target.value)}
                            disabled={encounterSigned}
                            placeholder={isAr ? 'الشكوى الرئيسية للمريض...' : 'The patient’s main complaint...'}
                            className="min-h-[56px] resize-none text-sm input-glow"
                          />
                        </div>
                        <div className="space-y-1.5">
                          <Label className="text-xs font-medium text-muted-foreground">{isAr ? 'سيرة المرض الحالية (S)' : 'History of Present Illness (S)'}</Label>
                          <Textarea
                            value={noteValue('history_of_present_illness')}
                            onChange={(e) => setNoteValue('history_of_present_illness', e.target.value)}
                            disabled={encounterSigned}
                            placeholder={isAr ? 'تسلسل الأعراض وتطورها...' : 'Onset, progression and associated symptoms...'}
                            className="min-h-[72px] resize-none text-sm input-glow"
                          />
                        </div>
                        <div className="space-y-1.5">
                          <Label className="text-xs font-medium text-muted-foreground">{isAr ? 'الفحص السريري (O)' : 'Examination (O)'}</Label>
                          <Textarea
                            value={noteValue('examination_summary')}
                            onChange={(e) => setNoteValue('examination_summary', e.target.value)}
                            disabled={encounterSigned}
                            placeholder={isAr ? 'نتائج الفحص والمعاينة...' : 'Physical and general examination findings...'}
                            className="min-h-[72px] resize-none text-sm input-glow"
                          />
                        </div>
                        <div className="space-y-1.5">
                          <Label className="text-xs font-medium text-muted-foreground">{isAr ? 'التقييم والتشخيص (A)' : 'Assessment (A)'}</Label>
                          <Textarea
                            value={noteValue('assessment')}
                            onChange={(e) => setNoteValue('assessment', e.target.value)}
                            disabled={encounterSigned}
                            placeholder={isAr ? 'التشخيص والتقييم السريري...' : 'Diagnosis and clinical assessment...'}
                            className="min-h-[72px] resize-none text-sm input-glow"
                          />
                        </div>
                        <div className="space-y-1.5">
                          <Label className="text-xs font-medium text-muted-foreground">{isAr ? 'الخطة العلاجية (P)' : 'Plan (P)'}</Label>
                          <Textarea
                            value={noteValue('plan')}
                            onChange={(e) => setNoteValue('plan', e.target.value)}
                            disabled={encounterSigned}
                            placeholder={isAr ? 'العلاج والمتابعة والإحالات...' : 'Treatment, follow-up and referrals...'}
                            className="min-h-[72px] resize-none text-sm input-glow"
                          />
                        </div>
                      </div>
                    </ScrollArea>
                    <div className="p-3 border-t border-border/50">
                      <Button
                        size="sm"
                        className="btn-brand text-white w-full"
                        onClick={() => void persistNotes()}
                        disabled={encounterSigned || saveNotes.isPending}
                      >
                        {saveNotes.isPending ? <Loader2 className="w-3.5 h-3.5 animate-spin" /> : <FileText className="w-3.5 h-3.5" />}
                        {isAr ? 'حفظ الملاحظة' : 'Save Note'}
                      </Button>
                      {serverNotes?.encounter_number && (
                        <p className="mt-2 text-[11px] text-muted-foreground text-center">
                          {isAr ? `تُحفظ الملاحظة على سجل EMR ${serverNotes.encounter_number}` : `Saved to EMR encounter ${serverNotes.encounter_number}`}
                        </p>
                      )}
                    </div>
                  </>
                )}
              </TabsContent>

              {/* Vitals Tab */}
              <TabsContent value="vitals" className="flex-1 m-0 p-0">
                <div className="p-6 flex flex-col items-center justify-center text-center gap-2 h-full">
                  <Heart className="w-8 h-8 text-muted-foreground/40" />
                  <p className="text-sm text-muted-foreground">
                    {isAr ? 'لا يوجد جهاز حيوية متصل بهذه الاستشارة' : 'No live vitals device is connected for this consultation'}
                  </p>
                </div>
              </TabsContent>
            </Tabs>
          </Card>
        </div>
      </div>

      {/* Waiting Room */}
      <div>
        <div className="flex items-center justify-between mb-4">
          <h2 className="text-lg font-semibold">{isAr ? 'قائمة الانتظار' : 'Waiting Room'}</h2>
          <Badge variant="secondary" className="text-xs">{entries.length} {isAr ? 'اليوم' : 'today'}</Badge>
        </div>
        {waitingRoomQuery.isLoading ? (
          <p className="text-sm text-muted-foreground py-8 text-center">{isAr ? 'جاري التحميل...' : 'Loading...'}</p>
        ) : waitingRoomQuery.isError ? (
          <p className="text-sm text-destructive py-8 text-center">{isAr ? 'تعذر تحميل قائمة الانتظار' : 'Could not load the waiting room'}</p>
        ) : entries.length === 0 ? (
          <p className="text-sm text-muted-foreground py-8 text-center">{isAr ? 'لا توجد استشارات طب عن بعد اليوم' : 'No telemedicine consultations today'}</p>
        ) : (
          <div className="grid grid-cols-1 md:grid-cols-3 gap-4">
            {entries.map((entry, i) => {
              const name = isAr && entry.patient.name_ar ? entry.patient.name_ar : entry.patient.name
              const age = calculateAge(entry.patient.date_of_birth)
              const status = entry.consultation?.status ?? 'waiting'
              return (
                <motion.div
                  key={entry.appointment_uuid}
                  initial={{ opacity: 0, y: 12 }}
                  animate={{ opacity: 1, y: 0 }}
                  transition={{ delay: i * 0.08 }}
                >
                  <Card className="medical-card">
                    <CardContent className="p-4">
                      <div className="flex items-start justify-between mb-3">
                        <div className="flex items-center gap-3">
                          <Avatar className="h-10 w-10">
                            <AvatarFallback className="bg-[#038387]/10 text-[#038387] text-sm font-bold">{initials(name)}</AvatarFallback>
                          </Avatar>
                          <div>
                            <p className="text-sm font-medium">{name}</p>
                            <p className="text-xs text-muted-foreground">
                              {age !== null ? `${age} ${isAr ? 'سنة' : 'yrs'}` : ''}{entry.patient.blood_type ? `, ${entry.patient.blood_type}` : ''}
                            </p>
                          </div>
                        </div>
                        <Badge variant={status === 'active' ? 'default' : 'secondary'} className={`text-[10px] ${status === 'active' ? 'bg-emerald-500 text-white hover:bg-emerald-600' : status === 'waiting' ? 'bg-amber-500 text-white hover:bg-amber-600' : ''}`}>
                          {status === 'active' ? (isAr ? 'نشطة' : 'Active') : status === 'ended' ? (isAr ? 'منتهية' : 'Ended') : (isAr ? 'في الانتظار' : 'Waiting')}
                        </Badge>
                      </div>
                      <p className="text-xs text-muted-foreground mb-3">{entry.reason ?? (isAr ? 'لا يوجد سبب محدد' : 'No reason specified')}</p>
                      <div className="flex items-center justify-between">
                        <div className="flex items-center gap-1.5 text-xs text-muted-foreground">
                          <Clock className="w-3 h-3" />
                          {entry.start_at}
                        </div>
                        <Button
                          size="sm"
                          variant={status === 'ended' ? 'outline' : 'default'}
                          className={status === 'ended' ? 'h-7 text-xs' : 'h-7 text-xs btn-brand text-white'}
                          disabled={startConsultation.isPending}
                          onClick={() => void joinConsultation(entry)}
                        >
                          <Video className="w-3 h-3 mr-1" />
                          {status === 'active'
                            ? (isAr ? 'متابعة' : 'Resume')
                            : status === 'ended'
                              ? (isAr ? 'عرض الملخص' : 'View Summary')
                              : (isAr ? 'انضمام' : 'Join')}
                        </Button>
                      </div>
                    </CardContent>
                  </Card>
                </motion.div>
              )
            })}
          </div>
        )}
      </div>
    </div>
  )
}
