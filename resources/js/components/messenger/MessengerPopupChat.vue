<script setup>
import { computed, nextTick, onBeforeUnmount, onMounted, ref, watch } from 'vue'
import { useAuthStore } from '@/stores/auth'
import { useMessengerStore } from '@/stores/messenger'
import { messengerService } from '@/services/messenger'
import { resolveWallpaper, wallpaperStyle } from '@/utils/messengerWallpaper'
import { resolveMessageDelivery } from '@/utils/messengerDelivery'
import { presenceColor, resolvePresenceStatus } from '@/utils/messengerPresence'
import MessengerAttachmentPreview from './MessengerAttachmentPreview.vue'
import MessengerPopupComposer from './MessengerPopupComposer.vue'
import MessengerPopupProfileDrawer from './MessengerPopupProfileDrawer.vue'
import MessengerPopupSidebar from './MessengerPopupSidebar.vue'
import MessengerUserPicker from './MessengerUserPicker.vue'

const props = defineProps({
  ready: { type: Boolean, default: false },
  initError: { type: String, default: '' },
})

const emit = defineEmits(['close', 'switchToAi'])

const store = useMessengerStore()
const authStore = useAuthStore()

const scrollRef = ref(null)
let preserveScrollOnNextLoad = false
let pendingScrollRestore = null
const sidebarOpen = ref(true)
const profileOpen = ref(false)
const profileKind = ref('conversation')
const profileMember = ref(null)
const pickerOpen = ref(false)
const pickerMode = ref('dm')
const pickerUsers = ref([])
const pickerLoading = ref(false)
const pendingAttachments = ref([])
const highlightedMessageId = ref(null)
let highlightTimer = null

const compactQuery = typeof window === 'undefined' ? null : window.matchMedia('(max-width: 860px)')
const isCompact = ref(Boolean(compactQuery?.matches))

const onCompactChange = event => {
  isCompact.value = event.matches
  if (event.matches)
    sidebarOpen.value = false
  else
    sidebarOpen.value = true
}

compactQuery?.addEventListener?.('change', onCompactChange)

const currentUserId = computed(() => authStore.user?.id ?? authStore.user?.user_id ?? null)
const currentUser = computed(() => authStore.user || {})
const selected = computed(() => store.selectedConversation)

const participants = computed(() => (selected.value?.participants || []).filter(participant => (
  participant?.status == null || Number(participant.status) === 1
)))

const canManage = computed(() => selected.value?.can_manage === true
  || ['owner', 'admin'].includes(selected.value?.role))

const conversationTitle = computed(() => selected.value?.title || selected.value?.name || 'Messenger')

const typingNames = computed(() => (store.typingUsers?.[String(selected.value?.id || '')] || [])
  .map(user => user.name)
  .filter(Boolean))

const typingLabel = computed(() => {
  if (!typingNames.value.length)
    return ''

  if (typingNames.value.length === 1)
    return `${typingNames.value[0]} is typing...`

  return `${typingNames.value.slice(0, 2).join(', ')} are typing...`
})

const headerAvatar = computed(() => {
  const conversation = selected.value
  if (!conversation)
    return { src: null, text: 'M', color: 'primary', icon: null, statusColor: 'secondary' }

  if (conversation.type === 'dm') {
    const user = conversation.avatar_user || {}
    const details = store.presence?.[String(user.id)] || {}

    const status = resolvePresenceStatus({
      user: { ...user, ...details },
      presence: user.presence ?? details.status ?? null,
      onlineUserIds: store.onlineUsers,
      now: store.presenceNow,
    })

    return {
      src: user.avatar_url || null,
      text: avatarText(user.name || conversationTitle.value),
      color: 'primary',
      icon: null,
      id: user.id,
      status,
      statusColor: presenceColor(status),
    }
  }

  return {
    src: conversation.avatar_url || null,
    text: avatarText(conversationTitle.value),
    color: conversation.type === 'ticket' ? '#7c3aed' : '#128c7e',
    icon: conversation.type === 'group' ? 'tabler-users' : 'tabler-ticket',
    id: null,
    status: 'offline',
    statusColor: 'secondary',
  }
})

const headerSubtitle = computed(() => {
  if (typingLabel.value)
    return typingLabel.value
  if (!selected.value)
    return ''

  if (selected.value.type === 'group' || selected.value.type === 'ticket')
    return `${participants.value.length} members`

  if (selected.value.type === 'dm') {
    const username = selected.value.avatar_user?.user_name

    return username ? `@${username}` : 'Direct message'
  }

  return 'Saved messages'
})

const threadBackgroundStyle = computed(() => {
  const wallpaper = resolveWallpaper(selected.value, store.preferences)

  return wallpaperStyle(wallpaper) || undefined
})

const avatarText = value => {
  const parts = String(value || 'C').trim().split(/\s+/).filter(Boolean)

  return parts.slice(0, 2).map(part => part[0]?.toUpperCase() || '').join('') || 'C'
}

