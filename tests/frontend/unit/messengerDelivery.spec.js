/* eslint-disable camelcase */
import { describe, expect, it } from 'vitest'
import { resolveMessageDelivery } from '@/utils/messengerDelivery'

const conversation = {
  id: 4,
  type: 'dm',
  participants: [
    { user_id: 1, role: 'owner', status: 1 },
    { user_id: 2, role: 'member', status: 1 },
  ],
  read_receipts: [],
}

const message = { id: 12, sender_user_id: 1 }

const resolve = overrides => resolveMessageDelivery({
  message,
  conversation,
  currentUserId: 1,
  onlineUserIds: [],
  ...overrides,
})

describe('resolveMessageDelivery', () => {
  it('shows one blue tick when the recipient is offline', () => {
    expect(resolve()).toEqual({ icon: 'tabler-check', color: '#1E88E5', label: 'Sent' })
  })

  it('shows two blue ticks when the recipient is online', () => {
    expect(resolve({ onlineUserIds: ['2'] })).toEqual({
      icon: 'tabler-checks',
      color: '#1E88E5',
      label: 'Delivered',
    })
  })

  it('shows two green ticks once the recipient has read the message', () => {
    const seenConversation = {
      ...conversation,
      read_receipts: [{ user_id: '2', last_read_message_id: '12' }],
    }

    expect(resolve({ conversation: seenConversation, onlineUserIds: ['2'] })).toEqual({
      icon: 'tabler-checks',
      color: '#28C76F',
      label: 'Seen',
    })
  })

  it('does not show ticks for incoming messages', () => {
    expect(resolve({ message: { id: 12, sender_user_id: 2 }, currentUserId: 1 })).toBeNull()
  })

  it('does not mark an optimistic message as seen', () => {
    const seenConversation = {
      ...conversation,
      read_receipts: [{ user_id: '2', last_read_message_id: '999' }],
    }

    expect(resolve({
      conversation: seenConversation,
      message: { id: 'msg_pending', sender_user_id: 1 },
    }).label).toBe('Sent')
  })

  it('waits for every active group member before showing green ticks', () => {
    const group = {
      ...conversation,
      type: 'group',
      participants: [
        { user_id: 1, status: 1 },
        { user_id: 2, status: 1 },
        { user_id: 3, status: 1 },
      ],
      read_receipts: [{ user_id: '2', last_read_message_id: '12' }],
    }

    expect(resolve({ conversation: group }).label).toBe('Sent')

    group.read_receipts.push({ user_id: '3', last_read_message_id: '12' })
    expect(resolve({ conversation: group }).label).toBe('Seen')
  })
})
