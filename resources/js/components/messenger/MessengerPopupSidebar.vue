<script setup>
import { computed } from 'vue'
import { PerfectScrollbar } from 'vue3-perfect-scrollbar'
import { presenceColor, resolvePresenceStatus } from '@/utils/messengerPresence'

const props = defineProps({
  conversations: { type: Array, default: () => [] },
  selectedId: { type: [String, Number, null], default: null },
  currentUser: { type: Object, default: () => ({}) },
  loading: { type: Boolean, default: false },
  filterType: { type: String, default: 'all' },
  filterStatus: { type: String, default: 'active' },
  search: { type: String, default: '' },
  onlineUserIds: { type: Array, default: () => [] },
  presenceMap: { type: Object, default: () => ({}) },
  currentUserPresence: { type: String, default: null },
  now: { type: Number, default: () => Date.now() },
})

const emit = defineEmits([
  'update:filterType',
  'update:filterStatus',
  'update:search',
  'select',
  'newDm',
  'newGroup',
  'showProfile',
  'close',
  'togglePin',
  'archive',
  'restore',
  'delete',
])

const asObject = value => (value && typeof value === 'object' && !Array.isArray(value) ? value : {})

const filterOptions = [
  { title: 'All', value: 'all', icon: 'tabler-messages' },
  { title: 'Private', value: 'dm', icon: 'tabler-message-circle' },
  { title: 'Groups', value: 'group', icon: 'tabler-users' },
]

const activeFilterIndex = computed(() => {
  if (props.filterStatus === 'archived')
    return filterOptions.length

  const index = filterOptions.findIndex(option => option.value === props.filterType)

  return index >= 0 ? index : 0
})

const isFilterActive = value => props.filterStatus !== 'archived' && props.filterType === value

const localSearch = computed({
  get: () => props.search,
  set: value => emit('update:search', value),
})

const currentUserName = computed(() => props.currentUser?.name || props.currentUser?.full_name || 'User')
const currentUserLogin = computed(() => props.currentUser?.user_name || props.currentUser?.email || '')
const currentUserAvatar = computed(() => props.currentUser?.avatar_url || props.currentUser?.avatar || null)

const currentUserStatus = computed(() => {
  const id = String(props.currentUser?.id ?? '')
  const details = asObject(props.presenceMap[id])

  return resolvePresenceStatus({
    user: { ...props.currentUser, ...details },
    presence: props.currentUserPresence ?? details.status ?? null,
    onlineUserIds: props.onlineUserIds,
    now: props.now,
  })
})

const avatarText = value => {
  const parts = String(value || 'C').trim().split(/\s+/).filter(Boolean)

  return parts.slice(0, 2).map(part => part[0]?.toUpperCase() || '').join('') || 'C'
}

const avatarColor = type => {
  if (type === 'group')
    return '#128c7e'
  if (type === 'ticket')
    return '#7c3aed'

  return '#25d366'
}

const conversationTitle = conversation => conversation?.title || conversation?.name || 'Conversation'

const isArchived = conversation => {
  const status = String(conversation?.status ?? 'active')

  return status === 'archived' || status === '2'
}

const canManageConversation = conversation => conversation?.type !== 'group' || conversation?.can_manage === true

const resolveAvatar = conversation => {
  if (conversation?.type === 'dm') {
    const user = conversation.avatar_user || {}
    const details = asObject(props.presenceMap[String(user.id)])

    const status = resolvePresenceStatus({
      user: { ...user, ...details },
      presence: user.presence ?? details.status ?? null,
      onlineUserIds: props.onlineUserIds,
      now: props.now,
    })

    return {
      src: user.avatar_url || null,
      text: avatarText(user.name || conversationTitle(conversation)),
      color: avatarColor('dm'),
      status,
      statusColor: presenceColor(status),
    }
  }

  return {
    src: conversation?.avatar_url || null,
    text: avatarText(conversationTitle(conversation)),
    color: avatarColor(conversation?.type),
    status: 'offline',
    statusColor: presenceColor('offline'),
  }
}

