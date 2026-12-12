'use client'

import { useEffect, useState } from 'react'
import { toast } from 'sonner'
import { X, Mic, MicOff, Video, VideoOff, PhoneOff, Loader2, Send } from 'lucide-react'
import { Button } from '@/components/ui/button'
import { ScrollArea } from '@/components/ui/scroll-area'
import {
  usePatientConsultation,
  usePatientConsultationMessages,
  useSendPatientConsultationMessage,
  usePatientConsultationSignals,
  useSendPatientConsultationSignal,
} from '@/hooks/use-telemedicine-api'
import { useConsultationCall } from '@/hooks/use-consultation-call'
import { IS_DEMO_MODE } from '@/lib/demo-mode'

interface PatientTelemedicineCallProps {
  appointmentUuid: string
  isAr: boolean
  onClose: () => void
}

const connectionLabels: Record<RTCPeerConnectionState, { en: string; ar: string }> = {
  new: { en: 'Connecting', ar: 'جاري الاتصال' },
  connecting: { en: 'Connecting', ar: 'جاري الاتصال' },
  connected: { en: 'Connected', ar: 'متصل' },
  disconnected: { en: 'Disconnected', ar: 'انقطع الاتصال' },
  failed: { en: 'Connection failed', ar: 'فشل الاتصال' },
  closed: { en: 'Call ended', ar: 'انتهت المكالمة' },
}

