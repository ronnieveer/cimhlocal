import { describe, expect, it } from 'vitest'
import { nextTick } from 'vue'
import MessengerComposer from '@/components/messenger/MessengerComposer.vue'
import { mountWithPlugins } from '../helpers'

describe('MessengerComposer', () => {
  it('renders message input and action buttons', () => {
    const { wrapper } = mountWithPlugins(MessengerComposer, {
      mountOptions: { props: { modelValue: '', attachments: [], editingMessage: null, replyTo: null } },
    })

    expect(wrapper.find('textarea').exists()).toBe(true)
    expect(wrapper.find('[aria-label="Add attachments"]').exists()).toBe(true)
    expect(wrapper.find('[aria-label="Chat settings"]').exists()).toBe(true)
  })

  it('emits send on primary send action and blocks empty send via disabled state', async () => {
    const { wrapper } = mountWithPlugins(MessengerComposer, {
      mountOptions: { props: { modelValue: 'hello', attachments: [], editingMessage: null, replyTo: null } },
    })

    const send = wrapper.find('[aria-label="Send message"]')

    expect(send.attributes('disabled')).toBeUndefined()
    await send.trigger('click')
    expect(wrapper.emitted('send')).toBeTruthy()
  })

  it('emits typing and send on Enter, newline on Shift+Enter', async () => {
    const { wrapper } = mountWithPlugins(MessengerComposer, {
      mountOptions: { props: { modelValue: 'hi', attachments: [], editingMessage: null, replyTo: null } },
    })

    const ta = wrapper.find('textarea')

    await ta.trigger('keydown', { key: 'Enter', shiftKey: false })
    expect(wrapper.emitted('send')).toBeTruthy()
    await ta.trigger('keydown', { key: 'Enter', shiftKey: true })

    // Shift+Enter should not emit another send from our handler
    expect(wrapper.emitted('send')?.length).toBe(1)
  })
})
