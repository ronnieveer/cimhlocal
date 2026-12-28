const asArray = value => (Array.isArray(value) ? value : [])
const toId = value => (value == null ? null : String(value))

const IDLE_AFTER_MS = 20 * 60 * 1000
const BUSY_STATUSES = ['busy', 'dnd', 'do_not_disturb']

export const PRESENCE_COLORS = {
  online: 'success',
  idle: 'info',
  busy: 'error',
  offline: 'secondary',
}

export const PRESENCE_LABELS = {
  online: 'Online',
  idle: 'Idle',
  busy: 'Do not disturb',
  offline: 'Offline',
}

const normalizeStatus = value => {
  const status = String(value ?? '').toLowerCase()

  if (BUSY_STATUSES.includes(status))
    return 'busy'

  if (['online', 'idle', 'offline'].includes(status))
    return status

  return null
}

export const resolvePresenceStatus = ({
  user = null,
  presence = null,
  onlineUserIds = [],
  now = Date.now(),
} = {}) => {
  const source = typeof user === 'object' && user !== null ? user : {}
  const selected = normalizeStatus(source.presence_selected_status ?? source.selected_status)
  const reported = normalizeStatus(presence ?? source.presence)
  const isBusy = selected === 'busy' || reported === 'busy'
  const reportedOffline = reported === 'offline'
  const rawActivity = source.presence_last_activity_at ?? source.last_activity_at ?? null
  const activity = rawActivity ? new Date(rawActivity).getTime() : null

  if (activity !== null && Number.isFinite(activity)) {
    const today = new Date(now)

    today.setHours(0, 0, 0, 0)

    if (reportedOffline || activity < today.getTime())
      return 'offline'

    if (isBusy)
      return 'busy'

    return activity >= now - IDLE_AFTER_MS ? 'online' : 'idle'
  }

  if (reportedOffline)
    return 'offline'

  if (isBusy)
    return 'busy'

  if (reported)
    return reported

  const id = toId(source.id)
  if (id && asArray(onlineUserIds).map(toId).includes(id))
    return 'online'

  return 'offline'
}

export const presenceColor = status => PRESENCE_COLORS[status] || PRESENCE_COLORS.offline
export const presenceLabel = status => PRESENCE_LABELS[status] || PRESENCE_LABELS.offline
