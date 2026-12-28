const asObject = value => (value && typeof value === 'object' && !Array.isArray(value) ? value : {})

const toDate = value => {
  if (!value)
    return null

  const date = new Date(value)

  return Number.isNaN(date.getTime()) ? null : date
}

export const formatNotificationTime = (value, now = new Date()) => {
  const date = toDate(value)

  if (!date)
    return ''

  const seconds = Math.max(0, Math.floor((now.getTime() - date.getTime()) / 1000))

  if (seconds < 60)
    return 'Just now'

  const minutes = Math.floor(seconds / 60)

  if (minutes < 60)
    return `${minutes} min ago`

  const hours = Math.floor(minutes / 60)

  if (hours < 24)
    return `${hours} hr ago`

  const days = Math.floor(hours / 24)

  if (days < 7)
    return `${days} day${days === 1 ? '' : 's'} ago`

  return date.toLocaleDateString(undefined, {
    month: 'short',
    day: 'numeric',
    year: date.getFullYear() === now.getFullYear() ? undefined : 'numeric',
  })
}

const SYSTEM_TYPE_META = {
  task_assigned: { icon: 'tabler-clipboard-text', color: 'info' },
  task_completed: { icon: 'tabler-circle-check', color: 'success' },
  reminder: { icon: 'tabler-bell-ringing', color: 'warning' },
  activity: { icon: 'tabler-calendar-event', color: 'primary' },
  maintenance: { icon: 'tabler-tool', color: 'error' },
  system: { icon: 'tabler-info-circle', color: 'primary' },
}

export const presentSystemNotification = (raw, now = new Date()) => {
  const notification = asObject(raw)
  const type = String(notification.type || 'system').toLowerCase()
  const meta = SYSTEM_TYPE_META[type] ?? SYSTEM_TYPE_META.system

  return {
    id: notification.id == null ? null : String(notification.id),
    source: 'system',
    type,
    title: notification.title || 'System notification',
    subtitle: notification.message || '',
    icon: meta.icon,
    color: meta.color,
    time: formatNotificationTime(notification.created_at ?? notification.createdAt, now),
    isSeen: Boolean(notification.read_at ?? notification.readAt),
    actionUrl: notification.action_url ?? notification.actionUrl ?? null,
    createdAt: notification.created_at ?? notification.createdAt ?? null,
  }
}

export const presentChatNotification = (raw, now = new Date()) => {
  const notification = asObject(raw)
  const senderName = notification.sender_name || notification.sender?.name || 'a teammate'

  return {
    id: notification.id ?? notification.notification_id ?? null,
    source: 'chat',
    type: notification.type || 'message',
    title: `You got new message from ${senderName}`,
    subtitle: notification.message_preview || notification.conversation_title || '',
    text: senderName,
    color: 'primary',
    time: formatNotificationTime(notification.created_at, now),
    isSeen: Boolean(notification.read_at),
    conversationId: notification.conversation_id ?? null,
    messageId: notification.message_id ?? null,
    createdAt: notification.created_at ?? null,
  }
}
