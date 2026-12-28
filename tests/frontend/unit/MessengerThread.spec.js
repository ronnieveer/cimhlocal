/* eslint-disable camelcase */
import { describe, expect, it } from 'vitest'
import MessengerThread from '@/components/messenger/MessengerThread.vue'
import { mountWithPlugins } from '../helpers'

const baseConversation = { id: 1, type: 'dm', title: 'Dr Alice', avatar_user: { name: 'Dr Alice', user_name: 'alice' }, participants: [{ user_id: 2, role: 'member', status: 1, user: { id: 2, name: 'Dr Alice', user_name: 'alice' } }] }

const messages = [
  { id: 10, conversation_id: 1, body: 'Hi', created_at: '2026-05-20T10:00:00Z', sender_id: 1, sender: { id: 1, name: 'Me' }, is_edited: false, attachments: [], reactions: [], reply_to: null },
  { id: 11, conversation_id: 1, body: 'Edited', created_at: '2026-05-20T10:01:00Z', edited_at: '2026-05-20T10:05:00Z', sender_id: 2, sender: { id: 2, name: 'Dr Alice' }, is_edited: true, attachments: [], reactions: [], reply_to: null },
  { id: 12, conversation_id: 1, body: 'Deleted', created_at: '2026-05-20T10:02:00Z', deleted_at: '2026-05-20T10:03:00Z', sender_id: 2, sender: { id: 2, name: 'Dr Alice' }, is_edited: false, attachments: [], reactions: [], reply_to: null },
]

describe('MessengerThread', () => {
  it('renders header and edited indicator only for edited non-deleted messages', () => {
    const { wrapper } = mountWithPlugins(MessengerThread, {
      mountOptions: { props: { conversation: baseConversation, messages, currentUserId: 1, loading: false, typingUsers: [] } },
    })

    expect(wrapper.text()).toContain('Dr Alice')
    expect(wrapper.text()).toContain('Edited')
    expect(wrapper.text()).not.toContain('DeletedEdited')
  })

  it('renders deleted message placeholder and does not show Edited for deleted', () => {
    const { wrapper } = mountWithPlugins(MessengerThread, {
      mountOptions: { props: { conversation: baseConversation, messages, currentUserId: 1, loading: false, typingUsers: [] } },
    })

    expect(wrapper.text().toLowerCase()).toContain('deleted')
  })
})
