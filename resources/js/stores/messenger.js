/* eslint-disable camelcase */
import { defineStore } from 'pinia'
import { messengerService } from '@/services/messenger'
import { useAuthStore } from '@/stores/auth'
import { useToast } from '@/composables/useToast'
import { useMessengerEcho } from '@/composables/useMessengerEcho'
import { normalizeDeliveryReceipts } from '@/utils/messengerDelivery'
import { resolvePresenceStatus } from '@/utils/messengerPresence'

const toId = value => (value == null ? null : String(value))
const asArray = value => (Array.isArray(value) ? value : [])
const asObject = value => (value && typeof value === 'object' && !Array.isArray(value) ? value : {})

const fallbackUuid = () => `msg_${Date.now()}_${Math.random().toString(16).slice(2)}`

const createClientRequestId = () => {
  try {
    return crypto.randomUUID?.() ?? fallbackUuid()
  }
  catch {
    return fallbackUuid()
  }
}

const normalizeConversation = raw => {
  const conversation = asObject(raw)
  const id = toId(conversation.id ?? conversation.conversation_id)

  return {
    ...conversation,
    id,
    type: conversation.type ?? 'dm',
    status: conversation.status ?? 'active',
    title: conversation.title ?? conversation.name ?? 'Conversation',
    participants: asArray(conversation.participants),
    read_receipts: normalizeDeliveryReceipts(conversation.read_receipts),
    // eslint-disable-next-line camelcase
    last_message: conversation.last_message ? normalizeMessage(conversation.last_message) : null,
    // eslint-disable-next-line camelcase
    unread_count: Number(conversation.unread_count ?? 0),
    is_pinned: Boolean(conversation.is_pinned ?? false),
    pinned_message_id: toId(conversation.pinned_message_id ?? null),
    pinned_messages: asArray(conversation.pinned_messages),
    wallpaper: conversation.wallpaper ?? null,
    group_wallpaper: conversation.group_wallpaper ?? null,
    bubble_color: conversation.bubble_color ?? null,
    description: conversation.description ?? '',
    avatar_url: conversation.avatar_url ?? null,
    owner_user_id: toId(conversation.owner_user_id ?? null),
    role: conversation.role ?? null,
    permissions: asObject(conversation.permissions),
    // eslint-disable-next-line camelcase
    participant_count: Number(conversation.participant_count ?? asArray(conversation.participants).length),
    // eslint-disable-next-line camelcase
    message_retention_days: conversation.message_retention_days ?? null,
    avatar_user: asObject(conversation.avatar_user),
    // eslint-disable-next-line camelcase
    updated_at: conversation.updated_at ?? conversation.last_message_at ?? conversation.created_at ?? null,
  }
}

const normalizeMessage = raw => {
  const message = asObject(raw)
  const id = toId(message.id ?? message.message_id)
  const sender = asObject(message.sender)

  return {
    ...message,
    id,
    // eslint-disable-next-line camelcase
    conversation_id: toId(message.conversation_id ?? message.conversationId),
    type: message.type ?? (message.is_system ? 'system' : 'user'),
    // eslint-disable-next-line camelcase
    is_system: Boolean(message.is_system ?? message.type === 'system'),
    metadata: asObject(message.metadata),
    body: message.body ?? message.content ?? '',
    sender: {
      ...sender,
      id: toId(sender.id ?? message.sender_id),
      name: sender.name ?? sender.full_name ?? sender.email ?? 'Unknown',
      user_name: sender.user_name ?? sender.username ?? null,
      avatar_url: sender.avatar_url ?? sender.avatar ?? null,
    },
    attachments: asArray(message.attachments),
    reactions: asArray(message.reactions),
    // eslint-disable-next-line camelcase
    created_at: message.created_at ?? message.createdDateTime ?? null,
    // eslint-disable-next-line camelcase
    updated_at: message.updated_at ?? message.modifiedDateTime ?? null,
    edited_at: message.edited_at ?? null,
    is_edited: Boolean(message.is_edited ?? (message.edited_at && !message.deleted_at)),
    // eslint-disable-next-line camelcase
    deleted_at: message.deleted_at ?? null,
    // eslint-disable-next-line camelcase
    client_request_id: message.client_request_id ?? null,
    mentions: asArray(message.mentions),
    mentions_all: Boolean(message.mentions_all ?? asArray(message.mentions).some(mention => mention?.all)),
  }
}

const normalizeNotification = raw => {
  const notification = asObject(raw)

  return {
    ...notification,
    id: toId(notification.id ?? notification.notification_id),
    // eslint-disable-next-line camelcase
    read_at: notification.read_at ?? null,
    // eslint-disable-next-line camelcase
    created_at: notification.created_at ?? null,
    data: asObject(notification.data),
  }
}

const normalizePresenceDetails = user => {
  const source = asObject(user)
  const id = toId(source.user_id ?? source.id)
  if (!id)
    return null

  return {
    id,
    status: String(source.status ?? source.presence ?? 'offline').toLowerCase(),
    presence_last_activity_at: source.presence_last_activity_at ?? source.last_activity_at ?? null,
    presence_selected_status: source.presence_selected_status ?? source.selected_status ?? null,
  }
}

const collectPresenceDetails = sources => asArray(sources).reduce((result, source) => {
  const details = normalizePresenceDetails(source)
  if (details)
    result[details.id] = details

  return result
}, {})

const presenceDetailsFromConversation = conversation => ({
  ...collectPresenceDetails([conversation?.avatar_user]),
  ...collectPresenceDetails(asArray(conversation?.participants).map(participant => participant?.user)),
})

const sortByUpdatedDesc = (a, b) => {
  const aTime = new Date(a?.updated_at || a?.last_message?.created_at || 0).getTime()
  const bTime = new Date(b?.updated_at || b?.last_message?.created_at || 0).getTime()

  return bTime - aTime
}

