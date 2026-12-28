<script setup>
import { computed } from 'vue'

const props = defineProps({
  conversations: { type: Array, default: () => [] },
  selectedId: { type: [String, Number, null], default: null },
  loading: { type: Boolean, default: false },
  filterType: { type: String, default: 'all' },
  filterStatus: { type: String, default: 'active' },
  search: { type: String, default: '' },
  currentUser: { type: Object, default: () => ({}) },
})

const emit = defineEmits([
  'update:filterType',
  'update:filterStatus',
  'update:search',
  'select',
  'newDm',
  'newGroup',
  // eslint-disable-next-line case-police/string-check
  'openAi',
  'archive',
  'restore',
  'delete',
  'renameGroup',
  'togglePin',
])

const filterOptions = [
  { title: 'All', value: 'all' },
  { title: 'Private', value: 'dm' },
  { title: 'Groups', value: 'group' },
]

const localSearch = computed({
  get: () => props.search,
  set: value => emit('update:search', value),
})

const currentUserName = computed(() => props.currentUser?.name || props.currentUser?.full_name || 'User')
const currentUserLogin = computed(() => props.currentUser?.user_name || props.currentUser?.email || '')
const currentUserAvatar = computed(() => props.currentUser?.avatar_url || props.currentUser?.avatar || null)

const conversationTitle = conversation => conversation?.title || conversation?.name || 'Conversation'

const avatarText = title => {
  const parts = String(title || 'C').trim().split(/\s+/).filter(Boolean)

  return parts.slice(0, 2).map(part => part[0]?.toUpperCase() || '').join('') || 'C'
}

const avatarColor = type => {
  if (type === 'group')
    return '#128c7e'
  if (type === 'ticket')
    return '#7c3aed'

  return '#25d366'
}

