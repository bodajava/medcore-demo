import { useCallback, useEffect, useRef, useState } from 'react'
import type { ConsultationSignal } from '@/lib/contracts/telemedicine'
import { IS_DEMO_MODE } from '@/lib/demo-mode'

const ICE_SERVERS: RTCIceServer[] = [
  { urls: ['stun:stun.l.google.com:19302', 'stun:stun1.l.google.com:19302'] },
]

interface UseConsultationCallOptions {
  role: 'doctor' | 'patient'
  active: boolean
  signals: ConsultationSignal[]
  sendSignal: (input: { type: ConsultationSignal['type']; payload: Record<string, unknown> }) => Promise<unknown>
}

export function useConsultationCall({ role, active, signals, sendSignal }: UseConsultationCallOptions) {
  const [connectionState, setConnectionState] = useState<RTCPeerConnectionState>('new')
  const [isMuted, setIsMuted] = useState(false)
  const [isCameraOff, setIsCameraOff] = useState(false)
  const [isScreenSharing, setIsScreenSharing] = useState(false)
  const [mediaError, setMediaError] = useState<string | null>(null)

  const localVideoRef = useRef<HTMLVideoElement>(null)
  const remoteVideoRef = useRef<HTMLVideoElement>(null)
  const pcRef = useRef<RTCPeerConnection | null>(null)
  const localStreamRef = useRef<MediaStream | null>(null)
  const screenStreamRef = useRef<MediaStream | null>(null)
  const processedSignalIds = useRef<Set<number>>(new Set())
  const pendingCandidates = useRef<RTCIceCandidateInit[]>([])
  const hasRemoteDescription = useRef(false)
  const hasCreatedOffer = useRef(false)

  const attachLocalPreview = useCallback((stream: MediaStream | null) => {
    if (localVideoRef.current) localVideoRef.current.srcObject = stream
  }, [])

  const teardown = useCallback(() => {
    pcRef.current?.close()
    pcRef.current = null
    localStreamRef.current?.getTracks().forEach((track) => track.stop())
    localStreamRef.current = null
    screenStreamRef.current?.getTracks().forEach((track) => track.stop())
    screenStreamRef.current = null
    setIsScreenSharing(false)
    attachLocalPreview(null)
    if (remoteVideoRef.current) remoteVideoRef.current.srcObject = null
    processedSignalIds.current.clear()
    pendingCandidates.current = []
    hasRemoteDescription.current = false
    hasCreatedOffer.current = false
    setConnectionState('new')
  }, [attachLocalPreview])

  const ensurePeerConnection = useCallback((): RTCPeerConnection => {
    if (pcRef.current) return pcRef.current

    const pc = new RTCPeerConnection({ iceServers: ICE_SERVERS })
    pc.onicecandidate = (event) => {
      if (event.candidate) void sendSignal({ type: 'candidate', payload: event.candidate.toJSON() as unknown as Record<string, unknown> })
    }
    pc.ontrack = (event) => {
      if (remoteVideoRef.current) remoteVideoRef.current.srcObject = event.streams[0] ?? null
    }
    pc.onconnectionstatechange = () => setConnectionState(pc.connectionState)
    pcRef.current = pc

    return pc
  }, [sendSignal])

  const start = useCallback(async () => {
    if (IS_DEMO_MODE) {
      setMediaError(null)
      setConnectionState('connected')
      return
    }
    try {
      const stream = await navigator.mediaDevices.getUserMedia({ video: true, audio: true })
      localStreamRef.current = stream
      attachLocalPreview(stream)
      setMediaError(null)

      const pc = ensurePeerConnection()
      stream.getTracks().forEach((track) => pc.addTrack(track, stream))

      if (role === 'doctor' && !hasCreatedOffer.current) {
        hasCreatedOffer.current = true
        const offer = await pc.createOffer()
        await pc.setLocalDescription(offer)
        void sendSignal({ type: 'offer', payload: { sdp: offer.sdp, type: offer.type } })
      }
    } catch {
      setMediaError('media-denied')
    }
  }, [attachLocalPreview, ensurePeerConnection, role, sendSignal])

  const hangUp = useCallback(() => {
    if (!IS_DEMO_MODE) {
      void sendSignal({ type: 'end', payload: {} })
    }
    teardown()
  }, [sendSignal, teardown])

  const toggleMute = useCallback(() => {
    const next = !isMuted
    localStreamRef.current?.getAudioTracks().forEach((track) => { track.enabled = !next })
    setIsMuted(next)
  }, [isMuted])

  const toggleCamera = useCallback(() => {
    const next = !isCameraOff
    localStreamRef.current?.getVideoTracks().forEach((track) => { track.enabled = !next })
    setIsCameraOff(next)
  }, [isCameraOff])

  const stopScreenShare = useCallback(async () => {
    const pc = pcRef.current
    screenStreamRef.current?.getTracks().forEach((track) => track.stop())
    screenStreamRef.current = null
    const videoSender = pc?.getSenders().find((sender) => sender.track?.kind === 'video')
    const cameraTrack = localStreamRef.current?.getVideoTracks()[0] ?? null
    if (videoSender && cameraTrack) await videoSender.replaceTrack(cameraTrack)
    attachLocalPreview(localStreamRef.current)
    setIsScreenSharing(false)
  }, [attachLocalPreview])

  const toggleScreenShare = useCallback(async () => {
    const pc = pcRef.current
    if (!pc) return

    if (isScreenSharing) {
      await stopScreenShare()
      return
    }

    try {
      const videoSender = pc.getSenders().find((sender) => sender.track?.kind === 'video')
      const screenStream = await navigator.mediaDevices.getDisplayMedia({ video: true, audio: false })
      screenStreamRef.current = screenStream
      const screenTrack = screenStream.getVideoTracks()[0]
      if (videoSender && screenTrack) await videoSender.replaceTrack(screenTrack)
      attachLocalPreview(screenStream)
      setIsScreenSharing(true)
      screenTrack?.addEventListener('ended', () => void stopScreenShare(), { once: true })
    } catch {
      setIsScreenSharing(false)
    }
  }, [isScreenSharing, attachLocalPreview, stopScreenShare])

  useEffect(() => {
    if (!active) return
    // Acquiring the camera/mic and opening the peer connection is an external-system
    // side effect; `start` only touches state inside its getUserMedia().then() callback,
    // never synchronously, which react-hooks/set-state-in-effect cannot see through.
    // eslint-disable-next-line react-hooks/set-state-in-effect
    void start()
    return () => teardown()
  }, [active])

  useEffect(() => {
    if (!active || IS_DEMO_MODE) return

    const applyCandidates = async (pc: RTCPeerConnection) => {
      while (pendingCandidates.current.length > 0) {
        const candidate = pendingCandidates.current.shift()
        if (candidate) await pc.addIceCandidate(new RTCIceCandidate(candidate))
      }
    }

    const process = async () => {
      const pc = ensurePeerConnection()

      for (const signal of signals) {
        if (processedSignalIds.current.has(signal.id)) continue
        processedSignalIds.current.add(signal.id)

        if (signal.type === 'offer' && role === 'patient') {
          const payload = signal.payload as { sdp?: string; type?: RTCSdpType }
          await pc.setRemoteDescription(new RTCSessionDescription({ type: payload.type ?? 'offer', sdp: payload.sdp ?? '' }))
          hasRemoteDescription.current = true
          await applyCandidates(pc)
          const answer = await pc.createAnswer()
          await pc.setLocalDescription(answer)
          void sendSignal({ type: 'answer', payload: { sdp: answer.sdp, type: answer.type } })
        } else if (signal.type === 'answer' && role === 'doctor') {
          const payload = signal.payload as { sdp?: string; type?: RTCSdpType }
          await pc.setRemoteDescription(new RTCSessionDescription({ type: payload.type ?? 'answer', sdp: payload.sdp ?? '' }))
          hasRemoteDescription.current = true
          await applyCandidates(pc)
        } else if (signal.type === 'candidate') {
          const candidate = signal.payload as RTCIceCandidateInit
          if (hasRemoteDescription.current) {
            await pc.addIceCandidate(new RTCIceCandidate(candidate))
          } else {
            pendingCandidates.current.push(candidate)
          }
        } else if (signal.type === 'end') {
          teardown()
        }
      }
    }

    void process()
  }, [signals, active, role, ensurePeerConnection, sendSignal, teardown])

  return {
    localVideoRef,
    remoteVideoRef,
    connectionState,
    isMuted,
    isCameraOff,
    isScreenSharing,
    mediaError,
    toggleMute,
    toggleCamera,
    toggleScreenShare,
    hangUp,
  }
}
