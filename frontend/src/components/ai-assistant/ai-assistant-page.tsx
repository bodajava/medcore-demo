'use client'

import { useAppStore } from '@/store/app-store'
import { Card, CardContent } from '@/components/ui/card'
import { Button } from '@/components/ui/button'
import { Badge } from '@/components/ui/badge'
import {
  Bot, Send, Sparkles, Stethoscope, Pill, TestTubes,
  Users, CalendarDays, DollarSign, Copy, RefreshCw, AlertCircle, Loader2
} from 'lucide-react'
import { motion, AnimatePresence } from 'framer-motion'
import { useState, useRef, useEffect, useCallback } from 'react'
import ReactMarkdown from 'react-markdown'

interface Message {
  id: number
  role: 'user' | 'assistant'
  content: string
  timestamp: string
  isError?: boolean
}

const suggestionChips = [
  { label: 'Patient Summary', labelAr: 'ملخص المريض', icon: Users, query: 'Give me a summary of today\'s critical patients' },
  { label: 'Lab Results', labelAr: 'نتائج المختبر', icon: TestTubes, query: 'Which lab results are outside normal range today?' },
  { label: 'Drug Interactions', labelAr: 'تداخلات دوائية', icon: Pill, query: 'Check for drug interactions in James Wilson\'s prescription' },
  { label: 'Schedule', labelAr: 'الجدول', icon: CalendarDays, query: 'What\'s the doctor schedule for today?' },
  { label: 'Revenue Report', labelAr: 'تقرير الإيرادات', icon: DollarSign, query: 'Generate a quick revenue summary for this month' },
  { label: 'Diagnosis Help', labelAr: 'مساعدة التشخيص', icon: Stethoscope, query: 'Help me with differential diagnosis for chest pain with normal ECG' },
]

const initialMessages: Message[] = [
  {
    id: 1,
    role: 'assistant',
    content: 'Hello! I\'m your AI Medical Assistant powered by MedCore ERP. I can help you with patient summaries, drug interactions, lab result analysis, scheduling, financial reports, and much more. How can I assist you today?',
    timestamp: '09:00',
  },
]