const lastMessagePreview = conversation => {
  const message = conversation?.last_message || {}
  if (message.deleted_at || message.status === 3)
    return 'Message deleted'
  if (message.body)
    return message.body

  const attachmentCount = Array.isArray(message.attachments) ? message.attachments.length : 0
  if (attachmentCount)
    return `${attachmentCount} attachment${attachmentCount > 1 ? 's' : ''}`

  return 'No messages yet'
}

const timeLabel = conversation => {
  const value = conversation?.last_message?.created_at || conversation?.last_message_at || conversation?.updated_at
  if (!value)
    return ''

  const date = new Date(value)
  if (Number.isNaN(date.getTime()))
    return ''

  const now = new Date()
  if (date.toDateString() === now.toDateString())
    return date.toLocaleTimeString(undefined, { hour: 'numeric', minute: '2-digit' })

  const yesterday = new Date(now)

  yesterday.setDate(now.getDate() - 1)
  if (date.toDateString() === yesterday.toDateString())
    return 'Yesterday'

  return date.toLocaleDateString(undefined, { month: 'short', day: 'numeric' })
}
</script>

<template>
  <div class="chat-list-sidebar h-100 d-flex flex-column">
    <div class="chat-list-header">
      <VBadge
        dot
        location="bottom right"
        offset-x="3"
        offset-y="3"
        :color="presenceColor(currentUserStatus)"
        bordered
      >
        <VAvatar
          size="40"
          class="cursor-pointer"
          color="primary"
          variant="tonal"
          @click="emit('showProfile')"
        >
          <VImg
            v-if="currentUserAvatar"
            :src="currentUserAvatar"
            :alt="currentUserName"
          />
          <span v-else>{{ avatarText(currentUserName) }}</span>
        </VAvatar>
      </VBadge>

      <VMenu location="bottom end">
        <template #activator="{ props: menuProps }">
          <IconBtn
            v-bind="menuProps"
            class="chat-list-add"
            size="small"
            aria-label="New conversation"
          >
            <VIcon icon="tabler-plus" />
          </IconBtn>
        </template>
        <VList density="compact">
          <VListItem @click="emit('newDm')">
            <template #prepend>
              <VIcon icon="tabler-user" />
            </template>
            <VListItemTitle>New direct message</VListItemTitle>
          </VListItem>
          <VListItem @click="emit('newGroup')">
            <template #prepend>
              <VIcon icon="tabler-users" />
            </template>
            <VListItemTitle>New group</VListItemTitle>
          </VListItem>
        </VList>
      </VMenu>

      <IconBtn
        class="d-md-none ms-1"
        aria-label="Close conversation list"
        @click="emit('close')"
      >
        <VIcon
          icon="tabler-x"
          class="text-medium-emphasis"
        />
      </IconBtn>
    </div>

    <div class="chat-filter-row">
      <div
        class="messenger-filter-tabs"
        role="tablist"
        aria-label="Conversation filters"
      >
        <span
          class="messenger-filter-thumb"
          :style="{ transform: `translateX(${activeFilterIndex * 100}%)` }"
        />
        <VBtn
          v-for="option in filterOptions"
          :key="option.value"
          class="messenger-filter-btn"
          :class="{ 'is-active': isFilterActive(option.value) }"
          rounded="pill"
          size="x-small"
          density="compact"
          variant="text"
          role="tab"
          :prepend-icon="option.icon"
          :aria-selected="isFilterActive(option.value) ? 'true' : 'false'"
          :aria-pressed="isFilterActive(option.value) ? 'true' : 'false'"
          @click="emit('update:filterType', option.value)"
        >
          {{ option.title }}
        </VBtn>
        <VBtn
          class="messenger-filter-btn"
          :class="{ 'is-active': props.filterStatus === 'archived' }"
          rounded="pill"
          size="x-small"
          density="compact"
          variant="text"
          role="tab"
          prepend-icon="tabler-archive"
          :aria-selected="props.filterStatus === 'archived' ? 'true' : 'false'"
          :aria-pressed="props.filterStatus === 'archived' ? 'true' : 'false'"
          @click="emit('update:filterStatus', props.filterStatus === 'archived' ? 'active' : 'archived')"
        >
          Archived
        </VBtn>
      </div>
    </div>

    <VDivider />

    <div class="chat-list-search-row px-3 py-2">
      <AppTextField
        id="messenger-search"
        v-model="localSearch"
        placeholder="Search..."
        prepend-inner-icon="tabler-search"
        class="chat-list-search"
      />
    </div>

    <PerfectScrollbar
      tag="ul"
      class="chat-contacts-list d-flex flex-column gap-y-1 px-3 py-2 list-none"
      :options="{ wheelPropagation: false }"
    >
      <li
        v-if="props.loading"
        class="list-none d-flex justify-center py-10"
      >
        <VProgressCircular
          indeterminate
          color="primary"
        />
      </li>

      <template v-else>
        <li
          v-for="conversation in props.conversations"
          :key="`chat-${conversation.id}`"
          class="chat-contact cursor-pointer d-flex align-center"
          :class="{ 'chat-contact-active': String(conversation.id) === String(props.selectedId) }"
          @click="emit('select', conversation.id)"
        >
          <VBadge
            dot
            location="bottom right"
            offset-x="3"
            offset-y="0"
            :color="resolveAvatar(conversation).statusColor"
            bordered
            :model-value="conversation.type === 'dm'"
          >
            <VAvatar
              size="40"
              :color="resolveAvatar(conversation).color"
              :variant="resolveAvatar(conversation).src ? undefined : 'tonal'"
            >
              <VImg
                v-if="resolveAvatar(conversation).src"
                :src="resolveAvatar(conversation).src"
                :alt="conversationTitle(conversation)"
              />
              <span v-else>{{ resolveAvatar(conversation).text }}</span>
            </VAvatar>
          </VBadge>

          <div class="chat-contact-info flex-grow-1 ms-4 overflow-hidden">
            <p class="text-base text-high-emphasis mb-0 text-truncate">
              {{ conversationTitle(conversation) }}
            </p>
            <p class="mb-0 text-truncate text-body-2">
              {{ lastMessagePreview(conversation) }}
            </p>
          </div>

          <div class="chat-contact-meta d-flex flex-column align-self-start text-end">
            <div class="text-body-2 text-disabled whitespace-no-wrap">
              {{ timeLabel(conversation) }}
            </div>
            <VBadge
              v-if="Number(conversation.unread_count) > 0"
              color="error"
              inline
              :content="conversation.unread_count"
              class="ms-auto"
            />
            <div class="chat-contact-action-row d-flex align-center justify-end">
              <VIcon
                v-if="conversation.is_pinned"
                icon="tabler-pin"
                size="14"
                class="text-disabled"
              />

              <VMenu location="bottom end">
                <template #activator="{ props: menuProps }">
                  <IconBtn
                    v-bind="menuProps"
                    size="x-small"
                    class="chat-contact-actions-btn"
                    :aria-label="`Actions for ${conversationTitle(conversation)}`"
                    @click.stop
                  >
                    <VIcon
                      icon="tabler-dots-vertical"
                      size="16"
                    />
                  </IconBtn>
                </template>
                <VList density="compact">
                  <VListItem @click.stop="emit('togglePin', conversation)">
                    <template #prepend>
                      <VIcon :icon="conversation.is_pinned ? 'tabler-x' : 'tabler-pin'" />
                    </template>
                    <VListItemTitle>
                      {{ conversation.is_pinned ? 'Unpin chat' : 'Pin chat' }}
                    </VListItemTitle>
                  </VListItem>
                  <VListItem
                    v-if="canManageConversation(conversation)"
                    @click.stop="emit(isArchived(conversation) ? 'restore' : 'archive', conversation.id)"
                  >
                    <template #prepend>
                      <VIcon :icon="isArchived(conversation) ? 'tabler-archive-off' : 'tabler-archive'" />
                    </template>
                    <VListItemTitle>
                      {{ isArchived(conversation) ? 'Restore chat' : 'Archive chat' }}
                    </VListItemTitle>
                  </VListItem>
                  <VListItem
                    v-if="canManageConversation(conversation)"
                    @click.stop="emit('delete', conversation.id)"
                  >
                    <template #prepend>
                      <VIcon icon="tabler-trash" />
                    </template>
                    <VListItemTitle class="text-error">
                      Delete chat
                    </VListItemTitle>
                  </VListItem>
                </VList>
              </VMenu>
            </div>
          </div>
        </li>

        <span
          v-if="!props.conversations.length"
          class="no-chat-items-text text-disabled"
        >No chats found</span>
      </template>
    </PerfectScrollbar>
  </div>
