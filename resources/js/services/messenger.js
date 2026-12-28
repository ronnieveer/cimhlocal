/**
 * Messenger API service.
 * Uses the auto-imported `$api` (ofetch instance) so session cookies, XSRF,
 * and idempotency behavior match the rest of the app.
 *
 * Responses are normalized defensively because the backend may return
 * { data: ... } or raw payloads.
 */
const asArray = value => (Array.isArray(value) ? value : [])

const asObject = value => (value && typeof value === 'object' && !Array.isArray(value) ? value : {})

const pickData = (res, key) => {
  if (res == null)
    return null

  if (key && res.data && typeof res.data === 'object' && key in res.data)
    return res.data[key]

  if (key && key in res)
    return res[key]

  if (res.data !== undefined)
    return res.data

  return res
}

const normalizeList = (res, key) => {
  const value = pickData(res, key)

  if (Array.isArray(value))
    return value

  if (value && typeof value === 'object') {
    if (Array.isArray(value.data))
      return value.data
    if (key && Array.isArray(value[key]))
      return value[key]
  }

  return []
}

const normalizePagination = (res, key) => {
  const container = asObject(res)
  const dataContainer = asObject(container.data)
  const keyed = key ? asObject(dataContainer[key] ?? container[key]) : null
  const meta = container.meta ?? dataContainer.meta ?? keyed?.meta ?? null

  return meta && typeof meta === 'object' ? meta : null
}

const normalizeObject = (res, key) => {
  const value = pickData(res, key)

  return asObject(value)
}

const normalizeId = value => (value == null ? value : String(value))

const withQuery = (path, params = {}) => {
  const search = new URLSearchParams()

  Object.entries(params).forEach(([key, value]) => {
    if (value === undefined || value === null || value === '')
      return

    search.set(key, String(value))
  })

  const query = search.toString()

  return query ? `${path}?${query}` : path
}

