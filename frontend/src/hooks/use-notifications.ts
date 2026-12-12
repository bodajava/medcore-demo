'use client'

import { useEffect, useState, useCallback, useRef } from 'react'
import { io, Socket } from 'socket.io-client'
import { IS_DEMO_MODE } from '@/lib/demo-mode'
import { getMedcoreDemoDataset } from '@/lib/demo/medcore-mock-router'

export interface Notification {
  id: string
  type: 'appointment' | 'lab' | 'billing' | 'emergency' | 'prescription' | 'system' | 'room' | 'nursing'
  title: string
  message: string
  priority: 'low' | 'medium' | 'high' | 'critical'
  timestamp: number
  read: boolean
  data?: Record<string, unknown>
}

const demoListeners = new Set<() => void>()

function getDemoNotificationsSnapshot(): Notification[] {
  return getMedcoreDemoDataset().notifications.map((n) => ({
    id: n.uuid,
    type: n.socketType,
    title: n.title,
    message: n.message,
    priority: n.priority,
    timestamp: n.timestamp,
    read: n.read,
  }))
}

export function notifyDemoNotificationSubscribers(): void {
  demoListeners.forEach((listener) => listener())
}

export function useNotifications() {
  const [notifications, setNotifications] = useState<Notification[]>(() =>
    IS_DEMO_MODE ? getDemoNotificationsSnapshot() : [],
  )
  const [unreadCount, setUnreadCount] = useState(() =>
    IS_DEMO_MODE ? getDemoNotificationsSnapshot().filter((n) => !n.read).length : 0,
  )
  const [connected, setConnected] = useState(() => IS_DEMO_MODE)
  const socketRef = useRef<Socket | null>(null)

  useEffect(() => {
    if (IS_DEMO_MODE) {
      const sync = () => {
        const snap = getDemoNotificationsSnapshot()
        setNotifications(snap)
        setUnreadCount(snap.filter((n) => !n.read).length)
      }
      demoListeners.add(sync)
      sync()
      return () => {
        demoListeners.delete(sync)
      }
    }

    // Connect via gateway - use XTransformPort query param
    const socket = io('/?XTransformPort=3005', {
      transports: ['websocket', 'polling'],
      timeout: 5000,
    })

    socketRef.current = socket

    socket.on('connect', () => {
      setConnected(true)
    })

    socket.on('disconnect', () => {
      setConnected(false)
    })

    socket.on('connect_error', () => {
      setConnected(false)
    })

    socket.on('notifications:init', (initial: Notification[]) => {
      setNotifications(initial)
      setUnreadCount(initial.filter((n) => !n.read).length)
    })

    socket.on('notifications:new', (notif: Notification) => {
      setNotifications((prev) => [notif, ...prev].slice(0, 50))
      setUnreadCount((prev) => prev + 1)
    })

    socket.on('notifications:count', ({ unread }: { unread: number }) => {
      setUnreadCount(unread)
    })

    socket.on('notifications:updated', (updated: Notification) => {
      setNotifications((prev) => prev.map((n) => (n.id === updated.id ? updated : n)))
    })

    socket.on('notifications:allRead', () => {
      setNotifications((prev) => prev.map((n) => ({ ...n, read: true })))
      setUnreadCount(0)
    })

    return () => {
      socket.disconnect()
    }
  }, [])

  const markAsRead = useCallback((notificationId: string) => {
    if (IS_DEMO_MODE) {
      const ds = getMedcoreDemoDataset()
      const item = ds.notifications.find((n) => n.uuid === notificationId || String(n.id) === notificationId)
      if (item) {
        item.read = true
        notifyDemoNotificationSubscribers()
      }
      return
    }
    socketRef.current?.emit('notifications:read', notificationId)
  }, [])

  const markAllAsRead = useCallback(() => {
    if (IS_DEMO_MODE) {
      const ds = getMedcoreDemoDataset()
      ds.notifications.forEach((n) => {
        n.read = true
      })
      notifyDemoNotificationSubscribers()
      return
    }
    socketRef.current?.emit('notifications:readAll')
  }, [])

  return {
    notifications,
    unreadCount,
    connected,
    markAsRead,
    markAllAsRead,
  }
}