export const useMessengerStore = defineStore('messenger', {
  state: () => ({
    enabled: false,
    loading: false,
    loadingMessages: false,
    searching: false,
    sending: false,
    sendingMessage: false,
    conversations: [],
    selectedConversation: null,
    messages: [],
    users: [],
    notifications: [],
    unreadTotal: 0,
    searchResults: { messages: [], attachments: [] },
    typingUsers: {},
    onlineUsers: [],
    presence: {},
    currentPresence: 'offline',
    currentPresenceDetails: {},
    presenceNow: Date.now(),
    error: null,
    config: {},
    hasMoreMessages: false,
    pendingAttachmentIds: [],
    composerText: '',
    replyTo: null,
    editingMessage: null,
    filters: { type: 'all', status: 'active', search: '' },
    preferences: {},
    _typingTimers: {},
    _echoBound: false,
    _activeConversationId: null,
    _conversationsLoaded: false,
    _searchTimer: null,
    _refreshTimer: null,
    _presenceTimer: null,
    _presenceActivityHandlers: null,
    _lastUserActivityAt: 0,
  }),

  getters: {
    activeConversation: state => state.selectedConversation,
    sortedConversations: state => [...asArray(state.conversations)].sort((a, b) => {
      if (Boolean(a.is_pinned) !== Boolean(b.is_pinned))
        return a.is_pinned ? -1 : 1

      return sortByUpdatedDesc(a, b)
    }),

    /**
     * Tabs and search are applied client-side so switching All / Private /
     * Groups never waits on a network round trip. The backend filters remain
     * available for pagination and are still used for archived reloads.
     */
    filteredConversations: state => {
      const type = state.filters.type || 'all'
      const status = state.filters.status || 'active'
      const query = String(state.filters.search || '').trim().toLowerCase()

      return [...asArray(state.conversations)]
        .filter(conversation => {
          const conversationType = conversation.type === 'dm' ? 'dm' : conversation.type
          const matchesType = type === 'all' || conversationType === type
          const conversationStatus = String(conversation.status ?? 'active')

          const matchesStatus = status === 'archived'
            ? conversationStatus === 'archived' || conversationStatus === '2'
            : conversationStatus === 'active' || conversationStatus === '1'

          if (!matchesType || !matchesStatus)
            return false

          if (!query)
            return true

          const haystack = [
            conversation.title,
            conversation.last_message?.body,
            conversation.avatar_user?.name,
            conversation.avatar_user?.user_name,
            ...asArray(conversation.participants).map(participant => participant?.user?.name || participant?.name),
          ]
            .filter(Boolean)
            .join(' ')
            .toLowerCase()

          return haystack.includes(query)
        })
        .sort((a, b) => {
          if (Boolean(a.is_pinned) !== Boolean(b.is_pinned))
            return a.is_pinned ? -1 : 1

          return sortByUpdatedDesc(a, b)
        })
    },
    canWrite: state => {
      const conversation = state.selectedConversation
      if (!conversation)
        return false

      const config = asObject(state.config)
      if (config.enabled === false)
        return false

      if (conversation.can_write === false)
        return false

      return conversation.permissions?.can_write !== false
    },
    unreadFor: state => conversationId => {
      const id = toId(conversationId)
      const conversation = state.conversations.find(item => toId(item.id) === id)

      return Number(conversation?.unread_count ?? 0)
    },
    presenceStatus: state => (user = null, onlineUserIds = null) => resolvePresenceStatus({
      user: {
        ...asObject(user),
        ...asObject(state.presence[toId(user?.user_id ?? user?.id)]),
      },
      presence: user?.presence ?? state.presence[toId(user?.user_id ?? user?.id)]?.status ?? null,
      onlineUserIds: onlineUserIds ?? state.onlineUsers,
      now: state.presenceNow,
    }),
  },

  actions: {
    async initialize() {
      this.loading = true
      this.error = null

      try {
        await Promise.allSettled([
          this.loadConfig(),
          this.loadPreferences(),
          // Always pull the list on init: a conversation created while the
          // popup was closed (new group, added member) only exists on the
          // server, so a cached list would hide it until a page reload.
          this.loadConversations({ force: true }),
          this.loadNotifications(),
        ])

        this.enabled = this.config?.enabled !== false
        if (this.enabled) {
          this.connectRealtime()
          this.startPresenceHeartbeat()
        }
      }
      catch (error) {
        this.error = error
      }
      finally {
        this.loading = false
      }
    },

    applyPresenceDetails(details) {
      const normalized = Object.entries(asObject(details)).reduce((result, [id, value]) => {
        const normalizedDetails = normalizePresenceDetails({ ...asObject(value), id })

        if (normalizedDetails)
          result[normalizedDetails.id] = normalizedDetails

        return result
      }, {})

      if (Object.keys(normalized).length)
        this.presence = { ...this.presence, ...normalized }

      return normalized
    },

    presenceUserIds() {
      const ids = new Set()
      const auth = useAuthStore()
      const currentUserId = toId(auth.user?.id ?? auth.user?.user_id)

      if (currentUserId)
        ids.add(currentUserId)

      asArray(this.conversations).forEach(conversation => {
        const avatarId = toId(conversation.avatar_user?.user_id ?? conversation.avatar_user?.id)
        if (avatarId)
          ids.add(avatarId)

        asArray(conversation.participants).forEach(participant => {
          const userId = toId(participant.user?.id ?? participant.user_id)
          if (userId)
            ids.add(userId)
        })
      })

      return [...ids]
    },

    async pingOwnPresence() {
      try {
        const data = asObject(await messengerService.pingPresence())
        const userId = toId(data.user_id)

        if (userId)
          this.currentPresenceDetails = { ...asObject(data) }
        this.currentPresence = String(data.presence ?? data.status ?? 'offline').toLowerCase()
        this.presenceNow = Date.now()

        if (userId)
          this.applyPresenceDetails({ [userId]: data })
      }
      catch {
        // Presence is advisory. A failed ping must not affect messaging.
      }
    },

    async refreshPresence() {
      try {
        const details = await messengerService.getPresence(this.presenceUserIds())

        this.applyPresenceDetails(details)
        this.presenceNow = Date.now()
      }
      catch {
        // Presence is advisory. Retain the last known state on failure.
      }
    },

    startPresenceHeartbeat() {
      if (typeof window === 'undefined' || this._presenceTimer)
        return

      this._lastUserActivityAt = Date.now()

      const markActivity = () => {
        this._lastUserActivityAt = Date.now()
      }

      const events = ['pointerdown', 'keydown', 'scroll', 'touchstart']

      events.forEach(event => window.addEventListener(event, markActivity, { passive: true }))
      this._presenceActivityHandlers = events.map(event => ({ event, handler: markActivity }))

      this.pingOwnPresence()
      this.refreshPresence()

      this._presenceTimer = window.setInterval(() => {
        this.presenceNow = Date.now()
        this.refreshPresence()

        const idle = Date.now() - this._lastUserActivityAt > 20 * 60 * 1000
        if (!idle && document.visibilityState !== 'hidden')
          this.pingOwnPresence()
      }, 60_000)
    },

    stopPresenceHeartbeat() {
      if (this._presenceTimer && typeof window !== 'undefined')
        window.clearInterval(this._presenceTimer)

      asArray(this._presenceActivityHandlers).forEach(({ event, handler }) => {
        if (typeof window !== 'undefined')
          window.removeEventListener(event, handler)
      })

      this._presenceTimer = null
      this._presenceActivityHandlers = null
    },

    async setPresenceStatus(status) {
      const value = ['online', 'busy', 'dnd'].includes(status) ? status : 'online'

      await this.savePreferences({ presence_status: value }) // eslint-disable-line camelcase
      await this.refreshPresence()
    },

    async loadConfig() {
      try {
        this.config = await messengerService.getConfig()
        this.enabled = this.config?.enabled !== false
      }
      catch (error) {
        this.error = error
        this.config = {}
      }

      return this.config
    },

    /**
     * Tabs and search are client-side only. Active and archived lists are
     * cached once so switching filters never issues another request or renders
     * stale data from a previous filter.
     */
    async loadConversations({ force = false } = {}) {
      if (this._conversationsLoaded && !force)
        return this.conversations

      try {
        const [active, archived] = await Promise.all([
          messengerService.getConversations({ status: 'active', per_page: 100 }),
          messengerService.getConversations({ status: 'archived', per_page: 100 }),
        ])

        const byId = new Map()
        const allConversations = [...asArray(active.conversations), ...asArray(archived.conversations)]

        allConversations.forEach(conversation => {
          const normalized = normalizeConversation(conversation)
          if (normalized.id)
            byId.set(normalized.id, normalized)
        })

        this.conversations = [...byId.values()]
        this.applyPresenceDetails(Object.assign({}, ...this.conversations.map(presenceDetailsFromConversation)))

        if (this.selectedConversation) {
          const selectedId = toId(this.selectedConversation.id)
          const fresh = this.conversations.find(item => toId(item.id) === selectedId)

          if (fresh)
            this.selectedConversation = { ...this.selectedConversation, ...fresh }
        }

        this._conversationsLoaded = true
        this.recomputeUnreadTotal()
      }
      catch (error) {
        this.error = error
        useToast().error('Unable to load conversations.')
      }

      return this.conversations
    },

    async selectConversation(id) {
      const conversationId = toId(id)
      if (!conversationId)
        return null

      this.error = null
      this.replyTo = null
      this.editingMessage = null
      this.pendingAttachmentIds = []
      this.composerText = ''

      const existing = this.conversations.find(item => toId(item.id) === conversationId)
      const previousId = toId(this._activeConversationId)

      if (previousId && previousId !== conversationId)
        useMessengerEcho().leaveConversation(previousId)

      this.selectedConversation = existing ? { ...existing } : { id: conversationId }
      this._activeConversationId = conversationId

      try {
        const [conversation, messagesResult] = await Promise.all([
          messengerService.getConversation(conversationId),
          messengerService.getMessages(conversationId, { limit: 30 }),
        ])

        const normalizedConversation = normalizeConversation({ ...existing, ...conversation, id: conversationId })

        this.upsertConversation(normalizedConversation)
        this.selectedConversation = normalizedConversation

        const messages = asArray(messagesResult.messages).map(normalizeMessage)

        this.messages = messages.sort((a, b) => new Date(a.created_at || 0) - new Date(b.created_at || 0))

        const meta = asObject(messagesResult.meta)

        this.hasMoreMessages = Boolean(meta.has_more ?? meta.next_before ?? (messages.length >= 30))

        this.connectRealtime()
        await this.markRead()
      }
      catch (error) {
        this.error = error
        useToast().error('Unable to open conversation.')
      }

      return this.selectedConversation
    },

    async loadMessages({ before, after } = {}) {
      const conversationId = toId(this.selectedConversation?.id)
      if (!conversationId)
        return []

      this.loadingMessages = true

      try {
        const { messages, meta } = await messengerService.getMessages(conversationId, {
          before,
          after,
          limit: 30,
        })

        const normalized = asArray(messages).map(normalizeMessage)

        if (before) {
          const existingIds = new Set(this.messages.map(message => toId(message.id)))
          const older = normalized.filter(message => !existingIds.has(toId(message.id)))

          this.messages = [...older.sort((a, b) => new Date(a.created_at || 0) - new Date(b.created_at || 0)), ...this.messages]
        }
        else if (after) {
          this.mergeMessages(normalized)
        }
        else {
          this.messages = normalized.sort((a, b) => new Date(a.created_at || 0) - new Date(b.created_at || 0))
        }

        const metaObj = asObject(meta)

        this.hasMoreMessages = Boolean(metaObj.has_more ?? metaObj.next_before ?? (normalized.length >= 30))

        return normalized
      }
      catch (error) {
        this.error = error

        return []
      }
      finally {
        this.loadingMessages = false
      }
    },

    async sendMessage(payload = {}) {
      const conversationId = toId(this.selectedConversation?.id)
      if (!conversationId || this.sending)
        return null

      const clientRequestId = payload.client_request_id || createClientRequestId()

      const body = {
        body: payload.body,
        // eslint-disable-next-line camelcase
        reply_to_message_id: payload.reply_to_message_id ?? this.replyTo?.id ?? undefined,
        // eslint-disable-next-line camelcase
        forwarded_from_message_id: payload.forwarded_from_message_id ?? undefined,
        // eslint-disable-next-line camelcase
        attachment_ids: asArray(payload.attachment_ids ?? this.pendingAttachmentIds),
        mentions: asArray(payload.mentions),
        // eslint-disable-next-line camelcase
        client_request_id: clientRequestId,
      }

      if (!body.body && !body.attachment_ids.length)
        return null

      const auth = useAuthStore()
      const senderId = toId(auth.user?.id ?? auth.user?.user_id)

      const optimistic = normalizeMessage({
        id: clientRequestId,
        // eslint-disable-next-line camelcase
        client_request_id: clientRequestId,
        // eslint-disable-next-line camelcase
        conversation_id: conversationId,
        body: body.body || '',
        // eslint-disable-next-line camelcase
        sender_id: senderId,
        sender: { id: senderId, name: auth.user?.name || 'You' },
        // eslint-disable-next-line camelcase
        created_at: new Date().toISOString(),
        attachments: asArray(payload.attachments ?? []),
        mentions: body.mentions,
        pending: true,
      })

      this.messages = [...this.messages, optimistic]
      this.sending = true
      this.error = null

      const removeOptimistic = () => {
        this.messages = this.messages.filter(message => (
          toId(message.id) !== clientRequestId && message.client_request_id !== clientRequestId
        ))
      }

      try {
        const message = normalizeMessage(await messengerService.sendMessage(conversationId, body))

        removeOptimistic()
        this.mergeMessages([message])
        this.replyTo = null
        this.pendingAttachmentIds = []
        this.composerText = ''
        // eslint-disable-next-line camelcase
        this.touchConversation(conversationId, { last_message: message, updated_at: message.created_at })

        return message
      }
      catch (error) {
        removeOptimistic()
        this.error = error
        useToast().error('Unable to send message.')

        throw error
      }
      finally {
        this.sending = false
      }
    },

    async editMessage(id, payload) {
      try {
        const message = normalizeMessage(await messengerService.editMessage(id, payload))

        this.mergeMessages([message])
        this.editingMessage = null
        this.composerText = ''

        return message
      }
      catch (error) {
        this.error = error
        useToast().error('Unable to edit message.')

        throw error
      }
    },

    async deleteMessage(id) {
      try {
        const message = await messengerService.deleteMessage(id)

        // eslint-disable-next-line camelcase
        this.mergeMessages([{ ...asObject(message), id: toId(id), deleted_at: new Date().toISOString(), body: '' }])
      }
      catch (error) {
        this.error = error
        useToast().error('Unable to delete message.')
      }
    },

    async react(messageId, emoji) {
      try {
        await messengerService.reactToMessage(messageId, { emoji })
      }
      catch (error) {
        this.error = error
        useToast().error('Unable to update reaction.')
      }
    },

    async forwardMessage(id, conversationIds) {
      try {
        // eslint-disable-next-line camelcase
        await messengerService.forwardMessage(id, { conversation_ids: asArray(conversationIds).map(toId) })
        useToast().success('Message forwarded.')
      }
      catch (error) {
        this.error = error
        useToast().error('Unable to forward message.')
      }
    },

    async markRead() {
      const conversationId = toId(this.selectedConversation?.id)
      if (!conversationId || !this.messages.length)
        return

      const last = [...this.messages].reverse().find(message => !message.deleted_at)
      if (!last?.id)
        return

      const auth = useAuthStore()
      const userId = toId(auth.user?.id ?? auth.user?.user_id)
      const existing = this.conversations.find(conversation => toId(conversation.id) === conversationId)
      const currentReceipt = userId ? asObject(existing?.read_receipts?.[userId]) : null
      const lastReadId = toId(currentReceipt?.last_read_message_id)

      if (lastReadId && lastReadId === toId(last.id))
        return

      try {
        // eslint-disable-next-line camelcase
        await messengerService.markRead(conversationId, { last_read_message_id: toId(last.id) })

        const receipts = {
          ...normalizeDeliveryReceipts(existing?.read_receipts ?? this.selectedConversation?.read_receipts),
        }

        if (userId) {
          receipts[userId] = {
            ...asObject(receipts[userId]),
            user_id: userId,
            // eslint-disable-next-line camelcase
            last_read_message_id: toId(last.id),
            // eslint-disable-next-line camelcase
            last_read_at: new Date().toISOString(),
          }
        }

        this.touchConversation(conversationId, { unread_count: 0, read_receipts: receipts })
        this.recomputeUnreadTotal()
      }
      catch (error) {
        this.error = error
      }
    },

    queueMarkRead(delay = 250) {
      if (typeof window === 'undefined')
        return

      if (this._markReadTimer)
        window.clearTimeout(this._markReadTimer)

      this._markReadTimer = window.setTimeout(() => {
        this._markReadTimer = null
        this.markRead()
      }, delay)
    },

    async uploadAttachments(files) {
      const conversationId = toId(this.selectedConversation?.id)
      if (!conversationId)
        return []

      const uploads = asArray(files).filter(Boolean)
      const results = []

      for (const file of uploads) {
        try {
          const attachment = asObject(await messengerService.uploadAttachment(conversationId, file))
          const id = toId(attachment.id)
          if (id) {
            this.pendingAttachmentIds = [...this.pendingAttachmentIds, id]
            results.push(attachment)
          }
        }
        catch (error) {
          this.error = error
          useToast().error(`Unable to upload ${file.name || 'attachment'}.`)
        }
      }

      return results
    },

    async deleteAttachment(id) {
      const attachmentId = toId(id)
      try {
        await messengerService.deleteAttachment(attachmentId)
        this.pendingAttachmentIds = this.pendingAttachmentIds.filter(existing => toId(existing) !== attachmentId)
      }
      catch (error) {
        this.error = error
        useToast().error('Unable to delete attachment.')
      }
    },

    async pinMessage(messageId) {
      const conversationId = toId(this.selectedConversation?.id)
      if (!conversationId)
        return

      try {
        // eslint-disable-next-line camelcase
        const res = await messengerService.pinMessage(conversationId, { message_id: toId(messageId) })
        const conversation = normalizeConversation(res?.data ?? res)
        if (conversation.id)
          this.upsertConversation(conversation)
        if (toId(this.selectedConversation?.id) === conversationId)
          this.selectedConversation = { ...this.selectedConversation, ...conversation }
      }
      catch (error) {
        this.error = error
        useToast().error('Unable to pin message.')
      }
    },

    async unpinMessage(messageId) {
      const conversationId = toId(this.selectedConversation?.id)
      if (!conversationId)
        return

      try {
        const res = await messengerService.unpinMessage(conversationId, toId(messageId))
        const conversation = normalizeConversation(res?.data ?? res)
        if (conversation.id)
          this.upsertConversation(conversation)
        if (toId(this.selectedConversation?.id) === conversationId)
          this.selectedConversation = { ...this.selectedConversation, ...conversation }
      }
      catch (error) {
        this.error = error
        useToast().error('Unable to unpin message.')
      }
    },

    async toggleConversationPin(conversationId, pinned) {
      try {
        const res = await messengerService.savePreferences({
          conversation_id: toId(conversationId),
          preferences: { pinned: Boolean(pinned) },
        })

        this.preferences = res || this.preferences
        this.touchConversation(conversationId, { is_pinned: Boolean(pinned) })
        if (toId(this.selectedConversation?.id) === toId(conversationId))
          this.selectedConversation = { ...this.selectedConversation, is_pinned: Boolean(pinned) }
      }
      catch (error) {
        this.error = error
        useToast().error('Unable to update conversation pin.')
      }
    },

    async createDm(userId) {
      try {
        // eslint-disable-next-line camelcase
        const conversation = normalizeConversation(await messengerService.createDm({ user_id: toId(userId) }))

        this.upsertConversation(conversation)
        await this.selectConversation(conversation.id)

        return conversation
      }
      catch (error) {
        this.error = error
        useToast().error('Unable to start direct message.')

        throw error
      }
    },

    async updateConversation(id, payload) {
      this.error = null
      try {
        const conversation = normalizeConversation(await messengerService.updateConversation(id, payload))
        if (conversation.id)
          this.upsertConversation(conversation)
        if (toId(this.selectedConversation?.id) === toId(id))
          this.selectedConversation = { ...this.selectedConversation, ...conversation }

        return conversation
      }
      catch (error) {
        this.error = error
        useToast().error(error?.data?.message || 'Unable to update conversation.')
        throw error
      }
    },

    async createGroup(payload) {
      try {
        const conversation = normalizeConversation(await messengerService.createGroup(payload))

        this.upsertConversation(conversation)
        await this.selectConversation(conversation.id)

        return conversation
      }
      catch (error) {
        this.error = error
        useToast().error('Unable to create group.')

        throw error
      }
    },

    async refreshConversation(id) {
      const conversationId = toId(id)
      if (!conversationId)
        return null

      try {
        const conversation = normalizeConversation(await messengerService.getConversation(conversationId))

        this.upsertConversation(conversation)
        if (toId(this.selectedConversation?.id) === conversationId)
          this.selectedConversation = { ...this.selectedConversation, ...conversation }

        return conversation
      }
      catch (error) {
        this.error = error

        return null
      }
    },

    async addParticipants(conversationId, userIds, role = 'member') {
      try {
        // eslint-disable-next-line camelcase
        await messengerService.addParticipant(conversationId, { user_ids: asArray(userIds).map(toId), role })
        await this.refreshConversation(conversationId)
        useToast().success('Members added.')

        return true
      }
      catch (error) {
        this.error = error
        useToast().error(error?.data?.message || 'Unable to add members.')

        return false
      }
    },

    async updateParticipant(conversationId, participantId, payload) {
      try {
        await messengerService.updateParticipant(conversationId, participantId, payload)
        await this.refreshConversation(conversationId)

        return true
      }
      catch (error) {
        this.error = error
        useToast().error(error?.data?.message || 'Unable to update member.')

        return false
      }
    },

    async removeParticipant(conversationId, participantId) {
      try {
        await messengerService.removeParticipant(conversationId, participantId)
        await this.refreshConversation(conversationId)
        useToast().success('Member removed.')

        return true
      }
      catch (error) {
        this.error = error
        useToast().error(error?.data?.message || 'Unable to remove member.')

        return false
      }
    },

    async uploadConversationAvatar(conversationId, file) {
      try {
        const conversation = normalizeConversation(await messengerService.uploadConversationAvatar(conversationId, file))

        this.upsertConversation(conversation)
        if (toId(this.selectedConversation?.id) === toId(conversationId))
          this.selectedConversation = { ...this.selectedConversation, ...conversation }
        useToast().success('Group image updated.')

        return conversation
      }
      catch (error) {
        this.error = error
        useToast().error(error?.data?.message || 'Unable to update group image.')

        return null
      }
    },

    async setGroupWallpaper(conversationId, wallpaper) {
      try {
        await this.updateConversation(conversationId, { group_wallpaper: wallpaper || null }) // eslint-disable-line camelcase
        useToast().success('Group wallpaper updated.')

        return true
      }
      catch {
        return false
      }
    },

    async setWallpaper(conversationId, wallpaper) {
      try {
        await this.savePreferences({
          // eslint-disable-next-line camelcase
          conversation_id: toId(conversationId),
          preferences: { wallpaper: wallpaper || null },
        })

        return true
      }
      catch {
        return false
      }
    },

    async sendTyping() {
      const conversationId = toId(this.selectedConversation?.id)
      if (!conversationId)
        return

      try {
        await messengerService.typing(conversationId)
        useMessengerEcho().whisperTyping(conversationId, {
          // eslint-disable-next-line camelcase
          user_id: toId(useAuthStore().user?.id ?? useAuthStore().user?.user_id),
          name: useAuthStore().user?.name || 'Someone',
        })
      }
      catch {
        // Typing is best-effort; do not interrupt messaging.
      }
    },

    async createSaved() {
      try {
        const conversation = normalizeConversation(await messengerService.createSaved())

        this.upsertConversation(conversation)
        await this.selectConversation(conversation.id)

        return conversation
      }
      catch (error) {
        this.error = error
        useToast().error('Unable to open saved messages.')

        throw error
      }
    },

    async createTicket(payload) {
      try {
        const conversation = normalizeConversation(await messengerService.createTicket(payload))

        this.upsertConversation(conversation)
        await this.selectConversation(conversation.id)

        return conversation
      }
      catch (error) {
        this.error = error
        useToast().error('Unable to create ticket conversation.')

        throw error
      }
    },

    async archiveConversation(id) {
      try {
        const conversation = normalizeConversation(await messengerService.archiveConversation(id))
        if (conversation.id)
          this.upsertConversation({ ...conversation, status: conversation.status || 'archived' })

        this.touchConversation(id, { status: 'archived' })
        if (toId(this.selectedConversation?.id) === toId(id) && this.filters.status !== 'archived')
          this.selectedConversation = null
      }
      catch (error) {
        this.error = error
        useToast().error('Unable to archive conversation.')
      }
    },

    async restoreConversation(id) {
      try {
        const conversation = normalizeConversation(await messengerService.restoreConversation(id))
        if (conversation.id)
          this.upsertConversation({ ...conversation, status: conversation.status || 'active' })

        this.touchConversation(id, { status: 'active' })
        if (toId(this.selectedConversation?.id) === toId(id) && this.filters.status === 'archived')
          this.selectedConversation = null
      }
      catch (error) {
        this.error = error
        useToast().error('Unable to restore conversation.')
      }
    },

    async deleteConversation(id) {
      try {
        await messengerService.deleteConversation(id)
        this.conversations = this.conversations.filter(conversation => toId(conversation.id) !== toId(id))
      }
      catch (error) {
        this.error = error
        useToast().error('Unable to delete conversation.')
      }
    },

    async loadUsers(search = '') {
      try {
        const { users } = await messengerService.getUsers({ search, limit: 20 })

        this.users = asArray(users)
        this.applyPresenceDetails(collectPresenceDetails(this.users))

        return this.users
      }
      catch (error) {
        this.error = error

        return []
      }
    },

    async searchMessages(query) {
      try {
        const { results } = await messengerService.searchMessages({
          q: query,
          // eslint-disable-next-line camelcase
          conversation_id: toId(this.selectedConversation?.id),
        })

        this.searchResults.messages = asArray(results)

        return this.searchResults.messages
      }
      catch (error) {
        this.error = error

        return []
      }
    },

    async searchAttachments(query) {
      try {
        const { results } = await messengerService.searchAttachments({
          q: query,
          // eslint-disable-next-line camelcase
          conversation_id: toId(this.selectedConversation?.id),
        })

        this.searchResults.attachments = asArray(results)

        return this.searchResults.attachments
      }
      catch (error) {
        this.error = error

        return []
      }
    },

    async loadNotifications() {
      try {
        // eslint-disable-next-line camelcase
        const { notifications } = await messengerService.getNotifications({ per_page: 20 })

        this.notifications = asArray(notifications).map(normalizeNotification)
        this.recomputeUnreadTotal()

        return this.notifications
      }
      catch (error) {
        this.error = error

        return []
      }
    },

    async readNotification(id) {
      try {
        await messengerService.readNotification(toId(id))
        this.notifications = this.notifications.map(notification => (
          toId(notification.id) === toId(id)
            // eslint-disable-next-line camelcase
            ? { ...notification, read_at: notification.read_at || new Date().toISOString() }
            : notification
        ))
        this.recomputeUnreadTotal()
      }
      catch (error) {
        this.error = error
      }
    },

    async readAllNotifications() {
      try {
        await messengerService.readAllNotifications()

        const now = new Date().toISOString()

        // eslint-disable-next-line camelcase
        this.notifications = this.notifications.map(notification => ({ ...notification, read_at: notification.read_at || now }))

        this.recomputeUnreadTotal()
      }
      catch (error) {
        this.error = error
      }
    },

    async loadPreferences() {
      try {
        this.preferences = await messengerService.getPreferences()
      }
      catch (error) {
        this.error = error
        this.preferences = {}
      }

      return this.preferences
    },

    async savePreferences(payload) {
      try {
        this.preferences = await messengerService.savePreferences(payload)
        useToast().success('Preferences saved.')

        return this.preferences
      }
      catch (error) {
        this.error = error
        useToast().error('Unable to save preferences.')

        throw error
      }
    },

    handleRealtime(event, payload) {
      const data = asObject(payload)
      const conversationId = toId(data.conversation_id ?? data.conversation?.id ?? data.message?.conversation_id)

      if (event === 'message.created') {
        const message = normalizeMessage(data.message ?? data)
        const auth = useAuthStore()
        const currentUserId = toId(auth.user?.id ?? auth.user?.user_id)
        const senderId = toId(message.sender_user_id ?? message.sender?.id ?? message.sender_id)
        const isActiveConversation = toId(this.selectedConversation?.id) === toId(message.conversation_id)

        if (isActiveConversation)
          this.mergeMessages([message])

        this.touchConversation(message.conversation_id, {
          // eslint-disable-next-line camelcase
          last_message: message,
          // eslint-disable-next-line camelcase
          updated_at: message.created_at,
        })

        if (!isActiveConversation && (!senderId || senderId !== currentUserId))
          this.incrementUnread(message.conversation_id)

        if (isActiveConversation && (!senderId || senderId !== currentUserId))
          this.queueMarkRead()

        return
      }

      if (event === 'message.updated' || event === 'message.deleted') {
        const message = normalizeMessage(data.message ?? data)
        if (toId(this.selectedConversation?.id) === toId(message.conversation_id))
          this.mergeMessages([message])

        return
      }

      if (event === 'reaction.updated') {
        const messageId = toId(data.message_id ?? data.message?.id)
        const reactions = asArray(data.reactions ?? data.message?.reactions)
        if (toId(this.selectedConversation?.id) === conversationId) {
          this.messages = this.messages.map(message => (
            toId(message.id) === messageId ? { ...message, reactions } : message
          ))
        }

        return
      }

      if (event === 'read.updated') {
        this.applyReadReceipt(data)

        return
      }

      if (event === 'conversation.updated') {
        const conversation = normalizeConversation(data.conversation ?? data)
        const isNew = !this.conversations.some(item => toId(item.id) === toId(conversation.id))

        this.upsertConversation(conversation)

        if (toId(this.selectedConversation?.id) === toId(conversation.id))
          this.selectedConversation = { ...this.selectedConversation, ...conversation }

        // The realtime payload is shared by every member, so it cannot carry
        // per-user state (last message preview, unread count, permissions).
        // Pull the full conversation once when it first appears.
        if (isNew && conversation.id)
          this.refreshConversation(conversation.id)

        return
      }

      if (event === 'typing.started') {
        this.setTyping(conversationId, data)
      }

      if (event === 'notification.created') {
        const notification = normalizeNotification(payload?.notification ?? payload)
        if (notification.id)
          this.notifications = [notification, ...this.notifications.filter(item => toId(item.id) !== notification.id)]
        this.recomputeUnreadTotal()

        return
      }

      if (event === 'user.profile.updated') {
        this.applyUserProfileUpdate(payload)

        return
      }

      if (event === 'preference.updated') {
        this.applyPreferencePayload(payload)
      }
    },

    applyReadReceipt(payload) {
      const raw = asObject(payload)
      const data = asObject(raw.payload ?? raw.read_state ?? raw)
      const conversationId = toId(data.conversation_id ?? data.conversation?.id ?? raw.conversation_id ?? raw.conversationId)
      const userId = toId(data.user_id ?? data.userId ?? raw.user_id ?? raw.userId)

      if (!conversationId || !userId)
        return

      const auth = useAuthStore()
      const currentUserId = toId(auth.user?.id ?? auth.user?.user_id)
      const existing = this.conversations.find(conversation => toId(conversation.id) === conversationId)

      const receipts = {
        ...normalizeDeliveryReceipts(existing?.read_receipts ?? this.selectedConversation?.read_receipts),
      }

      receipts[userId] = {
        ...asObject(receipts[userId]),
        user_id: userId,
        // eslint-disable-next-line camelcase
        last_read_message_id: toId(data.last_read_message_id ?? data.lastReadMessageId ?? raw.last_read_message_id ?? null),
        // eslint-disable-next-line camelcase
        last_read_at: data.last_read_at ?? data.lastReadAt ?? raw.last_read_at ?? null,
      }

      const isOwnRead = userId === currentUserId
      const patch = isOwnRead ? { read_receipts: receipts, unread_count: 0 } : { read_receipts: receipts }

      this.touchConversation(conversationId, patch)
      if (isOwnRead)
        this.recomputeUnreadTotal()
    },

    applyPreferencePayload(payload) {
      const data = asObject(payload?.preferences ?? payload)
      const conversationId = toId(data.conversation_id)
      const values = asObject(data.values ?? data.preferences ?? data)

      if (conversationId) {
        const patch = {}
        if ('wallpaper' in values)
          patch.wallpaper = values.wallpaper || null
        if ('group_wallpaper' in values)
          patch.group_wallpaper = values.group_wallpaper || null
        if ('bubble_color' in values)
          patch.bubble_color = values.bubble_color || null
        if ('pinned' in values)
          patch.is_pinned = Boolean(values.pinned)

        if (Object.keys(patch).length)
          this.touchConversation(conversationId, patch)
      }

      const existing = asObject(this.preferences.conversations)
      const nextConversations = { ...existing }

      if (conversationId) {
        nextConversations[conversationId] = {
          ...asObject(existing[conversationId]),
          ...values,
        }
      }

      this.preferences = {
        ...this.preferences,
        global: { ...asObject(this.preferences.global), ...(conversationId ? {} : values) },
        conversations: nextConversations,
      }
    },

    applyUserProfileUpdate(payload) {
      const raw = asObject(payload)
      const user = asObject(raw.user ?? raw)
      const userId = toId(user.id ?? user.user_id)
      if (!userId)
        return

      const avatarUrl = user.avatar_url ?? user.avatar ?? null

      const patchUser = {
        ...user,
        id: userId,
        avatar_url: avatarUrl,
      }

      this.conversations = this.conversations.map(conversation => {
        const next = { ...conversation }
        let changed = false

        if (toId(next.avatar_user?.id) === userId) {
          next.avatar_user = { ...asObject(next.avatar_user), ...patchUser, avatar_url: avatarUrl }
          changed = true
        }

        const participants = asArray(next.participants).map(participant => {
          const pid = toId(participant?.user?.id ?? participant?.user_id)
          if (pid !== userId)
            return participant

          changed = true

          return {
            ...participant,
            user: {
              ...asObject(participant.user),
              ...patchUser,
              avatar_url: avatarUrl,
            },
          }
        })

        if (changed)
          next.participants = participants

        return changed ? next : conversation
      })

      if (this.selectedConversation) {
        const selected = this.selectedConversation
        let changed = false
        const next = { ...selected }

        if (toId(next.avatar_user?.id) === userId) {
          next.avatar_user = { ...asObject(next.avatar_user), ...patchUser, avatar_url: avatarUrl }
          changed = true
        }

        const participants = asArray(next.participants).map(participant => {
          const pid = toId(participant?.user?.id ?? participant?.user_id)
          if (pid !== userId)
            return participant

          changed = true

          return {
            ...participant,
            user: {
              ...asObject(participant.user),
              ...patchUser,
              avatar_url: avatarUrl,
            },
          }
        })

        if (changed) {
          next.participants = participants
          this.selectedConversation = next
        }
      }

      this.messages = this.messages.map(message => {
        const senderId = toId(message?.sender?.id ?? message?.sender_user_id)
        if (senderId !== userId)
          return message

        return {
          ...message,
          sender: {
            ...asObject(message.sender),
            ...patchUser,
            avatar_url: avatarUrl,
          },
        }
      })

      const auth = useAuthStore()
      if (toId(auth.user?.id) === userId)
        auth.user = { ...auth.user, ...patchUser, avatar_url: avatarUrl }
    },

    connectRealtime() {
      if (this.config?.enabled !== false)
        this.startPresenceHeartbeat()

      const echo = useMessengerEcho()
      if (!echo.canUseEcho() || this.config?.enabled === false)
        return

      const auth = useAuthStore()
      const userId = toId(auth.user?.id ?? auth.user?.user_id)

      if (userId) {
        echo.subscribeUser(userId, {
          onNotification: payload => this.handleRealtime('notification.created', payload),
          onConversationUpdated: payload => this.handleRealtime('conversation.updated', payload),
          onPreferenceUpdated: payload => this.handleRealtime('preference.updated', payload),
          onUserProfileUpdated: payload => this.handleRealtime('user.profile.updated', payload),
          onEvent: (event, payload) => this.handleRealtime(event, payload),
        })
      }

      echo.joinPresence({
        onHere: users => {
          const values = asArray(users)

          this.onlineUsers = values.map(user => toId(user.id)).filter(Boolean)
          this.applyPresenceDetails(collectPresenceDetails(values))
        },
        onJoining: user => {
          const id = toId(user?.id)
          if (id && !this.onlineUsers.includes(id))
            this.onlineUsers = [...this.onlineUsers, id]

          if (id)
            this.applyPresenceDetails(collectPresenceDetails([user]))
        },
        onLeaving: user => {
          const id = toId(user?.id)

          this.onlineUsers = this.onlineUsers.filter(existing => existing !== id)
          if (id) {
            this.applyPresenceDetails({
              [id]: {
                status: 'offline',
                presence_last_activity_at: null,
                presence_selected_status: null,
              },
            })
          }
        },
        onPresenceUpdated: payload => {
          const data = asObject(payload)
          const id = toId(data.user_id ?? data.userId)
          const details = asObject(data.details ?? data)

          if (id)
            this.applyPresenceDetails({ [id]: details })
          this.presenceNow = Date.now()
        },
      })

      const conversationId = toId(this.selectedConversation?.id)

      if (conversationId) {
        echo.subscribeConversation(conversationId, {
          onEvent: (event, payload) => this.handleRealtime(event, payload),
          onTyping: payload => this.setTyping(conversationId, payload),
        })
      }

      echo.onReconnect(() => {
        this.loadConversations({ force: true })

        const activeId = toId(this.selectedConversation?.id ?? this._activeConversationId)
        if (activeId) {
          this.refreshConversation(activeId)
          this.loadMessages({ after: this.messages.at(-1)?.id })
        }
      })

      this._echoBound = true
    },

    disconnectRealtime() {
      const echo = useMessengerEcho()

      if (this._markReadTimer && typeof window !== 'undefined') {
        window.clearTimeout(this._markReadTimer)
        this._markReadTimer = null
      }

      echo.disconnect()
      this.stopPresenceHeartbeat()
      this._echoBound = false
    },

    upsertConversation(conversation) {
      const normalized = normalizeConversation(conversation)
      const id = toId(normalized.id)
      if (!id)
        return

      const existingIndex = this.conversations.findIndex(item => toId(item.id) === id)
      if (existingIndex === -1)
        this.conversations = [normalized, ...this.conversations]
      else
        this.conversations.splice(existingIndex, 1, { ...this.conversations[existingIndex], ...normalized })

      this.applyPresenceDetails(presenceDetailsFromConversation(normalized))
    },

    mergeMessages(messages) {
      const next = [...this.messages]

      asArray(messages).map(normalizeMessage).forEach(message => {
        const id = toId(message.id)
        const idx = next.findIndex(existing => toId(existing.id) === id)

        const pendingIdx = message.client_request_id
          ? next.findIndex(existing => existing.client_request_id === message.client_request_id && toId(existing.id) !== id)
          : -1

        if (idx === -1 && pendingIdx === -1)
          next.push(message)
        else if (idx !== -1)
          next.splice(idx, 1, { ...next[idx], ...message })
        else
          next.splice(pendingIdx, 1, message)
      })

      next.sort((a, b) => new Date(a.created_at || 0) - new Date(b.created_at || 0))
      this.messages = next
    },

    touchConversation(conversationId, patch) {
      const id = toId(conversationId)

      this.conversations = this.conversations.map(conversation => (
        toId(conversation.id) === id ? { ...conversation, ...patch } : conversation
      ))

      if (toId(this.selectedConversation?.id) === id)
        this.selectedConversation = { ...this.selectedConversation, ...patch }
    },

    incrementUnread(conversationId) {
      const id = toId(conversationId)

      this.conversations = this.conversations.map(conversation => (
        toId(conversation.id) === id
          // eslint-disable-next-line camelcase
          ? { ...conversation, unread_count: Number(conversation.unread_count || 0) + 1 }
          : conversation
      ))

      this.recomputeUnreadTotal()
    },

    recomputeUnreadTotal() {
      const conversationUnread = this.conversations.reduce((sum, conversation) => sum + Number(conversation.unread_count || 0), 0)
      const notificationUnread = this.notifications.filter(notification => !notification.read_at).length

      this.unreadTotal = conversationUnread + notificationUnread
    },

    setTyping(conversationId, payload) {
      const id = toId(conversationId)
      const user = asObject(payload)
      // eslint-disable-next-line camelcase
      const typingUserId = toId(user.user_id ?? user.id)
      const auth = useAuthStore()
      const currentUserId = toId(auth.user?.id ?? auth.user?.user_id)

      if (!id || !typingUserId || typingUserId === currentUserId)
        return

      const existing = asArray(this.typingUsers[id]).filter(entry => toId(entry.user_id) !== typingUserId)

      this.typingUsers = {
        ...this.typingUsers,
        [id]: [...existing, {
          // eslint-disable-next-line camelcase
          user_id: typingUserId,
          name: user.name || 'Someone',
        }],
      }

      clearTimeout(this._typingTimers?.[`${id}:${typingUserId}`])
      this._typingTimers = this._typingTimers || {}
      this._typingTimers[`${id}:${typingUserId}`] = setTimeout(() => {
        const list = asArray(this.typingUsers[id]).filter(entry => toId(entry.user_id) !== typingUserId)

        this.typingUsers = { ...this.typingUsers, [id]: list }
      }, 2500)
    },
  },
})