</template>

<style scoped lang="scss">
.chat-list-sidebar {
  width: 100%;
  min-width: 0;
  overflow: hidden;
  background: rgb(var(--v-theme-surface));
  border-inline-end: 1px solid rgba(var(--v-border-color), var(--v-border-opacity));
  min-height: 0;
}

.chat-list-header {
  display: flex;
  align-items: center;
  flex: 0 0 auto;
  min-block-size: 64px;
  padding-inline: 1.5rem;
}

.chat-list-search-row {
  flex: 0 0 auto;
}

.chat-list-search {
  flex: 1;
  min-width: 0;

  :deep(.v-field) {
    border-radius: 999px !important;
  }

  :deep(.v-field__outline),
  :deep(.v-field__overlay) {
    border-radius: inherit !important;
  }

  :deep(.v-field--focused) {
    box-shadow: none !important;
  }
}

.chat-filter-row {
  display: flex;
  align-items: center;
  flex: 0 0 auto;
  min-width: 0;
  padding: 4px 12px 8px;
}

.messenger-filter-tabs {
  position: relative;
  display: flex;
  align-items: center;
  flex: 1 1 auto;
  min-width: 0;
  padding: 3px;
  border-radius: 999px;
  background: rgba(var(--v-theme-on-surface), 0.08);
  overflow: hidden;
}

