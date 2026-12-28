/* eslint-disable camelcase */
import { flushPromises } from '@vue/test-utils'
import { describe, expect, it } from 'vitest'
import MessengerPopupSidebar from '@/components/messenger/MessengerPopupSidebar.vue'
import { mountWithPlugins } from '../helpers'

const iconButtonStub = {
  template: '<button v-bind="$attrs"><slot /></button>',
}

const scrollbarStub = {
  template: '<div><slot /></div>',
}

const mountSidebar = (props = {}, stubs = {}) => mountWithPlugins(MessengerPopupSidebar, {
  mountOptions: {
    props: {
      conversations: [],
      currentUser: { id: 1, name: 'Me', user_name: 'me' },
      filterType: 'all',
      filterStatus: 'active',
      ...props,
    },
  },
  stubs: {
    AppTextField: true,
    IconBtn: iconButtonStub,
    PerfectScrollbar: scrollbarStub,
    ...stubs,
  },
})

const openConversationActions = async wrapper => {
  await wrapper.find('.chat-contact-actions-btn').trigger('click')
  await flushPromises()
}

const findMenuItem = (wrapper, text) => wrapper.findAll('.v-list-item')
  .find(item => item.text().includes(text))

describe('MessengerPopupSidebar filter pills', () => {
  it('shows the search field above the chat list without a Chats heading', () => {
    const { wrapper } = mountSidebar()

    expect(wrapper.text()).not.toContain('Chats')
    expect(wrapper.find('.chat-list-search-row').exists()).toBe(true)
    expect(wrapper.find('#messenger-search').exists()).toBe(true)
  })

  it('slides the segmented control indicator between filters', async () => {
    const { wrapper } = mountSidebar()
    const thumb = wrapper.find('.messenger-filter-thumb')

    expect(thumb.attributes('style')).toContain('translateX(0%)')

    await wrapper.setProps({ filterStatus: 'archived' })

    expect(thumb.attributes('style')).toContain('translateX(300%)')
  })

  it('renders All, Private, Groups and Archived as pill buttons and emits filter changes', async () => {
    const { wrapper } = mountSidebar()
    const buttons = wrapper.findAll('.messenger-filter-btn')

    expect(buttons).toHaveLength(4)
    expect(buttons.map(button => button.text())).toEqual(['All', 'Private', 'Groups', 'Archived'])
    expect(buttons.every(button => button.find('.v-icon').exists())).toBe(true)
    expect(wrapper.findAll('.v-chip')).toHaveLength(0)
    expect(wrapper.find('.chat-list-header .chat-list-add').exists()).toBe(true)
    expect(wrapper.find('.chat-filter-row .chat-list-add').exists()).toBe(false)
    expect(buttons[0].attributes('aria-pressed')).toBe('true')
    expect(buttons[3].attributes('aria-pressed')).toBe('false')

    await buttons[1].trigger('click')
    await buttons[3].trigger('click')

    expect(wrapper.emitted('update:filterType')?.[0]).toEqual(['dm'])
    expect(wrapper.emitted('update:filterStatus')?.[0]).toEqual(['archived'])
  })

  it('offers only new DM and group actions from the plus menu', async () => {
    const { wrapper } = mountSidebar()

    await wrapper.find('[aria-label="New conversation"]').trigger('click')
    await flushPromises()

    expect(wrapper.text()).toContain('New direct message')
    expect(wrapper.text()).toContain('New group')
    expect(wrapper.text()).not.toContain('Open AI Assistant')
  })
})

