import { flushPromises } from '@vue/test-utils'
import { describe, expect, it, vi } from 'vitest'
import ChatComposerInput from '@core/components/ChatComposerInput.vue'
import { mountWithPlugins } from '../helpers'

const mountInput = (props = {}) => mountWithPlugins(ChatComposerInput, {
  mountOptions: {
    props: {
      modelValue: '',
      canSend: true,
      ...props,
    },
    slots: {
      prepend: '<button type="button" aria-label="Attach files" />',
    },
  },
})

describe('ChatComposerInput', () => {
  it('renders attachment and send controls inside the text field', () => {
    const { wrapper } = mountInput()

    expect(wrapper.find('.v-field__prepend-inner [aria-label="Attach files"]').exists()).toBe(true)
    expect(wrapper.find('.v-field__append-inner [aria-label="Send message"]').exists()).toBe(true)
  })

  it('emits submit when the in-field send button is clicked', async () => {
    const { wrapper } = mountInput({ modelValue: 'hello' })

    await wrapper.find('[aria-label="Send message"]').trigger('click')

    expect(wrapper.emitted('submit')).toHaveLength(1)
  })

  it('auto-grows up to four rows before scrolling', () => {
    const { wrapper } = mountInput()
    const field = wrapper.findComponent({ name: 'VTextarea' })

    expect(field.props('autoGrow')).toBe(true)
    expect(field.props('maxRows')).toBe(4)
  })

  it('focuses and highlights through its exposed focus method', async () => {
    const { wrapper } = mountInput()
    const focusSpy = vi.spyOn(wrapper.find('textarea').element, 'focus')

    await wrapper.vm.focus()
    await flushPromises()

    expect(focusSpy).toHaveBeenCalled()
    expect(wrapper.find('.chat-composer-input').classes()).toContain('is-highlighted')
  })
})
