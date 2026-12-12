import { beforeEach, afterEach, describe, expect, it, vi } from 'vitest'
import { useAppStore, mapAuthUser, type AuthEnvelope } from './app-store'

const authEnvelope: AuthEnvelope = {
  user: {
    uuid: 'user-uuid-1',
    name: 'Test Doctor',
    name_ar: 'طبيب تجريبي',
    email: 'test@medcore.test',
    phone: '+201000000000',
    status: 'active',
    locale: 'en',
    timezone: 'UTC',
    last_login_at: null,
  },
  roles: ['admin'],
  companies: [
    { uuid: 'company-1', code: 'CMP-1', name: 'Test Co', name_ar: null, status: 'active' },
  ],
  active_company: { uuid: 'company-1', code: 'CMP-1', name: 'Test Co', name_ar: null, status: 'active' },
  branches: [
    { uuid: 'branch-1', code: 'BR-1', name: 'Main', name_ar: null, is_main: true, status: 'active' },
  ],
  active_branch: { uuid: 'branch-1', code: 'BR-1', name: 'Main', is_main: true },
  permissions: ['patients.view', 'appointments.create'],
}

const okEnvelope = () =>
  new Response(JSON.stringify({ success: true, data: authEnvelope, error: null }), {
    status: 200,
    headers: { 'Content-Type': 'application/json' },
  })

describe('mapAuthUser', () => {
  it('maps the Laravel AuthResource envelope to CurrentUser', () => {
    const user = mapAuthUser(authEnvelope)

    expect(user.id).toBe('user-uuid-1')
    expect(user.email).toBe('test@medcore.test')
    expect(user.name).toBe('Test Doctor')
    expect(user.nameAr).toBe('طبيب تجريبي')
    expect(user.phone).toBe('+201000000000')
    expect(user.role).toBe('admin')
    expect(user.permissions).toContain('patients.view')
  })

  it('defaults role to staff and omits missing optional fields', () => {
    const user = mapAuthUser({
      ...authEnvelope,
      user: { ...authEnvelope.user, name_ar: null, phone: null },
      roles: [],
    })

    expect(user.role).toBe('staff')
    expect(user.nameAr).toBeUndefined()
    expect(user.phone).toBeUndefined()
    expect('nameAr' in user).toBe(false)
    expect('phone' in user).toBe(false)
  })
})

