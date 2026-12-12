import { Server } from 'socket.io'

// ── Types ──────────────────────────────────────────────────────────────────

interface Notification {
  id: string
  type: 'appointment' | 'lab' | 'billing' | 'emergency' | 'prescription' | 'system' | 'room' | 'nursing'
  title: string
  message: string
  priority: 'low' | 'medium' | 'high' | 'critical'
  timestamp: number
  read: boolean
  data?: Record<string, unknown>
}

// ── Mock Data Generators ────────────────────────────────────────────────────

const patientNames = [
  'Sarah Johnson', 'James Wilson', 'Fatima Al-Hassan', 'Chen Wei',
  'Maria Garcia', 'Mohammed Al-Farsi', 'Olivia Brown', 'Khalid Mansour',
  'Anna Schmidt', 'Raj Patel', 'Emily Thompson', 'David Okafor'
]

const doctorNames = [
  'Dr. Emily Carter', 'Dr. Khalid Mansour', 'Dr. Lisa Park',
  'Dr. Omar Abdel Nasser', 'Dr. Raj Patel', 'Dr. Anna Schmidt'
]

const roomNames = [
  'ER Room 1', 'ER Room 2', 'ICU Bed 3', 'Room 201', 'Room 305',
  'Operating Theater A', 'Recovery Room 2', 'Room 412'
]

const notificationTemplates = [
  {
    type: 'lab' as const,
    priority: 'high' as const,
    titles: [
      () => `Critical Lab Result — ${patientNames[Math.floor(Math.random() * patientNames.length)]}`,
    ],
    messages: [
      () => {
        const tests = ['HbA1c', 'BNP', 'Troponin', 'WBC', 'Creatinine', 'Potassium']
        const test = tests[Math.floor(Math.random() * tests.length)]
        const values = ['markedly elevated', 'critically low', 'outside normal range', 'requires immediate attention']
        return `${test} result is ${values[Math.floor(Math.random() * values.length)]}. Review required.`
      }
    ]
  },
  {
    type: 'appointment' as const,
    priority: 'medium' as const,
    titles: [
      () => `New Appointment Request`,
      () => `Appointment Rescheduled`,
      () => `Appointment No-Show`,
    ],
    messages: [
      () => {
        const patient = patientNames[Math.floor(Math.random() * patientNames.length)]
        const doctor = doctorNames[Math.floor(Math.random() * doctorNames.length)]
        return `${patient} has ${['requested', 'rescheduled', 'missed'][Math.floor(Math.random() * 3)]} an appointment with ${doctor}.`
      }
    ]
  },
  {
    type: 'emergency' as const,
    priority: 'critical' as const,
    titles: [
      () => `🚨 Emergency Admission`,
      () => `Critical Patient Alert`,
    ],
    messages: [
      () => {
        const patient = patientNames[Math.floor(Math.random() * patientNames.length)]
        const room = roomNames[Math.floor(Math.random() * roomNames.length)]
        return `${patient} requires immediate attention. Assigned to ${room}.`
      }
    ]
  },
  {
    type: 'billing' as const,
    priority: 'medium' as const,
    titles: [
      () => `Insurance Claim Processed`,
      () => `Payment Received`,
      () => `Invoice Overdue`,
    ],
    messages: [
      () => {
        const amounts = ['$450', '$1,200', '$3,500', '$850', '$2,100']
        const amount = amounts[Math.floor(Math.random() * amounts.length)]
        return `${['Insurance claim for', 'Payment of', 'Invoice for'][Math.floor(Math.random() * 3)]} ${amount} has been ${['processed successfully', 'received', 'marked as overdue'][Math.floor(Math.random() * 3)]}.`
      }
    ]
  },
  {
    type: 'prescription' as const,
    priority: 'high' as const,
    titles: [
      () => `Prescription Approval Pending`,
      () => `Drug Interaction Alert`,
    ],
    messages: [
      () => {
        const patient = patientNames[Math.floor(Math.random() * patientNames.length)]
        return `New prescription for ${patient} ${['requires approval', 'has a potential drug interaction alert', 'needs dosage verification'][Math.floor(Math.random() * 3)]}.`
      }
    ]
  },
  {
    type: 'room' as const,
    priority: 'medium' as const,
    titles: [
      () => `Room Status Change`,
      () => `Bed Available`,
    ],
    messages: [
      () => {
        const room = roomNames[Math.floor(Math.random() * roomNames.length)]
        return `${room} is now ${['available', 'occupied', 'under maintenance', 'ready for next patient'][Math.floor(Math.random() * 4)]}.`
      }
    ]
  },
  {
    type: 'nursing' as const,
    priority: 'medium' as const,
    titles: [
      () => `Vital Signs Alert`,
      () => `Medication Administered`,
    ],
    messages: [
      () => {
        const patient = patientNames[Math.floor(Math.random() * patientNames.length)]
        return `${['Abnormal vital signs recorded for', 'Round medication administered to', 'Shift handover note for'][Math.floor(Math.random() * 3)]} ${patient}.`
      }
    ]
  },
  {
    type: 'system' as const,
    priority: 'low' as const,
    titles: [
      () => `System Update Available`,
      () => `Backup Completed`,
      () => `Staff Schedule Updated`,
    ],
    messages: [
      () => {
        const messages = [
          'Database backup completed successfully.',
          'New system update v1.2.3 is available for review.',
          'Weekly staff schedule has been published.',
          'System maintenance scheduled for tonight at 2:00 AM.',
          'Monthly compliance report generated.',
        ]
        return messages[Math.floor(Math.random() * messages.length)]
      }
    ]
  },
]