export const messengerService = {
  normalizeId,

  async getConfig() {
    const res = await $api('/messenger/config')

    return normalizeObject(res, 'config')
  },

  async getUsers(params = {}) {
    const res = await $api(withQuery('/messenger/users', params))

    return {
      users: normalizeList(res, 'users'),
      meta: normalizePagination(res, 'users'),
    }
  },

  async getConversations(params = {}) {
    const res = await $api(withQuery('/messenger/conversations', params))

    return {
      conversations: normalizeList(res, 'conversations'),
      meta: normalizePagination(res, 'conversations'),
    }
  },

  async createDm(payload) {
    const res = await $api('/messenger/conversations/dm', { method: 'POST', body: payload })

    return normalizeObject(res, 'conversation')
  },

  async createGroup(payload) {
    const res = await $api('/messenger/conversations/groups', { method: 'POST', body: payload })

    return normalizeObject(res, 'conversation')
  },

  async createSaved() {
    const res = await $api('/messenger/conversations/saved', { method: 'POST' })

    return normalizeObject(res, 'conversation')
  },

  async createTicket(payload) {
    const res = await $api('/messenger/conversations/tickets', { method: 'POST', body: payload })

    return normalizeObject(res, 'conversation')
  },

  async getConversation(id) {
    const res = await $api(`/messenger/conversations/${id}`)

    return normalizeObject(res, 'conversation')
  },

  async updateConversation(id, payload) {
    const res = await $api(`/messenger/conversations/${id}`, { method: 'PATCH', body: payload })

    return normalizeObject(res, 'conversation')
  },

  getConversationAvatarUrl(id) {
    const base = import.meta.env.VITE_API_BASE_URL || '/api'

    return `${base}/messenger/conversations/${id}/avatar`
  },

  async uploadConversationAvatar(id, file) {
    const form = new FormData()

    form.append('avatar', file)

    const res = await $api(`/messenger/conversations/${id}/avatar`, { method: 'POST', body: form })

    return normalizeObject(res, 'conversation')
  },

  async archiveConversation(id) {
    const res = await $api(`/messenger/conversations/${id}/archive`, { method: 'POST' })

    return normalizeObject(res, 'conversation')
  },

  async restoreConversation(id) {
    const res = await $api(`/messenger/conversations/${id}/restore`, { method: 'POST' })

    return normalizeObject(res, 'conversation')
  },

  async deleteConversation(id) {
    return await $api(`/messenger/conversations/${id}`, { method: 'DELETE' })
  },

  async addParticipant(conversationId, payload) {
    const res = await $api(`/messenger/conversations/${conversationId}/participants`, { method: 'POST', body: payload })

    return normalizeObject(res, 'participant')
  },

  async updateParticipant(conversationId, participantId, payload) {
    const res = await $api(`/messenger/conversations/${conversationId}/participants/${participantId}`, {
      method: 'PATCH',
      body: payload,
    })

    return normalizeObject(res, 'participant')
  },

  async removeParticipant(conversationId, participantId) {
    return await $api(`/messenger/conversations/${conversationId}/participants/${participantId}`, { method: 'DELETE' })
  },

  async leaveConversation(conversationId) {
    return await $api(`/messenger/conversations/${conversationId}/leave`, { method: 'POST' })
  },

  async getMessages(conversationId, params = {}) {
    const res = await $api(withQuery(`/messenger/conversations/${conversationId}/messages`, params))

    return {
      messages: normalizeList(res, 'messages'),
      meta: normalizePagination(res, 'messages'),
    }
  },

  async sendMessage(conversationId, payload) {
    const res = await $api(`/messenger/conversations/${conversationId}/messages`, { method: 'POST', body: payload })

    return normalizeObject(res, 'message')
  },

  async editMessage(id, payload) {
    const res = await $api(`/messenger/messages/${id}`, { method: 'PUT', body: payload })

    return normalizeObject(res, 'message')
  },

  async deleteMessage(id) {
    const res = await $api(`/messenger/messages/${id}`, { method: 'DELETE' })

    return normalizeObject(res, 'message')
  },

  async forwardMessage(id, payload) {
    const res = await $api(`/messenger/messages/${id}/forward`, { method: 'POST', body: payload })

    return normalizeList(res, 'messages').length ? normalizeList(res, 'messages') : normalizeObject(res, 'message')
  },

  async reactToMessage(id, payload) {
    const res = await $api(`/messenger/messages/${id}/reactions`, { method: 'POST', body: payload })

    return normalizeObject(res, 'reaction')
  },

  async pinMessage(conversationId, payload) {
    const res = await $api(`/messenger/conversations/${conversationId}/pins`, { method: 'POST', body: payload })

    return normalizeObject(res, 'pin')
  },

  async unpinMessage(conversationId, messageId) {
    return await $api(`/messenger/conversations/${conversationId}/pins/${messageId}`, { method: 'DELETE' })
  },

  async getReadState(conversationId) {
    const res = await $api(`/messenger/conversations/${conversationId}/read`)

    return pickData(res, 'read') ?? res
  },

  async markRead(conversationId, payload) {
    const res = await $api(`/messenger/conversations/${conversationId}/read`, { method: 'POST', body: payload })

    return normalizeObject(res, 'read')
  },

  async typing(conversationId) {
    return await $api(`/messenger/conversations/${conversationId}/typing`, { method: 'POST' })
  },

  async uploadAttachment(conversationId, file) {
    const form = new FormData()

    form.append('conversation_id', String(conversationId))
    form.append('file', file)

    const res = await $api('/messenger/attachments', {
      method: 'POST',
      body: form,
    })

    return normalizeObject(res, 'attachment')
  },

  getAttachmentDownloadUrl(id) {
    const base = import.meta.env.VITE_API_BASE_URL || '/api'

    return `${base}/messenger/attachments/${id}/download`
  },

  async deleteAttachment(id) {
    return await $api(`/messenger/attachments/${id}`, { method: 'DELETE' })
  },

  async searchMessages(params = {}) {
    const res = await $api(withQuery('/messenger/search/messages', params))

    return {
      results: normalizeList(res, 'messages'),
      meta: normalizePagination(res, 'messages'),
    }
  },

  async searchAttachments(params = {}) {
    const res = await $api(withQuery('/messenger/search/attachments', params))

    return {
      results: normalizeList(res, 'attachments'),
      meta: normalizePagination(res, 'attachments'),
    }
  },

  async getNotifications(params = {}) {
    const res = await $api(withQuery('/messenger/notifications', params))

    return {
      notifications: normalizeList(res, 'notifications'),
      meta: normalizePagination(res, 'notifications'),
    }
  },

  async readNotification(id) {
    const res = await $api(`/messenger/notifications/${id}/read`, { method: 'POST' })

    return normalizeObject(res, 'notification')
  },

  async readAllNotifications() {
    return await $api('/messenger/notifications/read-all', { method: 'POST' })
  },

  async getPresence(userIds = []) {
    const query = asArray(userIds)
      .map(id => `user_ids[]=${encodeURIComponent(id)}`)
      .join('&')

    const res = await $api(`/messenger/presence${query ? `?${query}` : ''}`)

    return normalizeObject(res, 'data')
  },

  async pingPresence() {
    const res = await $api('/messenger/presence/ping', { method: 'POST' })

    return normalizeObject(res, 'data')
  },

  async getPreferences() {
    const res = await $api('/messenger/preferences')

    return normalizeObject(res, 'preferences')
  },

  async savePreferences(payload) {
    const res = await $api('/messenger/preferences', { method: 'PUT', body: payload })

    return normalizeObject(res, 'preferences')
  },
}
