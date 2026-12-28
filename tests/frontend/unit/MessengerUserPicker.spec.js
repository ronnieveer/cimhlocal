import { describe, expect, it } from 'vitest'
import MessengerUserPicker from '@/components/messenger/MessengerUserPicker.vue'
import { mountWithPlugins } from '../helpers'

const dialogStub = {
  props: ['modelValue', 'maxWidth', 'scrim'],
  template: '<div class="picker-dialog-stub"><slot /></div>',
}

describe('MessengerUserPicker', () => {
  it('emits the participant role when adding members', async () => {
    const { wrapper } = mountWithPlugins(MessengerUserPicker, {
      mountOptions: {
        props: {
          modelValue: true,
          mode: 'participants',
          users: [{ id: 2, name: 'Alice', email: 'alice@test.com' }],
        },
      },
      stubs: {
        VDialog: dialogStub,
      },
    })

    wrapper.vm.selectedUserIds = ['2']
    await wrapper.vm.$nextTick()
    wrapper.vm.submit()

    expect(wrapper.emitted('submit')?.[0]?.[0]).toEqual({
      userIds: [2],
      title: '',
      role: 'member',
    })
  })
})
