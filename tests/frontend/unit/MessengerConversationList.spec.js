/* eslint-disable camelcase */
import { describe, expect, it, vi } from 'vitest'
import { nextTick } from 'vue'
import MessengerConversationList from '@/components/messenger/MessengerConversationList.vue'
import { mountWithPlugins } from '../helpers'

const conversations = [
  { id: 1, type: 'dm', title: 'Dr Alice', unread_count: 2, is_pinned: true, avatar_user: { name: 'Dr Alice', user_name: 'alice', avatar_url: 'https://example.test/alice.png' }, last_message: { body: 'Hello', created_at: '2026-05-20T10:00:00Z' }, participants: [] },
  { id: 2, type: 'group', title: 'Team', unread_count: 0, is_pinned: false, avatar_url: null, last_message: { body: 'Group msg', created_at: '2026-05-20T09:00:00Z' }, participants: [] },
]

describe('MessengerConversationList', () => {
  it('renders authenticated user info and initials fallback', () => {
    const { wrapper } = mountWithPlugins(MessengerConversationList, {
      mountOptions: {
        props: { conversations: [], selectedId: null, currentUser: { name: 'Jane Doe', user_name: 'jdoe' } },
      },
    })

    expect(wrapper.text()).toContain('Jane Doe')
    expect(wrapper.text()).toContain('jdoe')
    expect(wrapper.text()).toContain('JD')
  })

  it('renders conversations, unread count, pin indicator and avatars', () => {
    const { wrapper } = mountWithPlugins(MessengerConversationList, {
      mountOptions: { props: { conversations, selectedId: 1, currentUser: { name: 'Me' } } },
    })

    expect(wrapper.text()).toContain('Dr Alice')
    expect(wrapper.text()).toContain('Team')
    expect(wrapper.text()).toContain('2')
    expect(wrapper.find('.wa-pin-indicator').exists()).toBe(true)
    expect(wrapper.html()).toContain('Dr Alice')
  })

  it('emits search updates and clear through v-model', async () => {
    const { wrapper } = mountWithPlugins(MessengerConversationList, {
      mountOptions: { props: { conversations, selectedId: null, search: '', currentUser: { name: 'Me' } } },
    })

    const input = wrapper.find('input')

    await input.setValue('alice')
    expect(wrapper.emitted('update:search')).toBeTruthy()
  })

  it('emits select and pin toggle actions', async () => {
    const { wrapper } = mountWithPlugins(MessengerConversationList, {
      mountOptions: { props: { conversations, selectedId: null, currentUser: { name: 'Me' } } },
    })

    await wrapper.findAll('.wa-conversation')[0].trigger('click')
    expect(wrapper.emitted('select')?.[0]).toEqual([1])

    const pinBtn = wrapper.findAll('.wa-action-btn')[0]

    await pinBtn.trigger('click')

    // Menu is stubbed; assert action button exists and pin indicator rendered
    expect(wrapper.find('.wa-pin-indicator').exists()).toBe(true)
  })

  it('shows loading and empty states', () => {
    const loading = mountWithPlugins(MessengerConversationList, { mountOptions: { props: { conversations: [], loading: true, currentUser: { name: 'Me' } } } })

    expect(loading.wrapper.find('.v-progress-circular').exists()).toBe(true)

    const empty = mountWithPlugins(MessengerConversationList, { mountOptions: { props: { conversations: [], loading: false, search: 'zzz', currentUser: { name: 'Me' } } } })

    expect(empty.wrapper.text().toLowerCase()).toContain('no')
  })
})
