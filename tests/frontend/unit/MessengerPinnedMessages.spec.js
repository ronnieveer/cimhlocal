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

const mountChat = () => mountWithPlugins(MessengerPopupChat, {
  mountOptions: { props: { ready: true } },
  stubs: {
    MessengerPopupSidebar: true,
    MessengerPopupComposer: true,
    MessengerPopupProfileDrawer: true,
    MessengerUserPicker: true,
    MessengerAttachmentPreview: true,
  },
})

describe('MessengerPopupChat pinned messages', () => {
  beforeEach(() => {
    Element.prototype.scrollIntoView = vi.fn()

    Object.assign(mocks.authStore, { user: { id: 1, name: 'Me' } })
    Object.assign(mocks.messengerStore, {
      enabled: false,
      loading: false,
      loadingMessages: false,
      hasMoreMessages: false,
      conversations: [],
      filteredConversations: [],
      messages: [{ id: 10, body: 'Important note', sender: { id: 2, name: 'Alice' }, created_at: '2026-11-29T10:00:00Z' }],
      selectedConversation: {
        id: 5,
        type: 'dm',
        title: 'Alice',
        participants: [],
        pinned_message_id: 10,
        pinned_messages: [{
          id: 99,
          message_id: 10,
          message: { id: 10, body: 'Important note', sender: { id: 2, name: 'Alice' }, status: 1 },
        }],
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

  it('shows pinned messages above the thread and highlights the message when clicked', async () => {
    const { wrapper } = mountChat()

    expect(wrapper.text()).toContain('1 pinned')
    expect(wrapper.text()).toContain('Alice')
    expect(wrapper.text()).toContain('Important note')

    await wrapper.find('.pinned-message-item').trigger('click')

    expect(Element.prototype.scrollIntoView).toHaveBeenCalled()
    expect(wrapper.find('[data-message-id="10"]').classes()).toContain('chat-content--highlight')
  })

  it('loads older messages when the pinned message is not rendered yet', async () => {
    Object.assign(mocks.messengerStore, {
      hasMoreMessages: true,
      messages: [{ id: 9, body: 'Older note', created_at: '2026-11-29T09:00:00Z' }],
    })

    const { wrapper } = mountChat()

    await wrapper.find('.pinned-message-item').trigger('click')
    await flushPromises()

    expect(mocks.messengerStore.loadMessages).toHaveBeenCalledWith({ before: 9 })
    expect(Element.prototype.scrollIntoView).not.toHaveBeenCalled()
  })
})