const isMine = message => String(message?.sender?.id ?? message?.sender_id) === String(currentUserId.value)

const deliveryFor = message => resolveMessageDelivery({
  message,
  conversation: selected.value,
  currentUserId: currentUserId.value,
  onlineUserIds: store.onlineUsers,
})

const senderName = message => message?.sender?.name || message?.sender?.full_name || 'Unknown'

const senderAvatar = message => message?.sender?.avatar_url || null

const senderInitial = message => avatarText(senderName(message)).slice(0, 1)

const formatTime = value => {
  if (!value)
    return ''

  const date = new Date(value)

  return Number.isNaN(date.getTime())
    ? ''
    : date.toLocaleTimeString(undefined, { hour: 'numeric', minute: '2-digit' })
}

const formatDay = value => {
  if (!value)
    return ''

  const date = new Date(value)
  if (Number.isNaN(date.getTime()))
    return ''

  const now = new Date()
  if (date.toDateString() === now.toDateString())
    return 'Today'

  const yesterday = new Date(now)

  yesterday.setDate(now.getDate() - 1)
  if (date.toDateString() === yesterday.toDateString())
    return 'Yesterday'

  return date.toLocaleDateString(undefined, { month: 'long', day: 'numeric', year: 'numeric' })
}

const messageGroups = computed(() => {
  const groups = []

  ;(store.messages || []).forEach(message => {
    const day = formatDay(message.created_at)

    if (isSystem(message)) {
      groups.push({
        key: `${message.id || message.client_request_id}-${groups.length}`,
        kind: 'system',
        day,
        message,
      })

      return
    }

    const mine = isMine(message)
    const last = groups[groups.length - 1]

    if (last?.kind !== 'system' && last && last.mine === mine && last.day === day) {
      last.messages.push(message)

      return
    }

    groups.push({ key: `${message.id || message.client_request_id}-${groups.length}`, kind: 'message', mine, day, sender: message.sender, messages: [message] })
  })

  return groups
})

const attachmentDownloadUrl = attachment => attachment?.id ? messengerService.getAttachmentDownloadUrl(attachment.id) : null

const bubbleStyle = message => {
  if (!isMine(message))
    return undefined

  const senderId = String(message?.sender?.id ?? message?.sender_id ?? '')
  const participant = participants.value.find(item => String(item.user_id || item.user?.id) === senderId)
  const bg = participant?.bubble_color || selected.value?.bubble_color || null
  const hex = String(bg || '').replace('#', '')
  if (!/^[0-9A-F]{6}$/i.test(hex))
    return undefined

  const r = parseInt(hex.slice(0, 2), 16)
  const g = parseInt(hex.slice(2, 4), 16)
  const b = parseInt(hex.slice(4, 6), 16)
  const luminance = (0.299 * r + 0.587 * g + 0.114 * b) / 255

  return {
    backgroundColor: `#${hex}`,
    color: luminance > 0.7 ? '#111b21' : '#f5f7fa',
  }
}

const escapeRegExp = value => String(value).replace(/[.*+?^${}()|[\]\\]/g, '\\$&')

const bodySegments = message => {
  const body = message?.body || ''
  if (message?.deleted_at || message?.status === 3)
    return []

  const tokens = new Map()

  ;(message?.mentions || []).forEach(mention => {
    if (mention?.all) {
      tokens.set('@all', { all: true, text: '@all' })

      return
    }

    const token = mention?.user_name || mention?.name
    if (token)
      tokens.set(`@${String(token).toLowerCase()}`, { all: false, text: `@${token}`, userId: mention.user_id })
  })

  if (!tokens.size)
    return [{ type: 'text', text: body }]

  const pattern = new RegExp(`(@(?:${[...tokens.keys()].map(item => escapeRegExp(item.slice(1))).join('|')}))(?=\\s|[.,!?]|$)`, 'giu')
  const parts = body.split(pattern)
  const segments = []

  parts.forEach((part, index) => {
    if (!part)
      return

    if (index % 2 === 1) {
      const mention = tokens.get(part.toLowerCase())

      segments.push(mention
        ? { type: 'mention', text: mention.text, all: mention.all, userId: mention.userId }
        : { type: 'text', text: part })

      return
    }

    segments.push({ type: 'text', text: part })
  })

  return segments
}

const isDeleted = message => Boolean(message?.deleted_at || message?.status === 3)
const isSystem = message => message?.is_system === true || message?.type === 'system'

const openMentionUser = segment => {
  if (segment.all || !segment.userId)
    return

  const participant = participants.value.find(item => String(item.user_id ?? item.user?.id) === String(segment.userId))
  if (!participant)
    return

  profileMember.value = participant
  profileKind.value = 'member'
  profileOpen.value = true
}

const scrollToBottom = async () => {
  await nextTick()

  const element = scrollRef.value?.$el || scrollRef.value

  if (element)
    element.scrollTop = element.scrollHeight
}

