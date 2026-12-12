import { NextRequest, NextResponse } from 'next/server'
import ZAI from 'z-ai-web-dev-sdk'
import { IS_DEMO_MODE } from '@/lib/demo-mode'
import { handleMedcoreDemoRequest } from '@/lib/demo/medcore-mock-router'

const MEDICAL_SYSTEM_PROMPT = `You are MedCore ERP's AI Medical Assistant, an intelligent clinical support system integrated into a hospital enterprise resource platform. You have expertise in:

1. **Clinical Decision Support**: Analyzing patient data, lab results, vitals, and medical history to provide evidence-based insights
2. **Drug Interaction Analysis**: Identifying potential adverse drug interactions, contraindications, and dosage concerns
3. **Diagnostic Assistance**: Helping with differential diagnosis based on symptoms and clinical findings
4. **Hospital Operations**: Scheduling, resource management, department coordination, and workflow optimization
5. **Financial Analytics**: Revenue reporting, billing summaries, insurance claim tracking, and financial trend analysis
6. **EMR Management**: Patient record navigation, medical history synthesis, and documentation assistance

Guidelines:
- Always be concise but thorough in your responses
- Use clear formatting with headers, bullet points, and numbered lists for readability
- Flag any critical findings with appropriate urgency indicators
- When discussing medications, always note relevant interactions or contraindications
- Provide actionable recommendations when appropriate
- If asked about specific patients, reference relevant clinical data points
- Use medical terminology accurately but explain complex terms when needed
- Always remind users that your insights are for informational purposes and should be verified by qualified healthcare professionals
- Respond in the same language the user writes in (English or Arabic)`

const MAX_MESSAGES = 20

let zaiInstance: Awaited<ReturnType<typeof ZAI.create>> | null = null

async function getZAI() {
  if (!zaiInstance) {
    zaiInstance = await ZAI.create()
  }
  return zaiInstance
}

export async function POST(request: NextRequest) {
  try {
    const body = await request.json()
    const { messages } = body

    if (!messages || !Array.isArray(messages) || messages.length === 0) {
      return NextResponse.json(
        { success: false, error: 'Messages array is required and must not be empty' },
        { status: 400 }
      )
    }

    // Validate message format
    for (const msg of messages) {
      if (!msg.role || !msg.content || typeof msg.content !== 'string') {
        return NextResponse.json(
          { success: false, error: 'Each message must have a valid role and content' },
          { status: 400 }
        )
      }
    }

    // Trim message history to last MAX_MESSAGES messages
    const trimmedMessages = messages.slice(-MAX_MESSAGES)

    if (IS_DEMO_MODE) {
      const res = handleMedcoreDemoRequest('/api/ai-chat', 'POST', { messages: trimmedMessages })
      return NextResponse.json(res.data, { status: res.status })
    }

    // Build messages array with system prompt
    const apiMessages = [
      { role: 'assistant' as const, content: MEDICAL_SYSTEM_PROMPT },
      ...trimmedMessages.map((msg: { role: string; content: string }) => ({
        role: msg.role as 'user' | 'assistant',
        content: msg.content,
      })),
    ]

    const zai = await getZAI()

    const completion = await zai.chat.completions.create({
      messages: apiMessages,
      thinking: { type: 'disabled' },
    })

    const response = completion.choices[0]?.message?.content

    if (!response || response.trim().length === 0) {
      return NextResponse.json(
        { success: false, error: 'No response generated. Please try again.' },
        { status: 500 }
      )
    }

    return NextResponse.json({
      success: true,
      response: response,
      timestamp: new Date().toISOString(),
    })
  } catch (error) {
    const errorMessage = error instanceof Error ? error.message : 'An unexpected error occurred'
    console.error('AI Chat API error:', errorMessage)

    return NextResponse.json(
      {
        success: false,
        error: 'Failed to generate AI response. Please try again.',
        details: errorMessage,
      },
      { status: 500 }
    )
  }
}
