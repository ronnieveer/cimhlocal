/* eslint-disable camelcase */
import { flushPromises } from '@vue/test-utils'
import { describe, expect, it, vi } from 'vitest'
import ChatComposerInput from '@core/components/ChatComposerInput.vue'
import MessengerPopupComposer from '@/components/messenger/MessengerPopupComposer.vue'
import { mountWithPlugins } from '../helpers'

const participants = [
  {
    id: 11,
    user_id: 2,
    role: 'member',
    user: { id: 2, name: 'Alice', user_name: 'alice', avatar_url: null },
  },
  {
    id: 12,
    user_id: 3,
    role: 'member',
    user: { id: 3, name: 'Bob', user_name: 'bob', avatar_url: null },
  },
]

const mountComposer = (props = {}) => mountWithPlugins(MessengerPopupComposer, {
  mountOptions: {
    props: {
      modelValue: '',
      conversation: { id: 5, type: 'group' },
      participants,
      currentUserId: 1,
      canManage: false,
      ...props,
    },
  },
})

describe('MessengerPopupComposer', () => {
  it('emits structured mentions for active group members', async () => {
    const { wrapper } = mountComposer({ modelValue: 'Hi @alice and @bob' })

    await wrapper.find('form').trigger('submit')

    const payload = wrapper.emitted('send')?.[0]?.[0]

    expect(payload.body).toBe('Hi @alice and @bob')
    expect(payload.mentions.map(mention => mention.user_id)).toEqual([2, 3])
  })

  it('sends when the in-field send button is clicked', async () => {
    const { wrapper } = mountComposer({ modelValue: 'Hi @alice' })

    await wrapper.find('[aria-label="Send message"]').trigger('click')

    expect(wrapper.emitted('send')?.[0]?.[0]).toMatchObject({
      body: 'Hi @alice',
    })
  })

  it('keeps @all hidden for regular members and never emits it', async () => {
    const { wrapper } = mountComposer({ modelValue: '@al' })

    await wrapper.find('textarea').trigger('keyup')
    expect(wrapper.text()).not.toContain('Everyone')

    await wrapper.find('form').trigger('submit')
    expect(wrapper.emitted('send')?.[0]?.[0].mentions.some(mention => mention.all)).toBe(false)
  })

  it('offers @all to group admins', async () => {
    const { wrapper } = mountComposer({ modelValue: '@', canManage: true })

    await wrapper.find('textarea').trigger('keyup')

    expect(wrapper.text()).toContain('Everyone (@all)')
  })

  it('uses the assistant-style inline input controls without audio or settings icons', async () => {
    const { wrapper } = mountComposer({ modelValue: 'hello' })

    expect(wrapper.find('.v-field__prepend-inner [aria-label="Add attachments"]').exists()).toBe(true)
    expect(wrapper.find('.v-field__append-inner [aria-label="Send message"]').exists()).toBe(true)
    expect(wrapper.findComponent(ChatComposerInput).props('maxRows')).toBe(4)
    expect(wrapper.find('[aria-label="Attach audio"]').exists()).toBe(false)
    expect(wrapper.find('[aria-label="Chat settings"]').exists()).toBe(false)

    await wrapper.find('[aria-label="Add attachments"]').trigger('click')

    expect(wrapper.text()).toContain('Image')
    expect(wrapper.text()).toContain('Document')
    expect(wrapper.text()).not.toContain('Audio')
  })

  it('highlights and autofocuses the input when a conversation is selected', async () => {
    const { wrapper } = mountComposer()
    const focusSpy = vi.spyOn(wrapper.find('textarea').element, 'focus')

    await wrapper.setProps({ conversation: { id: 6, type: 'dm' } })
    await flushPromises()

    expect(focusSpy).toHaveBeenCalled()
    expect(wrapper.find('.chat-composer-input').classes()).toContain('is-highlighted')
  })

  it('disables empty sends, sends on Enter, and leaves Shift+Enter as a newline', async () => {
    const empty = mountComposer({ modelValue: '   ' }).wrapper

    expect(empty.find('[aria-label="Send message"]').element.disabled).toBe(true)

    const { wrapper } = mountComposer({ modelValue: 'hello' })
    const textarea = wrapper.find('textarea')

    await textarea.trigger('keydown', { key: 'Enter', shiftKey: true })
    expect(wrapper.emitted('send')).toBeUndefined()

    await textarea.trigger('keydown', { key: 'Enter', shiftKey: false })
    expect(wrapper.emitted('send')).toBeTruthy()
  })
})
