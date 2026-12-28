/* eslint-disable camelcase */
import { flushPromises } from '@vue/test-utils'
import { beforeEach, describe, expect, it, vi } from 'vitest'
import MessengerPopupChat from '@/components/messenger/MessengerPopupChat.vue'
import { mountWithPlugins } from '../helpers'

const mocks = vi.hoisted(() => ({
  messengerStore: {},
  authStore: {},
}))

vi.mock('@/stores/messenger', () => ({ useMessengerStore: () => mocks.messengerStore }))
vi.mock('@/stores/auth', () => ({ useAuthStore: () => mocks.authStore }))
vi.mock('@/services/messenger', () => ({
  messengerService: { getAttachmentDownloadUrl: vi.fn() },
}))

const mountGroupChat = sender => {
  Object.assign(mocks.authStore, { user: { id: 1, name: 'Me' } })
  Object.assign(mocks.messengerStore, {
    enabled: false,
    loading: false,
    loadingMessages: false,
    hasMoreMessages: false,
    conversations: [],
    filteredConversations: [],
    messages: [{
      id: 9,
      body: 'Good morning',
      created_at: '2026-11-29T09:00:00Z',
      sender,
    }],
    selectedConversation: {
      id: 4,
      type: 'group',
      title: 'asdasds',
      participants: [],
      pinned_messages: [],
    },
    filters: { type: 'all', status: 'active', search: '' },
    onlineUsers: [],
    typingUsers: {},
    preferences: {},
    editingMessage: null,
    replyTo: null,
    connectRealtime: vi.fn(),
    disconnectRealtime: vi.fn(),
    loadMessages: vi.fn(async () => []),
  })

  return mountWithPlugins(MessengerPopupChat, {
    mountOptions: { props: { ready: true } },
    stubs: {
      MessengerPopupSidebar: true,
      MessengerPopupComposer: true,
      MessengerPopupProfileDrawer: true,
      MessengerUserPicker: true,
      MessengerAttachmentPreview: true,
    },
  }).wrapper
}

describe('MessengerPopupChat group sender avatars', () => {
  beforeEach(() => {
    vi.clearAllMocks()
  })

  it('renders the sender initial inside a visible tonal avatar', async () => {
    const wrapper = mountGroupChat({ id: 2, name: 'Rohan Veer', avatar_url: null })

    await flushPromises()

    const avatar = wrapper.find('.chat-avatar .v-avatar')

    expect(avatar.exists()).toBe(true)
    expect(avatar.text()).toBe('R')
    expect(avatar.classes()).toContain('v-avatar--variant-tonal')
    expect(avatar.classes()).toContain('text-primary')
  })

  it('renders the sender profile image when one is available', async () => {
    const wrapper = mountGroupChat({ id: 2, name: 'Rohan Veer', avatar_url: 'https://example.test/rohan.png' })

    await flushPromises()

    const image = wrapper.find('.chat-avatar .v-img')

    expect(image.exists()).toBe(true)
    expect(wrapper.findComponent({ name: 'VImg' }).props('src')).toBe('https://example.test/rohan.png')
  })
})