describe('auth session state', () => {
  beforeEach(() => {
    useAppStore.setState({
      sessionState: 'loading',
      currentUser: null,
      loginPage: false,
      currentPage: 'dashboard',
    })
  })

  afterEach(() => {
    vi.restoreAllMocks()
  })

  it('starts in the loading state without a default user', () => {
    const state = useAppStore.getState()

    expect(state.sessionState).toBe('loading')
    expect(state.currentUser).toBeNull()
    expect(state.loginPage).toBe(false)
  })

  it('resolveSession marks authenticated and stores the user for a valid session', async () => {
    vi.stubGlobal('fetch', vi.fn().mockResolvedValue(okEnvelope()))

    await useAppStore.getState().resolveSession()

    const state = useAppStore.getState()
    expect(state.sessionState).toBe('authenticated')
    expect(state.loginPage).toBe(false)
    expect(state.currentUser?.id).toBe('user-uuid-1')
    expect(state.currentUser?.role).toBe('admin')
    expect(fetch).toHaveBeenCalledWith('/api/auth/me', { credentials: 'include' })
  })

  it('resolveSession sets tenant context and refreshes the envelope when no active company', async () => {
    const noCompany: AuthEnvelope = {
      ...authEnvelope,
      active_company: null,
      active_branch: null,
    }
    const fetchMock = vi
      .fn()
      .mockResolvedValueOnce(new Response(JSON.stringify({ success: true, data: noCompany, error: null }), { status: 200 }))
      .mockResolvedValueOnce(new Response(JSON.stringify({ success: true, data: null }), { status: 200 }))
      .mockResolvedValueOnce(okEnvelope())
    vi.stubGlobal('fetch', fetchMock)

    await useAppStore.getState().resolveSession()

    expect(fetchMock).toHaveBeenNthCalledWith(2, '/api/auth/context', {
      method: 'PUT',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ company_uuid: 'company-1', branch_uuid: 'branch-1' }),
      credentials: 'include',
    })
    const state = useAppStore.getState()
    expect(state.sessionState).toBe('authenticated')
    expect(state.currentUser?.permissions).toContain('patients.view')
  })

  it('resolveSession keeps the first envelope when context refresh fails', async () => {
    const noCompany: AuthEnvelope = {
      ...authEnvelope,
      active_company: null,
      active_branch: null,
    }
    const fetchMock = vi
      .fn()
      .mockResolvedValueOnce(new Response(JSON.stringify({ success: true, data: noCompany, error: null }), { status: 200 }))
      .mockResolvedValueOnce(new Response(JSON.stringify({ success: false, data: null }), { status: 409 }))
      .mockResolvedValueOnce(new Response('nope', { status: 500 }))
    vi.stubGlobal('fetch', fetchMock)

    await useAppStore.getState().resolveSession()

    const state = useAppStore.getState()
    expect(state.sessionState).toBe('authenticated')
    expect(state.currentUser?.role).toBe('admin')
    expect(state.loginPage).toBe(false)
  })

  it('resolveSession marks unauthenticated for a 401 session', async () => {
    vi.stubGlobal(
      'fetch',
      vi.fn().mockResolvedValue(
        new Response(JSON.stringify({ success: false, data: null }), { status: 401 })
      )
    )

    await useAppStore.getState().resolveSession()

    const state = useAppStore.getState()
    expect(state.sessionState).toBe('unauthenticated')
    expect(state.currentUser).toBeNull()
    expect(state.loginPage).toBe(true)
  })

  it('resolveSession marks unauthenticated when the envelope has no data', async () => {
    vi.stubGlobal(
      'fetch',
      vi.fn().mockResolvedValue(
        new Response(JSON.stringify({ success: true }), {
          status: 200,
          headers: { 'Content-Type': 'application/json' },
        })
      )
    )

    await useAppStore.getState().resolveSession()

    expect(useAppStore.getState().sessionState).toBe('unauthenticated')
    expect(useAppStore.getState().loginPage).toBe(true)
  })

  it('resolveSession marks unauthenticated on network failure', async () => {
    vi.stubGlobal('fetch', vi.fn().mockRejectedValue(new Error('network down')))

    await useAppStore.getState().resolveSession()

    expect(useAppStore.getState().sessionState).toBe('unauthenticated')
    expect(useAppStore.getState().loginPage).toBe(true)
  })

  it('login transitions to authenticated with the provided user', () => {
    const user = mapAuthUser(authEnvelope)
    useAppStore.getState().login(user)

    const state = useAppStore.getState()
    expect(state.sessionState).toBe('authenticated')
    expect(state.currentUser?.name).toBe('Test Doctor')
    expect(state.loginPage).toBe(false)
  })

  it('logout calls the Laravel logout endpoint and clears state', async () => {
    useAppStore.getState().login(mapAuthUser(authEnvelope))
    const fetchMock = vi.fn().mockResolvedValue(
      new Response(JSON.stringify({ success: true, data: null }), { status: 200 })
    )
    vi.stubGlobal('fetch', fetchMock)

    await useAppStore.getState().logout()

    expect(fetchMock).toHaveBeenCalledWith('/api/auth/logout', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      credentials: 'include',
    })
    const state = useAppStore.getState()
    expect(state.sessionState).toBe('unauthenticated')
    expect(state.currentUser).toBeNull()
    expect(state.loginPage).toBe(true)
  })

  it('logout clears state even when the network call fails', async () => {
    useAppStore.getState().login(mapAuthUser(authEnvelope))
    vi.stubGlobal('fetch', vi.fn().mockRejectedValue(new Error('network down')))

    await useAppStore.getState().logout()

    const state = useAppStore.getState()
    expect(state.sessionState).toBe('unauthenticated')
    expect(state.currentUser).toBeNull()
    expect(state.loginPage).toBe(true)
  })
})
