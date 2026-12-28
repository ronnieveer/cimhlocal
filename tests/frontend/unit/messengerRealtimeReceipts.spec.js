/* eslint-disable camelcase */
import { beforeEach, describe, expect, it, vi } from 'vitest'
import { createPinia, setActivePinia } from 'pinia'
import { useAuthStore } from '@/stores/auth'
import { useMessengerStore } from '@/stores/messenger'
import { useMessengerEcho } from '@/composables/useMessengerEcho'

const setup = () => {
  const pinia = createPinia()

  setActivePinia(pinia)

  const auth = useAuthStore()

  auth.user = { id: 1, name: 'Me', user_name: 'me' }

  const store = useMessengerStore()

  store.conversations = [{ id: '7', type: 'dm', status: 'active', unread_count: 0, read_receipts: {} }]
  store.selectedConversation = null
  store.unreadTotal = 0

  return { store }
}

describe('messenger realtime receipts', () => {
  beforeEach(() => {
    useMessengerEcho().disconnect()
    delete window.Echo
  })

  it('adds an unread label for incoming messages but not for own messages', () => {
    const { store } = setup()

    store.handleRealtime('message.created', {
      message: { id: 11, conversation_id: 7, sender_user_id: 2, sender: { id: 2 } },
    })
    expect(store.unreadFor('7')).toBe(1)

    store.handleRealtime('message.created', {
      message: { id: 12, conversation_id: 7, sender_user_id: 1, sender: { id: 1 } },
    })
    expect(store.unreadFor('7')).toBe(1)
  })

  it('does not increment unread while the conversation is open', () => {
    const { store } = setup()

    store.selectedConversation = store.conversations[0]

    store.handleRealtime('message.created', {
      message: { id: 11, conversation_id: 7, sender_user_id: 2, sender: { id: 2 } },
    })

    expect(store.unreadFor('7')).toBe(0)
  })

  it('clears the unread label when the current user reads the conversation', () => {
    const { store } = setup()

    store.conversations[0].unread_count = 4
    store.unreadTotal = 4

    store.handleRealtime('read.updated', {
      conversation_id: 7,
      user_id: 1,
      last_read_message_id: 11,
    })

    expect(store.unreadFor('7')).toBe(0)
    expect(store.unreadTotal).toBe(0)
  })

  it('stores another user’s read position for delivery ticks', () => {
    const { store } = setup()

    store.handleRealtime('read.updated', {
      conversation_id: 7,
      user_id: 2,
      last_read_message_id: 11,
      last_read_at: '2026-11-30T12:00:00.000Z',
    })

    expect(store.conversations[0].read_receipts['2'].last_read_message_id).toBe('11')
  })

  it('routes ReadStateUpdated events from the user channel to the store', () => {
    const listeners = {}

    const channel = {
      name: 'private-user.1',
      listen: vi.fn((event, callback) => {
        listeners[event] = callback

        return channel
      }),
    }

    window.Echo = {
      private: vi.fn(() => channel),
      leave: vi.fn(),
      join: vi.fn(() => channel),
      connector: null,
    }

    const onEvent = vi.fn()
    const echo = useMessengerEcho()

    echo.subscribeUser(1, { onEvent })

    const readListener = Object.entries(listeners)
      .find(([event]) => event.endsWith('ReadStateUpdated'))?.[1]

    readListener({
      conversation_id: 7,
      user_id: 2,
      last_read_message_id: 11,
    })

    expect(onEvent).toHaveBeenCalledWith('read.updated', {
      conversation_id: 7,
      user_id: 2,
      last_read_message_id: 11,
    })

    const replacementHandler = vi.fn()

    echo.subscribeUser(1, { onEvent: replacementHandler })

    expect(window.Echo.private).toHaveBeenCalledTimes(1)

    readListener({ conversation_id: 7, user_id: 2, last_read_message_id: 12 })
    expect(replacementHandler).toHaveBeenCalledWith('read.updated', {
      conversation_id: 7,
      user_id: 2,
      last_read_message_id: 12,
    })

    echo.disconnect()
  })
})
