import { messengerService } from '@/services/messenger'

const EVENT_MAP = {
  '.App\\Events\\Messenger\\MessageCreated': 'message.created',
  '.App\\Events\\Messenger\\MessageUpdated': 'message.updated',
  '.App\\Events\\Messenger\\MessageDeleted': 'message.deleted',
  '.App\\Events\\Messenger\\ReactionUpdated': 'reaction.updated',
  '.App\\Events\\Messenger\\ReadStateUpdated': 'read.updated',
  '.App\\Events\\Messenger\\ConversationUpdated': 'conversation.updated',
  '.App\\Events\\Messenger\\TypingStarted': 'typing.started',
}

// Echo state is shared across every caller. The store connects whenever a
// conversation is opened, so keeping this module-local prevents duplicate
// listeners and makes unmount cleanup reliable.
const state = {
  conversationChannels: new Map(),
  conversationHandlers: new Map(),
  userChannel: null,
  userHandlers: null,
  presenceChannel: null,
  presenceHandlers: null,
  whisperTimers: new Map(),
  reconnectHandler: null,
  reconnectBound: false,
}

const canUseEcho = () => typeof window !== 'undefined'
  && window.Echo
  && typeof window.Echo.private === 'function'

const normalizeConversationId = id => messengerService.normalizeId(id)

const leaveConversation = conversationId => {
  const id = normalizeConversationId(conversationId)
  if (!id || !canUseEcho() || !state.conversationChannels.has(id))
    return

  window.Echo.leave(`private-conversation.${id}`)
  state.conversationChannels.delete(id)
  state.conversationHandlers.delete(id)
  state.whisperTimers.delete(id)
}

const leaveAllConversations = () => {
  for (const id of [...state.conversationChannels.keys()])
    leaveConversation(id)
}

const subscribeConversation = (conversationId, handlers = {}) => {
  const id = normalizeConversationId(conversationId)
  if (!id || !canUseEcho())
    return

  state.conversationHandlers.set(id, handlers)

  if (state.conversationChannels.has(id))
    return

  const channel = window.Echo.private(`conversation.${id}`)

  Object.entries(EVENT_MAP).forEach(([event, type]) => {
    channel.listen(event, payload => {
      state.conversationHandlers.get(id)?.onEvent?.(type, payload)
    })
  })

  channel.listenForWhisper('typing', payload => {
    state.conversationHandlers.get(id)?.onTyping?.(payload)
  })

  state.conversationChannels.set(id, channel)
}

const unsubscribeUser = () => {
  if (canUseEcho() && state.userChannel?.name)
    window.Echo.leave(state.userChannel.name)

  state.userChannel = null
  state.userHandlers = null
}

const subscribeUser = (userId, handlers = {}) => {
  if (!canUseEcho() || !userId)
    return

  if (state.userChannel?.name === `private-user.${userId}`) {
    state.userHandlers = handlers

    return
  }

  unsubscribeUser()
  state.userHandlers = handlers

  const channel = window.Echo.private(`user.${userId}`)

  channel.listen('.App\\Events\\Messenger\\NotificationCreated', payload => {
    state.userHandlers?.onNotification?.(payload)
  })
  channel.listen('.App\\Events\\Messenger\\ConversationUpdated', payload => {
    state.userHandlers?.onConversationUpdated?.(payload)
  })
  channel.listen('.App\\Events\\Messenger\\PreferenceUpdated', payload => {
    state.userHandlers?.onPreferenceUpdated?.(payload)
  })
  channel.listen('.App\\Events\\Messenger\\ReadStateUpdated', payload => {
    state.userHandlers?.onEvent?.('read.updated', payload)
  })
  channel.listen('.App\\Events\\Messenger\\UserProfileUpdated', payload => {
    state.userHandlers?.onUserProfileUpdated?.(payload)
  })

  state.userChannel = channel
}

const leavePresence = () => {
  if (canUseEcho() && state.presenceChannel)
    window.Echo.leave('messenger')

  state.presenceChannel = null
  state.presenceHandlers = null
}

const joinPresence = (handlers = {}) => {
  if (!canUseEcho())
    return

  state.presenceHandlers = handlers

  if (state.presenceChannel)
    return

  state.presenceChannel = window.Echo.join('messenger')
    .here(users => state.presenceHandlers?.onHere?.(users || []))
    .joining(user => state.presenceHandlers?.onJoining?.(user))
    .leaving(user => state.presenceHandlers?.onLeaving?.(user))
    .listen('.App\\Events\\Messenger\\MessengerPresenceUpdated', payload => {
      state.presenceHandlers?.onPresenceUpdated?.(payload)
    })
}

const whisperTyping = (conversationId, payload) => {
  const id = normalizeConversationId(conversationId)
  const channel = state.conversationChannels.get(id)
  if (!channel)
    return

  const now = Date.now()
  const last = state.whisperTimers.get(id) || 0
  if (now - last < 1500)
    return

  state.whisperTimers.set(id, now)
  channel.whisper('typing', payload)
}

const onReconnect = handler => {
  state.reconnectHandler = handler

  if (!canUseEcho() || state.reconnectBound)
    return

  const connector = window.Echo.connector
  if (typeof connector?.on === 'function') {
    connector.on('reconnected', () => state.reconnectHandler?.())
    state.reconnectBound = true

    return
  }

  const connection = connector?.pusher?.connection
  if (typeof connection?.bind === 'function') {
    connection.bind('connected', () => state.reconnectHandler?.())
    state.reconnectBound = true
  }
}

const disconnect = () => {
  leaveAllConversations()
  unsubscribeUser()
  leavePresence()
  state.whisperTimers = new Map()
  state.reconnectHandler = null
}

export const useMessengerEcho = () => ({
  canUseEcho,
  subscribeConversation,
  leaveConversation,
  leaveAllConversations,
  subscribeUser,
  unsubscribeUser,
  joinPresence,
  leavePresence,
  whisperTyping,
  onReconnect,
  disconnect,
})