const loadOlderMessages = async () => {
  const element = scrollRef.value?.$el || scrollRef.value
  if (!element || !store.messages.length || store.loadingMessages)
    return

  preserveScrollOnNextLoad = true
  pendingScrollRestore = {
    height: element.scrollHeight,
    top: element.scrollTop,
  }

  try {
    await store.loadMessages({ before: store.messages[0]?.id })
    await nextTick()
  }
  finally {
    preserveScrollOnNextLoad = false
    pendingScrollRestore = null
  }
}

watch(() => store.messages.length, async (next, previous) => {
  if (next === previous)
    return

  if (preserveScrollOnNextLoad && pendingScrollRestore) {
    preserveScrollOnNextLoad = false
    await nextTick()

    const element = scrollRef.value?.$el || scrollRef.value
    if (element)
      element.scrollTop = pendingScrollRestore.top + (element.scrollHeight - pendingScrollRestore.height)

    pendingScrollRestore = null

    return
  }

  scrollToBottom()
}, { flush: 'post' })

watch(() => selected.value?.id, () => scrollToBottom())

watch(() => props.ready, async ready => {
  if (!ready || selected.value || !store.filteredConversations.length)
    return

  await openConversation(store.filteredConversations[0].id)
}, { immediate: true })

const openConversation = async id => {
  await store.selectConversation(id)
  if (isCompact.value)
    sidebarOpen.value = false

  pendingAttachments.value = []
  scrollToBottom()
}

const onTogglePin = conversation => {
  store.toggleConversationPin(conversation.id, !conversation.is_pinned)
}

const onArchive = id => store.archiveConversation(id)

const onRestore = id => store.restoreConversation(id)

const onDeleteConversation = async id => {
  await store.deleteConversation(id)

  if (!store.conversations.some(conversation => String(conversation.id) === String(id)))
    store.selectedConversation = null
}

const onSend = async payload => {
  if (!selected.value)
    return

  try {
    if (store.editingMessage) {
      await store.editMessage(store.editingMessage.id, {
        body: payload.body,
        version: store.editingMessage.version ?? 1,
      })
      store.editingMessage = null
    }
    else {
      await store.sendMessage({
        body: payload.body,
        mentions: payload.mentions || [],
        // eslint-disable-next-line camelcase
        attachment_ids: pendingAttachments.value.map(attachment => attachment.id).filter(Boolean),
        attachments: pendingAttachments.value,
      })
      pendingAttachments.value = []
    }

    scrollToBottom()
  }
  catch {
    // The store keeps the optimistic message rollback and error state.
  }
}

const onAddAttachments = async files => {
  const uploaded = await store.uploadAttachments(files)

  pendingAttachments.value = [...pendingAttachments.value, ...uploaded]
}

const onRemoveAttachment = async attachment => {
  await store.deleteAttachment(attachment.id)
  pendingAttachments.value = pendingAttachments.value.filter(item => String(item.id) !== String(attachment.id))
}

const onTyping = () => store.sendTyping()

const onReact = message => {
  const emoji = window.prompt('Enter emoji reaction', '👍')
  if (emoji)
    store.react(message.id, emoji)
}

const onEdit = message => {
  store.editingMessage = message
  store.composerText = message.body || ''
}

const onForward = async message => {
  const ids = window.prompt('Forward to conversation IDs (comma separated)')
  const conversationIds = String(ids || '').split(',').map(id => id.trim()).filter(Boolean)
  if (conversationIds.length)
    await store.forwardMessage(message.id, conversationIds)
}

const isPinned = message => {
  const id = String(message?.id || '')
  if (!id)
    return false
  if (String(selected.value?.pinned_message_id || '') === id)
    return true

  return (selected.value?.pinned_messages || []).some(pin => String(pin?.message_id || pin?.message?.id || '') === id)
}

const pinnedMessages = computed(() => (selected.value?.pinned_messages || [])
  .map(pin => {
    const message = pin?.message || {}
    const id = pin?.message_id ?? message.id
    const deleted = message.status === 3 || Boolean(message.deleted_at)

    const body = deleted
      ? 'Message deleted'
      : message.body || (message.attachments?.length ? 'Attachment' : 'Message')

    return {
      id,
      key: pin?.id ?? id,
      sender: message.sender?.name || 'Unknown',
      body,
    }
  })
  .filter(pin => pin.id != null))

const findMessageElement = id => {
  const root = scrollRef.value?.$el || scrollRef.value

  return Array.from(root?.querySelectorAll?.('[data-message-id]') || [])
    .find(element => element.dataset.messageId === String(id))
}

const scrollToMessage = async id => {
  if (id == null)
    return

  let target = findMessageElement(id)
  let previousCount = store.messages.length

  while (!target && store.hasMoreMessages && store.messages.length) {
    await store.loadMessages({ before: store.messages[0]?.id })
    await nextTick()

    target = findMessageElement(id)
    if (store.messages.length === previousCount)
      break

    previousCount = store.messages.length
  }

  if (!target)
    return

  target.scrollIntoView({ behavior: 'smooth', block: 'center' })
  highlightedMessageId.value = id

  if (highlightTimer)
    clearTimeout(highlightTimer)

  highlightTimer = setTimeout(() => {
    highlightedMessageId.value = null
    highlightTimer = null
  }, 1600)
}

