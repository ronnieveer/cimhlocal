/* eslint-disable camelcase */
import { describe, expect, it } from 'vitest'
import {
  presenceColor,
  resolvePresenceStatus,
} from '@/utils/messengerPresence'

const now = new Date(2026, 10, 30, 12, 0, 0).getTime()

const activityAt = minutesAgo => new Date(now - minutesAgo * 60_000).toISOString()

describe('messengerPresence', () => {
  it('uses green for an active logged-in member', () => {
    const status = resolvePresenceStatus({
      user: { id: 1, presence_last_activity_at: activityAt(2) },
      now,
    })

    expect(status).toBe('online')
    expect(presenceColor(status)).toBe('success')
  })

  it('uses blue when the member has been idle for more than 20 minutes', () => {
    const status = resolvePresenceStatus({
      user: { id: 1, presence_last_activity_at: activityAt(25) },
      now,
    })

    expect(status).toBe('idle')
    expect(presenceColor(status)).toBe('info')
  })

  it('uses grey when the member has not been active today', () => {
    const status = resolvePresenceStatus({
      user: { id: 1, presence_last_activity_at: new Date(2026, 10, 29, 23, 59, 0).toISOString() },
      now,
    })

    expect(status).toBe('offline')
    expect(presenceColor(status)).toBe('secondary')
  })

  it('uses red for busy or DND even when the member is otherwise active', () => {
    const status = resolvePresenceStatus({
      user: {
        id: 1,
        presence_last_activity_at: activityAt(1),
        presence_selected_status: 'dnd',
      },
      now,
    })

    expect(status).toBe('busy')
    expect(presenceColor(status)).toBe('error')
  })

  it('uses grey when an inactive member still has a busy preference', () => {
    const status = resolvePresenceStatus({
      user: {
        id: 1,
        presence: 'offline',
        presence_last_activity_at: activityAt(1),
        presence_selected_status: 'dnd',
      },
      now,
    })

    expect(status).toBe('offline')
    expect(presenceColor(status)).toBe('secondary')
  })

  it('falls back to live presence channel membership when timestamps are unavailable', () => {
    expect(resolvePresenceStatus({ user: { id: 7 }, onlineUserIds: [7], now })).toBe('online')
    expect(resolvePresenceStatus({ user: { id: 8 }, onlineUserIds: [7], now })).toBe('offline')
  })
})