.messenger-filter-thumb {
  position: absolute;
  inset-block: 3px;
  inset-inline-start: 3px;
  z-index: 0;
  width: calc((100% - 6px) / 4);
  border-radius: 999px;
  background: rgb(var(--v-theme-surface));
  box-shadow: 0 1px 2px rgba(var(--v-theme-on-surface), 0.12),
    0 6px 14px rgba(var(--v-theme-on-surface), 0.08);
  pointer-events: none;
  transition: transform 340ms cubic-bezier(0.32, 0.72, 0, 1);
}

.messenger-filter-btn {
  position: relative;
  z-index: 1;
  flex: 1 1 0 !important;
  min-width: 0 !important;
  height: 26px !important;
  padding-inline: 4px !important;
  border-radius: 999px !important;
  color: rgba(var(--v-theme-on-surface), 0.62);
  font-size: 0.6875rem !important;
  font-weight: 500;
  letter-spacing: 0 !important;
  text-transform: none !important;
  transition: color 240ms ease;

  &:hover {
    color: rgb(var(--v-theme-on-surface));
  }

  &.is-active {
    color: rgb(var(--v-theme-primary));
    font-weight: 600;
  }

  :deep(.v-btn__prepend) {
    margin-inline-end: 3px !important;
  }

  :deep(.v-btn__content) {
    white-space: nowrap;
  }

  :deep(.v-icon) {
    font-size: 14px !important;
  }
}

@media (prefers-reduced-motion: reduce) {
  .messenger-filter-thumb {
    transition: none;
  }
}

.chat-list-add {
  margin-inline-start: auto;
}

.chat-contacts-list {
  --chat-content-spacing-x: 16px;

  flex: 1 1 auto;
  width: 100%;
  min-width: 0;
  min-height: 0;
  overflow-x: hidden;
  padding-block-end: 0.75rem;
}

.no-chat-items-text {
  margin-inline: var(--chat-content-spacing-x);
}

.chat-contact-info {
  min-width: 0;
}

.chat-contact-meta {
  flex: 0 0 auto;
  max-width: 80px;
  min-width: 0;
  overflow: hidden;
}

.chat-contact-action-row {
  gap: 2px;
  margin-inline-start: auto;
  min-height: 24px;
}

.chat-contact-actions-btn {
  margin-inline-start: 0;
}

.chat-contact {
  min-width: 0;
  border-radius: 4px;
  padding-block: 8px;
  padding-inline: 12px;
  transition: background-color 0.15s ease;

  &:hover {
    background: rgba(var(--v-theme-primary), 0.06);
  }

  &.chat-contact-active {
    background: rgb(var(--v-theme-primary));
    color: #fff;

    --v-theme-on-background: #fff;

    .text-high-emphasis,
    .text-body-2,
    .text-disabled {
      color: #fff !important;
    }
  }
}
</style>