export function PatientTelemedicineCall({ appointmentUuid, isAr, onClose }: PatientTelemedicineCallProps) {
  const [chatInput, setChatInput] = useState('')
  const consultationQuery = usePatientConsultation(appointmentUuid, true)
  const consultation = consultationQuery.data ?? null
  const isActive = consultation?.status === 'active'

  const messagesQuery = usePatientConsultationMessages(consultation?.uuid ?? null, isActive)
  const sendMessage = useSendPatientConsultationMessage(consultation?.uuid ?? null)
  const signalsQuery = usePatientConsultationSignals(consultation?.uuid ?? null, isActive)
  const sendSignal = useSendPatientConsultationSignal(consultation?.uuid ?? null)

  const {
    localVideoRef, remoteVideoRef, connectionState, isMuted, isCameraOff,
    mediaError, toggleMute, toggleCamera, hangUp,
  } = useConsultationCall({
    role: 'patient',
    active: isActive,
    signals: signalsQuery.data ?? [],
    sendSignal: (input) => sendSignal.mutateAsync(input),
  })

  useEffect(() => {
    if (mediaError) {
      toast.error(isAr ? 'تعذر الوصول إلى الكاميرا أو الميكروفون' : 'Camera or microphone access was denied')
    }
  }, [mediaError, isAr])

  const sendChatMessage = () => {
    const body = chatInput.trim()
    if (!body) return
    sendMessage.mutate(body)
    setChatInput('')
  }

  const doctorName = consultation?.doctor ? (isAr && consultation.doctor.name_ar ? consultation.doctor.name_ar : consultation.doctor.name) : ''
  const connectionLabel = isAr ? connectionLabels[connectionState].ar : connectionLabels[connectionState].en

  const handleClose = () => {
    if (isActive) hangUp()
    onClose()
  }

  return (
    <div className="fixed inset-0 z-50 flex flex-col bg-gray-950" dir={isAr ? 'rtl' : 'ltr'}>
      <div className="flex items-center justify-between px-4 py-3 text-white/80">
        <p className="text-sm font-medium">{isAr ? 'استشارة فيديو' : 'Video Consultation'}{doctorName ? ` · ${doctorName}` : ''}</p>
        <Button variant="ghost" size="icon" className="text-white/70 hover:text-white" onClick={handleClose} aria-label={isAr ? 'إغلاق' : 'Close'}>
          <X className="size-5" />
        </Button>
      </div>

      <div className="relative flex-1 min-h-0">
        {!isActive ? (
          <div className="flex h-full flex-col items-center justify-center gap-3 text-center text-white/70 px-6">
            {consultation?.status !== 'ended' && <Loader2 className="size-8 animate-spin" />}
            <p className="text-sm">
              {consultation?.status === 'ended'
                ? (isAr ? 'انتهت هذه الاستشارة' : 'This consultation has ended')
                : consultationQuery.isError || consultation === null
                  ? (isAr ? 'في انتظار بدء الطبيب للاستشارة...' : 'Waiting for the doctor to start the consultation…')
                  : (isAr ? 'جاري الانضمام...' : 'Joining…')}
            </p>
          </div>
        ) : (
          <>
            {IS_DEMO_MODE ? (
              <div className="absolute inset-0 flex flex-col items-center justify-center bg-gradient-to-br from-slate-900 via-slate-950 to-[#022729] px-6 text-center">
                <div className="mb-3 flex size-16 items-center justify-center rounded-2xl border border-[#038387]/40 bg-[#038387]/20">
                  <VideoOff className="size-8 text-[#14b8a6]" />
                </div>
                <p className="text-base font-semibold text-white">
                  {isAr ? 'الوضع التجريبي: مكالمة الفيديو المباشرة معطّلة' : 'Demo mode: live video call disabled'}
                </p>
                <p className="mt-1.5 max-w-md text-xs text-white/60">
                  {isAr
                    ? 'تم تعطيل بث WebRTC في العرض العام. يمكنك إرسال رسائل للطبيب من الأسفل.'
                    : 'WebRTC camera & audio streaming is disabled in the public demo. You can still message the doctor below.'}
                </p>
              </div>
            ) : (
              <>
                <video ref={remoteVideoRef} autoPlay playsInline className="absolute inset-0 h-full w-full object-cover" />
                {connectionState !== 'connected' && (
                  <div className="absolute inset-0 flex items-center justify-center bg-gray-950/70">
                    <div className="flex flex-col items-center gap-2 text-white/70">
                      <Loader2 className="size-8 animate-spin" />
                      <span className="text-sm">{connectionLabel}</span>
                    </div>
                  </div>
                )}
              </>
            )}
            <div className="absolute bottom-4 end-4 h-28 w-20 overflow-hidden rounded-xl border-2 border-white/20 bg-gray-800 sm:h-32 sm:w-24">
              <video ref={localVideoRef} autoPlay muted playsInline className="h-full w-full object-cover" />
              {isCameraOff && <div className="absolute inset-0 flex items-center justify-center bg-gray-900"><VideoOff className="size-5 text-white/60" /></div>}
            </div>

            <div className="absolute inset-x-0 bottom-0 bg-gradient-to-t from-black/80 to-transparent p-6">
              <div className="flex items-center justify-center gap-3">
                <Button variant="ghost" size="icon" className="h-12 w-12 rounded-full bg-white/10 text-white hover:bg-white/20" onClick={toggleMute} aria-label={isAr ? 'كتم الميكروفون' : 'Mute microphone'}>
                  {isMuted ? <MicOff className="size-5" /> : <Mic className="size-5" />}
                </Button>
                <Button variant="ghost" size="icon" className="h-12 w-12 rounded-full bg-white/10 text-white hover:bg-white/20" onClick={toggleCamera} aria-label={isAr ? 'إيقاف الكاميرا' : 'Turn camera off'}>
                  {isCameraOff ? <VideoOff className="size-5" /> : <Video className="size-5" />}
                </Button>
                <Button variant="ghost" size="icon" className="h-12 w-12 rounded-full bg-red-600 text-white hover:bg-red-700" onClick={handleClose} aria-label={isAr ? 'إنهاء المكالمة' : 'End call'}>
                  <PhoneOff className="size-5" />
                </Button>
              </div>
            </div>
          </>
        )}
      </div>

      {isActive && (
        <div className="max-h-56 border-t border-white/10 bg-gray-900">
          <ScrollArea className="h-32 p-3">
            <div className="space-y-2">
              {(messagesQuery.data ?? []).map((msg) => (
                <div key={msg.id} className={`flex ${msg.sender_role === 'patient' ? 'justify-end' : 'justify-start'}`}>
                  <div className={`max-w-[80%] rounded-xl px-3 py-1.5 text-xs ${msg.sender_role === 'patient' ? 'bg-[#038387] text-white' : 'bg-white/10 text-white/90'}`}>
                    {msg.body}
                  </div>
                </div>
              ))}
              {(messagesQuery.data ?? []).length === 0 && (
                <p className="text-center text-xs text-white/40 py-3">{isAr ? 'لا توجد رسائل بعد' : 'No messages yet'}</p>
              )}
            </div>
          </ScrollArea>
          <div className="flex items-center gap-2 border-t border-white/10 p-2">
            <input
              value={chatInput}
              onChange={(e) => setChatInput(e.target.value)}
              onKeyDown={(event) => { if (event.key === 'Enter') sendChatMessage() }}
              placeholder={isAr ? 'اكتب رسالة للطبيب...' : 'Message the doctor…'}
              className="h-9 flex-1 rounded-lg border border-white/10 bg-white/5 px-3 text-sm text-white placeholder:text-white/40 focus:outline-none focus:ring-1 focus:ring-[#038387]/50"
            />
            <Button size="icon" className="h-9 w-9 shrink-0 btn-brand text-white" onClick={sendChatMessage} disabled={!chatInput.trim()}>
              <Send className="size-4" />
            </Button>
          </div>
        </div>
      )}
    </div>
  )
}