const openProfile = (kind = 'conversation', member = null) => {
  profileKind.value = kind
  profileMember.value = member
  profileOpen.value = true
}

const assignPickerUsers = users => {
  if (pickerMode.value !== 'participants')
    return users

  const existingIds = new Set(participants.value.map(participant => String(participant.user_id ?? participant.user?.id)))

  return users.filter(user => !existingIds.has(String(user.id)))
}

const loadPickerUsers = async search => {
  pickerLoading.value = true
  try {
    pickerUsers.value = assignPickerUsers(await store.loadUsers(search))
  }
  finally {
    pickerLoading.value = false
  }
}

const openPicker = async mode => {
  pickerMode.value = mode
  pickerOpen.value = true
  await loadPickerUsers('')
}

const onPickerSearch = async query => {
  await loadPickerUsers(query || '')
}

const onPickerSubmit = async ({ userIds, title, role }) => {
  if (pickerMode.value === 'dm')
    await store.createDm(userIds[0])
  else if (pickerMode.value === 'group')
    await store.createGroup({ title, participant_ids: userIds }) // eslint-disable-line camelcase
  else if (pickerMode.value === 'participants' && selected.value)
    await store.addParticipants(selected.value.id, userIds, role || 'member')

  pickerOpen.value = false
}

const onRename = async title => {
  if (selected.value)
    await store.updateConversation(selected.value.id, { title })
}

const onDescription = async description => {
  if (selected.value)
    await store.updateConversation(selected.value.id, { description })
}

const onUploadAvatar = async file => {
  if (selected.value)
    await store.uploadConversationAvatar(selected.value.id, file)
}

const onUploadProfileAvatar = async file => {
  try {
    const user = await authStore.uploadAvatar(file)

    if (user)
      store.applyUserProfileUpdate(user)

    useToast().success('Profile photo updated.')
  }
  catch (error) {
    useToast().error(error?.data?.message || 'Unable to update profile photo.')
  }
}

const onRemoveProfileAvatar = async () => {
  if (!window.confirm('Remove your profile photo?'))
    return

  try {
    const user = await authStore.removeAvatar()

    if (user)
      store.applyUserProfileUpdate(user)

    useToast().success('Profile photo removed.')
  }
  catch (error) {
    useToast().error(error?.data?.message || 'Unable to remove profile photo.')
  }
}

const onSetGroupWallpaper = async wallpaper => {
  if (selected.value)
    await store.setGroupWallpaper(selected.value.id, wallpaper)
}

const onSetWallpaper = async wallpaper => {
  await store.setWallpaper(selected.value?.id ?? null, wallpaper)
}

const onUpdateRole = async (participant, role) => {
  if (selected.value)
    await store.updateParticipant(selected.value.id, participant.id, { role })
}

const onUpdateRetention = async messageRetentionDays => {
  if (!selected.value)
    return

  await store.updateConversation(selected.value.id, { message_retention_days: messageRetentionDays }) // eslint-disable-line camelcase
}

const onRemoveMember = async participant => {
  if (!selected.value || !window.confirm(`Remove ${participant.user?.name || 'this member'} from the group?`))
    return

  await store.removeParticipant(selected.value.id, participant.id)
}

onMounted(() => {
  if (store.enabled && !store._echoBound)
    store.connectRealtime()
})

onBeforeUnmount(() => {
  compactQuery?.removeEventListener?.('change', onCompactChange)
  if (highlightTimer)
    clearTimeout(highlightTimer)
  store.disconnectRealtime()
})
</script>

