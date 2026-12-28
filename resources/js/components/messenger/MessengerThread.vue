<script setup>
import { computed, nextTick, ref, watch } from 'vue'
import MessengerAttachmentPreview from './MessengerAttachmentPreview.vue'
import { messengerService } from '@/services/messenger'

const props = defineProps({
  conversation: { type: Object, default: null },
  messages: { type: Array, default: () => [] },
  currentUserId: { type: [String, Number, null], default: null },
  loading: { type: Boolean, default: false },
  hasMore: { type: Boolean, default: false },
  typingUsers: { type: Array, default: () => [] },
  onlineUserIds: { type: Array, default: () => [] },
  showBack: { type: Boolean, default: false },
})

const emit = defineEmits([
  'back',
  'loadOlder',
  'reply',
  'edit',
  'delete',
  'react',
  'forward',
  'pin',
  'unpin',
  'openSearch',
])

const scrollArea = ref(null)

const isMine = message => String(message?.sender?.id ?? message?.sender_id) === String(props.currentUserId)
const isSystem = message => message?.is_system === true || message?.type === 'system'

const senderName = message => message?.sender?.name || message?.sender?.full_name || 'Unknown'

const formatTime = value => {
  if (!value)
    return ''

  const date = new Date(value)
  if (Number.isNaN(date.getTime()))
    return ''

  return date.toLocaleTimeString(undefined, { hour: 'numeric', minute: '2-digit' })
}

const formatDay = value => {
  if (!value)
    return ''

  const date = new Date(value)
  if (Number.isNaN(date.getTime()))
    return ''

  const now = new Date()
  const sameDay = date.toDateString() === now.toDateString()
  if (sameDay)
    return 'Today'

  const yesterday = new Date(now)

  yesterday.setDate(now.getDate() - 1)
  if (date.toDateString() === yesterday.toDateString())
    return 'Yesterday'

  return date.toLocaleDateString(undefined, { month: 'long', day: 'numeric', year: 'numeric' })
}

const typingLabel = computed(() => {
  const names = props.typingUsers.map(user => user.name).filter(Boolean)
  if (!names.length)
    return ''

  if (names.length === 1)
    return `${names[0]} is typing...`

  return `${names.slice(0, 2).join(', ')} are typing...`
})

const participantCount = computed(() => {
  const participants = props.conversation?.participants

  return Array.isArray(participants) ? participants.length : 0
})

const conversationTitle = computed(() => props.conversation?.title || props.conversation?.name || 'Messenger')

const headerAvatar = computed(() => {
  const conv = props.conversation
  if (conv?.type === 'dm') {
    const user = conv.avatar_user || {}
    
    return { src: user.avatar_url || null, text: avatarText(user.name || conversationTitle.value), color: avatarColor('dm'), icon: null }
  }
  
  return {
    src: conv?.avatar_url || conv?.avatar_path || null,
    text: avatarText(conversationTitle.value),
    color: avatarColor(conv?.type),
    icon: conv?.type === 'group' ? 'tabler-users' : conv?.type === 'ticket' ? 'tabler-ticket' : null,
  }
})

const conversationSubtitle = computed(() => {
  if (typingLabel.value)
    return typingLabel.value
  if (props.conversation?.type === 'group' || props.conversation?.type === 'ticket')
    return `${participantCount.value || props.conversation?.participants?.length || 0} participants`
  if (props.conversation?.type === 'dm') {
    const username = props.conversation?.avatar_user?.user_name
    
    return username ? `@${username}` : 'Direct message'
  }

  return props.conversation?.type || ''
})

function avatarText(title) {
  const parts = String(title || 'C').trim().split(/\s+/).filter(Boolean)
  
  return parts.slice(0, 2).map(part => part[0]?.toUpperCase() || '').join('') || 'C'
}

function avatarColor(type) {
  if (type === 'group')
    return '#128c7e'
  if (type === 'ticket')
    return '#7c3aed'

  return '#25d366'
}

const pinnedMessages = computed(() => Array.isArray(props.conversation?.pinned_messages) ? props.conversation.pinned_messages : [])
const hasPinned = computed(() => pinnedMessages.value.length > 0 || Boolean(props.conversation?.pinned_message_id))

