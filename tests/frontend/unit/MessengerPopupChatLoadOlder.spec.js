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

describe('MessengerPopupChat load older messages', () => {
  beforeEach(() => {
    Object.assign(mocks.authStore, { user: { id: 1, name: 'Me' } })
    Object.assign(mocks.messengerStore, {
      enabled: false,
      loading: false,
      loadingMessages: false,
      hasMoreMessages: true,
      conversations: [],
      filteredConversations: [],
      messages: [{ id: 9, body: 'Newest loaded', created_at: '2026-11-29T09:00:00Z' }],
      selectedConversation: {
        id: 5,
        type: 'dm',
        title: 'Alice',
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
  })

  it('uses the oldest message id as the before cursor', async () => {
    const { wrapper } = mountWithPlugins(MessengerPopupChat, {
      mountOptions: { props: { ready: true } },
      stubs: {
        MessengerPopupSidebar: true,
        MessengerPopupComposer: true,
        MessengerPopupProfileDrawer: true,
        MessengerUserPicker: true,
        MessengerAttachmentPreview: true,
      },
    })

    const loadButton = wrapper.findAll('button').find(button => button.text() === 'Load older messages')

    expect(loadButton).toBeTruthy()

    await loadButton.trigger('click')
    await flushPromises()

    expect(mocks.messengerStore.loadMessages).toHaveBeenCalledWith({ before: 9 })
  })
})