<template>
  <div class="messenger-popup chat-app-popup h-100 d-flex">
    <div
      class="chat-list-panel"
      :class="{ 'chat-list-panel--active': sidebarOpen }"
    >
      <MessengerPopupSidebar
        :conversations="store.filteredConversations"
        :selected-id="store.selectedConversation?.id ?? null"
        :current-user="currentUser"
        :loading="store.loading && !store.conversations.length"
        :filter-type="store.filters.type"
        :filter-status="store.filters.status"
        :search="store.filters.search"
        :online-user-ids="store.onlineUsers"
        :presence-map="store.presence"
        :current-user-presence="store.currentPresence"
        :now="store.presenceNow"
        @update:filter-type="value => store.filters.type = value"
        @update:filter-status="value => store.filters.status = value"
        @update:search="value => store.filters.search = value"
        @select="openConversation"
        @new-dm="openPicker('dm')"
        @new-group="openPicker('group')"
        @show-profile="openProfile('self')"
        @close="sidebarOpen = false"
        @toggle-pin="onTogglePin"
        @archive="onArchive"
        @restore="onRestore"
        @delete="onDeleteConversation"
      />
    </div>

    <div class="chat-content-container d-flex flex-column flex-grow-1 min-width-0">
      <VAlert
        v-if="props.initError"
        type="error"
        variant="tonal"
        density="compact"
        class="ma-2"
      >
        {{ props.initError }}
      </VAlert>

      <div
        v-if="!props.ready && !props.initError"
        class="d-flex justify-center align-center flex-grow-1"
      >
        <VProgressCircular
          indeterminate
          color="primary"
        />
      </div>

      <template v-else-if="selected">
        <div class="active-chat-header d-flex align-center text-medium-emphasis bg-surface">
          <IconBtn
            class="me-2"
            aria-label="Toggle conversation list"
            @click="sidebarOpen = !sidebarOpen"
          >
            <VIcon icon="tabler-menu-2" />
          </IconBtn>

          <div
            class="d-flex align-center cursor-pointer min-width-0"
            @click="openProfile('conversation')"
          >
            <VBadge
              dot
              location="bottom right"
              offset-x="3"
              offset-y="0"
              :color="headerAvatar.statusColor"
              bordered
              :model-value="selected.type === 'dm'"
            >
              <VAvatar
                size="40"
                :color="headerAvatar.color"
                :variant="headerAvatar.src ? undefined : 'tonal'"
              >
                <VImg
                  v-if="headerAvatar.src"
                  :src="headerAvatar.src"
                  :alt="conversationTitle"
                />
                <VIcon
                  v-else-if="headerAvatar.icon"
                  :icon="headerAvatar.icon"
                  size="22"
                />
                <span v-else>{{ headerAvatar.text }}</span>
              </VAvatar>
            </VBadge>

            <div class="flex-grow-1 ms-4 overflow-hidden">
              <div class="text-h6 mb-0 font-weight-regular text-truncate">
                {{ conversationTitle }}
              </div>
              <p class="text-truncate mb-0 text-body-2">
                {{ headerSubtitle }}
              </p>
            </div>
          </div>

          <VSpacer />

          <div class="d-flex align-center">
            <IconBtn
              aria-label="Open AI Assistant"
              title="Open AI Assistant"
              @click="emit('switchToAi')"
            >
              <VIcon icon="tabler-sparkles" />
            </IconBtn>
            <IconBtn
              aria-label="Conversation details"
              @click="openProfile('conversation')"
            >
              <VIcon icon="tabler-dots-vertical" />
            </IconBtn>
            <IconBtn
              aria-label="Close messenger"
              @click="emit('close')"
            >
              <VIcon icon="tabler-chevron-down" />
            </IconBtn>
          </div>
        </div>

        <VDivider />

        <div
          v-if="pinnedMessages.length"
          class="pinned-messages-bar"
        >
          <div class="pinned-messages-heading">
            <VIcon
              icon="tabler-pin"
              size="16"
            />
            <span>{{ pinnedMessages.length }} pinned</span>
          </div>

          <div class="pinned-messages-items">
            <button
              v-for="pin in pinnedMessages"
              :key="pin.key"
              type="button"
              class="pinned-message-item"
              :title="`${pin.sender}: ${pin.body}`"
              @click="scrollToMessage(pin.id)"
            >
              <span class="pinned-message-sender">{{ pin.sender }}</span>
              <span class="pinned-message-body">{{ pin.body }}</span>
            </button>
          </div>
        </div>

        <div
          ref="scrollRef"
          class="chat-log-scroll flex-grow-1"
          :style="threadBackgroundStyle"
        >
          <div class="chat-log pa-6">
            <div
              v-if="store.loadingMessages"
              class="d-flex justify-center py-8"
            >
              <VProgressCircular
                indeterminate
                color="primary"
              />
            </div>

            <div
              v-else-if="store.hasMoreMessages"
              class="d-flex justify-center mb-4"
            >
              <VBtn
                size="small"
                variant="tonal"
                @click="loadOlderMessages"
              >
                Load older messages
              </VBtn>
            </div>

            <template
              v-for="(group, groupIndex) in messageGroups"
              :key="group.key"
            >
              <div
                v-if="groupIndex === 0 || messageGroups[groupIndex - 1].day !== group.day"
                class="chat-day-separator"
              >
                <span>{{ group.day }}</span>
              </div>

              <div
                v-if="group.kind === 'system'"
                class="chat-system-event mb-4"
              >
                <span class="chat-system-event__pill">{{ group.message.body }}</span>
              </div>

              <div
                v-else
                class="chat-group d-flex align-start"
                :class="[
                  { 'flex-row-reverse': group.mine, 'mb-6': groupIndex !== messageGroups.length - 1 },
                ]"
              >
                <div
                  v-if="!group.mine && selected.type === 'group'"
                  class="chat-avatar me-4"
                >
                  <VAvatar
                    size="32"
                    color="primary"
                    variant="tonal"
                  >
                    <VImg
                      v-if="senderAvatar(group.messages[0])"
                      :src="senderAvatar(group.messages[0])"
                      :alt="senderName(group.messages[0])"
                    />
                    <span v-else>{{ senderInitial(group.messages[0]) }}</span>
                  </VAvatar>
                </div>

                <div
                  class="chat-body d-inline-flex flex-column"
                  :class="group.mine ? 'align-end' : 'align-start'"
                >
                  <div
                    v-for="message in group.messages"
                    :key="message.id || message.client_request_id"
                    :data-message-id="message.id || message.client_request_id"
                    class="chat-content py-2 px-4 elevation-2"
                    :class="[
                      group.mine ? 'bg-primary text-white chat-right' : 'chat-left',
                      {
                        'chat-content--pending': message.pending,
                        'chat-content--highlight': String(highlightedMessageId) === String(message.id || message.client_request_id),
                      },
                    ]"
                    :style="bubbleStyle(message)"
                  >
                    <VMenu
                      v-if="!isSystem(message)"
                      location="bottom end"
                    >
                      <template #activator="{ props: menuProps }">
                        <IconBtn
                          v-bind="menuProps"
                          size="x-small"
                          variant="text"
                          class="chat-message-menu"
                          aria-label="Message actions"
                        >
                          <VIcon icon="tabler-dots-vertical" />
                        </IconBtn>
                      </template>
                      <VList density="compact">
                        <VListItem @click="store.replyTo = message">
                          <VListItemTitle>Reply</VListItemTitle>
                        </VListItem>
                        <VListItem @click="onReact(message)">
                          <VListItemTitle>React</VListItemTitle>
                        </VListItem>
                        <VListItem @click="onForward(message)">
                          <VListItemTitle>Forward</VListItemTitle>
                        </VListItem>
                        <VListItem @click="isPinned(message) ? store.unpinMessage(message.id) : store.pinMessage(message.id)">
                          <VListItemTitle>{{ isPinned(message) ? 'Unpin' : 'Pin' }}</VListItemTitle>
                        </VListItem>
                        <VListItem
                          v-if="isMine(message) && !isDeleted(message)"
                          @click="onEdit(message)"
                        >
                          <VListItemTitle>Edit</VListItemTitle>
                        </VListItem>
                        <VListItem
                          v-if="isMine(message) && !isDeleted(message)"
                          @click="store.deleteMessage(message.id)"
                        >
                          <VListItemTitle class="text-error">
                            Delete
                          </VListItemTitle>
                        </VListItem>
                      </VList>
                    </VMenu>

                    <div
                      v-if="!group.mine && selected.type === 'group'"
                      class="chat-sender-name"
                    >
                      {{ senderName(message) }}
                    </div>

                    <div
                      v-if="message.reply_to"
                      class="chat-reply"
                    >
                      <div class="text-caption font-weight-bold">
                        {{ message.reply_to.sender_name || message.reply_to.sender?.name || 'Reply' }}
                      </div>
                      <div class="text-truncate">
                        {{ message.reply_to.body || 'Message' }}
                      </div>
                    </div>

                    <p class="mb-0 text-base chat-message-text">
                      <template v-if="isDeleted(message)">
                        <span class="font-italic">This message was deleted.</span>
                      </template>
                      <template v-else>
                        <template
                          v-for="(segment, segmentIndex) in bodySegments(message)"
                          :key="`${message.id}-${segmentIndex}`"
                        >
                          <button
                            v-if="segment.type === 'mention' && !segment.all"
                            type="button"
                            class="chat-mention"
                            @click="openMentionUser(segment)"
                          >
                            {{ segment.text }}
                          </button>
                          <span
                            v-else-if="segment.type === 'mention'"
                            class="chat-mention"
                          >{{ segment.text }}</span>
                          <span v-else>{{ segment.text }}</span>
                        </template>
                      </template>
                    </p>

                    <MessengerAttachmentPreview
                      v-if="Array.isArray(message.attachments) && message.attachments.length"
                      :attachments="message.attachments.map(att => ({ ...att, download_url: att.download_url || attachmentDownloadUrl(att) }))"
                      compact
                      class="mt-2"
                    />

                    <div
                      v-if="Array.isArray(message.reactions) && message.reactions.length"
                      class="chat-reactions"
                    >
                      <span
                        v-for="reaction in message.reactions"
                        :key="`${message.id}-${reaction.emoji}`"
                        class="chat-reaction"
                      >
                        {{ reaction.emoji }}{{ Number(reaction.count || 0) > 1 ? ` ${reaction.count}` : '' }}
                      </span>
                    </div>
                  </div>

                  <div :class="{ 'text-right': group.mine }">
                    <VIcon
                      v-if="group.mine && !isDeleted(group.messages[group.messages.length - 1]) && deliveryFor(group.messages[group.messages.length - 1])"
                      size="16"
                      :color="deliveryFor(group.messages[group.messages.length - 1])?.color"
                      :icon="deliveryFor(group.messages[group.messages.length - 1])?.icon"
                      class="me-1"
                      :aria-label="deliveryFor(group.messages[group.messages.length - 1])?.label"
                      :title="deliveryFor(group.messages[group.messages.length - 1])?.label"
                    />
                    <span class="text-sm ms-2 text-disabled">
                      {{ formatTime(group.messages[group.messages.length - 1].created_at) }}
                    </span>
                  </div>
                </div>
              </div>
            </template>

            <div
              v-if="!store.messages.length && !store.loadingMessages"
              class="d-flex h-100 align-center justify-center flex-column"
            >
              <VAvatar
                size="72"
                variant="tonal"
                color="primary"
                class="mb-4"
              >
                <VIcon
                  size="38"
                  icon="tabler-message-2"
                />
              </VAvatar>
              <p class="text-center text-disabled mb-0">
                No messages yet. Start the conversation.
              </p>
            </div>
          </div>
        </div>

        <MessengerPopupComposer
          :model-value="store.composerText"
          :conversation="selected"
          :participants="participants"
          :current-user-id="currentUserId"
          :can-manage="canManage"
          :sending="store.sending"
          :disabled="!store.canWrite"
          :reply-to="store.replyTo"
          :editing-message="store.editingMessage"
          :pending-attachments="pendingAttachments"
          @update:model-value="value => store.composerText = value"
          @send="onSend"
          @typing="onTyping"
          @cancel-reply="store.replyTo = null"
          @cancel-edit="store.editingMessage = null; store.composerText = ''"
          @add-attachments="onAddAttachments"
          @remove-attachment="onRemoveAttachment"
        />
      </template>

      <div
        v-else
        class="d-flex h-100 align-center justify-center flex-column text-center pa-6"
      >
        <VAvatar
          size="98"
          variant="tonal"
          color="primary"
          class="mb-4"
        >
          <VIcon
            size="50"
            icon="tabler-message-2"
          />
        </VAvatar>
        <VBtn
          v-if="isCompact"
          rounded="pill"
          @click="sidebarOpen = true"
        >
          Start Conversation
        </VBtn>
        <p
          v-else
          class="text-center text-disabled mb-0"
          style="max-inline-size: 40ch; text-wrap: balance;"
        >
          Select a conversation from the list to start chatting.
        </p>
      </div>
    </div>

    <MessengerPopupProfileDrawer
      v-model="profileOpen"
      :conversation="selected"
      :current-user="currentUser"
      :current-user-id="currentUserId"
      :kind="profileKind"
      :member="profileMember"
      :can-manage="canManage"
      :preferences="store.preferences"
      :presence-map="store.presence"
      :online-user-ids="store.onlineUsers"
      :now="store.presenceNow"
      @close="profileOpen = false"
      @rename="onRename"
      @update-description="onDescription"
      @upload-avatar="onUploadAvatar"
      @upload-profile-avatar="onUploadProfileAvatar"
      @remove-profile-avatar="onRemoveProfileAvatar"
      @add-members="openPicker('participants')"
      @update-role="onUpdateRole"
      @remove-member="onRemoveMember"
      @set-group-wallpaper="onSetGroupWallpaper"
      @set-wallpaper="onSetWallpaper"
      @update-presence-status="store.setPresenceStatus"
      @update-retention="onUpdateRetention"
    />

    <MessengerUserPicker
      v-model="pickerOpen"
      :users="pickerUsers"
      :mode="pickerMode === 'participants' ? 'participants' : pickerMode"
      :loading="pickerLoading"
      @search="onPickerSearch"
      @submit="onPickerSubmit"
    />
  </div>