describe('MessengerPopupSidebar presence dots', () => {
  const now = new Date(2026, 10, 30, 12, 0, 0).getTime()
  const activityAt = minutesAgo => new Date(now - minutesAgo * 60_000).toISOString()

  it('renders green, blue, red and grey dots from presence details', () => {
    const conversations = [
      {
        id: 1,
        type: 'dm',
        title: 'Online',
        avatar_user: { id: 11, name: 'Online', presence_last_activity_at: activityAt(1) },
      },
      {
        id: 2,
        type: 'dm',
        title: 'Idle',
        avatar_user: { id: 12, name: 'Idle', presence_last_activity_at: activityAt(30) },
      },
      {
        id: 3,
        type: 'dm',
        title: 'Busy',
        avatar_user: {
          id: 13,
          name: 'Busy',
          presence_last_activity_at: activityAt(1),
          presence_selected_status: 'dnd',
        },
      },
      {
        id: 4,
        type: 'dm',
        title: 'Offline',
        avatar_user: { id: 14, name: 'Offline', presence_last_activity_at: new Date(2026, 10, 29, 20, 0, 0).toISOString() },
      },
    ]

    const { wrapper } = mountSidebar({ conversations, now })
    const badges = wrapper.findAll('.chat-contact .v-badge__badge')

    expect(badges).toHaveLength(4)
    expect(badges.map(badge => badge.classes().find(className => className.startsWith('bg-')))).toEqual([
      'bg-success',
      'bg-info',
      'bg-error',
      'bg-secondary',
    ])
  })
})

describe('MessengerPopupSidebar conversation actions', () => {
  const conversation = { id: 7, type: 'dm', title: 'Alice', status: 'active', is_pinned: false }

  it('shows an unread label matching the demo chat badge', () => {
    const { wrapper } = mountSidebar({ conversations: [{ ...conversation, unread_count: 3 }] })

    expect(wrapper.findAll('.v-badge__badge').some(badge => badge.text() === '3')).toBe(true)
  })

  it('uses an X icon for unpinning a pinned chat and keeps the pin beside the actions button', async () => {
    const { wrapper } = mountSidebar({
      conversations: [{ ...conversation, is_pinned: true }],
    })

    const actionRow = wrapper.find('.chat-contact-action-row')

    expect(actionRow.find('.v-icon.tabler-pin').exists()).toBe(true)
    expect(actionRow.find('.chat-contact-actions-btn').exists()).toBe(true)

    await openConversationActions(wrapper)

    const item = findMenuItem(wrapper, 'Unpin chat')

    expect(item).toBeTruthy()
    expect(item.find('.v-icon').classes()).toContain('tabler-x')
  })

  it('offers pin, archive and delete actions for a direct chat', async () => {
    const { wrapper } = mountSidebar({ conversations: [conversation] })

    await openConversationActions(wrapper)

    expect(findMenuItem(wrapper, 'Pin chat')).toBeTruthy()
    expect(findMenuItem(wrapper, 'Archive chat')).toBeTruthy()
    expect(findMenuItem(wrapper, 'Delete chat')).toBeTruthy()

    await findMenuItem(wrapper, 'Pin chat').trigger('click')
    await flushPromises()

    expect(wrapper.emitted('togglePin')?.[0]).toEqual([conversation])

    await openConversationActions(wrapper)
    await findMenuItem(wrapper, 'Archive chat').trigger('click')

    expect(wrapper.emitted('archive')?.[0]).toEqual([7])

    await openConversationActions(wrapper)
    await findMenuItem(wrapper, 'Delete chat').trigger('click')

    expect(wrapper.emitted('delete')?.[0]).toEqual([7])
  })

  it('offers restore instead of archive for an archived chat', async () => {
    const { wrapper } = mountSidebar({
      conversations: [{ ...conversation, status: 'archived' }],
      filterStatus: 'archived',
    })

    await openConversationActions(wrapper)

    expect(findMenuItem(wrapper, 'Restore chat')).toBeTruthy()
    expect(findMenuItem(wrapper, 'Archive chat')).toBeFalsy()

    await findMenuItem(wrapper, 'Restore chat').trigger('click')

    expect(wrapper.emitted('restore')?.[0]).toEqual([7])
  })

  it('hides destructive group actions from regular members', async () => {
    const { wrapper } = mountSidebar({
      conversations: [{ ...conversation, type: 'group', title: 'Team', can_manage: false }],
    })

    await openConversationActions(wrapper)

    expect(findMenuItem(wrapper, 'Pin chat')).toBeTruthy()
    expect(findMenuItem(wrapper, 'Archive chat')).toBeFalsy()
    expect(findMenuItem(wrapper, 'Delete chat')).toBeFalsy()
  })
})