export function AIAssistantPage() {
  const { language } = useAppStore()
  const isAr = language === 'ar'
  const [messages, setMessages] = useState<Message[]>(initialMessages)
  const [inputValue, setInputValue] = useState('')
  const [isTyping, setIsTyping] = useState(false)
  const [copiedId, setCopiedId] = useState<number | null>(null)
  const scrollRef = useRef<HTMLDivElement>(null)
  const inputRef = useRef<HTMLInputElement>(null)

  useEffect(() => {
    if (scrollRef.current) {
      scrollRef.current.scrollTop = scrollRef.current.scrollHeight
    }
  }, [messages, isTyping])

  const sendMessageToAPI = useCallback(async (messageHistory: Message[]): Promise<string> => {
    // Prepare message history for the API (exclude system/error messages)
    const apiMessages = messageHistory
      .filter(m => !m.isError && m.role !== 'user' || m.role === 'user')
      .filter(m => !m.isError)
      .map(m => ({
        role: m.role as string,
        content: m.content,
      }))

    const response = await fetch('/api/ai-chat', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ messages: apiMessages }),
    })

    const data = await response.json()

    if (!data.success) {
      throw new Error(data.error || 'Failed to get AI response')
    }

    return data.response as string
  }, [])

  const handleSend = useCallback(async () => {
    if (!inputValue.trim() || isTyping) return

    const userMessage: Message = {
      id: Date.now(),
      role: 'user',
      content: inputValue.trim(),
      timestamp: new Date().toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' }),
    }

    const updatedMessages = [...messages, userMessage]
    setMessages(updatedMessages)
    setInputValue('')
    setIsTyping(true)

    try {
      const aiResponseText = await sendMessageToAPI(updatedMessages)

      const aiResponse: Message = {
        id: Date.now() + 1,
        role: 'assistant',
        content: aiResponseText,
        timestamp: new Date().toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' }),
      }
      setMessages(prev => [...prev, aiResponse])
    } catch (error) {
      const errorMsg: Message = {
        id: Date.now() + 1,
        role: 'assistant',
        content: `Sorry, I encountered an error: ${error instanceof Error ? error.message : 'Something went wrong'}. Please try again.`,
        timestamp: new Date().toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' }),
        isError: true,
      }
      setMessages(prev => [...prev, errorMsg])
    } finally {
      setIsTyping(false)
      inputRef.current?.focus()
    }
  }, [inputValue, isTyping, messages, sendMessageToAPI])

  const handleSuggestionClick = useCallback(async (query: string) => {
    if (isTyping) return

    const userMessage: Message = {
      id: Date.now(),
      role: 'user',
      content: query,
      timestamp: new Date().toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' }),
    }

    const updatedMessages = [...messages, userMessage]
    setMessages(updatedMessages)
    setInputValue('')
    setIsTyping(true)

    try {
      const aiResponseText = await sendMessageToAPI(updatedMessages)

      const aiResponse: Message = {
        id: Date.now() + 1,
        role: 'assistant',
        content: aiResponseText,
        timestamp: new Date().toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' }),
      }
      setMessages(prev => [...prev, aiResponse])
    } catch (error) {
      const errorMsg: Message = {
        id: Date.now() + 1,
        role: 'assistant',
        content: `Sorry, I encountered an error: ${error instanceof Error ? error.message : 'Something went wrong'}. Please try again.`,
        timestamp: new Date().toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' }),
        isError: true,
      }
      setMessages(prev => [...prev, errorMsg])
    } finally {
      setIsTyping(false)
    }
  }, [isTyping, messages, sendMessageToAPI])

  const handleRetry = useCallback(async (messageId: number) => {
    if (isTyping) return

    // Find the error message and remove it
    setMessages(prev => {
      const idx = prev.findIndex(m => m.id === messageId)
      if (idx === -1) return prev

      const previousMessages = prev.slice(0, idx)
      setMessages(previousMessages)
      setIsTyping(true)

      // Retry with the previous message history
      sendMessageToAPI(previousMessages)
        .then(aiResponseText => {
          const aiResponse: Message = {
            id: Date.now(),
            role: 'assistant',
            content: aiResponseText,
            timestamp: new Date().toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' }),
          }
          setMessages(p => [...p, aiResponse])
        })
        .catch(error => {
          const errorMsg: Message = {
            id: Date.now(),
            role: 'assistant',
            content: `Sorry, I encountered an error: ${error instanceof Error ? error.message : 'Something went wrong'}. Please try again.`,
            timestamp: new Date().toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' }),
            isError: true,
          }
          setMessages(p => [...p, errorMsg])
        })
        .finally(() => {
          setIsTyping(false)
        })

      return previousMessages
    })
  }, [isTyping, sendMessageToAPI])

  const handleCopy = useCallback((content: string, messageId: number) => {
    navigator.clipboard.writeText(content)
    setCopiedId(messageId)
    setTimeout(() => setCopiedId(null), 2000)
  }, [])

  const handleNewChat = useCallback(() => {
    setMessages(initialMessages)
    setInputValue('')
    setCopiedId(null)
  }, [])

  return (
    <div className="space-y-4 h-full flex flex-col">
      {/* Page Header */}
      <div className="flex items-center justify-between">
        <div className="flex items-center gap-3">
          <div className="w-10 h-10 rounded-xl bg-[#038387]/10 flex items-center justify-center">
            <Bot className="w-5 h-5 text-[#038387]" />
          </div>
          <div>
            <h1 className="text-2xl font-bold tracking-tight">{isAr ? 'مساعد الذكاء الاصطناعي' : 'AI Medical Assistant'}</h1>
            <p className="text-muted-foreground text-sm mt-0.5">
              {isAr ? 'مساعد طبي ذكي مدعوم بالذكاء الاصطناعي' : 'Smart AI-powered medical assistant'}
            </p>
          </div>
        </div>
        <div className="flex items-center gap-2">
          <Badge variant="outline" className="gap-1.5 px-3 py-1.5 text-xs">
            <span className="w-2 h-2 rounded-full bg-emerald-500" />
            {isAr ? 'متصل' : 'Online'}
          </Badge>
          <Button variant="outline" size="sm" onClick={handleNewChat}>
            <RefreshCw className="w-4 h-4 me-2" />
            {isAr ? 'محادثة جديدة' : 'New Chat'}
          </Button>
        </div>
      </div>

      {/* Chat Area */}
      <Card className="flex-1 flex flex-col min-h-0">
        <CardContent className="flex-1 flex flex-col p-0 min-h-0">
          {/* Messages */}
          <div ref={scrollRef} className="flex-1 overflow-y-auto px-4 py-4 space-y-4">
            <AnimatePresence mode="popLayout">
              {messages.map((message) => (
                <motion.div
                  key={message.id}
                  initial={{ opacity: 0, y: 10 }}
                  animate={{ opacity: 1, y: 0 }}
                  exit={{ opacity: 0, scale: 0.95 }}
                  transition={{ duration: 0.2 }}
                  className={`flex gap-3 ${message.role === 'user' ? 'flex-row-reverse' : ''}`}
                >
                  {/* Avatar */}
                  <div className={`w-8 h-8 rounded-full flex items-center justify-center shrink-0 ${
                    message.role === 'assistant'
                      ? message.isError ? 'bg-red-500/10' : 'bg-[#038387]/10'
                      : 'bg-primary/10'
                  }`}>
                    {message.role === 'assistant' ? (
                      message.isError ? (
                        <AlertCircle className="w-4 h-4 text-red-500" />
                      ) : (
                        <Bot className="w-4 h-4 text-[#038387]" />
                      )
                    ) : (
                      <Users className="w-4 h-4 text-primary" />
                    )}
                  </div>
                  {/* Message Bubble */}
                  <div className={`max-w-[80%] rounded-2xl px-4 py-3 ${
                    message.role === 'assistant'
                      ? message.isError
                        ? 'bg-red-50 dark:bg-red-950/30 border border-red-200 dark:border-red-800 rounded-tl-sm'
                        : 'bg-muted rounded-tl-sm'
                      : 'bg-[#038387] text-white rounded-tr-sm'
                  }`}>
                    <div className={`text-sm leading-relaxed prose prose-sm max-w-none ${
                      message.role === 'assistant' && !message.isError
                        ? 'prose-neutral dark:prose-invert'
                        : ''
                    } ${message.role === 'user' ? 'prose-invert' : ''}`}>
                      {message.role === 'assistant' && !message.isError ? (
                        <ReactMarkdown
                          components={{
                            p: ({ children }) => <p className="mb-2 last:mb-0">{children}</p>,
                            ul: ({ children }) => <ul className="mb-2 last:mb-0 list-disc pl-4">{children}</ul>,
                            ol: ({ children }) => <ol className="mb-2 last:mb-0 list-decimal pl-4">{children}</ol>,
                            li: ({ children }) => <li className="mb-1 last:mb-0">{children}</li>,
                            strong: ({ children }) => <strong className="font-semibold">{children}</strong>,
                            h1: ({ children }) => <h1 className="text-base font-bold mt-2 mb-1">{children}</h1>,
                            h2: ({ children }) => <h2 className="text-sm font-bold mt-2 mb-1">{children}</h2>,
                            h3: ({ children }) => <h3 className="text-sm font-semibold mt-2 mb-1">{children}</h3>,
                            code: ({ children, className }) => {
                              if (className) {
                                return <code className="bg-muted-foreground/10 rounded px-1 py-0.5 text-xs">{children}</code>
                              }
                              return <code className="bg-muted-foreground/10 rounded px-1 py-0.5 text-xs">{children}</code>
                            },
                          }}
                        >
                          {message.content}
                        </ReactMarkdown>
                      ) : (
                        <span className="whitespace-pre-line">{message.content}</span>
                      )}
                    </div>
                    <div className={`flex items-center gap-2 mt-2 ${message.role === 'assistant' ? 'text-muted-foreground' : 'text-white/70'}`}>
                      <span className="text-[10px]">{message.timestamp}</span>
                      {message.role === 'assistant' && (
                        <div className="flex items-center gap-1">
                          {message.isError && (
                            <Button
                              variant="ghost"
                              size="sm"
                              className="h-5 px-2 text-[10px] text-red-500 hover:text-red-600 hover:bg-red-100 dark:hover:bg-red-950"
                              onClick={() => handleRetry(message.id)}
                            >
                              <RefreshCw className="w-3 h-3 me-1" />
                              Retry
                            </Button>
                          )}
                          {!message.isError && (
                            <Button
                              variant="ghost"
                              size="icon"
                              className="h-5 w-5"
                              onClick={() => handleCopy(message.content, message.id)}
                            >
                              {copiedId === message.id ? (
                                <span className="text-[10px] text-emerald-500">✓</span>
                              ) : (
                                <Copy className="w-3 h-3" />
                              )}
                            </Button>
                          )}
                        </div>
                      )}
                    </div>
                  </div>
                </motion.div>
              ))}
            </AnimatePresence>

            {/* Typing Indicator */}
            <AnimatePresence>
              {isTyping && (
                <motion.div
                  initial={{ opacity: 0, y: 10 }}
                  animate={{ opacity: 1, y: 0 }}
                  exit={{ opacity: 0, y: -10 }}
                  className="flex gap-3"
                >
                  <div className="w-8 h-8 rounded-full bg-[#038387]/10 flex items-center justify-center shrink-0">
                    <Bot className="w-4 h-4 text-[#038387]" />
                  </div>
                  <div className="bg-muted rounded-2xl rounded-tl-sm px-4 py-3">
                    <div className="flex items-center gap-2">
                      <Loader2 className="w-3.5 h-3.5 text-[#038387] animate-spin" />
                      <span className="text-xs text-muted-foreground">{isAr ? 'جارٍ التفكير...' : 'Thinking...'}</span>
                    </div>
                  </div>
                </motion.div>
              )}
            </AnimatePresence>
          </div>

          {/* Suggestion Chips */}
          {messages.length <= 1 && (
            <div className="px-4 py-3 border-t">
              <p className="text-xs text-muted-foreground mb-2 flex items-center gap-1.5">
                <Sparkles className="w-3 h-3" />
                {isAr ? 'اقتراحات سريعة' : 'Quick Suggestions'}
              </p>
              <div className="flex flex-wrap gap-2">
                {suggestionChips.map((chip) => {
                  const Icon = chip.icon
                  return (
                    <Button
                      key={chip.label}
                      variant="outline"
                      size="sm"
                      className="h-8 text-xs gap-1.5 hover:bg-[#038387]/10 hover:border-[#038387]/30 hover:text-[#038387] disabled:opacity-50"
                      onClick={() => handleSuggestionClick(chip.query)}
                      disabled={isTyping}
                    >
                      <Icon className="w-3 h-3" />
                      {isAr ? chip.labelAr : chip.label}
                    </Button>
                  )
                })}
              </div>
            </div>
          )}

          {/* Input Area */}
          <div className="px-4 py-3 border-t">
            <div className="flex items-center gap-2">
              <div className="relative flex-1">
                <input
                  ref={inputRef}
                  type="text"
                  placeholder={isAr ? 'اكتب سؤالك هنا...' : 'Type your question here...'}
                  value={inputValue}
                  onChange={(e) => setInputValue(e.target.value)}
                  onKeyDown={(e) => e.key === 'Enter' && handleSend()}
                  className="w-full h-10 rounded-lg border border-input bg-background px-4 text-sm placeholder:text-muted-foreground focus:outline-none focus:ring-2 focus:ring-[#038387]/20 focus:border-[#038387]/40 disabled:opacity-50"
                  disabled={isTyping}
                />
              </div>
              <Button
                size="icon"
                className="h-10 w-10 bg-[#038387] hover:bg-[#038387]/90 text-white rounded-lg shrink-0 disabled:opacity-50"
                onClick={handleSend}
                disabled={!inputValue.trim() || isTyping}
              >
                <Send className="w-4 h-4" />
              </Button>
            </div>
            <div className="flex items-center justify-center gap-2 mt-2">
              <p className="text-[10px] text-muted-foreground">
                {isAr ? 'مساعد الذكاء الاصطناعي الطبي - للأغراض المعلوماتية فقط وليس بديلاً عن المشورة الطبية المهنية' : 'AI Medical Assistant — For informational purposes only, not a substitute for professional medical advice'}
              </p>
              <Badge variant="secondary" className="h-4 px-1.5 text-[9px] gap-1 bg-[#038387]/5 text-[#038387]/60 border-[#038387]/10 shrink-0">
                <Bot className="w-2.5 h-2.5" />
                Powered by AI
              </Badge>
            </div>
          </div>
        </CardContent>
      </Card>
    </div>
  )
}