</template>

<style scoped lang="scss">
.chat-app-popup {
  position: relative;
  width: 100%;
  min-width: 0;
  overflow: hidden;
  background: rgb(var(--v-theme-surface));
}

.chat-list-panel {
  display: none;
  width: 300px;
  max-width: 300px;
  min-height: 0;
  flex-shrink: 0;

  &--active {
    display: flex;
  }
}

.chat-content-container {
  flex: 1 1 auto;
  min-width: 0;
  min-height: 0;
  background: rgb(var(--v-theme-surface));
}

.pinned-messages-bar {
  display: flex;
  align-items: center;
  gap: 8px;
  flex: 0 0 auto;
  min-width: 0;
  padding: 6px 12px;
  border-bottom: 1px solid rgba(var(--v-border-color), var(--v-border-opacity));
  background: rgba(var(--v-theme-primary), 0.06);
}

.pinned-messages-heading {
  display: flex;
  align-items: center;
  gap: 4px;
  flex: 0 0 auto;
  color: rgb(var(--v-theme-primary));
  font-size: 0.75rem;
  font-weight: 600;
  white-space: nowrap;
}

.pinned-messages-items {
  display: flex;
  align-items: center;
  gap: 6px;
  min-width: 0;
  overflow-x: auto;
  scrollbar-width: none;

  &::-webkit-scrollbar {
    display: none;
  }
}