const messageStatus = message => {
  if (message.deleted_at || message.status === 3)
    return ''

  return message.is_edited || message.edited_at ? 'Edited' : ''
}

const reactionLabel = reaction => {
  const emoji = reaction?.emoji || '👍'
  const count = Number(reaction?.count || 0)

  return count > 1 ? `${emoji} ${count}` : emoji
}

const onReact = message => {
  const emoji = window.prompt('Enter emoji reaction', '👍')
  if (emoji)
    emit('react', message, emoji)
}

const isPinned = message => {
  const id = String(message?.id || '')
  if (!id) return false
  if (String(props.conversation?.pinned_message_id || '') === id) return true
  
  return pinnedMessages.value.some(p => String(p?.message_id || p?.message?.id || '') === id)
}

const bubbleStyle = message => {
  if (!isMine(message))
    return undefined

  const senderId = String(message?.sender?.id ?? message?.sender_id ?? '')
  const participant = (props.conversation?.participants || []).find(p => String(p.user_id || p.user?.id) === senderId)
  const bg = participant?.bubble_color || props.conversation?.bubble_color || '#d9fdd3'
  const hex = String(bg).replace('#', '')
  if (!/^[0-9A-F]{6}$/i.test(hex))
    return { background: 'var(--messenger-bubble-color, var(--wa-bubble-out))' }

  const r = parseInt(hex.slice(0, 2), 16)
  const g = parseInt(hex.slice(2, 4), 16)
  const b = parseInt(hex.slice(4, 6), 16)
  const luminance = (0.299 * r + 0.587 * g + 0.114 * b) / 255
  
  return {
    background: `#${hex}`,
    color: luminance > 0.7 ? '#111b21' : '#f5f7fa',
  }
}

const attachmentDownloadUrl = attachment => attachment?.id ? messengerService.getAttachmentDownloadUrl(attachment.id) : null

const dayFor = message => formatDay(message?.created_at)

const showDaySeparator = (message, index) => {
  if (index === 0)
    return true

  return dayFor(message) !== dayFor(props.messages[index - 1])
}

const scrollToBottom = async () => {
  await nextTick()

  const el = scrollArea.value
  if (el)
    el.scrollTop = el.scrollHeight
}

watch(() => props.messages.length, (next, prev) => {
  if (next !== prev)
    scrollToBottom()
}, { flush: 'post' })

watch(() => props.conversation?.id, () => {
  scrollToBottom()
})
</script>

