const asArray = value => (Array.isArray(value) ? value : [])

const asObject = value => (value && typeof value === 'object' && !Array.isArray(value) ? value : {})

const extractList = res => {
  const container = asObject(res)

  if (Array.isArray(container.data))
    return container.data

  return asArray(container.notifications)
}

const extractMeta = res => {
  const container = asObject(res)

  return container.meta && typeof container.meta === 'object' ? container.meta : null
}

export const systemNotificationService = {
  async getNotifications(params = {}) {
    const query = new URLSearchParams()

    if (params.per_page)
      query.set('per_page', String(params.per_page))

    const res = await $api(`/notifications${query.size ? `?${query.toString()}` : ''}`)

    return {
      notifications: extractList(res),
      meta: extractMeta(res),
    }
  },

  async readNotification(id) {
    const res = await $api(`/notifications/${encodeURIComponent(id)}/read`, { method: 'POST' })

    return asObject(asObject(res).notification)
  },

  async unreadNotification(id) {
    const res = await $api(`/notifications/${encodeURIComponent(id)}/unread`, { method: 'POST' })

    return asObject(asObject(res).notification)
  },

  async readAllNotifications() {
    return await $api('/notifications/read-all', { method: 'POST' })
  },
}