const resolveAvatar = conversation => {
  if (conversation?.type === 'dm') {
    const user = conversation.avatar_user || {}
    
    return { src: user.avatar_url || null, text: avatarText(user.name || conversationTitle(conversation)), color: avatarColor('dm'), icon: null }
  }

  return {
    src: conversation?.avatar_url || conversation?.avatar_path || null,
    text: avatarText(conversationTitle(conversation)),
    color: avatarColor(conversation?.type),
    icon: conversation?.type === 'group' ? 'tabler-users' : conversation?.type === 'ticket' ? 'tabler-ticket' : null,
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
  const sameDay = date.toDateString() === now.toDateString()
  if (sameDay)
    return date.toLocaleTimeString(undefined, { hour: 'numeric', minute: '2-digit' })

  const yesterday = new Date(now)

  yesterday.setDate(now.getDate() - 1)
  if (date.toDateString() === yesterday.toDateString())
    return 'Yesterday'

  return date.toLocaleDateString(undefined, { month: 'short', day: 'numeric' })
}
</script>

<template>
  <div class="wa-sidebar h-100 d-flex flex-column">
    <div class="wa-sidebar-header">
      <div class="d-flex align-center justify-space-between">
        <div class="d-flex align-center gap-3 min-width-0">
          <VAvatar
            :image="currentUserAvatar || undefined"
            color="primary"
            variant="tonal"
            size="42"
          >
            <span
              v-if="!currentUserAvatar"
              class="text-primary font-weight-bold"
            >{{ avatarText(currentUserName) }}</span>
          </VAvatar>
          <div class="min-width-0">
            <div class="wa-title text-truncate">
              {{ currentUserName }}
            </div>
            <div class="wa-subtitle text-truncate text-medium-emphasis">
              {{ currentUserLogin || 'CIMH Messenger' }}
            </div>
          </div>
        </div>

        <VMenu location="bottom end">
          <template #activator="{ props: menuProps }">
            <VBtn
              icon
              variant="text"
              class="wa-icon-btn"
              aria-label="New chat"
              v-bind="menuProps"
            >
              <VIcon icon="tabler-plus" />
            </VBtn>
          </template>
          <VList
            density="compact"
            class="py-1"
          >
            <VListItem @click="emit('newDm')">
              <template #prepend>
                <VIcon
                  icon="tabler-user"
                  size="18"
                />
              </template>
              <VListItemTitle>New direct message</VListItemTitle>
            </VListItem>
            <VListItem @click="emit('newGroup')">
              <template #prepend>
                <VIcon
                  icon="tabler-users"
                  size="18"
                />
              </template>
              <VListItemTitle>New group</VListItemTitle>
            </VListItem>
          </VList>
        </VMenu>
      </div>

      <div class="px-3 pb-2">
        <VTextField
          v-model="localSearch"
          variant="outlined"
          density="compact"
          hide-details
          clearable
          placeholder="Search chats or people"
          prepend-inner-icon="tabler-search"
        />
      </div>

      <div class="wa-filters">
        <VChip
          v-for="option in filterOptions"
          :key="option.value"
          size="small"
          :color="props.filterType === option.value ? 'primary' : undefined"
          :variant="props.filterType === option.value ? 'flat' : 'tonal'"
          class="wa-filter-chip"
          @click="emit('update:filterType', option.value)"
        >
          {{ option.title }}
        </VChip>
        <VChip
          size="small"
          :color="props.filterStatus === 'archived' ? 'primary' : undefined"
          :variant="props.filterStatus === 'archived' ? 'flat' : 'tonal'"
          class="wa-filter-chip"
          @click="emit('update:filterStatus', props.filterStatus === 'archived' ? 'active' : 'archived')"
        >
          <VIcon
            icon="tabler-archive"
            size="14"
            class="me-1"
          />
          Archived
        </VChip>
      </div>
    </div>

    <div class="wa-list flex-grow-1 overflow-auto">
      <div
        v-if="props.loading"
        class="d-flex justify-center py-10"
      >
        <VProgressCircular
          indeterminate
          color="primary"
        />
      </div>

      <template v-else>
        <button
          v-for="conversation in props.conversations"
          :key="conversation.id"
          type="button"
          class="wa-conversation"
          :class="{ 'wa-conversation--active': String(conversation.id) === String(props.selectedId) }"
          @click="emit('select', conversation.id)"
        >
          <VAvatar
            :image="resolveAvatar(conversation).src || undefined"
            :color="resolveAvatar(conversation).color"
            size="48"
            class="wa-avatar"
          >
            <VIcon
              v-if="!resolveAvatar(conversation).src && resolveAvatar(conversation).icon"
              :icon="resolveAvatar(conversation).icon"
              color="white"
              size="22"
            />
            <span
              v-else-if="!resolveAvatar(conversation).src"
              class="text-white font-weight-medium"
            >{{ resolveAvatar(conversation).text }}</span>
          </VAvatar>

          <div class="wa-conversation-body">
            <div class="wa-conversation-top">
              <div class="wa-conversation-title text-truncate">
                {{ conversationTitle(conversation) }}
              </div>
              <div
                class="wa-conversation-time"
                :class="{ 'wa-conversation-time--unread': Number(conversation.unread_count) > 0 }"
              >
                {{ timeLabel(conversation) }}
              </div>
            </div>

            <div class="wa-conversation-bottom">
              <div class="wa-conversation-preview text-truncate">
                {{ lastMessagePreview(conversation) }}
              </div>

              <div class="d-flex align-center gap-1 flex-shrink-0">
                <VIcon
                  v-if="conversation.is_pinned"
                  icon="tabler-pin"
                  size="14"
                  class="wa-pin-indicator text-medium-emphasis"
                />
                <VBadge
                  v-if="Number(conversation.unread_count) > 0"
                  :content="conversation.unread_count"
                  color="primary"
                  inline
                  class="wa-unread-badge"
                />
                <VMenu location="bottom end">
                  <template #activator="{ props: menuProps }">
                    <VBtn
                      icon
                      size="x-small"
                      variant="text"
                      class="wa-action-btn"
                      aria-label="Conversation actions"
                      v-bind="menuProps"
                      @click.stop
                    >
                      <VIcon
                        icon="tabler-chevron-down"
                        size="18"
                      />
                    </VBtn>
                  </template>
                  <VList density="compact">
                    <VListItem @click="emit('togglePin', conversation)">
                      <VListItemTitle>{{ conversation.is_pinned ? 'Unpin conversation' : 'Pin conversation' }}</VListItemTitle>
                    </VListItem>
                    <VListItem
                      v-if="conversation.type === 'group'"
                      @click="emit('renameGroup', conversation)"
                    >
                      <VListItemTitle>Rename group</VListItemTitle>
                    </VListItem>
                    <VListItem
                      v-if="props.filterStatus !== 'archived'"
                      @click="emit('archive', conversation.id)"
                    >
                      <VListItemTitle>Archive</VListItemTitle>
                    </VListItem>
                    <VListItem
                      v-else
                      @click="emit('restore', conversation.id)"
                    >
                      <VListItemTitle>Restore</VListItemTitle>
                    </VListItem>
                    <VListItem @click="emit('delete', conversation.id)">
                      <VListItemTitle class="text-error">
                        Delete
                      </VListItemTitle>
                    </VListItem>
                  </VList>
                </VMenu>
              </div>
            </div>
          </div>
        </button>

        <div
          v-if="!props.conversations.length"
          class="wa-empty"
        >
          <div class="wa-empty-icon">
            <VIcon
              :icon="props.filterType === 'ai' ? 'tabler-sparkles' : 'tabler-message-circle'"
              size="34"
              color="medium-emphasis"
            />
          </div>
          <div class="wa-empty-title">
            {{ props.filterType === 'ai' ? 'AI Assistant' : 'No chats yet' }}
          </div>
          <div class="wa-empty-text">
            {{ props.filterType === 'ai' ? 'Open the CIMH AI Assistant for help, summaries, and guided answers.' : 'Start a direct message or create a group.' }}
          </div>
          <div class="d-flex justify-center gap-2 flex-wrap">
            <VBtn
              v-if="props.filterType === 'ai'"
              color="primary"
              variant="flat"
              size="small"
              prepend-icon="tabler-sparkles"
              @click="emit('openAi')"
            >
              Open AI Assistant
            </VBtn>
            <VBtn
              v-if="props.filterType !== 'ai'"
              color="primary"
              variant="flat"
              size="small"
              @click="emit('newDm')"
            >
              New chat
            </VBtn>
            <VBtn
              variant="tonal"
              size="small"
              @click="emit('newGroup')"
            >
              New group
            </VBtn>
          </div>
        </div>
      </template>
    </div>
  </div>
</template>

<style scoped>
.wa-sidebar {
  background: rgb(var(--v-theme-surface));
  border-inline-end: 1px solid rgba(var(--v-border-color), var(--v-border-opacity));
}

.wa-sidebar-header {
  padding: 14px 16px 12px;
  background: linear-gradient(180deg, rgba(var(--v-theme-surface), 1), rgba(var(--v-theme-surface), 0.98));
  border-bottom: 1px solid rgba(var(--v-border-color), var(--v-border-opacity));
}

.wa-title {
  font-size: 1.35rem;
  font-weight: 700;
  line-height: 1.2;
  color: rgb(var(--v-theme-on-surface));
}

.wa-subtitle {
  font-size: 0.75rem;
  color: rgba(var(--v-theme-on-surface), 0.6);
}

.wa-icon-btn {
  color: rgba(var(--v-theme-on-surface), 0.72);
}

.wa-search-wrap {
  margin-top: 12px;
}

.wa-search :deep(.v-field) {
  background: rgba(var(--v-theme-surface-variant), 0.45) !important;
  box-shadow: none;
}

.wa-filters {
  display: flex;
  gap: 8px;
  overflow-x: auto;
  padding-top: 12px;
  padding-bottom: 2px;
}

.wa-filters::-webkit-scrollbar {
  display: none;
}

.wa-filter-chip {
  flex: 0 0 auto;
  font-weight: 500;
  border-radius: 999px !important;
}

.wa-list {
  background: rgb(var(--v-theme-surface));
}

.wa-conversation {
  width: 100%;
  display: flex;
  align-items: center;
  gap: 12px;
  padding: 10px 16px;
  border: 0;
  border-bottom: 1px solid rgba(var(--v-border-color), 0.08);
  background: transparent;
  text-align: left;
  cursor: pointer;
  transition: background-color 0.15s ease;
}

.wa-conversation:hover {
  background: rgba(var(--v-theme-surface-variant), 0.28);
}

.wa-conversation--active {
  background: rgba(var(--v-theme-primary), 0.08);
}

.wa-avatar {
  flex-shrink: 0;
}

.wa-conversation-body {
  min-width: 0;
  flex: 1;
}

.wa-conversation-top,
.wa-conversation-bottom {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 12px;
}

.wa-conversation-top {
  margin-bottom: 2px;
}

.wa-conversation-title {
  font-size: 1rem;
  font-weight: 500;
  color: rgb(var(--v-theme-on-surface));
}

.wa-conversation-time {
  font-size: 0.75rem;
  color: rgba(var(--v-theme-on-surface), 0.55);
  flex-shrink: 0;
}

.wa-conversation-time--unread {
  color: rgb(var(--v-theme-primary));
  font-weight: 600;
}

.wa-conversation-preview {
  font-size: 0.875rem;
  color: rgba(var(--v-theme-on-surface), 0.62);
  min-width: 0;
  flex: 1;
}

.wa-action-btn {
  opacity: 0;
  color: rgba(var(--v-theme-on-surface), 0.55);
}

.wa-conversation:hover .wa-action-btn,
.wa-conversation--active .wa-action-btn,
.wa-action-btn:focus-visible {
  opacity: 1;
}

.wa-unread-badge :deep(.v-badge__badge) {
  font-weight: 600;
}

.wa-empty {
  padding: 48px 24px;
  text-align: center;
}

.wa-empty-icon {
  width: 72px;
  height: 72px;
  margin: 0 auto 16px;
  border-radius: 50%;
  display: grid;
  place-items: center;
  background: rgba(var(--v-theme-surface-variant), 0.45);
}

.wa-empty-title {
  font-size: 1.125rem;
  font-weight: 600;
  color: rgb(var(--v-theme-on-surface));
  margin-bottom: 8px;
}

.wa-empty-text {
  font-size: 0.875rem;
  color: rgba(var(--v-theme-on-surface), 0.62);
  margin-bottom: 16px;
}

@media (max-width: 959px) {
  .wa-action-btn {
    opacity: 1;
  }
}
</style>