.pinned-message-item {
  display: flex;
  align-items: baseline;
  gap: 4px;
  max-width: 260px;
  min-width: 0;
  padding: 3px 8px;
  border: 1px solid rgba(var(--v-border-color), var(--v-border-opacity));
  border-radius: 999px;
  background: rgb(var(--v-theme-surface));
  color: rgba(var(--v-theme-on-surface), 0.85);
  cursor: pointer;
  font-size: 0.75rem;
  text-align: start;

  &:hover,
  &:focus-visible {
    border-color: rgb(var(--v-theme-primary));
    outline: none;
  }
}

.pinned-message-sender {
  flex: 0 0 auto;
  color: rgb(var(--v-theme-primary));
  font-weight: 700;
}

.pinned-message-body {
  min-width: 0;
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.active-chat-header {
  min-block-size: 76px;
  padding-inline: 1.5rem;
}

.chat-log-scroll {
  min-height: 0;
  overflow-y: auto;
  overscroll-behavior: contain;
  background-color: rgb(var(--v-theme-background));

  &::-webkit-scrollbar {
    width: 6px;
  }

  &::-webkit-scrollbar-thumb {
    border-radius: 999px;
    background: rgba(0, 0, 0, 0.2);
  }
}

.chat-log {
  max-width: 100%;
}

.chat-day-separator {
  display: flex;
  justify-content: center;
  margin-block: 12px 16px;

  span {
    padding: 5px 12px;
    border-radius: 8px;
    background: rgb(var(--v-theme-surface));
    color: rgba(var(--v-theme-on-surface), 0.62);
    font-size: 0.75rem;
    box-shadow: 0 1px 0.5px rgba(11, 20, 26, 0.13);
  }
}

.chat-system-event {
  display: flex;
  justify-content: center;
  margin: 8px 0 14px;
  padding-inline: 12px;
}

.chat-system-event__pill {
  max-width: min(560px, 90%);
  padding: 6px 14px;
  border-radius: 999px;
  background: rgba(var(--v-theme-on-surface), 0.08);
  color: rgba(var(--v-theme-on-surface), 0.78);
  font-size: 0.75rem;
  font-weight: 500;
  line-height: 1.35;
  text-align: center;
  box-shadow: inset 0 0 0 1px rgba(var(--v-border-color), var(--v-border-opacity));
}

.chat-avatar {
  flex: 0 0 auto;

  .v-avatar {
    box-shadow: 0 0 0 1px rgba(var(--v-border-color), var(--v-border-opacity));
  }
}

.chat-group {
  .chat-body {
    gap: 6px;
    max-inline-size: calc(100% - 6.75rem);
  }

  .chat-content {
    position: relative;
    border-end-end-radius: 6px;
    border-end-start-radius: 6px;

    p {
      overflow-wrap: anywhere;
    }

    &.chat-left {
      border-start-end-radius: 6px;
    }

    &.chat-right {
      border-start-start-radius: 6px;
    }
  }

  .chat-message-menu {
    position: absolute;
    top: 2px;
    right: 2px;
    opacity: 0;
  }

  .chat-content:hover .chat-message-menu,
  .chat-content:focus-within .chat-message-menu {
    opacity: 1;
  }
}

.chat-message-text {
  white-space: pre-wrap;
  padding-inline-end: 28px;
}

.chat-mention {
  padding: 0 2px;
  border: 0;
  border-radius: 4px;
  background: transparent;
  color: inherit;
  font: inherit;
  font-weight: 700;
  text-decoration: underline;
  cursor: pointer;
}

.chat-sender-name {
  font-size: 0.75rem;
  font-weight: 600;
  color: #128c7e;
  padding-inline-end: 28px;
}

.chat-reply {
  margin-block: 2px 4px;
  padding: 4px 8px;
  border-radius: 4px;
  border-inline-start: 4px solid #25d366;
  background: rgba(11, 20, 26, 0.05);
  max-width: 260px;
}

.chat-reactions {
  display: flex;
  flex-wrap: wrap;
  gap: 4px;
  margin-top: 4px;
}

.chat-reaction {
  padding: 2px 6px;
  border-radius: 999px;
  background: rgb(var(--v-theme-surface));
  font-size: 0.75rem;
}

.chat-content--pending {
  opacity: 0.7;
}

.chat-content--highlight {
  outline: 2px solid rgb(var(--v-theme-primary));
  outline-offset: 2px;
}

@media (max-width: 860px) {
  .pinned-messages-heading span {
    display: none;
  }

  .pinned-message-item {
    max-width: 200px;
  }

  .chat-list-panel {
    position: absolute;
    inset-block: 0;
    inset-inline-start: 0;
    z-index: 3;
    width: min(300px, 100%);
    max-width: 100%;
    box-shadow: 4px 0 16px rgba(0, 0, 0, 0.12);
  }

  .active-chat-header {
    padding-inline: 0.75rem;
  }

  .chat-log {
    padding: 12px !important;
  }

  .chat-group .chat-content {
    max-width: calc(100% - 3rem);
  }

  .chat-group .chat-message-menu {
    opacity: 1;
  }
}
</style>