<template>
  <div class="wa-thread h-100 d-flex flex-column">
    <div class="wa-thread-header">
      <div class="d-flex align-center gap-2 min-width-0">
        <VBtn
          v-if="props.showBack"
          icon
          variant="text"
          class="wa-header-btn"
          aria-label="Back to conversations"
          @click="emit('back')"
        >
          <VIcon icon="tabler-arrow-left" />
        </VBtn>

        <template v-if="props.conversation">
          <VAvatar
            :image="headerAvatar.src || undefined"
            :color="headerAvatar.color"
            size="40"
            class="flex-shrink-0"
          >
            <VIcon
              v-if="!headerAvatar.src && headerAvatar.icon"
              :icon="headerAvatar.icon"
              color="white"
            />
            <span
              v-else-if="!headerAvatar.src"
              class="text-white font-weight-medium"
            >{{ headerAvatar.text }}</span>
          </VAvatar>

          <div class="min-width-0 flex-grow-1">
            <div class="wa-header-title text-truncate">
              {{ conversationTitle }}
            </div>
            <div
              class="wa-header-subtitle text-truncate"
              :class="{ 'wa-header-subtitle--typing': typingLabel }"
            >
              {{ conversationSubtitle }}
            </div>
          </div>
        </template>

        <template v-else>
          <div class="wa-header-title">
            Messenger
          </div>
        </template>
      </div>

      <div class="d-flex align-center gap-1 flex-shrink-0">
        <VChip
          v-if="hasPinned"
          size="x-small"
          color="warning"
          variant="tonal"
          label
          class="cursor-pointer"
        >
          {{ pinnedMessages.length }} Pinned
          <VTooltip
            activator="parent"
            location="bottom"
          >
            <div
              v-for="pin in pinnedMessages.slice(0,3)"
              :key="pin.id || pin.message_id"
              class="text-caption"
            >
              {{ pin.message?.sender?.name ? `${pin.message.sender.name}: ` : '' }}{{ (pin.message?.body || 'Attachment').slice(0, 60) }}
            </div>
          </VTooltip>
        </VChip>
        <VBtn
          icon
          variant="text"
          class="wa-header-btn"
          aria-label="Search conversation"
          @click="emit('openSearch')"
        >
          <VIcon icon="tabler-search" />
        </VBtn>
      </div>
    </div>

    <div
      ref="scrollArea"
      class="wa-messages flex-grow-1 overflow-auto"
    >
      <div
        v-if="props.loading"
        class="d-flex justify-center py-8"
      >
        <VProgressCircular
          indeterminate
          color="primary"
        />
      </div>

      <template v-else>
        <div
          v-if="props.hasMore"
          class="d-flex justify-center mb-4"
        >
          <VBtn
            variant="flat"
            size="small"
            class="wa-load-more"
            @click="emit('loadOlder')"
          >
            Load older messages
          </VBtn>
        </div>

        <div
          v-if="!props.messages.length"
          class="wa-empty-thread"
        >
          <template v-if="props.conversation">
            <div class="wa-empty-icon">
              <VIcon
                icon="tabler-message-2"
                size="34"
                color="#54656f"
              />
            </div>
            <div class="wa-empty-title">
              No messages yet
            </div>
            <div class="wa-empty-text">
              Send a message to start the conversation.
            </div>
          </template>
          <template v-else>
            <div class="wa-welcome-card">
              <div class="wa-welcome-icon">
                <VIcon
                  icon="tabler-message-circle"
                  size="44"
                  color="#25d366"
                />
              </div>
              <div class="wa-welcome-title">
                CIMH Messenger
              </div>
              <div class="wa-welcome-text">
                Select a chat from the left or start a new conversation. Your messages stay in the app and follow existing permissions.
              </div>
              <div class="wa-welcome-hint">
                <VIcon
                  icon="tabler-lock"
                  size="14"
                  class="me-1"
                />
                Use “New” to start a direct message, group, or ticket chat.
              </div>
            </div>
          </template>
        </div>

        <template
          v-for="(message, index) in props.messages"
          :key="message.id || message.client_request_id"
        >
          <div
            v-if="showDaySeparator(message, index)"
            class="wa-day-separator"
          >
            <span>{{ dayFor(message) }}</span>
          </div>

          <div
            v-if="isSystem(message)"
            class="wa-system-event"
          >
            <span>{{ message.body }}</span>
          </div>

          <div
            v-else
            class="wa-message-row"
            :class="isMine(message) ? 'wa-message-row--mine' : 'wa-message-row--other'"
          >
            <div
              class="wa-bubble"
              :class="isMine(message) ? 'wa-bubble--mine' : 'wa-bubble--other'"
              :style="bubbleStyle(message)"
            >
              <div
                v-if="!isSystem(message)"
                class="wa-bubble-actions"
              >
                <VMenu location="bottom end">
                  <template #activator="{ props: menuProps }">
                    <VBtn
                      icon
                      variant="text"
                      size="x-small"
                      class="wa-bubble-menu-btn"
                      aria-label="Message actions"
                      v-bind="menuProps"
                    >
                      <VIcon
                        icon="tabler-chevron-down"
                        size="16"
                      />
                    </VBtn>
                  </template>
                  <VList density="compact">
                    <VListItem @click="emit('reply', message)">
                      <VListItemTitle>Reply</VListItemTitle>
                    </VListItem>
                    <VListItem @click="onReact(message)">
                      <VListItemTitle>React</VListItemTitle>
                    </VListItem>
                    <VListItem @click="emit('forward', message)">
                      <VListItemTitle>Forward</VListItemTitle>
                    </VListItem>
                    <VListItem
                      v-if="!isPinned(message)"
                      @click="emit('pin', message)"
                    >
                      <VListItemTitle>Pin</VListItemTitle>
                    </VListItem>
                    <VListItem
                      v-else
                      @click="emit('unpin', message)"
                    >
                      <VListItemTitle>Unpin</VListItemTitle>
                    </VListItem>
                    <VListItem
                      v-if="isMine(message) && !message.deleted_at"
                      @click="emit('edit', message)"
                    >
                      <VListItemTitle>Edit</VListItemTitle>
                    </VListItem>
                    <VListItem
                      v-if="isMine(message) && !message.deleted_at"
                      @click="emit('delete', message)"
                    >
                      <VListItemTitle class="text-error">
                        Delete
                      </VListItemTitle>
                    </VListItem>
                  </VList>
                </VMenu>
              </div>

              <div
                v-if="!isMine(message) && props.conversation?.type === 'group'"
                class="wa-sender-name"
              >
                {{ senderName(message) }}
              </div>

              <div
                v-if="message.reply_to"
                class="wa-reply"
              >
                <div class="wa-reply-author">
                  {{ message.reply_to.sender_name || message.reply_to.sender?.name || 'Reply' }}
                </div>
                <div class="wa-reply-body text-truncate">
                  {{ message.reply_to.body || 'Message' }}
                </div>
              </div>

              <div class="wa-message-body">
                <span
                  v-if="message.deleted_at || message.status === 3"
                  class="text-medium-emphasis font-italic"
                >This message was deleted.</span>
                <span v-else>{{ message.body }}</span>
              </div>

              <MessengerAttachmentPreview
                v-if="Array.isArray(message.attachments) && message.attachments.length"
                :attachments="message.attachments.map(att => ({ ...att, download_url: att.download_url || attachmentDownloadUrl(att) }))"
                compact
                class="mt-2"
              />

              <div
                v-if="Array.isArray(message.reactions) && message.reactions.length"
                class="wa-reactions"
              >
                <span
                  v-for="reaction in message.reactions"
                  :key="`${message.id}-${reaction.emoji}`"
                  class="wa-reaction"
                >
                  {{ reactionLabel(reaction) }}
                </span>
              </div>

              <div class="wa-meta">
                <VIcon
                  v-if="isPinned(message)"
                  icon="tabler-pin"
                  size="12"
                  class="text-warning"
                />
                <span
                  v-if="messageStatus(message)"
                  class="wa-meta-status"
                >{{ messageStatus(message) }}</span>
                <span>{{ formatTime(message.created_at) }}</span>
                <VIcon
                  v-if="isMine(message) && !message.deleted_at && message.status !== 3"
                  icon="tabler-checks"
                  size="14"
                  class="wa-meta-check"
                />
              </div>
            </div>
          </div>
        </template>
      </template>
    </div>
  </div>
