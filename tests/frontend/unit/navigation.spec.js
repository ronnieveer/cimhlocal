import { describe, expect, it, vi } from 'vitest'

const mocks = vi.hoisted(() => {
  const routeNames = new Set([
    'dashboard',
    'acl-users',
    'masters-bank',
    'patients-list',
  ])

  return {
    router: {
      hasRoute: name => routeNames.has(name),
      resolve: location => ({ name: location.name }),
    },
  }
})

vi.mock('@/plugins/1.router', () => ({ router: mocks.router }))

const { buildNavigationItems } = await import('@/utils/navigation')
const { expandAbilityRules, routeForLegacyAction } = await import('@/utils/menuRoutes')

describe('legacy menu navigation', () => {
  it('keeps child links on a top-level group that also has a legacy action', () => {
    const items = buildNavigationItems([{
      menuID: 2,
      menuName: 'Masters',
      hrefAction: 'userMasterForm',
      children: [
        {
          menuID: 5,
          menuName: 'User Master',
          hrefAction: 'userMasterForm',
          children: [{ formID: 1, formName: 'usermasterform' }],
        },
        {
          menuID: 56,
          menuName: 'Bank Master',
          hrefAction: 'bankmasterform',
          children: [{ formID: 2, formName: 'banktransaction' }],
        },
      ],
    }])

    expect(items).toHaveLength(1)
    expect(items[0]).toMatchObject({ title: 'Masters' })
    expect(items[0].children).toEqual([
      { title: 'User Master', action: 'read', subject: 'acl-users', to: 'acl-users' },
      { title: 'Bank Master', action: 'read', subject: 'masters-bank', to: 'masters-bank' },
    ])
  })

  it('resolves known legacy actions to real route names', () => {
    expect(routeForLegacyAction(' BankMasterForm ')).toBe('masters-bank')
    expect(routeForLegacyAction('banktransaction')).toBe('masters-bank')
    expect(routeForLegacyAction('patientdischargeintimationform')).toBe('patients-admission')
    expect(routeForLegacyAction('patientadmdischargereportform')).toBe('reports')
    expect(buildNavigationItems([{ menuName: 'Bank Master', hrefAction: 'bankmasterform' }])[0])
      .toMatchObject({ title: 'Bank Master', to: 'masters-bank', disable: false })
  })

  it('marks legacy actions without a Vue page as disabled instead of emitting a dead link', () => {
    expect(buildNavigationItems([{ menuName: 'Backup Master', hrefAction: 'backupform' }])[0])
      .toMatchObject({ title: 'Backup Master', disable: true })
  })

  it('aliases legacy authorization subjects to the route names used by page guards', () => {
    expect(expandAbilityRules([
      { action: 'read', subject: 'bankmasterform' },
      { action: 'read', subject: 'banktransaction' },
      { action: 'manage', subject: 'all' },
    ])).toEqual([
      { action: 'read', subject: 'bankmasterform' },
      { action: 'read', subject: 'masters-bank' },
      { action: 'read', subject: 'banktransaction' },
      { action: 'manage', subject: 'all' },
    ])
  })
})
