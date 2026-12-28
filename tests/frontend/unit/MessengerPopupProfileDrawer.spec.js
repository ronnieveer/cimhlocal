/* eslint-disable camelcase */
import { describe, expect, it } from 'vitest'
import MessengerPopupProfileDrawer from '@/components/messenger/MessengerPopupProfileDrawer.vue'
import { mountWithPlugins } from '../helpers'

const navigationDrawerStub = {
  props: ['modelValue', 'absolute', 'temporary', 'location', 'width', 'scrim'],
  template: '<div class="profile-drawer-stub" :data-location="location" :data-width="width"><slot /></div>',
}

describe('MessengerPopupProfileDrawer', () => {
  it('renders contact info in a right-side navigation drawer', () => {
    const { wrapper } = mountWithPlugins(MessengerPopupProfileDrawer, {
      mountOptions: {
        props: {
          modelValue: true,
          conversation: null,
          currentUser: { id: 1, name: 'Me' },
          currentUserId: 1,
        },
      },
      stubs: {
        IconBtn: true,
        PerfectScrollbar: { template: '<div><slot /></div>' },
        VNavigationDrawer: navigationDrawerStub,
      },
    })

    const drawer = wrapper.find('.profile-drawer-stub')

    expect(drawer.exists()).toBe(true)
    expect(drawer.attributes('data-location')).toBe('end')
    expect(drawer.attributes('data-width')).toBe('420')
    expect(wrapper.findComponent({ name: 'VDialog' }).exists()).toBe(false)
    expect(wrapper.text()).toContain('Contact info')
  })

  it('renders the group avatar and a clearly labelled member action', () => {
    const { wrapper } = mountWithPlugins(MessengerPopupProfileDrawer, {
      mountOptions: {
        props: {
          modelValue: true,
          canManage: true,
          conversation: {
            id: 4,
            type: 'group',
            title: 'Care team',
            avatar_url: 'https://example.test/group.png',
            participants: [
              { id: 1, user_id: 1, role: 'owner', status: 1, user: { id: 1, name: 'Owner', user_name: 'owner' } },
            ],
          },
          currentUser: { id: 1, name: 'Owner' },
          currentUserId: 1,
        },
      },
      stubs: {
        IconBtn: true,
        PerfectScrollbar: { template: '<div><slot /></div>' },
        VImg: {
          props: ['src', 'alt'],
          template: '<img class="avatar-img-stub" :src="src" :alt="alt">',
        },
        VNavigationDrawer: navigationDrawerStub,
      },
    })

    expect(wrapper.find('.avatar-img-stub').attributes('src')).toBe('https://example.test/group.png')
    expect(wrapper.text()).toContain('Add member')
  })
})