</template>

<style scoped>
.wa-thread {
  --wa-bg: rgb(var(--v-theme-surface));
  --wa-bg-pattern: rgba(var(--v-theme-on-surface), 0.03);
  --wa-panel: rgb(var(--v-theme-surface));
  --wa-panel-border: rgba(var(--v-border-color), var(--v-border-opacity));
  --wa-text: rgb(var(--v-theme-on-surface));
  --wa-muted: rgba(var(--v-theme-on-surface), 0.68);
  --wa-bubble-in: rgb(var(--v-theme-surface));
  --wa-bubble-out: rgba(var(--v-theme-primary), 0.14);
  --wa-reaction: rgb(var(--v-theme-surface));
  --wa-separator: rgba(var(--v-theme-surface), 0.92);
  background: var(--wa-bg);
}

.wa-thread-header {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 12px;
  padding: 10px 16px;
  background: var(--wa-panel);
  border-bottom: 1px solid var(--wa-panel-border);
  min-height: 64px;
}
.wa-header-btn { color: var(--wa-muted); }
.wa-header-title { font-size: 1rem; font-weight: 500; color: var(--wa-text); line-height: 1.25; }
.wa-header-subtitle { font-size: 0.8125rem; color: var(--wa-muted); line-height: 1.3; }
.wa-header-subtitle--typing { color: #25d366; }
.wa-messages { padding: 16px 24px 8px; }
.wa-load-more { background: var(--wa-separator) !important; color: var(--wa-muted); text-transform: none; }
.wa-empty-thread { min-height: 100%; display: grid; place-items: center; padding: 32px 16px; }
.wa-empty-icon, .wa-welcome-icon { width: 72px; height: 72px; margin: 0 auto 16px; border-radius: 50%; display: grid; place-items: center; background: rgba(255,255,255,.75); }
:global(.v-theme--dark) .wa-empty-icon, :global(.v-theme--dark) .wa-welcome-icon { background: rgba(32,44,51,.9); }
.wa-empty-title, .wa-welcome-title { font-size: 1.25rem; font-weight: 500; color: var(--wa-text); margin-bottom: 8px; text-align: center; }
.wa-empty-text, .wa-welcome-text { font-size: .875rem; color: var(--wa-muted); text-align: center; max-width: 420px; }
.wa-welcome-card { max-width: 520px; padding: 32px 24px; text-align: center; }
.wa-welcome-hint { margin-top: 24px; padding-top: 16px; border-top: 1px solid var(--wa-panel-border); font-size: .8125rem; color: var(--wa-muted); }
.wa-day-separator { display: flex; justify-content: center; margin: 12px 0 16px; }
.wa-day-separator span { padding: 5px 12px; border-radius: 8px; background: var(--wa-separator); color: var(--wa-muted); font-size: .75rem; box-shadow: 0 1px .5px rgba(11,20,26,.13); }
:global(.v-theme--dark) .wa-day-separator span { box-shadow: none; }
.wa-system-event { display: flex; justify-content: center; margin: 10px 0 14px; }
.wa-system-event span { max-width: min(560px, 90%); padding: 6px 14px; border-radius: 999px; background: rgba(var(--v-theme-on-surface), 0.08); color: var(--wa-muted); font-size: .75rem; font-weight: 500; text-align: center; line-height: 1.35; box-shadow: inset 0 0 0 1px rgba(var(--v-border-color), var(--v-border-opacity)); }
.wa-message-row { display: flex; margin-bottom: 2px; }
.wa-message-row--mine { justify-content: flex-end; }
.wa-message-row--other { justify-content: flex-start; }
.wa-bubble { position: relative; max-width: min(65%,680px); padding: 6px 7px 3px 9px; border-radius: 7.5px; box-shadow: 0 1px .5px rgba(11,20,26,.13); }
:global(.v-theme--dark) .wa-bubble { box-shadow: none; }
.wa-bubble--mine { background: var(--wa-bubble-out); border-top-right-radius: 0; }
.wa-bubble--other { background: var(--wa-bubble-in); border-top-left-radius: 0; }
.wa-bubble-actions { position: absolute; top: 2px; right: 2px; opacity: 0; transition: opacity .15s ease; }
.wa-bubble:hover .wa-bubble-actions, .wa-bubble:focus-within .wa-bubble-actions { opacity: 1; }
.wa-bubble-menu-btn { width: 24px; height: 24px; color: var(--wa-muted); background: inherit; }
.wa-sender-name { font-size: .75rem; font-weight: 600; color: #128c7e; margin-bottom: 2px; padding-right: 24px; }
.wa-reply { margin: 2px 0 4px; padding: 4px 8px; border-radius: 4px; background: rgba(11,20,26,.05); border-inline-start: 4px solid #25d366; }
:global(.v-theme--dark) .wa-reply { background: rgba(0,0,0,.18); }
.wa-reply-author { font-size: .75rem; font-weight: 600; color: #128c7e; }
.wa-reply-body { font-size: .8125rem; color: var(--wa-muted); }
.wa-message-body { font-size: .89375rem; line-height: 1.35; color: var(--wa-text); white-space: pre-wrap; word-break: break-word; padding-right: 60px; min-width: 60px; }
.wa-reactions { display: flex; flex-wrap: wrap; gap: 4px; margin-top: 4px; }
.wa-reaction { display: inline-flex; align-items: center; padding: 2px 6px; border-radius: 999px; background: var(--wa-reaction); font-size: .75rem; box-shadow: 0 1px 1px rgba(0,0,0,.08); }
.wa-meta { display: flex; align-items: center; justify-content: flex-end; gap: 4px; margin-top: -4px; font-size: .6875rem; color: var(--wa-muted); line-height: 1; padding-left: 16px; }
.wa-meta-status { font-style: italic; }
.wa-meta-check { color: #53bdeb; }
.min-width-0 { min-width: 0; }
@media (max-width: 959px) { .wa-messages { padding: 12px 12px 8px; } .wa-bubble { max-width: 88%; } .wa-bubble-actions { opacity: 1; } }
</style>