function generateNotification(): Notification {
  const template = notificationTemplates[Math.floor(Math.random() * notificationTemplates.length)]
  const titleFn = template.titles[Math.floor(Math.random() * template.titles.length)]
  const messageFn = template.messages[Math.floor(Math.random() * template.messages.length)]

  return {
    id: `notif-${Date.now()}-${Math.random().toString(36).slice(2, 8)}`,
    type: template.type,
    title: titleFn(),
    message: messageFn(),
    priority: template.priority,
    timestamp: Date.now(),
    read: false,
  }
}

function generateInitialNotifications(count: number): Notification[] {
  const notifications: Notification[] = []
  const now = Date.now()

  for (let i = 0; i < count; i++) {
    const notif = generateNotification()
    notif.id = `notif-init-${i}`
    notif.timestamp = now - (i * 300000) // 5 min intervals
    notif.read = i > 6 // First 7 are unread
    notifications.push(notif)
  }

  return notifications
}

// ── Server ────────────────────────────────────────────────────────────────

const PORT = 3005

const io = new Server(PORT, {
  cors: {
    origin: '*',
    methods: ['GET', 'POST'],
  },
  transports: ['websocket', 'polling'],
})

// In-memory notification store
const connectedClients = new Map<string, { notifications: Notification[] }>()

console.log(`[MedCore Notification Service] Running on port ${PORT}`)

io.on('connection', (socket) => {
  const clientIp = socket.handshake.address
  console.log(`[Notifications] Client connected: ${socket.id} (${clientIp})`)

  // Initialize with mock notifications
  const initialNotifications = generateInitialNotifications(12)
  const clientState = { notifications: initialNotifications }
  connectedClients.set(socket.id, clientState)

  socket.emit('notifications:init', initialNotifications)
  socket.emit('notifications:count', { unread: initialNotifications.filter(n => !n.read).length })

  // Mark single notification as read
  socket.on('notifications:read', (notificationId: string) => {
    const state = connectedClients.get(socket.id)
    if (state) {
      state.notifications = state.notifications.map(n =>
        n.id === notificationId ? { ...n, read: true } : n
      )
      const updated = state.notifications.find(n => n.id === notificationId)
      if (updated) {
        socket.emit('notifications:updated', updated)
        socket.emit('notifications:count', { unread: state.notifications.filter(n => !n.read).length })
      }
    }
  })

  // Mark all as read
  socket.on('notifications:readAll', () => {
    const state = connectedClients.get(socket.id)
    if (state) {
      state.notifications = state.notifications.map(n => ({ ...n, read: true }))
      socket.emit('notifications:allRead')
      socket.emit('notifications:count', { unread: 0 })
    }
  })

  socket.on('disconnect', (reason) => {
    console.log(`[Notifications] Client disconnected: ${socket.id} (${reason})`)
    connectedClients.delete(socket.id)
  })
})

// ── Periodic Notification Generator ────────────────────────────────────────

// Send a new notification to all connected clients every 30-60 seconds
function scheduleNextNotification() {
  const delay = 30000 + Math.random() * 30000 // 30-60 seconds

  setTimeout(() => {
    const notification = generateNotification()
    console.log(`[Notifications] Broadcasting: ${notification.title}`)

    // Send to all connected clients
    for (const [socketId, state] of connectedClients) {
      state.notifications.unshift(notification)
      // Keep max 50 notifications per client
      if (state.notifications.length > 50) {
        state.notifications = state.notifications.slice(0, 50)
      }
    }

    io.emit('notifications:new', notification)

    // Also update counts for all clients
    for (const [, state] of connectedClients) {
      io.emit('notifications:count', { unread: state.notifications.filter(n => !n.read).length })
    }

    scheduleNextNotification()
  }, delay)
}

scheduleNextNotification()

// ── Process Handlers ───────────────────────────────────────────────────────

process.on('SIGINT', () => {
  console.log('[MedCore Notification Service] Shutting down...')
  io.close()
  process.exit(0)
})

process.on('uncaughtException', (err) => {
  console.error('[MedCore Notification Service] Uncaught exception:', err)
})

process.on('unhandledRejection', (err) => {
  console.error('[MedCore Notification Service] Unhandled rejection:', err)
})
